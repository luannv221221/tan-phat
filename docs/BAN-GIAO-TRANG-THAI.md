# Bàn giao — trạng thái ngày 15/12/2026

Viết để một phiên Claude khác nhận việc tiếp. Cách làm việc, kiến trúc và các quy
tắc lâu dài nằm ở [`CLAUDE.md`](../CLAUDE.md) ở gốc repo. File này chỉ ghi **đang ở
đâu**. Mọi điều dưới đây đã đo lại ngày 25/11/2026, trừ chỗ ghi rõ "chưa kiểm".

## 1. Code

| | |
|---|---|
| Nhánh | `ban-giao-khach` = `origin/ban-giao-khach`, cây sạch |
| Đợt cuối | 15/12/2026 — theo 3 mẫu Excel khách gửi (mục 5): đơn bán có **"Tải Excel (báo giá)"** (mẫu BÁO GIÁ SỬA CHỮA, thành tiền / tổng / thuế là công thức để bảo hiểm sửa số) và **Lệnh sửa chữa** không giá (in + Excel) trong menu "In / Xuất file"; bộ tạo xlsx tự viết `core/Xlsx.php` (không cần ext-zip), mẫu ở `core/ExcelSuaChua.php`; chốt `ExcelBaoGiaVaLenhSuaChuaTest`. Cùng ngày: đổi tên 2 mục menu Hàng hoá theo anh chốt: "Danh mục hàng hoá" → **"Nhóm hàng hoá"**, "Danh mục của công ty" → **"Hàng công ty kinh doanh"** (khách nhầm hai màn vì cùng chữ "Danh mục"; đổi cả tiêu đề, thông báo, ô "Nhóm hàng" ở form hàng hoá; migration `000133`; chốt `TenNhomHangVaHangCongTyTest`). Thêm `AGENTS.md` cho Codex. Trước đó 10/12/2026 — mẫu EMB anh gửi (mục 2c): thanh ô chọn trạng thái + menu Thao tác ở 11 màn chứng từ, thu tiền theo đơn bán, icon thao tác một hàng ngang, menu web điện thoại, tên miền `etek.ai.vn`. Trước đó 30/11 — làm hết 8 mục sheet `tracking2` của file Tracking (mục 2b): đổi tên Đơn bán, nhiều phiếu xuất theo đơn, đối tượng phiếu kho, báo cáo nhập xuất tồn, công tắc dùng chung dữ liệu tổng... Trước đó 26/11 gán danh mục kế toán; 25/11 sheet Tracking (mục 2a) |
| Test | **6310 PASS / 0 FAIL / 0 bỏ qua** — chạy toàn bộ 15/12/2026 sau đợt báo giá Excel + lệnh sửa chữa. Mốc trước: 6196 (15/12, đổi tên menu Hàng hoá), 6176 (13/12), 6148 (11/12), 6105 (10/12), 5529 (30/11) |
| Migration mới nhất | `000133` (`2026_12_15_000133_ten_nhom_hang_va_hang_cong_ty.php`) — chỉ đổi tên 2 mục menu trong `modules`, chạy trước hay sau khi đẩy code đều được. `000132` (`2026_12_10_000132_ten_mien_chinh_etek_ai_vn.php`) — **chạy tay**, chỉ sau khi `etek.ai.vn` có SSL (`migrate.php` trơn bỏ qua nó). Máy chủ đã chạy tới `000122`; **`000123` → `000131` + `000133` chưa chạy** — chạy TRƯỚC khi đẩy code (mục 4). Cả 9 đều chỉ thêm cột cho phép NULL / có mặc định, thêm dòng, hoặc đổi chữ trong `modules` |

Worktree cũ dọn được (đã merge hết vào `ban-giao-khach`): `.claude/worktrees/kind-mendel-d5ca2f`,
`competent-herschel-09e8e5`, `sua-loi-khach-2511`, `agent-ab2024cf2229f66b0`,
`agent-a028e6acfff919c76`.

Apache ở máy local **không tự bật lại** khi phiên Claude cũ kết thúc. Chạy test thấy
hàng loạt FAIL phần HTTP thì bật Apache trước (XAMPP Control Panel, hoặc chạy nền
`C:\xampp\apache\bin\httpd.exe`).

## 2c. Đợt 10/12/2026 — mẫu EMB-don-ban.html + tên miền etek.ai.vn

Anh gửi file mẫu `EMB-don-ban.html` + 4 ảnh: "các nút button em sửa thành dạng select
cho tất cả các chức năng ... toàn bộ ý tưởng thu tiền, xuất kho cũng trong file đó";
"chuyển hết icon thành hàng ngang cho đồng nhất"; "dùng tên miền etek.ai.vn thay cái
cũ"; "web khi click vào menu lỗi tùm lum, logo to ra, menu thò thụt".

| Commit | Việc | Migration |
|---|---|---|
| `4bb997e` `5bde274` | **Đơn bán theo mẫu EMB**: ô chọn trạng thái, menu "In / Xuất file", menu "Thao tác" (Xuất kho nhanh / Thu tiền nhanh / Chuyển thành hoá đơn / Xoá — mục khoá kèm lý do). Mục "Chứng từ liên quan": thẻ Xuất kho theo đơn + thẻ **Thu tiền theo đơn** (tổng / đã thu / còn, lịch sử phiếu thu, hình thức tiền mặt / chuyển khoản theo TK nợ 111x / 112x), dòng "Đã giao đủ hàng và thu đủ tiền". Phiếu thu theo đơn: `phieu-thu/add?don_ban=<id>` điền sẵn; **không thu quá đơn** (lập / sửa / bỏ huỷ); đơn đã có phiếu xuất / phiếu thu thì không lùi trạng thái, không xoá. Helper `menu_thao_tac()`, `o_chon_trang_thai()`. Test `ThuTienTheoDonBanTest` | 000130 (`acc_vouchers.quotation_id`) |
| `80a62e2` `3219522` | Cùng kiểu thanh đó ở 10 màn: phiếu nhập / xuất / điều chuyển / kiểm kê / đơn mua; hoá đơn bán / đơn hàng web / phiếu thu-chi / tiếp nhận / bảo hành. Chỉ đổi view, URL + câu hỏi confirm + quyền như cũ. Test `ThanhChonChungTuKhoTest`, `ThanhChonChungTuBanTest` | — |
| `97a7b01` | Lỗi ghi sổ (phiếu rỗng...) hiện ngay trên phiếu kho — trước đó `edit()` 4 màn kho không đọc `msgError`, lỗi trôi sang trang sau. Test `LoiHienTrenPhieuKhoTest` | — |
| `fe39f4b` | Nút thao tác cuối dòng **một hàng ngang** ở mọi danh sách (lớp `o-thao-tac`, 58 view). Test `NutThaoTacMotHangTest` | — |
| `95d6750` | Menu web trang khách trên điện thoại: logo không phóng to, nút ✕ không trôi, menu con thụt vào, nằm trên nút Zalo / chat. Test `MenuDienThoaiTest` | — |
| `017c9fd` | **Tên miền `etek.ai.vn`** (Tân Phát) + `<mã>.etek.ai.vn` (mọi công ty), tên cũ vẫn chạy. 000132 đổi tên chính — **chạy tay** sau SSL (`Migration::$chiChayTay`, `migrate.php chay 000132` / `rollback 000132`). Cách làm: `deploy/TEN-MIEN-ETEK-AI-VN.md` | 000131 (thêm tên), 000132 (chạy tay) |

**11/12 — nút + thêm khách nhanh** (anh nhắn: "cho anh thêm nhanh phần khách hàng ở mục tạo đơn"). Nút cạnh ô khách ở 8 màn: Đơn bán, Hoá đơn bán, Bảo hành, Xe (thêm + sửa). Hộp nhỏ họ tên + SĐT (email tuỳ chọn), thêm xong chọn luôn khách, phần đi theo khách (giá nhóm khách, xe của khách) chạy như chọn tay. Cùng luật màn Khách hàng: mã tự cấp KH-xxxx, cần SĐT hoặc email. **Trùng SĐT không tạo** mà mời "Chọn khách này" hoặc "Vẫn tạo khách mới". Không có quyền thêm ở màn Khách hàng lẫn Đối tượng thì không vẽ nút, máy chủ cũng chặn. Đường POST `admin/them-nhanh/khach` (`Themnhanh::khach`), helper `nut_them_khach()`, JS `them-khach-nhanh.js`. Kèm sửa ô tìm `js-search`: đổi giá trị bằng JS thì ô gõ hiện theo. Test `ThemKhachNhanhTest`. Không đổi CSDL.

**13/12 — rà lại màn điện thoại** (anh nhắn: "check lại responsive màn mobile nhé cẩn thận cho anh"). Quét tự động 111 màn (60 danh sách + 51 thêm/sửa) ở khổ 375px: không màn nào tràn ngang. Lỗi chỉ lộ ra khi đi một vòng thật trên gara mẫu Sài Gòn (lập đơn → chốt → thu tiền → xuất kho). Đã sửa 8 chỗ:
(1) Ô chọn trạng thái phình theo mục bị khoá dài nhất ("Nháp — Đơn đã có phiếu xuất / phiếu thu"), kéo cả trang lệch ngang. Dính cả 11 màn chứng từ, nay giới hạn 12rem.
(2) Ô giá trong bảng dòng hàng chỉ còn 50px (gõ 170000 thấy "170("). Nay tối thiểu 120px ở Đơn bán, Hoá đơn bán, Đơn mua, Phiếu nhập.
(3) Bảng Hoá đơn bán thiếu lớp `bang-dong-hang` nên ô chọn hàng / dịch vụ còn 62px.
(4) Hoá đơn bán và Đơn mua: tổng tiền nằm trong `<tfoot>`, khuất khỏi vùng nhìn thấy. Nay có khối `tong-man-hep` dưới bảng; Đơn mua thêm các id `*-hep` do `tinhLai()` ghi.
(5) Ô Vị trí kho ở phiếu nhập còn 44px (chỉ thấy mũi tên). Nay 150px.
(6) Ô khai `form-group ... mb-0` xếp dọc trên điện thoại thì dính sát nhau. Nay cách 1rem.
(7) Danh sách gợi ý `js-search` cắt tên hàng. Nay rộng tới 320px, trên điện thoại tên xuống tối đa 2 dòng.
(8) Khối "Chứng từ liên quan" của Đơn bán: 3 bảng nhỏ rộng hơn khung. Nay có lớp `bang-lien-quan` (lề ô 6px), cột ngày ẩn trên điện thoại và hiện dưới mã phiếu. Hai thẻ chỉ đứng cạnh nhau từ 1200px (`col-xl-6`); ở 992–1199px mỗi thẻ chỉ còn ~360px.
CSS ở `admin-theme.css` mục 22. Test `DienThoaiChungTuTest` (27 đỏ trước khi sửa). `ChuyenBaoGiaVaMobileTest` trước lấy khối 767.98px **cuối file**, nay neo vào quy tắc 16px của mục 18: thêm khối điện thoại mới ở cuối không còn làm nó đỏ oan. Không đổi CSDL.

Cách làm: ba trợ lý chạy song song trên worktree riêng, gom bằng cherry-pick. Dữ liệu
thử còn lại ở CSDL local: `menus` id 16–25 của DMSG (`garage_id` 2) — menu nhiều cấp để
thử menu điện thoại, xoá được.

Chỗ tự quyết đã nói với anh (đổi được): đơn mua có thêm mục "Xoá đơn mua" + "Mở phiếu
nhập"; phiếu thu / chi thêm "Tải Word"; "Mở hoá đơn" ở đơn hàng web + "Xuất XML HĐĐT"
cần quyền sửa hoá đơn; đơn hàng web vẫn cho chọn "Hoàn hàng" khi chưa trừ tồn
(controller chặn, giao diện không khoá).

## 2b. Đợt 30/11/2026 — sheet `tracking2` của file Tracking

Anh gửi lại file "Tracking-Todo-Funtion list.xlsx", bảo "xem sheet checking2 và fix" —
file không có sheet đó, là sheet **`tracking2`** (8 mục, mỗi mục kèm ảnh chụp). Làm hết 8.

| Commit | Mục | Việc | Migration |
|---|---|---|---|
| `de14e59` | 2 | Chữ "Báo giá" (chứng từ) → **"Đơn bán"** khắp quản trị + bản in "ĐƠN BÁN HÀNG". GIỮ "báo giá" khi là việc của người khác: khách web "gửi yêu cầu báo giá", NCC "chưa báo giá". Mã nội bộ + tiền tố số `BG-` giữ. Chốt: `DoiTenDonBanTest` (quét như GaraThanhCongTyTest) | 000126 (tên màn trong `modules`) |
| `e9ae39a` | 3 | **Đơn bán đã Chấp nhận → nút "Phiếu xuất kho"**, lập nhiều lần, mỗi lần lấy phần còn lại; chặn vượt đơn / hàng ngoài đơn. **Hoá đơn từ đơn đã xuất kho chỉ trừ kho phần chưa xuất**, giá vốn phần đã xuất lấy theo phiếu (báo cáo lãi gộp đọc giá vốn từ hoá đơn). Hoá đơn của đơn đã ghi sổ → khoá lập / ghi sổ / huỷ phiếu xuất của đơn. Test `XuatKhoTheoDonBanTest` | 000127 (`goods_issues.quotation_id`) |
| `1f9cfb7` | 4 | Đối tượng phiếu xuất / nhập **chọn giống thu / chi** (Khách–NCC / Nhân viên / Khác gõ tay), chụp tên vào `partner_name`. Hàm chung `o_doi_tuong_phieu_kho()` / `doc_doi_tuong_phieu_kho()` | 000129 (`dt_loai`, `user_id`) |
| `8797704` | 1 | Thanh trượt ngang **ghim ở đầu bảng**, đi theo khi cuộn (mọi `.table-responsive`, `admin.js`) | — |
| `1267ad1` | 5 | Người dùng + Nhóm: bảng không nằm trong khung trượt nên **cả trang** trượt ngang, nút "×" rơi đè bảng → sửa; **bỏ cột Công ty** (Tân Phát xem lẫn nhiều công ty thì tên công ty là dòng nhỏ dưới tên) | — |
| `e46f863` | 7 | Dự án / Tệp tải về: khung "Màn này để làm gì?" + link trang khách. Tên trên menu trái CHƯA đổi (nằm trong `modules`, cần migration) | — |
| `25ae670` | 6 | **Báo cáo nhập xuất tồn** (nhóm Kho, dưới Tồn kho): đầu kỳ / nhập / xuất / cuối kỳ theo thẻ kho, 3 thẻ tổng, Số lượng / Giá trị; "Tất cả kho" thì chuyển kho nội bộ không thổi phồng nhập / xuất | 000128 (module + quyền xem) |
| `0190464` | 8 | **Công tắc "Cho dùng chung dữ liệu từ tổng"** ở Sửa công ty: TẮT thì công ty không thấy hàng hoá / danh mục của tổng (cả nguồn "Kho tổng" khi lập đơn bán, website). Chứng từ cũ vẫn mở / in đúng. Kế toán + danh mục xe KHÔNG theo công tắc (lý do trong commit) | 000125 (`garages.dung_chung_tong`) |

Mục 6 / 8 / 1+5+7 do trợ lý làm song song trên nhánh riêng rồi gộp; mục 2 / 3 / 4 làm tại
phiên chính.

## 2a. Đợt 25/11/2026 — file "Tracking-Todo-Funtion list.xlsx" của khách

Khách ghi vào cột G ("Sửa lại") sheet Tracking; hai ô chữ đỏ là việc mới. Anh nhắn
thêm hai lỗi: chat không chạy, Sửa gara mất tài khoản chủ gara.

| Commit | Việc | Migration |
|---|---|---|
| `fc48a3d` | **Chat không chạy**: hội thoại ghi `insert()` thô, không gắn gara → admin không thấy, tin thứ hai lỗi trùng `session_key` | 000114 gán hội thoại mồ côi |
| `0735712` | Sửa gara: xem / sửa / đặt lại mật khẩu tài khoản chủ gara; bỏ nhãn "gara tổng" mồ côi | — |
| `3ce6c9a` | Phiếu xuất thêm loại Xuất bảo hành, Xuất dùng nội bộ; sửa loại `'ban'` của đặt hàng nội bộ | 000115 |
| `ecd7204` | Tên viết tắt về màn Cấu hình; Lĩnh vực = "Sửa chữa, bảo dưỡng gara" / "Khác" (giá trị lưu giữ `gara`/`phu_tung`) | — |
| `6ff526d` `99d4494` | Bản in báo giá / hoá đơn hết thừa dòng (cột Tên ~65mm, CK + thuế 0% chỉ in khi có) | — |
| `dd887cb` | Chân trang tự soạn THAY khối mặc định; menu chân trang hết lặp link | — |
| `505193c` | Chủ gara tự thêm / đổi tên / xoá nhóm quyền; chặn trùng tên nhóm trong gara | 000116 |
| `722d309` | Ô "Lắp cho đời xe" gập theo hãng | — |
| `c373549` | Ô Mô tả hàng hoá / dịch vụ có bộ soạn thảo; trang khách in qua `mo_ta_hang_hoa()` | — |
| `31e913b` | Báo cáo Hàng bán chạy (trong Báo cáo bán hàng) | — |
| `b6c4cb8` | 🔴 8 màn phiếu kho trên điện thoại giống đơn mua (`dong-hang-kho.js`) | — |
| `55dd7e6` `6e73cbc` | 🔴 **VAT nhập / VAT xuất theo hàng hoá**, VAT từng dòng đơn mua / báo giá / hoá đơn, in tách theo mức, HĐĐT `TSuat` từng dòng | 000117 |
| `c94c54e` | Trang **Hồ sơ của tôi** (tên, ảnh, SĐT, địa chỉ + đổi mật khẩu) | 000118 |
| `19a320e` | **Sổ quỹ** tiền mặt + tiền gửi ngân hàng (tab trong Báo cáo kế toán; 5 loại phiếu BC/BN qua 1121) | 000119 |
| (video) | Video YouTube cho hàng hoá: form, Excel nhập / xuất, tab Video trang khách | 000120 |
| (đổi chữ) | Chữ "gara" (đơn vị) → "công ty" khắp giao diện, 228 chỗ; nghĩa ngành nghề ("thiết bị gara ô tô", "bảo dưỡng gara") + mã nội bộ giữ nguyên. Chốt: `tests/GaraThanhCongTyTest.php` | 000121 (tên 2 màn trong `modules`) |

Câu khách hỏi đã trả lời qua anh: MySQL 8; Model xe ở kho tổng (Danh mục xe);
Quận/Huyện không còn (Tỉnh → Phường/Xã sau 2025); doanh thu theo NV / KH đã có ở
Báo cáo bán hàng (nhóm Bán hàng bị menu gọn của Tân Phát ẩn); trạng thái báo giá
đã có, không làm hợp đồng.

**Chưa làm từ file này:** thông số kỹ thuật chưa có trong file Excel nhập / xuất (có
trên form); hai ghi chú chờ khách — xem mục 5.

## 2. Đã làm gần đây (11 → 20/11/2026)

| Commit | Việc |
|---|---|
| `33e05e5` `11e7bb3` | Đổi mật khẩu cho tài khoản quản trị; tuyến chỉ-có-POST của admin đi qua AuthMiddleware / RoleMiddleware |
| `7b834bb` `6ee4d5b` `e989e48` | Bảng tính giá (giá vốn + giá bán theo loại khách), đặt lịch tự cập nhật giá, chuyển sang nhóm Kế toán |
| `1841807` `e75cdf0` | Rà soát 12/11: bài viết, cấu hình website, đơn đặt hàng từ web, lối tắt tự đặt |
| `4554740` `1961b0e` | Bảng mobile trở lại dạng trượt; nút −/+ số lượng trên điện thoại; chọn trùng mặt hàng (đơn mua, báo giá, hoá đơn bán) thì cộng số lượng |
| `062c371` (000112) | Khai `eteksofts.vn` + `<mã>.etek.eteksofts.vn` (chỉ thêm, không đổi tên chính) |
| `fad9d23` | Màn Tên miền nhắc cấp lại chứng chỉ SSL |
| `d5391a6` | Ô chọn nhóm ghi tên gara; chặn gán nhóm của gara khác |
| `ac115af` | **Mã QR chuyển khoản VietQR** trên hoá đơn bán; mỗi gara tự chọn ngân hàng ở Cấu hình (`core/VietQr.php`, vẽ phía trình duyệt bằng qrcode-generator) |
| `2a6e42c` | Trang "Đặt hàng thành công" hiện tài khoản của gara đang bán, không phải Tân Phát |
| `42cedbe` | Hoá đơn không có QR thì hiện dòng nhắc vàng (chỉ trên màn hình) chỉ cách khai ở Cấu hình |
| `b992996` (000113) | Danh sách hoá đơn có QR nhỏ + nút **Gửi**; link thanh toán công khai cho khách (`/thanh-toan/<token 32 ký tự>`, không cần đăng nhập; test `LinkThanhToanTest.php`) |
| `f24994c` | Mở gara mới thì nhận tên miền trên **mọi** đuôi gara tổng đang chạy (`MoGaraModel::cacDuoiPhu()`) |
| `1a927a0` | Viết lại Bước 6 của `deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` |

## 3. Máy chủ thật — đo từ ngoài ngày 25/11/2026

- `eteksofts.vn` và `etek.rikkeiedu.org` đều trỏ `103.74.101.148`.
- **25/11/2026 chiều anh đã đẩy đợt này** (ảnh cmd): `migrate.php` chạy 9 migration
  `000113` → `000121` (batch 96 trên máy chủ) — tức là `000113` (link thanh toán) TRƯỚC
  ĐÓ CHƯA CHẠY dù code `b992996` đã lên, nút Gửi ở danh sách hoá đơn khi ấy lỗi.
  `git pull` báo "Already up to date" (code đã kéo từ trước khi chạy migration).
  Đo từ ngoài sau đó: `public/assets/js/dong-hang-kho.js` trả 200, trang lỗi tên miền
  ghi "Không tìm thấy công ty", menu chân trang hết lặp link → code mới nhất đã chạy.
- Chứng chỉ SSL: Let's Encrypt `CN=eteksofts.vn`, hạn **11/02/2027**, đúng 5 tên:
  `eteksofts.vn`, `www.eteksofts.vn`, `tp01` / `dmsg` / `dmdn` `.etek.eteksofts.vn`.
- DNS `*.eteksofts.vn` **ĐÃ CÓ** (đo chiều 25/11): `tp01` / `ml` `.eteksofts.vn` → `103.74.101.148`.
  Cả cổng 80 lẫn 443 đã vào tới ứng dụng ("Không tìm thấy gara" — đúng, chưa khai).
  Host lạ bất kỳ cũng vào ứng dụng (vhost mặc định), nên không đo được `ServerAlias`.
  Chứng chỉ vẫn 5 tên cũ → `https://tp01.eteksofts.vn` lỗi chứng chỉ.
- Anh mở thêm gara **lotus** (`lotus.etek.rikkeiedu.org`, ảnh chụp 25/11).
- Gara trên máy chủ đã biết (theo chứng chỉ và lần đo 20/11): TP01 Tân Phát (gara
  tổng), DMSG và DMDN (hai gara mẫu), **ML MinhLong** (anh mở 20/11, hiện chỉ có
  `ml.etek.rikkeiedu.org` — `http://ml.etek.rikkeiedu.org/` ra đúng trang MinhLong). Có
  thể còn gara khác — xem màn Quản lý công ty trên máy chủ.

## 4. Việc đang dở — phần của anh trên máy chủ

1. **Đổi tên chính của mọi gara sang `<mã>.eteksofts.vn`** (anh chốt 13/11, nhắc lại
   20/11). Không cần sửa code. Làm đúng thứ tự trong
   `deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` **Bước 6**:
   1. DNS Mắt Bão: thêm bản ghi Host `*`, loại `A`, giá trị `103.74.101.148`.
      **XONG** (đo 25/11 chiều).
   2. Thêm `*.eteksofts.vn` vào `ServerAlias` cả khối 80 lẫn 443, `httpd.exe -t`,
      restart Apache. Đường đã thông (xem mục 3) — nếu chưa thêm thì vẫn nên thêm.
   3. **Đang ở bước này:** chứng chỉ cho `<mã>.eteksofts.vn`. Nên làm **6.6** (wildcard
      `*.eteksofts.vn` qua acme-dns — làm một lần, công ty mở sau tự có ổ khoá) thay
      cho 6.3 (kê từng tên, mỗi lần mở công ty lại chạy). `wacs --list` chỉ được còn
      một lịch gia hạn.
   4. ~~Màn Tên miền: khai `<mã>.eteksofts.vn` làm chính~~ → **migration `000122` tự làm**
      cho mọi công ty (anh hỏi 25/11: "sao không làm mặc định ... mã.eteksofts.vn luôn").
      Máy chủ: **ĐÃ chạy 000122** (đo 25/11 tối: `http://test.eteksofts.vn` ra trang
      TEST, `dmsg.eteksofts.vn` ra DMSG, tên chưa khai ra "Không tìm thấy công ty").
   5. Mở thử `https://<mã>.eteksofts.vn`.

   Khi anh gửi ảnh / báo xong một bước: đo lại từ ngoài (`nslookup <tên> 8.8.8.8`,
   `curl`, `openssl s_client -connect eteksofts.vn:443 -servername <tên>`) trước khi
   bảo anh làm bước sau.
2. **Đẩy đợt 26/11 + 30/11 + 10/12 + 15/12 lên máy chủ — CHƯA.** 9 migration `000123` → `000131`
   (+ `000133` của đợt 15/12, chỉ đổi tên 2 mục menu, chạy trước hay sau đều được) chạy
   TRƯỚC (đều chạy được khi code cũ còn chạy), rồi mới `git pull`. Thiếu `000125`,
   `000127`, `000129` hay `000130` mà đã đẩy code thì có màn lỗi thiếu cột. Từ đợt 10/12
   lệnh `git checkout` lấy thêm `core/Migrator.php core/Migration.php migrate.php` (để
   `migrate.php` biết bỏ qua `000132`) — lệnh đủ ở `deploy/TEN-MIEN-ETEK-AI-VN.md` Bước 3.
   Khách đã phàn nàn menu web `dmsg` trên điện thoại ("lỗi tùm lum, logo to ra, menu thò
   thụt"). Bản sửa nằm trong đợt 10/12 (`95d6750`). Đo từ ngoài thì máy chủ vẫn chạy
   `theme.css` bản 09/11 và `menu.js` bản 27/07, nên đẩy đợt này lên là hết lỗi.
   ~~Đẩy đợt 25/11 lên máy chủ~~ **XONG 25/11** (mục 3). Ghi lại cách làm: 8 migration `000114` → `000121` (đều chỉ thêm cột /
   thêm dòng / điền dữ liệu, chạy được khi code cũ còn chạy). Lệnh đúng thứ tự ở
   `deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` Bước 2 (`git checkout origin/ban-giao-khach --
   database/migrations` → `migrate.php` → `git pull --ff-only`).
3. Mỗi gara tự chọn **ngân hàng** + số tài khoản ở Cấu hình thì hoá đơn mới có QR.
3. Gara chưa khai cấu hình website riêng thì trang khách vẫn mang tên, hotline, địa
   chỉ, email của Tân Phát — gara tự điền ở Cấu hình (không phải lỗi code; muốn đổi
   cách lấy mặc định thì hỏi anh trước).
4. `.env` máy chủ: `APP_URL=` (để trống) và `APP_DEBUG=false`. Ghi chép cũ nói máy
   chủ còn `APP_DEBUG=true` — **chưa xác nhận** đã sửa.
5. win-acme tự gia hạn chứng chỉ nhưng Apache chỉ đọc chứng chỉ mới **sau khi
   restart** — nhắc anh trước 11/02/2027, hoặc gắn lệnh restart vào win-acme.
6. Mỗi lần mở công ty mới: chạy lại lệnh win-acme thêm tên đó (chứng chỉ kê từng
   tên). Anh hỏi 25/11 "có cách nào khi họ điền domain tự chạy ssl": **có** — chứng chỉ
   wildcard `*.eteksofts.vn` qua **acme-dns** (một bản ghi CNAME ở Mắt Bão, không phải
   chuyển DNS), hướng dẫn `deploy/CHUYEN-TEN-MIEN-ETEKSOFTS.md` **6.6** (thay 6.3).
   Chưa làm trên máy chủ lúc viết. Tên miền RIÊNG của công ty (không phải
   `.eteksofts.vn`) cần Caddy đứng trước Apache — chưa làm, chờ có công ty cần.
7. **Tên miền `etek.ai.vn` (anh nhắn 10/12/2026: "dùng etek.ai.vn thay cái cũ cho dễ
   gõ")** — Tân Phát ở `etek.ai.vn`, công ty ở `<mã>.etek.ai.vn`, tên cũ vẫn chạy song
   song. Làm đúng 6 bước trong **`deploy/TEN-MIEN-ETEK-AI-VN.md`**: DNS `*` ở Mắt Bão →
   `ServerAlias` khối 80 → `migrate.php` (`000131` chỉ thêm tên; máy chủ có thể còn thiếu
   cả `000123` → `000130`) rồi `git pull` → chứng chỉ wildcard `etek.ai.vn` +
   `*.etek.ai.vn` (acme-dns, CNAME `_acme-challenge.etek.ai.vn`) + khối 443 riêng → đo ổ
   khoá → **`migrate.php chay 000132`** (đổi tên chính, CHẠY TAY; `migrate.php` trơn bỏ
   qua nó; gỡ bằng `migrate.php rollback 000132`). Đo 10/12: `etek.ai.vn` + `www` đúng
   IP, `*.etek.ai.vn` CHƯA có, `http://etek.ai.vn` ra 404 "Không tìm thấy công ty",
   `https://` trả chứng chỉ eteksofts.vn (vẫn 5 tên — 6.6 của eteksofts chưa làm).

## 5. Chờ khách trả lời — đừng tự đoán

- ~~File Tracking 25/11, dòng "Quản lý giá nhập": "chuyển tất cả danh sách chức năng theo
  chiều ngang"~~ → anh nói rõ 10/12: "chuyển hết icon thành hàng ngang cho đồng nhất" =
  nút thao tác trong bảng. **Đã làm** (`fe39f4b`, mục 2c).
- File Tracking 25/11, dòng "Thêm mới, sửa, xóa sản phẩm": "chưa đổi đường dẫn" — slug
  sản phẩm khi đổi tên, hay tên miền mới?
- File Tracking 25/11: "dùng AI gì, bước tiếp theo có thêm AI không" — anh trả lời khách.
- "Đo đạc thông minh" trong tài liệu khách 05/11 là gì.
- Lỗi nhóm tài khoản (chưa tái hiện được).
- "Khách đăng ký tài khoản chưa chạy" có cùng gốc với lỗi đơn web (migration 000099) không.
- **Ba mẫu Excel khách gửi 15/12/2026** (Ô tô Hồng Đức; file nằm ở máy anh, có tên + SĐT
  khách thật nên **đừng** đưa vào repo, repo đang công khai). Ba bước của một ca sửa xe bảo hiểm:
  - **Báo giá sửa chữa**: khách yêu cầu xuất **Excel** (mình đang có PDF + Word).
  - **Lệnh sửa chữa** (file tên "Mẫu lệch"): cùng số, cùng việc với báo giá nhưng không có giá, để
    giao xưởng.
  - **Quyết toán sửa chữa**: số chứng từ khác, giá sau khi bảo hiểm duyệt, thêm dòng "Giảm
    giá 10%" và "Khấu trừ" (số âm), VAT 8%.
  **Đã làm 15/12** (anh chốt "Làm cả hai"): báo giá Excel + lệnh sửa chữa (in + Excel), cùng
  lấy từ đơn bán — menu "In / Xuất file". **Quyết toán chưa làm**: còn phải hỏi khách
  "Khấu trừ" là gì (miễn thường bảo hiểm?) và số quyết toán đánh theo dãy nào.
- **Menu gọn của kho tổng** (16/10) vẫn là bản thử, anh chưa chốt. Anh bảo "về như
  cũ" thì đổi `_KHO_TONG_MENU_GON` thành `false` trong `config.php` rồi chạy lại test;
  ghi chú ở `docs/thu-nghiem-menu-gon-kho-tong.md`.

## 6. Đã chốt — đừng hỏi lại

- Đơn mua: serial theo **từng chiếc**; chưa theo dõi đã bán serial cho ai; lĩnh vực
  (gara / bán phụ tùng) mỗi gara tự chọn, mặc định `gara`; phiếu nhập từ đặt hàng kho
  tổng có tính nợ NCC. Đơn mua **có** giá (đảo lại 31/10).
- Danh mục hãng / model / năm / màu / đơn vị dùng chung mọi gara, gara được tự thêm
  (chặn trùng bằng slug). Nhóm khách là riêng từng gara.
- Màn **Đối tượng** (Bán hàng) là nơi khai khách + nhà cung cấp, giữ trên menu. Màn
  **CSKH › Khách hàng** chỉ chăm sóc, **không** có nút Thêm.
- Gara không được sửa tên / ảnh hàng của kho tổng, chỉ đổi giá.

## 7. Chỗ còn để ngỏ (chưa ai giao, đừng tự làm nếu anh không nhắc)

- Nút Messenger ở CSKH: cần thêm cột lưu địa chỉ Facebook từng khách.
- Serial: gắn vào phiếu xuất, hạn bảo hành (khi làm thì thêm cột, đừng dựng lại bảng).
- Tương thích nginx / LiteSpeed: chưa thử thật, đừng hứa với khách.
- Trang hướng dẫn nhiều gara trên Vercel (`https://tan-phat-huong-dan-gara.vercel.app`)
  còn mô tả mô hình chi nhánh cũ. Đưa lại lên Vercel: file `docs/huong-dan-nhieu-gara.html`
  thiếu `<!DOCTYPE>` / charset / viewport — bọc lại thành `index.html`, đặt **một mình**
  trong thư mục tên `tan-phat-huong-dan-gara`, rồi `vercel deploy --prod --yes` trong
  thư mục đó. **Không** chạy `vercel` ở gốc repo.
- Nhánh `vps-ubuntu-nhap` (`7cab265`, nháp chuyển sang VPS Ubuntu) **chỉ có trên máy local**,
  chưa đẩy lên GitHub. Đang tạm gác, chờ anh nói VPS kia dùng làm gì.

## 8. Ghi nhớ của phiên trước

Phiên trước lưu ghi nhớ ở `C:\Users\admin\.claude\projects\C--xampp-htdocs-tan-phat\memory\`
(chỉ có trên máy này). Nội dung quan trọng đã chép vào `CLAUDE.md` và file này.
Vài ghi nhớ ở đó đã cũ so với code: "Kế toán mới là chỗ đứng" (Phiếu thu / Phiếu chi
đã dựng thật từ `35d6c4d`, 14/10), và IP máy chủ `103.180.138.189` (nay là
`103.74.101.148`). Code và file này đúng hơn.

Trợ lý khác (Codex, Cursor…) đọc `AGENTS.md` ở gốc repo. File đó trỏ về CLAUDE.md và file
này, và ghi những thứ không có trong repo (`.env`, CSDL, Apache cổng 88).
