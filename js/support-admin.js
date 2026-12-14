(() => {
'use strict';
const board=document.querySelector('[data-support-board]');if(!board)return;
const list=board.querySelector('[data-support-list]'),live=board.querySelector('[data-support-live]');
const endpoint=document.querySelector('meta[name="api-url"]')?.content,csrf=document.querySelector('meta[name="csrf-token"]')?.content;
let busy=false,submitting=false;
const draft=()=>[...list.querySelectorAll('textarea')].some(t=>t.value.trim()||t===document.activeElement);
list.addEventListener('submit',()=>{submitting=true;});
async function refresh(force=false){
 if(busy||submitting||(!force&&document.hidden))return;
 busy=true;
 try{
  const body=new URLSearchParams({_csrf:csrf,action:'bh_chat',surface:'admin',op:'support_admin_status',status:board.dataset.state});
  const response=await fetch(endpoint,{method:'POST',body,credentials:'same-origin',cache:'no-store'});
  const d=await response.json();if(!response.ok||!d.ok)throw Error(d.error||'Không thể kiểm tra cập nhật.');
  for(const k of ['pending','answered','closed','rating']){
   const node=board.querySelector('[data-support-count="'+k+'"]');
   if(node)node.textContent=k==='rating'?(d.counts.rating===null?'Chưa có':d.counts.rating+'/5 ('+d.counts.rated+')'):String(d.counts[k]);
  }
  if(d.version!==board.dataset.version||force){
   if(draft()){live.textContent='Có thể có cập nhật mới. Bản nháp phản hồi được giữ; gửi hoặc xóa nội dung trước khi làm mới.';return;}
   const page=await fetch(location.href,{credentials:'same-origin',cache:'no-store'});
   if(!page.ok)throw Error('Không thể làm mới danh sách.');
   const doc=new DOMParser().parseFromString(await page.text(),'text/html'),next=doc.querySelector('[data-support-board]'),nextList=next?.querySelector('[data-support-list]');
   if(!nextList||next.dataset.state!==board.dataset.state)throw Error('Phiên đã thay đổi, hãy tải lại trang.');
   if(draft()||submitting){live.textContent='Có cập nhật mới. Bản nháp phản hồi được giữ.';return;}
   list.replaceChildren(...[...nextList.childNodes].map(n=>document.importNode(n,true)));
   board.dataset.version=next.dataset.version;
  }
  live.textContent='Đã kiểm tra lúc '+new Date().toLocaleTimeString('vi-VN')+'.';
 }catch(e){live.textContent='Chưa thể kiểm tra cập nhật. '+e.message;}
 finally{busy=false;}
}
board.querySelector('[data-support-refresh]').addEventListener('click',()=>refresh(true));
setInterval(()=>refresh(),12000);
document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
})();