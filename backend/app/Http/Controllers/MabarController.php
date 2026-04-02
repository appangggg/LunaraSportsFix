<?php

namespace App\Http\Controllers;

use App\Services\MabarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MabarController extends Controller
{
    protected $mabarService;

    public function __construct(MabarService $mabarService)
    {
        $this->mabarService = $mabarService;
    }

    public function index(Request $request)
    {
        $mabars = $this->mabarService->getMabars($request->sport);

        return response()->json([
            'success' => true,
            'data'    => $mabars,
        ]);
    }

    public function myMabars(Request $request)
    {
        $mabars = $this->mabarService->getMyMabars($request->user()->id);

        return response()->json([
            'success' => true,
            'data'    => $mabars,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'            => 'required|string|max:255',
            'sport_type'       => 'required|string|max:100',
            'venue_name'       => 'required|string|max:255',
            'date'             => 'required|date|after_or_equal:today',
            'time'             => 'required|string|max:50',
            'max_participants' => 'required|integer|min:2|max:100',
            'price_per_person' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data mabar tidak valid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $result = $this->mabarService->storeMabar($request->all(), $request->user()->id);

        return response()->json($result, $result['code'] ?? 201);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'title'            => 'required|string|max:255',
            'sport_type'       => 'required|string|max:100',
            'venue_name'       => 'required|string|max:255',
            'date'             => 'required|date',
            'time'             => 'required|string|max:50',
            'max_participants' => 'required|integer|min:2|max:100',
            'price_per_person' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Data mabar tidak valid.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $result = $this->mabarService->updateMabar($id, $request->all(), $request->user()->id);

        return response()->json($result, $result['code'] ?? 200);
    }

    public function join(Request $request, $id)
    {
        $result = $this->mabarService->joinMabar($id, $request->user());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function approve(Request $request, $mabarId, $userId)
    {
        $action = $request->input('action', 'approve');
        $result = $this->mabarService->approveParticipant($mabarId, $userId, $request->user()->id, $action);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function destroy(Request $request, $id)
    {
        $result = $this->mabarService->deleteMabar($id, $request->user()->id);
        return response()->json($result, $result['code'] ?? 200);
    }
}
