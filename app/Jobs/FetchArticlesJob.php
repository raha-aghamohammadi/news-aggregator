<?php

namespace App\Jobs;

use App\DTOs\ArticleFetchDTO;
use App\Services\ArticleService;
use App\Services\News\Contracts\NewsProviderInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FetchArticlesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        private NewsProviderInterface $provider,
        private ArticleFetchDTO $fetchDTO
    ) {}

    /**
     * Execute the job.
     */
    public function handle(ArticleService $articleService): void
    {
        Log::info('Starting article fetch job');

        try {
            $result = $articleService->fetchAndStore($this->provider, $this->fetchDTO);
            
            // TODO: The failed articles should store in db or cache to retry them later
            
            Log::info('Article fetch job completed', [
                'provider' => $this->provider->getName(), 
                'count' => $result['count'], 
                'failedArticles' => $result['failedArticles'],
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch from provider', [
                'provider' => $this->provider->getName(),
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
