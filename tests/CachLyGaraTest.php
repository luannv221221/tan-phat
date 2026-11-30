<?php
/**
 * Test CÁCH LY GARA — các gara độc lập không thấy dữ liệu của nhau.
 *
 * Chạy:  C:\xampp\php\php.exe tests\CachLyGaraTest.php
 *
 * Thiết kế: docs/superpowers/specs/2026-09-22-gara-doc-lap-tren-nen-tang-design.md
 *
 * Dựng ba gara tạm: ZZGA, ZZGB (đang hoạt động) và ZZGK (bị khoá), cùng các
 * tài khoản tạm `zz-cl-*@local.test`. Dọn sạch khi xong — kể cả khi test chết
 * giữa chừng (register_shutdown_function).
 *
 * Bước 1 (nền) có: migration 000076, gara làm việc theo tài khoản, đóng khi
 * thiếu gara, lớp Model gốc, cờ "chỉ Tân Phát". Các bước sau phủ thêm từng
 * nhóm màn hình vào đây.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc  = __DIR__ . '/../';
$base = web_goc();

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}

$mot = function($sql, $b = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($b); return $st->fetch(PDO::FETCH_ASSOC) ?: []; };
$so  = function($sql, $b = []) use ($pdo){ $st = $pdo->prepare($sql); $st->execute($b); return (int) $st->fetchColumn(); };
$cot = function($bang) use ($pdo){ return $pdo->query("SHOW COLUMNS FROM `$bang`")->fetchAll(PDO::FETCH_COLUMN); };

/* Dọn rác — chạy trước (lần trước chết giữa chừng) và khi kết thúc.
   Xoá theo thứ tự con trước cha (khoá ngoại RESTRICT). Mỗi câu bọc try: bảng /
   cột chưa có (CSDL chưa migrate tới bước đó) thì bỏ qua câu đó. */
$donSach = function() use ($pdo){
    $g  = "SELECT id FROM (SELECT id FROM garages WHERE code LIKE 'ZZG%') zg";
    $cau = [];
    /* Chứng từ do tài khoản tạm lập — dọn TRƯỚC khi xoá tài khoản (cần email để
       nhận ra). Khi chặn gara đang hỏng (thử phá), chứng từ gara B lập có thể
       không mang gara nào; không dọn ở đây thì lần chạy lại migration 000076
       gán chúng về gara tổng — lẫn vào dữ liệu thật của Tân Phát. */
    foreach (['warranty_handovers', 'warranty_requests', 'sales_invoices', 'quotations', 'receptions',
              'goods_receipts', 'goods_issues', 'stock_takes', 'warehouse_transfers'] as $b){
        $cau[] = "DELETE x FROM `$b` x JOIN users u ON u.id = x.created_by WHERE u.email LIKE 'zz-cl-%@local.test'";
    }
    $cau = array_merge($cau, [
        "DELETE t FROM login_tokens t JOIN users u ON u.id = t.user_id WHERE u.email LIKE 'zz-cl-%@local.test'",
        "DELETE FROM users WHERE email LIKE 'zz-cl-%@local.test'",
        // Nhóm quyền riêng của gara tạm (tạo ở cuối file) — sau users, trước garages
        "DELETE p FROM permissions p JOIN `groups` gr ON gr.id = p.group_id WHERE gr.garage_id IN ($g)",
        "DELETE FROM `groups` WHERE garage_id IN ($g)",
        /* Chứng từ trỏ vào kho / hàng riêng của gara tạm mà KHÔNG mang gara tạm
           (chỉ có khi chặn gara đang hỏng — thử phá): không dọn thì khoá ngoại
           giữ kho / hàng / gara tạm lại và lần chạy sau không dựng được gara. */
        "DELETE i FROM sales_invoice_items i JOIN parts p ON p.id = i.part_id WHERE p.garage_id IN ($g)",
        "DELETE i FROM quotation_items i JOIN parts p ON p.id = i.part_id WHERE p.garage_id IN ($g)",
        "DELETE i FROM sales_invoice_items i JOIN sales_invoices x ON x.id = i.invoice_id JOIN warehouses w ON w.id = x.warehouse_id WHERE w.garage_id IN ($g) OR w.code LIKE 'ZZCL-%'",
        "DELETE x FROM sales_invoices x JOIN warehouses w ON w.id = x.warehouse_id WHERE w.garage_id IN ($g) OR w.code LIKE 'ZZCL-%'",
        "DELETE FROM warranty_handovers WHERE garage_id IN ($g)",
        "DELETE FROM warranty_requests WHERE garage_id IN ($g)",
        "DELETE i FROM sales_invoice_items i JOIN sales_invoices x ON x.id = i.invoice_id WHERE x.garage_id IN ($g)",
        "DELETE FROM sales_invoices WHERE garage_id IN ($g)",
        "DELETE i FROM quotation_items i JOIN quotations x ON x.id = i.quotation_id WHERE x.garage_id IN ($g)",
        "DELETE FROM quotations WHERE garage_id IN ($g)",
        "DELETE FROM receptions WHERE garage_id IN ($g)",
        "DELETE FROM vehicles WHERE garage_id IN ($g)",
        "DELETE FROM goods_receipts WHERE receipt_no LIKE 'ZZCL-%'",
        "DELETE FROM goods_receipts WHERE garage_id IN ($g)",
        "DELETE FROM goods_issues WHERE garage_id IN ($g)",
        "DELETE FROM stock_takes WHERE garage_id IN ($g)",
        "DELETE FROM warehouse_transfers WHERE garage_id IN ($g)",
        "DELETE s FROM stock_cards s JOIN warehouses w ON w.id = s.warehouse_id WHERE w.garage_id IN ($g) OR w.code LIKE 'ZZCL-%'",
        "DELETE s FROM stocks s JOIN warehouses w ON w.id = s.warehouse_id WHERE w.garage_id IN ($g) OR w.code LIKE 'ZZCL-%'",
        "DELETE l FROM warehouse_locations l JOIN warehouses w ON w.id = l.warehouse_id WHERE w.garage_id IN ($g) OR w.code LIKE 'ZZCL-%'",
        "DELETE FROM warehouses WHERE garage_id IN ($g)",
        "DELETE FROM warehouses WHERE code LIKE 'ZZCL-%'",
        "DELETE FROM partners WHERE garage_id IN ($g)",
        "DELETE FROM customer_groups WHERE garage_id IN ($g)",
        "DELETE FROM garage_part_prices WHERE garage_id IN ($g)",
        "DELETE FROM parts WHERE garage_id IN ($g)",
        "DELETE FROM garage_settings WHERE garage_id IN ($g)",
        "DELETE FROM garages WHERE code LIKE 'ZZG%'",
        /* Dòng test tạo ra mà KHÔNG mang gara ZZ — chỉ xảy ra khi chặn gara đang
           hỏng (thử phá), và lần chạy lại migration 000076 gán chúng về gara
           tổng. Dọn theo đúng dấu nhận biết của test này. */
        "DELETE FROM warranty_requests WHERE customer_name = 'ZZ Khach le B'",
        "DELETE FROM receptions WHERE vehicle_id IN (SELECT id FROM (SELECT id FROM vehicles WHERE bien_so_chuan IN ('ZZ911111', 'ZZ822222')) t)",
        "DELETE FROM vehicles WHERE bien_so_chuan IN ('ZZ911111', 'ZZ822222')",
        "DELETE FROM partners WHERE name IN ('ZZ Khach cua A', 'ZZ Khach moi B', 'ZZ Khach trung sdt A', 'ZZ Khach xep nhom A', 'ZZ bi gara B sua')",
    ]);
    foreach ($cau as $c){ try { $pdo->exec($c); } catch (\Throwable $e){} }
};
$donSach();
register_shutdown_function($donSach);

$taoGara = function($ma, $ten, $trangThai = 1) use ($pdo){
    $pdo->prepare("INSERT INTO garages (code, name, is_master, status, sort_order, create_at)
                   VALUES (?, ?, 0, ?, 99, NOW())")->execute([$ma, $ten, $trangThai]);
    return (int) $pdo->lastInsertId();
};
$TP = $so("SELECT id FROM garages WHERE is_master = 1 ORDER BY id LIMIT 1");
if (!$TP){ echo "\n[SKIP] Chua co gara tong.\n"; exit(summary()); }
$GA = $taoGara('ZZGA', 'ZZ Gara A');
$GB = $taoGara('ZZGB', 'ZZ Gara B');
$GK = $taoGara('ZZGK', 'ZZ Gara Khoa', 0);

// ---------------------------------------------------------------------------
section('Migration 000076 — nen gara doc lap');

$bangMoi = [
    'partners'            => 'fk_partner_garage',
    'customer_groups'     => 'fk_cgroup_garage',
    'vehicles'            => 'fk_vehicle_garage',
    'warranty_requests'   => 'fk_warranty_garage',
    'warranty_handovers'  => 'fk_handover_garage',
    'goods_receipts'      => 'fk_receipt_garage',
    'goods_issues'        => 'fk_issue_garage',
    'stock_takes'         => 'fk_take_garage',
    'warehouse_transfers' => 'fk_transfer_garage',
];
$bangCu = ['warehouses', 'users', 'quotations', 'sales_invoices', 'receptions'];

$mg = glob($goc . 'database/migrations/*_nen_gara_doc_lap.php');
ok(count($mg) === 1, 'Co migration nen gara doc lap');

if (count($mg) === 1){
    /* Chứng từ kho lấy gara THEO KHO: dựng một kho của gara B và một phiếu
       nhập chưa có gara trên kho đó, chạy lại migration rồi xem phiếu về đâu. */
    $pdo->prepare("INSERT INTO warehouses (code, name, is_default, sort_order, status, garage_id, create_at)
                   VALUES ('ZZCL-KHOB', 'ZZ Kho B', 0, 99, 1, ?, NOW())")->execute([$GB]);
    $khoB = (int) $pdo->lastInsertId();
    /* Chỉ thử được khi cột còn để NULL — sau 000080 (khoá lại) garage_id đã
       bắt buộc, không còn dòng "chưa có gara" nào để gán nữa. */
    $choNullPn = $so("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_NAME = 'goods_receipts' AND COLUMN_NAME = 'garage_id' AND IS_NULLABLE = 'YES'") === 1;
    if ($choNullPn){
        $pdo->prepare("INSERT INTO goods_receipts (receipt_no, warehouse_id, receipt_date, garage_id, create_at)
                       VALUES ('ZZCL-PN1', ?, CURDATE(), NULL, NOW())")->execute([$khoB]);
    }

    $db = new \App\core\Database();
    $m  = require $mg[0];
    $m->setDb($db);
    ob_start();
    try { $m->up(); $loi = ''; } catch (\Throwable $e){ $loi = $e->getMessage(); }
    ob_end_clean();
    ok($loi === '', 'Chay lai migration khong loi (chay nhieu lan duoc)', $loi);

    /* 000076 bat co `chi_tan_phat` cho mot danh sach man, trong do co `settings`.
       Migration 000086 (07/10/2026) da CO Y mo man Cau hinh cho moi gara — moi
       gara mot website thi phai tu dat duoc ten, logo, hotline cua minh.
       Chay lai migration cu o day keo CSDL ve qua khu, nen phai ap lai cac
       migration sau no. Khong lam thi chinh bo test tu tat tinh nang. */
    foreach (array_merge(
                glob($goc . 'database/migrations/*_mo_cau_hinh_cho_gara.php'),
                glob($goc . 'database/migrations/*_mo_man_noi_dung_cho_gara.php'),
                glob($goc . 'database/migrations/*_mo_man_khach_web_cho_gara.php'),
                /* DANH SACH NAY PHAI DAI THEO: moi migration sau nay go them co
                   `chi_tan_phat` deu phai them vao day. Thieu mot cai thi
                   000076 bat co lai va man do dong cua voi gara, ma hien tuong
                   chi lo ra o khang dinh "Moi man rieng gara deu co ten trong
                   danh sach test" phia duoi — nhin vao kho doan ra nguyen nhan. */
                glob($goc . 'database/migrations/*_nhom_quyen_theo_gara.php'),
                glob($goc . 'database/migrations/*_hang_hoa_day_du_cho_gara.php')
             ) as $sau){
        $ms = require $sau;
        $ms->setDb($db);
        ob_start(); try { $ms->up(); } catch (\Throwable $e){} ob_end_clean();
    }

    foreach (array_merge(array_keys($bangMoi), $bangCu) as $b){
        $co = in_array('garage_id', $cot($b), true);
        ok($co, "`$b` co cot garage_id");
        $trong = $co ? $so("SELECT COUNT(*) FROM `$b` WHERE garage_id IS NULL") : -1;
        ok($trong === 0, "Migration gan het dong cua `$b` vao mot gara", "Con $trong dong garage_id IS NULL");
    }

    if ($choNullPn){
        $pn = $mot("SELECT garage_id FROM goods_receipts WHERE receipt_no = 'ZZCL-PN1'");
        ok(!empty($pn) && (int) $pn['garage_id'] === $GB, 'Phieu nhap lay gara THEO KHO cua no, khong do het ve gara tong',
           'Dang: ' . json_encode($pn));
    }
    /* Xong việc thì bỏ ngay: để lại thì nó thành "phiếu nhập số 1" của gara B và
       phiếu B lập ở bước 4 bị đánh thành số 2. */
    $pdo->exec("DELETE FROM goods_receipts WHERE receipt_no = 'ZZCL-PN1'");

    $luat = [];
    foreach ($pdo->query("SELECT TABLE_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
                          WHERE CONSTRAINT_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'garages'") as $r){
        $luat[$r['TABLE_NAME']] = $r['DELETE_RULE'];
    }
    foreach ($bangMoi as $b => $fk){
        ok(isset($luat[$b]) && $luat[$b] === 'RESTRICT', "Khoa ngoai `$b` -> garages la RESTRICT",
           'SET NULL thi xoa gara xong chung tu thanh "khong cua ai" — khong ai thay nua');
    }

    $coCo = in_array('chi_tan_phat', $cot('modules'), true);
    ok($coCo, '`modules` co cot chi_tan_phat');
    $dsCo = $coCo ? $pdo->query("SELECT link FROM modules WHERE chi_tan_phat = 1")->fetchAll(PDO::FETCH_COLUMN) : [];
    /* SAU MAN NOI DUNG WEB da ra khoi danh sach nay 07/10/2026 (migration
       000088): tin tuc, danh muc tin, banner, menu, thu vien anh, du an. Moi
       gara mot website thi phai tu viet duoc noi dung len trang cua minh.
       Du lieu da tach theo gara o 000087 va model da bat $_theoGara, nen mo man
       KHONG cho ai thay noi dung cua ai. */
    /* DANH SACH NAY NGAN DAN TRONG NGAY 07/10/2026 — moi gara mot website:
         000086  bo `settings`        (tu dat ten, logo, hotline cua minh)
         000088  bo 6 man NOI DUNG    (tin, danh muc tin, banner, menu, thu
                                       vien anh, du an)
         000090  bo 6 man KHACH WEB   (don hang, tai khoan website, hop thu
                                       lien he, ban tin, danh gia, chat)
       Va ngan tiep 08/10/2026 — gara chu dong viec cua minh:
         000093  bo `groups`          (moi gara mot bo nhom quyen rieng, chu
                                       gara tu phan quyen cho nhan vien)
         000094  bo 8 man HANG HOA    (hang hoa, dich vu, danh muc, thong so,
                                       thuong hieu, xuat xu, hang san xuat,
                                       don vi tinh — khai hang cua chinh minh)

       CON LAI DUNG CHIN MAN, va moi man con lai o day deu co LY DO RIENG, khong
       phai "chua kip mo":
         6 danh muc XE  Toyota Camry 2020 la mot voi moi gara; khong ai can ban
                        rieng, va Tan Phat giu danh muc do cho ca nen tang.
         garages        khai gara la viec cua nguoi van hanh nen tang.
         modules        chi DANG KY mot man hinh da co trong ma nguon vao bang
                        phan quyen. Them o do khong sinh ra man hinh nao, ma xoa
                        mot dong la go man do khoi phan quyen cua CA HE THONG.
         thong-ke       `visits` chua co cot garage_id, nen so lieu la cua ca
                        he thong. Mo ra la gara xem luu luong cua gara khac. */
    $mongDoi = ['car-body-types', 'car-brands', 'car-colors', 'car-fuels', 'car-models',
                'car-years', 'garages', 'modules', 'thong-ke'];
    sort($dsCo); sort($mongDoi);
    ok($dsCo === $mongDoi, 'Dung ' . count($mongDoi) . ' man chi Tan Phat',
       'Thua: ' . implode(',', array_diff($dsCo, $mongDoi)) . ' | Thieu: ' . implode(',', array_diff($mongDoi, $dsCo)));
    foreach (['customers', 'partners', 'quotations', 'vehicles', 'receptions', 'garage-catalog', 'users'] as $l){
        ok(!in_array($l, $dsCo, true), "`$l` la man cua gara, KHONG phai chi Tan Phat");
    }

    foreach (['tax_code', 'email', 'logo'] as $c){
        ok(in_array($c, $cot('garages'), true), "`garages` co cot $c (in len phieu)");
    }
    ok($so("SELECT COUNT(*) FROM garages WHERE code IN ('DMSG', 'DMDN') AND name LIKE 'Tân Phát%'") === 0,
       'Hai gara mau khong con mang ten "Tan Phat ..." (khoi bi hieu la chi nhanh)');
}

// ---------------------------------------------------------------------------
section('Migration 000080 — khoa lai (chay SAU khi day code)');

$mg80 = glob($goc . 'database/migrations/*_khoa_lai_gara_doc_lap.php');
ok(count($mg80) === 1, 'Co migration khoa lai');
$daChay80 = $so("SELECT COUNT(*) FROM migrations WHERE migration LIKE '%khoa_lai_gara_doc_lap'") === 1;
if ($daChay80){
    $nullCon = [];
    foreach (array_merge(array_keys($bangMoi), ['warehouses', 'quotations', 'sales_invoices', 'receptions']) as $b){
        if ($so("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
                 AND COLUMN_NAME = 'garage_id' AND IS_NULLABLE = 'YES'", [$b]) === 1) $nullCon[] = $b;
    }
    ok(empty($nullCon), 'garage_id BAT BUOC o moi bang rieng gara', 'Con cho NULL: ' . implode(', ', $nullCon));
    ok($so("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'garage_id' AND IS_NULLABLE = 'YES'") === 1,
       '`users`.`garage_id` van de NULL duoc (tai khoan chua gan gara: khong dang nhap duoc)');
    $luat80 = [];
    foreach ($pdo->query("SELECT TABLE_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
                          WHERE CONSTRAINT_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'garages'") as $r) $luat80[$r['TABLE_NAME']] = $r['DELETE_RULE'];
    $conSetNull = array_keys(array_filter($luat80, function($v){ return $v === 'SET NULL'; }));
    ok(empty($conSetNull), 'Khong con khoa ngoai nao toi garages la SET NULL', 'Con: ' . implode(', ', $conSetNull));
    $quyenM = $pdo->query("SELECT CONCAT(m.link, ':', p.role) FROM permissions p JOIN modules m ON m.id = p.module_id
                           JOIN `groups` g ON g.id = p.group_id WHERE g.name = 'Manager'
                           AND m.link IN ('warehouses', 'warehouse-locations')")->fetchAll(PDO::FETCH_COLUMN);
    ok(!array_diff(['warehouses:add', 'warehouses:edit', 'warehouse-locations:view', 'warehouse-locations:add'], $quyenM),
       'Chu gara (Manager) tu tao / sua duoc kho + vi tri kho cua gara minh', implode(', ', $quyenM));
} else {
    echo "  [SKIP] Chua chay migration 000080 (khoa lai) — chay SAU khi day code.\n";
}

require_once $goc . 'app/models/GaragesModel.php';
$GM = new GaragesModel();
ok($GM->dangDungODau($GA) === [], 'Gara moi chua co gi thi khong bao rang buoc');
if (in_array('garage_id', $cot('partners'), true)){
    $pdo->prepare("INSERT INTO partners (code, name, type, status, garage_id, create_at)
                   VALUES ('ZZCL-KH1', 'ZZ Khach A', 'customer', 1, ?, NOW())")->execute([$GA]);
    $dung = $GM->dangDungODau($GA);
    ok(isset($dung['đối tượng']) && $dung['đối tượng'] === 1,
       'Gara co doi tuong thi dangDungODau() bao ro — khong de khoa ngoai RESTRICT bao loi CSDL kho hieu',
       json_encode($dung, JSON_UNESCAPED_UNICODE));
} else {
    ok(false, 'Gara co doi tuong thi dangDungODau() bao ro', '`partners` chua co cot garage_id');
}

// ---------------------------------------------------------------------------
section('SQL trien khai cho 000076');

$sqlTk = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($goc . 'tools/xuat-sql-thay-doi.php') . ' --chi-cau-truc');
ok(strpos($sqlTk, "'2026_09_22_000076_nen_gara_doc_lap'") !== false, 'SQL danh dau da chay migration 000076');
foreach ($bangMoi as $b => $fk){
    ok(strpos($sqlTk, "ALTER TABLE `$b` ADD COLUMN `garage_id` INT DEFAULT NULL") !== false
       && strpos($sqlTk, "CONSTRAINT `$fk`") !== false,
       "SQL them garage_id + khoa ngoai cho `$b`");
}
ok(strpos($sqlTk, 'ALTER TABLE `modules` ADD COLUMN `chi_tan_phat`') !== false, 'SQL them cot chi_tan_phat');
ok(preg_match("~UPDATE `modules` SET `chi_tan_phat` = 1 WHERE `link` IN \(([^)]*)\)~", $sqlTk, $mm) === 1
   && substr_count($mm[1], "'") === 2 * count($mongDoi),
   'SQL bat co cho dung ' . count($mongDoi) . ' man chi Tan Phat (chep tu may nay)');
ok(strpos($sqlTk, 'UPDATE `goods_receipts` x JOIN `warehouses` w') !== false,
   'SQL gan phieu nhap theo kho truoc khi do ve gara tong');
/* Chỉ bắt câu ĐỔI cột có sẵn thành NOT NULL. `garage_part_prices` tạo mới với
   `garage_id INT NOT NULL` từ 000065 là đúng — bảng đó luôn có gara. */
ok(!preg_match('~MODIFY\s+(COLUMN\s+)?`garage_id`~i', $sqlTk),
   'SQL buoc 1 KHONG doi garage_id sang NOT NULL', 'Dat som la form cua model chua ghi gara sap');

/* Phần 18 — 000077 */
ok(strpos($sqlTk, "'2026_09_22_000077_khach_va_xe_theo_gara'") !== false, 'SQL danh dau da chay migration 000077');
ok(strpos($sqlTk, 'CREATE TABLE IF NOT EXISTS `garage_settings`') !== false, 'SQL tao bang cau hinh rieng tung gara');
ok(strpos($sqlTk, "'tai-khoan-web', 1,") !== false, 'SQL dang ky man Tai khoan website, co co chi Tan Phat');
foreach (['uq_partners_gara_code', 'uq_vehicles_gara_bien_so', 'uq_vehicles_gara_so_khung', 'uq_receptions_gara_no',
          'uq_warranty_gara_no', 'uq_handover_gara_no'] as $ix){
    ok(strpos($sqlTk, "ADD UNIQUE KEY `$ix`") !== false, "SQL them chi muc khong trung THEO GARA: $ix");
}
ok(strpos($sqlTk, 'INSERT INTO `vehicles`') !== false && strpos($sqlTk, 'FROM `member_vehicles` v') !== false,
   'SQL chuyen xe tu bang cu sang `vehicles`');
ok(!preg_match('~GROUP BY v\.`bien_so_chuan`~', $sqlTk),
   'SQL chuyen xe KHONG dung GROUP BY cot khong gop', 'ONLY_FULL_GROUP_BY (mac dinh MySQL 5.7+) bao loi');

/* Phần 19 — 000078 */
ok(strpos($sqlTk, "'2026_09_22_000078_ban_hang_theo_gara'") !== false, 'SQL danh dau da chay migration 000078');
foreach (['uq_quote_gara_no', 'uq_invoice_gara_no', 'uq_parts_gara_code'] as $ix){
    ok(strpos($sqlTk, "ADD UNIQUE KEY `$ix`") !== false, "SQL them chi muc khong trung THEO GARA: $ix");
}

// ---------------------------------------------------------------------------
section('Gara lam viec — theo tai khoan, khong doi duoc');

$g = gara_hien_tai();
ok(!empty($g) && (int) $g['id'] === $TP, 'Dong lenh: gara lam viec la gara tong');
ok(function_exists('la_gara_tong') && la_gara_tong(), 'la_gara_tong() dung o dong lenh');

/* Không một file nào trong app/ còn đọc / ghi session `garage_id`: ô đổi gara cũ
   ghi vào đó, và phiên nào còn sót giá trị ấy thì vẫn "đổi" được gara. */
$conSession = [];
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($goc . 'app', FilesystemIterator::SKIP_DOTS));
foreach ($rii as $f){
    if ($f->getExtension() !== 'php') continue;
    if (preg_match("~Session::(get|set)\(\s*'garage_id'~", codeOnly($f->getPathname()))) $conSession[] = $f->getFilename();
}
ok(empty($conSession), 'Khong con cho nao doc / ghi session garage_id', implode(', ', $conSession));
ok(strpos(file_get_contents($goc . 'routes/web.php'), 'garages/doi') === false, 'Khong con route doi gara');
ok(!preg_match('~function\s+doi\s*\(~', codeOnly($goc . 'app/controllers/admin/Garages.php')),
   'Controller Garages khong con ham doi()');
ok(strpos(file_get_contents($goc . 'app/views/layouts/admin/header.php'), 'garages/doi') === false,
   'Dau trang khong con o doi gara');
ok(strpos(codeOnly($goc . 'app/providers/AppServiceProvider.php'), 'dsGara') === false,
   'Khong con chia se danh sach gara de doi');

// ---------------------------------------------------------------------------
section('Lop Model goc — chan theo gara');

/* Model thử trên bảng `warehouses` (đã có garage_id). Bước 1 chưa bật cờ cho
   model thật nào, nên thử cơ chế bằng một lớp tạm. */
$khoModel = new class extends \App\core\Model {
    protected $_table = 'warehouses'; protected $_fields = '*'; protected $_primary = 'id';
    protected $_theoGara = true;
};
$pdo->prepare("INSERT INTO warehouses (code, name, is_default, sort_order, status, garage_id, create_at)
               VALUES ('ZZCL-KHOA', 'ZZ Kho A', 0, 99, 1, ?, NOW())")->execute([$GA]);
$khoA = (int) $pdo->lastInsertId();
$khoB = $so("SELECT id FROM warehouses WHERE code = 'ZZCL-KHOB'");
$tenKho = function($id) use ($mot){ return $mot("SELECT name, garage_id FROM warehouses WHERE id = ?", [$id]); };

ok(method_exists('\App\core\Model', 'epGara'), 'Model co epGara() de test / cong cu dong lenh ep gara');
if (method_exists('\App\core\Model', 'epGara')){
    \App\core\Model::epGara($GB);

    ok(empty($khoModel->getFirst($khoA)), 'getFirst() theo ID cua gara A tu gara B: KHONG thay');
    ok(!empty($khoModel->getFirst($khoB)), 'getFirst() ID cua chinh gara B: thay');
    $ma = array_column($khoModel->getList(), 'code');
    ok(in_array('ZZCL-KHOB', $ma, true) && !in_array('ZZCL-KHOA', $ma, true), 'getList() chi ra kho cua gara B');
    $ma = array_column($khoModel->getList('`code` LIKE ?', ['ZZCL-%']), 'code');
    ok($ma === ['ZZCL-KHOB'], 'getList() co dieu kien rieng: van ghep dieu kien gara (dung thu tu bind)', json_encode($ma));
    $ma = array_column($khoModel->getLimit(1000), 'code');
    ok(in_array('ZZCL-KHOB', $ma, true) && !in_array('ZZCL-KHOA', $ma, true), 'getLimit() chi ra kho cua gara B');

    $khoModel->updateById(['name' => 'ZZ bi sua'], $khoA);
    ok($tenKho($khoA)['name'] === 'ZZ Kho A', 'updateById() vao ID cua gara A: KHONG sua duoc');
    $khoModel->deleteById($khoA);
    ok(!empty($tenKho($khoA)), 'deleteById() vao ID cua gara A: KHONG xoa duoc');

    $khoModel->updateById(['garage_id' => $GA, 'name' => 'ZZ Kho B2'], $khoB);
    $b = $tenKho($khoB);
    ok($b['name'] === 'ZZ Kho B2' && (int) $b['garage_id'] === $GB,
       'updateById() khong chuyen duoc du lieu sang gara khac (bo garage_id tren form)');

    $khoModel->addNew(['code' => 'ZZCL-KHOM', 'name' => 'ZZ Kho moi', 'is_default' => 0, 'sort_order' => 99,
                       'status' => 1, 'garage_id' => $GA, 'create_at' => date('Y-m-d H:i:s')]);
    $moi = $mot("SELECT garage_id FROM warehouses WHERE code = 'ZZCL-KHOM'");
    ok(!empty($moi) && (int) $moi['garage_id'] === $GB, 'addNew() luon ghi gara lam viec, bo qua garage_id form gui len');

    ok($khoModel->dkGara('w') === ['`w`.`garage_id` = ?', [$GB]], 'dkGara(alias) cho truy van tu viet');

    \App\core\Model::epGara(0);   // giả lập web không xác định được gara
    ok(empty($khoModel->getFirst($khoB)) && $khoModel->getList() === [], 'Khong xac dinh duoc gara: KHONG tra dong nao');
    $nem = false;
    try { $khoModel->addNew(['code' => 'ZZCL-KHOX', 'name' => 'x']); } catch (\RuntimeException $e){ $nem = true; }
    ok($nem, 'Khong xac dinh duoc gara: addNew() tu choi ghi');
    ok($khoModel->dkGara() === ['1 = 0', []], 'dkGara() dong khi khong xac dinh duoc gara');

    \App\core\Model::epGara(null);   // dòng lệnh chưa ép: migrate, gieo dữ liệu, xuất SQL
    ok(!empty($khoModel->getFirst($khoA)), 'Dong lenh chua ep gara: khong chan (migrate / cong cu van chay)');
    ok($khoModel->dkGara('w') === ['1 = 1', []], 'dkGara() khong loc khi dong lenh chua ep gara');

    $thuong = new class extends \App\core\Model {
        protected $_table = 'warehouses'; protected $_fields = '*'; protected $_primary = 'id';
    };
    \App\core\Model::epGara($GB);
    ok(!empty($thuong->getFirst($khoA)), 'Model KHONG bat _theoGara thi khong bi anh huong');
    \App\core\Model::epGara(null);
}

// ---------------------------------------------------------------------------
section('Bat co _theoGara roi thi KHONG duoc truy van vong qua no');

/* CHO HONG DA MAC THAT (07/10/2026, buoc 3 nen tang nhieu gara):
   Bat $_theoGara = true cho NewsModel roi tuong la xong. Nhung co do chi tu
   dong ap cho cac ham CO SAN cua lop Model (getFirst, updateById, addNew...).
   Nam truy van tu viet trong NewsModel van dung $this->table($this->_table) —
   khong qua bo loc. Ket qua: bai viet cua gara Sai Gon hien tren trang Tan
   Phat, ma khong co loi nao bao, va chot chan cu van bao PASS vi no chi kiem
   CO CO HAY KHONG.

   Nay bat luon ca chuyen do: model da bat co thi moi truy van tu viet phai di
   qua bangGara(). */
$hoLot = [];
foreach (glob($goc . 'app/models/*.php') as $f){
    $src = codeOnly($f);
    if (!preg_match('~\$_theoGara\s*=\s*true~', $src)) continue;
    $n = substr_count($src, '$this->table($this->_table)');
    if ($n > 0) $hoLot[] = basename($f) . " ($n cho)";
}
ok(empty($hoLot),
   'Model bat _theoGara deu truy van qua bangGara()',
   'Con dung table($this->_table): ' . implode(', ', $hoLot)
   . ' — co bat nhung truy van di vong qua, du lieu van ro');

// ---------------------------------------------------------------------------
section('Man rieng gara — danh sach phai du');

/* Mọi module KHÔNG có cờ chi_tan_phat là màn riêng của gara. Số bên phải là
   bước thi công sẽ phủ màn đó vào test dò rò rỉ. Thêm module mới mà quên ghi
   vào đây là đỏ — không thì màn mới lọt khỏi test cách ly. */
$manRiengGara = [
    'bao-cao-ban-hang' => 5, 'bao-cao-cskh' => 5, 'bien-dong-ton' => 4, 'customer-groups' => 2,
    'customers' => 2, 'garage-catalog' => 3, 'goods-issues' => 4, 'goods-receipts' => 4,
    'lich-bao-hanh' => 2, 'nhac-bao-tri' => 2, 'partners' => 2, 'quotations' => 3, 'receptions' => 2,
    'sales-invoices' => 3, 'stock-takes' => 4, 'the-kho' => 4, 'ton-kho' => 4, 'ton-kho-lau' => 4,
    'transfers' => 4, 'users' => 5, 'vehicles' => 2, 'warehouse-locations' => 4, 'warehouses' => 4,
    'warranty' => 2,
    /* Bao cao nhap xuat ton (migration 000128) — doc the kho nhu ton-kho /
       the-kho, gioi han vao kho cua cong ty (khoCuaGara). Phu o buoc 4 duoi
       day, ke ca khi sua ?warehouse_id= thanh kho cua cong ty khac; test rieng
       o BaoCaoNhapXuatTonTest. */
    'bao-cao-nhap-xuat-ton' => 4,
    /* Hai màn Kế toán mới dựng CHỖ ĐỨNG (migration 000082): chưa có bảng số
       liệu riêng nên chưa có gì mà rò. Số 0 = CHƯA phủ test dò rò rỉ; dựng
       nghiệp vụ thật thì đổi sang bước tương ứng và viết test cách ly. */
    'phieu-thu' => 0, 'phieu-chi' => 0,
    /* `settings` mo cho moi gara tu 07/10/2026 (migration 000086). Khong phai
       man du lieu nen khong co gi ma ro giua cac gara: gara tong sua
       `site_settings` (mac dinh chung), gara khac sua `garage_settings` cua
       chinh no — cach ly nam o Settings controller, co test o TenMienGaraTest. */
    'settings' => 0,
    /* Noi dung website, mo cho gara tu 07/10/2026 (migration 000087 + 000088).
       Du lieu da co garage_id va model da bat $_theoGara — co test rieng o
       NoiDungWebGaraTest. */
    'news' => 0, 'news-categories' => 0, 'banners' => 0,
    'menus' => 0, 'galleries' => 0, 'du-an' => 0,
    /* Tep tai ve (migration 000105, tai lieu khach 05/11/2026). `downloads`
       da bat $_theoGara, va ca ham cong luot tai cung kem dieu kien gara —
       co test rieng o TaiLieu0511ConLaiTest, gom ca phep thu "gara khac
       khong tim thay va khong cong duoc luot cho tep cua gara nay". */
    'downloads' => 0,
    /* Khach web / giao dich web, mo cho gara tu 07/10/2026 (000089 + 000090).
       Co test rieng o KhachWebGaraTest. */
    'orders' => 0, 'tai-khoan-web' => 0, 'contact-messages' => 0,
    'newsletter' => 0, 'reviews' => 0, 'chat' => 0,
    /* Dat hang kho tong (000091) — man cua GARA: gara chon hang, he thong lap
       phieu xuat ben kho tong va phieu nhap ben gara. Co test o DatHangNoiBoTest. */
    'dat-hang-kho-tong' => 0,
    /* Quan ly nhom, mo cho gara tu 08/10/2026 (migration 000093). Moi gara co
       bo nhom rieng (`groups`.`garage_id`); cach ly nam o GroupsModel va o
       Groups controller, co test rieng o PhanQuyenNhomTest. */
    'groups' => 0,
    /* Nhom Hang hoa, mo cho gara tu 08/10/2026 (migration 000094). `parts` va
       sau bang danh muc deu chia theo gara kieu chung-va-rieng; co test rieng
       o HangHoaGaraTest. */
    'products' => 0, 'services' => 0, 'part-categories' => 0, 'attributes' => 0,
    'product-brands' => 0, 'product-origins' => 0, 'product-manufacturers' => 0,
    'product-units' => 0,
    /* Ton kho dau ky (migration 000095) — man cua GARA: chinh gara moi biet
       minh dang co bao nhieu hang luc bat dau dung phan mem. Khong lam ro ri
       gi moi: no chi lap PHIEU NHAP cho kho cua gara dang lam viec, ma
       `goods_receipts` da bat $_theoGara va `warehouses` cung vay. Co test
       rieng o TonKhoDauKyTest. */
    'ton-kho-dau-ky' => 0,
    /* Hai danh muc nen cua phan ke toan (migration 000096). Chia theo gara kieu
       CHUNG-VA-RIENG: he thong tai khoan chuan va bo loai phieu do Tan Phat
       dung san (garage_id NULL) moi gara deu dung, gara them tai khoan / loai
       phieu chi tiet cua minh thi chi gara do thay. Co test rieng o
       KeToanTest. */
    'acc-accounts' => 0, 'acc-voucher-types' => 0,
    /* Bao cao ke toan (migration 000097) — CHI XEM, khong co bang rieng. Moi
       con so no doc deu di qua model da bat $_theoGara (acc_vouchers,
       sales_invoices, goods_receipts), nen khong co duong ro moi. */
    'bao-cao-ke-toan' => 0,
    /* Danh muc bao hiem (migration 000098) — CHUNG-VA-RIENG nhu danh muc tai
       khoan: Bao Viet / PVI / PJICO la hang toan quoc, Tan Phat khai san
       (garage_id NULL); gara them hang dia phuong thi chi gara do thay. Co
       test rieng o BaoCaoVaBaoHiemTest. */
    'insurers' => 0,
    /* Mua hang + serial (migration 000102) — man cua GARA: gara mua hang cua
       nha cung cap nao, serial nao, la viec rieng cua ho. Ca ba bang deu co
       garage_id va model deu bat $_theoGara; `purchase_order_items` khong co
       garage_id nhung luon di qua `po_id` cua mot don DA LAY DUNG GARA. Co
       test rieng o MuaHangSerialTest. */
    'purchase-orders' => 0, 'serials' => 0,
    /* Bang tinh gia (migration 000107, khach chot 11/11/2026) — man cua GARA:
       gia von sinh ra tu kho CUA GARA va he so lai dat trong nhom khach CUA
       GARA, nen gia ban cung la cua rieng gara do. `part_prices` co garage_id
       va PartPricesModel bat $_theoGara. Khoa duy nhat la bo ba
       (garage_id, part_id, group_id): hai gara cung ban mot ma hang kho tong
       van la hai dong gia khac nhau. Co test rieng o BangTinhGiaTest. */
    'part-prices' => 0,
    /* Cau hinh website (migration 000109, khach yeu cau 12/11/2026) — man cua
       GARA: no ghi vao `garage_settings` qua dung Settings::luu() nhu man Cau
       hinh chung, nen gara nao sua trang cua gara do. Chep `chi_tan_phat` tu
       module `settings` chu khong dat tay, de hai man luon cung pham vi. */
    'cau-hinh-website' => 0,
];
if (in_array('chi_tan_phat', $cot('modules'), true)){
    $that = $pdo->query("SELECT link FROM modules WHERE chi_tan_phat = 0")->fetchAll(PDO::FETCH_COLUMN);
    $ds   = array_keys($manRiengGara);
    sort($that); sort($ds);
    ok($that === $ds, 'Moi man rieng gara deu co ten trong danh sach test',
       'Chua co trong test: ' . implode(',', array_diff($that, $ds)) . ' | Khong con la man gara: ' . implode(',', array_diff($ds, $that)));
}

// ---------------------------------------------------------------------------
section('Man da mo cho gara thi nhom Manager phai co quyen xem');

/* CHO HONG DA MAC THAT (08/10/2026):
   Migration 000086 + 000088 go co `chi_tan_phat` khoi tam man quan ly website,
   nhung QUEN cap quyen cho nhom Manager. Man da mo o tang module ma nhom
   Manager khong co dong `view` nao, nen menu trai khong ve ra — gara co website
   rieng nhung khong vao dau sua duoc ten, logo, tin tuc, banner cua chinh minh.

   Go co va cap quyen la HAI viec khac nhau, de tuong la mot:
     - co `chi_tan_phat` : man nay co danh cho gara khong?
     - bang `permissions`: nhom nay duoc lam gi tren man do?
   Thieu ve nao cung ra cung mot hien tuong "khong thay man", nen luc thu de
   tuong da xong. Migration 000092 va 000091 va chot chan nay de khoi lap lai. */
/* TU 08/10/2026 MOI GARA MOT NHOM MANAGER RIENG (migration 000093), nen phai
   kiem TUNG nhom Manager chu khong lay nhom dau tien tim thay: cap quyen cho
   nhom Manager cua Tan Phat ma quen cac gara khac thi dung hien tuong cu —
   man da mo ma menu khong ve ra — chi xay ra o gara, va o may lap trinh (dang
   nhap bang tai khoan Tan Phat) thi nhin dau cung thay du. */
if (in_array('chi_tan_phat', $cot('modules'), true)){
    $dsManager = $pdo->query("SELECT g.id, COALESCE(ga.code, 'he-thong') AS ma
                                FROM `groups` g LEFT JOIN garages ga ON ga.id = g.garage_id
                               WHERE g.name = 'Manager' ORDER BY g.id")->fetchAll(PDO::FETCH_ASSOC);
    ok(!empty($dsManager), 'Co it nhat mot nhom Manager de kiem');

    foreach ($dsManager as $nq){
        $idManager = (int) $nq['id'];
        $thieuQuyen = $pdo->query(
            "SELECT m.link FROM modules m
              WHERE m.chi_tan_phat = 0
                AND NOT EXISTS (SELECT 1 FROM permissions pe
                                 WHERE pe.module_id = m.id AND pe.group_id = $idManager
                                   AND pe.role = 'view')
              ORDER BY m.link"
        )->fetchAll(PDO::FETCH_COLUMN);

        ok(empty($thieuQuyen),
           "Moi man mo cho gara deu co quyen `view` cho nhom Manager cua {$nq['ma']}",
           'Thieu: ' . implode(', ', $thieuQuyen)
           . ' — go co chi_tan_phat xong phai cap quyen cho MOI nhom Manager,'
           . ' khong thi man van khong hien o gara do');
    }
}

// ---------------------------------------------------------------------------
section('Cho quen — bang co garage_id thi model phai bat co loc gara');

/* Bảng có cột `garage_id` mà model của nó chưa bật cờ là bảng KHÔNG được chặn.
   `$chuaLam` ghi bước sẽ bật; bật rồi thì phải xoá khỏi danh sách (test bắt cả
   chiều đó), nên danh sách chỉ ngắn dần.

   HAI CỜ ĐỀU TÍNH LÀ ĐÃ CHẶN:
     $_theoGara      — dữ liệu riêng hẳn: chỉ gara đó thấy (chứng từ, khách, xe)
     $_chungVaRieng  — danh mục chung-và-riêng: garage_id NULL là của danh mục
                       tổng, mọi gara đều thấy nhưng chỉ gara tổng sửa
                       (08/10/2026, migration 000094)
   Cái thứ hai KHÔNG phải nới luật: nó vẫn chặn gara A thấy dòng riêng của gara
   B, chỉ khác là cho đọc phần chung. */
$ngoaiLe = ['users' => 'dang nhap tim khap cac gara; chan tay o Users::phamVi',
            /* Nhom quyen: gara tong phai thay CA nhom he thong (garage_id NULL)
               lan nhom cua moi gara — no la nguoi van hanh nen tang. Loc tay o
               GroupsModel::dkNhom / dkSoHuu, co test rieng o PhanQuyenNhomTest. */
            'groups' => 'gara tong thay het; loc tay o GroupsModel::dkNhom',
            /* Bang nay TRA LOI cau hoi "gara la ai" tu host. Luc tra con chua
               biet gara, bat loc theo gara o day la tu khoa chinh minh. No chi
               co ham DOC; them/sua ten mien lam o man Quan ly gara, noi da co
               lop phan quyen gac. */
            'garage_domains' => 'bang quyet dinh gara tu host; loc theo gara o day la tu khoa chinh minh',
            /* Viec GAN danh muc ke toan dung chung cho tung cong ty (26/11/2026):
               Tan Phat ghi cho cong ty KHAC tu man Quan ly cong ty (module chi
               Tan Phat), con khi doc thi AccSharedHiddenModel::dk() tu ghep
               dung cong ty dang lam viec. Co test rieng: GanDanhMucKeToanTest. */
            'acc_shared_hidden' => 'Tan Phat ghi cho cong ty khac; doc thi dk() tu ghep cong ty dang lam viec'];
$chuaLam = [];   // bước 4 xong: mọi bảng riêng gara đều đã bật chặn
$modelCua = [];
foreach (glob($goc . 'app/models/*.php') as $f){
    $src = codeOnly($f);
    if (preg_match('~\$_table\s*=\s*[\'"]([a-z_]+)[\'"]~', $src, $mm)){
        $modelCua[$mm[1]][] = ['file' => basename($f),
                               'bat'  => (bool) preg_match('~\$_theoGara\s*=\s*true~', $src)
                                      || (bool) preg_match('~\$_chungVaRieng\s*=\s*true~', $src)];
    }
}
$bangCoGara = $pdo->query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()
                           AND COLUMN_NAME = 'garage_id' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
foreach ($bangCoGara as $b){
    if (isset($ngoaiLe[$b]) || $b === 'garages') continue;
    $ms  = isset($modelCua[$b]) ? $modelCua[$b] : [];
    $bat = !empty($ms) && !in_array(false, array_column($ms, 'bat'), true);
    if (isset($chuaLam[$b])){
        ok(!$bat, "`$b` chua bat co loc gara (buoc {$chuaLam[$b]}) — bat roi thi xoa khoi \$chuaLam");
        continue;
    }
    ok($bat, "Model cua `$b` bat co loc gara (_theoGara hoac _chungVaRieng)",
       empty($ms) ? 'Khong tim thay model nao co $_table = ' . $b : 'Chua bat: ' . implode(', ', array_column($ms, 'file')));
}

// ==== [CLI] ====

// ==== [HTTP] ====

// ---------------------------------------------------------------------------
section('HTTP that — tai khoan tam');

if (!function_exists('curl_init')){ echo "\n[SKIP] PHP khong co curl.\n"; exit(summary()); }

$MK   = 'ZzCachLy#2026';
$hash = \App\core\Hash::make($MK);
$nhom = function($ten) use ($so){ return $so("SELECT id FROM `groups` WHERE name = ?", [$ten]); };
$A = $nhom('Admin'); $M = $nhom('Manager'); $S = $nhom('Staff');
if (!$A || !$M || !$S){ echo "\n[SKIP] Thieu nhom Admin/Manager/Staff.\n"; exit(summary()); }

$taoUser = function($email, $ten, $nhomId, $gara) use ($pdo, $hash){
    $pdo->prepare("INSERT INTO users (name, email, password, group_id, status, garage_id, create_at)
                   VALUES (?, ?, ?, ?, 1, ?, NOW())")->execute([$ten, $email, $hash, $nhomId, $gara]);
    return (int) $pdo->lastInsertId();
};
$taoUser('zz-cl-b@local.test',     'ZZ Quan ly B',     $M, $GB);
$taoUser('zz-cl-tp@local.test',    'ZZ Quan ly TP',    $M, $TP);
$taoUser('zz-cl-ad@local.test',    'ZZ Admin TP',      $A, $TP);
$taoUser('zz-cl-trong@local.test', 'ZZ Chua gan gara', $S, null);
$taoUser('zz-cl-khoa@local.test',  'ZZ Gara bi khoa',  $S, $GK);

$http = function($method, $url, $jar, $data = null){
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 20,
    ]);
    if ($method === 'POST'){
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    }
    $raw  = curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    $body = $raw === false ? '' : substr($raw, (int) $info['header_size']);
    /* `text` = HTML đã giải mã: {{ }} của Template mã hoá chữ có dấu thành
       entity (á -> &aacute;), so chuỗi tiếng Việt trên `body` thô là trượt. */
    return ['code' => (int) $info['http_code'], 'loc' => (string) $info['redirect_url'],
            'body' => $body, 'text' => html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8')];
};
$token = function($html){ return preg_match('~name="_token" value="([^"]+)"~', $html, $m) ? $m[1] : ''; };
$jars  = [];
$dangNhap = function($email) use ($http, $token, $base, $MK, &$jars){
    $jar = tempnam(sys_get_temp_dir(), 'zzcl');
    $jars[] = $jar;
    $r = $http('GET', "$base/dang-nhap", $jar);
    if ($r['code'] === 0) return null;
    $tk = $token($r['body']);
    $http('POST', "$base/dang-nhap", $jar, ['email' => $email, 'password' => $MK, '_token' => $tk]);
    return [$jar, $tk];
};
register_shutdown_function(function() use (&$jars){ foreach ($jars as $j) @unlink($j); });
$dauTrang = function($r){ return preg_match('~<header class="adm-topbar">.*?</header>~s', $r['text'], $m) ? $m[0] : ''; };
$menuTrai = function($r){ return preg_match('~<aside class="adm-sidebar">.*?</aside>~s', $r['body'], $m) ? $m[0] : ''; };

$phien = $dangNhap('zz-cl-b@local.test');
if ($phien === null){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; exit(summary()); }
list($jarB) = $phien;

// ---------------------------------------------------------------------------
section('HTTP — gara lam viec');

$r = $http('GET', "$base/admin", $jarB);
ok($r['code'] === 200, 'Tai khoan gara B vao duoc trang quan tri (HTTP ' . $r['code'] . ')', $r['loc']);
ok(strpos($dauTrang($r), 'ZZ Gara B') !== false, 'Dau trang hien ten gara cua tai khoan');
ok(strpos($r['body'], 'garages/doi') === false, 'Trang KHONG co link doi gara');

$http('GET', "$base/admin/garages/doi/$GA", $jarB);
$r = $http('GET', "$base/admin", $jarB);
ok(strpos($dauTrang($r), 'ZZ Gara B') !== false && strpos($dauTrang($r), 'ZZ Gara A') === false,
   'Go thang URL doi gara cu van KHONG sang duoc gara A');

// ---------------------------------------------------------------------------
section('HTTP — man chi Tan Phat');

$r  = $http('GET', "$base/admin", $jarB);
$mn = $menuTrai($r);
ok(strpos($mn, "$base/admin/quotations\"") !== false, 'Menu gara B co Bao gia');
ok(strpos($mn, "$base/admin/customers\"") !== false, 'Menu gara B co Khach hang');
/* Chọn đúng những màn nhóm Manager ĐANG có quyền xem — không phải màn mà
   Manager vốn không có quyền, kẻo test xanh vì lý do khác.

   07/10/2026: `orders`, `reviews`, `chat`, `contact-messages` ĐÃ RA KHỎI danh
   sách này (migration 000090). Mỗi gara một website thì gara phải xem được ai
   đặt hàng, ai đánh giá, ai nhắn tin trên chính trang của mình — và chỉ thấy
   của mình, vì dữ liệu đã tách theo gara ở 000089. */
foreach (['garages', 'modules', 'car-brands'] as $l){
    ok(strpos($mn, "$base/admin/$l\"") === false, "Menu gara B KHONG co `$l` (dung chung toan he thong)");
}
foreach (['orders', 'contact-messages'] as $l){
    ok(strpos($mn, "$base/admin/$l\"") !== false,
       "Menu gara B CO `$l` (website rieng thi phai xem duoc)");
}
/* 08/10/2026 — `products` va `part-categories` DA RA KHOI danh sach chan
   (migration 000094): gara khai hang hoa cua chinh minh bang chinh man do.
   Cach ly khong con nam o cho "dong man", ma o cho LOC THEO GARA — man chi
   liet ke hang cua gara dang lam viec, va hang kho tong gara khong sua duoc.
   Co test rieng o HangHoaGaraTest. */
foreach (['products', 'part-categories', 'product-brands', 'services'] as $l){
    ok(strpos($mn, "$base/admin/$l\"") !== false,
       "Menu gara B CO `$l` (gara khai hang hoa cua chinh minh)");
}
foreach (['garages', 'modules'] as $l){
    $r = $http('GET', "$base/admin/$l", $jarB);
    ok($r['code'] === 302 && strpos($r['loc'], 'khong-co-quyen') !== false,
       "Go thang /admin/$l tu gara B bi chan", 'HTTP ' . $r['code'] . ' ' . $r['loc']);
}
/* MAN TEN MIEN (08/10/2026) nam DUOI `garages` nen cung bi co `chi_tan_phat`
   chan — kiem that chu khong suy: day la man quyet dinh "dia chi nao phuc vu
   gara nao", gara tu khai duoc host la no tu nhan request cua gara khac. */
foreach (["garages/ten-mien/$GA", "garages/ten-mien-chinh/1",
          "garages/ten-mien-tat/1", "garages/ten-mien-xoa/1"] as $l){
    $r = $http('GET', "$base/admin/$l", $jarB);
    ok($r['code'] === 302 && strpos($r['loc'], 'khong-co-quyen') !== false,
       "Go thang /admin/$l tu gara B bi chan", 'HTTP ' . $r['code'] . ' ' . $r['loc']);
}
$r = $http('GET', "$base/admin/garages/edit/$GA", $jarB);
ok($r['code'] === 302 && strpos($r['loc'], 'khong-co-quyen') !== false, 'Gara B KHONG mo duoc trang sua gara A');

list($jarTP) = $dangNhap('zz-cl-tp@local.test');
$mn = $menuTrai($http('GET', "$base/admin", $jarTP));
/* THU NGHIEM 16/10/2026 — _KHO_TONG_MENU_GON an nhom "Ban hang" (co `orders`)
   khoi menu cua gara tong. Tu 11/10/2026 den 12/11/2026 test nay chap nhan
   dieu do la "dung y do".

   NAY THI KHONG. Anh bao 12/11/2026: khach dat thu mot don tren gian hang
   Tan Phat roi di tim khong thay no dau. Don VAN LUU dung cho (moi don web
   trong CSDL deu mang garage_id = 1), chi la nguoi cua Tan Phat khong co loi
   nao tren menu de toi man Don hang. Ly do an no — "kho tong khong chay trang
   web ban hang" — la mot cau SAI ve nghiep vu.

   `orders` nay ra MOT MUC RIENG ngoai nhom (nhu "Quan ly cac gara"), nen phai
   THAY du cong tac menu gon bat hay tat. Nhom Ban hang thi van an nhu cu. */
ok(strpos($mn, "$base/admin/orders\"") !== false,
   'Tan Phat THAY Don hang web tren menu (du menu gon dang bat)');
if (defined('_KHO_TONG_MENU_GON') && _KHO_TONG_MENU_GON){
    ok(strpos($mn, "$base/admin/quotations\"") === false,
       'Menu gon van an phan con lai cua nhom Ban hang (bao gia)');
}
ok($http('GET', "$base/admin/orders", $jarTP)['code'] === 200, 'Manager cua Tan Phat VAN mo duoc Don hang web');

// ---------------------------------------------------------------------------
section('HTTP — buoc 2: khach, xe, phieu cua gara A khong lot sang gara B');

$bayGio = date('Y-m-d H:i:s');
$homNay = date('Y-m-d');
$ins = function($bang, array $d) use ($pdo){
    $c = array_keys($d);
    $pdo->prepare("INSERT INTO `$bang` (`" . implode('`, `', $c) . "`) VALUES (" . implode(', ', array_fill(0, count($c), '?')) . ")")
        ->execute(array_values($d));
    return (int) $pdo->lastInsertId();
};

/* Một bộ dữ liệu ĐỦ LOẠI của gara A, mỗi thứ mang dấu nhận biết riêng */
$nhomA = $ins('customer_groups', ['name' => 'ZZ Nhom cua A', 'discount_percent' => 5, 'status' => 1,
                                  'garage_id' => $GA, 'create_at' => $bayGio]);
$khA   = $ins('partners', ['code' => 'ZZCL-KHA', 'name' => 'ZZ Khach cua A', 'type' => 'customer', 'phone' => '0911000111',
                           'group_id' => $nhomA, 'status' => 1, 'garage_id' => $GA, 'create_at' => $bayGio]);
$xeA   = $ins('vehicles', ['partner_id' => $khA, 'bien_so' => 'ZZ9-111.11', 'bien_so_chuan' => 'ZZ911111',
                           'so_khung' => 'ZZVINGARAA000001', 'so_km' => 1000, 'status' => 1,
                           'garage_id' => $GA, 'create_at' => $bayGio]);
$tnA   = $ins('receptions', ['reception_no' => 'ZZCL-TN-A', 'vehicle_id' => $xeA, 'partner_id' => $khA,
                             'ngay_vao' => $homNay, 'status' => 'tiep_nhan', 'garage_id' => $GA, 'create_at' => $bayGio]);
$ngayCu = date('Y-m-d', strtotime('-7 months'));
$btA   = $ins('warranty_requests', ['request_no' => 'ZZCL-BT-A', 'loai' => 'bao_tri', 'partner_id' => $khA,
                                    'customer_name' => 'ZZ Khach cua A', 'vehicle_id' => $xeA, 'bien_so' => 'ZZ9-111.11',
                                    'bien_so_chuan' => 'ZZ911111', 'so_km' => 1000, 'received_date' => $ngayCu,
                                    'completed_date' => $ngayCu, 'status' => 'done', 'garage_id' => $GA, 'create_at' => $bayGio]);
$bbA   = $ins('warranty_handovers', ['handover_no' => 'ZZCL-BB-A', 'warranty_id' => $btA, 'type' => 'receive',
                                     'handover_date' => $homNay, 'garage_id' => $GA, 'create_at' => $bayGio]);

$dauA   = ['ZZ Khach cua A', 'ZZ Nhom cua A', 'ZZ9-111.11', 'ZZVINGARAA000001', 'ZZCL-TN-A', 'ZZCL-BT-A', 'ZZCL-BB-A', '0911000111'];
/* $boQua: từ khoá người dùng vừa gõ — ô tìm kiếm in lại nó, đó không phải lộ */
$loDauA = function($r, $boQua = '') use ($dauA){
    $ra = [];
    foreach ($dauA as $d) if ($d !== $boQua && strpos($r['text'], $d) !== false) $ra[] = $d;
    return $ra;
};

/* 1. Danh sách + tìm kiếm */
foreach (['partners', 'customers', 'customers?q=ZZ9-111.11', 'customers?q=0911000111', 'customer-groups',
          'vehicles', 'vehicles?q=ZZ9', 'receptions', 'receptions?q=ZZ9', 'warranty', 'warranty?q=ZZ9',
          'lich-bao-hanh', 'nhac-bao-tri?mode=all'] as $url){
    $r  = $http('GET', "$base/admin/$url", $jarB);
    $tu = preg_match('~[?&]q=([^&]*)~', $url, $mq) ? urldecode($mq[1]) : '';
    ok($r['code'] === 200 && $loDauA($r, $tu) === [], "Gara B mo /admin/$url: khong lo du lieu gara A",
       'HTTP ' . $r['code'] . ' ' . $r['loc'] . ' | lo: ' . implode(', ', $loDauA($r, $tu)));
}

/* 2. Mở theo ID của gara A (sửa, in, lập từ) */
foreach (["partners/edit/$khA", "customers/edit/$khA", "customer-groups/edit/$nhomA", "vehicles/edit/$xeA",
          "receptions/edit/$tnA", "warranty/edit/$btA", "warranty/handover-add/$btA", "warranty/handover-print/$bbA",
          "receptions/add?vehicle_id=$xeA", "warranty/add?tu=$btA", "warranty/add?reception_id=$tnA"] as $url){
    $r = $http('GET', "$base/admin/$url", $jarB);
    ok($loDauA($r) === [], "Gara B mo /admin/$url (ID cua gara A): khong lo gi",
       'HTTP ' . $r['code'] . ' | lo: ' . implode(', ', $loDauA($r)));
}

/* 3. Sửa / xoá / đổi trạng thái theo ID của gara A — dữ liệu A phải KHÔNG đổi */
$tkB  = $token($http('GET', "$base/admin/customers/add", $jarB)['body']);
$post = function($url, array $d) use ($http, $base, $jarB, &$tkB){
    return $http('POST', "$base/admin/$url", $jarB, array_merge(['_token' => $tkB], $d));
};
$get  = function($url) use ($http, $base, $jarB){ return $http('GET', "$base/admin/$url", $jarB); };
$cot1 = function($bang, $c, $id) use ($mot){ $r = $mot("SELECT `$c` FROM `$bang` WHERE id = ?", [$id]); return $r ? $r[$c] : null; };

$post("partners/edit/$khA", ['code' => 'ZZCL-KHA', 'name' => 'ZZ bi gara B sua', 'type' => 'customer', 'status' => 1]);
$post("customers/edit/$khA", ['name' => 'ZZ bi gara B sua', 'phone' => '0911000111']);
ok($cot1('partners', 'name', $khA) === 'ZZ Khach cua A', 'POST sua khach cua gara A (Doi tuong + Khach hang): KHONG sua duoc');
$get("customers/toggle/$khA");
ok((int) $cot1('partners', 'status', $khA) === 1, 'Tat khach cua gara A tu gara B: KHONG duoc');
$get("partners/delete/$khA");
ok($cot1('partners', 'id', $khA) !== null, 'Xoa khach cua gara A tu gara B: KHONG xoa duoc');
$post("customer-groups/edit/$nhomA", ['name' => 'ZZ bi sua', 'status' => 1]);
$get("customer-groups/delete/$nhomA");
ok($cot1('customer_groups', 'name', $nhomA) === 'ZZ Nhom cua A', 'Sua / xoa nhom khach cua gara A: KHONG duoc');
$post("vehicles/edit/$xeA", ['bien_so' => 'ZZ9-111.11', 'so_km' => 999999, 'status' => 1]);
$get("vehicles/delete/$xeA");
ok((int) $cot1('vehicles', 'so_km', $xeA) === 1000, 'Sua / xoa xe cua gara A tu gara B: KHONG duoc');
$get("receptions/set-status/$tnA?status=huy");
$get("receptions/delete/$tnA");
ok($cot1('receptions', 'status', $tnA) === 'tiep_nhan', 'Doi trang thai / xoa phieu tiep nhan cua gara A: KHONG duoc');
$get("warranty/set-status/$btA?status=cancelled");
$get("warranty/delete/$btA");
ok($cot1('warranty_requests', 'status', $btA) === 'done', 'Doi trang thai / xoa phieu bao tri cua gara A: KHONG duoc');
$post("warranty/handover-store/$btA", ['type' => 'return', 'handover_date' => $homNay]);
$get("warranty/handover-delete/$bbA");
ok($so("SELECT COUNT(*) FROM warranty_handovers WHERE warranty_id = ?", [$btA]) === 1,
   'Lap / xoa bien ban giao nhan tren phieu cua gara A: KHONG duoc');
$get("nhac-bao-tri/mark/$btA");
ok($cot1('warranty_requests', 'reminded_at', $btA) === null, 'Danh dau "da nhac" phieu cua gara A: KHONG duoc');

/* 4. Lưu chứng từ của B kèm ID của A — phải bị từ chối / không nối vào */
$hangDm  = (int) $pdo->query("SELECT id FROM car_brands WHERE status = 1 ORDER BY id LIMIT 1")->fetchColumn();
$modelDm = (int) $pdo->query("SELECT id FROM car_models WHERE brand_id = $hangDm LIMIT 1")->fetchColumn();
$post('vehicles/add', ['partner_id' => $khA, 'bien_so' => 'ZZ8-222.22', 'status' => 1,
                       'brand_id' => $hangDm, 'model_id' => $modelDm]);
ok($so("SELECT COUNT(*) FROM vehicles WHERE bien_so_chuan = 'ZZ822222'") === 0, 'Gara B khai xe gan cho khach cua gara A: bi tu choi');
$post('receptions/add', ['vehicle_id' => $xeA, 'ngay_vao' => $homNay, 'status' => 'tiep_nhan']);
ok($so("SELECT COUNT(*) FROM receptions WHERE vehicle_id = ? AND garage_id = ?", [$xeA, $GB]) === 0,
   'Gara B lap phieu tiep nhan cho xe cua gara A: bi tu choi');
/* Khách trên phiếu bảo hành là ô BẮT BUỘC CHỌN (không còn gõ tên). Gara B
   chọn khách của gara A thì khách đó không tồn tại với B, nên phiếu KHÔNG lập
   được — chặt hơn trước: trước đây phiếu vẫn ra đời, chỉ bỏ trống các mối nối. */
$soBhTruoc = $so("SELECT COUNT(*) FROM warranty_requests WHERE garage_id = ?", [$GB]);
$post('warranty/add', ['loai' => 'bao_hanh', 'reception_id' => $tnA, 'partner_id' => $khA,
                       'received_date' => $homNay, 'bien_so' => 'ZZ8-777.77']);
/* Khách $khA là của gara A và gara A có phiếu hợp lệ trỏ vào đó — nên chỉ
   đếm trong phạm vi GARA B. */
ok($so("SELECT COUNT(*) FROM warranty_requests WHERE garage_id = ?", [$GB]) === $soBhTruoc
   && $so("SELECT COUNT(*) FROM warranty_requests WHERE garage_id = ? AND partner_id = ?", [$GB, $khA]) === 0,
   'Phieu bao hanh cua gara B KHONG noi duoc vao khach / phieu tiep nhan cua gara A',
   'truoc=' . $soBhTruoc . ' sau=' . $so("SELECT COUNT(*) FROM warranty_requests WHERE garage_id = ?", [$GB]));
$post('customers/add', ['name' => 'ZZ Khach xep nhom A', 'phone' => '0933000333', 'group_id' => $nhomA]);
ok($so("SELECT COUNT(*) FROM partners WHERE name = 'ZZ Khach xep nhom A'") === 0, 'Gara B xep khach vao nhom khach cua gara A: bi tu choi');

/* 5. Mỗi gara tự đánh số, tự có "không trùng" riêng */
$post('customers/add', ['name' => 'ZZ Khach moi B', 'phone' => '0922000222']);
$khB = $mot("SELECT * FROM partners WHERE name = 'ZZ Khach moi B' AND garage_id = ?", [$GB]);
ok(!empty($khB) && (int) $khB['garage_id'] === $GB && $khB['code'] === 'KH-0001',
   'Khach dau tien cua gara B: ma KH-0001 (danh so rieng tung gara)', json_encode($khB));
$post('customers/add', ['name' => 'ZZ Khach trung sdt A', 'phone' => '0911000111']);
ok($so("SELECT COUNT(*) FROM partners WHERE name = 'ZZ Khach trung sdt A' AND garage_id = ?", [$GB]) === 1,
   'Trung SDT voi khach cua gara A: KHONG canh bao (khac gara, khong duoc lo ten khach A)');
$khBId = !empty($khB) ? (int) $khB['id'] : 0;
$r = $post('vehicles/add', ['partner_id' => $khBId, 'bien_so' => 'ZZ9-111.11', 'so_khung' => 'ZZVINGARAA000001',
                            'status' => 1, 've' => 'customer',
                            'brand_id' => $hangDm, 'model_id' => $modelDm]);
$xeB = $mot("SELECT * FROM vehicles WHERE bien_so_chuan = 'ZZ911111' AND garage_id = ?", [$GB]);
ok(!empty($xeB) && (int) $xeB['partner_id'] === $khBId,
   'Gara B khai duoc xe TRUNG bien so + so khung voi xe cua gara A (hai ho so rieng)');
ok(strpos($r['loc'], "admin/customers/edit/$khBId") !== false, 'Khai xe tu man Khach hang xong quay ve dung ho so khach', $r['loc']);
$xeBId = !empty($xeB) ? (int) $xeB['id'] : 0;
$post('receptions/add', ['vehicle_id' => $xeBId, 'ngay_vao' => $homNay, 'status' => 'tiep_nhan', 'km_vao' => 500]);
$tnB = $mot("SELECT * FROM receptions WHERE vehicle_id = ?", [$xeBId]);
ok(!empty($tnB) && $tnB['reception_no'] === 'TN-000001' && (int) $tnB['garage_id'] === $GB,
   'Phieu tiep nhan dau tien cua gara B: TN-000001 (khong noi tiep so cua gara khac)', json_encode($tnB));

/* 6. Chuỗi khách -> xe -> phiếu ngay trên màn Khách hàng */
$r = $get("customers/edit/$khBId");
ok(strpos($r['text'], 'ZZ9-111.11') !== false && strpos($r['text'], 'ZZVINGARAA000001') !== false,
   'Ho so khach hien xe kem bien so + so khung (VIN)');
ok(strpos($r['body'], 'receptions/add?vehicle_id=' . $xeBId) !== false, 'Tu ho so khach lap duoc phieu tiep nhan cho tung xe');
ok(strpos($get('customers?q=ZZVINGARAA000001')['text'], 'ZZ Khach moi B') !== false, 'Tim khach theo SO KHUNG (VIN)');
ok(strpos($get('customers?q=' . rawurlencode('zz9 11111'))['text'], 'ZZ Khach moi B') !== false, 'Tim khach theo bien so go kieu khac');
ok(strpos($get('partners?q=' . rawurlencode('ZZ Khach moi B'))['text'], 'ZZ Khach moi B') !== false,
   'Khach them o man Khach hang hien ngay o man Doi tuong (cung mot ban ghi)');

/* 7. Tài khoản website: tu 07/10/2026 moi gara co website rieng nen gara nao
      cung xem duoc tai khoan dang ky TREN TRANG CUA MINH (migration 000090).
      Cach ly nam o du lieu: `members` da co garage_id tu 000089. */
$r = $get('tai-khoan-web');
ok($r['code'] === 200, 'Gara B vao duoc man Tai khoan website cua chinh minh',
   'HTTP ' . $r['code'] . ' ' . $r['loc']);
ok($http('GET', "$base/admin/tai-khoan-web", $jarTP)['code'] === 200, 'Tan Phat cung vao duoc');

/* 8. Chu kỳ bảo trì là cấu hình RIÊNG của gara */
$truoc = $pdo->query("SELECT svalue FROM site_settings WHERE skey = 'maintenance_interval_km'")->fetchColumn();
$tkNhac = $token($get('nhac-bao-tri')['body']) ?: $tkB;
$http('POST', "$base/admin/nhac-bao-tri/save-config", $jarB, ['_token' => $tkNhac, 'interval' => 3, 'km' => 1234, 'window' => 9]);
ok($pdo->query("SELECT svalue FROM site_settings WHERE skey = 'maintenance_interval_km'")->fetchColumn() === $truoc,
   'Gara B luu chu ky bao tri: KHONG doi Cau hinh chung (cua Tan Phat)');
ok($so("SELECT COUNT(*) FROM garage_settings WHERE garage_id = ? AND skey = 'maintenance_interval_km' AND svalue = '1234'", [$GB]) === 1,
   'Chu ky luu vao cau hinh RIENG cua gara B');

// ---------------------------------------------------------------------------
section('HTTP — buoc 3: bao gia, hoa don, danh muc cua gara A khong lot sang gara B');

$ptTong = $so("SELECT id FROM parts WHERE garage_id IS NULL AND status = 1 AND item_type <> 'service' ORDER BY id LIMIT 1");
$tenTong = (string) ($mot("SELECT name FROM parts WHERE id = ?", [$ptTong])['name'] ?? '');
$khoAId = $so("SELECT id FROM warehouses WHERE code = 'ZZCL-KHOA'");
$khoBId = $so("SELECT id FROM warehouses WHERE code = 'ZZCL-KHOB'");
$hrA = $ins('parts', ['code' => 'ZZCL-HRA', 'name' => 'ZZ Hang rieng A', 'slug' => 'zzcl-hang-rieng-a', 'item_type' => 'part',
                      'price' => 777000, 'status' => 1, 'show_on_web' => 0, 'garage_id' => $GA, 'create_at' => $bayGio]);
$ins('garage_part_prices', ['garage_id' => $GA, 'part_id' => $ptTong, 'price' => 654321, 'status' => 1, 'create_at' => $bayGio]);
$bgA = $ins('quotations', ['quote_no' => 'ZZCL-BG-A', 'customer_id' => $khA, 'quote_date' => $homNay, 'status' => 'draft',
                           'subtotal' => 111000, 'total_amount' => 111000, 'garage_id' => $GA, 'create_at' => $bayGio]);
$ins('quotation_items', ['quotation_id' => $bgA, 'part_id' => $hrA, 'quantity' => 1, 'unit_price' => 111000, 'amount' => 111000]);
$hdA = $ins('sales_invoices', ['invoice_no' => 'ZZCL-HD-A', 'customer_id' => $khA, 'warehouse_id' => $khoAId, 'invoice_date' => $homNay,
                               'status' => 0, 'subtotal' => 222000, 'total_amount' => 222000, 'garage_id' => $GA, 'create_at' => $bayGio]);
$ins('sales_invoice_items', ['invoice_id' => $hdA, 'part_id' => $hrA, 'quantity' => 1, 'unit_price' => 222000, 'amount' => 222000]);

$dau3   = ['ZZCL-BG-A', 'ZZCL-HD-A', 'ZZ Hang rieng A', 'ZZCL-HRA', '654.321', '654321', 'ZZ Kho A', 'ZZ Khach cua A'];
$loDau3 = function($r) use ($dau3){ $ra = []; foreach ($dau3 as $d) if (strpos($r['text'], $d) !== false) $ra[] = $d; return $ra; };

/* 1. Danh sách, form lập (ô chọn hàng / kho / khách), JSON chép dòng */
foreach (['quotations', 'sales-invoices', 'garage-catalog', 'quotations/add', 'sales-invoices/add', 'warranty/add',
          'quotations/copy-list', 'sales-invoices/copy-list?tu=hoadon', 'sales-invoices/copy-list?tu=baogia'] as $url){
    $r = $get($url);
    ok($r['code'] === 200 && $loDau3($r) === [], "Gara B mo /admin/$url: khong lo bao gia / hoa don / hang rieng / gia rieng / kho cua A",
       'HTTP ' . $r['code'] . ' ' . $r['loc'] . ' | lo: ' . implode(', ', $loDau3($r)));
}

/* 2. Theo ID của gara A: sửa, in, XML hoá đơn điện tử, chép dòng */
foreach (["quotations/edit/$bgA", "quotations/print/$bgA", "sales-invoices/edit/$hdA", "sales-invoices/print/$hdA",
          "sales-invoices/einvoice-xml/$hdA", "quotations/copy-lines/$bgA", "sales-invoices/copy-lines/$hdA?tu=hoadon",
          "sales-invoices/copy-lines/$bgA?tu=baogia"] as $url){
    $r = $get($url);
    ok($loDau3($r) === [], "Gara B mo /admin/$url (ID cua gara A): khong lo gi", 'HTTP ' . $r['code'] . ' | lo: ' . implode(', ', $loDau3($r)));
}

/* 3. Thao tác theo ID của A — dữ liệu A không đổi */
$get("quotations/set-status/$bgA?status=sent");
$get("quotations/convert/$bgA");
$get("quotations/delete/$bgA");
ok($cot1('quotations', 'status', $bgA) === 'draft' && $so("SELECT COUNT(*) FROM sales_invoices WHERE quotation_id = ?", [$bgA]) === 0,
   'Doi trang thai / chuyen hoa don / xoa bao gia cua gara A tu gara B: KHONG duoc');
$get("sales-invoices/post/$hdA");
$get("sales-invoices/delete/$hdA");
ok((int) $cot1('sales_invoices', 'status', $hdA) === 0, 'Ghi so / xoa hoa don cua gara A tu gara B: KHONG duoc');
$get("garage-catalog/xoa-rieng/$hrA");
$post('garage-catalog/chon', ['co_mat' => [$ptTong]]);   // "bỏ tick" hàng tổng — chỉ được đụng bảng giá của B
ok($cot1('parts', 'id', $hrA) !== null
   && $so("SELECT COUNT(*) FROM garage_part_prices WHERE garage_id = ? AND part_id = ?", [$GA, $ptTong]) === 1,
   'Xoa hang rieng / bo chon hang trong danh muc cua gara A tu gara B: KHONG duoc');

/* 4. Lưu chứng từ của B kèm ID của A */
$dongHang = function($pid, $gia) use ($homNay){
    return ['quote_date' => $homNay, 'invoice_date' => $homNay, 'vat_rate' => 0,
            'line_part' => [$pid], 'line_qty' => [1], 'line_price' => [$gia], 'line_disc' => [0], 'line_note' => ['']];
};
$post('quotations/add', $dongHang($hrA, 5000));
ok($so("SELECT COUNT(*) FROM quotation_items i JOIN quotations q ON q.id = i.quotation_id WHERE q.garage_id = ? AND i.part_id = ?", [$GB, $hrA]) === 0,
   'Gara B lap bao gia voi hang rieng cua gara A: bi tu choi');
$post('sales-invoices/add', array_merge($dongHang($ptTong, 5000), ['warehouse_id' => $khoAId]));
ok($so("SELECT COUNT(*) FROM sales_invoices WHERE warehouse_id = ? AND garage_id = ?", [$khoAId, $GB]) === 0,
   'Gara B lap hoa don xuat tu kho cua gara A: bi tu choi');

/* 5. Số chứng từ riêng từng gara */
$post('quotations/add', $dongHang($ptTong, 5000));
$bgB = $mot("SELECT * FROM quotations WHERE garage_id = ? ORDER BY id DESC LIMIT 1", [$GB]);
ok(!empty($bgB) && $bgB['quote_no'] === 'BG-000001', 'Bao gia dau tien cua gara B: BG-000001', json_encode($bgB ? $bgB['quote_no'] : null));
$post('sales-invoices/add', array_merge($dongHang($ptTong, 5000), ['warehouse_id' => $khoBId]));
$hdB = $mot("SELECT * FROM sales_invoices WHERE garage_id = ? ORDER BY id DESC LIMIT 1", [$GB]);
ok(!empty($hdB) && $hdB['invoice_no'] === 'HD-000001' && (int) $hdB['warehouse_id'] === $khoBId,
   'Hoa don dau tien cua gara B: HD-000001, xuat tu kho cua B', json_encode($hdB ? [$hdB['invoice_no'], $hdB['warehouse_id']] : null));

/* 6. Kho tổng = nguồn tham khảo; danh mục của gara B lên được báo giá lẫn hoá đơn */
$post('garage-catalog/them-rieng', ['name' => 'ZZ Dich vu rieng B', 'item_type' => 'service', 'price' => '150000']);
$hrB = $so("SELECT id FROM parts WHERE name = 'ZZ Dich vu rieng B' AND garage_id = ?", [$GB]);
ok($hrB > 0, 'Gara B them duoc dich vu rieng vao danh muc cua minh');
$fBg = $get('quotations/add'); $fHd = $get('sales-invoices/add');
ok($tenTong !== '' && strpos($fBg['text'], $tenTong) !== false, 'Form bao gia cua B co hang KHO TONG de tham khao');
ok(strpos($fBg['text'], 'ZZ Dich vu rieng B') !== false && strpos($fHd['text'], 'ZZ Dich vu rieng B') !== false,
   'Dich vu rieng cua B len duoc CA bao gia lan hoa don', 'Truoc day form hoa don chi co kho tong');
ok(strpos($fBg['text'], 'giá tham khảo') !== false, 'Nguon Kho tong ghi ro la gia tham khao');

/* 7. Phiếu in mang thông tin CỦA GARA B */
$pdo->prepare("UPDATE garages SET tax_code = 'ZZMST-B-0101', address = 'ZZ 12 Duong B', phone = '0299000222' WHERE id = ?")->execute([$GB]);
$cd = $pdo->query("SELECT skey, svalue FROM site_settings WHERE skey IN ('site_name', 'hotline', 'bank_account', 'tax_code')")->fetchAll(PDO::FETCH_KEY_PAIR);
$bgBId = !empty($bgB) ? (int) $bgB['id'] : 0; $hdBId = !empty($hdB) ? (int) $hdB['id'] : 0;
foreach (["quotations/print/$bgBId" => 'bao gia', "sales-invoices/print/$hdBId" => 'hoa don'] as $url => $ten){
    $r = $get($url);
    ok(strpos($r['text'], 'ZZ Gara B') !== false && strpos($r['text'], 'ZZMST-B-0101') !== false && strpos($r['text'], '0299000222') !== false,
       "Phieu in $ten cua gara B: ten, MST, SDT cua gara B");
    $lo = [];
    foreach (['hotline', 'bank_account', 'tax_code'] as $k){ if (!empty($cd[$k]) && strpos($r['text'], $cd[$k]) !== false) $lo[] = $k; }
    ok($lo === [], "Phieu in $ten cua gara B KHONG mang hotline / so tai khoan / MST cua Tan Phat", 'lo: ' . implode(', ', $lo));
}

/* 8. Tân Phát không thấy hàng riêng của gara trong kho tổng */
$r = $http('GET', "$base/admin/products?keyword=" . rawurlencode('ZZ Hang rieng'), $jarTP);
ok($r['code'] === 200 && strpos($r['text'], 'ZZ Hang rieng A') === false, 'Man Hang hoa cua Tan Phat KHONG hien hang rieng cua gara A');

/* 9. Quản lý gara: thông tin in phiếu, gara có dữ liệu chỉ khoá được */
list($jarAD) = $dangNhap('zz-cl-ad@local.test');
$tkAD = $token($http('GET', "$base/admin/garages/edit/$GB", $jarAD)['body']);
$http('POST', "$base/admin/garages/edit/$GB", $jarAD, ['_token' => $tkAD, 'code' => 'ZZGB', 'name' => 'ZZ Gara B', 'status' => 1,
       'address' => 'ZZ 12 Duong B', 'phone' => '0299000222', 'tax_code' => 'ZZMST-B-0202', 'email' => 'zz-gara-b@local.test']);
$gB = $mot("SELECT tax_code, email FROM garages WHERE id = ?", [$GB]);
ok(($gB['tax_code'] ?? '') === 'ZZMST-B-0202' && ($gB['email'] ?? '') === 'zz-gara-b@local.test', 'Quan ly gara luu duoc MST + email cua gara');
$ds = $http('GET', "$base/admin/garages", $jarAD);
ok(strpos($ds['body'], "garages/toggle/$GA") !== false && strpos($ds['body'], "garages/delete/$GA") === false,
   'Gara da co du lieu: co nut Khoa, KHONG co nut Xoa');
$http('GET', "$base/admin/garages/delete/$GA", $jarAD);
ok($so("SELECT COUNT(*) FROM garages WHERE id = ?", [$GA]) === 1, 'Go thang URL xoa gara co du lieu: KHONG xoa duoc');
$http('GET', "$base/admin/garages/toggle/$GA", $jarAD);
ok((int) $cot1('garages', 'status', $GA) === 0, 'Khoa gara A: gara chuyen sang khoa');
$http('GET', "$base/admin/garages/toggle/$GA", $jarAD);
ok((int) $cot1('garages', 'status', $GA) === 1, 'Mo khoa lai gara A');

// ---------------------------------------------------------------------------
section('HTTP — buoc 4: kho, ton kho, the kho, phieu kho cua gara A khong lot sang gara B');

$khoA2 = $ins('warehouses', ['code' => 'ZZCL-KHOA2', 'name' => 'ZZ Kho A hai', 'is_default' => 0, 'sort_order' => 99,
                             'status' => 1, 'garage_id' => $GA, 'create_at' => $bayGio]);
$ins('stocks', ['warehouse_id' => $khoAId, 'part_id' => $ptTong, 'quantity' => 77, 'avg_cost' => 13579, 'update_at' => $bayGio]);
$ins('stock_cards', ['warehouse_id' => $khoAId, 'part_id' => $ptTong, 'move_date' => $homNay, 'doc_type' => 'receipt', 'doc_id' => 0,
                     'doc_no' => 'ZZCL-PN-A', 'qty_in' => 77, 'qty_out' => 0, 'unit_cost' => 13579, 'balance_qty' => 77,
                     'balance_value' => 77 * 13579, 'create_at' => $bayGio]);
$pnA = $ins('goods_receipts', ['receipt_no' => 'ZZCL-PNK-A', 'receipt_type' => 'nhap_mua', 'warehouse_id' => $khoAId, 'receipt_date' => $homNay,
                               'status' => 0, 'garage_id' => $GA, 'create_at' => $bayGio]);
$pxA = $ins('goods_issues', ['issue_no' => 'ZZCL-PXK-A', 'warehouse_id' => $khoAId, 'issue_date' => $homNay, 'status' => 0,
                             'garage_id' => $GA, 'create_at' => $bayGio]);
$kkA = $ins('stock_takes', ['take_no' => 'ZZCL-KK-A', 'warehouse_id' => $khoAId, 'take_date' => $homNay, 'status' => 0,
                            'garage_id' => $GA, 'create_at' => $bayGio]);
$ckA = $ins('warehouse_transfers', ['transfer_no' => 'ZZCL-CK-A', 'from_warehouse_id' => $khoAId, 'to_warehouse_id' => $khoA2,
                                    'transfer_date' => $homNay, 'status' => 0, 'garage_id' => $GA, 'create_at' => $bayGio]);
$vtA = $ins('warehouse_locations', ['warehouse_id' => $khoAId, 'code' => 'ZZCL-VT-A', 'name' => 'ZZ Vi tri A', 'level' => 1,
                                    'full_path' => 'ZZ Vi tri A', 'status' => 1, 'create_at' => $bayGio]);

$dau4   = ['ZZ Kho A', 'ZZCL-KHOA', 'ZZCL-PN-A', 'ZZCL-PNK-A', 'ZZCL-PXK-A', 'ZZCL-KK-A', 'ZZCL-CK-A', 'ZZCL-VT-A', 'ZZ Vi tri A', '13.579'];
$loDau4 = function($r) use ($dau4){ $ra = []; foreach ($dau4 as $d) if (strpos($r['text'], $d) !== false) $ra[] = $d; return $ra; };

/* 1. Danh sách, báo cáo tồn / thẻ kho — kể cả khi sửa ?warehouse_id= thành kho của A */
foreach (['warehouses', 'goods-receipts', 'goods-issues', 'stock-takes', 'transfers', 'warehouse-locations',
          'ton-kho', "ton-kho?warehouse_id=$khoAId", 'ton-kho-lau', "ton-kho-lau?warehouse_id=$khoAId",
          "the-kho?part_id=$ptTong", "the-kho?part_id=$ptTong&warehouse_id=$khoAId",
          "bien-dong-ton?part_id=$ptTong", "bien-dong-ton?part_id=$ptTong&warehouse_id=$khoAId",
          'bao-cao-nhap-xuat-ton', "bao-cao-nhap-xuat-ton?warehouse_id=$khoAId", "bao-cao-nhap-xuat-ton?warehouse_id=$khoAId&xem=gia_tri",
          'goods-receipts/add', 'goods-issues/add', 'transfers/add', 'stock-takes/add', 'warehouse-locations/add',
          "sales-invoices/copy-lines/$hdBId?tu=hoadon&warehouse_id=$khoAId"] as $url){
    $r = $get($url);
    ok($loDau4($r) === [], "Gara B mo /admin/$url: khong lo kho / ton / the kho / phieu kho cua A",
       'HTTP ' . $r['code'] . ' ' . $r['loc'] . ' | lo: ' . implode(', ', $loDau4($r)));
}

/* 2. Theo ID của A */
foreach (["warehouses/edit/$khoAId", "goods-receipts/edit/$pnA", "goods-issues/edit/$pxA", "stock-takes/edit/$kkA",
          "transfers/edit/$ckA", "warehouse-locations/edit/$vtA"] as $url){
    $r = $get($url);
    ok($loDau4($r) === [], "Gara B mo /admin/$url (ID cua gara A): khong lo gi", 'HTTP ' . $r['code'] . ' | lo: ' . implode(', ', $loDau4($r)));
}

/* 3. Ghi sổ / xoá theo ID của A */
foreach (["goods-receipts/post/$pnA", "goods-issues/post/$pxA", "stock-takes/post/$kkA", "transfers/post/$ckA",
          "goods-receipts/delete/$pnA", "goods-issues/delete/$pxA", "stock-takes/delete/$kkA", "transfers/delete/$ckA",
          "warehouses/delete/$khoA2", "warehouse-locations/delete/$vtA"] as $url) $get($url);
ok((int) $cot1('goods_receipts', 'status', $pnA) === 0 && (int) $cot1('goods_issues', 'status', $pxA) === 0
   && (int) $cot1('stock_takes', 'status', $kkA) === 0 && (int) $cot1('warehouse_transfers', 'status', $ckA) === 0,
   'Ghi so phieu kho cua gara A tu gara B: KHONG duoc');
ok($cot1('goods_receipts', 'id', $pnA) !== null && $cot1('goods_issues', 'id', $pxA) !== null && $cot1('stock_takes', 'id', $kkA) !== null
   && $cot1('warehouse_transfers', 'id', $ckA) !== null && $cot1('warehouses', 'id', $khoA2) !== null
   && $cot1('warehouse_locations', 'id', $vtA) !== null,
   'Xoa phieu kho / kho / vi tri kho cua gara A tu gara B: KHONG xoa duoc');
ok((float) ($mot("SELECT quantity FROM stocks WHERE warehouse_id = ? AND part_id = ?", [$khoAId, $ptTong])['quantity'] ?? 0) == 77,
   'Ton kho cua gara A khong doi');

/* 4. Lập phiếu của B nhắm vào kho của A */
$post('goods-receipts/add', ['type' => 'nhap_mua', 'warehouse_id' => $khoAId, 'receipt_date' => $homNay,
                             'line_part' => [$ptTong], 'line_qty' => [5], 'line_cost' => [1000], 'line_note' => [''], 'line_loc_id' => ['']]);
$post('stock-takes/add', ['warehouse_id' => $khoAId, 'take_date' => $homNay, 'line_part' => [$ptTong], 'line_actual' => [1], 'line_note' => ['']]);
$post('transfers/add', ['from_warehouse_id' => $khoBId, 'to_warehouse_id' => $khoAId, 'transfer_date' => $homNay,
                        'line_part' => [$ptTong], 'line_qty' => [1], 'line_note' => ['']]);
$post('warehouse-locations/add', ['warehouse_id' => $khoAId, 'code' => 'ZZCL-VT-B', 'name' => 'ZZ Vi tri B lan', 'status' => 1]);
ok($so("SELECT COUNT(*) FROM goods_receipts WHERE warehouse_id = ? AND garage_id = ?", [$khoAId, $GB]) === 0
   && $so("SELECT COUNT(*) FROM stock_takes WHERE warehouse_id = ? AND garage_id = ?", [$khoAId, $GB]) === 0,
   'Gara B lap phieu nhap / kiem ke vao kho cua gara A: bi tu choi');
ok($so("SELECT COUNT(*) FROM warehouse_transfers WHERE to_warehouse_id = ?", [$khoAId]) === 0,
   'Chuyen kho tu gara B sang kho cua gara A: bi tu choi (hang tu Tan Phat / gara khac di bang phieu nhap)');
ok($so("SELECT COUNT(*) FROM warehouse_locations WHERE code = 'ZZCL-VT-B'") === 0, 'Gara B tao vi tri trong kho cua gara A: bi tu choi');

/* 4b. Phiếu kho của B, vào kho CỦA B, nhưng mang hàng riêng của gara A */
$khoB2 = $ins('warehouses', ['code' => 'ZZCL-KHOB2', 'name' => 'ZZ Kho B hai', 'is_default' => 0, 'sort_order' => 99,
                             'status' => 1, 'garage_id' => $GB, 'create_at' => $bayGio]);
$post('goods-receipts/add', ['type' => 'nhap_mua', 'warehouse_id' => $khoBId, 'receipt_date' => $homNay,
                             'line_part' => [$hrA], 'line_qty' => [5], 'line_cost' => [1000], 'line_note' => [''], 'line_loc_id' => ['']]);
$post('goods-issues/add', ['type' => 'xuat_khac', 'warehouse_id' => $khoBId, 'issue_date' => $homNay,
                           'line_part' => [$hrA], 'line_qty' => [1], 'line_note' => ['']]);
$post('stock-takes/add', ['warehouse_id' => $khoBId, 'take_date' => $homNay, 'line_part' => [$hrA], 'line_actual' => [1], 'line_note' => ['']]);
$post('transfers/add', ['from_warehouse_id' => $khoBId, 'to_warehouse_id' => $khoB2, 'transfer_date' => $homNay,
                        'line_part' => [$hrA], 'line_qty' => [1], 'line_note' => ['']]);
foreach (['goods_receipt_items' => ['goods_receipts', 'receipt_id', 'Phieu nhap'], 'goods_issue_items' => ['goods_issues', 'issue_id', 'Phieu xuat'],
          'stock_take_items' => ['stock_takes', 'take_id', 'Phieu kiem ke'], 'warehouse_transfer_items' => ['warehouse_transfers', 'transfer_id', 'Phieu chuyen kho']]
         as $dong => [$phieu, $khoa, $ten]){
    ok($so("SELECT COUNT(*) FROM `$dong` i JOIN `$phieu` p ON p.id = i.`$khoa` WHERE p.garage_id = ? AND i.part_id = ?", [$GB, $hrA]) === 0,
       "$ten cua gara B mang hang rieng cua gara A: bi tu choi");
}

/* 5. Mỗi gara tự có mã kho / số phiếu */
$post('warehouses/add', ['code' => 'KHO01', 'name' => 'ZZ Kho chinh B', 'status' => 1, 'sort_order' => 0]);
$khoMoiB = $mot("SELECT * FROM warehouses WHERE code = 'KHO01' AND garage_id = ?", [$GB]);
ok(!empty($khoMoiB), 'Gara B dat duoc ma kho KHO01 du Tan Phat da co KHO01 (ma kho rieng tung gara)');
$post('goods-receipts/add', ['type' => 'nhap_mua', 'warehouse_id' => $khoBId, 'receipt_date' => $homNay,
                             'line_part' => [$ptTong], 'line_qty' => [5], 'line_cost' => [1000], 'line_note' => [''], 'line_loc_id' => ['']]);
$pnB = $mot("SELECT * FROM goods_receipts WHERE garage_id = ? ORDER BY id DESC LIMIT 1", [$GB]);
ok(!empty($pnB) && $pnB['receipt_no'] === 'PNK-000001', 'Phieu nhap dau tien cua gara B: PNK-000001', json_encode($pnB ? $pnB['receipt_no'] : null));
$get('goods-receipts/post/' . (!empty($pnB) ? (int) $pnB['id'] : 0));
ok((float) ($mot("SELECT quantity FROM stocks WHERE warehouse_id = ? AND part_id = ?", [$khoBId, $ptTong])['quantity'] ?? 0) == 5,
   'Ghi so phieu nhap cua gara B: cong ton vao kho cua B');

/* 6. Động cơ tồn kho: website chỉ tính kho Tân Phát; ghi sổ vào kho gara khác bị từ chối */
require_once $goc . 'app/models/StocksModel.php';
$SM = new StocksModel();
\App\core\Model::epGara($TP);
$tongTP = (float) ($mot("SELECT COALESCE(SUM(s.quantity), 0) AS t FROM stocks s JOIN warehouses w ON w.id = s.warehouse_id
                         WHERE s.part_id = ? AND w.garage_id = ?", [$ptTong, $TP])['t'] ?? 0);
ok(abs($SM->totalByPart($ptTong) - $tongTP) < 1e-6, 'Ton hien tren website = ton cac kho CUA TAN PHAT (khong cong ton cua gara A)',
   'totalByPart=' . $SM->totalByPart($ptTong) . ' / kho Tan Phat=' . $tongTP);
\App\core\Model::epGara($GB);
/* Bắt đúng lỗi của chốt gara — động cơ còn chốt khác (lùi ngày, tồn âm, lỗi
   CSDL đều là RuntimeException), chỉ "có ném" thì chốt gara hỏng vẫn qua. */
$loiGhi = '';
foreach (['applyIn'  => [$khoAId, $ptTong, 1, 1000, 'receipt', 0, 'ZZCL-THU', $homNay],
          'applyOut' => [$khoAId, $ptTong, 1, 'issue', 0, 'ZZCL-THU', $homNay]] as $ham => $thamSo){
    $loi = '';
    try { $SM->$ham(...$thamSo); } catch (\RuntimeException $e){ $loi = $e->getMessage(); }
    ok(strpos($loi, 'khong thuoc cong ty') !== false,   // "gara" -> "cong ty" (khach 25/11/2026)
    "Ghi so vao kho cua gara khac ($ham): dong co ton kho tu choi (lop chan thu hai)",
       $loi === '' ? 'khong nem loi' : $loi);
}
ok((float) ($mot("SELECT quantity FROM stocks WHERE warehouse_id = ? AND part_id = ?", [$khoAId, $ptTong])['quantity'] ?? 0) == 77
   && $so("SELECT COUNT(*) FROM stock_cards WHERE doc_no = 'ZZCL-THU'") === 0,
   'Sau lan ghi bi tu choi: ton va the kho cua gara A nguyen ven');
ok($SM->tonTheoNhieuHang($khoAId, [$ptTong]) === [], 'Hoi ton kho cua gara khac: khong tra so');
\App\core\Model::epGara(null);

// ---------------------------------------------------------------------------
section('HTTP — buoc 5: Tong quan theo gara');

/* Đơn hàng website là của Tân Phát: gara khác xem Tổng quan thấy số của CHÍNH MÌNH */
$tq = $http('GET', "$base/admin", $jarB);
ok($tq['code'] === 200 && strpos($tq['text'], 'Doanh thu đã ghi sổ') !== false && strpos($tq['text'], 'Tổng hàng chốt') === false,
   'Tong quan cua gara B: the hoa don / bao gia cua gara, KHONG co the don hang web cua Tan Phat', 'HTTP ' . $tq['code']);
$tq = $http('GET', "$base/admin", $jarTP);
ok($tq['code'] === 200 && strpos($tq['text'], 'Tổng hàng chốt') !== false, 'Tong quan cua Tan Phat: van co the don hang web');

require_once $goc . 'app/models/SalesInvoicesModel.php';
require_once $goc . 'app/models/QuotationsModel.php';
$tuNgay = date('Y-m-d 00:00:00'); $denNgay = date('Y-m-d 00:00:00', strtotime('+1 day'));
$tongKy = function($ds){ $c = 0; $s = 0.0; foreach ($ds as $x){ $c += $x['count']; $s += $x['sum']; } return [$c, $s]; };
\App\core\Model::epGara($GB);
$hdKy = $tongKy((new SalesInvoicesModel())->thongKeKy($tuNgay, $denNgay));
$bgKy = $tongKy((new QuotationsModel())->thongKeKy($tuNgay, $denNgay));
\App\core\Model::epGara(null);
$hdDb = $mot("SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS s FROM sales_invoices WHERE garage_id = ? AND invoice_date = CURDATE()", [$GB]);
$bgDb = $mot("SELECT COUNT(*) AS c, COALESCE(SUM(total_amount), 0) AS s FROM quotations WHERE garage_id = ? AND quote_date = CURDATE()", [$GB]);
ok($hdKy[0] === (int) $hdDb['c'] && abs($hdKy[1] - (float) $hdDb['s']) < 0.01,
   'So lieu hoa don tren Tong quan cua gara B = hoa don CUA B (khong cong hoa don ZZCL-HD-A cua gara A)', json_encode([$hdKy, $hdDb]));
ok($bgKy[0] === (int) $bgDb['c'] && abs($bgKy[1] - (float) $bgDb['s']) < 0.01,
   'So lieu bao gia tren Tong quan cua gara B = bao gia CUA B', json_encode([$bgKy, $bgDb]));

// ==== [HTTP-2] ====

// ---------------------------------------------------------------------------
section('HTTP — khong co gara thi khong vao duoc');

foreach (['zz-cl-trong@local.test' => 'chua gan gara', 'zz-cl-khoa@local.test' => 'thuoc gara dang khoa'] as $email => $ly){
    list($jar) = $dangNhap($email);
    $r = $http('GET', "$base/admin", $jar);
    ok($r['code'] === 302 && strpos($r['loc'], 'dang-nhap') !== false,
       "Tai khoan $ly KHONG vao duoc trang quan tri", 'HTTP ' . $r['code'] . ' ' . $r['loc']);
    $r = $http('GET', "$base/dang-nhap", $jar);
    ok(strpos($r['text'], 'chưa được gán công ty') !== false,   // chữ "gara" -> "công ty" (khách 25/11/2026)
    "Trang dang nhap bao ro ly do ($ly)");
}

/* Khoá gara GIỮA CHỪNG: phiên đang mở phải bị huỷ ở request kế tiếp */
list($jarB2) = $dangNhap('zz-cl-b@local.test');
ok($http('GET', "$base/admin", $jarB2)['code'] === 200, 'Gara B dang hoat dong: vao duoc');
$pdo->prepare("UPDATE garages SET status = 0 WHERE id = ?")->execute([$GB]);
$r = $http('GET', "$base/admin", $jarB2);
ok($r['code'] === 302 && strpos($r['loc'], 'dang-nhap') !== false,
   'Khoa gara giua chung: bi dua ra trang dang nhap ngay request ke tiep', 'HTTP ' . $r['code'] . ' ' . $r['loc']);
$pdo->prepare("UPDATE garages SET status = 1 WHERE id = ?")->execute([$GB]);
$r = $http('GET', "$base/admin", $jarB2);
ok($r['code'] === 302, 'Mo khoa lai thi phien cu van da bi huy — phai dang nhap lai', 'HTTP ' . $r['code']);

/* Admin tạo tài khoản: bắt buộc chọn gara.
   Nhóm phải là nhóm CỦA GARA B (sửa 14/11/2026): Users::loiForm() giờ chặn gán
   nhóm của gara khác — $S là Staff của gara tổng. Gara tạm B không có nhóm nào
   (không đi qua màn Mở gara), nên dựng một nhóm Staff cho nó ở đây. */
$pdo->prepare("INSERT INTO `groups` (name, garage_id, create_at) VALUES ('Staff', ?, NOW())")->execute([$GB]);
$S_B = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO permissions (module_id, group_id, role)
            SELECT module_id, $S_B, role FROM permissions WHERE group_id = " . (int) $S);
list($jarAD) = $dangNhap('zz-cl-ad@local.test');
$them = function($email, $gara, $nhomId = null) use ($http, $token, $base, $jarAD, $S_B, $MK){
    $f = $http('GET', "$base/admin/users/add", $jarAD);   // mở form: xoá flash `old`, lấy token
    return $http('POST', "$base/admin/users/add", $jarAD, [
        '_token' => $token($f['body']), 'name' => 'ZZ Tai khoan moi', 'email' => $email,
        'password' => $MK, 'confirm_password' => $MK, 'group_id' => $nhomId ?: $S_B, 'status' => 1, 'garage_id' => $gara,
    ]);
};
$them('zz-cl-moi1@local.test', '');
ok($so("SELECT COUNT(*) FROM users WHERE email = 'zz-cl-moi1@local.test'") === 0,
   'Admin KHONG tao duoc tai khoan khong co gara', 'Tai khoan khong gara thi khong dang nhap duoc — tao ra chi de nam do');
$f = $http('GET', "$base/admin/users/add", $jarAD);
ok(strpos($f['text'], 'Chưa chọn công ty') !== false,   // chữ "gara" -> "công ty" (khách 25/11/2026)
    'Form bao loi "Chua chon gara"');
$them('zz-cl-moi2@local.test', (string) $GB);
$moi = $mot("SELECT garage_id FROM users WHERE email = 'zz-cl-moi2@local.test'");
ok(!empty($moi) && (int) $moi['garage_id'] === $GB, 'Admin tao tai khoan cho gara B: tai khoan thuoc gara B');
$them('zz-cl-moi3@local.test', (string) $GB, $S);
ok($so("SELECT COUNT(*) FROM users WHERE email = 'zz-cl-moi3@local.test'") === 0,
   'Admin gan nhom Staff CUA GARA TONG cho tai khoan gara B -> KHONG tao',
   'Nhom gara khac = bang quyen gara khac, va cap tiep nhom gara khac cho nhan vien');

exit(summary());
