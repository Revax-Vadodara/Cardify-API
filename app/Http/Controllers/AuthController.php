<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Jobs\SendOtpEmail;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * @OA\Info(
 *      title="Cardify API Documentation",
 *      version="1.0.0",
 *      description="API documentation for the authentication module of Cardify",
 *      @OA\Contact(email="support@cardify.com"),
 * )
 *
 * @OA\Tag(
 *     name="Authentication",
 *     description="API Endpoints for User Authentication"
 * )
 */
class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/auth/register",
     *     tags={"Authentication"},
     *     summary="Register a new user",
     *     description="Registers a new user with optional geolocation and IP address info. Sends OTP to email.",
     *     operationId="registerUser",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "email", "password"},
     *             @OA\Property(property="name", type="string", example="Alok Rathava"),
     *             @OA\Property(property="email", type="string", format="email", example="alok@example.com"),
     *             @OA\Property(property="password", type="string", format="password", minLength=8, example="StrongPass123!"),
     *             @OA\Property(property="phone_number", type="string", example="+14165550123"),
     *             @OA\Property(property="latitude", type="number", format="float", example=23.0225),
     *             @OA\Property(property="longitude", type="number", format="float", example=72.5714),
     *             @OA\Property(property="city", type="string", example="Ahmedabad"),
     *             @OA\Property(property="state", type="string", example="Gujarat"),
     *             @OA\Property(property="country", type="string", example="India"),
     *             @OA\Property(property="location_accuracy", type="number", format="float", example=15.2),
     *             @OA\Property(property="ip_address", type="string", format="ipv4", example="103.21.244.0")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="User registered successfully. OTP sent.",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User registered successfully. Please verify your email."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="user_id", type="string", format="uuid", example="b418e74b-7048-495f-adb5-90d3ce65e776")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation failed",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validation error"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error during registration",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Register error"),
     *             @OA\Property(property="errors", type="object",
     *                 @OA\Property(property="exception", type="string", example="SQLSTATE[HY000]: General error: 1364 Field 'ip_address_id' doesn't have a default value...")
     *             )
     *         )
     *     )
     * )
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'phone_number' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'location_accuracy' => 'nullable|numeric',
            'ip_address' => 'nullable|ip',
        ]);

        if ($validator->fails()) {
            return ResponseHandler::validationError($validator->errors());
        }

        $ip = $request->input('ip_address')
            ?? $request->header('X-Forwarded-For')
            ?? $request->ip();

        try {
            $userId = (string)Str::uuid();
            $ipAddressId = (string)Str::uuid();
            $sessionId = (string)Str::uuid();
            $geoId = (string)Str::uuid();
            $otp = rand(100_000, 999_999);
            $otpExpiresAt = Carbon::now()->addMinutes(10);

            DB::transaction(function () use (
                $request,
                $userId,
                $ipAddressId,
                $sessionId,
                $geoId,
                $otp,
                $otpExpiresAt,
                $ip
            ) {
                DB::table('users')->insert([
                    'id' => $userId,
                    'subscription_id' => null,
                    'name' => $request->name,
                    'email' => $request->email,
                    'username' => Str::slug($request->name) . '-' . Str::random(4),
                    'phone_number' => $request->phone_number,
                    'email_verified_at' => null,
                    'password' => Hash::make($request->password),
                    'is_active' => false,
                    'status' => 'pending',
                    'otp' => $otp,
                    'otp_expires_at' => $otpExpiresAt,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('ip_addresses')->insert([
                    'id' => $ipAddressId,
                    'ip_address' => $ip,
                    'latitude' => $request->latitude ?? 0,
                    'longitude' => $request->longitude ?? 0,
                    'city' => $request->city,
                    'state' => $request->state,
                    'country' => $request->country,
                    'location_accuracy' => $request->location_accuracy,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('sessions')->insert([
                    'id' => $sessionId,
                    'user_id' => $userId,
                    'payload' => 'register',
                    'ip_address_id' => $ipAddressId,
                    'user_agent' => $request->userAgent(),
                    'last_activity' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('user_geolocation')->insert([
                    'id' => $geoId,
                    'user_id' => $userId,
                    'ip_address_id' => $ipAddressId,
                    'session_id' => $sessionId,
                    'event_type' => 'signup',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

            dispatch(new SendOtpEmail($request->email, $otp));

            return ResponseHandler::success(
                'User registered successfully. Please verify your email.',
                ['user_id' => $userId],
                201
            );
        } catch (\Throwable $e) {
            return ResponseHandler::serverError('Register error', [
                'exception' => $e->getMessage()
            ]);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/verify-email",
     *     summary="Verify user email using OTP",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email","otp"},
     *             @OA\Property(property="email", type="string", format="email", example="johndoe@example.com"),
     *             @OA\Property(property="otp", type="integer", example=123456)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Email verified successfully."),
     *     @OA\Response(response=400, description="Invalid OTP or expired."),
     *     @OA\Response(response=500, description="Server error.")
     * )
     */
    public function verifyEmail(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|integer',
        ]);

        try {
            $user = DB::transaction(function () use ($data) {
                $user = User::where('email', $data['email'])
                    ->lockForUpdate()
                    ->first();
                if ($user->email_verified_at) {
                    throw new \InvalidArgumentException('Email already verified.', 400);
                }

                if (!$user || (int)$user->otp !== (int)$data['otp']) {
                    throw new \InvalidArgumentException('Invalid OTP or Email', 400);
                }

                if (now()->greaterThan($user->otp_expires_at)) {
                    throw new \InvalidArgumentException(
                        'OTP expired. Please request a new one.', 400
                    );
                }

                $user->update([
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'status' => 'active',
                    'otp' => null,
                    'otp_expires_at' => null,
                ]);

                return $user;
            });

            return ResponseHandler::success(
                'Email verified successfully.',
                [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'email_verified_at' => $user->email_verified_at,
                    ]
                ]
            );

        } catch (\InvalidArgumentException $e) {
            return ResponseHandler::error(
                $e->getMessage(),
                [],
                $e->getCode() ?: 400
            );
        } catch (\Throwable $e) {
            return ResponseHandler::serverError(
                'Verification error',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/resend-otp",
     *     tags={"Authentication"},
     *     summary="Resend OTP for email verification",
     *     description="Allows a user to request a new OTP for email verification, unless recently requested or already verified.",
     *     operationId="resendOtp",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="alok@yopmail.com")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP resent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="A new OTP has been sent to your email."),
     *             @OA\Property(property="data", type="object", example={})
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Email already verified",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Email is already verified."),
     *             @OA\Property(property="errors", type="object", example={})
     *         )
     *     ),
     *     @OA\Response(
     *         response=429,
     *         description="Too many OTP requests",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Please wait 7 minutes and 30 seconds before requesting a new OTP."),
     *             @OA\Property(property="errors", type="object", example={})
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation failed (e.g., email not found)",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object",
     *                 @OA\Property(property="email", type="array", @OA\Items(type="string", example="The selected email is invalid."))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error while resending OTP",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Failed to resend OTP."),
     *             @OA\Property(property="errors", type="object",
     *                 @OA\Property(property="exception", type="string", example="Some exception message")
     *             )
     *         )
     *     )
     * )
     */
    public function resendOtp(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        try {
            $result = DB::transaction(function () use ($data) {
                $user = User::where('email', $data['email'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($user->email_verified_at) {
                    throw new \InvalidArgumentException('Email is already verified.', 400);
                }

                if ($user->otp_expires_at) {
                    $expires = Carbon::parse($user->otp_expires_at);
                    $nextAllowed = $expires->copy()->subMinutes(8);
                    if (now()->lt($nextAllowed)) {
                        $secondsRemaining = now()->diffInSeconds($nextAllowed);
                        $minutes = floor($secondsRemaining / 60);
                        $seconds = $secondsRemaining % 60;
                        $timeStr = trim(
                            ($minutes ? $minutes . ' minute' . ($minutes > 1 ? 's' : '') : '') .
                            ($minutes && $seconds ? ' and ' : '') .
                            ($seconds ? $seconds . ' second' . ($seconds > 1 ? 's' : '') : '')
                        );
                        throw new \InvalidArgumentException(
                            "Please wait {$timeStr} before requesting a new OTP.",
                            429
                        );
                    }
                }

                $newOtp = rand(100_000, 999_999);
                $user->update([
                    'otp' => $newOtp,
                    'otp_expires_at' => now()->addMinutes(10),
                ]);

                return ['user' => $user, 'otp' => $newOtp];
            });

            Mail::to($result['user']->email)
                ->queue(new OtpMail($result['otp']));

            return ResponseHandler::success(
                'A new OTP has been sent to your email.',
                [],
                200
            );

        } catch (\InvalidArgumentException $e) {
            return ResponseHandler::error($e->getMessage(), [], $e->getCode());

        } catch (\Throwable $e) {
            return ResponseHandler::serverError(
                'Failed to resend OTP.',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     tags={"Authentication"},
     *     summary="User login",
     *     description="Logs in a user by validating credentials, checking account status, logging activity, and returning a bearer token.",
     *     operationId="loginUser",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "password"},
     *             @OA\Property(property="email", type="string", format="email", example="alok@yopmail.com"),
     *             @OA\Property(property="password", type="string", format="password", example="StrongPass123!")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Login successful."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="token", type="string", example="1|AbC123xYz..."),
     *                 @OA\Property(property="expires_at", type="string", format="date-time", example="2025-04-21T12:00:00Z")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid credentials",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid email or password."),
     *             @OA\Property(property="errors", type="object", example={})
     *         )
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Email not verified or account blocked",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Please verify your email before logging in."),
     *             @OA\Property(property="errors", type="object", example={})
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="The given data was invalid."),
     *             @OA\Property(property="errors", type="object",
     *                 @OA\Property(property="email", type="array", @OA\Items(type="string", example="The email field is required.")),
     *                 @OA\Property(property="password", type="array", @OA\Items(type="string", example="The password must be at least 8 characters."))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Login error"),
     *             @OA\Property(property="errors", type="object",
     *                 @OA\Property(property="exception", type="string", example="SQLSTATE[23000]: Integrity constraint violation...")
     *             )
     *         )
     *     )
     * )
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        $ip = $request->header('X-Forwarded-For')
            ?? $request->ip();

        try {
            $result = DB::transaction(function () use ($data, $ip, $request) {
                $user = User::where('email', $data['email'])
                    ->select('id', 'email', 'password', 'email_verified_at', 'status')
                    ->lockForUpdate()
                    ->first();

                if (!$user || !Hash::check($data['password'], $user->password)) {
                    throw new \InvalidArgumentException('Invalid email or password.', 401);
                }

                if (is_null($user->email_verified_at)) {
                    throw new \InvalidArgumentException(
                        'Please verify your email before logging in.', 403
                    );
                }

                $blockedStatuses = [
                    'inactive',   // user explicitly deactivated
                    'restricted', // limited access
                    'banned',     // permanently banned
                    'on-hold',    // temporarily suspended
                    'suspended',  // another flavor of temporary ban
                ];

                if ($user->status === 'pending') {
                    throw new \InvalidArgumentException(
                        'Please verify your email before logging in.',
                        403
                    );
                }

                if (in_array($user->status, $blockedStatuses, true)) {
                    throw new \InvalidArgumentException(
                        "Your account is {$user->status}. Contact support.",
                        403
                    );
                }

                $ipAddressId = (string)Str::uuid();
                $sessionId = (string)Str::uuid();
                $geoId = (string)Str::uuid();
                $auditLogId = (string)Str::uuid();

                DB::table('ip_addresses')->insert([
                    'id' => $ipAddressId,
                    'ip_address' => $ip,
                    'latitude' => null,
                    'longitude' => null,
                    'city' => null,
                    'state' => null,
                    'country' => null,
                    'location_accuracy' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('sessions')->insert([
                    'id' => $sessionId,
                    'user_id' => $user->id,
                    'payload' => 'login',
                    'ip_address_id' => $ipAddressId,
                    'user_agent' => $request->userAgent(),
                    'last_activity' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('user_geolocation')->insert([
                    'id' => $geoId,
                    'user_id' => $user->id,
                    'ip_address_id' => $ipAddressId,
                    'session_id' => $sessionId,
                    'event_type' => 'login',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('audit_logs')->insert([
                    'id' => $auditLogId,
                    'user_id' => $user->id,
                    'tenant_id' => null,
                    'action' => 'User login',
                    'ip_address_id' => $ipAddressId,
                    'created_at' => now(),
                ]);

                $user->tokens()->where('name', 'CardifyAPI')->delete();
                $tokenResult = $user->createToken('CardifyAPI');
                $plainToken = $tokenResult->plainTextToken;

                $expiresAt = now()->addDays(1);
                $latest = $user->tokens()->latest()->first();
                if ($latest) {
                    $latest->update(['expires_at' => $expiresAt]);
                }

                return [
                    'token' => $plainToken,
                    'expires_at' => $expiresAt,
                ];
            });

            return ResponseHandler::success(
                'Login successful.',
                $result
            );

        } catch (\InvalidArgumentException $e) {
            return ResponseHandler::error($e->getMessage(), [], $e->getCode());

        } catch (\Throwable $e) {
            return ResponseHandler::serverError(
                'Login error',
                ['exception' => $e->getMessage()]
            );
        }
    }

    /**
     * @OA\Post(
     *     path="/auth/logout",
     *     summary="Logout the authenticated user",
     *     description="Invalidates the current authentication token, logging the user out.",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth":{} }},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Logout successful",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Logout successful."),
     *             @OA\Property(property="data", type="array", @OA\Items())
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Invalid or expired token",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid or expired token."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - User not logged in",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Please login first."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Logout error"),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::error('Unauthorized. Please login first.', [], 401);
            }

            $currentToken = $user->currentAccessToken();
            if (!$currentToken) {
                return ResponseHandler::error('Invalid or expired token.', [], 400);
            }

            $currentToken->delete();

            return ResponseHandler::success('Logout successful.', [], 200);
        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Logout error', $exception->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/auth/profile",
     *     summary="Retrieve authenticated user profile",
     *     description="Fetches the authenticated user's profile details. The request must include a valid bearer token.",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth":{} }},
     *
     *     @OA\Response(
     *         response=200,
     *         description="User profile retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="User profile retrieved successfully."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
     *                 @OA\Property(property="name", type="string", example="John Doe"),
     *                 @OA\Property(property="email", type="string", example="johndoe@example.com"),
     *                 @OA\Property(property="phone_number", type="string", example="+1234567890"),
     *                 @OA\Property(property="status", type="string", example="active"),
     *                 @OA\Property(property="created_at", type="string", format="date-time", example="2025-03-13T12:00:00Z"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time", example="2025-03-13T12:00:00Z")
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - User not logged in",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Please login first."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - User is restricted",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Your account is banned. Contact support."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error retrieving profile."),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function profile(Request $request)
    {
        try {
            return DB::transaction(function () use ($request) {
                $user = $request->user();

                if (!$user) {
                    throw new AuthenticationException('Unauthorized. Please login first.');
                }

                $blockedStatuses = [
                    'inactive',   // user explicitly deactivated
                    'restricted', // limited access
                    'banned',     // permanently banned
                    'on-hold',    // temporarily suspended
                    'suspended',  // another flavor of temporary ban
                ];

                if ($user->status === 'pending') {
                    throw new \InvalidArgumentException(
                        'Please verify your email before logging in.',
                        403
                    );
                }

                if (in_array($user->status, $blockedStatuses, true)) {
                    throw new \InvalidArgumentException(
                        "Your account is {$user->status}. Contact support.",
                        403
                    );
                }

                return ResponseHandler::success('User profile retrieved successfully.', [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone_number' => $user->phone_number,
                    'status' => $user->status
                ]);
            });
        } catch (AuthenticationException $e) {
            return ResponseHandler::error($e->getMessage(), [], 401);
        } catch (AccessDeniedHttpException $e) {
            return ResponseHandler::error($e->getMessage(), [], 403);
        } catch (\Throwable $e) {
            Log::error('Error in profile()', [
                'message' => $e->getMessage(),
                'user_id' => optional($request->user())->id,
                'stack' => $e->getTraceAsString(),
            ]);

            return ResponseHandler::serverError('Error retrieving profile.', $e->getMessage());
        }
    }

    /**
     * @OA\Get(
     *     path="/auth/sessions",
     *     summary="Fetch active user sessions",
     *     description="Retrieve all active sessions of the authenticated user.",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth":{} }},
     *
     *     @OA\Response(
     *         response=200,
     *         description="Active sessions retrieved successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Active sessions retrieved successfully."),
     *             @OA\Property(
     *                 property="sessions",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", example="CardifyAPI"),
     *                     @OA\Property(property="created_at", type="string", format="date-time", example="2025-03-13 10:00:00"),
     *                     @OA\Property(property="expires_at", type="string", format="date-time", example="2025-03-15 10:00:00"),
     *                 )
     *             )
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=204,
     *         description="No active sessions found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="No active sessions found."),
     *             @OA\Property(property="sessions", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - User not logged in",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Please login first."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error retrieving sessions"),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function getActiveSessions(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ResponseHandler::error('Unauthorized. Please login first.', [], 401);
            }

            $sessions = $user->tokens()->get(['id', 'name', 'created_at', 'expires_at']);

            if ($sessions->isEmpty()) {
                return ResponseHandler::success('No active sessions found.', ['sessions' => []], 204);
            }

            return ResponseHandler::success('Active sessions retrieved successfully.', ['sessions' => $sessions]);

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Error retrieving sessions.', $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/auth/sessions/revoke",
     *     summary="Revoke all active sessions",
     *     description="Logs out the user from all active sessions by deleting all their tokens.",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth":{} }},
     *
     *     @OA\Response(
     *         response=200,
     *         description="All sessions revoked successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="All active sessions have been revoked."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - User not logged in",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Please login first."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error revoking sessions"),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function revokeAllSessions(Request $request)
    {
        try {
            $user = $request->user();
            if (!$user) {
                return ResponseHandler::error('Unauthorized. Please login first.', [], 401);
            }

            $user->tokens()->delete();

            return ResponseHandler::success('All active sessions have been revoked.');

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Error revoking sessions.', $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/auth/sessions/revoke-id",
     *     summary="Revoke a session by session ID",
     *     description="Allows the authenticated user to revoke a specific session by session ID.",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth":{} }},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"session_id"},
     *             @OA\Property(property="session_id", type="integer", example=9)
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Session revoked successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Session revoked successfully."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=204,
     *         description="No active session found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="No active session found."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Invalid session ID",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid session ID provided."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - User not logged in",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Please login first."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error revoking session."),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    /*Todo: Need help Ask kalp what is wrong?*/
    public function revokeSessionById(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ResponseHandler::error('Unauthorized. Please login first.', [], 401);
            }

            if (!isset($request->session_id) || !is_numeric($request->session_id)) {
                return ResponseHandler::error('Invalid session ID provided.', [], 400);
            }

            $sessionId = (int)$request->session_id;

            $session = $user->tokens()->where('id', $sessionId)->first();

            if (!$session) {
                return ResponseHandler::success('No active session found.', [], 204);
            }

            // Revoke the session
            $session->delete();

            return ResponseHandler::success('Session revoked successfully.');

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Error revoking session.', $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/auth/password/change",
     *     summary="Change user password",
     *     description="Allows an authenticated user to change their password.",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth":{} }},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"current_password", "new_password", "new_password_confirmation"},
     *             @OA\Property(property="current_password", type="string", example="OldPassword123"),
     *             @OA\Property(property="new_password", type="string", example="NewSecureP@ssword456"),
     *             @OA\Property(property="new_password_confirmation", type="string", example="NewSecureP@ssword456")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Password changed successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Password updated successfully. Please re-login."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Bad request (Validation error or same password used)",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="New password must be different from the old password."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized - User not logged in",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Unauthorized. Please login first."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="Forbidden - Incorrect current password",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Current password is incorrect."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error updating password."),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function changePassword(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return ResponseHandler::error('Unauthorized. Please login first.', [], 401);
            }

            $validator = Validator::make($request->all(), [
                'current_password' => 'required|string',
                'new_password' => 'required|string|min:8|confirmed',
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            if (!Hash::check($request->current_password, $user->password)) {
                return ResponseHandler::error('Current password is incorrect.', [], 403);
            }

            if (Hash::check($request->new_password, $user->password)) {
                return ResponseHandler::error('New password must be different from the old password.', [], 400);
            }

            $user->update([
                'password' => Hash::make($request->new_password),
            ]);

            $user->tokens()->delete();

            return ResponseHandler::success('Password updated successfully. Please re-login.');

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Error updating password.', $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/auth/password/forgot",
     *     summary="Request password reset",
     *     description="Sends an OTP to the user's registered email for password reset.",
     *     tags={"Authentication"},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="OTP sent successfully",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Password reset OTP sent successfully."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Invalid email",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid email. Please check your input."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="No user found with this email."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error sending OTP."),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function forgotPassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $user = User::where('email', $request->email)->first();

            if (!$user) {
                return ResponseHandler::error('No user found with this email.', [], 404);
            }

            if ($user->otp_expires_at && now()->lt(Carbon::parse($user->otp_expires_at)->subMinutes(8))) {
                return ResponseHandler::error('Please wait before requesting a new OTP.', [], 429);
            }

            $otp = rand(100000, 999999);

            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10)
            ]);

            Mail::to($user->email)->send(new OtpMail($otp));

            return ResponseHandler::success('Password reset OTP sent successfully.');

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Error sending OTP.', $exception->getMessage());
        }
    }

    /**
     * @OA\Post(
     *     path="/auth/password/reset",
     *     summary="Reset Password",
     *     description="Allows a user to reset their password after verifying the OTP.",
     *     tags={"Authentication"},
     *
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"email", "otp", "password", "password_confirmation"},
     *             @OA\Property(property="email", type="string", format="email", example="user@example.com"),
     *             @OA\Property(property="otp", type="integer", example=123456),
     *             @OA\Property(property="password", type="string", format="password", example="NewPassword@123"),
     *             @OA\Property(property="password_confirmation", type="string", format="password", example="NewPassword@123")
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=200,
     *         description="Password reset successful",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Password reset successfully."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=400,
     *         description="Invalid OTP",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Invalid OTP or email."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=403,
     *         description="OTP expired",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="OTP has expired. Please request a new one."),
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=422,
     *         description="Password validation failed",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Password validation error."),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     ),
     *
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Error resetting password."),
     *             @OA\Property(property="errors", type="string", example="Exception message here")
     *         )
     *     )
     * )
     */
    public function resetPassword(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email',
                'otp' => 'required|integer',
                'password' => 'required|string|min:8|confirmed'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $user = User::where('email', $request->email)
                ->where('otp', $request->otp)
                ->first();

            if (!$user) {
                return ResponseHandler::error('Invalid OTP or email.', [], 400);
            }

            if (Carbon::now()->greaterThan($user->otp_expires_at)) {
                return ResponseHandler::error('OTP has expired. Please request a new one.', [], 403);
            }

            $user->update([
                'password' => Hash::make($request->password),
                'otp' => null,
                'otp_expires_at' => null
            ]);

            return ResponseHandler::success('Password reset successfully.');

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Error resetting password.', $exception->getMessage());
        }
    }


}
