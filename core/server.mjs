import http from 'node:http';
import {checkReceipt} from './receipt.mjs';
import { pathToFileURL } from 'node:url';

const targets = Object.freeze([['home','https://goburn.com.br/'],['login','https://goburn.com.br/login.php']]);
export async function probe(name,url,request=fetch) {
  const start=Date.now();
  try {
    const response=await request(url,{method:'HEAD',redirect:'manual',signal:AbortSignal.timeout(5000),headers:{'User-Agent':'GoBurn-Core/1.0'}});
    const status=response.status;
    return {name,status,state:status>=200&&status<300?'ok':status>=300&&status<400?'redirect':'error',duration_ms:Date.now()-start};
  } catch {return {name,status:null,state:'unreachable',duration_ms:Date.now()-start};}
}
export function makeMonitor(request=fetch,now=Date.now,expectedCommit='') {
  let cached=null, pending=null;
  return async function monitor() {
    if(cached&&now()-cached.time<60000)return cached.data;
    if(!pending)pending=Promise.all([Promise.all(targets.map(([n,u])=>probe(n,u,request))),checkReceipt(expectedCommit,request)]).then(([checks,receipt])=>{
      const data={scope:'public_http_only',checked_at:new Date(now()).toISOString(),state:checks.every(x=>x.state==='ok')&&receipt.state==='receipt_matches'?'ok':'review',checks,production_version:receipt.state,database:'not_checked',billing:'not_checked'};
      cached={time:now(),data};return data;
    }).finally(()=>{pending=null;});
    return pending;
  };
}
const monitor=makeMonitor(fetch,Date.now,process.env.EXPECTED_DEPLOY_COMMIT||'');
const page='<!doctype html><html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>GoBurn Core</title><style>body{background:#090909;color:#fff;font:16px system-ui;margin:0;padding:32px}main{max-width:760px;margin:auto}h1{color:#fa1839}pre{white-space:pre-wrap;overflow-wrap:anywhere;background:#171717;padding:24px;border:1px solid #444;border-radius:10px}a{color:#ff7589}</style><main><h1>GOBURN CORE</h1><p>Diagnóstico de engenharia · somente leitura · zero dependências externas</p><p>Verificação HTTP pública sob demanda. Compara recibo de publicação quando configurado; não confirma integridade, banco, assinaturas ou autenticação.</p><p><a href="/api/status">Consultar status JSON</a> · <a href="/healthz">Health do Core</a></p><p>Sem sincronização contínua, dados de clientes ou execução remota de comandos.</p></main></html>';
export function createServer(check=monitor) {
 return http.createServer(async(req,res)=>{
  res.setHeader('Cache-Control','no-store');
  res.setHeader('X-Content-Type-Options','nosniff');
  res.setHeader('X-Robots-Tag','noindex, nofollow');
  res.setHeader('Content-Security-Policy',"default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'");
  const send=(code,value,type='application/json; charset=utf-8')=>{res.writeHead(code,{'Content-Type':type});res.end(req.method==='HEAD'?undefined:typeof value==='string'?value:JSON.stringify(value));};
  if(!['GET','HEAD'].includes(req.method)){res.setHeader('Allow','GET, HEAD');return send(405,{error:'method_not_allowed'});}
  if(req.url==='/healthz')return send(200,{ok:true,service:'goburn-core',version:'0.2.0'});
  if(req.url==='/')return send(200,page,'text/html; charset=utf-8');
  if(req.url==='/api/status'){try{return send(200,await check());}catch{return send(503,{error:'check_failed'});}}
  return send(404,{error:'not_found'});
 });
}
if(process.argv[1]&&import.meta.url===pathToFileURL(process.argv[1]).href){
 const server=createServer();server.listen(Number(process.env.PORT||3000),'0.0.0.0',()=>console.log('GoBurn Core ready'));
}
