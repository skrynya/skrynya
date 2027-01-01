# Release history

Skrynya uses `skrynya/laravel-changelog`. The authenticated web history is at `/changelog` (also accessible from the sidebar version), and the mobile API is `GET /api/v1/changelog`.

There is deliberately no first-release manifest in an unreleased build. The development page shows a clear empty state until `AppVersion::VERSION` is set. Do not duplicate or edit a published manifest.

## Publish a release

1. Choose the next calendar version `YEAR.MONTH.RELEASE`, for example `2027.1.1`.
2. Add `app/resources/releases/<version>.json`, using the package format: `version`, ISO `date`, and matching `en` and `uk` translation categories (`added`, `changed`, `fixed`).
3. Validate the manifests in the application container: `php artisan changelog:validate --release=<version>`.
4. Set `AppVersion::VERSION` in `app/app/Common/AppVersion.php` to the same version. Run migrations explicitly before starting the production container. The entrypoint then synchronizes the verified manifests via `php artisan changelog:sync-configured` before starting services. This is idempotent and refuses changes to previously registered notes.

For non-Docker deployments use the same `changelog:validate` and `changelog:sync` commands after migrations. The UI and API are read-only; release notes become visible after successful synchronization.
