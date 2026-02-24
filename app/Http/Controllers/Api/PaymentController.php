<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\SpecialOrderResource;
use App\Models\Order;
use App\Models\SpecialOrder;
use App\Models\Task;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\PaymentIntent;
use Stripe\Stripe;

class PaymentController extends Controller
{
    /**
     * Initialize Stripe API with secret key
     */
    private function initializeStripe(): void
    {
        $stripeSecret = config('services.stripe.secret');

        if (!$stripeSecret) {
            throw new \Exception('Stripe secret key not configured');
        }

        Stripe::setApiKey($stripeSecret);
    }

    /**
     * Get authenticated user's email
     */
    private function getUserEmail(?string $requestEmail = null): string
    {
        return $requestEmail ?? auth()->user()?->email;
    }

    /**
     * Create payment intent with card payment method
     */
    private function createPaymentIntent(array $params, ?string $paymentMethodId = null): PaymentIntent
    {
        $defaultParams = [
            'payment_method_types' => ['card'],
        ];

        if ($paymentMethodId) {
            $defaultParams['payment_method'] = $paymentMethodId;
            $defaultParams['confirm'] = true;
        } else {
            $defaultParams['automatic_payment_methods'] = ['enabled' => false];
        }

        return PaymentIntent::create(array_merge($defaultParams, $params));
    }

    /**
     * Convert amount to cents
     */
    private function toCents(float $amount): int
    {
        return (int) ($amount * 100);
    }

    /**
     * Convert cents to amount
     */
    private function fromCents(int $cents): float
    {
        return $cents / 100;
    }

    /**
     * Handle wallet deposit processing
     */
    private function processWalletDeposit(PaymentIntent $paymentIntent): array
    {
        // CRITICAL: Only process if payment succeeded
        if ($paymentIntent->status !== 'succeeded') {
            throw new \Exception('Cannot process wallet deposit: Payment status is ' . $paymentIntent->status . '. Only succeeded payments can be processed.');
        }

        $maxRetries = 3;
        $retryCount = 0;

        while ($retryCount < $maxRetries) {
            try {
                // Check if already processed before starting transaction
                $existingTransaction = Transaction::where('payment_intent_id', $paymentIntent->id)->first();
                if ($existingTransaction) {
                    $wallet = Wallet::where('user_id', auth()->id())->first();
                    return [
                        'message' => trans('api.Payment_already_processed'),
                        'amount' => $existingTransaction->amount,
                        'new_balance' => $wallet ? $wallet->amount : 0,
                        'payment_method_types' => ['card'],
                    ];
                }

                DB::beginTransaction();

                try {
                    // Lock wallet first (consistent lock order prevents deadlocks)
                    // Use where()->lockForUpdate() instead of lockForUpdate()->where() for better performance
                    $wallet = Wallet::where('user_id', auth()->id())
                        ->lockForUpdate()
                        ->first();

                    if (!$wallet) {
                        // Create wallet if it doesn't exist
                        // Use firstOrCreate to handle race condition if another request creates it simultaneously
                        try {
                            $wallet = Wallet::create([
                                'user_id' => auth()->id(),
                                'amount' => 0,
                            ]);
                        } catch (\Illuminate\Database\QueryException $createException) {
                            // If duplicate key error (another request created it), fetch it
                            if ($createException->getCode() == 23000 || str_contains($createException->getMessage(), 'Duplicate entry')) {
                                $wallet = Wallet::where('user_id', auth()->id())
                                    ->lockForUpdate()
                                    ->firstOrFail();
                            } else {
                                throw $createException;
                            }
                        }
                    }

                    // Double-check transaction after locking wallet
                    $existingTransaction = Transaction::where('payment_intent_id', $paymentIntent->id)->first();
                    if ($existingTransaction) {
                        DB::rollBack();
                        $wallet = Wallet::where('user_id', auth()->id())->first();
                        return [
                            'message' => trans('api.Payment_already_processed'),
                            'amount' => $existingTransaction->amount,
                            'new_balance' => $wallet ? $wallet->amount : 0,
                            'payment_method_types' => ['card'],
                        ];
                    }

                    $amount = $this->fromCents($paymentIntent->amount);
                    $wallet->increment('amount', $amount);

                    // Create transaction record
                    WithdrawRequest::create([
                        'user_id' => auth()->id(),
                        'type' => 'deposit',
                        'amount' => $amount,
                        'status' => 'completed',
                        'pay_method' => 'stripe'
                    ]);
                    Transaction::create([
                        'user_id' => auth()->id(),
                        'type' => 'deposit',
                        'amount' => $amount,
                        'status' => 'completed',
                        'payment_method' => 'stripe',
                        'payment_intent_id' => $paymentIntent->id,
                        'reference_type' => Wallet::class,
                        'reference_id' => $wallet->id,
                        'description' => 'Wallet deposit via Stripe',
                    ]);

                    DB::commit();

                    return [
                        'message' => trans('api.Wallet_charged_successfully'),
                        'amount' => $amount,
                        'new_balance' => $wallet->fresh()->amount,
                        'payment_method_types' => ['card'],
                    ];
                } catch (\Exception $e) {
                    DB::rollBack();
                    throw $e;
                }
            } catch (\Illuminate\Database\QueryException $e) {
                // Check if it's a deadlock error
                if ($e->getCode() == 40001 || str_contains($e->getMessage(), 'Deadlock')) {
                    $retryCount++;
                    if ($retryCount >= $maxRetries) {
                        Log::error('Wallet deposit deadlock after ' . $maxRetries . ' retries', [
                            'payment_intent_id' => $paymentIntent->id,
                            'user_id' => auth()->id(),
                        ]);
                        throw new \Exception('Payment processing failed due to database deadlock. Please try again.');
                    }
                    // Wait a random amount of time (0-100ms) before retrying to avoid thundering herd
                    usleep(rand(0, 100000));
                    continue;
                }
                // If it's not a deadlock, rethrow immediately
                throw $e;
            } catch (\Exception $e) {
                // For non-deadlock exceptions, don't retry
                throw $e;
            }
        }

        throw new \Exception('Failed to process wallet deposit after retries');
    }

    /**
     * Handle task/order payment processing
     */
    private function processTaskOrderPayment(PaymentIntent $paymentIntent, $metadata): array
    {
        $type = $metadata->type ?? null;
        $userId = $metadata->user_id ?? auth()->id();

        DB::beginTransaction();

        try {
            $sourceType = null;
            $sourceId = null;
            $description = '';

            if ($type === 'task' && isset($metadata->task_id)) {
                $sourceType = Task::class;
                $sourceId = $metadata->task_id;
                $description = 'Task payment';
                $task=Task::where('id', $sourceId)->update(['payment_status' => 'succeeded']);
                $task->withdrawRequests()->create([
                    'user_id' => auth()->id(),
                    'type' => 'request',
                    'amount' => - $this->fromCents($paymentIntent->amount),
                    'status' => 'completed',
                    'pay_method' => 'stripe'
                ]);
            } elseif ($type === 'specialOrder' && isset($metadata->order_id)) {
                $sourceType = Order::class;
                $sourceId = $metadata->order_id;
                $description = 'Special order payment';
               $order= Order::where('id', $sourceId)->update(['payment_status' => 'succeeded']);
                $order->withdrawRequests()->create([
                    'user_id' => auth()->id(),
                    'type' => 'request',
                    'amount' => - $this->fromCents($paymentIntent->amount),
                    'status' => 'completed',
                    'pay_method' => 'stripe'
                ]);
            }

            // Create transaction record

            Transaction::create([
                'user_id' => $userId,
                'type' => 'payment',
                'amount' => $this->fromCents($paymentIntent->amount),
                'status' => 'completed',
                'payment_method' => 'stripe',
                'payment_intent_id' => $paymentIntent->id,
                'reference_type' => $sourceType,
                'reference_id' => $sourceId,
                'description' => $description,
            ]);

            DB::commit();

            return [
                'message' => trans('api.Payment_confirmed_successfully'),
                'amount' => $this->fromCents($paymentIntent->amount),
                'type' => $type,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Charge wallet endpoint
     */
    public function chargeWallet(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'email' => 'nullable|email',
            'currency' => 'sometimes|string|in:usd,eur,gbp',
            'payment_method_id' => 'nullable|string',
        ]);

        try {
            $this->initializeStripe();

            $email = $this->getUserEmail($request->email);
            $amountInCents = $this->toCents($request->amount);

            $paymentIntentParams = [
                'amount' => $amountInCents,
                'currency' => $request->currency ?? 'usd',
                'metadata' => [
                    'user_id' => auth()->id(),
                    'email' => $email,
                    'type' => 'deposit',
                ],
                'receipt_email' => $email,
                'description' => 'Wallet Top-up for User #' . auth()->id() . ' - ' . $email,
            ];

            $paymentIntent = $this->createPaymentIntent($paymentIntentParams, $request->payment_method_id);

            // If payment succeeded with payment method, process wallet immediately
            if ($request->payment_method_id && $paymentIntent->status === 'succeeded') {
                // Check if already processed
                $existingTransaction = Transaction::where('payment_intent_id', $paymentIntent->id)->first();
                if ($existingTransaction) {
                    return $this->errorResponse(message: trans('api.Payment_already_processed'), code: 400);
                }

                return $this->successResponse($this->processWalletDeposit($paymentIntent));
            }

            return $this->successResponse([
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'amount' => $request->amount,
                'currency' => $request->currency ?? 'usd',
                'status' => $paymentIntent->status,
                'payment_method_types' => ['card'],
            ]);

        } catch (\Stripe\Exception\CardException $e) {
            Log::error('Stripe Card Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Payment_failed') . ': ' . $e->getError()->message, code: 400);
        } catch (\Stripe\Exception\RateLimitException $e) {
            Log::error('Stripe Rate Limit Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Too_many_requests'), code: 429);
        } catch (\Stripe\Exception\InvalidRequestException $e) {
            Log::error('Stripe Invalid Request Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Invalid_payment_request'), code: 400);
        } catch (\Stripe\Exception\AuthenticationException $e) {
            Log::error('Stripe Authentication Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Payment_service_authentication_failed'), code: 500);
        } catch (\Stripe\Exception\ApiConnectionException $e) {
            Log::error('Stripe API Connection Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Payment_service_unavailable'), code: 503);
        } catch (\Exception $e) {
            Log::error('Payment Processing Error: ' . $e->getMessage());
            return $this->errorResponse(message: $e->getMessage() ?? trans('api.Payment_processing_failed'), code: 500);
        }
    }

    /**
     * Confirm wallet payment
     * This endpoint should be called after the frontend confirms payment with Stripe.js
     */
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
        ]);

        try {
            $this->initializeStripe();

            $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

            // Check if already processed first
            $existingTransaction = Transaction::where('payment_intent_id', $request->payment_intent_id)->first();
            if ($existingTransaction) {
                return $this->successResponse([
                    'message' => trans('api.Payment_already_processed'),
                    'amount' => $existingTransaction->amount,
                    'new_balance' => Wallet::where('user_id', auth()->id())->value('amount') ?? 0,
                    'payment_method_types' => ['card'],
                ]);
            }

            // Only process if payment succeeded
            // If not succeeded, provide helpful error message
            if ($paymentIntent->status !== 'succeeded') {
                return $this->errorResponse(
                    message: trans('api.Payment_not_completed') . '. Status: ' . $paymentIntent->status .
                    '. Please complete the payment first using Stripe.js on the frontend.',
                    code: 400
                );
            }

            return $this->successResponse($this->processWalletDeposit($paymentIntent));

        } catch (\Stripe\Exception\InvalidRequestException $e) {
            Log::error('Stripe Invalid Request Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Invalid_payment_intent'), code: 400);
        } catch (\Exception $e) {
            Log::error('Payment Confirmation Error: ' . $e->getMessage());
            return $this->errorResponse(message: trans('api.Failed_to_confirm_payment'), code: 500);
        }
    }

    /**
     * Get wallet balance
     */
    public function getWalletBalance()
    {
        $wallet = Wallet::where('user_id', auth()->id())->first();

        return $this->successResponse([
            'balance' => $wallet ? $wallet->amount : 0,
        ]);
    }

    /**
     * Process payment for task or order
     */
    public function processPaymentTask(Request $request)
    {
        $request->validate([
            'price' => 'required|numeric|min:1',
            'type' => 'required|in:task,specialOrder',
            'email' => 'nullable|email',
            'payment_method_id' => 'nullable|string',
            'task_id' => 'required_if:type,task|exists:tasks,id',
            'order_id' => 'required_if:type,specialOrder|exists:orders,id',
        ]);

        try {
            $this->initializeStripe();

            $email = $this->getUserEmail($request->email);
            $amountInCents = $this->toCents($request->price);

            // Validate and get payment target
            $task = null;
            $order = null;
            $metadata = ['type' => $request->type, 'user_id' => auth()->id()];

            if ($request->type === 'task') {
                $task = Task::findOrFail($request->task_id);
                if ($task->payment_status === 'succeeded') {
                    return response()->json(['error' => trans('api.Task_already_paid')], 400);
                }
                $metadata['task_id'] = $task->id;
            } else {
                $order = Order::findOrFail($request->order_id);
                if ($order->payment_status === 'succeeded') {
                    return response()->json([
                        'error' => trans('api.Order_already_paid'),
                        'paid_order' => OrderResource::make($order),
                    ], 400);
                }
                $metadata['order_id'] = $order->id;
            }

            // Create and confirm payment intent
            $paymentIntent = $this->createPaymentIntent([
                'amount' => $amountInCents,
                'currency' => 'usd',
                'metadata' => $metadata,
                'receipt_email' => $email,
                'description' => "Payment for {$request->type} by user #" . auth()->id(),
            ], $request->payment_method_id);

            // If payment succeeded, process immediately
            if ($paymentIntent->status === 'succeeded') {
                $existingTransaction = Transaction::where('payment_intent_id', $paymentIntent->id)->first();
                if ($existingTransaction) {
                    return response()->json(['error' => trans('api.Payment_already_processed')], 400);
                }

                $result = $this->processTaskOrderPayment($paymentIntent, $paymentIntent->metadata);

                $response = array_merge($result, [
                    'payment_intent_id' => $paymentIntent->id,
                    'status' => 'succeeded',
                    'payment_method_types' => ['card'],
                ]);

                // Add special orders if applicable
                if ($request->type === 'specialOrder' && $order) {
                    $response['order'] = SpecialOrderResource::collection(
                        SpecialOrder::where('order_id', $order->id)->get()
                    );
                }

                return response()->json(array_merge(['success' => true], $response));
            }

            // Return payment intent details for client-side handling
            $response = [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'amount' => $request->price,
                'type' => $request->type,
                'status' => $paymentIntent->status,
                'payment_method_types' => ['card'],
            ];

            if ($request->type === 'specialOrder' && $order) {
                $response['order'] = SpecialOrderResource::collection(
                    SpecialOrder::where('order_id', $order->id)->get()
                );
            }

            return response()->json($response);

        } catch (\Stripe\Exception\CardException $e) {
            return response()->json(['error' => trans('api.Card_declined') . ': ' . $e->getMessage()], 400);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => trans('api.Resource_not_found')], 404);
        } catch (\Exception $e) {
            Log::error('Payment Task Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    /**
     * Confirm task/order payment
     */
    public function confirmPaymentTask(Request $request)
    {
        $request->validate([
            'payment_intent_id' => 'required|string',
        ]);

        try {
            $this->initializeStripe();

            $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

            if ($paymentIntent->status !== 'succeeded') {
                return response()->json(['error' => trans('api.Payment_not_completed')], 400);
            }

            // Check if already processed
            $existingTransaction = Transaction::where('payment_intent_id', $request->payment_intent_id)->first();
            if ($existingTransaction) {
                return response()->json(['error' => trans('api.Payment_already_processed')], 400);
            }

            return response()->json(['success' => true] + $this->processTaskOrderPayment($paymentIntent, $paymentIntent->metadata));

        } catch (\Exception $e) {
            Log::error('Payment Confirmation Error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
