# BanHang AI Agent — FINAL UPGRADE
**Ngày kiểm thử:** 13/12/2026 (UTC+7). **Phạm vi:** đồ án mô phỏng, nhánh main, PHP/MySQL, Railway, Cloudflare Workers AI.

## 1. Kết quả kiểm thử và phát hành

| Chỉ tiêu | Đợt trước | Sau nâng cấp |
|---|---:|---:|
| Test case gốc | 119 | 119 |
| PASS | 110 | 116 |
| FAIL | 0 | 0 |
| BLOCKED | 3 | 2 |
| NOT TESTED | 6 | 1 |
| Checkpoint integration PHP | 499 | 538 |

- 116/119 = 97,48% PASS theo phạm vi môi trường ghi ở từng dòng. Không phải 119 case production đều PASS. Ma trận cập nhật riêng: `docs/AI_AGENT_FINAL_TEST_MATRIX.csv`; không đổi Test Case chính/Google Docs.
- QA nâng cấp: 16 kiểm tra Chromium cô lập + 20 kiểm tra HTTP production + 3 kiểm tra đồng bộ CSKH customer API/admin UI + 13 kiểm tra Cloud Browser production = 52 lượt kiểm tra PASS cuối cùng. Đây là lượt kiểm tra bổ sung (có giao với 119 ca), không cộng cơ học để tính tỷ lệ. Có hai lỗi production ở lần thử đầu, sửa và kiểm tra lại PASS.
- 9 bộ PHP cô lập: chat_assistant 49; chat_shop_agent 118; support_requests 7; catalog_copy 168; http_smoke 45; manual_payment 21; order_notifications 55; critical_hardening 28; customer_order_actions 47. Tổng 538.
- Commit ứng dụng cuối: `6262266bc32dd2d865bec644da8a1bd04be5a2ff`; CI [run #135](https://github.com/tranquynhchi2109/BanHang/actions/runs/49127964667) SUCCESS trên MySQL 8.0, MariaDB 10.11. Railway deployment `95594bdf-4cd1-495b-b8de-6992b296922c` SUCCESS, đúng SHA. Commit báo cáo chỉ thêm/cập nhật tài liệu, SHA cuối cùng được ghi trong bàn giao khi xác minh.
- Các commit ứng dụng trước: e43fa7e1cbb8b03239853b61dc583de8bdd4753f (agent upgrade; CI #133), d47980800597647097c0d35c6bb51103d2f19253 (compound category; CI #134). Cả hai đã deploy, thử trực tiếp. Không nhánh phụ/PR.

## 2. Kiến trúc sau nâng cấp

```
UI chat (JS) → POST có CSRF + session principal + rate limit
                │
                ├─ Private intent (draft/cart/orders/CSKH/admin)
                │  → PHP entity resolver / tool dispatch / quyền
                │  → đọc MySQL, kiểm tra nghiệp vụ
                │
                └─ Public catalog intent + đồng ý AI
                   → bounded catalog context + registry theo intent
                   → Workers AI native tool call
                   → validate tool name, ID, variant, qty, schema
                   → PHP recheck catalog + hard spec/budget filter
                │
                ├─ Read: trả card/bảng/timeline dựa trên dữ liệu DB
                └─ Write: server preview + token 5 phút + acknowledgement
                   → edit/discard/expire/replacement (không ghi nghiệp vụ)
                   → confirm: kiểm tra principal, signature, stock/price
                   → transaction MySQL / replay receipt
                   → cập nhật cart/mini cart và thông báo
                   → metadata nhật ký thao tác trong phiên
```

**Vai trò:** AI chỉ đề xuất ID công khai/ý định; PHP xác thực, điều phối, xác nhận và thực thi; MySQL là nguồn giá/tồn/đơn. Không truyền bản nháp giao hàng, dữ liệu đơn, giỏ riêng tư, admin hoặc ticket sang mô hình. Public function registry gồm `prepare_cart_batch` và 7 read tool (`search_products`, `get_product_details`, `compare_products`, `filter_products`, `get_available_variants`, `check_product_stock`, `recommend_products`). Các tác vụ private là hàm nghiệp vụ nội bộ/endpoint giới hạn theo vai trò, không đăng ký cho LLM. Function Calling dùng API chat completions và schema (tham khảo [Cloudflare Function Calling](https://developers.cloudflare.com/workers-ai/features/function-calling/) và [OpenAI-compatible API](https://developers.cloudflare.com/workers-ai/configuration/open-ai-compatibility/)).

Các mô-đun: `api.php` router, session, CSRF; `chat_service.php` catalog/data grounding/guard; `chat_agent_tools.php` registry/transport/planner/admin/entity resolver; `chat_shop_agent.php` state/checkout/confirmation/executor/audit; `order_service.php` transaction hiện có; `support_service.php` ticket & thông báo; `js/chat.js`, `css/chat.css` UI. Không đổi schema, framework hoặc hạ quyền.

## 3. Tính năng đã triển khai

- Checkout Editor ngay trong chat: người nhận, điện thoại, địa chỉ, ghi chú, phương thức COD/BANK, sửa dung lượng/số lượng, bỏ từng dòng; xem đơn giá và tổng; tính lại trên server và đổi token; tải lại giữ draft trong phiên. Chỉnh item selection thành đơn riêng, giữ giỏ gốc tránh xóa hàng không đặt. Chỉ gửi đơn sau tick/bấm xác nhận.
- Multi-action: thêm nhiều dòng (native tool/explicit list), xóa/giữ, đổi variant và số lượng, xóa rồi thêm dòng đã xác định; kế hoạch giỏ một preview, từ chối thiếu dữ liệu/mâu thuẫn, không ghi từng phần. Mua lại bỏ hàng hết/ngừng bán có nêu lý do, hỗ trợ bỏ dòng đắt nhất theo đơn giá cũ khi duy nhất.
- Context: danh sách vừa giới thiệu và thứ tự, lựa chọn variant/qty, payment followup, draft, mã đơn vừa tra cứu, followup hủy/CSKH; tách actor/surface/session; gõ “Xác nhận” giữ card và yêu cầu bấm nút, không tự thực thi. PII nhập nhầm khi draft đang mở được hướng về form riêng.
- Bảng so sánh 2–4 sản phẩm, spec thiếu ghi “Chưa có dữ liệu”; card chọn dung lượng/qty, nút thêm/Mua ngay; giá/tồn từ DB. Tool chọn sản phẩm công khai, PHP lọc cứng RAM/SSD được yêu cầu, không đưa mẫu 8GB-only vào bộ chọn RAM 16GB.
- Admin: doanh thu tự nhiên, số đơn chưa trả, tồn thấp, ticket; tìm sản phẩm theo tên, hỏi lại nếu trùng, nhớ đối tượng đã chọn, giá triệu/nghìn và tồn mục tiêu; preview có actor, giá cũ/mới, không bao giờ xác nhận nhận tiền tự động.
- CSKH tạo yêu cầu/phản hồi bổ sung qua token backend và checkbox; thông báo trả lời đồng bộ. Thẻ đơn và timeline trạng thái công khai của đúng tài khoản, đường dẫn VietQR chính thức lấy từ chi tiết đơn.
- Lịch sử thao tác phiên: preparing, pending, confirmed, executing, success, failed, discarded, replaced, expired. Chỉ metadata loại, ID ngẫu nhiên không phải token, thời gian, chuyển trạng thái; không ghi nội dung giao hàng, thông tin thanh toán, mật khẩu/token. Có phục hồi history/pending từ server; khi lỗi mạng kiểm tra trạng thái rồi mới retry.
- UI responsive, 5 viewport 360/390/768/1024/1440; input có label, dirty form vô hiệu hóa confirm, phần so sánh cuộn ngang, mini cart/badge cập nhật không reload, trang giỏ/checkout cũ có nút refresh rõ ràng.

## 4. Lỗi phát hiện và sửa trong đợt này

1. Checkout chỉ lấy hồ sơ mặc định, không chỉnh trước confirm: thêm editor có validation, total do DB tính, token cũ vô hiệu. Không tin tham số product/price/qty gửi trong confirm.
2. Phiên draft trực tiếp mua hàng có thể mất selected items khi chọn payment bằng nút: giữ selected server followup.
3. Lệnh ghép có thể chưa đầy đủ hoặc mâu thuẫn: thêm resolver nội bộ và preview nguyên tử. Production phát hiện category “Tai nghe & Loa” không khớp “tai nghe”; sửa match nguyên cụm trong tên nhóm, regression + retest.
4. Native read trả một laptop 8GB khi yêu cầu RAM 16GB: thêm constraint RAM/SSD trước AI, test 8GB/missing vs lựa chọn 16GB; retest production không còn mẫu 8GB-only. Mẫu có thông số dòng máy 8/16 hoặc 4/8/16/32 hiển thị nguyên range, không khẳng định cấu hình của từng SKU.
5. Mua lại đơn cũ có hàng mất bán/stock 0: kiểm thử tổ hợp, báo rõ dòng bỏ qua. Kiểm tra không có auto purchase.
6. CSKH gửi nội dung trực tiếp trước đây chỉ dựa UI confirm: giờ preview/token/ack phía server cho hai tác vụ ticket. Mini cart cũ được đồng bộ snapshot, lịch sử thao tác và phục hồi UI.
7. Gõ “Xác nhận” trước đây dễ mất bản nháp; giữ lại đúng token để yêu cầu thao tác xác thực. Giữ draft nếu người dùng nhập nhầm thông tin riêng trong câu hỏi, chuyển vào editor.

## 5. Minh chứng thực tế

### Native Function Calling
- Cloud Browser: câu “Mua 1 cái iPhone 17 Pro 256GB”, preview 1 × 32.990.000 ₫, nhãn AI · Function Calling. Railway log `2026-12-13T15:18:09.952Z validated_tool_call=yes tool=prepare_cart_batch variants=256GB`. Giỏ trước confirm không tự thay đổi.
- Native read “Tìm laptop có RAM 16GB để lập trình”: trước lọc có ASUS 8GB-only; sau lọc, Lenovo Yoga 920, Dell XPS 13 9300 (dải cấu hình có 16GB), Dell Inspiron 15 3520 i7 (16GB). Railway log `2026-12-13T15:30:26.227Z validated_read_call=yes tool=search_products`. Các trường hợp PHP deterministic không tính là native.
- Upstream fault injection: HTTP 429, 500, status 0/timeout và JSON malformed qua mock decoder; không ép provider thật lỗi. Parser allowlist/reject ID ảo, schema, variant, qty.

### Customer production
- Tài khoản QA [QA FINAL] 749ae67f. Kiểm thử F01–F20, 20/20 PASS. Edit địa chỉ/tên/ghi chú/variant 128→256, giá 32.990.000 ₫; từ chối tổng tiền giả, dòng giả, phone sai, token giả/cũ, thiếu checkbox; sau confirm payload ép giá/sản phẩm không có hiệu lực. Replay trả mã duy nhất BHDF34160175DCB329F0D0, admin lọc chính xác một dòng. Kho iPhone 17 Pro 120 →119→120; hủy COD, giỏ QA trống; trang chi tiết customer HTTP đúng tên/địa chỉ/variant; notifications nhận được.
- Ticket QA #4 tạo qua confirmation, admin trả lời. QA SYNC #5: S01–S03 PASS, admin xác nhận trả lời, khách HTTP đọc đúng reply và nhận SUPPORT_REPLY. Không có giao dịch tiền thật.
- Guest Cloud Browser: comparison thực, native variant, thêm iPhone + AirPods, compound sau fix giữ đúng AirPods 6.490.000 ₫, clear cart, history success. Gõ “Xác nhận” mới nhất không ghi; bỏ qua và giỏ 0.

### Admin production
- Query “Hôm nay bán được bao nhiêu?”, “Doanh thu tuần này tăng hay giảm?” đúng dashboard 0 ₫ / kỳ trước 0, tránh chia cho 0. Tìm theo tên QA-ADMIN-20261213-184502, ID 171. Đổi giá “bản 256GB của sản phẩm này thành 2.3 triệu”; preview đúng 2.2→2.3, xác nhận, reload đúng; khôi phục 2.2 triệu, 128GB vẫn 1.6 triệu, stock 10 và Đã ẩn. Không thay đổi dữ liệu ngoài QA.
- Admin tra cứu đơn QA một dòng và đọc/ trả lời ticket #4, #5.

### UI
- Chromium website local có DB cô lập: 16 check PASS, login thật, mini cart refresh, editor, pricing, dirty form, reload, order confirmation và action history, comparison. 5 screenshot viewport local 360,390,768,1024,1440; screenshot desktop production Cloud Browser. Không ghi đây là test thiết bị vật lý hay production mobile. Ảnh tất cả là UI thật, không ảnh AI.

## 6. Phần chưa hoàn thiện/giới hạn

- **TC-049 BLOCKED:** không có quyền/đường truy vấn SQL production row-level (MySQL private). Xác minh bằng màn hình admin đúng một dòng, customer HTTP, stock delta, SQL cô lập; không mở cổng.
- **TC-051 BLOCKED một phần:** đồng bộ admin/customer thật qua API và admin Cloud Browser đã PASS, customer UI full browser authenticated production chưa kiểm thử; Chromium local customer UI PASS. Không thay thế bằng tuyên bố production UI PASS.
- **TC-095 NOT TESTED thật:** không cố ý gây lỗi provider thực. Mock decoder/error recovery đã PASS. Chưa thử mọi tổ hợp mất mạng/đồng thời trên production.
- Workflow ngôn ngữ phức tạp không phải arbitrary autonomous planner: nhiều câu đa mục tiêu chưa có grammar/nguồn xác định sẽ hỏi lại hoặc từ chối, không chạy một phần. Giao diện checkout cho chỉnh/bỏ dòng đã chọn, muốn thêm sản phẩm ngoài draft cần tạo preview/giỏ mới. Không phát minh cấu hình; dữ liệu catalog range cần kiểm tra SKU cụ thể.
- Registry native 8 public tools; các nghiệp vụ riêng tư chạy qua hàm PHP, không đưa 30+ quyền ghi cho model. Native production đã chứng minh prepare_cart_batch và search_products; các tên read còn lại có schema/dispatch và mock, chưa chứng minh từng tool native trên API thật.
- Action history metadata tồn tại trong session, không phải audit DB vĩnh viễn qua logout; doanh thu/kho/đơn/CSKH vẫn có lịch sử nghiệp vụ hiện có.
- Chưa kiểm thử từng tổ hợp ngôn ngữ slang/lỗi chính tả; nhiều trường hợp mơ hồ yêu cầu làm rõ/chọn ID. Chưa chạy thiết bị điện thoại vật lý hay production mobile thực. Không nói mọi yêu cầu đều hoàn thành tuyệt đối.

## 7. Dọn dữ liệu

Giỏ guest và tài khoản QA cuối trống; đơn mô phỏng COD hủy và tồn 120 đã hoàn, sản phẩm riêng #171 vẫn ẩn với giá/tồn cũ. Hai ticket QA #4/#5 trả lời. Không xóa dữ liệu có sẵn, không có tiền thật/giao hàng. Giữ bản ghi QA rõ nhãn để truy vết và tránh phá tham chiếu. Không chỉnh Google Docs hoặc Test Case chính.
