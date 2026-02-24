<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WithdrawBalanceRequestResource;
use App\Http\Resources\WithdrawMethodResource;
use App\Models\WithdrawMethod;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;

class WithdrawMethodController extends Controller
{
    public function index()
    {
        $withdraw_methods=WithdrawMethod::where('is_active',true)->get();
        return $this->successResponse(WithdrawMethodResource::collection($withdraw_methods));
    }

    public function withdrawBalanceRequests()
    {
        $types = ['SpaceRemit Wallet', 'Binance USDT', 'Paypal', 'Western Union'];

        $requests = WithdrawRequest::where('user_id',auth()->id())->whereIn('pay_method', $types)->paginate(10);

        return $this->paginateResponse(WithdrawBalanceRequestResource::collection($requests),$requests);
    }

}
