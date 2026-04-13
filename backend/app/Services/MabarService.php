<?php

namespace App\Services;

use App\Models\Mabar;
use App\Models\User;
use Carbon\Carbon;
use App\Notifications\GeneralNotification;

class MabarService
{
    public function getMabars($sport = null)
    {
        $query = Mabar::with(['host:id,name', 'participants' => function($q) {
            $q->select('users.id', 'name')->withPivot('status');
        }])
            ->where('status', 'open')
            ->where('date', '>=', Carbon::today()->toDateString())
            ->orderBy('date', 'asc')
            ->orderBy('created_at', 'desc');

        if ($sport) {
            $query->where('sport_type', $sport);
        }

        $mabars = $query->get();

        $now = Carbon::now();
        $filtered = [];
        foreach ($mabars as $mabar) {
            $mabarDate = Carbon::parse($mabar->date);
            $timeStr = explode('-', $mabar->time)[0];
            $slotTime = Carbon::parse(trim($timeStr));
            $endTime = $mabarDate->copy()->setTimeFrom($slotTime)->addHours(2);

            if ($now->greaterThan($endTime)) {
                if (in_array($mabar->status, ['open', 'full'])) {
                    $mabar->update(['status' => 'completed']);
                }
            } else {
                $filtered[] = $mabar;
            }
        }

        return collect($filtered);
    }

    public function getMyMabars($userId)
    {
        $mabars = Mabar::with(['host:id,name', 'participants' => function($q) {
                $q->select('users.id', 'name', 'email')->withPivot('status');
            }])
            ->where(function ($query) use ($userId) {
                $query->where('user_id', $userId)
                      ->orWhereHas('participants', function($q) use ($userId) {
                          $q->where('users.id', $userId);
                      });
            })
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        $now = Carbon::now();
        $filtered = [];
        foreach ($mabars as $mabar) {
            $mabarDate = Carbon::parse($mabar->date);
            $timeStr = explode('-', $mabar->time)[0];
            $slotTime = Carbon::parse(trim($timeStr));
            $endTime = $mabarDate->copy()->setTimeFrom($slotTime)->addHours(2);

            if ($now->greaterThan($endTime)) {
                if (in_array($mabar->status, ['open', 'full'])) {
                    $mabar->update(['status' => 'completed']);
                }
            } else {
                $filtered[] = $mabar;
            }
        }

        return collect($filtered);
    }

    public function storeMabar(array $data, $userId)
    {
        $mabar = Mabar::create([
            'user_id'          => $userId,
            'title'            => $data['title'],
            'sport_type'       => $data['sport_type'],
            'venue_name'       => $data['venue_name'],
            'date'             => $data['date'],
            'time'             => $data['time'],
            'max_participants' => $data['max_participants'],
            'price_per_person' => $data['price_per_person'],
            'status'           => 'open',
        ]);

        $mabar->load('host:id,name');

        return ['success' => true, 'code' => 201, 'message' => 'Jadwal mabar berhasil dipublikasikan!', 'data' => $mabar];
    }

    public function updateMabar($id, array $data, $userId)
    {
        $mabar = Mabar::find($id);

        if (!$mabar) {
            return ['success' => false, 'code' => 404, 'message' => 'Jadwal mabar tidak ditemukan.'];
        }

        if ($mabar->user_id !== $userId) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda tidak memiliki akses untuk mengubah mabar ini.'];
        }

        $mabar->update([
            'title'            => $data['title'],
            'sport_type'       => $data['sport_type'],
            'venue_name'       => $data['venue_name'],
            'date'             => $data['date'],
            'time'             => $data['time'],
            'max_participants' => $data['max_participants'],
            'price_per_person' => $data['price_per_person'],
        ]);

        $mabar->load('host:id,name');

        return ['success' => true, 'code' => 200, 'message' => 'Jadwal mabar berhasil diperbarui!', 'data' => $mabar];
    }

    public function joinMabar($mabarId, $user)
    {
        $mabar = Mabar::find($mabarId);

        if (!$mabar) {
            return ['success' => false, 'code' => 404, 'message' => 'Jadwal mabar tidak ditemukan.'];
        }

        if ($mabar->status !== 'open') {
            return ['success' => false, 'code' => 400, 'message' => 'Jadwal mabar ini sudah ditutup atau penuh.'];
        }

        if ($mabar->user_id === $user->id) {
            return ['success' => false, 'code' => 400, 'message' => 'Anda adalah host mabar ini, tidak perlu join.'];
        }

        $existingRequest = $mabar->participants()->where('user_id', $user->id)->first();
        if ($existingRequest) {
            return ['success' => false, 'code' => 400, 'message' => 'Anda sudah pernah request join mabar ini.'];
        }

        $mabar->participants()->attach($user->id, ['status' => 'pending']);

        $host = User::find($mabar->user_id);
        if ($host) {
            $host->notify(new GeneralNotification([
                'type' => 'mabar_join',
                'title' => 'Permintaan Join Mabar',
                'message' => $user->name . ' ingin bergabung ke mabar ' . $mabar->title,
                'link' => '/mabar'
            ]));
        }

        return ['success' => true, 'code' => 200, 'message' => 'Request join berhasil dikirim! Menunggu persetujuan host.'];
    }

    public function approveParticipant($mabarId, $userId, $hostId, $action = 'approve')
    {
        $mabar = Mabar::find($mabarId);

        if (!$mabar) {
            return ['success' => false, 'code' => 404, 'message' => 'Jadwal mabar tidak ditemukan.'];
        }

        if ($mabar->user_id !== $hostId) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda tidak memiliki hak untuk mengubah status peserta ini.'];
        }

        if ($action === 'reject') {
            $mabar->participants()->updateExistingPivot($userId, ['status' => 'rejected']);
            
            $participant = User::find($userId);
            if ($participant) {
                $participant->notify(new GeneralNotification([
                    'type' => 'mabar_rejected',
                    'title' => 'Mabar Ditolak',
                    'message' => 'Permintaan bergabung ke mabar ' . $mabar->title . ' ditolak.',
                ]));
            }

            return ['success' => true, 'code' => 200, 'message' => 'Peserta telah ditolak.'];
        }

        $approvedCount = $mabar->participants()->wherePivot('status', 'approved')->count();
        if ($approvedCount >= $mabar->max_participants) {
            $mabar->update(['status' => 'full']);
            return ['success' => false, 'code' => 400, 'message' => 'Mabar sudah penuh!'];
        }

        $mabar->participants()->updateExistingPivot($userId, ['status' => 'approved']);

        if ($approvedCount + 1 >= $mabar->max_participants) {
            $mabar->update(['status' => 'full']);
        }

        $participant = User::find($userId);
        if ($participant) {
            $participant->notify(new GeneralNotification([
                'type' => 'mabar_approved',
                'title' => 'Mabar Disetujui!',
                'message' => 'Permintaan bergabung ke mabar ' . $mabar->title . ' telah disetujui.',
            ]));
        }

        return ['success' => true, 'code' => 200, 'message' => 'Peserta berhasil disetujui!'];
    }

    public function deleteMabar($id, $userId)
    {
        $mabar = Mabar::find($id);

        if (!$mabar) {
            return ['success' => false, 'code' => 404, 'message' => 'Jadwal mabar tidak ditemukan.'];
        }

        if ($mabar->user_id !== $userId) {
            return ['success' => false, 'code' => 403, 'message' => 'Anda tidak memiliki akses untuk menghapus mabar ini.'];
        }

        // Hapus mabar beserta pesertanya
        $mabar->participants()->detach();
        $mabar->delete();

        return ['success' => true, 'code' => 200, 'message' => 'Jadwal mabar berhasil dihapus!'];
    }
}
