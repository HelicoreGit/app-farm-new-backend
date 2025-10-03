<?php

namespace App\Http\Controllers\Web\Production;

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

use App\Models\Master\IrrigationMaster;
use App\Models\Master\PesticideMaster;
use App\Models\Master\FertilizerMaster;
use App\Models\Master\WeatherLocationMaster;
use App\Models\Master\CropCalendarTemplate;
use App\Models\Master\CropTaskTemplate;

use App\Models\Production\ProductionPlan;
use App\Models\Production\ProductionPlanOrganizers;
use App\Models\Production\ProductionPlanFarmers;
use App\Models\Production\ParentSeedStock;
use App\Models\Production\ParentSeedDispatch;

class ProductionController extends Controller
{  
    // add production plan
    public function addUpdateProductionPlanData(Request $request){
        try{
            DB::beginTransaction();

            $arrInput = $request->all();

            if(isset($arrInput["sowing_window_start"]) && isset($arrInput["sowing_window_end"]) && isset($arrInput["variety_id"])){
                // Fetch maturity days from variety
                $varietyData = VarietyMaster::where('id',$arrInput["variety_id"]);

                // caclulate harvesting days from its sowing date and maturity days
                $arrInput["harvest_window_start"] = date('Y-m-d', strtotime($arrInput["sowing_window_start"] . " +$varietyData->maturity_days days"));

                $arrInput["harvest_window_end"] = date('Y-m-d', strtotime($arrInput["sowing_window_end"] . " +$varietyData->maturity_days days"));
            }

            // action for update / add
            $action = null;

            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                ProductionPlan::where('id',$arrInput["id"])->update($arrInput);
                $action = "Updated";
            }else{
                // create production plan
                ProductionPlan::create($arrInput);
                $action = "Added";
            }           

            DB::commit();
            return response()->json(["message" => 'Production Plan '.$action.' Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // list production plan
    public function listProductionPlan(Request $request){
        try{
            $arrInput = $request->all();

            // fetch production plan list
            $productionPlanlist = ProductionPlan::where('created_at', '>=', $arrInput["start_date"])->where('created_at', '<=', $arrInput["end_date"])->get();

            return response()->json(["data" => $productionPlanlist], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    // add production plan farmers
    public function addProductionPlanFarmers(Request $request){
        try{
            DB::beginTransaction();

            $arrInput = $request->all();

            if(isset($arrInput["production_plan_farmers"]) && $arrInput["production_plan_farmers"]){
                $productionPlanFarmers = json_decode($arrInput["production_plan_farmers"]);
                unset($arrInput["production_plan_farmers"]);
            }

            // create production plan
            $productionOrgId = ProductionPlanOrganizers::create($arrInput)->id;

            $totalacreage = 0;

            foreach($productionPlanFarmers as $farmer){
                ProductionPlanFarmers::create($farmer);
                $totalacreage += $farmer->production_acreage;
            }

            ProductionPlanOrganizers::where('id',$productionOrgId)->update([
                "allocated_acreage" => $totalacreage
            ]);

            $productionPlanData = ProductionPlan::where('id',$arrInput["plan_id"])->first();

            $varietyData = VarietyMaster::where('id',$productionPlanData->variety_id)->first();
            
            $productionPlanData->update([
                "parent_seed_indent" => $totalacreage * $varietyData->seed_rate_per_acre
            ]);

            DB::commit();
            return response()->json(["message" => 'Farmers Added to the Production Plan Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    
    // add parent seed dispatch
    public function addParentSeedDispatch(Request $request){
        try{
            DB::beginTransaction();

            $arrInput = $request->all();

            ParentSeedDispatch::create($arrInput);

            DB::commit();
            return response()->json(["message" => 'Dispatched Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

}