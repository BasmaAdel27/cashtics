<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AgeRangeResource;
use App\Http\Resources\CityResource;
use App\Http\Resources\CountryResource;
use App\Http\Resources\ServiceNameResource;
use App\Http\Resources\SocialResource;
use App\Http\Resources\TicketDepartmentResource;
use App\Http\Resources\UserResource;
use App\Models\AgeRange;
use App\Models\City;
use App\Models\Country;
use App\Models\ServiceName;
use App\Models\Social;
use App\Models\TicketDepartment;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;

class BasicListController extends Controller
{
    public function countries()
    {
        $countries=Country::whereHas('cities')->where('status',true)->get();
        return $this->successResponse(CountryResource::collection($countries));
    }


    public function cities($country_id)
    {
        $cities=City::where('country_id',$country_id)->where('status',true)->get();
        return $this->successResponse(CityResource::collection($cities));

    }

    public function socials()
    {
        $socials = Social::where('status', true)
            ->whereHas('servicesNames', function ($q) {
                $q->where('status', true);
            })
            ->orderByRaw('ISNULL(`order`), `order` ASC')->get();

        return $this->successResponse(SocialResource::collection($socials));

    }

    public function ageRanges()
    {
        $ageRanges=AgeRange::where('status',true)->orderByRaw('ISNULL(`order`), `order` ASC')->get();
        return $this->successResponse(AgeRangeResource::collection($ageRanges));
    }

    public function servicesNames()
    {
        $servicesNames=ServiceName::where('status',true)->whereHas('social',function ($q){
            $q->where('status',true);
        })->orderByRaw('ISNULL(`order`), `order` ASC')->get();
        return $this->successResponse(ServiceNameResource::collection($servicesNames));
    }


    public function allUsers()
    {
       $users=User::where('is_popular',false)->where('type','user')->get();
       return $this->successResponse(UserResource::collection($users));
    }


    public function walletAmount(Request $request)
    {
        $user = auth()->user();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['amount' => 0]
        );

        $wallet->amount += $request->amount;
        $wallet->save();

        return response()->json([
            'success' => true,
            'wallet' => $wallet,
        ]);
    }

    public function TicketDepartments()
    {
        $departments=TicketDepartment::where('status',true)->orderByRaw('ISNULL(`order`), `order` ASC')->get();
        return $this->successResponse(TicketDepartmentResource::collection($departments));
    }
}
