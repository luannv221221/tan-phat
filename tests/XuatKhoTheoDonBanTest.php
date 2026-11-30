<?php
/**
 * Test XUẤT KHO NHIỀU LẦN THEO MỘT ĐƠN BÁN.
 *
 * Chạy:  C:\xampp\php\php.exe tests\XuatKhoTheoDonBanTest.php
 *
 * Khách ghi 30/11/2026 (file Tracking, sheet tracking2, mục 3): "Từ đơn bán sau
 * khi chốt tạo được nhiều phiếu xuất kho, hết trên đơn thì thôi", kèm ảnh màn
 * đơn bán vẽ thêm nút "Phiếu xuất kho" cạnh "Chuyển thành hoá đơn".
 *
 * BA ĐIỀU TEST NÀY GÁC:
 *
 *   1. KHÔNG XUẤT QUÁ ĐƠN. Mỗi lần bấm chỉ lấy phần CÒN LẠI; sửa tay số lượng
 *      vượt phần còn lại, hay thêm hàng không có trên đơn, đều bị chặn — cả lúc
 *      lưu lẫn lúc ghi sổ (hai phiếu nháp cùng lúc).
 *
 *   2. KHÔNG TRỪ KHO HAI LẦN. Hoá đơn bán GHI SỔ cũng trừ tồn. Hoá đơn lập từ
 *      đơn bán đã có phiếu xuất ghi sổ thì chỉ trừ kho PHẦN CHƯA XUẤT; phần đã
 *      xuất lấy giá vốn từ phiếu xuất — báo cáo lãi gộp đọc giá vốn từ hoá đơn,
 *      nên giá vốn vẫn phải đủ.
 *
 *   3. HOÁ ĐƠN ĐÃ GHI SỔ THÌ KHOÁ PHIẾU XUẤT CỦA ĐƠN: không lập thêm, không ghi
 *      sổ, không huỷ ghi sổ — hoá đơn đã tính phần hàng đó rồi.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

use App\core\Load;

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ===========================================================================
section('Migration + ma nguon');

$mg = glob($goc . 'database/migrations/*_000127_*.php');
ok(count($mg) === 1, 'Co dung mot migration 000127', 'Tim thay ' . count($mg));
$mgSrc = count($mg) === 1 ? file_get_contents($mg[0]) : '';
ok(strpos($mgSrc, 'goods_issues') !== false && strpos($mgSrc, '`quotation_id`') !== false,
   'Migration them goods_issues.quotation_id');
ok(strpos($mgSrc, 'hasColumn') !== false, 'Kiem cot truoc khi them — chay lai duoc');

$routes = file_get_contents($goc . 'routes/web.php');
ok(strpos($routes, "quotations/xuat-kho/(\\d+)") !== false, 'Co route quotations/xuat-kho/{id}');
$ctlQ = codeOnly($goc . 'app/controllers/admin/Quotations.php');
ok(strpos($ctlQ, "route('admin/goods-issues/add')") !== false,
   'Lap phieu xuat tu don ban hoi quyen THEM phieu xuat (khong chi quyen xem don)');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$coCot = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                            AND TABLE_NAME = 'goods_issues' AND COLUMN_NAME = 'quotation_id'")->fetchColumn();
ok($coCot === 1, 'CSDL da co cot goods_issues.quotation_id (da chay migration)');
if (!$coCot){ echo "\n[DUNG] Chua chay migration 000127.\n"; exit(summary()); }

$so    = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); };
$mot   = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetch(PDO::FETCH_ASSOC); };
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
$DAU = 'ZZXK-';

$donSach = function() use ($pdo, $DAU){
    $dsBg = $pdo->query("SELECT id FROM quotations WHERE note LIKE 'ZZXK%'")->fetchAll(PDO::FETCH_COLUMN);
    $hang = $pdo->query("SELECT id FROM parts WHERE code LIKE 'ZZXK-%'")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($dsBg as $id){
        foreach ($pdo->query('SELECT id FROM sales_invoices WHERE quotation_id = ' . (int) $id)->fetchAll(PDO::FETCH_COLUMN) as $hd){
            $pdo->exec('DELETE FROM sales_invoice_items WHERE invoice_id = ' . (int) $hd);
            $pdo->exec('DELETE FROM sales_invoices WHERE id = ' . (int) $hd);
        }
        foreach ($pdo->query('SELECT id FROM goods_issues WHERE quotation_id = ' . (int) $id)->fetchAll(PDO::FETCH_COLUMN) as $px){
            $pdo->exec('DELETE FROM goods_issue_items WHERE issue_id = ' . (int) $px);
            $pdo->exec('DELETE FROM goods_issues WHERE id = ' . (int) $px);
        }
        $pdo->exec('DELETE FROM quotation_items WHERE quotation_id = ' . (int) $id);
        $pdo->exec('DELETE FROM quotations WHERE id = ' . (int) $id);
    }
    if (!empty($hang)){
        $in = implode(',', array_map('intval', $hang));
        $pdo->exec("DELETE FROM stock_cards WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM stocks WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM goods_issue_items WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM parts WHERE id IN ($in)");
    }
};
$donSach();

$PA = $ins('parts', ['code' => $DAU . 'A', 'name' => 'ZZXK Loc dau', 'slug' => 'zzxk-loc-dau', 'item_type' => 'part',
                     'price' => 150000, 'status' => 1, 'show_on_web' => 0, 'create_at' => $bay]);
$PB = $ins('parts', ['code' => $DAU . 'B', 'name' => 'ZZXK Ma phanh', 'slug' => 'zzxk-ma-phanh', 'item_type' => 'part',
                     'price' => 300000, 'status' => 1, 'show_on_web' => 0, 'create_at' => $bay]);
$PC = $ins('parts', ['code' => $DAU . 'C', 'name' => 'ZZXK Khong co tren don', 'slug' => 'zzxk-khong-co', 'item_type' => 'part',
                     'price' => 10000, 'status' => 1, 'show_on_web' => 0, 'create_at' => $bay]);
$SV = $ins('parts', ['code' => $DAU . 'S', 'name' => 'ZZXK Cong thay', 'slug' => 'zzxk-cong-thay', 'item_type' => 'service',
                     'price' => 50000, 'status' => 1, 'show_on_web' => 0, 'create_at' => $bay]);

/* Tồn đầu: A 10 cái giá vốn 100.000; B 5 cái giá vốn 200.000; C 3 cái */
$stock = Load::model('StocksModel');
$stock->applyIn($WH, $PA, 10, 100000, 'receipt', 97001, 'ZZXK-N1', $qua, null);
$stock->applyIn($WH, $PB, 5, 200000, 'receipt', 97002, 'ZZXK-N2', $qua, null);
$stock->applyIn($WH, $PC, 3, 10000, 'receipt', 97003, 'ZZXK-N3', $qua, null);
$ton = function($pid) use ($so, $WH){ return (float) $so('SELECT quantity FROM stocks WHERE warehouse_id = ? AND part_id = ?', [$WH, $pid]); };

$donBan = function($note, array $dong) use ($ins, $G1, $hom, $bay){
    $id = $ins('quotations', ['quote_no' => 'ZZXK-' . substr(md5($note . microtime()), 0, 6), 'quote_date' => $hom,
                              'customer_name' => 'ZZXK Khach', 'vat_rate' => 0, 'subtotal' => 0, 'tax_amount' => 0,
                              'total_amount' => 0, 'status' => 'draft', 'note' => $note, 'garage_id' => $G1, 'create_at' => $bay]);
    foreach ($dong as $pid => $sl){
        $ins('quotation_items', ['quotation_id' => $id, 'part_id' => $pid, 'quantity' => $sl, 'unit_price' => 1000, 'amount' => 1000 * $sl]);
    }
    return $id;
};
$phieuCua = function($bg) use ($nhieu){ return $nhieu('SELECT id, issue_no, status, issue_type, quotation_id FROM goods_issues WHERE quotation_id = ? ORDER BY id', [$bg]); };
$dongCua  = function($px) use ($nhieu){
    $r = [];
    foreach ($nhieu('SELECT part_id, quantity FROM goods_issue_items WHERE issue_id = ?', [$px]) as $d) $r[(int) $d['part_id']] = (float) $d['quantity'];
    return $r;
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
    $jar = tempnam(sys_get_temp_dir(), 'zzxk');
    $r = $http('GET', "$base/dang-nhap", $jar);
    if ($r['code'] === 0) return null;
    $http('POST', "$base/dang-nhap", $jar, ['_token' => $token($r['body']), 'email' => $email, 'password' => 'Gara@2026']);
    return $jar;
};
$jar = $dangNhap('admin@gara-mau.test');
if ($jar === null){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; $donSach(); exit(summary()); }
$get  = function($u, $j = null) use ($http, $base, $jar){ return $http('GET', "$base/admin/$u", $j !== null ? $j : $jar); };
$post = function($u, array $d) use ($http, $base, $jar, $token){
    $f = $http('GET', "$base/admin/$u", $jar);
    return $http('POST', "$base/admin/$u", $jar, array_merge(['_token' => $token($f['body'])], $d));
};
$luuPhieu = function($px, array $dong) use ($post, $WH, $hom){
    return $post("goods-issues/edit/$px", ['type' => 'xuat_ban', 'warehouse_id' => $WH, 'issue_date' => $hom,
        'reason' => 'ZZXK', 'line_part' => array_keys($dong), 'line_qty' => array_values($dong),
        'line_note' => array_fill(0, count($dong), '')]);
};
$thongBao = function($r) use ($get){
    // Lỗi / thông báo flash hiện ở trang được chuyển tới
    if ($r['loc'] === '') return $r['body'];
    $u = preg_replace('~^.*?/admin/~', '', $r['loc']);
    return $get($u)['body'];
};

try {

// ===========================================================================
section('Don CHUA chot: khong xuat kho');

$bg = $donBan('ZZXK don 1', [$PA => 6, $PB => 2, $SV => 1]);
$r = $get("quotations/xuat-kho/$bg");
ok(count($phieuCua($bg)) === 0, 'Don nhap (chua Chap nhan) -> khong lap phieu xuat nao');
ok(mb_strpos($thongBao($r), 'Chấp nhận') !== false, 'Bao ro phai Chap nhan (chot) don truoc');

$r = $get("quotations/edit/$bg");
ok($r['code'] === 200 && mb_strpos($r['body'], 'xuat-kho/' . $bg) === false,
   'Don chua chot: khong moi bam nut Phieu xuat kho');

// ===========================================================================
section('Chot don -> lap phieu xuat lan 1 (lay het phan con lai)');

$pdo->prepare("UPDATE quotations SET status = 'accepted' WHERE id = ?")->execute([$bg]);
$r = $get("quotations/edit/$bg");
ok(mb_strpos($r['body'], 'quotations/xuat-kho/' . $bg) !== false, 'Don da chot: co nut Phieu xuat kho');

$r = $get("quotations/xuat-kho/$bg");
$ds = $phieuCua($bg);
ok(count($ds) === 1, 'Lap duoc 1 phieu xuat nhap', json_encode($ds));
$px1 = count($ds) ? (int) $ds[0]['id'] : 0;
ok(preg_match('~goods-issues/edit/' . $px1 . '$~', $r['loc']) === 1, 'Chuyen thang sang phieu vua lap de sua so luong', $r['loc']);
ok(count($ds) && $ds[0]['issue_type'] === 'xuat_ban' && (int) $ds[0]['status'] === 0, 'Phieu loai Xuat ban, dang nhap');
ok($dongCua($px1) == [$PA => 6.0, $PB => 2.0], 'Dong = phan CON LAI cua don, KHONG co dich vu', json_encode($dongCua($px1)));

$r = $get("goods-issues/edit/$px1");
ok(mb_strpos($r['body'], 'quotations/edit/' . $bg) !== false, 'Phieu xuat noi ro (co link) don ban goc');

// Giao một phần: A 4 / 6, B đủ 2
$luuPhieu($px1, [$PA => 4, $PB => 2]);
ok($dongCua($px1) == [$PA => 4.0, $PB => 2.0], 'Sua so luong giao mot phan (A 4/6)', json_encode($dongCua($px1)));
$get("goods-issues/post/$px1");
ok((int) $so('SELECT status FROM goods_issues WHERE id = ?', [$px1]) === 1, 'Ghi so phieu 1');
ok($ton($PA) == 6.0 && $ton($PB) == 3.0, 'Ton sau phieu 1: A 6, B 3', 'A ' . $ton($PA) . ' B ' . $ton($PB));

// ===========================================================================
section('Lan 2: chi con phan chua xuat; khong cho vuot');

$r = $get("quotations/xuat-kho/$bg");
$ds = $phieuCua($bg);
ok(count($ds) === 2, 'Lap them phieu thu 2');
$px2 = count($ds) === 2 ? (int) $ds[1]['id'] : 0;
ok($dongCua($px2) == [$PA => 2.0], 'Phieu 2 chi con A 2 (B da xuat du)', json_encode($dongCua($px2)));

$r = $luuPhieu($px2, [$PA => 3]);
ok($dongCua($px2) == [$PA => 2.0], 'Sua A len 3 (vuot phan con lai 2) -> bi chan, giu 2', json_encode($dongCua($px2)));
ok(mb_strpos($thongBao($r), 'còn') !== false, 'Bao loi noi so con lai');

$luuPhieu($px2, [$PA => 2, $PC => 1]);
ok($dongCua($px2) == [$PA => 2.0], 'Them hang KHONG co tren don -> bi chan', json_encode($dongCua($px2)));

$luuPhieu($px2, [$PA => 2, $PB => 1]);
ok($dongCua($px2) == [$PA => 2.0], 'Them B (da xuat du) -> bi chan', json_encode($dongCua($px2)));

/* Hai phiếu nháp cùng lúc: lập phiếu 3 bằng tay (vượt) rồi ghi sổ -> chặn ở bước ghi sổ */
$px3 = $ins('goods_issues', ['issue_no' => 'ZZXK-PX3', 'issue_type' => 'xuat_ban', 'warehouse_id' => $WH, 'issue_date' => $hom,
                             'reason' => 'ZZXK', 'total_amount' => 0, 'status' => 0, 'quotation_id' => $bg,
                             'garage_id' => $G1, 'create_at' => $bay]);
$ins('goods_issue_items', ['issue_id' => $px3, 'part_id' => $PA, 'quantity' => 2, 'unit_cost' => 0, 'amount' => 0]);
$get("goods-issues/post/$px2");
ok((int) $so('SELECT status FROM goods_issues WHERE id = ?', [$px2]) === 1, 'Ghi so phieu 2 (A 2)');
$r = $get("goods-issues/post/$px3");
ok((int) $so('SELECT status FROM goods_issues WHERE id = ?', [$px3]) === 0, 'Phieu nhap thu 3 vuot don -> KHONG ghi so duoc');
ok($ton($PA) == 4.0, 'Ton A = 4 (khong bi tru them)', 'A ' . $ton($PA));
$pdo->exec('DELETE FROM goods_issue_items WHERE issue_id = ' . $px3);
$pdo->exec('DELETE FROM goods_issues WHERE id = ' . $px3);

$r = $get("quotations/xuat-kho/$bg");
ok(count($phieuCua($bg)) === 2, 'Da xuat du don -> bam them khong lap phieu moi');
ok(mb_strpos($thongBao($r), 'đủ') !== false, 'Bao "da xuat du"');

$r = $get("quotations/edit/$bg");
foreach ($phieuCua($bg) as $p){
    ok(mb_strpos($r['body'], $p['issue_no']) !== false, 'Man don ban liet ke phieu ' . $p['issue_no']);
}

// ===========================================================================
section('Hoa don tu don da xuat du: KHONG tru kho lan 2, gia von van du');

$get("quotations/convert/$bg");
$hd = (int) $so('SELECT id FROM sales_invoices WHERE quotation_id = ?', [$bg]);
ok($hd > 0, 'Chuyen don thanh hoa don nhap');
$get("sales-invoices/post/$hd");
ok((int) $so('SELECT status FROM sales_invoices WHERE id = ?', [$hd]) === 1, 'Ghi so hoa don duoc (du ton kho khong con du cho ca don)');
ok($ton($PA) == 4.0 && $ton($PB) == 3.0, 'Ton KHONG doi sau khi ghi so hoa don: A 4, B 3', 'A ' . $ton($PA) . ' B ' . $ton($PB));
ok((int) $so("SELECT COUNT(*) FROM stock_cards WHERE doc_type = 'sale_invoice' AND doc_id = ?", [$hd]) === 0,
   'Hoa don khong sinh the kho nao (hang da xuat qua phieu)');
/* Giá vốn = A 6 x 100.000 + B 2 x 200.000 = 1.000.000; dịch vụ 0 */
ok(abs((float) $so('SELECT cost_amount FROM sales_invoices WHERE id = ?', [$hd]) - 1000000) < 0.01,
   'Gia von hoa don = gia von cac phieu xuat (1.000.000) — bao cao lai gop van dung',
   (string) $so('SELECT cost_amount FROM sales_invoices WHERE id = ?', [$hd]));

$r = $get("sales-invoices/edit/$hd");
ok(mb_strpos($r['body'], 'chỉ trừ kho phần chưa xuất') !== false, 'Man hoa don noi ro: chi tru kho phan chua xuat');

$r = $get("goods-issues/unpost/$px2");
ok((int) $so('SELECT status FROM goods_issues WHERE id = ?', [$px2]) === 1, 'Hoa don da ghi so -> KHONG huy ghi so phieu xuat cua don');
ok(mb_strpos($thongBao($r), 'hoá đơn') !== false, 'Bao ly do: hoa don cua don da ghi so');

// ===========================================================================
section('Hoa don tu don xuat MOT PHAN: chi tru kho phan con lai');

$bg2 = $donBan('ZZXK don 2', [$PA => 3]);
$pdo->prepare("UPDATE quotations SET status = 'accepted' WHERE id = ?")->execute([$bg2]);
$get("quotations/xuat-kho/$bg2");
$ds2 = $phieuCua($bg2);
$px4 = count($ds2) ? (int) $ds2[0]['id'] : 0;
$luuPhieu($px4, [$PA => 1]);
$get("goods-issues/post/$px4");
ok($ton($PA) == 3.0, 'Phieu xuat A 1 -> ton A 3', 'A ' . $ton($PA));

$get("quotations/convert/$bg2");
$hd2 = (int) $so('SELECT id FROM sales_invoices WHERE quotation_id = ?', [$bg2]);
$get("sales-invoices/post/$hd2");
ok((int) $so('SELECT status FROM sales_invoices WHERE id = ?', [$hd2]) === 1, 'Ghi so hoa don don 2');
ok($ton($PA) == 1.0, 'Hoa don chi tru 2 (= 3 tren don - 1 da xuat) -> ton A 1', 'A ' . $ton($PA));
$the = $mot("SELECT qty_out FROM stock_cards WHERE doc_type = 'sale_invoice' AND doc_id = ? AND part_id = ?", [$hd2, $PA]);
ok(!empty($the) && (float) $the['qty_out'] == 2.0, 'The kho cua hoa don ghi xuat 2', json_encode($the));
ok(abs((float) $so('SELECT cost_amount FROM sales_invoices WHERE id = ?', [$hd2]) - 300000) < 0.01,
   'Gia von hoa don = 1 x 100.000 (phieu) + 2 x 100.000 (kho) = 300.000',
   (string) $so('SELECT cost_amount FROM sales_invoices WHERE id = ?', [$hd2]));

$r = $get("quotations/xuat-kho/$bg2");
ok(count($phieuCua($bg2)) === 1, 'Hoa don cua don da ghi so -> khong lap them phieu xuat');

$get("sales-invoices/unpost/$hd2");
ok((int) $so('SELECT status FROM sales_invoices WHERE id = ?', [$hd2]) === 0, 'Huy ghi so hoa don don 2');
ok($ton($PA) == 3.0, 'Huy hoa don chi hoan 2 -> ton A 3', 'A ' . $ton($PA));
$get("goods-issues/unpost/$px4");
ok((int) $so('SELECT status FROM goods_issues WHERE id = ?', [$px4]) === 0, 'Hoa don da huy -> huy ghi so phieu xuat duoc');
ok($ton($PA) == 4.0, 'Ton A ve 4', 'A ' . $ton($PA));

// ===========================================================================
section('Khong xoa don dang co phieu xuat; cong ty khac khong dung duoc');

$get("quotations/delete/$bg");
ok((int) $so('SELECT COUNT(*) FROM quotations WHERE id = ?', [$bg]) === 1, 'Don co phieu xuat -> KHONG xoa duoc');

$jarSg = $dangNhap('chugara.sg@gara-mau.test');
$truoc = count($phieuCua($bg2));
$get("quotations/xuat-kho/$bg2", $jarSg);
ok(count($phieuCua($bg2)) === $truoc, 'Cong ty khac goi xuat-kho don cua Tan Phat -> khong lap phieu nao');

} finally {
    $donSach();
}

exit(summary());
