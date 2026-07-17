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

    <!-- Bulk Delete Toolbar (muncul saat ada checkbox dipilih) -->
    <div id="bulk-toolbar" class="hidden items-center justify-between bg-red-50 border border-red-200 rounded-xl px-5 py-3 shadow-sm transition-all duration-300">
        <div class="flex items-center gap-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span class="text-sm font-semibold text-red-700">
                <span id="selected-count">0</span> event dipilih
            </span>
        </div>
        <button
            type="button"
            id="btn-bulk-delete"
            class="btn btn-error btn-sm text-white gap-2"
            onclick="confirmBulkDelete()">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            Hapus Terpilih
        </button>
    </div>

    <!-- Hidden Bulk Delete Form -->
    <form id="bulk-delete-form" action="{{ route('admin.events.bulkDelete') }}" method="POST" class="hidden">
        @csrf
        <div id="bulk-delete-ids"></div>
    </form>

    <!-- Table -->
    <div class="card bg-white shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <!-- Checkbox Select All -->
                        <th class="w-12">
                            <input
                                type="checkbox"
                                id="select-all"
                                class="checkbox checkbox-error checkbox-sm"
                                title="Pilih semua"
                                onchange="toggleSelectAll(this)">
                        </th>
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
                        <tr class="hover:bg-gray-50 border-b border-gray-100 event-row" data-id="{{ $event->id }}">
                            <!-- Checkbox per baris -->
                            <td>
                                <input
                                    type="checkbox"
                                    class="checkbox checkbox-error checkbox-sm row-checkbox"
                                    value="{{ $event->id }}"
                                    onchange="updateBulkToolbar()">
                            </td>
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
                            <td colspan="8" class="text-center py-8 text-gray-500">Tidak ada data event ditemukan.</td>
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

<script>
    // Toggle select all checkboxes
    function toggleSelectAll(selectAllCheckbox) {
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        rowCheckboxes.forEach(cb => {
            cb.checked = selectAllCheckbox.checked;
        });
        updateBulkToolbar();
    }

    // Update toolbar visibility & counter
    function updateBulkToolbar() {
        const rowCheckboxes = document.querySelectorAll('.row-checkbox');
        const checkedBoxes  = document.querySelectorAll('.row-checkbox:checked');
        const toolbar       = document.getElementById('bulk-toolbar');
        const counter       = document.getElementById('selected-count');
        const selectAll     = document.getElementById('select-all');

        const count = checkedBoxes.length;
        counter.textContent = count;

        if (count > 0) {
            toolbar.classList.remove('hidden');
            toolbar.classList.add('flex');
        } else {
            toolbar.classList.add('hidden');
            toolbar.classList.remove('flex');
        }

        // Update select-all indeterminate state
        if (count === 0) {
            selectAll.indeterminate = false;
            selectAll.checked = false;
        } else if (count === rowCheckboxes.length) {
            selectAll.indeterminate = false;
            selectAll.checked = true;
        } else {
            selectAll.indeterminate = true;
        }
    }

    // Konfirmasi dan submit bulk delete
    function confirmBulkDelete() {
        const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
        const count = checkedBoxes.length;

        if (count === 0) return;

        if (!confirm(`Apakah Anda yakin ingin menghapus ${count} event yang dipilih?\n\nEvent yang sudah memiliki penjualan tidak akan dihapus.`)) {
            return;
        }

        const form      = document.getElementById('bulk-delete-form');
        const container = document.getElementById('bulk-delete-ids');

        // Kosongkan input lama
        container.innerHTML = '';

        // Tambahkan ID yang dipilih sebagai hidden input
        checkedBoxes.forEach(cb => {
            const input = document.createElement('input');
            input.type  = 'hidden';
            input.name  = 'ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });

        form.submit();
    }
</script>
@endsection
