<?php
namespace App;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDF;
use DB;

use App\Models\User;
use App\Models\Error;

class Helpers
{
    public static function uploadFileS3($strFilePath, $objFile){
        try {            
            $extension = $objFile->getClientOriginalName();
            $strUploadFilePath = "Farm-New".$strFilePath.rand(1,1000000).'-'.$extension;
            $fileUrl = Storage::disk('spaces')->put($strUploadFilePath, file_get_contents($objFile),'public');
            $url = Storage::disk('spaces')->url($strUploadFilePath);
            return $url;
        } catch (\Throwable $th) {
            Log::info("[ERROR][Helpers]" . $th);
            return response()->json(['error' => 'something went wrong'], 500);
        } 
    }

    public static function uploadStorageFileS3($strFilePath, $strFolderPath){
		try {
			$strStoragePath = Storage::path($strFilePath);
			$strUploadFilePath =  "Farm-New/".$strFolderPath . $strFilePath;
			Storage::disk('spaces')->put($strUploadFilePath, file_get_contents($strStoragePath),'public'); // public ,upload
			Storage::delete($strFilePath);
			return Storage::disk('spaces')->url($strUploadFilePath);
		} catch (\Throwable $th) {
            Log::info("[ERROR][Helpers]" . $th);
			return response()->json(['error' => 'something went wrong'], 500);
		}
	}

    public static function addErrorLog($e){
		try {
			Error::create([
                'message'    => $e->getMessage(),
                'file'       => $e->getFile(),
                'line'       => $e->getLine(),
                'stacktrace' => $e->getTraceAsString(),
            ]);
		} catch (\Throwable $th) {
            Log::info("[ERROR][Helpers]" . $th);
			return response()->json(['error' => 'something went wrong'], 500);
		}
	}
}