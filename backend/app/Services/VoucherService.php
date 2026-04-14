<?php

namespace App\Services;

use App\Models\Voucher;
use Carbon\Carbon;

class VoucherService
{
    public function validateVoucher($code, $subtotal)
    {
        $voucher = Voucher::where('code', strtoupper($code))
            ->where('is_active', true)
            ->first();

        if (!$voucher) {
            return ['success' => false, 'code' => 404, 'message' => 'Kode Voucher tidak ditemukan atau tidak aktif.'];
        }

        if ($voucher->expires_at && Carbon::now()->greaterThan($voucher->expires_at)) {
            return ['success' => false, 'code' => 400, 'message' => 'Kode Voucher sudah kadaluarsa.'];
        }

        if ($subtotal < $voucher->min_transaction) {
            return [
                'success' => false, 
                'code' => 400,
                'message' => 'Minimal transaksi untuk voucher ini adalah Rp ' . number_format($voucher->min_transaction, 0, ',', '.')
            ];
        }

        $discount = 0;
        if ($voucher->discount_type === 'percent') {
            $discount = ($subtotal * $voucher->discount_value) / 100;
            if ($voucher->max_discount && $discount > $voucher->max_discount) {
                $discount = $voucher->max_discount;
            }
        } else {
            $discount = $voucher->discount_value;
        }

        if ($discount > $subtotal) {
            $discount = $subtotal;
        }

        return [
            'success' => true,
            'code' => 200,
            'message' => 'Voucher berhasil digunakan!',
            'data' => [
                'code' => $voucher->code,
                'discount' => (int) $discount,
                'type' => $voucher->discount_type
            ]
        ];
    }

    public function publicVouchers()
    {
        return Voucher::where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                      ->orWhere('expires_at', '>', Carbon::now());
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function redeemPoints($user)
    {
        if ($user->points < 1000) {
            return ['success' => false, 'code' => 400, 'message' => 'Poin tidak cukup. Minimal 1000 poin.'];
        }

        $user->decrement('points', 1000);

        $code = 'REWARD-' . strtoupper(substr(md5(uniqid()), 0, 6));

        $voucher = Voucher::create([
            'code' => $code,
            'discount_type' => 'fixed',
            'discount_value' => 10000,
            'min_transaction' => 50000,
            'is_active' => true,
            'created_by' => 1, 
            'expires_at' => Carbon::now()->addDays(30)
        ]);

        return [
            'success' => true, 
            'code' => 200,
            'message' => 'Berhasil redeem poin! Kode voucher: ' . $code,
            'data' => $voucher
        ];
    }

    public function index()
    {
        return Voucher::orderBy('created_at', 'desc')->get();
    }

    public function store(array $data, $userId)
    {
        $data['code'] = strtoupper($data['code']);
        $data['created_by'] = $userId;

        $voucher = Voucher::create($data);

        return ['success' => true, 'code' => 200, 'message' => 'Voucher berhasil dibuat.', 'data' => $voucher];
    }

    public function update($id, array $data)
    {
        $voucher = Voucher::findOrFail($id);
        
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }

        $voucher->update($data);

        return ['success' => true, 'code' => 200, 'message' => 'Voucher berhasil diperbarui.', 'data' => $voucher];
    }

    public function destroy($id)
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->delete();
        return ['success' => true, 'code' => 200, 'message' => 'Voucher dihapus'];
    }

    public function toggleActive($id)
    {
        $voucher = Voucher::findOrFail($id);
        $voucher->is_active = !$voucher->is_active;
        $voucher->save();
        return ['success' => true, 'code' => 200, 'message' => 'Status voucher diubah'];
    }
}
