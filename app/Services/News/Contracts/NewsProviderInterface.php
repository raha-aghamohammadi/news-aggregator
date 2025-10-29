<?php

namespace App\Services\News\Contracts;

use App\DTOs\ArticleFetchDTO;
use App\ValueObjects\ArticleValueObject;

interface NewsProviderInterface
{
    public function fetchArticles(ArticleFetchDTO $fetchDTO): array;

    public function getName(): string;

    public function normalizeArticle($article): ArticleValueObject;
}

