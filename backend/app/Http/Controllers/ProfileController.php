<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\ProfileService;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    protected $profileService;

    public function __construct(ProfileService $profileService)
    {
        $this->profileService = $profileService;
    }

    public function getPublicProfile($id)
    {
        $data = $this->profileService->getPublicProfile($id);

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function getProfile(Request $request)
    {
        $data = $this->profileService->getProfile($request->user());

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users')->ignore($user->id),
            ],
            'customer_phone' => 'nullable|string|max:20',
        ]);

        $result = $this->profileService->updateProfile($user, $request->all());

        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateNotifications(Request $request)
    {
        $result = $this->profileService->updateNotifications($request->user(), $request->all());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $result = $this->profileService->updateAvatar($request->user(), $request->file('avatar'));

        return response()->json($result, $result['code'] ?? 200);
    }

    public function deleteAvatar(Request $request)
    {
        $result = $this->profileService->deleteAvatar($request->user());
        return response()->json($result, $result['code'] ?? 200);
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:8',
            'new_password_confirmation' => 'required|same:new_password'
        ]);

        $result = $this->profileService->updatePassword(
            $request->user(),
            $request->current_password,
            $request->new_password
        );

        return response()->json($result, $result['code'] ?? 200);
    }
}
