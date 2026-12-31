"""Regression coverage for the 3.7.0 Fantasy Preview."""
import tempfile
import unittest
from pathlib import Path
from PIL import Image
import maintenance

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'

class FantasyRefreshTests(unittest.TestCase):
    def test_brand_sizes_and_aligned_dashboard_actions(self):
        main=(PUBLIC/'dashboard.php').read_text()
        self.assertIn('cs-brand-banner cs-brand-compact',main)
        self.assertNotIn('cs-brand-spaced',main)
        for file in ('index.php','worldboss.php','portal-studio.php','reference.php','revisions.php','quest-packages.php','placement.php'):
            self.assertNotIn('cs-brand-banner cs-brand-compact',(PUBLIC/file).read_text(),file)
        for file,button in [('index.php','+ Create Quest'),('index.php','+ Create Creature'),('index.php','+ Create Item'),('worldboss.php','+ Create World Boss'),('portal-studio.php','+ Create Portal')]:
            contents=(PUBLIC/file).read_text()
            self.assertIn('class="top cs-dashboard-heading"',contents)
            self.assertIn('class="primary cs-create-button"',contents)
            self.assertIn(button,contents)

    def test_art_is_bundled_and_decodable(self):
        with Image.open(PUBLIC/'fantasy-art.webp') as im:
            im.load()
            self.assertEqual((im.format,im.size),('WEBP',(1152,768)))
        css=(PUBLIC/'fantasy-theme.css').read_text()
        self.assertIn('url("fantasy-art.webp")',css)
        self.assertIn('background-size:400% 300%',css)
        self.assertIn('@container studio-workspace (max-width:620px)',css)
        self.assertNotIn('https:',css)
        self.assertIn('fantasy-theme.css', (PUBLIC/'index.php').read_text())

    def test_enlarged_art_and_responsive_fallback(self):
        css=(PUBLIC/'fantasy-theme.css').read_text()
        self.assertIn('width:58px;height:52px',css)
        self.assertIn('width:50px;height:44px',css)
        self.assertIn('width:160px;height:142px',css)
        self.assertIn('width:32px;height:28px',css)
        self.assertIn('main .cs-art-illustration {display:none}',css)
        self.assertIn('fantasy-theme.css?v=370-fantasy4',(PUBLIC/'index.php').read_text())

    def test_illustrated_forms_preserve_functional_workspaces(self):
        css=(PUBLIC/'fantasy-theme.css').read_text()
        with Image.open(PUBLIC/'fantasy-scenes.webp') as im:
            im.load()
            self.assertEqual((im.format,im.size),('WEBP',(1536,1024)))
        self.assertIn('url("fantasy-scenes.webp")',css)
        self.assertIn('background-size:300% 200%',css)
        self.assertIn('grid-template-columns:minmax(0,3fr) minmax(0,2fr)',css)
        self.assertIn('aspect-ratio:1;max-width:680px',css)
        self.assertIn('@container studio-workspace (max-width:900px)',css)
        self.assertIn('main .cs-form-art {display:none}',css)
        for filename,art in [('index.php','creature'),('combat.php','creature'),('item-creator.php','item'),('worldboss.php','boss'),('portal-studio.php','portal'),('gameobject-studio.php','item')]:
            contents=(PUBLIC/filename).read_text()
            self.assertIn('cs-illustrated-form',contents,filename)
            self.assertIn('class="cs-form-art" data-art="'+art+'" aria-hidden="true"',contents,filename)
        index=(PUBLIC/'index.php').read_text()
        self.assertIn("'General'=>'landscape'",index)
        self.assertIn("if($paneArt!==null)",index)
        art_map=index.split("$paneArt=[",1)[1].split("][$name]",1)[0]
        self.assertNotIn("'Location'=>",art_map)
        self.assertNotIn("'Objectives'=>",art_map)
        self.assertIn('class="wide cs-field-icon" data-art="reference"',index)
        portal=(PUBLIC/'portal-studio.php').read_text()
        self.assertLess(portal.index('class="cs-form-art" data-art="portal"'),portal.index('id="cp-locations"'))
        self.assertIn("cpLocationEditor('from'",portal)
        self.assertLess(index.index('class="cs-form-art" data-art="creature"'),index.index("csNpcForm($newDraft"))
        item=(PUBLIC/'item-creator.php').read_text()
        self.assertLess(item.index('class="cs-form-art" data-art="item"'),item.index('class="ic-stat-details"'))

    def test_rollback_old_theme_does_not_require_new_assets(self):
        with tempfile.TemporaryDirectory() as t:
            dest=Path(t)
            (dest/'index.php').write_text('<?php // previous preview')
            names=dict(maintenance.backup_public_sources(dest,'3.7.0'))
            self.assertNotIn('fantasy-theme.css',names)
            self.assertNotIn('fantasy-art.webp',names)
            (dest/'index.php').write_text('<link href="fantasy-theme.css">')
            self.assertIn('fantasy-theme.css',dict(maintenance.backup_public_sources(dest,'3.7.0')))
            (dest/'fantasy-theme.css').write_text('background:url("fantasy-art.webp")')
            self.assertIn('fantasy-art.webp',dict(maintenance.backup_public_sources(dest,'3.7.0')))
            self.assertNotIn('fantasy-scenes.webp',dict(maintenance.backup_public_sources(dest,'3.7.0')))
            (dest/'fantasy-theme.css').write_text('background:url("fantasy-scenes.webp")')
            self.assertIn('fantasy-scenes.webp',dict(maintenance.backup_public_sources(dest,'3.7.0')))

    def test_refinement_preserves_ownership_order_and_export_read_only(self):
        precision=(PUBLIC/'spawn-precision.php').read_text()
        self.assertIn('function csSpawnAreaRefinement',precision)
        self.assertIn('$descends($old,$zone)&&$descends($new,$old)',precision)
        place=(PUBLIC/'placement.php').read_text().split('function psPatrolLive(',1)[1].split('function psPatrolTerrain(',1)[0]
        self.assertIn('&$p',place)
        self.assertIn('csSpawnAssertGeometry($sp,$p)',place)
        self.assertLess(place.index('wbPatrolVerify'),place.index("$p['area']=$refinedArea"))
        packages=(PUBLIC/'quest-packages.php').read_text().split('function pkPublicRead(',1)[1].split('function pkLocation(',1)[0]
        self.assertIn('pkSpawnMatch($sp,$p)',packages)
        self.assertLess(packages.index('wbPatrolVerify'),packages.index("$p['area']=$refinedArea"))
        self.assertNotIn('UPDATE ',packages)
        self.assertNotIn('DELETE ',packages)
