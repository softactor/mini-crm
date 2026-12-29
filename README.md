<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).



## Client Listing API — Design Decisions

The client listing endpoint uses Laravel Form Requests,
a dedicated query class, Eloquent aggregates, and API
Resources to separate validation, database access,
and response transformation.

### Avoiding N+1 Queries

Using with('accounts') would prevent N+1 queries but
would also load complete account records into memory.

Since the endpoint requires only account counts and
total balances, withCount() and withSum() are used
to calculate these values at the database level.

Standard pagination is expected to execute two queries:
one for the total client count and one for the page data
with account aggregates.

These aggregates may use correlated SQL subqueries.
Application-level N+1 prevention does not automatically
guarantee an optimal database execution plan.

The separate SQL optimization exercise will compare
execution plans and measured performance.

### Filtering and Sorting

- Pagination is fixed at 20 clients per page.
- Search matches literal substrings in name and email.
- Currency filtering selects clients with matching accounts.
- Account summaries include all accounts of each client.
- Sorting uses created_at and id for deterministic ordering.
- Pagination links preserve active query parameters.

### Financial Precision

Account balances use DECIMAL(18,4).
Aggregate balances are returned as strings to avoid
unnecessary floating-point conversion.

The requested total_balance is a raw numeric sum.
When accounts contain different currencies, this value
does not represent a converted monetary total.

Exchange-rate conversion is outside the assignment scope.



## Client Update API

Endpoint: PATCH /api/clients/{id}

Editable fields:

- name
- email
- phone

The endpoint supports partial updates. Omitted fields
remain unchanged. The phone field may explicitly be
set to null.

Validation is handled by UpdateClientRequest.
Email uniqueness validation excludes the current client.

Implicit route model binding handles missing clients
and returns HTTP 404.

Invalid input returns HTTP 422 with field-level errors.

Only validated attributes are passed to Eloquent,
providing protection against unexpected field updates.

The existing ClientQuery summary method and ClientResource
are reused to maintain consistent client representations
between GET and PATCH responses.

Client phone updates do not modify account phone numbers.
Account phone synchronization is a separate operation.

A dedicated update service was intentionally omitted
because the operation is a simple single-model update.

Authentication and authorization policies are outside
the assignment scope and would be required before
production deployment.
