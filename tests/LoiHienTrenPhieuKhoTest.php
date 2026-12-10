<?php
/**
 * Test LỖI GHI SỔ HIỆN NGAY TRÊN CHÍNH PHIẾU KHO.
 *
 * Chạy:  C:\xampp\php\php.exe tests\LoiHienTrenPhieuKhoTest.php
 *
 * Phát hiện 10/12/2026 lúc đổi các màn kho sang ô chọn trạng thái (mẫu EMB anh
 * gửi): chọn "Đã ghi sổ" ở một phiếu chưa có dòng hàng, controller báo lỗi
 * "Phiếu chưa có dòng hàng..." rồi quay về phiếu — nhưng edit() của Phiếu nhập,
 * Phiếu xuất, Điều chuyển, Kiểm kê KHÔNG đọc `msgError` ra view. Lỗi nằm chờ
 * trong phiên và hiện ở TRANG MỞ KẾ TIẾP (đã thấy nó hiện trên màn Đơn mua).
 * Người dùng chọn xong thấy ô chọn quay về "Nháp" mà không một lời giải thích.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$so  = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); };
$ins = function($bang, array $d) use ($pdo){
    $k = array_keys($d);
    $pdo->prepare("INSERT INTO `$bang` (`" . implode('`,`', $k) . "`) VALUES (" . rtrim(str_repeat('?,', count($k)), ',') . ")")
        ->execute(array_values($d));
    return (int) $pdo->lastInsertId();
};

$G1  = (int) $so("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'");
$khos = $pdo->query('SELECT id FROM warehouses WHERE garage_id = ' . $G1 . ' AND status = 1 ORDER BY is_default DESC, id ASC LIMIT 2')
            ->fetchAll(PDO::FETCH_COLUMN);
$WH  = (int) $khos[0];
$WH2 = isset($khos[1]) ? (int) $khos[1] : $WH;
$hom = date('Y-m-d');
$bay = date('Y-m-d H:i:s');

$donSach = function() use ($pdo){
    $pdo->exec("DELETE FROM goods_receipts WHERE receipt_no LIKE 'ZZLH-%'");
    $pdo->exec("DELETE FROM goods_issues WHERE issue_no LIKE 'ZZLH-%'");
    $pdo->exec("DELETE FROM warehouse_transfers WHERE transfer_no LIKE 'ZZLH-%'");
    $pdo->exec("DELETE FROM stock_takes WHERE take_no LIKE 'ZZLH-%'");
};
$donSach();

/* Bốn phiếu NHÁP, KHÔNG có dòng hàng nào */
$phieu = [
    'goods-receipts' => $ins('goods_receipts', ['receipt_no' => 'ZZLH-PN', 'warehouse_id' => $WH, 'receipt_date' => $hom,
                                                'status' => 0, 'garage_id' => $G1, 'create_at' => $bay]),
    'goods-issues'   => $ins('goods_issues', ['issue_no' => 'ZZLH-PX', 'warehouse_id' => $WH, 'issue_date' => $hom,
                                              'status' => 0, 'garage_id' => $G1, 'create_at' => $bay]),
    'transfers'      => $ins('warehouse_transfers', ['transfer_no' => 'ZZLH-CK', 'from_warehouse_id' => $WH, 'to_warehouse_id' => $WH2,
                                                     'transfer_date' => $hom, 'status' => 0, 'garage_id' => $G1, 'create_at' => $bay]),
    'stock-takes'    => $ins('stock_takes', ['take_no' => 'ZZLH-KK', 'warehouse_id' => $WH, 'take_date' => $hom,
                                             'status' => 0, 'garage_id' => $G1, 'create_at' => $bay]),
];

// ===========================================================================
section('HTTP — dang nhap');

$base = web_goc();
$http = function($url, $jar, $post = null){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 60]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $r = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs   = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    preg_match('~^Location:\s*(.+)$~im', substr((string) $r, 0, $hs), $mm);
    return ['code' => $code, 'loc' => isset($mm[1]) ? trim($mm[1]) : '', 'body' => substr((string) $r, $hs)];
};
$jar = tempnam(sys_get_temp_dir(), 'zzlh');
$r = $http("$base/dang-nhap", $jar);
if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; $donSach(); exit(summary()); }
preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
$http("$base/dang-nhap", $jar, ['_token' => isset($tk[1]) ? $tk[1] : '', 'email' => 'admin@gara-mau.test', 'password' => 'Gara@2026']);

try {

// ===========================================================================
section('Ghi so phieu rong -> loi hien NGAY tren chinh phieu');

foreach ($phieu as $man => $id){
    $r = $http("$base/admin/$man/post/$id", $jar);
    ok(preg_match('~/admin/' . preg_quote($man, '~') . '/edit/' . $id . '$~', $r['loc']) === 1,
       "$man: ghi so phieu rong -> quay ve chinh phieu", $r['loc']);
    $trang = html_entity_decode($http("$base/admin/$man/edit/$id", $jar)['body'], ENT_QUOTES, 'UTF-8');
    ok(mb_strpos($trang, 'chưa có dòng hàng') !== false, "$man: thong bao loi hien tren phieu");
    /* Lỗi đã hiện rồi thì không được nằm chờ sang trang sau */
    $sau = html_entity_decode($http("$base/admin/purchase-orders", $jar)['body'], ENT_QUOTES, 'UTF-8');
    ok(mb_strpos($sau, 'chưa có dòng hàng') === false, "$man: loi khong troi sang trang mo ke tiep");
}

} finally {
    $donSach();
}

exit(summary());
