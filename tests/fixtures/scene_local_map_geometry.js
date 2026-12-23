/* Original Creation Studio contributions: Copyright (C) 2026 Christopher R. Prowse. */
const assert=require('node:assert/strict');
const m=require('../../source/public/scene-local-map.js');
const a={x:-9360.921096254307,y:186.36362730461497};
const zone={x1:-8800,x2:-10000,y1:1500,y2:-1500};
const close=(a,b)=>assert(Math.abs(a-b)<.00011);
for(const p of [a,{x:a.x+30,y:a.y},{x:a.x,y:a.y-40}]){
 const out=m.unproject(m.project(p,a,zone),a,zone);close(out.x,p.x);close(out.y,p.y);
}
assert.equal(m.project({x:a.x+10,y:a.y},a,zone).y,275);
assert.equal(m.project({x:a.x,y:a.y-10},a,zone).x,325);
assert(m.inside({x:a.x+30,y:a.y+40},a));
assert(m.inside({x:a.x+39,y:a.y+39},a));
assert(m.inside({x:a.x+60,y:a.y+80},a));
assert(!m.inside({x:a.x+101,y:a.y},a));
assert.equal(m.inspect(a,{x:a.x+40,y:a.y},a,zone),'');
assert.match(m.inspect(a,{x:a.x+41,y:a.y},a,zone),/exceeds/);
assert.match(m.inspect(a,{x:a.x+1,y:a.y},a,zone),/shorter/);
const from={x:-9365.69247057964,y:234.65908071769195},to={x:-9360.92,y:190.36};
assert(m.distance(from,to)>40);
const segments=m.split([{from,to}],a,zone);
assert.equal(segments.length,2);
assert.deepEqual(segments.at(-1),[to]);
assert(segments.every((s,i)=>!m.inspect(i?segments[i-1][0]:from,s[0],a,zone)));
const pair=m.split([{from:{x:a.x,y:a.y-45},to:{x:a.x,y:a.y+40}},{from:{x:a.x+4,y:a.y-45},to:{x:a.x+4,y:a.y+40}}],a,zone);
assert.equal(pair.length,3);
assert(pair.every(s=>m.distance(s[0],s[1])>=2));
assert.equal(m.split([{from:a,to:{x:a.x+101,y:a.y}}],a,zone),null);
assert.equal(m.split([{from:a,to:{x:a.x+20,y:a.y}}],a,zone),null);
assert.equal(m.split([{from:a,to:{x:a.x+42,y:a.y}},{from:{x:a.x,y:a.y+4},to:{x:a.x+1,y:a.y+4}}],a,zone),null);
assert.equal(m.split([{from:{x:a.x,y:a.y-30},to:{x:a.x,y:a.y+30}},{from:{x:a.x,y:a.y+30},to:{x:a.x,y:a.y-30}}],a,zone),null);
const extended=m.split([{from:{x:a.x-90,y:a.y},to:a}],a,zone);
assert.equal(extended.length,3);
close(extended.at(-1)[0].x,a.x);close(extended.at(-1)[0].y,a.y);
assert.equal(m.inspect({x:a.x+100,y:a.y},{x:a.x+60,y:a.y},a,zone),'');
assert.match(m.inspect(a,{x:a.x+101,y:a.y},a,zone),/100-yard/);
console.log('Scene local map geometry and 100-yard scene range checks passed.');
