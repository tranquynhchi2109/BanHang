/* Electro Premium — progressive enhancements, no client-side business logic. */
(() => {
  'use strict';
  const reduce=window.matchMedia('(prefers-reduced-motion: reduce)');
  const hero=document.querySelector('[data-ep-carousel]');
  if(hero){
    const slides=[...hero.querySelectorAll('[data-ep-slide]')];
    const dots=[...hero.querySelectorAll('[data-ep-dot]')];
    const pause=hero.querySelector('[data-ep-pause]');
    let index=0,manual=reduce.matches,hover=false,focus=false,timer=0;
    const show=(n)=>{
      index=(n+slides.length)%slides.length;
      slides.forEach((s,i)=>{s.hidden=i!==index;s.classList.remove('is-entering');if(i===index&&!reduce.matches){void s.offsetWidth;s.classList.add('is-entering');}});
      dots.forEach((d,i)=>d.setAttribute('aria-pressed',String(i===index)));
    };
    const sync=()=>{
      clearInterval(timer);
      if(!manual&&!hover&&!focus&&!document.hidden&&slides.length>1)timer=setInterval(()=>show(index+1),5500);
      if(pause){
        pause.setAttribute('aria-pressed',String(manual));
        pause.setAttribute('aria-label',manual?'Tiếp tục chuyển động':'Tạm dừng chuyển động');
        pause.querySelector('[data-pause-icon]').hidden=manual;
        pause.querySelector('[data-play-icon]').hidden=!manual;
      }
    };
    hero.querySelector('[data-ep-prev]')?.addEventListener('click',()=>{show(index-1);sync();});
    hero.querySelector('[data-ep-next]')?.addEventListener('click',()=>{show(index+1);sync();});
    dots.forEach((d,i)=>d.addEventListener('click',()=>{show(i);sync();}));
    pause?.addEventListener('click',()=>{manual=!manual;sync();});
    hero.addEventListener('pointerenter',()=>{hover=true;sync();});
    hero.addEventListener('pointerleave',()=>{hover=false;sync();});
    hero.addEventListener('focusin',()=>{focus=true;sync();});
    hero.addEventListener('focusout',e=>{if(!hero.contains(e.relatedTarget)){focus=false;sync();}});
    document.addEventListener('visibilitychange',sync);
    reduce.addEventListener?.('change',e=>{manual=e.matches;sync();});
    show(0);sync();
  }
  const filters=[...document.querySelectorAll('[data-ep-filter]')];
  const cards=[...document.querySelectorAll('[data-ep-category]')];
  filters.forEach(b=>b.addEventListener('click',()=>{
    const chosen=b.dataset.epFilter;
    filters.forEach(x=>{const active=x===b;x.classList.toggle('active',active);x.setAttribute('aria-pressed',String(active));});
    let visible=0;cards.forEach((c,i)=>{c.hidden=chosen==='all'?i>=10:c.dataset.epCategory!==chosen;if(!c.hidden)visible++;});
    const empty=document.querySelector('.ep-filter-empty');if(empty)empty.hidden=visible!==0;
  }));
  const mega=document.querySelector('.ep-mega');
  if(mega){
    document.addEventListener('click',e=>{if(!mega.contains(e.target))mega.open=false;});
    mega.addEventListener('keydown',e=>{if(e.key==='Escape'){mega.open=false;mega.querySelector('summary')?.focus();}});
  }
  const dialog=document.getElementById('ep-cart-dialog');
  if(dialog&&typeof dialog.showModal==='function'){
    document.querySelectorAll('[data-ep-cart]').forEach(a=>a.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||e.button!==0||a.dataset.cartRefresh==='1')return;e.preventDefault();if(!dialog.open)dialog.showModal();}));
    dialog.querySelector('[data-ep-close]')?.addEventListener('click',()=>dialog.close());
    dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close();});
  }
  document.querySelectorAll('[data-ep-password]').forEach(btn=>btn.addEventListener('click',()=>{
    const input=btn.parentElement.querySelector('input');if(!input)return;
    const visible=input.type==='password';input.type=visible?'text':'password';
    btn.setAttribute('aria-pressed',String(visible));btn.setAttribute('aria-label',visible?'Ẩn mật khẩu':'Hiện mật khẩu');
  }));
  const markMissing=img=>{
    if(!(img instanceof HTMLImageElement)||!img.hasAttribute('data-ep-photo')||!img.isConnected)return;
    const msg=document.createElement('span');msg.className='ep-media-missing';msg.textContent='Ảnh sản phẩm đang cập nhật';img.replaceWith(msg);
  };
  document.addEventListener('error',e=>markMissing(e.target),true);
  document.querySelectorAll('img[data-ep-photo]').forEach(img=>{if(img.complete&&img.naturalWidth===0)markMissing(img);});
})();

(() => {
  'use strict';
  const chat=document.getElementById('ep-chat-dialog');
  if(!chat||typeof chat.showModal!=='function')return;
  document.querySelectorAll('.ep-support').forEach(a=>a.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();if(!chat.open)chat.showModal();}));
  chat.querySelector('[data-chat-close]')?.addEventListener('click',()=>chat.close());
  const form=chat.querySelector('[data-ep-ai]');
  if(form)form.addEventListener('submit',async e=>{
    e.preventDefault();const out=form.querySelector('[data-ep-ai-answer]'),btn=form.querySelector('button');if(btn.disabled)return;
    btn.disabled=true;out.textContent='Đang tư vấn...';
    try{const r=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin'});const data=await r.json();out.textContent=data.ok?data.answer:(data.error||'AI hiện không khả dụng.');}
    catch(err){out.textContent='Không kết nối được AI. Hãy gửi yêu cầu hỗ trợ.';}
    finally{btn.disabled=false;}
  });
})();

(() => {
  'use strict';
  const key='banhang.retail.wishlist.v1',dialog=document.getElementById('ret-wish-dialog');
  let data={};try{const saved=JSON.parse(localStorage.getItem(key)||'{}');if(saved&&typeof saved==='object'&&!Array.isArray(saved))data=saved;}catch{}
  const update=()=>{document.querySelectorAll('[data-ret-wish]').forEach(b=>{const yes=Object.hasOwn(data,b.dataset.retWish);b.classList.toggle('saved',yes);b.setAttribute('aria-pressed',String(yes));});};
  const save=()=>{try{localStorage.setItem(key,JSON.stringify(data));}catch{}update();};
  const render=()=>{const list=dialog?.querySelector('[data-ret-wish-list]');if(!list)return;list.replaceChildren();const entries=Object.entries(data).filter(([id,v])=>/^\d+$/.test(id)&&v&&typeof v.name==='string');if(!entries.length){list.textContent='Chưa có sản phẩm yêu thích.';return;}entries.forEach(([id,v])=>{const row=document.createElement('div'),a=document.createElement('a'),b=document.createElement('button');a.textContent=v.name;a.href='index.php?page=product&id='+encodeURIComponent(id);b.textContent='Xóa';b.type='button';b.addEventListener('click',()=>{delete data[id];save();render();});row.append(a,b);list.append(row);});};
  document.querySelectorAll('[data-ret-wish]').forEach(b=>b.addEventListener('click',()=>{const id=b.dataset.retWish;if(Object.hasOwn(data,id))delete data[id];else data[id]={name:b.dataset.retName};save();}));
  document.querySelectorAll('[data-ret-wish-open]').forEach(b=>b.addEventListener('click',()=>{render();if(dialog&&!dialog.open)dialog.showModal();}));
  dialog?.querySelector('[data-ret-wish-close]')?.addEventListener('click',()=>dialog.close());update();
})();

(() => {
 'use strict';
 const account=document.querySelector('[data-ep-account]');if(!account)return;
 const trigger=account.querySelector('summary');
 const close=(focus=false)=>{if(!account.open)return;account.open=false;if(focus)trigger.focus();};
 document.addEventListener('click',e=>{if(!account.contains(e.target))close();});
 document.addEventListener('focusin',e=>{if(!account.contains(e.target))close();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&account.open){e.preventDefault();close(true);}});
 account.querySelector('[data-ret-wish-open]')?.addEventListener('click',()=>close());
})();
