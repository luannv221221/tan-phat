<?php
/**
 * Test TÊN MIỀN etek.ai.vn trên CSDL THẬT (máy local) + HTTP + mở công ty mới.
 *
 * Chạy:  C:\xampp\php\php.exe tests\TenMienEtekAiVnThatTest.php
 *
 * Anh nhắn 10/12/2026: "anh dùng cái tên miền etek.ai.vn thay cái cũ cho dễ gõ
 * hơn, em add vào giúp anh nhé, anh đã trỏ sang IP bên em rồi". Đo từ ngoài
 * cùng ngày: http://etek.ai.vn/ ra 404 "Không tìm thấy công ty" — đường đã thông,
 * chỉ thiếu khai báo.
 *
 * Logic từng ca lẻ ở TenMienEtekAiVnTest (SQLite). File này gác:
 *   1. Sau 000131: etek.ai.vn / www / <mã>.etek.ai.vn vào đúng công ty qua HTTP
 *      thật; host lạ vẫn 404; tên chính KHÔNG đổi; công ty mở mới có thêm
 *      <mã>.etek.ai.vn (nhờ cacDuoiPhu, không phải sửa code).
 *   2. 000132 chạy rồi gỡ ngay trên CSDL thật: tên miền gốc thành etek.ai.vn,
 *      công ty mở mới nhận CHÍNH <mã>.etek.ai.vn, tên cũ vẫn vào được; gỡ xong
 *      mọi thứ về đúng như trước (CSDL local dùng chung — không để lại dấu).
 *   3. Hai cửa thoát vẫn nguyên: host nội bộ (localhost, *.test) và bảng rỗng.
 *   4. Có tài liệu triển khai cho anh, đúng thứ tự.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/models/GarageDomainsModel.php';
require_once __DIR__ . '/../app/models/MoGaraModel.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc  = __DIR__ . '/../';
$base = web_goc();

// ---------------------------------------------------------------------------
section('Tai lieu trien khai cho anh');

$fDoc = $goc . 'deploy/TEN-MIEN-ETEK-AI-VN.md';
ok(is_file($fDoc), 'Co deploy/TEN-MIEN-ETEK-AI-VN.md');
$doc = is_file($fDoc) ? file_get_contents($fDoc) : '';
$viTri = function($s) use ($doc){ $p = strpos($doc, $s); return $p === false ? -1 : $p; };
foreach (['*.etek.ai.vn', 'ServerAlias', 'httpd.exe -t',
          'git checkout origin/ban-giao-khach -- database/migrations core/Migrator.php core/Migration.php migrate.php',
          'migrate.php status', 'git pull --ff-only origin ban-giao-khach', '_acme-challenge.etek.ai.vn',
          'auth.acme-dns.io', 'nslookup', 'openssl', 's_client', 'migrate.php chay 000132', 'migrate.php rollback 000132',
          '000123'] as $can){
    ok($viTri($can) >= 0, "Tai lieu co `$can`");
}
$thuTu = [$viTri('## Bước 1 — DNS'), $viTri('## Bước 2 — Apache'), $viTri('## Bước 3 — Chạy migration 000131'),
          $viTri('## Bước 4 — SSL'), $viTri('## Bước 5 — Đo'), $viTri('## Bước 6 — Đổi tên chính')];
$dungThuTu = !in_array(-1, $thuTu, true);
for ($i = 1; $i < count($thuTu); $i++) if ($thuTu[$i] <= $thuTu[$i - 1]) $dungThuTu = false;
ok($dungThuTu, 'Thu tu: DNS -> Apache -> 000131 -> SSL -> do kiem -> 000132', json_encode($thuTu));
ok($viTri('migrate.php chay 000132') > $viTri('## Bước 6'), 'Lenh chay 000132 chi nam o buoc cuoi');
$trangThai = (string) @file_get_contents($goc . 'docs/BAN-GIAO-TRANG-THAI.md');
$dau4 = (int) strpos($trangThai, '## 4.');
$muc4 = (string) substr($trangThai, $dau4, max(0, (int) strpos($trangThai, '## 5.', $dau4) - $dau4));
ok(strpos($muc4, 'TEN-MIEN-ETEK-AI-VN.md') !== false, 'docs/BAN-GIAO-TRANG-THAI.md muc 4 tro toi tai lieu moi');
$vTm = file_get_contents($goc . 'app/views/admin/garages/ten-mien.php');
ok(strpos($vTm, 'TEN-MIEN-ETEK-AI-VN.md') !== false, 'Man Ten mien chi sang tai lieu moi (chung chi wildcard)');

// ---------------------------------------------------------------------------
try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$f131 = glob($goc . 'database/migrations/*_000131_*.php');
$f132 = glob($goc . 'database/migrations/*_000132_*.php');
ok(count($f131) === 1 && count($f132) === 1, 'Co migration 000131 + 000132');
if (count($f131) !== 1 || count($f132) !== 1) exit(summary());

$tong = $pdo->query("SELECT id, code FROM garages WHERE is_master = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (empty($tong) || (int) $pdo->query('SELECT COUNT(*) FROM garage_domains WHERE garage_id = ' . (int) $tong['id'])->fetchColumn() === 0){
    echo "\n[SKIP] Cong ty tong chua co ten mien nao (ban cai chua bat ten mien).\n"; exit(summary());
}
$maTong = slugify($tong['code']);
$D = new GarageDomainsModel();
$M = new MoGaraModel();
$db = new App\core\Database();

$chay = function($file, $ham, $tay = false) use ($db){
    $m = require $file;
    $m->setDb($db);
    if ($tay) $m->dangChayTay = true;
    ob_start(); $loi = '';
    try { $m->$ham(); } catch (\Throwable $e){ $loi = $e->getMessage(); }
    ob_end_clean();
    return $loi;
};
$chinhCua = function($gid) use ($pdo){
    $st = $pdo->prepare('SELECT host FROM garage_domains WHERE garage_id = ? AND is_primary = 1');
    $st->execute([(int) $gid]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
};
/* Bỏ các host có "zz": công ty / host thử của MỌI file test (ZZEA ở đây, ZZGA, ZZMG,
   ZZTM... ở file khác). CSDL local dùng chung — file test khác chạy cùng lúc thêm /
   xoá host của nó giữa chừng thì không được tính là 000132 làm lệch. */
$chup = function() use ($pdo){
    return $pdo->query("SELECT host, CONCAT(garage_id, '/', is_primary, '/', status) FROM garage_domains
                         WHERE host NOT LIKE '%zz%' ORDER BY host")->fetchAll(PDO::FETCH_KEY_PAIR);
};
$ghiChu132 = function() use ($pdo){
    return $pdo->query("SELECT svalue FROM site_settings WHERE skey = 'ten_mien_chinh_truoc_000132'")->fetchColumn();
};
$da132 = $ghiChu132() !== false;     // ai đó đã chạy tay 000132 trên máy này
if ($da132) echo "  (000132 dang chay tren may nay — bo qua cac khang dinh 'ten chinh chua doi')\n";

// Dọn công ty thử của lần chạy trước (nếu lần đó chết giữa chừng)
$donCongTy = function($x) use ($pdo){
    $x = (int) $x;
    foreach (['garage_domains', 'garage_settings', 'customer_groups', 'warehouses', 'users'] as $b) $pdo->exec("DELETE FROM $b WHERE garage_id = $x");
    foreach ($pdo->query("SELECT id FROM `groups` WHERE garage_id = $x")->fetchAll(PDO::FETCH_COLUMN) as $n) $pdo->exec('DELETE FROM permissions WHERE group_id = ' . (int) $n);
    $pdo->exec("DELETE FROM `groups` WHERE garage_id = $x");
    $pdo->exec("DELETE FROM garages WHERE id = $x");
};
foreach ($pdo->query("SELECT id FROM garages WHERE code LIKE 'ZZEA%'")->fetchAll(PDO::FETCH_COLUMN) as $x) $donCongTy($x);
$pdo->exec("DELETE FROM garage_domains WHERE host LIKE 'zzea%'");
$taoCongTy = function($ma) use ($pdo, $donCongTy){
    $pdo->prepare("INSERT INTO garages (code, name, is_master, status, sort_order, create_at) VALUES (?, ?, 0, 1, 99, NOW())")
        ->execute([$ma, 'ZZ Cong ty ' . $ma]);
    $idMoi = (int) $pdo->lastInsertId();
    register_shutdown_function(function() use ($donCongTy, $idMoi){ $donCongTy($idMoi); });
    return $idMoi;
};

// ---------------------------------------------------------------------------
section('000131: khai them, khong doi ten chinh');

$truoc = $chup();
/* Máy chưa chạy `php migrate.php` thì chạy up() thay (như TenMienEteksoftsTest). Đã chạy
   rồi thì KHÔNG gọi lại: CSDL dùng chung, lúc này có thể đang có công ty thử của test
   khác (ZZGA...) — gọi lại là khai thêm tên cho chúng. Chạy lại không sinh trùng: đã
   gác ở TenMienEtekAiVnTest. */
$st = $pdo->prepare('SELECT COUNT(*) FROM migrations WHERE migration = ?');
$st->execute([basename($f131[0], '.php')]);
$loi = (int) $st->fetchColumn() > 0 ? '' : $chay($f131[0], 'up');
ok($loi === '', '000131 da chay (migrate.php) hoac up() khong loi', $loi);

$r = $D->theoHost('etek.ai.vn');
ok(!empty($r) && (int) $r['is_master'] === 1, 'etek.ai.vn ra CONG TY TONG');
$r = $D->theoHost('www.etek.ai.vn');
ok(!empty($r) && (int) $r['is_master'] === 1, 'www.etek.ai.vn tu khop (chuanHoaHost bo www.) — khong can dong rieng');
ok(empty($pdo->query("SELECT id FROM garage_domains WHERE host = 'www.etek.ai.vn'")->fetch()), 'Khong co dong rieng cho www.etek.ai.vn');
$r = $D->theoHost('WWW.Etek.AI.vn:443');
ok(!empty($r) && (int) $r['is_master'] === 1, 'Viet hoa + cong + www van khop');
foreach ($pdo->query("SELECT id, code FROM garages WHERE status = 1 AND code NOT LIKE 'ZZ%'")->fetchAll(PDO::FETCH_ASSOC) as $g){
    $host = slugify($g['code']) . '.etek.ai.vn';
    $r = $D->theoHost($host);
    ok(!empty($r) && (int) $r['id'] === (int) $g['id'], "$host ra dung cong ty {$g['code']}", json_encode($r));
}
ok($D->theoHost('khong-co.etek.ai.vn') === [], 'Ten la duoi etek.ai.vn van BI CHAN (khong roi ve cong ty tong)');

if (!$da132){
    $dau = $chinhCua($tong['id']);
    ok(!in_array($maTong . '.etek.ai.vn', $dau, true) && !in_array('etek.ai.vn', $dau, true),
       'Ten chinh cong ty tong CHUA doi sang etek.ai.vn (viec cua 000132)', json_encode($dau));
    ok((int) $pdo->query("SELECT COUNT(*) FROM garage_domains WHERE is_primary = 1 AND host LIKE '%etek.ai.vn'")->fetchColumn() === 0,
       'Khong cong ty nao lay ten etek.ai.vn lam chinh');
    ok($M->tenMienGoc() !== 'etek.ai.vn', 'Ten mien goc chua doi: ' . $M->tenMienGoc());
}
$conCu = true;
foreach ($truoc as $h => $v) if (!isset($chup()[$h]) || $chup()[$h] !== $v) $conCu = false;
ok($conCu, 'Moi dong ten mien cu giu nguyen (cong ty, ten chinh, trang thai)');
ok(in_array('etek.ai.vn', $M->cacDuoiPhu(), true), 'cacDuoiPhu() co etek.ai.vn -> cong ty mo moi nhan them <ma>.etek.ai.vn',
   json_encode($M->cacDuoiPhu()));

// ---------------------------------------------------------------------------
section('Hai cua thoat van nguyen');

ok(la_host_noi_bo('localhost:88') && la_host_noi_bo('dmsg.localhost') && la_host_noi_bo('abc.test'),
   'Host noi bo (localhost, *.localhost, *.test) van chay kieu cu');
ok(!la_host_noi_bo('etek.ai.vn') && !la_host_noi_bo('dmsg.etek.ai.vn'), 'etek.ai.vn KHONG bi coi la host noi bo');
/* Cửa "bảng rỗng -> chạy kiểu cũ": 000131 không thêm dòng nào khi bảng rỗng —
   không dựng được ca đó trên CSDL dùng chung, đã gác ở TenMienEtekAiVnTest (SQLite). */

// ---------------------------------------------------------------------------
section('Cong ty MO MOI sau 000131: them <ma>.etek.ai.vn, ten chinh van theo goc cu');

$goc1 = $M->tenMienGoc();
$id1 = $taoCongTy('ZZEA1');
$M->dungBoKhung($id1, []);
$ds1 = $pdo->query("SELECT host, is_primary FROM garage_domains WHERE garage_id = $id1")->fetchAll(PDO::FETCH_KEY_PAIR);
ok(isset($ds1['zzea1.' . $goc1]) && (int) $ds1['zzea1.' . $goc1] === 1, "Ten chinh: zzea1.$goc1", json_encode($ds1));
ok(isset($ds1['zzea1.etek.ai.vn']), 'Co them zzea1.etek.ai.vn (ten phu, tu suy — khong sua code)', json_encode($ds1));

// ---------------------------------------------------------------------------
section('HTTP that voi Host etek.ai.vn');

$http = function($host) use ($base){
    if (!function_exists('curl_init')) return ['code' => 0, 'body' => ''];
    $ch = curl_init("$base/");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => ['Host: ' . $host]]);
    $raw = curl_exec($ch); $info = curl_getinfo($ch); curl_close($ch);
    return ['code' => (int) $info['http_code'], 'body' => $raw === false ? '' : substr($raw, (int) $info['header_size'])];
};
$tieuDe = function($body){ return preg_match('~<title>(.*?)</title>~s', $body, $m) ? trim($m[1]) : ''; };
$coHttp = $http('localhost:88')['code'] !== 0;
if (!$coHttp){
    echo "  [SKIP] Apache khong chay (localhost:88).\n";
} else {
    ok($http('localhost:88')['code'] === 200, 'localhost van 200 (cua thoat host noi bo)');
    $r = $http('etek.ai.vn');
    ok($r['code'] === 200 && mb_strpos($r['body'], 'Không tìm thấy công ty') === false,
       'http://etek.ai.vn/ -> 200, trang cong ty tong (HTTP ' . $r['code'] . ')', 'Truoc 000131: 404 "Khong tim thay cong ty"');
    ok($tieuDe($r['body']) === $tieuDe($http('eteksofts.vn')['body']), 'etek.ai.vn cung trang voi eteksofts.vn', $tieuDe($r['body']));
    ok($http('www.etek.ai.vn')['code'] === 200, 'http://www.etek.ai.vn/ -> 200');
    $r = $http('dmsg.etek.ai.vn');
    $dmsgCu = $http('dmsg.eteksofts.vn');
    if ($dmsgCu['code'] === 200){
        ok($r['code'] === 200 && $tieuDe($r['body']) === $tieuDe($dmsgCu['body']),
           'http://dmsg.etek.ai.vn/ -> trang cong ty DMSG (cung trang dmsg.eteksofts.vn)', $tieuDe($r['body']));
    }
    ok($http('bay-ba.etek.ai.vn')['code'] === 404, 'Ten la duoi etek.ai.vn -> 404');
}

// ---------------------------------------------------------------------------
section('000132 tren CSDL that: doi chinh, mo cong ty moi, roi go — tra ve nguyen trang');

if ($da132){
    echo "  [SKIP] 000132 da chay tay tren may nay — khong thu chay / go de khoi pha trang thai cua nguoi chay.\n";
    exit(summary());
}

/* CẢ PHẦN NÀY CHẠY TRONG MỘT GIAO DỊCH rồi ROLLBACK. Migration, MoGaraModel và
   GarageDomainsModel dùng CHUNG một kết nối PDO (Connection::$_shared) nên thấy
   thay đổi của nhau; kết nối khác — trợ lý khác đang chạy test trên CSDL dùng
   chung — không thấy gì. Bản đầu chạy thật rồi down(): đúng lúc đó một
   CachLyGaraTest chạy song song đang có công ty ZZGA/ZZGB/ZZGK chưa có tên chính,
   000132 cấp tên chính cho chúng (đúng thiết kế) — tức là test này đã thò tay
   vào dữ liệu thử của người khác. Lỗi giữa chừng hay chết tiến trình: MySQL tự
   rollback khi đứt kết nối, không để lại gì. */
$doc = function($sql, array $p = []) use ($db){ return $db->getRaw($sql, $p); };
$chupDb = function() use ($doc){
    $ra = [];
    foreach ($doc("SELECT host, garage_id, is_primary, status FROM garage_domains WHERE host NOT LIKE '%zz%' ORDER BY host") as $r){
        $ra[$r['host']] = (int) $r['garage_id'] . '/' . (int) $r['is_primary'] . '/' . (int) $r['status'];
    }
    return $ra;
};
$chinhDb = function($gid) use ($doc){
    return array_column($doc('SELECT host FROM garage_domains WHERE garage_id = ? AND is_primary = 1', [(int) $gid]), 'host');
};
$ghiChuDb = function() use ($doc){
    return (bool) $doc("SELECT id FROM site_settings WHERE skey = 'ten_mien_chinh_truoc_000132'");
};

if ($db->inTransaction()){ echo "  [SKIP] Ket noi dang o trong giao dich — khong thu 000132.\n"; exit(summary()); }
$db->beginTransaction();
try {
    $truoc132 = $chupDb();
    $gocTruoc = $M->tenMienGoc();

    $loi = $chay($f132[0], 'up', true);
    ok($loi === '', '000132 up() (qua migrate.php chay) khong loi', $loi);
    ok($chinhDb($tong['id']) === [$maTong . '.etek.ai.vn'], "Cong ty tong: chinh = $maTong.etek.ai.vn", json_encode($chinhDb($tong['id'])));
    ok($M->tenMienGoc() === 'etek.ai.vn', 'Ten mien goc = etek.ai.vn', $M->tenMienGoc());
    ok(in_array($gocTruoc, $M->cacDuoiPhu(), true) && !in_array('etek.ai.vn', $M->cacDuoiPhu(), true),
       "Goc cu ($gocTruoc) thanh duoi PHU", json_encode($M->cacDuoiPhu()));

    $db->insert('garages', ['code' => 'ZZEA2', 'name' => 'ZZ Cong ty ZZEA2', 'is_master' => 0, 'status' => 1,
                            'sort_order' => 99, 'create_at' => date('Y-m-d H:i:s')]);
    $id2 = (int) $db->lastId();
    $M->dungBoKhung($id2, []);
    $ds2 = array_column($doc('SELECT host, is_primary FROM garage_domains WHERE garage_id = ?', [$id2]), 'is_primary', 'host');
    ok(isset($ds2['zzea2.etek.ai.vn']) && (int) $ds2['zzea2.etek.ai.vn'] === 1,
       'Cong ty mo moi: ten CHINH zzea2.etek.ai.vn (code hien tai tu suy, khong sua MoGaraModel)', json_encode($ds2));
    ok(isset($ds2['zzea2.' . $gocTruoc]) && (int) $ds2['zzea2.' . $gocTruoc] === 0, "Kem ten phu zzea2.$gocTruoc", json_encode($ds2));

    /* Nhận công ty theo host = GarageDomainsModel::theoHost() — thứ TenMienMiddleware hỏi. */
    $tp = $D->theoHost('eteksofts.vn'); $ds = $D->theoHost('dmsg.eteksofts.vn');
    ok(!empty($tp) && (int) $tp['is_master'] === 1 && !empty($ds) && strtoupper($ds['code']) === 'DMSG',
       'Doi chinh xong: ten cu van vao dung cong ty (nhan theo MOI ten dang bat, khong theo ten chinh)');

    $loi = $chay($f132[0], 'down');
    ok($loi === '', '000132 down() khong loi', $loi);
    $sau = $chupDb();
    ok($sau === $truoc132, 'Go 000132: moi ten mien ve DUNG nhu truoc',
       json_encode(array_diff_assoc($truoc132, $sau)) . ' / ' . json_encode(array_diff_assoc($sau, $truoc132)));
    ok($M->tenMienGoc() === $gocTruoc, "Ten mien goc ve $gocTruoc", $M->tenMienGoc());
    ok(!$ghiChuDb(), 'Khong de lai ghi chu cua 000132');
} finally {
    $db->rollBack();
}
ok($ghiChu132() === false && $chinhCua($tong['id']) !== [$maTong . '.etek.ai.vn'],
   'Sau rollback: CSDL dung chung khong mang dau vet nao cua 000132');

exit(summary());
