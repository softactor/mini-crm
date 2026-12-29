# Mini CRM

Senior full-stack technical assignment: client and trading account management.

## Setup (backend and frontend)

Requirements: PHP 8.4, Composer, MySQL 8.x, Node.js/npm and Git. Laravel 13 backend with integrated Vue 3 SPA and Tailwind CSS 4. Verified local Node.js 24.12.0 and npm 11.6.2.

```bash
composer install
```

Copy `.env.example` to `.env`, configure local MySQL credentials and create a dedicated empty `mini_crm` database. Then run:

```bash
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve
```

Alternatively use Laravel Herd (http://mini-crm.test). Open the Laravel application URL, not the Vite port. For development, run `npm run dev` in a separate terminal instead of relying on compiled assets. Stop Vite before testing production mode; `public/hot` must be absent and `public/build/manifest.json` present. Seed only a fresh development database. Never commit credentials. The npm lockfile is tracked; dependencies and generated build assets are ignored.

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

Phone edit modal, optimistic update, rollback and frontend PATCH validation are implemented and manually verified. Final syntax/formatting evidence, staged review, Git finalization and submission review remain. Optional payment integration is subject to remaining time. The SQL rewrite was evaluated but did not demonstrate a latency improvement; no speedup is claimed.

## Frontend Foundation (Step 09)

The approved architecture is an integrated Laravel + Vue SPA in one repository. Blade only mounts Vue; the frontend consumes the existing REST API through a same-origin Axios instance. No Inertia, Vue Router or Pinia is required for this single-page scope.

| File | Responsibility |
|---|---|
| resources/views/app.blade.php | HTML shell and Vite assets |
| routes/web.php | Named home route serving the shell |
| resources/js/app.js | Vue initialization and existing bootstrap import |
| resources/js/App.vue | Minimal Composition API application shell |
| resources/js/services/api.js | Shared Axios instance, /api base, JSON headers, 10-second timeout |
| resources/css/app.css | Tailwind 4 and Vue source scanning |
| vite.config.js | Laravel, Vue and Tailwind plugins |

Components, composables and constants directories now contain the Step 10 listing implementation described below. Phone editing is implemented in Step 11 below.

### Verified environment and build

- Node.js 24.12.0; npm 11.6.2; Laravel 13.49.0; Vue 3.5.48; Vite 7.3.8; Vue plugin 6.1.2; Tailwind CSS and its Vite plugin 4.3.5; Axios 1.23.0; Laravel Vite plugin 2.1.0; concurrently 9.2.5.
- npm installation reported zero vulnerabilities. Initial installation in the parent Herd directory was repeated in the correct project; parent-directory cleanup was deferred pending inspection.
- Vite development server ready in 593 ms; application availability confirmed by developer. API smoke test returned 20 clients, total 3,050, 153 pages, current page 1.
- Production build: 68 modules, 639 ms; manifest 0.33 kB (gzip 0.17), CSS 38.09 kB (gzip 9.29), JS 130.10 kB (gzip 49.37). Both entry points present; public/hot absent.
- Regression: 25 tests passed, 90 assertions, 3.90 seconds, including root HTTP response and query count regression. Final Pint: 46 files passed; dirty check: 1 file passed. JavaScript syntax checks passed for Vite config, app.js and api.js.
- Unstaged tracked diff whitespace check passed; staged check pending. Ignore checks confirmed .env, .env.testing, AGENTS.md, PROGRESS.md, node_modules/ and public/build/.
- Production browser rendering, Console and Network inspection not supplied; actual Axios request from Vue deferred to Step 10. Post-format test rerun not supplied. Actual phase duration not supplied. Step 09 commit 24b4176 verified on master and origin/master.

## Client Listing Frontend (Step 10)

The Vue SPA consumes the existing GET /api/clients endpoint. It displays ID, name, email, phone, account count, total balance and UTC creation date. Pagination is server-side (20 records per page). Search matches name/email; currency and date sorting can be combined.

### Architecture and behavior

- ClientList.vue orchestrates ClientFilters.vue, ClientTable.vue and common/Pagination.vue; App.vue mounts the container. Components emit events; useClients.js owns listing state and clientService.js handles GET requests through api.js.
- constants/client.js defines endpoint, defaults, messages, 300 ms debounce and five seeded currency options (USD, EUR, GBP, AUD, CAD). Currency options are static for this assignment; dynamic discovery is a future improvement.
- useDebounce.js cancels pending timers on scope disposal. useClients.js uses AbortController and a request ID to reject stale results, cancels pending search on immediate filter changes, resets page to 1 on filter changes, and preserves filters on retry.
- Use server pagination metadata; hide stale table during loading and disable existing pagination controls. Keep filters usable. Empty, error and success states are mutually exclusive. Format balances as strings with four decimal places and dates in UTC; display mixed-currency caveat.
- No backend or dependency changes. Phone edit modal, PATCH frontend integration, optimistic update, rollback and field errors remain Step 11 scope.

### Verification

- Manual browser checks reported by developer: development smoke 10/10, functional 16/16, UI states 19/19 (loading completion passed on retest), production smoke 7/7; total 52/52. These are manual checks, not automated frontend tests.
- Functional checks include pagination boundaries, name/email search, SQL cross-checks for currency and combined filters, sorting, page reset and zero-account display. Exact SQL result counts were not supplied.
- Loading, empty, offline failure, retry preserving filters, 300 ms debounce, canceled pending requests, latest results and responsive layout verified by developer. Manual testing does not prove all race conditions.
- Vite 7.3.8 production build: 77 modules, 844 ms; manifest 0.33 kB (gzip 0.17), CSS 43.62 kB (gzip 10.14), JS 143.29 kB (gzip 53.73). Manifest and both assets verified; public/hot absent. Production browser checks reported passed before the latest recorded rebuild.
- PHPUnit: 25 passed, 90 assertions, 3.66 seconds. Pint: 46 files passed. Six JavaScript files passed node --check; four new Vue components passed SFC compilation. App.vue standalone SFC output not supplied; integrated build passed. UTF-8 em dash verified.
- Tracked diff check reported only CRLF-to-LF warning; staged diff review is part of Git finalization. Ignore checks confirmed .env, .env.testing, AGENTS.md, PROGRESS.md, node_modules/, public/build/ and public/hot.

### Limitations

The frontend currently has no automated browser test suite. Currency options reflect the seeded dataset; a dynamic currency catalog is a possible extension. Mixed-currency totals are raw sums, not converted monetary values. Phone editing and optimistic rollback were deferred to Step 11 and are now implemented as described below.

## Phone Editing and Optimistic Update (Step 11)

Search or filter clients, select Edit phone, enter a phone or clear the field, then Save changes. Unchanged values cannot be submitted. The table updates optimistically while the request is pending; success reconciles the server resource and failure restores the previous phone locally.

### Architecture and behavior

- `constants/client.js`: central phone length limit (32), HTTP status codes and feedback messages.
- `services/clientService.js`: updateClientPhone sends PATCH /api/clients/{id} with only phone and returns response.data.data; no automatic mutation retry.
- `composables/useClients.js`: single active mutation, optimistic row replacement, phone-only rollback, reconciliation with server resource, cancellation/invalidation of obsolete GET requests, and guards on filters, pagination and reload while saving.
- `composables/useClientPhoneEdit.js`: modal state, trimmed input (blank becomes null), unchanged-value protection, Unicode code-point length validation, field and submission errors, success feedback and refresh-required state.
- `components/clients/ClientPhoneModal.vue`: native dialog, keyboard focus management, accessible labels/errors, disabled controls while busy, and refresh recovery action.
- `components/clients/ClientTable.vue`: edit action, pending row indicator and disabled conflicting edits.
- `components/clients/ClientList.vue`: orchestration, success notification, persistent refresh-required banner, guarded listing controls and recovery refresh.

HTTP 422 displays the server field error and keeps the modal open. HTTP 404 requires a successful list refresh before another edit. Network errors and HTTP 5xx are treated as uncertain outcomes: restore the local phone, require refresh and do not automatically retry PATCH. A local rollback does not undo a committed database write. Other failures display a generic error. Successful refresh reconciles the list and clears the restriction. Client phone editing does not synchronize account phones. No backend, migration or dependency changes were reported.

### Verification

| Manual verification category | Passed |
|---|---:|
| Integration smoke | 11/11 |
| Successful update and clearing | 24/24 |
| Validation and rollback | 37/37 |
| Duplicate submission, race protection and accessibility | 32/32 |
| Production browser | 14/14 |
| Total | 118/118 |

Developer-reported manual checks, not automated frontend tests. Pagination protection initially unverified, then passed all six targeted retest checks; these are not added to the total. Temporary interceptors tested actual HTTP 422 and 404 and were removed. Offline recovery, optimistic display, rollback, one PATCH per save, stale GET protection, keyboard focus restoration, persisted updates and nullable phone clearing were reported passed. Test data restored and network throttling reset.

- Vite 7.3.8: 79 modules, 800 ms; manifest 0.33 kB (gzip 0.17), CSS app-DnrJhehY.css 45.95 kB (gzip 10.52), JS app-BlgugwJ6.js 155.22 kB (gzip 57.24). Both manifest entries present; public/hot absent before build. Production browser checks passed by developer report.
- PHPUnit: 25 passed, 90 assertions, 3.31 seconds. Pint: 46 files passed.
- ClientPhoneModal.vue, ClientTable.vue and ClientList.vue SFC compilation passed during implementation. Changed JS files passed incremental syntax checks; final all-JS syntax output and formatting script output not supplied.
- Tracked git diff --check returned no output. Five tracked files: 412 insertions, 31 deletions; two new files untracked. Staged review including new files pending.
- Ignore checks verified .env, .env.testing, AGENTS.md, PROGRESS.md, node_modules/, public/build/ and public/hot.
- Actual phase duration not supplied; Step 11 commit/push pending.

### Limitations

Single-browser request guards do not prevent cross-tab or multi-user lost updates. No version column, database optimistic locking, automated frontend suite or new JS lint tooling was added. Manual checks do not prove all concurrency scenarios. The raw mixed-currency aggregate limitation and earlier SQL benchmark result remain unchanged. Optional payment integration remains unimplemented.
