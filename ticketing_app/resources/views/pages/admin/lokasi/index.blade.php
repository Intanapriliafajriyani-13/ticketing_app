@extends('layouts.admin_layouts')

@section('title', 'Management Lokasi')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Management Lokasi</h2>
        <a href="{{ route('admin.lokasi.create') }}" class="btn btn-primary gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Tambah Lokasi
        </a>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
    <div class="alert alert-success shadow-lg">
        <div>
            <span>{{ session('success') }}</span>
        </div>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-error shadow-lg">
        <div>
            <span>{{ session('error') }}</span>
        </div>
    </div>
    @endif

    <!-- Filter Form -->
    <div class="card bg-white p-6 shadow-sm border border-gray-100">
        <form method="GET" action="{{ route('admin.lokasi.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <!-- Search -->
            <div class="space-y-2">
                <label for="search" class="block text-sm font-medium text-gray-700">Cari Lokasi</label>
                <input type="text" id="search" name="search" value="{{ request('search') }}"
                    placeholder="Nama lokasi..." class="input input-bordered w-full">
            </div>

            <!-- Status Aktif -->
            <div class="space-y-2">
                <label for="aktif" class="block text-sm font-medium text-gray-700">Status</label>
                <select id="aktif" name="aktif" class="select select-bordered w-full">
                    <option value="">Semua Status</option>
                    <option value="Y" {{ request('aktif') == 'Y' ? 'selected' : '' }}>Aktif</option>
                    <option value="N" {{ request('aktif') == 'N' ? 'selected' : '' }}>Tidak Aktif</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="flex gap-2 md:col-span-2">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('admin.lokasi.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="card bg-white shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="w-16">No</th>
                        <th>Nama Lokasi</th>
                        <th class="text-center">Status Aktif</th>
                        <th>Dibuat Pada</th>
                        <th class="text-center w-48">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lokasis as $lokasi)
                        <tr class="hover:bg-gray-50 border-b border-gray-100">
                            <td class="text-gray-500">{{ $lokasis->firstItem() + $loop->index }}</td>
                            <td class="font-semibold text-gray-800">{{ $lokasi->nama_lokasi }}</td>
                            <td class="text-center">
                                @if($lokasi->aktif === 'Y')
                                    <span class="badge badge-success text-white">Aktif</span>
                                @else
                                    <span class="badge badge-neutral">Tidak Aktif</span>
                                @endif
                            </td>
                            <td class="text-gray-600">
                                {{ \Carbon\Carbon::parse($lokasi->created_at)->locale('id')->translatedFormat('d M Y') }}
                            </td>
                            <td>
                                <div class="flex justify-center items-center gap-2">
                                    <a href="{{ route('admin.lokasi.edit', $lokasi) }}"
                                       class="btn btn-xs btn-warning">Edit</a>

                                    <!-- Soft Delete Form -->
                                    <form action="{{ route('admin.lokasi.destroy', $lokasi) }}" method="POST"
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus lokasi ini?\n\nData tidak akan terhapus dari database (Soft Delete).');"
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-error text-white">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-10 text-gray-500">
                                <div class="flex flex-col items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Tidak ada data lokasi ditemukan.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($lokasis->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $lokasis->appends(request()->except('page'))->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
