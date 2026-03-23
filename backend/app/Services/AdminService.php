<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Product;
use App\Models\Venue;
use App\Models\Court;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class AdminService
{
    private function getAdminVenue($user): ?Venue
    {
        return Venue::where('owner_id', $user->id)->first();
    }

    public function getAllBookings($user)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return [];
        }

        Booking::autoExpire();

        return Booking::whereHas('court', function($q) use ($venue) {
            $q->where('venue_id', $venue->id);
        })->with(['court', 'user:id,name,email,avatar,customer_phone'])->orderBy('created_at', 'desc')->limit(100)->get();
    }

    public function verifyTicket($user, $qrData)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue.'];
        }

        $code = str_replace('-LUNARASPORTS', '', $qrData);
        $parts = explode('-', $code);
        $bookingId = end($parts);

        $booking = Booking::with('court')->where('id', $bookingId)->where('venue_id', $venue->id)->first();

        if (!$booking) {
            return ['success' => false, 'code' => 404, 'message' => 'Tiket tidak ditemukan!'];
        }

        if (!in_array($booking->status, ['paid', 'settlement', 'capture'])) {
            return ['success' => false, 'code' => 400, 'message' => "Tiket bermasalah! Status tiket ini: {$booking->status}"];
        }

        $today = Carbon::now()->format('Y-m-d');
        if ($booking->booking_date !== $today) {
            return ['success' => false, 'code' => 400, 'message' => "Tiket ini untuk tanggal {$booking->booking_date}, bukan hari ini!"];
        }

        $timeSlots = is_array($booking->time_slots) ? $booking->time_slots : json_decode($booking->time_slots, true);
        if ($timeSlots && count($timeSlots) > 0) {
            $firstSlot = $timeSlots[0];
            try {
                $startTime = Carbon::createFromFormat('Y-m-d H:i', $today . ' ' . $firstSlot, 'Asia/Makassar');
                $currentTime = Carbon::now('Asia/Makassar');
                
                $diff = $startTime->diffInMinutes($currentTime);
                $isEarly = $currentTime->lessThan($startTime);

                if ($isEarly && $diff > 30) {
                    return ['success' => false, 'code' => 400, 'message' => "Belum waktunya main! Jadwal jam {$firstSlot} WITA."];
                }
            } catch (Exception $e) {
                Log::error('Time validation exception', ['message' => $e->getMessage()]);
            }
        }

        return [
            'success' => true,
            'code' => 200,
            'message' => 'Tiket Valid!',
            'data' => [
                'id'    => 'LNR-' . $booking->id,
                'name'  => $booking->customer_name,
                'venue' => $booking->court->name ?? 'Lapangan',
                'time'  => is_array($booking->time_slots) ? implode(', ', $booking->time_slots) : $booking->time_slots,
            ]
        ];
    }

    public function checkInTicket($user, $bookingIdRaw)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue.'];
        }

        $bookingId = str_replace('LNR-', '', $bookingIdRaw);
        $booking = Booking::where('id', $bookingId)->where('venue_id', $venue->id)->first();

        if ($booking) {
            $booking->update(['status' => 'completed']);
            
            if ($booking->customer_phone) {
                $venueName = $booking->court->name ?? 'Lapangan';
                $waMessage = "🏟️ *Check-In Berhasil*\n\n"
                           . "Halo *{$booking->customer_name}*,\n"
                           . "Tiket LNR-{$booking->id} telah di-scan oleh petugas.\n"
                           . "Selamat berolahraga di {$venueName}!\n\n"
                           . "Jaga sportivitas dan kebersihan lapangan ya.";
                \App\Jobs\SendWhatsAppTicket::dispatch($booking->customer_phone, $waMessage);
            }

            return ['success' => true, 'code' => 200, 'message' => 'Pelanggan berhasil Check-In!'];
        }

        return ['success' => false, 'code' => 400, 'message' => 'Gagal check-in'];
    }

    public function getWeeklyRevenue($user)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return [];
        }

        return Booking::whereHas('court', function($q) use ($venue) {
                $q->where('venue_id', $venue->id);
            })
            ->whereIn('status', ['paid', 'completed'])
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total_price) as total_revenue')
            )
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get();
    }

    public function getCourts($user)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return [];
        }

        return Court::where('venue_id', $venue->id)->get(); 
    }

    public function addCourt($user, array $data, $file)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $imagePath = 'https://placehold.co/600x400/EEEEEE/AAAAAA?text=Venue';
        if ($file) {
            $path = $file->store('courts', 'public');
            $imagePath = asset('storage/' . $path);
        }

        Court::create([
            'venue_id' => $venue->id,
            'name' => $data['name'],
            'type' => $data['type'],
            'harga' => $data['harga'],
            'image' => $imagePath
        ]);

        return ['success' => true, 'code' => 200, 'message' => 'Lapangan baru berhasil ditambahkan!'];
    }

    public function updateCourt($user, $id, array $data, $file)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $court = Court::where('id', $id)->where('venue_id', $venue->id)->first();
        if (!$court) {
            return ['success' => false, 'code' => 404, 'message' => 'Lapangan tidak ditemukan atau bukan milik Anda.'];
        }

        $imagePath = $court->image;
        if ($file) {
            if ($court->image) {
                $oldPath = str_replace(asset('storage') . '/', '', $court->image);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $file->store('courts', 'public');
            $imagePath = asset('storage/' . $path);
        }

        $court->update([
            'name' => $data['name'],
            'type' => $data['type'],
            'harga' => $data['harga'],
            'image' => $imagePath
        ]);

        return ['success' => true, 'code' => 200, 'message' => 'Lapangan berhasil diupdate!', 'data' => $court];
    }

    public function deleteCourt($user, $id)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $court = Court::where('id', $id)->where('venue_id', $venue->id)->first();
        if (!$court) {
            return ['success' => false, 'code' => 404, 'message' => 'Lapangan tidak ditemukan atau bukan milik Anda.'];
        }

        if ($court->image) {
            $oldPath = str_replace(asset('storage') . '/', '', $court->image);
            Storage::disk('public')->delete($oldPath);
        }
        $court->delete();
        return ['success' => true, 'code' => 200, 'message' => 'Lapangan berhasil dihapus.'];
    }

    public function getProducts($user)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return [];
        }

        return Product::orderBy('created_at', 'desc')->where('venue_id', $venue->id)->get();
    }

    public function storeProduct($user, array $data, $file)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $imagePath = null;
        if ($file) {
            $path = $file->store('products', 'public');
            $imagePath = asset('storage/' . $path);
        }

        $product = Product::create([
            'venue_id'  => $venue->id,
            'name'      => $data['name'],
            'category'  => $data['category'],
            'price'     => $data['price'],
            'stock'     => $data['stock'],
            'rating'    => $data['rating'] ?? 0,
            'sold'      => $data['sold'] ?? 0,
            'image'     => $imagePath,
            'is_rental' => filter_var($data['is_rental'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        return ['success' => true, 'code' => 200, 'message' => 'Produk berhasil ditambahkan!', 'data' => $product];
    }

    public function updateProduct($user, $id, array $data, $file)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $product = Product::where('id', $id)->where('venue_id', $venue->id)->first();
        if (!$product) {
            return ['success' => false, 'code' => 404, 'message' => 'Produk tidak ditemukan atau bukan milik Anda.'];
        }

        $imagePath = $product->image;
        if ($file) {
            if ($product->image) {
                $oldPath = str_replace(asset('storage') . '/', '', $product->image);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $file->store('products', 'public');
            $imagePath = asset('storage/' . $path);
        }

        $product->update([
            'name'      => $data['name'],
            'category'  => $data['category'],
            'price'     => $data['price'],
            'stock'     => $data['stock'],
            'rating'    => $data['rating'] ?? 0,
            'sold'      => $data['sold'] ?? 0,
            'image'     => $imagePath,
            'is_rental' => filter_var($data['is_rental'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ]);

        return ['success' => true, 'code' => 200, 'message' => 'Produk berhasil diupdate!', 'data' => $product];
    }

    public function deleteProduct($user, $id)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Akses ditolak.'];
        }

        $product = Product::where('id', $id)->where('venue_id', $venue->id)->first();

        if (!$product) {
            return ['success' => false, 'code' => 404, 'message' => 'Produk tidak ditemukan atau bukan milik Anda.'];
        }

        if ($product->image) {
            $oldPath = str_replace(asset('storage') . '/', '', $product->image);
            Storage::disk('public')->delete($oldPath);
        }
        $product->delete();
        return ['success' => true, 'code' => 200, 'message' => 'Produk berhasil dihapus.'];
    }

    public function toggleRental($user, $id)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Akses ditolak.'];
        }

        $product = Product::where('id', $id)->where('venue_id', $venue->id)->first();
        if (!$product) {
            return ['success' => false, 'code' => 404, 'message' => 'Produk tidak ditemukan atau bukan milik Anda.'];
        }

        $product->is_rental = !$product->is_rental;
        $product->save();

        return ['success' => true, 'code' => 200, 'message' => 'Status rental diupdate.', 'is_rental' => $product->is_rental];
    }

    public function getMyVenue($user)
    {
        $venue = $this->getAdminVenue($user);

        if (!$venue) {
            return ['success' => false, 'code' => 404, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        return ['success' => true, 'code' => 200, 'data' => $venue->load('courts')];
    }

    public function updateMyVenue($user, array $data, $file)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $imagePath = $venue->image;
        if ($file) {
            if ($venue->image) {
                $oldPath = str_replace(asset('storage') . '/', '', $venue->image);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $file->store('venues', 'public');
            $imagePath = asset('storage/' . $path);
        }

        $fasilitas_utama = !empty($data['fasilitas_utama'])
            ? array_map('trim', explode(',', $data['fasilitas_utama'])) 
            : $venue->fasilitas_utama;
            
        $peraturan = !empty($data['peraturan'])
            ? array_map('trim', explode(',', $data['peraturan'])) 
            : $venue->peraturan;

        $venue->update([
            'name' => $data['name'],
            'kategori' => $data['kategori'],
            'lokasi' => $data['lokasi'],
            'phone' => $data['phone'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'image' => $imagePath,
            'fasilitas_utama' => $fasilitas_utama,
            'peraturan' => $peraturan,
        ]);

        return ['success' => true, 'code' => 200, 'message' => 'Profil venue berhasil diperbarui!', 'data' => $venue];
    }

    public function updateVenueHours($user, array $data)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 404, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        try {
            $open = Carbon::parse($data['open_time'])->format('H:i:s');
            $close = Carbon::parse($data['close_time'])->format('H:i:s');
            
            if ($close <= $open) {
                return ['success' => false, 'code' => 422, 'message' => 'Jam tutup harus lebih besar dari jam buka.'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'code' => 422, 'message' => 'Format jam tidak valid.'];
        }

        $venue->update([
            'open_time'  => $open,
            'close_time' => $close,
        ]);

        return ['success' => true, 'code' => 200, 'message' => 'Jam operasional berhasil diperbarui!', 'data' => $venue];
    }

    public function getOrders($user)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $orders = Order::with(['items.product'])
            ->where('venue_id', $venue->id)
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return ['success' => true, 'code' => 200, 'data' => $orders];
    }

    public function completeOrder($user, $id)
    {
        $venue = $this->getAdminVenue($user);
        if (!$venue) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda belum memiliki venue terdaftar.'];
        }

        $order = Order::where('id', $id)->where('venue_id', $venue->id)->first();
        if (!$order) {
            return ['success' => false, 'code' => 404, 'message' => 'Order tidak ditemukan atau bukan milik venue Anda.'];
        }

        if (!in_array($order->status, ['ready_to_pickup', 'paid', 'unpaid'])) {
            return ['success' => false, 'code' => 400, 'message' => 'Pesanan tidak bisa diselesaikan. Status saat ini: ' . $order->status];
        }

        if ($order->status === 'unpaid') {
            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $qty = (int) $item->quantity;
                    if ($product->stock >= $qty) {
                        $product->decrement('stock', $qty);
                    } elseif ($product->stock > 0) {
                        $product->stock = 0;
                        $product->save();
                    }
                }
            }
        }

        $order->status = 'completed';
        $order->save();

        return ['success' => true, 'code' => 200, 'message' => 'Pesanan ditandai selesai.'];
    }
}
