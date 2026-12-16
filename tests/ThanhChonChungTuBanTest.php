<?php
/**
 * Test THANH CHỌN ở 5 màn chứng từ còn lại: hoá đơn bán, đơn hàng web, phiếu
 * thu / phiếu chi, tiếp nhận xe, phiếu bảo hành / bảo trì.
 *
 * Chạy:  C:\xampp\php\php.exe tests\ThanhChonChungTuBanTest.php
 *
 * Anh gửi mẫu EMB-don-ban.html 10/12/2026: "các nút button em sửa thành dạng
 * select cho tất cả các chức năng như cái anh làm nhé, nhìn đẹp hơn". Màn Đơn
 * bán làm trước (ThuTienTheoDonBanTest). Năm màn này trước đó bày một hàng nút
 * rời (đổi trạng thái, ghi sổ, in, word, lập chứng từ kế tiếp, xoá...) — điện
 * thoại rớt ba bốn dòng.
 *
 * ĐIỀU TEST NÀY GÁC:
 *   1. Trạng thái là Ô CHỌN (o_chon_trang_thai) đi đúng URL cũ (set-status /
 *      post / unpost / huy), hỏi lại đúng câu của nút cũ.
 *   2. Nút hành động vào menu thả xuống (menu_thao_tac): không còn nút xoá /
 *      ghi sổ / đổi trạng thái / in rời ngoài menu.
 *   3. Mục không làm được vì trạng thái thì KHOÁ kèm lý do, không ẩn.
 *   4. Chỉ đổi cách bày: URL, câu hỏi, điều kiện quyền giữ y hệt.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

$man = [
    'sales-invoices/edit.php' => 'Hoa don ban',
    'orders/edit.php'         => 'Don hang web',
    'acc-vouchers/edit.php'   => 'Phieu thu / chi',
    'receptions/edit.php'     => 'Tiep nhan xe',
    'warranty/edit.php'       => 'Bao hanh / bao tri',
];

// ===========================================================================
section('Ma nguon 5 view: thanh chon thay hang nut roi');

/* Nút rời = thẻ <a href="...<đường dẫn hành động>..."> viết thẳng trong view.
   Trong menu thì URL nằm trong mảng PHP, không còn ở thuộc tính href của view. */
$duongHanhDong = ['/delete/', '/set-status/', '/post/', '/unpost/', '/huy/', '/invoice/',
                  '/print/', '/in/', '/handover-add/', '/einvoice-revoke/', '/einvoice-xml/', '/add?'];

/* Phiếu thu / chi KHÔNG dùng ô chọn nữa (16/12/2026): khách báo "phiếu thu
   phiếu chi mất nút ghi sổ" — chân phiếu chỉ còn mỗi nút Lưu vì Huỷ phiếu đã
   bị gom vào ô chọn. Trả lại thành nút, cùng lý do anh chốt cho phiếu kho. */
$khongDungOChon = ['acc-vouchers/edit.php'];

foreach ($man as $v => $ten){
    $code = codeOnly($goc . 'app/views/admin/' . $v);
    ok(strpos($code, '{!! menu_thao_tac(') !== false, "$ten ($v): co menu tha xuong menu_thao_tac");
    if (in_array($v, $khongDungOChon, true)){
        ok(strpos($code, '{!! o_chon_trang_thai(') === false,
           "$ten: KHONG dung o chon — Huy phieu / Bo huy la NUT canh nut Luu");
    } else {
        ok(strpos($code, '{!! o_chon_trang_thai(') !== false, "$ten: trang thai la o chon o_chon_trang_thai");
    }
    ok(preg_match('~<\?php\s+echo\s+(menu_thao_tac|o_chon_trang_thai)~', $code) === 0,
       "$ten: in helper bang {!! !!}, khong <?php echo (SecurityTest bat)");
    ok(strpos($code, '@elseif') === false, "$ten: khong dung @elseif (bo bien dich khong co)");

    /* Phiếu thu / chi được phép có nút /huy/ rời — đó chính là nút khách đòi. */
    $choPhep = in_array($v, $khongDungOChon, true) ? ['/huy/'] : [];

    $roi = [];
    if (preg_match_all('~<a\b[^>]*\bhref="([^"]*)"~i', $code, $mm)){
        foreach ($mm[1] as $href){
            foreach ($duongHanhDong as $d){
                if (in_array($d, $choPhep, true)) continue;
                if (strpos($href, $d) !== false){ $roi[] = $d; break; }
            }
        }
    }
    ok(empty($roi), "$ten: khong con nut hanh dong roi ngoai menu (xoa / ghi so / doi trang thai / in / lap phieu)",
       implode(' ', array_unique($roi)));
}

$hd = file_get_contents($goc . 'app/views/admin/sales-invoices/edit.php');
ok(strpos($hd, "/print/'.\$item['id'].'?in=1'") !== false && strpos($hd, "/print/'.\$item['id'].'?word=1'") !== false,
   'Hoa don: van co In / Luu PDF + Tai Word (InAnTest)');
$hdCode = codeOnly($goc . 'app/views/admin/sales-invoices/edit.php');
$viTriIn = strpos($hdCode, '?in=1');
$viTriNhanh = strpos($hdCode, '@if ($posted)');
ok($viTriIn !== false && $viTriNhanh !== false && $viTriIn < $viTriNhanh,
   'Hoa don: menu In nam o thanh tren, CHUNG cho ca Nhap lan Da ghi so (in duoc ca hai luc)');
ok(strpos($hdCode, "/einvoice/'") !== false && strpos($hdCode, 'name="einvoice_serial"') !== false,
   'Hoa don: giu nguyen form phat hanh HDDT (khoi co o nhap rieng)');

$pt = file_get_contents($goc . 'app/views/admin/acc-vouchers/edit.php');
ok(mb_strpos($pt, 'Phiếu thu theo đơn bán') !== false && strpos($pt, '$msgError') !== false,
   'Phieu thu / chi: giu khoi "Phieu thu theo don ban" + khoi msgError');
ok(mb_strpos($pt, 'chân trang') === false, 'Phieu thu / chi: khong con chi nguoi dung xuong "chan trang" de bo huy');

// ===========================================================================
section('Du lieu mau (PDO, tien to ZZTB)');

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
$donSach = function() use ($pdo){
    $pdo->exec("DELETE FROM warranty_handovers WHERE handover_no LIKE 'ZZTB-%'");
    $pdo->exec("DELETE FROM warranty_requests WHERE request_no LIKE 'ZZTB-%'");
    $pdo->exec("DELETE FROM receptions WHERE reception_no LIKE 'ZZTB-%'");
    $pdo->exec("DELETE FROM vehicles WHERE bien_so LIKE 'ZZTB%'");
    $pdo->exec("DELETE FROM acc_vouchers WHERE voucher_no LIKE 'ZZTB-%'");
    $pdo->exec("DELETE FROM orders WHERE order_no LIKE 'ZZTB-%'");
    $pdo->exec("DELETE FROM sales_invoices WHERE invoice_no LIKE 'ZZTB-%'");
};
$donSach();

$G1  = (int) $so("SELECT garage_id FROM users WHERE email = 'admin@gara-mau.test'");
$bay = date('Y-m-d H:i:s');
$hom = date('Y-m-d');
ok($G1 > 0, 'Co tai khoan thu admin@gara-mau.test (tools/tao-du-lieu-gara-mau.php)');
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
$jar = tempnam(sys_get_temp_dir(), 'zztb');
$r = $http("$base/dang-nhap", $jar);
if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; $donSach(); @unlink($jar); exit(summary()); }
/* Mật khẩu tài khoản thử lấy từ hằng MK_MAU của tool sinh dữ liệu — không chép lại. */
preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
$http("$base/dang-nhap", $jar, ['_token' => $tk[1] ?? '', 'email' => 'admin@gara-mau.test', 'password' => $mk[1] ?? '']);
$get = function($u) use ($http, $base, $jar){ return $http("$base/admin/$u", $jar); };

/* <a> nào trỏ tới $duong mà mang lớp btn = nút rời */
$nutRoi = function($body, $duong){
    $n = 0;
    if (preg_match_all('~<a\b[^>]*>~i', $body, $m)){
        foreach ($m[0] as $the){
            if (strpos($the, $duong) !== false && preg_match('~class="[^"]*\bbtn\b~', $the)) $n++;
        }
    }
    return $n;
};
/* Mục menu (dropdown-item) trỏ tới $duong; $hoi = phải có confirm() chứa câu đó */
$trongMenu = function($body, $duong, $hoi = null){
    if (!preg_match_all('~<a\b[^>]*class="dropdown-item[^"]*"[^>]*>~i', $body, $m)) return false;
    foreach ($m[0] as $the){
        if (strpos($the, $duong) === false) continue;
        if ($hoi === null) return true;
        return mb_strpos(html_entity_decode($the, ENT_QUOTES, 'UTF-8'), $hoi) !== false;
    }
    return false;
};
/* Lựa chọn của ô chọn trạng thái trỏ tới $duong; $hoi = data-hoi phải chứa câu đó */
$trongChon = function($body, $duong, $hoi = null){
    if (!preg_match('~<select[^>]*js-chon-trang-thai[^>]*>(.*?)</select>~s', $body, $s)) return false;
    if (!preg_match_all('~<option\b[^>]*>~i', $s[1], $m)) return false;
    foreach ($m[0] as $the){
        if (strpos($the, 'value="' . $duong) === false && strpos($the, $duong . '"') === false) continue;
        if (strpos($the, 'disabled') !== false) return false;
        if ($hoi === null) return true;
        return mb_strpos(html_entity_decode($the, ENT_QUOTES, 'UTF-8'), $hoi) !== false;
    }
    return false;
};
$chu = function($body){ return html_entity_decode($body, ENT_QUOTES, 'UTF-8'); };

$r = $get('sales-invoices');
if ($r['code'] !== 200){
    echo "\n[SKIP] Khong dang nhap duoc admin@gara-mau.test (tao lai bang tools/tao-du-lieu-gara-mau.php).\n";
    $donSach(); @unlink($jar); exit(summary());
}

try {

// ===========================================================================
section('Hoa don ban — Nhap');

$hd1 = $ins('sales_invoices', ['invoice_no' => 'ZZTB-HD1', 'invoice_date' => $hom, 'customer_name' => 'ZZTB Khach',
                               'status' => 0, 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("sales-invoices/edit/$hd1");
ok($r['code'] === 200, 'Mo hoa don nhap', (string) $r['code']);
ok(strpos($r['body'], 'menu-ct') !== false, 'Co thanh menu (menu-ct)');

/* Bẫy đã mắc 3 lần trong ngày 16/12/2026: core/Template.php quét VĂN BẢN THÔ,
   nên một chú thích PHP có chứa dấu in biến (hai ngoặc nhọn, hoặc ngoặc nhọn +
   hai chấm than) cũng bị nuốt — đuôi bị thay, đầu còn nguyên, và view in ra
   nguyên chữ. Màn vẫn 200, test chức năng vẫn xanh, chỉ người dùng thấy rác. */
$conDauChuaDich = function($body){
    $b = preg_replace('~<(script|style)\b.*?</\1>~is', '', (string) $body);
    return strpos($b, '{{') !== false || strpos($b, '{!!') !== false
        || strpos($b, '!!}') !== false || strpos($b, '); ?>') !== false;
};
ok(!$conDauChuaDich($r['body']), 'HTML khong con dau in bien chua dich (bo dung view nuot chu thich)');
ok($trongChon($r['body'], "sales-invoices/post/$hd1", 'Ghi sổ hoá đơn này? (lưu trước nếu vừa sửa)'),
   'O chon: "Da ghi so" di /post/<id>, hoi dung cau cua nut Ghi so cu');
ok($nutRoi($r['body'], "sales-invoices/post/$hd1") === 0, 'Khong con nut Ghi so roi');
ok($trongMenu($r['body'], "sales-invoices/print/$hd1?in=1") && $trongMenu($r['body'], "sales-invoices/print/$hd1?word=1"),
   'Menu In / Xuat file: In / Luu PDF + Tai Word');
ok($nutRoi($r['body'], "sales-invoices/print/$hd1") === 0, 'Khong con nut In / Word roi');
ok($trongMenu($r['body'], "sales-invoices/delete/$hd1", 'Xoá hoá đơn nháp này?'), 'Menu Thao tac: Xoa (hoi lai nhu cu)');
ok($nutRoi($r['body'], "sales-invoices/delete/$hd1") === 0, 'Khong con nut Xoa roi');
ok(preg_match('~<button[^>]*type="submit"[^>]*>\s*<i[^>]*></i>\s*Lưu~u', $r['body']) === 1, 'Van con nut Luu o chan form');
ok(strpos($r['body'], '>Về danh sách<') !== false, 'Van con nut Ve danh sach');

// ===========================================================================
section('Hoa don ban — Da ghi so + da phat hanh HDDT');

$hd2 = $ins('sales_invoices', ['invoice_no' => 'ZZTB-HD2', 'invoice_date' => $hom, 'customer_name' => 'ZZTB Khach',
                               'status' => 1, 'einvoice_status' => 'issued', 'einvoice_serial' => 'K26ZZ',
                               'einvoice_form' => '1', 'einvoice_no' => '9001', 'einvoice_issued_at' => $bay,
                               'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("sales-invoices/edit/$hd2");
ok($r['code'] === 200, 'Mo hoa don da ghi so', (string) $r['code']);
ok($trongChon($r['body'], "sales-invoices/unpost/$hd2", 'Huỷ ghi sổ sẽ hoàn tồn kho. Tiếp tục?'),
   'O chon: "Nhap" di /unpost/<id>, hoi dung cau cua nut Huy ghi so cu');
ok($nutRoi($r['body'], "sales-invoices/unpost/$hd2") === 0, 'Khong con nut Huy ghi so roi');
ok($trongMenu($r['body'], "sales-invoices/print/$hd2?in=1"), 'Da ghi so van In duoc (menu In / Xuat file)');
ok($trongMenu($r['body'], "sales-invoices/einvoice-xml/$hd2"), 'Menu In / Xuat file co Xuat XML HDDT');
ok($trongMenu($r['body'], "sales-invoices/einvoice-revoke/$hd2", 'Thu hồi HĐĐT này?'), 'Menu Thao tac co Thu hoi HDDT (hoi lai)');
ok(strpos($r['body'], "sales-invoices/delete/$hd2") === false && mb_strpos($chu($r['body']), 'Xoá hoá đơn — Đã ghi sổ') !== false,
   'Da ghi so: Xoa bi KHOA kem ly do, khong co link');

$pdo->prepare("UPDATE sales_invoices SET einvoice_status = 'none', einvoice_no = NULL WHERE id = ?")->execute([$hd2]);
$r = $get("sales-invoices/edit/$hd2");
ok(strpos($r['body'], 'name="einvoice_serial"') !== false, 'Chua phat hanh: khoi form phat hanh HDDT van nguyen');
ok(strpos($r['body'], "einvoice-xml/$hd2") === false && mb_strpos($chu($r['body']), 'Xuất XML HĐĐT — Chưa phát hành') !== false,
   'Chua phat hanh: Xuat XML bi khoa kem ly do');

// ===========================================================================
section('Don hang web');

$dh = $ins('orders', ['order_no' => 'ZZTB-DH1', 'customer_name' => 'ZZTB Khach web', 'phone' => '0900000000',
                      'status' => 'new', 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("orders/edit/$dh");
ok($r['code'] === 200, 'Mo don hang web', (string) $r['code']);
ok(strpos($r['body'], 'menu-ct') !== false, 'Co thanh menu (menu-ct)');
foreach (['confirmed', 'shipping', 'cancelled'] as $st){
    ok($trongChon($r['body'], "orders/set-status/$dh?status=$st"), "O chon co lua chon $st (set-status cu)");
}
ok($trongChon($r['body'], "orders/set-status/$dh?status=completed", 'TRỪ TỒN KHO'), 'Hoan thanh: hoi lai "tru ton kho" nhu nut cu');
ok($trongChon($r['body'], "orders/set-status/$dh?status=returned", 'CỘNG TỒN KHO'), 'Hoan hang: hoi lai "cong ton kho" nhu nut cu');
ok($nutRoi($r['body'], "orders/set-status/$dh") === 0, 'Khong con nut trang thai roi');
ok($trongMenu($r['body'], "orders/invoice/$dh", 'Tạo hoá đơn bán từ đơn này?'), 'Menu Thao tac: Tao hoa don ban (hoi lai)');
ok($trongMenu($r['body'], "orders/delete/$dh", 'Xoá đơn này?'), 'Menu Thao tac: Xoa don (hoi lai)');
ok($nutRoi($r['body'], "orders/invoice/$dh") === 0 && $nutRoi($r['body'], "orders/delete/$dh") === 0, 'Khong con nut Tao hoa don / Xoa roi');

$pdo->prepare('UPDATE orders SET sales_invoice_id = ? WHERE id = ?')->execute([$hd1, $dh]);
$r = $get("orders/edit/$dh");
ok($trongMenu($r['body'], "sales-invoices/edit/$hd1") && strpos($r['body'], "orders/invoice/$dh") === false,
   'Don da co hoa don: menu mo hoa don, khong con Tao hoa don');

// ===========================================================================
section('Phieu thu / phieu chi');

$pt = $ins('acc_vouchers', ['voucher_no' => 'ZZTB-PT1', 'loai' => 'thu', 'voucher_date' => $hom, 'dt_loai' => 'khac',
                            'dt_ten' => 'ZZTB Nguoi nop', 'amount' => 1000, 'status' => 1, 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("phieu-thu/edit/$pt");
ok($r['code'] === 200, 'Mo phieu thu', (string) $r['code']);
ok(strpos($r['body'], 'menu-ct') !== false, 'Co thanh menu (menu-ct)');
ok($nutRoi($r['body'], "phieu-thu/huy/$pt") === 1, 'Co NUT Huy phieu canh nut Luu (khach doi lai 16/12/2026)');
ok(strpos($r['body'], 'Huỷ phiếu ZZTB-PT1? Phiếu vẫn còn trong danh sách nhưng không tính vào báo cáo nữa.') !== false,
   'Nut Huy van hoi dung cau cu');
ok($trongMenu($r['body'], "phieu-thu/in/$pt"), 'Menu In / Xuat file: In phieu');
ok($nutRoi($r['body'], "phieu-thu/in/$pt") === 0, 'Khong con nut In phieu roi');
ok(mb_strpos($chu($r['body']), 'Lưu phiếu') !== false, 'Phieu con hieu luc: van co nut Luu phieu');

$pdo->prepare('UPDATE acc_vouchers SET status = 0 WHERE id = ?')->execute([$pt]);
$r = $get("phieu-thu/edit/$pt");
ok($nutRoi($r['body'], "phieu-thu/huy/$pt") === 1, 'Phieu da huy: co NUT Bo huy');
ok(mb_strpos($chu($r['body']), 'Bỏ huỷ') !== false, 'Nut ghi dung chu "Bo huy"');
ok(mb_strpos($chu($r['body']), 'Lưu phiếu') === false, 'Phieu da huy: khong co nut Luu');

$pc = $ins('acc_vouchers', ['voucher_no' => 'ZZTB-PC1', 'loai' => 'chi', 'voucher_date' => $hom, 'dt_loai' => 'khac',
                            'dt_ten' => 'ZZTB Nguoi nhan', 'amount' => 1000, 'status' => 1, 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("phieu-chi/edit/$pc");
ok($r['code'] === 200 && $nutRoi($r['body'], "phieu-chi/huy/$pc") === 1 && $trongMenu($r['body'], "phieu-chi/in/$pc"),
   'Phieu chi dung chung view: NUT huy + menu in dung duong phieu-chi');

// ===========================================================================
section('Tiep nhan xe');

$xe = $ins('vehicles', ['bien_so' => 'ZZTB-01', 'bien_so_chuan' => 'ZZTB01', 'status' => 1, 'garage_id' => $G1, 'create_at' => $bay]);
$tn = $ins('receptions', ['reception_no' => 'ZZTB-TN1', 'vehicle_id' => $xe, 'garage_id' => $G1, 'ngay_vao' => $hom,
                          'status' => 'tiep_nhan', 'create_at' => $bay]);
$r = $get("receptions/edit/$tn");
ok($r['code'] === 200, 'Mo phieu tiep nhan', (string) $r['code']);
ok(strpos($r['body'], 'menu-ct') !== false, 'Co thanh menu (menu-ct)');
foreach (['dang_sua', 'hoan_tat', 'da_giao', 'huy'] as $st){
    ok($trongChon($r['body'], "receptions/set-status/$tn?status=$st"), "O chon co lua chon $st (set-status cu)");
}
ok($nutRoi($r['body'], "receptions/set-status/$tn") === 0, 'Khong con nut trang thai roi');
ok($trongMenu($r['body'], "quotations/add?reception_id=$tn") && $trongMenu($r['body'], "sales-invoices/add?reception_id=$tn"),
   'Menu Thao tac: Lap don ban + Lap hoa don gan phieu');
ok($trongMenu($r['body'], "warranty/add?loai=bao_hanh&amp;reception_id=$tn") && $trongMenu($r['body'], "warranty/add?loai=bao_tri&amp;reception_id=$tn"),
   'Menu Thao tac: Lap phieu bao hanh + bao tri gan phieu');
ok($nutRoi($r['body'], "reception_id=$tn") === 0, 'Khong con nut lap chung tu roi');
ok($trongMenu($r['body'], "receptions/delete/$tn", 'Xoá phiếu tiếp nhận này?'), 'Chua co chung tu: Xoa trong menu (hoi lai)');
ok($nutRoi($r['body'], "receptions/delete/$tn") === 0, 'Khong con nut Xoa roi');
ok(preg_match('~<select name="status"~', $r['body']) === 1, 'O Trang thai trong form (luu cung phieu) van nguyen');

// ===========================================================================
section('Phieu bao tri / bao hanh');

$bt = $ins('warranty_requests', ['request_no' => 'ZZTB-BT1', 'loai' => 'bao_tri', 'customer_name' => 'ZZTB Khach',
                                 'received_date' => $hom, 'status' => 'processing', 'reception_id' => $tn,
                                 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("receptions/edit/$tn");
ok(strpos($r['body'], "receptions/delete/$tn") === false && mb_strpos($chu($r['body']), 'Xoá phiếu tiếp nhận — Đã có 1 chứng từ') !== false,
   'Tiep nhan da co chung tu: Xoa bi KHOA kem ly do (khong an)');

$r = $get("warranty/edit/$bt");
ok($r['code'] === 200, 'Mo phieu bao tri', (string) $r['code']);
ok(strpos($r['body'], 'menu-ct') !== false, 'Co thanh menu (menu-ct)');
foreach (['received', 'done', 'cancelled'] as $st){
    ok($trongChon($r['body'], "warranty/set-status/$bt?status=$st"), "O chon co lua chon $st (set-status cu)");
}
ok($nutRoi($r['body'], "warranty/set-status/$bt") === 0, 'Khong con nut trang thai roi');
ok($trongMenu($r['body'], "warranty/handover-add/$bt?type=receive") && $trongMenu($r['body'], "warranty/handover-add/$bt?type=return"),
   'Menu Thao tac: Lap BB nhan / tra thiet bi');
ok($nutRoi($r['body'], "warranty/handover-add/$bt") === 0, 'Khong con nut BB roi');
ok(strpos($r['body'], "tu=$bt") === false && mb_strpos($chu($r['body']), 'Hẹn lần bảo trì kế tiếp — Chưa hoàn tất') !== false,
   'Bao tri chua xong: Hen lan ke tiep bi KHOA kem ly do');
ok($trongMenu($r['body'], "warranty/delete/$bt", 'Xoá phiếu này?'), 'Menu Thao tac: Xoa phieu (hoi lai)');
ok($nutRoi($r['body'], "warranty/delete/$bt") === 0, 'Khong con nut Xoa roi');
ok(mb_strpos($chu($r['body']), 'In biên bản — Chưa có biên bản') !== false, 'Chua co bien ban: muc In bien ban khoa kem ly do');

$bb = $ins('warranty_handovers', ['handover_no' => 'ZZTB-BB1', 'warranty_id' => $bt, 'type' => 'receive',
                                  'handover_date' => $hom, 'garage_id' => $G1, 'create_at' => $bay]);
$pdo->prepare("UPDATE warranty_requests SET status = 'done', completed_date = ? WHERE id = ?")->execute([$hom, $bt]);
$r = $get("warranty/edit/$bt");
ok($trongMenu($r['body'], "warranty/handover-print/$bb"), 'Co bien ban: menu In / Xuat file in duoc bien ban');
ok($trongMenu($r['body'], "warranty/add?loai=bao_tri&amp;tu=$bt"), 'Bao tri da xong: menu co Hen lan bao tri ke tiep');
ok(mb_strpos($chu($r['body']), 'Hẹn lần bảo trì kế tiếp') !== false, 'Chu "Hen lan bao tri ke tiep" van con (PhieuBaoTriTest)');

$bh = $ins('warranty_requests', ['request_no' => 'ZZTB-BH1', 'loai' => 'bao_hanh', 'customer_name' => 'ZZTB Khach',
                                 'received_date' => $hom, 'status' => 'done', 'garage_id' => $G1, 'create_at' => $bay]);
$r = $get("warranty/edit/$bh");
ok($r['code'] === 200 && mb_strpos($chu($r['body']), 'Hẹn lần bảo trì kế tiếp') === false,
   'Phieu bao hanh: khong co muc Hen lan bao tri ke tiep');

} finally {
    $donSach();
    @unlink($jar);
}

exit(summary());
