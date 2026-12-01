<?php

namespace App\Http\Controllers\Api;

use App\DTO\News\NewsFilterDto;
use App\Http\Controllers\Controller;
use App\Http\Requests\News\NewsIndexRequest;
use App\Models\NewsArticle;
use App\Services\NewsService;
use Illuminate\Http\JsonResponse;

class NewsController extends Controller
{
    public function index(NewsIndexRequest $request, NewsService $newsService): JsonResponse
    {
        $filters = NewsFilterDto::fromRequest($request);

        return response()->json([
            'data' => $newsService->index($filters),
        ]);
    }

    public function show(NewsArticle $article, NewsService $newsService): JsonResponse
    {
        return response()->json($newsService->show($article));
    }
}
