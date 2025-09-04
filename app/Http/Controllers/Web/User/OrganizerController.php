<?php

namespace App\Http\Controllers\Web\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

use App\Models\User;
use App\Models\User\OrganizerDetails;

class OrganizerController extends Controller
{

    //add organizer data
    public function addOrEditOrganizer(Request $request){
        try{
            // fetch requested data
            $arrInput = $request->all();

            $arrRules = [
                'email' => 'required|email|unique:users',
                'first_name' => 'required',
                'last_name' => 'required',
                'mobile' => 'required|unique:users',
                'state' => 'required',
                'city' => 'required',
                'aadhaar' => 'required|max:12',
                'acreage_capacity' => 'required'
            ];
            // Validate data
            $validator = Validator::make($arrInput, $arrRules);
            if ($validator->fails()) {
                // Send Error Response
                return response()->json(['errors' => $validator->errors()], 400);
            }

            $arrInput["password"]  = bcrypt('12345678');

            if(isset($arrInput["photo"]) && $arrInput["photo"]){
                $photo = $arrInput["photo"];
                unset($arrInput["photo"]);
            }
  
            $globalData = FarmGlobal::where('id',1)->first();
            $orgNo = $globalData->organizer_no + 1;
            $arrInput["unique_no"] = "ORG_".$orgNo;
            FarmGlobal::where('id',1)->update(["organizer_no" => $orgNo]);

            $acreAgeCap = $arrInput["acreage_capacity"];
            $aadhar = $arrInput["aadhaar"];

            unset($arrInput["acreage_capacity"]);
            unset($arrInput["aadhaar"]);

            // set login_for web /app / both 
            $arrInput["login_for"] = 'Both';
            
            //create organizer
            $userAdded = User::create($arrInput)->id;

            OrganizerDetails::create([
                "user_id" => $userAdded->id,
                "aadhaar" => $aadhar,
                "acreage_capacity" => $acreAgeCap
            ]);

            //S3 image path
            $strUserFolder = "/organizer/".$userAdded."/";

            if(isset($photo) && $photo){
                $photo = Helpers::uploadFileS3($strUserFolder,$photo);
                User::where('id', $userAdded)->update(['photo' => $photo]);
            }

            if($userAdded){
                return response()->json(['message' => 'User Details Added Sucessfully'], 200);
            }
        }catch (\Throwable $th) {
            Log::info("[ERROR][Web][User][OrganizerController][addOrEditOrganizer]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }
}