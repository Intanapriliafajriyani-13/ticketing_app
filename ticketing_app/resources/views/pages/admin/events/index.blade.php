@extends('layouts.admin_layouts')

@section('title', 'Manajemen Event')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex justify-between items-center">
        <h2 class="text-2xl font-bold text-gray-800">Manajemen Event</h2>
        <div class="flex gap-2">
            <a href="{{ route('admin.events.export', request()->except('page')) }}"
               class="btn btn-outline btn-success gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                Export CSV
            </a>
            <a href="{{ route('admin.events.create') }}" class="btn btn-primary gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Tambah Event
            </a>
        </div>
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
        <form method="GET" action="{{ route('admin.events.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
            <!-- Search -->
            <div class="space-y-2">
                <label for="search" class="block text-sm font-medium text-gray-700">Cari Event</label>
                <input type="text" id="search" name="search" value="{{ request('search') }}" placeholder="Judul atau lokasi..." class="input input-bordered w-full">
            </div>

            <!-- Kategori -->
            <div class="space-y-2">
                <label for="kategori_id" class="block text-sm font-medium text-gray-700">Kategori</label>
                <select id="kategori_id" name="kategori_id" class="select select-bordered w-full">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ request('kategori_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->nama }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Sort -->
            <div class="space-y-2">
                <label for="sort" class="block text-sm font-medium text-gray-700">Urutkan Tanggal</label>
                <select id="sort" name="sort" class="select select-bordered w-full">
                    <option value="asc" {{ request('sort', 'asc') == 'asc' ? 'selected' : '' }}>Terdekat (Ascending)</option>
                    <option value="desc" {{ request('sort') == 'desc' ? 'selected' : '' }}>Terlama (Descending)</option>
                </select>
            </div>

            <!-- Buttons -->
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary flex-1">Filter</button>
                <a href="{{ route('admin.events.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="card bg-white shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="w-20">Gambar</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Tanggal & Waktu</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th class="text-center w-48">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($events as $event)
                        <tr class="hover:bg-gray-50 border-b border-gray-100">
                            <td>
                                <img src="{{ $event->image_url }}" alt="{{ $event->judul }}" class="w-16 h-16 object-cover rounded-lg">
                            </td>
                            <td class="font-semibold text-gray-800">{{ $event->judul }}</td>
                            <td>
                                <span class="badge badge-outline">{{ $event->kategori->nama ?? '-' }}</span>
                            </td>
                            <td>
                                {{ \Carbon\Carbon::parse($event->tanggal_waktu)->locale('id')->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td>{{ $event->lokasi }}</td>
                            <td>
                                @php
                                    $status = $event->status;
                                    $badgeClass = match($status) {
                                        'Upcoming' => 'badge-info text-white',
                                        'Ongoing' => 'badge-success text-white',
                                        'Completed' => 'badge-neutral',
                                        default => 'badge-ghost'
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ $status }}</span>
                            </td>
                            <td>
                                <div class="flex justify-center items-center gap-2">
                                    <a href="{{ route('events.show', $event) }}" class="btn btn-xs btn-outline btn-info" target="_blank">View</a>
                                    <a href="{{ route('admin.events.edit', $event) }}" class="btn btn-xs btn-warning">Edit</a>
                                    <form action="{{ route('admin.events.destroy', $event) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus event ini?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-error text-white">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-gray-500">Tidak ada data event ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($events->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $events->appends(request()->except('page'))->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
