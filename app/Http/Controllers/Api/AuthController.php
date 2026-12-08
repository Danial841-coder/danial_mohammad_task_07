<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;use App\Http\Requests\RegisterRequest;use App\Models\User;use App\Support\ApiResponse;use Illuminate\Http\Request;use Illuminate\Support\Facades\Hash;use Tymon\JWTAuth\Facades\JWTAuth;
class AuthController extends Controller {
 public function register(RegisterRequest $r){$data=$r->validated();if(empty($data['email']))$data['email']='patient+'.preg_replace('/[^0-9]/','',$data['phone']).'@dental.local';if(User::where('email',$data['email'])->exists())return ApiResponse::error('An account already uses this generated email. Please provide an email address.',409);$u=User::create($data);$u->assignRole('patient');$token=auth('api')->login($u);return ApiResponse::success(['access_token'=>$token,'token_type'=>'bearer','expires_in'=>auth('api')->factory()->getTTL()*60,'user'=>$u->load('roles','permissions')],'Account created.',201);}
 public function login(Request $r){$data=$r->validate(['email'=>'nullable|required_without:phone|email','phone'=>'nullable|required_without:email|string','password'=>'required|string']);$credentials=['password'=>$data['password']];if(!empty($data['email']))$credentials['email']=$data['email'];else $credentials['phone']=$data['phone'];if(!$token=auth('api')->attempt($credentials))return ApiResponse::error('Invalid credentials.',401);$u=auth('api')->user();if(!$u->is_active)return ApiResponse::error('This account is inactive.',403);return ApiResponse::success($this->tokenData($token,$u),'Login successful.');}
 public function logout(){auth('api')->logout();return ApiResponse::success(null,'Logged out successfully.');}
 public function refresh(){return ApiResponse::success($this->tokenData(auth('api')->refresh(),auth('api')->user()),'Token refreshed.');}
 public function me(){return ApiResponse::success(auth('api')->user()->load('roles','permissions'),'Current user.');}
 private function tokenData($token,$u){return ['access_token'=>$token,'token_type'=>'bearer','expires_in'=>auth('api')->factory()->getTTL()*60,'user'=>$u->load('roles','permissions')];}
}
