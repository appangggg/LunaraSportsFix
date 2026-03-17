<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Order;
use App\Models\User;
use App\Models\Venue;
use App\Models\Court;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Exception;

class SuperAdminService
{
    public function getAnalytics()
    {
        $totalVenues   = Venue::where('status', 'active')->count();
        $totalUsers    = User::where('role', 'user')->count();
        $totalAdmins   = User::where('role', 'admin')->count();

        $bookingRevenue = Booking::whereIn('status', ['paid', 'completed', 'settled', 'capture', 'success'])->sum('total_price');
        $orderRevenue   = Order::where('status', 'completed')->sum('total_price');
        $totalGRV       = $bookingRevenue + $orderRevenue;

        $recentBookings = Booking::where('created_at', '>=', Carbon::now()->subDays(7))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'), DB::raw('SUM(total_price) as revenue'))
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->get();

        return [
            'total_venues'   => $totalVenues,
            'total_users'    => $totalUsers,
            'total_admins'   => $totalAdmins,
            'total_grv'      => (int) $totalGRV,
            'recent_bookings' => $recentBookings,
        ];
    }

    public function getVenues()
    {
        return Venue::with(['owner:id,name,email,avatar'])->withCount(['courts', 'bookings'])->orderBy('created_at', 'desc')->limit(100)->get();
    }

    public function storeVenue(array $data)
    {
        try {
            DB::beginTransaction();

            $venue = Venue::create([
                'name'             => $data['name'],
                'kategori'         => $data['kategori'],
                'lokasi'           => $data['lokasi'],
                'phone'            => $data['phone'] ?? null,
                'harga_mulai'      => 0,
                'rating'           => '0.0',
                'fasilitas_utama'  => [],
                'fasilitas_lengkap'=> [],
                'peraturan'        => [],
                'status'           => 'active',
            ]);

            if (!empty($data['admin_id'])) {
                $admin = User::findOrFail($data['admin_id']);
                if ($admin->role !== 'admin') {
                    $admin->update(['role' => 'admin', 'is_admin' => true]);
                }
            } else {
                $admin = User::create([
                    'name'     => $data['admin_name'],
                    'email'    => $data['admin_email'],
                    'password' => Hash::make($data['admin_password']),
                    'role'     => 'admin',
                    'is_admin' => true,
                ]);
            }

            $venue->update(['owner_id' => $admin->id]);

            DB::commit();

            return [
                'success' => true,
                'code' => 200,
                'message' => "GOR '{$venue->name}' & Admin '{$admin->name}' berhasil dibuat/ditautkan.",
                'data'    => ['venue' => $venue, 'admin' => $admin]
            ];

        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'code' => 500,
                'message' => 'Gagal membuat/menautkan venue dan admin: ' . $e->getMessage(),
            ];
        }
    }

    public function updateVenue($id, array $data)
    {
        $venue = Venue::findOrFail($id);
        $venue->update($data);
        return ['success' => true, 'code' => 200, 'data' => $venue];
    }

    public function toggleVenueStatus($id)
    {
        $venue = Venue::findOrFail($id);
        $venue->status = ($venue->status === 'active') ? 'suspended' : 'active';
        $venue->save();
        return ['success' => true, 'code' => 200, 'message' => "Status GOR diubah menjadi '{$venue->status}'.", 'data' => $venue];
    }

    public function destroyVenue($id)
    {
        $venue = Venue::findOrFail($id);
        
        $adminId = $venue->owner_id;

        Court::where('venue_id', $id)->delete();
        Product::where('venue_id', $id)->delete();
        
        $venue->delete();
        
        if ($adminId) {
            User::where('id', $adminId)->delete();
        }
        
        return ['success' => true, 'code' => 200, 'message' => 'Venue beserta data relasi dan akun admin berhasil dihapus.'];
    }

    public function getUsers($search = null)
    {
        $query = User::whereIn('role', ['user', 'banned'])->orderBy('created_at', 'desc');
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%');
            });
        }
        return $query->paginate(20);
    }

    public function toggleUserBan($id)
    {
        $user = User::findOrFail($id);
        if ($user->role === 'banned') {
            $user->role = 'user';
            $msg = "User '{$user->name}' berhasil di-unban.";
        } else {
            $user->role = 'banned';
            $msg = "User '{$user->name}' berhasil di-ban.";
        }
        $user->save();
        return ['success' => true, 'code' => 200, 'message' => $msg];
    }

    public function getAdmins()
    {
        return User::where('role', 'admin')->with(['venue:id,owner_id,name,lokasi,image'])->orderBy('created_at', 'desc')->limit(100)->get();
    }

    public function storeAdmin(array $data)
    {
        try {
            DB::beginTransaction();

            $admin = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => 'admin',
                'is_admin' => true,
            ]);

            $venue = Venue::create([
                'owner_id'         => $admin->id,
                'name'             => $data['name'],
                'kategori'         => 'Olahraga',
                'lokasi'           => 'Silakan perbarui lokasi di profil GOR',
                'phone'            => null,
                'harga_mulai'      => 0,
                'rating'           => '0.0',
                'fasilitas_utama'  => [],
                'fasilitas_lengkap'=> [],
                'peraturan'        => [],
                'status'           => 'active',
            ]);

            DB::commit();

            return [
                'success' => true,
                'code' => 200,
                'message' => "Akun Admin '{$admin->name}' dan GOR otomatis berhasil dibuat.",
                'data'    => $admin
            ];
        } catch (Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'code' => 500,
                'message' => 'Gagal membuat Admin GOR: ' . $e->getMessage(),
            ];
        }
    }
}
