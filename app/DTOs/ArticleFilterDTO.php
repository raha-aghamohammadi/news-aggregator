<?php

namespace App\DTOs;

class ArticleFilterDTO
{
    public function __construct(
        public readonly ?string $source = null,
        public readonly ?string $category = null,
        public readonly ?string $author = null,
        public readonly ?string $search = null,
        public readonly ?string $from = null,
        public readonly ?string $to = null,
        public readonly ?array $sources = null,
        public readonly ?array $categories = null,
        public readonly ?string $sortBy = null,
        public readonly ?string $sortOrder = null,
        public readonly int $perPage = 15,
    ) {
    }

    public static function fromRequest(\Illuminate\Http\Request $request): self
    {
        return new self(
            source: $request->query('source'),
            category: $request->query('category'),
            author: $request->query('author'),
            search: $request->query('search'),
            from: $request->query('from'),
            to: $request->query('to'),
            sources: self::parseArrayParameter($request->query('sources')),
            categories: self::parseArrayParameter($request->query('categories')),
            sortBy: $request->query('sort_by'),
            sortOrder: $request->query('sort_order'),
            perPage: (int) $request->query('per_page', 15),
        );
    }

    public function toArray(): array
    {
        $filters = [];

        if ($this->source !== null && $this->source !== '') {
            $filters['source'] = $this->source;
        }

        if ($this->category !== null && $this->category !== '') {
            $filters['category'] = $this->category;
        }

        if ($this->author !== null && $this->author !== '') {
            $filters['author'] = $this->author;
        }

        if ($this->search !== null && $this->search !== '') {
            $filters['search'] = $this->search;
        }

        if ($this->from !== null && $this->from !== '') {
            $filters['from'] = $this->from;
        }

        if ($this->to !== null && $this->to !== '') {
            $filters['to'] = $this->to;
        }

        if ($this->sources !== null && count($this->sources) > 0) {
            $filters['sources'] = $this->sources;
        }

        if ($this->categories !== null && count($this->categories) > 0) {
            $filters['categories'] = $this->categories;
        }

        if ($this->sortBy !== null && $this->sortBy !== '') {
            $filters['sort_by'] = $this->sortBy;
        }

        if ($this->sortOrder !== null && $this->sortOrder !== '') {
            $filters['sort_order'] = $this->sortOrder;
        }

        return $filters;
    }

    /**
     * Parse comma-separated string or array parameter
     */
    private static function parseArrayParameter(mixed $value): ?array
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return array_filter($value, fn($v) => $v !== null && $v !== '');
        }

        if (is_string($value) && $value !== '') {
            return array_filter(
                explode(',', $value),
                fn($v) => trim($v) !== ''
            );
        }

        return null;
    }
}

