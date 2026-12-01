(() => {
'use strict';
const root=document.querySelector('[data-bh-chat]');if(!root)return;
const panel=root.querySelector('.bh-chat-panel'),log=root.querySelector('[data-bh-log]'),quick=root.querySelector('[data-bh-quick]'),form=root.querySelector('[data-bh-form]'),input=form.querySelector('textarea'),send=form.querySelector('button'),csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
let ctx={};try{ctx=JSON.parse(root.dataset.context)}catch{}
let mode='chat',activeTicket=0,busy=false,loaded=false,latestQuestion='',lastRead=0;const key='bh.chat.open.'+root.dataset.surface+'.'+root.dataset.role;
const api=async(op,fields={})=>{const body=new URLSearchParams({_csrf:csrf,action:'bh_chat',surface:root.dataset.surface,op,context:JSON.stringify(ctx),...fields});const r=await fetch(root.dataset.api,{method:'POST',body,credentials:'same-origin',cache:'no-store'});const d=await r.json();if(!r.ok||!d.ok)throw Error(d.error||'Không thể kết nối.');return d;};
const el=(tag,text,cls)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;};
const url=(raw,img=false)=>{try{const u=new URL(raw,location.href);if(u.origin===location.origin&&['http:','https:'].includes(u.protocol))return u.href;if(img&&u.protocol==='https:'&&['images.samsung.com','cdsassets.apple.com','in.store.asus.com','www.sony.com.pe','cdn.tgdd.vn'].includes(u.hostname))return u.href;}catch{}return null;};
const bottom=()=>{log.scrollTop=log.scrollHeight};
const msg=(text,who='bot')=>{const n=el('div',text,'bh-chat-msg '+who);log.append(n);bottom();return n;};
const button=(text,fn)=>{const b=el('button',text);b.type='button';b.addEventListener('click',fn);return b;};
const link=(label,raw)=>{const u=url(raw);if(!u)return null;const a=el('a',label);a.href=u;return a;};
function result(r,q=''){const n=msg(r.text||'Chưa có phản hồi.');for(const p of r.products||[]){const a=link('',p.url);if(!a)continue;a.className='bh-chat-product';const src=url(p.image,true);if(src){const i=el('img');i.src=src;i.alt='';i.loading='lazy';i.addEventListener('error',()=>i.remove());a.append(i);}const info=el('div');info.append(el('strong',p.name),el('b',p.price_text),el('small',p.stock));const vs=Object.entries(p.variants||{});if(vs.length)info.append(el('small',vs.map(([v,x])=>v+': '+Number(x).toLocaleString('vi-VN')+' đ').join(' · ')));a.append(info);n.append(a);}
for(const l of r.links||[]){const a=link(l.label,l.url);if(a)n.append(a);}
if(r.handoff&&root.dataset.role==='customer'&&q)n.append(button('Gửi câu hỏi này tới CSKH',()=>handoff(q)));
if(r.tickets)n.append(button('Xem yêu cầu hỗ trợ',()=>switchMode('tickets')));
bottom();}
function suggestions(){quick.replaceChildren();if(mode!=='chat')return;let qs=root.dataset.role==='admin'?['Tổng quan hôm nay','Doanh thu hôm nay','Tồn kho thấp','Đơn chờ xử lý']:ctx.page==='product'?['Sản phẩm này còn hàng không?','Sản phẩm này giá bao nhiêu?','Có bản 256GB không?']:ctx.page==='order'?['Đơn này đến đâu rồi?','Tôi có thể hủy đơn này không?','Gặp nhân viên']:ctx.page==='cart'||ctx.page==='checkout'?['Kiểm tra giỏ hàng','Thanh toán COD hay VietQR?','Gặp nhân viên']:['Điện thoại dưới 10 triệu','Laptop dưới 15 triệu','Gặp nhân viên'];for(const q of qs)quick.append(button(q,()=>ask(q)));}
async function load(){if(loaded)return;loaded=true;try{const d=await api('history');if(d.history.length){log.replaceChildren();for(const item of d.history){msg(item.q,'user');result(item.reply,item.q);}}}catch(e){msg(e.message);}suggestions();}
async function ask(q){if(busy||!q.trim())return;busy=true;send.disabled=true;latestQuestion=q;input.value='';msg(q,'user');const wait=msg('Đang tra cứu…');try{const d=await api('ask',{question:q});wait.remove();result(d.reply,q);}catch(e){wait.remove();msg(e.message);}finally{busy=false;send.disabled=false;}}
async function handoff(q){if(busy)return;if(!confirm('Gửi nội dung câu hỏi này tới bộ phận CSKH?'))return;busy=true;try{const d=await api('handoff',{question:q,request_id:crypto.randomUUID()});msg('Đã gửi yêu cầu #'+d.id+'. Đang chờ Admin phản hồi.');await switchMode('tickets');}catch(e){msg(e.message);}finally{busy=false;}}
async function tickets(){const d=await api('tickets');log.replaceChildren();msg('Yêu cầu CSKH của bạn. Phản hồi không phải chat trực tiếp với nhân viên.');for(const t of d.tickets){const n=msg('#'+t.id+' · '+t.subject+' · '+(t.status==='OPEN'?'Chờ phản hồi':'Đã phản hồi'));n.append(button('Mở hội thoại',()=>thread(t.id)));}if(!d.tickets.length)msg('Chưa có yêu cầu nào.');}
async function thread(id){const d=await api('thread',{id:String(id)});activeTicket=id;log.replaceChildren();msg('Yêu cầu #'+id);for(const m of d.messages)msg(m.body,m.actor==='CUSTOMER'?'user':'bot');quick.replaceChildren(button('← Danh sách yêu cầu',()=>switchMode('tickets')));bottom();}
async function switchMode(next){mode=next;activeTicket=0;root.querySelectorAll('[data-bh-mode]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.bhMode===next)));log.replaceChildren();quick.replaceChildren();if(next==='chat'){loaded=false;msg('Mình có thể giúp gì cho bạn?');await load();}else{try{await tickets();}catch(e){msg(e.message);}}}
form.addEventListener('submit',async e=>{e.preventDefault();const q=input.value.trim();if(!q||busy)return;if(mode==='chat'){await ask(q);return;}if(!activeTicket){msg('Chọn một yêu cầu hoặc chuyển về Trợ lý để tạo yêu cầu mới.');return;}busy=true;send.disabled=true;try{await api('followup',{id:String(activeTicket),question:q,request_id:crypto.randomUUID()});input.value='';await thread(activeTicket);}catch(e){msg(e.message);}finally{busy=false;send.disabled=false;}});
root.querySelectorAll('[data-bh-mode]').forEach(b=>b.addEventListener('click',()=>{if(!busy)switchMode(b.dataset.bhMode);}));
function toggle(open){panel.hidden=!open;root.querySelector('.bh-chat-launch').setAttribute('aria-expanded',String(open));try{sessionStorage.setItem(key,open?'1':'0')}catch{}if(open){load();input.focus();}}
root.querySelectorAll('[data-bh-toggle]').forEach(b=>b.addEventListener('click',()=>toggle(panel.hidden)));
root.querySelector('[data-bh-reset]').addEventListener('click',async()=>{if(busy||!confirm('Xóa hội thoại trợ lý hiện tại? Yêu cầu CSKH vẫn được giữ.'))return;try{await api('reset');await switchMode('chat');}catch(e){msg(e.message);}});
try{if(sessionStorage.getItem(key)==='1')toggle(true)}catch{}
if(root.dataset.role==='customer')setInterval(async()=>{if(document.hidden||busy||panel.hidden)return;try{if(mode==='tickets'&&activeTicket)await thread(activeTicket);else if(mode==='tickets')await tickets();}catch{}},25000);
suggestions();
})();
