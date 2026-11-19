<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\RecommendationRequest;
use App\Services\Recommendation\RecommendationService;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    public function index(RecommendationRequest $request, RecommendationService $service): View
    {
                $result = $service->search($request->minPrice(), $request->maxPrice(), $request->targetSegment());

        return view('public.recommendations', [
            'input' => [
                'min' => $request->input('min'),
                'max' => $request->input('max'),
                'keperluan' => $request->input('keperluan'),
            ],
            'result' => $result,
        ]);
    }
}