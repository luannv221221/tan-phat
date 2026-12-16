<?php
/**
 * Test THU TIỀN THEO ĐƠN BÁN + thanh thao tác dạng ô chọn ở màn đơn bán.
 *
 * Chạy:  C:\xampp\php\php.exe tests\ThuTienTheoDonBanTest.php
 *
 * Anh gửi 10/12/2026 file mẫu EMB-don-ban.html: "các nút button em sửa thành
 * dạng select cho tất cả các chức năng như cái anh làm ... toàn bộ ý tưởng thu
 * tiền, xuất kho cũng trong file đó". Mẫu có:
 *   - thanh trên: ô chọn Trạng thái, menu "In / Xuất file ▾", menu "Thao tác ▾"
 *     (Xuất kho nhanh / Thu tiền nhanh / Chuyển thành hoá đơn, khoá kèm lý do);
 *   - "Chứng từ liên quan": hai thẻ Xuất kho theo đơn + Thu tiền theo đơn
 *     (tổng / đã thu / còn phải thu + lịch sử phiếu thu, hình thức thu);
 *   - dòng "Đã giao đủ hàng và thu đủ tiền".
 *
 * ĐIỀU TEST NÀY GÁC:
 *   1. Phiếu thu gắn được với đơn bán (acc_vouchers.quotation_id).
 *   2. KHÔNG THU QUÁ ĐƠN — cả lúc lập, lúc sửa, lẫn lúc bỏ huỷ một phiếu cũ.
 *   3. Đơn chưa chốt thì không thu theo đơn; đơn đã có chứng từ thì không lùi
 *      trạng thái, không xoá được.
 *   4. Công ty khác không gắn phiếu vào đơn của mình được.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

use App\core\Load;

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ===========================================================================
section('Migration + ma nguon');

$mg = glob($goc . 'database/migrations/*_000130_*.php');
ok(count($mg) === 1, 'Co dung mot migration 000130', 'Tim thay ' . count($mg));
$mgSrc = count($mg) === 1 ? file_get_contents($mg[0]) : '';
ok(strpos($mgSrc, 'acc_vouchers') !== false && strpos($mgSrc, '`quotation_id`') !== false,
   'Migration them acc_vouchers.quotation_id');
ok(strpos($mgSrc, 'hasColumn') !== false, 'Kiem cot truoc khi them — chay lai duoc');

$vEdit = file_get_contents($goc . 'app/views/admin/quotations/edit.php');
ok(strpos($vEdit, 'btn-outline-info">Đã gửi</a>') === false,
   'Bo hang nut trang thai cu (Da gui / Chap nhan / Tu choi / Nhap) — thay bang o chon');
ok(mb_strpos($vEdit, 'In / Xuất file') !== false, 'Co menu "In / Xuat file"');
ok(mb_strpos($vEdit, 'Thao tác') !== false, 'Co menu "Thao tac"');
ok(mb_strpos($vEdit, 'Chứng từ liên quan') !== false, 'Co muc "Chung tu lien quan"');
ok(mb_strpos($vEdit, 'Thu tiền theo đơn') !== false, 'Co the "Thu tien theo don"');

$fn = codeOnly($goc . 'app/helpers/functions.php');
ok(strpos($fn, 'function menu_thao_tac(') !== false, 'Co helper dung chung menu_thao_tac() cho moi man chung tu');

/* Vạch ngăn chỉ vẽ GIỮA hai nhóm có mục: mục sau vạch bị bỏ (không có quyền xoá
   -> null) thì không được để lại vạch thừa ở đáy menu; hai vạch liền nhau gộp một. */
if (function_exists('menu_thao_tac')){
    $dem = function($html){ return substr_count($html, 'dropdown-divider'); };
    $a = ['nhan' => 'A', 'url' => '/a'];
    ok($dem(menu_thao_tac('X', [$a, ['chia' => true], null])) === 0,
       'menu_thao_tac: muc sau vach bi bo (khong quyen) -> khong con vach thua o day menu');
    ok($dem(menu_thao_tac('X', [$a, ['chia' => true], ['chia' => true], $a])) === 1,
       'menu_thao_tac: hai vach lien nhau gop thanh mot');
    ok($dem(menu_thao_tac('X', [['chia' => true], $a])) === 0, 'menu_thao_tac: khong mo dau bang vach ngan');
    ok($dem(menu_thao_tac('X', [$a, ['chia' => true], $a])) === 1, 'menu_thao_tac: vach giua hai nhom van ve');
}

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$coCot = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                            AND TABLE_NAME = 'acc_vouchers' AND COLUMN_NAME = 'quotation_id'")->fetchColumn();
ok($coCot === 1, 'CSDL da co cot acc_vouchers.quotation_id (da chay migration)');
if (!$coCot){ echo "\n[DUNG] Chua chay migration 000130.\n"; exit(summary()); }

$so    = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); };
$nhieu = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll(PDO::FETCH_ASSOC); };
$ins = function($bang, array $d) use ($pdo){
    $k = array_keys($d);
    $pdo->prepare("INSERT INTO `$bang` (`" . implode('`,`', $k) . "`) VALUES (" . rtrim(str_repeat('?,', count($k)), ',') . ")")
        ->execute(array_values($d));
    return (int) $pdo->lastInsertId();
};

$G1  = (int) $so("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'");
$WH  = (int) $so("SELECT id FROM warehouses WHERE garage_id = ? AND status = 1 ORDER BY is_default DESC, id ASC LIMIT 1", [$G1]);
$bay = date('Y-m-d H:i:s');
$hom = date('Y-m-d');
$qua = date('Y-m-d', strtotime('-1 day'));

$donSach = function() use ($pdo){
    $dsBg = $pdo->query("SELECT id FROM quotations WHERE note LIKE 'ZZTT%'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($dsBg as $id){
        $pdo->exec('DELETE FROM acc_vouchers WHERE quotation_id = ' . (int) $id);
        foreach ($pdo->query('SELECT id FROM goods_issues WHERE quotation_id = ' . (int) $id)->fetchAll(PDO::FETCH_COLUMN) as $px){
            $pdo->exec('DELETE FROM goods_issue_items WHERE issue_id = ' . (int) $px);
            $pdo->exec('DELETE FROM goods_issues WHERE id = ' . (int) $px);
        }
        $pdo->exec('DELETE FROM quotation_items WHERE quotation_id = ' . (int) $id);
        $pdo->exec('DELETE FROM quotations WHERE id = ' . (int) $id);
    }
    $pdo->exec("DELETE FROM acc_vouchers WHERE dt_ten LIKE 'ZZTT%' OR voucher_no LIKE 'ZZTT-%'");
    $hang = $pdo->query("SELECT id FROM parts WHERE code LIKE 'ZZTT-%'")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($hang)){
        $in = implode(',', array_map('intval', $hang));
        $pdo->exec("DELETE FROM stock_cards WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM stocks WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM goods_issue_items WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM parts WHERE id IN ($in)");
    }
    $pdo->exec("DELETE FROM partners WHERE code LIKE 'ZZTT-%'");
};
$donSach();

$KH = $ins('partners', ['code' => 'ZZTT-KH', 'name' => 'ZZTT Khach', 'type' => 'customer', 'status' => 1,
                        'garage_id' => $G1, 'create_at' => $bay]);
$PA = $ins('parts', ['code' => 'ZZTT-A', 'name' => 'ZZTT Cau nang', 'slug' => 'zztt-cau-nang', 'item_type' => 'part',
                     'price' => 300000, 'status' => 1, 'show_on_web' => 0, 'create_at' => $bay]);
Load::model('StocksModel')->applyIn($WH, $PA, 10, 100000, 'receipt', 97101, 'ZZTT-N1', $qua, null);

/* Đơn: 2 x Cầu nâng, tổng thanh toán 1.000.000 (đặt thẳng tổng cho dễ đếm) */
$donBan = function($note, $tong = 1000000) use ($ins, $G1, $KH, $PA, $hom, $bay){
    $id = $ins('quotations', ['quote_no' => 'ZZTT-' . substr(md5($note . microtime()), 0, 6), 'quote_date' => $hom,
                              'customer_id' => $KH, 'customer_name' => 'ZZTT Khach', 'vat_rate' => 0,
                              'subtotal' => $tong, 'tax_amount' => 0, 'total_amount' => $tong, 'status' => 'draft',
                              'note' => $note, 'garage_id' => $G1, 'create_at' => $bay]);
    $ins('quotation_items', ['quotation_id' => $id, 'part_id' => $PA, 'quantity' => 2, 'unit_price' => $tong / 2, 'amount' => $tong]);
    return $id;
};
$phieuThuCua = function($bg) use ($nhieu){
    return $nhieu("SELECT id, voucher_no, amount, status, partner_id, debit_code, quotation_id FROM acc_vouchers
                    WHERE loai = 'thu' AND quotation_id = ? ORDER BY id", [$bg]);
};

// ===========================================================================
section('HTTP — dang nhap');

$base = web_goc();
$http = function($method, $url, $jar, $post = null){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 60]);
    if ($method === 'POST'){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query((array) $post)); }
    $r = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs   = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    preg_match('~^Location:\s*(.+)$~im', substr((string) $r, 0, $hs), $mm);
    return ['code' => $code, 'loc' => isset($mm[1]) ? trim($mm[1]) : '', 'body' => substr((string) $r, $hs)];
};
$token = function($b){ return preg_match('~name="_token"[^>]*value="([^"]+)"~', $b, $mm) ? $mm[1] : ''; };
$dangNhap = function($email) use ($http, $base, $token){
    $jar = tempnam(sys_get_temp_dir(), 'zztt');
    $r = $http('GET', "$base/dang-nhap", $jar);
    if ($r['code'] === 0) return null;
    $http('POST', "$base/dang-nhap", $jar, ['_token' => $token($r['body']), 'email' => $email, 'password' => 'Gara@2026']);
    return $jar;
};
$jar = $dangNhap('admin@gara-mau.test');
if ($jar === null){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; $donSach(); exit(summary()); }
$get  = function($u, $j = null) use ($http, $base, $jar){ return $http('GET', "$base/admin/$u", $j !== null ? $j : $jar); };
$post = function($u, array $d, $j = null) use ($http, $base, $jar, $token){
    $j = $j !== null ? $j : $jar;
    $f = $http('GET', "$base/admin/$u", $j);
    return $http('POST', "$base/admin/$u", $j, array_merge(['_token' => $token($f['body'])], $d));
};
$thongBao = function($r, $j = null) use ($get){
    /* {{ }} của view escape bằng htmlentities (đ&atilde;...) — giải mã rồi mới so chữ */
    if ($r['loc'] === '') return html_entity_decode($r['body'], ENT_QUOTES, 'UTF-8');
    $u = preg_replace('~^.*?/admin/~', '', $r['loc']);
    return html_entity_decode($get($u, $j)['body'], ENT_QUOTES, 'UTF-8');
};

/* Mã loại phiếu thu đọc từ CHÍNH Ô CHỌN của form (đã lọc theo công ty) */
$f = $get('phieu-thu/add');
$loaiPhieu = function($ma) use ($f){
    return preg_match('~<option value="(\d+)"[^>]*>\s*' . preg_quote($ma, '~') . ' — ~u', $f['body'], $mm) ? (int) $mm[1] : 0;
};
$PT01 = $loaiPhieu('PT01');   // Thu tiền khách hàng — Nợ 1111 (tiền mặt)
$BC01 = $loaiPhieu('BC01');   // Thu tiền khách hàng qua ngân hàng — Nợ 1121
ok($PT01 > 0 && $BC01 > 0, 'Form phieu thu co loai PT01 (tien mat) va BC01 (ngan hang)', "PT01=$PT01 BC01=$BC01");

$lapPhieu = function($bg, $tien, $vt, $j = null) use ($post, $hom, $KH){
    return $post('phieu-thu/add?don_ban=' . $bg, ['voucher_no' => 'ZZTT-' . substr(md5(uniqid('', true)), 0, 8), 'voucher_date' => $hom, 'vtype_id' => $vt,
        'dt_loai' => 'partner', 'partner_id' => $KH, 'dt_ten' => '', 'dt_diachi' => '', 'ly_do' => 'ZZTT thu',
        'amount' => $tien, 'kem_theo' => '', 'note' => '', 'quotation_id' => $bg], $j);
};

try {

// ===========================================================================
section('Thanh tren man don ban: o chon trang thai + menu');

$bg = $donBan('ZZTT don 1');
$r = $get("quotations/edit/$bg");
ok($r['code'] === 200, 'Mo man don ban', (string) $r['code']);
ok(preg_match('~<select[^>]*js-chon-trang-thai~', $r['body']) === 1, 'Trang thai la O CHON');
ok(strpos($r['body'], "quotations/set-status/$bg?status=accepted") !== false, 'O chon co lua chon Chap nhan');
ok(mb_strpos($r['body'], 'In / Lưu PDF') !== false && mb_strpos($r['body'], 'Tải Word') !== false,
   'Menu In / Xuat file co In / Luu PDF + Tai Word');
ok(mb_strpos($r['body'], 'Thu tiền nhanh') !== false && mb_strpos($r['body'], 'Xuất kho nhanh') !== false,
   'Menu Thao tac co Xuat kho nhanh + Thu tien nhanh');
ok(strpos($r['body'], 'phieu-thu/add?don_ban=' . $bg) === false, 'Don chua chot: Thu tien nhanh bi khoa (khong co link)');
ok(mb_strpos($r['body'], 'Chưa chốt') !== false, 'Muc bi khoa noi ly do: Chua chot');

// ===========================================================================
section('Don chua chot: khong thu theo don');

$r = $get("phieu-thu/add?don_ban=$bg");
ok($r['code'] === 302 && mb_strpos($thongBao($r), 'chưa chốt') !== false,
   'Mo form thu theo don chua chot -> quay ve, bao phai Chap nhan truoc', $r['code'] . ' ' . $r['loc']);
$lapPhieu($bg, 100000, $PT01);
ok(count($phieuThuCua($bg)) === 0, 'POST thang phieu thu gan don chua chot -> khong lap');

// ===========================================================================
section('Chot don -> Thu tien nhanh: form dien san phan con phai thu');

$pdo->prepare("UPDATE quotations SET status = 'accepted' WHERE id = ?")->execute([$bg]);
$r = $get("quotations/edit/$bg");
ok(strpos($r['body'], 'phieu-thu/add?don_ban=' . $bg) !== false, 'Don da chot: Thu tien nhanh mo duoc');
ok(mb_strpos($r['body'], 'Còn phải thu') !== false, 'The Thu tien theo don co "Con phai thu"');

$r = $get("phieu-thu/add?don_ban=$bg");
ok($r['code'] === 200, 'Mo form phieu thu theo don', (string) $r['code']);
ok(preg_match('~name="quotation_id"[^>]*value="' . $bg . '"~', $r['body']) === 1, 'Form mang san ma don (an)');
ok(preg_match('~name="amount"[^>]*value="1000000"~', $r['body']) === 1, 'So tien dien san = con phai thu 1.000.000');
ok(preg_match('~<option value="' . $KH . '" selected~', $r['body']) === 1, 'Chon san khach cua don');
$quoteNo = (string) $so('SELECT quote_no FROM quotations WHERE id = ?', [$bg]);
ok(mb_strpos($r['body'], $quoteNo) !== false, 'Form noi ro dang thu cho don ' . $quoteNo);

// ===========================================================================
section('Thu lan 1 tien mat, lan 2 chuyen khoan; khong cho vuot');

$r = $lapPhieu($bg, 400000, $PT01);
$ds = $phieuThuCua($bg);
ok(count($ds) === 1 && (float) $ds[0]['amount'] == 400000.0, 'Lap phieu thu 400.000 gan don', json_encode($ds));
ok(count($ds) && (int) $ds[0]['partner_id'] === $KH, 'Phieu thu mang khach cua don (cong no van dung)');
ok(preg_match('~quotations/edit/' . $bg . '$~', $r['loc']) === 1, 'Luu xong quay ve man don ban', $r['loc']);
$pt1 = count($ds) ? (int) $ds[0]['id'] : 0;

$r = $lapPhieu($bg, 700000, $BC01);
ok(count($phieuThuCua($bg)) === 1, 'Thu 700.000 khi con 600.000 -> bi chan');
ok(mb_strpos($thongBao($r), 'còn phải thu') !== false, 'Bao loi noi so con phai thu');

$lapPhieu($bg, 600000, $BC01);
$ds = $phieuThuCua($bg);
ok(count($ds) === 2, 'Thu 600.000 (chuyen khoan) -> du don');
$pt2 = count($ds) === 2 ? (int) $ds[1]['id'] : 0;

$r = $get("quotations/edit/$bg");
foreach ($ds as $p) ok(mb_strpos($r['body'], $p['voucher_no']) !== false, 'Lich su thu tien liet ke ' . $p['voucher_no']);
ok(mb_strpos($r['body'], 'Tiền mặt') !== false && mb_strpos($r['body'], 'Chuyển khoản') !== false,
   'Lich su ghi hinh thuc: Tien mat / Chuyen khoan');
/* 16/12/2026 — phiếu lập ra còn NHÁP (migration 000134). Lập đủ phiếu thì đơn
   không nhận thêm phiếu nữa, nhưng chưa gọi là "đã thu đủ": tiền chưa vào sổ,
   chưa trừ công nợ. Ghi sổ cả hai phiếu rồi mới đủ. */
ok(mb_strpos($r['body'], 'Đã lập đủ phiếu, chờ ghi sổ') !== false,
   'Lap du phieu nhung chua ghi so -> the bao "cho ghi so", khong bao da thu du');
ok(mb_strpos($r['body'], 'Đang chờ ghi sổ') !== false, 'The noi ro so tien dang cho ghi so');

foreach ($ds as $p) $get('phieu-thu/ghi-so/' . (int) $p['id']);
$r = $get("quotations/edit/$bg");
ok(mb_strpos($r['body'], 'Đã thu đủ') !== false, 'Ghi so ca hai phieu -> the bao "Da thu du"');
ok(mb_strpos($r['body'], 'Đang chờ ghi sổ') === false, 'Ghi so xong thi het dong cho ghi so');
ok(strpos($r['body'], 'phieu-thu/add?don_ban=' . $bg) === false, 'Da thu du: Thu tien nhanh khoa lai');

$r = $get("phieu-thu/add?don_ban=$bg");
ok($r['code'] === 302 && mb_strpos($thongBao($r), 'đã thu đủ') !== false, 'Mo form thu them -> bao da thu du');

$r = $get("phieu-thu/edit/$pt1");
ok(mb_strpos($r['body'], $quoteNo) !== false && strpos($r['body'], 'quotations/edit/' . $bg) !== false,
   'Man phieu thu noi ro (co link) don ban goc');

// ===========================================================================
section('Sua / bo huy cung khong duoc vuot don');

$f1 = $get("phieu-thu/edit/$pt1");
$post("phieu-thu/edit/$pt1", ['voucher_no' => $ds[0]['voucher_no'], 'voucher_date' => $hom, 'vtype_id' => $PT01,
    'dt_loai' => 'partner', 'partner_id' => $KH, 'dt_ten' => 'ZZTT Khach', 'dt_diachi' => '', 'ly_do' => 'ZZTT',
    'amount' => 500000, 'kem_theo' => '', 'note' => '']);
ok((float) $so('SELECT amount FROM acc_vouchers WHERE id = ?', [$pt1]) == 400000.0, 'Sua phieu 1 len 500.000 (vuot don) -> giu 400.000');

$get("phieu-thu/huy/$pt1");
ok((int) $so('SELECT status FROM acc_vouchers WHERE id = ?', [$pt1]) === 0, 'Huy phieu 1');
$r = $get("quotations/edit/$bg");
ok(strpos($r['body'], 'phieu-thu/add?don_ban=' . $bg) !== false, 'Huy phieu -> don con phai thu, Thu tien nhanh mo lai');
$lapPhieu($bg, 400000, $PT01);
ok(count($phieuThuCua($bg)) === 3, 'Thu lai 400.000 bang phieu 3');
$get("phieu-thu/huy/$pt1");
ok((int) $so('SELECT status FROM acc_vouchers WHERE id = ?', [$pt1]) === 0, 'Bo huy phieu 1 se vuot don -> bi chan, van huy');

// ===========================================================================
section('Don co chung tu: khong lui trang thai, khong xoa');

$get("quotations/set-status/$bg?status=draft");
ok($so('SELECT status FROM quotations WHERE id = ?', [$bg]) === 'accepted', 'Don da thu tien -> khong chuyen ve Nhap');
$r = $get("quotations/edit/$bg");
ok(preg_match('~<option[^>]*disabled[^>]*>\s*Nháp~u', $r['body']) === 1, 'O chon khoa san Nhap (nhu mau)');
$get("quotations/delete/$bg");
ok((int) $so('SELECT COUNT(*) FROM quotations WHERE id = ?', [$bg]) === 1, 'Don da thu tien -> KHONG xoa duoc');

// ===========================================================================
section('Xuat du + thu du -> dong "Da giao du hang va thu du tien"');

$r = $get("quotations/edit/$bg");
ok(mb_strpos($r['body'], 'Đã giao đủ hàng và thu đủ tiền') === false, 'Chua xuat kho -> chua bao giao du');
$get("quotations/xuat-kho/$bg");
$px = (int) $so('SELECT id FROM goods_issues WHERE quotation_id = ?', [$bg]);
$get("goods-issues/post/$px");
$r = $get("quotations/edit/$bg");
ok(mb_strpos($r['body'], 'Đã giao đủ hàng và thu đủ tiền') !== false, 'Xuat du + thu du -> hien dong hoan tat');
ok(mb_strpos($r['body'], 'Lịch sử xuất kho') !== false, 'The xuat kho co Lich su xuat kho');

// ===========================================================================
section('Cong ty khac khong gan phieu vao don cua minh');

$jarSg = $dangNhap('chugara.sg@gara-mau.test');
$bg2 = $donBan('ZZTT don 2');
$pdo->prepare("UPDATE quotations SET status = 'accepted' WHERE id = ?")->execute([$bg2]);
$r = $get("phieu-thu/add?don_ban=$bg2", $jarSg);
ok(strpos($r['body'], 'name="quotation_id" value="' . $bg2 . '"') === false, 'Cong ty khac mo form thu theo don Tan Phat -> khong dien san');
$post('phieu-thu/add', ['voucher_no' => 'ZZTT-SG1', 'voucher_date' => $hom, 'vtype_id' => $PT01, 'dt_loai' => 'khac',
    'dt_ten' => 'ZZTT SG', 'ly_do' => 'ZZTT', 'amount' => 1000, 'quotation_id' => $bg2], $jarSg);
ok((int) $so("SELECT COUNT(*) FROM acc_vouchers WHERE quotation_id = ?", [$bg2]) === 0,
   'POST quotation_id cua cong ty khac -> phieu KHONG gan vao don do');

} finally {
    $donSach();
}

exit(summary());
