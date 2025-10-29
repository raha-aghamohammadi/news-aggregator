<?php

namespace App\Services;

use App\DTOs\ArticleFilterDTO;
use App\DTOs\ArticleFetchDTO;
use App\Models\Article;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Services\News\Contracts\NewsProviderInterface;
use Illuminate\Support\Facades\Log;

class ArticleService
{
    public function __construct(
        private ArticleRepositoryInterface $repository
    ) {
    }

    public function fetchAndStore(NewsProviderInterface $provider, ArticleFetchDTO $fetchDTO): array
    {
        $articles = $provider->fetchArticles($fetchDTO);
        $count = 0;
        $failedArticles = [];

        foreach ($articles as $articleVO) {
            try {
                // Todo: Handle duplicate check outside of foreach with one query.
                if ($this->repository->existsByUrl($articleVO->sourceUrl)) {
                    continue;
                }

                $this->repository->createOrUpdate($articleVO);
                $count++;
            } catch (\Exception $e) {
                Log::error('Failed to store article', [
                    'provider' => $provider->getName(),
                    'url' => $articleVO->sourceUrl ?? 'unknown',
                    'error' => $e->getMessage(),
                ]);
                $failedArticles[] = $articleVO;
            }
        }

        return [
            'count' => $count,
            'failedArticles' => $failedArticles,
        ];
    }

    public function getArticles(ArticleFilterDTO $dto, ?int $perPage = null)
    {
        return $this->repository->getPaginated($dto, $perPage);
    }

    public function getArticle(string $id): Article
    {
        return $this->repository->findOrFail($id);
    }
}

