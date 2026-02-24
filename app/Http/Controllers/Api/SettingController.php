<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SettingResource;
use App\Http\Resources\SocialWebsiteResource;
use App\Models\Setting;
use App\Models\SocialWebsite;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function settings()
    {
        $settings = Setting::first();
        return $this->successResponse(SettingResource::make($settings));
    }

    public function socialWebsites()
    {
        $socials=SocialWebsite::where('active',true)->orderByRaw('ISNULL(`order`), `order` ASC')->get();
        return $this->successResponse(SocialWebsiteResource::collection($socials));

    }
}
