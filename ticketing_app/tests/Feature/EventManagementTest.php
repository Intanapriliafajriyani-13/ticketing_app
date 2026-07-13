<?php

use App\Models\User;
use App\Models\Event;
use App\Models\Kategori;
use App\Models\Order;
use App\Models\DetailOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('admin can create event with tickets and image', function () {
    Storage::fake('public');
    
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Kategori::create(['nama' => 'Konser Musik']);
    
    $file = UploadedFile::fake()->image('event.jpg');
    
    $response = $this->actingAs($admin)->post(route('admin.events.store'), [
        'judul' => 'Konser Rock Test',
        'kategori_id' => $category->id,
        'lokasi' => 'Stadion Utama',
        'tanggal_waktu' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'gambar' => $file,
        'deskripsi' => 'Konser rock seru banget.',
        'tikets' => [
            ['tipe' => 'reguler', 'harga' => 100000, 'stok' => 150],
            ['tipe' => 'premium', 'harga' => 250000, 'stok' => 50],
        ]
    ]);
    
    $response->assertRedirect(route('admin.events.index'));
    $response->assertSessionHas('success', 'Event berhasil ditambahkan!');
    
    $this->assertDatabaseHas('events', [
        'judul' => 'Konser Rock Test',
        'lokasi' => 'Stadion Utama',
    ]);
    
    $event = Event::where('judul', 'Konser Rock Test')->first();
    expect($event->tikets)->toHaveCount(2);
    expect($event->gambar)->not->toBe('konser.jpg');
    
    Storage::disk('public')->assertExists($event->gambar);
});

test('admin can list, search, filter, and sort events', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category1 = Kategori::create(['nama' => 'Kategori 1']);
    $category2 = Kategori::create(['nama' => 'Kategori 2']);
    
    $event1 = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $category1->id,
        'judul' => 'Event Alpha',
        'deskripsi' => 'Desc Alpha',
        'lokasi' => 'Jakarta',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(5),
    ]);
    
    $event2 = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $category2->id,
        'judul' => 'Event Beta',
        'deskripsi' => 'Desc Beta',
        'lokasi' => 'Bandung',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(2),
    ]);
    
    // Check list
    $response = $this->actingAs($admin)->get(route('admin.events.index'));
    $response->assertOk();
    $response->assertSee('Event Alpha');
    $response->assertSee('Event Beta');
    
    // Check search
    $response = $this->actingAs($admin)->get(route('admin.events.index', ['search' => 'Alpha']));
    $response->assertSee('Event Alpha');
    $response->assertDontSee('Event Beta');
    
    // Check filter category
    $response = $this->actingAs($admin)->get(route('admin.events.index', ['kategori_id' => $category2->id]));
    $response->assertDontSee('Event Alpha');
    $response->assertSee('Event Beta');
    
    // Check sort desc
    $response = $this->actingAs($admin)->get(route('admin.events.index', ['sort' => 'desc']));
    $response->assertSeeInOrder(['Event Alpha', 'Event Beta']);
    
    // Check sort asc
    $response = $this->actingAs($admin)->get(route('admin.events.index', ['sort' => 'asc']));
    $response->assertSeeInOrder(['Event Beta', 'Event Alpha']);
});

test('admin can update event details and tickets', function () {
    Storage::fake('public');
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Kategori::create(['nama' => 'Category Update']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $category->id,
        'judul' => 'Original Judul',
        'deskripsi' => 'Original Desc',
        'lokasi' => 'Original Lokasi',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(2),
    ]);
    
    $ticket = $event->tikets()->create([
        'tipe' => 'reguler',
        'harga' => 1000,
        'stok' => 10,
    ]);
    
    // Get edit page
    $response = $this->actingAs($admin)->get(route('admin.events.edit', $event));
    $response->assertOk();
    $response->assertSee('Original Judul');
    
    // Update event and add new ticket
    $response = $this->actingAs($admin)->put(route('admin.events.update', $event), [
        'judul' => 'Updated Judul',
        'kategori_id' => $category->id,
        'lokasi' => 'Updated Lokasi',
        'tanggal_waktu' => now()->addDays(3)->format('Y-m-d H:i:s'),
        'deskripsi' => 'Updated Desc',
        'tikets' => [
            ['id' => $ticket->id, 'tipe' => 'reguler', 'harga' => 1500, 'stok' => 12],
            ['tipe' => 'premium', 'harga' => 3000, 'stok' => 5],
        ]
    ]);
    
    $response->assertRedirect(route('admin.events.index'));
    
    $this->assertDatabaseHas('events', [
        'id' => $event->id,
        'judul' => 'Updated Judul',
        'lokasi' => 'Updated Lokasi',
    ]);
    
    $this->assertDatabaseHas('tikets', [
        'id' => $ticket->id,
        'harga' => 1500,
        'stok' => 12,
    ]);
    
    $this->assertDatabaseHas('tikets', [
        'event_id' => $event->id,
        'tipe' => 'premium',
        'harga' => 3000,
        'stok' => 5,
    ]);
});

test('admin can delete event if no tickets sold', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Kategori::create(['nama' => 'Category Delete']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $category->id,
        'judul' => 'Delete Event',
        'deskripsi' => 'To be deleted',
        'lokasi' => 'Stadion',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(2),
    ]);
    
    $ticket = $event->tikets()->create(['tipe' => 'reguler', 'harga' => 1000, 'stok' => 10]);
    
    $response = $this->actingAs($admin)->delete(route('admin.events.destroy', $event));
    $response->assertRedirect(route('admin.events.index'));
    $response->assertSessionHas('success', 'Event berhasil dihapus!');
    
    $this->assertDatabaseMissing('events', ['id' => $event->id]);
    $this->assertDatabaseMissing('tikets', ['id' => $ticket->id]);
});

test('admin cannot delete event if tickets are sold', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Kategori::create(['nama' => 'Category Sold']);
    
    $event = Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $category->id,
        'judul' => 'Event with Sales',
        'deskripsi' => 'Cannot be deleted',
        'lokasi' => 'Stadion',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(2),
    ]);
    
    $ticket = $event->tikets()->create(['tipe' => 'reguler', 'harga' => 100000, 'stok' => 10]);
    
    // Create order to simulate sales
    $order = Order::create([
        'user_id' => $admin->id,
        'event_id' => $event->id,
        'order_date' => now(),
        'total_harga' => 100000,
    ]);
    
    $detailOrder = DetailOrder::create([
        'order_id' => $order->id,
        'tiket_id' => $ticket->id,
        'jumlah' => 1,
        'subtotal_harga' => 100000,
    ]);
    
    // Try to delete event
    $response = $this->actingAs($admin)->delete(route('admin.events.destroy', $event));
    $response->assertRedirect(route('admin.events.index'));
    $response->assertSessionHas('error', 'Event tidak dapat dihapus karena tiket sudah terjual.');
    
    $this->assertDatabaseHas('events', ['id' => $event->id]);
});

test('admin can export events as csv with filters preserved', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $cat1 = Kategori::create(['nama' => 'Export Cat 1']);
    $cat2 = Kategori::create(['nama' => 'Export Cat 2']);

    Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $cat1->id,
        'judul' => 'Export Event Alpha',
        'deskripsi' => 'Desc',
        'lokasi' => 'Jakarta',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(3),
    ]);

    Event::create([
        'user_id' => $admin->id,
        'kategori_id' => $cat2->id,
        'judul' => 'Export Event Beta',
        'deskripsi' => 'Desc',
        'lokasi' => 'Bandung',
        'gambar' => 'konser.jpg',
        'tanggal_waktu' => now()->addDays(5),
    ]);

    // Full export - all events
    $response = $this->actingAs($admin)->get(route('admin.events.export'));
    $response->assertOk();
    $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $content = $response->streamedContent();
    expect($content)->toContain('Export Event Alpha');
    expect($content)->toContain('Export Event Beta');

    // Filtered export - only cat1
    $response = $this->actingAs($admin)->get(route('admin.events.export', ['kategori_id' => $cat1->id]));
    $response->assertOk();
    $content = $response->streamedContent();
    expect($content)->toContain('Export Event Alpha');
    expect($content)->not->toContain('Export Event Beta');
});

test('admin can create event with cropped base64 image', function () {
    Storage::fake('public');
    
    $admin = User::factory()->create(['role' => 'admin']);
    $category = Kategori::create(['nama' => 'Konser Musik']);
    
    // A simple valid 1x1 pixel base64 PNG
    $base64Image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    
    $response = $this->actingAs($admin)->post(route('admin.events.store'), [
        'judul' => 'Cropped Event Test',
        'kategori_id' => $category->id,
        'lokasi' => 'Stadion Utama',
        'tanggal_waktu' => now()->addDays(2)->format('Y-m-d H:i:s'),
        'cropped_gambar' => $base64Image,
        'deskripsi' => 'Konser rock seru banget.',
        'tikets' => [
            ['tipe' => 'reguler', 'harga' => 100000, 'stok' => 150],
        ]
    ]);
    
    $response->assertRedirect(route('admin.events.index'));
    $response->assertSessionHas('success', 'Event berhasil ditambahkan!');
    
    $this->assertDatabaseHas('events', [
        'judul' => 'Cropped Event Test',
        'lokasi' => 'Stadion Utama',
    ]);
    
    $event = Event::where('judul', 'Cropped Event Test')->first();
    expect($event->gambar)->not->toBe('konser.jpg');
    
    Storage::disk('public')->assertExists($event->gambar);
});
