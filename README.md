# Warehouse WMS

🇬🇧 English · [🇷🇺 Русский](#русский)

Symfony 7 microservice for warehouse stock: products, storage locations, receiving, issuing (with automatic bin allocation), transfers, an immutable movement ledger and asynchronous low-stock alerts. Fictional names and data — portfolio project.

## Features

- Receive / issue / transfer stock; quantity can never go negative (invariant lives in the `StockItem` entity, plus a DB `CHECK`).
- **Issue without a location** → an **allocation strategy** picks bins: `largest_first` (fewest picks) or `smallest_first` (consolidate bins). All-or-nothing.
- Every change writes a `StockMovement` row (ledger) and publishes `StockLevelChangedEvent`.
- **Messenger**: commands run on `command.bus` inside one DB transaction (`doctrine_transaction`); events go to `event.bus` → `async` transport, sent only **after the commit** (`DispatchAfterCurrentBusStamp`). The worker re-reads the committed total and, below the product's reorder level, calls `LowStockNotifierInterface` (log or HTTP call to `notification-service`). Retries with back-off, failed transport.
- REST API with DTO + Validator (`#[MapRequestPayload]`), uniform JSON errors, API-key auth, OpenAPI (NelmioApiDoc, UI at `/api/doc`, export `docs/openapi.json`).
- Doctrine migration (PostgreSQL, verified with `doctrine:schema:validate`), fixtures, Docker Compose, GitHub Actions.

## Architecture

```
UI/Http        Controller → Request DTO (Assert) → CommandBus      EventListener: ApiKey, ApiException
Application    Command → Handler → StockLedger (the only writer)   Query: StockReport (read side)
Domain         Entity · Repository interfaces · Allocation strategies · Exceptions · Events
Infrastructure Doctrine repositories · notifier adapters · factories (wired in config/services.yaml)
```

Dependencies point inwards: Domain knows nothing about Doctrine repositories, HTTP or Messenger; Application depends on Domain interfaces; Infrastructure implements them.

| Principle | Where |
|---|---|
| SRP | Handlers are thin; `StockLedger` changes stock, `EntityLookup` finds entities, `StockReport` reads |
| OCP | New allocation strategy = new subclass of `AbstractGreedyAllocation` + one factory line |
| LSP / ISP | small interfaces: `AllocationStrategyInterface`, `LowStockNotifierInterface`, 4 narrow repositories |
| DIP | handlers depend on interfaces; adapters selected in `services.yaml` (env-driven) |
| DRY | one `StockLedger`, one exception → HTTP mapping, template-method allocation |
| KISS | Doctrine transport instead of a broker; no CQRS framework — a 20-line `CommandBus` façade |

## Run with Docker

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app php bin/console doctrine:migrations:migrate -n
docker compose exec app php bin/console doctrine:fixtures:load -n   # optional demo data
```

API: http://localhost:8082/api · Swagger UI: http://localhost:8082/api/doc · the `worker` service consumes the `async` queue.

Local (no Docker, SQLite for tests only): `composer install && composer test`.

## Quality tools

```bash
composer test     # PHPUnit: unit (entities, strategies, handler with stubs) + functional (HTTP, SQLite)
composer psalm    # Psalm level 2 (needs PHP >= 8.3.16; Docker: docker run --rm -v "$PWD":/app -w /app php:8.3-cli vendor/bin/psalm)
composer cs       # PHP_CodeSniffer, PSR-12 + strict_types (composer cs-fix to auto-fix)
composer docs     # regenerate docs/openapi.json
```

## API examples

```bash
H=(-H "X-Api-Key: change-me" -H "Content-Type: application/json")

curl -X POST localhost:8082/api/products  "${H[@]}" -d '{"sku":"BOX-M","name":"Cardboard box M","reorderLevel":200}'
curl -X POST localhost:8082/api/locations "${H[@]}" -d '{"code":"A-01-01"}'

curl -X POST localhost:8082/api/stock/receive  "${H[@]}" -d '{"sku":"BOX-M","locationCode":"A-01-01","quantity":300,"reference":"ASN-1001"}'
curl -X POST localhost:8082/api/stock/issue    "${H[@]}" -d '{"sku":"BOX-M","quantity":120,"reference":"SO-77"}'
curl -X POST localhost:8082/api/stock/transfer "${H[@]}" -d '{"sku":"BOX-M","fromLocationCode":"A-01-01","toLocationCode":"B-02-01","quantity":50}'

curl localhost:8082/api/products/BOX-M/stock "${H[@]}"
curl "localhost:8082/api/movements?sku=BOX-M&limit=10" "${H[@]}"
```

Errors: `401` bad key · `404` unknown SKU/location · `409` insufficient stock / duplicate · `422` validation (`{"message","errors":{field:[...]}}`).

## Configuration

`API_KEY`, `ALLOCATION_STRATEGY` (`largest_first` | `smallest_first`), `NOTIFICATION_SERVICE_URL` + `NOTIFICATION_SERVICE_API_KEY` (empty URL → alerts only logged; the HTTP notifier posts a `stock.low` event, see `notification-service`), `MESSENGER_TRANSPORT_DSN` (switching to RabbitMQ is a DSN change plus `symfony/amqp-messenger` and `ext-amqp`).

---

## Русский

Микросервис на Symfony 7 для склада: товары, ячейки хранения, приёмка, отгрузка (с автоматическим подбором ячеек), перемещения, неизменяемый журнал движений и асинхронные уведомления о низком остатке. Данные вымышленные.

**Возможности.** Остаток не может уйти в минус (инвариант в `StockItem` + `CHECK` в БД). Отгрузка без ячейки — **стратегия аллокации** (`largest_first` — меньше «подходов», `smallest_first` — освобождаем ячейки), всё-или-ничего. Каждое изменение пишет `StockMovement` и публикует `StockLevelChangedEvent`. **Messenger**: команды — на `command.bus` в одной транзакции БД; события уходят в `async` только **после коммита**; воркер перечитывает итог и при остатке ниже порога вызывает `LowStockNotifierInterface` (лог или HTTP в `notification-service`), с ретраями и failed-транспортом.

**Архитектура.** UI (Controller → DTO с Assert → CommandBus) → Application (Command → Handler → `StockLedger`; чтение — `StockReport`) → Domain (Entity, интерфейсы репозиториев, стратегии, исключения, события) ← Infrastructure (Doctrine-репозитории, адаптеры нотификаций). Зависимости направлены внутрь. SOLID: тонкие хендлеры (SRP), новая стратегия — новый класс (OCP), всё через интерфейсы и DI (DIP); DRY — единый `StockLedger` и единая обработка исключений; KISS — Doctrine-транспорт вместо брокера.

**Запуск:** блок Docker выше (миграции + фикстуры). **Проверки:** `composer test`, `composer psalm`, `composer cs`. Psalm 6 требует PHP ≥ 8.3.16 — локально можно запускать в Docker (команда выше). Примеры запросов — в английской части.
