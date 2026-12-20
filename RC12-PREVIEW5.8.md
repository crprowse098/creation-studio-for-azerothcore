# RC12 Preview 5.8

Full installer and journaled upgrade patch based on Preview 5.7. Centralized explicit release compatibility in release.py; Preview 5.6 and 5.7 identities and loot grants are accepted. Exact realm-scoped grant validation remains enforced, with missing/unexpected diagnostics. InnoDB validation covers loot-enabled historical releases. Both existing realm mappings remain supported. Existing UI and recovery features retained.

Upgrade: run `python3 apply-patch.py` as root and confirm the registered database. Fresh installation: `./install.sh`.

Validation: 79 local unit tests, Python compilation, PHP syntax and shell syntax checks. No live MySQL/AzerothCore installation or upgrade performed in the build environment.
