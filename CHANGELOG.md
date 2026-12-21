# Changelog

## [0.1.1] - 2026-12-21

### Fixed

- A zaak with an Einddatum in the future is no longer considered afgerond.

## [0.1.0] - 2026-12-17

### Added

- Client for the Centric Dataplatform maatwerkview (`[apiportalv02].[Zaakoverview]`).
- OAuth password grant with per-client token caching and a client certificate on every request.
- Generic OData query builder, filter expressions with value escaping, response and paginator.
- Zaak and Advies entities, and a parser for the HTML table in the Adviezen field.
- WordPress settings page (CMB2) with a $metadata check, and a client provider.
