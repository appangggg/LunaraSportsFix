<?php

namespace App\Models;

// Tambahkan baris ini untuk memanggil Sanctum
use Laravel\Sanctum\HasApiTokens; 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    // Tambahkan HasApiTokens di sini!
    use HasApiTokens, HasFactory, Notifiable; 

    protected $fillable = [
        'name',
        'email',
        'password',
        'customer_phone',
        'google_id',
        'is_admin',
        'role',
        'otp',
        'points',
        'pref_whatsapp_reminder',
        'pref_email_promo',
        'pref_friend_activity',
    ];
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Relasi ke Venue untuk Admin GOR.
     */
    public function venue()
    {
        return $this->hasOne(Venue::class, 'owner_id');
    }
}