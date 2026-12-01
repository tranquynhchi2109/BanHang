<?php
// Rendered on every active storefront page and authenticated admin page.
$chatSurface=($chatAdminWidget??false)?'admin':'shop';
$chatPrincipal=bh_chat_principal($chatSurface);
$chatPage=(string)($page??'home');
$chatContext=['page'=>$chatPage,'product_id'=>$chatPage==='product'?(int)($_GET['id']??0):0,'code'=>$chatPage==='order'?(string)($_GET['code']??''):''];
?>
<div class="bh-chat" data-bh-chat data-surface="<?=h($chatSurface)?>" data-role="<?=h($chatPrincipal['role'])?>" data-context="<?=h(json_encode($chatContext,JSON_UNESCAPED_UNICODE))?>" data-api="<?=h(project_url('api.php'))?>">
 <button type="button" class="bh-chat-launch" aria-label="Mở trợ lý BanHang" aria-expanded="false" data-bh-toggle><svg width="25" height="25" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H4l1.8-4A8.5 8.5 0 1 1 21 11.5Z"/><path d="M8 12h8M8 8h5"/></svg><span data-bh-badge hidden></span></button>
 <section class="bh-chat-panel" hidden aria-label="Trợ lý BanHang">
 <header><div><strong><?= $chatSurface==='admin'?'BanHang Admin':'BanHang Assistant' ?></strong><small><?= $chatSurface==='admin'?'Trợ lý quản trị':'Tư vấn · Đơn hàng · CSKH' ?></small></div><button type="button" data-bh-reset title="Cuộc trò chuyện mới" aria-label="Cuộc trò chuyện mới">＋</button><button type="button" data-bh-toggle aria-label="Thu nhỏ">−</button></header>
 <div class="bh-chat-tabs"><button type="button" data-bh-mode="chat" aria-pressed="true">Trợ lý</button><?php if($chatPrincipal['role']==='customer'):?><button type="button" data-bh-mode="tickets" aria-pressed="false">CSKH</button><?php elseif($chatSurface==='admin'):?><a href="<?=h(admin_to('support'))?>">CSKH</a><?php else:?><a href="<?=h(link_to('login'))?>">Gửi hỗ trợ</a><?php endif;?></div>
 <div class="bh-chat-log" data-bh-log role="log" aria-live="polite"><p class="bh-chat-msg bot">Xin chào! Mình có thể giúp gì cho bạn?</p></div>
 <div data-bh-quick class="bh-chat-quick"></div>
 <form data-bh-form><textarea rows="1" maxlength="1000" required placeholder="Nhập câu hỏi..." aria-label="Nội dung chat"></textarea><button type="submit" aria-label="Gửi câu hỏi">➤</button></form>
 <?php if($chatPrincipal['role']==='customer'&&chat_configured()&&getenv('CHAT_AI_ENABLED')==='1'):?><label class="bh-chat-note"><input type="checkbox" data-bh-consent> Đồng ý gửi câu hỏi kiến thức chung tới AI</label><?php endif;?>
 <small class="bh-chat-note">Không gửi mật khẩu, OTP hay dữ liệu nhạy cảm.</small>
 </section>
</div>
