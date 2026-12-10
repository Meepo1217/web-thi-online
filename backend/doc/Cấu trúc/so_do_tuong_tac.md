# Sơ đồ Tương tác giữa các Folder (Frontend ↔ Backend ↔ Supabase)

Tài liệu này mô tả trực quan cách **các thư mục tương tác với nhau** từ lúc người dùng bấm nút trên giao diện React cho đến khi dữ liệu được xử lý, lưu vào Supabase và trả kết quả hiển thị ngược lại.

---

## 1. Sơ đồ Tổng quát Toàn Hệ thống

### Dạng luồng mũi tên trực tiếp
```text
[Người dùng]
     │
     ▼ (thao tác giao diện)
frontend/src/pages/  ◄────(hiển thị khung & UI con)────►  frontend/src/components/
     │  ▲                                                        ▲
     │  │ (nhận JSON & render)                                   │ (đọc trạng thái đăng nhập)
     ▼  │                                                 frontend/src/context/
frontend/src/services/  (gắn Bearer Token, gọi Axios)
     │  ▲
     │  │  HTTP Request (JSON / File .xlsx) ──► / ◄── HTTP Response (JSON / File .xlsx)
     ▼  │
backend/routes/ ────(định tuyến URL /api/v1/...)────► backend/app/Http/Middleware/
                                                            │ (kiểm tra Token & Role)
                                                            ▼
                                                      backend/app/Http/Requests/
                                                            │ (kiểm tra dữ liệu đầu vào)
                                                            ▼
     backend/app/Policies/ ◄──(kiểm quyền bản ghi)── backend/app/Http/Controllers/
                                                            │        ▲
                                        (điều hướng nghiệp vụ)       │ (trả kết quả xử lý)
                                                            ▼        │
                                                      backend/app/Services/
                                                            │        ▲
                                        (truy vấn / lưu dữ liệu)     │ (trả Model / Collection)
                                                            ▼        │
                                                      backend/app/Models/
                                                            │        ▲
                                                            ▼        │
                                                    [Supabase PostgreSQL]

  * Khi trả kết quả về Frontend:
    Controllers ──(chuẩn hóa từng trường)──► Resources ──(bọc khuôn JSON chuẩn)──► Traits ──► Frontend
```

### Dạng sơ đồ Mermaid
```mermaid
flowchart TD
    subgraph FE["Frontend (React + Vite)"]
        Pages["pages/ (Màn hình)"]
        Components["components/ (Khối UI)"]
        Context["context/ (Auth & State chung)"]
        Utils["utils/ (Hàm tiện ích)"]
        FEService["services/ (Gọi Axios API)"]

        Pages <-->|"Truyền props & sự kiện"| Components
        Pages <-->|"Đọc/cập nhật user & token"| Context
        Pages -->|"Format dữ liệu / tải file"| Utils
        Pages -->|"Gọi hàm API"| FEService
    end

    subgraph BE["Backend (Laravel 13 REST API)"]
        Routes["routes/ (Định tuyến /api/v1)"]
        Middleware["Http/Middleware/ (Check Token & Role)"]
        Requests["Http/Requests/ (Validate đầu vào)"]
        Policies["Policies/ (Check quyền sở hữu)"]
        Controllers["Http/Controllers/ (Điều hướng)"]
        BEServices["Services/ (Logic nghiệp vụ)"]
        ExcelServices["Services/Excel/ (Đọc/Ghi .xlsx)"]
        Enums["Enums/ (Hằng số chuẩn)"]
        Models["Models/ (Eloquent ORM)"]
        Resources["Http/Resources/ (Định dạng dữ liệu)"]
        Traits["Traits/ (Khuôn JSON chuẩn)"]

        Routes -->|"Chuyển theo URL"| Middleware
        Middleware -->|"Hợp lệ Role/Token"| Requests
        Requests -->|"Dữ liệu sạch"| Controllers
        Controllers <-->|"Kiểm quyền bản ghi"| Policies
        Controllers -->|"Điều hướng xử lý"| BEServices
        Controllers -->|"Điều hướng xử lý Excel"| ExcelServices
        BEServices -->|"Dùng hằng số"| Enums
        BEServices <-->|"Đọc / Ghi DB"| Models
        ExcelServices <-->|"Đọc / Ghi hàng loạt"| Models
        Controllers -->|"Lọc & map trường JSON"| Resources
        Resources -->|"Đóng gói success/meta"| Traits
    end

    DB[("Supabase PostgreSQL")]

    FEService -->|"HTTP Request (JSON / .xlsx)"| Routes
    Traits -->|"HTTP Response (JSON)"| FEService
    ExcelServices -.->|"Trả file .xlsx tải xuống"| FEService
    Models <-->|"SQL qua Session Pooler"| DB
```

---

## 2. Tương tác chi tiết bên trong Backend (MVC + Service)

```text
routes/
  └────(1. khớp endpoint)────► Http/Middleware/
                                 └────(2. chặn nếu chưa login hoặc sai role -> 401/403)────► Http/Requests/
                                                                                               └────(3. chặn nếu dữ liệu sai -> 422)────► Http/Controllers/
                                                                                                                                            ├──(4. hỏi quyền sở hữu)──► Policies/
                                                                                                                                            ├──(5. giao nghiệp vụ)───► Services/ ──(6. dùng hằng số)──► Enums/
                                                                                                                                            │                             └──(7. đọc/ghi DB)──► Models/ ──► Supabase
                                                                                                                                            └──(8. đóng gói đầu ra)──► Http/Resources/ ──► Traits/ ──► JSON trả về
```

**Nếu có lỗi ở bất kỳ tầng nào (401, 403, 404, 422, 500):**
```text
Middleware / Requests / Policies / Services ────(ném Exception)────► bootstrap/ ────(format JSON lỗi thống nhất)────► Frontend
```

---

## 3. Hai Luồng Tương tác Trọng tâm của Dự án

### Luồng A: Chống gian lận ghi log & Giám sát phòng thi
```text
[1. Khi thí sinh vi phạm (chuyển tab / thoát fullscreen)]
pages/student/ ──(bắt sự kiện trình duyệt)──► services/ (FE)
  ──(POST /api/v1/exam-results/{id}/violations)──► routes/
  ──► Http/Middleware/ ──► Http/Requests/ ──► Http/Controllers/
  ──(gọi chống gian lận)──► Services/
        ├── ghi log vào bảng exam_violations qua Models/
        ├── tăng violation_count qua Models/
        └── nếu >= max_violations -> tự động nộp bài & chấm điểm qua Services/
  ──► Http/Resources/ ──► Traits/ ──► trả trạng thái cảnh báo / buộc nộp về FE

[2. Khi Giảng viên mở màn hình Giám sát trực tiếp]
pages/teacher/session-management/ ──► services/ (FE)
  ──(GET /api/v1/teacher/exam-sessions/{id}/monitor)──► routes/
  ──► Http/Middleware/ (role:teacher) ──► Http/Controllers/ ──► Policies/
  ──► Services/ ──► Models/ (tổng hợp bài làm + số vi phạm + tiến độ)
  ──► Http/Resources/ ──► Traits/ ──► hiển thị lên components/
```

### Luồng B: Nhập / Xuất Excel (`.xlsx`)
```text
[1. Nhập câu hỏi / sinh viên từ file Excel]
pages/teacher/ ──(chọn file .xlsx)──► services/ (FE gửi FormData)
  ──(POST /api/v1/teacher/.../import)──► routes/
  ──► Http/Middleware/ (role:teacher)
  ──► Http/Requests/ (kiểm tra đúng đuôi .xlsx & dung lượng)
  ──► Http/Controllers/ ──► Policies/
  ──(giao xử lý file)──► Services/Excel/
        ├── đọc từng dòng Excel & kiểm tra lỗi từng dòng
        └── mở DB::transaction() -> lưu hàng loạt qua Models/ -> Supabase
  ──► Traits/ ──► trả báo cáo (số dòng thành công + danh sách lỗi) về FE

[2. Xuất bảng điểm & Nhật ký chống gian lận ra Excel]
pages/teacher/results-management/ ──(bấm nút Xuất Excel)──► services/ (FE)
  ──(GET /api/v1/teacher/exam-sessions/{id}/export-results)──► routes/
  ──► Http/Middleware/ (role:teacher) ──► Http/Controllers/ ──► Policies/
  ──► Services/Excel/ ──► Models/ (lấy bảng điểm + log vi phạm)
        └── dựng file .xlsx 2 Sheet (Bảng điểm + Nhật ký gian lận)
  ──► trả Stream/Download .xlsx ──► utils/ (FE kích hoạt tải file xuống máy)
```
