# Thêm tên miền `etek.ai.vn` — làm trên máy chủ

Anh nhắn 10/12/2026: *"anh dùng cái tên miền etek.ai.vn thay cái cũ cho dễ gõ hơn"*.
Đích: Tân Phát mở ở **`etek.ai.vn`**, mỗi công ty mở ở **`<mã công ty>.etek.ai.vn`**
(vd `dmsg.etek.ai.vn`), có ổ khoá `https://`. Tên cũ (`eteksofts.vn`,
`<mã>.eteksofts.vn`, `etek.rikkeiedu.org`...) **vẫn chạy song song**, không gỡ.

Làm **đúng thứ tự 6 bước** dưới đây. Bước nào chưa xong thì đừng làm bước sau.
Máy chủ: Windows + XAMPP, thư mục `C:\xampp\htdocs\tan-phat`.

| Bước | Việc | Ở đâu |
|---|---|---|
| 1 | Thêm bản ghi DNS `*` | Mắt Bão |
| 2 | Thêm tên vào Apache (khối cổng 80) | máy chủ |
| 3 | Chạy migration `000131` (khai tên), rồi kéo code | máy chủ |
| 4 | Chứng chỉ SSL `etek.ai.vn` + `*.etek.ai.vn` | máy chủ + Mắt Bão |
| 5 | Đo kiểm — mọi tên có ổ khoá | điện thoại / máy chủ |
| 6 | Đổi tên **chính** sang `<mã>.etek.ai.vn` (migration `000132`, chạy tay) | máy chủ |

## Tình trạng đo từ ngoài ngày 10/12/2026

| Đo | Kết quả |
|---|---|
| `nslookup etek.ai.vn 8.8.8.8` | `103.74.101.148` — đúng máy chủ |
| `nslookup www.etek.ai.vn 8.8.8.8` | CNAME `etek.ai.vn` → đúng máy chủ |
| `nslookup dmsg.etek.ai.vn 8.8.8.8` | **không phân giải** — chưa có bản ghi `*` (Bước 1) |
| DNS của `etek.ai.vn` do ai giữ | `ns1.matbao.vn`, `ns2.matbao.vn` — **Mắt Bão** (cùng nơi với `eteksofts.vn`) |
| `http://etek.ai.vn/` | vào tới ứng dụng, ra 404 **"Không tìm thấy công ty"** — chưa khai tên (Bước 3) |
| `https://etek.ai.vn/` | máy chủ trả chứng chỉ của **eteksofts.vn** (`CN=eteksofts.vn`, 5 tên, hạn 11/02/2027) → trình duyệt báo lỗi chứng chỉ (Bước 4) |

---

## Bước 1 — DNS: thêm bản ghi `*` cho `etek.ai.vn`

Mắt Bão → Quản lý DNS của tên miền **`etek.ai.vn`** → thêm **một** bản ghi:

| Host | Loại | Giá trị |
|---|---|---|
| `*` | `A` | `103.74.101.148` |

Giữ nguyên bản ghi `@` và `www` đang có. Bản ghi `*` không đè lên tên đã khai riêng.
(Bản ghi `_acme-challenge` cho SSL thêm ở Bước 4 — **chưa** thêm bây giờ, phải có
giá trị do win-acme in ra.)

Chờ 5–30 phút rồi kiểm (cmd trên máy chủ hay máy nào cũng được):

```bat
nslookup dmsg.etek.ai.vn 8.8.8.8
nslookup test.etek.ai.vn 8.8.8.8
```

Cả hai phải ra `103.74.101.148`. Còn *Non-existent domain* thì chờ thêm.

## Bước 2 — Apache: thêm tên vào khối cổng 80

Mở `C:\xampp\apache\conf\extra\httpd-vhosts.conf`. Trong khối **`<VirtualHost *:80>`**
(khối đứng đầu file), thêm `etek.ai.vn *.etek.ai.vn` vào **cuối** dòng `ServerAlias`.
Ví dụ (phần đầu dòng giữ nguyên như file của anh đang có):

```apache
    ServerAlias  www.eteksofts.vn *.etek.eteksofts.vn etek.rikkeiedu.org *.etek.rikkeiedu.org *.eteksofts.vn etek.ai.vn *.etek.ai.vn
```

**Khối `<VirtualHost *:443>` của eteksofts.vn: KHÔNG thêm `etek.ai.vn` vào đó.** Một
khối 443 chỉ mang được **một** chứng chỉ — khối đó mang chứng chỉ eteksofts.vn. Thêm
`*.etek.ai.vn` vào đó là Apache trả chứng chỉ eteksofts cho `etek.ai.vn` (đúng cái lỗi
đang thấy hôm nay), và sau này nó còn giành mất khối 443 riêng của etek.ai.vn. Khối
443 riêng cho etek.ai.vn thêm ở **Bước 4**, sau khi đã có file chứng chỉ.

Kiểm cấu hình rồi mới restart:

```bat
C:\xampp\apache\bin\httpd.exe -t
```

Phải ra `Syntax OK`. Ra lỗi thì **đừng restart** — trả dòng vừa sửa về như cũ.
`Syntax OK` thì restart Apache (XAMPP Control Panel → Apache → Stop → Start).

Mở `http://dmsg.etek.ai.vn/`: lúc này ra **"Không tìm thấy công ty"** là **đúng**
(đường đã thông, Bước 3 mới khai tên). Ra trang XAMPP (`/dashboard/`) là file vhosts
mất khối 80 — xem cảnh báo ở `deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` Bước 5.3.

## Bước 3 — Chạy migration 000131 (khai tên), rồi mới kéo code

**3.1. Sao lưu CSDL:** phpMyAdmin máy chủ → chọn CSDL → tab **Export** → Go. Cất file.

**3.2. Chạy migration TRƯỚC, kéo code SAU** — mở **cmd** trên máy chủ:

```bat
cd /d C:\xampp\htdocs\tan-phat
git fetch origin
git checkout origin/ban-giao-khach -- database/migrations core/Migrator.php core/Migration.php migrate.php
C:\xampp\php\php.exe migrate.php status
C:\xampp\php\php.exe migrate.php
git pull --ff-only origin ban-giao-khach
```

- Dòng `git checkout` lấy **riêng** các file migration mới **và** trình chạy migration
  mới (`core/Migrator.php`, `core/Migration.php`, `migrate.php`) về trước. Trình chạy
  mới biết **bỏ qua** `000132` (xem Bước 6). Ba file này chỉ `migrate.php` dùng, trang
  web không đụng tới — lấy sớm không ảnh hưởng gì. `git pull` sau đó vẫn chạy bình
  thường.
- `migrate.php status`: máy chủ có thể còn thiếu cả **`000123` → `000131`** (lần đo
  cuối máy chủ mới chạy tới `000122`). `000123` → `000129` đều chỉ thêm cột / thêm dòng,
  chạy được khi code cũ còn chạy (`docs/BAN-GIAO-TRANG-THAI.md` mục 4). `000130` (phiếu thu
  theo đơn bán) chỉ thêm cột `acc_vouchers.quotation_id` cho phép NULL — cũng chạy trước code.
  `000131` chỉ **thêm** tên miền. Dòng **`[CHAY TAY] ... 000132`** là đúng — chưa chạy nó.
- `migrate.php` in ra từng tên vừa khai: `etek.ai.vn -> cong ty tong`,
  `tp01.etek.ai.vn -> TP01`, `dmsg.etek.ai.vn -> DMSG`... và cuối cùng
  `Bo qua (chi chay tay): ..._000132_...`. Đúng như vậy là xong.
- Lỡ quên ba file trình chạy ở dòng `git checkout` thì `migrate.php` chạy xong
  `000123` → `000131` rồi dừng ở dòng `LOI: Migration 000132 ... CHI CHAY TAY` — **không
  sao**, 000132 không đổi gì và không bị ghi là đã chạy. Cứ chạy tiếp `git pull`.

`000131` làm gì: khai `etek.ai.vn` cho Tân Phát (`www.etek.ai.vn` tự khớp) và
`<mã>.etek.ai.vn` cho **mọi** công ty. **Không** đổi tên chính, **không** gỡ tên cũ,
không bật lại tên anh đã tắt, không giành tên của công ty khác. Công ty mở sau đó tự
có thêm `<mã>.etek.ai.vn` (tên phụ). Chạy được bất cứ lúc nào, kể cả khi chưa có SSL.

**3.3. Mở thử bằng `http://`** (chưa có ổ khoá — Bước 4 mới làm):

| Địa chỉ | Phải thấy |
|---|---|
| `http://etek.ai.vn/` | Trang Tân Phát |
| `http://www.etek.ai.vn/` | Trang Tân Phát |
| `http://dmsg.etek.ai.vn/` | Trang công ty DMSG (và tương tự với mã từng công ty) |
| `http://khong-co.etek.ai.vn/` | "Không tìm thấy công ty" — bị chặn đúng |
| `http://eteksofts.vn/`, `http://dmsg.eteksofts.vn/` | Vẫn chạy như cũ |

Còn "Không tìm thấy công ty" ở 3 dòng đầu: `000131` chưa chạy.

`.env` máy chủ phải có `APP_URL=` **để trống** (đã ghi ở tài liệu eteksofts Bước 3). Ghim
`APP_URL` vào một tên thì trang mở bằng `etek.ai.vn` vẫn nạp ảnh, CSS từ tên kia.

## Bước 4 — SSL: chứng chỉ `etek.ai.vn` + `*.etek.ai.vn`

Một chứng chỉ **wildcard** phủ `etek.ai.vn`, `www.etek.ai.vn` và **mọi**
`<mã>.etek.ai.vn` — kể cả công ty mở sau này, không phải cấp lại. Let's Encrypt chỉ cấp
wildcard khi chứng minh qua DNS; DNS ở Mắt Bão không có API nên dùng **acme-dns** (có
sẵn trong win-acme) — đúng cách đã viết ở `deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` **6.6**:
thêm **một lần** bản ghi CNAME ở Mắt Bão, từ đó win-acme tự gia hạn.

Chứng chỉ này **riêng** cho etek.ai.vn, không gộp với eteksofts.vn: gộp thì một bên
lỗi gia hạn là cả hai mất ổ khoá.

1. Mở **cmd** bằng **Run as administrator**, gõ `C:\win-acme\wacs.exe`.
2. Menu chính: chọn **`M`** (*Create certificate (full options)*).
3. Nguồn tên miền: **Manual input**, gõ đúng chuỗi (tên trần **đứng trước** để file
   chứng chỉ mang tên `etek.ai.vn`):
   `etek.ai.vn,*.etek.ai.vn`
   Các câu hỏi tên chứng chỉ / tách chứng chỉ: Enter (giữ mặc định).
4. Cách chứng minh: chọn dòng **[dns] ... acme-dns**.
5. Máy chủ acme-dns: gõ `https://auth.acme-dns.io/`
6. win-acme in ra bản ghi cần tạo, dạng
   `_acme-challenge.etek.ai.vn  CNAME  <chuỗi-dài>.auth.acme-dns.io`
   — **một** dòng (cả `etek.ai.vn` lẫn `*.etek.ai.vn` dùng chung tên
   `_acme-challenge.etek.ai.vn`). **Để nguyên cửa sổ đó**, vào Mắt Bão → Quản lý DNS
   **`etek.ai.vn`** → thêm bản ghi:

   | Host | Loại | Giá trị |
   |---|---|---|
   | `_acme-challenge` | `CNAME` | đúng chuỗi win-acme in ra (`<chuỗi-dài>.auth.acme-dns.io`) |

   Đợi 5–15 phút, kiểm bằng `nslookup -type=CNAME _acme-challenge.etek.ai.vn 8.8.8.8`
   (phải ra đúng chuỗi đó), rồi quay lại win-acme bấm Enter. Báo chưa thấy thì đợi
   thêm rồi thử lại.
7. Cách cất: **PEM encoded files**, đường dẫn `C:\ssl`.
8. Bước cài đặt: **No (additional) installation steps**.
9. Xem trong `C:\ssl` phải có `etek.ai.vn-chain.pem` và `etek.ai.vn-key.pem`
   (`dir C:\ssl`). Tên khác thì dùng đúng tên đó ở bước 10.
10. **THÊM** khối 443 riêng cho etek.ai.vn vào **cuối**
    `C:\xampp\apache\conf\extra\httpd-vhosts.conf` — **sau** khối 443 của eteksofts.vn
    (khối eteksofts đứng trước thì vẫn là khối mặc định cho tên lạ). **Đừng dán đè cả
    file**, đừng sửa hai khối đang có:

    ```apache
    <VirtualHost *:443>
        ServerName   etek.ai.vn
        ServerAlias  www.etek.ai.vn *.etek.ai.vn
        DocumentRoot "C:/xampp/htdocs/tan-phat"

        SSLEngine on
        SSLCertificateFile    "C:/ssl/etek.ai.vn-chain.pem"
        SSLCertificateKeyFile "C:/ssl/etek.ai.vn-key.pem"

        <Directory "C:/xampp/htdocs/tan-phat">
            AllowOverride All
            Require all granted
            Options -Indexes +FollowSymLinks
        </Directory>
    </VirtualHost>
    ```

    Chỉ thêm khối này khi hai file `.pem` **đã có** trong `C:\ssl` — thiếu file là
    Apache không khởi động được, sập luôn cả `http://`.
11. `C:\xampp\apache\bin\httpd.exe -t` → phải ra `Syntax OK` → restart Apache. Ra lỗi
    thì gỡ khối vừa thêm, đừng restart.
12. `C:\win-acme\wacs.exe --list`: lịch gia hạn của etek.ai.vn là một dòng **mới**.
    **Giữ** lịch của eteksofts.vn — hai tên miền, hai chứng chỉ, hai lịch là đúng. Chỉ
    huỷ lịch nào trùng tên với lịch mới (`--cancel --id <id>`).

Gia hạn tự động mỗi 60 ngày. Apache chỉ đọc chứng chỉ mới **sau khi restart** — nhớ
restart sau mỗi lần gia hạn (như eteksofts.vn).

`auth.acme-dns.io` là máy acme-dns công cộng, miễn phí; ngày nào nó ngừng thì gia hạn
thất bại (chứng chỉ đang có vẫn chạy tới hạn) — khi đó xem lại
`deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` 6.6 phần "Biết trước".

## Bước 5 — Đo kiểm: mọi tên `etek.ai.vn` có ổ khoá

**Trên điện thoại / máy tính** (mạng 4G càng tốt), mở từng địa chỉ — phải có **ổ khoá**,
không cảnh báo, ra đúng trang:

- `https://etek.ai.vn/` và `https://www.etek.ai.vn/` → trang Tân Phát
- `https://dmsg.etek.ai.vn/` và `https://<mã>.etek.ai.vn/` của **từng** công ty → đúng trang công ty đó
- `https://eteksofts.vn/` → vẫn như cũ

**Trên máy chủ** (cmd):

```bat
nslookup dmsg.etek.ai.vn 8.8.8.8
nslookup -type=CNAME _acme-challenge.etek.ai.vn 8.8.8.8
C:\xampp\apache\bin\openssl.exe s_client -connect 127.0.0.1:443 -servername dmsg.etek.ai.vn < NUL 2>NUL | C:\xampp\apache\bin\openssl.exe x509 -noout -subject -enddate -ext subjectAltName
C:\xampp\apache\bin\openssl.exe s_client -connect 127.0.0.1:443 -servername eteksofts.vn < NUL 2>NUL | C:\xampp\apache\bin\openssl.exe x509 -noout -subject -enddate
```

| Lệnh | Phải thấy |
|---|---|
| `nslookup dmsg.etek.ai.vn` | `103.74.101.148` |
| `nslookup -type=CNAME _acme-challenge...` | `<chuỗi-dài>.auth.acme-dns.io` |
| `openssl ... -servername dmsg.etek.ai.vn` | `subject=CN = etek.ai.vn`, `notAfter=` khoảng 90 ngày tới, `DNS:etek.ai.vn, DNS:*.etek.ai.vn` |
| `openssl ... -servername eteksofts.vn` | `subject=CN = eteksofts.vn` — chứng chỉ cũ vẫn đúng chỗ |

(Lệnh `openssl` báo lỗi ở chữ `-ext` — bản openssl cũ — thì bỏ `-ext subjectAltName`
đi, xem dòng `subject=` là đủ.)

Ra `CN = eteksofts.vn` ở lệnh thứ ba: khối 443 của etek.ai.vn chưa được nạp, hoặc khối
eteksofts còn mang `*.etek.ai.vn` trong `ServerAlias` (xem Bước 2) — sửa rồi restart.
Không chắc thì chụp màn hình gửi em, em đo lại từ ngoài.

**Chỉ khi tất cả đều đúng mới làm Bước 6.**

## Bước 6 — Đổi tên chính sang `<mã>.etek.ai.vn` (migration 000132, chạy tay)

```bat
cd /d C:\xampp\htdocs\tan-phat
C:\xampp\php\php.exe migrate.php chay 000132
```

In ra từng công ty, dạng `TP01: tp01.eteksofts.vn -> tp01.etek.ai.vn`, rồi
`Da doi ten chinh cho N cong ty`.

**Tên chính dùng vào đâu** (vì sao phải chờ có ổ khoá):

- **Tên miền gốc** cho công ty mở sau — suy từ tên chính của Tân Phát. Sau bước này
  công ty mở mới nhận chính `<mã>.etek.ai.vn`, kèm tên phụ `<mã>.eteksofts.vn`,
  `<mã>.etek.eteksofts.vn`, `<mã>.etek.rikkeiedu.org`. Nhờ chứng chỉ wildcard ở Bước 4,
  công ty mở mới có ổ khoá **ngay**, không phải chạy win-acme.
- Cột **Tên miền** ở màn Quản lý công ty và màn Tên miền (thẻ "Tên miền gốc của hệ
  thống" sẽ ghi `etek.ai.vn`) — địa chỉ người ta chép đưa cho khách.

**Không** phụ thuộc tên chính: nhận công ty theo địa chỉ (mọi tên đang bật đều vào
được), link "Xem trang chủ", link thanh toán `/thanh-toan/...`, sitemap — các chỗ đó
lấy theo **tên miền đang mở**. Hệ thống không gửi email mang địa chỉ. Nên đổi tên chính
**không làm chết link cũ nào**. Chạy bước này **trước khi có SSL** thì hỏng ở chỗ khác:
công ty mở mới nhận `https://<mã>.etek.ai.vn` báo lỗi chứng chỉ, và màn Quản lý công ty
bày ra toàn địa chỉ báo lỗi cho người chép đưa khách.

Bỏ qua (giữ nguyên tên chính, có in lý do): công ty đang dùng **tên miền riêng** làm
chính (vd `garaabc.vn`); `<mã>.etek.ai.vn` đã bị anh **tắt** ở màn Tên miền, hoặc thuộc
công ty khác; mã công ty không thành tên miền được.

Tân Phát nhận chính `tp01.etek.ai.vn` (giống 000122 đã làm với `tp01.eteksofts.vn`);
`etek.ai.vn` vẫn ra trang Tân Phát. Muốn `etek.ai.vn` trần làm chính thì bấm "Đặt làm
chính" ở màn Tên miền của Tân Phát — tên miền gốc vẫn suy ra đúng `etek.ai.vn`.

Người đang đăng nhập ở tên cũ thì vẫn dùng tiếp; mở bằng tên mới thì phải đăng nhập
lại một lần (phiên đăng nhập gắn theo từng tên miền).

**Kiểm sau khi chạy:** Hệ thống → Quản lý công ty → cột Tên miền ghi `<mã>.etek.ai.vn`;
bấm nút quả địa cầu ở dòng Tân Phát → thẻ "Tên miền gốc của hệ thống" ghi `etek.ai.vn`.

**Trả lại như cũ** (lúc nào cũng được, kể cả sau khi đã chạy thêm migration khác):

```bat
C:\xampp\php\php.exe migrate.php rollback 000132
```

Tên chính từng công ty về **đúng** tên trước khi chạy 000132 (đã ghi lại lúc chạy).
Giữ nguyên, có in lý do: công ty anh đã đổi tay tên chính sau 000132; công ty có tên
chính cũ đã bị xoá / tắt; công ty mở **sau** 000132 (vẫn có `<mã>.eteksofts.vn` làm tên
phụ — đổi tay ở màn Tên miền nếu cần). Sau đó chạy lại `migrate.php chay 000132` được.

---

## Vì sao 000132 phải chạy tay

`migrate.php` trơn chạy **mọi** migration đang chờ một lượt. Để 000132 như migration
thường thì lấy file về ở Bước 3 là nó chạy luôn cùng 000131 — tên chính đổi sang địa chỉ
chưa có chứng chỉ. Và `migrate.php rollback` gỡ **cả lượt** — gỡ 000132 kéo theo
000123 → 000131, code mới mất cột là sập màn hình. Nên từ đợt này:

- Migration khai `$chiChayTay = true` thì `migrate.php` **bỏ qua** (`status` ghi
  `[CHAY TAY]` kèm lệnh chạy);
- `migrate.php chay <số>` chạy riêng nó; `migrate.php rollback <số>` gỡ riêng nó.

## Mở công ty mới sau đợt này

- Sau Bước 3: công ty mới có thêm `<mã>.etek.ai.vn` (tên phụ), `http://` vào được ngay.
- Sau Bước 6: `<mã>.etek.ai.vn` là tên **chính**, `https://` có ổ khoá ngay.
- Không phải sửa DNS, Apache hay chạy lại win-acme. Riêng **tên miền riêng** của một
  công ty (vd `garaabc.vn`) thì wildcard không phủ — việc riêng, làm khi có công ty cần.

## Hoàn tác cả đợt

- Đổi tên chính: `migrate.php rollback 000132` (trên).
- Gỡ tên `etek.ai.vn` khỏi ứng dụng: gỡ 000132 trước, rồi
  `C:\xampp\php\php.exe migrate.php rollback 000131` — chỉ gỡ đúng các dòng 000131 đã
  thêm; tên anh tự khai sau không bị đụng.
- Apache: xoá `etek.ai.vn *.etek.ai.vn` khỏi `ServerAlias` khối 80 và xoá khối 443 của
  etek.ai.vn → `httpd.exe -t` → restart.
- Nặng hơn: nhập lại file sao lưu ở Bước 3.1.
