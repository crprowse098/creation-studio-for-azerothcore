#!/bin/sh
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
set -eu
umask 022
cd "$(dirname "$0")"
exec /usr/bin/python3 installer-server.py
