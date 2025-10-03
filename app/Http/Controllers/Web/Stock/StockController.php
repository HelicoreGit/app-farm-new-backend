<?php

namespace App\Http\Controllers\Web\Stock;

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

use App\Models\Stock\ParentSeedStock;

class StockController extends Controller 
{
    // add update parent seed stock data
    public function addUpdateParentSeedStock(Request $request){
        try{
            DB::beginTransaction();
            $arrInput = $request->all();
            $action = null;

            // update data 
            if(isset($arrInput) && isset($arrInput["id"])){
                ParentSeedStock::where('id',$arrInput["id"])->update($arrInput);
                $action = "Updated";
            }else{
                // add data
                ParentSeedStock::create($arrInput);
                $action = "Added";
            }

            DB::commit();
            return response()->json(["message" => "Data ".$action." Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //change parent seed status
    public function changeParentSeedStockStatus(Request $request, $id){
        try{
            DB::beginTransaction();

            ParentSeedStock::where('id',$id)->update(["status" => $request->status]);

            DB::commit();
            return response()->json(["message" => "Status Updated Sucessfully"], 200);
        }catch (\Throwable $th) {
            DB::rollBack();
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }

    //parent seed stock list
    public function parentSeedStockList(Request $request){
        try{
            $parentSeedStockList = ParentSeedStock::all();

            return response()->json(["data" => $parentSeedStockList], 200);
        }catch (\Throwable $th) {
            Helpers::addErrorLog($th);
            return response()->json(['error' => 'something went wrong'], 500);
        }
    }
}