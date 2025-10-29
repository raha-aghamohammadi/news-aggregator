<?php

namespace App\Services\News;

use App\DTOs\ArticleFetchDTO;
use App\Services\News\Contracts\NewsProviderInterface;
use App\ValueObjects\ArticleValueObject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NewsCredService implements NewsProviderInterface
{
    private string $apiKey;
    private string $baseUrl = 'https://api.newscred.com/v1';

    public function __construct()
    {
        $this->apiKey = config('services.newscred.key', env('NEWSCRED_API_KEY'));
    }

    public function fetchArticles(ArticleFetchDTO $fetchDTO): array
    {
        try {
            $params = [
                'api_key' => $this->apiKey,
                'limit' => $fetchDTO->limit ?? 100,
                'format' => 'json',
            ];

            if ($fetchDTO->category) {
                $params['category'] = $fetchDTO->category;
            }

            $response = Http::timeout(30)->get("{$this->baseUrl}/articles", $params);

            if (!$response->successful()) {
                Log::error('NewsCred API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return [];
            }

            $data = $response->json();
            $articles = $data['articles'] ?? $data['results'] ?? [];

            return array_map([$this, 'normalizeArticle'], $articles);
        } catch (\Exception $e) {
            Log::error('NewsCred API exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    public function normalizeArticle($article): ArticleValueObject
    {
        return new ArticleValueObject(
            title: $article['title'] ?? 'No title',
            description: $article['description'] ?? $article['summary'] ?? null,
            content: $article['content'] ?? $article['body'] ?? $article['description'] ?? null,
            author: $this->extractAuthor($article),
            source: $this->getName(),
            sourceUrl: $article['url'] ?? $article['link'] ?? '',
            url: $article['url'] ?? $article['link'] ?? '',
            imageUrl: $article['image'] ?? $article['thumbnail'] ?? null,
            category: $this->extractCategory($article),
            publishedAt: $this->extractPublishedAt($article),
        );
    }

    public function getName(): string
    {
        return 'NewsCred';
    }

    private function extractAuthor(array $article): ?string
    {
        if (isset($article['author']) && is_array($article['author'])) {
            return $article['author']['name'] ?? $article['author']['display_name'] ?? 'Unknown';
        }

        return $article['author'] ?? $article['byline'] ?? $article['writer'] ?? 'Unknown';
    }

    private function extractCategory(array $article): ?string
    {
        if (isset($article['category']) && is_array($article['category'])) {
            return $article['category']['name'] ?? 'general';
        }

        return $article['category'] ?? $article['section'] ?? $article['topic'] ?? 'general';
    }

    private function extractPublishedAt(array $article): \Carbon\Carbon
    {
        $dateFields = ['published_at', 'publishedAt', 'pub_date', 'date', 'created_at', 'publish_date'];
        
        foreach ($dateFields as $field) {
            if (isset($article[$field]) && !empty($article[$field])) {
                try {
                    return \Carbon\Carbon::parse($article[$field]);
                } catch (\Exception $e) {
                    continue;
                }
            }
        }

        return \Carbon\Carbon::now();
    }
}
