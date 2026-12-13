// Run against an extracted frontend with node --test path/to/qa/forms.test.mjs
import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {createContext, runInContext} from 'node:vm';

const scripts = ['motion','ui'].map(name=>readFileSync('public/assets/'+name+'.js','utf8'));
function setup({approved=true,reduced=false,slow=false}={}) {
  const flags=new Set(), pending=[], attrs=new Map();
  const button={dataset:{},textContent:'Salvar',value:'drafts',
    setAttribute:(k,v)=>attrs.set(k,v),removeAttribute:k=>attrs.delete(k)};
  const form=Object.assign(new EventTarget(),{
    dataset:{confirm:'Confirmar?'},classList:{add:k=>flags.add(k),remove:k=>flags.delete(k)},
    querySelectorAll:()=>attrs.has('aria-busy')?[button]:[]
  });
  const root={classList:{add(){}},dataset:{}};
  const window=Object.assign(new EventTarget(),{confirm:()=>approved});
  const document={documentElement:root,visibilityState:'visible',getElementById:()=>null,querySelector:()=>null,
    querySelectorAll:sel=>['form','form[data-confirm]','.workspace form[method="post"]','form[data-submitting]','.gb-submitting'].includes(sel)?[form]:[]};
  const context=createContext({window,document,navigator:{connection:{saveData:slow}},
    matchMedia:q=>({matches:q.includes('reduced-motion')&&reduced}),
    setTimeout:fn=>pending.push(fn)});
  for(const script of scripts)runInContext(script,context);
  return {flags,button,attrs,root,form,
    submit:()=>form.dispatchEvent(Object.assign(new Event('submit',{cancelable:true}),{submitter:button})),
    show:()=>window.dispatchEvent(new Event('pageshow')),
    flush:()=>pending.splice(0).forEach(fn=>fn())};
}
test('cancel leaves the form idle',()=>{
  const x=setup({approved:false});
  assert.equal(x.submit(),false); x.flush();
  assert.equal(x.form.dataset.submitting,undefined);
  assert.equal(x.flags.size,0); assert.equal(x.attrs.size,0);
});
test('submission preserves intent and prevents double submit',()=>{
  const x=setup(); assert.equal(x.submit(),true); assert.equal(x.submit(),false); x.flush();
  assert.equal(x.button.value,'drafts');assert.equal(x.attrs.get('aria-busy'),'true');
  assert.ok(x.flags.has('gb-submitting'));assert.equal(x.button.textContent,'Processando…');
});
test('back navigation resets feedback and permits a new action',()=>{
  const x=setup(); x.submit();x.flush();x.show();
  assert.equal(x.button.textContent,'Salvar');assert.equal(x.flags.size,0);
  assert.equal(x.attrs.size,0);assert.equal(x.submit(),true);
});
for(const option of ['reduced','slow'])test('no animation with '+option,()=>{
  const x=setup({[option]:true});assert.equal(x.submit(),true);x.flush();
  assert.equal(x.root.dataset.motion,'lite');assert.equal(x.flags.size,0);
});
test('returning before deferred feedback leaves button idle',()=>{
  const x=setup();x.submit();x.show();x.flush();
  assert.equal(x.flags.size,0);assert.equal(x.button.textContent,'Salvar');
});
