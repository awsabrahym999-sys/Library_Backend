<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
   private function sendOtpEmail($email, $otp)
{
    Mail::raw(
        "Your verification code is: $otp. It expires in 5 minutes.",
        function ($message) use ($email) {
            $message->to($email)
                ->subject('Library Backend - OTP Verification');
        }
    );
}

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

try {
    $this->sendOtpEmail($user->email, $otp);
} catch (\Throwable $e) {
    return response()->json([
        'message' => 'Account created, but email delivery failed. Please request a new OTP.'
    ], 503);
}

return response()->json([
    'message' => 'Registration successful. Please check your email.',
    'User' => $user
], 201);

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
        $user->email_verified_at = now();
        $user->otp = null;
        $user->otp_expires_at = null;
        $user->otp_attempts = 0;
        $user->save();

        return response()->json([
            'message' => 'Email verified successfully'
        ], 200);
    });
}
public function ResendOtp(Request $request)
{
    $request->validate([
        'phone' => 'required|string',
        'password' => 'required|string'
    ]);

       $result = DB::transaction(function () use ($request) {
        $user = User::where('phone', $request->phone)
            ->lockForUpdate()
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials'
            ], 401);
        }

    if ($user->email_verified_at) {
    return response()->json([
        'message' => 'Email already verified'
    ], 409);
}    
    if (!$user->email) {
    return response()->json([
        'message' => 'No email registered for this account'
    ], 422);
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

    return [
        'email' => $user->email,
        'otp' => $otp
    ];
});

if (!is_array($result)) {
    return $result;
}

try {
    $this->sendOtpEmail($result['email'], $result['otp']);
} catch (\Throwable $e) {
    return response()->json([
        'message' => 'OTP delivery failed'
    ], 503);
}

return response()->json([
    'message' => 'New OTP sent successfully'
], 200);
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

    if (!$user->email_verified_at) {
    return response()->json([
        'message' => 'Please verify your email first'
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