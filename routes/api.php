<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\Master\MasterController;
use App\Http\Controllers\Web\User\OrganizerController;
use App\Http\Controllers\Web\User\FarmerController;
use App\Http\Controllers\Web\Production\ProductionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json(['message' => 'Hello world!']);
});

Route::post('/login', [AuthController::class, 'login']);

Route::group(['middleware' => 'jwt', 'prefix' => 'web'], function () {

    // USER ROUTES 
    Route::group(['prefix' => 'user'], function () {
        // add/update organizer
        Route::post('add-update-organizer', [OrganizerController::class, 'addOrEditOrganizer']);
        Route::get('list-users', [OrganizerController::class, 'listAllUsers']);

        // add/update farmer
        Route::post('add-update-farmer', [FarmerController::class, 'addOrEditFarmerDetails']);
        Route::get('farmers-list', [FarmerController::class, 'listAllFarmers']);
    });

    // MASTER ROUTES
    Route::group(['prefix' => 'master'], function () {
        // global crop
        Route::post('add-global-crop', [MasterController::class, 'addGlobalCrop']);
        Route::get('global-crop-list', [MasterController::class, 'globalCropList']);
        Route::get('variety-list/{id}', [MasterController::class, 'globalVarietyList']);

        // fertilizer
        Route::post('add-fertilizer', [MasterController::class, 'addUpdateFetilizerDetails']);
        Route::post('change-fertilizer-status/{id}', [MasterController::class, 'changeFertilizerStatus']);
        Route::get('fertilizer-list', [MasterController::class, 'fertilizerList']);

        // pesticide
        Route::post('add-pesticide', [MasterController::class, 'addUpdatePesticideDetails']);
        Route::post('change-pesticide-status/{id}', [MasterController::class, 'changePesticideStatus']);
        Route::get('pesticide-list', [MasterController::class, 'pesticideList']);

        // irrigation
        Route::post('add-irrigation', [MasterController::class, 'addUpdateIrrigationDetails']);
        Route::post('change-irrigation-status/{id}', [MasterController::class, 'changeIrrigationStatus']);
        Route::get('irrigation-list', [MasterController::class, 'irrigationList']);

        // crop tasks
        Route::post('add-update-crop-task', [MasterController::class, 'addUpdateCropTaskDetails']);
        Route::post('change-crop-task-status/{id}', [MasterController::class, 'changeCropTaskStatus']);
        Route::get('crop-task-list', [MasterController::class, 'cropTaskList']);

        // crop calendar
        Route::post('add-update-crop-calendar', [MasterController::class, 'addUpdateCropCalendarDetails']);
        Route::post('change-crop-calendar-status/{id}', [MasterController::class, 'changeCropCalendarStatus']);
        Route::get('crop-calendar-list', [MasterController::class, 'cropCalendarList']);
    });

    // PRODUCTION ROUTES
    Route::group(['prefix' => 'production'], function () {
        // production plan
        Route::post('add-update-production-plan', [ProductionController::class, 'addProductionPlanData']);
        Route::get('production-plan-list', [ProductionController::class, 'listProductionPlan']);

        Route::post('add-production-plan-farmers', [ProductionController::class, 'addProductionPlanFarmers']);

        // parent seed
        Route::post('add-update-parent-seed-stock', [ProductionController::class, 'addUpdateParentSeedStock']);
        Route::get('parent-seed-stock-list', [ProductionController::class, 'parentSeedStockList']);
        Route::post('change-parent-seed-stock-status/:id', [ProductionController::class, 'changeParentSeedStockStatus']);
    });
});
