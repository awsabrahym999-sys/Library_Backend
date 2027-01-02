<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;

class UserController extends Controller
{
   

public function Register(Request $request){

    $request->validate([ 'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'password' => 'required|string|confirmed',
            'role' => 'prohibited',
            'email' => 'required|email|max:255|unique:users,email',
        ]);

$otp = (string) random_int(100000, 999999);

$user = new User([
    'name' => $request->name,
    'phone' => $request->phone,
    'email'=>$request->email,
    'password' => Hash::make($request->password)
]);

$user->otp = Hash::make($otp);
$user->otp_expires_at = now()->addMinutes(5);
$user->otp_attempts = 0;
$user->save();

if (app()->environment('local')) {
    \Illuminate\Support\Facades\Log::info('Demo OTP', [
        'user_id' => $user->id,
        'otp' => $otp
    ]);
}

$response = [
    'message' => 'Registration successful. Please verify OTP.',
    'User' => $user
];

if (app()->environment('local') && config('app.debug')) {
    $response['demo_otp'] = $otp;
}


return response()->json($response, 201);
}

public function VerifyOtp(Request $request)
{
    $request->validate([
        'phone' => 'required|string',
        'otp' => 'required|digits:6'
    ]);

    return DB::transaction(function () use ($request) {

        $user = User::where('phone', $request->phone)
            ->lockForUpdate()
            ->first();

        if (!$user || !$user->otp) {
            return response()->json([
                'message' => 'No pending OTP'
            ], 422);
        }

        if (!$user->otp_expires_at ||
            $user->otp_expires_at->isPast()) {
            return response()->json([
                'message' => 'OTP expired'
            ], 422);
        }

        if ($user->otp_attempts >= 5) {
            return response()->json([
                'message' => 'Too many attempts'
            ], 429);
        }

        if (!Hash::check((string) $request->otp, $user->otp)) {
            $user->increment('otp_attempts');

            return response()->json([
                'message' => 'Invalid OTP'
            ], 422);
        }

        $user->phone_verified_at = now();
        $user->otp = null;
        $user->otp_expires_at = null;
        $user->otp_attempts = 0;
        $user->save();

        return response()->json([
            'message' => 'Phone verified successfully'
        ], 200);
    });
}
public function ResendOtp(Request $request)
{
    $request->validate([
        'phone' => 'required|string',
        'password' => 'required|string'
    ]);

    return DB::transaction(function () use ($request) {

        $user = User::where('phone', $request->phone)
            ->lockForUpdate()
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

        if ($user->phone_verified_at) {
            return response()->json([
                'message' => 'Phone already verified'
            ], 409);
        }

        if ($user->otp_expires_at &&
            $user->otp_expires_at->gt(now()->addMinutes(4))) {
            return response()->json([
                'message' => 'Please wait before requesting another OTP'
            ], 429);
        }

        $otp = (string) random_int(100000, 999999);

        $user->otp = Hash::make($otp);
        $user->otp_expires_at = now()->addMinutes(5);
        $user->otp_attempts = 0;
        $user->save();

        $response = [
            'message' => 'New OTP generated successfully'
        ];

        if (app()->environment('local') && config('app.debug')) {
            $response['demo_otp'] = $otp;
        }

        return response()->json($response, 200);
    });
}





  public function Login(Request $request)
{
    $request->validate([
        'phone' => 'required|string',
        'password' => 'required|string'
    ]);

    $user = User::where('phone', $request->phone)->first();

    if (!$user || !Hash::check($request->password, $user->password)) {
        return response()->json([
            'message' => 'Invalid phone or password'
        ], 401);
    }

    if (!$user->phone_verified_at) {
        return response()->json([
            'message' => 'Please verify your phone first'
        ], 403);
    }

    $token = $user->createToken('auth_Token')->plainTextToken;

    return response()->json([
        'message' => 'Login Successfully',
        'User' => $user,
        'Token' => $token
    ], 200);
}



public function logout(Request $request){
    $request->user()->currentAccessToken()->delete();
     return response()->json(['message'=>'logout Successfully'],200);

}
}