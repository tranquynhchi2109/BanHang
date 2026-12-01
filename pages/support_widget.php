<?php
$user=current_user();
$ai=$user && chat_configured();
?>
<dialog class="ep-chat-dialog" id="ep-chat-dialog" aria-labelledby="ep-chat-title">
  <header><div><span class="ep-kicker">BANHANG SUPPORT</span><h2 id="ep-chat-title">Hỗ trợ mua sắm</h2></div><button type="button" data-chat-close aria-label="Đóng"><?=ep_icon('close')?></button></header>
  <div class="ep-chat-body">
    <p>Chọn một chủ đề để xem hướng dẫn chính thức của cửa hàng.</p>
    <details><summary>Thanh toán chuyển khoản</summary><p>Mã VietQR hiển thị theo từng đơn BANK. Chỉ báo đã chuyển khoản khi đã chuyển tiền; Admin xác nhận sau đối soát.</p></details>
    <details><summary>Đổi phương thức / hủy đơn</summary><p>Vào Đơn hàng, chọn đơn và thao tác theo trạng thái. Chỉ hủy được khi đơn còn chờ xác nhận. Hủy có hiệu lực ngay; nếu đã chuyển tiền, liên hệ cửa hàng để đối soát hoàn tiền thủ công.</p><a href="<?=h(link_to('orders'))?>">Xem đơn hàng →</a></details>
    <details><summary>Giá bán và tồn kho</summary><p>Giá và dung lượng hiển thị trực tiếp ở trang sản phẩm.</p><a href="<?=h(link_to('products'))?>">Xem danh mục →</a></details>
    <?php if($ai): ?>
    <form data-ep-ai action="<?=h(project_url('api.php'))?>" method="post"><?=csrf_field()?><input type="hidden" name="action" value="support_ai"><label class="field-group">Tư vấn AI về thiết bị<input class="field" name="question" required minlength="3" maxlength="300" placeholder="Ví dụ: chọn RAM laptop thế nào?"></label><p class="hint">Câu hỏi được gửi đến dịch vụ AI bên ngoài. Không nhập dữ liệu riêng tư. AI chỉ tư vấn chung, không xác nhận thanh toán.</p><button class="button">Hỏi AI</button><p data-ep-ai-answer role="status" class="ep-ai-answer"></p></form>
    <?php else: ?>
    <p class="hint"><?= $user?'AI chưa kết nối; bạn có thể dùng hướng dẫn nhanh hoặc gửi yêu cầu.':'Đăng nhập để gửi yêu cầu riêng cho cửa hàng.' ?></p>
    <?php endif; ?>
    <a class="button full" href="<?=h(link_to('contact'))?>">Gửi yêu cầu cho cửa hàng</a>
  </div>
</dialog>
