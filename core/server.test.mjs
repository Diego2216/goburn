import test from 'node:test';
import assert from 'node:assert/strict';
import {probe,makeMonitor,createServer} from './server.mjs';
test('HTTP status and no redirects followed',async()=>{let opts;const r=await probe('test','https://example.invalid',async(u,o)=>{opts=o;return {status:302}});assert.equal(r.state,'redirect');assert.equal(opts.redirect,'manual');assert.equal(opts.method,'HEAD');});
test('network error sanitized',async()=>{const r=await probe('test','https://example.invalid',async()=>{throw Error('secret')});assert.equal(r.state,'unreachable');assert.equal(r.status,null);assert.ok(!JSON.stringify(r).includes('secret'));});
test('concurrent calls share one check per endpoint until the 60s boundary', async () => {
  const {receiptUrl} = await import('./receipt.mjs');
  const calls = [];
  let clock = 0;
  const monitor = makeMonitor(async url => {
    calls.push(url);
    return new Response(null, {status: url === receiptUrl ? 404 : 200});
  }, () => clock);
  const cycle = ['https://goburn.com.br/', 'https://goburn.com.br/login.php', receiptUrl].sort();
  const [first, second] = await Promise.all([monitor(), monitor()]);
  assert.deepEqual(first, second);
  assert.equal(first.state, 'review');
  assert.equal(first.production_version, 'unverified');
  assert.deepEqual([...calls].sort(), cycle);
  clock = 59999;
  assert.deepEqual(await monitor(), first);
  assert.deepEqual([...calls].sort(), cycle);
  clock = 60000;
  const [fresh, shared] = await Promise.all([monitor(), monitor()]);
  assert.deepEqual(fresh, shared);
  assert.notEqual(fresh.checked_at, first.checked_at);
  assert.deepEqual(calls.slice(3).sort(), cycle);
});

test('a different deployment keeps healthy HTTP checks in review', async () => {
  const {receiptUrl, expectedReceipt} = await import('./receipt.mjs');
  const receipt = expectedReceipt('b'.repeat(40));
  const monitor = makeMonitor(async url => url === receiptUrl
    ? Response.json({scope:'deploy_receipt_only', state:'recorded', receipt})
    : new Response(null, {status:200}), Date.now, 'a'.repeat(40));
  const data = await monitor();
  assert.equal(data.production_version, 'receipt_mismatch');
  assert.equal(data.state, 'review');
  assert.ok(!JSON.stringify(data).includes(receipt));
});
test('fixed routes, health, read-only and no arbitrary targets',async()=>{const server=createServer(async()=>({scope:'public_http_only'}));await new Promise(r=>server.listen(0,'127.0.0.1',r));try{const url='http://127.0.0.1:'+server.address().port;assert.equal((await fetch(url+'/healthz')).status,200);assert.equal((await fetch(url+'/api/status')).status,200);assert.equal((await fetch(url+'/api/status?url=http://localhost')).status,404);assert.equal((await fetch(url+'/api/status',{method:'POST'})).status,405);assert.equal((await fetch(url+'/')).status,200);}finally{await new Promise(r=>server.close(r));}});

test('matching receipt integrated without exposing expected commit',async()=>{const {expectedReceipt,receiptUrl}=await import('./receipt.mjs');const commit='a'.repeat(40);const m=makeMonitor(async(u)=>u===receiptUrl?new Response(JSON.stringify({scope:'deploy_receipt_only',state:'recorded',receipt:expectedReceipt(commit)}),{headers:{'content-type':'application/json'}}):new Response(null,{status:200}),Date.now,commit);const result=await m();assert.equal(result.state,'ok');assert.equal(result.production_version,'receipt_matches');assert.ok(!JSON.stringify(result).includes(commit));assert.ok(!JSON.stringify(result).includes(expectedReceipt(commit)));});
