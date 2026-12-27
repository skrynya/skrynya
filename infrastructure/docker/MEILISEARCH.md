# Item search / Пошук предметів

Meilisearch 1.60.2 is a private Docker service with a dedicated persistent volume. The web and mobile API use the existing PostgreSQL literal search plus Scout's Meilisearch engine for additional typo-tolerant item candidates. All other directories keep the existing PostgreSQL Scout engine.

## Development

Run `./dev-docker.sh up -d` from the repository root. The dev service is enabled by default, has no published port and uses a development-only key. After the first start:

```sh
./dev-docker.sh artisan items:search-reindex
```

This rebuilds **only the derived item index** from PostgreSQL and atomically swaps it in. It does not change item records. Use the same command after a backup restore or to reconcile the index. Incremental jobs run on the existing queue after commits. Full scheduled reconciliation is registered with Laravel Background Tasks as `items.search-reindex`, daily at 03:30 in the configured application timezone (override with `BACKGROUND_TASKS_ITEM_SEARCH_SCHEDULE`). Authorized global settings administrators can run it manually, inspect its progress and history, and retry failures in Background Tasks. Its dedicated database queue worker allows the ordinary queue to remain responsive. The Artisan command remains available for direct operator recovery.

## Production / Продакшн

Set `ITEM_SEARCH_DRIVER=meilisearch` and a cryptographically random `MEILI_MASTER_KEY` (at least 16 bytes; for example generate with `openssl rand -hex 32`). Optional `MEILISEARCH_KEY` may be a dedicated server-side administration/indexing API key; never expose the key to the browser or mobile clients. Keep secrets in the deployment environment, not in Git.

Enable the Compose search profile along with the PHP container, e.g.:

```sh
./infrastructure/docker/docker.sh prod --profile search up -d
./infrastructure/docker/docker.sh prod artisan items:search-reindex
```

PostgreSQL-only mode is always available: set `ITEM_SEARCH_DRIVER=database` and omit the search profile. Existing production deployments default to that mode until explicitly enabled.

## Search guarantees

- Indexed: base and localized name/description, authorized brand names and their translations, GTIN, active searchable custom-attribute values and labels in the configured locales, including country and currency labels. Serial identifiers continue to use PostgreSQL literal search and are not sent to Meilisearch.
- Every search filters by organization on Meilisearch, restricts searchable fields using current permissions and active definitions (the nested wildcard `attributes.*` is queried only with its current catalog revision, since unused nested keys may not exist in Meilisearch; when none exist, the base fields are retried), rechecks the organization and current item and authorized brand revisions in PostgreSQL, and unions the verified candidates with the literal SQL results. PostgreSQL computes filters, pagination, sorting, permissions and quantity.
- Filter counts use the same request-scoped candidate set. If Meilisearch is down, stale, disabled, or the candidate limit (2,000) is reached, PostgreSQL still provides an untruncated literal search. Numeric and literal wildcard searches remain SQL-only. Item text search tries the original and at most one English/Ukrainian keyboard-layout counterpart. Meilisearch permits up to two edits for words of five or more characters because a first-character typo counts as two; GTIN and numeric tokens retain exact semantics. Brand matches are permission-gated, revision-checked and refreshed on assignment/name/translation changes. No master keys or raw documents in frontend props.
- The index is derived and rebuildable; it is not part of authoritative backup data. Do not reset the PostgreSQL database to reindex.

## Isolated tests

The standard Pest suite always disables Meilisearch. The real integration test `tests/Feature/ItemMeilisearchTest.php` runs only with explicit `MEILI_TEST_HOST` and `MEILI_TEST_KEY` pointing to a separate disposable service.
