<?php
/**
 * Test MÀN CHỨNG TỪ TRÊN ĐIỆN THOẠI — rà lại 13/12/2026.
 *
 * Chạy:  C:\xampp\php\php.exe tests\DienThoaiChungTuTest.php
 *
 * Anh nhắn 13/12/2026: "check lại responsive màn mobile nhé cẩn thận cho anh".
 * Quét tự động 111 màn ở khổ 375px không màn nào tràn ngang — nhưng đi hết một
 * vòng THẬT trên khổ điện thoại (lập đơn bán → chốt → thu tiền → xuất kho) thì
 * gặp 8 chỗ hỏng mà lúc tải trang trống không lộ ra:
 *
 *   1. Ô Trạng thái phình theo dòng chữ dài nhất: đơn có phiếu thu thì các mục
 *      khoá kèm lý do ("Nháp — Đơn đã có phiếu xuất / phiếu thu"), ô rộng 349px,
 *      kéo CẢ TRANG lệch ngang 13px. Chung helper nên 11 màn chứng từ cùng dính.
 *   2. Ô Đơn giá trong bảng dòng hàng còn 50px: "170(" thay vì 170000 — Đơn bán,
 *      Đơn mua, Phiếu nhập (giá nhập); Hoá đơn bán 78px.
 *   3. Hoá đơn bán thiếu lớp bang-dong-hang: ô chọn hàng còn 62px ("— Ch").
 *   4. Hoá đơn bán + Đơn mua: tổng tiền nằm trong <tfoot>, ngoài vùng nhìn thấy —
 *      dưới bảng là mấy dòng trống trơn (lỗi Đơn bán từng gặp, đã chữa riêng ở đó).
 *   5. Phiếu nhập: ô Vị trí kho còn 44px — chỉ thấy cái mũi tên.
 *   6. Ô khai `form-group ... mb-0` xếp dọc trên điện thoại thì dính sát nhau
 *      (dòng gợi ý dưới "Biển số xe" chạm nhãn "Số km vào").
 *   7. Danh sách gợi ý hàng hoá cắt tên ("Bugi Iridium NGK (…").
 *   8. Khối "Chứng từ liên quan" của Đơn bán: bảng hàng theo đơn giấu cột "Còn",
 *      bảng lịch sử xuất / thu tràn khung — "Tổng đã thu" không thấy số.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';
$css = file_get_contents($goc . 'public/assets/css/admin-theme.css');
$css = preg_replace('~/\*.*?\*/~s', '', $css);   // bỏ chú thích: chỉ đo luật thật

/** Nội dung các khối @media (max-width: 767.98px) — nơi luật màn hẹp sống */
$manHep = '';
if (preg_match_all('~@media\s*\(max-width:\s*767\.98px\)\s*\{~', $css, $m, PREG_OFFSET_CAPTURE)){
    foreach ($m[0] as $mo){
        $i = $mo[1] + strlen($mo[0]); $sau = 1; $bd = $i;
        while ($i < strlen($css) && $sau > 0){ if ($css[$i] === '{') $sau++; elseif ($css[$i] === '}') $sau--; $i++; }
        $manHep .= substr($css, $bd, $i - $bd - 1) . "\n";
    }
}
/** Khối luật (selector + thân) có chứa đoạn $tim; trả thân luật */
$luat = function($nguon, $tim){
    $out = [];
    if (preg_match_all('~([^{}]+)\{([^{}]*)\}~', $nguon, $mm, PREG_SET_ORDER)){
        foreach ($mm as $r) if (strpos($r[1], $tim) !== false) $out[] = $r[2];
    }
    return implode(';', $out);
};
$minPx = function($than){ return preg_match('~min-width:\s*(\d+)px~', $than, $x) ? (int) $x[1] : 0; };

// ===========================================================================
section('1. O Trang thai khong phinh theo dong khoa dai');

$t = $luat($css, '.js-chon-trang-thai');
ok(preg_match('~max-width:\s*(\d+(\.\d+)?)(rem|px)~', $t, $x) === 1, 'Co max-width cho .js-chon-trang-thai (moi kho man)', $t);
$rong = isset($x[1]) ? ((float) $x[1]) * (($x[3] ?? '') === 'rem' ? 16 : 1) : 999;
ok($rong <= 220, 'max-width <= 220px de nam cung hang voi chu "Trang thai:" tren 375px', (string) $rong);

// ===========================================================================
section('2. O gia trong bang dong hang du rong tren dien thoai');

foreach (['line_price[]' => 'Don ban / Hoa don ban', 'price[]' => 'Don mua', 'line_cost[]' => 'Phieu nhap (gia nhap)'] as $ten => $man){
    $than = $luat($manHep, 'name="' . $ten . '"') . $luat($manHep, "name='" . $ten . "'");
    if ($than === '' && $ten !== 'line_cost[]') $than = $luat($manHep, 'name$="price[]"');
    ok($minPx($than) >= 110, "$man: o $ten min-width >= 110px tren man hep", $than);
}

// ===========================================================================
section('3 + 4. Hoa don ban, Don mua: cot hang du rong, tong tien ngoai vung cuon');

foreach (['sales-invoices/add', 'sales-invoices/edit'] as $v){
    $src = file_get_contents($goc . "app/views/admin/$v.php");
    ok(preg_match('~<table class="[^"]*bang-dong-hang~', $src) === 1, "$v: bang dong hang co lop bang-dong-hang");
    ok(preg_match('~class="[^"]*tong-man-hep[^"]*"[\s\S]{0,1500}js-grand-total~', $src) === 1, "$v: co khoi tong-man-hep chua tong thanh toan");
}
foreach (['purchase-orders/add', 'purchase-orders/edit'] as $v){
    $src = file_get_contents($goc . "app/views/admin/$v.php");
    ok(strpos($src, 'tong-man-hep') !== false, "$v: co khoi tong-man-hep");
    ok(strpos($src, 'tong-tien-hep') !== false, "$v: khoi man hep co o tong-tien-hep");
    ok(preg_match('~getElementById\(.tong-tien-hep.\)~', $src) === 1, "$v: JS tinh tong ghi ca vao tong-tien-hep");
}
ok(strpos($luat($manHep, '.bang-dong-mua > tfoot'), 'display: none') !== false
   || strpos($luat($manHep, '.bang-dong-mua > tfoot'), 'display:none') !== false, 'Man hep an <tfoot> cua bang Don mua');

// ===========================================================================
section('5. O Vi tri kho o phieu nhap doc duoc');

ok($minPx($luat($css, '.loc-sel')) >= 120, '.loc-sel min-width >= 120px', $luat($css, '.loc-sel'));

// ===========================================================================
section('6. O khai mb-0 xep doc tren dien thoai van co khoang cach');

$t = $luat($manHep, '.form-group.mb-0');
ok(preg_match('~margin-bottom:\s*[1-9][\d.]*(rem|px)\s*!important~', $t) === 1, 'Man hep: .form-row > .form-group.mb-0 lay lai margin-bottom (!important de thang .mb-0)', $t);

// ===========================================================================
section('7. Danh sach goi y khong cat ten hang tren dien thoai');

ok(strpos($luat($manHep, '.ss__txt'), 'white-space: normal') !== false, 'Man hep: ten trong danh sach goi y duoc xuong dong');
$adm = file_get_contents($goc . 'public/assets/js/admin.js');
ok(preg_match('~Math\.min\(\s*320\s*,~', $adm) === 1, 'Danh sach goi y noi toi 320px tren man hep');

// ===========================================================================
section('8. Khoi Chung tu lien quan cua Don ban vua khung');

$qe = file_get_contents($goc . 'app/views/admin/quotations/edit.php');
ok(substr_count($qe, 'bang-lien-quan') >= 3, 'Ba bang (hang theo don, lich su xuat, lich su thu) co lop bang-lien-quan', (string) substr_count($qe, 'bang-lien-quan'));
ok(preg_match('~<th class="d-none d-sm-table-cell">Ngày xuất</th>~', $qe) === 1, 'Cot Ngay xuat an tren dien thoai');
ok(preg_match('~<th class="d-none d-sm-table-cell">Ngày thu</th>~', $qe) === 1, 'Cot Ngay thu an tren dien thoai');
ok(substr_count($qe, 'd-sm-none') >= 2, 'Ngay hien duoi ma phieu tren dien thoai (2 bang)');
ok(substr_count($qe, '<div class="col-xl-6 d-flex">') === 2 && strpos($qe, '<div class="col-lg-6 d-flex">') === false,
   'Hai the lien quan chi dung canh nhau tu 1200px (992-1199px moi the chi ~360px)');
$t = $luat($css, '.table.bang-lien-quan');
ok(preg_match('~padding-left:\s*[0-8]px~', $t) === 1, 'Bang lien quan thu le o tren man nho (do uu tien thang .table thead th)', $t);

// ===========================================================================
section('HTTP — trang that');

$base = web_goc();
$jar  = tempnam(sys_get_temp_dir(), 'dtct');
$lay  = function($url, $post = null) use ($jar){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 60]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $r = curl_exec($ch); $c = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return [$c, (string) $r];
};
list($c, $dn) = $lay("$base/dang-nhap");
if ($c === 0){ echo "\n[SKIP] Apache khong chay.\n"; exit(summary()); }
preg_match('~name="_token"[^>]*value="([^"]+)"~', $dn, $tk);
$lay("$base/dang-nhap", ['_token' => $tk[1] ?? '', 'email' => 'chugara.sg@gara-mau.test', 'password' => 'Gara@2026']);

list(, $h) = $lay("$base/admin/sales-invoices/add");
ok(strpos($h, 'bang-dong-hang') !== false && strpos($h, 'tong-man-hep') !== false, 'Hoa don ban (them): co bang-dong-hang + tong-man-hep');
list(, $h) = $lay("$base/admin/purchase-orders/add");
ok(strpos($h, 'id="tong-tien-hep"') !== false, 'Don mua (them): co o tong-tien-hep');

exit(summary());
