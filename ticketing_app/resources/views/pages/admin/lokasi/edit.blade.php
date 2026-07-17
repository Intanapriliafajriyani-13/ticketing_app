@extends('layouts.admin_layouts')

@section('title', 'Edit Lokasi')

@section('content')
<div class="space-y-6">
    <!-- Back Button -->
    <div>
        <a href="{{ route('admin.lokasi.index') }}" class="btn btn-outline">
            ← Kembali ke Daftar Lokasi
        </a>
    </div>

    <!-- Form Card -->
    <div class="card bg-white shadow-sm border border-gray-100 p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Lokasi</h2>

        <form action="{{ route('admin.lokasi.update', $lokasi) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Form Validation Errors -->
            @if ($errors->any())
            <div class="alert alert-error shadow-lg">
                <div class="flex flex-col items-start">
                    <span class="font-bold">Silakan perbaiki kesalahan berikut:</span>
                    <ul class="list-disc list-inside mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @endif

            <!-- Fields Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- Nama Lokasi -->
                <div class="space-y-2">
                    <label for="nama_lokasi" class="block">
                        <span class="text-sm font-medium">Nama Lokasi</span>
                        <span class="text-error">*</span>
                    </label>
                    <input
                        type="text"
                        id="nama_lokasi"
                        name="nama_lokasi"
                        value="{{ old('nama_lokasi', $lokasi->nama_lokasi) }}"
                        placeholder="Contoh: Stadion Utama"
                        required
                        class="input input-bordered w-full @error('nama_lokasi') input-error @enderror">
                    @error('nama_lokasi')
                        <span class="text-error text-xs">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Status Aktif -->
                <div class="space-y-2">
                    <label for="aktif" class="block">
                        <span class="text-sm font-medium">Status Aktif</span>
                        <span class="text-error">*</span>
                    </label>
                    <select
                        id="aktif"
                        name="aktif"
                        required
                        class="select select-bordered w-full @error('aktif') select-error @enderror">
                        <option value="" disabled>Pilih Status</option>
                        <option value="Y" {{ old('aktif', $lokasi->aktif) === 'Y' ? 'selected' : '' }}>Y — Aktif</option>
                        <option value="N" {{ old('aktif', $lokasi->aktif) === 'N' ? 'selected' : '' }}>N — Tidak Aktif</option>
                    </select>
                    @error('aktif')
                        <span class="text-error text-xs">{{ $message }}</span>
                    @enderror
                </div>

            </div>

            <!-- Info: ID & Soft Delete hint -->
            <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 text-sm text-blue-700">
                <strong>Info:</strong> Perubahan ini hanya memperbarui data di database. Untuk menghapus lokasi secara sementara (Soft Delete), gunakan tombol <strong>Hapus</strong> pada halaman daftar lokasi.
            </div>

            <!-- Submit -->
            <div class="border-t border-gray-100 pt-6 flex justify-end gap-3">
                <a href="{{ route('admin.lokasi.index') }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-warning btn-wide">Perbarui Lokasi</button>
            </div>
        </form>
    </div>
</div>
@endsection
