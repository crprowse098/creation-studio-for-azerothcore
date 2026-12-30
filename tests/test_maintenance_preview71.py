"""Exercise real staging and filesystem activation without PHP, root or MySQL.

External commands, ownership changes, service probes and DB calls are mocked.
The actual bundled application is copied/rendered and maintenance rollback uses
real filesystem operations within an isolated temporary directory.
"""
import json
import shutil
import socket
import tempfile
import unittest
from contextlib import ExitStack
from pathlib import Path
from unittest.mock import patch

import maintenance as m

REALM = dict(auth='acore_auth',realm_id=2,world='maelstrom_acore_world',
             characters='maelstrom_acore_characters',database='maelstrom_acore_creationstudio',
             port=8087,worldconf='/test/worldserver.conf', installation_status='registered_local')
META = dict({k:REALM[k] for k in m.i.KEYS}, installation_uuid='test-install',
            mysql_uuid='test-server',profile='complete',application_host=socket.gethostname(),
            version=m.i.VERSION,ai_revision=2,loot_revision=1)
NEW_FILES = ('portal-studio.php','portal-studio.js','portal-studio.css','spawn-precision.php','spawn-recovery.php')
SOURCE = m.s.BASE/'public'

def simulate_preview4(public):
    """Copy current common files, remove only Preview 7 files and their includes."""
    shutil.copytree(SOURCE,public)
    for name in NEW_FILES:
        (public/name).unlink()
    refs = {'index.php':('portal-studio.php',),
            'placement.php':('spawn-precision.php','spawn-recovery.php'),
            'worldboss-movement.php':('spawn-precision.php',)}
    for name,markers in refs.items():
        p=public/name
        p.write_text(''.join(line for line in p.read_text().splitlines(keepends=True)
                             if not any(ref in line for ref in markers)))
    for name in ('viewer','item-viewer'):
        (public/name).mkdir()
        (public/name/'index.html').write_text('retained viewer')

class MaintenancePreview71(unittest.TestCase):
    def test_render_all_profiles_without_php(self):
        for profile in ('standard','maps','complete'):
            with self.subTest(profile=profile), tempfile.TemporaryDirectory() as tmp, \
                 patch.object(m.os,'chown'), patch.object(m.s,'run') as run:
                stage=Path(tmp)
                m.render_public(stage,REALM,profile)
                for src in SOURCE.iterdir():
                    self.assertTrue((stage/src.name).is_file(),src.name)
                for name in NEW_FILES:
                    self.assertTrue((stage/name).stat().st_size)
                self.assertIn('dbname=maelstrom_acore_creationstudio;', (stage/'index.php').read_text())
                self.assertIn('maelstrom_acore_world', (stage/'portal-studio.php').read_text())
                self.assertEqual((stage/'portal-studio.js').read_bytes(),(SOURCE/'portal-studio.js').read_bytes())
                for php in SOURCE.glob('*.php'):
                    self.assertTrue(any(c.args[0]==['php','-l',str(stage/php.name)] for c in run.call_args_list),php.name)

    def test_legacy_backup_and_missing_current_dependency(self):
        with tempfile.TemporaryDirectory() as tmp:
            legacy=Path(tmp)/'legacy'
            simulate_preview4(legacy)
            old=dict(m.backup_public_sources(legacy,m.i.VERSION))
            for name in NEW_FILES:
                self.assertNotIn(name,old)
            self.assertTrue(all(p.is_file() for p in old.values()))
            current=Path(tmp)/'current'
            shutil.copytree(SOURCE,current)
            for name in (*NEW_FILES,'npc-services.css'):
                (current/name).unlink()
                files=dict(m.backup_public_sources(current,m.i.VERSION))
                self.assertIn(name,files)
                self.assertFalse(files[name].exists())
                shutil.copy2(SOURCE/name,current/name)

    def run_repair(self,fail=None):
        with tempfile.TemporaryDirectory() as tmp, ExitStack() as st:
            root=Path(tmp)
            dest=root/'installed';dest.mkdir()
            backup=root/'backup';backup.mkdir()
            public=dest/'public';simulate_preview4(public)
            (public/'installed-sentinel.txt').write_text('existing state')
            old_index=(public/'index.php').read_bytes()
            binding={k:REALM[k] for k in (*m.i.KEYS,'port','worldconf')}
            for name,data in [('realm-binding.json',binding),('installation-identity.json',META)]:
                (dest/name).write_text(json.dumps(data))
            (dest/'config.php').write_text('existing configuration')
            journal=dest/'maintenance-pending.json'
            st.enter_context(patch.object(m.i,'DEST',dest))
            st.enter_context(patch.object(m,'JOURNAL',journal))
            st.enter_context(patch.object(m.os,'geteuid',return_value=0))
            st.enter_context(patch.object(m.os,'chown'))
            st.enter_context(patch.object(m,'verify_application_paths'))
            st.enter_context(patch.object(m.i,'inventory',return_value={'realms':[REALM]}))
            sql=st.enter_context(patch.object(m.rd,'sql',return_value=''))
            st.enter_context(patch.object(m.publishing,'verify'))
            publish=st.enter_context(patch.object(m.publishing,'apply'))
            st.enter_context(patch.object(m.tempfile,'mkdtemp',return_value=str(backup)))
            def run(cmd,**kw):
                if cmd[0]=='mysqldump':
                    kw['stdout'].write(b'-- simulated Studio backup\n')
            st.enter_context(patch.object(m.s,'run',side_effect=run))
            st.enter_context(patch.object(m.viewer_refresh,'install_bundle'))
            st.enter_context(patch.object(m.s,'refresh_asset_preview'))
            st.enter_context(patch.object(m,'prepare_stage'))
            st.enter_context(patch.object(m.studio_schema,'audit_column',
                                         return_value=('mediumtext','utf8mb4','utf8mb4_0900_ai_ci')))
            identity=st.enter_context(patch.object(m,'update_identity',
                                      side_effect=lambda data:m.atomic(dest/'installation-identity.json',data)))
            if fail=='staging':
                # Fail where Preview 7 failed, after creating the backup and stage.
                st.enter_context(patch.object(m,'render_public',side_effect=NameError("name 'public' is not defined")))
            health=st.enter_context(patch.object(m,'health',side_effect=[RuntimeError('simulated service failure'),None] if fail=='activated' else None))
            cfg={'operation':'REPAIR','confirmation':'REPAIR '+META['database']}
            if fail:
                with self.assertRaisesRegex(ValueError,'previous application restored'):
                    m.maintain(cfg)
                self.assertEqual((public/'index.php').read_bytes(),old_index)
                for name in NEW_FILES:self.assertFalse((public/name).exists())
                self.assertEqual(json.loads((dest/'installation-identity.json').read_text()),META)
                self.assertEqual(publish.call_args.args[0],META)
            else:
                result=m.maintain(cfg)
                self.assertIn('Repair complete',result['message'])
                for name in NEW_FILES:self.assertTrue((public/name).is_file())
                self.assertIn('dbname=maelstrom_acore_creationstudio;', (public/'index.php').read_text())
                self.assertEqual(result['identity']['version'],m.i.VERSION)
                self.assertIn('updated_at',result['identity'])
            self.assertEqual((public/'installed-sentinel.txt').read_text(),'existing state')
            self.assertEqual((dest/'config.php').read_text(),'existing configuration')
            self.assertEqual((backup/'public/index.php').read_bytes(),old_index)
            self.assertGreater((backup/'studio.sql').stat().st_size,0)
            self.assertFalse(journal.exists())
            self.assertFalse((dest/'public.stage-r8').exists())
            self.assertFalse((dest/'public.previous-r8').exists())
            self.assertTrue(health.called)
            self.assertTrue(identity.called)
            self.assertFalse(any('ALTER TABLE' in str(c) for c in sql.call_args_list))

    def test_repair_retained_audit_expansion(self):
        self.run_repair()

    def test_rollback_before_activation(self):
        self.run_repair('staging')

    def test_rollback_after_activation(self):
        self.run_repair('activated')

if __name__=='__main__':
    unittest.main()
