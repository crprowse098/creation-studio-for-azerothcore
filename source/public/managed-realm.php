<?php
// Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
// Display only: never use this label to select a database or change a binding.
function csManagedRealmLabel(): string {
    $raw = @file_get_contents(dirname(__DIR__).'/realm-binding.json');
    $b = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($b) || !isset($b['realm_id']) || !is_int($b['realm_id']) || $b['realm_id'] < 1) return 'Realm identity unavailable';
    $name = isset($b['name']) && is_string($b['name']) ? trim($b['name']) : '';
    return ($name !== '' ? $name.' — ' : '').'Realm '.$b['realm_id'];
}
