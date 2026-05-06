<?php

namespace App\Http\Controllers;

use App\Services\SuperAdminService;
use Illuminate\Http\Request;

class SuperAdminController extends Controller
{
    protected $superAdminService;

    public function __construct(SuperAdminService $superAdminService)
    {
        $this->superAdminService = $superAdminService;
    }

    public function getAnalytics()
    {
        $data = $this->superAdminService->getAnalytics();
        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function getVenues()
    {
        $venues = $this->superAdminService->getVenues();
        return response()->json(['success' => true, 'data' => $venues]);
    }

    public function storeVenue(Request $request)
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'kategori'        => 'required|string',
            'lokasi'          => 'required|string',
            'phone'           => 'nullable|string',
            'admin_id'        => 'nullable|exists:users,id',
            'admin_name'      => 'required_without:admin_id|string|nullable',
            'admin_email'     => 'required_without:admin_id|email|unique:users,email|nullable',
            'admin_password'  => 'required_without:admin_id|string|min:6|nullable',
        ]);

        $result = $this->superAdminService->storeVenue($request->all());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateVenue(Request $request, $id)
    {
        $request->validate([
            'name'     => 'sometimes|string',
            'lokasi'   => 'sometimes|string',
            'phone'    => 'nullable|string',
            'kategori' => 'sometimes|string',
        ]);
        
        $result = $this->superAdminService->updateVenue($id, $request->only(['name', 'lokasi', 'phone', 'kategori', 'image']));
        return response()->json($result, $result['code'] ?? 200);
    }

    public function toggleVenueStatus($id)
    {
        $result = $this->superAdminService->toggleVenueStatus($id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function destroyVenue($id)
    {
        $result = $this->superAdminService->destroyVenue($id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getUsers(Request $request)
    {
        $users = $this->superAdminService->getUsers($request->search);
        return response()->json(['success' => true, 'data' => $users]);
    }

    public function toggleUserBan($id)
    {
        $result = $this->superAdminService->toggleUserBan($id);
        return response()->json($result, $result['code'] ?? 200);
    }

    public function getAdmins(Request $request)
    {
        $admins = $this->superAdminService->getAdmins();
        return response()->json(['success' => true, 'data' => $admins]);
    }

    public function storeAdmin(Request $request)
    {
        $request->validate([
            'name'     => 'required|string',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $result = $this->superAdminService->storeAdmin($request->all());
        return response()->json($result, $result['code'] ?? 200);
    }
}
