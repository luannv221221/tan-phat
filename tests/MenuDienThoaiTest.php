<?php
/**
 * Test MENU TRANG KHÁCH TRÊN ĐIỆN THOẠI (ngăn kéo trượt ra từ nút ☰).
 *
 * Chạy:  C:\xampp\php\php.exe tests\MenuDienThoaiTest.php
 *
 * Khách mở web công ty DMSG trên điện thoại (10/12/2026): "cái web khi click
 * vào menu lỗi tùm lum, cái logo to ra, menu thì nó thò thụt". Tái hiện ở
 * local (375x812, logo vuông 600x600, menu có mục con), đo được:
 *
 *   1. LOGO TO RA — logo trong đầu ngăn kéo không có giới hạn chiều cao. Luật
 *      `.header__logo img{max-height:46px}` chỉ bắt logo ở hàng trên, còn bản
 *      sao trong ngăn kéo chỉ có `img{max-width:100%}` của theme: logo vuông
 *      giãn hết bề ngang -> 343x343px, chiếm nửa màn hình.
 *   2. NÚT ✕ LỌT XUỐNG MENU — nút đóng `float:right` nằm sau ảnh rộng 100%
 *      nên rớt xuống dòng dưới, khối cha không dọn float nên nó trôi ra ngoài,
 *      ngồi cạnh mục menu đầu tiên và bóp cả danh sách hẹp lại (338/375px):
 *      đường kẻ các mục cụt ngang, chữ dài chạm vào mũi tên.
 *   3. MENU THÒ THỤT — kiểu menu xổ của máy tính (bóng đổ, bo góc, padding
 *      6px 0, min-width 250px) lọt vào ngăn kéo: menu con thành một tấm thẻ
 *      nổi, mục con còn LÙI RA ngoài so với mục cha (18px < 20px). Gạch cam
 *      rê chuột (::after) chạy dưới các mục khi danh sách xê dịch dưới ngón tay.
 *   4. BẤM LỖI — `li:hover > ul{display:block}` vẫn chạy trên điện thoại (chạm
 *      = hover), Safari iOS thấy hover làm hiện nội dung thì nuốt cú chạm đầu
 *      (phải chạm hai lần mới vào trang); mũi tên mở menu con chỉ là thẻ <i>
 *      27x18px; menu.js chụp `window.innerWidth` MỘT LẦN lúc tải (xoay máy là
 *      hỏng), menu con giới hạn max-height:100vh (danh sách dài bị cắt), và in
 *      console.log("Cấp 1") mỗi lần chạm.
 *   5. ĐÈ NÚT NỔI — ngăn kéo z-index 100, còn nút Zalo / gọi (1040), khung chat
 *      (9999), nút lên đầu trang (1000) nổi đè lên menu đang mở. Trên màn hẹp
 *      thanh "Chat với chúng tôi" (rộng 350px) còn che mất nút gọi.
 *
 * Test grep CSS / JS / view, rồi gọi HTTP thật vào trang một công ty có menu
 * con để kiểm phần đánh dấu in ra.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";

$goc = __DIR__ . '/../';

/**
 * Tách CSS thành danh sách luật [media, sel, than] (một selector mỗi dòng).
 * Bỏ comment trước — comment trong theme.css có trích lại luật cũ để giải thích.
 */
function luatCss($css){
    $css = preg_replace('#/\*.*?\*/#s', '', $css);
    $ra = []; $buf = ''; $ngan = [];
    $n = strlen($css);
    for ($i = 0; $i < $n; $i++){
        $c = $css[$i];
        if ($c === '{'){ $ngan[] = trim($buf); $buf = ''; continue; }
        if ($c === '}'){
            $sel = array_pop($ngan);
            if ($sel === null || strpos($sel, '@') === 0){ $buf = ''; continue; }
            $media = '';
            foreach ($ngan as $s) if (strpos($s, '@media') === 0) $media = str_replace(' ', '', $s);
            foreach (explode(',', $sel) as $mot){
                $mot = preg_replace('/\s*>\s*/', ' > ', preg_replace('/\s+/', ' ', trim($mot)));
                $ra[] = ['media' => $media, 'sel' => $mot, 'than' => trim($buf)];
            }
            $buf = '';
            continue;
        }
        $buf .= $c;
    }
    return $ra;
}

/** Giá trị CUỐI CÙNG của một thuộc tính trong các luật khớp selector + điều kiện media */
function giaTri($luat, $sel, $prop, $media){
    $sel = preg_replace('/\s*>\s*/', ' > ', $sel);
    $kq = null;
    foreach ($luat as $l){
        if ($l['sel'] !== $sel || !$media($l['media'])) continue;
        if (preg_match_all('/(?:^|;)\s*' . preg_quote($prop, '/') . '\s*:\s*([^;]+)/', $l['than'], $m)){
            $kq = trim(str_replace('!important', '', end($m[1])));
        }
    }
    return $kq;
}

$diDong   = function($m){ return strpos($m, 'max-width:767') !== false && strpos($m, 'min-width') === false; };
$manHep   = function($m){ return strpos($m, 'max-width:575') !== false; };
$moiKho   = function($m){ return $m === ''; };
$soPx     = function($v){ return ($v !== null && preg_match('/^(-?\d+(?:\.\d+)?)px$/', trim($v), $m)) ? (float) $m[1] : null; };

$style = file_get_contents($goc . 'public/assets/storefront/css/style.css');
$theme = file_get_contents($goc . 'public/assets/storefront/css/theme.css');
$luatTheme = luatCss($theme);
$luatStyle = luatCss($style);
$NK = '.header .header__primary-menu';

// ---------------------------------------------------------------------------
section('1. Logo trong ngan keo giu co nho, khong gian het be ngang');

$cao = $soPx(giaTri($luatTheme, "$NK .menu-ngan-keo__logo img", 'max-height', $diDong));
ok($cao !== null && $cao <= 48,
   'Logo trong ngan keo co max-height <= 48px',
   'Dang la: ' . var_export($cao, true) . ' — thieu thi logo vuong gian thanh 343x343px, chiem nua man hinh');
ok(giaTri($luatTheme, "$NK .menu-ngan-keo__logo img", 'width', $diDong) === 'auto',
   'Logo trong ngan keo width:auto (giu ti le, khong keo dan)');

// ---------------------------------------------------------------------------
section('2. Dau ngan keo: logo + nut dong tren MOT hang, khong float');

ok(giaTri($luatTheme, "$NK .menu-ngan-keo__dau", 'display', $diDong) === 'flex',
   'Dau ngan keo la flex (logo trai, nut dong phai)');
ok(giaTri($luatTheme, "$NK .close", 'float', $diDong) === 'none',
   'Nut dong KHONG con float',
   'float:right sau anh rong 100% roi xuong dong, troi ra ngoai va ngoi canh muc menu dau');
$rongDong = $soPx(giaTri($luatTheme, "$NK .close", 'width', $diDong));
ok($rongDong !== null && $rongDong >= 40, 'Nut dong du lon de cham (>= 40px)');

// ---------------------------------------------------------------------------
section('3. Danh sach thang hang, menu con thut VAO trong');

ok(giaTri($luatTheme, "$NK .menu", 'height', $diDong) === 'auto',
   'Danh sach khong con height:100vh (cong voi dau ngan keo la tran man hinh)');

ok(giaTri($luatTheme, "$NK .menu li ul", 'box-shadow', $diDong) === 'none',
   'Menu con trong ngan keo KHONG bong do (khong thanh tam the noi)');
ok(giaTri($luatTheme, "$NK .menu li ul", 'position', $diDong) === 'static',
   'Menu con nam trong dong chay, khong absolute');
ok(giaTri($luatTheme, "$NK .menu li ul", 'max-height', $diDong) === 'none',
   'Menu con khong bi cat boi max-height');
ok(giaTri($luatTheme, "$NK .menu li ul", 'min-width', $diDong) === '0',
   'Bo min-width 250px cua menu xo may tinh');

$capMot = giaTri($luatTheme, "$NK .menu > li > a", 'padding-left', $diDong);
$capHai = giaTri($luatTheme, "$NK .menu li ul li a", 'padding-left', $diDong);
ok($soPx($capMot) !== null && $soPx($capHai) !== null && $soPx($capHai) > $soPx($capMot),
   'Muc con thut vao trong so voi muc cha',
   "cap 1 = $capMot, cap 2 = $capHai — ban cu muc con 18px lui ra ngoai muc cha 20px");
$capBa = giaTri($luatTheme, "$NK .menu li ul li ul li a", 'padding-left', $diDong);
ok($soPx($capBa) !== null && $soPx($capBa) > $soPx($capHai),
   'Cap 3 thut sau hon cap 2 (menu nhieu cap)');

$chuaNut = $soPx(giaTri($luatTheme, "$NK .menu li.has-children > a", 'padding-right', $diDong));
$rongNut = $soPx(giaTri($luatTheme, "$NK .menu .menu__mo", 'width', $diDong));
ok($chuaNut !== null && $rongNut !== null && $chuaNut >= $rongNut,
   'Muc co menu con chua cho cho nut mo: chu dai xuong dong, khong chui duoi mui ten',
   "padding-right = $chuaNut, nut = $rongNut");
ok($rongNut !== null && $rongNut >= 44,
   'Nut mo menu con du lon de cham (>= 44px)', 'Ban cu la the <i> 27x18px');

ok(giaTri($luatTheme, "$NK .menu > li > a::after", 'display', $diDong) === 'none',
   'Tat gach cam re chuot trong ngan keo');

// ---------------------------------------------------------------------------
section('4. Cham la mo dung: hover khong mo menu con, chi lop .mo mo');

ok(giaTri($luatTheme, "$NK .menu li:hover > ul", 'display', $diDong) === 'none',
   'Tren dien thoai :hover KHONG mo menu con',
   'Hover lam hien noi dung thi Safari iOS nuot cu cham dau — phai cham 2 lan moi vao trang');
ok(giaTri($luatTheme, "$NK .menu li.mo > ul", 'display', $diDong) === 'block',
   'Lop .mo (do nut mo menu con gan) moi mo menu con');
// .mo phai dung SAU luat hover trong khoi dien thoai (cung do uu tien, sau thang)
$viTriHover = $viTriMo = null;
foreach ($luatTheme as $i => $l){
    if (!$diDong($l['media'])) continue;
    if ($l['sel'] === "$NK .menu li:hover > ul") $viTriHover = $i;
    if ($l['sel'] === "$NK .menu li.mo > ul")    $viTriMo = $i;
}
ok($viTriHover !== null && $viTriMo !== null && $viTriMo > $viTriHover,
   'Luat .mo dung sau luat hover trong khoi dien thoai (cung do uu tien)');

// ---------------------------------------------------------------------------
section('5. Ngan keo nam TREN nut Zalo / goi / chat / len dau trang');

$zMax = 0; $zTu = [];
foreach ([['.chatbox', $luatStyle], ['#button', $luatStyle], ['.ho-tro-noi', $luatTheme]] as $x){
    $z = (int) giaTri($x[1], $x[0], 'z-index', $moiKho);
    $zTu[] = $x[0] . '=' . $z;
    $zMax = max($zMax, $z);
}
$zNgan = (int) giaTri($luatTheme, $NK, 'z-index', $diDong);
ok($zMax > 0 && $zNgan > $zMax,
   'z-index ngan keo cao hon moi nut noi',
   "ngan keo = $zNgan; " . implode(', ', $zTu));

ok(giaTri($luatTheme, $NK, 'visibility', $diDong) === 'hidden'
   && giaTri($luatTheme, "$NK.open", 'visibility', $diDong) === 'visible',
   'Ngan keo dong thi an han (khong tab vao link nam ngoai man hinh)');
ok(giaTri($luatTheme, $NK, 'overscroll-behavior', $diDong) === 'contain',
   'Cuon trong ngan keo khong keo trang nen cuon theo');
ok(preg_match('/html\.menu-dang-mo\s*,\s*html\.menu-dang-mo body\s*\{[^}]*overflow:\s*hidden/s', $theme) === 1,
   'Mo ngan keo thi khoa cuon trang nen');

$day = $soPx(giaTri($luatTheme, '.ho-tro-noi', 'bottom', $manHep));
ok($day !== null && $day >= 56,
   'Man hep: nut Zalo / goi nhich len tren thanh "Chat voi chung toi"',
   'bottom = ' . var_export($day, true) . ' — thanh chat rong 350px, cao ~50px che mat nut goi');

// ---------------------------------------------------------------------------
section('6. menu.js: khong chup be ngang mot lan, co aria, khong console.log');

function jsKhongComment2($path){
    $src = file_get_contents($path);
    $src = preg_replace('#/\*.*?\*/#s', '', $src);
    $giu = [];
    foreach (preg_split('/\R/', $src) as $d){ if (strpos(ltrim($d), '//') === 0) continue; $giu[] = $d; }
    return implode("\n", $giu);
}
$js = jsKhongComment2($goc . 'public/assets/storefront/js/menu.js');

ok(preg_match('/=\s*window\.innerWidth\s*;/', $js) === 0 && strpos($js, '<= 767') === false,
   'Khong chup window.innerWidth mot lan luc tai trang',
   'Tai trang o kho ngang roi xoay doc (hoac nguoc lai) la nut mo menu con chet');
ok(strpos($js, 'console.log') === false, 'Khong con console.log moi lan cham');
ok(strpos($js, '.menu__mo') !== false, 'Bat su kien tren nut .menu__mo (do PHP in ra)');
ok(strpos($js, 'createElement') === false,
   'Khong tu dung mui ten bang JS nua (PHP in san nut that)');
ok(substr_count($js, 'aria-expanded') >= 1, 'Cap nhat aria-expanded');
ok(strpos($js, 'menu-dang-mo') !== false, 'Gan / go lop khoa cuon menu-dang-mo');
ok(strpos($js, 'Escape') !== false, 'Phim Esc dong ngan keo');
ok(strpos($js, 'maxHeight') === false, 'Khong gioi han menu con bang max-height 100vh nua');

// ---------------------------------------------------------------------------
section('7. View in nut that cho muc co menu con + dau ngan keo moi');

$mst = file_get_contents($goc . 'app/views/layouts/storefront/master.php');
ok(strpos($mst, 'class="menu-ngan-keo__dau') !== false, 'Dau ngan keo co lop menu-ngan-keo__dau');
ok(strpos($mst, 'class="menu-ngan-keo__logo"') !== false, 'Logo trong ngan keo co lop rieng');
ok(strpos($mst, 'd-md-none py-2 px-3 text-center') === false, 'Bo khoi dau ngan keo cu (text-center + float)');
ok(preg_match('/class="close"[^>]*aria-label="Đóng menu"/u', $mst) === 1, 'Nut dong co aria-label');
ok(preg_match('/class="menu-toggle"[^>]*aria-expanded="false"/', $mst) === 1, 'Nut ☰ co aria-expanded');

// ---------------------------------------------------------------------------
section('8. Chay that: trang cong ty co menu con in dung danh dau');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
if (!function_exists('curl_init')){ echo "\n[SKIP] PHP khong co curl.\n"; exit(summary()); }

$donSach = function() use ($pdo){ $pdo->exec("DELETE FROM menus WHERE label LIKE 'ZZMN %'"); };
$donSach();

$gPhu = (int) $pdo->query("SELECT id FROM garages WHERE is_master = 0 AND status = 1 ORDER BY id LIMIT 1")->fetchColumn();
$host = $pdo->query("SELECT host FROM garage_domains WHERE garage_id = $gPhu AND status = 1 ORDER BY is_primary DESC, id LIMIT 1")->fetchColumn();
if (!$gPhu || !$host){ echo "\n[SKIP] Khong co cong ty phu nao co ten mien.\n"; exit(summary()); }

$them = $pdo->prepare("INSERT INTO menus (parent_id, label, link_type, url, target, sort_order, status, create_at, garage_id)
                       VALUES (?, ?, 'url', ?, '_self', ?, 1, NOW(), ?)");
$them->execute([null, 'ZZMN Cha co con', 'san-pham', 991, $gPhu]); $idCha = (int) $pdo->lastInsertId();
$them->execute([$idCha, 'ZZMN Con thu nhat', 'san-pham', 0, $gPhu]);
$them->execute([null, 'ZZMN Khong co con', 'lien-he', 992, $gPhu]);

$ch = curl_init(web_goc() . '/');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_HTTPHEADER => ['Host: ' . $host]]);
$body = (string) curl_exec($ch);
$code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
$donSach();

if ($code === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; exit(summary()); }
ok($code === 200, "Trang chu cong ty $host mo duoc", "HTTP $code");

ok(preg_match('~<li class="has-children"><a href="[^"]*"[^>]*>ZZMN Cha co con</a><button type="button" class="menu__mo" aria-expanded="false" aria-label="[^"]*ZZMN Cha co con"><i class="fa fa-angle-down" aria-hidden="true"></i></button><ul>~u', $body) === 1,
   'Muc co con: <li class="has-children"> + nut .menu__mo that (aria-expanded) dung truoc <ul>');
ok(preg_match('~<li><a href="[^"]*"[^>]*>ZZMN Khong co con</a></li>~u', $body) === 1,
   'Muc khong co con: khong co nut mo');
ok(preg_match('~<div class="menu-ngan-keo__dau[^"]*">\s*<a class="menu-ngan-keo__logo"[^>]*><img [^>]*alt="[^"]+"~u', $body) === 1,
   'Dau ngan keo: logo co alt (ten cong ty)');

exit(summary());
