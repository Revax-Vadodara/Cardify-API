<?php

use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TenantController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FeatureController;

/**
 * @OA\OpenApi(
 *      @OA\Info(
 *          title="Cardify API",
 *          version="1.0.0",
 *          description="This is the API documentation for the Cardify platform.",
 *          @OA\Contact(email="support@cardify.com"),
 *      ),
 *      @OA\Server(
 *          url="http://localhost:8000/api",
 *          description="Local Development Server"
 *      )
 * )
 */
Route::get('/test', function (Request $request) {
    return response()->json([
        'message' => 'API is working!',
        'status' => 200
    ], 200);
});

//Authentication
Route::prefix('auth')->group(function () {
    // Public Auth Routes
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/resend-otp', [AuthController::class, 'resendOtp']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/password/forgot', [AuthController::class, 'forgotPassword']);
    Route::post('/password/reset', [AuthController::class, 'resetPassword']);

    // Protected Auth Routes
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'profile']);
        Route::get('/sessions', [AuthController::class, 'getActiveSessions']);
        Route::post('/sessions/revoke-id', [AuthController::class, 'revokeSessionById']);
        Route::post('/revoke', [AuthController::class, 'revokeAllSessions']);
        Route::post('/password/change', [AuthController::class, 'changePassword']);
    });
});

/*Tenant Management*/
Route::prefix('tenants')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/create', [TenantController::class, 'create']);
    Route::get('/', [TenantController::class, 'getAllTenants']);
    Route::get('/{id}', [TenantController::class, 'getSpecificTenant']);
    Route::get('user/{id}', [TenantController::class, 'getUserTenants']);
    Route::post('/update', [TenantController::class, 'updateTenant']);
    Route::post('/remove', [TenantController::class, 'removeTenant']);
    Route::post('/invite', [TenantController::class, 'inviteUser']); // Todo: Check with Kalp or next phase
});

/*Role Management*/
Route::prefix('roles')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/create', [RoleController::class, 'createRole']);
    Route::get('/', [RoleController::class, 'getRoles']);
    Route::get('/{roleId}', [RoleController::class, 'getRoleById']);
    Route::post('/assign', [RoleController::class, 'assignRole']);
    Route::post('/revoke', [RoleController::class, 'revokeRole']);
    Route::post('/delete', [RoleController::class, 'softDeleteRole']);
    Route::post('/restore', [RoleController::class, 'restoreRole']);
});

Route::prefix('permissions')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/create', [PermissionController::class, 'createPermission']);
    Route::get('/', [PermissionController::class, 'getPermissions']);
    Route::post('/assign', [PermissionController::class, 'assignPermission']);
    Route::post('/revoke', [PermissionController::class, 'revokePermission']);
    Route::get('/{userId}', [PermissionController::class, 'getUserPermissions']);
});

Route::prefix('/feature')->middleware(['auth:sanctum'])->group(function () {
    Route::post('/create', [FeatureController::class, 'createFeature']);
    Route::get('/', [FeatureController::class, 'getAllFeatures']);
    Route::get('/{id}', [FeatureController::class, 'getFeatureById']);
    Route::post('/update', [FeatureController::class, 'updateFeature']);
    Route::post('/delete', [FeatureController::class, 'softDeleteFeature']);
    Route::post('/restore', [FeatureController::class, 'restoreFeature']);
    Route::post('/permissions/assign', [FeatureController::class, 'assignPermissions']);
    Route::post('/permissions/revoke', [FeatureController::class, 'revokePermissions']);
    Route::post('/check-access', [FeatureController::class, 'checkFeatureAccess']);
});

Route::prefix("/plans")->middleware(['auth:sanctum'])->group(function () {
    Route::post('/create', [PlanController::class, 'createPlan']);
    Route::get('/', [PlanController::class, 'getAllPlans']);
    Route::get('/{id}', [PlanController::class, 'getPlanById']);
    Route::post('/update', [PlanController::class, 'updatePlan']);
    Route::post('/delete', [PlanController::class, 'deletePlan']);
    Route::post('/restore', [PlanController::class, 'restorePlan']);
});

/**
 * Cards Routes
 */
