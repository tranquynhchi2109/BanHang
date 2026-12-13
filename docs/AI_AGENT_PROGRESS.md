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

## Giai đoạn 5–6 — production QA đang tiếp tục
- Commit triển khai giai đoạn 2–4: e43fa7e1cbb8b03239853b61dc583de8bdd4753f, Railway bf285a0a-cfc0-4b5c-b093-205d3b529d33 SUCCESS, CI run 49126676288 SUCCESS.
- Chromium local: 16 check PASS gồm mini cart cập nhật không reload, comparison, checkout và responsive 360/390/768/1024/1440.
- Cloud Browser production: comparison iPhone 17 Pro/vivo X21 PASS; native thật "Mua 1 cái iPhone 17 Pro 256GB" PASS. Railway log 2026-12-13T15:18:09Z `validated_tool_call=yes tool=prepare_cart_batch variants=256GB`, preview 32.990.000 ₫.
- Lỗi production: giữ "tai nghe" không resolve vì category là "Tai nghe & Loa". Không ghi một phần; sửa match cụm từ nguyên vẹn trong tên category; thêm fixture regression. 9 PHP suites, 532 checkpoint sau sửa.
- Tiếp tục: push bản sửa nhóm, deploy, retest giỏ Cloud Browser; production checkout edit/payload, notification và hoàn kho qua HTTP, báo cáo cuối. SQL production vẫn private; audit metadata chỉ phiên.

## Giai đoạn 6–7 — kiểm thử production
- d47980800597647097c0d35c6bb51103d2f19253: CI #134 SUCCESS, Railway 000b85ba-7a47-4064-abf0-b3ca654ad22d SUCCESS. Compound "Bỏ điện thoại, giữ tai nghe" PASS: chỉ giữ AirPods, 6.490.000 ₫; giỏ guest dọn sạch. Admin theo tên/giá theo ngữ cảnh PASS, sửa giá QA 2,2→2,3→2,2 triệu, vẫn ẩn.
- F01–F20: 20/20 PASS HTTP production: draft edit, forged payload, invalid token, old token, reload, ack, exact order, replay, stock and cancel, support create. QA order BHDF34160175DCB329F0D0, một dòng admin, tồn iPhone 17 Pro 120→119→120, đã hủy, giỏ QA sạch.
- S01–S03: 3/3 PASS customer API/admin UI: ticket QA #5 trả lời, customer thread và SUPPORT_REPLY nhận đúng. #4 cũng đã trả lời. Không có tiền thật/giao hàng thật.
- Phát hiện native read chọn mẫu RAM 8GB khi người dùng ghi 16GB: thêm hard filter RAM/SSD theo dữ liệu thực trước tool, fallback PHP nếu không có AI; giữ cấu hình dòng máy như dữ liệu. Bổ sung test RAM/SSD, reorder hết hàng, bỏ giá cao nhất, xác nhận bằng lời chỉ giữ card chứ không thực thi, redirect PII vào form.
- Kết quả PHP mới nhất: 538 checkpoint PASS qua 9 suites. Tiếp tục deploy bản lọc cấu hình và retest native read. SQL trực tiếp chưa có quyền/đường mạng; Cloud Browser không đăng nhập customer QA (HTTP production + Chromium local đã test), không đánh dấu những yêu cầu đó PASS khống.
- Retest ứng dụng 6262266bc32dd2d865bec644da8a1bd04be5a2ff: Railway 95594bdf-4cd1-495b-b8de-6992b296922c SUCCESS, CI #135 SUCCESS. Native read search_products log validated_read_call=yes, RAM 16GB không còn mẫu 8GB-only. Text "Xác nhận" giữ card, giỏ 0; đã bỏ qua. Final 538 checkpoint, matrix 116 PASS/2 BLOCKED/1 NOT TESTED trên 119.
- Hoàn thành docs/AI_AGENT_FINAL_REPORT.md và docs/AI_AGENT_FINAL_TEST_MATRIX.csv. Chi tiết hạn chế và bước tiếp: SQL production private, customer Cloud Browser login, native read tool còn lại, fault injection thật (không gây lỗi nhà cung cấp), persistent audit nếu cần. Đã dọn fixture có thể dọn, giữ lịch sử QA. Chưa sửa Google Docs.
