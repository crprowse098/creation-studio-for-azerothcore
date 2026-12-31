# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
"""Explicit release compatibility; unknown releases are not accepted."""
VERSION = '3.8.0'
NPC_SERVICE_VERSIONS = frozenset((VERSION,'3.7.0'))
LOCAL_SCENE_MAP_VERSIONS = frozenset((VERSION, "3.7.0", "3.6.1", "3.6.0", "3.5.0", "3.4.0", "3.3.2", "3.3.1", "3.3.0", "3.3.0-preview4.3"))
MOUNTED_SCENE_VERSIONS = frozenset((*LOCAL_SCENE_MAP_VERSIONS, "3.3.0-preview4.2"))
OBJECT_VERSIONS = frozenset((*MOUNTED_SCENE_VERSIONS, "3.3.0-preview4.1", "3.3.0-preview4"))
SCENE_VERSIONS = frozenset((*OBJECT_VERSIONS, "3.3.0-preview3", "3.3.0-preview2", "3.3.0-preview1"))
DISCOVERY_VERSIONS = frozenset((*SCENE_VERSIONS, '3.2.0', '3.2.0-preview1'))
AI_VERSIONS = frozenset((*DISCOVERY_VERSIONS, '3.1.0',))
WRITE_VERSIONS = frozenset((*DISCOVERY_VERSIONS, '3.1.0', '3.0.0', '3.0.0-rc12-preview6.9.1', '3.0.0-rc12-preview6.9', '3.0.0-rc12-preview6.8', '3.0.0-rc12-preview6.7', '3.0.0-rc12-preview6.6', '3.0.0-rc12-preview6.5', '3.0.0-rc12-preview6.4', '3.0.0-rc12-preview6.3', '3.0.0-rc12-preview6.2', '3.0.0-rc12-preview6.1', '3.0.0-rc12-preview6', '3.0.0-rc12-preview5.11', '3.0.0-rc12-preview5.10', '3.0.0-rc12-preview5.9', '3.0.0-rc12-preview5.8', '3.0.0-rc12-preview5.7', '3.0.0-rc12-preview5.6', '3.0.0-rc12-preview5', '3.0.0-rc12-preview5.5', '3.0.0-rc12-preview5.4', '3.0.0-rc12-preview5.3', '3.0.0-rc12-preview5.2', '3.0.0-rc12-preview5.1', '3.0.0-rc12-preview4.4', '3.0.0-rc12-preview4.3', '3.0.0-rc12-preview4.2', '3.0.0-rc12-preview4.1', '3.0.0-rc12-preview4', '3.0.0-rc12-preview3', '3.0.0-rc12-preview2.1', '3.0.0-rc12-preview2', '3.0.0-rc12-preview1'))
LOOT_VERSIONS = frozenset((*DISCOVERY_VERSIONS, '3.1.0', '3.0.0', '3.0.0-rc12-preview6.9.1', '3.0.0-rc12-preview6.9', '3.0.0-rc12-preview6.8', '3.0.0-rc12-preview6.7', '3.0.0-rc12-preview6.6', '3.0.0-rc12-preview6.5', '3.0.0-rc12-preview6.4', '3.0.0-rc12-preview6.3', '3.0.0-rc12-preview6.2', '3.0.0-rc12-preview6.1', '3.0.0-rc12-preview6', '3.0.0-rc12-preview5.11', '3.0.0-rc12-preview5.10', '3.0.0-rc12-preview5.9', '3.0.0-rc12-preview5.8', '3.0.0-rc12-preview5.7', '3.0.0-rc12-preview5.6', '3.0.0-rc12-preview5', '3.0.0-rc12-preview5.5', '3.0.0-rc12-preview5.4', '3.0.0-rc12-preview5.3', '3.0.0-rc12-preview5.2', '3.0.0-rc12-preview5.1'))
SUPPORTED_VERSIONS = WRITE_VERSIONS | frozenset(('3.0.0-rc11-r9-preview4', '3.0.0-rc11-r9-preview3.1', '3.0.0-rc11-r9-preview3', '3.0.0-rc11-r9-preview2', '3.0.0-rc11-r9', '3.0.0-rc11-r8.2', '3.0.0-rc11-r8.1', '3.0.0-rc11-r8', '3.0.0-rc11-r7', '3.0.0-rc11-r6', '3.0.0-rc11-r5'))

ITEM_VERSIONS = frozenset((*DISCOVERY_VERSIONS, '3.1.0', '3.0.0', '3.0.0-rc12-preview6.9.1', '3.0.0-rc12-preview6.9', '3.0.0-rc12-preview6.8', '3.0.0-rc12-preview6.7', '3.0.0-rc12-preview6.6', '3.0.0-rc12-preview6.5', '3.0.0-rc12-preview6.4', '3.0.0-rc12-preview6.3', '3.0.0-rc12-preview6.2', '3.0.0-rc12-preview6.1', '3.0.0-rc12-preview5.11'))

POI_VERSIONS = frozenset((VERSION, "3.7.0", "3.6.1", "3.6.0"))
