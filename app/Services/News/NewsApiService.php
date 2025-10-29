<?php

namespace App\Services\News;

use App\DTOs\ArticleFetchDTO;
use App\Services\News\Contracts\NewsProviderInterface;
use App\ValueObjects\ArticleValueObject;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NewsApiService implements NewsProviderInterface
{
    private string $apiKey;
    private string $baseUrl = 'https://newsapi.org/v2';

    public function __construct()
    {
        $this->apiKey = config('services.newsapi.key', env('NEWSAPI_KEY'));
    }

    public function fetchArticles(ArticleFetchDTO $fetchDTO): array
    {
        try {
            $response = Http::timeout(30)->get("{$this->baseUrl}/top-headlines", [
                'apiKey' => $this->apiKey,
                'category' => $fetchDTO->category ?? 'general',
                'pageSize' => $fetchDTO->limit ?? 100,
                'country' => 'germany',
            ]);

            if (!$response->successful()) {
                Log::error('NewsAPI request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                return [];
            }

            $data = $response->json();
            $articles = $data['articles'] ?? [];

            return array_map([$this, 'normalizeArticle'], $articles);
        } catch (\Exception $e) {
            Log::error('NewsAPI exception', ['message' => $e->getMessage()]);
            return [];
        }
    }

    public function normalizeArticle($article): ArticleValueObject
    {
        return new ArticleValueObject(
            title: $article['title'] ?? 'No title',
            description: $article['description'] ?? null,
            content: $article['content'] ?? $article['description'] ?? null,
            author: $article['author'] ?? 'Unknown',
            source: $this->getName(),
            sourceUrl: $article['url'] ?? '',
            url: $article['url'] ?? '',
            imageUrl: $article['urlToImage'] ?? null,
            category: $this->extractCategory($article),
            publishedAt: isset($article['publishedAt'])
                ? \Carbon\Carbon::parse($article['publishedAt'])
                : \Carbon\Carbon::now(),
        );
    }

    public function getName(): string
    {
        return 'NewsAPI';
    }

    /**
     * Extract category from article - NewsAPI doesn't always provide it directly
     * TODO: Implement better category detection based on article content/title
     */
    private function extractCategory(array $article): ?string
    {
        // Could be enhanced to analyze title/content for category detection
        return $article['source']['name'] ?? 'general';
    }
}

