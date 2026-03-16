<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ProfileService;
use App\Models\Venue;
use App\Services\VoucherService;

class HomeController extends Controller
{
    protected $profileService;
    protected $voucherService;

    public function __construct(ProfileService $profileService, VoucherService $voucherService)
    {
        $this->profileService = $profileService;
        $this->voucherService = $voucherService;
    }

    public function getHomeData(Request $request)
    {
        // 1. Get User Profile
        $user = $this->profileService->getProfile($request->user());

        // 2. Get Popular Venues
        $venues = Venue::with('courts')
            ->where('status', 'active')
            ->withCount('bookings')
            ->orderByDesc('bookings_count')
            ->orderByDesc('rating')
            ->limit(3)
            ->get();

        // 3. Get Public Vouchers
        $vouchers = $this->voucherService->publicVouchers();

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $user,
                'venues' => $venues,
                'vouchers' => $vouchers
            ]
        ], 200);
    }
}
