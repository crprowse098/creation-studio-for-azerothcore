"""Walk-through compiler wiring, ownership and rollback integration."""
from pathlib import Path
import tempfile
import unittest
import maintenance

ROOT=Path(__file__).resolve().parents[1]
PUBLIC=ROOT/'source/public'
P=(PUBLIC/'portal-studio.php').read_text()

class PortalWalk(unittest.TestCase):
    def test_area_metadata_strict_and_preserved(self):
        self.assertIn('cpAreaDescends((int)$live[\'areaid\'],(int)$expected[\'areaid\'],$map,$refs)',P)
        self.assertIn("if($same&&cpAreaMetadataCorrection($want,$live))$rows['spawn']['areaId']=$live['areaid'];",P)
        self.assertIn('cpRowDifference($row,$live',P)
    def test_walkthrough_lifecycle(self):
        self.assertIn("cpTriggerGuard($id,$rec['trigger']??null)",P)
        self.assertIn("cpTriggerWrite($id,$r,$i===1,$prior,$rows['spawn']['areaId'])",P)
        self.assertIn("cpTriggerRemove($id,$rec['trigger'])",P)
        self.assertIn("cpTriggerRemove($id,$prior)",P)
        self.assertIn("cpCheckRealmClearance($r,$root)",P)
        self.assertIn("cpTriggerEntry($id)",P)
        self.assertIn("cpAllocateFor($id,$ids,$m['recipe'],$exceptDraft)",P)
        self.assertIn('CS_PORTAL_FORMAT_WALK',P)
        self.assertIn('name="activation"',P)
        self.assertIn('name="radius"',P)
    def test_rollback_guard(self):
        with tempfile.TemporaryDirectory() as t:
            old=Path(t)/'portal.php'
            old.write_text('CS_PORTAL_FORMAT_ARRIVALS CS_PORTAL_FORMAT_DISABLED')
            with self.assertRaisesRegex(ValueError,'walk-through trigger ownership'):
                maintenance.verify_portal_arrival_rollback(PUBLIC/'portal-studio.php',old)
    def test_compact_landing_rollback_guard(self):
        with tempfile.TemporaryDirectory() as t:
            old=Path(t)/'portal.php'
            old.write_text('CS_PORTAL_FORMAT_ARRIVALS CS_PORTAL_FORMAT_DISABLED CS_PORTAL_FORMAT_WALK')
            with self.assertRaisesRegex(ValueError,'compact landing clearance'):
                maintenance.verify_portal_arrival_rollback(PUBLIC/'portal-studio.php',old)
    def test_compact_landing_rechecked_on_server(self):
        for marker in ('cpNativeTriggerReach()', "cpClearance($a['radius'],$reach)", 'cpCheckTravelClearance($recipes,cpNativeTriggerReach(),(int)$root)', 'data-cp-recalculate', 'data-cp-local="arrival_from"'):
            self.assertIn(marker,P)
    def test_native_fixture_compiler_and_area(self):
        p=(ROOT/'tests/fixtures/portal_precision_smoke.php').read_text()
        for marker in ('Elwynn zone 12 to Goldshire child area 87 accepted','Player-only proximity event','Invoker-only teleport','package roundtrip','Sibling area rejected'):
            self.assertIn(marker,p)
