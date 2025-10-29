<?php

namespace App\Repositories\Contracts;

use App\DTOs\ArticleFilterDTO;
use App\Models\Article;
use App\ValueObjects\ArticleValueObject;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ArticleRepositoryInterface
{
    public function createOrUpdate(ArticleValueObject $article): Article;

    public function getPaginated(ArticleFilterDTO $filtersDTO, int $perPage = 15): LengthAwarePaginator;

    public function existsByUrl(string $url): bool;

    public function findOrFail(string $id): Article;

    public function all(): Collection;
}
