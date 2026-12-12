import test from 'node:test';
import assert from 'node:assert/strict';
import {spawnSync} from 'node:child_process';
import {fileURLToPath} from 'node:url';
import {expectedReceipt} from './receipt.mjs';

const commit = 'a'.repeat(40);
for (const [scenario, code, state] of [
  ['missing', 2, null], ['match', 0, 'receipt_matches'],
  ['different', 1, 'receipt_mismatch'], ['offline', 1, 'unverified']
]) {
  test('one-shot monitor: '+scenario, () => {
    const receipt = expectedReceipt(scenario === 'different' ? 'b'.repeat(40) : commit);
    const mock = `globalThis.fetch = async (url, options) => {
      if ('${scenario}' === 'offline') throw Error('private-error');
      if (options.method === 'HEAD') return new Response(null,{status:200});
      return Response.json({scope:'deploy_receipt_only',state:'recorded',receipt:'${receipt}'});
    }`;
    const run = spawnSync(process.execPath, [
      '--import', 'data:text/javascript,'+encodeURIComponent(mock),
      fileURLToPath(new URL('./verify.mjs', import.meta.url))
    ], {env:{EXPECTED_DEPLOY_COMMIT:scenario==='missing'?'':commit}, encoding:'utf8',timeout:8000});
    assert.equal(run.status, code, run.stderr);
    if (!state) assert.equal(run.stdout, '');
    else assert.equal(JSON.parse(run.stdout).production_version, state);
    for (const value of [commit, receipt, 'private-error']) assert.ok(!(run.stdout+run.stderr).includes(value));
  });
}
