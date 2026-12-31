"""Verify the compact collection tree against the shared Studio CSS."""
from pathlib import Path
import shutil
import unittest
try:
    from playwright.sync_api import sync_playwright
except ImportError:
    sync_playwright = None

ROOT = Path(__file__).resolve().parents[1]
PUBLIC = ROOT / 'source/public'

# Same branch, summary, label and guide structure rendered by wcTreeBranch.
def branch(key, label, art, count, children='', expanded=False):
    return f'''<details class="wc-branch" data-wc-branch="{key}" {'open' if expanded else ''}>
      <summary><a class="wc-branch-link" href="#{key}"><span class="wc-art" data-art="{art}"></span>
      <span class="wc-node-label">{label}</span><span class="wc-count">{count}</span></a></summary>
      <div class="wc-children">{children}</div></details>'''

def category(label, art, count, active=False):
    return f'''<a class="wc-node wc-category {'is-current' if active else ''}" href="#{label}">
       <span class="wc-art" data-art="{art}"></span><span class="wc-node-label">{label}</span>
       <span class="wc-count">{count}</span></a>'''

def tree_markup():
    quest = branch('quest:900000', 'Whispers of Treason', 'quest', 8,
                   category('Creatures', 'creature', 5) + category('Items', 'item', 3, True), True)
    quests = branch('0:12/quest', 'Quests', 'quest', 1, quest, True)
    zone = branch('0:12', 'Elwynn Forest', 'landscape', 5, quests, True)
    east = branch('map:0', 'Eastern Kingdoms', 'map', 5, zone, True)
    west = branch('map:1', 'Kalimdor', 'map', 7)
    return f'''<main><div class="wc-tree-panel" style="width:360px">
       <div class="wc-tree-head"><h2>Collections</h2></div>
       <div id="wc-tree" class="wc-tree">{category('All creations','deployment',12)}
       {category('Unassigned','reference',0)}{east}{west}</div>
       </div><details id="normal"><summary>Unrelated settings</summary>Other content</details></main>'''

class CollectionsTreeStyleTests(unittest.TestCase):
    def test_scoped_css(self):
        css = (PUBLIC / 'world-collections.css').read_text()
        self.assertIn('.wc-tree details.wc-branch{margin:0;padding:0;border:0', css)
        self.assertIn('.wc-tree details.wc-branch[open]>summary{margin-bottom:0}', css)
        self.assertIn('.wc-tree>.wc-branch[data-wc-branch^="map:"]>summary{border-color:#415163', css)
        self.assertIn('.wc-node.is-current{background:#394454;border-color:#e6b96e', css)

    @unittest.skipUnless(sync_playwright and shutil.which('chromium'), 'Playwright/Chromium unavailable')
    def test_browser_computed_styles(self):
        with sync_playwright() as p:
            try:
                browser = p.chromium.launch(executable_path=shutil.which('chromium'), args=['--no-sandbox'])
            except Exception as exc:
                self.skipTest(f'Chromium could not start: {exc}')
            try:
                page = browser.new_page(viewport={'width':1000,'height':800})
                page.set_content('<style>*{box-sizing:border-box}body{background:#101722;color:#e1e8f0;font:15px system-ui}</style>'+tree_markup())
                for name in ('studio-layout.css','fantasy-theme.css','world-collections.css'):
                    page.add_style_tag(content=(PUBLIC/name).read_text())
                # All branch containers are unframed. Only the continent summaries
                # have a visible frame; selected nested entries retain gold.
                for node in page.locator('.wc-tree details').all():
                    self.assertEqual(node.evaluate('(e)=>getComputedStyle(e).borderTopWidth'), '0px')
                    self.assertEqual(node.evaluate('(e)=>getComputedStyle(e).paddingLeft'), '0px')
                east = page.locator('[data-wc-branch="map:0"]')
                west = page.locator('[data-wc-branch="map:1"]')
                for node in (east, west):
                    self.assertEqual(node.locator(':scope > summary').evaluate('(e)=>getComputedStyle(e).borderTopColor'), 'rgb(65, 81, 99)')
                for node in page.locator('.wc-children details > summary').all():
                    self.assertEqual(node.evaluate('(e)=>getComputedStyle(e).borderTopColor'), 'rgba(0, 0, 0, 0)')
                    self.assertEqual(node.evaluate('(e)=>getComputedStyle(e).marginBottom'), '0px')
                active=page.locator('.wc-category.is-current')
                self.assertEqual(active.evaluate('(e)=>getComputedStyle(e).borderTopColor'), 'rgb(230, 185, 110)')
                self.assertEqual(page.locator('.wc-children').first.evaluate('(e)=>getComputedStyle(e).borderLeftWidth'), '1px')
                self.assertEqual(page.locator('#normal').evaluate('(e)=>getComputedStyle(e).borderTopWidth'), '1px')
                # Collapse and reopen via the arrow area, and verify the border stays
                # attached to the heading rather than enclosing the descendants.
                summary=east.locator(':scope > summary')
                self.assertLess(summary.bounding_box()['height'], 48)
                summary.click(position={'x':10,'y':10})
                self.assertFalse(east.evaluate('(e)=>e.open'))
                self.assertEqual(summary.evaluate('(e)=>getComputedStyle(e).borderTopColor'), 'rgb(65, 81, 99)')
                summary.click(position={'x':10,'y':10})
                self.assertTrue(east.evaluate('(e)=>e.open'))
                self.assertTrue(active.is_visible())
                self.assertLess(summary.bounding_box()['height'], 48)
            finally:
                browser.close()
