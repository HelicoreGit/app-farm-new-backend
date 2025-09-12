<?php

namespace App\Models\Production;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionPlan extends Model
{
    protected $table = 'production_plan';
    protected $guarded = [];

    public function crop_obj(){
        return $this->hasOne('App\Models\Master\CropMaster','id','crop_id');
    }

    public function variety_obj(){
        return $this->hasOne('App\Models\Master\VarietyMaster','id','variety_id');
    }

    public function organizers(){
        return $this->hasMany('App\Models\Production\ProductionPlanOrganizers','plan_id','id');
    }
}