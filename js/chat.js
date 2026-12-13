(() => {
'use strict';
const root=document.querySelector('[data-bh-chat]');if(!root)return;
const panel=root.querySelector('.bh-chat-panel'),log=root.querySelector('[data-bh-log]'),quick=root.querySelector('[data-bh-quick]'),form=root.querySelector('[data-bh-form]'),input=form.querySelector('textarea'),send=form.querySelector('button'),csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
let ctx={};try{ctx=JSON.parse(root.dataset.context)}catch{}
const consent=root.querySelector('[data-bh-consent]');try{if(consent)consent.checked=sessionStorage.getItem('bh.chat.consent.'+root.dataset.surface+'.'+root.dataset.role)==='1';}catch{}consent?.addEventListener('change',()=>{try{sessionStorage.setItem('bh.chat.consent.'+root.dataset.surface+'.'+root.dataset.role,consent.checked?'1':'0')}catch{}});
let mode='chat',activeTicket=0,busy=false,loaded=false,latestQuestion='',lastRead=0;let threadSig='';const key='bh.chat.open.'+root.dataset.surface+'.'+root.dataset.role;
const api=async(op,fields={})=>{const body=new URLSearchParams({_csrf:csrf,action:'bh_chat',surface:root.dataset.surface,op,context:JSON.stringify(ctx),...fields});const r=await fetch(root.dataset.api,{method:'POST',body,credentials:'same-origin',cache:'no-store'});const d=await r.json();if(!r.ok||!d.ok)throw Error(d.error||'Không thể kết nối.');return d;};
const el=(tag,text,cls)=>{const n=document.createElement(tag);if(text!==undefined)n.textContent=text;if(cls)n.className=cls;return n;};
const url=(raw,img=false)=>{try{const u=new URL(raw,location.href);if(u.origin===location.origin&&['http:','https:'].includes(u.protocol))return u.href;if(img&&u.protocol==='https:'&&['images.samsung.com','cdsassets.apple.com','in.store.asus.com','www.sony.com.pe','cdn.tgdd.vn'].includes(u.hostname))return u.href;}catch{}return null;};
const bottom=()=>{log.scrollTop=log.scrollHeight};
const msg=(text,who='bot')=>{const n=el('div',text,'bh-chat-msg '+who);log.append(n);bottom();return n;};
const button=(text,fn)=>{const b=el('button',text);b.type='button';b.addEventListener('click',fn);return b;};
const link=(label,raw)=>{const u=url(raw);if(!u)return null;const a=el('a',label);a.href=u;return a;};
async function agentRequest(op,fields,controls){
    if(busy)return;
    busy=true;send.disabled=true;
    const buttons=controls?[...controls.querySelectorAll('button')]:[];
    buttons.forEach(b=>b.disabled=true);
    const wait=msg('Mình đang kiểm tra yêu cầu…');
    try{
        const d=await api(op,fields);wait.remove();
        if(controls&&op!=='agent_prepare')controls.remove();
        else buttons.forEach(b=>b.disabled=false);
        result(d.reply);
        if(d.reply.agent_cart_changed){
            const count=d.reply.agent_cart_count;
            if(Number.isInteger(count))for(const cart of document.querySelectorAll('[data-ep-cart]')){
                cart.setAttribute('aria-label','Giỏ hàng: '+count+' sản phẩm');
                cart.dataset.cartRefresh='1';
                const badge=cart.querySelector('.ep-count');if(badge)badge.textContent=String(count);
            }
            // The cart drawer and checkout still need a server-rendered refresh.
            const n=msg('Giỏ hàng đã được cập nhật trên máy chủ.');
            n.append(button('Làm mới trang',()=>location.reload()));
        }
    }catch(e){wait.remove();msg(e.message);buttons.forEach(b=>b.disabled=false);}
    finally{busy=false;send.disabled=false;}
}
function agentProductControls(p){
    const box=el('div',undefined,'bh-chat-agent-controls');
    const variant=el('select');variant.setAttribute('aria-label','Dung lượng');
    const variants=Object.keys(p.variants||{});
    if(variants.length>1){const opt=el('option','Chọn dung lượng');opt.value='';variant.append(opt);}
    for(const v of variants.length?variants:['BASE']){const opt=el('option',v==='BASE'?'Tiêu chuẩn':v);opt.value=v;variant.append(opt);}
    const qty=el('input');qty.type='number';qty.min='1';qty.max='20';qty.value='1';qty.setAttribute('aria-label','Số lượng');
    const add=button('Thêm vào giỏ',()=>{if(!variant.value||!qty.checkValidity()){msg('Bạn chọn dung lượng và số lượng hợp lệ nhé.');return;}agentRequest('agent_prepare',{kind:'add',product_id:String(p.id),variant:variant.value,qty:qty.value},box);});
    box.append(variant,qty,add);return box;
}
function agentCartControls(r){
    const box=el('div',undefined,'bh-chat-agent-controls');
    for(const line of r.agent_cart_lines||[]){
        const row=el('div',undefined,'bh-chat-agent-controls');row.style.flexBasis='100%';
        row.append(el('strong',line.name+(line.variant==='BASE'?'':' · '+line.variant)));
        if(line.error)row.append(el('small',line.error));
        if(line.price!==null)row.append(el('small',Number(line.price).toLocaleString('vi-VN')+' đ / sản phẩm'));
        const qty=el('input');qty.type='number';qty.min='1';qty.max='20';qty.value=String(line.qty);qty.setAttribute('aria-label','Số lượng '+line.name);
        const fields={kind:'cart_line',cart_key:line.key,cart_signature:r.agent_cart_signature};
        row.append(qty,button('Cập nhật',()=>{if(qty.checkValidity())agentRequest('agent_prepare',{...fields,qty:qty.value},row);else msg('Số lượng từ 1 đến 20.');}),button('Xóa',()=>agentRequest('agent_prepare',{...fields,qty:'0'},row)));
        box.append(row);
    }
    box.append(button('Làm mới giỏ',()=>agentRequest('agent_prepare',{kind:'cart_view'},box)));
    return box;
}
function agentConfirmation(r){
    const box=el('div',undefined,'bh-chat-agent-controls bh-chat-confirmation');
    const info=r.agent_confirmation;
    let ack=null;
    if(info.ack){const label=el('label');ack=el('input');ack.type='checkbox';label.append(ack,document.createTextNode(' '+info.ack));box.append(label);}
    const confirmButton=button(info.label||'Xác nhận',()=>agentRequest('agent_confirm',{token:info.token,ack:!ack||ack.checked?'1':'0'},box));
    if(ack){confirmButton.disabled=true;ack.addEventListener('change',()=>{confirmButton.disabled=!ack.checked;});}
    box.append(confirmButton,button('Bỏ qua',()=>agentRequest('agent_discard',{token:info.token},box)));
    return box;
}
function expireConfirmations(){for(const box of log.querySelectorAll('.bh-chat-confirmation')){box.replaceChildren(el('small','Bản xác nhận này đã được thay thế.'));box.classList.remove('bh-chat-confirmation');}}
function result(r,q=''){if(r.agent_confirmation)expireConfirmations();const n=msg(r.text||'Xin lỗi, mình chưa có câu trả lời. Bạn thử lại nhé.');if(r.source==='ai')n.append(el('small','Tư vấn AI','bh-chat-source'));if(r.source==='catalog')n.append(el('small','Dữ liệu danh mục','bh-chat-source'));if(r.source==='function_call')n.append(el('small','AI · Function Calling (chờ xác nhận)','bh-chat-source'));for(const p of r.products||[]){const a=link('',p.url);if(!a)continue;a.className='bh-chat-product';const src=url(p.image,true);if(src){const i=el('img');i.src=src;i.alt='';i.loading='lazy';i.addEventListener('error',()=>i.remove());a.append(i);}const info=el('div');info.append(el('strong',p.name),el('b',p.price_text),el('small',p.stock));const vs=Object.entries(p.variants||{});if(vs.length)info.append(el('small',vs.map(([v,x])=>v+': '+Number(x).toLocaleString('vi-VN')+' đ').join(' · ')));a.append(info);n.append(a);if(root.dataset.surface==='shop'&&p.stock==='Còn hàng')n.append(agentProductControls(p));}
for(const l of r.links||[]){const a=link(l.label,l.url);if(a)n.append(a);}
if(r.handoff&&root.dataset.role==='customer'&&q)n.append(button('Gửi câu hỏi này tới CSKH',()=>handoff(q)));
if(r.tickets)n.append(button('Xem yêu cầu hỗ trợ',()=>switchMode('tickets')));
if(r.agent_confirmation)n.append(agentConfirmation(r));
if(Array.isArray(r.agent_cart_lines))n.append(agentCartControls(r));
if(r.agent_payment_choice&&root.dataset.surface==='shop'){const box=el('div',undefined,'bh-chat-agent-controls');for(const [method,label] of [['COD','Đặt hàng COD'],['BANK','Đặt hàng VietQR']])box.append(button(label,()=>agentRequest('agent_prepare',{kind:'checkout',method},box)));n.append(box);}
bottom();}
function suggestions(){quick.replaceChildren();if(mode!=='chat')return;let qs=root.dataset.role==='admin'?['Tổng quan hôm nay','Doanh thu hôm nay','Tồn kho thấp','Liệt kê đơn chờ xác nhận','Liệt kê yêu cầu hỗ trợ']:ctx.page==='product'?['Sản phẩm này còn hàng không?','Thêm sản phẩm này vào giỏ','Có bản 256GB không?']:ctx.page==='order'?['Đơn này đến đâu rồi?','Mua lại đơn này','Hủy đơn này','Gặp nhân viên']:ctx.page==='cart'||ctx.page==='checkout'?['Kiểm tra giỏ hàng','Đặt hàng','Gặp nhân viên']:['Điện thoại dưới 10 triệu','Laptop dưới 15 triệu','Kiểm tra giỏ hàng','Gặp nhân viên'];for(const q of qs)quick.append(button(q,()=>ask(q)));}
async function load(){if(loaded)return;loaded=true;try{const d=await api('history');if(d.history.length){log.replaceChildren();for(const item of d.history){msg(item.q,'user');result(item.reply,item.q);}}if(d.pending)result(d.pending);}catch(e){msg(e.message);}suggestions();}
async function ask(q){if(busy||!q.trim())return;busy=true;send.disabled=true;expireConfirmations();latestQuestion=q;input.value='';msg(q,'user');const wait=msg('Mình đang tư vấn cho bạn…');try{const d=await api('ask',{question:q,allow_ai:root.querySelector('[data-bh-consent]')?.checked?'1':'0'});wait.remove();result(d.reply,q);}catch(e){wait.remove();msg(e.message);}finally{busy=false;send.disabled=false;}}
async function handoff(q){if(busy)return;if(!confirm('Gửi nội dung câu hỏi này tới bộ phận CSKH?'))return;busy=true;try{const d=await api('handoff',{question:q,request_id:crypto.randomUUID()});msg('Mình đã gửi yêu cầu #'+d.id+' tới bộ phận chăm sóc khách hàng. Nhân viên sẽ phản hồi sau khi tiếp nhận nhé.');await switchMode('tickets');}catch(e){msg(e.message);}finally{busy=false;}}
async function tickets(){const d=await api('tickets');log.replaceChildren();msg('Các yêu cầu hỗ trợ của bạn. Bạn có thể mở từng yêu cầu để xem phản hồi hoặc gửi thêm thông tin.');for(const t of d.tickets){const n=msg('#'+t.id+' · '+t.subject+' · '+(t.status==='OPEN'?'Chờ phản hồi':'Đã phản hồi'));n.append(button('Mở hội thoại',()=>thread(t.id)));}if(!d.tickets.length)msg('Chưa có yêu cầu nào.');}
async function thread(id){const d=await api('thread',{id:String(id)});const sig=JSON.stringify(d.messages);if(activeTicket===id&&threadSig===sig)return;threadSig=sig;activeTicket=id;log.replaceChildren();msg('Yêu cầu #'+id);for(const m of d.messages)msg(m.body,m.actor==='CUSTOMER'?'user':'bot');quick.replaceChildren(button('← Danh sách yêu cầu',()=>switchMode('tickets')));bottom();}
async function switchMode(next){mode=next;activeTicket=0;threadSig='';root.querySelectorAll('[data-bh-mode]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.bhMode===next)));log.replaceChildren();quick.replaceChildren();if(next==='chat'){loaded=false;msg('Mình có thể giúp gì cho bạn?');await load();}else{try{await tickets();}catch(e){msg(e.message);}}}
form.addEventListener('submit',async e=>{e.preventDefault();const q=input.value.trim();if(!q||busy)return;if(mode==='chat'){await ask(q);return;}if(!activeTicket){msg('Chọn một yêu cầu hoặc chuyển về Trợ lý để tạo yêu cầu mới.');return;}busy=true;send.disabled=true;try{await api('followup',{id:String(activeTicket),question:q,request_id:crypto.randomUUID()});input.value='';await thread(activeTicket);}catch(e){msg(e.message);}finally{busy=false;send.disabled=false;}});
root.querySelectorAll('[data-bh-mode]').forEach(b=>b.addEventListener('click',()=>{if(!busy)switchMode(b.dataset.bhMode);}));
function toggle(open){panel.hidden=!open;document.body.classList.toggle('bh-chat-checkout-open',open&&['cart','checkout','order'].includes(ctx.page));root.querySelector('.bh-chat-launch').setAttribute('aria-expanded',String(open));try{sessionStorage.setItem(key,open?'1':'0')}catch{}if(open){load();input.focus();}}
root.querySelectorAll('[data-bh-toggle]').forEach(b=>b.addEventListener('click',()=>toggle(panel.hidden)));
root.querySelector('[data-bh-reset]').addEventListener('click',async()=>{if(busy||!confirm('Xóa hội thoại trợ lý hiện tại? Yêu cầu CSKH vẫn được giữ.'))return;try{await api('reset');await switchMode('chat');}catch(e){msg(e.message);}});
try{if(sessionStorage.getItem(key)==='1')toggle(true)}catch{}
if(root.dataset.role==='customer')setInterval(async()=>{if(document.hidden||busy||panel.hidden)return;try{if(mode==='tickets'&&activeTicket)await thread(activeTicket);else if(mode==='tickets')await tickets();}catch{}},25000);
suggestions();
})();
