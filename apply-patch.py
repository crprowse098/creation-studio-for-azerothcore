#!/usr/bin/env python3
# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Apply the bundled release using the normal journaled maintenance engine."""
import os, sys, json
import publishing, maintenance, installation_identity as identity, detach, lifecycle
from recovery import installation_lock

def main():
    if os.geteuid()!=0: raise ValueError('Run as root')
    with installation_lock():
        meta=identity.read_json(identity.DEST/'installation-identity.json')
        if not meta: raise ValueError('Registered installation identity missing or unreadable; inspect before reinstalling')
        if meta.get('version') == identity.VERSION: raise ValueError('Already on this release; use Repair in Maintenance Center')
        if meta.get('version') not in publishing.WRITE_VERSIONS - {identity.VERSION}: raise ValueError('Unsupported installed release: '+str(meta.get('version')))
        if detach.state() or lifecycle.status()['pending']: raise ValueError('Resolve pending lifecycle operation first')
        confirmation='UPGRADE '+meta['database']
        if input('Type '+confirmation+' to apply Creation Studio for AzerothCore — 3.3.2 Community Edition: ')!=confirmation: raise ValueError('Cancelled')
        print(json.dumps(maintenance.maintain({'operation':'UPGRADE','confirmation':confirmation}),indent=2))
if __name__=='__main__':
    try: main()
    except Exception as exc: sys.exit(str(exc))
