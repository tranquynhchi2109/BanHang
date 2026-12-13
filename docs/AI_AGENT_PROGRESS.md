# AI Agent — tiến độ nâng cấp
- Baseline main: 5baf229d3b08ca6f25030ec8a480aaf3ccfcbccf (đã fetch và đối chiếu).
- Baseline QA: 119 case, 110 PASS, 3 BLOCKED, 6 NOT TESTED; 499 checkpoint PHP; CI và Railway SUCCESS.
- Kiến trúc: catalog/tool call công khai; PHP giữ session, xử lý đơn/giỏ/hỗ trợ riêng tư, kiểm tra quyền và thực thi MySQL; token xác nhận dùng một lần. Không đưa thông tin giao hàng lên AI.
- Giai đoạn 1 hoàn tất: rà soát API, shop agent, tools, chat UI, nghiệp vụ đơn. Khoảng trống: draft checkout chưa chỉnh được, history chỉ lưu hội thoại, thao tác ghép còn cứng, admin chủ yếu ID, comparison dạng text.
- Đang thực hiện: Checkout Editor, history trạng thái, thao tác giỏ nguyên tử và UI.
- Chưa thực hiện/chưa xác minh: registry đầy đủ, nâng cao admin, comparison, fault injection, responsive, kiểm thử production và CI/deploy commit mới. Không đổi schema hoặc mở cổng DB.

## Giai đoạn 2–4 — đã triển khai, QA cô lập
- Checkout Editor: API chỉnh draft theo token đã cấp, thông tin giao hàng/ghi chú/phương thức + dòng/variant/quantity; tính giá lại; token cũ bị thay thế, không sửa giỏ thực; nếu đổi danh sách đặt riêng và giữ giỏ gốc.
- Router: xử lý draft trước intent mới; cart compound resolve các dòng nội bộ, từ chối mâu thuẫn, preview nguyên tử; mua lại bỏ dòng không bán được hoặc chọn bỏ dòng đắt nhất theo đơn giá cũ.
- Tool registry: native prepare_cart_batch cho yêu cầu mua công khai, 7 read tool chỉ chọn ID danh mục. Private shipping, cart, admin và hỗ trợ chỉ PHP; transport giới hạn, fail-closed.
- UI: form checkout, bảng comparison 2–4 mẫu, timeline đơn thuộc tài khoản, mini cart cập nhật, action history phiên (metadata không PII/token), support create/followup cần token xác nhận, trạng thái phục hồi.
- Admin: tìm theo tên/ID, danh sách lựa chọn mơ hồ, giữ context sản phẩm theo phiên, đổi giá triệu/nghìn, tồn mục tiêu, alias truy vấn. Không gửi admin qua AI.
- Tests: 9 PHP suites đã xanh trước điều chỉnh UI cuối; 531 checkpoint. Chromium cô lập thử đăng nhập, thêm giỏ, checkout editor, xác nhận dirty form, 5 viewport, reload, hoàn tất đơn, lịch sử (14 check PASS). Không coi kết quả mock native tools là production.
- Files: api.php, chat_shop_agent.php, chat_agent_tools.php, chat_service.php, js/chat.js, css/chat.css, tests/chat_shop_agent.php, tests/chat_assistant.php, docs/AI_AGENT_PROGRESS.md.
- Còn: CI hai DB và production deploy/smoke, native variant tool call thật, test bảo mật payload qua HTTP, SQL production private, audit session không bền qua logout. Nhiều dòng tổ hợp tự do chưa được hỗ trợ; không giả định AI có quyền thực thi.
