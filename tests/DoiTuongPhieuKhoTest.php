<?php
/**
 * Test ĐỐI TƯỢNG TRÊN PHIẾU XUẤT KHO / NHẬP KHO — chọn giống phiếu thu / chi.
 *
 * Chạy:  C:\xampp\php\php.exe tests\DoiTuongPhieuKhoTest.php
 *
 * Khách ghi 30/11/2026 (file Tracking, sheet tracking2, mục 4): "Phiếu xuất kho,
 * nhập kho có thêm chọn đối tượng giống thu /chi", kèm ảnh: ô "Đối tượng" của
 * phiếu xuất (chỉ tìm khách / NCC) nối sang khối của phiếu chi — ba nút chọn
 * "Khách hàng / Nhà cung cấp", "Nhân viên", "Khác (gõ tay)" và ô chọn bên dưới.
 *
 * Trước đây phiếu kho chỉ lưu `partner_id`; `partner_name` không có ô nào ghi
 * nên màn phiếu đã ghi sổ luôn in "Đối tượng: —". Nay lưu như phiếu thu / chi:
 * loại đối tượng (`dt_loai`), `partner_id` / `user_id`, và TÊN chụp lúc lập.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ===========================================================================
section('Migration + ma nguon');

$mg = glob($goc . 'database/migrations/*_000129_*.php');
ok(count($mg) === 1, 'Co dung mot migration 000129', 'Tim thay ' . count($mg));
$mgSrc = count($mg) === 1 ? file_get_contents($mg[0]) : '';
foreach (['goods_issues', 'goods_receipts', '`dt_loai`', '`user_id`'] as $chu){
    ok(strpos($mgSrc, $chu) !== false, "Migration nhac toi $chu");
}
ok(function_exists('o_doi_tuong_phieu_kho'), 'Co ham dung chung o_doi_tuong_phieu_kho() (mot cho, hai man)');
foreach (['goods-issues/add.php', 'goods-issues/edit.php', 'goods-receipts/add.php', 'goods-receipts/edit.php'] as $v){
    ok(strpos(file_get_contents($goc . 'app/views/admin/' . $v), 'o_doi_tuong_phieu_kho(') !== false, "$v dung o chon doi tuong chung");
}

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$coCot = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                            AND TABLE_NAME IN ('goods_issues', 'goods_receipts') AND COLUMN_NAME IN ('dt_loai', 'user_id')")->fetchColumn();
ok($coCot === 4, 'CSDL da co dt_loai + user_id o ca hai bang (da chay migration)', "co $coCot / 4");
if ($coCot !== 4){ echo "\n[DUNG] Chua chay migration 000129.\n"; exit(summary()); }

$so  = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); };
$mot = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetch(PDO::FETCH_ASSOC); };
$ins = function($bang, array $d) use ($pdo){
    $k = array_keys($d);
    $pdo->prepare("INSERT INTO `$bang` (`" . implode('`,`', $k) . "`) VALUES (" . rtrim(str_repeat('?,', count($k)), ',') . ")")
        ->execute(array_values($d));
    return (int) $pdo->lastInsertId();
};

$G1  = (int) $so("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'");
$WH  = (int) $so("SELECT id FROM warehouses WHERE garage_id = ? AND status = 1 ORDER BY is_default DESC, id ASC LIMIT 1", [$G1]);
$NV  = $mot("SELECT id, name FROM users WHERE garage_id = ? AND status = 1 ORDER BY id LIMIT 1", [$G1]);
/* Kho có khai vị trí thì mỗi dòng phiếu nhập BẮT BUỘC chọn vị trí (quy tắc có sẵn) */
$LOC = (int) $so("SELECT id FROM warehouse_locations WHERE warehouse_id = ? AND status = 1 ORDER BY id LIMIT 1", [$WH]);
$NVK = (int) $so("SELECT id FROM users WHERE email = 'chugara.sg@gara-mau.test'");      // nhân viên công ty KHÁC
$bay = date('Y-m-d H:i:s');
$hom = date('Y-m-d');

$donSach = function() use ($pdo){
    foreach (['goods_issues' => ['goods_issue_items', 'issue_id'], 'goods_receipts' => ['goods_receipt_items', 'receipt_id']] as $bang => $con){
        foreach ($pdo->query("SELECT id FROM `$bang` WHERE reason LIKE 'ZZDT%'")->fetchAll(PDO::FETCH_COLUMN) as $id){
            $pdo->exec("DELETE FROM `{$con[0]}` WHERE `{$con[1]}` = " . (int) $id);
            $pdo->exec("DELETE FROM `$bang` WHERE id = " . (int) $id);
        }
    }
    $pdo->exec("DELETE FROM partners WHERE code LIKE 'ZZDT-%'");
    $pdo->exec("DELETE FROM stocks WHERE part_id IN (SELECT id FROM parts WHERE code LIKE 'ZZDT-%')");
    $pdo->exec("DELETE FROM parts WHERE code LIKE 'ZZDT-%'");
};
$donSach();

$P  = $ins('parts', ['code' => 'ZZDT-P', 'name' => 'ZZDT Hang', 'slug' => 'zzdt-hang', 'item_type' => 'part', 'price' => 1000,
                     'status' => 1, 'show_on_web' => 0, 'create_at' => $bay]);
/* Từ 16/12/2026 phiếu xuất bị chặn ngay khi LƯU nếu tồn không đủ
   (ChanVuotTonKhoTest). Mặt hàng thử vừa tạo chưa từng nhập kho nên tồn 0 —
   phải mồi sẵn tồn, nếu không test này đỏ vì lý do chẳng liên quan gì tới
   việc nó đang gác (ô chọn đối tượng của phiếu kho). */
$ins('stocks', ['warehouse_id' => $WH, 'part_id' => $P, 'quantity' => 100,
                'avg_cost' => 1000, 'update_at' => $bay]);

$KH = $ins('partners', ['code' => 'ZZDT-KH', 'name' => 'ZZDT Khach Mot', 'type' => 'customer', 'status' => 1, 'sort_order' => 0,
                        'garage_id' => $G1, 'create_at' => $bay]);

// ===========================================================================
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
$jar = tempnam(sys_get_temp_dir(), 'zzdt');
$r = $http('GET', "$base/dang-nhap", $jar);
if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; $donSach(); exit(summary()); }
$http('POST', "$base/dang-nhap", $jar, ['_token' => $token($r['body']), 'email' => 'admin@gara-mau.test', 'password' => 'Gara@2026']);
$get  = function($u) use ($http, $base, $jar){ return $http('GET', "$base/admin/$u", $jar); };
$post = function($u, array $d) use ($http, $base, $jar, $token){
    $f = $http('GET', "$base/admin/$u", $jar);
    return $http('POST', "$base/admin/$u", $jar, array_merge(['_token' => $token($f['body'])], $d));
};
$idTu = function($loc){ return preg_match('~/edit/(\d+)~', $loc, $mm) ? (int) $mm[1] : 0; };

try {

foreach ([
    'goods-issues'   => ['bang' => 'goods_issues',   'ngay' => 'issue_date',   'loai' => 'xuat_khac'],
    'goods-receipts' => ['bang' => 'goods_receipts', 'ngay' => 'receipt_date', 'loai' => null],
] as $man => $c){
    section("$man — o chon doi tuong giong thu / chi");

    $r = $get("$man/add");
    ok($r['code'] === 200, "$man/add mo duoc", 'HTTP ' . $r['code']);
    foreach (['partner' => 'Khách hàng / Nhà cung cấp', 'user' => 'Nhân viên', 'khac' => 'Khác (gõ tay)'] as $k => $nhan){
        ok(preg_match('~name="dt_loai" value="' . $k . '"~', $r['body']) === 1 && mb_strpos($r['body'], $nhan) !== false,
           "$man: co lua chon \"$nhan\"");
    }
    ok(preg_match('~<select name="user_id"~', $r['body']) === 1, "$man: co o chon nhan vien");
    ok(!empty($NV) && strpos($r['body'], '<option value="' . (int) $NV['id'] . '"') !== false, "$man: nhan vien cua cong ty co trong o chon");
    ok($NVK <= 0 || strpos($r['body'], '<option value="' . $NVK . '"') === false, "$man: KHONG co nhan vien cong ty khac");

    // Loại phiếu của màn nhập lấy theo form (phiếu nhập có loại riêng)
    $loai = $c['loai'];
    if ($loai === null && preg_match('~<select name="type"[^>]*>\s*(?:<option[^>]*value=""[^>]*>[^<]*</option>\s*)?<option value="([a-z_]+)"~', $r['body'], $mm)) $loai = $mm[1];
    $chung = ['type' => $loai, 'warehouse_id' => $WH, $c['ngay'] => $hom, 'line_part' => [$P], 'line_qty' => [1],
              'line_price' => [1000], 'line_cost' => [1000], 'line_note' => ['']]
            + ($LOC > 0 ? ['line_loc_id' => [$LOC]] : []);

    // 1) Nhân viên
    $r = $post("$man/add", $chung + ['reason' => 'ZZDT nv', 'dt_loai' => 'user', 'user_id' => (int) $NV['id']]);
    $id = $idTu($r['loc']);
    $row = $id ? $mot("SELECT dt_loai, user_id, partner_id, partner_name FROM `{$c['bang']}` WHERE id = ?", [$id]) : [];
    ok($id > 0 && $row['dt_loai'] === 'user' && (int) $row['user_id'] === (int) $NV['id'] && $row['partner_id'] === null,
       "$man: luu doi tuong NHAN VIEN", json_encode($row) . ' ' . $r['loc']);
    ok(!empty($row) && $row['partner_name'] === $NV['name'], "$man: chup TEN nhan vien luc lap", json_encode($row));
    if ($id){
        $r = $get("$man/edit/$id");
        ok(preg_match('~name="dt_loai" value="user"\s+checked~', $r['body']) === 1, "$man: form sua chon san Nhan vien");
        ok(preg_match('~<option value="' . (int) $NV['id'] . '"\s+selected~', $r['body']) === 1, "$man: form sua chon san dung nhan vien");
    }

    // 2) Khác (gõ tay)
    $r = $post("$man/add", $chung + ['reason' => 'ZZDT khac', 'dt_loai' => 'khac', 'dt_ten' => 'ZZDT Anh Ba sua xe']);
    $id = $idTu($r['loc']);
    $row = $id ? $mot("SELECT dt_loai, user_id, partner_id, partner_name FROM `{$c['bang']}` WHERE id = ?", [$id]) : [];
    ok($id > 0 && $row['dt_loai'] === 'khac' && $row['partner_name'] === 'ZZDT Anh Ba sua xe'
       && $row['partner_id'] === null && $row['user_id'] === null,
       "$man: luu doi tuong KHAC (go tay)", json_encode($row));
    $truoc = (int) $so("SELECT COUNT(*) FROM `{$c['bang']}` WHERE reason LIKE 'ZZDT%'");
    $post("$man/add", $chung + ['reason' => 'ZZDT khac rong', 'dt_loai' => 'khac', 'dt_ten' => '  ']);
    ok((int) $so("SELECT COUNT(*) FROM `{$c['bang']}` WHERE reason LIKE 'ZZDT%'") === $truoc, "$man: Khac ma de trong ten -> khong luu");

    // 3) Khách hàng / NCC: chụp tên từ danh mục
    $r = $post("$man/add", $chung + ['reason' => 'ZZDT kh', 'dt_loai' => 'partner', 'partner_id' => $KH]);
    $id = $idTu($r['loc']);
    $row = $id ? $mot("SELECT dt_loai, user_id, partner_id, partner_name FROM `{$c['bang']}` WHERE id = ?", [$id]) : [];
    ok($id > 0 && $row['dt_loai'] === 'partner' && (int) $row['partner_id'] === $KH && $row['partner_name'] === 'ZZDT Khach Mot',
       "$man: luu KHACH HANG / NCC + chup ten", json_encode($row));

    // 4) Nhân viên của công ty khác -> không nhận
    if ($NVK > 0){
        $r = $post("$man/add", $chung + ['reason' => 'ZZDT nv khac', 'dt_loai' => 'user', 'user_id' => $NVK]);
        $id = $idTu($r['loc']);
        $row = $id ? $mot("SELECT user_id FROM `{$c['bang']}` WHERE id = ?", [$id]) : ['user_id' => null];
        ok((int) $row['user_id'] !== $NVK, "$man: gui id nhan vien CONG TY KHAC -> khong luu", json_encode($row));
    }

    // Danh sách hiện tên đối tượng gõ tay
    $r = $get($man);
    ok(mb_strpos($r['body'], 'ZZDT Anh Ba sua xe') !== false, "$man: danh sach hien ten doi tuong go tay");
}

} finally {
    $donSach();
}

exit(summary());
