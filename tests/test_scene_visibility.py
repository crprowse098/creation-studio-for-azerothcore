"""Advanced scene visibility, range and safe application rollback."""
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
import studio_schema as m

ROOT=Path(__file__).resolve().parents[1]
META=dict(auth='acore_auth',world='maelstrom_acore_world',characters='maelstrom_acore_characters',realm_id=2,database='maelstrom_acore_creationstudio')

class SceneVisibility(unittest.TestCase):
    def test_rollback_guard(self):
        with tempfile.TemporaryDirectory() as tmp:
            p=Path(tmp); (p/'quest-scene.php').write_text('<?php const CS_SCENE_ADVANCED_RANGE=50;')
            with patch.object(m.rd,'sql',return_value='1') as sql:
                with self.assertRaisesRegex(ValueError,'visibility-controlled'):
                    m.verify_rollback_scene_features(META,p)
                query=sql.call_args.args[0]
                self.assertIn('maelstrom_acore_creationstudio',query)
                self.assertIn('$._scene.expanded_scene',query)
                self.assertIn('$._pending_revision._scene.expanded_scene',query)
            with patch.object(m.rd,'sql',return_value='0'):
                m.verify_rollback_scene_features(META,p)
            (p/'quest-scene.php').write_text('<?php const CS_SCENE_VISIBILITY_FEATURE=1;')
            with patch.object(m.rd,'sql') as sql:
                m.verify_rollback_scene_features(META,p)
                sql.assert_not_called()

    def test_feature_wiring(self):
        s=(ROOT/'source/public/quest-scene.php').read_text()
        for marker in ('const CS_SCENE_ADVANCED_RANGE=100;', 'const CS_SCENE_ADVANCED_LEG=40;',
                       'const CS_SCENE_ADVANCED_TIMEOUT=240;', 'initial hide actor',
                       'hide staged actor after completion','Starts hidden until revealed',
                       'CS_SCENE_VISIBILITY_FEATURE=1;'):
            self.assertIn(marker,s)
        self.assertIn('verify_rollback_scene_features(meta,selected', (ROOT/'maintenance.py').read_text())
        self.assertIn('CS_SCENE_ADVANCED_RANGE',(ROOT/'source/public/actor-placement.php').read_text())
