#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Read-only discovery and isolated staging. No production writes."""
import argparse,json,os,re,shutil,subprocess,sys,tarfile
from pathlib import Path
BASE=Path(__file__).resolve().parent

def detect():
 roots=[Path('/opt/azerothcore'),Path('/opt/azerothcore-wotlk'),Path('/root/azerothcore-wotlk'),Path.home()/'azerothcore-wotlk']
 return list(dict.fromkeys(str(p) for p in roots if (p/'env/dist/etc/worldserver.conf').is_file()))
