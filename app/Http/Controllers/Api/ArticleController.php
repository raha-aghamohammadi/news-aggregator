<?php

namespace App\Http\Controllers\Api;

use App\DTOs\ArticleFilterDTO;
use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleResource;
use App\Services\ArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArticleController extends Controller
{
    public function __construct(
        private ArticleService $articleService
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $dto = ArticleFilterDTO::fromRequest($request);
        $articles = $this->articleService->getArticles($dto, $dto->perPage);

        return ArticleResource::collection($articles);
    }

    public function show(string $id): ArticleResource|JsonResponse
    {
        $article = $this->articleService->getArticle($id);
        
        return new ArticleResource($article);
    }
}

