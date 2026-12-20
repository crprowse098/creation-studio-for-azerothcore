# Contributing

Use a dedicated test VM and disposable test realm; never test publishing or recovery by modifying a production world database. Back up your database and configuration before testing changes.

## Workflow
- Keep `main` for reviewed, stable code. Create a feature branch for each proposed change.
- Keep the existing installer/source layout and license notices intact.
- Describe changes, verification, compatibility effects and limitations in a pull request.
- Do not commit private client files, extracted assets, server configuration, backups, credentials or installation state.

## Local checks

Run from the repository root on Debian with Python 3, Pillow and PHP CLI installed:

```sh
python3 -m unittest discover -v
find source/public -name '*.php' -type f -exec php -l '{}' \;
```

Root-dependent tests require a disposable VM. Some checks skip when their prerequisites are missing. Do not run tests as root on a production server. See current installation and release notes for the integration workflow.

## Packaging

On a maintainer workstation with Git, after reviewing and committing a release, generate the archive with its required top-level directory:

```sh
git archive --format=tar.gz --prefix=creation-studio-installer/ -o creation-studio-for-azerothcore-3.2.0-community-edition.tar.gz v3.2.0
sha256sum creation-studio-for-azerothcore-3.2.0-community-edition.tar.gz > SHA256SUMS.txt
```

Use the intended tested tag. Check archive paths, executable bits, licenses, client-asset exclusions and installer behavior before publishing. GitHub's automatically generated source archives have different top-level directory names from the installer package.

