<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Jobs\SendWhatsAppTicket;
use App\Notifications\GeneralNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Midtrans\Config;
use Midtrans\Snap;
use Carbon\Carbon;
use Exception;

class BookingService
{
    public function __construct()
    {
        Config::$isSanitized = true;
        Config::$is3ds = true;
        Config::$curlOptions = [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_HTTPHEADER => []
        ];
    }

    public function createBooking(array $data, $userId)
    {
        DB::beginTransaction();
        try {
            $court = Court::where('id', $data['court_id'])->lockForUpdate()->firstOrFail();

            $bentrok = Booking::where('court_id', $data['court_id'])
                ->where('booking_date', $data['booking_date'])
                ->whereIn('status', ['pending', 'paid', 'settlement'])
                ->where(function ($query) use ($data) {
                    foreach ($data['time_slots'] as $slot) {
                        $query->orWhereJsonContains('time_slots', $slot);
                    }
                })
                ->exists();

            if ($bentrok) {
                DB::rollBack();
                return ['success' => false, 'code' => 409, 'message' => 'Waduh, salah satu jam yang kamu pilih sudah di-booking orang. Silakan pilih jam lain!'];
            }

            $calculatedSubtotal = (int) $court->harga * count($data['time_slots']);
            
            $addons = $data['addons'] ?? [];
            $addonsTotal = 0;
            foreach ($addons as &$addon) {
                $product = Product::find($addon['product_id']);
                if ($product) {
                    $addon['price'] = (int) $product->price;
                    $addonsTotal += $addon['price'] * (int) $addon['qty'];
                }
            }
            unset($addon);

            $platformFee = 2500;
            $discountAmount = 0;
            $voucherCode = null;
            $eligibleSubtotal = $calculatedSubtotal + $addonsTotal;

            if (!empty($data['voucher_code'])) {
                $voucher = Voucher::where('code', strtoupper($data['voucher_code']))
                    ->where('is_active', true)
                    ->first();

                if ($voucher && (!$voucher->expires_at || Carbon::now()->lessThanOrEqualTo($voucher->expires_at))) {
                    if ($eligibleSubtotal >= $voucher->min_transaction) {
                        $voucherCode = $voucher->code;
                        if ($voucher->discount_type === 'percent') {
                            $discountAmount = ($eligibleSubtotal * $voucher->discount_value) / 100;
                            if ($voucher->max_discount && $discountAmount > $voucher->max_discount) {
                                $discountAmount = $voucher->max_discount;
                            }
                        } else {
                            $discountAmount = $voucher->discount_value;
                        }
                        if ($discountAmount > $eligibleSubtotal) {
                            $discountAmount = $eligibleSubtotal;
                        }
                    }
                }
            }

            $grossAmount = $calculatedSubtotal + $addonsTotal + $platformFee - (int) $discountAmount;

            $booking = Booking::create([
                'user_id'        => $userId,
                'venue_id'       => $court->venue_id,
                'court_id'       => $data['court_id'],
                'customer_name'  => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'booking_date'   => $data['booking_date'],
                'time_slots'     => $data['time_slots'],
                'subtotal'       => $calculatedSubtotal,
                'admin_fee'      => $platformFee,
                'total_price'    => $grossAmount,
                'payment_method' => $data['payment_method'],
                'status'         => 'pending',
                'addons'         => count($addons) > 0 ? $addons : null,
                'addons_total'   => $addonsTotal,
                'voucher_code'   => $voucherCode,
                'discount'       => $discountAmount,
            ]);

            $snapOrderId = 'LNR-' . uniqid() . '-' . $booking->id;

            // Generate Order untuk addons (Belanja Store) agar tampil di history Belanja
            if (count($addons) > 0) {
                $order = \App\Models\Order::create([
                    'venue_id'       => $court->venue_id,
                    'customer_name'  => $data['customer_name'],
                    'customer_email' => $data['customer_email'],
                    'customer_phone' => $data['customer_phone'],
                    'total_price'    => $addonsTotal,
                    'payment_method' => $data['payment_method'],
                    'status'         => 'unpaid',
                    'snap_order_id'  => $snapOrderId,
                ]);

                foreach ($addons as $addon) {
                    \App\Models\OrderItem::create([
                        'order_id'      => $order->id,
                        'product_id'    => $addon['product_id'],
                        'quantity'      => $addon['qty'],
                        'price'         => $addon['price'],
                    ]);
                }
            }

            DB::commit();

        } catch (Exception $e) {
            DB::rollBack();
            return ['success' => false, 'code' => 500, 'message' => 'Terjadi kesalahan sistem saat memproses booking.'];
        }

        $itemDetails = [
            [
                'id'       => 'COURT-' . $court->id,
                'price'    => $calculatedSubtotal,
                'quantity' => 1,
                'name'     => 'Sewa Lapangan ' . $court->name . ' (' . count($data['time_slots']) . ' Jam)',
            ]
        ];

        if ($discountAmount > 0) {
            $itemDetails[] = [
                'id'       => 'DISCOUNT',
                'price'    => -((int) $discountAmount),
                'quantity' => 1,
                'name'     => 'Diskon Voucher (' . $voucherCode . ')',
            ];
        }

        foreach ($addons as $addon) {
            $itemDetails[] = [
                'id'       => 'ADDON-' . $addon['product_id'],
                'price'    => (int) $addon['price'],
                'quantity' => (int) $addon['qty'],
                'name'     => substr($addon['name'], 0, 50),
            ];
        }

        if ($platformFee > 0) {
            $itemDetails[] = [
                'id'       => 'PLATFORM-FEE',
                'price'    => $platformFee,
                'quantity' => 1,
                'name'     => 'Biaya Layanan Platform',
            ];
        }

        // $snapOrderId sudah di-generate di dalam transaksi DB

        $params = [
            'transaction_details' => [
                'order_id'     => $snapOrderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $booking->customer_name,
                'email'      => $booking->customer_email,
                'phone'      => $booking->customer_phone,
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
            $booking->update(['snap_order_id' => $snapOrderId]);

            if ($booking->customer_phone) {
                $venueName = $court->name ?? 'Lapangan';
                $waMessage = "Menunggu Pembayaran ⏳\n\n"
                           . "Halo *{$booking->customer_name}*,\n"
                           . "Pesanan tiket lapangan di Lunara Sports berhasil dibuat.\n\n"
                           . "🎫 *Order ID:* LNR-{$booking->id}\n"
                           . "📍 *Venue:* {$venueName}\n"
                           . "💰 *Total Tagihan:* Rp" . number_format($grossAmount, 0, ',', '.') . "\n\n"
                           . "Segera selesaikan pembayaran Anda sebelum batas waktu berakhir agar jadwal tidak diambil orang lain.\n\n"
                           . "Abaikan pesan ini jika sudah membayar.";
                SendWhatsAppTicket::dispatch($booking->customer_phone, $waMessage);
            }

            // Notifikasi ke Admin Venue
            $venueOwner = $court->venue->owner ?? null;
            if ($venueOwner) {
                $venueOwner->notify(new \App\Notifications\GeneralNotification([
                    'type' => 'info',
                    'title' => 'Booking Baru Masuk',
                    'message' => 'Pesanan baru dari ' . $booking->customer_name . ' (Menunggu Pembayaran)',
                    'link' => '/admin/transactions'
                ]));
            }

            return ['success' => true, 'code' => 201, 'message' => 'Booking berhasil dibuat.', 'snap_token' => $snapToken, 'data' => $booking];

        } catch (Exception $e) {
            return ['success' => false, 'code' => 500, 'message' => 'Gagal terhubung ke gateway pembayaran: ' . $e->getMessage()];
        }
    }

    public function handleMidtransCallback(array $data)
    {
        $orderId           = $data['order_id'];
        $statusCode        = $data['status_code'];
        $grossAmount       = $data['gross_amount'];
        $transactionStatus = $data['transaction_status'];
        $signatureKey      = $data['signature_key'];

        $hashed = hash("sha512", $orderId.$statusCode.$grossAmount.config('services.midtrans.server_key'));

        if ($hashed !== $signatureKey) {
            return ['success' => false, 'code' => 403, 'message' => 'Invalid Signature!'];
        }

        $parts     = explode('-', $orderId);
        $bookingId = end($parts);
        $booking   = Booking::find($bookingId);

        if (!$booking) {
            return ['success' => false, 'code' => 404, 'message' => 'Booking tidak ditemukan'];
        }

        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($booking->status !== 'paid') {
                $booking->update(['status' => 'paid']);
                $user = User::find($booking->user_id);
                if ($user) {
                    $user->increment('points', 100);
                    $user->notify(new GeneralNotification([
                        'type' => 'success',
                        'title' => 'Pembayaran Berhasil!',
                        'message' => 'Hore! Pembayaran untuk tiket LNR-' . $booking->id . ' telah kami terima. Siap-siap berkeringat!',
                        'link' => '/history'
                    ]));
                }
                
                // Beri notifikasi ke Admin Venue (Owner)
                if ($booking->venue_id) {
                    $venue = Venue::find($booking->venue_id);
                    if ($venue && $venue->owner_id) {
                        $admin = User::find($venue->owner_id);
                        if ($admin) {
                            $admin->notify(new GeneralNotification([
                                'type' => 'info',
                                'title' => 'Booking Baru Diterima!',
                                'message' => 'Tiket LNR-' . $booking->id . ' telah dibayar oleh ' . ($user ? $user->name : 'pelanggan') . '.',
                                'link' => '/admin'
                            ]));
                        }
                    }
                }
            }

            if ($booking->addons && count($booking->addons) > 0) {
                foreach ($booking->addons as $addon) {
                    $product = Product::find($addon['product_id']);
                    if ($product) {
                        $qty = (int) $addon['qty'];
                        if ($product->stock >= $qty) {
                            $product->decrement('stock', $qty);
                        } elseif ($product->stock > 0) {
                            Log::warning('[STOCK_ALERT] Stok tidak cukup pada booking_id=' . $booking->id . ', product_id=' . $product->id . '. Stok tersisa: ' . $product->stock . ', qty dipesan: ' . $qty . '. Stok diarahkan ke 0.');
                            $product->stock = 0;
                            $product->save();
                        } else {
                            Log::warning('[STOCK_ALERT] Produk product_id=' . $product->id . ' stok sudah 0 saat callback booking_id=' . $booking->id . '. Tidak ada pengurangan dilakukan.');
                        }
                    }
                }
                
                // Update Order status menjadi ready_to_pickup jika ada addon yang terkait
                if ($booking->snap_order_id) {
                    \App\Models\Order::where('snap_order_id', $booking->snap_order_id)
                        ->where('status', 'unpaid')
                        ->update(['status' => 'ready_to_pickup']);
                }
            }

            $targetPhone = $booking->customer_phone;
            $timeSlots   = is_array($booking->time_slots)
                ? implode(', ', $booking->time_slots)
                : $booking->time_slots;

            $addonsText = '';
            if ($booking->addons && count($booking->addons) > 0) {
                $addonsText = "\n\n🛍️ *Add-on yang dipesan:*\n";
                foreach ($booking->addons as $addon) {
                    $addonsText .= "- {$addon['name']} x{$addon['qty']}\n";
                }
                $addonsText .= "(Ambil di meja kasir GOR saat tiba)";
            }

            $waMessage = "✅ *PEMBAYARAN BERHASIL*\n\n"
                       . "Halo *{$booking->customer_name}*,\n"
                       . "Tiket lapangan kamu di Lunara Sports sudah terbit! Berikut detailnya:\n\n"
                       . "🎫 *Order ID:* LNR-{$booking->id}\n"
                       . "📅 *Tanggal:* {$booking->booking_date}\n"
                       . "⏰ *Jam:* {$timeSlots}"
                       . $addonsText . "\n\n"
                       . "Tunjukkan pesan ini atau QR Code di website kepada petugas GOR untuk verifikasi kedatangan.\n\n"
                       . "Selamat bermain! 🏸⚽";

            SendWhatsAppTicket::dispatch($targetPhone, $waMessage);
            $this->scheduleFonnteReminders($booking, $booking->court->name ?? 'Lapangan');

            // Notifikasi ke Admin Venue
            $venueOwner = $booking->court->venue->owner ?? null;
            if ($venueOwner) {
                $venueOwner->notify(new \App\Notifications\GeneralNotification([
                    'type' => 'success',
                    'title' => 'Pembayaran Booking Lunas',
                    'message' => 'Pembayaran dari ' . $booking->customer_name . ' telah lunas (LNR-' . $booking->id . ')',
                    'link' => '/admin/transactions'
                ]));
            }

        } elseif ($transactionStatus === 'cancel' || $transactionStatus === 'deny' || $transactionStatus === 'expire') {
            $booking->update(['status' => 'cancelled']);
            if ($booking->snap_order_id) {
                \App\Models\Order::where('snap_order_id', $booking->snap_order_id)->update(['status' => 'unpaid']);
            }
        } elseif ($transactionStatus === 'pending') {
            $booking->update(['status' => 'pending']);
        }

        return ['success' => true, 'code' => 200, 'message' => 'Status booking berhasil diupdate'];
    }

    public function getUserHistory($email)
    {
        $bookings = Booking::with(['court.venue'])
            ->where('customer_email', $email)
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        $now = Carbon::now();
        foreach ($bookings as $booking) {
            $bookingDate = Carbon::parse($booking->booking_date);
            $timeSlots = is_array($booking->time_slots) ? $booking->time_slots : json_decode($booking->time_slots, true);
            if (is_array($timeSlots) && count($timeSlots) > 0) {
                $lastSlot = end($timeSlots);
                $slotTime = Carbon::parse($lastSlot);
                $endTime = $bookingDate->copy()->setTimeFrom($slotTime)->addHour();
                
                if ($now->greaterThan($endTime)) {
                    if (in_array($booking->status, ['paid', 'settled', 'success', 'capture', 'settlement'])) {
                        $booking->update(['status' => 'completed']);
                        $booking->status = 'completed';
                    } elseif ($booking->status === 'pending' || $booking->status === 'unpaid') {
                        $booking->update(['status' => 'expire']);
                        $booking->status = 'expire';
                    }
                }
            }
        }

        return $bookings;
    }

    public function syncPaymentStatus($bookingId, $userEmail)
    {
        $booking = Booking::find($bookingId);

        if (!$booking) {
            return ['success' => false, 'code' => 404, 'message' => 'Booking tidak ditemukan.'];
        }

        if ($booking->customer_email !== $userEmail) {
            return ['success' => false, 'code' => 403, 'message' => 'Akses ditolak.'];
        }

        if ($booking->status === 'paid') {
            return ['success' => true, 'code' => 200, 'already_paid' => true, 'message' => 'Pembayaran sudah dikonfirmasi sebelumnya.', 'data' => $booking];
        }

        $orderIdToCheck = $booking->snap_order_id ?? ('LNR-LUNARASPORTS-' . $booking->id);

        try {
            $authHeader = 'Basic ' . base64_encode(config('services.midtrans.server_key') . ':');
            $httpResponse = Http::withHeaders([
                'Authorization' => $authHeader,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ])->get("https://api.sandbox.midtrans.com/v2/{$orderIdToCheck}/status");

            if ($httpResponse->failed()) {
                return ['success' => false, 'code' => 502, 'message' => 'Gagal terhubung ke server Midtrans. Coba lagi sebentar.'];
            }

            $midtransData      = $httpResponse->json();
            $transactionStatus = $midtransData['transaction_status'] ?? 'unknown';

            if (in_array($transactionStatus, ['capture', 'settlement'])) {
                if ($booking->status !== 'paid') {
                    $booking->update(['status' => 'paid']);
                    $user = User::find($booking->user_id);
                    if ($user) {
                        $user->increment('points', 100);
                        $user->notify(new GeneralNotification([
                            'type' => 'success',
                            'title' => 'Pembayaran Berhasil!',
                            'message' => 'Hore! Pembayaran untuk tiket LNR-' . $booking->id . ' telah disinkronisasi.',
                            'link' => '/history'
                        ]));
                    }

                    if ($booking->customer_phone) {
                        $venueName = $booking->court->name ?? 'Lapangan';
                        
                        $timeSlots = is_array($booking->time_slots) 
                            ? implode(', ', $booking->time_slots) 
                            : $booking->time_slots;
                            
                        $addonsText = '';
                        if ($booking->addons && count($booking->addons) > 0) {
                            $addonsText = "\n\n🛍️ *Add-on yang dipesan:*\n";
                            foreach ($booking->addons as $addon) {
                                $addonsText .= "- {$addon['name']} x{$addon['qty']}\n";
                            }
                            $addonsText .= "(Ambil di meja kasir GOR saat tiba)";
                        }

                        $waMessage = "✅ *PEMBAYARAN BERHASIL (SINKRONISASI)*\n\n"
                                   . "Halo *{$booking->customer_name}*,\n"
                                   . "Tiket lapangan kamu di Lunara Sports sudah terbit! Berikut detailnya:\n\n"
                                   . "🎫 *Order ID:* LNR-{$booking->id}\n"
                                   . "📅 *Tanggal:* {$booking->booking_date}\n"
                                   . "⏰ *Jam:* {$timeSlots}"
                                   . $addonsText . "\n\n"
                                   . "Tunjukkan pesan ini atau QR Code di website kepada petugas GOR untuk verifikasi kedatangan.\n\n"
                                   . "Selamat bermain! 🏸⚽";

                        SendWhatsAppTicket::dispatch($booking->customer_phone, $waMessage);
                        $this->scheduleFonnteReminders($booking, $venueName);
                    }
                    
                    // Notifikasi ke Admin Venue
                    $venueOwner = $booking->court->venue->owner ?? null;
                    if ($venueOwner) {
                        $venueOwner->notify(new \App\Notifications\GeneralNotification([
                            'type' => 'success',
                            'title' => 'Pembayaran Booking Lunas',
                            'message' => 'Pembayaran dari ' . $booking->customer_name . ' telah lunas (LNR-' . $booking->id . ')',
                            'link' => '/admin/transactions'
                        ]));
                    }

                    // Update linked Order status
                    if ($booking->addons && count($booking->addons) > 0 && $booking->snap_order_id) {
                        \App\Models\Order::where('snap_order_id', $booking->snap_order_id)
                            ->where('status', 'unpaid')
                            ->update(['status' => 'ready_to_pickup']);
                    }
                }

                return ['success' => true, 'code' => 200, 'updated' => true, 'message' => '✅ Pembayaran dikonfirmasi! Status booking diperbarui menjadi Lunas.', 'data' => $booking->fresh()];
            }

            return ['success' => true, 'code' => 200, 'updated' => false, 'midtrans_status' => $transactionStatus, 'message' => 'Status pembayaran dari Midtrans: ' . $transactionStatus . '. Belum dikonfirmasi lunas.', 'data' => $booking];

        } catch (Exception $e) {
            Log::error('[SYNC_PAYMENT] Exception untuk booking #' . $booking->id . ': ' . $e->getMessage());
            return ['success' => false, 'code' => 500, 'message' => 'Terjadi kesalahan sistem saat menghubungi payment gateway.'];
        }
    }

    public function forcePaid($bookingId)
    {
        $booking = Booking::find($bookingId);
        if (!$booking) {
            return ['success' => false, 'code' => 404, 'message' => 'Booking not found'];
        }

        if ($booking->status !== 'paid') {
            $booking->update(['status' => 'paid']);
            
            $user = User::find($booking->user_id);
            if ($user) {
                $user->increment('points', 100);
                $user->notify(new GeneralNotification([
                    'type' => 'success',
                    'title' => 'Pembayaran Bypass Lunas',
                    'message' => 'Tiket LNR-' . $booking->id . ' telah di-set Lunas secara manual.',
                    'link' => '/history'
                ]));
            }

            if ($booking->customer_phone) {
                $venueName = $booking->court->name ?? 'Lapangan';
                $waMessage = "✅ *PEMBAYARAN DITERIMA (MANUAL)*\n\n"
                           . "Halo *{$booking->customer_name}*,\n"
                           . "Pembayaran tiket LNR-{$booking->id} telah diverifikasi oleh admin.\n\n"
                           . "Tunjukkan pesan ini di {$venueName} saat jadwal main.\nSelamat bermain!";
                SendWhatsAppTicket::dispatch($booking->customer_phone, $waMessage);
                $this->scheduleFonnteReminders($booking, $venueName);
            }

            // Notifikasi ke Admin Venue
            $venueOwner = $booking->court->venue->owner ?? null;
            if ($venueOwner) {
                $venueOwner->notify(new \App\Notifications\GeneralNotification([
                    'type' => 'success',
                    'title' => 'Pembayaran Booking Lunas',
                    'message' => 'Pembayaran dari ' . $booking->customer_name . ' telah lunas secara manual (LNR-' . $booking->id . ')',
                    'link' => '/admin/transactions'
                ]));
            }

            // Update linked Order status
            if ($booking->addons && count($booking->addons) > 0 && $booking->snap_order_id) {
                \App\Models\Order::where('snap_order_id', $booking->snap_order_id)
                    ->where('status', 'unpaid')
                    ->update(['status' => 'ready_to_pickup']);
            }

            return ['success' => true, 'code' => 200, 'message' => 'Sukses bypass menjadi Paid. Notifikasi terkirim.', 'data' => $booking->fresh()];
        }

        return ['success' => true, 'code' => 200, 'message' => 'Sudah paid sebelumnya.'];
    }

    public function getBookedSlots($courtId, $date)
    {
        $bookings = Booking::where('court_id', $courtId)
            ->where('booking_date', $date)
            ->whereIn('status', ['pending', 'paid', 'settlement'])
            ->get();
            
        $bookedSlots = [];
        foreach ($bookings as $b) {
            $slots = is_array($b->time_slots) ? $b->time_slots : json_decode($b->time_slots, true);
            if ($slots && is_array($slots)) {
                $bookedSlots = array_merge($bookedSlots, $slots);
            }
        }
        
        return array_values(array_unique($bookedSlots));
    }

    private function scheduleFonnteReminders(Booking $booking, $venueName)
    {
        if (!$booking->customer_phone) return;

        $timeSlots = is_array($booking->time_slots) ? $booking->time_slots : json_decode($booking->time_slots, true);
        if (!$timeSlots || !is_array($timeSlots) || count($timeSlots) == 0) return;

        try {
            $firstSlot = $timeSlots[0];
            $lastSlot = end($timeSlots);

            $startDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$booking->booking_date} {$firstSlot}");
            $endDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$booking->booking_date} {$lastSlot}")->addHour();

            $h15 = $startDateTime->copy()->subMinutes(15);
            if ($h15->isFuture()) {
                $msgH15 = "⏰ *Pengingat Main LUNARASPORTS*\n\n"
                        . "Halo *{$booking->customer_name}*,\n"
                        . "Jadwal main kamu di *{$venueName}* akan dimulai dalam 15 menit lagi (Jam {$firstSlot}).\n"
                        . "Siapkan dirimu dan jangan sampai terlambat ya!";
                SendWhatsAppTicket::dispatch($booking->customer_phone, $msgH15, $h15->format('Y-m-d H:i:s'));
            }

            if ($endDateTime->isFuture()) {
                $msgEnd = "🌟 *Selesai Main*\n\n"
                        . "Terima kasih *{$booking->customer_name}* telah bermain di {$venueName} hari ini.\n"
                        . "Bagaimana permainannya? Silakan berikan rating dan ulasan (review) kamu melalui website Lunara Sports di menu Riwayat.\n\n"
                        . "Ditunggu kedatangannya kembali!";
                SendWhatsAppTicket::dispatch($booking->customer_phone, $msgEnd, $endDateTime->format('Y-m-d H:i:s'));
            }
        } catch (Exception $e) {
            Log::error('Fonnte scheduling error: ' . $e->getMessage());
        }
    }
}
