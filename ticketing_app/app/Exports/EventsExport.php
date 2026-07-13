<?php

namespace App\Exports;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventsExport
{
    protected $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    /**
     * Get events data with the same filters as the index page.
     */
    protected function getData()
    {
        $query = Event::with(['kategori', 'tikets']);

        if ($this->request->filled('kategori_id')) {
            $query->where('kategori_id', $this->request->kategori_id);
        }

        if ($this->request->filled('search')) {
            $search = $this->request->search;
            $query->where(function ($q) use ($search) {
                $q->where('judul', 'like', "%{$search}%")
                  ->orWhere('lokasi', 'like', "%{$search}%");
            });
        }

        $sort = $this->request->get('sort', 'asc');
        $query->orderBy('tanggal_waktu', $sort);

        return $query->get();
    }

    /**
     * Download the events data as a CSV file.
     */
    public function download(): StreamedResponse
    {
        $events = $this->getData();
        $filename = 'events_' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($events) {
            $handle = fopen('php://output', 'w');

            // BOM for Excel UTF-8 compatibility
            fputs($handle, "\xEF\xBB\xBF");

            // Header row
            fputcsv($handle, [
                'ID',
                'Judul Event',
                'Kategori',
                'Tanggal & Waktu',
                'Lokasi',
                'Status',
                'Harga Min. Tiket (Rp)',
                'Harga Maks. Tiket (Rp)',
                'Total Stok',
                'Jenis Tiket',
                'Total Terjual',
            ]);

            foreach ($events as $event) {
                $minHarga = $event->tikets->min('harga') ?? 0;
                $maxHarga = $event->tikets->max('harga') ?? 0;
                $totalStok = $event->tikets->sum('stok');
                $jenisTiket = $event->tikets
                    ->pluck('tipe')
                    ->unique()
                    ->map(fn($t) => ucfirst($t))
                    ->implode(', ');
                $totalTerjual = $event->orders()->count();

                fputcsv($handle, [
                    $event->id,
                    $event->judul,
                    $event->kategori->nama ?? '-',
                    Carbon::parse($event->tanggal_waktu)->format('d/m/Y H:i'),
                    $event->lokasi,
                    $event->status,
                    $minHarga,
                    $maxHarga,
                    $totalStok,
                    $jenisTiket,
                    $totalTerjual,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
