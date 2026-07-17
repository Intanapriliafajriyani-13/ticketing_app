<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'kategori_id',
        'judul',
        'deskripsi',
        'lokasi',
        'gambar',
        'tanggal_waktu',
    ];

    protected $casts = [
        'tanggal_waktu' => 'datetime',
    ];

    public function tikets()
    {
        return $this->hasMany(Tiket::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Get the event status.
     *
     * @return string
     */
    public function getStatusAttribute()
    {
        $now = now();
        $tanggalWaktu = $this->tanggal_waktu;

        if ($tanggalWaktu > $now) {
            return 'Upcoming';
        }

        if ($now >= $tanggalWaktu && $now <= $tanggalWaktu->copy()->addHours(3)) {
            return 'Ongoing';
        }

        return 'Completed';
    }

    /**
     * Check if the event has sales.
     *
     * @return bool
     */
    public function hasSales(): bool
    {
        return $this->orders()->exists();
    }

    /**
     * Scope a query to only include upcoming events.
     */
    public function scopeUpcoming($query)
    {
        return $query->where('tanggal_waktu', '>', now());
    }

    /**
     * Scope a query to only include ongoing events.
     */
    public function scopeOngoing($query)
    {
        return $query->where('tanggal_waktu', '<=', now())
            ->where('tanggal_waktu', '>=', now()->subHours(3));
    }

    /**
     * Scope a query to only include completed events.
     */
    public function scopeCompleted($query)
    {
        return $query->where('tanggal_waktu', '<', now()->subHours(3));
    }

    /**
     * Get the event image URL.
     *
     * @return string
     */
    public function getImageUrlAttribute()
    {
        $gambar = $this->gambar;

        if ($gambar && filter_var($gambar, FILTER_VALIDATE_URL)) {
            return $gambar;
        }

        if ($gambar && file_exists(public_path('storage/' . $gambar))) {
            return asset('storage/' . $gambar);
        }

        return asset('storage/konser.jpg');
    }
}
