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
use Illuminate\Support\Facades\DB;
use App\Helpers;

use App\Models\User;
use App\Models\User\OrganizerDetails;
use App\Models\FarmGlobal;

class OrganizerController extends Controller
{
    //add organizer data
    public function addOrEditOrganizer(Request $request){
        try{
            DB::beginTransaction();

            // fetch requested data
            $arrInput = $request->all();
            $status = null;

            $arrRules = [
                'email' => 'required|email|unique:users,email,'.$arrInput["id"],
                'first_name' => 'required',
                'last_name' => 'required',
                'mobile' => 'required|unique:users,mobile,'.$arrInput["id"],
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

            // update organizer details
            if(isset($arrInput["id"]) && $arrInput["id"]){

                $organizerId = $arrInput["id"];
                
                User::where('id',$arrInput["id"])->update([
                    'email' => $arrInput["email"],
                    'first_name' => $arrInput["first_name"],
                    'last_name' => $arrInput["last_name"],
                    'mobile' => $arrInput["mobile"],
                    'state' => $arrInput["state"],
                    'city' => $arrInput["city"],
                ]);

                OrganizerDetails::where('user_id',$arrInput["id"])->update([
                    "aadhaar" => $arrInput["aadhaar"],
                    "acreage_capacity" => $arrInput["acreage_capacity"]
                ]);

                $status = 'Updated';
            }else{
                // fetch unique_no from global
                $globalData = FarmGlobal::where('id',1)->first();
                $orgNo = $globalData->organizer_no + 1;
                
                //create organizer
                $organizerId = User::create([
                    'unique_no' =>  "ORG_".$orgNo,
                    'email' => $arrInput["email"],
                    'first_name' => $arrInput["first_name"],
                    'last_name' => $arrInput["last_name"],
                    'mobile' =>  $arrInput["mobile"],
                    'state' => $arrInput["state"],
                    'city' => $arrInput["city"],
                    'login_for' =>'Both',
                    'type' => 'Organizer',
                    'password' => bcrypt('12345678'),
                    'added_by' => JWTAuth::user()->id,
                ])->id;

                OrganizerDetails::create([
                    "user_id" => $organizerId,
                    "aadhaar" => $arrInput["aadhaar"],
                    "acreage_capacity" => $arrInput["acreage_capacity"]
                ]);

                // update unique_no for organizer in gloabl
                FarmGlobal::where('id',1)->update(["organizer_no" => $orgNo]);
                $status = 'Added';
            }

            //S3 image path
            $strUserFolder = "/organizer/".$organizerId."/";

            // upload image
            if(isset($arrInput["photo"]) && $arrInput["photo"]){
                $photo = Helpers::uploadFileS3($strUserFolder,$arrInput["photo"]);
                User::where('id', $organizerId)->update(['photo' => $photo]);
            }

            DB::commit();

            return response()->json(['message' => 'Organizer Details '.$status.' Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR][Web][User][OrganizerController][addOrEditOrganizer]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //list all users 
    public function listAllUsers(Request $request){
        try{
            DB::beginTransaction();

            // fetch requested data
            $arrInput = $request->all();

            $userList = User::with('organizer_details')->where('type',$arrInput["user_type"])->get();

            DB::commit();
            return response()->json(['data' => $userList], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR][Web][User][OrganizerController][listAllUsers]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

}