<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaticPageResource;
use App\Models\StaticPage;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;

class StaticPageController extends Controller
{
    public function index()
    {
        $pages=StaticPage::where('status',true)->get();
        return $this->successResponse(StaticPageResource::collection($pages));
    }

    public function show($slug)
    {
        try {
            $page = StaticPage::where('slug', $slug)->firstOrFail();

            return $this->successResponse([
                StaticPageResource::make($page)
            ]);
        } catch (ModelNotFoundException $e) {
            return $this->errorResponse(message: trans('api.Page_not_found'));
        }

    }
}
