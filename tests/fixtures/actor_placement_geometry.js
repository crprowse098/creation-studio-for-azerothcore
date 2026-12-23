'use strict';
const assert=require('node:assert/strict');
const m=require('../../source/public/actor-placement.js');
const close=(a,b)=>assert.ok(Math.abs(a-b)<1e-4,a+' != '+b);
const p=m.gps('You are outdoors\nMap: 0 (Eastern Kingdoms) Zone: 12 (Elwynn Forest) Area: 12\nX: -9085.746 Y: 309.68887 Z: 94.22346 Orientation: 2.907907\nZoneX: 35.315086 ZoneY: 49.519203');
assert.deepEqual(p,{map:0,zone:12,x:-9085.746,y:309.68887,z:94.22346,orientation:m.normalize(2.907907)});
assert.throws(()=>m.gps('ZoneX: 2 ZoneY: 3 Orientation: 1'));
assert.throws(()=>m.gps('Map: 0 X: 1 Y: -2 Z: 3 Orientation: 8'));
const a={x:-9085,y:309},z={x1:-8500,x2:-10000,y1:1500,y2:-1500};
for(const mode of ['local','close','zone']){
 const t=m.transform(z,a,mode), w={x:-9084.298,y:312.456};const xy=t.unproject(t.project(w));close(xy.x,w.x);close(xy.y,w.y);
 assert.ok(t.project({x:a.x+1,y:a.y}).y<t.project(a).y,'positive world X is up');
 assert.ok(t.project({x:a.x,y:a.y+1}).x<t.project(a).x,'positive world Y is left');
}
close(m.facing(a,{x:a.x+1,y:a.y}),0);
close(m.facing(a,{x:a.x,y:a.y+1}),Math.PI/2);
close(m.facing(a,{x:a.x-1,y:a.y}),Math.PI);
close(m.facing(a,{x:a.x,y:a.y-1}),3*Math.PI/2);
assert.equal(m.facing(a,a),null);
assert.equal(m.contains(a,z),true);
assert.equal(m.contains({x:0,y:0},z),false);
const wide=m.transform(z,a,'local');assert.equal(wide.project({x:a.x+100,y:a.y}).y,50);
const closeGrid=m.transform(z,a,'close');assert.equal(closeGrid.project({x:a.x+10,y:a.y}).y,250);
console.log('Actor placement geometry passed');
