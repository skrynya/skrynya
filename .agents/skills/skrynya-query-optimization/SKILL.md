---
name: skrynya-query-optimization
description: "Design, review and optimize Skrynya PostgreSQL/Eloquent read queries, API and Inertia directories, permissions, filters, relationship loading, indexes and caching. Detect N+1 and verify SQL query budgets without weakening authorization."
---

[Українська версія](SKILL.uk.md). Use either language; keep both synchronized.

# Query optimization in Skrynya

## Audit before changing

- PostgreSQL is the only supported database for Skrynya. Inspect the relevant reader, controller, API Resource, model relations, migrations/indexes and installed package implementation. Trace the whole read path, including Inertia shared props, sidebar, form options and response serialization. A query inside a resource mapper, accessor, permission check, policy, count, or loop is still a query.
- Establish the current query count using Laravel `DB::listen()` or query logging in an isolated test, then test representative scopes and increasing row counts. Use `EXPLAIN` (and `EXPLAIN ANALYZE` for safe SELECTs on representative test data) to distinguish reduced round trips from actual planner/runtime improvement. Do not claim latency gains from query counts alone.
- Prefer existing Eloquent relationships/scopes, native query builder and package contracts. Optimize the largest measured cost first; do not add cache, indexes, or custom abstractions merely for uniformity.

## Read only what is needed

- Scope every list by authorized organization/membership before search, counts, sorting or pagination; use `forOrganization()`, `whereBelongsTo()`, `whereHas()`/`whereExists()`. Preserve guard/morph identity and access to related entities. Unauthorized relations must not be queried or counted for display.
- Select only needed columns, including primary/foreign keys and fields used by accessors/casts. Avoid fetching passwords, secrets, large JSON, media bytes, or unused relations. Eager-load related rows with `with()` when presented in lists; use `withCount()`, `withExists()`, `loadCount()` or grouped aggregate/subquery when only counts/flags are needed. Never call relationship `count()`, `exists()` or `pluck()` per row when the same facts can be fetched in bulk.
- Keep API compact resources separate from Inertia props. Don't eager-load UI-only relations for API (e.g. unit type name when API needs only its ID). On details pages fetch only the active section's rows; other authorized tabs may need counts but not their data. On organization access tabs, omit overview location rows. On floor filtering, read only the selected location when the ID is already in the session.
- Use SQL search/sort/pagination rather than pulling unbounded collections into PHP. Keep bounded selection catalogs (locales, roles/permissions, countries, currencies, unit types/units, task definitions) complete; paginate users, inventory, icons and run history. No arbitrary truncation, no pagination solely for consistency. Use a deterministic ID tie-breaker. For batch processing use `lazyById()`/`chunkById()` if appropriate; don't use cursor with eager loading.

## Permissions and aggregate data

- Use `App\Authorization\EffectivePermissions` for fresh effective direct/role grants: one SQL UNION per scope or batch of organizations. Use `globalPermissionSet()` / `organizationPermissionSet()` and `allows()` for multiple flags. Maintain membership, organization, guard, morph identity and revocation handling. `AccessReadGrants` batches assignment IDs and usage counts for a page/catalog on web and API; `AccessScope` holds common edit rules. Read projections must never authorize a mutation: mutation paths re-read and recheck grants under existing locks. Never query each user's effective grants or each role's pivot count inside a loop.
- Use `DirectoryFilterCounts` to compute authorized facet counts for one table with PostgreSQL `count(*) FILTER (WHERE ...)` and Eloquent `withExists()`. Keep filters' original scope and semantics; no hidden relation counts. For grouped role usage use one grouped query with the grouping key selected. For different related entity tables avoid pretending a single query means a single scan; measure and choose between set-based SQL and a few targeted queries.
- `BackgroundTaskAuthorizer` uses fresh effective grants per check. The installed background-tasks package still queries latest run per task and counts each status separately; when authorized to work in that package, optimize with a scope-filtered latest-per-task query and grouped status counts while preserving all permission/guard checks. Do not patch vendor files or cache authorization for Run/Retry/Cancel.

## Search and indexes

- Current Scout integration is the PostgreSQL `database` engine via `skrynya/laravel-database-search` (`DatabaseSearchable`, `#[SearchableColumns]`, `#[SearchableTranslations]`, `searchLiteral()`). Preserve literal wildcard escaping, localized search and tenant constraints before pagination. `trigramIndex()` and `pg_trgm` support substring search on matching text/JSON translation expressions (EN/UK canonical and legacy format), including other OR branches. Future typed `extra` fields need measured equality/range indexes matching exact expressions; don't index arbitrary JSON blindly.
- Check existing unique/FK/pivot indexes and actual plans before adding composite, expression or GIN indexes. Balance read improvement with writes/storage. Meilisearch remains deferred until item search warrants it; do not enable external indexing without a scoped, tenant-safe architecture and explicit request. Keep current pre-release migration conventions.

## Caching and verification

- First remove N+1 and duplicate queries; use explicit fresh snapshots or request-only read reuse. Persistent Redis caching is a separate optimization. For permission data, any key must include user, scope, guard and organization, with revocation-safe invalidation/versioning on role/direct grant/membership and permission updates, including concurrent fills and failed transactions. TTL alone is insufficient; never authorize mutations from stale cached grants. For non-security catalogs, decide key, locale, scope, freshness and invalidation on writes; don't persist cache until justified.
- Test query growth and semantics, not only an empty list: one vs many users/roles, direct and role grants, protected roles, foreign tenants, other guards, revocation, empty results and unauthorized relationship filters. Keep a fixed query budget for batch-sensitive paths. `app/tests/Feature/Database/{DirectoryQueriesTest,EffectivePermissionsTest,SearchIndexesTest}.php` are examples; verify real web/API behavior using existing feature and contract tests.
- Read [verification](../skrynya-verification/SKILL.md), [authorization](../skrynya-authorization/SKILL.md) and [mobile API](../skrynya-mobile-api/SKILL.md) as applicable. Run isolated PostgreSQL, Pint and diff checks; never reset the working database to test queries or indexes. Report measured SQL counts and remaining candidates separately from changes. No commits or deployment without instruction.
