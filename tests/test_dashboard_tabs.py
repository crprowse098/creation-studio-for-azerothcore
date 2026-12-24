"""3.6.0 dashboard presentation and read-only summary regression checks."""
from pathlib import Path
import shutil
import subprocess
import unittest

ROOT = Path(__file__).resolve().parents[1]


class DashboardTabs(unittest.TestCase):
    def test_tab_order_and_navigation(self):
        s = (ROOT/'source/public/dashboard.php').read_text()
        self.assertIn("['system'=>'System Status','overview'=>'Overall Dashboard','logs'=>'Logs']", s)
        self.assertIn('class="panel cs-dashboard-panel"', s)
        self.assertIn('aria-current="page"', s)
        self.assertIn('href="<?=h($refreshUrl)?>"', s)
        self.assertIn('name="dashboard_tab" value="logs"', s)
        self.assertIn('dashboard_tab=logs&activity_size=', s)
        self.assertIn("setTimeout(refresh,30000)", s)

    def test_review_fixes(self):
        s = (ROOT/'source/public/dashboard.php').read_text()
        self.assertIn('creatureAssignments($id,creatureQuestRefs($id),$questTitles)', s)
        self.assertIn('studioDashboardLogSummary($r[\'message\'])', s)
        self.assertNotIn('DELETE FROM audit', s)
        self.assertIn('dashboard.css?v=332-tabs1', (ROOT/'source/public/index.php').read_text())
        self.assertIn('.cs-dashboard-tabs>a[aria-current=page]', (ROOT/'source/public/dashboard.css').read_text())

    @unittest.skipUnless(shutil.which('php'), 'PHP CLI unavailable')
    def test_php_renders_selected_panel(self):
        r = subprocess.run(['php', str(ROOT/'tests/fixtures/dashboard_tabs.php')], cwd=ROOT, capture_output=True, text=True)
        self.assertEqual(r.returncode, 0, r.stdout+r.stderr)
        self.assertIn('Dashboard tabs passed', r.stdout)


if __name__ == '__main__':
    unittest.main()
