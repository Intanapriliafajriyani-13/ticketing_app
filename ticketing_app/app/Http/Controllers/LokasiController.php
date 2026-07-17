<?php

namespace App\Http\Controllers;

use App\Models\Lokasi;
use Illuminate\Http\Request;

class LokasiController extends Controller
{
    /**
     * Display a listing of all locations (non-deleted).
     */
    public function index(Request $request)
    {
        $query = Lokasi::query(); // SoftDeletes otomatis mengecualikan deleted_at IS NOT NULL

        if ($request->filled('search')) {
            $query->where('nama_lokasi', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('aktif')) {
            $query->where('aktif', $request->aktif);
        }

        $lokasis = $query->orderBy('nama_lokasi', 'asc')->paginate(10);

        return view('pages.admin.lokasi.index', compact('lokasis'));
    }

    /**
     * Show the form for creating a new location.
     */
    public function create()
    {
        return view('pages.admin.lokasi.create');
    }

    /**
     * Store a newly created location in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255|unique:lokasis,nama_lokasi,NULL,id,deleted_at,NULL',
            'aktif'       => 'required|in:Y,N',
        ], [
            'nama_lokasi.required' => 'Nama lokasi wajib diisi.',
            'nama_lokasi.max'      => 'Nama lokasi maksimal 255 karakter.',
            'nama_lokasi.unique'   => 'Nama lokasi sudah terdaftar.',
            'aktif.required'       => 'Status aktif wajib dipilih.',
            'aktif.in'             => 'Status aktif tidak valid.',
        ]);

        Lokasi::create([
            'nama_lokasi' => $request->nama_lokasi,
            'aktif'       => $request->aktif,
        ]);

        return redirect()->route('admin.lokasi.index')
            ->with('success', 'Lokasi berhasil ditambahkan!');
    }

    /**
     * Show the form for editing the specified location.
     */
    public function edit(Lokasi $lokasi)
    {
        return view('pages.admin.lokasi.edit', compact('lokasi'));
    }

    /**
     * Update the specified location in storage.
     */
    public function update(Request $request, Lokasi $lokasi)
    {
        $request->validate([
            'nama_lokasi' => 'required|string|max:255|unique:lokasis,nama_lokasi,' . $lokasi->id . ',id,deleted_at,NULL',
            'aktif'       => 'required|in:Y,N',
        ], [
            'nama_lokasi.required' => 'Nama lokasi wajib diisi.',
            'nama_lokasi.max'      => 'Nama lokasi maksimal 255 karakter.',
            'nama_lokasi.unique'   => 'Nama lokasi sudah terdaftar.',
            'aktif.required'       => 'Status aktif wajib dipilih.',
            'aktif.in'             => 'Status aktif tidak valid.',
        ]);

        $lokasi->update([
            'nama_lokasi' => $request->nama_lokasi,
            'aktif'       => $request->aktif,
        ]);

        return redirect()->route('admin.lokasi.index')
            ->with('success', 'Lokasi berhasil diperbarui!');
    }

    /**
     * Soft Delete: sets deleted_at timestamp, data remains in database.
     */
    public function destroy(Lokasi $lokasi)
    {
        $lokasi->delete(); // SoftDeletes: mengisi deleted_at, bukan menghapus dari DB

        return redirect()->route('admin.lokasi.index')
            ->with('success', 'Lokasi berhasil dihapus! (data tetap tersimpan di database)');
    }
}
