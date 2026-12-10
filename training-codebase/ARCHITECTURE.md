# Architecture and conventions

Orderly is a Laravel 12 application split into modules under `app/Modules/<Module>`. Every pull request is
reviewed against the rules below. A change that breaks one of them is sent back, even when it works.

## 1. Modules

- Each module owns its tables and its models. **No module reads or writes another module's models.**
- A module talks to another one only through:
  - the interfaces in the other module's `Contracts/` folder (bound in `ModuleServiceProvider`);
  - the events in the other module's `Events/` folder.
- The public data a contract returns is a readonly class in the module's `Data/` folder, never a model.
- Shared building blocks live in `app/Shared`: `Money`, `Clock` and the base `DomainException`. Use them; do not
  write a second version of them inside a module.

## 2. Layers inside a module

| Folder | What goes there |
|---|---|
| `Http/Controllers` | thin controllers: validate through a Form Request, call one action, return a resource or a status |
| `Http/Requests` | validation and authorization of the request |
| `Actions` | one use case per class, with a single public `execute()` method |
| `Services` | rules and calculations reused by several actions |
| `Models` | Eloquent models, with `$fillable` and `casts()`; no business rules |
| `Events`, `Listeners`, `Jobs` | the Laravel standard |
| `Exceptions` | exceptions of the module, extending `App\Shared\DomainException` |

Controllers never touch models directly, and actions never return HTTP responses.

## 3. Money

- Amounts are **integer cents** in the database (`*_cents` columns) and `App\Shared\Money` in the code.
- Never use `float` for money, never round by hand: `Money` does the arithmetic and the formatting.
- Every amount carries its currency. Adding two amounts of different currencies is a bug, and `Money` throws.

## 4. Time

- Dates are stored in UTC and handled as `CarbonImmutable`.
- Code that needs "now" asks `App\Shared\Clock`, so tests can freeze it. Do not call `now()` or `time()` in
  actions and services.

## 5. Consistency and concurrency

- A use case that writes more than one row runs inside `DB::transaction()`.
- Stock is reserved with `lockForUpdate()` on the product row; never check-then-update without the lock.
- Events that leave the module (e-mails, payment jobs) are dispatched **after the commit** (`ShouldDispatchAfterCommit`).
- Jobs are idempotent: a job that runs twice must not charge, refund or e-mail twice. Payments use the order's
  idempotency key with the gateway.

## 6. Security

- Every route except the gateway webhook requires an authenticated customer, and a customer only sees their own
  orders (checked in the Form Request's `authorize()`).
- The webhook checks the gateway signature with `hash_equals()` before reading the payload.
- Secrets come from `config/services.php`, which reads `.env`. Never log card data, tokens or secrets.

## 7. Errors

- Business failures throw the module's exceptions; the exception handler turns them into 422 responses.
- Never swallow an exception from the gateway: record the failure on the payment and rethrow or fail the job.

## 8. Tests

- Every action has a feature test under `tests/Feature/<Module>`; pure calculations have unit tests.
- The payment gateway is faked in tests (`FakePaymentGateway`); tests never call it for real.
- A bug fix comes with the test that reproduces the bug.
