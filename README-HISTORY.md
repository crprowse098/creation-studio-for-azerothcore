# RC12 Preview 6.9.1 — Current release

See [RC12-PREVIEW6.9.1.md](RC12-PREVIEW6.9.1.md). System Check table layout correction only; previous dependency and recovery logic is unchanged. Prior release notes below are historical.

# RC12 Preview 6.9 — Current release

See [RC12-PREVIEW6.9.md](RC12-PREVIEW6.9.md). Run `./install.sh` as root on Debian using the private SSH-forwarded URL. The new System Check can install missing dependencies and provision a signed private Node runtime without replacing system packages. Prior notes below are historical.

# RC12 Preview 6.8 — Current release

See [RC12-PREVIEW6.8.md](RC12-PREVIEW6.8.md) for the current dependency correction. Run `./install.sh` as root (Debian system Python). Missing Pillow is installed automatically after confirmation and before full artwork validation. Older release notes below are retained as historical documentation.

# Creation Studio Community Edition v3.0 RC10 — standalone test candidate
For disposable Debian 13 AMD64 VM only. Publishing remains disabled. Keep RC1 working snapshot and original clean baseline. Do not install over existing deployment.

Run `./install.sh` as root. On Mac: `ssh -N -L 8080:127.0.0.1:8080 -L 8088:127.0.0.1:80 USER@SERVER`. Open private URL printed by installer. Local MySQL root socket authentication (password field unused); separate Studio administrator password. Node.js 22+ and npm must be available for Maps/Complete; install a trusted Node 22+ package before running if Debian's version is older. No automatic third-party repository changes. apt and npm network access required. Existing paths refused. Existing Apache default site left enabled; Studio uses Apache port 80. No game service restart.

## MPQs
Supply your own WotLK client Data directory and exact locale directory spelling. At least 60 GiB free for new or partial extraction; 4 GiB minimum for completed matching extraction (actual terrain/build requirements may vary). Relative case compatibility links are created only when needed; original files are not renamed or deleted. Links are recorded in mpq-links.json. Distinct case-colliding files are refused; same-inode aliases are deduplicated. AppleDouble files ignored. Required base files and locale checked; selected chain opened and listfiles read before DB provisioning. This does not validate every compressed payload. No original client MPQ archives included.

## Recovery
After extraction begins, an interrupted install can be resumed as root with `python3 -u resume-install.py` from this directory. Do not run concurrently with the installer. The extractor checkpoints completed archives in /opt/wotlk-assets.mpq-checkpoint.json; it repeats only the unfinished archive. Source path, size, mtime and order must match; not a cryptographic integrity check. Do not edit output or sources between runs. Existing uncheckpointed assets are not adopted. Later partially completed map/build/service stages require manual diagnosis; the recovery script refuses to rerun them. If Apache alone failed after site enablement, recovery checks services and HTTP. Full transactional recovery, automatic rollback, maintenance, upgrade and uninstall are not implemented. Keep checkpoint and extracted assets together. A fresh application installation may reuse a matching existing extraction and checkpoint.

## Validation
RC1 application worked on test VM after manual recovery. RC2 Python compilation, PHP lint, MPQ link fixture and archive-chain fixture tested locally. TypeScript syntax transpilation checked; full npm dependency installation/build and actual MPQ extraction not tested here. Full clean VM acceptance test required. Upstream viewer license retained; distribution/license review outstanding.

## RC4 graphical recovery
Restart `./install.sh` and open the new private URL. A pending RC2/RC4 extraction state offers Resume Installation; no passwords are requested again. The existing extractor validates the archive fingerprint before continuing. A failed job can also offer recovery without restarting the server. CLI recovery uses the same backend. Later partial map/build stages still require manual diagnosis. Do not start RC4 while an RC2 extraction or recovery process is running. RC4 uses an advisory lock for its own graphical and CLI jobs; it cannot lock older RC2 processes.

## RC4 changes and limits
Fresh installation only; do not install over RC3. Defaults: /opt/creationstudio, acore_creationstudio, creationstudio MySQL account, /creationstudio/ on Apache port 80. Uses an Apache conf alias across virtual hosts; review existing aliases before installation. LAN access preselected in current wizard; network HTTP requires explicit acknowledgement (trusted test network only). For Mac local access use `ssh -N -L 8080:127.0.0.1:8080 -L 8088:127.0.0.1:80 USER@SERVER` (local port 80 may require privileges or be occupied). HTTPS/custom domains are manual, not provisioned. Live subprocess output and stage position are displayed; extraction counters depend on CLI progress output. Persistent root-only log: /var/log/creationstudio-install.log. Archive checkpoint recovery retained; later-stage recovery remains limited as in RC3. No safe pause, ETA, or full-stage checkpoint implementation yet. Publishing disabled. Test on clean VM only.

## RC5
LAN access is preselected in the wizard; enter your actual private CIDR (e.g. 192.168.0.0/24) and explicitly acknowledge HTTP, or choose Local only. Apache permits loopback plus that subnet, never unrestricted network access. Recovery retains the subnet; older network recovery states without a subnet require manual diagnosis. Direct viewer HTML remains denied. Gold progress bars, running activity pulse, formatted extraction counts and MiB/GiB, expandable auto-follow logs on fresh and recovery screens. The VM-only warning was replaced by a backup recommendation; this is still a test candidate, not a public release. HTTPS and full-stage recovery remain pending.

## RC5 artwork correction
Bundles all five dashboard and studio banners in source/public.

## RC6 consolidation
All five banner assets are cropped to remove white margins; the Reference Browser crest protrusion is retained with transparent padding around it. Artwork validation runs before deployment after dependencies are installed. RC5 LAN authorization and progress UI retained. Existing RC4/RC5 installations can use the separate banner patch without reinstalling. This is not an in-place upgrade package.

## RC10 password preflight
The wizard blocks Next and Install until the administrator password has at least 12 Unicode characters and at most 72 UTF-8 bytes. The API rejects invalid passwords before starting a job; correction does not require restarting the installer. Backend validation remains active.

## RC10 reuse and safeguards
Configuration is checked via /api/validate before Summary and again before the installation worker starts. Read-only checks include paths, required MPQs, disk, database/account conflicts, MySQL socket access, Node/npm, artwork, password, CIDR and HTTP acknowledgement. Full MPQ archive opening and ordered fingerprint validation still occur after dependency installation but before database creation.
Keep /opt/wotlk-client, /opt/wotlk-assets and /opt/wotlk-assets.mpq-checkpoint.json together. Completed matching checkpoints skip extraction writes; partial checkpoints resume. Unknown/uncheckpointed nonempty assets are refused, not overwritten. Missing client files must be supplied by the operator. Existing application/database/service conflicts are still refused.
Generated map images and overlays are cached in /opt/wotlk-assets/.creationstudio-map-cache. A matching cache is validated and copied into the new application instead of rendering maps again. Terrain files are still copied from the server, since the source can be under /root and Apache cannot read that directory. Mount data and viewer code are rebuilt. To seed a cache from a known working RC7 installation, run `python3 preserve-maps.py /opt/wotlk-client enUS` from the RC10 installer directory BEFORE deleting the RC7 application. This checks the generator scripts, checkpoint and image dimensions/readability; it assumes the installed images were generated from that extraction. Cache keys use archive metadata, locale and generator sources, not full asset hashes. Invalid caches are preserved and maps regenerated.

## RC10: AzerothCore geographical readiness
On Data Locations, optionally specify the active worldserver.conf. On Review configuration, the installer automatically reads creature and gameobject zone/area counts and the two calculation settings. Counts refresh every ten seconds while this page is open. Explicitly authorize and click Enable geographical calculations to back up and modify the configuration. Verify the path is the one used by your running server. Restart worldserver manually, wait for startup and monitor counts. Some missing locations may be normal. This is a nonblocking check; no world database writes or automatic server restart are performed by the installer. Missing or duplicate settings require manual correction. The dashboard and in-application warnings are not part of this candidate.

## RC10: NPC faction indicators
Integrates the live-tested faction patch: general player hostility or both faction bits are red; single-faction hostility is advisory text, not a red flag. Unknown faction data is gray even for quest-capable NPCs. The existing DBC importer supplies the masks. No world database changes. Race-mask compatibility warnings remain pending.

## RC11-A/B local realm discovery preview
Select a running realm on Data Locations. Local MySQL root socket only; remote discovery and remote installation are deferred. Realm mapping uses running worldserver executable, cwd, default configuration and registered realm ID/port; explicit command-line or AC_ environment overrides are not supported. Existing databases with the proposed Studio name block installation; this is not yet a full registry or maintenance implementation. One Studio per application host, fixed paths as in RC10. Auth monitoring assumes port 3724. Publishing remains disabled and world SQL access remains read-only. Test only on the snapshot VM. Existing RC10 map cache keys depend on MPQ inputs and map generators, not server terrain; selected realm terrain is copied separately. Do not use this build for production.

## RC11-A/B Revision 5
Displays the verified realm name and ID in the authenticated navigation and System Overview. Name/address are captured from server-side discovery at installation, not browser input; labels are escaped and do not affect routing. Names are installation-time snapshots; rename synchronization is deferred. R4 monitoring retained. Fresh installer only; existing installation maintenance remains deferred.

### RC11 R6 detection preview
Launch from a separate extracted directory while R5 is installed. The welcome screen inventories local realm candidates and blocks fresh installation when existing components are found. Legacy installations are not adopted or modified. Fresh R6 installations write a UUID and metadata to the Studio database and application directory. Registered means matching metadata, not a full health check. Database-only detection does not establish remote ownership. No upgrade, repair, reinstall or uninstall actions are implemented. Existing extraction recovery remains separate.

### RC11 R7 adoption preview
Keep the existing R5 application installed. Launch the installer separately and type ADOPT followed by the exact Studio database name. Adoption backs up the Studio database and configuration under /root, then registers matching identity records. An interrupted adoption can be retried with the same confirmation; preserve adoption-pending.json. The application version is not upgraded. Profile is inferred from installed components; original installation date is unknown. Local socket deployments only. No publishing, repair or remote migration enabled. Fresh install duplicate identity call from R6 removed.

### RC11 R8 limited local maintenance
Registered R5–R7 installations can upgrade bundled public application files; R8 can repair those files. Existing viewer bundles, map data, configuration, database schema and game databases are not replaced. Backups under /root include SQL, configuration and public tree. Pending maintenance can be rolled back via the installer; rollback restores public files and identity, not the SQL dump. Live testing and power-loss testing remain required. Take a VM snapshot first. No remote support or full service/viewer repair. Existing customizations to bundled public files are replaced (backup retained).

### RC11 R8.2 completed-maintenance rollback
Select a restore point in the maintenance screen and type ROLLBACK followed by the bound Studio database name. Legacy backups are checked for ownership, matching identity, realm binding, required files and publishing guard; activation additionally compares CREATE TABLE definitions from the backup and a fresh dump and lints PHP. Only bundled public files are restored; current viewer bundles, configuration and SQL content remain untouched. Backup timestamps are directory modification times, not verified operation timestamps. Legacy backups have no cryptographic integrity manifest. No schema migrations are supported. Live rollback testing is required.

### RC11 R9 preview 1 — reversible detach
UNINSTALL archives the active application tree by same-filesystem rename, disables the Studio Apache alias and Studio services, and saves a private SQL dump. REINSTALL reattaches that exact tree and enables services. No SQL restore, database/account deletion, cross-realm switching, or clean reinstall is implemented in this preview. Service definitions and viewer resources remain. Interrupted detach/reattach can be retried with REINSTALL; live testing required. Do not manually delete the journal or parked tree.
