# API documentation

Open the development Swagger UI at http://localhost:8089 (or the configured
`SKRYNYA_SWAGGER_PORT`). Its default document is the Authentication module. Each Mobile API module is
listed separately and served on demand as a self-contained OpenAPI document,
bundling only the referenced schemas, parameters and responses. Module entries
are derived from the existing root path references; no duplicated definitions
are maintained. Select “Skrynya · All modules” only when the entire API is needed.
The package selector is discovered dynamically from the installed Composer
packages and their root `openapi.json`, `openapi.yaml` or `openapi.yml` documents.

Only operations whose HTTP method and path match a registered controller owned
by the package are included. The documented paths and servers are adapted to the
actual mount point; a shared documented path prefix can also be replaced by a
different registered prefix. Use self-contained package OpenAPI documents with
local component references. Ambiguous matches are not guessed. Installing a
package or opening Swagger does not register its routes.

Package documents are separate specifications to avoid conflating their
response contracts, browser-session authentication, or CSRF requirements with
the Sanctum mobile API. The standalone Swagger UI does not bypass browser
session or CSRF checks. The discovery endpoints are available in local
development only; nothing is published to production.

## Backups

The mobile API includes archive listing, asynchronous creation, inspection of
stored or uploaded encrypted ZIPs, confirmed restoration, download and deletion.
The restore workflow requires the current password and a one-time inspection
token. Legacy imports require an explicit organization ID at inspection and
restoration. Native full restores invalidate existing mobile login tokens.
Creation and restoration return a link to the existing background task
status endpoint. The raw package backup API is not enabled as a shortcut.

### Sticker printing

The `stickers` module provides the authorized print context, paginated print templates,
bounded entity search, prepared entity snapshots and QR SVGs, and a binary PDF download.
Use `POST /organizations/{organization}/stickers/pdf` with record identities, optional
copies, a compatible template ID, and optional print settings. No client-generated HTML
or external URLs are accepted. The API uses the same layout engine and CSS as web printing.

`npm run build:stickers` builds the standalone Node renderer (also included in
`npm run build`). The Docker development and production images install Node/Chromium
and fonts; rebuild older images to include these dependencies. Outside Docker,
configure `STICKER_NODE_BINARY` and `STICKER_CHROMIUM_BINARY` as absolute executable
paths. The renderer embeds permitted images directly from private storage, uses a
separate temporary browser profile, and does not send inventory data to an external
printing service.

The `search` module exposes `GET /organizations/{organization}/search?q=...` with optional `type`. Results are grouped by entity type (up to six per group), authorized independently, and use compact API references rather than web navigation links.
