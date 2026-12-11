<?php
/**
 * Test NÚT + THÊM KHÁCH NHANH ngay trên màn tạo đơn.
 *
 * Chạy:  C:\xampp\php\php.exe tests\ThemKhachNhanhTest.php
 *
 * Anh nhắn 11/12/2026: "cho anh thêm nhanh phần khách hàng ở mục tạo đơn".
 * Trước đó ô Khách hàng ở Đơn bán chỉ CHỌN được: khách mới tới quầy thì phải bỏ
 * dở đơn, sang CSKH › Khách hàng thêm, rồi quay lại lập từ đầu. Luật "chọn từ danh
 * mục, kèm nút + thêm nhanh" (CLAUDE.md) đã có cho hãng / model / đơn vị... nhưng
 * chưa có cho khách — khách cần họ tên + SĐT nên không dùng chung được hộp "chỉ
 * có tên" của danh mục.
 *
 * ĐIỀU TEST NÀY GÁC:
 *   1. Nút + nằm cạnh ô khách ở mọi màn chứng từ có ô chọn khách.
 *   2. Đường thêm (POST admin/them-nhanh/khach) kiểm như màn Khách hàng: họ tên,
 *      ít nhất SĐT hoặc email, SĐT hợp lệ, mã tự cấp KH-xxxx, đúng công ty.
 *   3. TRÙNG SỐ ĐIỆN THOẠI không lẳng lặng tạo người thứ hai: trả về khách cũ
 *      để chọn lại; muốn tạo hẳn hồ sơ mới thì phải xác nhận.
 *   4. Không có quyền thêm khách thì nút + không thành đường vòng qua phân quyền.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ===========================================================================
section('Ma nguon: helper, route, 8 man co o chon khach');

$fn = codeOnly($goc . 'app/helpers/functions.php');
ok(strpos($fn, 'function nut_them_khach(') !== false, 'Co helper nut_them_khach()');
ok(strpos(file_get_contents($goc . 'routes/web.php'), "'them-nhanh/khach'") !== false
   || strpos(file_get_contents($goc . 'routes/web.php'), '"them-nhanh/khach"') !== false, 'Co route POST them-nhanh/khach');
ok(is_file($goc . 'public/assets/js/them-khach-nhanh.js'), 'Co file public/assets/js/them-khach-nhanh.js');

$man = [
    'quotations/add'     => 'customer_id', 'quotations/edit'     => 'customer_id',
    'sales-invoices/add' => 'customer_id', 'sales-invoices/edit' => 'customer_id',
    'warranty/add'       => 'partner_id',  'warranty/edit'       => 'partner_id',
    'vehicles/add'       => 'partner_id',  'vehicles/edit'       => 'partner_id',
];
foreach ($man as $v => $o){
    $src = file_get_contents($goc . "app/views/admin/$v.php");
    ok(preg_match("~nut_them_khach\(\s*'" . $o . "'~", $src) === 1, "$v: o '$o' co nut + them khach");
    ok(strpos($src, 'them-khach-nhanh.js') !== false, "$v: nap them-khach-nhanh.js");
}

/* Ô tìm (js-search) phải hiện tên khách vừa thêm: chọn bằng mã (JS) chứ không
   bấm vào danh sách thì trước đây ô gõ vẫn trống. */
$adm = file_get_contents($goc . 'public/assets/js/admin.js');
ok(strpos($adm, "select.addEventListener('change', showSelected)") !== false,
   'O tim js-search cap nhat chu khi select doi gia tri bang JS');

// ===========================================================================
try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$so = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); };
$dong = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetch(); };
$donSach = function() use ($pdo){ $pdo->exec("DELETE FROM partners WHERE name LIKE 'ZZTK %'"); };
$donSach();

$G1 = (int) $so("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'");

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
    return ['code' => $code, 'body' => substr((string) $r, $hs)];
};
$dangNhap = function($email) use ($http, $base){
    $jar = tempnam(sys_get_temp_dir(), 'zztk');
    $r = $http("$base/dang-nhap", $jar);
    if ($r['code'] === 0) return [null, null];
    preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
    $http("$base/dang-nhap", $jar, ['_token' => isset($tk[1]) ? $tk[1] : '', 'email' => $email, 'password' => 'Gara@2026']);
    $trang = $http("$base/admin/vehicles/add", $jar)['body'];
    preg_match('~name="_token"[^>]*value="([^"]+)"~', $trang, $tk);
    return [$jar, isset($tk[1]) ? $tk[1] : ''];
};
$them = function($jar, $token, array $f) use ($http, $base){
    $r = $http("$base/admin/them-nhanh/khach", $jar, $f + ['_token' => $token]);
    $j = json_decode($r['body'], true);
    return is_array($j) ? $j : ['ok' => false, 'loi' => 'KHONG PHAI JSON: HTTP ' . $r['code'] . ' ' . substr(strip_tags($r['body']), 0, 120)];
};

list($jar, $token) = $dangNhap('admin@gara-mau.test');
if ($jar === null){ echo "\n[SKIP] Apache khong chay.\n"; exit(summary()); }

$quyenCu = [];
try {

// ===========================================================================
section('HTTP — nut + hien tren man tao don');

$trang = $http("$base/admin/quotations/add", $jar)['body'];
ok(strpos($trang, 'data-them-khach') !== false, 'Tao don ban: co nut + them khach');
ok(strpos($trang, 'them-khach-nhanh.js') !== false, 'Tao don ban: nap them-khach-nhanh.js');
ok(strpos($trang, '/admin/them-nhanh/khach') !== false, 'Nut tro dung duong /admin/them-nhanh/khach');

// ===========================================================================
section('HTTP — them khach: kiem nhu man Khach hang');

$sdt = '09' . str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);

$kq = $them($jar, $token, ['ten' => '', 'sdt' => $sdt]);
ok(empty($kq['ok']) && mb_stripos((string) @$kq['loi'], 'họ tên') !== false, 'Thieu ho ten -> bao loi', json_encode($kq, JSON_UNESCAPED_UNICODE));

$kq = $them($jar, $token, ['ten' => 'ZZTK Khong lien lac', 'sdt' => '', 'email' => '']);
ok(empty($kq['ok']) && mb_stripos((string) @$kq['loi'], 'điện thoại') !== false, 'Khong SDT lan email -> bao loi', json_encode($kq, JSON_UNESCAPED_UNICODE));

$kq = $them($jar, $token, ['ten' => 'ZZTK So sai', 'sdt' => '123']);
ok(empty($kq['ok']) && mb_stripos((string) @$kq['loi'], 'không hợp lệ') !== false, 'SDT sai -> bao loi', json_encode($kq, JSON_UNESCAPED_UNICODE));

$kq = $them($jar, $token, ['ten' => 'ZZTK Email sai', 'sdt' => '', 'email' => 'abc@']);
ok(empty($kq['ok']) && mb_stripos((string) @$kq['loi'], 'email') !== false, 'Email sai -> bao loi', json_encode($kq, JSON_UNESCAPED_UNICODE));

$kq = $them($jar, $token, ['ten' => '  ZZTK Anh Nam  ', 'sdt' => $sdt, 'email' => '']);
ok(!empty($kq['ok']) && (int) @$kq['c'] > 0, 'Them khach hop le -> ok + id', json_encode($kq, JSON_UNESCAPED_UNICODE));
$id1 = (int) @$kq['c'];
$r1  = $id1 ? $dong('SELECT * FROM partners WHERE id = ?', [$id1]) : [];
ok(!empty($r1) && $r1['name'] === 'ZZTK Anh Nam', 'Luu ho ten da cat khoang trang');
ok(!empty($r1) && $r1['phone'] === $sdt, 'Luu so dien thoai');
ok(!empty($r1) && preg_match('~^KH-\d{4,}$~', $r1['code']) === 1, 'Ma tu cap KH-xxxx', isset($r1['code']) ? $r1['code'] : '');
ok(!empty($r1) && $r1['type'] === 'customer' && (int) $r1['status'] === 1, 'Loai khach hang, dang dung');
ok(!empty($r1) && (int) $r1['garage_id'] === $G1, 'Thuoc dung cong ty cua nguoi them');
ok(!empty($r1) && (string) @$kq['n'] === $r1['code'] . ' - ' . $r1['name'], 'Tra ve chu hien trong o chon: "<ma> - <ten>"', (string) @$kq['n']);

$trang = $http("$base/admin/quotations/add", $jar)['body'];
ok($id1 && strpos($trang, 'value="' . $id1 . '"') !== false, 'Khach vua them co trong o chon khach cua don ban');

// ===========================================================================
section('HTTP — trung so dien thoai: dung lai khach cu');

$kq = $them($jar, $token, ['ten' => 'ZZTK Chi Lan', 'sdt' => $sdt]);
ok(empty($kq['ok']) && (int) @$kq['trung']['c'] === $id1, 'Trung SDT -> khong tao, tra ve khach cu de chon', json_encode($kq, JSON_UNESCAPED_UNICODE));
ok(isset($kq['trung']['n']) && strpos($kq['trung']['n'], 'ZZTK Anh Nam') !== false, 'Kem ten khach cu');
ok((int) $so("SELECT COUNT(*) FROM partners WHERE phone = ? AND garage_id = ?", [$sdt, $G1]) === 1, 'CSDL van chi mot khach so nay');

$kq = $them($jar, $token, ['ten' => 'ZZTK Chi Lan', 'sdt' => $sdt, 'xac_nhan_trung' => '1']);
ok(!empty($kq['ok']) && (int) @$kq['c'] > 0 && (int) $kq['c'] !== $id1, 'Xac nhan van tao -> tao ho so moi (vo chong dung chung so)');

// ===========================================================================
section('HTTP — bao ve');

$r = $http("$base/admin/them-nhanh/khach", $jar, ['ten' => 'ZZTK Khong token', 'sdt' => '0987654321']);
ok((int) $so("SELECT COUNT(*) FROM partners WHERE name = 'ZZTK Khong token'") === 0, 'Thieu _token (CSRF) -> khong ghi');

/* Không có quyền THÊM ở màn Khách hàng lẫn Đối tượng: gỡ tạm quyền của nhóm
   Staff (covan.sg), trả lại trong finally. */
$gStaff = (int) $so("SELECT group_id FROM users WHERE email = 'covan.sg@gara-mau.test'");
$mods   = $pdo->query("SELECT id FROM modules WHERE link IN ('customers','partners')")->fetchAll(PDO::FETCH_COLUMN);
if ($gStaff && $mods){
    $in = implode(',', array_map('intval', $mods));
    $quyenCu = $pdo->query("SELECT * FROM permissions WHERE group_id = $gStaff AND module_id IN ($in) AND role = 'add'")->fetchAll();
    $pdo->exec("DELETE FROM permissions WHERE group_id = $gStaff AND module_id IN ($in) AND role = 'add'");
    list($jarS, $tokS) = $dangNhap('covan.sg@gara-mau.test');
    $kq = $them($jarS, $tokS, ['ten' => 'ZZTK Khong quyen', 'sdt' => '0987654322']);
    ok(empty($kq['ok']) && mb_stripos((string) @$kq['loi'], 'quyền') !== false, 'Khong co quyen them khach -> bi chan', json_encode($kq, JSON_UNESCAPED_UNICODE));
    ok((int) $so("SELECT COUNT(*) FROM partners WHERE name = 'ZZTK Khong quyen'") === 0, 'Va khong ghi gi vao CSDL');
    $trang = $http("$base/admin/vehicles/add", $jarS)['body'];
    ok(strpos($trang, 'data-them-khach') === false, 'Khong co quyen thi khong ve nut + (man Xe)');
}

} finally {
    foreach ($quyenCu as $q){
        $k = array_keys($q);
        $pdo->prepare('INSERT INTO permissions (`' . implode('`,`', $k) . '`) VALUES (' . rtrim(str_repeat('?,', count($k)), ',') . ')')
            ->execute(array_values($q));
    }
    $donSach();
}

exit(summary());
