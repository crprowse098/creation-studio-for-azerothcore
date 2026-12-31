# Creation Studio for AzerothCore
## Debian 13 installation guide — 3.8.0 Community Edition

Read [3.8.0 release notes](RELEASE-3.8.0.md), [3.7.0 release notes](RELEASE-3.7.0.md), [3.6.1 preview notes](RELEASE-3.6.1-PREVIEW.md) and [3.6.0 release notes](RELEASE-3.6.0.md) before installing or upgrading, including collection and map-marker requirements, scope of grants, asset-index behavior, and recovery limitations.

See [3.5.0 release notes](RELEASE-3.5.0.md) for package sharing, public spawns, patrols and compatibility limits.

For the complete 3.3.0 feature list, local maps, mounted scenes, and safe upgrade instructions, see [3.3.0 release notes](RELEASE-3.3.0.md). See [3.3.1 release notes](RELEASE-3.3.1.md) for the compact timeline editor. See [3.4.0 release notes](RELEASE-3.4.0.md) for the four-tab Scene & Placement workspace, visual actor placement, the 48-step timeline and the Studio audit capacity fix. In Maintenance Center, choose Upgrade installation from an older version or Repair installation if already running 3.8.0; do not uninstall or reset the realm. The installer runs database-free PHP mounted-scene, scene-deletion, dashboard and item-creator checks and lints staged PHP before deployment. The database-free 48-step compiler and scene actor reservation tests are also required. Published scenes can reserve new eligible actors using the placement dropdown and attach them to the original phase during publication. After the existing Studio database backup succeeds, upgrade or repair expands audit.message from TEXT to MEDIUMTEXT when needed. An already expanded column is retained. This is a one-way capacity increase: application rollback does not shrink the column. Older editors are not restored over longer saved timelines. Existing Complete installations receive the verified precompiled viewer; no client re-extraction is needed. Scene placement, native map markers and collection fields require a Maps or Complete profile. Standalone Game Object Studio authoring and publication are deferred. Existing preview drafts, world rows and ownership records remain preserved; do not use an older application rollback over them.

For an existing 3.7.0, 3.6.1, 3.6.0 or 3.5.0 installation, choose **Upgrade installation**; use **Repair installation** only on 3.8.0. There are no new grants from 3.7.0 to 3.8.0. Upgrades from earlier supported versions retain the existing realm-scoped NPC service and quest POI privilege checks. Trainer curricula are read-only. If a realm administrator temporarily granted UPDATE on the world database's creature_template_addon table during patrol testing, remove only that temporary grant before maintenance; see the release notes. Installers validate the actual realm identity and grants, and the worldserver must be stopped before publishing movement or importing packages. Back up both databases first.

Historical development walkthroughs: [mounted scenes](RELEASE-3.3.0-PREVIEW4.2.md), [local scene maps](RELEASE-3.3.0-PREVIEW4.3.md), [humanoid rendering](RELEASE-3.3.0-PREVIEW4.1.md), and [published quest revisions](RELEASE-3.3.0-PREVIEW3.md).

Created and maintained by Christopher R. Prowse.

This guide walks through a fresh AzerothCore installation with the optional Playerbots module, followed by Creation Studio 3.8.0. If you already have a working AzerothCore server, skip to **Part 2**, after verifying the prerequisites.

Creation Studio is an independent community project, not an official AzerothCore release. Playerbots is optional for Creation Studio. No modifications to the game client are required.

> **Before starting:** Use a fresh Debian 13 (trixie) x86-64 server or VM. Back up any existing databases, configuration files and VM before making changes. Do not run the fresh-server SQL or overwrite configuration files on an existing realm.

## System planning

| Component | Suggested starting configuration |
| --- | --- |
| Operating system | Debian 13, 64-bit |
| Processor | 6+ vCPUs |
| Memory | 16 GiB RAM (more for large bot populations) |
| Storage | 150 GiB starting disk; 200–220 GiB recommended for a full setup |
| Database | MySQL Community Server 8.4 LTS, local TCP port 3306, root Unix socket access |
| Client | Your own unmodified WotLK 3.3.5a (build 12340) client for map/viewer profiles |
| Network | SSH, working DNS and outbound package/download access |

These are planning recommendations, not a guarantee that every Playerbots workload or client archive will fit. Creation Studio enforces its own available-space check on `/opt`, after the core and client have been installed. Check free space, not merely total virtual disk capacity.

Use an administrative SSH account with sudo access. Commands marked **server** are run over SSH on Debian. Commands marked **workstation** are run in macOS/Linux Terminal or Windows PowerShell. Replace example passwords and server addresses with your own values.

---

# Part 1 — Install AzerothCore with Playerbots

## 1. Update Debian and install build dependencies

On the server:

```bash
sudo apt update
sudo apt upgrade -y
sudo apt install -y git curl ca-certificates unzip sudo python3 \
  cmake make gcc g++ clang libssl-dev libbz2-dev libreadline-dev \
  libncurses-dev libboost-all-dev tmux pkg-config
```

Reboot if required by the updates, then reconnect. Use the official Debian repositories for your installed release; do not mix Debian releases to resolve dependency errors.

## 2. Download the Playerbots-compatible core and module

For security, build and run the game services as a normal Linux user, not root. The following example uses a dedicated account named `azeroth`. If you already have a suitable unprivileged account, use that instead.

```bash
sudo adduser --disabled-password --gecos "" azeroth
sudo -iu azeroth
cd ~
git clone --branch Playerbot --single-branch https://github.com/mod-playerbots/azerothcore-wotlk.git
cd azerothcore-wotlk/modules
git clone --branch master --single-branch https://github.com/mod-playerbots/mod-playerbots.git
cd ..
```

The Playerbots repositories are now published under the `mod-playerbots` organization. This replaces the older `liyunfan1223` repository addresses. For a reproducible build, record the exact revisions:

```bash
git rev-parse HEAD
git -C modules/mod-playerbots rev-parse HEAD
```

See the [Playerbots installation guide](https://github.com/mod-playerbots/mod-playerbots/wiki/Installation-Guide) for the matching core and module requirements. Playerbots lists Ubuntu, Windows and macOS as supported platforms; Debian may work but has more limited upstream support. Check current compiler requirements before building because upstream branches change over time.

## 3. Install AzerothCore dependencies, including MySQL

AzerothCore's dependency installer installs the required packages, including MySQL on the fresh Debian setup used for this guide. There is no separate MySQL installation step needed in the normal workflow.

From your administrative SSH session (not the unprivileged game-server shell), run:

```bash
cd /home/azeroth/azerothcore-wotlk
sudo ./acore.sh install-deps
```

Follow the prompts and wait for completion. If offered a MySQL server series, prefer MySQL 8.4 LTS. If prompted for the MySQL root password on a fresh installation, select Unix socket authentication (the MySQL APT installer supports this when the root password is left blank).

Verify that MySQL was installed, is running and accepts local root socket authentication:

```bash
mysql --version
sudo systemctl enable --now mysql
sudo systemctl is-active mysql
sudo mysql --protocol=SOCKET -u root -NBe 'SELECT VERSION(), CURRENT_USER();'
```

Creation Studio needs the final command to work without a password prompt. This authenticates the Linux root user through the local Unix socket; it does not enable remote MySQL root access.

If a newer core revision or different package repository changes the dependency installer's behavior, check its output. If MySQL is not installed, follow the [official MySQL APT installation guide](https://dev.mysql.com/doc/mysql-apt-repo-quick-guide/en/) and use a compatible MySQL version. Do not substitute MariaDB or install a second database server over a running installation. If root socket authentication fails, consult [MySQL socket authentication](https://dev.mysql.com/doc/refman/8.4/en/socket-pluggable-authentication.html) and correct it before proceeding. Do not change root authentication blindly on an existing server.

## 4. Optional: use HeidiSQL from your workstation

You do **not** need to expose MySQL to your LAN or the internet. Keep its listener on loopback (`127.0.0.1`) and use HeidiSQL's SSH tunnel capability, or create this tunnel from your workstation:

```bash
ssh -N -L 13306:127.0.0.1:3306 YOUR_SSH_USER@SERVER_IP
```

Connect HeidiSQL to `127.0.0.1`, port `13306`, with a dedicated MySQL account authorized for the databases you administer. Keep the SSH window open. Do not use MySQL root over TCP or expose ports 3306/33060 publicly. Database credentials and operating-system SSH credentials are separate.

## 5. Compile AzerothCore

From the unprivileged `azeroth` session:

```bash
cd ~/azerothcore-wotlk
./acore.sh compiler all
```

Wait for successful completion. If the build fails, investigate the first compiler or dependency error rather than continuing. On lower-memory systems, reduce build parallelism using the core's build configuration.

The expected output is in `env/dist/`. Verify:

```bash
ls -lh env/dist/bin/authserver env/dist/bin/worldserver
```

## 6. Create the AzerothCore MySQL service account

In the administrative session, use the local MySQL root socket:

```bash
sudo mysql --protocol=SOCKET -u root
```

Do not manually create or import the game databases. The authserver and worldserver initialize missing databases automatically during their first startup. Only the MySQL service accounts and their permissions need to be prepared here.

In the MySQL prompt, execute the following for a **new, empty server only**. Replace `REPLACE_WITH_A_STRONG_PASSWORD` with the same unique password in both CREATE USER statements. Use a password without semicolons or quotes to avoid interfering with the core's connection-string format. Do not use the default `acore` password.

```sql
CREATE USER 'acore'@'localhost' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';
CREATE USER 'acore'@'127.0.0.1' IDENTIFIED BY 'REPLACE_WITH_A_STRONG_PASSWORD';

GRANT ALL PRIVILEGES ON acore_auth.* TO 'acore'@'localhost', 'acore'@'127.0.0.1';
GRANT ALL PRIVILEGES ON acore_world.* TO 'acore'@'localhost', 'acore'@'127.0.0.1';
GRANT ALL PRIVILEGES ON acore_characters.* TO 'acore'@'localhost', 'acore'@'127.0.0.1';
GRANT ALL PRIVILEGES ON acore_playerbots.* TO 'acore'@'localhost', 'acore'@'127.0.0.1';
EXIT;
```

If the accounts already exist, stop and review their configuration instead of dropping them. These database-level privileges can be granted before the databases exist, and include the CREATE permission needed by the automatic database updater. They allow the core to initialize and update its game databases without global administrative grants or GRANT OPTION. Creation Studio will create its own separate, realm-scoped database and database account later.

Test from the game-server account:

```bash
mysql -h 127.0.0.1 -P 3306 -u acore -p -e 'SELECT CURRENT_USER();'
```

## 7. Automatically download and set up server-side client data

From the unprivileged game-server session:

```bash
cd ~/azerothcore-wotlk
./acore.sh client-data
```

This command downloads and sets up the required server-side runtime files, including DBCs, maps, vmaps and mmaps, in the core’s configured data location. No separate manual download, extraction or copying of these server-side files is required in the normal workflow. Wait until it finishes successfully. Playerbots recommends English (enUS) server DBCs. This extracted server data is **not** the complete WotLK game client required by Creation Studio's map and 3D features.

## 8. Configure the game server

From the game-server account, create active configuration files from the supplied templates:

```bash
cd ~/azerothcore-wotlk
cp -n env/dist/etc/authserver.conf.dist env/dist/etc/authserver.conf
cp -n env/dist/etc/worldserver.conf.dist env/dist/etc/worldserver.conf
cp -n env/dist/etc/modules/playerbots.conf.dist env/dist/etc/modules/playerbots.conf
chmod 600 env/dist/etc/authserver.conf env/dist/etc/worldserver.conf \
  env/dist/etc/modules/playerbots.conf
```

If a module template is missing, verify that Playerbots was compiled and installed successfully; use the actual runtime config path. Do not edit only the source-tree templates.

Open the active configs and update the connection strings using the password chosen in step 6:

```bash
nano env/dist/etc/authserver.conf
```

```ini
LoginDatabaseInfo = "127.0.0.1;3306;acore;REPLACE_WITH_A_STRONG_PASSWORD;acore_auth"
```

```bash
nano env/dist/etc/worldserver.conf
```

```ini
LoginDatabaseInfo = "127.0.0.1;3306;acore;REPLACE_WITH_A_STRONG_PASSWORD;acore_auth"
WorldDatabaseInfo = "127.0.0.1;3306;acore;REPLACE_WITH_A_STRONG_PASSWORD;acore_world"
CharacterDatabaseInfo = "127.0.0.1;3306;acore;REPLACE_WITH_A_STRONG_PASSWORD;acore_characters"
```

Use the existing settings (replace the values; do not append duplicates). Leave the default realm ID and world port for a single realm unless you have a reason to change them. Keep `DataDir` consistent with the runtime data location.

```bash
nano env/dist/etc/modules/playerbots.conf
```

```ini
PlayerbotsDatabaseInfo = "127.0.0.1;3306;acore;REPLACE_WITH_A_STRONG_PASSWORD;acore_playerbots"
```

Review the Playerbots settings and choose a modest bot population appropriate to the server. Save each file in nano with Ctrl+O, Enter, Ctrl+X.

## 9. Start the servers and let AzerothCore create the databases automatically

The first launch of the authserver and worldserver creates and populates the configured databases if they are missing. You do not need to create the databases manually or import the base SQL files yourself in the normal fresh-install workflow.

Keep the default automatic database updater settings enabled. Use two tmux sessions so the servers remain running when SSH disconnects.

### Start the authentication server

From the unprivileged game-server account:

```bash
cd ~/azerothcore-wotlk
tmux new -s ac-auth
```

Inside the new tmux session:

```bash
./acore.sh run-authserver
```

On the first startup, the server may ask whether to create a missing database. Confirm the prompt (press Enter if Yes is the default). Wait until the authentication database is initialized and authserver starts successfully.

Detach from tmux with **Ctrl+B, then D**. Do not stop the process with Ctrl+Z or repeatedly interrupt database imports.

### Start the worldserver

From the game-server account:

```bash
cd ~/azerothcore-wotlk
tmux new -s ac-world
```

Inside the new tmux session:

```bash
./acore.sh run-worldserver
```

Confirm prompts to create the missing world, character and Playerbots databases as applicable. The first startup may take considerable time because it imports the base data and applies updates automatically. Wait until the world has completely loaded.

If your chosen Playerbots revision does not initialize its database automatically, or any database setup fails, consult the matching module's installation guide before continuing. Do not import SQL indiscriminately over a live realm.

Detach using Ctrl+B, then D. To revisit the consoles:

```bash
tmux attach -t ac-auth
# or
tmux attach -t ac-world
```

### Verify automatic database creation

From the administrator session:

```bash
sudo mysql --protocol=SOCKET -u root -e 'SHOW DATABASES;'
```

For a normal default Playerbots setup, the list should now include:

- `acore_auth`
- `acore_world`
- `acore_characters`
- `acore_playerbots`

If initialization fails, check the server console, the configured MySQL account/password and database permissions. Stop servers using their documented graceful shutdown procedure when needed. A launcher that automatically restarts worldserver must also be stopped when performing maintenance.

## 10. Configure the realm and verify AzerothCore

From the administrator session:

```bash
hostname -I
sudo mysql --protocol=SOCKET -u root -e \
  'SELECT id,name,address,port,gamebuild FROM acore_auth.realmlist;'
sudo ss -lntp | grep -E ':(3724|8085|3306)\b'
```

A typical single realm has ID 1, auth port 3724, world port 8085 and game build 12340. In MySQL, update the correct realm's name and address if required. The example below uses a sample private server address; replace it with your own:

```bash
sudo mysql --protocol=SOCKET -u root
```

```sql
UPDATE acore_auth.realmlist
SET name = 'My AzerothCore Realm', address = '192.168.1.50'
WHERE id = 1;
EXIT;
```

Review `localAddress` and `localSubnetMask` in the realm table if the core uses them for your network. Restart the relevant servers gracefully if needed for the realm change. Allow game ports only from intended clients in your firewall. Do not forward MySQL or management ports to the internet.

Test a normal in-game login using your own compatible client and a game account created through the worldserver console (see [AzerothCore final server steps](https://www.azerothcore.org/wiki/final-server-steps)). Confirm the world and Playerbots are healthy. Keep a working worldserver running for Creation Studio realm detection.

---

# Part 2 — Install Creation Studio for AzerothCore 3.0

## 11. Verify pre-installation requirements

Creation Studio must be installed on the same host as the selected AzerothCore realm and its local MySQL server. It currently binds to one verified realm per application host.

From the administrator session:

```bash
sudo mysql --protocol=SOCKET -u root -NBe 'SELECT VERSION();'
df -h /opt
free -h
sudo pgrep -a -x worldserver
sudo ss -lntp | grep -E ':(3724|8085|8080|8090|80)\b'
```

New installations use Complete; upgrades preserve an existing profile. Complete installation has the following free-space requirements on the filesystem containing `/opt`:

| Profile / asset condition | Minimum available |
| --- | ---: |
| Complete, fresh/partial asset extraction | 60 GiB |
| Complete, matching completed asset extraction already available | 4 GiB |

Reserve additional headroom for database growth, bot data, logs and backups. If insufficient, extend the filesystem or free space before starting. Increasing a VM's virtual disk alone does not expand its filesystem.

The installer can check and correct supported dependencies (Apache, PHP with PDO MySQL/cURL, Pillow, build tools, and Node.js/npm/npx when needed). It can provision a verified private Node runtime; do not install an incompatible system npm package simply to satisfy the check. Python 3, sudo access, MySQL (installed by AzerothCore’s dependency helper) and the working core should already be available.

## 12. Obtain and copy the WotLK client MPQ files

Obtain your own complete, compatible **World of Warcraft: Wrath of the Lich King 3.3.5a (build 12340)** client before running Creation Studio's Complete installer. Creation Studio does not download or distribute the game client or its MPQ archives. The earlier `./acore.sh client-data` command only prepares server-side data; it does not supply these original client archives.

### Required directory layout

English (US) is used in this example. Copy all original MPQ archives from the client's `Data` directory into `/opt/wotlk-client/Data/`. Copy all original locale MPQs from the client's `Data/enUS` subdirectory into `/opt/wotlk-client/Data/enUS/`. Keep the base and locale archives separate.

| Original client location | Debian server destination |
| --- | --- |
| `Data/*.MPQ` | `/opt/wotlk-client/Data/` |
| `Data/enUS/*.MPQ` | `/opt/wotlk-client/Data/enUS/` |

The following is an example, not an exhaustive list. Copy all original archives, including the patch archives present in your client.

```text
/opt/wotlk-client/
└── Data/
    ├── common.MPQ
    ├── common-2.MPQ
    ├── expansion.MPQ
    ├── lichking.MPQ
    ├── patch.MPQ
    ├── patch-2.MPQ
    ├── patch-3.MPQ
    └── enUS/
        ├── locale-enUS.MPQ
        ├── expansion-locale-enUS.MPQ
        ├── lichking-locale-enUS.MPQ
        ├── patch-enUS.MPQ
        └── ... remaining locale archives ...
```

### Create the directory and transfer your files

From your **normal administrative SSH account** on the Debian server (not a root shell), prepare a temporary upload directory. Use the same SSH account for the file transfer. Root SSH login is not required.

For a fresh staging directory:

```bash
sudo mkdir -p /opt/wotlk-client
sudo install -d -o "$(id -un)" -g "$(id -gn)" -m 0750 \
  /opt/wotlk-client-upload
sudo install -d -o "$(id -un)" -g "$(id -gn)" -m 0750 \
  /opt/wotlk-client-upload/Data
sudo install -d -o "$(id -un)" -g "$(id -gn)" -m 0750 \
  /opt/wotlk-client-upload/Data/enUS
```

All three staging directories must be owned by your SSH account, not just the enUS directory. Verify the permissions before transferring:

```bash
ls -ld /opt/wotlk-client-upload \
  /opt/wotlk-client-upload/Data \
  /opt/wotlk-client-upload/Data/enUS
test -w /opt/wotlk-client-upload && \
  test -w /opt/wotlk-client-upload/Data && \
  test -w /opt/wotlk-client-upload/Data/enUS && \
  echo "MPQ upload directories are writable"
```

If a staging directory already contains files, inspect it before reusing it. Do not change ownership of an existing installed client or extracted asset directory.

Using SFTP (WinSCP, FileZilla or another SFTP client), upload the original `Data` MPQs into `/opt/wotlk-client-upload/Data/` and the original `Data/enUS` MPQs into `/opt/wotlk-client-upload/Data/enUS/`.

Alternatively, from a macOS/Linux terminal or Windows PowerShell in the directory containing your original client Data folder, use SCP to copy the entire directory (including enUS):

```bash
scp -r Data YOUR_SSH_USER@SERVER_IP:/opt/wotlk-client-upload/
```

Replace the example username and server address with your actual SSH login and server IP. If you receive a permission denied error while uploading, recheck directory ownership and writability on the server. Do not make the directories world-writable.

Once the transfer is complete, check the staging folders on the server, then move the Data folder into its final location. For a fresh destination only:

```bash
ls -lh /opt/wotlk-client-upload/Data/
ls -lh /opt/wotlk-client-upload/Data/enUS/
sudo test ! -e /opt/wotlk-client/Data && \
  sudo test ! -L /opt/wotlk-client/Data && \
  sudo mv -T -- /opt/wotlk-client-upload/Data /opt/wotlk-client/Data
```

If the destination already exists, stop and inspect it rather than overwrite or merge an existing source. Moving the staging folder on the same filesystem avoids storing another complete copy on the server. Preserve your original client separately.

### Verify the final directory layout

```bash
sudo find /opt/wotlk-client/Data -maxdepth 1 -type f -iname '*.mpq' -printf '%f\n'
sudo find /opt/wotlk-client/Data/enUS -maxdepth 1 -type f -iname '*.mpq' -printf '%f\n'
sudo find /opt/wotlk-client/Data/enUS -maxdepth 1 -type f -iname 'locale-enus.mpq'
df -h /opt
```

Confirm the base archives and locale archives appear in their respective folders, with a locale-enUS MPQ in the second folder. Directory names are case-sensitive: use `Data` and `enUS` consistently in this English-US example. Do not create a nested `Data/Data` or `enUS/enUS` directory. If using another supported locale or a pre-existing differently capitalized locale folder, enter its exact spelling in the installer and preserve the matching original locale archives.

In the Creation Studio wizard, enter:

| Field | Value |
| --- | --- |
| Client root | `/opt/wotlk-client` |
| Client locale | `enUS` |
| Server DBC and terrain directories | Detected from the running AzerothCore realm |

Do not enter `/opt/wotlk-client/Data` as the client root. No game-client executable, MPQ contents or DBC files need to be modified.

## 13. Download and extract the installer

Download the 3.8.0 Community Edition archive and its SHA-256 file from the GitHub release page. Verify its SHA-256 checksum before extracting. Transfer the archive to your server, for example into your administrative SSH user's home directory.

On the server:

```bash
sudo mkdir -p /opt/creation-studio-3.8.0
sudo tar -xzf ~/creation-studio-for-azerothcore-3.8.0-community-edition.tar.gz \
  -C /opt/creation-studio-3.8.0
cd /opt/creation-studio-3.8.0/creation-studio-installer
sudo ./install.sh
```

This archive contains the `creation-studio-installer` directory at its top level. Use a separate, empty extraction directory, not the installed application directory (`/opt/creationstudio`). The installer must run with root privileges and uses Debian's system Python.

The terminal prints a private one-time-entry installer URL resembling:

```text
http://localhost:8080/start/<private-token>
```

Keep this terminal running. Do not share the token or expose the installer port. If the installer times out, launch it again and use the newly printed URL.

## 14. Open the installer from your workstation

Open a second terminal on **your workstation**, not the Debian SSH shell. Run the same command on macOS, Linux or Windows PowerShell (OpenSSH client installed):

```bash
ssh -N -L 8080:127.0.0.1:8080 -L 8088:127.0.0.1:80 YOUR_SSH_USER@SERVER_IP
```

Replace `YOUR_SSH_USER` and `SERVER_IP` (for example, `admin@192.168.1.50`). Root SSH login is not necessary. Leave the tunnel open while installing.

Paste the exact private URL printed by the installer into your browser. Use `localhost:8080` as printed, rather than substituting the server IP or changing the host to `127.0.0.1`. The installer intentionally listens on server loopback and checks the host and session.

If the browser connection resets, check for an older SSH tunnel occupying port 8080 and close that session before retrying. Do not change the installer to listen on all interfaces.

## 15. Complete the graphical installer

1. **Welcome** — review the installation information.
2. **System Check** — select **Install / Correct Dependencies** if available. Wait for the dependency checks to show Ready. Follow the installer if it asks you to resolve an unsupported system condition.
3. **Data Locations** — choose the verified running realm. Check the detected core directory, server DBC and terrain directories, client root and locale as appropriate. Keep the proposed realm-specific Studio database name.
4. **Configuration** — use local MySQL (127.0.0.1, port 3306, root through the Unix socket), and create a separate Studio administrator password (at least 12 characters, at most 72 UTF-8 bytes). Choose local-only web access or an explicitly authorized private LAN subnet.
5. **Summary** — verify the settings, selected realm, asset plan and available free space. If offered location-readiness correction, review and authorize enabling the geographical calculations in the selected worldserver configuration. The installer creates a configuration backup. Manually restart the correct worldserver gracefully, wait for it to finish loading, and refresh the location counts. Incomplete counts can limit geographical searches.
6. **Installation** — start the installation and allow all steps to finish. Full asset extraction, terrain rendering and viewer builds can take considerable time. Keep the server running; do not interrupt extraction or delete checkpoint files.
7. **Complete** — use the access URL appropriate to your selected web mode.

For LAN mode, enter the CIDR of the **clients that will access the application**, not necessarily the subnet the server belongs to. For instance, if your workstation is 172.20.10.19 on a /23 network, its network is `172.20.10.0/23`, even if the server is on a different routed private subnet. Permit only intended clients; plain HTTP is not appropriate for public internet access.

## 16. Access Creation Studio

If you selected LAN mode, the completion screen displays the detected server address when available. Open, for example:

```text
http://192.168.1.50/creationstudio/
```

If you selected local-only mode, retain the SSH tunnel and open:

```text
http://localhost:8088/creationstudio/
```

Log in using the separate Studio administrator password set during installation. Use HTTPS with appropriate access controls if configuring remote access later; the installer does not provision public HTTPS/custom-domain hosting.

## 17. Post-installation checks

- Confirm the application opens and reports **3.6.1 Community Edition**.
- Confirm the registered realm, monitoring status and database connection.
- Open the Quest, Creature/Item and World Boss studios.
- For Complete, verify 3D model rendering; for map-enabled profiles, verify terrain maps and location selection.
- Verify creature abilities, loot and the Creature Spawn Explorer on a disposable test realm.
- Create a test draft before publishing. Follow the application's publishing safeguards: take a current backup of the selected realm's world database and stop its worldserver when required, including its automatic restarter. Restart normally after successful publishing and test in game.
- Back up the Studio database and configuration as well as the AzerothCore databases. Keep the shared assets and their checkpoint together for reuse.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| Unable to check recovery state / root access denied | Verify local MySQL root socket authentication with the command in step 3. |
| Installer shows connection reset | Keep the server process and SSH tunnel running; check for an old tunnel occupying local port 8080. Use the new private URL. |
| Missing client locale or terrain maps | Confirm exact `Data/<locale>` spelling and the running realm's actual DBC and *.map data. |
| Insufficient storage | Check `df -h /opt`; fresh map/complete extraction needs 60 GiB available. |
| Realm unverified | Start the selected worldserver with its default runtime configuration and check its realm ID, port and local database mapping. |
| Missing dependencies | Use the System Check correction routine; do not weaken system security or force conflicting packages. |
| Failed or interrupted install | Restart the installer and follow maintenance/recovery guidance. Keep extracted assets and their matching checkpoint; do not drop databases or delete files to bypass identity checks. |
| Application 403 Forbidden | Verify the selected web access mode and authorized client CIDR. For local-only mode, use the SSH-forwarded URL. |

To inspect the latest installation log on the server:

```bash
sudo tail -n 100 /var/log/creationstudio-install.log
```

Review logs for sensitive details before sharing them publicly. For upgrades and reinstallation, use the matching release's maintenance instructions, not this fresh-install procedure.

## References and support

- [AzerothCore Linux requirements](https://www.azerothcore.org/wiki/linux-requirements)
- [AzerothCore dashboard / acore.sh](https://www.azerothcore.org/wiki/ac-dashboard-core-installation)
- [AzerothCore database setup](https://www.azerothcore.org/wiki/database-installation)
- [Playerbots installation guide](https://github.com/mod-playerbots/mod-playerbots/wiki/Installation-Guide)
- [Playerbots module](https://github.com/mod-playerbots/mod-playerbots)
- [MySQL APT installation guide](https://dev.mysql.com/doc/mysql-apt-repo-quick-guide/en/)

Creation Studio for AzerothCore — 3.3 Community Edition — Preview 4. Original project contributions licensed under GPLv3 with the attribution notice included in the release. AzerothCore, Playerbots and third-party components retain their respective licenses.

