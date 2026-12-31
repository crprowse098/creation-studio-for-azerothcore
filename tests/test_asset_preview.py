"""Synthetic DBC and BLP fixtures; no client assets redistributed."""
import importlib.util
import io
import json
from pathlib import Path
import struct
import subprocess
import tempfile
import unittest
import shutil

SPEC=importlib.util.spec_from_file_location('asset_preview',Path(__file__).resolve().parents[1]/'source/scripts/asset-preview.py')
A=importlib.util.module_from_spec(SPEC);SPEC.loader.exec_module(A)

def write_dbc(path,fields,rows):
    pool=bytearray(b'\0')
    data=[]
    for row in rows:
        r=[0]*fields
        for k,v in row.items():
            if isinstance(v,str):
                r[k]=len(pool);pool.extend(v.encode()+b'\0')
            elif isinstance(v,float):
                r[k]=struct.unpack('<I',struct.pack('<f',v))[0]
            else:r[k]=v&0xffffffff
        data.append(struct.pack('<'+'I'*fields,*r))
    path.parent.mkdir(parents=True,exist_ok=True)
    path.write_bytes(struct.pack('<4s4I',b'WDBC',len(rows),fields,fields*4,len(pool))+b''.join(data)+pool)

class AssetPreviewTests(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.root=Path(self.temp.name)
        self.assets=self.root/'assets';self.loc=self.assets/'enUS'
        self.server=self.root/'server';self.server.mkdir()
        self.index=self.root/'index.sqlite';self.cache=self.root/'cache';self.cache.mkdir()
    def test_duplicate_case_dirs_and_corrupt_icon_fallback(self):
        from PIL import Image
        dbc=self.loc/'DBFilesClient'
        write_dbc(dbc/'ItemDisplayInfo.dbc',25,[{0:929,5:'INV_TradeskillItem_03'}])
        write_dbc(dbc/'SpellIcon.dbc',2,[{0:3,1:r'Interface\Icons\INV_TradeskillItem_03'}])
        write_dbc(dbc/'Spell.dbc',234,[{0:42,133:3,136:'Example spell',170:'Deals $s1 damage for $d.',187:'Every $t1 seconds. $s2',71:2,74:1,80:19,98:2000,28:1,29:10000,40:2,42:10,46:4}])
        write_dbc(dbc/'SpellCastTimes.dbc',4,[{0:1,1:1500}])
        write_dbc(dbc/'SpellDuration.dbc',4,[{0:2,1:8000,3:8000}])
        write_dbc(dbc/'SpellRange.dbc',40,[{0:4,1:0.0,2:0.0,3:30.0,4:30.0}])
        for p in [self.loc/'Interface'/'Icons',self.loc/'Interface'/'ICONS']:
            p.mkdir(parents=True)
        corrupt=self.loc/'Interface'/'Icons'/'INV_TradeskillItem_03.blp';corrupt.write_bytes(b'not a texture')
        icon=self.loc/'Interface'/'ICONS'/'inv_tradeskillitem_03.BLP'
        im=Image.new('P',(16,16),0);im.putpalette([20,60,90]*256);im.save(icon,format='BLP')
        before=icon.read_bytes()
        self.assertEqual(A.build(self.assets,'enUS',self.server,self.index),{'items':1,'spells':1,'textures':2})
        with A.open_index(self.index) as conn:
            data=A.details(conn,[42,99]);self.assertNotIn('99',data);d=data['42']
            self.assertTrue(d['icon']);self.assertTrue(d['unresolved'])
            self.assertEqual(d['description'],'Deals 20 damage for 8 sec.')
            self.assertEqual(d['aura'],'Every 2 seconds. $s2')
            self.assertEqual(d['stats']['Range'],'0–30 yd')
            self.assertEqual(d['stats']['Cast time'],'1.5 sec')
            self.assertEqual(d['stats']['Resource cost'],'10 mana')
            self.assertEqual(d['source'],'extracted client DBC')
            a=A.png(conn,'item',929,self.assets,self.cache)
            b=A.png(conn,'spell',42,self.assets,self.cache)
            self.assertEqual(a,b);self.assertEqual(Image.open(io.BytesIO(a)).size,(16,16))
            self.assertIsNone(A.png(conn,'item',999,self.assets,self.cache))
        self.assertEqual(len(list(self.cache.glob('*.png'))),1)
        self.assertEqual(icon.read_bytes(),before)
        self.assertEqual(corrupt.read_bytes(),b'not a texture')
    def test_server_only_and_bad_client_layout(self):
        write_dbc(self.loc/'DBFilesClient'/'Spell.dbc',3,[{0:1}])
        write_dbc(self.server/'Spell.dbc',234,[{0:5,136:'Server spell',170:'Conditional $?x[$s1]',71:1,80:8}])
        self.assertEqual(A.build(self.assets,'enUS',self.server,self.index),{'items':0,'spells':1,'textures':0})
        with A.open_index(self.index) as conn:
            s=A.details(conn,[5])['5']
            self.assertEqual(s['source'],'server DBC')
            self.assertEqual(s['description'],'Conditional $?x[$s1]')
            self.assertFalse(s['icon'])
            self.assertNotIn('Range',s['stats'])
    def test_item_gem_and_socket_effects(self):
        dbc=self.loc/'DBFilesClient'
        write_dbc(dbc/'SpellItemEnchantment.dbc',38,[{0:41,14:'+20 Example Stat'},{0:42,14:'+5 Socket Stat'}])
        write_dbc(dbc/'GemProperties.dbc',5,[{0:7,1:41,4:10}])
        A.build(self.assets,'enUS',self.server,self.index)
        with A.open_index(self.index) as conn:
            self.assertEqual(A.item_effects(conn,7,42),{'gem_color':10,'gem_effect':'+20 Example Stat','socket_bonus':'+5 Socket Stat'})
            self.assertEqual(A.item_effects(conn,99,99),{'gem_color':None,'gem_effect':None,'socket_bonus':None})
    def test_empty_assets_graceful(self):
        self.assertEqual(A.build(self.assets,'enUS',self.server,self.index),{'items':0,'spells':0,'textures':0})
        with A.open_index(self.index) as conn:self.assertEqual(A.details(conn,[929]),{})
    def test_installer_integration(self):
        for name in ['standalone.py','maintenance.py']:
            self.assertIn('refresh_asset_preview(',Path(name).read_text())
        php=Path('source/public/item-icon.php').read_text()
        self.assertIn("empty($_SESSION['admin'])",php)
        self.assertIn('session_write_close()',php)
        self.assertIn("proc_open(['/usr/bin/python3',",php)
    @unittest.skipUnless(shutil.which('node'),'Node unavailable')
    def test_spell_preview_state(self):
        subprocess.run(['node','tests/fixtures/spell_preview_state.js'],check=True)
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_usage_cases(self):
        subprocess.run(['php','tests/fixtures/shared_template_smoke.php'],check=True)
