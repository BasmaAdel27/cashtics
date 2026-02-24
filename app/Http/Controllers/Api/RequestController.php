<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RequestDetailsResource;
use App\Http\Resources\RequestResource;
use App\Http\Resources\ServiceProviderResource;
use App\Http\Resources\ServiceProviderSpecialOrderResource;
use App\Http\Resources\SpecialOrderResource;
use App\Http\Resources\TaskResource;
use App\Models\Flag;
use App\Models\SpecialOrder;
use App\Models\SubmissionSpecialOrder;
use App\Models\SubmissionTask;
use App\Models\Task;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use function Aws\flatmap;

class RequestController extends Controller
{
    public function index(Request $request)
    {
        $statusMap = [
            'قيد الانتظار' => 'pending',
            'جاري التنفيذ' => 'in progress',
            'منتهي' => 'completed',
            'ملغي' => 'canceled',


            // English passthrough
            'pending' => 'pending',
            'in progress' => 'in progress',
            'completed' => 'completed',
            'canceled' => 'canceled',
        ];

        $requestedStatus = $request->query('status');
        $status = $statusMap[$requestedStatus] ?? null;

        $user = auth()->user();

        // Tasks
        $tasksQuery = Task::where('user_id', $user->id)->where('payment_status','succeeded');

        if ($status) {
            $tasksQuery->where('status', $status);
        }

        $tasks = collect($tasksQuery->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'task_name' => ucfirst(optional($item->ServiceName)->name) ?? '-',
                'task_type' => 'Ordinary',
                'created_at' => optional($item->created_at)?->format('Y/m/d'),
                'total_budget' => $item->total_amount,
                'earning' => $item->amount_per_person,
                'status' => trans('api.' . $item->status),
            ];
        }));

        // Special Orders
        $specialOrdersQuery = SpecialOrder::whereHas('order', function ($q) use ($user) {
            $q->where('user_id', $user->id)->where('payment_status','succeeded');
        });


        if ($status) {
            $specialOrdersQuery->where('status', $status);
        }


        $specialOrders = collect($specialOrdersQuery->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'task_name' => ucfirst(optional($item->service->serviceName)->name) ?? '-',
                'task_type' => 'Special',
                'created_at' => optional($item->created_at)?->format('Y/m/d'),
                'total_budget' => $item->price_after_commission,
                'earning' => $item->price_after_commission,
                'status' => trans('api.' . $item->status),
            ];
        }));

        $allTransactions = $tasks->merge($specialOrders);

        $allTransactions = $allTransactions->sortByDesc('created_at')->values();
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 10;
        $items = $allTransactions->forPage($currentPage, $perPage)->values();
        $total = $allTransactions->count();

        $paginatedTransactions = new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );
        return $this->paginateResponse(RequestResource::collection($paginatedTransactions), $paginatedTransactions);
    }

    public function requestDetails($type, $id)
    {
        $data = [];
        if ($type == 'Special') {
            $specialOrder = SpecialOrder::with('submissionSpecialOrder')->find($id);
            if ($specialOrder) {
                $data = [
                    'type' => 'Special',
                    'special_order' => $specialOrder,
                ];
            } else {
                return $this->errorResponse(message: trans('api.SpecialOrder_not_found'));
            }
        } else {
            $task = Task::findOrFail($id);
            $submissions = $task->submissions()->paginate(10);
            if ($task) {
                $data = [
                    'type' => 'Ordinary',
                    'task' => $task,
                    'submissions_paginated' => $submissions,
                ];
            } else {
                return $this->errorResponse(message: trans('api.task_not_found'));
            }
        }

        return $this->successResponse(RequestDetailsResource::collection([$data]));
    }



    public function toggleFlag(Request $request, $type, $submission_id)
    {
        $submission = SubmissionTask::find($submission_id);

        if (!$submission) {
            return $this->errorResponse(message: trans('api.Submission_not_found'));
        }

        if ($submission->flag == true) {
            $submission->update([
                'flag' => false,
                'reason_flag' => null,
            ]);

            if ($submission->hasMedia('flagged_submission_files')) {
                $submission->clearMediaCollection('flagged_submission_files');
            }
            return $this->successResponse(ServiceProviderResource::make($submission),
                message: trans('api.User_unflagged_successfully')
            );
        }

        $validated = $request->validate([
            'reason_flag' => 'nullable|string',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpg,jpeg,png,mp4|max:20480',
        ]);

        $submission->update([
            'flag' => true,
            'reason_flag' => $validated['reason_flag'],
        ]);


        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $submission->addMedia($file)->toMediaCollection('flagged_submission_files');
            }
        }
        Flag::create([
            'submission_task_id' => $submission->id,
            'user_id' => $submission->user_id,
            'flag_number'=>3
        ]);

        return $this->successResponse(ServiceProviderResource::make($submission),
            message: trans('api.User_flagged_successfully')
        );
    }


    public function cancelRequest($type, $request_id)
    {
        if ($type == 'Special') {
            $specialOrder = SpecialOrder::find($request_id);
            if ($specialOrder) {
                $submissions_specialOrder = SubmissionSpecialOrder::where('special_order_id', $specialOrder->id)->get();
                if ($submissions_specialOrder->contains('status', 'pending')) {
                    return $this->errorResponse(
                        message: trans('api.The_order_cannot_be_cancelled_as_there_is_a_pending_submitted_order.')
                    );
                }
                $completedCount = $submissions_specialOrder->where('status', 'completed')->count();

                $user = User::where('id', $specialOrder->order->user_id)->first();
                if ($user) {
                    $wallet = $user->wallet()->firstOrCreate(
                        ['user_id' => $user->id],
                        ['amount' => 0]
                    );

                    $specialOrder->update(['status' => 'canceled']);

                    $refundAmount = $specialOrder->price_after_commission;

                    if ($submissions_specialOrder->contains('status', 'completed')) {
                        $refundAmount = 0;
                    }

                    $wallet->increment('amount', $refundAmount);

                    $transaction = $specialOrder->withdrawRequests()->create([
                        'type' => 'refund',
                        'status' => 'cancelled',
                        'amount' => $refundAmount,
                        'user_id' => $user->id,
                        'pay_method' => 'wallet'
                    ]);

                }
                return $this->successResponse(message: trans('api.canceled_successfully'));
            } else {
                return $this->errorResponse(message: trans('api.SpecialOrder_not_found'));
            }
        } else {
            $task = Task::findOrFail($request_id);
            if ($task) {
                $submissions_task = SubmissionTask::where('task_id', $task->id)->get();
                if ($submissions_task->contains('status', 'pending')) {
                    return $this->errorResponse(
                        message: trans('api.The_task_cannot_be_cancelled_as_there_is_a_pending_submitted_order.')
                    );
                }
                $completedCount = $submissions_task->where('status', 'completed')->count() ?? 0;
                $total_price = $task->total_amount - ($completedCount * $task->amount_per_person);

                $user = User::where('id', $task->user_id)->first();
                if ($user) {
                    $wallet = $user->wallet()->firstOrCreate(
                        ['user_id' => $user->id],
                        ['amount' => 0]
                    );
                    $wallet->increment('amount', $total_price);
                    $task->update([
                        'status' => 'canceled'
                    ]);
                    $transaction = $task->withdrawRequests()->create([
                        'type' => 'refund',
                        'status' => 'cancelled',
                        'amount' => $total_price,
                        'user_id' => $user->id,
                        'pay_method' => 'wallet'
                    ]);
                }
                return $this->successResponse(message: trans('api.canceled_successfully'));

            }
        }
    }
}
