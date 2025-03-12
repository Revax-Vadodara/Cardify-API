<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Mail\OtpMail;
use App\Models\UserGeolocation;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        try {
            // Validate request
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8',
                'phone_number' => 'nullable|string|max:20',
                'latitude' => 'nullable|numeric',
                'longitude' => 'nullable|numeric',
                'city' => 'nullable|string|max:100',
                'state' => 'nullable|string|max:100',
                'country' => 'nullable|string|max:100'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            // Generate OTP
            $otp = rand(100000, 999999);
            $tenantId = $request->tenant_id ?? Str::uuid();

            // Create User
            $user = User::create([
                'id' => Str::uuid(),
                'tenant_id' => $tenantId,
                'subscription_id' => null,
                'role_id' => null,
                'name' => $request->name,
                'email' => $request->email,
                'username' => Str::slug($request->name),
                'phone_number' => $request->phone_number,
                'email_verified_at' => null,
                'password' => Hash::make($request->password),
                'is_active' => false,
                'status' => 'pending',
                'otp' => $otp,
                'otp_expires_at' => Carbon::now()->addMinutes(10)
            ]);

            Mail::to($user->email)->send(new OtpMail($otp));

            UserGeolocation::create([
                'id' => Str::uuid(),
                'user_id' => $user->id,
                'event_type' => 'signup',
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'city' => $request->city,
                'state' => $request->state,
                'country' => $request->country,
                'location_accuracy' => $request->location_accuracy
            ]);

            return ResponseHandler::success('User registered successfully. Please verify your email.', [
                'user_id' => $user->id
            ], 201);

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Register error', $exception->getMessage());
        }
    }

    public function verifyEmail(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'otp' => 'required|integer'
            ]);

            $user = User::where('email', $request->email)->where('otp', $request->otp)->first();

            if (!$user) {
                return ResponseHandler::error('Invalid OTP or Email', [], 400);
            }

            if (Carbon::now()->greaterThan($user->otp_expires_at)) {
                return ResponseHandler::error('OTP expired. Please request a new one.', [], 400);
            }

            $user->update([
                'email_verified_at' => now(),
                'is_active' => true,
                'status' => 'active',
                'otp' => null,
                'otp_expires_at' => null
            ]);

            return ResponseHandler::success('Email verified successfully.', ['user' => $user]);

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Verification error', $exception->getMessage());
        }
    }

    public function resendOtp(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'email' => 'required|email|exists:users,email'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $user = User::where('email', $request->email)->first();

            if ($user->email_verified_at) {
                return ResponseHandler::error('Email is already verified.', [], 400);
            }

            if ($user->otp_expires_at && Carbon::now()->lt(Carbon::parse($user->otp_expires_at)->subMinutes(8))) {
                return ResponseHandler::error('Please wait before requesting a new OTP.', [], 429);
            }

            $newOtp = rand(100000, 999999);

            $user->update([
                'otp' => $newOtp,
                'otp_expires_at' => Carbon::now()->addMinutes(10)
            ]);

            Mail::to($user->email)->send(new OtpMail($newOtp));

            return ResponseHandler::success('A new OTP has been sent to your email.', [], 200);

        } catch (\Exception $exception) {
            return ResponseHandler::serverError('Failed to resend OTP.', $exception->getMessage());
        }
    }
}
