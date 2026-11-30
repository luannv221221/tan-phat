<?php
/**
 * NHẬN DIỆN GARA TRÊN MENU + BẢNG DÒNG HÀNG TRÊN MÀN HẸP — 17/10/2026.
 *
 * Chạy:  C:\xampp\php\php.exe tests\NhanDienVaManHepTest.php
 *
 * Hai việc khách yêu cầu khi chạy thử, và ba chỗ hỏng âm thầm quanh chúng:
 *
 *   1. LOGO ĐẶT Ở CẤU HÌNH MÀ KHÔNG CHỖ NÀO ĐỌC. Gara đặt logo được ở HAI nơi:
 *      Tân Phát khai hộ lúc mở gara (Quản lý gara → sửa, ghi vào cột
 *      `garages`.`logo`), và chính gara tải lên sau đó (Cấu hình, ghi vào
 *      `garage_settings`). cau_hinh_in_an() trước đây chỉ đọc chỗ đầu — gara
 *      tải logo lên ở màn Cấu hình, nhìn thấy nó nằm ngay đó, mà phiếu in ra
 *      vẫn trắng trơn. Không có lỗi nào báo.
 *
 *   2. NHẬN DIỆN TÂN PHÁT RƠI SANG GIẤY TỜ GARA KHÁC. Bản trộn của
 *      GarageSettingsModel::map() lấy Cấu hình chung làm NỀN — tiện cho trang
 *      bán hàng, nhưng dùng cho giấy tờ thì gara chưa điền tên sẽ in ra tờ báo
 *      giá mang tên Tân Phát. Phải đọc rieng() chứ không phải map().
 *
 *   3. CỘT TÊN HÀNG HOÁ TEO TRÊN ĐIỆN THOẠI. Bảng chia theo phần trăm, 30% của
 *      360px chỉ còn ~108px. .table-responsive có cuộn ngang nhưng bảng vẫn vừa
 *      khít 100% bề ngang thì KHÔNG CÓ GÌ ĐỂ CUỘN TỚI — phải cho bảng một bề
 *      rộng tối thiểu lớn hơn màn hình thì cuộn mới thành thật.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/helpers/functions.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

// ---------------------------------------------------------------------------
section('Menu trai — o nhan dien lay logo cua gara');

$sb = file_get_contents($goc . 'app/views/layouts/admin/sidebar.php');

ok(strpos($sb, "icon('house')") === false,
   'O nhan dien KHONG con cai nha dung chung',
   'Moi gara mot trang quan tri rieng — chu gara mo ra thay hinh khong phai cua minh');
ok(strpos($sb, 'cau_hinh_in_an()') !== false,
   'Lay logo qua cau_hinh_in_an()',
   'Dung chung mot nguon voi bieu mau in — logo tren menu va tren to bao gia phai la mot');
ok(strpos($sb, 'media_url(') !== false,
   'Dung media_url() cho duong dan anh');
/* KHONG dung logo_in_an(): ham do tra ve base64 de nhung vao file Word. Menu
   trai co o MOI trang quan tri — nhung ca tep anh vao tung trang la phinh
   moi trang len bang kich thuoc cai logo. */
ok(strpos($sb, 'logo_in_an(') === false,
   'KHONG nhung base64 vao menu',
   'logo_in_an() la cho file Word; menu co o moi trang, nhung anh vao la phinh moi trang');

/* CHUA KHAI LOGO THI KHONG VE O NAO — chot 26/10/2026, theo yeu cau.
   Ban truoc do o nay hien CHU CAI DAU cua ten don vi; khach xem roi bao "bo
   cai chu di, thay bang logo va ten cty trong cau hinh". Chu cai la hinh thay
   the, ma cho nay phai la nhan dien that. */
ok(strpos($sb, 'adm-brand__tile--chu') === false,
   'KHONG con o chu cai dau',
   'Khach da bao bo: chu cai la hinh thay the, khong mang thong tin gi');
ok(preg_match('~if\s*\(\s*\$__logo\s*!==\s*\x27\x27\s*\)~', $sb) === 1,
   'Chi ve o anh KHI CO logo');

/* TEN LAY TU CAU HINH, khong phai cot `name` cua bang `garages`: cot do la ten
   gara do Tan Phat dat luc mo ("Gara mau Sai Gon"), con o Ten o man Cau hinh
   la ten doanh nghiep do chinh ho khai. Chua khai thi van roi ve ten gara. */
/* Chuoi roi lui cua ten tren menu, tu 29/10/2026:
     ten viet tat -> ten cong ty (Cau hinh) -> ten gara (bang `garages`)
   Khong khoa thu tu o day (viec do o muc "Ten viet tat" ben duoi), chi khoa
   rang ten cong ty khai o Cau hinh CO trong chuoi — bo no di la gara khai ten
   doanh nghiep xong van thay ten gara Tan Phat dat cho minh. */
if (preg_match('~\$__ten\s*=(.*?);~s', $sb, $mTen)){
    ok(strpos($mTen[1], "\$__cf['site_name']") !== false,
       'Ten tren menu co lay ten cong ty khai o Cau hinh');
    ok(strpos($mTen[1], "\$garaHienTai['name']") !== false,
       'Chua khai gi thi van roi ve ten gara, khong de trong');
} else {
    ok(false, 'Doc duoc chuoi roi lui cua $__ten');
}
ok(preg_match('~adm-brand__name[^>]*>\s*<\?php echo e\(\$__ten\)~', $sb) === 1,
   'Dong ten in bien da gop nguon, khong doc thang bang `garages`');

$css = file_get_contents($goc . 'public/assets/css/admin-theme.css');
ok(strpos($css, '.adm-brand__tile--logo') !== false, 'CSS co lop .adm-brand__tile--logo');
ok(strpos($css, '.adm-brand__tile--chu') === false,
   'CSS khong con lop chu cai dau',
   'Bo o chu cai thi don luon luat cua no, de lai la rac');

/* TEN CONG TY CO THE DAI ("Cong ty TNHH Phu tung O to Tan Phat" 35 ky tu).
   Khong kep lai thi ten bon dong day ca menu tut xuong. */
ok(preg_match('~\.adm-brand__name\s*\{[^}]*line-clamp:\s*2~s', $css) === 1,
   'Ten cong ty bi kep lai 2 dong');
/* Chua co logo + thu gon = ca khoi khong con gi de hien -> phai bo khoang dem,
   khong thi dau menu chua mot mang trang vo co. */
ok(strpos($css, '.adm-brand--khong-logo') !== false,
   'Co luat rieng cho truong hop chua khai logo luc thu gon');
ok(preg_match('~\.adm-brand__tile--logo img\b[^}]*object-fit:\s*contain~s', $css) === 1,
   'Logo dung object-fit: contain',
   'cover cat mat mep logo — logo bi xen mot ben nhin nhu anh hong');
/* icon() khong co duong lui, con :has() thi khong phai trinh duyet nao cung co.
   Lop dat tu PHP nen chac chan hon. */
ok(strpos($css, ':has(img)') === false,
   'Khong dua vao :has() de biet co logo hay khong',
   'Lop dat tu PHP chac chan hon mot bo chon CSS moi');

// ---------------------------------------------------------------------------
section('Ten viet tat (yeu cau 29/10/2026)');

$stt = file_get_contents($goc . 'app/controllers/admin/Settings.php');
/* Ten viet tat: 12/11/2026 sang Cau hinh website cung ten website + logo; khach
   ghi 25/11/2026 "chuyen tu website ve cau hinh" — ve lai Cau hinh (chung / gara). */
$frm = file_get_contents($goc . 'app/views/admin/settings/form.php');

ok(strpos($frm, 'name="site_short_name"') !== false, 'Man Cau hinh (chung / gara) co o Ten viet tat');
ok(strpos(file_get_contents($goc . 'app/views/admin/cau-hinh-website/form.php'), 'name="site_short_name"') === false,
   'Man Cau hinh website KHONG con o Ten viet tat (mot o, mot cho)');
ok(preg_match('~\$keys\s*=\s*\[[^\]]*\x27site_short_name\x27~s', $stt) === 1,
   'site_short_name nam trong danh sach khoa duoc sua',
   'Khong co trong whitelist thi go vao roi bam Luu cung khong luu');
ok(preg_match('~\$khoa\s*=\s*\[[^\]]*\x27site_short_name\x27~s', $fn ?? file_get_contents($goc . 'app/helpers/functions.php')) === 1,
   'cau_hinh_in_an() doc ca site_short_name (de gara tu khai duoc)');

/* MENU uu tien ten viet tat, GIAY TO thi KHONG. */
ok(preg_match('~\$__ten\s*=\s*!empty\(\$__cf\[\x27site_short_name\x27\]\)~', $sb) === 1,
   'Menu trai uu tien ten viet tat');
$inct = file_get_contents($goc . 'app/views/admin/print/chung-tu.php');
ok(strpos($inct, 'site_short_name') === false,
   'Bieu mau in KHONG dung ten viet tat',
   'To bao gia / hoa don phai mang TEN DAY DU cua doanh nghiep');

// ---------------------------------------------------------------------------
section('Luu Cau hinh KHONG duoc chep nhan dien Tan Phat xuong gara');

/* ===================================================================
 *  LOI MUC TIEN BAC, gap that 29/10/2026.
 * ===================================================================
 * Form Cau hinh CO Y dien san gia tri da tron (rieng de len chung) de gara
 * nhin la biet minh dang thua huong gi. Nhung luc Luu thi MOI o deu duoc gui
 * len, ke ca o gara chua he dung toi. Ghi tat la chep nguyen nhan dien cua
 * Tan Phat thanh gia tri RIENG cua gara: so tai khoan, chu tai khoan, MST.
 *
 * Truoc 26/10 may dong do nam im vi bieu mau in khong doc `garage_settings`.
 * Tu khi cau_hinh_in_an() doc no: GARA NAO BAM LUU MOT LAN LA HOA DON CUA HO
 * BAT DAU IN SO TAI KHOAN CUA TAN PHAT. Khach chuyen tien theo to do la
 * chuyen nham nguoi. */
ok(strpos($stt, 'chiKhacMacDinh') !== false,
   'Settings co loc chiKhacMacDinh() truoc khi luu cho gara');
/* Bo loc phai nam o nhanh ELSE (gara), KHONG phai nhanh gara tong: gara tong
   ghi thang vao Cau hinh chung nen khong co "mac dinh" nao de so. */
if (preg_match('~if \(la_gara_tong\(\)\)\{(.*?)\} else \{(.*?)\n        \}~s', $stt, $mG)){
    ok(strpos($mG[2], 'chiKhacMacDinh') !== false,
       'Nhanh GARA di qua bo loc',
       'Nhanh gara dang la: ' . trim(preg_replace('~\s+~', ' ', $mG[2])));
    ok(strpos($mG[1], 'chiKhacMacDinh') === false,
       'Nhanh GARA TONG khong loc (ghi thang vao Cau hinh chung)');
} else {
    ok(false, 'Doc duoc hai nhanh gara tong / gara o Settings::save()');
}
ok(strpos($stt, '->xoaKhoa(') !== false,
   'Go mot o ve bang mac dinh thi XOA dong rieng',
   'Khong xoa thi gia tri chep nham tu lan Luu truoc nam do mai');
ok(strpos(file_get_contents($goc . 'app/models/GarageSettingsModel.php'), 'function xoaKhoa(') !== false,
   'GarageSettingsModel co xoaKhoa()');

/* Ban sua chi chan o nhiem MOI. Phai co migration don phan da chep truoc do,
   khong thi gara nao lo bam Luu roi van in nham so tai khoan mai. */
ok(count(glob($goc . 'database/migrations/*_don_cau_hinh_gara_chep_nham.php')) === 1,
   'Co migration don cau hinh gara da bi chep nham');

// ---------------------------------------------------------------------------
section('cau_hinh_in_an() — o gara tu khai de len bang `garages` (chot 1 + 2)');

$fn = file_get_contents($goc . 'app/helpers/functions.php');
if (preg_match('~function cau_hinh_in_an\(.*?\n\}~su', $fn, $m)){
    $than = $m[0];
    ok(strpos($than, '->rieng()') !== false,
       'Doc them cau hinh RIENG cua gara',
       'Khong doc thi gara tai logo len o man Cau hinh xong phieu in ra van trang');
    /* CHOT 2 — map() keo Cau hinh chung cua Tan Phat xuong lam nen. */
    ok(!preg_match('~GarageSettingsModel.\)\s*->\s*map\(\)~', $than),
       'KHONG dung map() (keo nhan dien Tan Phat xuong lam nen)',
       'Gara chua dien ten thi to bao gia cua ho mang ten Tan Phat');
    /* CHOT: ham nay nhan $garaId — in lai phieu cu cua gara khac. rieng() loc
       theo gara DANG LAM VIEC nen phai muon danh nghia gara cua phieu. */
    ok(strpos($than, 'trongGara(') !== false,
       'Muon danh nghia gara CUA PHIEU truoc khi doc cau hinh rieng',
       'Goi thang la dan nhan dien cua gara dang mo man hinh len phieu nguoi khac');
} else {
    ok(false, 'Doc duoc than ham cau_hinh_in_an()');
}

ok(method_exists('GarageSettingsModel', 'rieng')
   || strpos(file_get_contents($goc . 'app/models/GarageSettingsModel.php'), 'function rieng(') !== false,
   'GarageSettingsModel co rieng()');

// ---------------------------------------------------------------------------
section('Chay that — logo gara di duoc tu Cau hinh ra phieu in');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}

const DAU = 'ZZND';
$donDep = function() use ($pdo){
    $pdo->exec("DELETE FROM `garage_settings` WHERE `svalue` LIKE '" . DAU . "%'");
    $pdo->exec("DELETE FROM `garages` WHERE `code` LIKE '" . DAU . "%'");
};
$donDep();

$pdo->exec("INSERT INTO `garages` (`code`,`name`,`address`,`phone`,`is_master`,`status`,`create_at`)
            VALUES ('" . DAU . "G','" . DAU . " Gara thu','So 1 Thu','0900000000',0,1,NOW())");
$gid = (int) $pdo->query("SELECT `id` FROM `garages` WHERE `code` = '" . DAU . "G'")->fetchColumn();
ok($gid > 0, "Tao duoc gara thu (#$gid)");

/* Gara CHUA khai gi o man Cau hinh: lay tu bang `garages`, va KHONG duoc
   thua huong ten / logo cua Tan Phat. */
$cf = cau_hinh_in_an($gid);
ok(isset($cf['site_name']) && $cf['site_name'] === DAU . ' Gara thu',
   'Chua khai Cau hinh: ten lay tu bang `garages`');
ok(empty($cf['logo']), 'Chua khai Cau hinh: khong co logo (khong muon logo Tan Phat)');
$chung = \App\core\Load::model('SettingsModel')->map();
ok(empty($chung['site_name']) || $cf['site_name'] !== $chung['site_name'],
   'Chua khai Cau hinh: KHONG thua huong ten cua Tan Phat (chot 2)',
   'Ten chung dang la: ' . (isset($chung['site_name']) ? $chung['site_name'] : '(trong)'));

/* Gara tu khai o man Cau hinh -> phai DE LEN bang `garages`. */
$now = date('Y-m-d H:i:s');
$st = $pdo->prepare("INSERT INTO `garage_settings` (`garage_id`,`skey`,`svalue`,`update_at`) VALUES (?,?,?,?)");
$st->execute([$gid, 'logo',      DAU . '/logo-gara.png', $now]);
$st->execute([$gid, 'site_name', DAU . ' Ten gara tu khai', $now]);
$st->execute([$gid, 'address',   DAU . ' Dia chi moi', $now]);

$cf2 = cau_hinh_in_an($gid);
ok(isset($cf2['logo']) && $cf2['logo'] === DAU . '/logo-gara.png',
   'Logo khai o man Cau hinh RA TOI phieu in (chot 1)',
   'Dang nhan duoc: ' . (isset($cf2['logo']) ? var_export($cf2['logo'], true) : '(khong co)'));
ok(isset($cf2['site_name']) && $cf2['site_name'] === DAU . ' Ten gara tu khai',
   'Ten gara tu khai de len cot trong bang `garages`');
ok(isset($cf2['address']) && $cf2['address'] === DAU . ' Dia chi moi',
   'Dia chi gara tu khai de len cot trong bang `garages`');

/* O DE TRONG KHONG DUOC DE: trong = "chua dat", khong phai "xoa". */
$st->execute([$gid, 'email', '', $now]);
$cf3 = cau_hinh_in_an($gid);
ok(isset($cf3['site_name']) && $cf3['site_name'] === DAU . ' Ten gara tu khai',
   'O de trong khong lam hong cac o khac');

$donDep();

// ---------------------------------------------------------------------------
section('`garage_settings` chi giu phan KHAC mac dinh chung');

/* BAT BIEN sau khi don (migration 000101) va sau khi sua Settings::save():
   khong con dong rieng nao TRUNG y nguyen Cau hinh chung.

   Dong trung nhu vay khong lam doi thu gara nhin thay (map() tron chung lam
   nen), nhung no la DAU VET cua viec chep nham — va no lam gara dong bang o
   mot ban chup: Tan Phat sua Cau hinh chung thi gara khong theo nua. */
/* TRU tai khoan ngan hang (16/11/2026): bon o nay KHONG thua huong (xem
   GarageSettingsModel::KHOA_NGAN_HANG), nen dong rieng trung mac dinh la gara
   khai that — gara va Tan Phat cung dung Vietcombank la chuyen thuong. So TK /
   chu TK trung Tan Phat thi van bi bat o chot ngay duoi. */
$trung = (array) $pdo->query(
    "SELECT gs.garage_id, gs.skey FROM `garage_settings` gs
       JOIN `site_settings` ss ON ss.`skey` = gs.`skey` AND ss.`svalue` = gs.`svalue`
      WHERE gs.`skey` NOT IN ('bank_bin', 'bank_name', 'bank_account', 'bank_holder')"
)->fetchAll(PDO::FETCH_ASSOC);
$mo = [];
foreach ($trung as $r) $mo[] = 'gara ' . $r['garage_id'] . '/' . $r['skey'];
ok(empty($trung),
   'Khong con dong cau hinh gara nao trung y nguyen Cau hinh chung',
   count($trung) . ' dong: ' . implode(', ', array_slice($mo, 0, 8))
   . ' — chay migration 000101');

/* CHOT NANG NHAT: khong gara nao dang mang so tai khoan / MST cua Tan Phat. */
$nhay = (array) $pdo->query(
    "SELECT gs.garage_id, gs.skey, gs.svalue FROM `garage_settings` gs
       JOIN `site_settings` ss ON ss.`skey` = gs.`skey` AND ss.`svalue` = gs.`svalue`
      WHERE gs.`skey` IN ('bank_account','bank_holder','tax_code','site_name','email')"
)->fetchAll(PDO::FETCH_ASSOC);
ok(empty($nhay),
   'Khong gara nao mang so tai khoan / MST / ten cua Tan Phat',
   'Hoa don cua ho dang in nhan dien Tan Phat — khach chuyen tien nham nguoi');

// ---------------------------------------------------------------------------
section('Bang dong hang tren man hep (chot 3)');

foreach (['add', 'edit'] as $man){
    $v = file_get_contents($goc . 'app/views/admin/quotations/' . $man . '.php');
    ok(strpos($v, 'bang-dong-hang') !== false,
       "quotations/$man.php: bang dong hang co lop rieng de chinh tren man hep");
    /* Bang phai nam trong .table-responsive thi min-width moi thanh cuon ngang,
       khong thi no day ca trang rong ra. */
    ok(preg_match('~table-responsive[^>]*>\s*<table class="[^"]*bang-dong-hang~s', $v) === 1,
       "quotations/$man.php: bang nam trong .table-responsive",
       'Khong co khung cuon thi min-width day ca trang rong ra, cuon ca trang');
}

ok(preg_match('~@media\s*\(max-width:\s*767\.98px\)~', $css) === 1,
   'CSS co khoi rieng cho man dien thoai');
if (preg_match('~@media\s*\(max-width:\s*767\.98px\)\s*\{(.*?)\n\}~s', $css, $mQ)){
    $khoi = $mQ[1];
    ok(preg_match('~\.bang-dong-hang\s*\{[^}]*min-width:\s*(\d+)px~', $khoi, $mW) === 1
       && (int) $mW[1] >= 600,
       'Bang co be rong toi thieu lon hon man dien thoai ('
       . (isset($mW[1]) ? $mW[1] . 'px' : 'khong dat') . ')',
       'Bang vua khit 100% thi .table-responsive khong co gi de cuon toi');
    ok(preg_match('~th:first-child[^}]*min-width:\s*(\d+)px~s', $khoi, $mN) === 1
       && (int) $mN[1] >= 200,
       'Cot ten hang hoa co be rong toi thieu ('
       . (isset($mN[1]) ? $mN[1] . 'px' : 'khong dat') . ')',
       'Day la cot khach hang xin noi ra — 30% cua 360px chi con ~108px');
    /* KHONG an cot DU LIEU nao: khach da thu cuon va thay on, chi xin cot ten
       to ra. (tfoot bi an la chuyen khac — doi cho, xem muc duoi.) */
    ok(!preg_match('~\.bang-dong-hang\s*>\s*(thead|tbody)[^}]*display:\s*none~s', $khoi),
       'KHONG an cot du lieu nao tren man hep',
       'Khach chot "no truot san roi, cho cai ten hang hoa to ra la ok"');
}

// ---------------------------------------------------------------------------
section('Khoi tong phai o NGOAI vung cuon tren man hep');

/* NOI RA CHO HONG: noi bang rong ra thi <tfoot> bi day theo. Nhan "Tong cong"
   gop 4 cot dau roi canh phai, tuc no nam o moc 515px, ma dien thoai chi nhin
   thay 333px — nguoi dung thay NAM DONG TRONG TRON duoi bang va phai keo sang
   phai moi doc duoc tong. Ma tong la con so ho can nhat.

   Nen man hep doi sang mot khoi xep doc nam ngoai khung cuon. */
foreach (['add', 'edit'] as $man){
    $v = file_get_contents($goc . 'app/views/admin/quotations/' . $man . '.php');
    ok(strpos($v, 'tong-man-hep') !== false,
       "quotations/$man.php: co khoi tong rieng cho man hep");
    /* Phai nam NGOAI .table-responsive, khong thi cuon theo bang y nhu cu. */
    if (preg_match('~<div class="card-body table-responsive p-0">.*?\n(\s*)</div>~su', $v, $mW)){
        ok(strpos($mW[0], 'tong-man-hep') === false,
           "quotations/$man.php: khoi tong nam NGOAI khung cuon",
           'Nam trong thi no cuon theo bang, dung lai cho hong cu');
    }
    /* DUNG CHUNG class voi tfoot — recompute() ghi bang querySelectorAll nen
       moi o cung ten deu duoc cap nhat. Dat ten khac la them mot nguon so. */
    foreach (['js-grand-total', 'js-sub-total', 'js-khach-tra'] as $c){
        ok(substr_count($v, $c) >= 2,
           "quotations/$man.php: `$c` co o CA HAI khoi tong",
           'Khoi moi phai dung lai class cu, khong thi phai viet them JS cap nhat');
    }
    /* Hai dong bao hiem cung phai co o khoi moi, va cung do JS bat tat. */
    ok(substr_count($v, 'js-dong-bh') >= 4,
       "quotations/$man.php: hai dong bao hiem co o ca hai khoi tong");
}

if (isset($khoi)){
    ok(preg_match('~\.bang-dong-hang\s*>\s*tfoot\s*\{[^}]*display:\s*none~s', $khoi) === 1,
       'Man hep: an <tfoot> di');
    ok(preg_match('~\.tong-man-hep\s*\{[^}]*display:\s*block~s', $khoi) === 1,
       'Man hep: hien khoi tong xep doc');
}
/* THU TU TRONG FILE: hai luat cung do cu the (0,1,0), luat dung SAU thang.
   De `.tong-man-hep { display:none }` mac dinh o sau @media thi no de chet
   `display:block` ben trong — khoi tong bien mat tren CA HAI co man hinh. */
$viTriMacDinh = strpos($css, '.tong-man-hep { display: none; }');
$viTriMedia   = strrpos($css, '@media (max-width: 767.98px)');
ok($viTriMacDinh !== false && $viTriMedia !== false && $viTriMacDinh < $viTriMedia,
   'Luat mac dinh (display:none) dung TRUOC @media',
   'Cung do cu the thi luat sau thang — de sau la khoi tong bien mat han');

// ---------------------------------------------------------------------------
section('O chon hang hoa khong bi khung cuon xen mat (bao 26/10/2026)');

/* CHO HONG: .table-responsive co overflow-x:auto. Theo chuan CSS, overflow-y
   "visible" dung canh mot overflow-x khac "visible" bi tinh thanh "auto" — tuc
   khung do CAT CA CHIEU DOC. Danh sach position:absolute ben trong bi xen mat
   phan thoi ra: do tren dien thoai duoc danh sach cao 233px / khung cuon cao
   108px, chi con nhin thay 10px. Bam vao o chon ra mot vet trang, tuong hong.

   Chua bang position:fixed — fixed tinh theo khung nhin, khong khung cha nao
   cat duoc. Doi lai phai TU DAT CHO (datCho() trong admin.js). */
$js = file_get_contents($goc . 'public/assets/js/admin.js');

ok(preg_match('~\.ss__list\s*\{[^}]*position:\s*fixed~s', $css) === 1,
   'Danh sach dung position: fixed',
   'absolute thi bi .table-responsive xen mat');
ok(!preg_match('~\.ss__list\s*\{[^}]*position:\s*absolute~s', $css),
   'KHONG con position: absolute');

/* CSS khong duoc ghi cung cho: fixed ma de top:100% / left:0 / right:0 thi
   danh sach nhay ve goc khung nhin, khong dinh gi toi o nhap. */
if (preg_match('~\.ss__list\s*\{(.*?)\n\}~s', $css, $mL)){
    foreach (['top: 100%', 'left: 0', 'right: 0', 'margin-top'] as $cam){
        ok(strpos($mL[1], $cam) === false,
           "CSS .ss__list KHONG ghi cung `$cam`",
           'fixed thi cho do datCho() dat; ghi cung o day la da nhau');
    }
}

ok(strpos($js, 'function datCho(') !== false, 'admin.js co datCho() de tu dat cho');

/* BA CHO PHAI GOI datCho(), thieu mot la danh sach dung mot noi o nhap mot neo:
     - luc mo
     - luc go (so dong doi -> chieu cao doi)
     - luc cuon / doi co man hinh */
ok(substr_count($js, 'datCho()') >= 4,
   'datCho() duoc goi du o moi cho (mo / go / cuon / doi co): '
   . substr_count($js, 'datCho()') . ' lan');

/* CAI BAY TINH VI NHAT: scroll cua PHAN TU khong noi bot len window. Dang ky
   khong co capture thi cuon NGANG trong chinh bang dong hang se khong bao gio
   toi tay handler — ma do dung la kieu cuon man hep sinh ra nhieu nhat. */
ok(preg_match('~addEventListener\(\s*.scroll.[\s\S]{0,200}?\}\s*,\s*true\s*\)~', $js) === 1,
   'Bo lang nghe cuon dang ky o che do CAPTURE (true)',
   'Khong capture thi cuon ngang trong .table-responsive khong toi duoc handler');
ok(preg_match('~addEventListener\(\s*.resize.~', $js) === 1,
   'Co dat lai cho khi doi co man hinh');

/* LAT LEN TREN khi duoi khong du cho — dong hang cuoi cua phieu dai nam sat
   day man hinh, mo xuong thi danh sach thoi khoi man. */
ok(preg_match('~list\.style\.bottom\s*=\s*\(~', $js) === 1,
   'Co nhanh lat danh sach len tren');

/* MOT bo lang nghe cho CA TRANG, khong phai moi o mot bo: phieu hai chuc dong
   la hai chuc o chon, gan listener cuon cho tung o thi moi lan cuon chay hai
   chuc ham ma muoi chin cai dang dong. */
/* Khong dem bo nghe cuon gan theo TUNG KHUNG BANG (`khung.addEventListener`):
   dong goi y vuot ngang va thanh truot o dau bang (30/11/2026) — chung chi chay
   khi nguoi dung vuot chinh bang do, khong phai bo cua ca trang chay moi lan cuon. */
ok(substr_count($js, "addEventListener('scroll'") - substr_count($js, "khung.addEventListener('scroll'") === 1,
   'Chi MOT bo lang nghe cuon cho ca trang',
   'Dang co ' . substr_count($js, "addEventListener('scroll'") . ' bo');

// ---------------------------------------------------------------------------
section('Anh phu tung trong o chon bao gia (yeu cau 26/10/2026)');

/* Man Lap hoa don von da co anh trong o chon, man Bao gia thi khong — cung mot
   o chon, cung mot danh muc, ma ben thay anh ben khong.

   Du lieu co san: theoNguon() da gan `image` cho tung dong (lay mot luot bang
   primaryImageMap() nen khong sinh N+1). Chi la hai view bao gia khong chuyen
   no xuong JS. */
foreach (['add', 'edit'] as $man){
    $v = file_get_contents($goc . 'app/views/admin/quotations/' . $man . '.php');
    ok(preg_match("~'img'\s*=>~", $v) === 1,
       "quotations/$man.php: o chon co truyen anh xuong JS");
    /* Rong thi de CHUOI RONG chu dung bo han khoa: admin.js xet
       option[data-img] de quyet dinh co chua cho anh hay khong, va mat hang
       chua co anh van can mot o trong de cac dong thang hang. */
    ok(preg_match("~'img'\s*=>\s*!empty\(\\\$p\['image'\]\)~", $v) === 1,
       "quotations/$man.php: mat hang chua co anh thi de chuoi rong");
}

/* Hai man bao gia va hai man hoa don phai dung CUNG mot duong dan anh. Lech
   nhau thi mot ben hien anh con mot ben ra o vo, va khong ai nhin ra vi sao. */
$duong = [];
foreach (['quotations/add', 'quotations/edit', 'sales-invoices/add', 'sales-invoices/edit'] as $m){
    $v = file_get_contents($goc . 'app/views/admin/' . $m . '.php');
    if (preg_match("~'img'\s*=>[^,]*?'(/public/[^']*)'~", $v, $mD)) $duong[$m] = $mD[1];
}
ok(count($duong) === 4 && count(array_unique($duong)) === 1,
   'Bon man dung cung mot duong dan anh phu tung',
   'Dang co: ' . json_encode($duong, JSON_UNESCAPED_SLASHES));

/* O chua anh da co san trong CSS tu truoc (man hoa don dung) — kiem lai de
   khong ai go nham khi don dep. */
foreach (['.ss__thumb', 'span.ss__thumb'] as $c){
    ok(strpos($css, $c) !== false, "CSS con lop `$c`");
}
ok(strpos($js, "option[data-img]") !== false,
   'admin.js van xet option[data-img] de chua cho anh');

// ===========================================================================
section('Man hep — bang truot ngang, KHONG che, co dong goi y (khach bao 12-13/11/2026)');

/* Ba lan, de lan sau khong quay lai hai cach da bi khach tu choi:

   12/11 khach: "cac man co nhung nut bi mat". Do that tren kho 375px, dem nut
   nam ngoai khung nhin:

       Don hang 0, Bai viet 0, Phieu thu 0        <- vua man
       Phieu nhap 2, Hoa don ban 3, Bao gia 4
       Xe cua khach 10, Hang hoa 11, Khach hang 20

   12/11 em GHIM cot thao tac vao mep phai. 13/11 khach chup man Bao gia: "bi che
   nhe, tat ca mobile deu bi cai chia the nay" — cot ghim de len cot Khach hang.
   13/11 em doi sang THE XEP DOC. Khach khong chon: gui lai anh man truot cu, noi
   muon lam GIONG DANG TRUOT DO, chi la khong de no che.

   NAY: bang truot ngang binh thuong + mot dong chu goi y duoi bang. */

/* (a) KHOI NUT DAU THE: `.card-tools` co margin-left:auto va khong xuong hang.
       Man Hang hoa ba nut rong 340px trong khung 375px -> ket thuc o moc 428,
       keo CA TRANG rong ra 428px. */
ok(preg_match('~@media \s*\(max-width:\s*767\.98px\)[^}]*?\{(?:[^{}]|\{[^{}]*\})*?\.card-header\s*\{[^}]*flex-wrap:\s*wrap~s', $css) === 1,
   'Man hep: dau the cho xuong hang (khoi nut khong keo tran ca trang)');
ok(preg_match('~\.card-tools\s*\{[^}]*width:\s*100%~s', $css) === 1,
   'Man hep: khoi nut chiem tron mot hang cua rieng no');

/* (b) KHONG GHIM, KHONG THE. Hai khang dinh rieng de ai do "cho gon" quay lai
       mot trong hai cach da bi bac thi test noi thang vao cho hong. */
ok(strpos($css, 'bang-ghim-cuoi') === false && strpos($js, 'bang-ghim-cuoi') === false,
   'KHONG con cot ghim — no de len cot Khach hang, khach bao "bi che"');
ok(preg_match('~\b(?:td|th)\b[^{}]*\{[^}]*position:\s*sticky~', $css) !== 1,
   'Khong o bang nao (td / th) dung position: sticky');
ok(strpos($css, '.bang-the') === false && strpos($js, 'bang-the') === false,
   'KHONG con the xep doc `.bang-the` — khach muon dang truot, khong phai the',
   'Khach gui lai anh man truot cu: "muon lam giong dang truot nay co, nhung khong de no che"');
ok(strpos($js, "setAttribute('data-label'") === false, 'admin.js khong con gan nhan the (data-label)');

/* (c) DONG GOI Y thay cho "nut bi mat": chu chu khong phai thu de len du lieu. */
ok(strpos($js, 'goi-y-truot') !== false, 'admin.js gan dong goi y `.goi-y-truot` duoi bang');
ok(strpos($js, "querySelectorAll('.table-responsive')") !== false,
   'Gan theo khung `.table-responsive` — khong sua tung view, man viet sau tu duoc huong');
ok(preg_match('~scrollWidth\s*-\s*khung\.clientWidth\s*>\s*4~', $js) === 1,
   'Chi hien khi bang THAT SU rong hon man (co sai so lam tron)');
ok(strpos($js, 'khung.scrollLeft') !== false, 'Het goi y khi da vuot toi cuoi bang');
ok(strpos($js, 'passive: true') !== false, 'Nghe su kien cuon o che do passive (khong lam giat khi vuot)');
ok(preg_match('~\.goi-y-truot\s*\{\s*display:\s*none~', $css) === 1, 'CSS: goi y mac dinh AN (man rong khong thay)');
ok(preg_match('~@media \s*\(max-width:\s*767\.98px\)[^}]*?\{(?:[^{}]|\{[^{}]*\})*?\.goi-y-truot:not\(\[hidden\]\)\s*\{[^}]*display:\s*block~s', $css) === 1,
   'CSS: goi y chi HIEN o man hep, va ton trong thuoc tinh hidden cua JS');

// ===========================================================================
section('Thanh truot ngang GHIM O DAU bang (khach bao 30/11/2026)');

/* Khach chup man Ton kho tren may tinh: bang rong hon khung, cot ben phai bi cat
   ("Kho", "Tồ…"). Thanh cuon ngang cua `.table-responsive` chi nam o DAY bang —
   danh sach dai thi phai cuon het xuong cuoi moi truot ngang duoc. Khach: "thanh
   truot o top kho dung, ghim len tren".

   Chua tung co thanh truot tren nao (da tim: khong co top-scroll / double-scroll
   nao trong app/ va public/assets). Lam MOT LAN o admin.js cho moi
   `.table-responsive`, cung tinh than dong goi y o tren: man viet sau tu co.

   La THANH CUON, khong phai cot ghim: no nam TREN bang, khong de len o du lieu
   nao — dung luat khach da chot 13/11 (khong ghim cot, khong the xep doc). */
$pTruot = strpos($js, 'THANH TRƯỢT NGANG Ở ĐẦU BẢNG');
ok($pTruot !== false, 'admin.js co khoi thanh truot ngang o dau bang');
$jsTruot = $pTruot !== false ? substr($js, $pTruot, 9000) : '';

ok(strpos($jsTruot, "querySelectorAll('.table-responsive')") !== false,
   'Gan theo khung `.table-responsive` — khong sua tung view');
ok(strpos($jsTruot, "'thanh-truot-tren'") !== false, 'Tao phan tu `.thanh-truot-tren`');
ok(preg_match('~insertBefore\(\s*thanh\s*,\s*khung\s*\)~', $jsTruot) === 1,
   'Chen thanh TRUOC khung bang (nam tren dau bang, khong nam trong vung cuon)',
   'Dat trong khung thi thanh truot ngang theo bang va khong dinh lai duoc khi cuon trang');
ok(preg_match('~scrollWidth\s*-\s*khung\.clientWidth~', $jsTruot) === 1
   && preg_match('~thanh\.hidden\s*=~', $jsTruot) === 1,
   'Chi hien khi bang THAT SU rong hon khung, vua thi an');
/* Dong bo HAI CHIEU: keo thanh -> bang chay; vuot bang (hoac keo thanh day) -> thanh chay. */
ok(preg_match('~khung\.scrollLeft\s*=~', $jsTruot) === 1, 'Keo thanh tren -> bang truot theo');
ok(preg_match('~khung\.addEventListener\(\s*\'scroll\'~', $jsTruot) === 1,
   'Bang truot (vuot tay, thanh duoi) -> nut cua thanh tren chay theo');
/* Chuot + cham: Pointer Events gom ca hai; capture de keo ra ngoai thanh van an. */
ok(strpos($jsTruot, "'pointerdown'") !== false && strpos($jsTruot, 'setPointerCapture') !== false,
   'Keo duoc bang chuot lan ngon tay (Pointer Events + setPointerCapture)');
ok(strpos($jsTruot, "'pointercancel'") !== false, 'Xu ly pointercancel (trinh duyet gianh cu chi cuon doc)');
/* Ghim ngay DUOI thanh tren cung — do that, khong doan 58px. */
ok(strpos($jsTruot, ".adm-topbar") !== false && strpos($jsTruot, 'getBoundingClientRect') !== false,
   'Do chieu cao that cua thanh tren cung');
ok(strpos($jsTruot, "'--truot-top'") !== false, 'Ghi do cao do duoc vao bien CSS --truot-top');
ok(strpos($jsTruot, 'ResizeObserver') !== false,
   'Theo doi doi co bang / khung (bang nap them dong, tab an hien) chu khong chi luc tai trang');

ok(preg_match('~\.thanh-truot-tren\s*\{[^}]*position:\s*sticky~', $css) === 1,
   'CSS: thanh truot dinh lai khi cuon trang (position: sticky)');
ok(preg_match('~\.thanh-truot-tren\s*\{[^}]*top:\s*var\(--truot-top~', $css) === 1,
   'CSS: dinh ngay duoi thanh tren cung (top: var(--truot-top))');
ok(preg_match('~\.thanh-truot-tren\s*\{[^}]*touch-action:\s*pan-y~', $css) === 1,
   'CSS: vuot ngang tren thanh la keo thanh, vuot doc van cuon trang (touch-action: pan-y)');
ok(preg_match('~\.thanh-truot-tren\[hidden\]\s*\{[^}]*display:\s*none~', $css) === 1,
   'CSS: ton trong thuoc tinh hidden (bang vua khung thi khong thay gi)');
ok(preg_match('~@media print\s*\{[^}]*\.thanh-truot-tren~s', $css) === 1, 'CSS: khong in thanh truot ra giay');

// ===========================================================================
section('Nut tang / giam so luong tren dien thoai (khach bao 13/11/2026)');

/* "Ban hang (So luong) ==> thieu so tang giam o mobile". O so tren may tinh co
   mui ten cua trinh duyet; tren dien thoai KHONG co. */
ok(strpos($js, 'input[name$="qty[]"]') !== false, 'admin.js nham theo DUOI TEN O (`...qty[]`), khong sua tung view');
foreach (['so-luong-nhom', 'sl-giam', 'sl-tang'] as $lop){
    ok(strpos($js, $lop) !== false, "admin.js tao `$lop`");
}
ok(strpos($js, 'new MutationObserver') !== false && strpos($js, 'addedNodes.forEach(quet)') !== false,
   'Theo doi DOM: dong hang them sau cung tu co nut (cac view dung bang JS)');
ok(preg_match('~o\.readOnly\s*\|\|\s*o\.disabled~', $js) === 1,
   'Khong gan cho o chi doc / vo hieu (don da khoa) — nut bam duoc ma o khong doi la nut noi doi');
/* So luong: san 1. Rieng so DEM kiem ke (`actual[]`, 25/11/2026) san 0 — "so ghi 5,
   dem duoc 0" la con so quan trong nhat cua kiem ke. */
ok(strpos($js, 'var san = /actual\[\]$/.test(o.name) ? 0 : 1;') !== false
   && preg_match('~huong\s*<\s*0\s*&&\s*kq\s*<\s*san~', $js) === 1,
   'Nut giam khong xuong duoi 1 (so dem kiem ke: duoi 0)');
ok(strpos($js, "new Event('input', { bubbles: true })") !== false,
   'Doi xong ban su kien `input` — cac view nghe dung su kien nay de tinh lai tong tien');
ok(strpos($js, "b.type = 'button'") !== false, 'Nut la type=button (khong lam nop form khi bam)');

/* Moi form dong hang deu dat ten o so luong ket thuc bang `qty[]` — neu mot form
   doi ten (quantity[]) thi no lang le mat nut, khong ai bao. */
$formDong = ['purchase-orders/add', 'purchase-orders/edit', 'quotations/add', 'quotations/edit',
             'sales-invoices/add', 'sales-invoices/edit', 'goods-receipts/add', 'goods-receipts/edit',
             'goods-issues/add', 'goods-issues/edit'];
$sai = [];
foreach ($formDong as $f){
    $src = file_get_contents($goc . "app/views/admin/$f.php");
    if (strpos($src, "qty[]") === false) $sai[] = "$f (khong co qty[])";
    if (preg_match('~name=["\']quantity\[\]|\'quantity\[\]\'~', $src)) $sai[] = "$f (dung quantity[])";
}
ok(empty($sai), 'Moi form dong hang dat ten o so luong ket thuc bang `qty[]`', implode('; ', $sai));

/* CSS: may tinh KHONG doi mot diem anh nao (khung `display: contents`, nut an);
   man hep moi bat len, vung bam du lon cho ngon tay. */
ok(preg_match('~\.so-luong-nhom\s*\{\s*display:\s*contents~', $css) === 1,
   'May tinh: khung bien mat khoi bo cuc (`display: contents`)');
ok(preg_match('~\.so-luong-nhom\s+\.sl-nut\s*\{\s*display:\s*none~', $css) === 1, 'May tinh: hai nut an');
ok(preg_match('~@media \s*\(max-width:\s*767\.98px\)[^}]*?\{(?:[^{}]|\{[^{}]*\})*?\.so-luong-nhom\s*\{[^}]*display:\s*flex~s', $css) === 1,
   'Man hep: khung bat len thanh hang ngang');
ok(preg_match('~\.so-luong-nhom\s+\.sl-nut\s*\{[^}]*flex:\s*0\s+0\s+40px[^}]*min-height:\s*38px~s', $css) === 1,
   'Man hep: nut rong 40px, cao >= 38px (ngon tay bam duoc)');

// ===========================================================================
section('Don mua — chon trung mot mat hang thi CONG SO LUONG, khong de thanh hai dong (khach bao 13/11/2026)');

foreach (['add', 'edit'] as $m){
    $v = file_get_contents($goc . "app/views/admin/purchase-orders/$m.php");
    ok(strpos($v, 'function gopNeuTrung(tr, sel)') !== false, "$m.php: co ham gop dong trung");
    /* 25/11/2026 (VAT tung dong): doi o chon con phai lay VAT theo hang moi, nen
       than ham nghe dai ra — `if (gopNeuTrung(tr, sel)) return;` roi moi dat VAT.
       Van bat buoc: gop chay DAU TIEN trong su kien doi o chon, va ham gop tra
       true khi da bo dong (khong thi dong da xoa con bi dat VAT). */
    ok(preg_match("~sel\.addEventListener\('change', function \(\)\{\s*(?:if \()?gopNeuTrung\(tr, sel\)~", $v) === 1,
       "$m.php: ham gop chay khi NGUOI DUNG doi o chon");
    ok(strpos(substr($v, (int) strpos($v, 'function gopNeuTrung'), 2600), 'return true;') !== false,
       "$m.php: ham gop bao lai la da bo dong (return true)");
    $thanGop = substr($v, (int) strpos($v, 'function gopNeuTrung'), 2600);
    ok(strpos($thanGop, 'oCu.value = String(nay)') !== false && strpos($thanGop, 'soLuongO(oCu.value) + them') !== false,
       "$m.php: so luong cua dong vua chon duoc CONG vao dong cu");
    ok(strpos($thanGop, 'tr.remove()') !== false, "$m.php: dong vua chon bien mat (khong de hai dong)");
    ok(strpos($thanGop, 'tinhLai()') !== false, "$m.php: tinh lai tong tien sau khi gop");
    ok(strpos($thanGop, "'bao-gop'") !== false && strpos($v, 'id="bao-gop"') !== false,
       "$m.php: noi cho nguoi dung biet vi sao dong bien mat (khong lang le)");
    ok(strpos($thanGop, 'Math.round') !== false, "$m.php: cong so le lam tron 3 so (0.1 + 0.2 khong ra 0.30000000000000004)");
}
$vEdit = file_get_contents($goc . 'app/views/admin/purchase-orders/edit.php');
/* Don da khoa (da nhap kho): chi gan ham gop khi don CHUA khoa. */
$viTriGan  = strpos($vEdit, "sel.addEventListener('change'");
$viTriKhoa = strrpos(substr($vEdit, 0, (int) $viTriGan), 'if (!KHOA)');
ok($viTriGan !== false && $viTriKhoa !== false && ($viTriGan - $viTriKhoa) < 400,
   'edit.php: ham gop chi gan khi don CHUA khoa (trong khoi `if (!KHOA)`)');
ok(preg_match('~\.bang-dong-mua\s*>\s*tbody\s*>\s*tr\s*>\s*td:first-child\s*\{?\s*min-width:\s*240px~', $css) === 1
   || preg_match('~\.bang-dong-mua\s*>\s*tbody\s*>\s*tr\s*>\s*td:first-child\s*\{\s*min-width:\s*240px~', $css) === 1,
   'Man hep: o chon hang hoa cua don mua rong >= 240px (khong con bi bop thanh "PT-00")');

// ===========================================================================
section('Thanh tren tren dien thoai — loi tat hien, bo chu tieu de (khach bao 13/11/2026)');

/* Khach chup man Tong quan tren dien thoai: "cai menu tat ko ra day em oi, em
   bo chu tanphat tong quan di, cho hien ra day". "Menu tat" = LOI TAT vua lam
   hom truoc — em an ca dai nay duoi 992px. */
ok(preg_match('~\.adm-topbar__nhanh\s*\{\s*display:\s*inline-flex~', $css) === 1,
   'Dai loi tat HIEN mac dinh (khong con an duoi 992px)');
ok(preg_match('~\.adm-topbar__nhanh\s*\{\s*display:\s*none~', $css) !== 1,
   'Khong con luat an dai loi tat mac dinh');

$m991 = strpos($css, '@media (max-width: 991.98px)');
$khoi991 = $m991 !== false ? substr($css, $m991, 2600) : '';
/* 25/11/2026 anh khoanh chu "Tân Phát  Phiếu chi" tren man rong: "bo 2 cai nay di".
   Gio bo han khoi HTML o MOI kho man (truoc chi an duoi 992px). Chu "Tân Phát"
   con viet cung — cong ty khac dang nhap cung thay "Tân Phát"; ten trang da co
   trong the noi dung ngay ben duoi va tren tab trinh duyet. */
$hdrTop = file_get_contents($goc . 'app/views/layouts/admin/header.php');
ok(strpos($hdrTop, 'adm-topbar__title') === false && strpos($hdrTop, 'adm-topbar__sep') === false,
   'Thanh tren KHONG con chu "Tan Phat <ten trang>" (bo han, moi kho man)');
ok(mb_strpos($hdrTop, '>Tân Phát<') === false, 'Khong con chu "Tân Phát" viet cung tren thanh tren');
ok(strpos($css, '.adm-topbar__title') === false && strpos($css, '.adm-topbar__sep') === false,
   'CSS khong con luat thua cho tieu de da bo');
ok(preg_match('~\.adm-topbar__nhanh\s*\{[^}]*flex:\s*1~', $khoi991) === 1,
   'Duoi 992px: dai loi tat an het phan con lai giua nut menu va cum tai khoan');
// ===========================================================================
section('Thanh tren tren dien thoai — chu duoi hinh, bo icon vi tri (anh bao 30/11/2026)');

/* Anh chup thanh tren dien thoai (menu, gio hang, xe tai, tai nghe, ghim vi tri,
   avatar): "may cai icon o mobile nay em cung cho anh hien chu o duoi giong man
   PC va bo cai icon vi tri di". Truoc do duoi 1200px em AN chu, chi con hinh —
   nguoi moi nhin khong biet hinh nao la gi. */
ok(preg_match('~@media \(max-width: 1199\.98px\)\s*\{\s*\.adm-topbar__nhanh a > span\s*\{\s*display:\s*none~', $css) !== 1,
   'Duoi 1200px KHONG con an chu cua loi tat');
$m1199 = strpos($css, '@media (max-width: 1199.98px) { /* chu-duoi-hinh */');
$khoi1199 = $m1199 !== false ? substr($css, $m1199, 2000) : '';
ok($m1199 !== false, 'CSS co khoi man hep danh cho chu duoi hinh (danh dau chu-duoi-hinh)');
ok(preg_match('~\.adm-topbar__nhanh a\s*\{[^}]*flex-direction:\s*column~', $khoi1199) === 1,
   'Man hep: hinh o tren, chu o duoi (flex-direction: column)');
ok(preg_match('~\.adm-topbar__nhanh a > span\s*\{[^}]*display:\s*block~', $khoi1199) === 1,
   'Man hep: chu loi tat hien (display: block)');
ok(preg_match('~\.adm-topbar__nhanh a > span\s*\{[^}]*text-overflow:\s*ellipsis~', $khoi1199) === 1,
   'Man hep: chu dai bi cat bang dau ... chu khong day lech thanh');
ok(preg_match('~\.adm-topbar__nhanh\s*\{[^}]*overflow-x:\s*auto~', $khoi1199) === 1,
   'Man hep: ghim du 6 loi tat thi dai loi tat vuot ngang duoc, khong de len avatar');

/* Icon vi tri = cum ten cong ty. Tren dien thoai chi con cai ghim (ten an duoi
   768px) — bam vao khong lam gi, chiem cho cua loi tat. An ca cum duoi 768px,
   tu 768px tro len van hien ghim + ten cong ty nhu cu. */
ok(preg_match('~<span class="[^"]*\bd-none d-md-flex\b[^"]*adm-topbar__gara|<span class="[^"]*adm-topbar__gara[^"]*\bd-none d-md-flex\b~', $hdrTop) === 1,
   'Cum cong ty (icon vi tri) AN tren dien thoai, hien tu 768px');
ok(preg_match('~adm-topbar__gara.*?map-pin.*?e\(\$garaHienTai\[\'name\'\]\)~s', $hdrTop) === 1,
   'Tu 768px van giu ten cong ty canh icon');

exit(summary());
