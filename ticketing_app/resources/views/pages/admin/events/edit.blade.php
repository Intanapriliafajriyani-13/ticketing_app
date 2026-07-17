@extends('layouts.admin_layouts')

@section('title', 'Edit Event')

@section('content')
<!-- Cropper.js CSS -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.css">

<div class="space-y-6">
    <!-- Back Button -->
    <div>
        <a href="{{ route('admin.events.index') }}" class="btn btn-outline">
            ← Kembali ke Daftar Event
        </a>
    </div>

    <!-- Warning Alert if event has sales -->
    @if($hasSales)
    <div class="alert alert-warning shadow-lg">
        <div>
            <span>⚠️ <strong>Event ini sudah memiliki penjualan tiket.</strong> Beberapa field mungkin tidak dapat diubah.</span>
        </div>
    </div>
    @endif

    <!-- Form Card -->
    <div class="card bg-white shadow-sm border border-gray-100 p-6">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Event</h2>

        <form action="{{ route('admin.events.update', $event) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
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

            <!-- Event Fields Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Judul Event -->
                <div class="space-y-2">
                    <label for="judul" class="block">
                        <span class="text-sm font-medium">Judul Event</span>
                        <span class="text-error">*</span>
                    </label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul', $event->judul) }}" required class="input input-bordered w-full">
                </div>

                <!-- Kategori Dropdown -->
                <div class="space-y-2">
                    <label for="kategori_id" class="block">
                        <span class="text-sm font-medium">Kategori</span>
                        <span class="text-error">*</span>
                    </label>
                    <select id="kategori_id" name="kategori_id" required class="select select-bordered w-full">
                        <option value="" disabled>Pilih Kategori</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('kategori_id', $event->kategori_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Lokasi Dropdown -->
                <div class="space-y-2">
                    <label for="lokasi" class="block">
                        <span class="text-sm font-medium">Lokasi</span>
                        <span class="text-error">*</span>
                    </label>
                    <select id="lokasi" name="lokasi" required class="select select-bordered w-full">
                        <option value="" disabled>Pilih Lokasi</option>
                        @foreach($lokasis as $lok)
                            <option value="{{ $lok->nama_lokasi }}"
                                {{ old('lokasi', $event->lokasi) == $lok->nama_lokasi ? 'selected' : '' }}>
                                {{ $lok->nama_lokasi }}
                            </option>
                        @endforeach
                    </select>
                    @if($lokasis->isEmpty())
                        <span class="text-xs text-warning block">⚠ Belum ada data lokasi. Silakan tambah lokasi terlebih dahulu.</span>
                    @endif
                </div>

                <!-- Tanggal & Waktu -->
                <div class="space-y-2">
                    <label for="tanggal_waktu" class="block">
                        <span class="text-sm font-medium">Tanggal & Waktu</span>
                        <span class="text-error">*</span>
                        @if($hasSales)
                            <span class="text-xs text-warning block font-normal">(Tidak dapat diubah karena tiket sudah terjual)</span>
                        @endif
                    </label>
                    <input type="datetime-local" id="tanggal_waktu" name="tanggal_waktu" 
                        value="{{ old('tanggal_waktu', \Carbon\Carbon::parse($event->tanggal_waktu)->format('Y-m-d\TH:i')) }}" 
                        required 
                        {{ $hasSales ? 'readonly' : '' }}
                        class="input input-bordered w-full {{ $hasSales ? 'bg-gray-100 cursor-not-allowed' : '' }}">
                </div>

                <!-- Gambar Section -->
                <div class="space-y-2">
                    <label for="gambar" class="block">
                        <span class="text-sm font-medium">Gambar Event</span>
                    </label>
                    <div class="flex items-center gap-4 mb-2">
                        <img src="{{ $event->image_url }}" alt="Current Image" class="w-20 h-20 object-cover rounded-lg border">
                        <div>
                            <span class="text-xs text-gray-500 block">Gambar saat ini</span>
                            <span class="text-xs text-gray-500 font-semibold block">{{ basename($event->gambar) }}</span>
                        </div>
                    </div>
                    <input type="file" id="gambar" name="gambar" accept="image/*" class="file-input file-input-bordered w-full">
                    <span class="text-xs text-gray-500 block">Kosongkan jika tidak ingin mengubah gambar. Maksimal 2MB (Format: JPG, JPEG, PNG)</span>
                    <input type="hidden" name="cropped_gambar" id="cropped_gambar">
                </div>

                <!-- New Image Preview Container -->
                <div class="space-y-2 flex flex-col justify-end">
                    <div id="imagePreviewContainer" class="hidden border border-gray-200 rounded-lg p-2 max-w-xs bg-gray-50">
                        <span class="text-xs text-gray-500 block mb-1">Preview Gambar Baru:</span>
                        <img id="imagePreview" src="#" alt="Preview" class="h-32 object-cover rounded-md">
                    </div>
                </div>

                <!-- Deskripsi (Span 2 Columns) -->
                <div class="space-y-2 md:col-span-2">
                    <label for="deskripsi" class="block">
                        <span class="text-sm font-medium">Deskripsi Event</span>
                        <span class="text-error">*</span>
                    </label>
                    <textarea id="deskripsi" name="deskripsi" rows="5" required class="textarea textarea-bordered w-full">{{ old('deskripsi', $event->deskripsi) }}</textarea>
                </div>
            </div>

            <!-- Tickets Divider -->
            <div class="border-t border-gray-100 pt-6">
                <div class="flex justify-between items-center mb-6">
                    <h3 class="text-xl font-bold text-gray-800">Manajemen Tiket</h3>
                    <button type="button" id="btnAddTicket" class="btn btn-secondary btn-sm">
                        + Tambah Tiket
                    </button>
                </div>

                <!-- Tickets Container -->
                <div id="ticketsContainer" class="space-y-4">
                    <!-- Dynamic Ticket Cards Rendered Here -->
                </div>
            </div>

            <!-- Submit Button -->
            <div class="border-t border-gray-100 pt-6 flex justify-end">
                <button type="submit" class="btn btn-primary btn-wide">Perbarui Event</button>
            </div>
        </form>
    </div>
</div>

<!-- Cropper.js Script -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js"></script>

<!-- Cropper Modal -->
<dialog id="cropperModal" class="modal">
    <div class="modal-box max-w-2xl bg-white p-6 rounded-xl border border-gray-100 shadow-xl">
        <h3 class="font-bold text-lg text-gray-800 mb-4">Potong Gambar Event</h3>
        <div class="overflow-hidden bg-black flex justify-center items-center rounded-lg" style="height: 350px;">
            <img id="cropperImage" src="" alt="To Crop" style="max-height: 100%; max-width: 100%;">
        </div>
        <div class="modal-action flex justify-end gap-2 mt-4">
            <button type="button" class="btn btn-outline" id="btnCancelCrop">Batal</button>
            <button type="button" id="btnCropConfirm" class="btn btn-primary">Potong & Simpan</button>
        </div>
    </div>
</dialog>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fileInput = document.getElementById('gambar');
        const previewContainer = document.getElementById('imagePreviewContainer');
        const previewImage = document.getElementById('imagePreview');

        const croppedGambarInput = document.getElementById('cropped_gambar');
        const cropperModal = document.getElementById('cropperModal');
        const cropperImage = document.getElementById('cropperImage');
        const btnCancelCrop = document.getElementById('btnCancelCrop');
        const btnCropConfirm = document.getElementById('btnCropConfirm');
        let cropper = null;

        // Image Preview Handler
        fileInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    cropperImage.src = e.target.result;
                    cropperModal.showModal();
                    
                    if (cropper) {
                        cropper.destroy();
                    }
                    
                    cropper = new Cropper(cropperImage, {
                        aspectRatio: 16 / 9,
                        viewMode: 1,
                        autoCropArea: 1,
                        responsive: true,
                        restore: false,
                        checkCrossOrigin: false
                    });
                }
                reader.readAsDataURL(file);
            } else {
                previewContainer.classList.add('hidden');
                croppedGambarInput.value = '';
            }
        });

        // Cancel cropping
        btnCancelCrop.addEventListener('click', function() {
            if (cropper) {
                cropper.destroy();
                cropper = null;
            }
            fileInput.value = '';
            croppedGambarInput.value = '';
            previewContainer.classList.add('hidden');
            cropperModal.close();
        });

        // Confirm cropping
        btnCropConfirm.addEventListener('click', function() {
            if (cropper) {
                const canvas = cropper.getCroppedCanvas({
                    width: 800,
                    height: 450,
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high'
                });
                
                const base64Image = canvas.toDataURL('image/jpeg', 0.9);
                croppedGambarInput.value = base64Image;
                
                previewImage.src = base64Image;
                previewContainer.classList.remove('hidden');
                
                cropper.destroy();
                cropper = null;
                cropperModal.close();
            }
        });

        // Dynamic Ticket Form Handler
        const container = document.getElementById('ticketsContainer');
        const btnAddTicket = document.getElementById('btnAddTicket');
        let ticketCount = 0;

        const existingTickets = @json($event->tikets);
        const hasSales = @json($hasSales);

        function addTicketCard(type = 'reguler', harga = '', stok = '', id = null) {
            const index = ticketCount;
            ticketCount++;

            const isLocked = id !== null && hasSales;

            const card = document.createElement('div');
            card.className = 'ticket-card card bg-gray-50 border border-gray-200 p-4 relative space-y-4';
            card.id = `ticket_card_${index}`;

            card.innerHTML = `
                <input type="hidden" name="tikets[${index}][id]" value="${id || ''}">
                <div class="flex justify-between items-center border-b border-gray-200 pb-2">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-gray-700">Tiket #${ticketCount}</span>
                        ${isLocked ? '<span class="badge badge-warning text-xs text-white">Sudah Terjual</span>' : ''}
                    </div>
                    ${isLocked ? '' : `
                        <button type="button" class="btn btn-xs btn-remove-ticket btn-error text-white" data-card-id="ticket_card_${index}">
                            Hapus
                        </button>
                    `}
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <!-- Tipe Tiket -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Tipe Tiket</span>
                            <span class="text-error">*</span>
                        </label>
                        <select name="tikets[${index}][tipe]" required class="select select-bordered w-full bg-white">
                            <option value="reguler" ${type === 'reguler' ? 'selected' : ''}>Reguler</option>
                            <option value="premium" ${type === 'premium' ? 'selected' : ''}>Premium</option>
                        </select>
                    </div>

                    <!-- Harga -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Harga</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][harga]" value="${harga}" min="0" required class="input input-bordered w-full bg-white" placeholder="Contoh: 150000">
                    </div>

                    <!-- Stok -->
                    <div class="space-y-2">
                        <label class="block">
                            <span class="text-sm font-medium">Stok</span>
                            <span class="text-error">*</span>
                        </label>
                        <input type="number" name="tikets[${index}][stok]" value="${stok}" min="0" required class="input input-bordered w-full bg-white" placeholder="Contoh: 100">
                    </div>
                </div>
            `;

            container.appendChild(card);
            updateRemoveButtons();
            reindexTickets();
        }

        // Load existing tickets
        if (existingTickets && existingTickets.length > 0) {
            existingTickets.forEach(ticket => {
                addTicketCard(ticket.tipe, ticket.harga, ticket.stok, ticket.id);
            });
        } else {
            // Add 1 default ticket if none exist
            addTicketCard('reguler');
        }

        btnAddTicket.addEventListener('click', () => {
            addTicketCard('premium');
        });

        // Event delegation for removal
        container.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('btn-remove-ticket')) {
                const cardId = e.target.getAttribute('data-card-id');
                const card = document.getElementById(cardId);
                if (card) {
                    card.remove();
                    updateRemoveButtons();
                    reindexTickets();
                }
            }
        });

        function updateRemoveButtons() {
            const cards = container.getElementsByClassName('ticket-card');
            const removeButtons = container.getElementsByClassName('btn-remove-ticket');
            
            // Hide delete if only 1 ticket left
            if (cards.length <= 1) {
                if (removeButtons[0]) removeButtons[0].style.display = 'none';
            } else {
                for (let btn of removeButtons) {
                    btn.style.display = 'inline-flex';
                }
            }
        }

        function reindexTickets() {
            const cards = container.getElementsByClassName('ticket-card');
            Array.from(cards).forEach((card, idx) => {
                // Update header label
                const label = card.querySelector('.font-bold');
                if (label) label.textContent = `Tiket #${idx + 1}`;
                
                // Update inputs name attribute
                const inputs = card.querySelectorAll('[name]');
                inputs.forEach(input => {
                    const name = input.getAttribute('name');
                    const updatedName = name.replace(/tikets\[\d+\]/, `tikets[${idx}]`);
                    input.setAttribute('name', updatedName);
                });

                // Update btn dataset
                const removeBtn = card.querySelector('.btn-remove-ticket');
                if (removeBtn) {
                    removeBtn.setAttribute('data-card-id', card.id);
                }
            });
            ticketCount = cards.length;
        }
    });
</script>
@endsection
