(() => {
'use strict';
const root=document.querySelector('[data-bh-chat]');if(!root)return;
const panel=root.querySelector('.bh-chat-panel'),log=root.querySelector('[data-bh-log]'),quick=root.querySelector('[data-bh-quick]'),form=root.querySelector('[data-bh-form]'),input=form.querySelector('textarea'),send=form.querySelector('button'),csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
let ctx={};try{ctx=JSON.parse(root.dataset.context)}catch{}
const consent=root.querySelector('[data-bh-consent]');try{if(consent)consent.checked=sessionStorage.getItem('bh.chat.consent.'+root.dataset.surface+'.'+root.dataset.role)==='1';}catch{}consent?.addEventListener('change',()=>{try{sessionStorage.setItem('bh.chat.consent.'+root.dataset.surface+'.'+root.dataset.role,consent.checked?'1':'0')}catch{}});
let mode='chat',activeTicket=0,busy=false,loaded=false,latestQuestion='',lastRead=0;let threadSig='',listSig='',activeStatus='',supportRead=0,polling=false;const key='bh.chat.open.'+root.dataset.surface+'.'+root.dataset.role;
const api=async(op,fields={})=>{const body=new URLSearchParams({_csrf:csrf,action:'bh_chat',surface:root.dataset.surface,op,context:JSON.stringify(ctx),...fields});const r=await fetch(root.dataset.api,{method:'POST',body,credentials:'same-origin',cache:'no-store'});let d;try{d=await r.json()}catch{throw Error('Kết nối chưa rõ kết quả. Kiểm tra trạng thái trước khi gửi lại.')}if(!r.ok||!d.ok)throw Error(d.error||'Không thể kết nối.');return d;};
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
        if(mode==='tickets'&&d.reply.support_ticket_id){threadSig='';await thread(Number(d.reply.support_ticket_id));}
        if(d.reply.agent_cart_changed){
            const count=d.reply.agent_cart_count;
            if(Number.isInteger(count))for(const cart of document.querySelectorAll('[data-ep-cart]')){
                cart.setAttribute('aria-label','Giỏ hàng: '+count+' sản phẩm');
                cart.dataset.cartRefresh='1';
                const badge=cart.querySelector('.ep-count');if(badge)badge.textContent=String(count);
            }
            if(d.reply.agent_cart_snapshot)refreshMiniCart(d.reply.agent_cart_snapshot);
            const n=msg('Giỏ hàng đã được cập nhật trên máy chủ.');
            if(['cart','checkout'].includes(ctx.page))n.append(button('Làm mới trang giỏ / thanh toán',()=>location.reload()));
        }
    }catch(e){wait.remove();const n=msg(e.message);buttons.forEach(b=>b.disabled=false);
        if(controls?.classList.contains('bh-chat-confirmation')){const ack=controls.querySelector('input[type=checkbox]');const confirmBtn=Array.from(controls.children).find(x=>x.tagName==='BUTTON');if(confirmBtn&&ack)confirmBtn.disabled=!ack.checked||ack.disabled;}
        n.append(button('Kiểm tra trạng thái trên máy chủ',async()=>{if(busy)return;busy=true;try{const d=await api('history');expireConfirmations();if(d.pending)result(d.pending);else msg('Máy chủ không còn bản xác nhận. Kiểm tra giỏ, đơn hàng hoặc lịch sử thao tác trước khi thực hiện lại.');}catch(err){msg(err.message);}finally{busy=false;}}));
    }
    finally{busy=false;supportInput();}
}
function refreshMiniCart(snapshot){
    const dialog=document.querySelector('#ep-cart-dialog'),items=dialog?.querySelector('.ep-drawer-items'),foot=dialog?.querySelector('footer');
    if(!items||!foot)return;
    items.replaceChildren();let total=0,valid=true;
    for(const l of snapshot.lines){const row=el('div',undefined,'ep-drawer-item');const body=el('div');const title=el('strong');title.append(link(l.name,l.url)||l.name);body.append(title,el('small',l.variant+' · SL: '+l.qty));if(l.error||l.price===null){valid=false;body.append(el('small',l.error||'Chưa có giá'));}else{total+=l.price*l.qty;body.append(el('b',Number(l.price*l.qty).toLocaleString('vi-VN')+' ₫'));}row.append(body);items.append(row);}
    if(!snapshot.lines.length)items.append(el('p','Giỏ hàng đang trống','empty-state'));
    foot.replaceChildren();const summary=el('div');summary.append(el('strong','Tạm tính'),el('strong',valid?total.toLocaleString('vi-VN')+' ₫':'Chưa thể tính'));foot.append(summary);
    const cart=link('Xem giỏ hàng',snapshot.cart_url);if(cart){cart.className='button full';foot.append(cart);}
    if(snapshot.valid&&snapshot.lines.length){const checkout=link('Thanh toán',snapshot.checkout_url);if(checkout){checkout.className='button ep-orange full';foot.append(checkout);}}
    for(const a of document.querySelectorAll('[data-ep-cart]'))delete a.dataset.cartRefresh;
}
function agentProductControls(p){
    const box=el('div',undefined,'bh-chat-agent-controls');
    const variant=el('select');variant.setAttribute('aria-label','Dung lượng');
    const variants=Object.keys(p.variants||{});
    if(variants.length>1){const opt=el('option','Chọn dung lượng');opt.value='';variant.append(opt);}
    for(const v of variants.length?variants:['BASE']){const opt=el('option',v==='BASE'?'Tiêu chuẩn':v);opt.value=v;variant.append(opt);}
    const qty=el('input');qty.type='number';qty.min='1';qty.max='20';qty.value='1';qty.setAttribute('aria-label','Số lượng');
    const add=button('Thêm vào giỏ',()=>{if(!variant.value||!qty.checkValidity()){msg('Bạn chọn dung lượng và số lượng hợp lệ nhé.');return;}agentRequest('agent_prepare',{kind:'add',product_id:String(p.id),variant:variant.value,qty:qty.value},box);});
    box.append(variant,qty,add);
    box.append(button('Mua ngay',()=>{if(!variant.value||!qty.checkValidity()){msg('Bạn chọn dung lượng và số lượng hợp lệ nhé.');return;}agentRequest('agent_prepare',{kind:'buy_now',product_id:String(p.id),variant:variant.value,qty:qty.value},box);}));
    return box;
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
    box.append(button('Làm mới giỏ',()=>agentRequest('agent_prepare',{kind:'cart_view'},box)));if(r.agent_cart_lines?.length)box.append(button('Xóa toàn bộ giỏ',()=>ask('Xóa toàn bộ giỏ hàng')));
    return box;
}
function checkoutEditor(r,box,confirmButton,ack){
    const draft=r.agent_checkout_draft,info=r.agent_confirmation;
    const details=el('details',undefined,'bh-chat-draft');
    const summary=el('summary','Chỉnh sửa bản nháp đơn hàng');details.append(summary);
    const fields={};
    for(const [key,label,max] of [['name','Người nhận',160],['phone','Số điện thoại',25],['address','Địa chỉ giao hàng',500],['note','Ghi chú giao hàng',500]]){
        const wrap=el('label',label);const field=el(key==='address'||key==='note'?'textarea':'input');field.maxLength=max;field.value=draft.shipping[key]||'';field.setAttribute('aria-label',label);if(key==='phone')field.type='tel';wrap.append(field);fields[key]=field;details.append(wrap);
    }
    const pay=el('select');pay.setAttribute('aria-label','Phương thức thanh toán');for(const [value,label] of [['COD','COD · Khi nhận hàng'],['BANK','VietQR · Chuyển khoản']]){const o=el('option',label);o.value=value;pay.append(o);}pay.value=draft.shipping.payment;fields.payment=pay;details.append(pay);
    const rows=[];
    for(const line of draft.lines){
        const row=el('div',undefined,'bh-chat-draft-row');row.append(el('strong',line.name),el('small',Number(line.price).toLocaleString('vi-VN')+' ₫ / sản phẩm'));
        const variant=el('select');variant.setAttribute('aria-label','Dung lượng '+line.name);for(const v of line.variants||[line.variant]){const o=el('option',v==='BASE'?'Tiêu chuẩn':v);o.value=v;variant.append(o);}variant.value=line.variant;
        const qty=el('input');qty.type='number';qty.min='0';qty.max='20';qty.value=String(line.qty);qty.setAttribute('aria-label','Số lượng đơn '+line.name);
        row.append(variant,qty,button('Bỏ khỏi đơn',()=>{qty.value='0';qty.dispatchEvent(new Event('input',{bubbles:true}));}));rows.push({key:line.key,qty,variant});details.append(row);
    }
    details.append(el('small','Lưu bản nháp để máy chủ tính lại giá. 0 = bỏ dòng. Nếu đổi danh sách sản phẩm, giỏ gốc được giữ nguyên.'));
    let dirty=false;const mark=()=>{dirty=true;if(ack){ack.checked=false;ack.disabled=true;}confirmButton.disabled=true;};
    details.addEventListener('change',mark);details.addEventListener('input',mark);
    details.append(button('Lưu bản nháp và tính lại',()=>{
        if(rows.some(x=>!x.qty.checkValidity()||!x.variant.value)){msg('Kiểm tra dung lượng và số lượng (0–20).');return;}
        const edit={shipping:Object.fromEntries(Object.entries(fields).map(([k,v])=>[k,v.value])),lines:rows.map(x=>({key:x.key,variant:x.variant.value,qty:Number(x.qty.value)}))};
        agentRequest('agent_checkout_edit',{token:info.token,draft:JSON.stringify(edit)},box);
    }));
    if(!draft.ready){details.open=true;if(ack)ack.disabled=true;confirmButton.disabled=true;}
    box.prepend(details);
    // A failed save must never enable confirmation of the older form's values.
    box.addEventListener('click',e=>{if(dirty&&e.target===confirmButton){e.stopImmediatePropagation();e.preventDefault();}},true);
}
function comparisonTable(data){
    const wrap=el('div',undefined,'bh-chat-compare');wrap.setAttribute('tabindex','0');wrap.setAttribute('aria-label','Bảng so sánh sản phẩm, cuộn ngang nếu cần');
    const table=el('table');const head=el('tr');head.append(el('th','Tiêu chí'));for(const col of data.columns)head.append(el('th',col));const thead=el('thead');thead.append(head);table.append(thead);
    const tbody=el('tbody');for(const row of data.rows){const tr=el('tr');tr.append(el('th',row.label));for(const v of row.values)tr.append(el('td',String(v??'Chưa có dữ liệu')));tbody.append(tr);}table.append(tbody);wrap.append(table);return wrap;
}
async function actionHistory(){
    if(busy)return;busy=true;try{const d=await api('action_history');const n=msg('Lịch sử thao tác trong phiên hiện tại');const labels={preparing:'Đang chuẩn bị',pending:'Chờ xác nhận',confirmed:'Đã xác nhận',executing:'Đang thực hiện',success:'Thành công',failed:'Thất bại',discarded:'Đã bỏ qua',replaced:'Đã thay thế',expired:'Hết hạn'};for(const a of d.actions){n.append(el('small',new Date(a.updated_at*1000).toLocaleString('vi-VN')+' · '+a.type+' · '+(labels[a.status]||a.status),'bh-chat-action-row'));}if(!d.actions.length)n.append(el('small','Chưa có thao tác.'));}catch(e){msg(e.message);}finally{busy=false;}
}
function agentConfirmation(r){
    const box=el('div',undefined,'bh-chat-agent-controls bh-chat-confirmation');
    const info=r.agent_confirmation;
    let ack=null;
    if(info.ack){const label=el('label');ack=el('input');ack.type='checkbox';label.append(ack,document.createTextNode(' '+info.ack));box.append(label);}
    const confirmButton=button(info.label||'Xác nhận',()=>agentRequest('agent_confirm',{token:info.token,ack:!ack||ack.checked?'1':'0'},box));
    if(ack){confirmButton.disabled=true;ack.addEventListener('change',()=>{confirmButton.disabled=!ack.checked;});}
    box.append(confirmButton,button('Bỏ qua',()=>agentRequest('agent_discard',{token:info.token},box)));
    if(r.agent_checkout_draft)checkoutEditor(r,box,confirmButton,ack);
    return box;
}
function expireConfirmations(){for(const box of log.querySelectorAll('.bh-chat-confirmation')){box.replaceChildren(el('small','Bản xác nhận này đã được thay thế.'));box.classList.remove('bh-chat-confirmation');}}
function result(r,q=''){if(r.agent_confirmation)expireConfirmations();const n=msg(r.text||'Xin lỗi, mình chưa có câu trả lời. Bạn thử lại nhé.');if(r.source==='ai')n.append(el('small','Tư vấn AI','bh-chat-source'));if(r.source==='catalog')n.append(el('small','Dữ liệu danh mục','bh-chat-source'));if(r.comparison)n.append(comparisonTable(r.comparison));for(const o of r.agent_orders||[]){const card=el('div',undefined,'bh-chat-order');card.append(el('strong',o.code+' · '+o.status),el('small',o.total+' · '+o.payment));for(const h of o.timeline||[])card.append(el('small',h.at+' · '+h.status,'bh-chat-timeline'));const a=link('Xem đơn / VietQR chính thức',o.url);if(a)card.append(a);n.append(card);}if(r.source==='function_call')n.append(el('small','AI · Function Calling','bh-chat-source'));for(const p of r.products||[]){const a=link('',p.url);if(!a)continue;a.className='bh-chat-product';const src=url(p.image,true);if(src){const i=el('img');i.src=src;i.alt='';i.loading='lazy';i.addEventListener('error',()=>i.remove());a.append(i);}const info=el('div');info.append(el('strong',p.name),el('b',p.price_text),el('small',p.stock));const vs=Object.entries(p.variants||{});if(vs.length)info.append(el('small',vs.map(([v,x])=>v+': '+Number(x).toLocaleString('vi-VN')+' đ').join(' · ')));a.append(info);n.append(a);if(root.dataset.surface==='shop'&&p.stock==='Còn hàng')n.append(agentProductControls(p));}
for(const l of r.links||[]){const a=link(l.label,l.url);if(a)n.append(a);}
if(r.handoff&&root.dataset.role==='customer'&&q)n.append(button('Gửi câu hỏi này tới CSKH',()=>handoff(q)));
if(r.support_ticket_id)n.append(button('Mở yêu cầu #'+r.support_ticket_id,async()=>{await switchMode('tickets');await thread(r.support_ticket_id);}));else if(r.tickets)n.append(button('Xem yêu cầu hỗ trợ',()=>switchMode('tickets')));
if(r.agent_confirmation)n.append(agentConfirmation(r));
if(Array.isArray(r.agent_cart_lines))n.append(agentCartControls(r));
if(r.agent_payment_choice&&root.dataset.surface==='shop'){const box=el('div',undefined,'bh-chat-agent-controls');for(const [method,label] of [['COD','Đặt hàng COD'],['BANK','Đặt hàng VietQR']])box.append(button(label,()=>agentRequest('agent_prepare',{kind:'checkout',method},box)));n.append(box);}
bottom();}
function suggestions(){quick.replaceChildren();if(mode!=='chat')return;let qs=root.dataset.role==='admin'?['Tổng quan hôm nay','Doanh thu hôm nay','Tồn kho thấp','Liệt kê đơn chờ xác nhận','Liệt kê yêu cầu hỗ trợ']:ctx.page==='product'?['Sản phẩm này còn hàng không?','Thêm sản phẩm này vào giỏ','Có bản 256GB không?']:ctx.page==='order'?['Đơn này đến đâu rồi?','Mua lại đơn này','Hủy đơn này','Gặp nhân viên']:ctx.page==='cart'||ctx.page==='checkout'?['Kiểm tra giỏ hàng','Đặt hàng','Gặp nhân viên']:['Điện thoại dưới 10 triệu','Laptop dưới 15 triệu','Kiểm tra giỏ hàng','Gặp nhân viên'];for(const q of qs)quick.append(button(q,()=>ask(q)));quick.append(button('Lịch sử thao tác',actionHistory));}
async function load(){if(loaded)return;loaded=true;try{const d=await api('history');if(d.history.length){log.replaceChildren();for(const item of d.history){msg(item.q,'user');result(item.reply,item.q);}}if(d.pending)result(d.pending);}catch(e){loaded=false;msg(e.message);}suggestions();}
async function ask(q){if(busy||!q.trim())return;busy=true;send.disabled=true;expireConfirmations();latestQuestion=q;input.value='';msg(q,'user');const wait=msg('Mình đang tư vấn cho bạn…');try{const d=await api('ask',{question:q,allow_ai:root.querySelector('[data-bh-consent]')?.checked?'1':'0'});wait.remove();result(d.reply,q);}catch(e){wait.remove();msg(e.message);}finally{busy=false;send.disabled=false;}}
async function handoff(q){if(busy)return;busy=true;try{const d=await api('handoff',{question:q});result(d.reply);}catch(e){msg(e.message);}finally{busy=false;}}
const supportLabel=s=>({OPEN:'Chờ phản hồi',ANSWERED:'Đã phản hồi',CLOSED:'Đã đóng'}[s]||s);
function supportInput(){input.disabled=mode==='tickets'&&activeStatus==='CLOSED';send.disabled=busy||input.disabled;input.placeholder=mode==='tickets'?(activeTicket?(input.disabled?'Mở lại yêu cầu để gửi tin':'Nhắn cho nhân viên hỗ trợ...'):'Mô tả yêu cầu hỗ trợ mới...'):'Nhập câu hỏi...';}
async function tickets(){
 const request=++supportRead;const d=await api('tickets');
 if(request!==supportRead||mode!=='tickets'||activeTicket)return;
 const sig=JSON.stringify(d.tickets);if(listSig===sig)return;listSig=sig;
 log.replaceChildren();msg('Các yêu cầu hỗ trợ của bạn. Chọn hội thoại hoặc nhập nội dung để tạo yêu cầu mới.');
 for(const t of d.tickets){const n=msg('#'+t.id+' · '+t.subject+' · '+supportLabel(t.status)+(t.rating===null?'':' · '+t.rating+'/5 sao'));n.append(button('Mở hội thoại',()=>{if(!busy)thread(Number(t.id)).catch(e=>msg(e.message));}));}
 if(!d.tickets.length)msg('Chưa có yêu cầu nào.');
 quick.replaceChildren(button('Làm mới',()=>{listSig='';tickets().catch(e=>msg(e.message));}));supportInput();
}
async function supportChange(op,id,rating=null){
 if(busy||mode!=='tickets'||activeTicket!==id)return;
 if(op==='support_close'&&!confirm('Đóng yêu cầu hỗ trợ này?'))return;
 if(op==='support_reopen'&&!confirm('Mở lại yêu cầu? Đánh giá cũ (nếu có) sẽ được xóa.'))return;
 busy=true;supportRead++;send.disabled=true;
 try{await api(op,{id:String(id),...(rating===null?{}:{rating:String(rating)})});threadSig='';await thread(id);}
 catch(e){msg(e.message);}finally{busy=false;supportInput();}
}
async function thread(id){
 if(mode!=='tickets'||!Number.isInteger(id)||id<1)return;
 if(activeTicket!==id){activeTicket=id;activeStatus='';threadSig='';supportInput();}
 const request=++supportRead;const d=await api('thread',{id:String(id)});
 if(request!==supportRead||mode!=='tickets'||activeTicket!==id)return;
 const sig=JSON.stringify([d.ticket,d.messages]);if(threadSig===sig)return;
 const previous=log.scrollTop,nearBottom=log.scrollHeight-log.clientHeight-previous<90,first=!threadSig;threadSig=sig;
 activeStatus=d.ticket.status;log.replaceChildren();
 msg('Yêu cầu #'+id+' · '+d.ticket.subject+' · '+supportLabel(activeStatus));
 for(const m of d.messages){const n=msg(m.body,m.actor==='CUSTOMER'?'user':'bot');n.append(el('small', (m.actor==='ADMIN'?'Nhân viên':'Bạn')+' · '+m.created_at,'bh-chat-source'));}
 quick.replaceChildren(button('← Danh sách yêu cầu',()=>switchMode('tickets')),button('Làm mới',()=>{threadSig='';thread(id).catch(e=>msg(e.message));}));
 if(activeStatus==='ANSWERED')quick.append(button('Đóng yêu cầu',()=>supportChange('support_close',id)));
 if(activeStatus==='CLOSED'){
  quick.append(button('Mở lại',()=>supportChange('support_reopen',id)));
  if(d.ticket.rating===null){
   const n=msg('Bạn đánh giá chất lượng hỗ trợ như thế nào?');
   const box=el('div',undefined,'bh-chat-agent-controls');
   for(let i=1;i<=5;i++)box.append(button(i+' ★',()=>{if(confirm('Gửi đánh giá '+i+'/5 sao?'))supportChange('support_rate',id,i);}));
   n.append(box);
  }else msg('Bạn đã đánh giá '+d.ticket.rating+'/5 sao.');
 }
 supportInput();if(first||nearBottom)bottom();else log.scrollTop=previous;
}
async function switchMode(next){
 supportRead++;mode=next;activeTicket=0;activeStatus='';threadSig='';listSig='';
 root.querySelectorAll('[data-bh-mode]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.bhMode===next)));
 log.replaceChildren();quick.replaceChildren();supportInput();
 if(next==='chat'){loaded=false;msg('Mình có thể giúp gì cho bạn?');await load();}
 else{try{await tickets();}catch(e){msg(e.message);}}
}
form.addEventListener('submit',async e=>{
 e.preventDefault();const q=input.value.trim();if(!q||busy)return;
 if(mode==='chat'){await ask(q);return;}
 if(activeStatus==='CLOSED')return;
 busy=true;supportRead++;send.disabled=true;
 try{
  const d=await api(activeTicket?'followup':'handoff',{...(activeTicket?{id:String(activeTicket)}:{}),question:q});
  input.value='';result(d.reply);
 }catch(e){msg(e.message);}finally{busy=false;supportInput();}
});
root.querySelectorAll('[data-bh-mode]').forEach(b=>b.addEventListener('click',()=>{if(!busy)switchMode(b.dataset.bhMode);}));
function toggle(open){panel.hidden=!open;document.body.classList.toggle('bh-chat-checkout-open',open&&['cart','checkout','order'].includes(ctx.page));root.querySelector('.bh-chat-launch').setAttribute('aria-expanded',String(open));try{sessionStorage.setItem(key,open?'1':'0')}catch{}if(open){if(mode==='chat')load();else if(activeTicket)thread(activeTicket).catch(e=>msg(e.message));else tickets().catch(e=>msg(e.message));input.focus();}}
root.querySelectorAll('[data-bh-toggle]').forEach(b=>b.addEventListener('click',()=>toggle(panel.hidden)));
root.querySelector('[data-bh-reset]').addEventListener('click',async()=>{if(busy||!confirm('Xóa hội thoại trợ lý hiện tại? Yêu cầu CSKH vẫn được giữ.'))return;try{await api('reset');await switchMode('chat');}catch(e){msg(e.message);}});
try{if(sessionStorage.getItem(key)==='1')toggle(true)}catch{}
if(root.dataset.role==='customer'){
 document.querySelectorAll('[data-support-open]').forEach(b=>b.addEventListener('click',async()=>{
  if(busy)return;try{toggle(true);await switchMode('tickets');await thread(Number(b.dataset.supportOpen));}catch(e){msg(e.message);}
 }));
 setInterval(async()=>{
  if(document.hidden||busy||polling||panel.hidden||mode!=='tickets'||log.querySelector('.bh-chat-confirmation'))return;
  polling=true;try{if(activeTicket)await thread(activeTicket);else await tickets();}catch{}finally{polling=false;}
 },12000);
}
suggestions();
})();
