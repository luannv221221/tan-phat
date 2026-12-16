<?php
/**
 * Test GHI SỔ PHIẾU THU / PHIẾU CHI.
 *
 * Chạy:  C:\xampp\php\php.exe tests\GhiSoPhieuThuChiTest.php
 *
 * Khách nhắn 16/12/2026 (anh chuyển lại kèm ảnh màn Sửa phiếu thu):
 *     "phiếu thu, chi mà không có ghi sổ là ăn cám luôn đấy em nhé"
 *     "chỉ ghi sổ mới được tính trừ, cộng công nợ"
 *
 * Trước đợt này phiếu thu / chi KHÔNG có nháp: lập xong là vào ngay sổ quỹ,
 * trừ ngay công nợ, cộng ngay "đã thu" của đơn bán. Kế toán không có chỗ
 * dừng để soát trước khi số liệu động vào sổ.
 *
 * BA TRẠNG THÁI kể từ 16/12/2026:
 *     Nháp      posted = 0, status = 1   — sửa thoải mái, KHÔNG vào sổ
 *     Đã ghi sổ posted = 1, status = 1   — vào sổ, khoá sửa
 *     Đã huỷ    status = 0               — không vào sổ (như trước)
 *
 * NĂM ĐIỀU TEST NÀY GÁC:
 *   1. Phiếu mới lập là NHÁP, không vào sổ quỹ / công nợ / đã thu của đơn.
 *   2. Ghi sổ xong mới vào sổ; huỷ ghi sổ thì rút khỏi sổ.
 *   3. Phiếu đã ghi sổ KHÔNG sửa được (phải huỷ ghi sổ trước) — số đã vào sổ
 *      mà đổi sau lưng thì báo cáo hôm qua khác hôm nay.
 *   4. Màn sửa có đủ ba nút cạnh nhau: Lưu, Ghi sổ / Huỷ ghi sổ.
 *   5. DỮ LIỆU CŨ: mọi phiếu có trước đợt này phải là ĐÃ GHI SỔ — khách đang
 *      nhập liệu thật trên máy chủ, phiếu cũ mà rơi về nháp là sổ quỹ và công
 *      nợ của họ sai ngay hôm nâng cấp.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

$pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
               _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                              PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// ===========================================================================
section('CSDL: cot `posted`');

$cot = [];
foreach ($pdo->query('SHOW COLUMNS FROM `acc_vouchers`') as $r) $cot[$r['Field']] = $r;

ok(isset($cot['posted']), 'acc_vouchers co cot `posted`');

if (!isset($cot['posted'])){
    echo "  -> Chua chay migration 000134, bo qua phan con lai.\n";
    exit(summary());
    return;
}

ok((string) $cot['posted']['Default'] === '0',
   'Mac dinh `posted` = 0 (phieu moi la NHAP)', var_export($cot['posted']['Default'], true));

/* Điều 5: phiếu cũ phải là đã ghi sổ. Migration chạy trên CSDL local này rồi,
   nên mọi phiếu lập TRƯỚC hôm nay mà còn hiệu lực phải có posted = 1. */
$cu = $pdo->query("SELECT COUNT(*) AS `c` FROM `acc_vouchers`
                    WHERE `status` = 1 AND `posted` = 0 AND DATE(`create_at`) < CURDATE()")->fetch();
ok((int) $cu['c'] === 0,
   'Phieu cu (truoc hom nay) deu da ghi so — migration khong lam sai so lieu dang chay',
   $cu['c'] . ' phieu cu bi roi ve nhap');

// ===========================================================================
section('Model: chi phieu DA GHI SO moi vao so');

$mAcc = codeOnly($goc . 'app/models/AccVouchersModel.php');
$mSo  = codeOnly($goc . 'app/models/SoQuyModel.php');

foreach (['daThuTheoDon' => 'da thu cua don ban',
          'tongTheoDoiTuong' => 'cong no theo doi tuong'] as $ham => $y){
    $i = strpos($mAcc, 'function ' . $ham);
    $doan = $i === false ? '' : substr($mAcc, $i, 700);
    ok($i !== false && strpos($doan, '`posted` = 1') !== false, "AccVouchersModel::$ham() loc posted = 1 ($y)");
}
ok(substr_count($mAcc, '`posted` = 1') >= 4, 'Ca 4 ham tinh tien cua AccVouchersModel loc posted',
   'moi co ' . substr_count($mAcc, '`posted` = 1'));
ok(substr_count($mSo, '`posted` = 1') >= 2, 'SoQuyModel loc posted ca dau ky lan trong ky',
   'moi co ' . substr_count($mSo, '`posted` = 1'));

// ===========================================================================
section('Du lieu mau (tien to ZZGS)');

$so  = function($sql, $p = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchColumn(); };
$ins = function($bang, array $d) use ($pdo){
    $k = array_keys($d);
    $pdo->prepare("INSERT INTO `$bang` (`" . implode('`,`', $k) . "`) VALUES (" . rtrim(str_repeat('?,', count($k)), ',') . ")")
        ->execute(array_values($d));
    return (int) $pdo->lastInsertId();
};
$donSach = function() use ($pdo){ $pdo->exec("DELETE FROM acc_vouchers WHERE voucher_no LIKE 'ZZGS-%'"); };
$donSach();

$G1  = (int) $so("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'");
$bay = date('Y-m-d H:i:s');
$hom = date('Y-m-d');
ok($G1 > 0, 'Co tai khoan thu admin@gara-mau.test');
if ($G1 <= 0){ exit(summary()); }

// ===========================================================================
section('HTTP — dang nhap');

$base = web_goc();
$http = function($url, $jar, $post = null){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 60]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $b = curl_exec($ch);
    $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $c, 'body' => (string) $b];
};
$jar = tempnam(sys_get_temp_dir(), 'zzgs');
$r = $http("$base/dang-nhap", $jar);
if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; $donSach(); @unlink($jar); exit(summary()); }
preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
$http("$base/dang-nhap", $jar, ['_token' => $tk[1] ?? '', 'email' => 'admin@gara-mau.test', 'password' => $mk[1] ?? '']);
$get = function($u) use ($http, $base, $jar){ return $http("$base/admin/$u", $jar); };
$chu = function($h){ return trim(preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($h), ENT_QUOTES, 'UTF-8'))); };

try {

// ===========================================================================
section('Man sua: ba nut canh nhau, huy hieu trang thai');

$pt = $ins('acc_vouchers', ['voucher_no' => 'ZZGS-PT1', 'loai' => 'thu', 'voucher_date' => $hom,
                            'dt_loai' => 'khac', 'dt_ten' => 'ZZGS Nguoi nop', 'amount' => 500000,
                            'status' => 1, 'posted' => 0, 'garage_id' => $G1, 'create_at' => $bay]);

$r = $get("phieu-thu/edit/$pt");
ok($r['code'] === 200, 'Mo phieu thu nhap', (string) $r['code']);
$t = $chu($r['body']);
ok(mb_strpos($t, 'Nháp') !== false, 'Phieu moi lap: huy hieu "Nhap"');
ok(mb_strpos($t, 'Lưu phiếu') !== false, 'Nhap: con nut Luu phieu');
ok(strpos($r['body'], "phieu-thu/ghi-so/$pt") !== false, 'Nhap: co nut Ghi so');
ok(mb_strpos($t, 'Ghi sổ') !== false, 'Nhap: nut ghi dung chu "Ghi so"');
ok(strpos($r['body'], "phieu-thu/huy/$pt") !== false, 'Nhap: van co nut Huy phieu');

// ===========================================================================
section('Ghi so roi moi vao so quy / cong no');

$tongTruoc = (float) $so("SELECT COALESCE(SUM(amount),0) FROM acc_vouchers
                           WHERE garage_id = ? AND loai = 'thu' AND status = 1 AND posted = 1
                             AND voucher_date = ?", [$G1, $hom]);

$get("phieu-thu/ghi-so/$pt");
$sau = $so('SELECT posted FROM acc_vouchers WHERE id = ?', [$pt]);
ok((int) $sau === 1, 'Bam Ghi so -> posted = 1', 'posted=' . var_export($sau, true));

$tongSau = (float) $so("SELECT COALESCE(SUM(amount),0) FROM acc_vouchers
                         WHERE garage_id = ? AND loai = 'thu' AND status = 1 AND posted = 1
                           AND voucher_date = ?", [$G1, $hom]);
ok(abs(($tongSau - $tongTruoc) - 500000) < 0.01,
   'Ghi so xong thi 500.000 moi vao tong cua so', 'chenh ' . ($tongSau - $tongTruoc));

$r = $get("phieu-thu/edit/$pt");
$t = $chu($r['body']);
ok(mb_strpos($t, 'Đã ghi sổ') !== false, 'Da ghi so: huy hieu "Da ghi so"');
ok(mb_strpos($t, 'Lưu phiếu') === false, 'Da ghi so: KHONG con nut Luu (phai huy ghi so truoc moi sua)');
ok(mb_strpos($t, 'Huỷ ghi sổ') !== false, 'Da ghi so: nut doi thanh "Huy ghi so"');

// ===========================================================================
section('Phieu da ghi so khong sua duoc');

$r  = $get("phieu-thu/edit/$pt");
preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk2);
$http("$base/admin/phieu-thu/edit/$pt", $jar, [
    '_token' => $tk2[1] ?? '', 'voucher_no' => 'ZZGS-PT1', 'voucher_date' => $hom,
    'dt_loai' => 'khac', 'dt_ten' => 'DOI TRON', 'amount' => '999000', 'ly_do' => 'doi len',
]);
$tien = (float) $so('SELECT amount FROM acc_vouchers WHERE id = ?', [$pt]);
ok(abs($tien - 500000) < 0.01, 'POST sua phieu da ghi so: so tien KHONG doi', 'amount=' . $tien);

// ===========================================================================
section('Huy ghi so -> ve nhap, rut khoi so');

$get("phieu-thu/ghi-so/$pt");
ok((int) $so('SELECT posted FROM acc_vouchers WHERE id = ?', [$pt]) === 0, 'Huy ghi so -> posted = 0');
$r = $get("phieu-thu/edit/$pt");
ok(mb_strpos($chu($r['body']), 'Lưu phiếu') !== false, 'Ve nhap thi sua duoc tro lai');

// ===========================================================================
section('Danh sach: nhan "nhap" + loc theo ghi so');

$r = $get('phieu-thu');
ok(strpos($r['body'], 'ZZGS-PT1') !== false, 'Phieu nhap van hien trong danh sach');
ok(mb_strpos($chu($r['body']), 'nháp') !== false, 'Danh sach danh dau phieu "nhap"');

$r = $get('phieu-thu?status=daghiso');
ok(strpos($r['body'], 'ZZGS-PT1') === false, 'Loc "Da ghi so" thi khong con phieu nhap');
$r = $get('phieu-thu?status=nhap');
ok(strpos($r['body'], 'ZZGS-PT1') !== false, 'Loc "Nhap" thi thay dung phieu nhap');

// ===========================================================================
section('Phieu chi dung chung duong');

$pc = $ins('acc_vouchers', ['voucher_no' => 'ZZGS-PC1', 'loai' => 'chi', 'voucher_date' => $hom,
                            'dt_loai' => 'khac', 'dt_ten' => 'ZZGS Nguoi nhan', 'amount' => 300000,
                            'status' => 1, 'posted' => 0, 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("phieu-chi/edit/$pc");
ok($r['code'] === 200 && strpos($r['body'], "phieu-chi/ghi-so/$pc") !== false,
   'Phieu chi: co nut Ghi so dung duong phieu-chi');
$get("phieu-chi/ghi-so/$pc");
ok((int) $so('SELECT posted FROM acc_vouchers WHERE id = ?', [$pc]) === 1, 'Phieu chi ghi so duoc');

} finally {
    $donSach();
    @unlink($jar);
}

exit(summary());
