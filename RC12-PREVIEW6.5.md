# RC12 Preview 6.5

Full installer and patch. Existing registered Preview 6.4 installations are accepted with unchanged publishing grants. No world schema migration. Item editor uses actual SHOW COLUMNS results, removes StatsCount, and filters legacy pending StatsCount on publish without discarding supported changes. Other unsupported pending fields require reopening and saving. Live revision conflict checks remain enabled.

Item fields have descriptive dropdowns; uncommon existing numeric values are preserved. Item Browser searches name, entry or display ID and can select an appearance or clone a source. Preview images are decoded in memory from existing extracted ItemDisplayInfo.dbc and BLP icons using Python Pillow. If assets are absent, unreadable or unsupported, preview is unavailable. Display ID validation checks existing world item records, not a guaranteed client icon. Existing quest item picker remains available. Original game client files are never modified by this feature. No client patch is generated.

Upgrade: extract archive, run python3 apply-patch.py as root, confirm UPGRADE followed by registered Studio database. Fresh install: ./install.sh. Stop worldserver and back up before publishing world changes as before.

Live MySQL and real client asset preview testing are not performed in the build environment.
