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
use App\Models\User\Farmer;

class FarmerController extends Controller
{
    //add farmer data
    public function addOrEditFarmerDetails(Request $request){
        try{
            DB::beginTransaction();

            // fetch requested data
            $arrInput = $request->all();

            $status = null;

            $arrRules = [
                'first_name' => 'required',
                'last_name' => 'required',
                'mobile' => 'required|unique:users',
                'state' => 'required',
                'father_name' => 'required',
                'district' => 'required',
                'village' => 'required',
                'latitude' => 'required',
                'longitude' => 'required'
            ];
            // Validate data
            $validator = Validator::make($arrInput, $arrRules);
            if ($validator->fails()) {
                // Send Error Response
                return response()->json(['errors' => $validator->errors()], 400);
            }

            if(isset($arrInput["photo"]) && $arrInput["photo"]){
                $photo = $arrInput["photo"];
                unset($arrInput["photo"]);
            }

            if(isset($arrInput["id"]) && $arrInput["id"]){
                $farmerId = $arrInput["id"];
                unset($arrInput["id"]);

                // update farmer details
                Farmer::where('id',$farmerId)->update($arrInput);
                $status = 'Updated';
            }else{
                $arrInput["added_by"] = JWTAuth::user()->id;
                //create farmer
                $farmerId = Farmer::create($arrInput)->id;
                $status = 'Added';
            }

            //S3 image path
            $strUserFolder = "/farmer/".$farmerId."/";

           if(isset($photo) && $photo){
                $photo = Helpers::uploadFileS3($strUserFolder,$photo);
                Farmer::where('id', $farmerId)->update(['photo' => $photo]);
            }

            DB::commit();

            return response()->json(['message' => 'Farmer Details '. $status .' Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR][Web][User][FarmerController][addOrEditFarmerDetails]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //list all farmers 
    public function listAllFarmers(Request $request){
        try{
            DB::beginTransaction();

            $farmersList = Farmer::all();

            DB::commit();
            return response()->json(['data' => $farmersList], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR][Web][User][FarmerController][listAllFarmers]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

}