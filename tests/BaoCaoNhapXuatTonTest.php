<?php
/**
 * Test BÁO CÁO NHẬP XUẤT TỒN (mục 6 file khách: "Thêm bảng nhập, xuất, tồn").
 *
 * Chạy:  C:\xampp\php\php.exe tests\BaoCaoNhapXuatTonTest.php
 *
 * Mỗi mặt hàng trong kỳ [Từ ngày, Đến ngày]:
 *   Đầu kỳ  = số dư trên thẻ kho NGAY TRƯỚC Từ ngày
 *   Nhập    = phát sinh nhập trong kỳ      Xuất = phát sinh xuất trong kỳ
 *   Cuối kỳ = Đầu kỳ + Nhập − Xuất
 * cả theo SỐ LƯỢNG lẫn GIÁ TRỊ (giá vốn bình quân gia quyền mà thẻ kho đã ghi
 * lúc ghi sổ — không tính lại giá vốn kiểu khác).
 *
 * NGUỒN SỐ LIỆU LÀ `stock_cards` — sổ kho mà MỌI chứng từ ghi sổ đều đi qua
 * (phiếu nhập / xuất, hoá đơn bán, chuyển kho, kiểm kê, đơn web, tồn kho đầu
 * kỳ). Phiếu nháp chưa có dòng thẻ; huỷ ghi sổ là XOÁ dòng thẻ. Nên đọc thẻ kho
 * thì tự nhiên "chỉ chứng từ đã ghi sổ".
 *
 * NĂM CHỖ HỎNG SẼ ÂM THẦM, mỗi chỗ một mục:
 *   1. Phát sinh TRƯỚC Từ ngày bị tính vào Nhập / Xuất (thay vì Đầu kỳ).
 *   2. Phiếu nháp / đã huỷ ghi sổ vẫn được cộng.
 *   3. Chuyển kho giữa hai kho của CÙNG công ty thổi phồng Nhập + Xuất khi xem
 *      "tất cả kho" (hàng không vào, không ra khỏi công ty).
 *   4. Cuối kỳ (Đến ngày = hôm nay) lệch số màn Tồn kho đang hiện.
 *   5. Lọt công ty: công ty A thấy phát sinh ở kho của công ty B — kể cả khi
 *      sửa tay ?warehouse_id= thành kho của B.
 *
 * DỮ LIỆU TEST: tiền tố ZZNXT, phát sinh dồn vào năm 2001 (test khác chạy song
 * song trên cùng CSDL lập phiếu ngày hôm nay). Dọn sạch khi kết thúc.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

use App\core\Model;

echo 'PHP ' . PHP_VERSION . "\n";
$goc  = __DIR__ . '/../';
$base = web_goc();
$LINK = 'bao-cao-nhap-xuat-ton';

// ---------------------------------------------------------------------------
section('Noi day: migration, route, controller, view, menu');

$mg = glob($goc . 'database/migrations/*_000128_*.php');
ok(count($mg) === 1, 'Co migration 000128 khai man hinh');
$src = count($mg) === 1 ? file_get_contents($mg[0]) : '';
ok(strpos($src, "'$LINK'") !== false, "Migration khai link `$LINK`");
ok(!preg_match('~\b(CREATE|ALTER|DROP)\s+TABLE~i', $src),
   'Migration chi them dong (modules + permissions), khong doi cau truc bang — chay TRUOC khi day code duoc');

$rt = codeOnly($goc . 'routes/web.php');
ok(preg_match("~Route::get\('$LINK',\s*'admin/baocaonhapxuatton'\)~", $rt) === 1,
   "Co tuyen GET $LINK -> admin/baocaonhapxuatton");
ok(strpos($rt, "'$LINK/") === false, 'Man bao cao KHONG co duong ghi nao (module chi cap quyen view)');

ok(is_file($goc . 'app/controllers/admin/Baocaonhapxuatton.php'), 'Co controller admin/Baocaonhapxuatton.php');
$ctl = is_file($goc . 'app/controllers/admin/Baocaonhapxuatton.php') ? codeOnly($goc . 'app/controllers/admin/Baocaonhapxuatton.php') : '';
ok(strpos($ctl, 'nhapXuatTon(') !== false, 'Controller doc so lieu qua StocksModel::nhapXuatTon()');

$vf = $goc . 'app/views/admin/' . $LINK . '/index.php';
$v  = is_file($vf) ? file_get_contents($vf) : '';
ok($v !== '', 'Co view admin/' . $LINK . '/index.php');
ok(preg_match('~\S[ \t]*@(if|endif|foreach|endforeach|else)\b~', $v) === 0,
   'Khong co @if / @foreach viet chung dong voi chu (bo dung view in ra nguyen van)');
foreach (['BÁO CÁO NHẬP XUẤT TỒN', 'Từ ngày', 'Đến ngày', 'Kho hàng', 'Trạng thái tồn kho',
          'Tìm mã hàng, tên phụ tùng...', 'Mã hàng còn tồn', 'Giá trị tồn đầu kỳ', 'Giá trị tồn cuối kỳ',
          'Số lượng', 'Giá trị (VNĐ)', 'Hàng hoá', 'Đầu kỳ', 'Nhập', 'Xuất', 'Cuối kỳ'] as $chu){
    ok(mb_strpos($v, $chu) !== false, "View co chu \"$chu\"");
}
ok(strpos($v, '<i class="fas fa-search mr-1"></i> Lọc</button>') !== false
   && strpos($v, 'class="btn btn-sm btn-info"') !== false,
   'Nut loc chuan: btn btn-sm btn-info + kinh lup + chu "Lọc" (commit 336c641)');
ok(strpos($v, 'table-responsive') !== false, 'Bang nam trong .table-responsive (dien thoai truot ngang)');
ok(strpos($v, 'position:sticky') === false && strpos($v, 'position: sticky') === false,
   'Khong ghim cot (khach da bac cot sticky)');
ok(strpos($v, 'phan_trang_html(') !== false, 'Co phan trang nhu cac danh sach khac');
ok(strpos($v, 'text-success') !== false && strpos($v, 'text-danger') !== false,
   'Cot Nhap mau xanh, cot Xuat mau do');

$sb = file_get_contents($goc . 'app/views/layouts/admin/sidebar.php');
ok(preg_match("~'Kho'\s*=>\s*\[[^\]]*'ton-kho',\s*'$LINK'~", $sb) === 1,
   'Menu nhom Kho: Bao cao nhap xuat ton dung ngay sau Ton kho');

$cl = file_get_contents($goc . 'tests/CachLyGaraTest.php');
ok(strpos($cl, "'$LINK' => 4") !== false, 'CachLyGaraTest ghi man moi vao $manRiengGara (buoc 4 — kho)');
ok(strpos($cl, "\"$LINK?warehouse_id=\$khoAId") !== false,
   'CachLyGaraTest do ro ri man moi ca khi sua ?warehouse_id= thanh kho cua cong ty khac');
$rn = file_get_contents($goc . 'tests/run.php');
ok(strpos($rn, "'BaoCaoNhapXuatTonTest.php'") !== false, 'Test nay da dang ky trong tests/run.php');

// ---------------------------------------------------------------------------
try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}

section('Module + quyen trong CSDL (migration 000128 da chay)');

$mod = $pdo->prepare("SELECT id, name, chi_tan_phat FROM modules WHERE link = ?");
$mod->execute([$LINK]);
$mod = $mod->fetch(PDO::FETCH_ASSOC);
ok(!empty($mod), "Bang modules co dong `$LINK`", 'Chua chay migrate.php?');
ok(!empty($mod) && $mod['name'] === 'Báo cáo nhập xuất tồn', 'Ten man: "Báo cáo nhập xuất tồn"', json_encode($mod, JSON_UNESCAPED_UNICODE));
ok(!empty($mod) && (int) $mod['chi_tan_phat'] === 0, 'Man cua MOI cong ty (chi_tan_phat = 0)');
if (!empty($mod)){
    $thieu = $pdo->query("SELECT DISTINCT p.group_id FROM permissions p JOIN modules m ON m.id = p.module_id
                           WHERE m.link = 'ton-kho' AND p.role = 'view'
                             AND p.group_id NOT IN (SELECT group_id FROM permissions WHERE module_id = " . (int) $mod['id'] . " AND role = 'view')")
                ->fetchAll(PDO::FETCH_COLUMN);
    ok(empty($thieu), 'Nhom nao xem duoc Ton kho thi xem duoc Bao cao nhap xuat ton', 'Thieu nhom: ' . implode(',', $thieu));
    $ghi = (int) $pdo->query("SELECT COUNT(*) FROM permissions WHERE module_id = " . (int) $mod['id'] . " AND role <> 'view'")->fetchColumn();
    ok($ghi === 0, 'Chi cap quyen `view` (bao cao chi xem)', "$ghi dong quyen ghi");
}

// ---------------------------------------------------------------------------
section('Dung du lieu thu (ZZNXT, nam 2001)');

require_once $goc . 'app/models/StocksModel.php';
$SM = new StocksModel();
ok(method_exists($SM, 'nhapXuatTon'), 'StocksModel co nhapXuatTon()');
ok(method_exists($SM, 'tongNhapXuatTon'), 'StocksModel co tongNhapXuatTon()');
if (!method_exists($SM, 'nhapXuatTon') || !method_exists($SM, 'tongNhapXuatTon')) exit(summary());

$gA = (int) $pdo->query("SELECT garage_id FROM users WHERE email = 'chugara.sg@gara-mau.test'")->fetchColumn();
$gB = (int) $pdo->query("SELECT id FROM garages WHERE is_master = 0 AND status = 1 AND id <> " . $gA
                        . " ORDER BY id LIMIT 1")->fetchColumn();
$gTong = (int) $pdo->query("SELECT id FROM garages WHERE is_master = 1 ORDER BY id LIMIT 1")->fetchColumn();
if ($gA === 0 || $gB === 0 || $gTong === 0){
    echo "\n[SKIP] Can cong ty tong + cong ty cua chugara.sg + mot cong ty khac (chay tools/tao-du-lieu-gara-mau.php).\n";
    exit(summary());
}

$donSach = function() use ($pdo){
    $kho = $pdo->query("SELECT id FROM warehouses WHERE code LIKE 'ZZNXT%'")->fetchAll(PDO::FETCH_COLUMN);
    $pt  = $pdo->query("SELECT id FROM parts WHERE code LIKE 'ZZNXT%'")->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($kho)){
        $in = implode(',', array_map('intval', $kho));
        $pdo->exec("DELETE i FROM goods_receipt_items i JOIN goods_receipts r ON r.id = i.receipt_id WHERE r.warehouse_id IN ($in)");
        $pdo->exec("DELETE FROM goods_receipts WHERE warehouse_id IN ($in)");
        $pdo->exec("DELETE FROM stock_cards WHERE warehouse_id IN ($in)");
        $pdo->exec("DELETE FROM stocks WHERE warehouse_id IN ($in)");
    }
    if (!empty($pt)){
        $in = implode(',', array_map('intval', $pt));
        $pdo->exec("DELETE FROM goods_receipt_items WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM stock_cards WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM stocks WHERE part_id IN ($in)");
        $pdo->exec("DELETE FROM parts WHERE id IN ($in)");
    }
    $pdo->exec("DELETE FROM warehouses WHERE code LIKE 'ZZNXT%'");
};
$donSach();
register_shutdown_function($donSach);

$bayGio = date('Y-m-d H:i:s');
$ins = function($bang, array $d) use ($pdo){
    $c = array_keys($d);
    $pdo->prepare("INSERT INTO `$bang` (`" . implode('`, `', $c) . "`) VALUES (" . implode(', ', array_fill(0, count($c), '?')) . ")")
        ->execute(array_values($d));
    return (int) $pdo->lastInsertId();
};
$kho = function($ma, $ten, $gara) use ($ins, $bayGio){
    return $ins('warehouses', ['code' => $ma, 'name' => $ten, 'is_default' => 0, 'sort_order' => 99,
                               'status' => 1, 'garage_id' => $gara, 'create_at' => $bayGio]);
};
$hang = function($ma, $ten, $gara, $oem = null) use ($ins, $bayGio){
    return $ins('parts', ['code' => $ma, 'name' => $ten, 'slug' => strtolower($ma), 'item_type' => 'part',
                          'oem_code' => $oem, 'unit_id' => 1, 'price' => 0, 'status' => 1, 'show_on_web' => 0,
                          'garage_id' => $gara, 'create_at' => $bayGio]);
};

$A1 = $kho('ZZNXT-A1', 'ZZNXT Kho A mot', $gA);
$A2 = $kho('ZZNXT-A2', 'ZZNXT Kho A hai', $gA);
$B1 = $kho('ZZNXT-B1', 'ZZNXT Kho B', $gB);
$P1 = $hang('ZZNXT-P1', 'ZZNXT Má phanh trước', $gA, 'ZZNXTOEM1');
$P2 = $hang('ZZNXT-P2', 'ZZNXT Lọc gió', $gA);
$P3 = $hang('ZZNXT-P3', 'ZZNXT Bugi', $gA);
$P4 = $hang('ZZNXT-P4', 'ZZNXT Gạt mưa', $gA);
$P5 = $hang('ZZNXT-P5', 'ZZNXT Dầu máy', $gA);
$PB = $hang('ZZNXT-PB', 'ZZNXT Hàng riêng B', $gB);

/* Ghi sổ ĐÚNG đường controller ghi sổ đi (StocksModel::applyIn / applyOut),
   dưới danh nghĩa công ty sở hữu kho. Số chứng từ riêng từng dòng để huỷ ghi
   sổ (reverseDoc) không đụng nhầm phiếu khác. */
$soCt = 990000;
$vao = function($g, $wh, $pt, $sl, $gia, $ngay, $loai = 'receipt') use ($SM, &$soCt){
    $soCt++; $id = $soCt;
    Model::trongGara($g, function() use ($SM, $wh, $pt, $sl, $gia, $ngay, $loai, $id){
        $SM->applyIn($wh, $pt, $sl, $gia, $loai, $id, 'ZZNXT-' . $id, $ngay);
    });
    return $id;
};
$ra = function($g, $wh, $pt, $sl, $ngay, $loai = 'issue') use ($SM, &$soCt){
    $soCt++; $id = $soCt;
    return Model::trongGara($g, function() use ($SM, $wh, $pt, $sl, $ngay, $loai, $id){
        return $SM->applyOut($wh, $pt, $sl, $loai, $id, 'ZZNXT-' . $id, $ngay);
    });
};

// Công ty A
$vao($gA, $A1, $P3, 2, 10000, '2001-01-05');                  // P3: vào rồi ra hết TRƯỚC kỳ
$ra ($gA, $A1, $P3, 2, '2001-01-06', 'sale_invoice');
$vao($gA, $A1, $P1, 10, 100000, '2001-02-10');                // trước kỳ
$ra ($gA, $A1, $P1, 4, '2001-02-20');                         // trước kỳ -> đầu kỳ 6 / 600.000
$vao($gA, $A1, $P1, 10, 130000, '2001-03-05');                // trong kỳ: bình quân 118.750
$ra ($gA, $A1, $P1, 5, '2001-03-10', 'sale_invoice');         // trong kỳ: giá vốn 593.750
$ckAvg = $ra($gA, $A1, $P1, 3, '2001-03-15', 'transfer_out'); // chuyển kho A1 -> A2
$soCt++;
Model::trongGara($gA, function() use ($SM, $A2, $P1, $ckAvg, $soCt){
    $SM->applyIn($A2, $P1, 3, $ckAvg, 'transfer_in', $soCt - 1, 'ZZNXT-CK', '2001-03-15');
});
$vao($gA, $A1, $P2, 4, 50000, '2001-03-20');                  // P2: phát sinh đầu tiên trong kỳ
$huy = $vao($gA, $A1, $P2, 100, 1, '2001-03-25');              // ghi sổ rồi HUỶ GHI SỔ
Model::trongGara($gA, function() use ($SM, $A1, $P2, $huy){ $SM->reverseDoc($A1, $P2, 'receipt', $huy); });
/* Số phiếu lấy đúng cách controller lấy (nextNo) — số tự đặt kiểu "ZZNXT-..."
   không có đuôi số làm nextNo() của công ty A quay về PNK-000001 và phiếu thật
   lập sau đó đâm vào khoá duy nhất (đã gặp khi viết test này). */
require_once $goc . 'app/models/GoodsReceiptsModel.php';
$soNhap = Model::trongGara($gA, function(){ return (new GoodsReceiptsModel())->nextNo(); });
$nhap = $ins('goods_receipts', ['receipt_no' => $soNhap, 'receipt_type' => 'nhap_mua', 'warehouse_id' => $A1,
                                'receipt_date' => '2001-03-22', 'total_amount' => 777 * 9000, 'status' => 0,
                                'garage_id' => $gA, 'create_at' => $bayGio]);   // phiếu NHÁP, chưa ghi sổ
$ins('goods_receipt_items', ['receipt_id' => $nhap, 'part_id' => $P2, 'quantity' => 777, 'unit_cost' => 9000, 'amount' => 777 * 9000]);
$vao($gA, $A1, $P1, 2, 120000, '2001-04-05');                 // SAU kỳ
$vao($gA, $A1, $P4, 1, 1000, '2001-05-01');                   // P4: chỉ có phát sinh SAU kỳ
// Công ty B — cùng mã P1 (engine kho không chặn mã hàng), và hàng riêng của B
$vao($gB, $B1, $P1, 50, 999000, '2001-03-07');
$vao($gB, $B1, $PB, 7, 777000, '2001-03-08');

ok(abs($ckAvg - 118750) < 0.001, 'Gia von chuyen kho = binh quan cua kho xuat (118.750)', (string) $ckAvg);

$bc = function($g, $tu, $den, $wh = 0, $tim = 'ZZNXT', $tt = 'tat_ca') use ($SM){
    return Model::trongGara($g, function() use ($SM, $tu, $den, $wh, $tim, $tt){
        return $SM->nhapXuatTon($tu, $den, $wh, $tim, $tt);
    });
};
$theoMa = function($rows){ $r = []; foreach ((array) $rows as $x) $r[$x['code']] = $x; return $r; };
$gan = function($a, $b, $sai = 0.005){ return abs((float) $a - (float) $b) <= $sai; };
$dung = function($r, array $mong) use ($gan){
    foreach ($mong as $k => $v) if (!isset($r[$k]) || !$gan($r[$k], $v)) return false;
    return true;
};
$xem = function($r){
    return json_encode(array_intersect_key((array) $r, array_flip(['dau_sl','dau_gt','nhap_sl','nhap_gt','xuat_sl','xuat_gt','cuoi_sl','cuoi_gt'])));
};

// ---------------------------------------------------------------------------
section('1. Ky 01/03 – 31/03/2001, tat ca kho cua cong ty A');

$tat = $bc($gA, '2001-03-01', '2001-03-31');
$m   = $theoMa($tat);
ok(isset($m['ZZNXT-P1'], $m['ZZNXT-P2'], $m['ZZNXT-P3']) && count($m) === 3,
   'Dung ba ma hang (P4 chi co phat sinh SAU ky, PB la hang cua cong ty B)', json_encode(array_keys($m)));
$r1 = isset($m['ZZNXT-P1']) ? $m['ZZNXT-P1'] : [];
ok($dung($r1, ['dau_sl' => 6, 'dau_gt' => 600000]),
   'P1 Dau ky = so du TRUOC Tu ngay: 6 cai / 600.000 (nhap 10, xuat 4 thang 2)', $xem($r1));
ok($dung($r1, ['nhap_sl' => 10, 'nhap_gt' => 1300000]),
   'P1 Nhap chi tinh trong ky: 10 / 1.300.000 — KHONG gom lan nhap thang 2, thang 4, KHONG gom 50 cai ben cong ty B', $xem($r1));
ok($dung($r1, ['xuat_sl' => 5, 'xuat_gt' => 593750]),
   'P1 Xuat = 5 cai ban ra x gia von binh quan 118.750 = 593.750; chuyen kho noi bo KHONG tinh', $xem($r1));
ok($dung($r1, ['cuoi_sl' => 11, 'cuoi_gt' => 1306250]), 'P1 Cuoi ky 11 / 1.306.250 (8 o kho A1 + 3 o kho A2)', $xem($r1));
$r2 = isset($m['ZZNXT-P2']) ? $m['ZZNXT-P2'] : [];
ok($dung($r2, ['dau_sl' => 0, 'nhap_sl' => 4, 'nhap_gt' => 200000, 'xuat_sl' => 0, 'cuoi_sl' => 4, 'cuoi_gt' => 200000]),
   'P2: chi 4 cai da ghi so — phieu NHAP (777 cai) va phieu da HUY GHI SO (100 cai) khong tinh', $xem($r2));
$r3 = isset($m['ZZNXT-P3']) ? $m['ZZNXT-P3'] : [];
ok($dung($r3, ['dau_sl' => 0, 'nhap_sl' => 0, 'xuat_sl' => 0, 'cuoi_sl' => 0, 'cuoi_gt' => 0]),
   'P3 (vao ra het tu thang 1) van co dong, toan so 0', $xem($r3));
ok(isset($r1['name'], $r1['unit_name']) && $r1['name'] === 'ZZNXT Má phanh trước' && $r1['unit_name'] === 'Cái',
   'Dong co ten hang + don vi tinh', json_encode($r1, JSON_UNESCAPED_UNICODE));
ok(array_column((array) $tat, 'code') === ['ZZNXT-P3', 'ZZNXT-P2', 'ZZNXT-P1'],
   'Xep theo ten hang (Bugi, Loc gio, Ma phanh)', json_encode(array_column((array) $tat, 'code')));

$lech = [];
foreach ((array) $tat as $r){
    if (!$gan($r['cuoi_sl'], $r['dau_sl'] + $r['nhap_sl'] - $r['xuat_sl'], 1e-6)
        || !$gan($r['cuoi_gt'], $r['dau_gt'] + $r['nhap_gt'] - $r['xuat_gt'])) $lech[] = $r['code'];
}
ok(empty($lech), 'Moi dong: Cuoi ky = Dau ky + Nhap - Xuat (so luong lan gia tri)', implode(',', $lech));

$tong = $SM->tongNhapXuatTon($tat);
ok((int) $tong['con_ton'] === 2, 'The "Ma hang con ton" = 2 (P1, P2)', json_encode($tong));
ok($gan($tong['dau_gt'], 600000) && $gan($tong['cuoi_gt'], 1506250),
   'The gia tri ton dau ky 600.000 / cuoi ky 1.506.250', json_encode($tong));
ok($gan($tong['nhap_gt'], 1500000) && $gan($tong['xuat_gt'], 593750) && $gan($tong['cuoi_sl'], 15),
   'Dong tong: nhap 1.500.000 / xuat 593.750 / cuoi 15 cai', json_encode($tong));

// ---------------------------------------------------------------------------
section('3. Chuyen kho: xem tung kho thi co, xem tat ca kho thi khong thoi phong');

$k1 = $theoMa($bc($gA, '2001-03-01', '2001-03-31', $A1));
$k2 = $theoMa($bc($gA, '2001-03-01', '2001-03-31', $A2));
ok(isset($k1['ZZNXT-P1']) && $dung($k1['ZZNXT-P1'], ['dau_sl' => 6, 'nhap_sl' => 10, 'xuat_sl' => 8, 'xuat_gt' => 950000,
                                                       'cuoi_sl' => 8, 'cuoi_gt' => 950000]),
   'Kho A1: Xuat 8 = 5 ban + 3 chuyen sang A2 (950.000)', isset($k1['ZZNXT-P1']) ? $xem($k1['ZZNXT-P1']) : 'khong co dong');
ok(array_keys($k2) === ['ZZNXT-P1'] && $dung($k2['ZZNXT-P1'], ['dau_sl' => 0, 'nhap_sl' => 3, 'nhap_gt' => 356250,
                                                                'xuat_sl' => 0, 'cuoi_sl' => 3, 'cuoi_gt' => 356250]),
   'Kho A2: chi P1, Nhap 3 nhan tu A1 (356.250)', json_encode(array_map($xem, $k2)));
ok(isset($k1['ZZNXT-P2'], $k1['ZZNXT-P3']) && count($k1) === 3, 'Kho A1 co ca P2, P3', json_encode(array_keys($k1)));

// ---------------------------------------------------------------------------
section('Trang thai ton kho + o tim');

$ma = function($rows){ return array_column((array) $rows, 'code'); };
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'ZZNXT', 'con_ton')) === ['ZZNXT-P2', 'ZZNXT-P1'], 'Con ton: P2, P1');
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'ZZNXT', 'het_hang')) === ['ZZNXT-P3'], 'Het hang: P3');
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'ZZNXT', 'phat_sinh')) === ['ZZNXT-P2', 'ZZNXT-P1'], 'Co phat sinh trong ky: P2, P1');
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'ZZNXT', 'la-hoac')) === ['ZZNXT-P3', 'ZZNXT-P2', 'ZZNXT-P1'],
   'Trang thai la -> coi nhu Tat ca');
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'ZZNXTOEM1')) === ['ZZNXT-P1'], 'Tim theo ma OEM');
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'Lọc gió')) === ['ZZNXT-P2'], 'Tim theo ten hang');
ok($ma($bc($gA, '2001-03-01', '2001-03-31', 0, 'zznxt-p3')) === ['ZZNXT-P3'], 'Tim theo ma hang (khong phan biet hoa thuong)');
ok($ma($bc($gA, '2001-01-01', '2001-01-31')) === ['ZZNXT-P3'], 'Thang 1: chi P3 (P1 chua co phat sinh nao)');
$t1 = $theoMa($bc($gA, '2001-01-01', '2001-01-31'));
ok(isset($t1['ZZNXT-P3']) && $dung($t1['ZZNXT-P3'], ['dau_sl' => 0, 'nhap_sl' => 2, 'nhap_gt' => 20000, 'xuat_sl' => 2, 'xuat_gt' => 20000, 'cuoi_sl' => 0]),
   'Thang 1: P3 nhap 2 xuat 2', isset($t1['ZZNXT-P3']) ? $xem($t1['ZZNXT-P3']) : '');
$dao = $theoMa($bc($gA, '2001-03-31', '2001-03-01'));
ok(isset($dao['ZZNXT-P1']) && $dung($dao['ZZNXT-P1'], ['dau_sl' => 6, 'nhap_sl' => 10, 'cuoi_sl' => 11]),
   'Tu ngay > Den ngay: tu doi cho, khong ra bang rong', isset($dao['ZZNXT-P1']) ? $xem($dao['ZZNXT-P1']) : '');

// ---------------------------------------------------------------------------
section('4. Den ngay = hom nay: Cuoi ky khop man Ton kho');

$homNay = date('Y-m-d');
/* Đúng hàm màn Tồn kho gọi (Tonkho::index -> getStockList), cùng kho, cùng ô tìm */
$tk = function($g, $wh, $tim) use ($SM){
    $r = [];
    foreach ((array) Model::trongGara($g, function() use ($SM, $wh, $tim){ return $SM->getStockList($wh, $tim); }) as $s){
        $p = (int) $s['part_id'];
        if (!isset($r[$p])) $r[$p] = ['sl' => 0.0, 'gt' => 0.0];
        $r[$p]['sl'] += (float) $s['quantity'];
        $r[$p]['gt'] += (float) $s['quantity'] * (float) $s['avg_cost'];
    }
    return $r;
};
$soVoiTonKho = function($g, $wh, $tim) use ($bc, $tk, $homNay, $gan){
    $ton  = $tk($g, $wh, $tim);
    $lech = []; $dem = 0;
    foreach ((array) $bc($g, date('Y-m-01'), $homNay, $wh, $tim) as $r){
        $dem++;
        $p = (int) $r['part_id'];
        $sl = isset($ton[$p]) ? $ton[$p]['sl'] : 0.0;
        $gt = isset($ton[$p]) ? $ton[$p]['gt'] : 0.0;
        if (!$gan($r['cuoi_sl'], $sl, 1e-6) || !$gan($r['cuoi_gt'], $gt, 1.0)) $lech[] = $r['code'] . " ($r[cuoi_sl] vs $sl)";
        unset($ton[$p]);
    }
    foreach ($ton as $p => $t) if (abs($t['sl']) > 1e-9) $lech[] = "#$p co ton $t[sl] ma khong co dong bao cao";
    return [$dem, $lech];
};
list($dem, $lech) = $soVoiTonKho($gA, 0, 'ZZNXT');
ok($dem === 4 && empty($lech), 'Cong ty A, tat ca kho, hang ZZNXT: Cuoi ky = so luong + gia tri man Ton kho', "$dem dong | " . implode('; ', $lech));
list($dem, $lech) = $soVoiTonKho($gA, $A1, 'ZZNXT');
ok($dem === 4 && empty($lech), 'Cong ty A, kho A1: Cuoi ky = man Ton kho chon kho A1', "$dem dong | " . implode('; ', $lech));
$hn = $theoMa($bc($gA, '2001-03-01', $homNay));
ok(isset($hn['ZZNXT-P1'], $hn['ZZNXT-P4']) && $dung($hn['ZZNXT-P1'], ['cuoi_sl' => 13, 'cuoi_gt' => 1546250]),
   'Tu 01/03/2001 toi hom nay: P1 cuoi 13 / 1.546.250 (them lan nhap thang 4), P4 hien ra',
   isset($hn['ZZNXT-P1']) ? $xem($hn['ZZNXT-P1']) : '');
/* Số liệu THẬT của từng công ty (không chỉ hàng ZZNXT) */
foreach ([$gTong, $gA, $gB] as $g){
    list($dem, $lech) = $soVoiTonKho($g, 0, '');
    ok(empty($lech), "Cong ty $g, so lieu that: Cuoi ky hom nay = man Ton kho ($dem dong)", implode('; ', array_slice($lech, 0, 5)));
}

// ---------------------------------------------------------------------------
section('5. Cach ly cong ty');

$mB = $theoMa($bc($gB, '2001-03-01', '2001-03-31'));
ok(array_keys($mB) === ['ZZNXT-PB', 'ZZNXT-P1'] || array_keys($mB) === ['ZZNXT-P1', 'ZZNXT-PB'],
   'Cong ty B chi thay hai ma cua kho minh', json_encode(array_keys($mB)));
ok(isset($mB['ZZNXT-P1']) && $dung($mB['ZZNXT-P1'], ['dau_sl' => 0, 'nhap_sl' => 50, 'nhap_gt' => 49950000, 'cuoi_sl' => 50]),
   'Cong ty B: P1 chi co 50 cai cua B — khong lan dau ky / nhap / xuat cua A', isset($mB['ZZNXT-P1']) ? $xem($mB['ZZNXT-P1']) : '');
ok($bc($gA, '2001-03-01', '2001-03-31', $B1) === [],
   'Cong ty A hoi ?warehouse_id= kho cua B: KHONG ra dong nao');
ok($bc($gB, '2001-03-01', '2001-03-31', $A1) === [],
   'Cong ty B hoi kho A1 cua A: KHONG ra dong nao');
ok($bc($gA, '2001-01-01', $homNay, 0, 'ZZNXT-PB') === [], 'Cong ty A tim ma hang rieng cua B: khong thay');
ok(Model::trongGara(0, function() use ($SM){ return $SM->nhapXuatTon('2001-01-01', date('Y-m-d'), 0, '', 'tat_ca'); }) === [],
   'Khong xac dinh duoc cong ty (dong): bao cao rong');

// ---------------------------------------------------------------------------
section('HTTP — man hinh that');

$MK   = 'Gara@2026';     // MK_MAU trong tools/tao-du-lieu-gara-mau.php — chi co o may local
$jars = [];
register_shutdown_function(function() use (&$jars){ foreach ($jars as $j) @unlink($j); });
$http = function($method, $url, $jar, $data = null){
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30,
    ]);
    if ($method === 'POST'){
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $raw  = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    $body = $raw === false ? '' : substr($raw, (int) $info['header_size']);
    return ['code' => (int) $info['http_code'], 'loc' => (string) $info['redirect_url'], 'body' => $body,
            'text' => html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8')];
};
$token = function($h){ return preg_match('~name="_token" value="([^"]+)"~', $h, $m) ? $m[1] : ''; };
$dangNhap = function($email) use ($http, $token, $base, $MK, &$jars){
    $jar = tempnam(sys_get_temp_dir(), 'zznxt'); $jars[] = $jar;
    $r = $http('GET', "$base/dang-nhap", $jar);
    if ($r['code'] === 0) return null;
    $http('POST', "$base/dang-nhap", $jar, ['email' => $email, 'password' => $MK, '_token' => $token($r['body'])]);
    return $jar;
};
$khongLoi = function($r){
    foreach (['Fatal error', 'Warning:', 'Notice:', 'Deprecated:', 'Parse error', 'Uncaught', 'Undefined'] as $l){
        if (strpos($r['text'], $l) !== false) return $l;
    }
    return '';
};
/* Một ô của bảng: lấy theo dòng có mã hàng, rồi các ô số theo thứ tự cột */
$dongBang = function($r, $maHang){
    if (!preg_match('~<tr[^>]*>(?:(?!</tr>).)*?' . preg_quote($maHang, '~') . '(?:(?!</tr>).)*</tr>~s', $r['text'], $m)) return null;
    preg_match_all('~<td[^>]*>(.*?)</td>~s', $m[0], $o);
    return array_map(function($x){ return trim(preg_replace('~\s+~u', ' ', strip_tags($x))); }, $o[1]);
};

$jarM = $dangNhap('chugara.sg@gara-mau.test');
if ($jarM === null){
    echo "\n[SKIP] Apache khong chay (localhost:88) — bo qua phan goi HTTP that.\n";
    exit(summary());
}

$r = $http('GET', "$base/admin/$LINK", $jarM);
ok($r['code'] === 200, 'Chu cong ty mo man mac dinh: HTTP 200', 'HTTP ' . $r['code'] . ' -> ' . $r['loc']);
ok($khongLoi($r) === '', 'Khong co loi PHP tren trang', $khongLoi($r));
ok(mb_strpos($r['text'], 'BÁO CÁO NHẬP XUẤT TỒN') !== false, 'Tieu de "BÁO CÁO NHẬP XUẤT TỒN"');
ok(strpos($r['body'], 'name="tu" value="' . date('Y-m-01') . '"') !== false
   && strpos($r['body'], 'name="den" value="' . $homNay . '"') !== false,
   'Mac dinh: tu ngay dau thang toi hom nay');
foreach (['Tất cả hàng hoá', 'Còn tồn', 'Hết hàng', 'Có phát sinh trong kỳ', 'Mã hàng còn tồn',
          'Giá trị tồn đầu kỳ', 'Giá trị tồn cuối kỳ', 'Giá trị (VNĐ)'] as $chu){
    ok(mb_strpos($r['text'], $chu) !== false, "Trang co \"$chu\"");
}
ok(strpos($r['body'], 'ZZNXT Kho A mot') !== false && strpos($r['body'], 'ZZNXT Kho B') === false,
   'O chon kho: co kho cua cong ty minh, KHONG co kho cua cong ty B');
ok(strpos($r['body'], "/admin/$LINK\"") !== false || strpos($r['body'], "/admin/$LINK'") !== false,
   'Menu trai co muc Bao cao nhap xuat ton');

$q = "$base/admin/$LINK?tu=2001-03-01&den=2001-03-31&keyword=ZZNXT";
$r = $http('GET', $q, $jarM);
ok($r['code'] === 200 && $khongLoi($r) === '', 'Loc ky 03/2001: HTTP 200, khong loi PHP', 'HTTP ' . $r['code'] . ' ' . $khongLoi($r));
ok(strpos($r['text'], 'ZZNXT-P1') !== false && strpos($r['text'], 'ZZNXT-P2') !== false && strpos($r['text'], 'ZZNXT-P3') !== false,
   'Bang co P1, P2, P3');
ok(strpos($r['text'], 'ZZNXT-PB') === false && strpos($r['text'], 'ZZNXT-P4') === false,
   'Bang KHONG co hang cua cong ty B, KHONG co hang chi phat sinh sau ky');
ok(strpos($r['text'], '600.000') !== false && strpos($r['text'], '1.506.250') !== false,
   'The tong: gia tri dau ky 600.000, cuoi ky 1.506.250');
$d1 = $dongBang($r, 'ZZNXT-P1');
ok($d1 !== null && array_slice($d1, -4) === ['6', '10', '5', '11'],
   'Che do So luong, dong P1: Dau 6 | Nhap 10 | Xuat 5 | Cuoi 11', json_encode($d1, JSON_UNESCAPED_UNICODE));
ok($d1 !== null && mb_strpos($d1[0], 'ZZNXT Má phanh trước') !== false && mb_strpos($d1[0], 'ZZNXT-P1 · Cái') !== false,
   'O Hang hoa: ten, duoi la "MA · don vi"', json_encode($d1, JSON_UNESCAPED_UNICODE));

$r = $http('GET', $q . '&xem=gia_tri', $jarM);
$d1 = $dongBang($r, 'ZZNXT-P1');
ok($d1 !== null && array_slice($d1, -4) === ['600.000', '1.300.000', '593.750', '1.306.250'],
   'Che do Gia tri (VND), dong P1: 600.000 | 1.300.000 | 593.750 | 1.306.250', json_encode($d1, JSON_UNESCAPED_UNICODE));
ok(preg_match('~href="[^"]*xem=so_luong[^"]*"~', $r['body']) === 1, 'Nut chuyen ve "Số lượng" giu nguyen bo loc');

$r = $http('GET', $q . '&warehouse_id=' . $A2, $jarM);
$d1 = $dongBang($r, 'ZZNXT-P1');
ok($d1 !== null && array_slice($d1, -4) === ['0', '3', '0', '3'] && strpos($r['text'], 'ZZNXT-P2') === false,
   'Chon kho A2: P1 nhap 3 (chuyen tu A1), khong co P2', json_encode($d1));

$r = $http('GET', $q . '&warehouse_id=' . $B1, $jarM);
ok($r['code'] === 200 && strpos($r['text'], 'ZZNXT-P1') === false && strpos($r['text'], '49.950.000') === false,
   'Sua tay ?warehouse_id= thanh kho cua cong ty B: khong lo gi');

$r = $http('GET', $q . '&trang_thai=het_hang', $jarM);
ok(strpos($r['text'], 'ZZNXT-P3') !== false && strpos($r['text'], 'ZZNXT-P1') === false, 'Loc Het hang qua web: chi P3');

$r = $http('GET', $q . '&per_page=10&page=9', $jarM);
ok($r['code'] === 200 && strpos($r['text'], 'ZZNXT-P1') !== false, 'Trang vuot qua so trang: ve trang cuoi, van co du lieu');

/* Phiếu nháp -> ghi sổ -> huỷ ghi sổ, đi ĐÚNG đường controller của màn Phiếu nhập kho */
section('2. Qua web: phieu nhap nhap -> ghi so -> huy ghi so');

$qHn = "$base/admin/$LINK?tu=" . date('Y-m-01') . "&den=$homNay&keyword=ZZNXT-P5";
$tkn = $token($http('GET', "$base/admin/goods-receipts/add", $jarM)['body']);
$kqLap = $http('POST', "$base/admin/goods-receipts/add", $jarM, [
    '_token' => $tkn, 'type' => 'nhap_khac', 'warehouse_id' => $A1, 'receipt_date' => $homNay,
    'line_part' => [$P5], 'line_qty' => [7], 'line_cost' => [20000], 'line_note' => [''], 'line_loc_id' => [''],
]);
$pn = (int) $pdo->query("SELECT id FROM goods_receipts WHERE warehouse_id = $A1 AND status = 0 AND id <> $nhap ORDER BY id DESC LIMIT 1")->fetchColumn();
$loiLap = '';
if ($pn === 0 && $kqLap['loc'] !== ''){
    $tb = $http('GET', $kqLap['loc'], $jarM);
    if (preg_match_all('~class="(?:alert[^"]*|invalid-feedback[^"]*|text-danger[^"]*)"[^>]*>(.*?)</~s', $tb['text'], $mm)){
        $loiLap = implode(' | ', array_filter(array_map(function($x){ return trim(strip_tags($x)); }, $mm[1])));
    }
}
ok($pn > 0, 'Lap duoc phieu nhap nhap cho P5 qua web',
   'HTTP ' . $kqLap['code'] . ' -> ' . $kqLap['loc'] . ' | ' . $loiLap);
if ($pn > 0){
    /* Xét theo DÒNG bảng, không theo cả trang: ô tìm đang in lại chữ "ZZNXT-P5" */
    $r = $http('GET', $qHn, $jarM);
    ok($r['code'] === 200 && $dongBang($r, 'ZZNXT-P5') === null, 'Phieu NHAP (chua ghi so): P5 chua len bao cao');
    $http('GET', "$base/admin/goods-receipts/post/$pn", $jarM);
    $r = $http('GET', $qHn, $jarM);
    $d5 = $dongBang($r, 'ZZNXT-P5');
    ok($d5 !== null && array_slice($d5, -4) === ['0', '7', '0', '7'], 'Ghi so xong: P5 Nhap 7, Cuoi 7', json_encode($d5));
    $http('GET', "$base/admin/goods-receipts/unpost/$pn", $jarM);
    $r = $http('GET', $qHn, $jarM);
    ok($r['code'] === 200 && $dongBang($r, 'ZZNXT-P5') === null, 'Huy ghi so: P5 roi khoi bao cao');
    ok((int) $pdo->query("SELECT status FROM goods_receipts WHERE id = $pn")->fetchColumn() === 0,
       'Phieu tro lai trang thai nhap sau khi huy ghi so');
}

section('HTTP — nhan vien + cong ty tong');

$jarS = $dangNhap('covan.sg@gara-mau.test');
$r = $http('GET', $q, $jarS);
ok($r['code'] === 200 && $khongLoi($r) === '' && strpos($r['text'], 'ZZNXT-P1') !== false,
   'Nhan vien (nhom Staff, co quyen xem Ton kho) mo duoc bao cao', 'HTTP ' . $r['code'] . ' -> ' . $r['loc']);

$jarT = $dangNhap('admin@gara-mau.test');
$r = $http('GET', $q, $jarT);
ok($r['code'] === 200 && $khongLoi($r) === '', 'Quan tri cong ty tong mo duoc bao cao', 'HTTP ' . $r['code'] . ' -> ' . $r['loc'] . ' ' . $khongLoi($r));
ok(strpos($r['text'], 'ZZNXT-P1') === false, 'Cong ty tong KHONG thay phat sinh o kho cua cong ty A');

// ---------------------------------------------------------------------------
$donSach();
ok((int) $pdo->query("SELECT COUNT(*) FROM parts WHERE code LIKE 'ZZNXT%'")->fetchColumn() === 0
   && (int) $pdo->query("SELECT COUNT(*) FROM warehouses WHERE code LIKE 'ZZNXT%'")->fetchColumn() === 0,
   'Da don sach du lieu test');

echo "\n";
exit(summary());
