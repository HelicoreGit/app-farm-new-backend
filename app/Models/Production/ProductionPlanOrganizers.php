<?php

namespace App\Models\Production;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductionPlanOrganizers extends Model
{
    protected $table = 'production_plan_organizers';
    protected $guarded = [];

    public function farmers(){
        return $this->hasMany('App\Models\Production\ProductionPlanFarmers','plan_organizer_id','id');
    }

}