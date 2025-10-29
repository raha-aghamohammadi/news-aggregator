<?php

namespace App\DTOs;

class ArticleFetchDTO
{
    public function __construct(
        public readonly ?int $limit = null,
        public readonly ?string $category = null,
    ) {
    }

    public static function fromArray(array $array): self
    {
        return new self(
            limit: (int) $array['limit'] ?? null,
            category: $array['category'] ?? null,
        );
    }

    public function toArray(): array
    {
        return [
            'limit' => $this->limit,
            'category' => $this->category,
        ];
    }
}

