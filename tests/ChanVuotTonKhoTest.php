<?php
/**
 * Test CHẶN ĐIỀN SỐ LƯỢNG VƯỢT TỒN KHO.
 *
 * Chạy:  C:\xampp\php\php.exe tests\ChanVuotTonKhoTest.php
 *
 * Anh nhắn 16/12/2026: "check logic cho anh phần số lượng sản phẩm ở các chỗ
 * không được điền vượt quá số lượng trong kho".
 *
 * HIỆN TRẠNG TRƯỚC KHI SỬA: mọi kiểm tồn đều nằm ở hàm post() — tức là lúc GHI
 * SỔ. Nhân viên gõ 100 cái trong khi kho còn 5 vẫn LƯU được, in phiếu được, gửi
 * khách được; tới lúc ghi sổ mới đỏ lên, phải quay lại sửa cả phiếu. Màn điền
 * cũng không hiện tồn nên không ai biết mà tránh. Riêng Đơn bán không kiểm gì.
 *
 * NĂM ĐIỀU TEST NÀY GÁC:
 *
 *   1. CÓ MỘT CHỖ DUY NHẤT tính thiếu tồn: StocksModel::thieuTon(). Trước đây
 *      bốn controller mỗi nơi chép một vòng lặp riêng — sửa một chỗ quên ba chỗ.
 *
 *   2. CHẶN NGAY LÚC LƯU, không đợi ghi sổ: phiếu xuất, chuyển kho, hoá đơn bán.
 *
 *   3. VẪN CHẶN LÚC GHI SỔ như cũ — tồn có thể tụt giữa hai lần bấm.
 *
 *   4. ĐƠN BÁN chỉ CẢNH BÁO, không chặn: gara hay chốt đơn trước, hàng về sau.
 *
 *   5. KIỂM KÊ không bị chặn: đếm thực tế nhiều hơn sổ sách là chuyện bình
 *      thường, chặn là sai nghiệp vụ.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

use App\core\Load;

/**
 * Trong THÂN hàm $ham của mã nguồn $code có gọi $goi không?
 *
 * Cần đếm ngoặc nhọn chứ không thể strpos cả file: "controller có gọi
 * thieuTon()" và "hàm LƯU có gọi thieuTon()" là hai chuyện khác nhau — cái
 * đang thiếu chính là lời gọi trong hàm lưu.
 */
function hamCoGoi($code, $ham, $goi){
    if (!preg_match('/function\s+' . preg_quote($ham, '/') . '\s*\(/', $code, $m, PREG_OFFSET_CAPTURE)) return false;
    $i = strpos($code, '{', $m[0][1]);
    if ($i === false) return false;
    $sau = 0; $n = strlen($code);
    for ($j = $i; $j < $n; $j++){
        if ($code[$j] === '{') $sau++;
        elseif ($code[$j] === '}'){ $sau--; if ($sau === 0){ $j++; break; } }
    }
    /* stripos: gọi thẳng thieuTon() hay qua helper loiThieuTon() đều tính —
       test gác việc CÓ KIỂM TỒN, không gác cách đặt tên hàm trung gian. */
    return stripos(substr($code, $i, $j - $i), $goi) !== false;
}

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ===========================================================================
section('1. Mot cho duy nhat tinh thieu ton');

$src = codeOnly($goc . 'app/models/StocksModel.php');
ok(strpos($src, 'function thieuTon') !== false,
   'StocksModel co ham thieuTon() dung chung');

// ===========================================================================
section('2. Chan ngay luc LUU (khong doi ghi so)');

$canChan = [
    'Goodsissues'   => ['phieu xuat kho',  ['postAdd', 'postEdit', 'post']],
    'Transfers'     => ['chuyen kho',      ['postAdd', 'postEdit', 'post']],
    'Salesinvoices' => ['hoa don ban',     ['postAdd', 'postEdit', 'post']],
];
foreach ($canChan as $ctl => $info){
    list($ten, $hams) = $info;
    $code = codeOnly($goc . 'app/controllers/admin/' . $ctl . '.php');
    ok(stripos($code, 'thieuTon') !== false, "$ctl ($ten) goi thieuTon()");

    // Mỗi hàm phải có lời gọi thieuTon() NẰM TRONG thân nó
    foreach ($hams as $ham){
        ok(hamCoGoi($code, $ham, 'thieuTon'),
           "$ctl::$ham() co kiem ton", 'Khong thay thieuTon() trong than ham');
    }
}

// ===========================================================================
section('3. Don ban chi CANH BAO, khong chan');

$q = codeOnly($goc . 'app/controllers/admin/Quotations.php');
ok(stripos($q, 'thieuTon') !== false, 'Don ban co tinh thieu ton de canh bao');
ok(hamCoGoi($q, 'postEdit', 'thieuTon'), 'Don ban kiem ton luc luu');
ok(strpos($q, 'msgCanhBao') !== false || strpos($q, 'msgWarn') !== false,
   'Don ban dung thong bao CANH BAO rieng (khong phai msgError chan hard)');

// ===========================================================================
section('4. Kiem ke KHONG bi chan');

$st = codeOnly($goc . 'app/controllers/admin/Stocktakes.php');
ok(stripos($st, 'thieuTon') === false,
   'Kiem ke khong goi thieuTon (dem thua la chuyen binh thuong)');

// ===========================================================================
section('5. Man dien hien ton + canh bao khi go');

$fJs = $goc . 'public/assets/js/canh-bao-ton.js';
ok(is_file($fJs), 'Co file canh-bao-ton.js dung chung cho moi man');
$js = is_file($fJs) ? file_get_contents($fJs) : '';
ok(strpos($js, 'TON_KHO') !== false, 'JS doc ban do ton TON_KHO');
ok(stripos($js, 'vuot ton') !== false || strpos($js, 'vượt tồn') !== false,
   'JS co canh bao vuot ton');

foreach (['goods-issues', 'transfers', 'sales-invoices', 'quotations'] as $man){
    foreach (['add', 'edit'] as $v){
        $p = $goc . 'app/views/admin/' . $man . '/' . $v . '.php';
        if (!is_file($p)) continue;
        $c = file_get_contents($p);
        ok(strpos($c, 'TON_KHO') !== false, "View $man/$v day ton kho xuong cho JS");
        ok(strpos($c, 'canh-bao-ton.js') !== false, "View $man/$v nap canh-bao-ton.js");
    }
}

// ===========================================================================
section('5b. View THUC SU in canh bao ra man hinh');

/* Controller flash msgCanhBao mà view không có khối hiện nó thì cảnh báo bị
   nuốt im lặng — đúng cái bẫy đã mắc với msgError ở màn hoá đơn trước đây. */
foreach (['sales-invoices/edit', 'quotations/edit'] as $v){
    $c = file_get_contents($goc . 'app/views/admin/' . $v . '.php');
    ok(strpos($c, 'msgCanhBao') !== false, "View $v co khoi hien msgCanhBao");
}

// ===========================================================================
section('6. thieuTon() chay that tren CSDL');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                                  PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}

$row = $pdo->query('SELECT `warehouse_id`, `part_id`, `quantity` FROM `stocks`
                     WHERE `quantity` > 0 ORDER BY `quantity` DESC LIMIT 1')->fetch();
if (empty($row)){
    echo "\n[SKIP] Khong co dong ton kho nao de thu.\n"; exit(summary());
}
$wh  = (int) $row['warehouse_id'];
$pid = (int) $row['part_id'];
$ton = (float) $row['quantity'];

$stock = Load::model('StocksModel');
if (!method_exists($stock, 'thieuTon')){
    ok(false, 'Co the goi StocksModel::thieuTon()', 'Ham chua ton tai');
    exit(summary());
}
ok(true, 'Goi duoc StocksModel::thieuTon()');

$du = $stock->thieuTon($wh, [$pid => $ton]);
ok(is_array($du) && count($du) === 0,
   'Xuat dung bang ton thi KHONG bao thieu', 'Ton ' . $ton);

$thieu = $stock->thieuTon($wh, [$pid => $ton + 1]);
ok(is_array($thieu) && count($thieu) === 1,
   'Xuat vuot ton 1 don vi thi bao thieu');
if (!empty($thieu)){
    $mo = implode(' ', array_map('strval', $thieu));
    ok(strpos($mo, (string) $pid) !== false || preg_match('/\d/', $mo),
       'Mo ta thieu co nhac so lieu cho nguoi dung doi chieu', $mo);
}

$khong = $stock->thieuTon($wh, []);
ok(is_array($khong) && count($khong) === 0, 'Phieu rong thi khong bao thieu');

exit(summary());
