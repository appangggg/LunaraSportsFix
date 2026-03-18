<?php

namespace App\Http\Controllers;

use App\Services\AdminService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    protected $adminService;

    public function __construct(AdminService $adminService)
    {
        $this->adminService = $adminService;
    }

    public function getAllBookings(Request $request)
    {
        $bookings = $this->adminService->getAllBookings($request->user());
        return response()->json(['success' => true, 'data' => $bookings]);
    }

    public function verifyTicket(Request $request)
    {
        $result = $this->adminService->verifyTicket($request->user(), $request->qr_code);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function checkInTicket(Request $request)
    {
        $result = $this->adminService->checkInTicket($request->user(), $request->booking_id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getWeeklyRevenue(Request $request)
    {
        $revenue = $this->adminService->getWeeklyRevenue($request->user());
        return response()->json(['success' => true, 'data' => $revenue]);
    }

    public function getCourts(Request $request)
    {
        $courts = $this->adminService->getCourts($request->user());
        return response()->json(['success' => true, 'data' => $courts]);
    }

    public function addCourt(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'type' => 'required|string',
            'harga' => 'required|numeric'
        ]);

        $result = $this->adminService->addCourt($request->user(), $request->all(), $request->file('image'));
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateCourt(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string',
            'type' => 'required|string',
            'harga' => 'required|numeric'
        ]);

        $result = $this->adminService->updateCourt($request->user(), $id, $request->all(), $request->file('image'));
        return response()->json($result, $result['code'] ?? 200);
    }

    public function deleteCourt(Request $request, $id)
    {
        $result = $this->adminService->deleteCourt($request->user(), $id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getProducts(Request $request)
    {
        $result = $this->adminService->getProducts($request->user());
        if (is_array($result) && isset($result['success']) && !$result['success']) {
            return response()->json($result, $result['code'] ?? 400);
        }
        return response()->json(['success' => true, 'data' => $result]);
    }

    public function storeProduct(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'category'  => 'required|string',
            'price'     => 'required|numeric|min:0',
            'stock'     => 'required|integer|min:0',
            'rating'    => 'nullable|numeric|min:0|max:5',
            'sold'      => 'nullable|integer|min:0',
            'image'     => 'nullable|image|max:2048',
            'is_rental' => 'boolean',
        ]);

        $result = $this->adminService->storeProduct($request->user(), $request->all(), $request->file('image'));
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateProduct(Request $request, $id)
    {
        $request->validate([
            'name'      => 'required|string|max:255',
            'category'  => 'required|string',
            'price'     => 'required|numeric|min:0',
            'stock'     => 'required|integer|min:0',
            'rating'    => 'nullable|numeric|min:0|max:5',
            'sold'      => 'nullable|integer|min:0',
            'image'     => 'nullable|image|max:2048',
            'is_rental' => 'boolean',
        ]);

        $result = $this->adminService->updateProduct($request->user(), $id, $request->all(), $request->file('image'));
        return response()->json($result, $result['code'] ?? 200);
    }

    public function deleteProduct(Request $request, $id)
    {
        $result = $this->adminService->deleteProduct($request->user(), $id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function toggleRental(Request $request, $id)
    {
        $result = $this->adminService->toggleRental($request->user(), $id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getMyVenue(Request $request)
    {
        $result = $this->adminService->getMyVenue($request->user());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateMyVenue(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'kategori' => 'required|string',
            'lokasi' => 'required|string',
            'phone' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $result = $this->adminService->updateMyVenue($request->user(), $request->all(), $request->file('image'));
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateVenueHours(Request $request)
    {
        $request->validate([
            'open_time'  => 'required',
            'close_time' => 'required',
        ]);

        $result = $this->adminService->updateVenueHours($request->user(), $request->all());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getOrders(Request $request)
    {
        $result = $this->adminService->getOrders($request->user());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function completeOrder(Request $request, $id)
    {
        $result = $this->adminService->completeOrder($request->user(), $id);
        return response()->json($result, $result['code'] ?? 200);
    }
}
