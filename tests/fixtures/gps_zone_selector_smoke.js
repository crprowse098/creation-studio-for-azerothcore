const assert=require('node:assert/strict');
require('../../source/public/gps-placement.js');
const p=globalThis.CSGpsPlacement.parseGps('Map: 1 (Kalimdor) Zone: 876 (GM Island) Area: 876 (GM Island)\nPhase: 1\nX: 16231.103 Y: 16290.374 Z: 31.42793 Orientation: 3.1556756\nZoneX: 2 ZoneY: 3');
assert.deepEqual(p,{map:1,zone:876,area:876,x:16231.103,y:16290.374,z:31.42793,orientation:3.1556756});
assert.throws(()=>globalThis.CSGpsPlacement.parseGps('Map: 1 Zone: 876 Area: 876 X: 1 Y: 2 Z: 3'));
assert.deepEqual(globalThis.CSGpsPlacement.parseGps('Map: 0 Zone: 12 Area: 87 X: -9376.75 Y: 162.439 Z: 61.917618 Orientation: 1.5829303'),{map:0,zone:12,area:87,x:-9376.75,y:162.439,z:61.917618,orientation:1.5829303});
require('../../source/public/zone-selector.js');
class Group{constructor(){this.children=[];}append(o){this.children.push(o);}}
global.document={createElement:()=>new Group()};global.Option=class{constructor(text,value){this.text=text;this.value=value;}};
const select={value:'12',groups:[],replaceChildren(){this.groups=[];this.value='';},append(g){this.groups.push(g);},get options(){return this.groups.flatMap(g=>g.children);}};
globalThis.CSZoneSelector.populate(select,{12:{map_id:0,name:'Elwynn Forest'},40:{map_id:0,name:'Westfall'},1:{map_id:0,name:'Dun Morogh'},14:{map_id:1,name:'Durotar'},141:{map_id:1,name:'Teldrassil'}});
assert.deepEqual(select.groups.map(g=>g.label),['Eastern Kingdoms','Kalimdor']);
assert.deepEqual(select.options.map(o=>o.text),['Dun Morogh','Elwynn Forest','Westfall','Durotar','Teldrassil']);
assert.equal(select.value,'12');
console.log('GPS parsing and continent/alphabetical zone selection passed');
