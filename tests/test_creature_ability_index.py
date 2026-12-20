from pathlib import Path
import json
import shutil
import subprocess
import tempfile
import unittest
import creature_ability_index as cai

class CreatureAbilityIndexTests(unittest.TestCase):
    def test_named_script_scope_and_comments(self):
        # Synthetic core fixture, not copied encounter logic.
        cpp = '''
        enum Spells { SPELL_PRIMARY = 72762, SPELL_HELPER = 72743, SPELL_UNUSED = 1234 };
        // enum Fake { SPELL_BAD = 999 };
        class fixture_boss : public CreatureScript {
           fixture_boss() : CreatureScript("fixture_boss") {}
           struct fixture_AI : public BossAI {
             void Cast() { DoCast(SPELL_PRIMARY); /* DoCast(SPELL_UNUSED); */ }
           };
        };
        struct helper_creature : public ScriptedAI {
           void Work() { DoCast(SPELL_HELPER); }
        };
        '''
        result = cai.scan(cpp)
        self.assertEqual(result['fixture_boss'], {72762})
        self.assertEqual(result['helper_creature'], {72743})
    def test_modern_and_alias_matching(self):
        self.assertEqual(cai.scan('enum E { SPELL_TEST=23 }; struct modern : BossAI { void A(){ DoCast(SPELL_TEST); } };')['modern'],{23})
        self.assertEqual(cai.scan('enum E { SPELL_TEST=23 }; class Legacy : CreatureScript { Legacy():CreatureScript("db_script"){} void A(){ DoCast(SPELL_TEST); } };')['db_script'],{23})
    def test_missing_and_local_tree(self):
        with tempfile.TemporaryDirectory() as d:
            root=Path(d)
            self.assertEqual(cai.build(root)['status'],'unavailable')
            folder=root/'src/server/scripts'
            folder.mkdir(parents=True)
            (folder/'a.cpp').write_text('enum E { SPELL_TEST=23 }; struct modern : BossAI { void A(){ DoCast(SPELL_TEST); } };')
            (folder/'b.cpp').symlink_to(folder/'a.cpp')
            out=root/'public';out.mkdir()
            cai.write_index(root,out)
            self.assertEqual(json.loads((out/'creature-ability-index.json').read_text()),{'status':'indexed','scripts':{'modern':[23]}})
    def test_realm_bound_read_only_and_ui(self):
        php=Path('source/public/reference.php').read_text()
        body=php.split('function refCreatureAbilities',1)[1].split('function refApi',1)[0]
        for name in ('acore_world.creature_template_spell','acore_world.smart_scripts','acore_world.spell_dbc','72762','wbSpellCatalog()'):
            self.assertIn(name,body)
        for word in ('INSERT INTO','DELETE FROM','UPDATE acore_world'):
            self.assertNotIn(word,body)
        self.assertIn("empty($_SESSION['admin'])",php)
        self.assertIn('Find Existing Creature Abilities',Path('source/public/index.php').read_text())
        self.assertIn('Find Existing Creature Abilities',Path('source/public/reference.js').read_text())
        self.assertIn('creature_ability_index.write_index',Path('standalone.py').read_text())
        self.assertIn('creature_ability_index.write_index',Path('maintenance.py').read_text())
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_lint(self):
        for name in ('reference.php','index.php'):
            subprocess.run(['php','-l','source/public/'+name],check=True)
