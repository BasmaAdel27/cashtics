<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\UserResource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\Request;

class CelebrityController extends Controller
{
    public function MyProfile()
    {
        $profile = User::where('id', auth()->id())
            ->first();

        if (!$profile) {
            return $this->errorResponse(trans('api.profile_not_found'), 404);
        }

        return $this->successResponse(UserResource::make($profile));
    }



}
