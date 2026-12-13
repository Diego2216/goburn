(()=>{'use strict';const f=document.querySelector('.resend-form[data-cooldown]');if(f){let left=Number(f.dataset.cooldown);const b=f.querySelector('button'),s=f.querySelector('small');if(left>0&&b&&s){const until=Date.now()+left*1000;function tick(){left=Math.max(0,Math.ceil((until-Date.now())/1000));b.disabled=left>0;s.textContent=left?'Novo pedido em '+left+' s.':'';if(left)setTimeout(tick,1000)}tick()}}})();
(()=>{'use strict';
 document.querySelectorAll('[data-copy-target]').forEach(button=>{
   button.addEventListener('click',async()=>{
     const field=document.getElementById(button.dataset.copyTarget);
     const feedback=button.parentElement.querySelector('[data-copy-feedback]');
     if(!field)return;
     try{
       if(!navigator.clipboard)throw new Error('clipboard');
       await navigator.clipboard.writeText(field.value);
       if(feedback)feedback.textContent='Mensagem copiada.';
     }catch(e){field.focus();field.select();if(feedback)feedback.textContent='Texto selecionado. Copie com Ctrl+C.'}
   });
 });
 document.querySelectorAll('form[data-confirm]').forEach(form=>{
   form.addEventListener('submit',event=>{
     if(form.dataset.confirm&&!window.confirm(form.dataset.confirm))event.preventDefault();
   });
 });
 // Preserve clicked submitter name/value and avoid double POSTs.
 document.querySelectorAll('.workspace form[method="post"]').forEach(form=>{
   form.addEventListener('submit',event=>{
     if(event.defaultPrevented)return;
     if(form.dataset.submitting==='yes'){event.preventDefault();return;}
     form.dataset.submitting='yes';
     const b=event.submitter;
     if(b){b.setAttribute('aria-busy','true');b.dataset.originalText=b.textContent;setTimeout(()=>{if(form.dataset.submitting==='yes' && !event.defaultPrevented && document.visibilityState==='visible')b.textContent='Processando…'},0);}
   });
 });
 window.addEventListener('pageshow',()=>document.querySelectorAll('form[data-submitting]').forEach(form=>{delete form.dataset.submitting;form.querySelectorAll('[aria-busy]').forEach(b=>{b.removeAttribute('aria-busy');if(b.dataset.originalText)b.textContent=b.dataset.originalText;})}));
})();
