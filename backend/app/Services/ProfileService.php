<?php

namespace App\Services;

use App\Models\User;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    public function getPublicProfile($id)
    {
        return User::select('id', 'name', 'avatar', 'created_at', 'role')
            ->withCount(['mabars as hosted_mabars_count'])
            ->findOrFail($id);
    }

    public function getProfile($user)
    {
        // Booking::autoExpire() has been moved to routes/console.php schedule

        $validStatuses = ['paid', 'settled', 'success', 'completed', 'capture'];
        $bookings = Booking::where(function($query) use ($user) {
                $query->where('user_id', $user->id)
                      ->orWhere('customer_email', $user->email);
            })
            ->whereIn('status', $validStatuses)
            ->with(['court.venue'])
            ->get();

        $total_matches = $bookings->count();
        $total_hours_played = 0;
        $total_calories = 0;
        $sport_counts = [];

        foreach ($bookings as $b) {
            $slots = is_string($b->time_slots) ? json_decode($b->time_slots, true) : $b->time_slots;
            $hours = is_array($slots) ? count($slots) : 0;
            $total_hours_played += $hours;

            $type = ($b->court && $b->court->type) ? $b->court->type : 'Default';
            if (!isset($sport_counts[$type])) {
                $sport_counts[$type] = 0;
            }
            $sport_counts[$type]++;

            $calPerHour = 350; 
            if (stripos($type, 'Futsal') !== false || stripos($type, 'Mini Soccer') !== false) {
                $calPerHour = 450;
            } elseif (stripos($type, 'Badminton') !== false) {
                $calPerHour = 400;
            } elseif (stripos($type, 'Basket') !== false) {
                $calPerHour = 500;
            }
            $total_calories += ($hours * $calPerHour);
        }
        
        $total_points = $user->points;

        arsort($sport_counts); 
        $favorite_sports = array_keys(array_slice($sport_counts, 0, 2)); 
        if (empty($favorite_sports)) {
            $favorite_sports = ['Futsal', 'Badminton']; 
        }

        $badges = [];
        if ($total_matches > 0) {
            $badges[] = ['name' => 'First Match', 'icon' => 'Activity', 'color' => 'blue'];
        }
        if ($total_hours_played >= 10) {
            $badges[] = ['name' => 'Hard Worker', 'icon' => 'Flame', 'color' => 'orange'];
        }
        if ($total_points >= 1000) {
            $badges[] = ['name' => 'Sultan Poin', 'icon' => 'Trophy', 'color' => 'gold'];
        }
        
        while (count($badges) < 3) {
            $badges[] = ['name' => 'Misi Terkunci', 'icon' => 'Lock', 'color' => 'gray', 'locked' => true];
        }

        $today = Carbon::today()->toDateString();
        $active_tickets_query = Booking::where(function($query) use ($user) {
                $query->where('user_id', $user->id)
                      ->orWhere('customer_email', $user->email);
            })
            ->whereIn('status', ['pending', 'paid', 'settled', 'success', 'capture'])
            ->where('booking_date', '>=', $today)
            ->with(['court.venue'])
            ->orderBy('booking_date', 'asc')
            ->orderBy('created_at', 'desc')
            ->get();

        $now = Carbon::now();
        $active_tickets = [];
        foreach ($active_tickets_query as $booking) {
            $bookingDate = Carbon::parse($booking->booking_date);
            $timeSlots = is_array($booking->time_slots) ? $booking->time_slots : json_decode($booking->time_slots, true);
            if (is_array($timeSlots) && count($timeSlots) > 0) {
                $lastSlot = end($timeSlots);
                $slotTime = Carbon::parse($lastSlot);
                $endTime = $bookingDate->copy()->setTimeFrom($slotTime)->addHour();
                
                if ($now->greaterThan($endTime)) {
                    // Update status just in case it wasn't caught by History
                    if ($booking->status === 'pending' || $booking->status === 'unpaid') {
                        $booking->update(['status' => 'expire']);
                    } else {
                        $booking->update(['status' => 'completed']);
                    }
                } else {
                    $active_tickets[] = $booking;
                }
            } else {
                $active_tickets[] = $booking;
            }
        }

        $userData = $user->toArray();
        $userData['total_matches'] = $total_matches;
        $userData['total_hours_played'] = $total_hours_played;
        $userData['total_calories'] = $total_calories;
        $userData['total_points'] = $total_points;
        $userData['active_tickets'] = $active_tickets;
        $userData['favorite_sports'] = $favorite_sports;
        $userData['badges'] = $badges;

        return $userData;
    }

    public function updateProfile($user, array $data)
    {
        $user->name = $data['name'];
        $user->email = $data['email'];
        if (isset($data['customer_phone'])) {
            $user->customer_phone = $data['customer_phone'];
        }
        $user->save();

        return ['success' => true, 'code' => 200, 'message' => 'Profil berhasil diperbarui.', 'data' => $user];
    }

    public function updateNotifications($user, array $data)
    {
        $user->pref_whatsapp_reminder = filter_var($data['pref_whatsapp_reminder'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $user->pref_email_promo = filter_var($data['pref_email_promo'] ?? true, FILTER_VALIDATE_BOOLEAN);
        $user->pref_friend_activity = filter_var($data['pref_friend_activity'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $user->save();

        return ['success' => true, 'code' => 200, 'message' => 'Preferensi notifikasi berhasil disimpan.', 'data' => $user];
    }

    public function updateAvatar($user, $file)
    {
        if ($file) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $path = $file->store('avatars', 'public');
            $user->avatar = $path;
            $user->save();
        }

        return ['success' => true, 'code' => 200, 'message' => 'Foto profil berhasil diperbarui.', 'avatar_url' => asset('storage/' . $user->avatar)];
    }

    public function deleteAvatar($user)
    {
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = null;
        $user->save();

        return ['success' => true, 'code' => 200, 'message' => 'Foto profil berhasil dihapus.'];
    }

    public function updatePassword($user, $currentPassword, $newPassword)
    {
        if (!Hash::check($currentPassword, $user->password)) {
            return ['success' => false, 'code' => 400, 'message' => 'Kata sandi saat ini salah.'];
        }

        $user->password = Hash::make($newPassword);
        $user->save();

        return ['success' => true, 'code' => 200, 'message' => 'Kata sandi berhasil diubah.'];
    }
}
