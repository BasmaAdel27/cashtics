<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\WishListResource;
use App\Models\Favourite;
use App\Models\Task;
use Illuminate\Http\Request;

class WishListController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        $wishList = Favourite::with('task')
            ->where('user_id', $user->id)
            ->paginate(10);

        return $this->paginateResponse(WishListResource::collection($wishList), $wishList);
    }



    public function toggleFavourite($task_id)
    {


        $user = auth()->user();

        $task=Task::find($task_id);
        if (!$task) {
            return $this->errorResponse(
                trans('api.task_not_found')
            );
        }
        $favourite = Favourite::where('user_id', $user->id)
            ->where('task_id', $task_id)
            ->first();

        if ($favourite) {
            $favourite->delete();

            return $this->successResponse(
                null,
                message: trans('api.task_removed_from_wishlist_successfully')
            );
        }

        $newFavourite = Favourite::create([
            'user_id' => $user->id,
            'task_id' => $task_id,
        ]);

        return $this->successResponse(
            WishListResource::make($newFavourite),
            message: trans('api.task_added_in_wishlist_successfully')
        );
    }


}
