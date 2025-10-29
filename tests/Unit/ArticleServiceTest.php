<?php

namespace Tests\Unit;

use App\DTOs\ArticleFetchDTO;
use App\DTOs\ArticleFilterDTO;
use App\Models\Article;
use App\Repositories\Contracts\ArticleRepositoryInterface;
use App\Services\ArticleService;
use App\Services\News\Contracts\NewsProviderInterface;
use App\ValueObjects\ArticleValueObject;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use Tests\TestCase;

class ArticleServiceTest extends TestCase
{
    use RefreshDatabase;

    private ArticleService $service;
    private ArticleRepositoryInterface $mockRepository;
    private NewsProviderInterface $mockProvider;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->mockRepository = Mockery::mock(ArticleRepositoryInterface::class);
        $this->service = new ArticleService($this->mockRepository);
        $this->mockProvider = Mockery::mock(NewsProviderInterface::class);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_fetch_and_store_articles_successfully(): void
    {
        $fetchDTO = new ArticleFetchDTO(limit: 10, category: 'technology');
        
        $article1 = new ArticleValueObject(
            title: 'Test Article 1',
            description: 'Test description 1',
            content: 'Test content 1',
            author: 'Test Author 1',
            source: 'TestSource',
            sourceUrl: 'https://example.com/article1',
            url: 'https://example.com/article1',
            imageUrl: null,
            category: 'technology',
            publishedAt: Carbon::now()
        );

        $article2 = new ArticleValueObject(
            title: 'Test Article 2',
            description: 'Test description 2',
            content: 'Test content 2',
            author: 'Test Author 2',
            source: 'TestSource',
            sourceUrl: 'https://example.com/article2',
            url: 'https://example.com/article2',
            imageUrl: null,
            category: 'technology',
            publishedAt: Carbon::now()
        );

        $this->mockProvider
            ->shouldReceive('fetchArticles')
            ->with($fetchDTO)
            ->andReturn([$article1, $article2]);

        $this->mockProvider
            ->shouldReceive('getName')
            ->andReturn('TestProvider');

        $this->mockRepository
            ->shouldReceive('existsByUrl')
            ->with('https://example.com/article1')
            ->andReturn(false);

        $this->mockRepository
            ->shouldReceive('existsByUrl')
            ->with('https://example.com/article2')
            ->andReturn(false);

        $this->mockRepository
            ->shouldReceive('createOrUpdate')
            ->with($article1)
            ->andReturn(Article::factory()->make());

        $this->mockRepository
            ->shouldReceive('createOrUpdate')
            ->with($article2)
            ->andReturn(Article::factory()->make());

        $result = $this->service->fetchAndStore($this->mockProvider, $fetchDTO);

        $this->assertEquals(2, $result['count']);
        $this->assertEmpty($result['failedArticles']);
    }

    public function test_fetch_and_store_skips_duplicate_articles(): void
    {
        $fetchDTO = new ArticleFetchDTO();
        
        $article1 = new ArticleValueObject(
            title: 'Test Article 1',
            description: 'Test description 1',
            content: 'Test content 1',
            author: 'Test Author 1',
            source: 'TestSource',
            sourceUrl: 'https://example.com/article1',
            url: 'https://example.com/article1',
            imageUrl: null,
            category: 'general',
            publishedAt: Carbon::now()
        );

        $this->mockProvider
            ->shouldReceive('fetchArticles')
            ->with($fetchDTO)
            ->andReturn([$article1]);

        $this->mockProvider
            ->shouldReceive('getName')
            ->andReturn('TestProvider');

        $this->mockRepository
            ->shouldReceive('existsByUrl')
            ->with('https://example.com/article1')
            ->andReturn(true); // Article already exists

        $result = $this->service->fetchAndStore($this->mockProvider, $fetchDTO);

        $this->assertEquals(0, $result['count']);
        $this->assertEmpty($result['failedArticles']);
    }

    public function test_fetch_and_store_handles_exceptions(): void
    {
        $fetchDTO = new ArticleFetchDTO();
        
        $article1 = new ArticleValueObject(
            title: 'Test Article 1',
            description: 'Test description 1',
            content: 'Test content 1',
            author: 'Test Author 1',
            source: 'TestSource',
            sourceUrl: 'https://example.com/article1',
            url: 'https://example.com/article1',
            imageUrl: null,
            category: 'general',
            publishedAt: Carbon::now()
        );

        $this->mockProvider
            ->shouldReceive('fetchArticles')
            ->with($fetchDTO)
            ->andReturn([$article1]);

        $this->mockProvider
            ->shouldReceive('getName')
            ->andReturn('TestProvider');

        $this->mockRepository
            ->shouldReceive('existsByUrl')
            ->with('https://example.com/article1')
            ->andReturn(false);

        $this->mockRepository
            ->shouldReceive('createOrUpdate')
            ->with($article1)
            ->andThrow(new \Exception('Database error'));

        $result = $this->service->fetchAndStore($this->mockProvider, $fetchDTO);

        $this->assertEquals(0, $result['count']);
        $this->assertCount(1, $result['failedArticles']);
        $this->assertEquals($article1, $result['failedArticles'][0]);
    }

    public function test_get_articles_delegates_to_repository(): void
    {
        $filterDTO = new ArticleFilterDTO(
            source: 'TestSource',
            category: 'technology',
            perPage: 20
        );

        $expectedPaginator = new LengthAwarePaginator([], 0, 20);
        
        $this->mockRepository
            ->shouldReceive('getPaginated')
            ->with($filterDTO, 20)
            ->andReturn($expectedPaginator);

        $result = $this->service->getArticles($filterDTO, 20);

        $this->assertEquals($expectedPaginator, $result);
    }

    public function test_get_article_delegates_to_repository(): void
    {
        $articleId = '123';
        $expectedArticle = Article::factory()->make(['id' => $articleId]);
        
        $this->mockRepository
            ->shouldReceive('findOrFail')
            ->with($articleId)
            ->andReturn($expectedArticle);

        $result = $this->service->getArticle($articleId);

        $this->assertEquals($expectedArticle, $result);
    }
}
