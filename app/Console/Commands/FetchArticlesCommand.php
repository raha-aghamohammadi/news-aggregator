<?php

namespace App\Console\Commands;

use App\DTOs\ArticleFetchDTO;
use App\Jobs\FetchArticlesJob;
use App\Services\News\NewsApiService;
use App\Services\News\OpenNewsService;
use App\Services\News\NewsCredService;
use Illuminate\Console\Command;

class FetchArticlesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:fetch {--limit=100 : Maximum articles per provider} {--category= : Category filter}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch articles from all news providers and store them in the database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Dispatching article fetch job...');

        $fetchDTO = ArticleFetchDTO::fromArray([
            'limit' => $this->option('limit'),
            'category' => $this->option('category'),
        ]);

        $providers = [
            new NewsApiService(),
            new OpenNewsService(),
            new NewsCredService(),
        ];

        foreach ($providers as $provider) {
            FetchArticlesJob::dispatch($provider, $fetchDTO);
        }

        $this->info('Article fetch job dispatched successfully!');

        return Command::SUCCESS;
    }
}

