<?php
/**
 * Test ĐỔI TÊN "BÁO GIÁ" THÀNH "ĐƠN BÁN" TRÊN GIAO DIỆN QUẢN TRỊ.
 *
 * Chạy:  C:\xampp\php\php.exe tests\DoiTenDonBanTest.php
 *
 * Khách ghi 30/11/2026 (file Tracking, sheet tracking2, mục 2): "đổi tên báo giá
 * thành ĐƠN BÁN", kèm ảnh menu Bán hàng › Báo giá. Cùng đợt (mục 3) khách coi
 * chứng từ này là đơn bán thật: chốt xong thì xuất kho nhiều lần theo nó.
 *
 * HAI NGHĨA CỦA CHỮ "BÁO GIÁ", CHỈ ĐỔI MỘT:
 *   - CHỨNG TỪ của màn Bán hàng (Lập báo giá, Số báo giá, Chép từ báo giá cũ,
 *     biểu mẫu in...) -> "đơn bán".
 *   - Hành động BÁO GIÁ của người khác -> GIỮ: khách trên website "gửi yêu cầu
 *     báo giá" (giỏ hàng), nhà cung cấp "chưa báo giá" (đơn mua), tên nút
 *     "Xây dựng báo giá" của website.
 * Không đụng: tên bảng / đường dẫn / mã (`quotations`, `quote_no`, `baogia`),
 * tiền tố số đơn `BG-` (đổi là đổi số của mọi đơn cũ).
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ---------------------------------------------------------------------------
section('Quet: khong con chu "bao gia" chi chung tu tren giao dien');

/* Chỉ chuỗi PHP + chữ HTML (kể cả <script> viết thẳng trong view) — bỏ chú
   thích PHP. Bắt cả bản không dấu "bao gia" trong chuỗi JS. */
$re = '~b[áa]o\s+gi[áa]~iu';

/* Chỗ được GIỮ: [file => số lần]. Thêm vào đây phải có lý do. */
$duocGiu = [
    'app/views/storefront/cart.php'            => 4,  // khách trên web "gửi yêu cầu báo giá"
    'app/views/storefront/cart_done.php'       => 3,  // "Đã gửi yêu cầu báo giá", "Mã báo giá của bạn"
    'app/views/storefront/member_login.php'    => 1,  // "gửi yêu cầu báo giá"
    'app/views/layouts/storefront/master.php'  => 2,  // nút website "Xây dựng báo giá", "Giỏ hàng / Báo giá"
    'app/controllers/Cart.php'                 => 1,  // "Đã gửi yêu cầu báo giá"
    'app/controllers/Contact.php'              => 1,  // "Gửi yêu cầu tư vấn, báo giá" (mô tả trang Liên hệ)
    'app/views/admin/purchase-orders/add.php'  => 3,  // NCC "chưa báo giá" — nhà cung cấp báo giá cho mình
    'app/views/admin/purchase-orders/edit.php' => 2,  // như trên
    'app/views/admin/cau-hinh-website/form.php'=> 1,  // tên nút website "Xây dựng báo giá"
    /* Mẫu sửa xe bảo hiểm khách gửi 15/12/2026: file gửi hãng bảo hiểm tên là
       "BÁO GIÁ SỬA CHỮA", lệnh sửa chữa ghi "Số báo giá / Ngày báo giá" */
    'app/views/admin/quotations/edit.php'      => 1,  // nút "Tải Excel (báo giá)" — ra file BÁO GIÁ SỬA CHỮA
    'app/views/admin/print/lenh-sua-chua.php'  => 2,  // "Số báo giá:", "Ngày báo giá:" như mẫu lệnh của khách
];

$dem = [];
$mau = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($goc . 'app', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f){
    if (substr($f->getFilename(), -4) !== '.php') continue;
    $path = str_replace('\\', '/', substr(realpath($f->getPathname()), strlen(realpath($goc)) + 1));
    foreach (token_get_all(file_get_contents($f->getPathname())) as $t){
        if (!is_array($t)) continue;
        if (!in_array($t[0], [T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) continue;
        $n = preg_match_all($re, $t[1]);
        if ($n){
            $dem[$path] = (isset($dem[$path]) ? $dem[$path] : 0) + $n;
            if (!isset($mau[$path]) && preg_match('~.{0,40}' . substr($re, 1, -3) . '.{0,30}~iu', $t[1], $m)) $mau[$path] = trim($m[0]);
        }
    }
}
$thua = [];
foreach ($dem as $p => $n){
    $cho = isset($duocGiu[$p]) ? $duocGiu[$p] : 0;
    if ($n > $cho) $thua[] = "$p: $n (duoc giu $cho)" . (isset($mau[$p]) ? ' «' . $mau[$p] . '»' : '');
}
ok(empty($thua), 'Khong con chu "bao gia" chi chung tu tren giao dien quan tri',
   implode(' | ', array_slice($thua, 0, 6)) . (count($thua) > 6 ? ' ... +' . (count($thua) - 6) . ' file' : ''));

// ---------------------------------------------------------------------------
section('Nhan chinh da doi');

$doc = function($p) use ($goc){ return file_get_contents($goc . $p); };
$ctl = $doc('app/controllers/admin/Quotations.php');
/* Nhãn ghép từ biến ("Lập " . $labelOne, "Xoá " . $labelOne...) */
ok(preg_match('~private \$labelOne\s*=\s*\'đơn bán\'~u', $ctl) === 1, 'labelOne = "đơn bán" (Lập đơn bán, Xoá đơn bán...)');
ok(preg_match('~private \$labelMany\s*=\s*\'Đơn bán\'~u', $ctl) === 1, 'labelMany = "Đơn bán" (tieu de danh sach)');
ok(mb_strpos($ctl, "'ĐƠN BÁN HÀNG'") !== false, 'Bieu mau in mang tieu de "ĐƠN BÁN HÀNG"');
ok(mb_strpos($doc('app/views/admin/quotations/lists.php'), 'Số đơn bán') !== false, 'Cot "Số đơn bán"');
ok(mb_strpos($doc('app/views/admin/quotations/add.php'), 'Chép từ đơn bán cũ') !== false, 'Nut "Chép từ đơn bán cũ"');
ok(mb_strpos($doc('app/helpers/functions.php'), "'Lập đơn bán'") !== false, 'Loi tat "Lập đơn bán"');
ok(mb_strpos($doc('app/views/admin/sales-invoices/edit.php'), 'Lập từ đơn bán') !== false, 'Hoa don: "Lập từ đơn bán"');

// Mã nội bộ GIỮ NGUYÊN
ok(strpos($doc('app/models/QuotationsModel.php'), "'BG-'") !== false, 'Tien to so don BG- giu nguyen (doi la doi so moi don cu)');
ok(strpos($doc('app/views/admin/sales-invoices/add.php'), 'data-tu="baogia"') !== false, 'Ma nguon chep data-tu="baogia" giu nguyen');

// ---------------------------------------------------------------------------
try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
section('Ten man hinh trong CSDL (menu trai lay tu bang modules)');

$ten = $pdo->query("SELECT name FROM modules WHERE link = 'quotations'")->fetchColumn();
ok($ten === 'Đơn bán', 'modules quotations = "Đơn bán"', var_export($ten, true));

exit(summary());
