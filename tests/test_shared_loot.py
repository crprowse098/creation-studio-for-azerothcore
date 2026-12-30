"""Shared loot editor, quest flag, and ownership regression tests."""
from pathlib import Path
import shutil
import subprocess
import re
import unittest

class SharedLoot(unittest.TestCase):
    def test_workflow_wiring(self):
        index=Path('source/public/index.php').read_text()
        boss=Path('source/public/worldboss.php').read_text()
        combat=Path('source/public/combat.php').read_text()
        for token in ('wbLootPosted()', "wbLootView($newDraft??[],$newDraft['row']??[])", 'csLootWrite($id,$loot)', 'wbLootApply($id,$drops,$loot,true)', 'wbLootApply($new,$drops,[],false)', "['_studio_loot']", "['creature_loot_template']=q(", "'loot_base'=>$loot"):
            self.assertIn(token,index)
        self.assertIn('wbLootView(',combat)
        self.assertIn('wbLootView($p,$c)',boss)
        self.assertIn('loot_revision=1',Path('installation_identity.py').read_text())
        self.assertIn('Older application cannot manage quest-required',Path('maintenance.py').read_text())
        self.assertIn('Remove published custom loot',Path('lifecycle.py').read_text())
        self.assertIn('SourceTypeOrReferenceId=1',boss)
    @unittest.skipUnless(shutil.which('node'),'Node CLI unavailable')
    def test_inline_editor_syntax(self):
        source=Path('source/public/worldboss.php').read_text()
        js=source.split('<script>(() => {',1)[1].split('</script>',1)[0]
        js=re.sub(r'<\?=json_encode\(\$items,.*?\)\?>','[]',js)
        subprocess.run(['node','--check','-'],input='(() => {'+js,text=True,check=True)
    @unittest.skipUnless(shutil.which('php'),'PHP CLI unavailable')
    def test_php_guard_and_flag_roundtrip(self):
        for name in ('worldboss.php','index.php','combat.php'):
            subprocess.run(['php','-l','source/public/'+name],check=True)
        source=Path('source/public/worldboss.php').read_text()
        helper=source[source.index('function wbLootRows'):source.index('function wbLootView')]
        code=r'''
$live=[];$link=0;$shared=false;$condition=false;
class FakeResult {
 function __construct(public $value){}
 function fetchColumn(){return $this->value;}
 function fetchAll($mode=null){return $this->value;}
}
function q($sql,$args=[]){
 global $live,$link,$shared,$condition;
 if(str_contains($sql,'item_template'))return new FakeResult(1);
 if(str_contains($sql,'SELECT lootid'))return new FakeResult($link);
 if(str_contains($sql,'SELECT 1 FROM acore_world.creature_template'))return new FakeResult($shared?1:0);
 if(str_contains($sql,'conditions'))return new FakeResult($condition?1:0);
 if(str_starts_with($sql,'SELECT Item'))return new FakeResult($live);
 if(str_starts_with($sql,'DELETE')){$live=[];return new FakeResult(0);}
 if(str_starts_with($sql,'INSERT')){$live[]=['Item'=>$args[1],'Reference'=>0,'Chance'=>$args[2],'QuestRequired'=>$args[3],'LootMode'=>1,'GroupId'=>0,'MinCount'=>$args[4],'MaxCount'=>$args[5]];return new FakeResult(0);}
 if(str_starts_with($sql,'UPDATE')){$link=$args[0];return new FakeResult(0);}
 throw new Exception('Unexpected query: '.$sql);
}
''' + helper + r'''
$r=['item'=>42,'chance'=>50,'min'=>1,'max'=>2];
$normal=wbLootRows([$r]);$quest=wbLootRows([array_replace($r,['quest_required'=>'1'])]);
if($normal[0]['quest_required']!==0||$quest[0]['quest_required']!==1)exit(1);
foreach([2,'bad',[],true] as $flag){try{wbLootRows([array_replace($r,['quest_required'=>$flag])]);exit(2);}catch(Exception $e){}}
wbLootApply(900001,$quest,[],false);
if($live[0]['QuestRequired']!==1||$link!==900001)exit(3);
wbLootGuard(900001,['loot'=>$quest],true);
try{wbLootGuard(900001,['loot'=>$normal],true);exit(4);}catch(Exception $e){}
$condition=true;try{wbLootApply(900001,[] ,['loot'=>$quest],true);exit(5);}catch(Exception $e){}
$condition=false;$shared=true;try{wbLootApply(900001,[] ,['loot'=>$quest],true);exit(6);}catch(Exception $e){}
$shared=false;wbLootApply(900001,$normal,['loot'=>$quest],true);
if($live[0]['QuestRequired']!==0)exit(7);
wbLootGuard(900001,['loot'=>[$r]],true); // legacy payload
wbLootApply(900001,[],['loot'=>$normal],true);
if($live||$link!==0)exit(8);
'''
        subprocess.run(['php','-r',code],check=True)
