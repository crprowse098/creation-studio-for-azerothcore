# Security policy

## Supported versions

The current Community Edition release is the intended supported baseline. Older engineering previews are historical.

## Reporting vulnerabilities

Please report suspected vulnerabilities privately to the maintainer through GitHub private vulnerability reporting if enabled, rather than posting exploit details or secrets in a public issue. If private reporting is unavailable, request a private contact channel without disclosing the vulnerability publicly.

Include the affected version, profile, reproducible steps using a test realm, impact and relevant redacted logs.

## Deployment notes

- The installer is restricted to server loopback and reached over SSH.
- Use local-only access or a narrowly scoped trusted client network. For remote access, configure HTTPS and appropriate authentication/access control separately.
- Do not expose the installer, database or internal viewer endpoint to the public internet.
- Back up databases before world publishing or maintenance. Keep the game client untouched.
- Never share session tokens, passwords, private keys or unredacted configuration and database dumps.
