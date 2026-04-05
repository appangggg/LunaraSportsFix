<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_name'    => 'required|string',
            'customer_email'   => 'required|email',
            'customer_phone'   => 'nullable|string',
            'total_price'      => 'required|numeric',
            'items'            => 'required|array|min:1',
            'items.*.id'       => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price'    => 'required|numeric',
        ]);

        $result = $this->orderService->createOrder($request->all());
        
        return response()->json($result, $result['code'] ?? 200);
    }

    public function callback(Request $request)
    {
        $result = $this->orderService->handleMidtransCallback($request->all());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function complete(Request $request, $id)
    {
        $result = $this->orderService->completeOrder($id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function syncPaymentStatus(Request $request, $id)
    {
        $result = $this->orderService->syncPaymentStatus($id, $request->user()->email);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function userHistory(Request $request)
    {
        $orders = $this->orderService->getUserHistory($request->user()->email);

        return response()->json([
            'success' => true,
            'data'    => $orders
        ]);
    }
}