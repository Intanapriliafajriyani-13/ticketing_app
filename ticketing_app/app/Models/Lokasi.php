<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lokasi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'lokasis';

    protected $fillable = [
        'nama_lokasi',
        'aktif',
    ];

    /**
     * The attributes that should be mutated to dates.
     */
    protected $dates = ['deleted_at'];

    /**
     * Scope to get only active locations.
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', 'Y');
    }
}
