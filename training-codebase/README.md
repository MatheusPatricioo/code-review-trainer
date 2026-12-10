# Orderly

Orderly is the order platform behind a small online shop: customers place orders, stock is reserved, the payment
is charged through an external gateway and the customer is told about every step.

This repository is the training codebase of Code Review Trainer. It is fictional and original, and it is never
installed or run by the trainer: it is the system the simulated pull requests change.

Read `ARCHITECTURE.md` before reviewing a pull request: it holds the conventions every change must follow.

## Modules

| Module | What it owns |
|---|---|
| `Users` | customers and their addresses |
| `Inventory` | products, stock levels and stock reservations |
| `Orders` | orders, order lines and their totals |
| `Payments` | charges and refunds through the payment gateway, gateway webhooks |
| `Notifications` | e-mails sent to customers |

## Running the tests

```
composer install
php artisan test
```
