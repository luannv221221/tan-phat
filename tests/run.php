<?php
/**
 * Chạy toàn bộ test.
 *
 *   C:\xampp\php\php.exe tests\run.php
 *
 * Exit code 0 = tất cả pass, 1 = có test fail (dùng được cho CI sau này).
 */

$tests = [
    'QueryBuilderTest.php'        => 'B1 — Sinh SQL + chan injection (khong can DB)',
    'DatabaseIntegrationTest.php' => 'B1/B2 — PDO that: insert/update/delete/transaction',
    'ModelsSmokeTest.php'         => 'Model that cua app khong bi vo',
    'EnvTest.php'                 => 'H4/M7/M8 — .env + Connection dung chung',
    'HashTest.php'                => 'B4 — bcrypt + nang cap md5 + token ngau nhien',
    'SecurityTest.php'            => 'H2/H3 — CSRF + session ngoai webroot',
    'HelpersTest.php'             => 'slugify() + _WEB_URL khong co gach doi',
    'MigratorTest.php'            => 'H5 — migration runner + rollback',
    'MySqlLiveTest.php'           => 'END-TO-END tren MySQL THAT (tu skip neu khong co DB)',
    'CarCatalogTest.php'          => 'NGHIEP VU — cay danh muc xe (MySQL that)',
    'PartsTest.php'               => 'NGHIEP VU — phu tung + lien ket xe (MySQL that)',
    'CarFilterTest.php'           => 'NGHIEP VU — bo loc xe o header (MySQL that)',
    'OrderStockTest.php'          => 'NGHIEP VU — don hang tru/cong kho theo trang thai',
    'RememberLoginTest.php'       => 'BAO MAT — ghi nho dang nhap admin',
    'StockGuardTest.php'          => 'NGHIEP VU — chot an toan cua kho (ton am, transaction long)',
    'ItemTypeTest.php'            => 'NGHIEP VU — phan loai phu tung / thiet bi / dich vu',
    'PhanTrangTest.php'           => 'GIAO DIEN — phan trang + o chon so dong/trang',
    'DichVuTest.php'              => 'NGHIEP VU — man hinh Dich vu + tab bao gia',
    'InAnTest.php'                => 'IN AN — bieu mau bao gia / hoa don + so tien bang chu',
    'DauTrangDinhTest.php'        => 'GIAO DIEN — dau trang dinh khi cuon (storefront)',
    'SanPhamLienQuanTest.php'     => 'STOREFRONT — goi y san pham lien quan o trang chi tiet',
    'MaHoaHtmlTest.php'           => 'DU LIEU — luu nguyen van, escape luc in (loi &#38;#38;)',
    'QuanLyModuleTest.php'        => 'PHAN QUYEN — man hinh dang ky module',
    'PhanQuyenNhomTest.php'       => 'PHAN QUYEN — quyen cua nhom Manager / Staff',
    'VideoTrangChuTest.php'       => 'STOREFRONT — khoi Video o trang chu',
    'ChepBaoGiaTest.php'          => 'BAN HANG — chep dong hang tu bao gia cu',
    'ChepHoaDonTest.php'          => 'BAN HANG — chep dong hang tu chung tu cu (hoa don ban)',
    'XeCuaKhachTest.php'          => 'CSKH — xe cua khach (bien so, so km) + tra theo bien so',
    'XeTrenChungTuTest.php'       => 'BAN HANG — bien so xe + so km tren bao gia / hoa don',
    'XeTrenBaoHanhTest.php'       => 'CSKH — bien so xe + so km tren phieu bao hanh',
    'NhieuGaraTest.php'           => 'HE THONG — nhieu gara (tang 1: khai niem gara)',
    'DanhMucGaraTest.php'         => 'HANG HOA — nhieu gara (tang 2: danh muc rieng cua gara)',
    'NguonBaoGiaTest.php'         => 'BAN HANG — nhieu gara (tang 3: chon nguon danh muc khi lap bao gia)',
    'ThemKhachHangTest.php'       => 'CSKH — them khach vang lai tai gara',
    'PartnersLocTest.php'         => 'BAN HANG — bo loc man Doi tuong (khach / NCC)',
    'NhanVienGaraTest.php'        => 'HE THONG — quan ly gara tu them nhan vien (chong tu nang quyen)',
    'PhieuBaoTriTest.php'         => 'CSKH — phieu bao tri + lich + nhac bao tri theo thang / km',
    'DiaGioiTest.php'             => 'DIA CHI — chon tinh / phuong (API ngoai + duong lui)',
    'XeVaPhieuTest.php'           => 'CSKH — 1 khach nhieu xe, 1 xe nhieu phieu tiep nhan',
    'CollationTest.php'           => 'CSDL — moi bang cung utf8mb4_unicode_ci (chong loi #1273 khi deploy)',
    'CachLyGaraTest.php'          => 'HE THONG — gara doc lap: cach ly du lieu giua cac gara',
    'ChiChonKhongGoTest.php'      => 'HE THONG — chi duoc chon tu danh muc, khong go tay',
    'ThemNhanhTest.php'           => 'HE THONG — nut + canh o chon: them nhanh mot dong danh muc',
    'MenuKeToanTest.php'          => 'KE TOAN — nhom Phieu thu / Phieu chi tren menu admin',
    'MotBanGhiHaiManTest.php'     => 'CSKH/BAN HANG — mot ban ghi `partners`, hai man khai du nhu nhau',
    'TenMienGaraTest.php'         => 'NEN TANG — nhan gara theo ten mien (buoc 1 nhieu gara)',
    'TenMienEteksoftsTest.php'    => 'TEN MIEN — chuyen sang eteksofts.vn: khai host moi, khong doi host chinh, chay lai khong trung',
    'NoiDungWebGaraTest.php'      => 'NEN TANG — noi dung website theo tung gara (buoc 3)',
    'KhachWebGaraTest.php'        => 'NEN TANG — khach web / don hang / lien he theo gara (buoc 4)',
    'DatHangNoiBoTest.php'        => 'NEN TANG — gara dat hang kho tong, sinh 2 phieu (buoc 6)',
    'MoGaraTest.php'              => 'NEN TANG — mo gara moi: dung san ten mien/kho/tai khoan (buoc 7)',
    'NhomQuyenGaraTest.php'       => 'PHAN QUYEN — moi gara mot bo nhom rieng, chu gara tu phan quyen',
    'HangHoaGaraTest.php'         => 'HANG HOA — gara khai hang va danh muc cua chinh minh',
    'TaiKhoanTatTest.php'         => 'BAO MAT — tat tai khoan thi phai khoa duoc nguoi do that',
    'TonKhoDauKyTest.php'         => 'KHO — nap ton kho dau ky tu file Excel cua khach',
    'KeToanTest.php'              => 'KE TOAN — danh muc tai khoan, loai phieu, phieu thu / chi',
    'BaoCaoVaBaoHiemTest.php'     => 'KE TOAN — nam bao cao + bao hiem tra / khach tra tren bao gia',
    'MenuGonKhoTongTest.php'      => 'THU NGHIEM — menu gon cho kho tong (_KHO_TONG_MENU_GON)',
    'NhanDienVaManHepTest.php'    => 'GIAO DIEN — logo gara tren menu + cot ten hang hoa tren mobile',
    'SoChungTuTheoGaraTest.php'   => 'NGHIEP VU — so chung tu theo gara (don web cua gara khong luu duoc)',
    'LoaiPhieuNhapTest.php'       => 'NGHIEP VU — loai phieu nhap phai co ten trong $types',
    'LinhVucBaoGiaTest.php'       => 'CAU HINH — linh vuc gara / ban phu tung doi khoi tren bao gia',
    'MuaHangSerialTest.php'       => 'NGHIEP VU — don mua + serial tung chiec + tra cuu bao hanh',
    'KhoTongKhongCoDanhMucTest.php'=> 'HANG HOA — kho tong khong co Danh muc cua gara (an menu + nguon hang)',
    'NccKhongKhaiXeTest.php'      => 'NGHIEP VU — nha cung cap thuan khong khai xe (man Doi tuong)',
    'DonMuaCoGiaTest.php'         => 'MUA HANG — don mua co don gia / thanh tien / tong cong',
    'WebsiteGara0511Test.php'     => 'WEBSITE GARA — tai lieu 05/11: loc HTML, menu chon dich, serial theo don',
    'ChuyenBaoGiaVaMobileTest.php'=> 'BAN HANG — bao gia -> hoa don (chan chuyen 2 lan) + o nhap tren dien thoai',
    'TaiLieu0511ConLaiTest.php'   => 'WEBSITE GARA — 4 muc cuoi 05/11: tuyen dung, chan trang, dien tich, tai ve',
    'VatMuaHangVaGiaWebTest.php'  => 'MUA HANG — VAT / chiet khau don mua + gia rieng cua gara len web',
    'TuyenPostCoChanTest.php'     => 'PHAN QUYEN — moi tuyen POST cua admin deu phai qua middleware',
    'BangTinhGiaTest.php'         => 'HANG HOA — bang tinh gia: gia von + gia ban theo tung loai khach',
    'DoiMatKhauTest.php'          => 'BAO MAT — doi mat khau tai khoan quan tri (da cac thiet bi khac ra)',
    'DatHangWebTest.php'          => 'GIAN HANG — dat hang tu web: tu choi thi phai noi ro vi sao',
    'MenuCayTest.php'             => 'WEBSITE — menu dang cay, keo tha doi thu tu, o sua ben phai',
    'CauHinhWebsiteTest.php'      => 'WEBSITE — cau hinh chung / website: moi o dung mot noi, luu man nay khong mat o man kia',
    'NguCanhWebsiteTest.php'      => 'WEBSITE — Quan ly website > San pham: chi hang hien thi tren web, them moi mac dinh hien thi',
    'LoiTatTest.php'              => 'GIAO DIEN — loi tat tren thanh tren cung: moi nguoi tu dat, chan quyen + tan cong',
    'LichBangGiaTest.php'         => 'KE TOAN — lich tu cap nhat gia (ngay/tuan/thang) dat tren man Bang tinh gia',
    'VietQrTest.php'              => 'HOA DON — ma QR chuyen khoan VietQR: dung chuan + CRC, tai khoan rieng tung gara',
    'DatHangChuyenKhoanGaraTest.php' => 'GIAN HANG — trang Dat hang thanh cong hien tai khoan CUA GARA (khong phai Tan Phat) + QR',
    'LinkThanhToanTest.php'       => 'HOA DON — nut Gui thanh toan o danh sach + link /thanh-toan/<ma> cong khai, rieng tung gara',
    'ChatTheoGaraTest.php'        => 'WEBCHAT — hoi thoai gan gara dang mo: tin thu hai gui duoc, admin thay, khach nhan tra loi',
    'SuaGaraChuGaraTest.php'      => 'NEN TANG — man Sua gara xem / sua / dat lai mat khau tai khoan chu gara',
    'LoaiPhieuXuatTest.php'       => 'KHO — loai phieu xuat: them xuat bao hanh, xuat dung noi bo; khong con ma la',
    'InKhongThuaDongTest.php'     => 'IN AN — bao gia / hoa don khong thua dong: cot Ten du rong, CK + thue 0% chi in khi co',
    'ChanTrangKhongThuaTest.php'  => 'STOREFRONT — chan trang tu soan THAY khoi mac dinh; menu chan trang khong lap link',
    'ChuGaraTaoNhomTest.php'      => 'PHAN QUYEN — chu gara tu them / doi ten / xoa nhom; khong trung ten nhom trong gara',
    'DoiXeGapTheoHangTest.php'    => 'HANG HOA — o Lap cho doi xe gap theo hang, bam hang moi hien model + nam',
    'MoTaSoanThaoTest.php'        => 'HANG HOA — o Mo ta hang hoa / dich vu co bo soan thao; luu loc HTML, trang khach in an toan',
    'HangBanChayTest.php'         => 'BAO CAO — hang ban chay trong man Bao cao ban hang: hoa don ghi so, rieng tung gara',
    'PhieuKhoMobileTest.php'      => 'KHO — 8 man phieu kho tren dien thoai giong don mua: o chon tim duoc, gop dong trung, nut xoa to, tong ngoai vung cuon',
    'VatTheoHangHoaTest.php'      => 'THUE — VAT nhap / VAT xuat theo hang hoa, VAT tung dong don mua / bao gia / hoa don',
    'HoSoNguoiDungTest.php'       => 'TAI KHOAN — Ho so cua toi: sua ten / anh / dien thoai / dia chi cua CHINH minh + doi mat khau cung trang',
    'SoQuyTest.php'               => 'KE TOAN — so quy tien mat + tien gui ngan hang: ton dau ky, ton sau phieu, rieng tung gara',
    'VideoHangHoaTest.php'        => 'HANG HOA — video YouTube cho hang hoa: form, Excel nhap / xuat, tab Video o trang khach',
    'GaraThanhCongTyTest.php'     => 'GIAO DIEN — chu "gara" (don vi) doi thanh "cong ty"; nghia nganh nghe + ma noi bo giu nguyen',
    'DoiTenDonBanTest.php'        => 'GIAO DIEN — chu "bao gia" (chung tu) doi thanh "don ban"; yeu cau bao gia cua khach web + NCC giu nguyen',
    'XuatKhoTheoDonBanTest.php'   => 'BAN HANG — don ban da chot lap nhieu phieu xuat kho, khong vuot don; hoa don khong tru kho lan 2',
    'DoiTuongPhieuKhoTest.php'    => 'KHO — doi tuong phieu xuat / nhap chon giong thu / chi (khach-NCC, nhan vien, khac go tay) + chup ten',
    'TenMienChinhMaEteksoftsTest.php' => 'TEN MIEN — moi cong ty chinh = <ma>.eteksofts.vn; cong ty mo moi tu nhan (000122)',
    'DangCoXemChiTietTest.php'    => 'GIAO DIEN — Quan ly cong ty: cot "Dang co" an sau nut "Xem chi tiet"',
    'NutLocDongBoTest.php'        => 'GIAO DIEN — nut loc o man danh sach: co chu "Loc", cung mot kieu',
    'ChatTuNhanTinTest.php'       => 'CHAT — nhan vien tu nhan tin khong F5, tra loi AJAX, dang nhap hai chieu, poll khong gia han phien',
    'GanDanhMucKeToanTest.php'    => 'KE TOAN — Tan Phat gan / bo gan tai khoan + loai phieu dung chung cho tung cong ty',
    'GiaiThichDuAnTaiVeTest.php'  => 'WEBSITE — man Du an / Tep tai ve co hop "Man nay de lam gi?" + link trang khach',
    'BaoCaoNhapXuatTonTest.php'   => 'KHO — bao cao nhap xuat ton: dau ky / nhap / xuat / cuoi ky theo the kho, rieng tung cong ty',
    'DungChungDuLieuTongTest.php' => 'HE THONG — cong tac "Cho dung chung du lieu tu tong" cua tung cong ty: tat la khong thay du lieu Tan Phat',
    'ThuTienTheoDonBanTest.php'   => 'BAN HANG — don ban: o chon trang thai + menu Thao tac, thu tien theo don (khong thu qua don), chung tu lien quan',
    'NutThaoTacMotHangTest.php'   => 'GIAO DIEN — nut thao tac cuoi dong nam tren MOT hang ngang, cung kieu o moi man danh sach (lop o-thao-tac)',
    'ThanhChonChungTuKhoTest.php' => 'GIAO DIEN — phieu nhap / xuat / dieu chuyen / kiem ke / don mua: o chon trang thai + menu Thao tac (mau EMB), khong con hang nut roi',
    'ThanhChonChungTuBanTest.php' => 'GIAO DIEN — hoa don ban / don hang web / phieu thu-chi / tiep nhan / bao hanh: o chon trang thai + menu In / Thao tac thay hang nut roi (mau EMB)',
    'LocTheoDoiTuongTest.php' => 'DANH SACH — o loc theo doi tuong (khach / nha cung cap) o 6 man chung tu: nhap kho, xuat kho, don mua, bao gia, hoa don ban, bao hanh',
    'GhiSoPhieuThuChiTest.php' => 'KE TOAN — Ghi so phieu thu / chi: nhap chua vao so quy + cong no, ghi so moi tinh, da ghi so thi khoa sua; moi phieu cu = da ghi so',
    'MenuDienThoaiTest.php'       => 'WEBSITE — menu trang khach tren dien thoai: logo khong phong to, nut dong khong troi, menu con thut vao, nam tren nut Zalo / chat',
    'MigrateChayTayTest.php'      => 'MIGRATION — migration chi chay tay: migrate.php bo qua, `chay <so>` chay rieng, `rollback <so>` go rieng',
    'TenMienEtekAiVnTest.php'     => 'TEN MIEN — etek.ai.vn: 000131 chi them, 000132 doi ten chinh + tra ve dung (ca le, SQLite)',
    'TenMienEtekAiVnThatTest.php' => 'TEN MIEN — etek.ai.vn tren CSDL that + HTTP + mo cong ty moi; tai lieu trien khai dung thu tu',
    'LoiHienTrenPhieuKhoTest.php' => 'KHO — loi ghi so (phieu rong...) hien NGAY tren phieu nhap / xuat / dieu chuyen / kiem ke, khong troi sang trang sau',
    'DienThoaiChungTuTest.php'     => 'DIEN THOAI — man chung tu: o trang thai khong phinh, o gia / vi tri du rong, tong tien ngoai vung cuon (hoa don ban, don mua), khoi chung tu lien quan vua khung',
    'ThemKhachNhanhTest.php'      => 'BAN HANG — nut + them khach nhanh canh o chon khach (don ban, hoa don, bao hanh, xe): kiem nhu man Khach hang, trung SDT thi chon lai khach cu, khong quyen thi chan',
    'TenNhomHangVaHangCongTyTest.php' => 'HANG HOA — ten man: "Nhóm hàng hoá" + "Hàng công ty kinh doanh" (menu, tieu de, thong bao, form hang); khong con chu "Danh mục" gay nham',
    'ExcelBaoGiaVaLenhSuaChuaTest.php' => 'BAN HANG — Đơn bán: Tải Excel báo giá sửa chữa (công thức tổng) + Lệnh sửa chữa không giá (in + Excel)',
    'ChanVuotTonKhoTest.php' => 'KHO — Chặn điền số lượng vượt tồn: chặn khi lưu phiếu xuất / chuyển kho, cảnh báo ở hoá đơn bán + đơn bán, hiện tồn ngay cạnh ô số lượng',
    'ThongBaoThanhCongXanhTest.php' => 'GIAO DIEN — Thông báo thành công màu xanh, tin lỗi đi đường $msgError và luôn màu đỏ',
];

$php      = PHP_BINARY;
$failed   = [];
$totalP   = 0;
$totalF   = 0;

/* Khoi test tu bo qua khi thieu dieu kien (Apache chua chay, chua co du lieu...).
   PHAI dem va bao ra: truoc day bo qua trong im lang nen chay khi Apache tat van
   ra "tat ca PASS", trong khi 7 khang dinh cua CarFilterTest da khong chay — ke ca
   "khong lo du lieu ton kho" va "bang parts VAN CON sau khi thu injection".
   Xanh-co-bo-qua phai nhin khac xanh-chay-du. */
$skipped  = [];

foreach ($tests as $file => $desc){
    $path = __DIR__ . DIRECTORY_SEPARATOR . $file;

    echo str_repeat('=', 60) . "\n";
    echo "$file — $desc\n";
    echo str_repeat('=', 60) . "\n";

    $output = [];
    $code   = 0;
    exec(escapeshellarg($php) . ' ' . escapeshellarg($path) . ' 2>&1', $output, $code);

    $text = implode("\n", $output);
    echo $text . "\n\n";

    if (preg_match('/PASS:\s*(\d+)\s+FAIL:\s*(\d+)/', $text, $m)){
        $totalP += (int)$m[1];
        $totalF += (int)$m[2];
    }

    if (preg_match_all('/\[SKIP\]\s*(.+)/', $text, $sm)){
        foreach ($sm[1] as $ly) $skipped[] = $file . ' — ' . trim($ly);
    }

    if ($code !== 0) $failed[] = $file;
}

echo str_repeat('#', 60) . "\n";
echo "TONG KET: PASS $totalP | FAIL $totalF";
if (!empty($skipped)) echo " | BO QUA " . count($skipped) . " khoi";
echo "
";

if (!empty($skipped)){
    echo "
CAC KHOI BI BO QUA (khong chay, khong tinh la pass):
";
    foreach ($skipped as $k) echo "  - $k
";
    echo "
";
}

if (empty($failed)){
    echo empty($skipped)
        ? "Tat ca test PASS.
"
        : "Khong co test nao FAIL, NHUNG co khoi bi bo qua — xem danh sach tren.
";
} else {
    echo "Test FAIL: " . implode(', ', $failed) . "\n";
}
echo str_repeat('#', 60) . "\n";

exit(empty($failed) ? 0 : 1);
