# Subscription Billing & Usage Metering System

A multi-tenant SaaS subscription billing and usage metering platform built with Laravel 12, MySQL. The system enables merchants to manage plans, customers, subscriptions, usage tracking, and automated invoice generation.

## Features

### Merchant Management
- Create and manage multiple merchants.
- Unique API key for each merchant.
- Merchant-level data isolation.

### Plan Management
- Create and update subscription plans.
- Configure base price, billing cycle, included usage units, and overage rates.

### Customer & Subscription Management
- Create and manage customers.
- Subscribe customers to available plans.
- Support subscription plan changes during an active billing cycle.
- Handle billing period and pricing snapshots.

### Usage Metering
- Record customer usage through REST APIs.
- Idempotent usage recording to prevent duplicate events.
- Efficient usage aggregation using queued jobs.
- Daily usage summaries.

### Automated Billing
- Scheduled usage aggregation.
- Automated invoice generation at the end of billing cycles.
- Base price, prorated charges, included usage, and overage calculations.
- Protection against duplicate invoice generation.

### Merchant Dashboard
- Current billing cycle usage.
- Projected overage revenue.
- Active subscription plans.
- Top 5 customers by usage.
- Churn-risk customer identification based on usage reduction greater than 50%.
- Daily usage trends for the last 30 days.

### Performance & Security
- Redis caching for plan and pricing lookups.
- Queue-based background processing.
- Chunked processing for large usage datasets.
- Database indexing and query optimization.
- API authentication and rate limiting.
- Designed with scalability in mind for 5M+ usage records.

## Technology Stack

- **Backend:** PHP 8.2+, Laravel 12
- **Database:** MySQL
- **Frontend:** Laravel Blade, HTML, CSS, JavaScript
- **Testing:** PHPUnit / Pest

## Project Structure

The application follows a modular Laravel architecture using:

- Controllers
- Form Requests
- Services
- Eloquent Models
- Jobs
- Console Commands
- Scheduled Tasks
- Unit Tests
- Feature Tests

## Testing

The project includes automated tests for billing calculations, background jobs, merchant APIs, plans, dashboard functionality, and usage APIs.

Run all tests:

```bash
php artisan test
```

Run an individual test file:

```bash
php artisan test tests/Unit/BillingCalculatorTest.php
php artisan test tests/Feature/BillingJobTest.php
php artisan test tests/Feature/MerchantApiTest.php
php artisan test tests/Feature/PlanAndDashboardTest.php
php artisan test tests/Feature/UsageApiTest.php
```

## Scalability Considerations

The system is designed to handle high-volume usage events through:

- Indexed database queries.
- Idempotent usage recording.
- Asynchronous queue processing.
- Chunk-based aggregation.
- Daily usage summary tables.

For production deployments with millions of usage records, database partitioning and additional performance tuning can be evaluated based on workload and benchmarking.

## Getting Started

1. Clone the repository.
2. Install PHP dependencies using Composer.
3. Configure your `.env` file.
4. Configure MySQL.
5. Run database migrations and seeders.
6. Start the Laravel application.
7. Start the queue worker and scheduler.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
php artisan queue:work
php artisan schedule:work
```

Configure your database, Redis connection, queue driver, and other environment variables before running the application.

## License

This project is developed as a technical demonstration of a multi-tenant SaaS subscription billing and usage metering platform.
