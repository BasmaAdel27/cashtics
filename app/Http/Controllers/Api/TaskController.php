<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TaskRequest;
use App\Http\Resources\SubmittedTaskResource;
use App\Http\Resources\TaskResource;
use App\Models\Flag;
use App\Models\ServiceName;
use App\Models\Setting;
use App\Models\SpecialOrder;
use App\Models\SubmissionTask;
use App\Models\Task;
use App\Models\TaskAnswer;
use App\Models\Wallet;
use App\Models\WithdrawRequest;
use App\Services\SubmittedTaskFilter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{


    public function storeTask(TaskRequest $request, Task $task)
    {
        $data = $request->validated();
        $site_commission = optional(Setting::first())->commission_percentage ?? 0;
        $serviceType = optional(ServiceName::find($data['service_name_id']))->type;

        if ($serviceType === 'video') {
            $this->validateVideoQuestion($request);
        }
        $total_amount=$data['total_amount'] - (($site_commission/100) * $data['total_amount']);
        $task->fill($data);
        $task->user_id = auth()->id();
        $task->amount_per_person = $total_amount > 0
            ?$total_amount / $data['total_number']
            : 0;
        $task->status = 'pending';
        $task->amount=$data['total_amount'];
        $task->total_amount=$total_amount;

        DB::transaction(function () use ($task, $request, $serviceType) {
            $task->save();

            if ($serviceType === 'video') {
                $task->update(['question' => $request->input('question')]);

                foreach ($request->input('answer') as $index => $answerText) {
                    TaskAnswer::create([
                        'task_id' => $task->id,
                        'answer' => $answerText,
                        'correct' =>$index === (int) $request->input('correct_answer_index'),

                    ]);
                }
            }
        });

        if ($request->payment_method === 'wallet') {
            $amount=$data['total_amount'];
            return $this->handleWalletPayment($task,$amount);
        }

        return $this->successResponse(TaskResource::make($task));
    }

    private function validateVideoQuestion(Request $request): void
    {
        $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|array|min:2',
            'answer.*' => 'required|string|max:255',
            'correct_answer_index' => 'required|integer|min:0|max:' . (count($request->input('answer', [])) - 1),
        ]);
    }
    protected function handleWalletPayment(Task $task,$amount)
    {
        $userWallet = Wallet::where('user_id', auth()->id())->first();

        if (!$userWallet) {
            return $this->errorResponse(trans('api.you_dont_have_money_in_your_wallet'));
        }

        if ($userWallet->amount < $amount) {
            return $this->errorResponse(trans('api.insufficient_funds'));
        }

        $userWallet->amount -= $amount;
        $userWallet->save();

        $task->payment_status = 'succeeded';
        $task->save();
        $transaction=$task->withdrawRequests()->create([
            'type'=>'request',
            'status'=>'completed',
            'amount'=>-$amount,
            'user_id'=>\auth()->id(),
            'pay_method'=>'wallet'
        ]);
        // Delete only unpaid tasks for this user
        Task::where('user_id', auth()->id())
            ->whereNull('payment_status')
            ->where('id', '!=', $task->id) // Exclude just-paid task
            ->delete();

        return $this->successResponse(TaskResource::make($task));
    }

    public function getSubmittedTasks(Request $request)
    {
        $user=\auth()->user();
        $validated = $request->validate([
            'social_id' => ['sometimes','nullable', 'integer', Rule::exists('socials', 'id')],
            'price_from' => 'sometimes|nullable|numeric|min:0',
            'price_to' => 'sometimes|nullable|numeric|min:0|gt:price_from',
            'status' => 'sometimes','nullable', 'string',
            'created_at'  => 'sometimes|nullable|date',
        ]);
        $query=SubmissionTask::query()->where('user_id',$user->id);
        $filters = [
            'social_id' => $request->get('social_id'),
            'price_from' => $request->get('price_from'),
            'price_to' => $request->get('price_to'),
            'status' => $request->get('status'),
            'created_at'=>$request->get('created_at')
            ];

            $query = (new SubmittedTaskFilter($query, $filters))->apply();
            $data=$query->paginate(10);

        return $this->paginateResponse(SubmittedTaskResource::collection($data),$data);
    }

    public function getLastSubmittedTasks(Request $request)
    {
        $user = auth()->user();
        if (! $user || $user->type !== 'user') {
            return $this->errorResponse(trans('api.you_are_not_ordinary_user'));
        }

        $tasks = SubmissionTask::where('user_id', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return $this->successResponse(
            SubmittedTaskResource::collection($tasks)
        );
    }




    public function SubmittedTaskDetails($submittedTask_id)
    {
        try {
            $submitted_task = SubmissionTask::with('taskAnswer')
                ->where('user_id', auth()->id())
                ->where('id', $submittedTask_id)
                ->firstOrFail();

            return $this->successResponse(SubmittedTaskResource::make($submitted_task));
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse(trans('api.submitted_task_not_found'), 404);
        }

    }

    public function taskDetails($task_id)
    {
        $task = Task::findOrFail($task_id);
        return $this->successResponse(TaskResource::make($task));
    }



    public function submitTask(Request $request, $task_id)
    {
        $task = Task::with('ServiceName', 'taskAnswers')->findOrFail($task_id);
        $user_id = auth()->id();
        $earn_commission=optional(Setting::first())->earn_commission ?? 0;
        DB::beginTransaction();
        try {
            $submission_task=SubmissionTask::where('user_id', $user_id)->where('task_id', $task_id)
                ->where('status','pending')->first();
            $completed_submission=SubmissionTask::where('user_id', $user_id)->where('task_id', $task_id)
                ->where('status','completed')->first();
            if ($submission_task) {
                return $this->errorResponse(trans('api.please_waiting_your_answer_under_examination'));

            }

            if ($completed_submission) {
                return $this->errorResponse(trans('api.you_answered_this_task_before'));

            }

            // Safely check service type
            $serviceType = $task->ServiceName?->type;

            if ($serviceType === 'video') {
                $request->validate([
                    'answer_id' => 'required|integer|exists:task_answers,id',
                ]);

                if (!$task->taskAnswers()->where('id', $request->answer_id)->exists()) {
                    return $this->errorResponse(null, trans('api.Invalid_answer_for_this_task'));
                }

                $submitted_task = SubmissionTask::create([
                    'task_id' => $task->id,
                    'user_id' => $user_id,
                    'answer_id' => $request->answer_id,
                    'is_submitted' => true,
                ]);
            } else {
                $request->validate([
                    'submittedTask_img' => 'required|image',
                ]);

                $submitted_task = SubmissionTask::create([
                    'task_id' => $task->id,
                    'user_id' => $user_id,
                    'is_submitted' => true,
                ]);

                if ($request->hasFile('submittedTask_img')) {
                    $submitted_task->addMedia($request->file('submittedTask_img'))
                        ->toMediaCollection('submittedTask_img');
                }
            }

            $request->validate([
                'press_link' => 'required|boolean',
                'startTime' => 'required|date_format:H:i:s',
                'endTime' => 'required|date_format:H:i:s|after:startTime',
            ]);

            $submitted_task->press_link = $request->boolean('press_link');
            $submitted_task->startTime = $request->startTime;
            $submitted_task->endTime = $request->endTime;
            $submitted_task->status='pending';
            $submitted_task->save();

            if ($request->boolean('press_link') === false) {
                Flag::query()->create([
                    'submission_task_id' => $submitted_task->id,
                    'user_id' => $user_id,
                    'flag_number' => 5,
                ]);
            }

            /*** 🕒 Flag 2: Task took too long ***/
            $settings = Setting::first();
            $submission_task_duration = $settings?->submission_task_duration ?? 300; // default 300 seconds

            try {
                $start = Carbon::createFromFormat('H:i:s', $submitted_task->startTime);
                $end = Carbon::createFromFormat('H:i:s', $submitted_task->endTime);
                $differenceInSeconds = $start->diffInSeconds($end);

                if ($differenceInSeconds > $submission_task_duration) {
                    Flag::query()->create([
                        'submission_task_id' => $submitted_task->id,
                        'user_id' => $user_id,
                        'flag_number' => 4,
                    ]);
                }
            } catch (\Exception $timeError) {
                Log::warning('Time parsing error in submitTask: ' . $timeError->getMessage());
            }

            $canceled_submission_task=SubmissionTask::where('user_id', $user_id)
                ->where('task_id', $task_id)->where('status','canceled')->first();
            if ($canceled_submission_task) {
                Flag::create([
                    'user_id'=>$user_id,
                    'submission_task_id'=>$submitted_task->id,
                    'flag_number'=>3,
                ]);
            }


            $user_flags = Flag::where('user_id', $user_id)
                ->whereIn('flag_number', [3, 4, 5])
                ->where('created_at', '>=', Carbon::now()->subDays(30))
                ->count();
            if ($user_flags >= 5){
                Flag::create([
                    'user_id'=>$user_id,
                    'submission_task_id'=>$submitted_task->id,
                    'flag_number'=>2,
                ]);
            }

            $completed_submissions = SubmissionTask::where('user_id', $user_id)
                ->where('status', 'completed')
                ->count();

            if ($completed_submissions < 10 ) {
                Flag::create([
                    'user_id'=>$user_id,
                    'submission_task_id'=>$submitted_task->id,
                    'flag_number'=>1,
                ]);
            }
            $task->withdrawRequests()->create([
                'user_id' => auth()->id(),
                'amount' => $task->amount_per_person,
                'type' => 'earning',
                'status' => 'pending',
                'commission'=>round($task->amount_per_person - (($earn_commission/100)*$task->amount_per_person),2),
            ]);

            DB::commit();

            return $this->successResponse(
                SubmittedTaskResource::make($submitted_task),
                message: trans('api.submitted_tasks_saved_successfully')
            );

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SubmitTask Error: ' . $e->getMessage());
            return $this->errorResponse(trans('api.Something_went_wrong'));
        }
    }
}
