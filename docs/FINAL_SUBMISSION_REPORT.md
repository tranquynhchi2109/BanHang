# BANHANG — FINAL SUBMISSION REPORT

**Ngày:** 13/12/2026 (UTC+7)  
**Phạm vi:** Đồ án môn học, đóng băng tính năng, main. Không thay đổi mã nghiệp vụ, framework hoặc database.

## 1. Tài nguyên và phiên bản

- GitHub: https://github.com/tranquynhchi2109/BanHang
- Production: https://banhang-production-9b308cd1.up.railway.app/
- Báo cáo nhóm: https://docs.google.com/document/d/1khA_oGRkOzx8_4IRlSoSVC3amXiyldevNWKGAqs2x3w/edit
- Bảng Test Case chính (giữ nguyên do blocker): https://docs.google.com/spreadsheets/d/1tDuEg2PLOvKqb99xkMvockqqx193Q3mf/edit
- Deck trình chiếu chỉnh sửa được: https://chatgpt.com/space/page_7ba3cecca94c8191ba84a37a388a6c36
- SHA ứng dụng đã kiểm thử: 6262266bc32dd2d865bec644da8a1bd04be5a2ff. Main trước đợt docs-only: bda2b7bc2d416a50ed13ab77c2520ef3514d9973. CI #136 https://github.com/tranquynhchi2109/BanHang/actions/runs/49128384589 thành công MySQL 8.0 và MariaDB 10.11; Railway deployment 1103e03d-abd0-44c7-a8c0-750ad8cc0cac thành công đúng SHA trước đợt này. Commit chứa REPORT này là bản tài liệu, không thay đổi app.

## 2. Báo cáo Google Docs và sơ đồ

Giữ thông tin trường/khoa, giảng viên, tên đề tài, phân công, cấu trúc và phong cách. Đọc nội dung 1.946 đoạn (bao gồm các ô bảng) và 85 inline object từ Docs trước đợt chỉnh sửa. Đặc tả và 4 sơ đồ AI Agent cập nhật ở lượt trước được giữ. Đối chiếu code, banhang.sql, evidence và production; không viết lại báo cáo cơ học.

Các sửa đổi trực tiếp:
- Hình 2.35: preview chỉnh giỏ khách vãng lai production.
- Hình 2.70: preview đổi giá 256GB sản phẩm QA riêng production (thay minh họa tra cứu cũ).
- Hình 2.76: Function Calling thật chuẩn bị mua iPhone 17 Pro 256GB, chưa đặt đơn.
- Hình 2.79: thay ảnh chatbot lỗi cũ bằng bảng so sánh vivo X21/iPhone 17 Pro từ danh mục thực, cuộn ngang.
- Hình 2.80: tư vấn điện thoại cho học online và chụp tài liệu trên production.
- Cập nhật chú thích, bảng 2.76 và đặc tả hội thoại khách/QA admin; kết luận 3.1 link ma trận và bảng nhóm, 3.2 phân biệt sáu tool chưa được log native.
- Khôi phục mục 2.13 cài đặt/vận hành hệ thống, Tài liệu tham khảo, Phụ lục vốn tồn tại trong mục lục nhưng chưa có nội dung. Không tạo chương kiểm thử mới.
- Bổ sung tiêu đề MỤC LỤC, cập nhật 30 số trang theo footer và liên kết ba heading khôi phục. Bỏ trang trắng cuối; kiểm tra TOC bằng PDF, không còn mục lệch số trang. PDF cuối A4 122 trang. Đã xem montage toàn bộ trang và kiểm tra riêng trang thay đổi; 120/122 trang raster giống bản xuất trước cập nhật TOC/loại trang trắng. Còn khoảng trắng do bố trí hình riêng trang theo phong cách báo cáo; giữ tỷ lệ ảnh không ép nhỏ. Không nhận là kiểm định mọi glyph/ô bảng chi tiết bằng mắt.
- Bộ sơ đồ: 29 PNG trích đúng hình 1.1/2.1–2.26/2.11a/2.15a từ bản Word, xem trực quan. Hai nguồn drawio ERD/Class mới nhất và 4 nguồn DOT AI. ERD đủ 25 tên bảng; 9 FK khai báo, liên kết PHP phân biệt. banhang.sql SHA-256 5530d4bed7b7b880dec7543a5b4d38cccce2d40a2217e495647f274f0687c052 không đổi từ đợt sơ đồ trước. Sơ đồ lớp thể hiện lớp nghiệp vụ, hình mô-đun bổ sung phân biệt thủ tục PHP. Luồng hủy tự phục vụ PENDING, hoàn kho một lần, giữ dấu vết tiền; BANK REPORTED khác PAID. Activity/State và Use Case 3 nhóm khớp luồng chính; sơ đồ đặc tả nhóm trường 2.4–2.10 không phải danh mục 184 trường đầy đủ, ERD gốc mới là sơ đồ tổng thể.

**Danh mục:** CSV 84 hình và 80 bảng (caption dòng đầu và trang in/PDF) kèm ZIP sơ đồ. Không thêm chương/danh mục dài vào báo cáo chính.

## 3. Kiểm thử thực tế bổ sung và kết quả

| Phạm vi | Tổng | PASS | FAIL | BLOCKED | NOT TESTED |
|---|---:|---:|---:|---:|---:|
| AI Agent — ma trận chính ngày 13/12 | 119 | 116 | 0 | 2 | 1 |
| Checkpoint PHP cô lập | 538 | 538 | 0 | 0 | 0 |
| QA bổ sung lần nâng cấp trước | 52 | 52 | 0 | 0 | 0 |

**Bổ sung:** 6/6 yêu cầu đọc UI có phản hồi; không chấm PASS native và không tạo thêm ca PASS trong ma trận.

Các phạm vi giao nhau, không cộng cơ học vào tổng test. Sáu UI bổ sung có phản hồi, không đoán đã sử dụng sáu tool name tương ứng: chi tiết kỹ thuật, so sánh, lọc, dung lượng, tồn, gợi ý. RailQL có 2026-12-13 16:02:13.022 UTC, validated_read_call=yes tool=search_products. Không có chứng cứ 6 tên native riêng. Tách rõ tư vấn AI, dữ liệu danh mục PHP và native Function Calling; hai native chứng minh được là prepare_cart_batch và search_products. Không ép upstream lỗi hay thử chuyển tiền.

- TC-049 BLOCKED: MySQL production private, không có phương thức truy vấn SQL hợp lệ. Bằng chứng customer HTTP, admin UI đúng một dòng, kho giảm/hoàn và SQL cô lập đã có; không thay thế kiểm tra row-level production.
- TC-051 BLOCKED: customer API và admin UI + thông báo/CSKH đi qua thật trước đó; chưa đủ full browser UI customer/admin đã đăng nhập trên production. Chromium local UI và editor 390 px không phải production.
- TC-095 NOT TESTED: mô phỏng 429/500/timeout/JSON sai PASS, upstream thật chưa thử.
- 6 native đọc còn lại: NOT VERIFIED riêng. Không nâng trạng thái 119 ca hiện tại.

Các ảnh guest mới trực tiếp trên production gồm trang chủ, catalog, tìm kiếm, chi tiết, đăng ký/đăng nhập, 6 câu đọc và bảng so sánh. Đợt trước có ảnh admin product QA price, order, history, compound, native, desktop. Giữ các ảnh báo cáo khác còn tương đồng giao diện và ghi rõ môi trường thử nghiệm. Không chụp lại mọi chức năng để lặp ảnh; chưa tái chụp full UI khách đã đăng nhập. Bộ minh chứng có phân thư mục production, local và lỗi trước sửa; không đưa ảnh fail vào nhóm PASS.

Bảng chính: tải được Office XLSX 2 sheet TestCases/Tổng hợp; 222 test cũ, 1 PASS, 1 FAIL, 220 NOT TESTED ở bản gốc (phạm vi khác Agent); khoảng 35 dòng đề cập chatbot/AI. Không sửa các trạng thái thiếu bằng chứng. Google Sheets Cloud Browser hiển thị View only; connector Drive không hỗ trợ atomic revision-match raw XLSX. Không ghi đè trái an toàn; đã xin lựa chọn quyền sửa/bản sao. Ma trận Agent riêng có tại docs/AI_AGENT_FINAL_TEST_MATRIX.csv và file Excel đợt trước. Bảng chính chưa cập nhật.

## 4. Sản phẩm bảo vệ

- Bao_cao_BanHang_Final.docx / PDF: export native Docs đúng bản chỉnh cuối.
- So_do_he_thong_BanHang_Final.zip: PNG báo cáo + nguồn editable sẵn có + danh mục hình/bảng CSV.
- Minh_chung_BanHang_Final.zip: ảnh production thật; ảnh local được đánh nhãn và không cộng vào ca live, native log và ma trận trước đó + log/6 yêu cầu bổ sung.
- Deck chỉnh sửa được 20 slide trên ChatGPT Space, có speaker notes, xuất PPTX qua UI. Xem từng slide, sửa sơ đồ cũ 9Router thành sơ đồ Cloudflare từ báo cáo mới, thay use case/activity chính xác, sửa xuống dòng; slide Checkout Editor ghi local. Ba tên/MSSV chưa nhập trong báo cáo giữ chỗ rõ ràng, không bịa.
- Kich_ban_demo_BanHang_14_phut.docx: 2 trang, trình tự/câu nói, QA fixture, kiểm tra bảo mật, dự phòng và dọn dữ liệu. Cau_hoi_phan_bien_BanHang.docx: 55 Q&A, 6 trang, kiểm tra PDF render.
- README rà soát quyền, kiến trúc native, registry 8 tool, checkout editor, test suite và hướng dẫn setup, kết quả/hạn chế. Không commit mật khẩu/API key.

## 5. Lỗi, giới hạn và công việc còn lại

Lỗi kỹ thuật đã sửa ở đợt app trước: nhận dạng category tai nghe, hard filter RAM/SSD khi native read, editor draft/token cũ, giữ selected khi chọn payment, multi-action, ticket confirmation, giỏ snapshot/history và ngăn xác nhận chỉ bằng câu chữ. Xem docs/AI_AGENT_FINAL_REPORT.md. Đợt submission không phát hiện lỗi mới cần thay code; lỗi tài liệu đã sửa gồm ảnh so sánh cũ, thiếu hình mới, mục lục lệch, mục thiếu và trang trắng, README mô tả admin read-only/native 1 tool.

Hạn chế chưa hoàn thành: quyền bảng gốc, thiếu full customer UI production, truy cập MySQL private, upstream thật, sáu native tool chưa có tên riêng trong log, chưa thử tải lớn/thiết bị vật lý, tồn không tách biến thể, thanh toán/refund thủ công, CSKH polling, history trong phiên, thiếu danh tính 3 thành viên. Không tuyên bố sẵn sàng vận hành thương mại. Không giao dịch thật, không sửa/xóa dữ liệu có sẵn; không tạo data viết mới trong đợt tài liệu này.

**Kết luận:** Hồ sơ báo cáo và bộ tài liệu bảo vệ đã cập nhật, các blocker được ghi cụ thể. Không tuyên bố toàn bộ nhiệm vụ hoàn thành 100% khi bảng chính và các kiểm thử còn bị chặn.
