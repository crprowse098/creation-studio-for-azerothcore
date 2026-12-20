#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Explicitly seed map cache from a working RC7 installation before cleanup."""
import standalone as s
from pathlib import Path
from asset_reuse import save_map_cache,valid_map_cache
import sys
if len(sys.argv)!=3: sys.exit('Usage: python3 preserve-maps.py CLIENT_DIRECTORY LOCALE')
client=Path(sys.argv[1]).resolve(); locale=sys.argv[2]
if s.asset_state(client,locale)!='complete': sys.exit('Complete matching extraction required')
m=s.DEST/'map-engine'; source=s.BASE/'map-engine'
for name in ('build-maps.py','build-overlays.py','data/zones.json'):
 if (m/name).read_bytes()!=(source/name).read_bytes().replace(b'/opt/wotlk-assets/enUS',str(s.ASSETS/locale).encode()): sys.exit('Installed map generator differs: '+name)
key=s.map_key(source,locale); cache=s.ASSETS/'.creationstudio-map-cache'
save_map_cache(m,cache,key)
if not valid_map_cache(cache,key): sys.exit('Map cache validation failed; preserve current installation')
print('Validated map cache saved:',cache)
