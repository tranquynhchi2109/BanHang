# BanHang — Final Submission Progress

**Cập nhật:** 13/12/2026 (UTC+7). **Nhánh:** main. Đóng băng tính năng, chỉ tài liệu/kiểm tra. Không giao tiền thật, không mở MySQL private, không xóa dữ liệu có sẵn.

## Trạng thái theo nhóm việc

| Hạng mục | Trạng thái | Vị trí/kết quả |
|---|---|---|
| Google Docs gốc | Hoàn thành các chỉnh sửa cụ thể | Hình 2.35, 2.70, 2.76, 2.79, 2.80; bảng 2.76; đặc tả hội thoại khách/admin; mục 3.1/3.2; bổ sung mục 2.13, tài liệu tham khảo, phụ lục vốn có trong mục lục |
| Sơ đồ | Đã rà soát 29 hình sơ đồ và bảng dữ liệu trong báo cáo | Hình 1.1, 2.1–2.26, 2.11a và 2.15a; giữ ERD/Class hiện tại; bốn sơ đồ AI đã cập nhật đợt trước. ERD có đủ 25 tên bảng, 9 FK khai báo; banhang.sql SHA-256 không thay đổi |
| Hình ảnh | Hoàn thành thay 5 hình stale; tái chụp chọn lọc | Ảnh guest trang chủ, danh mục, tìm kiếm, chi tiết, đăng ký, đăng nhập; 6 câu hỏi và ảnh bảng so sánh Cloud Browser; dùng bằng chứng admin QA và native thực ở đợt trước. Không chụp lại toàn bộ giao diện khách/admin đã có; thiếu full UI customer production |
| Test Case chính | BLOCKED chỉnh sửa | File Office XLSX gốc testcaseBanHang.xlsx (2 sheet) đọc được, 222 ca, 1 PASS, 1 FAIL, 220 NOT TESTED. Chưa bổ sung tab vì Cloud Browser View only và connector không có ghi raw XLSX với revision guard. Đã đề nghị bản riêng/quyền sửa, giữ nguyên file gốc; không cộng trùng 119 |
| Ma trận Agent | Giữ kết quả kiểm chứng | 119 ca: 116 PASS, 0 FAIL, 2 BLOCKED, 1 NOT TESTED; ma trận riêng docs/AI_AGENT_FINAL_TEST_MATRIX.csv |
| Test bổ sung | Hoàn thành 6 câu hỏi UI, chưa chứng minh 6 native | Câu chi tiết, so sánh, lọc, dung lượng, tồn, gợi ý trả phản hồi; RailQL chỉ thêm log search_products. TC-049 BLOCKED, TC-051 BLOCKED, TC-095 NOT TESTED thực |
| Định dạng | Xuất và rà soát | PDF A4 122 trang; 30 mục TOC số trang đối chiếu PDF; bổ sung tiêu đề MỤC LỤC, khôi phục 3 mục thiếu, bỏ trang trắng, kiểm tra 122 trang qua montage và bản cuối bằng so sánh raster 120 trang không đổi; các trang đổi xem riêng. Danh mục 84 hình/80 bảng trích vào CSV trong ZIP sơ đồ, không thêm trang danh mục dài vào báo cáo |
| Word/PDF | Hoàn thành xuất bản | Bao_cao_BanHang_Final.docx, Bao_cao_BanHang_Final.pdf |
| PowerPoint | Hoàn thành deck editable 20 slide | ChatGPT Space page_7ba3cecca94c8191ba84a37a388a6c36 (tải PPTX qua UI), render và kiểm tra 20 slide, sửa 4 slide sau kiểm tra |
| Demo | Hoàn thành | Kich_ban_demo_BanHang_14_phut.docx, 2 trang |
| Phản biện | Hoàn thành | Cau_hoi_phan_bien_BanHang.docx, 55 câu, 6 trang |
| README | Hoàn thành bản cập nhật | Kiến trúc native Function Calling, agent, quyền, editor, test suite còn thiếu, giới hạn và liên kết tài liệu |
| CI/Railway | Bản đã xác minh trước đợt tài liệu | App SHA 6262266bc32dd2d865bec644da8a1bd04be5a2ff; main trước đợt bda2b7bc2d416a50ed13ab77c2520ef3514d9973; CI #136 run 49128384589 SUCCESS 2 jobs; Railway 1103e03d-abd0-44c7-a8c0-750ad8cc0cac SUCCESS đúng SHA. Đợt này docs-only, trạng thái commit tài liệu mới cần xác minh sau push |

## Blocker và bước tiếp
- Cần quyền sửa bảng XLSX chính qua giao diện editor (hoặc người dùng chấp thuận tạo bản riêng). Không ghi đè raw vào bản gốc khi thiếu revision guard.
- TC049 cần đường truy vấn read-only MySQL private hợp lệ; không bật public proxy. TC051 cần browser customer hợp lệ, đồng bộ đầy đủ hai giao diện. TC095 cần sự cố upstream tự nhiên có log, không ép lỗi. Sáu native tool đọc cần log đúng tên, không lấy phản hồi PHP làm chứng minh.
- Báo cáo thành viên hiện thiếu tên/MSSV ba người; giữ nguyên không bịa. Hoàn thiện thông tin nhóm trước nộp.
- Các giới hạn quan trọng: stock theo sản phẩm, đối soát/refund thủ công, history phiên, chưa thử tải lớn/thiết bị vật lý. Bản demo và Q&A có phương án dự phòng.
