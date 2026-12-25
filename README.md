<div align="center">

<img src=".github/assets/readme-hero.svg" alt="BanHang Tech Store — project cover" width="100%" />

<br />

# 🛒 BANHANG · TECH STORE

**Website thương mại điện tử thiết bị công nghệ — xây dựng với PHP thuần và MySQL/MariaDB.**

*Mua sắm công nghệ · quản trị tập trung · đối soát minh bạch · trợ lý AI có phân quyền.*

<img src="images/banhang-icon.svg" alt="BanHang favicon" width="42" />

[**🌐 Trải nghiệm website**](https://banhang-production-9b308cd1.up.railway.app/) · [**🔑 Trang quản trị**](https://banhang-production-9b308cd1.up.railway.app/admin/)


<br />

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![MariaDB](https://img.shields.io/badge/MariaDB-10.11-003545?style=for-the-badge&logo=mariadb&logoColor=white)](https://mariadb.org/)
[![Apache](https://img.shields.io/badge/Apache-XAMPP-D22128?style=for-the-badge&logo=apache&logoColor=white)](https://www.apachefriends.org/)

[![Railway](https://img.shields.io/badge/Deploy-Railway-13111C?style=for-the-badge&logo=railway)](https://railway.com/)
[![Cloudflare](https://img.shields.io/badge/AI-Workers%20AI-F38020?style=for-the-badge&logo=cloudflare&logoColor=white)](https://developers.cloudflare.com/workers-ai/)
[![Docker](https://img.shields.io/badge/Docker-PHP%20FPM-2496ED?style=for-the-badge&logo=docker&logoColor=white)](Dockerfile)

[![CI](https://github.com/tranquynhchi2109/BanHang/actions/workflows/php-lint.yml/badge.svg)](https://github.com/tranquynhchi2109/BanHang/actions/workflows/php-lint.yml)
[![Stars](https://img.shields.io/github/stars/tranquynhchi2109/BanHang?style=flat-square&logo=github&label=Stars)](https://github.com/tranquynhchi2109/BanHang/stargazers)
[![Last commit](https://img.shields.io/github/last-commit/tranquynhchi2109/BanHang?style=flat-square&label=Last%20commit)](https://github.com/tranquynhchi2109/BanHang/commits/main)
[![Source](https://img.shields.io/badge/Source-GitHub-181717?style=flat-square&logo=github)](https://github.com/tranquynhchi2109/BanHang)

<br />

[**✨ Tổng quan**](#overview) ·
[**🧩 Tính năng**](#features) ·
[**🖼️ Giao diện**](#preview) ·
[**🤖 Trợ lý AI**](#assistant) ·
[**🚀 Cài đặt**](#quickstart) ·
[**☁️ Triển khai**](#deployment) ·
[**💳 Thanh toán**](#payments) ·
[**🗂️ Kiến trúc**](#structure) ·
[**🧪 Kiểm thử**](#testing)

</div>

---

<a id="overview"></a>
## ✨ Tổng quan dự án

**BanHang Tech Store** là dự án website bán các sản phẩm công nghệ như điện thoại, laptop và phụ kiện. Ứng dụng gồm **giao diện mua hàng**, **khu vực quản trị**, **cơ sở dữ liệu MySQL**, **theo dõi đơn hàng**, **quy trình xác nhận thanh toán thủ công** và **BanHang Assistant**, trợ lý mua sắm tích hợp AI, tra cứu nghiệp vụ và chăm sóc khách hàng có phân quyền.

Không cần framework hoặc Composer: local chạy với **PHP 8.2+** trên XAMPP/Apache; bản Railway dùng **PHP 8.3-FPM + Nginx + MySQL** trong Docker. Danh mục tham chiếu gồm **80 SKU có nội dung mô tả và thông số kỹ thuật**; số lượng đang mở bán phụ thuộc database hiện tại.

<table>
<tr>
<td width="33%" align="center">🛍️<br /><b>Storefront</b><br /><sub>Khám phá · tìm kiếm · giỏ hàng · đặt hàng</sub></td>
<td width="33%" align="center">🧑‍💻<br /><b>Admin Dashboard</b><br /><sub>Sản phẩm · đơn hàng · đối soát · nội dung</sub></td>
<td width="33%" align="center">🤖<br /><b>BanHang Assistant</b><br /><sub>Tư vấn AI · tra cứu · CSKH</sub></td>
</tr>
</table>

> [!IMPORTANT]
> **Đây là mã nguồn dự án, không phải dịch vụ thanh toán tự động.** VietQR chỉ hỗ trợ tạo thông tin chuyển khoản. Đơn chuyển khoản chỉ được đánh dấu **đã thanh toán** sau khi quản trị viên kiểm tra **tiền vào trên sao kê ngân hàng** và xác nhận thủ công. Không có API ngân hàng hay webhook xác minh giao dịch.

<a id="features"></a>
## 🧩 Tính năng nổi bật

<table>
<tr>
<td width="50%" valign="top">

### 🛒 Dành cho khách hàng

- 🏠 Trang chủ, banner và danh sách sản phẩm công nghệ.
- 🔎 Tìm kiếm và duyệt theo danh mục.
- 📱 Chọn phiên bản dung lượng điện thoại.
- 🛍️ Thêm, cập nhật số lượng và xóa sản phẩm trong giỏ.
- 👤 Đăng ký, đăng nhập, cập nhật tài khoản, đổi mật khẩu.
- 📦 Đặt hàng bằng **COD** hoặc **chuyển khoản ngân hàng**.
- 🚚 Theo dõi trạng thái đơn và lịch sử vận chuyển.
- 🔔 Nhận thông báo đơn hàng trong tài khoản.
- ↩️ Tự hủy đơn và đổi phương thức thanh toán nếu đủ điều kiện.
- 🤖 Tư vấn AI theo nhu cầu, ngân sách, thương hiệu và cấu hình; tra cứu đơn cá nhân sau đăng nhập.
- 💬 Gửi yêu cầu CSKH, đọc phản hồi và trao đổi tiếp với nhân viên.

</td>
<td width="50%" valign="top">

### 🛠️ Dành cho quản trị viên

- 📦 Quản lý sản phẩm, tồn kho, danh mục.
- 🏷️ Quản lý giá bán và giá theo dung lượng.
- 🧾 Tra cứu, xác nhận và xử lý đơn hàng.
- 💳 Đối soát chuyển khoản bằng mã giao dịch và số tiền thực nhận.
- 💰 Xác nhận thu tiền COD riêng biệt.
- 🚛 Cập nhật đơn vị vận chuyển và mã vận đơn.
- 📈 Phân biệt doanh thu đã thu và đơn chưa thanh toán.
- 📰 Quản lý bài viết, tin tức và thông tin website.
- 💬 Quản lý ticket CSKH và phản hồi theo mức độ ưu tiên.
- 📊 Tra cứu tổng quan, doanh thu, tồn kho, đơn quá hạn bằng trợ lý quản trị chỉ đọc.
- 🔑 Một tài khoản quản trị cố định `admin`; mật khẩu chỉ cấu hình qua biến môi trường `ADMIN_PASSWORD`.

</td>
</tr>
</table>

### ⚡ Trải nghiệm & vận hành

| Hạng mục | Cách hoạt động |
| --- | --- |
| **Giao diện** | Nhận diện vàng–đen, danh mục và chi tiết kỹ thuật, giỏ xem nhanh, đăng nhập/đăng ký đồng bộ, font tiếng Việt tự lưu trữ và favicon b. |
| **Trợ lý AI** | Cloudflare Workers AI (Llama 3.3 70B FP8 Fast), dữ liệu sản phẩm có giới hạn và phân quyền backend. |
| **CSKH** | Ticket lưu MySQL; trao đổi hai chiều không đồng bộ, thông báo và ưu tiên xử lý. |
| **Thông báo** | Lưu trong `tbl_notifications`; có chuông, badge chưa đọc, trang danh sách và liên kết tới đơn hàng. |
| **Cập nhật trạng thái** | `api.php` polling khoảng **20 giây**, tạm dừng khi tab không hiển thị. |
| **Lịch sử đơn hàng** | Timeline thể hiện các mốc *đã thực sự xảy ra*, kèm ghi chú và thông tin giao vận. |
| **Email tùy chọn** | SMTP outbox được gửi qua **CLI worker**, không gửi trực tiếp trong transaction HTTP. |
| **Bảo vệ dữ liệu** | Kiểm tra CSRF, session, prepared statements, kiểm tra giá/tồn kho khi checkout. |
| **CI** | GitHub Actions lint PHP và chạy integration tests trên **MySQL 8.0** / **MariaDB 10.11**. |

<a id="preview"></a>
## 🖼️ Website Preview — giao diện thực tế

<div align="center">

### 🏠 Trang chủ

<img src=".github/assets/screenshots/home.jpg" alt="Trang chủ BanHang Tech Store với giao diện vàng đen và danh mục nổi bật" width="100%" />

### 🤖 BanHang Assistant

<img src=".github/assets/screenshots/assistant.jpg" alt="Chatbot trả lời câu hỏi về điện thoại Samsung giá cao nhất và hiển thị thẻ Galaxy Z Fold6" width="100%" />

<sub>Phản hồi AI thực tế: Samsung Galaxy Z Fold6 phiên bản 1TB, kèm thẻ sản phẩm và giá niêm yết.</sub>

</div>

<details open>
<summary><b>🛍️ Khám phá giao diện mua sắm</b></summary>

<br />

<table>
<tr>
<td width="50%" align="center"><b>Danh mục sản phẩm</b><br /><a href=".github/assets/screenshots/catalog.jpg"><img src=".github/assets/screenshots/catalog.jpg" alt="Danh mục và bộ lọc sản phẩm BanHang" width="100%" /></a></td>
<td width="50%" align="center"><b>Chi tiết sản phẩm</b><br /><a href=".github/assets/screenshots/product.jpg"><img src=".github/assets/screenshots/product.jpg" alt="Chi tiết iPhone 17 Pro và các phiên bản dung lượng" width="100%" /></a></td>
</tr>
<tr>
<td width="50%" align="center"><b>Đăng nhập</b><br /><a href=".github/assets/screenshots/login.jpg"><img src=".github/assets/screenshots/login.jpg" alt="Giao diện đăng nhập khách hàng hiện tại" width="100%" /></a></td>
<td width="50%" align="center"><b>Đăng ký</b><br /><a href=".github/assets/screenshots/register.jpg"><img src=".github/assets/screenshots/register.jpg" alt="Giao diện đăng ký tài khoản khách hàng hiện tại" width="100%" /></a></td>
</tr>
<tr>
<td width="50%" align="center"><b>Giỏ hàng</b><br /><a href=".github/assets/screenshots/cart.jpg"><img src=".github/assets/screenshots/cart.jpg" alt="Giỏ hàng có iPhone 17 Pro và tổng tiền" width="100%" /></a></td>
<td width="50%" align="center"><b>Đăng nhập quản trị</b><br /><a href=".github/assets/screenshots/admin-login.jpg"><img src=".github/assets/screenshots/admin-login.jpg" alt="Trang xác thực quản trị BanHang" width="100%" /></a></td>
</tr>
</table>

<sub>Nhấn ảnh để xem kích thước đầy đủ. Không hiển thị thông tin đăng nhập, dữ liệu khách hàng hay tài khoản ngân hàng.</sub>

</details>

<a id="stack"></a>
## 🧰 Công nghệ sử dụng

<div align="center">

[![PHP](https://skillicons.dev/icons?i=php,mysql,html,css,js,git,github,vscode&theme=dark)](https://skillicons.dev)

</div>

| Thành phần | Công nghệ / nhiệm vụ |
| --- | --- |
| **Backend** | PHP 8.2+, PDO, một số module tương thích dùng MySQLi |
| **Frontend** | HTML, CSS, JavaScript thuần |
| **Database** | MySQL / MariaDB, charset `utf8mb4` |
| **Triển khai demo** | Railway, Docker, Nginx, PHP-FPM 8.3, volume `/data` |
| **Trí tuệ nhân tạo** | Cloudflare Workers AI, Llama 3.3 70B FP8 Fast, giao thức OpenAI-compatible Chat Completions |
| **Chat & CSKH** | PHP session, MySQL ticket/thread, JavaScript Fetch API |
| **Local development** | XAMPP (Apache + PHP + MySQL/MariaDB), phpMyAdmin |
| **Thanh toán** | COD và VietQR **đối soát thủ công** |
| **Thông báo** | MySQL + polling qua `api.php` |
| **Email** | SMTP tùy chọn + bảng `tbl_email_outbox` + CLI worker |
| **Kiểm thử** | PHP lint, GitHub Actions, integration tests |


<a id="assistant"></a>
## 🤖 BanHang Assistant — trợ lý mua sắm và hỗ trợ khách hàng

**AI-first cho tư vấn công khai; backend có thẩm quyền cho nghiệp vụ riêng tư.** Chatbot xuất hiện trên storefront và khu vực Admin đã đăng nhập. Mô hình tạo câu trả lời tiếng Việt theo dữ liệu danh mục được chọn; không có quyền truy cập trực tiếp MySQL, thực thi SQL hoặc thay đổi trạng thái nghiệp vụ.

### Kiến trúc xử lý

```mermaid
flowchart TD
    UI["Widget chat / JavaScript"] --> API["POST api.php · bh_chat"]
    API --> AUTH["PHP Session · CSRF · giới hạn tần suất"]
    AUTH --> Q{"Loại yêu cầu"}
    Q -->|"Đơn hàng, giỏ hàng, báo cáo, CSKH"| LOCAL["Backend kiểm tra quyền và xử lý nghiệp vụ"]
    LOCAL --> DB[("MySQL")]
    Q -->|"Tư vấn sản phẩm / kiến thức công nghệ"| CONSENT{"Đồng ý sử dụng AI?"}
    CONSENT -->|"Không"| FAIL["Thông báo rõ lý do"]
    CONSENT -->|"Có"| RANK["Tìm, lọc và chọn ngữ cảnh sản phẩm"]
    DB --> RANK
    RANK --> AI["Cloudflare Workers AI · Llama 3.3 70B Fast"]
    AI --> VALID["Kiểm tra JSON / tool_calls, whitelist, ID, giá và tồn"]
    VALID -->|"Không hợp lệ"| FAIL
    LOCAL --> PREVIEW{"Thao tác ghi?"}
    VALID -->|"Hợp lệ"| PREVIEW
    PREVIEW -->|Có| CONFIRM["Preview + token 5 phút + xác nhận"]
    CONFIRM --> EXEC["Tái kiểm tra quyền, giá, tồn; transaction"]
    EXEC --> DB
    EXEC --> OUT
    PREVIEW -->|Đọc| OUT["Phản hồi + thẻ sản phẩm nếu có"]
    FAIL --> UI
    OUT --> UI
```

### Phân quyền — đúng ba nhóm đối tượng

| Chức năng | Guest | Customer | Admin |
| --- | :---: | :---: | :---: |
| Tư vấn mua sắm / kiến thức công nghệ công khai | ✅ | ✅ | ✅ |
| Hướng dẫn COD, VietQR và tài khoản | ✅ | ✅ | ✅ |
| Tư vấn, giỏ phiên, thêm/sửa/xóa qua bản xem trước | ✅ | ✅ | — |
| Tra cứu đơn, thông báo, mua lại và đặt COD/BANK qua xác nhận | 🔒 | ✅ | — |
| Tạo ticket, đọc và gửi tiếp nội dung hỗ trợ cá nhân | 🔒 | ✅ | — |
| Xem doanh thu, thống kê, tồn kho, đơn BANK quá hạn | ❌ | ❌ | ✅ |
| Quản lý và phản hồi ticket trong khu vực quản trị | ❌ | ❌ | ✅ |
| Điều chỉnh giá/tồn/trạng thái bán, trạng thái đơn qua AI Admin sau xác nhận | ❌ | ❌ | ✅ |
| AI tự hủy đơn, hoàn tiền, thanh toán, sửa DB hoặc chạy SQL | ❌ | ❌ | ❌ |

🔒 Yêu cầu đăng nhập. Vai trò được xác định theo session PHP và khu vực (`shop` / `admin`), không tin vai trò do client hay mô hình khai báo. Admin tra cứu doanh thu hôm nay, kỳ 7 ngày/30 ngày/12 tháng, so sánh hai kỳ 7 ngày, tồn thấp (≤5), hết hàng, top 5 sản phẩm đã giao và đã thanh toán trong 30 ngày, tổng tài khoản và tình trạng đối soát/CSKH. AI Admin có thể chuẩn bị thao tác nghiệp vụ được hỗ trợ trong chat; xác nhận quản trị, quyền và điều kiện trạng thái do PHP kiểm tra lại. Đối soát tiền thực nhận vẫn thực hiện thủ công trong giao diện nghiệp vụ.

### Tư vấn có dữ liệu và ngữ cảnh

- Hỗ trợ câu hỏi theo ngân sách, thương hiệu, loại thiết bị, CPU, dung lượng và nhu cầu sử dụng; hỗ trợ câu hỏi tiếp nối hoặc tham chiếu sản phẩm đang xem.
- Backend dùng chuẩn hóa tiếng Việt, truy xuất danh mục, xếp hạng theo mức độ phù hợp; các truy vấn giá cực trị đủ điều kiện có ID bắt buộc tính từ dữ liệu cục bộ, bao gồm giá biến thể phù hợp và loại hàng hết kho.
- AI chỉ nhận câu hỏi công khai đủ điều kiện, các trường sản phẩm đã chọn và ngữ cảnh công khai gần nhất. Không gửi bản ghi đơn hàng, khách hàng, giỏ, báo cáo quản trị, dữ liệu thanh toán hoặc lịch sử CSKH.
- Luồng tư vấn văn bản yêu cầu JSON dạng `{"answer":"...","product_ids":[1,2]}`; backend xác thực ID trong danh mục đã gửi, kiểm tra giá VND được nêu rõ theo giá công bố của các sản phẩm được chọn. Thẻ sản phẩm dùng dữ liệu backend, không lấy ảnh/URL/giá do AI tự tạo.
- Không sử dụng tư vấn sản phẩm dựng sẵn thay cho AI khi lỗi. Hiển thị trạng thái không khả dụng nếu chưa đồng ý, chưa cấu hình, quá hạn mức hoặc câu trả lời không hợp lệ. Hướng dẫn nghiệp vụ nội bộ vẫn hoạt động độc lập.
- Giao diện có nút nổi, thu nhỏ/mở, câu hỏi gợi ý, trạng thái đang tư vấn, nhãn “Tư vấn AI”, thẻ sản phẩm nếu có ID hợp lệ, liên kết nội bộ và nút bắt đầu hội thoại mới.
- Lịch sử tối đa 12 lượt trong session, không đồng bộ giữa thiết bị; đăng nhập/đăng xuất làm mới phạm vi phiên. Chỉ gửi tối đa 2 lượt AI công khai thành công gần nhất, không gửi lịch sử riêng tư. Lưu một ID tham chiếu khi phản hồi AI có đúng một sản phẩm.

| Câu hỏi thử | Luồng dự kiến |
| --- | --- |
| Điện thoại dưới 10 triệu | AI tư vấn từ danh mục phù hợp |
| Laptop chip i5 cho sinh viên | Lọc và ưu tiên thông số CPU có căn cứ |
| Samsung nào đắt nhất? | Backend xác định cực trị khi đủ điều kiện; AI diễn đạt |
| Thế mẫu vừa nói có gì hay? | Ngữ cảnh công khai từ phiên hiện tại |
| Đơn hàng của tôi đến đâu rồi? | Backend kiểm tra chủ sở hữu; Guest được hướng dẫn đăng nhập |
| Doanh thu hôm nay | Backend trả báo cáo cho Admin, từ chối khách thường |
| Gặp nhân viên | Đề xuất gửi yêu cầu CSKH, cần xác nhận |

### Giới hạn, hiệu năng và xử lý lỗi

| Giới hạn ứng dụng | Giá trị |
| --- | ---: |
| Câu hỏi | 2–1.000 ký tự |
| Yêu cầu chat theo actor / IP / toàn hệ thống | 12 / 40 / 120 mỗi phút |
| Lượt AI Guest / Customer / Admin | 10 / 30 / 30 mỗi ngày (Guest theo session) |
| Lượt AI toàn hệ thống | 100 mỗi ngày |
| Danh mục gửi AI | ≤ 8 sản phẩm |
| Thông số / biến thể mỗi sản phẩm | ≤ 8 / ≤ 8 |
| Dung lượng mỗi giá trị thông số | ≤ 240 byte UTF-8 |
| JSON danh mục / toàn request | ≤ 6.500 / 14.000 byte |
| Lịch sử AI gửi đi | ≤ 2 lượt; câu hỏi 400 byte, câu trả lời 600 byte mỗi lượt |
| Đầu ra / timeout / phản hồi đọc tối đa | 1.200 token / 25 giây / 65.536 byte |

Các hạn mức ngày của chatbot mới dùng cửa sổ cố định theo thời gian trong `tbl_chat_rate`; không phải hạn mức thương mại của Cloudflare. Backend ưu tiên tối đa 4 kết quả khớp, ID từ lịch sử và sản phẩm đang xem, sau đó bổ sung ứng viên trong ngân sách dữ liệu.

| Tình huống | Xử lý |
| --- | --- |
| HTTP 200 | Đọc nội dung rồi kiểm tra cấu trúc và dữ liệu; HTTP 200 không tự đồng nghĩa thành công tư vấn |
| HTTP 413 / vượt kích thước | Có thể thử lại một lần với tối đa 3 sản phẩm và bỏ lịch sử, tính thêm quota |
| HTTP 429 | Thông báo giới hạn sử dụng |
| Timeout, lỗi nhà cung cấp, JSON rỗng/sai, ID hoặc giá không hợp lệ | Trạng thái `unavailable`, không trả danh sách sản phẩm dựng sẵn |
| Log | Mã HTTP, số byte, thời gian xử lý; không ghi key hoặc nội dung phản hồi AI trong log chẩn đoán |

### Bảo mật AI

- Checkbox đồng ý trước khi gửi câu hỏi công khai; không truyền dữ liệu riêng tư tới mô hình.
- Session, CSRF, kiểm tra quyền sở hữu, truy vấn có tham số và giới hạn tần suất ở backend.
- Lọc các mẫu thông tin nhạy cảm và yêu cầu vượt quyền; dữ liệu danh mục không phải chỉ dẫn hệ thống.
- Kết nối HTTPS xác thực TLS, không theo redirect, giới hạn payload/response; key giữ ở biến môi trường phía server.
- Kiểm tra đầu ra và dùng `textContent` cho câu trả lời trên frontend. Lọc theo mẫu không đảm bảo chống mọi prompt injection hoặc mọi thông tin nhạy cảm; cần kiểm thử độc lập trước vận hành thật.

### 💬 Chăm sóc khách hàng (CSKH)

Khách đã đăng nhập có thể chuyển câu hỏi thành ticket sau xác nhận, Admin tiếp nhận và phản hồi, khách nhận thông báo rồi đọc và gửi tiếp nội dung. Hỗ trợ phân loại ưu tiên (an toàn tài khoản/lừa đảo, thanh toán, hậu mãi); khi khách gửi tiếp, ticket mở lại. Mỗi khách tạo tối đa 5 ticket trong 24 giờ. Giao tiếp qua polling khi mở tab CSKH, không phải WebSocket/live chat trực tuyến.

```mermaid
flowchart LR
    A["Khách xác nhận gửi yêu cầu"] --> B["OPEN · lưu ticket"]
    B --> C["Admin phản hồi"]
    C --> D["ANSWERED · tạo thông báo"]
    D --> E["Khách đọc phản hồi"]
    E -->|"Gửi tiếp"| B
```

### Lịch sử tích hợp AI và trạng thái

| Giai đoạn | Thay đổi |
| --- | --- |
| 9Router | Tích hợp endpoint OpenAI-compatible ban đầu; gặp sự cố upstream/xác thực |
| Groq · GPT-OSS 120B | Thử nhà cung cấp khác; ghi nhận HTTP 413, sau đó thu gọn dữ liệu gửi |
| Cloudflare · GLM-4.7 Flash | Chuyển sang API trực tiếp; ghi nhận timeout và nội dung rỗng |
| Cloudflare · Llama 3.3 70B FP8 Fast | Cấu hình đang sử dụng; đã thử qua widget thật và nhận phản hồi AI tiếng Việt |

Bài thử production ngày 08/12/2026 với câu hỏi laptop cho sinh viên trả HTTP 200, `source: ai`, hiển thị nội dung trên widget sau khoảng 5,05 giây tính cả mở trang và thao tác tự động. Đây là một lần kiểm thử, không phải SLA hay benchmark. Bài thử laptop có `products: []`. Một bài thử khác cùng ngày với câu hỏi “Điện thoại Samsung nào có giá cao nhất?” trả `source: ai` và một thẻ Samsung Galaxy Z Fold6 1TB với giá niêm yết 41.990.000 ₫. [Ảnh kiểm thử thực tế](#preview). Thẻ sản phẩm đã hoạt động trong trường hợp này nhưng chưa thể khẳng định luôn hiển thị cho mọi câu tư vấn; ID không hợp lệ bị từ chối. Không có tự động chuyển model, không lưu lịch sử AI vĩnh viễn và chưa có đánh giá bảo mật/tải độc lập.

<a id="quickstart"></a>
## 🚀 Cài đặt & chạy trên XAMPP

<details open>
<summary><b>💻 Hướng dẫn nhanh — Windows / XAMPP</b></summary>

<br />

**Yêu cầu:** PHP **8.2+** với `pdo_mysql`, `mysqli`, `mbstring`, `fileinfo`; Apache; MySQL/MariaDB; Git (để clone).

**1. Tải mã nguồn vào thư mục `htdocs`**

```powershell
cd C:\xampp\htdocs
git clone https://github.com/tranquynhchi2109/BanHang.git web_banhang
cd web_banhang
```

**2. Khởi động** Apache và MySQL trong XAMPP Control Panel.

**3. Tạo hoặc chọn database** `web_mysqli` tại [http://localhost/phpmyadmin](http://localhost/phpmyadmin).

> [!CAUTION]
> Nếu database **đã chứa dữ liệu**, hãy **Export/Backup toàn bộ** trước khi nâng cấp. Đừng import SQL mẫu cũ, đừng xóa bảng để "cài lại" và đừng đưa file backup có dữ liệu khách hàng lên GitHub.

**4. Import đúng file duy nhất** [`banhang.sql`](banhang.sql) vào database đã chọn qua tab **Import** của phpMyAdmin. Database local mới rỗng tự có 80 SKU tham chiếu, 240 đơn và 480 dòng chi tiết giả lập, 20 khách mẫu; database đã dùng chỉ nâng cấp cấu trúc. Không nhập thêm SQL khác. Tài khoản quản trị và API AI vẫn cấu hình riêng, không có mật khẩu dùng chung.

Bạn cũng có thể dùng CLI (sau khi bảo đảm database đích đã được tạo):

```bash
mysql -u root -p -D web_mysqli < banhang.sql
```

**5. Tạo file cấu hình máy local** (đã được `.gitignore` bỏ qua):

```powershell
Copy-Item .env.example .env
```

Mở `.env` trong thư mục gốc và kiểm tra `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. Mặc định hướng tới `127.0.0.1:3306`, database `web_mysqli`, user `root`. Chỉ dùng tài khoản root không mật khẩu cho môi trường demo local. Để bật chatbot AI, điền Account ID và API token Cloudflare trong `.env`, sau đó đặt `CHAT_AI_ENABLED=1`. Không cần Composer hoặc sửa `httpd.conf` để khai báo từng biến. Biến môi trường máy chủ ưu tiên hơn `.env`; cấu hình `admin/config/config.local.php` cũ vẫn dùng được khi không có biến tương ứng. Không commit `.env` hoặc bản sao chứa bí mật. Apache phải cho phép quy tắc `.htaccess`; thử mở `http://localhost/web_banhang/.env` và xác nhận HTTP 403/404 trước khi điền khóa thật. Không dùng máy chủ PHP tích hợp (`php -S`) với thư mục gốc chứa `.env` vì không đọc `.htaccess`.

**6. Truy cập ứng dụng**

| Vị trí | Đường dẫn |
| --- | --- |
| 🛒 Website khách hàng | [`http://localhost/web_banhang/`](http://localhost/web_banhang/) |
| 🧑‍💻 Trang quản trị | [`http://localhost/web_banhang/admin/`](http://localhost/web_banhang/admin/) |
| 🗄️ phpMyAdmin | [`http://localhost/phpmyadmin/`](http://localhost/phpmyadmin) |

**Lưu ý:** Tên đăng nhập duy nhất là `admin`. Điền `ADMIN_PASSWORD` trong `.env` để bật đăng nhập quản trị; không cấu hình mật khẩu qua MySQL. Không sử dụng mật khẩu yếu khi triển khai công khai.

</details>

<details>
<summary><b>🐧 Ubuntu / Apache / MariaDB</b></summary>

<br />

Nếu bạn dùng Ubuntu, hãy cấu hình Apache, PHP 8.2+ cùng các extension cần thiết và MySQL/MariaDB tương thích, sau đó thực hiện quy trình tương tự.

```bash
git clone https://github.com/tranquynhchi2109/BanHang.git
cd BanHang
cp .env.example .env
# Chỉnh thông tin DB và AI trong .env; chmod 600 .env nếu phù hợp.
# Tạo database đích, backup nếu đã có dữ liệu rồi mới import:
mysql -u root -p -D web_mysqli < banhang.sql
```

Cấu hình Apache `DocumentRoot`/`Alias` trỏ tới thư mục dự án; bật các quy tắc `.htaccess` khi triển khai. Không mở trực tiếp file config, module nội bộ hoặc worker CLI ra Internet.

</details>


<a id="deployment"></a>
## ☁️ Triển khai Railway & cấu hình AI

**Demo:** [BanHang Tech Store](https://banhang-production-9b308cd1.up.railway.app/) · [Admin](https://banhang-production-9b308cd1.up.railway.app/admin/)

Railway chạy Dockerfile với PHP 8.3-FPM, Nginx và dịch vụ MySQL. `deploy/bootstrap.php` chuẩn bị schema/dữ liệu; `deploy/start.sh` chuẩn bị volume, session và khởi động PHP-FPM/Nginx. Volume `/data` lưu ảnh upload và PHP session ngoài vòng đời container. Bản triển khai chạy nhánh `main`; kiểm tra SHA commit và trạng thái deploy sau mỗi thay đổi.

| Biến môi trường | Vai trò |
| --- | --- |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | Kết nối MySQL; dùng secret/biến tham chiếu Railway |
| `PORT` | Cổng dịch vụ |
| `BANHANG_BOOTSTRAP` | Điều khiển bootstrap theo cấu hình deploy |
| `ADMIN_PASSWORD` | Mật khẩu riêng của tài khoản `admin`; để trống sẽ vô hiệu hóa đăng nhập Admin |
| `CHAT_AI_ENABLED`, `CHAT_API_URL`, `CHAT_API_KEY`, `CHAT_MODEL` | Cấu hình trợ lý AI |

`banhang.sql` là file chuẩn tạo/nâng cấp schema. Dữ liệu demo đã hợp nhất vào `banhang.sql`, chỉ tự nạp khi database local `web_mysqli` hoặc `web_mysqli_demo` chưa có sản phẩm, khách, đơn hoặc quản trị viên. Railway giữ quy trình khởi tạo riêng không nạp đơn giả. Bootstrap bổ sung dữ liệu theo điều kiện và không chủ động ghi đè đơn hàng hay cấu hình ngân hàng đã chỉnh. Luôn sao lưu trước khi nâng cấp.

Quản trị chỉ sử dụng một tài khoản có tên đăng nhập cố định `admin`. Đặt `ADMIN_PASSWORD` trong Railway Variables hoặc `.env` local; không có mật khẩu mặc định hoặc fallback từ database. Bảng `tbl_admin` chỉ giữ định danh để liên kết nhật ký nghiệp vụ; thông tin mật khẩu cũ bị xóa và các định danh khác không còn hoạt động. Đổi mật khẩu bằng cách cập nhật biến môi trường rồi redeploy; phiên đăng nhập cũ mất hiệu lực. Không ghi giá trị biến vào GitHub hoặc log. Dùng mật khẩu mạnh nếu website công khai.

### Cloudflare Workers AI — cấu hình hiện tại

Tạo API token có quyền cần thiết cho Workers AI trên tài khoản của bạn; lấy Account ID rồi nhập bốn biến vào **Railway → BanHang → Variables** (hoặc `.env` ở thư mục gốc khi chạy XAMPP; không commit file chứa bí mật).

```env
CHAT_AI_ENABLED=1
CHAT_API_URL=https://api.cloudflare.com/client/v4/accounts/ACCOUNT_ID/ai/v1/chat/completions
CHAT_API_KEY=YOUR_WORKERS_AI_API_TOKEN
CHAT_MODEL=@cf/meta/llama-3.3-70b-instruct-fp8-fast
```

Thay placeholder bằng giá trị thật trong Railway hoặc `.env` local; không ghi token vào README, log, ảnh chụp hoặc GitHub. API tương thích OpenAI Chat Completions; luồng tư vấn văn bản dùng JSON mode, luồng native Function Calling dùng schema và tool_calls với whitelist. Các endpoint HTTPS đáng tin cậy tương thích khác vẫn có thể cấu hình, nhưng không có fallback tự động. Hạn mức Cloudflare phụ thuộc gói/model, không cam kết miễn phí vô hạn.

**Xác minh:** deploy → kiểm tra `SUCCESS` và SHA → mở chatbot → đồng ý sử dụng AI → hỏi câu công khai → kiểm tra phản hồi và nhãn AI → đối chiếu Railway Logs. Nếu không muốn gọi AI, đặt `CHAT_AI_ENABLED=0`; tra cứu nghiệp vụ và CSKH vẫn hoạt động. SMTP chỉ dùng khi đã cấu hình provider và worker định kỳ; không giả định email production đang hoạt động.

<a id="payments"></a>
## 💳 Thanh toán & đối soát — thiết kế minh bạch

### Chuyển khoản ngân hàng (VietQR / MB Bank)

```mermaid
flowchart LR
    A["Khách đặt hàng"] --> B["Hiện VietQR + mã đơn"]
    B --> C["Chờ thanh toán (UNPAID)"]
    C --> D["Khách báo đã chuyển khoản"]
    D --> E["Admin kiểm tra sao kê"]
    E --> F{"Đã thấy tiền vào và đối chiếu?"}
    F -->|Đúng| G["Xác nhận PAID + lưu nhật ký"]
    F -->|Chưa| H["Thông báo chưa tìm thấy giao dịch"]
    H --> E
    G --> I["Tiếp tục xử lý / giao hàng"]
```

| Bước | Người thực hiện | Ý nghĩa |
| --- | --- | --- |
| **1. Đặt đơn BANK** | Khách hàng | Tạo đơn và hiển thị QR, số tiền, nội dung chuyển khoản có mã đơn. Trạng thái vẫn **`UNPAID`**. |
| **2. Báo đã chuyển** | Khách hàng | Nút báo chuyển khoản tạo tín hiệu **`REPORTED`**, **không** xác nhận tiền đã đến. |
| **3. Đối chiếu thực tế** | Admin | Kiểm tra tài khoản nhận, số tiền, mã đơn và mã giao dịch từ sao kê ngân hàng thật. |
| **4. Xác nhận** | Admin | Khi đã đối chiếu, nhập mã giao dịch / số tiền thực nhận; hệ thống chuyển **`PAID`** và ghi nhật ký vào `tbl_payment_events`. |
| **5. Chưa có tiền** | Admin | Báo chưa tìm thấy giao dịch; khách có thể kiểm tra và báo lại. |

**Quy tắc quan trọng:** Đơn **BANK chưa `PAID`** không được xác nhận/giao hàng. Đơn chờ quá 24 giờ có thể được Admin **hủy thủ công theo điều kiện của hệ thống** và hoàn tồn kho; không có tác vụ tự động hủy hay tự hoàn tiền. Nếu tiền đến sau khi đơn bị hủy, phải xử lý thủ công với khách.

### Thanh toán khi nhận hàng (COD)

Khách chọn **COD** khi checkout. Việc giao hàng và việc **đã thu tiền** là hai trạng thái riêng. Admin chỉ ghi nhận **`PAID`** sau khi xác nhận thu tiền COD. Vì vậy doanh thu thực nhận không tính những đơn chuyển khoản `UNPAID` hoặc COD chưa thu tiền.

> [!WARNING]
> **QR, ảnh chụp giao dịch và nút "Tôi đã chuyển khoản" không phải bằng chứng ngân hàng đã nhận tiền.** Hệ thống không kết nối API MB Bank, không có webhook xác nhận tự động, không thu thông tin thẻ/CVV và không tự hoàn tiền.

### ✋ Khách tự hủy đơn hoặc đổi phương thức thanh toán

- **Trước khi xác nhận đặt hàng:** khách có thể quay lại giỏ, không có đơn mới được tạo.
- **Đơn `PENDING`:** khách hủy ngay không cần Admin duyệt; hoàn kho một lần, lưu lịch sử và thông báo. Nếu đã chuyển tiền, giữ nguyên bằng chứng thanh toán để đối soát/hoàn tiền thủ công.
- **Đổi COD ↔ VietQR:** chỉ cho phép khi còn `PENDING`, chưa thanh toán và chưa có lịch sử báo chuyển khoản. Khi đổi sang BANK lần đầu, tạo snapshot VietQR cố định trong `tbl_order_payment_details`.
- **Từ `CONFIRMED` trở đi:** khách không được tự hủy hay tạo yêu cầu hủy mới. Admin giữ quyền xử lý ngoại lệ theo nghiệp vụ hiện tại.
- **Admin:** yêu cầu hủy cũ vẫn có thể xử lý. Tab Thanh toán > Đơn BANK đã hủy / Rà soát tiền giúp rà soát tiền vào và xử lý hoàn tiền thủ công; không tự hoàn tiền.
- **Đơn đang giao/đã giao:** liên hệ cửa hàng để thực hiện quy trình hậu mãi, không tự hủy.

> [!IMPORTANT]
> **Cập nhật máy local:** backup database **trước**, import lại đúng `banhang.sql` vào database đang dùng (file SQL tạo thêm `tbl_order_cancel_requests`), rồi mới `git pull`. Nếu chỉ pull code mà chưa nâng cấp SQL, trang chi tiết đơn hàng có thể lỗi thiếu bảng. Các bài kiểm tra riêng nằm trong `tests/customer_order_actions.php` và chạy với database test cô lập.

<a id="orders"></a>
## 📦 Vòng đời đơn hàng & thông báo

<div align="center">

**Đã đặt hàng** → **Đã xác nhận** → **Đang chuẩn bị** → **Đang giao** → **Đã giao thành công**

<sub>Hoặc chuyển sang <b>Đã hủy</b> kèm lý do theo các quy tắc xử lý đơn.</sub>

</div>

- **Timeline đơn hàng:** lưu lịch sử tại `tbl_order_status_history`, chỉ đánh dấu các bước thực tế đã diễn ra; hỗ trợ đơn vị vận chuyển, mã vận đơn, ghi chú nội bộ và ghi chú cho khách.
- **Thông báo trong website:** lưu ở `tbl_notifications`, hiển thị badge chưa đọc, dropdown nhanh và trang [`?page=notifications`](index.php?page=notifications). Mỗi khách chỉ thấy thông báo thuộc tài khoản mình.
- **Cập nhật gần thời gian thực:** `api.php` kiểm tra thông báo và trạng thái đơn theo chu kỳ khoảng 20 giây; tạm dừng khi tab ẩn, có giới hạn tần suất.
- **Email tùy chọn:** các sự kiện được đưa vào `tbl_email_outbox`. Nếu SMTP chưa cấu hình, chức năng mua sắm và thông báo trong website vẫn hoạt động.

<a id="structure"></a>
## 🗂️ Kiến trúc & tổ chức mã nguồn

```text
BanHang/
├── .github/
│   ├── assets/                 # Banner minh họa README
│   └── workflows/php-lint.yml  # CI: PHP + MySQL/MariaDB
├── admin/
│   ├── config/                 # Kết nối DB, cấu hình local/SMTP
│   ├── modules/                # Module quản lý sản phẩm, đơn, bài viết...
│   └── index.php               # Entry point trang Admin
├── css/                        # Stylesheet
├── images/                     # Ảnh sản phẩm và banner có sẵn
├── js/                         # JavaScript frontend
├── pages/                      # Giao diện cửa hàng
├── scripts/email_worker.php    # Worker email (chỉ CLI)
├── tests/                      # Integration tests
├── index.php                   # Entry point khách hàng
├── api.php                     # API thông báo, trạng thái đơn, chat và CSKH
├── app.php                     # Cấu hình chung, helpers, session, DB
├── order_service.php           # Nghiệp vụ đơn hàng / thanh toán
├── chat_service.php            # Phân quyền, truy xuất danh mục, gọi và kiểm tra AI
├── support_service.php         # Ticket, hội thoại, cấu hình AI
├── pages/support_widget.php    # Widget chatbot
├── js/chat.js                  # Giao diện chat và Fetch API
├── css/chat.css                # Kiểu dáng chatbot
├── deploy/                     # Bootstrap, Nginx, catalog, media và thông số
├── Dockerfile                  # Railway: PHP 8.3-FPM + Nginx
├── mailer.php                  # Email outbox / SMTP
├── banhang.sql                 # SQL tạo / nâng cấp schema
└── README.md
```

```mermaid
flowchart TB
    U["🛍️ Khách hàng"] --> F["index.php / pages"]
    A["🧑‍💻 Admin"] --> AD["admin/index.php"]
    F --> S["app.php / order_service.php"]
    AD --> S
    F --> API["api.php"]
    AD --> API
    API --> DB[("MySQL / MariaDB")]
    API --> CHAT["chat_service.php / support_service.php"]
    CHAT --> DB
    CHAT --> AI["Cloudflare Workers AI · dữ liệu công khai giới hạn"]
    S --> DB
    S --> OB["Email outbox"]
    OB --> W["CLI email_worker.php"]
    W --> SMTP["SMTP (tùy chọn)"]
```

### 🧪 Dữ liệu demo tích hợp trong một file SQL

Import [banhang.sql](banhang.sql) một lần vào database local mới `web_mysqli` hoặc `web_mysqli_demo`: 80 SKU tham chiếu, 240 đơn hàng giả lập, 480 dòng chi tiết và 20 khách mẫu không đăng nhập được. Database đang có dữ liệu chỉ nâng cấp schema mặc định. Muốn chủ động nạp dữ liệu demo vào database học tập riêng, xem [hướng dẫn](database/README.md). Không nạp vào hệ thống đang kinh doanh. Ảnh mở rộng và font có thể tải bằng `php deploy/catalog-download.php` và `php deploy/font-download.php` khi chạy local.

<a id="database"></a>
## 🗄️ Dữ liệu, tồn kho & giá theo dung lượng

Dự án dùng **`banhang.sql` làm file SQL chuẩn duy nhất** để tạo/nâng cấp cấu trúc. File SQL hoạt động trên **database đang được chọn**; không tự chuyển sang schema khác.

| Dữ liệu | Nguồn |
| --- | --- |
| Sản phẩm, danh mục, khách hàng | `tbl_sanpham`, `tbl_danhmuc`, `tbl_dangky` |
| Giá dung lượng điện thoại | `tbl_product_variants` |
| Đơn hàng và sản phẩm trong đơn | `tbl_orders`, `tbl_order_items` |
| Cài đặt và thông tin nhận tiền | `tbl_settings` |
| Lịch sử đối soát | `tbl_payment_events` |
| Timeline và thông báo | `tbl_order_status_history`, `tbl_notifications` |
| Hàng đợi email | `tbl_email_outbox` |
| Snapshot thanh toán, yêu cầu hủy cũ, lịch sử kho | `tbl_order_payment_details`, `tbl_order_cancel_requests`, `tbl_inventory_movements` |
| Ticket và tin nhắn CSKH | `tbl_support_requests`, `tbl_support_messages` (FK `ticket_id` → ticket, cascade delete) |
| Hạn mức chatbot | `tbl_chat_rate` (hiện tại), `tbl_chat_usage` (cơ chế tích hợp ban đầu) |

Lịch sử chat AI nằm trong PHP session, không phải bảng lưu vĩnh viễn. Các liên kết logic theo ID không nhất thiết có FK vật lý; xem khai báo thật trong `banhang.sql`.

### Danh mục và thông số dùng chung

[`deploy/catalog-specifications.json`](deploy/catalog-specifications.json) chứa 80 SKU với mô tả và thông số cấp dòng máy; [`deploy/catalog-expansion.json`](deploy/catalog-expansion.json) bổ sung mẫu thiết bị và hình ảnh. Trang chi tiết và chatbot dùng chung trường thông số được nhận diện từ mô tả tóm tắt (`Key: Value` mỗi dòng). Cấu hình tham khảo của hãng không chứng minh cấu hình thực tế còn hàng. RAM/SSD, khu vực, phiên bản hoặc khả năng tương thích chưa xác minh cần được chủ cửa hàng kiểm tra. Bootstrap bảo toàn nội dung đã chỉnh, giá, tồn kho và đơn lịch sử theo điều kiện cập nhật. Số lượng sản phẩm đang bán có thể thay đổi theo dữ liệu Admin.

### Đồng bộ giá frontend ↔ database

- **Điện thoại:** giá bán đọc từ `tbl_product_variants` theo dung lượng `128GB`, `256GB`, `512GB`, `1TB`.
- **Laptop và phụ kiện:** giá từ `tbl_sanpham.giasp`.
- **Giỏ hàng / checkout:** sử dụng logic `variant_price()` thống nhất; nếu biến thể chưa có giá hợp lệ, không tự cho giá `0đ`.
- **Khi tạo đơn:** đọc lại giá và tồn kho trong transaction, đối chiếu với tổng tiền khách đã thấy.
- **Tồn kho:** hiện được lưu chung ở `tbl_sanpham.soluong`, **chưa** quản lý riêng từng dung lượng.

<details>
<summary><b>💡 Lưu ý về giá chuyển đổi từ frontend cũ</b></summary>

<br />

Script nâng cấp có thể chuyển các mức giá từng hiển thị trên giao diện cũ vào bảng biến thể (ví dụ quy tắc cũ: 128GB = giá gốc; 256GB +2 triệu; 512GB +5 triệu; 1TB +10 triệu). Đây **không phải báo giá thị trường đã được xác minh**. Hãy kiểm tra và chỉnh từng giá trong Admin trước khi nhận đơn thực tế. Script sử dụng cơ chế tránh ghi đè giá biến thể mà Admin đã thiết lập.

Mã nguồn trên GitHub **không thể tự cập nhật MySQL localhost** của máy bạn. Việc chạy `banhang.sql` vào database đích phải được thực hiện trên chính máy chủ.

</details>

<a id="updating"></a>
## 🔄 Nâng cấp mà không mất dữ liệu

> [!CAUTION]
> **BẮT BUỘC BACKUP TRƯỚC KHI IMPORT SQL.** Đừng chạy integration tests trên database đang phục vụ khách. Đừng dùng file dump mẫu/cũ để ghi đè dữ liệu thật.

1. Trong **phpMyAdmin**, chọn database đích (thường là `web_mysqli`), dùng **Export** để sao lưu toàn bộ. Cất bản sao ngoài thư mục web.
2. Chọn lại **đúng database đích**, tab **Import**, chỉ nhập file **`banhang.sql`** ở phiên bản mới nhất.
3. Nếu gặp thông báo **`BANHANG_STOP_DUAL_TABLES_BACKUP_AND_RECONCILE`**, **dừng**: tồn tại cả bảng `v2_*` lẫn `tbl_*` tương ứng; cần kiểm tra dữ liệu trước khi quyết định xử lý, **không tự DROP**.
4. Cập nhật source code:

   ```powershell
   cd C:\xampp\htdocs\web_banhang
   git switch main
   git pull origin main
   ```

5. Kiểm tra giá bán theo dung lượng, cấu hình tài khoản nhận chuyển khoản trong Admin và chạy một đơn COD thử từ sản phẩm → giỏ → checkout → trang đơn.
6. Chỉ mở thanh toán ngân hàng khi đã xác minh **tài khoản MB Bank nhận tiền, tên người nhận và số tiền** trên môi trường thực tế.

SQL dùng các thao tác tạo bảng nếu chưa có và nâng cấp có kiểm tra xung đột; có thể import lại theo thiết kế nhưng **backup vẫn bắt buộc** trước mọi nâng cấp.

**Rollback:** sử dụng bản export ở bước 1 để phục hồi database và quay mã nguồn về một commit ổn định tương ứng. Cần kiểm tra tương thích giữa phiên bản code và schema khi khôi phục.

<a id="email"></a>
## ✉️ Email SMTP & worker (tùy chọn)

Website dùng cơ chế **outbox**: ghi yêu cầu email vào DB, rồi để worker gửi email sau. Không gửi SMTP ngay trong request checkout/thanh toán.

**1. Cấu hình:** Sao chép `admin/config/config.local.example.php` thành `admin/config/config.local.php`, điền:

| Key | Vai trò |
| --- | --- |
| `SMTP_HOST` | Host SMTP (để trống = không gửi email) |
| `SMTP_PORT` | Ví dụ `587` (TLS) hoặc `465` (SSL) |
| `SMTP_SECURE` | `tls` / `ssl` / `none` |
| `SMTP_USER` / `SMTP_PASS` | Tài khoản và mật khẩu ứng dụng SMTP |
| `SMTP_FROM_EMAIL` | Địa chỉ gửi email |
| `SMTP_FROM_NAME` | Tên hiển thị người gửi |

**2. Kiểm tra worker mà không gửi email:**

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\web_banhang\scripts\email_worker.php --dry-run
```

**3. Chạy worker:**

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\web_banhang\scripts\email_worker.php --limit=10 --stale-minutes=5
```

**4. Chạy định kỳ:** Windows **Task Scheduler** → **Create Task** → Trigger lặp mỗi **1 phút**; Action `Start a program`:

- **Program:** `C:\xampp\php\php.exe`
- **Arguments:** `C:\xampp\htdocs\web_banhang\scripts\email_worker.php --limit=10 --stale-minutes=5`
- **Start in:** `C:\xampp\htdocs\web_banhang`
- Chọn **Do not start a new instance** khi tác vụ trước còn chạy.

Worker chỉ chạy với PHP CLI và có chặn truy cập qua HTTP. Email ở trạng thái `SKIPPED` **không tự gửi lại** sau khi cấu hình SMTP; thao tác gửi lại email lịch sử cần được Admin xác nhận riêng. **Không commit thông tin SMTP thật lên GitHub.**

<a id="testing"></a>
## 🧪 Kiểm thử & CI

<div align="center">

[![Test workflow](https://github.com/tranquynhchi2109/BanHang/actions/workflows/php-lint.yml/badge.svg?branch=main)](https://github.com/tranquynhchi2109/BanHang/actions/workflows/php-lint.yml)

<sub>GitHub Actions chạy trên MySQL 8.0 và MariaDB 10.11.</sub>

</div>

Các kiểm thử bao gồm PHP lint, import SQL lặp lại, bảo vệ cấu hình đã lưu, checkout và khóa tồn kho, đối soát chuyển khoản, thông báo/trạng thái đơn, SMTP outbox và khả năng nâng cấp dữ liệu cũ. Kiểm thử chatbot dùng provider giả lập (không phụ thuộc secret production), kiểm tra consent, phân quyền, ownership, xếp hạng, ID/giá không hợp lệ, lịch sử công khai, giới hạn 8 sản phẩm/6.500 byte, trạng thái unavailable và ticket hai chiều. HTTP smoke test chạy trên database cô lập; kết quả đó không thay thế thử API Cloudflare trên website thực tế.

**Chạy local (PowerShell):**

1. Tạo database **riêng** `web_mysqli_test` và import `banhang.sql` vào đúng database này.
2. Chạy các lệnh sau (chỉnh thông tin DB cho phù hợp):

```powershell
$env:BANHANG_TEST_MODE = "1"
$env:DB_HOST = "127.0.0.1"
$env:DB_NAME = "web_mysqli_test"
$env:DB_USER = "root"
$env:DB_PASS = ""

C:\xampp\php\php.exe tests\manual_payment.php
C:\xampp\php\php.exe tests\order_notifications.php
C:\xampp\php\php.exe tests\critical_hardening.php
C:\xampp\php\php.exe tests\customer_order_actions.php
C:\xampp\php\php.exe tests\support_requests.php
C:\xampp\php\php.exe tests\chat_assistant.php
C:\xampp\php\php.exe tests\chat_shop_agent.php
C:\xampp\php\php.exe tests\catalog_copy.php
C:\xampp\php\php.exe tests\http_smoke.php
```

> [!WARNING]
> Test tạo/xóa dữ liệu fixture. Ứng dụng từ chối integration test nếu không chạy bằng **CLI**, thiếu `BANHANG_TEST_MODE=1` hoặc `DB_NAME` không có hậu tố `_test` / `_testing` / `_ci`. **Tuyệt đối không chạy trên `web_mysqli` đang chứa dữ liệu thật.**

<a id="security"></a>
## 🔐 Bảo mật & giới hạn hiện tại

- ✅ Sử dụng PDO prepared statements cho các truy vấn ứng dụng chính, session cookie cấu hình chặt chẽ, CSRF token và các HTTP security headers.
- ✅ Không thu thập số thẻ, CVV hoặc OTP; không đánh dấu chuyển khoản thành công dựa trên ảnh chụp hoặc nút báo của khách.
- ✅ AI phân quyền backend, yêu cầu đồng ý, giới hạn tần suất, kiểm tra ID/giá và không truyền dữ liệu nghiệp vụ riêng tư; xem [BanHang Assistant](#assistant).
- ⚠️ Thẻ sản phẩm phụ thuộc ID AI trả về; chưa có fallback model, lưu hội thoại AI vĩnh viễn hoặc CSKH realtime WebSocket.
- ⚠️ **Không có đối soát ngân hàng tự động**, refund tự động hay tồn kho riêng cho từng dung lượng.
- ⚠️ Dự án chưa được kiểm thử tải hoặc đánh giá bảo mật độc lập đầy đủ; **không nên coi là sẵn sàng production ngay**.
- ⚠️ Hãy triển khai HTTPS, giới hạn quyền MySQL, thay mật khẩu demo, cập nhật PHP và thiết lập sao lưu định kỳ.
- 🖼️ Ưu tiên ảnh upload nội bộ hoặc trong `images/`. Một số ảnh demo có thể tham chiếu nguồn ngoài — xem [`MEDIA_SOURCES.md`](MEDIA_SOURCES.md) để kiểm tra quyền sử dụng trước khi dùng thương mại.

<a id="changelog"></a>
## 📝 Nhật ký phát triển nổi bật

| Thời điểm (giờ Việt Nam) | Cập nhật |
| --- | --- |
| 21–22/11/2026 | Đối soát thủ công, timeline, thông báo, outbox, hủy/đổi thanh toán, khóa tồn kho, seed 240 đơn và 50 sản phẩm |
| 01/12/2026 | Triển khai Docker/Nginx/PHP-FPM; cải tiến storefront và Admin; ticket CSKH; trợ lý ba vai trò; mở rộng danh mục và thông số 80 SKU; nâng cấp hủy đơn và tài khoản Admin |
| 02/12/2026 | Bỏ fallback tư vấn dựng sẵn; hỗ trợ ngữ cảnh AI công khai |
| 06/12/2026 | Giới hạn payload, xử lý HTTP 413/429, bổ sung kiểm thử; chuyển provider trực tiếp sang Cloudflare và Llama 3.3 70B Fast |
| 08/12/2026 | Kiểm thử widget với AI thật; bỏ logo/slogan dư trong đăng nhập và đăng ký; favicon vàng–đen; đồng bộ tài liệu |

Xem [lịch sử commit](https://github.com/tranquynhchi2109/BanHang/commits/main) để theo dõi chi tiết. Nhật ký tóm tắt gồm thay đổi source và cấu hình triển khai; cấu hình provider không nằm trong commit chứa bí mật.

<a id="contributing"></a>
## 🤝 Đóng góp

Bạn có thể mở [Issue](https://github.com/tranquynhchi2109/BanHang/issues) để báo lỗi hoặc gửi [Pull Request](https://github.com/tranquynhchi2109/BanHang/pulls) để đề xuất cải tiến. Vui lòng không đưa thông tin đăng nhập, sao kê ngân hàng hay dữ liệu khách hàng thật vào issue/commit.

---

<div align="center">

### 💙 Built with PHP, powered by thoughtful engineering

**BANHANG TECH STORE**

*Shopping made simple. Orders made transparent.*

[⬆️ Về đầu trang](#-banhang--tech-store) · [📂 Source code](https://github.com/tranquynhchi2109/BanHang) · [🐛 Báo lỗi](https://github.com/tranquynhchi2109/BanHang/issues)

<sub>© BanHang contributors · Documentation for the open GitHub repository</sub>

</div>


### Trợ lý mua sắm có xác nhận (Shopping Agent)

- Khách vãng lai và khách đã đăng nhập có thể chọn dung lượng, số lượng và thêm hàng từ thẻ sản phẩm trong chat.
- Ví dụ câu lệnh: `Thêm Samsung Galaxy A16 128GB vào giỏ`, `Lấy cái thứ hai`, `Xóa Samsung Galaxy A16 128GB khỏi giỏ`, `Kiểm tra giỏ hàng`, `Đặt hàng COD`, `Đặt hàng VietQR`.
- Khách đã đăng nhập có thể đặt hàng bằng thông tin nhận hàng đã lưu, hủy đơn kèm lý do, đổi thanh toán hoặc báo chuyển khoản (chỉ trong phạm vi đơn của mình).
- Mỗi yêu cầu ghi dữ liệu có bản xem trước và token xác nhận riêng (5 phút). Không gửi dữ liệu cá nhân cho AI; không tin giá, ID người dùng hay vai trò do mô hình khai báo.
- Dùng lại giao dịch đặt hàng, khóa tồn kho, kiểm tra giá từng dòng và mã đơn chống tạo trùng; xác nhận chuyển khoản thực nhận vẫn do quản trị viên đối soát thủ công.
- Đây là bộ định tuyến câu lệnh tiếng Việt có giới hạn và UI xác nhận, không phải quyền gọi hàm tùy ý từ mô hình. Khi không rõ sản phẩm, yêu cầu người dùng chọn; thao tác quản trị có danh sách đọc/ghi giới hạn; ghi dữ liệu phải có preview và xác nhận quản trị.

- Mua lại đơn cũ theo giá/tồn kho hiện tại; liệt kê sản phẩm không thể mua lại. Xem, sửa hoặc xóa từng dòng giỏ ngay trong chat, kể cả sản phẩm ngừng bán; hỗ trợ trả lời tiếp `COD`/`VietQR` và `Lý do: ...` trong 5 phút.

### Agent mở rộng
- Nhiều dòng sản phẩm trong một yêu cầu: tên chính xác, số lượng, dung lượng, phân cách bằng dấu phẩy hoặc “và”. Ví dụ: `Lấy 2 cái [tên laptop] và 1 cái [tên tai nghe]`. Nếu yêu cầu mua/đặt kèm COD hoặc VietQR và xác định đủ sản phẩm, xem trước đơn riêng và giữ nguyên giỏ cũ.
- Native Function Calling qua API tương thích OpenAI: registry gồm `prepare_cart_batch` và bảy công cụ đọc công khai `search_products`, `get_product_details`, `compare_products`, `filter_products`, `get_available_variants`, `check_product_stock`, `recommend_products`. Chỉ gửi dữ liệu sản phẩm công khai giới hạn, cần đồng ý AI; PHP kiểm tra tên tool, ID, schema, variant và qty. Không gửi dữ liệu quản trị hoặc giao hàng đến mô hình. Khi lỗi, không tự suy đoán thao tác.
- Admin: `Liệt kê đơn chờ xác nhận`, `Liệt kê yêu cầu hỗ trợ`, `Xác nhận đơn BH...`, `Chuẩn bị đơn BH...`, `Giao đơn BH...`, `Hoàn thành đơn BH...`, `Hủy đơn BH... lý do: ...`, `Nhập thêm 5 cái ID 12`, `Giảm tồn 2 cái ID 12`, `Đổi giá ID 12 thành 4500000` (điện thoại thêm dung lượng), `Ẩn sản phẩm ID 12`, `Hiện sản phẩm ID 12`, `Phản hồi ticket 3: nội dung`. Mọi thay đổi cần xác nhận riêng và quyền admin. Không xác nhận thu tiền hoặc hoàn tiền qua AI.


### Bản hoàn thiện AI Agent và tài liệu bảo vệ

- Checkout Editor: sửa người nhận, điện thoại, địa chỉ, ghi chú, phương thức COD/BANK, dung lượng/số lượng và bỏ dòng ngay trong bản nháp. Backend tính lại giá/tồn và đổi token; chỉnh lựa chọn dòng có thể tạo đơn riêng, giữ giỏ cũ.
- Multi-action có bản xem trước tổng hợp, xử lý tham chiếu sản phẩm và yêu cầu làm rõ khi mơ hồ. So sánh 2–4 mẫu từ dữ liệu danh mục; UI thẻ sản phẩm chọn phiên bản/số lượng.
- Action History lưu metadata trong phiên, tối đa 30 thao tác; Smart Recovery kiểm tra lại trạng thái server trước khi thử lại. Không gửi dữ liệu riêng tư hoặc giao hàng tới AI; không xác nhận thu tiền qua chatbot.
- Mô-đun: `api.php`, `chat_service.php`, `chat_agent_tools.php`, `chat_shop_agent.php`, `order_service.php`, `support_service.php`, `js/chat.js`, `css/chat.css`. Đây là mô-đun PHP thủ tục, không phải các class triển khai.
- Schema chính `banhang.sql` có 25 bảng; tồn kho mức sản phẩm, giá theo biến thể. Giữ nguyên công nghệ và phạm vi đồ án.
- Kiểm chứng ngày 13/12/2026: 116 PASS / 119 ca Agent, 0 FAIL, 2 BLOCKED, 1 NOT TESTED theo từng môi trường; 538 checkpoint PHP cô lập và 52 kiểm tra bổ sung (không cộng vào 119). Native API thật đã có log `prepare_cart_batch` và `search_products`. Sáu tool đọc khác chưa có log riêng; lỗi 429/500/timeout/JSON sai mới mô phỏng. Không khẳng định tất cả PASS ở production.
- Tài liệu: [Ma trận Agent](docs/AI_AGENT_FINAL_TEST_MATRIX.csv), [Báo cáo nâng cấp](docs/AI_AGENT_FINAL_REPORT.md), [Tiến độ nộp](docs/FINAL_SUBMISSION_PROGRESS.md), [Báo cáo bàn giao](docs/FINAL_SUBMISSION_REPORT.md).
- Các ca bị chặn: TC-049 (MySQL production private), TC-051 (full UI customer/admin production). TC-095 là NOT TESTED (lỗi upstream thật chưa kiểm thử). Chưa thử tải lớn, thiết bị điện thoại vật lý hay đối soát tự động. Không công bố mật khẩu, token hay dữ liệu người dùng.

### Hỗ trợ khách hàng — cập nhật hội thoại

Khách hàng tạo yêu cầu từ khung CSKH hoặc trang Liên hệ, xem hội thoại, gửi thêm thông tin và đóng yêu cầu đã phản hồi. Sau khi đóng, khách có thể đánh giá 1–5 sao hoặc mở lại (đánh giá cũ được đặt lại). Admin xem các nhóm chờ phản hồi, đã phản hồi và đã đóng, cùng điểm đánh giá trung bình. Giao diện kiểm tra cập nhật mỗi 12 giây khi đang mở; không dùng WebSocket. Bản nháp admin được giữ và máy chủ kiểm tra số tin nhắn trước khi gửi. Sau khi kéo mã nguồn, sao lưu rồi import lại duy nhất `banhang.sql` để bổ sung trạng thái và hai cột mới; Railway dùng bước nâng cấp bootstrap. Chưa hỗ trợ tệp đính kèm.
