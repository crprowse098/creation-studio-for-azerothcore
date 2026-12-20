#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import os,sys
from recovery import installation_lock,resume
if os.geteuid()!=0: sys.exit('Run as root')
os.umask(0o022)
with installation_lock(): resume(lambda m: print(m,flush=True))
