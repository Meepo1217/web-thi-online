# Đặc tả Cấu trúc Thư mục Hệ thống (Frontend + Backend)

Tài liệu này đặc tả **theo phân cấp từ thư mục lớn đến thư mục con (`I → 1 → a`)**, chỉ tập trung vào các thư mục dùng để xây dựng chức năng của hệ thống **Web Thi Online**.

---

## Cây thư mục Tổng quát (Chỉ gồm Folder chức năng)

```text
Web_Thi_Online/
├── frontend/
│   └── src/
│       ├── pages/
│       │   ├── auth/
│       │   ├── teacher/
│       │   │   ├── question-bank/
│       │   │   ├── exam-management/
│       │   │   ├── session-management/
│       │   │   ├── results-management/
│       │   │   ├── student-management/
│       │   │   └── settings/
│       │   ├── student/
│       │   └── admin/
│       ├── components/
│       │   ├── layout/
│       │   │   ├── shared/
│       │   │   ├── teacher/
│       │   │   └── admin/
│       │   ├── ui/
│       │   ├── exam/
│       │   ├── auth/
│       │   ├── teacher/
│       │   ├── student/
│       │   └── admin/
│       ├── services/
│       ├── context/
│       ├── utils/
│       └── assets/
│           ├── icons/
│           └── images/
│
└── backend/
    ├── routes/
    ├── app/
    │   ├── Http/
    │   │   ├── Middleware/
    │   │   ├── Requests/
    │   │   │   └── Api/V1/
    │   │   │       ├── Auth/
    │   │   │       └── Teacher/
    │   │   ├── Controllers/
    │   │   │   └── Api/V1/
    │   │   │       ├── Auth/
    │   │   │       └── Teacher/
    │   │   └── Resources/
    │   │       └── Api/V1/
    │   ├── Policies/
    │   ├── Services/
    │   │   └── Excel/
    │   ├── Models/
    │   ├── Enums/
    │   └── Traits/
    ├── database/
    │   └── migrations/
    ├── config/
    └── bootstrap/
```

---

## I. `frontend/` — Giao diện Người dùng (React + Vite)
**Dùng để làm gì:** Xây dựng toàn bộ phần hiển thị trên trình duyệt, tiếp nhận thao tác của người dùng (Giảng viên, Sinh viên, Quản trị viên), gửi yêu cầu HTTP sang Backend và nhận dữ liệu JSON hoặc file Excel về hiển thị. Toàn bộ mã nguồn chức năng nằm trong `frontend/src/`.

### 1. `src/pages/` — Các màn hình chính của ứng dụng
**Dùng để làm gì:** Chứa từng trang màn hình tương ứng với mỗi đường dẫn (URL) của ứng dụng. Đây là nơi quản lý trạng thái của trang, gọi `services/` để lấy/gửi dữ liệu từ Backend và truyền dữ liệu xuống các khối giao diện con trong `components/`.
- **a. `auth/`:** Chứa các màn hình xác thực tài khoản như đăng nhập, đăng ký, giúp người dùng lấy Token để vào hệ thống theo đúng vai trò.
- **b. `teacher/`:** Cụm màn hình nghiệp vụ trọng tâm của Giảng viên, được chia nhỏ theo từng nhóm chức năng:
  - `question-bank/`: Quản lý môn học, chương và ngân hàng câu hỏi (tạo mới, chỉnh sửa, xem chi tiết, xóa đơn lẻ hoặc xóa hàng loạt, lọc theo môn/chương/độ khó).
  - `exam-management/`: Quản lý đề thi mẫu (tạo/sửa đề, chọn câu hỏi cố định, cấu hình ma trận đề thi, nhập nhanh câu hỏi từ file Excel).
  - `session-management/`: Tạo và quản lý các ca thi/phòng thi, cấu hình luật chống gian lận (khóa toàn màn hình, giới hạn chuyển tab, tự động nộp bài), mở bảng giám sát trực tiếp phòng thi.
  - `results-management/`: Xem bảng tổng hợp điểm theo từng ca thi, xem chi tiết bài làm kèm nhật ký vi phạm gian lận của thí sinh, chấm điểm câu tự luận và xuất báo cáo Excel.
  - `student-management/`: Quản lý danh sách sinh viên (thêm, sửa, xóa, tìm kiếm, nhập/xuất danh sách sinh viên bằng Excel).
  - `settings/`: Quản lý hồ sơ cá nhân và đổi mật khẩu của Giảng viên.
- **c. `student/`:** Chứa các màn hình dành cho Sinh viên gồm cổng chọn ca thi, màn hình chuẩn bị vào thi, giao diện làm bài thi (kèm bắt sự kiện chuyển tab/thoát toàn màn hình để gửi log chống gian lận), xem kết quả và lịch sử thi.
- **d. `admin/`:** Chứa các màn hình quản trị toàn hệ thống như bảng điều khiển tổng quan, quản lý tài khoản người dùng, môn học và đề thi.

### 2. `src/components/` — Các khối giao diện tái sử dụng
**Dùng để làm gì:** Tách nhỏ giao diện thành các khối độc lập để dùng lại ở nhiều màn hình khác nhau, giúp code gọn gàng và dễ bảo trì.
- **a. `layout/`:** Chứa bộ khung cố định bao quanh trang web (thanh điều hướng trên, menu bên trái, vùng nội dung chính), chia riêng theo phạm vi sử dụng gồm `shared/` (dùng chung), `teacher/` (khung Giảng viên) và `admin/` (khung Quản trị).
- **b. `ui/`:** Chứa các thành phần giao diện cơ bản dùng xuyên suốt hệ thống như nút bấm, biểu tượng, hộp thoại popup (modal), thanh thông báo và bảng dữ liệu.
- **c. `exam/`:** Chứa các khối giao diện chuyên biệt cho quy trình thi như đồng hồ đếm ngược, bảng điều hướng câu hỏi và khung hiển thị nội dung câu hỏi/đáp án.
- **d. `auth/`, `teacher/`, `student/`, `admin/`:** Chứa các khối giao diện phụ trợ đặc thù chỉ phục vụ riêng cho từng phân hệ vai trò tương ứng.

### 3. `src/services/` — Tầng gọi API sang Backend
**Dùng để làm gì:** Đóng vai trò cầu nối duy nhất giữa Frontend và Backend (dùng Axios). Tự động gắn Bearer Token vào header mỗi request, đóng gói dữ liệu JSON hoặc FormData khi upload file Excel, nhận kết quả trả về và xử lý tập trung các lỗi hệ thống (như hết hạn phiên đăng nhập `401`).

### 4. `src/context/` — Quản lý trạng thái dùng chung
**Dùng để làm gì:** Lưu trữ thông tin dùng chung cho toàn ứng dụng (tài khoản đang đăng nhập, vai trò, token xác thực) để bất kỳ trang hay component nào cũng có thể đọc và cập nhật mà không phải truyền dữ liệu lòng vòng qua nhiều cấp.

### 5. `src/utils/` — Hàm tiện ích hỗ trợ giao diện
**Dùng để làm gì:** Chứa các hàm xử lý logic thuần túy ở phía trình duyệt như định dạng ngày giờ, quy đổi thời gian làm bài, tính nhãn xếp loại hiển thị, và kích hoạt trình duyệt tải file Excel (`.xlsx`) trả về từ Backend xuống máy người dùng.

### 6. `src/assets/` — Tài nguyên tĩnh
**Dùng để làm gì:** Lưu trữ các tài nguyên media dùng để hiển thị trực tiếp trên giao diện.
- **a. `icons/`:** Chứa các biểu tượng đồ họa/SVG tùy chỉnh của ứng dụng.
- **b. `images/`:** Chứa hình ảnh minh họa, logo hệ thống và ảnh đại diện mặc định.

---

## II. `backend/` — Máy chủ Xử lý Nghiệp vụ & REST API (Laravel 13)
**Dùng để làm gì:** Đóng vai trò "bộ não" của toàn hệ thống — tiếp nhận yêu cầu từ Frontend qua REST API `/api/v1/...`, xác thực và phân quyền người dùng, kiểm tra dữ liệu đầu vào, xử lý toàn bộ nghiệp vụ thi online (ngân hàng câu hỏi, đề thi, ca thi, chấm điểm, chống gian lận ghi log, nhập/xuất Excel) và đọc/ghi trực tiếp vào cơ sở dữ liệu Supabase PostgreSQL.

### 1. `routes/` — Cổng định tuyến API
**Dùng để làm gì:** Là điểm chạm đầu tiên khi Frontend gửi yêu cầu lên Backend. Khai báo toàn bộ đường dẫn URL `/api/v1/...`, quy định phương thức HTTP (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`), gắn lớp bảo vệ (`auth:sanctum`, `role`) và điều phối request đến đúng Controller xử lý.

### 2. `app/` — Trung tâm mã nguồn nghiệp vụ
**Dùng để làm gì:** Chứa toàn bộ các tầng xử lý chính theo kiến trúc **MVC + Service**, tách bạch rõ từng trách nhiệm để dễ mở rộng và kiểm soát lỗi.
- **a. `Http/`:** Quản lý toàn bộ vòng đời vào và ra của một HTTP Request/Response:
  - `Middleware/`: Trạm kiểm soát đầu vào chạy trước Controller — xác minh người dùng đã đăng nhập hợp lệ chưa (`401`), kiểm tra đúng vai trò (`teacher`/`admin`/`student`) và trạng thái tài khoản có đang hoạt động (`active`) hay không (`403`).
  - `Requests/` (`Api/V1/Auth/`, `Api/V1/Teacher/`): Kiểm tra tính hợp lệ của toàn bộ dữ liệu và file `.xlsx` gửi lên (trường bắt buộc, kiểu dữ liệu, tồn tại khóa ngoại, dung lượng file). Nếu sai sẽ tự động dừng ngay và trả mã `422` kèm chi tiết lỗi từng trường.
  - `Controllers/` (`Api/V1/Auth/`, `Api/V1/Teacher/`): Lớp điều hướng mỏng — tiếp nhận request đã qua kiểm tra, gọi `Policies/` để xác minh quyền trên bản ghi, chuyển công việc sang `Services/`, rồi đóng gói kết quả qua `Resources/` và `Traits/` trả về Frontend. Không viết logic tính toán phức tạp tại đây.
  - `Resources/` (`Api/V1/`): Định dạng dữ liệu từ Model sang cấu trúc JSON sạch sẽ gửi về Frontend; đồng thời ẩn các trường nhạy cảm (như mật khẩu, hoặc ẩn đáp án đúng/lời giải khi thí sinh đang làm bài).
- **b. `Policies/`:** Kiểm tra quyền hạn chi tiết ở mức **từng bản ghi cụ thể** (Authorization) — đảm bảo Giảng viên chỉ được xem/sửa/xóa đúng câu hỏi, đề thi, ca thi, kết quả thuộc phạm vi quản lý của mình, và thí sinh chỉ được thao tác trên đúng bài thi của bản thân.
- **c. `Services/`:** Chứa 100% **logic nghiệp vụ cốt lõi** của hệ thống — xử lý tạo câu hỏi kèm đáp án, kiểm tra đủ số lượng câu theo ma trận sinh đề, quản lý vòng đời & giám sát ca thi, ghi log chống gian lận & tự động buộc nộp khi vượt số lần vi phạm cho phép, chấm điểm tự động/tự luận, và bọc `DB::transaction()` khi ghi nhiều bảng cùng lúc để tránh lỗi dữ liệu nửa vời.
  - `Excel/`: Phân hệ chuyên xử lý nhập/xuất file `.xlsx` — tạo file mẫu tải xuống, đọc và báo lỗi từng dòng khi nhập câu hỏi/đề thi/sinh viên, và dựng file Excel báo cáo kết quả ca thi nhiều sheet (Bảng điểm + Nhật ký chống gian lận).
- **d. `Models/`:** Đại diện trực tiếp cho 13 bảng trên Supabase PostgreSQL thông qua Eloquent ORM — khai báo danh sách cột được phép ghi, quy tắc ép kiểu dữ liệu (`boolean`, `decimal`, `datetime`, `array`) và mối quan hệ giữa các bảng để `Services/` truy vấn dữ liệu ngắn gọn, nhất quán.
- **e. `Enums/`:** Định nghĩa tập giá trị hằng số chuẩn dùng chung toàn hệ thống (vai trò người dùng, trạng thái đề thi/ca thi/bài làm, loại câu hỏi, độ khó, các loại hành vi gian lận) giúp tránh lỗi gõ sai chuỗi cứng.
- **f. `Traits/`:** Chứa các khối hàm tiện ích tái sử dụng cho nhiều class, nổi bật là chuẩn hóa mọi phản hồi JSON theo đúng một khuôn duy nhất (`success`, `message`, `data`, `meta`, `errors`).

### 3. `database/` — Quản lý cấu trúc cơ sở dữ liệu
**Dùng để làm gì:** Lưu trữ bản thiết kế cơ sở dữ liệu dưới dạng mã nguồn để dễ dàng kiểm soát phiên bản và đồng bộ bảng giữa các thành viên trong nhóm.
- **a. `migrations/`:** Định nghĩa chi tiết tên bảng, kiểu dữ liệu từng cột, khóa chính, khóa ngoại, ràng buộc duy nhất và chỉ mục (index) cho 13 bảng nghiệp vụ và bảng quản lý token xác thực trên Supabase.

### 4. `config/` — Cấu hình vận hành hệ thống
**Dùng để làm gì:** Tập trung các thiết lập cốt lõi giúp Backend vận hành và giao tiếp an toàn với bên ngoài: mở chính sách CORS cho Frontend React gọi API, thiết lập thông số kết nối PostgreSQL tới Supabase và cấu hình xác thực Bearer Token của Sanctum.

### 5. `bootstrap/` — Khởi động lõi & Xử lý lỗi tập trung
**Dùng để làm gì:** Là nơi lắp ráp hệ thống khi ứng dụng khởi chạy — kết nối tệp định tuyến API, đăng ký tên rút gọn cho Middleware phân quyền và định nghĩa bộ xử lý ngoại lệ tập trung để mọi mã lỗi (`401`, `403`, `404`, `422`, `500`) đều trả về đúng khuôn JSON thống nhất cho Frontend.
