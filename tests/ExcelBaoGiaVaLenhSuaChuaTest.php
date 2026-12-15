<?php
/**
 * BÁO GIÁ ra file EXCEL + LỆNH SỬA CHỮA (15/12/2026).
 *
 * Khách (Ô tô Hồng Đức) gửi 3 mẫu Excel của một ca sửa xe bảo hiểm: Báo giá
 * sửa chữa, Lệnh sửa chữa, Quyết toán. Anh nói: "yêu cầu báo giá là phải file
 * excel, hiện mình là file word" — hãng bảo hiểm nhận báo giá bằng Excel để
 * duyệt / sửa số. Anh chốt làm hai việc:
 *   1. Đơn bán → "Tải Excel" theo bố cục mẫu Báo giá sửa chữa: logo + thông
 *      tin công ty, Kính gửi (hãng bảo hiểm), xe, khách, bảng STT / Tên / ĐVT /
 *      SL / Đơn giá / Tiền CK / Thành tiền chia PHẦN PHỤ TÙNG / PHẦN DỊCH VỤ,
 *      tổng bằng CÔNG THỨC (bảo hiểm sửa đơn giá là tổng tự tính lại), bằng
 *      chữ, ký hai bên.
 *   2. Lệnh sửa chữa: cùng số + cùng việc với báo giá nhưng KHÔNG CÓ GIÁ —
 *      phiếu giao xưởng. Có cả bản in (In / Lưu PDF) lẫn Excel.
 *
 * File .xlsx dựng bằng PHP thuần (App\core\Xlsx): dự án không có gói composer
 * nào, và không chắc máy chủ bật ext-zip.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/helpers/functions.php';

$goc = __DIR__ . '/../';
echo 'PHP ' . PHP_VERSION . "\n";

/* Mở nội dung .xlsx (chuỗi byte) — trả [ZipArchive, đường dẫn tạm] hoặc null */
$moZip = function($bytes){
    if (!class_exists('ZipArchive')) return null;
    $tmp = tempnam(sys_get_temp_dir(), 'zzxl');
    file_put_contents($tmp, $bytes);
    $z = new ZipArchive();
    if ($z->open($tmp) !== true){ @unlink($tmp); return null; }
    return [$z, $tmp];
};
/* Toàn bộ chữ + số trong sheet đầu, đọc bằng bộ đọc import có sẵn của dự án */
$docO = function($bytes){
    $tmp = tempnam(sys_get_temp_dir(), 'zzxl') . '.xlsx';
    file_put_contents($tmp, $bytes);
    $rows = \App\core\SpreadsheetReader::read($tmp, 'xlsx');
    @unlink($tmp);
    $o = [];
    foreach ($rows as $r) foreach ($r as $v) if ($v !== '' && $v !== null) $o[] = (string) $v;
    return $o;
};
$coChu = function(array $o, $chu){
    foreach ($o as $v) if (mb_strpos($v, $chu) !== false) return true;
    return false;
};

// ===========================================================================
section('App\core\Xlsx — dung file .xlsx khong can thu vien');

ok(class_exists('\App\core\Xlsx'), 'Co lop App\core\Xlsx');
if (!class_exists('\App\core\Xlsx')){ exit(summary()); }

$x = new \App\core\Xlsx('Thử [1]/2?*:\\ & "x" — tên rất dài quá ba mươi mốt ký tự');
$x->cot(['A' => 6, 'B' => 30, 'C' => 12]);
$x->o('A1', 'Gò nắn hàn <&> "x"', ['dam' => true, 'co' => 14]);
$x->o('B2', 700000, ['so' => '#,##0', 'vien' => true]);
$x->o('C2', 2);
$x->congThuc('B3', 'B2*C2', 1400000, ['so' => '#,##0']);
$x->gop('A5:C5', ['vien' => true]);
$x->o('A5', 'Ô gộp');
$x->caoDong(5, 30);
$x->anh($goc . 'public/assets/storefront/images/logo.png', 'A7', 60);
$x->trang(['vuaNgang' => true]);
$bytes = $x->taoFile();

ok(substr($bytes, 0, 4) === "PK\x03\x04", 'Ra file zip (.xlsx)');
$mo = $moZip($bytes);
ok($mo !== null, 'ZipArchive mo duoc file');
if ($mo){
    [$z, $tmp] = $mo;
    foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels',
              'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $p){
        ok($z->locateName($p) !== false, "Co phan $p");
    }
    $hong = [];
    for ($i = 0; $i < $z->numFiles; $i++){
        $ten = $z->getNameIndex($i);
        if (substr($ten, -4) !== '.xml' && substr($ten, -5) !== '.rels') continue;
        libxml_use_internal_errors(true);
        if (simplexml_load_string($z->getFromIndex($i)) === false) $hong[] = $ten;
    }
    ok(empty($hong), 'Moi phan XML deu hop le', implode(', ', $hong));
    $sheet = (string) $z->getFromName('xl/worksheets/sheet1.xml');
    ok(preg_match('~<c r="B3"[^>]*><f>B2\*C2</f><v>1400000</v></c>~', $sheet) === 1, 'Cong thuc co kem gia tri tinh san (<f> + <v>)');
    ok(strpos($sheet, '<mergeCell ref="A5:C5"/>') !== false, 'Gop o A5:C5');
    ok(preg_match('~<row r="5"[^>]*ht="30"~', $sheet) === 1, 'Chieu cao dong 5');
    ok(strpos($sheet, 'paperSize="9"') !== false, 'Kho A4 (paperSize 9)');
    ok(strpos($sheet, 'fitToWidth="1"') !== false && strpos($sheet, 'fitToPage="1"') !== false, 'In vua mot trang ngang');
    ok($z->locateName('xl/media/image1.png') !== false, 'Logo nam trong file (xl/media/image1.png)');
    ok($z->locateName('xl/drawings/drawing1.xml') !== false && strpos($sheet, '<drawing r:id=') !== false, 'Sheet tro toi drawing chua logo');
    $wb = (string) $z->getFromName('xl/workbook.xml');
    ok(strpos($wb, 'fullCalcOnLoad="1"') !== false, 'Excel tinh lai cong thuc khi mo');
    /* Excel cấm [ ] / ? * : \ trong tên sheet, tối đa 31 ký tự — sai là Excel đòi "sửa chữa file" */
    ok(preg_match('~<sheet name="([^"]*)"~u', $wb, $mTen) === 1, 'Co ten sheet');
    $tenSheet = isset($mTen[1]) ? html_entity_decode($mTen[1], ENT_QUOTES | ENT_XML1, 'UTF-8') : '';
    ok($tenSheet !== '' && strpbrk($tenSheet, '[]/?*:\\') === false, 'Ten sheet bo ky tu cam', $tenSheet);
    ok(mb_strlen($tenSheet) <= 31, 'Ten sheet toi da 31 ky tu', (string) mb_strlen($tenSheet));
    ok(mb_strpos($tenSheet, '& "x"') !== false, 'Ten sheet giu & va " (escape dung trong XML)', $tenSheet);
    $st = $z->statName('xl/worksheets/sheet1.xml');
    ok(!empty($st) && (int) $st['comp_method'] === 8, 'Nen deflate (file nho)');
    $z->close(); @unlink($tmp);
}
$o = $docO($bytes);
ok(in_array('Gò nắn hàn <&> "x"', $o, true), 'Chu tieng Viet + ky tu dac biet doc lai dung', implode(' | ', array_slice($o, 0, 5)));
ok(in_array('700000', $o, true), 'So doc lai dung');

// ===========================================================================
section('Bao gia sua chua — Excel (du lieu mau)');

ok(class_exists('\App\core\ExcelSuaChua'), 'Co lop App\core\ExcelSuaChua');
if (!class_exists('\App\core\ExcelSuaChua')){ exit(summary()); }

$settings = ['site_name' => 'CÔNG TY CỔ PHẦN Ô TÔ ZZ', 'address' => 'Số 1 Đường ZZ, Hải Phòng',
             'hotline' => '0225 000 000', 'tax_code' => '0201 000 000',
             'bank_account' => '9990001112223', 'bank_name' => 'Ngân hàng ZZ - CN Thử'];
$khach = ['name' => 'Nguyễn Văn ZZ', 'phone' => '0904 000 000'];
$dong = [
    ['part_code' => 'PT-1', 'part_name' => 'Má phanh trước', 'item_type' => 'part', 'unit_name' => 'Bộ',
     'quantity' => 2, 'unit_price' => 450000, 'discount_percent' => 10, 'amount' => 810000, 'note' => '',
     'vat_rate' => 8, 'tax_amount' => 64800],
    ['part_code' => 'DV-1', 'part_name' => 'Gò nắn hàn phục hồi ba đờ xốc trước', 'item_type' => 'service', 'unit_name' => 'Lần',
     'quantity' => 1, 'unit_price' => 700000, 'discount_percent' => 0, 'amount' => 700000, 'note' => '',
     'vat_rate' => 8, 'tax_amount' => 56000],
];
$ct = ['so' => 'ZZBG-000001', 'ngay' => '2026-12-07', 'hieuLuc' => '2026-12-22', 'bienSo' => '99Z-999.99',
       'loaiXe' => 'KIA Cerato', 'soKm' => 45000, 'ghiChu' => 'Thay theo đề nghị của bảo hiểm',
       'subtotal' => 1510000, 'vatRate' => 8, 'tax' => 120800, 'total' => 1630800,
       'baoHiem' => 0, 'baoHiemTen' => 'BẢO HIỂM PJICO HẢI PHÒNG'];

$bg = \App\core\ExcelSuaChua::baoGia($ct, $khach, $dong, $settings);
ok(substr($bg, 0, 4) === "PK\x03\x04", 'Bao gia ra file .xlsx');
$o = $docO($bg);
foreach (['BÁO GIÁ SỬA CHỮA', 'CÔNG TY CỔ PHẦN Ô TÔ ZZ', 'Số 1 Đường ZZ, Hải Phòng', '0201 000 000',
          'ZZBG-000001', '07/12/2026', 'Kính gửi:', 'BẢO HIỂM PJICO HẢI PHÒNG', '99Z-999.99', 'KIA Cerato',
          'Nguyễn Văn ZZ', '0904 000 000', 'Nội dung công việc', 'STT', 'Tên hàng hóa / Dịch vụ', 'ĐVT', 'SL',
          'Đơn giá', 'Tiền CK', 'Thành tiền', 'PHẦN PHỤ TÙNG', 'PHẦN DỊCH VỤ', 'Má phanh trước',
          'Gò nắn hàn phục hồi ba đờ xốc trước', 'Tổng cộng', 'Thuế GTGT (8%)', 'Tổng thanh toán',
          'Một triệu sáu trăm ba mươi nghìn tám trăm đồng', 'Thay theo đề nghị của bảo hiểm',
          'có hiệu lực đến hết ngày 22/12/2026', 'ĐẠI DIỆN KHÁCH HÀNG', 'ĐẠI DIỆN CÔNG TY'] as $chu){
    ok($coChu($o, $chu), "Bao gia co: $chu");
}
ok(!$coChu($o, 'Số TK'), 'Bao gia KHONG in so tai khoan (giong ban in: bao gia chua phai chung tu doi tien)');
ok(in_array('90000', $o, true), 'Tien CK = 2 x 450.000 x 10% = 90.000');

$mo = $moZip($bg);
if ($mo){
    [$z, $tmp] = $mo;
    $sheet = (string) $z->getFromName('xl/worksheets/sheet1.xml');
    ok(preg_match('~<f>E(\d+)\*F\1-G\1</f><v>810000</v>~', $sheet) === 1, 'Thanh tien = SL x Don gia - Tien CK (cong thuc, gia tri 810.000)');
    ok(preg_match('~<f>SUM\(H\d+:H\d+\)</f><v>1510000</v>~', $sheet) === 1, 'Tong cong = SUM(Thanh tien), gia tri 1.510.000');
    ok(preg_match('~<f>ROUND\(H\d+\*8/100,0\)</f><v>120800</v>~', $sheet) === 1, 'Thue GTGT 8% = cong thuc tu tong cong');
    ok(preg_match('~<f>H\d+\+H\d+</f><v>1630800</v>~', $sheet) === 1, 'Tong thanh toan = tong cong + thue');
    /* $settings không có 'logo' và không cờ khong_logo_mac_dinh -> logo mặc định (như bản in) */
    ok($z->locateName('xl/media/image1.png') !== false, 'Co logo o dau trang');
    ok(strpos((string) $z->getFromName('xl/workbook.xml'), 'name="Báo giá"') !== false, 'Ten sheet "Báo giá"');
    $z->close(); @unlink($tmp);
}

/* Bảo hiểm trả một phần: thêm hai dòng, "bằng chữ" đọc số KHÁCH trả (như bản in) */
$ctBh = $ct; $ctBh['baoHiem'] = 1000000;
$o = $docO(\App\core\ExcelSuaChua::baoGia($ctBh, $khach, $dong, $settings));
ok($coChu($o, 'Bảo hiểm trả (BẢO HIỂM PJICO HẢI PHÒNG)') && $coChu($o, 'Khách hàng phải trả'), 'Co bao hiem: them dong Bao hiem tra + Khach hang phai tra');
ok($coChu($o, 'Sáu trăm ba mươi nghìn tám trăm đồng'), 'Bang chu doc so khach tra (630.800)');

/* Không qua bảo hiểm: Kính gửi = khách */
$ctKhach = $ct; $ctKhach['baoHiemTen'] = null;
$o = $docO(\App\core\ExcelSuaChua::baoGia($ctKhach, $khach, $dong, $settings));
ok(in_array('Nguyễn Văn ZZ', $o, true) && !$coChu($o, 'PJICO'), 'Khong co bao hiem: Kinh gui = ten khach');

/* Nhiều mức thuế: mỗi mức một dòng */
$dong2 = $dong; $dong2[1]['vat_rate'] = 10; $dong2[1]['tax_amount'] = 70000;
$ct2 = $ct; $ct2['tax'] = 134800; $ct2['total'] = 1644800;
$o = $docO(\App\core\ExcelSuaChua::baoGia($ct2, $khach, $dong2, $settings));
ok($coChu($o, 'Thuế GTGT 8%') && $coChu($o, 'Thuế GTGT 10%'), 'Nhieu muc thue: moi muc mot dong');

/* Chỉ có dịch vụ: không in nhóm PHẦN PHỤ TÙNG rỗng */
$o = $docO(\App\core\ExcelSuaChua::baoGia($ct, $khach, [$dong[1]], $settings));
ok($coChu($o, 'PHẦN DỊCH VỤ') && !$coChu($o, 'PHẦN PHỤ TÙNG'), 'Nhom rong khong in');

// ===========================================================================
section('Lenh sua chua — Excel + ban in, KHONG co gia');

$lenh = \App\core\ExcelSuaChua::lenh($ct, $khach, $dong, $settings);
ok(substr($lenh, 0, 4) === "PK\x03\x04", 'Lenh sua chua ra file .xlsx');
$o = $docO($lenh);
foreach (['LỆNH SỬA CHỮA', 'CÔNG TY CỔ PHẦN Ô TÔ ZZ', 'ZZBG-000001', '1. Thông tin xe', '2. Khách hàng',
          '3. Nội dung công việc', '99Z-999.99', 'KIA Cerato', 'Nguyễn Văn ZZ', '0904 000 000',
          'Má phanh trước', 'Gò nắn hàn phục hồi ba đờ xốc trước', 'ĐVT', 'SL', 'Số TK: 9990001112223'] as $chu){
    ok($coChu($o, $chu), "Lenh co: $chu");
}
$conGia = [];
foreach (['Đơn giá', 'Thành tiền', 'Tổng', '450000', '700000', '810000', '1630800', 'Bằng chữ'] as $chu){
    if ($coChu($o, $chu)) $conGia[] = $chu;
}
ok(empty($conGia), 'Lenh sua chua KHONG co gia / tong tien', implode(', ', $conGia));

ok(function_exists('in_lenh_sua_chua'), 'Co ham in_lenh_sua_chua()');
if (function_exists('in_lenh_sua_chua')){
    ob_start();
    in_lenh_sua_chua($ct, $khach, $dong, $settings, 'http://zz/excel');
    $html = ob_get_clean();
    foreach (['LỆNH SỬA CHỮA', 'ZZBG-000001', '99Z-999.99', 'KIA Cerato', 'Nguyễn Văn ZZ',
              'Má phanh trước', 'Gò nắn hàn phục hồi ba đờ xốc trước', 'Tải file Excel'] as $chu){
        ok(mb_strpos(html_entity_decode($html, ENT_QUOTES, 'UTF-8'), $chu) !== false, "Ban in lenh co: $chu");
    }
    $conGia = [];
    foreach (['Đơn giá', 'Thành tiền', '450.000', '700.000', '810.000', '1.630.800'] as $chu){
        if (mb_strpos($html, $chu) !== false) $conGia[] = $chu;
    }
    ok(empty($conGia), 'Ban in lenh KHONG co gia', implode(', ', $conGia));
}

// ===========================================================================
section('HTTP — menu don ban + tai file that');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$so = function($sql){ global $pdo; return $pdo->query($sql)->fetchColumn(); };
$donSach = function() use ($pdo){
    $pdo->exec("DELETE qi FROM quotation_items qi JOIN quotations q ON q.id = qi.quotation_id WHERE q.quote_no LIKE 'ZZXL-%'");
    $pdo->exec("DELETE FROM quotations WHERE quote_no LIKE 'ZZXL-%'");
    $pdo->exec("DELETE FROM vehicles WHERE bien_so LIKE 'ZZXL%'");
};
$donSach();

$G1 = (int) $pdo->query("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'")->fetchColumn();
ok($G1 > 0, 'Co tai khoan thu admin@gara-mau.test');
if ($G1 <= 0){ exit(summary()); }
$hang = (int) $pdo->query("SELECT id FROM parts WHERE garage_id IS NULL AND item_type = 'part' ORDER BY id LIMIT 1")->fetchColumn();
$dv   = (int) $pdo->query("SELECT id FROM parts WHERE (garage_id IS NULL OR garage_id = $G1) AND item_type = 'service' ORDER BY id LIMIT 1")->fetchColumn();

$bay = date('Y-m-d H:i:s');
$pdo->prepare("INSERT INTO vehicles (bien_so, bien_so_chuan, hang_xe, model_xe, garage_id, create_at) VALUES ('ZZXL-99', 'ZZXL99', 'KIA', 'Cerato', ?, ?)")
    ->execute([$G1, $bay]);
$xe = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO quotations (quote_no, customer_name, quote_date, vat_rate, subtotal, tax_amount, total_amount, status, garage_id, bien_so, vehicle_id, create_at)
               VALUES ('ZZXL-000001', 'ZZXL Khách', ?, 8, 1200000, 96000, 1296000, 0, ?, 'ZZXL-99', ?, ?)")
    ->execute([date('Y-m-d'), $G1, $xe, $bay]);
$bgId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO quotation_items (quotation_id, part_id, quantity, unit_price, discount_percent, amount, vat_rate, tax_amount) VALUES (?, ?, 1, 500000, 0, 500000, 8, 40000), (?, ?, 1, 700000, 0, 700000, 8, 56000)")
    ->execute([$bgId, $hang, $bgId, $dv]);

$base = web_goc();
$http = function($url, $jar, $post = null){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 60]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $hd = [];
    curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($c, $dong) use (&$hd){
        $p = explode(':', $dong, 2);
        if (count($p) === 2) $hd[strtolower(trim($p[0]))] = trim($p[1]);
        return strlen($dong);
    });
    $b = curl_exec($ch);
    $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $c, 'body' => (string) $b, 'hd' => $hd];
};
$jar = tempnam(sys_get_temp_dir(), 'zzxl');
try {
    $r = $http("$base/dang-nhap", $jar);
    if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; throw new \RuntimeException('skip'); }
    /* Mật khẩu tài khoản thử lấy từ hằng MK_MAU của tool sinh dữ liệu — không chép lại. */
    preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
    preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
    $http("$base/dang-nhap", $jar, ['_token' => $tk[1] ?? '', 'email' => 'admin@gara-mau.test', 'password' => $mk[1] ?? '']);

    $r = $http("$base/admin/quotations/edit/$bgId", $jar);
    ok($r['code'] === 200, 'Mo don ban', (string) $r['code']);
    $menu = function($duong) use ($r){
        return preg_match('~<a\b[^>]*class="dropdown-item[^"]*"[^>]*href="[^"]*' . preg_quote($duong, '~') . '"~', $r['body']) === 1;
    };
    ok($menu("quotations/print/$bgId?excel=1"), 'Menu In / Xuat file: "Tải Excel (báo giá)"');
    ok($menu("quotations/print/$bgId?lenh=1&amp;in=1"), 'Menu In / Xuat file: "In lệnh sửa chữa"');
    ok($menu("quotations/print/$bgId?lenh=1&amp;excel=1"), 'Menu In / Xuat file: "Lệnh sửa chữa (Excel)"');

    $r = $http("$base/admin/quotations/print/$bgId?excel=1", $jar);
    ok($r['code'] === 200 && substr($r['body'], 0, 4) === "PK\x03\x04", 'Tai Excel bao gia: ra file .xlsx', $r['code'] . ' ' . substr($r['body'], 0, 60));
    ok(strpos($r['hd']['content-type'] ?? '', 'spreadsheetml') !== false, 'Content-Type la xlsx', $r['hd']['content-type'] ?? '');
    ok(preg_match('~attachment;\s*filename="Bao-gia-ZZXL-000001\.xlsx"~', $r['hd']['content-disposition'] ?? '') === 1,
       'Ten file Bao-gia-ZZXL-000001.xlsx', $r['hd']['content-disposition'] ?? '');
    $o = $docO($r['body']);
    ok($coChu($o, 'ZZXL-000001') && $coChu($o, 'ZZXL Khách') && $coChu($o, 'KIA Cerato') && $coChu($o, 'ZZXL-99'),
       'File that: so don, khach, loai xe (tu xe cua don), bien so');

    $r = $http("$base/admin/quotations/print/$bgId?lenh=1", $jar);
    $chu = html_entity_decode($r['body'], ENT_QUOTES, 'UTF-8');
    ok($r['code'] === 200 && mb_strpos($chu, 'LỆNH SỬA CHỮA') !== false && mb_strpos($chu, 'ZZXL-000001') !== false, 'Trang in lenh sua chua');
    ok(mb_strpos($chu, '500.000') === false && mb_strpos($chu, '700.000') === false, 'Trang in lenh khong co gia');

    $r = $http("$base/admin/quotations/print/$bgId?lenh=1&excel=1", $jar);
    ok($r['code'] === 200 && substr($r['body'], 0, 4) === "PK\x03\x04", 'Tai Excel lenh sua chua');
    ok(preg_match('~filename="Lenh-sua-chua-ZZXL-000001\.xlsx"~', $r['hd']['content-disposition'] ?? '') === 1, 'Ten file Lenh-sua-chua-ZZXL-000001.xlsx');
    ok($coChu($docO($r['body']), 'LỆNH SỬA CHỮA'), 'File lenh co tieu de LỆNH SỬA CHỮA');

    /* Bản in / Word cũ vẫn như trước */
    $r = $http("$base/admin/quotations/print/$bgId?word=1", $jar);
    ok($r['code'] === 200 && strpos($r['hd']['content-type'] ?? '', 'msword') !== false, 'Tai Word van chay');
} catch (\RuntimeException $e){
} finally {
    $donSach(); @unlink($jar);
}

exit(summary());
