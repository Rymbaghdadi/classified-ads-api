<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdRequest;
use App\Http\Resources\AdCollection;
use App\Http\Resources\AdResource;
use App\Models\Ad;
use App\Services\AdService;
use Illuminate\Http\Request;

class AdController extends Controller
{
    public function __construct(protected AdService $adService) {}

    public function store(StoreAdRequest $request)
    {
        $ad = $this->adService->createAd($request->validated(), $request->user()->id);

        return (new AdResource($ad))
            ->response()
            ->setStatusCode(201);
    }

    public function myAds(Request $request)
    {
        $ads = Ad::with(['category', 'fieldValues.categoryField'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return new AdCollection($ads);
    }

    public function show(Ad $ad)
    {
        $ad->load(['category', 'fieldValues.categoryField']);

        return new AdResource($ad);
    }
}