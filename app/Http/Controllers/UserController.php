<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response as HttpFoundationResponse;

class UserController extends Controller
{
   

public function Register(Request $request){

    $request->validate([ 'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:users,phone',
            'password' => 'required|string|confirmed',
            'role' => 'prohibited',
        ]);

    
    $user=User::create(['name'=>$request->name,
    'phone'=>$request->phone,
    'password'=>Hash::make($request->password)]);
 return response()->json(['message'=>'User Registered Successfully','User'=>$user],201);




}  public function Login(Request $request){
    $request->validate(['phone'=>'required|string','password'=>'required|string']);
    if(!Auth::attempt($request->only('phone','password')))
    return response()->json(['message'=>'invalid phone or password'],401);
    
   $user=User::where('phone',$request->phone)->firstOrfail();
   $token=$user->createToken('auth_Token')->plainTextToken;
   return response()->json(['message'=>'Login Successfully','User'=>$user,'Token'=>$token],201);
}



public function logout(Request $request){
    $request->user()->currentAccessToken()->delete();
     return response()->json(['message'=>'logout Successfully'],200);

}
}