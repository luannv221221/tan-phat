<?php
/**
 * Test CÔNG TẮC "CHO DÙNG CHUNG DỮ LIỆU TỪ TỔNG" CỦA TỪNG CÔNG TY.
 *
 * Chạy:  C:\xampp\php\php.exe tests\DungChungDuLieuTongTest.php
 *
 * Khách ghi (file yêu cầu, mục 8): "Phần công ty cho dùng chung dữ liệu (hàng
 * hoá, danh mục, xe,…) nếu tắt là không nhìn thấy bất kỳ dữ liệu từ tổng".
 * Hình mẫu: màn Sửa công ty có công tắc "Cho dùng chung dữ liệu từ tổng" cạnh
 * tiêu đề.
 *
 * Chốt:
 *   - Cột `garages.dung_chung_tong` (migration 000125), mặc định 1 = như hôm nay.
 *   - TẮT: công ty đó chỉ thấy dòng CỦA MÌNH ở mọi bảng chung-và-riêng (hàng hoá,
 *     danh mục, thương hiệu, hãng sản xuất, xuất xứ, đơn vị tính, thông số kỹ
 *     thuật, hãng bảo hiểm, bảng tính giá) — qua cả hàm có sẵn của lớp Model lẫn
 *     truy vấn tự viết (nguồn báo giá, ô chọn chứng từ, tìm kiếm, website).
 *   - Danh mục KẾ TOÁN không theo công tắc này: đã gán từng mục ở nút 📘
 *     (000124), công ty không có hệ thống tài khoản thì không lập được phiếu.
 *   - Chứng từ cũ có hàng của Tân Phát vẫn mở / in được.
 *   - Chỉ Tân Phát bật / tắt (màn Quản lý công ty); công ty tổng không có công tắc.
 *
 * Dữ liệu thử mang tiền tố ZZDCT; không đụng cờ của DMSG / DMDN (CSDL dùng chung
 * với các phiên khác đang chạy test).
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

use App\core\Model;

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ---------------------------------------------------------------------------
section('Nguon');

$mg = glob($goc . 'database/migrations/*_000125_*.php');
ok(count($mg) === 1, 'Co migration 000125 (cot dung_chung_tong)');
$srcMg = count($mg) === 1 ? file_get_contents($mg[0]) : '';
ok(strpos($srcMg, 'dung_chung_tong') !== false && stripos($srcMg, 'DEFAULT 1') !== false,
   'Migration them cot dung_chung_tong mac dinh 1 (cong ty dang co khong doi gi)');
ok(stripos($srcMg, 'DROP ') === false || strpos($srcMg, 'function down') !== false,
   'Migration chi them (DROP chi nam o down())');

$coTat = function($f){ return (bool) preg_match('~\$_theoCongTacDungChung\s*=\s*false~', codeOnly($f)); };
ok($coTat($goc . 'app/models/AccAccountsModel.php') && $coTat($goc . 'app/models/AccVoucherTypesModel.php')
   && $coTat($goc . 'app/models/SoQuyModel.php'),
   'Danh muc ke toan (tai khoan, loai phieu, so quy) khong theo cong tac');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){ echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary()); }

$coCot = false;
foreach ($pdo->query("SHOW COLUMNS FROM garages")->fetchAll(PDO::FETCH_ASSOC) as $c){
    if ($c['Field'] === 'dung_chung_tong'){ $coCot = true; $cot = $c; }
}
ok($coCot, 'CSDL co cot garages.dung_chung_tong (da chay 000125)');
if (!$coCot){ exit(summary()); }
ok((string) $cot['Default'] === '1' && $cot['Null'] === 'NO', 'Cot NOT NULL DEFAULT 1', json_encode($cot));

$so  = function($sql, $b = []) use ($pdo){ $s = $pdo->prepare($sql); $s->execute($b); return $s->fetchColumn(); };
$dong = function($sql, $b = []) use ($pdo){ $s = $pdo->prepare($sql); $s->execute($b); return $s->fetch(PDO::FETCH_ASSOC); };

$TP = (int) $so("SELECT id FROM garages WHERE is_master = 1 ORDER BY id LIMIT 1");
if (!$TP){ echo "\n[SKIP] Chua co cong ty tong.\n"; exit(summary()); }

// ---------------------------------------------------------------------------
// Dọn + dựng dữ liệu thử

$jars = [];
$donSach = function() use ($pdo, &$jars){
    foreach ($jars as $j) @unlink($j);
    $g = "SELECT id FROM (SELECT id FROM garages WHERE code LIKE 'ZZDCT%') t";
    foreach ([
        "DELETE FROM users WHERE email LIKE 'zzdct-%@local.test'",
        "DELETE i FROM quotation_items i JOIN quotations q ON q.id = i.quotation_id WHERE q.garage_id IN ($g)",
        "DELETE FROM quotations WHERE garage_id IN ($g)",
        "DELETE FROM garage_part_prices WHERE garage_id IN ($g)",
        "DELETE FROM parts WHERE garage_id IN ($g)",
        "DELETE FROM part_units WHERE garage_id IN ($g)",
        "DELETE FROM part_origins WHERE garage_id IN ($g)",
        "DELETE FROM part_brands WHERE garage_id IN ($g)",
        "DELETE FROM part_manufacturers WHERE garage_id IN ($g)",
        "DELETE FROM part_categories WHERE garage_id IN ($g)",
        "DELETE FROM part_attributes WHERE garage_id IN ($g)",
        "DELETE FROM insurers WHERE garage_id IN ($g)",
        "DELETE FROM garage_settings WHERE garage_id IN ($g)",
        "DELETE FROM garages WHERE code LIKE 'ZZDCT%'",
    ] as $c){ try { $pdo->exec($c); } catch (\Throwable $e){ echo "  (don: " . $e->getMessage() . ")\n"; } }
};
$donSach();
register_shutdown_function($donSach);

$taoGara = function($ma, $ten) use ($pdo){
    $pdo->prepare("INSERT INTO garages (code, name, is_master, status, sort_order, create_at)
                   VALUES (?, ?, 0, 1, 99, NOW())")->execute([$ma, $ten]);
    return (int) $pdo->lastInsertId();
};
$A = $taoGara('ZZDCTA', 'ZZDCT Cong ty A');   // sẽ TẮT
$B = $taoGara('ZZDCTB', 'ZZDCT Cong ty B');   // để BẬT
ok((int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$A]) === 1,
   'Cong ty mo moi mac dinh DUNG CHUNG (cot = 1)');

/* Dòng của Tân Phát (đọc, không sửa) */
$tong = [];
foreach (['part_units', 'part_origins', 'part_brands', 'part_manufacturers', 'part_categories', 'part_attributes', 'insurers'] as $b){
    $tong[$b] = $dong("SELECT id, name FROM `$b` WHERE garage_id IS NULL AND status = 1 ORDER BY id LIMIT 1");
    if (empty($tong[$b])){ echo "\n[SKIP] Bang $b chua co dong dung chung.\n"; exit(summary()); }
}
$hangTong = $pdo->query("SELECT id, code, name, slug FROM parts WHERE garage_id IS NULL AND status = 1 AND show_on_web = 1
                         ORDER BY id LIMIT 2")->fetchAll(PDO::FETCH_ASSOC);
if (count($hangTong) < 2){ echo "\n[SKIP] Can 2 mat hang kho tong.\n"; exit(summary()); }
list($P, $P2) = $hangTong;      // P: A chọn làm (garage_part_prices); P2: nằm trên báo giá cũ của A
$P['id'] = (int) $P['id']; $P2['id'] = (int) $P2['id'];

/* Dòng riêng của A */
$rieng = [];
foreach (['part_units' => 'Don vi', 'part_origins' => 'Xuat xu', 'part_brands' => 'Thuong hieu',
          'part_manufacturers' => 'Hang SX', 'part_categories' => 'Danh muc'] as $b => $nhan){
    $pdo->prepare("INSERT INTO `$b` (name, slug, status, garage_id, create_at) VALUES (?, ?, 1, ?, NOW())")
        ->execute(["ZZDCT $nhan A", 'zzdct-' . str_replace('_', '-', $b) . '-a', $A]);
    $rieng[$b] = (int) $pdo->lastInsertId();
}
$pdo->prepare("INSERT INTO part_attributes (name, slug, item_types, status, garage_id, create_at)
               VALUES ('ZZDCT Thong so A', 'zzdct-thong-so-a', 'part,equipment', 1, ?, NOW())")->execute([$A]);
$rieng['part_attributes'] = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO insurers (code, name, status, garage_id, create_at) VALUES ('ZZDCTBH', 'ZZDCT Bao hiem A', 1, ?, NOW())")
    ->execute([$A]);
$rieng['insurers'] = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO parts (code, name, slug, item_type, price, status, show_on_web, garage_id, unit_id, create_at)
               VALUES ('ZZDCT-A1', 'ZZDCT Hang rieng A', 'zzdct-hang-rieng-a', 'part', 100000, 1, 1, ?, ?, NOW())")
    ->execute([$A, $rieng['part_units']]);
$A1 = (int) $pdo->lastInsertId();

/* A đã chọn P làm (Danh mục của công ty), B cũng chọn P */
$pdo->prepare("INSERT INTO garage_part_prices (garage_id, part_id, price, status, create_at) VALUES (?, ?, NULL, 1, NOW())")->execute([$A, $P['id']]);
$pdo->prepare("INSERT INTO garage_part_prices (garage_id, part_id, price, status, create_at) VALUES (?, ?, NULL, 1, NOW())")->execute([$B, $P['id']]);

/* Báo giá CŨ của A có dòng P2 (hàng Tân Phát) */
$pdo->prepare("INSERT INTO quotations (quote_no, customer_name, quote_date, status, garage_id, subtotal, total_amount, create_at)
               VALUES ('ZZDCT-BG1', 'ZZDCT Khach', CURDATE(), 'draft', ?, 250000, 250000, NOW())")->execute([$A]);
$BG = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO quotation_items (quotation_id, part_id, quantity, unit_price, amount) VALUES (?, ?, 1, 250000, 250000)")
    ->execute([$BG, $P2['id']]);

foreach (['PartsModel', 'LookupModel', 'ProductUnitsModel', 'ProductOriginsModel', 'ProductBrandsModel',
          'ProductManufacturersModel', 'PartCategoriesModel', 'AttributesModel', 'InsurersModel',
          'AccAccountsModel', 'AccVoucherTypesModel', 'QuotationItemsModel', 'GaragesModel',
          'DanhMucNhanhModel', 'PartPricesModel'] as $m){
    require_once $goc . "app/models/$m.php";
}

$H  = new PartsModel();
$G  = new GaragesModel();
$DM = [
    'part_units'         => new ProductUnitsModel(),
    'part_origins'       => new ProductOriginsModel(),
    'part_brands'        => new ProductBrandsModel(),
    'part_manufacturers' => new ProductManufacturersModel(),
    'part_categories'    => new PartCategoriesModel(),
    'part_attributes'    => new AttributesModel(),
    'insurers'           => new InsurersModel(),
];
$ids = function(array $rows){ return array_map('intval', array_column($rows, 'id')); };
$trong = function($g, $f){ return Model::trongGara($g, $f); };

// ---------------------------------------------------------------------------
section('BAT (mac dinh): nhu hom nay — thay ca phan chung');

foreach ($DM as $b => $m){
    $ds = $ids($trong($A, function() use ($m){ return $m->getLists(); }));
    ok(in_array((int) $tong[$b]['id'], $ds, true) && in_array($rieng[$b], $ds, true),
       "BAT — `$b`: thay dong chung + dong rieng");
}
ok(in_array($P['id'], $ids($trong($A, function() use ($H){ return $H->theoNguon(PartsModel::NGUON_TONG); })), true),
   'BAT — nguon "Kho tong" khi lap bao gia co hang Tan Phat');
ok(in_array($P['id'], $ids($trong($A, function() use ($H, $A){ return $H->theoNguon(PartsModel::NGUON_GARA, $A); })), true),
   'BAT — danh muc cua cong ty co hang Tan Phat da chon');
ok(in_array($P2['id'], $ids($trong($A, function() use ($H){ return $H->choGara(); })), true),
   'BAT — o chon chung tu (choGara) co hang Tan Phat');

// ---------------------------------------------------------------------------
section('TAT: cong ty A chi con du lieu cua minh');

ok(method_exists($G, 'datDungChungTong'), 'GaragesModel::datDungChungTong() co');
if (!method_exists($G, 'datDungChungTong')){ exit(summary()); }
$G->datDungChungTong($A, false);
ok((int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$A]) === 0, 'Luu cot = 0 cho A');
ok((int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$B]) === 1, 'B khong bi dong vao');

foreach ($DM as $b => $m){
    $ds = $ids($trong($A, function() use ($m){ return $m->getLists(); }));
    ok(!in_array((int) $tong[$b]['id'], $ds, true), "TAT — `$b` getLists(): KHONG con dong cua Tan Phat");
    ok(in_array($rieng[$b], $ds, true), "TAT — `$b` getLists(): van con dong rieng cua A");
    ok(empty($trong($A, function() use ($m, $tong, $b){ return $m->getDetail((int) $tong[$b]['id']); })),
       "TAT — `$b` getDetail(id cua Tan Phat): khong thay (go tay id cung khong chon duoc)");
    ok(!empty($trong($A, function() use ($m, $rieng, $b){ return $m->getDetail($rieng[$b]); })),
       "TAT — `$b` getDetail(id rieng): van thay");
}
$ct = $trong($A, function() use ($DM){ return $DM['part_categories']->getTree(); });
ok(!in_array((int) $tong['part_categories']['id'], $ids($ct), true) && in_array($rieng['part_categories'], $ids($ct), true),
   'TAT — cay danh muc (truy van tu viet) chi con danh muc rieng');
$ts = $trong($A, function() use ($DM){ return $DM['part_attributes']->getForItemType('part'); });
ok(!in_array((int) $tong['part_attributes']['id'], $ids($ts), true) && in_array($rieng['part_attributes'], $ids($ts), true),
   'TAT — thong so ky thuat theo loai hang (SQL tu viet) chi con cua A');
$bh = $trong($A, function() use ($DM){ return $DM['insurers']->getActive(); });
ok(!in_array((int) $tong['insurers']['id'], $ids($bh), true) && in_array($rieng['insurers'], $ids($bh), true),
   'TAT — o chon hang bao hiem chi con cua A');

/* Thêm nhanh (nút +) trùng tên với dòng của Tân Phát thì tạo dòng RIÊNG, không dùng lại dòng chung */
$TN = new DanhMucNhanhModel();
$kq = $trong($A, function() use ($TN, $tong){ return $TN->them('part-unit', $tong['part_units']['name']); });
ok(!empty($kq) && empty($kq['trung']) && (int) $kq['c'] !== (int) $tong['part_units']['id'],
   'TAT — them nhanh don vi trung ten Tan Phat: tao dong rieng cho A', json_encode($kq, JSON_UNESCAPED_UNICODE));
if (!empty($kq['c'])) ok((int) $so("SELECT garage_id FROM part_units WHERE id = ?", [(int) $kq['c']]) === $A, 'Dong them nhanh thuoc A');

/* Hàng hoá */
ok($trong($A, function() use ($H){ return $H->theoNguon(PartsModel::NGUON_TONG); }) === [],
   'TAT — nguon "Kho tong" khi lap bao gia: rong');
$nguonA = $ids($trong($A, function() use ($H, $A){ return $H->theoNguon(PartsModel::NGUON_GARA, $A); }));
ok(!in_array($P['id'], $nguonA, true) && in_array($A1, $nguonA, true),
   'TAT — danh muc cua cong ty: bo hang Tan Phat da chon, giu hang rieng');
$chon = $ids($trong($A, function() use ($H){ return $H->choGara(); }));
ok(!in_array($P['id'], $chon, true) && !in_array($P2['id'], $chon, true) && in_array($A1, $chon, true),
   'TAT — o chon hang tren chung tu moi (choGara): chi hang rieng');
$tim = $ids($trong($A, function() use ($H){ return $H->search('', 0, 200); }));
ok(!in_array($P['id'], $tim, true), 'TAT — tim hang (phu kien di kem): khong ra hang Tan Phat');
ok(empty($trong($A, function() use ($H, $P){ return $H->findByCode($P['code']); })),
   'TAT — tra ma hang: ma cua Tan Phat khong tinh (cong ty tu khai ma do duoc)');
$web = $ids($trong($A, function() use ($H){ return $H->storefront([], 0, 0); }));
ok(!in_array($P['id'], $web, true) && in_array($A1, $web, true), 'TAT — website cua cong ty: chi hang rieng');
ok(empty($trong($A, function() use ($H, $P){ return $H->chiTietWeb($P['id']); }))
   && empty($trong($A, function() use ($H, $P){ return $H->getBySlugFull($P['slug']); })),
   'TAT — website: mo thang trang hang Tan Phat (id / slug) khong ra');
$bang = $trong($A, function(){ $m = new PartPricesModel(); return $m->bang(); });
ok(!in_array($P['id'], $ids($bang['dong']), true) && in_array($A1, $ids($bang['dong']), true),
   'TAT — bang tinh gia: chi hang rieng');

// ---------------------------------------------------------------------------
section('TAT: chung tu cu van mo / in duoc');

$dongBG = $trong($A, function() use ($BG){ $m = new QuotationItemsModel(); return $m->getByQuotation($BG); });
ok(!empty($dongBG) && $dongBG[0]['part_name'] === $P2['name'], 'Bao gia cu: dong hang Tan Phat van doc ra ten');
ok(!empty($trong($A, function() use ($H, $P2){ return $H->getDetail($P2['id']); })),
   'Hang Tan Phat DA NAM tren chung tu cua A: getDetail van doc duoc (in, bao thieu ton)');
ok(empty($trong($A, function() use ($H, $P){ return $H->getDetail($P['id']); })),
   'Hang Tan Phat CHUA dung tren chung tu nao: getDetail khong ra');
ok($trong($A, function() use ($H, $P, $P2, $A1){ $r = $H->dungDuoc([$P['id'], $P2['id'], $A1]); sort($r); return $r; })
   === (function() use ($P2, $A1){ $r = [$P2['id'], $A1]; sort($r); return $r; })(),
   'Luu lai chung tu cu: hang da dung + hang rieng hop le, hang Tan Phat khac bi chan');
$kem = $ids($trong($A, function() use ($H, $P2){ return $H->kemHangCuaPhieu($H->choGara(), [$P2['id']]); }));
ok(in_array($P2['id'], $kem, true), 'Mo man sua phieu cu: o chon co them dung mat hang dang nam tren phieu');
ok(in_array($P2['id'], $trong($A, function() use ($H){ return $H->hangTongDaDung(); }), true),
   'hangTongDaDung(): biet A da dung P2');

$tk = $trong($A, function() use ($H, $A){ return $H->thongKeTruocKhiTat($A); });
ok(!empty($tk['chung_tu']) && (int) $tk['chung_tu'] >= 1 && !empty($tk['da_chon']) && (int) $tk['da_chon'] >= 1,
   'Thong ke truoc khi tat: dem duoc hang Tan Phat tren chung tu + da chon', json_encode($tk));

// ---------------------------------------------------------------------------
section('TAT: ke toan khong theo cong tac; cong ty khac + Tan Phat khong doi');

$tkKt = $trong($A, function(){ $m = new AccAccountsModel(); return $m->getTree(); });
$tkChung = (int) $so("SELECT COUNT(*) FROM acc_accounts WHERE garage_id IS NULL");
ok($tkChung === 0 || count($tkKt) > 0, 'A van thay he thong tai khoan dung chung (' . count($tkKt) . ' dong)');
$lp = $trong($A, function(){ $m = new AccVoucherTypesModel(); return $m->getLists(); });
ok((int) $so("SELECT COUNT(*) FROM acc_voucher_types WHERE garage_id IS NULL") === 0 || count($lp) > 0,
   'A van thay loai phieu dung chung');

foreach ($DM as $b => $m){
    ok(in_array((int) $tong[$b]['id'], $ids($trong($B, function() use ($m){ return $m->getLists(); })), true),
       "B (bat) — `$b`: van thay dong chung");
}
ok(in_array($P['id'], $ids($trong($B, function() use ($H){ return $H->choGara(); })), true), 'B — o chon chung tu van co hang Tan Phat');
ok(in_array($P['id'], $ids($trong($B, function() use ($H){ return $H->storefront([], 0, 0); })), true), 'B — website van ban hang Tan Phat da chon');
ok(in_array((int) $tong['part_units']['id'], $ids($trong($TP, function() use ($DM){ return $DM['part_units']->getLists(); })), true),
   'Tan Phat — danh muc cua chinh minh khong doi');

/* Bật lại thì thấy lại như cũ */
$G->datDungChungTong($A, true);
ok(in_array((int) $tong['part_units']['id'], $ids($trong($A, function() use ($DM){ return $DM['part_units']->getLists(); })), true)
   && in_array($P['id'], $ids($trong($A, function() use ($H){ return $H->choGara(); })), true),
   'Bat lai: A thay lai du lieu chung ngay');

// ---------------------------------------------------------------------------
section('HTTP — man Sua cong ty');

if (!function_exists('curl_init')){ echo "\n[SKIP] PHP khong co curl.\n"; exit(summary()); }
$base = web_goc();
$lam = function($jar){
    return function($method, $url, $data = null) use ($jar){
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
        if ($method === 'POST'){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query((array) $data)); }
        $b = curl_exec($ch); $c = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE); $l = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL); curl_close($ch);
        return [$c, (string) $b, $l];
    };
};
$tokenCua = function($html){ return preg_match('~name="_token"[^>]*value="([^"]+)"~', $html, $m) ? $m[1] : ''; };
$dangNhap = function($email, $mk) use ($lam, $base, $tokenCua, &$jars){
    $jar = tempnam(sys_get_temp_dir(), 'zzdct'); $jars[] = $jar; $h = $lam($jar);
    list($c, $b) = $h('GET', $base . '/dang-nhap');
    if ($c === 0) return null;
    $h('POST', $base . '/dang-nhap', ['_token' => $tokenCua($b), 'email' => $email, 'password' => $mk]);
    return $h;
};
preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
$tp = $dangNhap('admin@gara-mau.test', $mk[1] ?? '');
if ($tp === null){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; exit(summary()); }

list($c, $man) = $tp('GET', $base . "/admin/garages/edit/$TP");
if ($c !== 200){ echo "\n[SKIP] Khong mo duoc man Sua cong ty bang admin@gara-mau.test (HTTP $c).\n"; exit(summary()); }
ok(strpos($man, 'name="dung_chung_tong"') === false, 'Cong ty tong: KHONG co cong tac');

list($c, $man) = $tp('GET', $base . "/admin/garages/edit/$A");
$txt = html_entity_decode($man, ENT_QUOTES | ENT_HTML5, 'UTF-8');
ok($c === 200 && strpos($man, 'name="dung_chung_tong"') !== false, 'Cong ty con: co cong tac', "HTTP $c");
ok(mb_strpos($txt, 'Cho dùng chung dữ liệu từ tổng') !== false, 'Nhan cong tac dung chu khach dat');
ok(preg_match('~name="dung_chung_tong"[^>]*checked~', $man) === 1, 'Dang bat thi cong tac o trang thai bat');
ok(mb_strpos($txt, 'kế toán') !== false, 'Loi nhac duoi cong tac noi ro danh muc ke toan khong theo cong tac');
ok(preg_match('~data-chung-tu="(\d+)"~', $man, $mm) === 1 && (int) $mm[1] >= 1,
   'Canh bao truoc khi tat co so mat hang Tan Phat dang nam tren chung tu');

$form = ['_token' => $tokenCua($man), 'code' => 'ZZDCTA', 'name' => 'ZZDCT Cong ty A', 'status' => 1,
         'co_o_dung_chung' => 1];
list($c) = $tp('POST', $base . "/admin/garages/edit/$A", $form);           // không gửi dung_chung_tong = tắt
ok($c === 302 && (int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$A]) === 0,
   'Tan Phat TAT cong tac tu form (CSRF) -> cot = 0', "HTTP $c");
list($c, $man) = $tp('GET', $base . "/admin/garages/edit/$A");
ok(strpos($man, 'name="dung_chung_tong"') !== false && preg_match('~name="dung_chung_tong"[^>]*checked~', $man) === 0,
   'Mo lai: cong tac o trang thai tat');
list($c) = $tp('POST', $base . "/admin/garages/edit/$A", ['_token' => $tokenCua($man), 'dung_chung_tong' => 1] + $form);
ok((int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$A]) === 1, 'Bat lai tu form -> cot = 1');

/* Form cũ không có ô công tắc (không gửi co_o_dung_chung) thì không đụng tới cờ */
$G->datDungChungTong($A, false);
list($c, $man) = $tp('GET', $base . "/admin/garages/edit/$A");
$tp('POST', $base . "/admin/garages/edit/$A", ['_token' => $tokenCua($man), 'code' => 'ZZDCTA', 'name' => 'ZZDCT Cong ty A', 'status' => 1]);
ok((int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$A]) === 0, 'POST khong co o cong tac: giu nguyen co');
$G->datDungChungTong($A, true);

/* Chủ công ty con không tự bật / tắt được */
$chu = $dangNhap('chugara.sg@gara-mau.test', $mk[1] ?? '');
if ($chu !== null){
    /* Token THẬT của phiên chủ công ty (lấy ở màn có form) — để chắc là bị chặn
       vì không có quyền, không phải vì sai CSRF. */
    list($c, $b) = $chu('GET', $base . '/admin/ho-so');
    $tkChu = $tokenCua($b);
    ok($tkChu !== '', 'Chu cong ty con co token CSRF hop le (de phep thu duoi co nghia)', "HTTP $c");
    list($c, , $l) = $chu('POST', $base . "/admin/garages/edit/$A",
                    ['_token' => $tkChu, 'code' => 'ZZDCTA', 'name' => 'ZZDCT Cong ty A', 'status' => 1, 'co_o_dung_chung' => 1]);
    ok((int) $so("SELECT dung_chung_tong FROM garages WHERE id = ?", [$A]) === 1, 'Chu cong ty con POST tat: KHONG luu duoc', "HTTP $c -> $l");
    ok(strpos($l, 'khong-co-quyen') !== false, 'Chu cong ty con bi day ve trang khong co quyen', "HTTP $c -> $l");
}

// ---------------------------------------------------------------------------
section('HTTP — cong ty da tat nhin thay gi');

$MK2 = 'ZzDct#2026';
/* Nhóm Manager có sẵn (như CachLyGaraTest) — quyền xem Đơn vị tính + Báo giá */
$M = (int) $so("SELECT id FROM `groups` WHERE name = 'Manager' ORDER BY garage_id IS NULL DESC, id LIMIT 1");
if ($M){
    $pdo->prepare("INSERT INTO users (name, email, password, group_id, status, garage_id, create_at)
                   VALUES ('ZZDCT Quan ly A', 'zzdct-a@local.test', ?, ?, 1, ?, NOW())")
        ->execute([\App\core\Hash::make($MK2), $M, $A]);
    $ua = $dangNhap('zzdct-a@local.test', $MK2);
    list($c, $b) = $ua('GET', $base . '/admin/product-units');
    $coMenuDat = strpos($b, '/admin/dat-hang-kho-tong"') !== false;   // đang bật: menu có Đặt hàng kho tổng (nếu nhóm có quyền)
    $G->datDungChungTong($A, false);
    if ($coMenuDat){
        list($c, $b) = $ua('GET', $base . '/admin/product-units');
        ok(strpos($b, '/admin/dat-hang-kho-tong"') === false, 'Tat roi: menu trai an muc Dat hang kho tong');
    }
    /* Đơn vị của Tân Phát KHÁC tên với dòng "thêm nhanh" ở trên (dòng đó A tự có) */
    $dvTong = (string) $so("SELECT name FROM part_units WHERE garage_id IS NULL AND status = 1 AND name <> ? ORDER BY id LIMIT 1",
                           [$tong['part_units']['name']]);
    list($c, $b) = $ua('GET', $base . '/admin/product-units');
    $t = html_entity_decode($b, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $coTong = $dvTong !== '' && preg_match('~>\s*' . preg_quote($dvTong, '~') . '\s*<~u', $t) === 1;
    ok($c === 200 && strpos($t, 'ZZDCT Don vi A') !== false && !$coTong,
       'Man Don vi tinh cua A: chi don vi rieng',
       "HTTP $c, co don vi rieng: " . (strpos($t, 'ZZDCT Don vi A') !== false ? 'co' : 'KHONG')
       . ', co don vi Tan Phat "' . $dvTong . '": ' . ($coTong ? 'CO' : 'khong'));
    list($c, $b) = $ua('GET', $base . "/admin/quotations/edit/$BG");
    $t = html_entity_decode($b, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    ok($c === 200 && strpos($b, '"id":' . $P2['id'] . ',') !== false && strpos($t, $P2['name']) !== false,
       'Mo bao gia cu co hang Tan Phat: o chon van co dung mat hang tren phieu (khong mat dong khi Luu)', "HTTP $c");
    ok(strpos($b, '"id":' . $P['id'] . ',') === false,
       'Man sua bao gia: o chon khong bay hang Tan Phat khac (chua dung)');
    list($c, $b) = $ua('GET', $base . "/admin/quotations/print/$BG");
    if ($c === 200){
        ok(strpos(html_entity_decode($b, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $P2['name']) !== false, 'Ban in bao gia cu van co ten hang');
    }

    list($c, $b) = $ua('GET', $base . '/admin/garage-catalog');
    if ($c === 200){
        $t = html_entity_decode($b, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        ok(mb_strpos($t, 'không dùng chung dữ liệu từ tổng') !== false && strpos($b, 'name="co_mat[]"') === false,
           'Danh muc cua cong ty: thay loi giai thich, khong con bang chon hang kho tong');
        list($c) = $ua('POST', $base . '/admin/garage-catalog/chon',
                       ['_token' => $tokenCua($b), 'co_mat' => [$P2['id']], 'chon' => [$P2['id'] => 1]]);
        ok((int) $so("SELECT COUNT(*) FROM garage_part_prices WHERE garage_id = ? AND part_id = ?", [$A, $P2['id']]) === 0,
           'Gui tay POST chon hang kho tong: khong luu', "HTTP $c");
    }
    list($c, $b) = $ua('GET', $base . '/admin/dat-hang-kho-tong');
    if ($c === 200){
        $t = html_entity_decode($b, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        ok(mb_strpos($t, 'không dùng chung dữ liệu từ tổng') !== false && strpos($b, 'name="sl[') === false,
           'Dat hang kho tong: noi ro vi sao khong dat duoc, khong co bang hang');
    }
    $G->datDungChungTong($A, true);
} else {
    echo "  [SKIP] Khong co nhom Manager he thong.\n";
}

exit(summary());
