## 1
Build the database design for the Laravel 12 Subscription Billing and Usage Metering System based on the given requirements.

Create all required migrations, Eloquent models, relationships, indexes, constraints, and seeders. Ensure the database is normalized, scalable, and optimized for handling 5M+ usage records in a multi-tenant SaaS environment.

Provide complete code with exact file paths and briefly explain the database design decisions.

**Important:** Follow a phase-by-phase approach. Complete only this database phase and wait for my review and confirmation before proceeding to the next phase. Do not create controllers, APIs, services, jobs, or frontend components yet.

## 2
Design and develop the Merchant Dashboard view for the Laravel 12 Subscription Billing and Usage Metering System based on the given requirements.

Include current cycle usage, projected overage revenue, active plans, top 5 customers by usage, churn-risk customers (usage dropped by more than 50%), and a daily usage chart for the last 30 days.

Create a clean, modern, responsive dashboard using Laravel Blade, HTML, CSS, and JavaScript. Provide complete code with exact file paths.

## 3
Implement the backend functionality for the Merchant Dashboard in the Laravel 12 Subscription Billing and Usage Metering System.

Create the required controllers, services, queries, and supporting classes to fetch and calculate all dashboard data, including current cycle usage, projected overage revenue, active plans, top 5 customers, churn-risk customers (usage dropped by more than 50%), and daily usage trends for the last 30 days.

Follow clean architecture, reusable services, optimized database queries, proper validation, and error handling. Ensure merchant API key-based data isolation and consider performance for large usage datasets.

## 4
Implement separate REST APIs for the following modules in the Laravel 12 Subscription Billing and Usage Metering System:

1.Create Merchant

2.Create Customer

3.Create and Update Plans

4.Create and Update Subscriptions

5.Record/Update Usage

Create all required controllers, Form Requests, services, routes, and supporting files. Follow REST API best practices, proper validation, authentication, merchant-level data isolation, error handling, and consistent JSON responses.

Ensure the implementation follows the existing database design and business requirements, including usage idempotency and subscription billing rules.

## 5
Implement two scheduled background tasks (Cron Jobs) for the Laravel 12 Subscription Billing and Usage Metering System:

1.Usage Aggregation: Aggregate raw usage events into daily customer usage summaries using queued, chunked processing. Ensure the process is idempotent and handles large volumes of data efficiently.

2.Invoice Generation: Generate subscription invoices at the end of each billing cycle. Calculate base charges, prorated charges, included usage, and overage charges correctly, including plan changes during a billing cycle.

Create all required Jobs, Services, Commands, Scheduler configurations, and supporting files. Follow Laravel best practices, prevent duplicate processing, and ensure error handling and performance optimization.

## 6
Create the following automated test files for the Laravel 12 Subscription Billing and Usage Metering System:

Unit Test: BillingCalculatorTest

Feature Tests:

BillingJobTest

MerchantApiTest

PlanAndDashboardTest

UsageApiTest

Cover the relevant business logic, API functionality, validation, authentication, usage idempotency, billing calculations, invoice generation, and dashboard data.

Use PHPUnit or Pest based on the existing project setup. Follow Laravel testing best practices, use factories and proper database testing strategies, and include both positive and negative test cases.
