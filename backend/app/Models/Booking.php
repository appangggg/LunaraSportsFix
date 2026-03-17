<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'venue_id', 'court_id', 'customer_name', 'customer_email', 'customer_phone',
        'booking_date', 'time_slots', 'subtotal', 'admin_fee',
        'voucher_code', 'discount',
        'total_price', 'payment_method', 'status', 'addons', 'addons_total',
        'snap_order_id', 'is_reviewed' // Disimpan agar sync status ke Midtrans bisa dilakukan
    ];

    protected $casts = [
        'time_slots' => 'array',
        'addons'     => 'array',
    ];

    public function court()
    {
        return $this->belongsTo(Court::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class);
    }

    /**
     * Otomatis membatalkan (hangus) tiket yang sudah lewat waktunya
     */
    public static function autoExpire()
    {
        $today = \Carbon\Carbon::today()->toDateString();
        // [FIX CRITICAL-5] Gunakan bulk update untuk mencegah N+1 query problem
        self::whereIn('status', ['pending', 'paid'])
            ->where('booking_date', '<', $today)
            ->update(['status' => 'expired']);
    }
}