<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LandingPageResource;
use App\Http\Resources\StaticPageResource;
use App\Http\Resources\TaskResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\WalletResource;
use App\Models\StaticPage;
use App\Models\SubmissionTask;
use App\Models\Task;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WithdrawMethod;
use App\Models\WithdrawRequest;
use App\Services\CelebrityFilter;
use App\Services\TaskFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use PhpParser\Node\Stmt\Case_;

class HomeController extends Controller
{
    public function LandingPage()
    {
        $recentEarnings = WithdrawRequest::with('user')
            ->where('type', 'earning')
            ->where('status', 'completed')
            ->latest('updated_at')
            ->take(5)
            ->get();
        $totalCashedOut = WithdrawRequest::where('type', 'earning')
            ->where('status', 'completed')
            ->sum('amount');
        $data = [
            'home' => StaticPage::where('slug','home')->where('status',true)->first(),
            'withdrawal_methods' => WithdrawMethod::where('is_active',true)->get(),
            'about_cashtics' => StaticPage::where('slug','about-cashtics')->where('status',true)->first(),
            'how_works' => StaticPage::where('slug','how-works')->where('status',true)->first(),
            'recent_earnings' => $recentEarnings,
            'total_cashed_out' =>$totalCashedOut
        ];

        return $this->successResponse(LandingPageResource::make((object)$data));
    }





    public function userWallet()
    {

        $user=auth()->user();
        $data=new \stdClass();
        $earnings=WithdrawRequest::where('user_id',$user->id)
            ->where('status','pending')->where('type','earning')->sum('commission');
        $data->total_balance=Wallet::where('user_id',$user->id)->first() ?? 0;
        $data->pending_balance=WithdrawRequest::where('user_id',$user->id)
            ->where('status','pending')->where('type','!=','earning')->sum('amount') + $earnings;
        $data->withdrawable_profit=WithdrawRequest::where('user_id',$user->id)
            ->where('status','completed')->where('type','withdraw')->sum('amount');
        return $this->successResponse(WalletResource::make($data));

    }

    public function latestTasks(Request $request)
    {
        $validated = $request->validate([
            'country_id' => ['sometimes', 'nullable','integer',Rule::exists('countries', 'id')],
            'social_id' => ['sometimes','nullable', 'integer', Rule::exists('socials', 'id')],
            'search' => 'sometimes|nullable|string|max:255',
            'price_from' => 'sometimes|nullable|numeric|min:0',
            'price_to' => 'sometimes|nullable|numeric|min:0|gt:price_from',
            'ageRange_id' => ['sometimes','nullable', 'integer', Rule::exists('age_ranges', 'id')],


        ]);

        $query = Task::query()->with(['country', 'social', 'ageRange', 'serviceName'])
            ->withCount('correctSubmissions')
            ->where('status','in progress');


        // Apply filters
        $filters = [
            'country_id' => $request->get('country_id'),
            'social_id' => $request->get('social_id'),
            'search' => $request->get('search'),
            'price_from' => $request->get('price_from'),
            'price_to' => $request->get('price_to'),
            'ageRange_id' => $request->get('ageRange_id'),
        ];


        $query = (new TaskFilter($query, $filters))->apply();
        $tasks=$query->latest()->take(6)->get();
        return $this->successResponse(TaskResource::collection($tasks));
    }

    public function getTasks(Request $request)
    {
        $validated = $request->validate([
            'country_id' => ['sometimes', 'nullable','integer', Rule::exists('countries', 'id')],
            'social_id' => ['sometimes','nullable', 'integer', Rule::exists('socials', 'id')],
            'search' => 'sometimes|nullable|string|max:255',
            'price_from' => 'sometimes|nullable|numeric|min:0',
            'price_to' => 'sometimes|nullable|numeric|min:0|gt:price_from',
            'ageRange_id' => ['sometimes','nullable', 'integer', Rule::exists('age_ranges', 'id')],


        ]);



        $query = Task::query()->with(['country', 'social', 'ageRange', 'serviceName'])
            ->withCount('correctSubmissions')
            ->where('status','in progress');


        // Apply filters
        $filters = [
            'country_id' => $request->get('country_id'),
            'social_id' => $request->get('social_id'),
            'search' => $request->get('search'),
            'price_from' => $request->get('price_from'),
            'price_to' => $request->get('price_to'),
            'ageRange_id' => $request->get('ageRange_id'),
        ];


        $query = (new TaskFilter($query, $filters))->apply();


        return $this->paginateResponse(TaskResource::collection($query->paginate(8)),$query->paginate(8));
    }




    public function topCelebrities(Request $request)
    {
        $validated = $request->validate([
            'country_id' => ['sometimes', 'nullable', 'integer', Rule::exists('countries', 'id')],
            'search' => 'sometimes|nullable|string|max:255',
        ]);

        $query = User::where('type', 'celebrity')
            ->where('is_popular', true)
            ->with(['country', 'socialLinks'])
            ->withSum('socialLinks', 'followers_numbers')
            ->orderByDesc('social_links_sum_followers_numbers');

        // Filters
        $filters = [
            'country_id' => $request->get('country_id'),
            'search'     => $request->get('search'),
        ];

        $query = (new CelebrityFilter($query, $filters))->apply();

        $topCelebrities = $query->take(16)->get();

        return $this->successResponse(UserResource::collection($topCelebrities));

    }


    public function getCelebrities(Request $request)
    {
        $validated = $request->validate([
            'country_id' => ['sometimes', 'nullable', 'integer', Rule::exists('countries', 'id')],
            'search' => 'sometimes|nullable|string|max:255',
        ]);

        $query = User::where('type', 'celebrity')
            ->where('is_popular', true)
            ->with(['country', 'socialLinks'])
            ->withSum('socialLinks', 'followers_numbers')
            ->orderByDesc('social_links_sum_followers_numbers');

        // Filters
        $filters = [
            'country_id' => $request->get('country_id'),
            'search'     => $request->get('search'),
        ];

        $query = (new CelebrityFilter($query, $filters))->apply();

        $paginated = $query->paginate(32);

        return $this->paginateResponse(UserResource::collection($paginated), $paginated);
    }

    public function showProfile($uuid)
    {
        $user=User::where('uuid',$uuid)->firstOrFail();
        return $this->successResponse(new UserResource($user));
    }



}
