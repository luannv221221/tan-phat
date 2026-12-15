# Hướng dẫn cho trợ lý AI khác (Codex, Cursor, …)

Dự án này chủ yếu làm bằng Claude Code. Đọc hết hai file sau **trước khi nhận việc**:
- **[CLAUDE.md](CLAUDE.md)**: quy tắc đầy đủ.
- **[docs/BAN-GIAO-TRANG-THAI.md](docs/BAN-GIAO-TRANG-THAI.md)**: trạng thái và việc đang dở.

Mọi quy tắc trong CLAUDE.md đều áp dụng cho bạn, trừ vài chỗ chỉ dành cho Claude, ghi
ở cuối file này.

## Năm điều hay sai nhất

1. **Nhánh làm việc là `ban-giao-khach`.** Nhánh mặc định trên GitHub là `main`, chậm hơn
   170 commit. Đừng làm trên `main`, đừng mở PR vào `main`.
   Lấy code: `git checkout ban-giao-khach && git pull --ff-only origin ban-giao-khach`.
2. **Bộ test dùng runner tự viết**, không dùng PHPUnit: `php tests/run.php`. Baseline là
   0 FAIL. Thêm file test mới thì phải đăng ký vào `tests/run.php`.
3. **Repo này công khai.** Đừng commit `.env`, file `.sql` dump (có email, SĐT khách, hash
   mật khẩu), mật khẩu hay khoá API.
4. Dữ liệu nghiệp vụ mới phải có `garage_id`, xem mục "Kiến trúc" trong CLAUDE.md. Chốt
   chặn: `tests/CachLyGaraTest.php`.
5. Chữ trên giao diện gọi đơn vị là "công ty", không phải "gara". Chốt chặn:
   `tests/GaraThanhCongTyTest.php`.

## Những thứ KHÔNG có trong repo

| Thiếu | Cách có |
|---|---|
| `.env` | Chép từ `.env.example` rồi điền thông tin CSDL. |
| CSDL MySQL 8 `tanphat_php` | Tạo CSDL rỗng rồi chạy `php migrate.php`. Chưa ai thử dựng CSDL từ rỗng chỉ bằng migration. Gặp lỗi thì báo lại, **đừng sửa** migration cũ (đã chạy trên máy chủ thật). |
| Dữ liệu mẫu | `php tools/tao-du-lieu-gara-mau.php`, chỉ dùng ở máy local. **Không bao giờ** tạo các tài khoản này trên máy chủ. |
| Web server | Apache phục vụ thư mục dự án ở `http://localhost:88/tan-phat/`. Phần HTTP của test gọi địa chỉ này qua `web_goc()` trong `tests/_helpers.php`. |
| `vendor/` | Không cần composer: `vendor/autoload.php` là autoloader viết tay, đã có sẵn trong repo. |

Môi trường: PHP 8.0 (máy local dùng XAMPP PHP 8.0.30), MySQL 8.

**Chạy trong máy ảo hoặc cloud không có CSDL và Apache cổng 88** thì phần lớn test sẽ
FAIL. Lỗi đó do môi trường, không phải hồi quy, nhưng cũng có nghĩa là bạn **chưa kiểm
chứng được gì**. Khi báo cáo phải nói rõ điều này, đừng báo "xong, test xanh".

## Chỗ trong CLAUDE.md chỉ dành cho Claude Code (bỏ qua)

- `.claude/worktrees/…` và `APP_BASE_PATH` theo worktree là cách Claude chạy song song
  nhiều phiên. Bạn chỉ cần làm trên một nhánh riêng, rồi `git merge --ff-only` vào
  `ban-giao-khach` và đẩy lên.
- Thư mục ghi nhớ của Claude chỉ có trên máy làm việc của chủ dự án. Nội dung quan trọng
  đã được chép vào CLAUDE.md và file trạng thái.
- Đường dẫn Windows như `C:\xampp\php\php.exe`: trên máy khác thay bằng `php`.
