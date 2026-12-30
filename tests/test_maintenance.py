# Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. GPL-3.0-only with section 7(b) attribution; see LICENSE and NOTICE (installed: NOTICE.txt). Third-party rights retained.
import unittest,tempfile
from pathlib import Path
from unittest.mock import patch
import maintenance as m
class Maintenance(unittest.TestCase):
 def test_render(self):
  if not __import__('shutil').which('php'): self.skipTest('PHP CLI unavailable')
  with tempfile.TemporaryDirectory() as d, patch.object(m.os,'chown'):
   p=Path(d); m.render_public(p,{'world':'sargon_acore_world','database':'sargon_acore_creationstudio'},'complete')
   text=(p/'index.php').read_text(); self.assertIn('dbname=sargon_acore_creationstudio;',text); self.assertNotIn('Publishing disabled in this installation candidate.',text); self.assertIn('sargon_acore_world',text)
 def test_standard(self):
  if not __import__('shutil').which('php'): self.skipTest('PHP CLI unavailable')
  with tempfile.TemporaryDirectory() as d, patch.object(m.os,'chown'):
   p=Path(d); m.render_public(p,{'world':'acore_world','database':'acore_creationstudio'},'standard'); self.assertIn('Viewer not installed',(p/'viewer-data.php').read_text()); self.assertIn('Map tools not installed',(p/'index.php').read_text())
 def test_stage_permissions(self):
  import os,grp,stat
  if os.geteuid()!=0: self.skipTest('root required')
  with tempfile.TemporaryDirectory() as d:
   parent=Path(d); parent.chmod(0o755)
   stage=parent/'stage'; stage.mkdir(mode=0o700)
   (stage/'index.php').write_text('<?php echo 1;')
   nested=stage/'viewer'; nested.mkdir(mode=0o700); (nested/'index.html').write_text('test')
   m.prepare_stage(stage)
   for p in (stage,*stage.rglob('*')):
    self.assertEqual(p.stat().st_gid,grp.getgrnam('www-data').gr_gid)
    self.assertEqual(stat.S_IMODE(p.stat().st_mode),0o750 if p.is_dir() else 0o640)
 def test_backup_validation(self):
  import os, shutil
  if os.geteuid()!=0: self.skipTest('root required')
  with tempfile.TemporaryDirectory() as d, patch.object(m,'BACKUP_ROOT',Path(d)):
   p=Path(d)/'creationstudio-maintenance-test'; p.mkdir(mode=0o700)
   meta=dict(auth='acore_auth',realm_id=2,world='sargon_acore_world',characters='sargon_acore_characters',database='sargon_acore_creationstudio',installation_uuid='test',mysql_uuid='server',application_host='host',profile='standard',version='3.0.0-rc11-r5')
   binding={k:meta[k] for k in m.i.KEYS}
   m.atomic(p/'installation-identity.json',meta); m.atomic(p/'realm-binding.json',binding)
   (p/'studio.sql').write_text('test'); (p/'public').mkdir(); m.render_public(p/'public',binding,'standard')
   with (p/'public/index.php').open('a') as f: f.write('\n<!-- Publishing disabled in this installation candidate. -->')
   self.assertEqual(m.validate_backup(p,meta,binding),meta)
   with self.assertRaisesRegex(ValueError,'identity mismatch'): m.validate_backup(p,dict(meta,installation_uuid='other'),binding)
   (p/'public/worldboss.php').unlink()
   with self.assertRaisesRegex(ValueError,'worldboss.php'): m.validate_backup(p,meta,binding)
 def test_schema_signature(self):
  with tempfile.TemporaryDirectory() as d:
   p=Path(d)/'dump'; text='CREATE TABLE `drafts` (\n  `id` int NOT NULL\n) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4;\n'
   p.write_text(text); a=m.schema_signature(p)
   p.write_text(text.replace('=5','=99')); self.assertEqual(a,m.schema_signature(p))
   p.write_text(text.replace('int NOT NULL','bigint NOT NULL')); self.assertNotEqual(a,m.schema_signature(p))
