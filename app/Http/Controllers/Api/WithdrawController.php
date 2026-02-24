<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\WithdrawRequest;
use App\Http\Resources\WithdrawResource;
use App\Models\Wallet;
use App\Models\WithdrawMethod;
use App\Models\WithdrawRequest as Withdraw;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WithdrawController extends Controller
{
    public function store(WithdrawRequest $request)
    {
        $data = $request->validated();
        $user = auth()->user();
        $data['user_id'] = $user->id;
        $data['type'] = 'withdraw';
        $data['status'] = 'pending';
        $data['source_type'] = \App\Models\User::class;
        $data['source_id'] = auth()->id();

        $existingRequest = Withdraw::where('user_id', $user->id)
            ->where('type', 'withdraw')
            ->where('status', 'pending')
            ->first();

        if ($existingRequest) {
            return $this->errorResponse(message: trans('api.you_have_already_request_in_pending'));
        }

        // Validate amount exists
        if (!isset($data['amount'])) {
            return $this->errorResponse(message: trans('api.amount_is_required'));
        }

        $wallet = Wallet::where('user_id', $user->id)->first();
        $pay_method = $data['pay_method'] ?? null;

        if (!$pay_method) {
            return $this->errorResponse(message: trans('api.payment_method_is_required'));
        }

        $withdraw_method = WithdrawMethod::where('name', $pay_method)->first();

        if (!$withdraw_method) {
            return $this->errorResponse(message: trans('api.invalid_payment_method'));
        }

        $amount = (float) $data['amount'];

        if (!$wallet || $wallet->amount < $amount) {
            return $this->errorResponse(message: trans('api.you_dont_have_sufficient_balance'));
        }

        if ($amount < $withdraw_method->amount) {
            return $this->errorResponse(message: trans('api.you_cant_withdraw_less_than') . ' ' . $withdraw_method->amount);
        }

        $commission = 0;
        $totalDeduct = $amount;

        if ($pay_method === 'Binance USDT') {
            $commissionRate = ($withdraw_method->commission_percent ?? 0) / 100;
            $commission = $amount * $commissionRate;
            $totalDeduct = $amount + $commission;

            if ($wallet->amount < $totalDeduct) {
                return $this->errorResponse(message: trans('api.you_dont_have_sufficient_balance'));
            }
        }

        // Start transaction to ensure atomicity
        DB::beginTransaction();

        try {
            // Lock wallet to prevent race conditions
            $wallet = Wallet::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                DB::rollBack();
                return $this->errorResponse(message: trans('api.you_dont_have_sufficient_balance'));
            }

            // Double-check balance after locking
            if ($wallet->amount < $totalDeduct) {
                DB::rollBack();
                return $this->errorResponse(message: trans('api.you_dont_have_sufficient_balance'));
            }

            // Deduct amount from wallet immediately (will be refunded if rejected)
            $wallet->decrement('amount', $totalDeduct);

            // Store commission in metadata or add commission field
            $data['commission'] = $commission;
            $data['total_deduct'] = $totalDeduct;

            // Create withdraw request
            $withdraw = Withdraw::create($data);

            DB::commit();

            return $this->successResponse(WithdrawResource::make($withdraw), trans('api.created_successfully'));
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Withdraw request creation failed: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.withdraw_request_failed'));
        }
    }


    public function index()
    {
        $data=Withdraw::where('type','withdraw')->where('user_id',auth()->id())->paginate(10);
        return $this->paginateResponse(WithdrawResource::collection($data),$data);
    }
}
