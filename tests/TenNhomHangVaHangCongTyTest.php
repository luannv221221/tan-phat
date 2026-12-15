<?php
/**
 * TÊN HAI MÀN HÀNG HOÁ: "Nhóm hàng hoá" + "Hàng công ty kinh doanh".
 *
 * Khách hỏi (12/2026): "cái danh mục của công ty và danh mục hàng hóa khác nhau
 * thế nào", rồi hiểu nhầm "danh mục công ty là những hàng hóa đã báo giá nó list
 * vào đó à". Hai màn khác hẳn nhau nhưng cùng chữ "Danh mục":
 *   - part-categories: cây NHÓM phân loại (Dầu nhớt, Phụ tùng động cơ…), không
 *     chứa hàng.
 *   - garage-catalog: những mặt hàng công ty này bán (tick từ kho tổng + hàng tự
 *     thêm) với giá riêng; nút "Công ty" trên màn đơn bán lấy hàng từ đây.
 * Anh chốt 15/12/2026: "Danh mục hàng hoá" → "Nhóm hàng hoá", "Danh mục của công
 * ty" → "Hàng công ty kinh doanh".
 *
 * Tên trên menu trái + trang Phân quyền đọc từ bảng `modules` → migration 000133.
 * Trang web bán hàng (storefront) GIỮ chữ "Danh mục sản phẩm" — cách gọi quen
 * của khách mua hàng, không phải chỗ khách gara nhầm.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

$goc = __DIR__ . '/../';
$doc = function($p) use ($goc){ return (string) @file_get_contents($goc . $p); };

// ---------------------------------------------------------------------------
section('Ten man trong code');

ok(preg_match('~private \$labelMany\s*=\s*\'Hàng công ty kinh doanh\'~u', $doc('app/controllers/admin/Garagecatalog.php')) === 1,
   'garage-catalog: tieu de "Hàng công ty kinh doanh"');
ok(preg_match('~private \$labelMany\s*=\s*\'Nhóm hàng hoá\'~u', $doc('app/controllers/admin/Partcategories.php')) === 1,
   'part-categories: tieu de "Nhóm hàng hoá"');
/* Nhãn ghép ("Thêm " . $labelOne, "Xoá " . $labelOne . " thành công") */
ok(preg_match('~private \$labelOne\s*=\s*\'nhóm hàng\'~u', $doc('app/controllers/admin/Partcategories.php')) === 1,
   'part-categories: nut "Thêm nhóm hàng", "Sửa nhóm hàng"');

// ---------------------------------------------------------------------------
section('Quet: khong con chu cu tren giao dien quan tri');

/* Chỉ chuỗi PHP + chữ HTML, bỏ chú thích (cùng cách GaraThanhCongTyTest). */
$cam = [
    '~danh mục (của )?công ty~iu'      => '"Danh mục (của) công ty"',
    '~danh mục hàng h(oá|óa)~iu'       => '"Danh mục hàng hoá"',
    '~danh mục phụ tùng~iu'            => '"danh mục phụ tùng"',
    '~danh mục (tổng|riêng|đang dùng)~iu' => '"danh mục tổng / riêng / đang dùng"',
];
$boQua = '~^app/views/(storefront|layouts/storefront)/~';

$thay = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($goc . 'app', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f){
    if (substr($f->getFilename(), -4) !== '.php') continue;
    $path = str_replace('\\', '/', substr(realpath($f->getPathname()), strlen(realpath($goc)) + 1));
    if (preg_match($boQua, $path)) continue;
    foreach (token_get_all(file_get_contents($f->getPathname())) as $t){
        if (!is_array($t)) continue;
        if (!in_array($t[0], [T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) continue;
        foreach ($cam as $re => $ten){
            if (preg_match($re, $t[1])) $thay[] = "$path (dong {$t[2]}): $ten";
        }
    }
}
$thay = array_values(array_unique($thay));
ok(empty($thay), 'Khong con chu cu tren giao dien quan tri', implode(' | ', array_slice($thay, 0, 8))
   . (count($thay) > 8 ? ' ... +' . (count($thay) - 8) . ' cho' : ''));

/* Màn Nhóm hàng hoá: không còn "danh mục" nào hiển thị (Danh mục cha, Tên danh mục…) */
$conDanhMuc = [];
foreach (['app/views/admin/part-categories/add.php', 'app/views/admin/part-categories/edit.php',
          'app/views/admin/part-categories/lists.php', 'app/controllers/admin/Partcategories.php'] as $p){
    foreach (token_get_all($doc($p)) as $t){
        if (!is_array($t)) continue;
        if (!in_array($t[0], [T_INLINE_HTML, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) continue;
        if (preg_match('~danh mục~iu', $t[1])) $conDanhMuc[] = "$p (dong {$t[2]})";
    }
}
ok(empty($conDanhMuc), 'Man Nhom hang hoa: khong con chu "danh mục"', implode(' | ', array_unique($conDanhMuc)));

// ---------------------------------------------------------------------------
section('Cho khac goi ten man / goi nhom hang');

$sp = $doc('app/views/admin/products/add.php');
ok(mb_strpos($sp, '<label>Nhóm hàng</label>') !== false, 'Form them hang: o "Nhóm hàng"');
ok(mb_strpos($doc('app/views/admin/products/edit.php'), '<label>Nhóm hàng</label>') !== false, 'Form sua hang: o "Nhóm hàng"');
$ds = $doc('app/views/admin/products/lists.php');
ok(mb_strpos($ds, '— Tất cả nhóm hàng —') !== false, 'Danh sach hang: loc "— Tất cả nhóm hàng —"');
ok(mb_strpos($ds, '>Nhóm hàng</th>') !== false, 'Danh sach hang: cot "Nhóm hàng"');
ok(preg_match("~'part-cat'\s*=>\s*\[[^\]]*'nhan'\s*=>\s*'nhóm hàng'~u", $doc('app/models/DanhMucNhanhModel.php')) === 1,
   'Nut + them nhanh: "Thêm nhóm hàng"');
ok(mb_strpos($doc('app/views/admin/quotations/add.php'), 'Hàng hoá → Hàng công ty kinh doanh') !== false,
   'Don ban: nut "Công ty" chi duong sang "Hàng hoá → Hàng công ty kinh doanh"');
ok(mb_strpos($doc('app/controllers/admin/Products.php'), 'Hàng hoá › Hàng công ty kinh doanh') !== false,
   'Sua hang kho tong: chi duong sang "Hàng hoá › Hàng công ty kinh doanh"');
ok(mb_strpos($doc('app/views/admin/garagecatalog/lists.php'), 'Hàng đang kinh doanh của') !== false,
   'Man Hang cong ty kinh doanh: khoi "Hàng đang kinh doanh của …"');

// ---------------------------------------------------------------------------
section('Migration doi ten tren menu');

$mig = glob($goc . 'database/migrations/*_000133_*.php');
ok(count($mig) === 1, 'Co migration 000133');
$noiDung = $mig ? file_get_contents($mig[0]) : '';
ok(mb_strpos($noiDung, 'Nhóm hàng hoá') !== false && mb_strpos($noiDung, 'Hàng công ty kinh doanh') !== false,
   '000133 doi ca hai ten');
ok(strpos($noiDung, 'chiChayTay') === false, '000133 chay theo migrate.php thuong (khong phai chay tay)');

try {
    $pdo = new PDO('mysql:host=' . _HOST . ';port=' . _PORT . ';dbname=' . _DB . ';charset=utf8mb4',
                   _USER, _PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (\PDOException $e){
    echo "\n[SKIP] Khong ket noi duoc MySQL.\n"; exit(summary());
}
$ten = $pdo->query("SELECT link, name FROM modules WHERE link IN ('part-categories', 'garage-catalog')")->fetchAll(PDO::FETCH_KEY_PAIR);
ok(isset($ten['part-categories']) && $ten['part-categories'] === 'Nhóm hàng hoá', 'modules part-categories = "Nhóm hàng hoá"',
   json_encode($ten, JSON_UNESCAPED_UNICODE));
ok(isset($ten['garage-catalog']) && $ten['garage-catalog'] === 'Hàng công ty kinh doanh', 'modules garage-catalog = "Hàng công ty kinh doanh"');

exit(summary());
