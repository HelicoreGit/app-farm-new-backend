<?php

namespace App\Models\Master;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CropMaster extends Model
{
    protected $table = 'crop_master';
    protected $guarded = [];

    public function varieties(){
        return $this->hasMany('App\Models\Master\VarietyMaster','crop_id','id');
    }
}