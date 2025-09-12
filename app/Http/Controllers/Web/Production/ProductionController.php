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

class ProductionController extends Controller
{  

    // add production plan
    public function addProductionPlanData(Request $request){
        try{
            DB::beginTransaction();

            $arrInput = $request->all();

            // create production plan
            ProductionPlan::create($arrInput);

            DB::commit();

            return response()->json(["message" => 'Production Plan Added Sucessfully'], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            Log::info("[ERROR] [Web] [Production] [ProductionController] [addProductionPlanData]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }
}