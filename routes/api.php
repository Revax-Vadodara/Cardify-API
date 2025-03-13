<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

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
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::get('/auth/generate-token', [AuthController::class, 'generateToken']);

Route::middleware('auth:api')->group(function () {
    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });
});
