<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ServiceRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ServiceController extends Controller
{

    public function allServices(Request $request,$user_uuid)
    {

        try {
            $celebrity = User::where('uuid', $user_uuid)->where('type','celebrity')->firstorfail();
            $query = Service::query()->where('celebrity_id', $celebrity->id);

            if ($request->filled('social_id')) {
                $query->where('social_id', $request->social_id);
            }

            $sort = $request->get('sort', 'high_to_low');

            if ($sort === 'low_to_high') {
                $query->orderBy('price', 'asc');
            } else {
                $query->orderBy('price', 'desc');
            }
            $services = $query->paginate(18);

            return $this->paginateResponse(ServiceResource::collection($services), $services);
        }
        catch (ModelNotFoundException $e) {
                return $this->errorResponse(trans('api.There_are_no_services'), 404);
            }
    }



    public function store(ServiceRequest $request, Service $service)
    {
        $data=$request->validated();
        DB::transaction(function () use ($request, $data, $service) {
            $image = $data['image'] ?? null;
            unset($data['image']);
            $service->fill($data);
            $service->celebrity_id = auth()->id();
            $service->save();

            if ($request->hasFile('image')) {
                $service
                    ->addMedia($request->file('image'))
                    ->toMediaCollection('services');
            }
        });

        return $this->successResponse(ServiceResource::make($service),message: trans('api.service_stored_successfully'));
    }

    /**
     * Display the specified resource.
     */
    public function show( Service $service)
    {
        if ($service->celebrity_id !== auth()->id()) {
            return $this->errorResponse(trans('api.Unauthorized'), 403);
        }

        return $this->successResponse(ServiceResource::make($service));
    }



    public function updateService(ServiceRequest $request,  $service_id)
    {
        $service=Service::find($service_id);
        if ($service->celebrity_id !== auth()->id()) {
            return $this->errorResponse(trans('api.Unauthorized'), 403);
        }

        $data=$request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);
        $service->fill($data)->save();

        if ($request->hasFile('image')) {

            if ($service->hasMedia('services')) {
                $service->clearMediaCollection('services');
            }
            $service->addMedia($request->file('image'))
                ->toMediaCollection('services');
        }

        return $this->successResponse(ServiceResource::make($service),message: trans('api.service_updated_successfully'));

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Service $service)
    {
        if ($service->celebrity_id !== auth()->id()) {
            return $this->errorResponse(trans('api.Unauthorized'), 403);
        }
        if ($service->hasMedia('services')) {
            $service->clearMediaCollection('services');
        }

        $service->delete();
        return $this->successResponse(null,message: trans('api.service_deleted_successfully'));

    }
}
