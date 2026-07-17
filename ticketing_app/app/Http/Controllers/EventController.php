<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Kategori;
use App\Models\Lokasi;
use App\Http\Requests\EventFormRequest;
use App\Exports\EventsExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    /**
     * Display a listing of the events (admin).
     */
    public function index(Request $request)
    {
        $query = Event::with(['kategori', 'tikets']);

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'asc');
        $query->orderBy('tanggal_waktu', $sort);

        $events = $query->paginate(10);
        $categories = Kategori::all();

        return view('pages.admin.events.index', compact('events', 'categories'));
    }

    /**
     * Show the form for creating a new event.
     */
    public function create()
    {
        $categories = Kategori::all();
        $lokasis     = Lokasi::where('aktif', 'Y')->orderBy('nama_lokasi')->get();
        return view('pages.admin.events.create', compact('categories', 'lokasis'));
    }

    /**
     * Store a newly created event in storage.
     */
    public function store(EventFormRequest $request)
    {
        $data = $request->validated();
        $data['user_id'] = auth()->id();

        $data['gambar'] = $this->handleImageUpload($request);

        $event = Event::create($data);

        foreach ($request->tikets as $tiketData) {
            $event->tikets()->create($tiketData);
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil ditambahkan!');
    }

    /**
     * Display the specified event.
     */
    public function show(Event $event)
    {
        // Load the event with its relationships
        $event->load(['kategori', 'tikets']);

        // Related events (same category, date > now, exclude current event, max 4)
        $relatedEvents = Event::with('tikets')
            ->where('kategori_id', $event->kategori_id)
            ->where('id', '!=', $event->id)
            ->where('tanggal_waktu', '>', now())
            ->take(4)
            ->get()
            ->map(function ($item) {
                $item->tikets_min_harga = $item->tikets->min('harga') ?? 0;
                return $item;
            });

        return view('events.show', [
            'event' => $event,
            'relatedEvents' => $relatedEvents,
        ]);
    }

    /**
     * Show the form for editing the specified event.
     */
    public function edit(Event $event)
    {
        $event->load('tikets');
        $categories = Kategori::all();
        $lokasis     = Lokasi::where('aktif', 'Y')->orderBy('nama_lokasi')->get();
        $hasSales   = $event->hasSales();

        return view('pages.admin.events.edit', compact('event', 'categories', 'lokasis', 'hasSales'));
    }

    /**
     * Update the specified event in storage.
     */
    public function update(EventFormRequest $request, Event $event)
    {
        $data = $request->validated();

        if ($event->hasSales()) {
            $oldTime = Carbon::parse($event->tanggal_waktu)->format('Y-m-d H:i');
            $newTime = Carbon::parse($request->tanggal_waktu)->format('Y-m-d H:i');
            if ($oldTime !== $newTime) {
                throw ValidationException::withMessages([
                    'tanggal_waktu' => 'Tanggal dan waktu tidak boleh diubah jika event sudah memiliki penjualan.'
                ]);
            }
        }

        $data['gambar'] = $this->handleImageUpload($request, $event->gambar);

        $event->update($data);

        $requestTicketIds = collect($request->tikets)->pluck('id')->filter()->all();
        if (!$event->hasSales()) {
            $event->tikets()->whereNotIn('id', $requestTicketIds)->delete();
        }

        foreach ($request->tikets as $tiketData) {
            if (isset($tiketData['id']) && $tiketData['id']) {
                $event->tikets()->where('id', $tiketData['id'])->update([
                    'tipe' => $tiketData['tipe'],
                    'harga' => $tiketData['harga'],
                    'stok' => $tiketData['stok'],
                ]);
            } else {
                $event->tikets()->create([
                    'tipe' => $tiketData['tipe'],
                    'harga' => $tiketData['harga'],
                    'stok' => $tiketData['stok'],
                ]);
            }
        }

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil diperbarui!');
    }

    /**
     * Remove the specified event from storage.
     */
    public function destroy(Event $event)
    {
        if ($event->hasSales()) {
            return redirect()->route('admin.events.index')->with('error', 'Event tidak dapat dihapus karena tiket sudah terjual.');
        }

        if ($event->gambar && $event->gambar !== 'konser.jpg' && !filter_var($event->gambar, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($event->gambar);
        }

        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event berhasil dihapus!');
    }

    /**
     * Export events to CSV file.
     */
    public function export(Request $request)
    {
        return (new EventsExport($request))->download();
    }

    /**
     * Bulk delete selected events.
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer|exists:events,id',
        ]);

        $events   = Event::whereIn('id', $request->ids)->get();
        $deleted  = 0;
        $skipped  = 0;

        foreach ($events as $event) {
            if ($event->hasSales()) {
                $skipped++;
                continue;
            }

            // Delete the image from storage if not default
            if ($event->gambar && $event->gambar !== 'konser.jpg' && !filter_var($event->gambar, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($event->gambar);
            }

            $event->delete();
            $deleted++;
        }

        $message = "{$deleted} event berhasil dihapus.";
        if ($skipped > 0) {
            $message .= " {$skipped} event dilewati karena sudah memiliki penjualan.";
        }

        $flashType = $skipped > 0 && $deleted === 0 ? 'error' : 'success';

        return redirect()->route('admin.events.index')->with($flashType, $message);
    }

    /**
     * Handle event image upload and optional cropping.
     */
    private function handleImageUpload($request, $currentImage = null)
    {
        if ($request->filled('cropped_gambar')) {
            if ($currentImage && $currentImage !== 'konser.jpg' && !filter_var($currentImage, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($currentImage);
            }

            $manager = new ImageManager(new Driver());
            $image = $manager->decode($request->input('cropped_gambar'));
            
            $filename = 'events/' . uniqid() . '.jpg';
            $imageData = $image->encodeUsingFormat(Format::JPEG, quality: 90)->toString();
            Storage::disk('public')->put($filename, $imageData);
            
            return $filename;
        }

        if ($request->hasFile('gambar')) {
            if ($currentImage && $currentImage !== 'konser.jpg' && !filter_var($currentImage, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($currentImage);
            }
            return $request->file('gambar')->store('events', 'public');
        }

        return $currentImage ?? 'konser.jpg';
    }
}
