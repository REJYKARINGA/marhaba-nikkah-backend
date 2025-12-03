<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;

// Public Routes
Route::any('/auth.php', function (Request $request) {
    // Legacy support for Flutter app which sends 'action' parameter
    $action = $request->input('action');

    if ($action === 'login') {
        return app(AuthController::class)->login($request);
    }
    if ($action === 'register') {
        return app(AuthController::class)->register($request);
    }

    // For authenticated actions
    if ($request->bearerToken()) {
        $user = \Illuminate\Support\Facades\Auth::guard('sanctum')->user();

        if ($user) {
            $request->setUserResolver(function () use ($user) {
                return $user;
            });

            if ($action === 'logout') {
                return app(AuthController::class)->logout($request);
            }
            if ($action === 'get_user_info' || $action === 'verify_token') {
                return app(AuthController::class)->me($request);
            }
        } else {
            return response()->json(['success' => false, 'message' => 'Invalid or expired token'], 401);
        }
    }

    return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
});

// Standard REST API Routes (Better practice)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Legacy support for users.php
    Route::any('/users.php', function (Request $request) {
        $action = $request->input('action');

        if ($action === 'get_all_users') {
            return app(UserController::class)->index();
        }
        if ($action === 'get_user') {
            return app(UserController::class)->show($request->user_id);
        }
        if ($action === 'create_user') {
            return app(UserController::class)->store($request);
        }
        if ($action === 'update_user') {
            return app(UserController::class)->update($request, $request->user_id);
        }
        if ($action === 'delete_user') {
            return app(UserController::class)->destroy($request->user_id);
        }
        if ($action === 'assign_role') {
            return app(UserController::class)->assignRole($request);
        }
        if ($action === 'remove_role') {
            return app(UserController::class)->removeRole($request);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    });

    // Standard REST Routes
    Route::apiResource('users', UserController::class);
    Route::post('/users/assign-role', [UserController::class, 'assignRole']);
    Route::post('/users/remove-role', [UserController::class, 'removeRole']);
});
