import {createHash} from 'node:crypto';
export const receiptUrl='https://goburn.com.br/deploy-status.php';
export function expectedReceipt(commit){
 if(typeof commit!=='string'||!/^[a-f0-9]{40}$/.test(commit))return null;
 return createHash('sha256').update(commit).digest('hex').slice(0,24);
}
export async function checkReceipt(commit,request=fetch){
 const expected=expectedReceipt(commit);
 const result=(state)=>({state,scope:'deploy_receipt_only'});
 try{
  const response=await request(receiptUrl,{method:'GET',redirect:'manual',signal:AbortSignal.timeout(5000),headers:{Accept:'application/json'}});
  if(response.status!==200||!/^application\/json(?:\s*;|$)/i.test(response.headers.get('content-type')||'')){await response.body?.cancel();return result('unverified');}
  const reader=response.body.getReader();let size=0;const chunks=[];
  try{while(true){const {done,value}=await reader.read();if(done)break;size+=value.length;if(size>1024){await reader.cancel();return result('unverified');}chunks.push(value);}}finally{reader.releaseLock();}
  const data=JSON.parse(Buffer.concat(chunks).toString('utf8'));
  if(!data||data.scope!=='deploy_receipt_only'||data.state!=='recorded'||typeof data.receipt!=='string'||!/^[a-f0-9]{24}$/.test(data.receipt))return result('unverified');
  return result(!expected?'recorded_without_expected':data.receipt===expected?'receipt_matches':'receipt_mismatch');
 }catch{return result('unverified');}
}
