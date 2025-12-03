<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles')->get()->map(function ($user) {
            return $this->formatUser($user);
        });

        return response()->json([
            'success' => true,
            'data' => ['users' => $users]
        ]);
    }

    public function show($id)
    {
        $user = User::with('roles')->find($id);

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => ['user' => $this->formatUser($user)]
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string|exists:roles,slug',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = User::create([
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'is_active' => true,
        ]);

        $roleSlug = $request->role ?? 'user';
        $role = Role::where('slug', $roleSlug)->first();
        if ($role) {
            $user->roles()->attach($role);
        }

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => ['user' => $this->formatUser($user)]
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user->update($request->only(['name', 'phone', 'is_active']));

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => ['user' => $this->formatUser($user)]
        ]);
    }

    public function destroy($id)
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User not found'], 404);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }

    public function assignRole(Request $request)
    {
        $user = User::find($request->user_id);
        $role = Role::where('slug', $request->role_slug)->first();

        if (!$user || !$role) {
            return response()->json(['success' => false, 'message' => 'User or Role not found'], 404);
        }

        if (!$user->roles->contains($role->id)) {
            $user->roles()->attach($role);
        }

        return response()->json(['success' => true, 'message' => 'Role assigned successfully']);
    }

    public function removeRole(Request $request)
    {
        $user = User::find($request->user_id);
        $role = Role::where('slug', $request->role_slug)->first();

        if (!$user || !$role) {
            return response()->json(['success' => false, 'message' => 'User or Role not found'], 404);
        }

        $user->roles()->detach($role);

        return response()->json(['success' => true, 'message' => 'Role removed successfully']);
    }

    private function formatUser($user)
    {
        return [
            'user_id' => $user->id,
            'full_name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'phone' => $user->phone,
            'roles' => $user->roles->map(function ($role) {
                return [
                    'role_id' => $role->id,
                    'role_name' => $role->name,
                    'role_slug' => $role->slug,
                ];
            }),
        ];
    }
}
