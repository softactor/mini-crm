# Mini CRM

Senior full-stack technical assignment: client and trading account management.

## Setup (backend)

Requirements: PHP 8.4, Composer, MySQL 8.x, Node.js/npm and Git. Laravel 13 backend; Vue 3 and Tailwind frontend are upcoming phases.

```bash
composer install
```

Copy `.env.example` to `.env`, configure local MySQL credentials and create a dedicated empty `mini_crm` database. Then run:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Alternatively use Laravel Herd. Seed only a fresh development database. Never commit credentials.

## API examples

- `GET /api/clients?page=1&currency=USD&search=John&sort=desc`
- `PATCH /api/clients/1` with JSON `{"phone":"+8801712345678"}`

Send `Accept: application/json` and, for PATCH, `Content-Type: application/json`.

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

The separate SQL optimization exercise below compares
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



## Account Phone Synchronization

Synchronize missing account phone numbers:

    php artisan clients:sync-account-phones

Synchronize a specific client:

    php artisan clients:sync-account-phones --client=1

### Business Rules

- A missing phone is NULL or an empty string.
- If exactly one distinct populated account phone exists,
  fill all missing account phones for that client.
- Never overwrite populated phone numbers.
- If multiple distinct populated phones exist, skip the client.
- If all phones are missing, make no changes.
- Client-level phone numbers are not used as the source.

### Architecture

The Artisan command delegates business logic to
AccountPhoneSyncService.

The service can be reused by other application workflows
without depending on the command.

### Data Integrity

Each client is processed in a separate database transaction.

Existing account rows are locked using lockForUpdate()
before evaluating phone synchronization rules.

Only accounts with missing phone numbers are updated.

Transaction retry attempts help handle concurrency-related
deadlocks.

Concurrent account creation would require coordinated
locking across account-writing workflows in production.

### Performance

Candidate clients are filtered before processing.

Clients are processed using chunkById() to limit memory usage.

Only account IDs and phone numbers are retrieved.

Missing phones are updated using a conditional bulk update
rather than individual model updates.

The service uses existing client_id-based index access.

### Idempotency

Repeated execution does not overwrite populated phones.
Without intervening data changes, a second execution
updates zero accounts.

### Limitations

Phone numbers are compared as stored strings.
International phone normalization is outside the scope.

Bulk updates bypass individual Eloquent model events.

Per-client transactions prioritize correctness and
maintainability over a single set-based update.

The command processes clients with both populated and
missing phones. Its processed and skipped counters refer
to these candidate clients, not every client in the database.



## Automated Testing

The project uses PHPUnit feature tests with an isolated
MySQL testing database.

### Testing Database Setup

Create a dedicated database:

    CREATE DATABASE mini_crm_testing
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

Copy .env to .env.testing and configure the testing
database credentials.

Set:

    APP_ENV=testing
    DB_CONNECTION=mysql
    DB_DATABASE=mini_crm_testing

The phpunit.xml configuration explicitly selects the
testing database.

A fail-fast guard in the base TestCase prevents tests
from running against an unexpected database.

### Run Tests

    php artisan config:clear
    php artisan test

Run individual test classes:

    php artisan test --filter=AccountPhoneSyncTest
    php artisan test --filter=ClientIndexTest
    php artisan test --filter=ClientUpdateTest

### Test Coverage

AccountPhoneSyncTest:

- Single distinct populated phone
- Conflicting phone numbers
- All-empty phone numbers
- Identical populated phones
- Idempotency
- Client phone exclusion
- Clients without accounts
- Artisan command integration

ClientIndexTest:

- Pagination
- Account aggregates
- Currency filtering
- Name and email search
- Sorting
- Query parameter validation
- N+1 query prevention

ClientUpdateTest:

- Partial updates
- Name and email updates
- Nullable phone
- Field validation errors
- Duplicate email validation
- Existing email acceptance
- Missing client handling
- Resource consistency and data integrity

Tests use reusable factories and RefreshDatabase.

MySQL is used instead of SQLite to maintain compatibility
with the application's database behavior and SQL queries.

The Step 08 regression run verified 25 passing tests (23 CRM tests and two example tests), 90 assertions, in 3.65 seconds.





## SQL Query Optimization and Performance Benchmark

### Objective

Evaluate the performance of the original correlated-subquery
approach against a page-first CTE and JOIN-based aggregation
approach while preserving result correctness.

### Benchmark Environment

| Parameter | Value |
|---|---|
| Database engine | MySQL 8.0.45 |
| PHP version | 8.4.19 |
| Environment | Windows 11 / Laravel Herd |
| Database | mini_crm |
| Total clients | 3,050 |
| Total accounts | 12,163 |
| Eligible clients | 1,505 |
| Clients without accounts | 1 |
| Page size | 20 |
| Date filter | 2026-01-01 |

The dataset exceeds the assignment's minimum requirement
of 10,000 account records.

### SQL Files

- `database/sql/original_client_summary.sql`
- `database/sql/optimized_client_summary.sql`

The original assignment query is preserved unchanged.

The alternative query uses a Common Table Expression (CTE)
to select the requested page before joining and aggregating
account records.

### Original Query Analysis

The original query uses two correlated subqueries:

- COUNT(*) to calculate the number of accounts.
- SUM(balance) to calculate the total account balance.

EXPLAIN results:

| Select type | Table | Access type | Index | Estimated rows |
|---|---|---|---|---:|
| PRIMARY | clients | range | idx_clients_created_at_id | 1505 |
| DEPENDENT SUBQUERY | accounts | ref | idx_accounts_client_currency | 3 |
| DEPENDENT SUBQUERY | accounts | ref | idx_accounts_client_currency | 3 |

The clients table uses a backward index range scan.

The COUNT subquery uses a covering index lookup.
The SUM subquery requires access to the balance column,
which is not included in the existing composite index.

EXPLAIN ANALYZE observations:

- Client rows returned: 20
- Client index range scan loops: 1
- COUNT subquery loops: 20
- SUM subquery loops: 20
- Total account index lookup loops: 40
- Average account rows per lookup: 3.6
- COUNT aggregate completion time: 0.0201 ms per loop
- SUM aggregate completion time: 0.0353 ms per loop
- Root iterator completion time: 0.981 ms

### Alternative Query Design

The alternative query:

1. Selects the requested client page using a CTE.
2. Joins accounts using LEFT JOIN.
3. Calculates COUNT and SUM in one aggregation.
4. Preserves clients without accounts.
5. Uses COUNT(a.id) to avoid counting unmatched rows.
6. Uses COALESCE to return zero for missing balances.
7. Uses deterministic ordering by created_at and id.

### Alternative Query EXPLAIN

| Select type | Table | Access type | Index | Estimated rows |
|---|---|---|---|---:|
| PRIMARY | derived2 | ALL | None | 20 |
| PRIMARY | accounts | ref | idx_accounts_client_currency | 3 |
| DERIVED | clients | range | idx_clients_created_at_id | 1505 |

The derived-table scan is limited to the materialized
client page rather than the entire clients table.

The alternative query introduces temporary-table aggregation
and filesort.

EXPLAIN ANALYZE observations:

- Materialized client rows: 20
- Account index lookup loops: 20
- Average account rows per lookup: 3.6
- Nested-loop LEFT JOIN output: 73 rows
- Aggregated client rows: 20
- Dependent subqueries: 0
- CTE materialization completion time: 1.48 ms
- Nested-loop join completion time: 2.13 ms
- Temporary-table aggregation completion time: 2.61 ms
- Root sorting iterator completion time: 2.67 ms

### Result Equivalence Verification

Both queries were compared using deterministic ordering:

ORDER BY created_at DESC, id DESC

| Verification | Result |
|---|---:|
| Original rows | 20 |
| Alternative rows | 20 |
| Mismatched rows | 0 |
| Unexpected rows | 0 |

The tested page returned identical client IDs, names,
emails, account counts and total balances.

This verification applies to the tested dataset and page.

### Index Strategy

Existing indexes:

Clients:

- PRIMARY (id)
- UNIQUE (email)
- idx_clients_created_at_id (created_at, id)

Accounts:

- PRIMARY (id)
- UNIQUE (account_number)
- idx_accounts_client_currency (client_id, currency)

The clients composite index supports date filtering
and deterministic ordering.

The accounts composite index supports client-based
account lookups and client/currency filtering through
the leftmost-prefix rule.

A separate client_id index is unnecessary because
the existing composite index already supports this lookup.

A potential covering index on (client_id, balance)
was considered but not introduced because its benefit
has not been measured against additional storage and
write-maintenance costs.

No additional indexes were introduced.

### Benchmark Methodology

- Three warm-up executions per query.
- Twenty measured executions per query.
- Alternating execution order.
- Same database and dataset.
- Same deterministic ordering.
- PHP hrtime(true) used for timing.
- Median latency used as the primary comparison metric.

The original SQL file was preserved unchanged.
The deterministic id tie-breaker was added to the
original query in memory during benchmarking.

### Actual Benchmark Results

| Metric | Original | Alternative |
|---|---:|---:|
| Executions | 20 | 20 |
| Minimum latency | 0.5093 ms | 0.6654 ms |
| Maximum latency | 1.1630 ms | 1.4658 ms |
| Average latency | 0.6239 ms | 0.8535 ms |
| Median latency | 0.6005 ms | 0.7395 ms |
| Account index lookup loops | 40 | 20 |
| Dependent subqueries | 2 | 0 |

Median improvement calculation:

(0.6005 - 0.7395) / 0.6005 * 100 = -23.15%

The alternative query reduced account index lookup
loops by 50%, but its measured median latency increased
by 23.15%.

### Engineering Conclusion

The page-first aggregation approach successfully
eliminated dependent subqueries and reduced repeated
account index lookups while preserving the tested results.

However, the measured benchmark did not demonstrate
a latency improvement.

CTE materialization, temporary-table aggregation and
sorting are potential contributors to the additional cost.

Therefore, the existing indexed Eloquent aggregate
query is retained for the current application workload.

The alternative SQL is preserved as a documented
optimization experiment rather than deployed as a
performance improvement.

### Benchmark Limitations

The benchmark measures Laravel/PHP database query
execution and result-fetch latency, not exclusively
MySQL server execution time.

Results are specific to the local environment,
current dataset, tested page and cache conditions.

EXPLAIN ANALYZE root iterator timings are not directly
equivalent to complete end-to-end query latency,
particularly when projection subqueries are involved.

The original and alternative EXPLAIN plans were
captured as written. Repeated benchmarking used
matching deterministic ordering.

Further testing with larger datasets, different page
sizes, different account distributions and additional
covering indexes may produce different results.

### Regression Testing

Command:

    php artisan test

Actual results:

| Test suite | Passed |
|---|---:|
| AccountPhoneSyncTest | 8 |
| ClientIndexTest | 7 |
| ClientUpdateTest | 8 |
| Unit ExampleTest | 1 |
| Feature ExampleTest | 1 |
| Total | 25 |

- Tests passed: 25
- Assertions: 90
- Failures: 0
- Duration: 3.65 seconds

### Code Quality Verification

Command:

    php vendor/bin/pint --test

Initial verification identified one line-ending issue
in bootstrap/app.php.

The affected file was formatted using Laravel Pint.

Final verification:

- Files checked: 46
- Remaining style issues: 0
- Result: PASS

## Remaining work

Vue/Tailwind frontend, final build and submission review. Optional payment integration is subject to remaining time. The SQL rewrite was evaluated but did not demonstrate a latency improvement; no speedup is claimed.
