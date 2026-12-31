# Global search / Глобальний пошук

Meilisearch 1.60.2 is a private Docker service with a dedicated persistent volume. The web and mobile API use the existing PostgreSQL literal search plus Scout's Meilisearch engine for additional typo-tolerant item candidates. Other searchable entities have independent private indexes generated from the same allow-listed SQL selectors. Directory search merges fresh fuzzy IDs with PostgreSQL matches; the header dialog groups up to six authorized results per entity.

## Development

Run `./dev-docker.sh up -d` from the repository root. The dev service is enabled by default, has no published port and uses a development-only key. After the first start:

```sh
./dev-docker.sh artisan search:reindex
```

This rebuilds all derived indexes from PostgreSQL and atomically swaps each into service. It does not change item records. Use the same command to reconcile all indexes (the legacy items:search-reindex command remains available for item-only recovery). Incremental jobs run on the existing queue after commits. Full scheduled reconciliation is registered with Laravel Background Tasks as `items.search-reindex`, daily at 03:30 in the configured application timezone (override with `BACKGROUND_TASKS_ITEM_SEARCH_SCHEDULE`). Authorized global settings administrators can run it manually, inspect its progress and history, and retry failures in Background Tasks. Additional entity indexes reconcile at 03:45 via entities.search-reindex (BACKGROUND_TASKS_ENTITY_SEARCH_SCHEDULE). Both jobs are queued after backup restoration. The dedicated database queue worker allows the ordinary queue to remain responsive. The Artisan command remains available for direct operator recovery.

## Production / Продакшн

Set `ITEM_SEARCH_DRIVER=meilisearch` and a cryptographically random `MEILI_MASTER_KEY` (at least 16 bytes; for example generate with `openssl rand -hex 32`). Optional `MEILISEARCH_KEY` may be a dedicated server-side administration/indexing API key; never expose the key to the browser or mobile clients. Keep secrets in the deployment environment, not in Git.

Enable the Compose search profile along with the PHP container, e.g.:

```sh
./infrastructure/docker/docker.sh prod --profile search up -d
./infrastructure/docker/docker.sh prod artisan search:reindex
```

PostgreSQL-only mode is always available: set `ITEM_SEARCH_DRIVER=database` and omit the search profile. Existing production deployments default to that mode until explicitly enabled.

## Search guarantees

- Indexed: base and localized name/description, authorized brand names and their translations, GTIN, active searchable custom-attribute values and labels in the configured locales, including country and currency labels. Serial identifiers remain literal in item search and have their own scoped index for the global dialog, requiring both item and serial view permissions.
- Every search filters by organization on Meilisearch, restricts searchable fields using current permissions and active definitions (the nested wildcard `attributes.*` is queried only with its current catalog revision, since unused nested keys may not exist in Meilisearch; when none exist, the base fields are retried), rechecks the organization and current item and authorized brand revisions in PostgreSQL, and unions the verified candidates with the literal SQL results. PostgreSQL computes filters, pagination, sorting, permissions and quantity.
- Filter counts use the same request-scoped candidate set. If Meilisearch is down, stale, disabled, or the candidate limit (2,000) is reached, PostgreSQL still provides an untruncated literal search. Numeric and literal wildcard searches remain SQL-only. Item text search tries the original and at most one English/Ukrainian keyboard-layout counterpart. Meilisearch permits up to two edits for words of five or more characters because a first-character typo counts as two; GTIN and numeric tokens retain exact semantics. Brand matches are permission-gated, revision-checked and refreshed on assignment/name/translation changes. No master keys or raw documents in frontend props.
- The index is derived and rebuildable; it is not part of authoritative backup data. Do not reset the PostgreSQL database to reindex.

## Isolated tests

The standard Pest suite always disables Meilisearch. The real integration test `tests/Feature/ItemMeilisearchTest.php` runs only with explicit `MEILI_TEST_HOST` and `MEILI_TEST_KEY` pointing to a separate disposable service.

The global dialog and directories share the searchable model field declarations. Entity index UIDs derive from MEILISEARCH_ITEM_INDEX with a domain suffix. Access is checked before searching; only IDs and revisions return from Meilisearch, and all result text, images and destinations come from fresh authorized PostgreSQL rows. Broad directory searches fall back to literal SQL instead of silently truncating candidates.

The item and entity rebuild/incremental lock keys are independently configurable via `MEILISEARCH_ITEM_LOCK` and `MEILISEARCH_ENTITY_LOCK`. All workers and schedulers for the same deployment must use the same keys.
