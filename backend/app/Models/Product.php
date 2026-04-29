<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'venue_id',
        'name',
        'category',
        'price',
        'stock',
        'rating',
        'sold',
        'image',
        'is_rental',
    ];

    protected $casts = [
        'is_rental' => 'boolean',
    ];

    // Atribut rating dan sold sekarang akan diambil langsung dari database.

    // Relasi ke Venue pemilik produk ini
    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    public function reviews()
    {
        return $this->hasMany(ProductReview::class);
    }
}