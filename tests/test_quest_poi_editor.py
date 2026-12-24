"""Browser regression for marker editor; mock read-only endpoint, no live realm needed."""
import json
from pathlib import Path
import shutil
import unittest
ROOT=Path(__file__).resolve().parents[1]
try:
    from playwright.sync_api import sync_playwright
except ImportError:
    sync_playwright=None

@unittest.skipUnless(sync_playwright and shutil.which('chromium'),'Playwright/Chromium unavailable')
class QuestPoiEditor(unittest.TestCase):
    def test_zoom_pan_spawn_snap_gps_drag_and_save(self):
        public=ROOT/'source/public'
        php=(public/'quest-poi.php').read_text()
        markup=php.split('<section class="panel" id="quest-poi-editor">',1)[1].split('</section>',1)[0]
        markup=markup.replace('<?php token();?>','').replace('<?=h($id)?>','900000').replace("<?=h(hash('sha256',$r['payload']))?>",'test')
        zones={'12':{'texture':'Test zone','map_id':0,'record_id':30,'x1':-8000,'x2':-10000,'y1':1500,'y2':-1500},
               '13':{'texture':'Other zone','map_id':1,'record_id':31,'x1':-8000,'x2':-10000,'y1':1500,'y2':-1500}}
        data={'zones':zones,'objectives':{'0':'Kill objective','-1':'Turn-in'},'markers':[],'quest':900000,'suggestedZone':12}
        spawns=[{'key':'c:1','guid':'1','entry':240,'name':'Test NPC','x':-9000.4,'y':100.6,'z':60.,'phase':1,'kind':'creature','roles':['starter','ender','giver']},
                {'key':'c:2','guid':'2','entry':240,'name':'Test NPC','x':-9023.3,'y':113.6,'z':61.,'phase':1,'kind':'creature','roles':['starter','giver']},
                {'key':'c:3','guid':'3','entry':900010,'name':'Test target','x':-9041.,'y':124.,'z':61.,'phase':1,'kind':'creature','roles':['objective:0']}]
        html='<html><head><style>body{margin:10px;font:15px sans-serif;background:#18232f;color:white}button,input,select{font:inherit}'+(public/'quest-poi.css').read_text()+'</style></head><body><section class="panel" id="quest-poi-editor">'+markup+'</section><script type="application/json" id="poi-data">'+json.dumps(data)+'</script><script>'+ (public/'quest-poi.js').read_text()+'</script></body></html>'
        with sync_playwright() as p:
            try:
                browser=p.chromium.launch(executable_path=shutil.which('chromium'),args=['--no-sandbox'])
            except Exception as exc:
                if 'not found' in str(exc) or 'Executable doesn' in str(exc):
                    self.skipTest('Chromium executable unavailable')
                raise
            page=browser.new_page(viewport={'width':1280,'height':950})
            errors=[];page.on('pageerror',lambda e:errors.append(str(e)))
            page.route('**/*',lambda r:r.fulfill(content_type='application/json',body=json.dumps({'spawns':spawns,'limited':False})) if 'quest_poi_npcs=' in r.request.url else r.fulfill(content_type='text/html',body=html) if r.request.url=='http://fixture.test/' else r.fulfill(status=404))
            page.goto('http://fixture.test/')
            page.wait_for_function("document.querySelector('#poi-npc-status').textContent.includes('3 spawn')")
            page.select_option('#poi-npc-select','c:2')
            self.assertIn('GUID 2',page.locator('#poi-npc-detail').inner_text())
            page.click('#poi-npc-use')
            self.assertEqual(page.input_value('#poi-x'),'-9023')
            self.assertEqual(page.input_value('#poi-y'),'114')
            page.click('#poi-add')
            self.assertEqual(json.loads(page.input_value('#poi-json'))[0]['points'],[{'x':-9023,'y':114}])
            page.get_by_role('button',name='Edit',exact=True).click()
            page.locator('#poi-map-wrap').scroll_into_view_if_needed()
            # Move one existing point after zooming. Convert SVG map units to screen pixels.
            page.click('#poi-zoom-in')
            h=page.locator('[data-point="0"]').bounding_box()
            x,y=h['x']+h['width']/2,h['y']+h['height']/2
            page.mouse.move(x,y);page.mouse.down();page.mouse.move(x+22,y+12,steps=5);page.mouse.up()
            self.assertNotEqual(page.input_value('#poi-x'),'-9023')
            page.click('#poi-add')
            first=json.loads(page.input_value('#poi-json'))[0]
            self.assertNotEqual(first['points'],[{'x':-9023,'y':114}])
            # Full-screen, wheel zoom, blank drag pans without adding a marker.
            page.click('#poi-expand')
            self.assertTrue(page.locator('#quest-poi-editor').evaluate("(e)=>e.classList.contains('poi-expanded')"))
            page.locator('#poi-map-wrap').scroll_into_view_if_needed()
            b=page.locator('#poi-map-wrap').bounding_box()
            x,y=b['x']+b['width']*.45,b['y']+b['height']*.45
            page.mouse.move(x,y);prior=page.locator('#poi-canvas').get_attribute('viewBox')
            page.mouse.wheel(0,-130);page.wait_for_timeout(100)
            self.assertNotEqual(prior,page.locator('#poi-canvas').get_attribute('viewBox'))
            prior=page.locator('#poi-canvas').get_attribute('viewBox')
            page.mouse.move(x,y);page.mouse.down();page.mouse.move(x+50,y+35,steps=5);page.mouse.up()
            self.assertNotEqual(prior,page.locator('#poi-canvas').get_attribute('viewBox'))
            self.assertEqual(page.locator('#poi-points').inner_text(),'No points selected')
            page.keyboard.press('Escape')
            self.assertFalse(page.locator('#quest-poi-editor').evaluate("(e)=>e.classList.contains('poi-expanded')"))
            page.locator('details summary').click()
            page.fill('#poi-gps','Map: 1 X: -9000.4 Y: 100.7 Z: 60')
            page.click('#poi-gps-use')
            self.assertIn('differs',page.locator('#poi-status').inner_text())
            page.fill('#poi-gps','Map: 0 X: -9000.4 Y: 100.7 Z: 60')
            page.click('#poi-gps-use')
            self.assertEqual(page.input_value('#poi-x'),'-9000')
            self.assertEqual(page.input_value('#poi-y'),'101')
            page.select_option('#poi-zone','13')
            self.assertEqual(page.input_value('#poi-zone'),'12')
            page.click('#poi-add')
            self.assertEqual(len(json.loads(page.input_value('#poi-json'))),2)
            # Native marker schema remains unchanged.
            self.assertEqual(set(first),{'objective','zone','map','world_map_area','points'})
            page.uncheck('#poi-layer-starter');page.uncheck('#poi-layer-giver');page.uncheck('#poi-layer-ender')
            self.assertEqual(page.locator('[data-spawn]').count(),1)
            self.assertEqual(errors,[])
            browser.close()
