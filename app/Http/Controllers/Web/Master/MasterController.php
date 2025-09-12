<?php

namespace App\Http\Controllers\Web\Master;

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

use App\Models\Master\CropMaster;
use App\Models\Master\VarietyMaster;
use App\Models\Master\IrrigationMaster;
use App\Models\Master\PesticideMaster;
use App\Models\Master\FertilizerMaster;
use App\Models\Master\WeatherLocationMaster;
use App\Models\Master\CropCalendarTemplate;
use App\Models\Master\CropTaskTemplate;

class MasterController extends Controller
{  
    // add crop & its varieties
    public function addGlobalCrop(Request $request){
        try{
            DB::beginTransaction();

            $arrInput = $request->all();

            // json decode
            if(isset($arrInput["variety_details"]) && $arrInput["variety_details"]){
                $varietyDetails = json_decode($arrInput["variety_details"],true);
                // $varietyDetails = $arrInput["variety_details"];
                unset($arrInput["variety_details"]);
            }

            //S3 image path
            $strUserFolder = "/crop/";

            // if isset crop image upload to s3
            if(isset($arrInput["image"]) && $arrInput["image"]){
                $arrInput["image"] = Helpers::uploadFileS3($strUserFolder,$arrInput["image"]);  
            } 

            // add data in crop master
            $cropId = CropMaster::create($arrInput)->id;

            // add varieties in variety master 
            if(isset($varietyDetails) && $varietyDetails){
                foreach($varietyDetails as $value){
                    // set crop id
                    $value["crop_id"] = $cropId;
                    $varietyData = VarietyMaster::create($value);                   
                }
            }

            DB::commit();

            return response()->json(["message" => 'Crop Details Added Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [addGlobalCrop]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //crop list with its varieties
    public function globalCropList(Request $request){
        try{
            $cropDetails =  CropMaster::with('varieties')->get();

            return response()->json(["data" => $cropDetails], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [globalCropList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //variety list of specific crop
    public function globalVarietyList($id){
        try{
            $varietyList =  VarietyMaster::where('crop_id',$id)->get();

            return response()->json(["data" => $varietyList], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [globalVarietyList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // add update irrigation data
    public function addUpdateIrrigationDetails(Request $request){
        try{
            DB::beginTransaction();
            $arrInput = $request->all();

            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                IrrigationMaster::where('id',$arrInput["id"])->update($arrInput);
                DB::commit();
                return response()->json(["message" => "Data Updated Sucessfully"], 200);
            }else{
                // add data
                IrrigationMaster::create($arrInput);
                DB::commit();           
                return response()->json(["message" => "Data Added Sucessfully"], 200);
            }
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [addUpdateIrrigationDetails]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //change irrigation status
    public function changeIrrigationStatus(Request $request, $id){
        try{
            DB::beginTransaction();
            IrrigationMaster::where('id',$id)->update(["status" => $request->status]);
            DB::commit(); 
            return response()->json(["message" => "Status Updated Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [changeIrrigationStatus]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //irrigation list
    public function irrigationList(Request $request){
        try{
            $irrigationList = IrrigationMaster::all();
            return response()->json(["data" => $irrigationList], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [irrigationList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // add update fertilizer data
    public function addUpdateFetilizerDetails(Request $request){
        try{
            DB::beginTransaction();
            $arrInput = $request->all();

            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                FertilizerMaster::where('id',$arrInput["id"])->update($arrInput);
                DB::commit();
                return response()->json(["message" => "Data Updated Sucessfully"], 200);
            }else{
                FertilizerMaster::create($arrInput);
                DB::commit();         
                return response()->json(["message" => "Data Added Sucessfully"], 200);
            }
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [addUpdateFertilizerDetails]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //change fertilizer status
    public function changeFertilizerStatus(Request $request, $id){
        try{
            DB::beginTransaction();

            FertilizerMaster::where('id',$id)->update(["status" => $request->status]);

            DB::commit();
            return response()->json(["message" => "Status Updated Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [changeFertilizerStatus]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //fertilizer list
    public function fertilizerList(Request $request){
        try{
            $fertilizerList = FertilizerMaster::all();

            return response()->json(["data" => $fertilizerList], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [fertilizerList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // add update pesticide data
    public function addUpdatePesticideDetails(Request $request){
        try{
            DB::beginTransaction();
            $arrInput = $request->all();

            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                PesticideMaster::where('id',$arrInput["id"])->update($arrInput);
                DB::commit();
                return response()->json(["message" => "Data Updated Sucessfully"], 200);
            }else{
                PesticideMaster::create($arrInput);   
                DB::commit();            
                return response()->json(["message" => "Data Added Sucessfully"], 200);
            }
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [addUpdatePesticideDetails]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //change pesticide status
    public function changePesticideStatus(Request $request, $id){
        try{
            DB::beginTransaction();

            PesticideMaster::where('id',$id)->update(["status" => $request->status]);

            DB::commit();
            return response()->json(["message" => "Status Updated Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [changePesticideStatus]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //pesticide list
    public function pesticideList(Request $request){
        try{
            $pesticideList = PesticideMaster::all();

            return response()->json(["data" => $pesticideList], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [pesticideList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // add update crop task data
    public function addUpdateCropTaskDetails(Request $request){
        try{
            DB::beginTransaction();
            $arrInput = $request->all();
            $status = null;
            
            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                CropTaskTemplate::where('id',$arrInput["id"])->update($arrInput);
                $status = 'Updated';
            }else{
                CropTaskTemplate::create($arrInput);
                $status = 'Added';
            }
            DB::commit();
            return response()->json(["message" => "Data ".$status." Sucessfully"], 200);

        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [addUpdateCropTaskDetails]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //change crop task status
    public function changeCropTaskStatus(Request $request, $id){
        try{
            DB::beginTransaction();

            CropTaskTemplate::where('id',$id)->update(["status" => $request->status]);

            DB::commit();
            return response()->json(["message" => "Status Updated Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [changeCropTaskStatus]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //crop task list
    public function cropTaskList(Request $request){
        try{
            $cropTaskList = CropTaskTemplate::all();

            return response()->json(["data" => $cropTaskList], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [cropTaskList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // add update crop calendar data
    public function addUpdateCropCalendarDetails(Request $request){
        try{
            DB::beginTransaction();
            $arrInput = $request->all();
            $status = null;
            
            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                CropCalendarTemplate::where('id',$arrInput["id"])->update($arrInput);
                $status = 'Updated';
            }else{
                CropCalendarTemplate::create($arrInput);
                $status = 'Added';
            }
            DB::commit();
            return response()->json(["message" => "Data ".$status." Sucessfully"], 200);

        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [addUpdateCropCalendarDetails]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //change crop calendar status
    public function changeCropCalendarStatus(Request $request, $id){
        try{
            DB::beginTransaction();

            CropCalendarTemplate::where('id',$id)->update(["status" => $request->status]);

            DB::commit();
            return response()->json(["message" => "Status Updated Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [changeCropCalendarStatus]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //crop calendar list
    public function cropCalendarList(Request $request){
        try{
            $cropCalendarList = CropCalendarTemplate::all();

            return response()->json(["data" => $cropCalendarList], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Master] [MasterController] [cropCalendarList]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

}