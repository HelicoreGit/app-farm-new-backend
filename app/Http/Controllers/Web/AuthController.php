<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Helpers;

use App\Models\User;

class AuthController extends Controller
{

    // login for web
    public function login(Request $request){
        try{
            //fetch requested data
            $arrInput = $request->all();
            
            //validation required
            $arrRules = [
                'email' => 'required',
                'password' => 'required'
            ];
            // Validate data
            $validator = Validator::make($arrInput, $arrRules);
            if ($validator->fails()) {
                // Send Error Response
                return response()->json(['errors' => $validator->errors()], 400);
            }

            $arrAuthData['email'] = $arrInput['email'];
            $decodedPass = base64_decode($arrInput['password']);
            $arrAuthData['password'] = $decodedPass;
            
            //check for authorized user
            if (! $token = auth('api')->attempt($arrAuthData)) {
                return response()->json(['error' => 'Credentials are invalid'], 401);
            }

            //fetch user details
            $userDetails = User::where('email',$arrAuthData['email'])->first();

            if(isset($userDetails) && $userDetails){
                if ($userDetails->login_for == 'App') {
                    return response()->json(['error' => 'Invalid Access'], 400);
                }

                if($userDetails->login_status == 'Active'){
                    return response()->json(["user_data" => $userDetails, "token" => $token], 200); 
                }else{
                    return response()->json(['error' => 'Account is Not Active'], 400);
                } 
            }
            return response()->json(['error' => 'Invalid Email'], 400);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR][Web][AuthController][login]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }
}