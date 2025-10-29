<?php

namespace Tests\Unit;

use App\DTOs\ArticleFilterDTO;
use App\Models\Article;
use App\Repositories\ArticleRepository;
use App\ValueObjects\ArticleValueObject;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ArticleRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private ArticleRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new ArticleRepository();
    }

    public function test_create_or_update_creates_new_article(): void
    {
        $articleVO = new ArticleValueObject(
            title: 'Test Article',
            description: 'Test description',
            content: 'Test content',
            author: 'Test Author',
            source: 'TestSource',
            sourceUrl: 'https://example.com/test',
            url: 'https://example.com/test',
            imageUrl: null,
            category: 'technology',
            publishedAt: Carbon::now()
        );

        $result = $this->repository->createOrUpdate($articleVO);

        $this->assertInstanceOf(Article::class, $result);
        $this->assertEquals('Test Article', $result->title);
        $this->assertEquals('TestSource', $result->source);
        $this->assertEquals('https://example.com/test', $result->source_url);
        
        $this->assertDatabaseHas('articles', [
            'title' => 'Test Article',
            'source' => 'TestSource',
            'source_url' => 'https://example.com/test',
        ]);
    }

    public function test_create_or_update_updates_existing_article(): void
    {
        $existingArticle = Article::factory()->create([
            'source_url' => 'https://example.com/test',
            'title' => 'Original Title',
        ]);

        $articleVO = new ArticleValueObject(
            title: 'Updated Title',
            description: 'Updated description',
            content: 'Updated content',
            author: 'Updated Author',
            source: 'UpdatedSource',
            sourceUrl: 'https://example.com/test',
            url: 'https://example.com/test',
            imageUrl: null,
            category: 'business',
            publishedAt: Carbon::now()
        );

        $result = $this->repository->createOrUpdate($articleVO);
        $this->assertEquals($existingArticle->id, $result->id);
        $this->assertEquals('Updated Title', $result->title);
        $this->assertEquals('UpdatedSource', $result->source);
        
        $this->assertDatabaseHas('articles', [
            'id' => $existingArticle->id,
            'title' => 'Updated Title',
            'source' => 'UpdatedSource',
        ]);
    }

    public function test_exists_by_url_returns_true_when_article_exists(): void
    {
        Article::factory()->create([
            'source_url' => 'https://example.com/existing',
        ]);
        $result = $this->repository->existsByUrl('https://example.com/existing');
        $this->assertTrue($result);
    }

    public function test_exists_by_url_returns_false_when_article_does_not_exist(): void
    {
        $result = $this->repository->existsByUrl('https://example.com/nonexistent');
        $this->assertFalse($result);
    }

    public function test_find_or_fail_returns_article_when_found(): void
    {
        $article = Article::factory()->create();
        $result = $this->repository->findOrFail($article->id);
        $this->assertEquals($article->id, $result->id);
    }

    public function test_find_or_fail_throws_exception_when_not_found(): void
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->findOrFail('999');
    }

    public function test_get_paginated_returns_paginated_results(): void
    {
        Article::factory()->count(25)->create();
        $filterDTO = new ArticleFilterDTO(perPage: 10);

        $result = $this->repository->getPaginated($filterDTO, 10);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(10, $result->count());
        $this->assertEquals(25, $result->total());
    }

    public function test_get_paginated_filters_by_source(): void
    {
        Article::factory()->create(['source' => 'NewsAPI']);
        Article::factory()->create(['source' => 'Guardian']);
        Article::factory()->create(['source' => 'BBC']);

        $filterDTO = new ArticleFilterDTO(source: 'NewsAPI');

        $result = $this->repository->getPaginated($filterDTO);

        $this->assertEquals(1, $result->count());
        $this->assertEquals('NewsAPI', $result->first()->source);
    }

    public function test_get_paginated_filters_by_category(): void
    {
        Article::factory()->create(['category' => 'technology']);
        Article::factory()->create(['category' => 'business']);
        Article::factory()->create(['category' => 'sports']);

        $filterDTO = new ArticleFilterDTO(category: 'technology');

        $result = $this->repository->getPaginated($filterDTO);

        $this->assertEquals(1, $result->count());
        $this->assertEquals('technology', $result->first()->category);
    }

    public function test_get_paginated_filters_by_author(): void
    {
        Article::factory()->create(['author' => 'John Doe']);
        Article::factory()->create(['author' => 'Jane Smith']);
        Article::factory()->create(['author' => 'Bob Johnson']);

        $filterDTO = new ArticleFilterDTO(author: 'Doe');

        $result = $this->repository->getPaginated($filterDTO);

        $this->assertEquals(1, $result->count());
        $this->assertStringContainsString('Doe', $result->first()->author);
    }

    public function test_get_paginated_filters_by_date_range(): void
    {
        Article::factory()->create(['published_at' => '2024-01-01 10:00:00']);
        Article::factory()->create(['published_at' => '2024-01-15 10:00:00']);
        Article::factory()->create(['published_at' => '2024-02-01 10:00:00']);

        $filterDTO = new ArticleFilterDTO(
            from: '2024-01-01',
            to: '2024-01-31'
        );

        $result = $this->repository->getPaginated($filterDTO);

        $this->assertEquals(2, $result->count());
    }

    public function test_get_paginated_filters_by_search(): void
    {
        Article::factory()->create(['title' => 'Laravel Framework News']);
        Article::factory()->create(['title' => 'PHP Development Tips']);
        Article::factory()->create(['title' => 'JavaScript Tutorial']);

        $filterDTO = new ArticleFilterDTO(search: 'Laravel');

        $result = $this->repository->getPaginated($filterDTO);

        $this->assertEquals(1, $result->count());
        $this->assertStringContainsString('Laravel', $result->first()->title);
    }
}
