<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHandler;
use App\Mail\OtpMail;
use App\Models\UserGeolocation;
use Illuminate\Http\Request;
use App\Models\User;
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
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:8',
                'phone_number' => 'nullable|string|max:20'
            ]);

            if ($validator->fails()) {
                return ResponseHandler::validationError($validator->errors());
            }

            $otp = rand(100000, 999999);
            $tenantId = $request->tenant_id ?? Str::uuid();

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
                'otp_expires_at' => now()->addMinutes(10)
            ]);

            Mail::to($user->email)->send(new OtpMail($otp));

            UserGeolocation::create([
                'id' => Str::uuid(),
                'user_id' => $user->id,
                'event_type' => 'signup',
                'latitude' => $request->latitude ?? null,
                'longitude' => $request->longitude ?? null,
                'city' => $request->city ?? null,
                'state' => $request->state ?? null,
                'country' => $request->country ?? null,
                'location_accuracy' => $request->location_accuracy ?? null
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
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|integer'
        ]);

        $user = User::where('email', $request->email)->where('otp', $request->otp)->first();

        if (!$user) {
            return ResponseHandler::error('Invalid OTP or Email');
        }

        if (now()->greaterThan($user->otp_expires_at)) {
            return ResponseHandler::error('OTP expired. Please request a new one.');
        }

        $user->update([
            'email_verified_at' => now(),
            'is_active' => true,
            'status' => 'active',
            'otp' => null,
            'otp_expires_at' => null
        ]);

        return ResponseHandler::success('Email verified successfully. You can now log in.', ['user' => $user]);
    }
}
