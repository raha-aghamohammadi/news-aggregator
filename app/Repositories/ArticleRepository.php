<?php

namespace App\Repositories;

use App\DTOs\ArticleFilterDTO;
use App\Models\Article;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\ValueObjects\ArticleValueObject;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ArticleRepository implements ArticleRepositoryInterface
{
    public function createOrUpdate(ArticleValueObject $article): Article
    {
        return Article::updateOrCreate(
            ['source_url' => $article->sourceUrl],
            $article->toArray()
        );
    }

    //TODO: Consider adding caching layer for frequently accessed queries
    public function getPaginated(ArticleFilterDTO $filtersDTO, int $perPage = 15): LengthAwarePaginator
    {
        $query = Article::query();

        // Apply filters
        if ($filtersDTO->source) {
            $query->where('source', $filtersDTO->source);
        }

        if ($filtersDTO->category) {
            $query->where('category', $filtersDTO->category);
        }

        if ($filtersDTO->author) {
            $query->where('author', 'like', "%{$filtersDTO->author}%");
        }

        if ($filtersDTO->from || $filtersDTO->to) {
            if ($filtersDTO->from) {
                $query->where('published_at', '>=', $filtersDTO->from);
            }
            if ($filtersDTO->to) {
                $query->where('published_at', '<=', $filtersDTO->to);
            }
        }

        if ($filtersDTO->search) {
            $query->where(function ($q) use ($filtersDTO) {
                $q->where('title', 'like', "%{$filtersDTO->search}%")
                  ->orWhere('description', 'like', "%{$filtersDTO->search}%")
                  ->orWhere('content', 'like', "%{$filtersDTO->search}%");
            });
        }

        if ($filtersDTO->sources && is_array($filtersDTO->sources)) {
            $query->whereIn('source', $filtersDTO->sources);
        }

        if ($filtersDTO->categories && is_array($filtersDTO->categories)) {
            $query->whereIn('category', $filtersDTO->categories);
        }

        // Default sorting by published_at desc
        $sortBy = $filtersDTO->sortBy ?? 'published_at';
        $sortOrder = $filtersDTO->sortOrder ?? 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query->paginate($perPage);
    }

    public function existsByUrl(string $url): bool
    {
        return Article::where('source_url', $url)->exists();
    }

    public function findOrFail(string $id): Article
    {
        return Article::findOrFail($id);
    }

    /**
     * Get all articles (for testing/debugging)
     */
    public function all(): Collection
    {
        return Article::all();
    }
}

