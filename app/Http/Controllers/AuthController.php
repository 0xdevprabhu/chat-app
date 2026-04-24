<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $otp = Str::random(6); // Use numeric OTP or random string
        // Let's use 6 digit numeric OTP
        $otp = rand(100000, 999999);

        $user = User::firstOrCreate(
            ['email' => $request->email],
            [
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10)
            ]
        );

        // Update OTP if user already existed
        if (!$user->wasRecentlyCreated) {
            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10)
            ]);
        }

        // Send Email
        Mail::raw("Your OTP for Login is: $otp. It is valid for 10 minutes.", function ($message) use ($user) {
            $message->to($user->email)
                    ->subject('Login OTP');
        });

        return response()->json(['success' => true, 'message' => 'OTP sent successfully']);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|string'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || $user->otp !== $request->otp) {
            return response()->json(['success' => false, 'message' => 'Invalid OTP'], 400);
        }

        if (now()->greaterThan($user->otp_expires_at)) {
            return response()->json(['success' => false, 'message' => 'OTP has expired'], 400);
        }

        // Clear OTP and Login
        $user->update(['otp' => null, 'otp_expires_at' => null]);
        Auth::login($user, true);

        return response()->json(['success' => true, 'message' => 'Login successful', 'redirect' => route('chat.index')]);
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }
}
