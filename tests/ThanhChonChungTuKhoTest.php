<?php
/**
 * Test THANH CHỌN Ở 5 MÀN CHỨNG TỪ KHO / MUA HÀNG.
 *
 * Chạy:  C:\xampp\php\php.exe tests\ThanhChonChungTuKhoTest.php
 *
 * Anh gửi 10/12/2026 file mẫu EMB-don-ban.html: "các nút button em sửa thành
 * dạng select cho tất cả các chức năng như cái anh làm nhé, nhìn đẹp hơn". Màn
 * Đơn bán làm trước (ThuTienTheoDonBanTest). Test này gác 5 màn còn lại:
 * Phiếu nhập kho, Phiếu xuất kho, Điều chuyển kho, Kiểm kê, Đơn mua.
 *
 * ĐIỀU TEST NÀY GÁC:
 *   1. Mỗi màn có menu "Thao tác" (menu_thao_tac) in bằng {!! !!}.
 *
 *      ĐỔI 16/12/2026: bốn màn PHIẾU KHO không còn ô chọn trạng thái nữa. Anh
 *      nhắn: "phần ghi sổ này để nút như cũ đi, cái ghi sổ nó quan trọng lắm,
 *      chỉ có lưu, ghi sổ, huỷ ghi sổ nên cho nó cạnh nhau". Nay ba việc đó
 *      đứng cạnh nhau ở chân form, ghi sổ vẽ bằng nut_ghi_so(). Đơn mua GIỮ
 *      ô chọn vì còn Chốt / Mở lại / Khai serial / Tạo phiếu nhập.
 *   2. Không còn nút Ghi sổ / Huỷ ghi sổ / Chốt / Mở lại / Xoá / Khai serial
 *      đứng rời ngoài ô chọn / menu.
 *   3. Hành vi giữ y hệt: đúng URL post / unpost / chot / mo-lai / delete /
 *      serial, đúng câu hỏi confirm cũ, vẫn kiểm quyền bằng route().
 *   4. Mục không làm được vì trạng thái thì KHOÁ kèm lý do (Xoá phiếu đã ghi
 *      sổ, Tạo phiếu nhập khi đơn chưa chốt...), không ẩn.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

/* Màn => [file view, câu hỏi khi chuyển sang "đã ghi sổ", câu hỏi khi về "Nháp"] */
$manKho = [
    'goods-receipts' => ['Ghi sổ phiếu này? (lưu trước nếu vừa sửa)',              'Huỷ ghi sổ sẽ hoàn lại tồn kho. Tiếp tục?'],
    'goods-issues'   => ['Ghi sổ phiếu này? (lưu trước nếu vừa sửa)',              'Huỷ ghi sổ sẽ hoàn lại tồn kho. Tiếp tục?'],
    'transfers'      => ['Ghi sổ phiếu này? (lưu trước nếu vừa sửa)',              'Huỷ ghi sổ sẽ hoàn tồn về kho nguồn. Tiếp tục?'],
    'stock-takes'    => ['Chốt kiểm kê? Sẽ điều chỉnh tồn kho theo số thực tế.',  'Huỷ chốt sẽ hoàn lại tồn kho. Tiếp tục?'],
];
$quyen = function($src, $hanhDong){
    return preg_match("~route\(\s*'admin/'\s*\.\s*\\\$routeBase\s*\.\s*'/" . preg_quote($hanhDong, '~') . "/'~", $src) === 1;
};

// ===========================================================================
section('Ma nguon: 4 man chung tu kho');

foreach ($manKho as $duong => $hoi){
    $f   = "app/views/admin/$duong/edit.php";
    $src = codeOnly($goc . $f);

    ok(strpos($src, '{!! menu_thao_tac(') !== false, "$f: co menu Thao tac (menu_thao_tac in bang {!! !!})");
    ok(strpos($src, '{!! nut_ghi_so(') !== false, "$f: Ghi so la NUT canh nut Luu (nut_ghi_so in bang {!! !!})");
    ok(strpos($src, '{!! o_chon_trang_thai(') === false, "$f: KHONG con o chon trang thai (anh doi y 16/12/2026)");
    ok(!preg_match('~<\?php\s+echo\s+(menu_thao_tac|o_chon_trang_thai|nut_ghi_so)~', $src), "$f: khong in helper bang <?php echo (SecurityTest)");

    /* Nút ghi sổ do nut_ghi_so() vẽ ra (thẻ <a> tới /post/ hoặc /unpost/), nên
       không còn cấm thẻ đó nữa — chỉ cấm view TỰ viết tay thẻ <a> ghi sổ. */
    ok(!preg_match('~<a\b[^>]*href="[^"]*/(post|unpost)/~', $src), "$f: khong tu viet tay the <a> ghi so (dung nut_ghi_so)");
    ok(!preg_match('~<a\b[^>]*/delete/~', $src), "$f: KHONG con nut Xoa roi ngoai menu");

    ok(strpos($src, "'/post/'") !== false && strpos($src, "'/unpost/'") !== false,
       "$f: o chon di dung hai duong /post/ va /unpost/ cu");
    ok(strpos($src, $hoi[0]) !== false, "$f: van hoi \"{$hoi[0]}\" truoc khi ghi so");
    ok(strpos($src, $hoi[1]) !== false, "$f: van hoi \"{$hoi[1]}\" truoc khi huy");
    ok(strpos($src, 'Xoá phiếu nháp này?') !== false, "$f: Xoa van hoi \"Xoa phieu nhap nay?\"");
    ok($quyen($src, 'edit'), "$f: doi trang thai van theo quyen route(.../edit/...)");
    ok($quyen($src, 'delete'), "$f: muc Xoa van theo quyen route(.../delete/...)");
    ok(preg_match("~'nguy'\s*=>\s*true~", $src) === 1, "$f: Xoa chu do (nguy) trong menu");
    ok(preg_match("~'chia'\s*=>\s*true~", $src) === 1, "$f: Xoa tach rieng sau vach ngan");
    ok(preg_match("~'khoa'\s*=>~", $src) === 1, "$f: muc lam khong duoc thi KHOA kem ly do (khong an)");
    ok(preg_match('~<button type="submit"[^>]*>.*?Lưu~s', $src) === 1, "$f: van giu nut Luu (submit) o chan form");
    ok(mb_strpos($src, 'Về danh sách') !== false, "$f: van giu nut Ve danh sach");
}

// ===========================================================================
section('Ma nguon: Don mua');

$f   = 'app/views/admin/purchase-orders/edit.php';
$src = codeOnly($goc . $f);
ok(strpos($src, '{!! menu_thao_tac(') !== false, "$f: co menu Thao tac");
ok(strpos($src, '{!! o_chon_trang_thai(') !== false, "$f: trang thai Nhap / Da chot la O CHON");
ok(!preg_match('~<a\b[^>]*/(chot|mo-lai)/~', $src), "$f: KHONG con nut Chot don / Mo lai roi");
ok(!preg_match('~<a\b[^>]*/serial/~', $src), "$f: KHONG con nut Khai serial roi (vao menu)");
ok(!preg_match('~<a\b[^>]*/delete/~', $src), "$f: KHONG co nut Xoa roi");
ok(strpos($src, "'/chot/'") !== false && strpos($src, "'/mo-lai/'") !== false, "$f: o chon di dung /chot/ va /mo-lai/ cu");
ok(strpos($src, 'Chốt rồi phải Mở lại mới sửa được.') !== false, "$f: Chot van hoi nhu nut cu");
foreach (['chot', 'mo-lai', 'serial', 'tao-phieu-nhap', 'delete'] as $hd){
    ok(preg_match("~route\(\s*'admin/'\s*\.\s*\\\$routeBase\s*\.\s*'/$hd/'~", $src) === 1, "$f: $hd van theo quyen route()");
}
ok(preg_match('~<form action="[^"]*tao-phieu-nhap/~', $src) === 1, "$f: GIU form Tao phieu nhap kho (co o chon kho rieng)");
ok(strpos($src, 'id="tao-phieu-nhap"') !== false, "$f: menu tro xuong form Tao phieu nhap kho (#tao-phieu-nhap)");
ok(mb_strpos($src, 'Serial đã nhập theo đơn này cũng mất.') !== false, "$f: Xoa don hoi y nhu man danh sach");
ok(preg_match('~<button type="submit"[^>]*>.*?Lưu~s', $src) === 1, "$f: van giu nut Luu");

// ===========================================================================
section('Chay that: mo tung man voi chung tu mau');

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
    $pdo->exec("DELETE FROM purchase_orders     WHERE po_no       LIKE 'ZZTC%'");
    $pdo->exec("DELETE FROM goods_receipts      WHERE receipt_no  LIKE 'ZZTC%'");
    $pdo->exec("DELETE FROM goods_issues        WHERE issue_no    LIKE 'ZZTC%'");
    $pdo->exec("DELETE FROM warehouse_transfers WHERE transfer_no LIKE 'ZZTC%'");
    $pdo->exec("DELETE FROM stock_takes         WHERE take_no     LIKE 'ZZTC%'");
};

/* Tài khoản Admin: có đủ quyền xem / sửa / xoá — thấy đủ mọi mục của menu.
   Phần "không có quyền xoá" chạy riêng bằng chugara.sg (nhóm Manager) ở cuối. */
$EMAIL = 'admin@gara-mau.test';
$G   = (int) $so('SELECT garage_id FROM users WHERE email = ?', [$EMAIL]);
$dsK = $pdo->prepare('SELECT id FROM warehouses WHERE garage_id = ? AND status = 1 ORDER BY is_default DESC, id ASC LIMIT 2');
$dsK->execute([$G]);
$dsK = $dsK->fetchAll(PDO::FETCH_COLUMN);
if ($G <= 0 || empty($dsK)){
    echo "\n[SKIP] Chua co $EMAIL / kho cua cong ty do (tao lai bang tools/tao-du-lieu-gara-mau.php).\n"; exit(summary());
}
$WH  = (int) $dsK[0];
$WH2 = (int) (isset($dsK[1]) ? $dsK[1] : $dsK[0]);

$base = web_goc();
$jar  = tempnam(sys_get_temp_dir(), 'zztc');
$http = function($url, $post = null, $j = null) use (&$jar){
    $j = $j !== null ? $j : $jar;
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $j, CURLOPT_COOKIEFILE => $j, CURLOPT_TIMEOUT => 60]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $b = curl_exec($ch);
    $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    /* {{ }} của view escape bằng htmlentities — giải mã rồi mới so chữ */
    return ['code' => $c, 'body' => html_entity_decode((string) $b, ENT_QUOTES, 'UTF-8')];
};
/* Mật khẩu tài khoản thử lấy từ hằng MK_MAU của tool sinh dữ liệu — không chép lại. */
preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
$dangNhap = function($email, $j) use ($http, $base, $mk){
    $r = $http("$base/dang-nhap", null, $j);
    if ($r['code'] === 0) return false;
    preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
    $http("$base/dang-nhap", ['_token' => $tk[1] ?? '', 'email' => $email, 'password' => $mk[1] ?? ''], $j);
    return true;
};
if (!$dangNhap($EMAIL, $jar)){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; @unlink($jar); exit(summary()); }
if ($http("$base/admin/goods-receipts")['code'] !== 200){
    echo "\n[SKIP] Khong dang nhap duoc $EMAIL.\n"; @unlink($jar); exit(summary());
}

/* Phần HTML của các menu thả xuống / của ô chọn trạng thái trên trang */
$menu = function($b){
    preg_match_all('~<div class="dropdown d-inline-block menu-ct">.*?</div></div>~s', $b, $m);
    return implode("\n", $m[0]);
};
$oChon = function($b){
    return preg_match('~<select[^>]*js-chon-trang-thai.*?</select>~s', $b, $m) ? $m[0] : '';
};
$dem = function($chuoi, $duong, $hd, $id){
    return preg_match_all('~/admin/' . preg_quote($duong, '~') . '/' . preg_quote($hd, '~') . '/' . (int) $id . '(?!\d)~', $chuoi);
};
/* Thẻ <a> của nút Ghi sổ / Huỷ ghi sổ do nut_ghi_so() vẽ ra */
$nutGhiSo = function($b, $duong, $hd, $id){
    $re = '~<a href="[^"]*/admin/' . preg_quote($duong, '~') . '/' . preg_quote($hd, '~') . '/' . (int) $id
        . '"[^>]*class="btn [^"]*"[^>]*>.*?</a>~s';
    return preg_match($re, $b, $m) ? $m[0] : null;
};
$luaChon = function($chon, $duong, $hd, $id){
    return preg_match('~<option value="[^"]*/admin/' . preg_quote($duong, '~') . '/' . preg_quote($hd, '~') . '/' . (int) $id . '"([^>]*)>~', $chon, $m)
        ? $m[1] : null;
};

$donSach();
$hom = date('Y-m-d');
$bay = date('Y-m-d H:i:s');
$tag = 'ZZTC-' . substr(md5(uniqid('', true)), 0, 5);

try {
    $id = [
        'goods-receipts' => $ins('goods_receipts', ['receipt_no' => "$tag-PN", 'receipt_type' => 'nhap_mua', 'warehouse_id' => $WH,
                                 'receipt_date' => $hom, 'status' => 0, 'garage_id' => $G, 'create_at' => $bay]),
        'goods-issues'   => $ins('goods_issues', ['issue_no' => "$tag-PX", 'issue_type' => 'xuat_khac', 'warehouse_id' => $WH,
                                 'issue_date' => $hom, 'status' => 0, 'garage_id' => $G, 'create_at' => $bay]),
        'transfers'      => $ins('warehouse_transfers', ['transfer_no' => "$tag-DC", 'from_warehouse_id' => $WH, 'to_warehouse_id' => $WH2,
                                 'transfer_date' => $hom, 'status' => 0, 'garage_id' => $G, 'create_at' => $bay]),
        'stock-takes'    => $ins('stock_takes', ['take_no' => "$tag-KK", 'warehouse_id' => $WH,
                                 'take_date' => $hom, 'status' => 0, 'garage_id' => $G, 'create_at' => $bay]),
    ];
    $bang = ['goods-receipts' => 'goods_receipts', 'goods-issues' => 'goods_issues',
             'transfers' => 'warehouse_transfers', 'stock-takes' => 'stock_takes'];

    foreach ($manKho as $duong => $hoi){
        $ma = $id[$duong];

        /* ---- Nháp ---- */
        $r = $http("$base/admin/$duong/edit/$ma");
        ok($r['code'] === 200, "$duong (nhap): mo duoc man sua", 'HTTP ' . $r['code']);
        $b = $r['body'];
        $mn = $menu($b);
        $oc = $oChon($b);
        ok(strpos($b, 'menu-ct') !== false && $mn !== '', "$duong (nhap): co menu-ct");
        ok($oc === '', "$duong (nhap): KHONG con o chon trang thai (anh doi y 16/12/2026)");

        /* Ghi sổ nay là NÚT đứng cạnh nút Lưu */
        $nut = $nutGhiSo($b, $duong, 'post', $ma);
        ok($nut !== null, "$duong (nhap): co NUT Ghi so -> /$duong/post/$ma");
        ok($nut !== null && strpos($nut, $hoi[0]) !== false, "$duong (nhap): nut Ghi so van hoi \"{$hoi[0]}\"");
        ok($dem($b, $duong, 'post', $ma) === 1, "$duong (nhap): duong ghi so chi xuat hien MOT lan");
        ok($nut !== null && strpos($nut, 'btn-success') !== false, "$duong (nhap): nut Ghi so noi bat (btn-success)");

        ok($dem($mn, $duong, 'delete', $ma) === 1, "$duong (nhap): menu Thao tac co muc Xoa -> /$duong/delete/$ma");
        ok($dem($b, $duong, 'delete', $ma) === 1, "$duong (nhap): duong Xoa CHI nam trong menu (khong con nut roi)");
        ok(preg_match('~<a class="dropdown-item text-danger" href="[^"]*/delete/' . $ma . '"[^>]*Xoá phiếu nháp này\?~u', $mn) === 1,
           "$duong (nhap): Xoa chu do + van hoi \"Xoa phieu nhap nay?\"");
        ok(preg_match('~<button type="submit"[^>]*>.*?Lưu~s', $b) === 1, "$duong (nhap): van co nut Luu");

        /* ---- Đã ghi sổ / đã chốt (chỉ bật cờ để xem màn, không đụng tồn) ---- */
        $pdo->prepare("UPDATE `{$bang[$duong]}` SET status = 1 WHERE id = ?")->execute([$ma]);
        $r = $http("$base/admin/$duong/edit/$ma");
        ok($r['code'] === 200, "$duong (da ghi so): mo duoc man", 'HTTP ' . $r['code']);
        $b = $r['body'];
        $mn = $menu($b);
        $oc = $oChon($b);
        $nut = $nutGhiSo($b, $duong, 'unpost', $ma);
        ok($nut !== null, "$duong (da ghi so): co NUT Huy ghi so -> /$duong/unpost/$ma");
        ok($nut !== null && strpos($nut, $hoi[1]) !== false, "$duong (da ghi so): nut Huy van hoi \"{$hoi[1]}\"");
        ok($dem($b, $duong, 'unpost', $ma) === 1, "$duong (da ghi so): duong huy chi xuat hien MOT lan");
        ok($dem($b, $duong, 'post', $ma) === 0, "$duong (da ghi so): khong con duong ghi so lan nua");
        ok($dem($b, $duong, 'delete', $ma) === 0, "$duong (da ghi so): khong con link Xoa");
        ok(strpos($mn, 'fa-lock') !== false && mb_strpos($mn, 'Xoá') !== false,
           "$duong (da ghi so): muc Xoa van hien nhung KHOA kem ly do");
    }

    // -----------------------------------------------------------------------
    /* ĐƠN MUA: Nháp -> Đã chốt -> Đã nhập kho */
    $dm = $ins('purchase_orders', ['po_no' => "$tag-DM", 'partner_name' => 'ZZTC NCC', 'order_date' => $hom,
                                   'status' => 0, 'garage_id' => $G, 'create_at' => $bay]);
    $pnDm = $id['goods-receipts'];
    $d = 'purchase-orders';

    $r = $http("$base/admin/$d/edit/$dm");
    ok($r['code'] === 200, 'Don mua (nhap): mo duoc man sua', 'HTTP ' . $r['code']);
    $b = $r['body']; $mn = $menu($b); $oc = $oChon($b);
    ok($mn !== '' && $oc !== '', 'Don mua (nhap): co o chon trang thai + menu-ct');
    $a = $luaChon($oc, $d, 'chot', $dm);
    ok($a !== null && strpos($a, 'Chốt rồi phải Mở lại mới sửa được.') !== false,
       'Don mua (nhap): chon "Da chot" -> /chot/ va van hoi nhu nut cu');
    ok($dem($b, $d, 'chot', $dm) === 1, 'Don mua (nhap): duong chot CHI nam trong o chon');
    ok($dem($mn, $d, 'serial', $dm) === 1 && $dem($b, $d, 'serial', $dm) === 1, 'Don mua (nhap): Khai serial nam trong menu, khong con nut roi');
    ok($dem($mn, $d, 'delete', $dm) === 1 && mb_strpos($mn, 'Serial đã nhập theo đơn này cũng mất.') !== false,
       'Don mua (nhap): menu co Xoa don mua (hoi nhu man danh sach)');
    ok(preg_match('~fa-lock[^<]*</i>Tạo phiếu nhập kho — [^<]+~u', $mn) === 1, 'Don mua (nhap): "Tao phieu nhap kho" KHOA kem ly do (chua chot)');
    ok(strpos($b, 'tao-phieu-nhap/' . $dm) === false, 'Don mua (nhap): chua co form tao phieu nhap');

    $pdo->prepare('UPDATE purchase_orders SET status = 1 WHERE id = ?')->execute([$dm]);
    $r = $http("$base/admin/$d/edit/$dm");
    $b = $r['body']; $mn = $menu($b); $oc = $oChon($b);
    ok($r['code'] === 200 && $luaChon($oc, $d, 'mo-lai', $dm) !== null, 'Don mua (da chot): o chon co "Nhap" -> /mo-lai/');
    ok($dem($b, $d, 'mo-lai', $dm) === 1, 'Don mua (da chot): duong mo lai CHI nam trong o chon');
    ok(strpos($mn, 'href="#tao-phieu-nhap"') !== false, 'Don mua (da chot): menu "Tao phieu nhap kho" tro xuong form');
    ok(strpos($b, 'id="tao-phieu-nhap"') !== false && strpos($b, "/admin/$d/tao-phieu-nhap/$dm") !== false,
       'Don mua (da chot): form Tao phieu nhap kho (chon kho) van con');
    ok($dem($mn, $d, 'delete', $dm) === 1, 'Don mua (da chot): van xoa duoc (chua nhap kho)');

    $pdo->prepare('UPDATE purchase_orders SET goods_receipt_id = ? WHERE id = ?')->execute([$pnDm, $dm]);
    $r = $http("$base/admin/$d/edit/$dm");
    $b = $r['body']; $mn = $menu($b); $oc = $oChon($b);
    $a = $luaChon($oc, $d, 'mo-lai', $dm);
    ok($r['code'] === 200 && $a !== null && strpos($a, 'disabled') !== false, 'Don mua (da nhap kho): "Nhap" bi KHOA trong o chon');
    ok($dem($b, $d, 'delete', $dm) === 0 && preg_match('~fa-lock[^<]*</i>Xoá đơn mua — [^<]+~u', $mn) === 1,
       'Don mua (da nhap kho): Xoa KHOA kem ly do');
    ok($dem($mn, 'goods-receipts', 'edit', $pnDm) === 1, 'Don mua (da nhap kho): menu co "Mo phieu nhap" -> phieu da sinh');
    ok(strpos($b, "/admin/$d/tao-phieu-nhap/$dm") === false, 'Don mua (da nhap kho): khong con form tao phieu nhap');
    ok($dem($mn, $d, 'serial', $dm) === 1, 'Don mua (da nhap kho): Khai serial van mo (serial biet sau khi hang ve)');

    // -----------------------------------------------------------------------
    /* KHÔNG CÓ QUYỀN XOÁ -> BỎ HẲN MỤC (khác với khoá theo trạng thái). Nhóm
       Manager của công ty mẫu Sài Gòn: đọc quyền thật trong CSDL rồi mới khẳng định. */
    $EM2 = 'chugara.sg@gara-mau.test';
    $u2  = $pdo->prepare('SELECT garage_id, group_id FROM users WHERE email = ?');
    $u2->execute([$EM2]);
    $u2  = $u2->fetch(PDO::FETCH_ASSOC);
    $vaiTro = [];
    if (!empty($u2)){
        $st = $pdo->prepare("SELECT p.role FROM permissions p JOIN modules m ON m.id = p.module_id
                              WHERE p.group_id = ? AND m.link = 'goods-receipts'");
        $st->execute([(int) $u2['group_id']]);
        $vaiTro = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    $kho2 = !empty($u2) ? (int) $so('SELECT id FROM warehouses WHERE garage_id = ? AND status = 1 ORDER BY id LIMIT 1', [(int) $u2['garage_id']]) : 0;
    if (!empty($u2) && $kho2 > 0 && in_array('edit', $vaiTro, true) && !in_array('delete', $vaiTro, true)){
        $pn2 = $ins('goods_receipts', ['receipt_no' => "$tag-PN2", 'receipt_type' => 'nhap_mua', 'warehouse_id' => $kho2,
                                       'receipt_date' => $hom, 'status' => 0, 'garage_id' => (int) $u2['garage_id'], 'create_at' => $bay]);
        $jar2 = tempnam(sys_get_temp_dir(), 'zztc');
        $dangNhap($EM2, $jar2);
        $r = $http("$base/admin/goods-receipts/edit/$pn2", null, $jar2);
        ok($r['code'] === 200, 'Khong quyen xoa (Manager): van mo duoc man sua', 'HTTP ' . $r['code']);
        ok($dem($r['body'], 'goods-receipts', 'delete', $pn2) === 0, 'Khong quyen xoa: KHONG co muc Xoa (bo han, khong chi khoa)');
        ok($nutGhiSo($r['body'], 'goods-receipts', 'post', $pn2) !== null, 'Khong quyen xoa: van thay nut Ghi so (co quyen sua)');
        @unlink($jar2);
    } else {
        echo "  (bo qua phan khong-quyen-xoa: nhom cua $EM2 dang co quyen xoa phieu nhap hoac chua co du lieu)\n";
    }
} finally {
    $donSach();
    @unlink($jar);
}

exit(summary());
