<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WalletResource;
use App\Http\Resources\WithdrawResource;
use App\Models\SpecialOrder;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $withdrawRequests = WithdrawRequest::where('type', '!=', 'withdraw')
            ->with('source')
            ->where('user_id', $user->id)
            ->latest()
            ->paginate(10);

        return $this->paginateResponse(
            WithdrawResource::collection($withdrawRequests),
            $withdrawRequests
        );
    }

}
