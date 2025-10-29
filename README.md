# News Aggregator API

A Laravel-based news aggregator that fetches articles from multiple sources and provides a RESTful API for consumption.

## Tech Stack

- **PHP 8.2+** with Laravel 12
- **MySQL** - Database for article storage
- **Docker** - Containerized development environment
- **Laravel Queue** - Background job processing
- **HTTP Client** - External API integration

## Production Considerations

I used MySQL in this code for simplicity and quick setup, since the goal was to demonstrate backend logic and API design rather than large-scale performance.

In a real production system, I'd use PostgreSQL (for reliability, JSONB support, and better query performance), Elasticsearch (for fast full-text search at scale), and Redis (for caching and background jobs).

This stack provides better scalability, faster search, and improved overall performance for a high-traffic news aggregator.

## Installation & Setup

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd innoscripta-case-study
   ```

2. **Start the Docker environment**
   ```bash
   docker-compose up -d
   ```

3. **Install dependencies**
   ```bash
   docker-compose exec app composer install
   ```

4. **Set up environment**
   ```bash
   docker-compose exec app cp .env.example .env
   docker-compose exec app php artisan key:generate
   ```

5. **Run migrations**
   ```bash
   docker-compose exec app php artisan migrate
   ```

6. **Configure API keys** (optional for testing)
   Add your API keys to `.env`:
   ```env
   NEWSAPI_KEY=your_newsapi_key
   OPENNEWS_API_KEY=your_opennews_key
   NEWSCRED_API_KEY=your_newscred_key
   ```

## Running the Application

**Start the application:**
```bash
docker-compose up -d
```

**Fetch articles:**
```bash
docker-compose exec app php artisan articles:fetch
```

**Run tests:**
```bash
docker-compose exec app php artisan test
```

## API Endpoints

### Get Articles
```
GET /api/articles
```

**Query Parameters:**
- `source` - Filter by source (NewsAPI, OpenNews, NewsCred)
- `category` - Filter by category
- `author` - Filter by author name
- `search` - Full-text search
- `from` - Start date (YYYY-MM-DD)
- `to` - End date (YYYY-MM-DD)
- `sources` - Multiple sources (comma-separated)
- `categories` - Multiple categories (comma-separated)
- `sort_by` - Sort field (default: published_at)
- `sort_order` - Sort direction (asc/desc, default: desc)
- `per_page` - Items per page (default: 15)

**Example:**
```
GET /api/articles?source=NewsAPI&category=technology&search=AI&per_page=10
```

### Get Single Article
```
GET /api/articles/{id}
```
