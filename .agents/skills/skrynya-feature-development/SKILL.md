---
name: skrynya-feature-development
description: "Port an existing Warehouse Manager feature to Skrynya or add a new domain page. Choose the current architecture, package boundaries and end-to-end integration instead of copying legacy code."
---

[Українська версія](SKILL.uk.md). Use either language, not both; keep translations synchronized.

# Skrynya feature development

## Start from the new application

The repository root contains the Laravel application under `app/`, modular `openapi/` and `infrastructure/docker/`. Paths in these project skills are relative to the repository root. Check current dependencies in `app/composer.json`, `app/package.json`, configuration and neighboring implementations first. Read the relevant Laravel Boost skills in `.agents/skills/` too.

The old Warehouse Manager is a behavioral/design reference, not a source of truth for ownership, routing, permissions, persistence, UI components or API shapes. Inspect legacy code only when that checkout is authorized. Compare the existing models, migrations, services, routes and UI in Skrynya before adding anything. Preserve useful behavior, not obsolete implementations. Sharing is intentionally replaced by organizations; do not reintroduce legacy sharing as a side effect.

## Implement a complete slice

1. Establish whether the entity is global or organization-owned, relevant permissions, its parents/children and active-location filtering. Check the existing schema and relations before creating a migration.
2. Prefer native Laravel and installed Skrynya packages to another custom implementation. Keep controllers thin: request validation and authorization at the boundary, shared directory/read and writer services under `App\Services\<Domain>`, authorization services under `App\Authorization`, domain enums/models under logical namespaces. Use a transaction for related writes. Avoid a giant controller, page component or nested ternary; extract typed composables, components, request adapters and services by responsibility, not by arbitrary file size.
3. Build the Inertia web flow with existing configurable shared components. Backend supplies capabilities, filter/section schema, options and authorized rows. Do not duplicate logic in Vue or expose a route merely because the model already exists. `config/navigation.php` includes future entries but they stay hidden until the route is implemented and allowed. Use generated Wayfinder routes (`@/routes`, `@/actions`), never hand-edit generated files.
4. If exposing the feature to mobile clients, add dedicated API routes and a matching OpenAPI module; reuse domain services, not Inertia page props. Do not add fictitious API operations for unimplemented features.
5. Localize UI and model fields in EN/UK. Test the complete create/view/edit/delete/related behavior that is actually implemented, including permission failures and organization isolation. Verify responsive layouts at narrow and wide sizes when possible.

## Choose specialized skills as needed

- [Domain data and onboarding](../skrynya-domain-data/SKILL.md): schema, IDs, package traits, migration and localization conventions.
- [Authorization](../skrynya-authorization/SKILL.md): global/organization roles, policies, scoped queries and presentation.
- [Responsive UI](../skrynya-responsive-ui/SKILL.md): common page layouts, filters, actions, cards, navigation and themes.
- [Schema forms and images](../skrynya-schema-forms/SKILL.md): attributes, renderer, modal tabs, validation, icons, uploads and deletion.
- [Mobile API](../skrynya-mobile-api/SKILL.md): resource endpoints, envelopes, pagination exceptions and OpenAPI.
- [Background tasks](../skrynya-background-tasks/SKILL.md): discoverable, observable manual/scheduled jobs.
- [Query optimization](../skrynya-query-optimization/SKILL.md): SQL budgets, N+1, eager loading, permission sets, filters, indexes and caching.
- [Verification](../skrynya-verification/SKILL.md): test placement, isolated PostgreSQL and frontend checks.

Locations and floors are the reference end-to-end slices (`app/app/Services/{Locations,Floors}`, `app/resources/js/pages/{locations,floors}`, their policies, API controllers and OpenAPI modules). Use the corresponding system settings or access pages for global directories. Keep new code compatible with existing contracts and components.
