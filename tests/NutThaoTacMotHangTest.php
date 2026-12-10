<?php
/**
 * Test NÚT THAO TÁC CUỐI DÒNG: MỘT HÀNG NGANG, CÙNG MỘT KIỂU Ở MỌI MÀN DANH SÁCH.
 *
 * Chạy:  C:\xampp\php\php.exe tests\NutThaoTacMotHangTest.php
 *
 * Khách gửi ảnh danh sách Đơn mua 10/12/2026: ở cột "Thao tác" ba nút Sửa (vàng),
 * Khai serial (viền xanh), Xoá (đỏ) — nút Xoá rớt xuống dòng thứ hai, nằm dưới hai
 * nút kia. "Chuyển hết icon thành hàng ngang cho đồng nhất nhé."
 *
 * Vì sao rớt: bảng tự chia cột (table-layout: auto). Bảng rộng hơn khung thì trình
 * duyệt co từng cột về bề rộng TỐI THIỂU của nó, mà dấu cách giữa hai nút là chỗ
 * được phép xuống dòng — bề rộng tối thiểu của ô = MỘT nút. Màn ít cột thì đủ chỗ,
 * màn nhiều cột (Đơn mua có 8) thì rớt. Bốn màn đã tự vá lẻ bằng `text-nowrap`,
 * mấy chục màn còn lại thì không.
 *
 * Chốt:
 *   - CSS có lớp chung `o-thao-tac`: không xuống dòng, căn giữa, form đứng vào hàng,
 *     hình trong nút cố định bề ngang (nút Sửa / Xoá cùng cỡ).
 *   - MỌI ô <td> có nút (.btn) trong view quản trị mang lớp đó — màn viết sau quên
 *     là test đỏ.
 *   - Trong ô không có thứ làm vỡ hàng: <div> khối, <br>, btn-block, d-block.
 *   - Nút cùng cỡ btn-sm.
 *   - Chạy thật: trang trả về đúng lớp đó ở các màn khách hay mở.
 */

require_once __DIR__ . '/_helpers.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

/**
 * Các ô <td> có nút trong một đoạn HTML / view.
 * Bỏ <script>: bảng do JS dựng (ô chọn đơn bán cũ để chép) không phải ô của view.
 * Trả về [ ['mo' => thẻ mở <td ...>, 'trong' => nội dung ô, 'dong' => số dòng], ... ]
 */
/* Phần trong một thẻ: ký tự thường, hoặc nguyên một khối <?php ... ?> — khối đó có
   dấu ">" (`href="<?php echo e($url); ?>"`), đọc bằng [^>]* thì dừng giữa chừng và
   bỏ sót nút. Đã sót thật: ô "Hoá đơn" của màn Đơn bán (chỉ phần chạy thật bắt được). */
const TRONG_THE = '(?:<\?php.*?\?>|[^>])*?';

function o_co_nut($html){
    $html = preg_replace_callback('~<script\b.*?</script>~si', function($m){
        return str_repeat("\n", substr_count($m[0], "\n"));   // giữ đúng số dòng
    }, $html);
    $ra = [];
    if (!preg_match_all('~(<td\b' . TRONG_THE . '>)(.*?)</td>~si', $html, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) return $ra;
    foreach ($mm as $m){
        $trong = $m[2][0];
        if (!preg_match('~<(a|button|span)\b' . TRONG_THE . '\bclass="[^"]*\bbtn\b~si', $trong)) continue;
        $ra[] = [
            'mo'    => $m[1][0],
            'trong' => $trong,
            'dong'  => substr_count(substr($html, 0, $m[0][1]), "\n") + 1,
        ];
    }
    return $ra;
}

function co_lop_thao_tac($theMo){
    return preg_match('~\bclass="[^"]*\bo-thao-tac\b~', $theMo) === 1;
}

// ---------------------------------------------------------------------------
section('CSS: lop chung .o-thao-tac');

$css = file_get_contents($goc . 'public/assets/css/admin-theme.css');
/* Tách từng luật "bộ chọn { thân }" — luật trong @media cũng ra đúng bộ chọn của nó. */
preg_match_all('~([^{}]+)\{([^{}]*)\}~', preg_replace('~/\*.*?\*/~s', '', $css), $luat, PREG_SET_ORDER);
$tim = function($boChon, $than) use ($luat){
    foreach ($luat as $l){
        if (preg_match($boChon, $l[1]) && preg_match($than, $l[2])) return true;
    }
    return false;
};
ok($tim('~td\.o-thao-tac\b~', '~white-space:\s*nowrap~'),
   'td.o-thao-tac { white-space: nowrap } — cac nut khong rot dong',
   'Thieu luat nay thi cot thao tac bi co ve be rong mot nut');
ok($tim('~td\.o-thao-tac\b~', '~text-align:\s*center~'),
   'td.o-thao-tac can giua — cung mot kieu can o moi man');
ok($tim('~\.o-thao-tac\s+form\b~', '~display:\s*inline-(flex|block)~'),
   'Form trong o thao tac (nut xoa di POST) dung vao hang nhu mot nut');
ok($tim('~\.o-thao-tac\s+\.btn\s*>\s*i:only-child~', '~width:\s*1\.25em~'),
   'Hinh trong nut co dinh be ngang (nut Sua va nut Xoa cung co)',
   'FontAwesome 5 khong co dinh be ngang: but rong hon thung rac');
ok($tim('~\.o-thao-tac\s+\.btn\b~', '~vertical-align:\s*middle~'),
   'Moi nut trong o cung mot duong giua (nut chu canh nut hinh)');
/* Nút chữ (Phân quyền 33,5px) cạnh nút hình (27px) thành bậc thang — kéo bằng nhau,
   nhưng CHỈ trên màn rộng: dưới 768px mọi .btn-sm cao 40px cho ngón tay (mục 18),
   luật này mà lọt xuống đó (đặc hiệu cao hơn) là thu nhỏ vùng bấm. */
ok(preg_match('~@media\s*\(min-width:\s*768px\)\s*\{\s*\.o-thao-tac\s+\.btn-sm\s*\{[^}]*line-height:\s*1;[^}]*min-height:~', $css) === 1,
   'Nut chu va nut hinh cung chieu cao tren man rong (chi trong @media min-width 768px)');
ok(!$tim('~o-thao-tac~', '~position:\s*sticky~'),
   'Khong ghim cot thao tac (khach da bac cot sticky 13/11)');

// ---------------------------------------------------------------------------
section('Quet moi view quan tri: o nao co nut phai mang lop o-thao-tac');

$thieuLop = []; $voHang = []; $khacCo = []; $soO = 0; $soFile = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($goc . 'app/views/admin', FilesystemIterator::SKIP_DOTS));
foreach ($it as $f){
    if (substr($f->getFilename(), -4) !== '.php') continue;
    $path = str_replace('\\', '/', substr($f->getPathname(), strlen($goc)));
    $dsO  = o_co_nut(file_get_contents($f->getPathname()));
    if (!empty($dsO)) $soFile++;
    foreach ($dsO as $o){
        $soO++;
        $cho = $path . ':' . $o['dong'];
        if (!co_lop_thao_tac($o['mo'])) { $thieuLop[] = $cho; continue; }

        /* Thứ làm vỡ hàng bên trong ô. <div> chỉ được khi là khối nằm-trong-dòng
           (d-inline-flex của mã QR + nút Gửi ở Hoá đơn bán). */
        $t = $o['trong'];
        if (preg_match_all('~<div\b([^>]*)>~i', $t, $dv)){
            foreach ($dv[1] as $thuocTinh){
                if (!preg_match('~class="[^"]*\bd-inline(-flex|-block)?\b~', $thuocTinh)) { $voHang[] = "$cho (<div> khoi)"; break; }
            }
        }
        if (preg_match('~<br\b~i', $t))                          $voHang[] = "$cho (<br>)";
        if (preg_match('~\bbtn-block\b~', $t))                    $voHang[] = "$cho (btn-block)";
        if (preg_match('~class="[^"]*\bbtn\b[^"]*\bd-block\b~', $t)) $voHang[] = "$cho (nut d-block)";

        /* Cùng cỡ: nút nào cũng btn-sm. Trừ nút trong suốt bọc ảnh mã QR. */
        if (preg_match_all('~<(?:a|button|span)\b' . TRONG_THE . '\bclass="([^"]*\bbtn\b[^"]*)"~si', $t, $nut)){
            foreach ($nut[1] as $lop){
                if (strpos($lop, 'bg-transparent') !== false) continue;
                if (!preg_match('~\bbtn-sm\b~', $lop)) { $khacCo[] = "$cho ($lop)"; break; }
            }
        }
    }
}
ok($soO >= 55 && $soFile >= 45, 'Bo quet thay du o co nut (sanity)', "$soO o trong $soFile file");
ok(empty($thieuLop), 'Moi o co nut deu mang lop o-thao-tac',
   count($thieuLop) . ' o thieu: ' . implode(' | ', array_slice($thieuLop, 0, 12)) . (count($thieuLop) > 12 ? ' ...' : ''));
ok(empty($voHang), 'Trong o thao tac khong co thu lam vo hang (div khoi, br, btn-block, d-block)', implode(' | ', $voHang));
ok(empty($khacCo), 'Nut trong o thao tac cung co btn-sm', implode(' | ', $khacCo));

// ---------------------------------------------------------------------------
section('Man trong anh: danh sach Don mua');

$v = file_get_contents($goc . 'app/views/admin/purchase-orders/lists.php');
$oPo = o_co_nut($v);
$oCuoi = end($oPo);
ok($oCuoi !== false && co_lop_thao_tac($oCuoi['mo']), 'O thao tac Don mua mang lop o-thao-tac');
ok($oCuoi !== false && strpos($oCuoi['trong'], 'fa-edit') !== false && strpos($oCuoi['trong'], 'fa-barcode') !== false
   && strpos($oCuoi['trong'], 'fa-trash') !== false,
   'Du ba nut Sua / Khai serial / Xoa trong cung mot o');
/* Không đổi hành vi nút: vẫn hỏi lại trước khi xoá, vẫn theo quyền + chỉ khi chưa nhập kho. */
ok(strpos($v, "onclick=\"return confirm('Xoá đơn mua {{\$item['po_no']}}?") !== false, 'Nut Xoa van hoi lai truoc khi xoa');
ok(strpos($v, "@if (empty(\$item['goods_receipt_id']) && route('admin/'.\$routeBase.'/delete/'.\$item['id']))") !== false,
   'Nut Xoa van chi hien khi chua nhap kho + co quyen');
ok(strpos($v, "@if (route('admin/'.\$routeBase.'/serial/'.\$item['id']))") !== false, 'Nut Khai serial van theo quyen');

/* Bốn màn đã vá lẻ bằng text-nowrap: nay dùng lớp chung, không giữ hai cách. */
foreach (['vehicles/lists.php', 'customers/edit.php', 'partners/edit.php', 'nhac-bao-tri/index.php'] as $f){
    $tx = file_get_contents($goc . 'app/views/admin/' . $f);
    ok(strpos($tx, '<td class="text-center text-nowrap">') === false, "$f: bo cach va le text-nowrap, dung lop chung");
}

// ---------------------------------------------------------------------------
section('Chay that: cac man khach hay mo (chugara.sg)');

$base = web_goc();
$jar  = tempnam(sys_get_temp_dir(), 'tt');
$http = function($url, $post = null) use ($jar){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $b = curl_exec($ch);
    $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $c, 'body' => (string) $b];
};

$r = $http("$base/dang-nhap");
if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; @unlink($jar); exit(summary()); }
/* Mật khẩu tài khoản thử lấy từ hằng MK_MAU của tool sinh dữ liệu — không chép lại. */
preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
$http("$base/dang-nhap", ['_token' => $tk[1] ?? '', 'email' => 'chugara.sg@gara-mau.test', 'password' => $mk[1] ?? '']);

$r = $http("$base/admin/quotations");
if ($r['code'] !== 200){
    echo "\n[SKIP] Khong dang nhap duoc chugara.sg@gara-mau.test (tao lai bang tools/tao-du-lieu-gara-mau.php).\n";
    @unlink($jar);
    exit(summary());
}

$tongO = 0;
foreach (['purchase-orders' => 'Đơn mua', 'quotations' => 'Đơn bán', 'sales-invoices' => 'Hoá đơn bán',
          'goods-issues' => 'Phiếu xuất kho', 'products' => 'Hàng hoá', 'customers' => 'Khách hàng'] as $duong => $ten){
    $r = $http("$base/admin/$duong");
    ok($r['code'] === 200, "$ten (/admin/$duong) mo duoc", 'HTTP ' . $r['code']);
    $dsO = o_co_nut($r['body']);
    $thieu = 0;
    foreach ($dsO as $o) if (!co_lop_thao_tac($o['mo'])) $thieu++;
    $tongO += count($dsO);
    ok($thieu === 0, "$ten: moi o co nut tren trang tra ve deu mang lop o-thao-tac",
       "$thieu / " . count($dsO) . ' o thieu lop');
}
ok($tongO >= 5, 'Sau man tren co du dong de do (it nhat 5 o co nut)', "$tongO o");

@unlink($jar);
exit(summary());
