# BÁO CÁO QUÁ TRÌNH XÂY DỰNG HỆ THỐNG THI TRỰC TUYẾN

**Từ con số 0 đến hoàn thiện Backend REST API & Kết nối Frontend**

---

| Thông tin | Chi tiết |
| :--- | :--- |
| **Tên dự án** | Web Thi Online (Hệ thống Quản lý & Thi Trắc nghiệm Trực tuyến) |
| **Kiến trúc** | Monorepo — Backend Laravel 13 (REST API) + Frontend React 19 (Vite) |
| **Cơ sở dữ liệu** | PostgreSQL trên Supabase (Session Pooler) |
| **Phạm vi trọng tâm** | Phân hệ Giảng viên & Kiến trúc tái sử dụng toàn quyền cho Quản trị viên |
| **Kiểm thử hiện tại** | PHPUnit: **17/17 tests passed (209 assertions)** · Pint: **Passed** · Vite Build: **0 lỗi** |

---

## MỤC LỤC

1. [Tổng quan kiến trúc & Luồng dữ liệu](#i-tổng-quan-kiến-trúc--luồng-dữ-liệu)
2. [Giai đoạn 0: Thiết lập môi trường & Kết nối Supabase](#ii-giai-đoạn-0--thiết-lập-môi-trường--kết-nối-supabase)
3. [Giai đoạn 1: Cơ sở dữ liệu, Models & Dữ liệu kiểm thử (Faker)](#iii-giai-đoạn-1--cơ-sở-dữ-liệu-models--dữ-liệu-kiểm-thử-faker)
4. [Giai đoạn 2: Xây dựng Nền tảng REST API](#iv-giai-đoạn-2--xây-dựng-nền-tảng-rest-api-foundation)
5. [Giai đoạn 3: Triển khai 6 Phân hệ Backend cốt lõi](#v-giai-đoạn-3--triển-khai-6-phân-hệ-backend-cốt-lõi)
6. [Giai đoạn 4: Cơ chế Phân quyền dùng chung Teacher & Admin](#vi-giai-đoạn-4--cơ-chế-phân-quyền-dùng-chung-teacher--admin)
7. [Giai đoạn 5: Kiểm thử tự động & An toàn CSDL](#vii-giai-đoạn-5--kiểm-thử-tự-động--an-toàn-csdl)
8. [Giai đoạn 6: Đẩy lên & Kết nối hoàn chỉnh Frontend](#viii-giai-đoạn-6--đẩy-lên--kết-nối-hoàn-chỉnh-frontend)
9. [Hướng dẫn khởi chạy hệ thống trên máy local](#ix-hướng-dẫn-khởi-chạy-hệ-thống-trên-máy-local)
10. [Lộ trình 2 phân hệ lớn tiếp theo](#x-lộ-trình-2-phân-hệ-lớn-tiếp-theo)

---

<br>

## I. TỔNG QUAN KIẾN TRÚC & LUỒNG DỮ LIỆU

Dự án được tổ chức theo mô hình **Monorepo tách biệt hoàn toàn Backend và Frontend**:

- **`backend/`** — Chạy bằng **Laravel 13** (PHP 8.5), cung cấp REST API chuẩn `/api/v1/...`, xác thực bằng **Laravel Sanctum** (Bearer Token), kết nối trực tiếp **Supabase PostgreSQL**.

- **`frontend/`** — Chạy bằng **React 19 + Vite**, gọi API tập trung thông qua tầng `frontend/src/services/` sử dụng **Axios**.

<br>

### Sơ đồ đường đi của một yêu cầu (Request Lifecycle)

```mermaid
flowchart TD
    A["1. Màn hình React (Pages / Components)"] --> B["2. Tầng Service Frontend (frontend/src/services/*.js)"]
    B --> C["3. Axios Client (apiClient.js — tự gắn Bearer Token)"]
    C --> D["4. Route Backend (backend/routes/api.php — /api/v1/...)"]
    D --> E["5. Middleware (auth:sanctum + role:teacher,admin)"]
    E --> F["6. FormRequest (Kiểm tra dữ liệu đầu vào)"]
    F --> G["7. Controller mỏng (Nhận request & gọi Policy)"]
    G --> H["8. Policy (Kiểm tra quyền trên từng bản ghi)"]
    G --> I["9. Service (Xử lý nghiệp vụ + DB::transaction)"]
    I --> J["10. Eloquent Model + scopeVisibleTo"]
    J --> K[("11. Supabase PostgreSQL")]
    I --> L["12. API Resource (Định dạng JSON chuẩn)"]
    L --> A
```

<br>

> **Nguyên tắc thiết kế xuyên suốt:**
> Controller luôn **mỏng** (không chứa truy vấn phức tạp), toàn bộ nghiệp vụ nằm trong **Service**, toàn bộ kiểm tra đầu vào nằm trong **FormRequest**, toàn bộ quyền sở hữu nằm trong **Policy**, và định dạng JSON ra ngoài đi qua **API Resource**.

---

<br>

## II. GIAI ĐOẠN 0 — THIẾT LẬP MÔI TRƯỜNG & KẾT NỐI SUPABASE

Đây là bước khởi tạo từ con số 0 để máy Windows (XAMPP) giao tiếp ổn định với CSDL đám mây.

<br>

### 1. Bật các PHP Extension bắt buộc

Mở tệp `C:\xampp\php\php.ini` và bỏ dấu `;` ở 3 dòng sau:

- `extension=pdo_pgsql` — Driver PDO để PHP kết nối PostgreSQL.

- `extension=pgsql` — Thư viện PostgreSQL cho PHP.

- `extension=intl` — Bắt buộc cho các hàm định dạng số trong Laravel (`php artisan db:show`).

<br>

### 2. Cấu hình kết nối Supabase (Session Pooler)

Thiết lập trong tệp `backend/.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-south-1.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=<mat-khau-supabase>
DB_SSLMODE=require
```

Sau đó kiểm chứng kết nối bằng 2 lệnh:

```powershell
php backend/artisan config:clear
php backend/artisan db:show
```

<br>

### 3. Tạo liên kết lưu trữ công khai & Dọn dẹp thư mục dự án

- Chạy `php backend/artisan storage:link` để tạo liên kết `backend/public/storage` → `backend/storage/app/public`. Nhờ đó, ảnh tải từ máy tính vào thư mục `questions/` sẽ hiển thị trực tiếp qua trình duyệt.

- Xóa bộ thư mục Laravel bị nhân bản ở thư mục gốc (`app/`, `routes/`, `config/`...), chỉ giữ đúng 2 thư mục sạch là `backend/` và `frontend/`.

- Rà soát `.gitignore` để chắc chắn `backend/.env`, `vendor/`, `node_modules/` không bao giờ bị đẩy lên Git.

---

<br>

## III. GIAI ĐOẠN 1 — CƠ SỞ DỮ LIỆU, MODELS & DỮ LIỆU KIỂM THỬ (FAKER)

### 1. Thiết kế 13 bảng nghiệp vụ chính

Theo yêu cầu dự án, giai đoạn này **bỏ qua Thông báo và OTP**, tập trung toàn bộ vào hệ thống đề thi trắc nghiệm 1/4 đáp án và chống gian lận.

<br>

| Nhóm chức năng | Các bảng CSDL | Chức năng chính |
| :--- | :--- | :--- |
| **Tài khoản** | `users` | Quản lý vai trò (`admin`, `teacher`, `student`), mã SV, SĐT, giới tính, trạng thái. |
| **Học thuật** | `subjects`, `chapters` | Danh mục môn học (`code`, `name`, `description`) và các chương trực thuộc. |
| **Câu hỏi** | `questions`, `answers` | Câu hỏi thuần chọn **1 trong 4 đáp án** (`single_choice`), độ khó, ảnh, lời giải, `created_by`. |
| **Đề thi** | `exams`, `exam_questions`, `exam_criteria` | Thông tin đề thi (`duration`, `pass_score`, `status`, `created_by`), câu hỏi cố định và ma trận đề. |
| **Ca thi & Bài làm** | `exam_sessions`, `exam_results`, `exam_result_questions`, `student_answers` | Lịch ca thi, bài làm thí sinh, bộ câu hỏi phát ra và đáp án thí sinh đã chọn. |
| **Chống gian lận** | `exam_violations` | Nhật ký vi phạm (`tab_switch`, `exit_fullscreen`...) gắn với từng bài làm. |

<br>

### 2. Models & Enums theo chuẩn Laravel 13

- **7 Enums** đặt tại `backend/app/Enums/`:
  `UserRole`, `UserStatus`, `QuestionDifficulty`, `ExamStatus`, `ExamSessionStatus`, `ExamResultStatus`, `ViolationType`.

- **13 Models** đặt tại `backend/app/Models/`:
  - Khai báo cột ghi bằng thuộc tính `#[Fillable([...])]` của Laravel 13.
  - Ép kiểu rõ ràng trong `casts()` (ví dụ `role` → `UserRole::class`, `status` → `UserStatus::class`).
  - Gắn `scopeVisibleTo(User $user)` trực tiếp trên:
    - [Question.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Models/Question.php)
    - [Exam.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Models/Exam.php)
    - [ExamSession.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Models/ExamSession.php)

<br>

### 3. Sinh dữ liệu kiểm thử nhanh bằng Faker (Bulk Insert)

Vì Supabase đặt tại máy chủ từ xa (độ trễ ~0.5–0.8 giây mỗi câu SQL), toàn bộ 9 Factory (`backend/database/factories/`) và [DatabaseSeeder.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/database/seeders/DatabaseSeeder.php) được tối ưu bằng **Bulk Insert** (~15 câu truy vấn cho toàn bộ dữ liệu):

- **Tài khoản Giảng viên mẫu:** `gv.nguyenan@eduquiz.vn` / `123456`

- **Tài khoản Admin mẫu:** `admin@eduquiz.vn` / `123456`

- **Bộ dữ liệu mẫu:** 12 sinh viên, 5 môn học, 20 chương, 120 câu hỏi (480 đáp án), 10 đề thi, 4 ca thi, 18 kết quả kèm bài làm và log vi phạm.

---

<br>

## IV. GIAI ĐOẠN 2 — XÂY DỰNG NỀN TẢNG REST API (FOUNDATION)

Trước khi xây dựng từng màn hình nghiệp vụ, hệ thống hoàn thiện 4 thành phần nền dùng chung:

<br>

1. **Chuẩn hóa phản hồi JSON — [ApiResponse.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Traits/ApiResponse.php)**

   Mọi API đều trả về đúng 1 khuôn dạng duy nhất để Frontend xử lý đồng bộ:

   ```json
   {
     "success": true,
     "message": "Lấy danh sách câu hỏi thành công.",
     "data": [],
     "meta": { "current_page": 1, "total": 25 }
   }
   ```

<br>

2. **Middleware kiểm tra vai trò & trạng thái — [EnsureUserHasRole.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Middleware/EnsureUserHasRole.php)**

   Chặn ngay từ cổng vào nếu tài khoản bị khóa (`status !== Active`) hoặc không thuộc danh sách vai trò cho phép (`role:teacher,admin`).

<br>

3. **Xử lý lỗi tập trung — [app.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/bootstrap/app.php)**

   Đăng ký alias `'role'` và tự động chuyển mọi ngoại lệ trên `/api/*` (`401`, `403`, `404`, `422`, `500`) sang JSON sạch thay vì trang lỗi HTML mặc định.

<br>

4. **Cấu hình CORS — [cors.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/config/cors.php)**

   Mở quyền gọi chéo cổng từ Vite (`http://localhost:5173`, `http://127.0.0.1:5173`) sang Laravel (`http://127.0.0.1:8000`).

---

<br>

## V. GIAI ĐOẠN 3 — TRIỂN KHAI 6 PHÂN HỆ BACKEND CỐT LÕI

Toàn bộ **39 route API** được định tuyến gọn gàng trong [api.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/routes/api.php).

<br>

### 1. Xác thực & Cài đặt tài khoản Giảng viên

- **Endpoints:** `POST /v1/auth/login`, `GET /v1/auth/me`, `POST /v1/auth/logout`, `PUT /v1/teacher/profile`, `PUT /v1/teacher/password`.
- **Tệp xử lý chính:**
  - [AuthController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Auth/AuthController.php) · [AuthService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/AuthService.php)
  - [TeacherProfileController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Auth/TeacherProfileController.php) · [ProfileService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/ProfileService.php)

<br>

### 2. Quản lý Môn học & Chương (CRUD)

- **Endpoints:** `apiResource('subjects')`, `GET/POST subjects/{subject}/chapters`, `GET/PUT/DELETE chapters/{chapter}`.
- **Nghiệp vụ:** Mã môn tự viết hoa và không trùng; chặn xóa môn/chương đang chứa câu hỏi hoặc đề thi; tự động đếm số câu hỏi/đề thi theo đúng vai trò người đăng nhập.
- **Tệp xử lý chính:**
  - [SubjectController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/SubjectController.php) · [SubjectService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/SubjectService.php)
  - [ChapterController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/ChapterController.php) · [ChapterService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/ChapterService.php)

<br>

### 3. Quản lý Sinh viên (Chỉ xem — Read-Only)

- **Endpoints:** `GET /v1/teacher/students`, `GET /v1/teacher/students/{student}` *(khóa hoàn toàn `POST/PUT/DELETE` → trả `405`)*.
- **Nghiệp vụ:** Chỉ trả về tài khoản `role = student`, kèm số bài đã thi, điểm trung bình và lịch sử làm bài gần nhất.
- **Tệp xử lý chính:**
  - [StudentController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/StudentController.php) · [StudentService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/StudentService.php) · [StudentPolicy.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Policies/StudentPolicy.php)

<br>

### 4. Ngân hàng câu hỏi (Thuần 1/4 đáp án + Tải ảnh từ máy)

- **Endpoints:** `apiResource('questions')`, `POST questions/batch-delete`, `POST questions/upload-image`, `GET questions/random-stats`, `GET questions/random`.
- **Nghiệp vụ nổi bật:**
  - Ép cứng **đúng 4 đáp án (A, B, C, D)** và **đúng 1 đáp án đúng**.
  - Kiểm tra chéo `chapter_id` phải thuộc đúng `subject_id`.
  - Lọc XSS chọn lọc (chặn `<script>`, `<iframe>`, `on*=` nhưng giữ nguyên công thức & bất đẳng thức `a < b`).
  - Hỗ trợ upload ảnh tối đa `5MB`, trả về `image_url`, tự xóa ảnh cũ trên ổ đĩa khi thay/gỡ ảnh hoặc xóa câu hỏi.
- **Tệp xử lý chính:**
  - [QuestionController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/QuestionController.php) · [QuestionService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/QuestionService.php) · [QuestionResource.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Resources/Api/V1/QuestionResource.php)

<br>

### 5. Quản lý Đề thi & Trộn đề tự động đa mã

- **Endpoints:** `apiResource('exams')`, `PATCH exams/{exam}/status`, `PUT exams/{exam}/questions`, `PUT exams/{exam}/criteria`, `POST exams/auto-generate`.
- **Nghiệp vụ nổi bật:**
  - Không cho xuất bản đề thi chưa có câu hỏi/ma trận; không cho xóa đề đã mở ca thi hoặc có bài làm.
  - Tính năng **Trộn đề tự động** hỗ trợ sinh đồng thời **1–10 mã đề** (`Mã đề 101`, `102`, `103`...) từ ma trận `Chương × Mức độ`, rút ngẫu nhiên không trùng và xáo trộn thứ tự từng mã đề trong `DB::transaction()`.
- **Tệp xử lý chính:**
  - [ExamController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/ExamController.php) · [ExamService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/ExamService.php) · [AutoGenerateExamRequest.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Requests/Api/V1/Teacher/AutoGenerateExamRequest.php)

<br>

### 6. Kết quả thi & Dashboard Giảng viên

- **Endpoints:** `GET results/sessions`, `GET results/sessions/{examSession}`, `GET results/{examResult}`, `GET dashboard`.
- **Nghiệp vụ:** Thống kê số lượt nộp, điểm trung bình, số thí sinh vi phạm, chi tiết từng câu làm bài kèm đáp án đúng/sai/bỏ qua và log vi phạm chống gian lận.
- **Tệp xử lý chính:**
  - [TeacherResultController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/TeacherResultController.php) · [TeacherResultService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/TeacherResultService.php)
  - [TeacherDashboardController.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Http/Controllers/Api/V1/Teacher/TeacherDashboardController.php) · [TeacherDashboardService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/TeacherDashboardService.php)

---

<br>

## VI. GIAI ĐOẠN 4 — CƠ CHẾ PHÂN QUYỀN DÙNG CHUNG TEACHER & ADMIN

Toàn bộ Backend được thiết kế để **tái sử dụng 100% cho cả Giảng viên lẫn Quản trị viên** mà không phải viết lại bất kỳ Controller hay Service nào:

<br>

| Lớp kiểm soát | Hành vi với Giảng viên (`teacher`) | Hành vi với Quản trị viên (`admin`) |
| :--- | :--- | :--- |
| **1. Middleware** | Cho phép qua cổng `role:teacher,admin` | Cho phép qua cùng cổng `role:teacher,admin` |
| **2. Policy** | Chỉ được `view/update/delete` khi `created_by === user.id` (sai → **403**) | Hàm `before()` trả `true` → toàn quyền trên mọi bản ghi |
| **3. Model Scope + Service** | `visibleTo($actor)` tự lọc danh sách, số đếm thư mục, xóa hàng loạt, trộn đề và KPI theo `created_by` | Bỏ lọc `created_by` → xem toàn bộ & lọc thêm theo `?created_by=` |
| **4. API Resource** | Dùng chung Resource | Đã trả kèm trường `creator` (tên/email giảng viên tạo) |

<br>

**Các tệp Policy & BaseService liên quan:**
- [QuestionPolicy.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Policies/QuestionPolicy.php)
- [ExamPolicy.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Policies/ExamPolicy.php)
- [ExamResultPolicy.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Policies/ExamResultPolicy.php)
- [BaseService.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/app/Services/BaseService.php)

---

<br>

## VII. GIAI ĐOẠN 5 — KIỂM THỬ TỰ ĐỘNG & AN TOÀN CSDL

- **Cách ly tuyệt đối CSDL test:** Tệp [phpunit.xml](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/phpunit.xml) ép môi trường test dùng `DB_CONNECTION=sqlite` và `DB_DATABASE=:memory:`. Do đó chạy `RefreshDatabase` không bao giờ chạm vào Supabase thật.

- **3 bộ Feature Tests đang chạy xanh hoàn toàn:**
  1. [DatabaseSchemaTest.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/tests/Feature/DatabaseSchemaTest.php) — Kiểm tra đủ 13 bảng & quan hệ khóa ngoại.
  2. [SubjectChapterTest.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/tests/Feature/SubjectChapterTest.php) — Kiểm tra Auth và CRUD Môn học / Chương.
  3. [TeacherCoreModulesTest.php](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/backend/tests/Feature/TeacherCoreModulesTest.php) — Kiểm tra Hồ sơ/Đổi mật khẩu, Sinh viên chỉ xem, Câu hỏi 4 đáp án + ảnh + XSS, Đề thi + Trộn nhiều mã đề, Kết quả/Dashboard, và **cách ly quyền giữa 2 Giảng viên (`403`/`422`) ↔ toàn quyền Admin (`200`)**.

- **Lệnh kiểm chứng chuẩn:**

```powershell
# Chuẩn hóa style code PHP
php backend/vendor/bin/pint --dirty --format agent

# Chạy toàn bộ test (17/17 passed, 209 assertions)
php backend/vendor/bin/phpunit -c backend/phpunit.xml
```

---

<br>

## VIII. GIAI ĐOẠN 6 — ĐẨY LÊN & KẾT NỐI HOÀN CHỈNH FRONTEND

### 1. Xử lý 2 lỗi hạ tầng Frontend trước khi nối API

- **Gỡ alias `axios` giả trong [vite.config.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/vite.config.js):** Khắc phục triệt để lỗi trắng màn hình do file shim thiếu `interceptors`, `put`, `delete`.

- **Nâng cấp Router trong [react-router-dom.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/shims/react-router-dom.jsx) & [App.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/App.jsx):**
  - Bổ sung truyền `location.state` khi chuyển trang để không mất tên Môn/Chương.
  - Sắp xếp toàn bộ route tĩnh lên trước route động `:subjectId` để khắc phục lỗi breadcrumb bị treo `"Đang tải..."`.

<br>

### 2. Tầng Service giao tiếp API (`frontend/src/services/`)

Tạo 8 tệp service dùng chung qua [apiClient.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/apiClient.js) (tự đính kèm Bearer Token và bắt lỗi `401`):

- [authService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/authService.js) · [profileService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/profileService.js)
- [subjectService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/subjectService.js) · [studentService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/studentService.js)
- [questionService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/questionService.js) · [examService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/examService.js) · [resultService.js](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/services/resultService.js)

<br>

### 3. Tổng hợp các màn hình đã nối API thật & dọn sạch dữ liệu mẫu

| Phân hệ giao diện | Các màn hình đã nối API thật | Điểm đã chuẩn hóa / gỡ dữ liệu mẫu |
| :--- | :--- | :--- |
| **Đăng nhập & Header** | [Login.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/auth/Login.jsx), [AuthContext.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/context/AuthContext.jsx), [TeacherHeader.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/components/layout/teacher/TeacherHeader.jsx) | Lưu Sanctum token thật, hiển thị đúng tên & vai trò người đăng nhập. |
| **Trang chủ Dashboard** | [TeacherHome.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/TeacherHome.jsx) | Nối KPI, lịch ca thi, đề thi gần đây thật; gỡ bỏ card *Công cụ trợ giảng* mẫu. |
| **Thư mục Môn & Chương** | [QuestionBankFolders.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/subject-folders/QuestionBankFolders.jsx), [SubjectChapters.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/subject-chapters/SubjectChapters.jsx), [ExamFolders.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/exam-management/exam-folders/ExamFolders.jsx), [ExamChapters.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/exam-management/exam-chapters/ExamChapters.jsx) | Gỡ widget *Thư mục gần đây*, *Tốc độ đóng góp*, avatar *"Giảng viên"* giả; sửa chuẩn breadcrumb. |
| **CRUD Câu hỏi** | [QuestionList.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/question-list/QuestionList.jsx), [QuestionCreate.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/question-create/QuestionCreate.jsx), [QuestionEdit.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/question-edit/QuestionEdit.jsx), [QuestionDetail.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/question-detail/QuestionDetail.jsx) | Đồng nhất 3 màn hình theo chuẩn **Thêm câu hỏi**; chỉ giữ **Môn, Chương, Mức độ** (cho đổi nơi lưu); chỉ giữ **tải ảnh từ máy tính** & xem ảnh thật. |
| **CRUD Đề thi & Trộn đề** | [ExamList.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/exam-management/exam-list/ExamList.jsx), [ExamDetail.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/exam-management/exam-detail/ExamDetail.jsx), [ExamEdit.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/exam-management/exam-edit/ExamEdit.jsx), [SelectQuestionsModal.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/exam-management/exam-edit/SelectQuestionsModal.jsx), [AutoShuffleModal.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/question-bank/subject-chapters/AutoShuffleModal.jsx) | Sửa đề, chọn câu từ Ngân hàng, lưu & xuất bản thật; trộn nhiều mã đề (`101–106`) từ ma trận thật. |
| **Kết quả thi (3 cấp)** | [TeacherResults.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/results-management/TeacherResults.jsx), [ExamResultPage.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/student/ExamResultPage.jsx) | Đủ 3 cấp từ API thật; bảng Level 1 đúng thứ tự cột (*STT · Tên kỳ thi · Môn thi · Ngày thi · Số thí sinh thi · Điểm trung bình · Hành động*). |
| **Sinh viên (Chỉ xem)** | [StudentManagement.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/student-management/StudentManagement.jsx), [StudentDetailModal.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/student-management/StudentDetailModal.jsx) | Gỡ mọi nút Thêm/Sửa/Xóa; hiển thị lịch sử làm bài thật (`recent_results`). |
| **Cài đặt tài khoản** | [TeacherSettings.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/settings/TeacherSettings.jsx), [TabProfile.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/settings/TabProfile.jsx), [TabSecurity.jsx](file:///d:/DoAn/Thi%20Online/Web_Thi_Online/frontend/src/pages/teacher/settings/TabSecurity.jsx) | Chỉ giữ các trường thật trong bảng `users` & nối đổi mật khẩu thật. |

---

<br>

## IX. HƯỚNG DẪN KHỞI CHẠY HỆ THỐNG TRÊN MÁY LOCAL

Mở **2 cửa sổ Terminal** tại thư mục gốc `D:\DoAn\Thi Online\Web_Thi_Online`:

<br>

**Terminal 1 — Khởi chạy Backend Laravel (`http://127.0.0.1:8000`):**

```powershell
php backend/artisan serve
```

<br>

**Terminal 2 — Khởi chạy Frontend Vite (`http://localhost:5173`):**

```powershell
npm --prefix frontend run dev
```

<br>

> **Thông tin đăng nhập nhanh sau khi mở `http://localhost:5173/login`:**
> - **Giảng viên:** `gv.nguyenan@eduquiz.vn` / `123456`
> - **Quản trị viên:** `admin@eduquiz.vn` / `123456`

---

<br>

## X. LỘ TRÌNH 2 PHÂN HỆ LỚN TIẾP THEO

1. **Quản lý Ca thi + Chống gian lận (Anti-Cheating) & Giám sát phòng thi trực tiếp**
   - **Backend:** CRUD `exam_sessions`, gia hạn giờ (`extend-time`), kết thúc cưỡng chế (`force-end`), `AntiCheatingService` ghi log vi phạm và tự động nộp bài khi chạm `max_violations`, giám sát trực tiếp (`monitor`), cảnh cáo (`warn`), đình chỉ (`disqualify`), chấm điểm tự động trắc nghiệm 1/4 (`GradingService`).
   - **Frontend:** Tạo `sessionService.js` và nối `TeacherSessions`, `TeacherCreateSessionPage`, `TeacherSessionMonitorModal`.

<br>

2. **Nhập / Xuất file Excel (`.xlsx`) & Word (`.docx`)**
   - **Cài đặt thư viện:** `phpoffice/phpspreadsheet` (và `phpoffice/phpword` nếu xuất/nhập thêm Word).
   - **Tính năng:** Tải file mẫu chuẩn, nhập câu hỏi từ file vào Ngân hàng câu hỏi hoặc trực tiếp vào Đề thi (`append` / `replace`), xuất Ngân hàng câu hỏi, xuất Đề thi và xuất **Báo cáo kết quả ca thi 2 sheet** (*Sheet 1: Bảng điểm; Sheet 2: Nhật ký vi phạm chống gian lận*).
