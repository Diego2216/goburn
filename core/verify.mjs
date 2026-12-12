// One-shot verification. No listener, retries or background activity.
import {makeMonitor} from './server.mjs';
import {expectedReceipt} from './receipt.mjs';

const commit = process.env.EXPECTED_DEPLOY_COMMIT;
if (!expectedReceipt(commit)) {
  console.error('EXPECTED_DEPLOY_COMMIT must be a 40-character lowercase FTP commit SHA');
  process.exitCode = 2;
} else {
  const result = await makeMonitor(fetch, Date.now, commit)();
  console.log(JSON.stringify(result));
  process.exitCode = result.state === 'ok' ? 0 : 1;
}
