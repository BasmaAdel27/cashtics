<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SpecialOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\SpecialOrderResource;
use App\Http\Resources\SubmissionSpecialOrderResource;
use App\Models\Order;
use App\Models\OrderAnswer;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SpecialOrder;
use App\Models\SubmissionSpecialOrder;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpecialOrderController extends Controller
{
    public function createOrder(SpecialOrderRequest $request)
    {
        $data = $request->validated();
        $user = auth()->user();
        $site_commission=optional(Setting::first())->commission_percentage ?? 0;

        DB::beginTransaction();

        try {
            $order = Order::create([
                'user_id'      => $user->id,
                'celebrity_id' => $request->celebrity_id,
                'payment_method' => $data['payment_method'],
                'total_price'  => 0,
            ]);

            $total = 0;

            foreach ($request->services as $serviceData) {
                $service = Service::find($serviceData['service_id']);

                if (!$service) {
                    DB::rollBack();
                    return $this->errorResponse("Service not found (ID: {$serviceData['service_id']})", 404);
                }

                $special_order = SpecialOrder::create([
                    'order_id'  => $order->id,
                    'service_id'=> $service->id,
                    'details'   => $serviceData['details'],
                    'link'      => $serviceData['link'],
                    'question'  => $serviceData['question'] ?? null,
                    'status'    => 'pending',
                    'price_after_commission'=>round($service->price - ($service->price*$site_commission / 100),2),
                ]);

                // Handle quiz-like video service
                if ($service->serviceName->type === 'video') {
                    if (empty($serviceData['question']) || empty($serviceData['answers']) || !isset($serviceData['correct_answer_index'])) {
                        DB::rollBack();
                        return $this->errorResponse(null, message: trans('api.Question_field_is_required') . ' (Service ID: ' . $service->id . ')');
                    }

                    foreach ($serviceData['answers'] as $index => $answerText) {
                        $special_order->answers()->create([
                            'answer'  => $answerText,
                            'correct' => $index == $serviceData['correct_answer_index'] ? 1 : 0,
                        ]);
                    }
                }

                // Handle file uploads
                if (!empty($serviceData['files']) && is_array($serviceData['files'])) {
                    foreach ($serviceData['files'] as $file) {
                        $special_order->addMedia($file)->toMediaCollection('special_orders');
                    }
                }

                $total += $service->price ?? 0;
            }

            $total_price=round($total - ($total * ($site_commission/100)),2);
            $order->update(['total_price' => $total_price]);

            // Handle wallet payment inside the transaction
            if ($request->payment_method === 'wallet') {
                $walletResult = $this->handleWalletPayment($order);

                if ($walletResult !== true) {
                    DB::rollBack();
                    return $walletResult; // error response
                }
            }

            DB::commit();
            return $this->successResponse(OrderResource::make($order), message: trans('api.order_created_successfully'));

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(message: $e->getMessage());
        }
    }
    protected function handleWalletPayment(Order $order)
    {
        $userWallet = Wallet::firstWhere('user_id', auth()->id());

        if (!$userWallet) {
            return $this->errorResponse(trans('api.you_dont_have_money_in_your_wallet'));
        }

        if ($userWallet->amount < $order->total_price) {
            return $this->errorResponse(trans('api.insufficient_funds'));
        }

        // Deduct money
        $userWallet->decrement('amount', $order->total_price);

        $order->update(['payment_status' => 'succeeded']);


        // Cancel unpaid orders instead of hard delete
        Order::where('user_id', auth()->id())
            ->whereNull('payment_status')
            ->where('id', '!=', $order->id)
            ->delete();


            $order->withdrawRequests()->create([
                'type' => 'request',
                'status' => 'completed',
                'amount' => -$order->total_price,
                'user_id' => auth()->id(),
                'pay_method' => 'wallet',
            ]);

        return true;
    }

    public function celebrityOrders(Request $request)
    {
        $statusTranslations = [
            'قيد الانتظار'        => 'pending',
            'جاري التنفيذ' => 'in progress',
            'منتهي'       => 'completed',
            'ملغي'        => 'canceled',
            'pending' => 'pending',
            'in progress' => 'in progress',
            'completed' => 'completed',
            'canceled' => 'canceled',
        ];

        if (auth()->user()->type !== 'celebrity' || auth()->user()->is_popular !== 1) {
            return $this->errorResponse(null, message: trans('api.unauthorized'), code: 403);
        }
        $query = SpecialOrder::query()->whereHas('order', function ($q) {
            $q->where('celebrity_id', auth()->id());
        });

        if ($request->filled('order_status')) {
            $inputStatus = $request->order_status;

            $status = $statusTranslations[$inputStatus] ?? $inputStatus;
            $query->where('status', $status);
        }

        $orders = $query->latest()->paginate(10);

        return $this->paginateResponse(SpecialOrderResource::collection($orders), $orders);
    }


    public function acceptSpecialOrder($specialOrder_id)
    {
        $user = auth()->user();
        $specialOrder=SpecialOrder::find($specialOrder_id);


        if ($user->type !== 'celebrity' || !$user->is_popular) {
            return $this->errorResponse(null, message: trans('api.unauthorized'), code: 403);
        }

        if (!$specialOrder || $specialOrder->order->celebrity_id !== $user->id) {
            return $this->errorResponse(null, message: trans('api.not_your_order'), code: 403);
        }

        if (in_array($specialOrder->status, ['in progress', 'completed'])) {
            return $this->errorResponse(null, message: trans('api.order_already_accepted'), code: 400);
        }

        $specialOrder->update([
            'status' => 'in progress',
        ]);

        return $this->successResponse(SpecialOrderResource::make($specialOrder), message: trans('api.order_accepted_successfully'));
    }
    public function declineSpecialOrder($specialOrder_id)
    {
        $user = auth()->user();
        $specialOrder=SpecialOrder::find($specialOrder_id);


        if ($user->type !== 'celebrity' || !$user->is_popular) {
            return $this->errorResponse(null, message: trans('api.unauthorized'), code: 403);
        }

        if (!$specialOrder || $specialOrder->order->celebrity_id !== $user->id) {
            return $this->errorResponse(null, message: trans('api.not_your_order'), code: 403);
        }

        if ($specialOrder->status=='canceled') {
            return $this->errorResponse(null, message: trans('api.order_already_canceled'), code: 400);
        }

        $specialOrder->update([
            'status' => 'canceled',
        ]);
            DB::transaction(function () use ($specialOrder) {
                $userWallet = Wallet::where('user_id', $specialOrder->order->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $userWallet->amount += $specialOrder->price_after_commission;
                $userWallet->save();
                $specialOrder->withdrawRequests()->create([
                    'user_id' => $specialOrder->order->user_id,
                    'amount' => $specialOrder->price_after_commission,
                    'type' => 'refund',
                    'status' => 'canceled',
                    'source_type' => '\App\Models\SpecialOrder',
                    'source_id' => $specialOrder->id,
                    'pay_method'=>'wallet'
                ]);

            });



        return $this->successResponse(SpecialOrderResource::make($specialOrder), message: trans('api.order_refused_successfully'));
    }

    public function submitSpecialOrder(Request $request, $specialOrder_id)
    {
        $user = auth()->user();
        $specialOrder = SpecialOrder::findOrFail($specialOrder_id);

        if (SubmissionSpecialOrder::where('special_order_id', $specialOrder->id)
            ->where('user_id', $user->id)->exists()) {
            return $this->errorResponse(null, trans('api.order_already_submitted'));
        }

        DB::beginTransaction();

        try {
            $earn_commission=optional(Setting::first())->earn_commission ?? 0;

            if ($specialOrder->service->serviceName->type === 'video') {
                $request->validate([
                    'answer_id' => 'required|integer|exists:order_answers,id',
                ]);

                if (!$specialOrder->answers()->where('id', $request->answer_id)->exists()) {
                    return $this->errorResponse(null, trans('api.invalid_answer_for_order'));
                }

                $submitted_order = SubmissionSpecialOrder::create([
                    'special_order_id' => $specialOrder->id,
                    'user_id' => $user->id,
                    'answer_id' => $request->answer_id,
                    'amount'=>round($specialOrder->price_after_commission -(($earn_commission/100)*$specialOrder->price_after_commission),2 ),
                    'status' => 'pending',
                ]);

            } else {
                $request->validate([
                    'submittedSpecialOrder_img' => 'required|image',
                ]);
//dd($specialOrder);
                $submitted_order = SubmissionSpecialOrder::create([
                    'special_order_id' => $specialOrder->id,
                    'user_id' => $user->id,
                    'amount'=>round($specialOrder->price_after_commission -(($earn_commission/100)*$specialOrder->price_after_commission),2 ),
                    'status' => 'pending',
                ]);

                if ($request->hasFile('submittedSpecialOrder_img')) {
                    $submitted_order->addMedia($request->file('submittedSpecialOrder_img'))
                        ->toMediaCollection('submittedSpecialOrder_img');
                }
            }
            $specialOrder->withdrawRequests()->create([
                'user_id' => auth()->id(),
                'amount' => $specialOrder->price_after_commission,
                'type' => 'earning',
                'status' => 'pending',
                'pay_method'=>'wallet',
                'commission'=>round($specialOrder->price_after_commission - (($earn_commission/100)*$specialOrder->price_after_commission),2),

            ]);

            DB::commit();

            return $this->successResponse(
                SubmissionSpecialOrderResource::make($submitted_order),
                message: trans('api.submitted_order_saved_successfully')
            );

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse(
                null,
                message: $e->getMessage()
            );
        }

    }


    public function specialOrderDetails( $specialOrderId)
    {
        $specialOrder = SpecialOrder::find($specialOrderId);

        if (!$specialOrder) {
            return $this->errorResponse('Special order not found.', 404);
        }

        return $this->successResponse(SpecialOrderResource::make($specialOrder));
    }


}
