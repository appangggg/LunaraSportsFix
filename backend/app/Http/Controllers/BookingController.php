<?php

namespace App\Http\Controllers;

use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    protected $bookingService;

    public function __construct(BookingService $bookingService)
    {
        $this->bookingService = $bookingService;
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'court_id'       => 'required|exists:courts,id',
            'customer_name'  => 'required|string|max:255',
            'customer_email' => 'required|email',
            'customer_phone' => 'required|string|max:20',
            'booking_date'   => 'required|date',
            'time_slots'     => 'required|array',
            'subtotal'       => 'required|numeric',
            'total_price'    => 'required|numeric',
            'payment_method' => 'required|string',
            'addons'         => 'nullable|array',
            'addons.*.product_id' => 'required_with:addons|exists:products,id',
            'addons.*.qty'   => 'required_with:addons|integer|min:1',
            'addons.*.price' => 'required_with:addons|numeric',
            'addons.*.name'  => 'required_with:addons|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data pesanan tidak valid atau kurang lengkap.',
                'errors'  => $validator->errors()
            ], 422);
        }

        $result = $this->bookingService->createBooking($request->all(), auth()->id());

        return response()->json($result, $result['code'] ?? 200);
    }

    public function midtransCallback(Request $request)
    {
        $result = $this->bookingService->handleMidtransCallback($request->all());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        $bookings = $this->bookingService->getUserHistory($user->email);

        return response()->json([
            'success' => true,
            'data'    => $bookings
        ]);
    }

    public function syncPaymentStatus(Request $request, $id)
    {
        $result = $this->bookingService->syncPaymentStatus($id, $request->user()->email);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function devForcePaid($id)
    {
        $result = $this->bookingService->forcePaid($id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getBookedSlots(Request $request, $courtId)
    {
        $date = $request->query('date');
        if (!$date) {
            return response()->json(['success' => false, 'message' => 'Date is required.'], 400);
        }

        $bookedSlots = $this->bookingService->getBookedSlots($courtId, $date);
        
        return response()->json(['success' => true, 'data' => $bookedSlots]);
    }
}