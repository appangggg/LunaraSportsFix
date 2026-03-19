<?php

namespace App\Http\Controllers;

use App\Services\VoucherService;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    protected $voucherService;

    public function __construct(VoucherService $voucherService)
    {
        $this->voucherService = $voucherService;
    }

    public function validateVoucher(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'subtotal' => 'required|numeric'
        ]);

        $result = $this->voucherService->validateVoucher($request->code, $request->subtotal);

        return response()->json($result, $result['code'] ?? 200);
    }

    public function publicVouchers()
    {
        $vouchers = $this->voucherService->publicVouchers();
        return response()->json(['success' => true, 'data' => $vouchers]);
    }

    public function redeemPoints(Request $request)
    {
        $result = $this->voucherService->redeemPoints($request->user());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function index()
    {
        $vouchers = $this->voucherService->index();
        return response()->json(['success' => true, 'data' => $vouchers]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'venue_id' => 'nullable|exists:venues,id',
            'code' => 'required|string|unique:vouchers,code',
            'discount_type' => 'required|in:percent,fixed',
            'discount_value' => 'required|integer|min:1',
            'max_discount' => 'nullable|integer',
            'min_transaction' => 'nullable|integer',
            'expires_at' => 'nullable|date',
        ]);

        $result = $this->voucherService->store($validated, $request->user()->id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'venue_id' => 'nullable|exists:venues,id',
            'code' => 'sometimes|string|unique:vouchers,code,'.$id,
            'discount_type' => 'sometimes|in:percent,fixed',
            'discount_value' => 'sometimes|integer|min:1',
            'max_discount' => 'nullable|integer',
            'min_transaction' => 'nullable|integer',
            'expires_at' => 'nullable|date',
        ]);

        $result = $this->voucherService->update($id, $validated);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function destroy($id)
    {
        $result = $this->voucherService->destroy($id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function toggleActive($id)
    {
        $result = $this->voucherService->toggleActive($id);
        return response()->json($result, $result['code'] ?? 200);
    }
}
