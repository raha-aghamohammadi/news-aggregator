<?php

namespace App\ValueObjects;

use Carbon\Carbon;

class ArticleValueObject
{
    public function __construct(
        public readonly string $title,
        public readonly ?string $description,
        public readonly ?string $content,
        public readonly ?string $author,
        public readonly string $source,
        public readonly string $sourceUrl,
        public readonly string $url,
        public readonly ?string $imageUrl,
        public readonly ?string $category,
        public readonly Carbon $publishedAt,
    ) {
        $this->validate();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'] ?? 'No title',
            description: $data['description'] ?? null,
            content: $data['content'] ?? $data['description'] ?? null,
            author: $data['author'] ?? 'Unknown',
            source: $data['source'] ?? 'Unknown',
            sourceUrl: $data['source_url'] ?? '',
            url: $data['url'] ?? $data['source_url'] ?? '',
            imageUrl: $data['image_url'] ?? null,
            category: $data['category'] ?? null,
            publishedAt: isset($data['published_at'])
                ? Carbon::parse($data['published_at'])
                : Carbon::now(),
        );
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'content' => $this->content,
            'author' => $this->author,
            'source' => $this->source,
            'source_url' => $this->sourceUrl,
            'url' => $this->url,
            'image_url' => $this->imageUrl,
            'category' => $this->category,
            'published_at' => $this->publishedAt->format('Y-m-d H:i:s'),
        ];
    }

    private function validate(): void
    {
        if (empty($this->title)) {
            throw new \InvalidArgumentException('Article title cannot be empty');
        }

        if (empty($this->sourceUrl)) {
            throw new \InvalidArgumentException('Article source_url cannot be empty');
        }

        if (empty($this->source)) {
            throw new \InvalidArgumentException('Article source cannot be empty');
        }
    }

    public function equals(ArticleValueObject $other): bool
    {
        return $this->sourceUrl === $other->sourceUrl
            && $this->title === $other->title
            && $this->source === $other->source;
    }
}

