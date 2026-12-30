#!/bin/sh
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
set -eu
if [ "$(id -u)" -ne 0 ]; then
    printf '%s\n' 'Creation Studio installer requires root privileges. Run sudo ./install.sh or sign in as root and run ./install.sh.' >&2
    exit 1
fi
umask 022
cd "$(dirname "$0")"
exec /usr/bin/python3 installer-server.py
