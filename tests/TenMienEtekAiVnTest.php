<?php
/**
 * Test TÊN MIỀN etek.ai.vn — logic hai migration 000131 + 000132 trên dữ liệu dựng sẵn.
 *
 * Chạy:  C:\xampp\php\php.exe tests\TenMienEtekAiVnTest.php
 *
 * Anh nhắn 10/12/2026: "anh dùng cái tên miền etek.ai.vn thay cái cũ cho dễ gõ
 * hơn, em add vào giúp anh nhé, anh đã trỏ sang IP bên em rồi".
 *
 *   000131 — CHỈ THÊM: etek.ai.vn cho công ty tổng, <mã>.etek.ai.vn cho mọi công
 *            ty. Không đổi tên chính, không gỡ tên cũ. Chạy được bất cứ lúc nào.
 *   000132 — ĐỔI TÊN CHÍNH sang <mã>.etek.ai.vn. Chỉ chạy tay, SAU KHI có chứng
 *            chỉ. Có down() trả tên chính về ĐÚNG như cũ.
 *
 * SQLite in-memory: dựng đủ các ca lẻ mà CSDL thật không có (bảng tên miền rỗng,
 * công ty dùng tên miền riêng, tên đang tắt, tên đã thuộc công ty khác, mã không
 * thành tên miền được) mà không đụng CSDL dùng chung. Phần chạy trên CSDL thật +
 * HTTP + mở công ty mới: TenMienEtekAiVnThatTest.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/_FakeConnection.php';
require_once __DIR__ . '/../core/QueryBuilder.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Migration.php';
require_once __DIR__ . '/../vendor/autoload.php';      // slugify() — cùng hàm MoGaraModel dùng

use App\core\Database;

echo "PHP " . PHP_VERSION . " | sqlite in-memory\n";

$f131 = glob(__DIR__ . '/../database/migrations/*_000131_*.php');
$f132 = glob(__DIR__ . '/../database/migrations/*_000132_*.php');
ok(count($f131) === 1, 'Co dung 1 file migration 000131', json_encode($f131));
ok(count($f132) === 1, 'Co dung 1 file migration 000132', json_encode($f132));
if (count($f131) !== 1 || count($f132) !== 1) exit(summary());

$db = new Database();
$db->query('CREATE TABLE garages (id INTEGER PRIMARY KEY AUTOINCREMENT, code TEXT, name TEXT,
            is_master INTEGER DEFAULT 0, status INTEGER DEFAULT 1)');
$db->query('CREATE TABLE garage_domains (id INTEGER PRIMARY KEY AUTOINCREMENT, garage_id INTEGER NOT NULL,
            host TEXT NOT NULL UNIQUE, is_primary INTEGER NOT NULL DEFAULT 0, status INTEGER NOT NULL DEFAULT 1,
            create_at TEXT, update_at TEXT)');
$db->query('CREATE TABLE site_settings (id INTEGER PRIMARY KEY AUTOINCREMENT, skey TEXT NOT NULL UNIQUE,
            svalue TEXT, update_at TEXT)');

$id = [];
foreach ([['TP01', 1, 1], ['DMSG', 0, 1], ['ML', 0, 1], ['RIENG', 0, 1], ['TAT', 0, 1], ['CHIEM', 0, 1],
          ['KHOA', 0, 0], ['Long Biên', 0, 1], ['@@', 0, 1]] as $g){
    $db->insert('garages', ['code' => $g[0], 'name' => 'Cong ty ' . $g[0], 'is_master' => $g[1], 'status' => $g[2]]);
    $id[$g[0]] = (int) $db->lastId();
}

function chay($file, $ham, $tay = false){
    $m = require $file;
    $m->setDb($GLOBALS['db']);
    if ($tay) $m->dangChayTay = true;
    ob_start(); $loi = '';
    try { $m->$ham(); } catch (\Throwable $e){ $loi = $e->getMessage(); }
    $ra = ob_get_clean();
    return [$loi, $ra];
}
function chinh($gid){
    return array_column($GLOBALS['db']->getRaw(
        'SELECT host FROM garage_domains WHERE garage_id = ? AND is_primary = 1', [(int) $gid]), 'host');
}
function ai($host){
    $r = $GLOBALS['db']->firstRaw('SELECT garage_id, status, is_primary FROM garage_domains WHERE host = ?', [$host]);
    return $r ?: null;
}
function chup(){
    $ra = [];
    foreach ($GLOBALS['db']->getRaw('SELECT garage_id, host, is_primary, status FROM garage_domains ORDER BY host') as $r){
        $ra[$r['host']] = (int) $r['garage_id'] . '/' . (int) $r['is_primary'] . '/' . (int) $r['status'];
    }
    return $ra;
}
function ghiChu($k){
    $r = $GLOBALS['db']->firstRaw('SELECT svalue FROM site_settings WHERE skey = ?', [$k]);
    return $r ? $r['svalue'] : null;
}

// ================================================================
section('000131 khi bang ten mien RONG: khong them gi (cua thoat "bang rong chay kieu cu")');

list($loi, $ra) = chay($f131[0], 'up');
ok($loi === '', '000131 chay tren bang rong khong loi', $loi);
ok((int) $db->firstRaw('SELECT COUNT(*) c FROM garage_domains')['c'] === 0,
   'Bang garage_domains VAN RONG',
   'Them dong vao bang rong la BAT luat ten mien — moi host chua khai thanh 404 "Khong tim thay cong ty"');

// ---- Dữ liệu giống máy chủ sau 000122 + vài ca lẻ ----
$them = function($gid, $host, $p = 0, $s = 1) use ($db){
    $db->insert('garage_domains', ['garage_id' => $gid, 'host' => $host, 'is_primary' => $p, 'status' => $s,
                                   'create_at' => '2026-11-25 10:00:00']);
};
$them($id['TP01'], 'tp01.eteksofts.vn', 1);
$them($id['TP01'], 'eteksofts.vn');
$them($id['TP01'], 'etek.rikkeiedu.org');
$them($id['TP01'], 'tp01.etek.eteksofts.vn');
$them($id['TP01'], 'tp01.etek.rikkeiedu.org');
$them($id['DMSG'], 'dmsg.eteksofts.vn', 1);
$them($id['DMSG'], 'dmsg.etek.eteksofts.vn');
$them($id['DMSG'], 'dmsg.etek.rikkeiedu.org');
$them($id['DMSG'], 'chiem.etek.ai.vn');                 // tên theo mã CHIEM nhưng đã thuộc DMSG
$them($id['ML'], 'ml.etek.rikkeiedu.org', 1);           // tên chính cũ KHÁC <mã>.eteksofts.vn
$them($id['ML'], 'ml.eteksofts.vn');
$them($id['RIENG'], 'riengabc.vn', 1);                  // tên miền RIÊNG đang làm chính
$them($id['RIENG'], 'rieng.eteksofts.vn');
$them($id['TAT'], 'tat.eteksofts.vn', 1);
$them($id['TAT'], 'tat.etek.ai.vn', 0, 0);              // anh đã TẮT có chủ ý
$them($id['CHIEM'], 'chiem.eteksofts.vn', 1);
$them($id['KHOA'], 'khoa.eteksofts.vn', 1);
$them($id['Long Biên'], 'long-bien.eteksofts.vn', 1);
$them($id['@@'], 'khong-ma.eteksofts.vn', 1);

// ================================================================
section('000132 truoc khi co 000131: tu choi, khong doi gi');

$truoc = chup();
list($loi, $ra) = chay($f132[0], 'up', true);
ok($loi !== '' && strpos($loi, '000131') !== false, '000132 bao loi "chua chay 000131"', $loi);
ok(chup() === $truoc, 'Khong doi dong nao');

// ================================================================
section('000131: chi them, dung cong ty');

$truoc = chup();
list($loi, $ra) = chay($f131[0], 'up');
ok($loi === '', '000131 up() khong loi', $loi);

$r = ai('etek.ai.vn');
ok($r && (int) $r['garage_id'] === $id['TP01'] && (int) $r['status'] === 1, 'etek.ai.vn -> cong ty tong, dang bat');
foreach (['TP01' => 'tp01', 'DMSG' => 'dmsg', 'ML' => 'ml', 'RIENG' => 'rieng', 'KHOA' => 'khoa', 'Long Biên' => 'long-bien'] as $ma => $nhan){
    $r = ai("$nhan.etek.ai.vn");
    ok($r && (int) $r['garage_id'] === $id[$ma] && (int) $r['status'] === 1, "$nhan.etek.ai.vn -> cong ty $ma");
}
ok((int) ai('tat.etek.ai.vn')['status'] === 0, 'Ten dang TAT co chu y: khong bat lai');
ok((int) ai('chiem.etek.ai.vn')['garage_id'] === $id['DMSG'], 'Ten da thuoc cong ty khac: khong gianh');
ok(ai('.etek.ai.vn') === null && ai('etek.etek.ai.vn') === null, 'Ma khong thanh ten mien duoc (@@): bo qua, khong sinh host rac');
ok(strpos($ra, '@@') !== false, 'Bao ra cong ty bi bo qua (@@)', $ra);

$khongChinhMoi = true; $giuNguyen = true;
foreach (chup() as $h => $v){
    if (!isset($truoc[$h])){ if (explode('/', $v)[1] !== '0') $khongChinhMoi = false; continue; }
    if ($truoc[$h] !== $v) $giuNguyen = false;
}
ok($khongChinhMoi, 'Khong host moi nao la ten CHINH');
ok($giuNguyen, 'Moi dong cu giu nguyen (ten chinh, trang thai)');
foreach ($id as $ma => $gid){
    ok(count(chinh($gid)) === 1 && chinh($gid) === array_keys(array_filter($truoc, function($v) use ($gid){
        return $v === $gid . '/1/1' || $v === $gid . '/1/0'; })), "Ten chinh cua $ma khong doi");
}

$sau1 = chup();
list($loi, $ra) = chay($f131[0], 'up');
ok($loi === '' && chup() === $sau1, 'Chay lai 000131: khong them, khong doi');

list($loi, $ra) = chay($f131[0], 'down');
ok($loi === '', '000131 down() khong loi', $loi);
ok(chup() === $truoc, 'down() go DUNG cac dong 000131 da them — tat.etek.ai.vn (co tu truoc) + chiem.etek.ai.vn van con',
   json_encode(array_diff_assoc($truoc, chup())) . ' / ' . json_encode(array_diff_assoc(chup(), $truoc)));
ok(ghiChu('ten_mien_them_000131') === null, 'down() don ghi chu cua no');

chay($f131[0], 'up');
ok(chup() === $sau1, 'up() lai: y nhu lan dau');

// ================================================================
section('000132 chi chay tay');

$truoc132 = chup();
list($loi, $ra) = chay($f132[0], 'up', false);
ok($loi !== '', 'up() khong qua `migrate.php chay` -> nem loi', $loi);
ok(chup() === $truoc132, 'Khong doi dong nao');

// ================================================================
section('000132: ten chinh -> <ma>.etek.ai.vn');

list($loi, $ra) = chay($f132[0], 'up', true);
ok($loi === '', '000132 up() khong loi', $loi);
ok(chinh($id['TP01']) === ['tp01.etek.ai.vn'], 'Cong ty tong: chinh = tp01.etek.ai.vn', json_encode(chinh($id['TP01'])));
ok(chinh($id['DMSG']) === ['dmsg.etek.ai.vn'], 'DMSG: chinh = dmsg.etek.ai.vn');
ok(chinh($id['ML']) === ['ml.etek.ai.vn'], 'ML (chinh cu la ml.etek.rikkeiedu.org): chinh = ml.etek.ai.vn');
ok(chinh($id['KHOA']) === ['khoa.etek.ai.vn'], 'Cong ty dang khoa cung doi (mo khoa ra la dung ten moi)');
ok(chinh($id['Long Biên']) === ['long-bien.etek.ai.vn'], 'Ma co dau + dau cach: long-bien.etek.ai.vn');
ok(chinh($id['RIENG']) === ['riengabc.vn'], 'Cong ty dung TEN MIEN RIENG lam chinh: giu nguyen', json_encode(chinh($id['RIENG'])));
ok(chinh($id['TAT']) === ['tat.eteksofts.vn'], 'tat.etek.ai.vn dang tat: khong doi, khong bat lai');
ok((int) ai('tat.etek.ai.vn')['status'] === 0, '... va tat.etek.ai.vn van tat');
ok(chinh($id['CHIEM']) === ['chiem.eteksofts.vn'], 'chiem.etek.ai.vn thuoc cong ty khac: khong doi');
ok(chinh($id['@@']) === ['khong-ma.eteksofts.vn'], 'Ma khong thanh ten mien: khong doi');
ok((int) ai('etek.ai.vn')['is_primary'] === 0, 'etek.ai.vn tran van la ten PHU cua cong ty tong (giong eteksofts.vn)');
foreach (['RIENG', 'TAT', 'CHIEM', '@@'] as $ma){
    ok(strpos($ra, $ma) !== false, "Bao ra cong ty $ma bi bo qua kem ly do");
}

$motChinh = true; $vanBat = true;
foreach ($id as $gid) if (count(chinh($gid)) !== 1) $motChinh = false;
foreach ($truoc132 as $h => $v) if ((int) substr($v, -1) !== (int) explode('/', chup()[$h])[2]) $vanBat = false;
ok($motChinh, 'Moi cong ty dung MOT ten chinh');
ok($vanBat, 'Khong bat / tat ten nao — ten cu van chay song song');
ok(ghiChu('ten_mien_chinh_truoc_000132') !== null, 'Ghi lai ten chinh cu de down() tra ve dung');

$sau132 = chup();
$ghi    = ghiChu('ten_mien_chinh_truoc_000132');
list($loi, $ra) = chay($f132[0], 'up', true);
ok($loi === '' && chup() === $sau132, 'Chay lai 000132: khong doi gi');
ok(ghiChu('ten_mien_chinh_truoc_000132') === $ghi, 'Chay lai KHONG ghi de ten chinh cu bang ten moi');

// ================================================================
section('000132 down(): tra ten chinh ve DUNG nhu cu');

/* Sau 000132, anh tự đổi tay DMSG sang tên khác ở màn Tên miền -> down() phải tôn trọng. */
$db->query('UPDATE garage_domains SET is_primary = 0 WHERE garage_id = ?', [$id['DMSG']]);
$db->query("UPDATE garage_domains SET is_primary = 1 WHERE host = 'dmsg.etek.rikkeiedu.org'");
/* Tên chính cũ của KHOA bị xoá mất trong lúc đó -> không có gì để trả về. */
$db->query("DELETE FROM garage_domains WHERE host = 'khoa.eteksofts.vn'");
/* Công ty mở SAU 000132 (MoGaraModel cấp chính <mã>.etek.ai.vn) -> 000132 không đặt, không gỡ. */
$db->insert('garages', ['code' => 'MOI', 'name' => 'Cong ty MOI', 'is_master' => 0, 'status' => 1]);
$id['MOI'] = (int) $db->lastId();
$them($id['MOI'], 'moi.etek.ai.vn', 1);
$them($id['MOI'], 'moi.eteksofts.vn');

list($loi, $ra) = chay($f132[0], 'down');
ok($loi === '', '000132 down() khong loi', $loi);
ok(chinh($id['TP01']) === ['tp01.eteksofts.vn'], 'Cong ty tong ve tp01.eteksofts.vn', json_encode(chinh($id['TP01'])));
ok(chinh($id['ML']) === ['ml.etek.rikkeiedu.org'], 'ML ve DUNG ten cu ml.etek.rikkeiedu.org (khong phai ml.eteksofts.vn)',
   json_encode(chinh($id['ML'])));
ok(chinh($id['Long Biên']) === ['long-bien.eteksofts.vn'], 'Long Bien ve long-bien.eteksofts.vn');
ok(chinh($id['DMSG']) === ['dmsg.etek.rikkeiedu.org'], 'DMSG anh da doi tay sau 000132: giu nguyen');
ok(chinh($id['KHOA']) === ['khoa.etek.ai.vn'], 'KHOA mat ten cu: giu ten hien tai, khong de cong ty khong co ten chinh');
ok(chinh($id['MOI']) === ['moi.etek.ai.vn'], 'Cong ty mo sau 000132: khong dung toi');
ok(chinh($id['RIENG']) === ['riengabc.vn'] && chinh($id['TAT']) === ['tat.eteksofts.vn']
   && chinh($id['CHIEM']) === ['chiem.eteksofts.vn'], 'Cong ty 000132 bo qua: van nguyen');
ok(strpos($ra, 'DMSG') !== false && strpos($ra, 'KHOA') !== false, 'Bao ra cong ty khong tra ve duoc', $ra);
$motChinh = true;
foreach ($id as $gid) if (count(chinh($gid)) !== 1) $motChinh = false;
ok($motChinh, 'Moi cong ty dung MOT ten chinh');
ok(ghiChu('ten_mien_chinh_truoc_000132') === null, 'down() don ghi chu cua no');

$sauDown = chup();
list($loi, $ra) = chay($f132[0], 'down');
ok($loi === '' && chup() === $sauDown, 'down() lan hai (khong con ghi chu): khong loi, khong doi gi');

// ================================================================
section('Cong ty tong dang lay TEN TRAN lam chinh (vd eteksofts.vn) cung doi + tra ve dung');

$db->query('UPDATE garage_domains SET is_primary = 0 WHERE garage_id = ?', [$id['TP01']]);
$db->query("UPDATE garage_domains SET is_primary = 1 WHERE host = 'eteksofts.vn'");
chay($f132[0], 'up', true);
ok(chinh($id['TP01']) === ['tp01.etek.ai.vn'], 'Ten tran cua cong ty tong la ten he thong -> doi', json_encode(chinh($id['TP01'])));
chay($f132[0], 'down');
ok(chinh($id['TP01']) === ['eteksofts.vn'], 'down() tra ve eteksofts.vn', json_encode(chinh($id['TP01'])));

exit(summary());
