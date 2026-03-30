<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id', 'name', 'kategori', 'lokasi', 'phone', 'jarak', 'latitude', 'longitude', 'harga_mulai', 'rating',
        'fasilitas_utama', 'fasilitas_lengkap', 'peraturan', 'status',
        'open_time', 'close_time',  // Jam operasional untuk generate slot booking
    ];

    // Beritahu Laravel bahwa kolom ini berisi array JSON
    protected $casts = [
        'fasilitas_utama'   => 'array',
        'fasilitas_lengkap' => 'array',
        'peraturan'         => 'array',
    ];

    protected $appends = ['rating_display'];

    public function getRatingDisplayAttribute()
    {
        if ($this->rating && $this->rating > 0) {
            return number_format($this->rating, 1);
        }
        // Simple deterministic rating based on ID (range 4.0 to 5.0)
        return number_format(4.0 + (($this->id % 11) / 10), 1);
    }

    // Atribut default — jika kolom belum diisi di DB, gunakan nilai ini
    protected $attributes = [
        'open_time'  => '08:00:00',
        'close_time' => '23:00:00',
    ];

    // Relasi ke User yang memiliki venue ini (Admin Venue)
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    // Relasi ke Lapangan milik venue ini
    public function courts()
    {
        return $this->hasMany(Court::class);
    }

    // Relasi ke Produk/Barang yang dijual di venue ini
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    // Relasi ke Booking transaksi sewa lapangan di venue ini
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    // Relasi ke Order transaksi market/toko di venue ini
    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    // Relasi ke Review ulasan venue ini
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }
}