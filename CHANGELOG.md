# Changelog

## 3.2.0 — Community Edition

- Creature Discovery Explorer: unspawned creature templates, local DBC display catalog, model variants, usage indicators and on-demand 3D previews.
- Hand off existing creature templates to Creature Creator or World Boss Manager; eligible display-only appearances can be used as a single-model override in Creature Creator.
- Read-only discovery across registered realms; no database schema migration, client changes or additional asset downloads.
- Upgrade from registered 3.1.0 or 3.2.0-preview1 with the existing Maintenance Center; preserve prior compatible backups and game data.

See [release notes](RELEASE-3.2.0.md) for verification and limitations.

## 3.1.0 — Community Edition

- Shared combat AI editor for custom creatures and world bosses: spell search, timers, aggro/health triggers, chance, summons and original combat dialogue.
- Read-only lookup of existing creature abilities, including direct SmartAI and best-effort local C++ spell references.
- Custom creature and boss loot and money, including quest-required drops.
- Creature Spawn Explorer with zone maps, spawn markers, clustering, filters, possible loot and 3D previews (Complete profile).
- Quest encounter planning with creature entry IDs and interactive placement.
- Improved World Boss preview layout, aligned spell search, and viewer-first creature reference details.
- Realm-scoped ownership, compatibility and maintenance safeguards for custom AI and loot. Upgrade from 3.0.0 and repair from 3.1.0.

See [release notes](RELEASE-3.1.0.md) for requirements, migration and verification details.

## 3.0.0 — Community Edition

Initial stable release prepared from the tested RC12 Preview 6.9.1 baseline.

- Browser-based creation studios, custom-content publishing and realm validation.
- Interactive maps and optional 3D viewer using user-provided client data.
- Automated dependency validation and correction, including a private Node runtime when needed.
- Maintenance, backup, repair, recovery and rollback safeguards.
- Unified branding, compact gold banner, author attribution and direct server-IP completion link.

See [release notes](RELEASE-3.0.0.md) for details. Historical engineering previews are retained in docs/history/ for reference; their installation instructions are superseded by the current [installation guide](INSTALLATION.md).

