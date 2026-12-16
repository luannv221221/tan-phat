<?php
/**
 * Test MÀU THÔNG BÁO: thành công XANH, lỗi ĐỎ.
 *
 * Chạy:  C:\xampp\php\php.exe tests\ThongBaoThanhCongXanhTest.php
 *
 * Anh nhắn 16/12/2026 kèm ảnh màn sửa phiếu thu: "Cập nhật phiếu thu thành
 * công" hiện trong khung ĐỎ. "toàn bộ thông báo thành công chuyển sang xanh nhé".
 *
 * GỐC CỦA LỖI không phải chỉ là chọn nhầm màu. Biến $msg ở màn thêm/sửa đang
 * gánh HAI việc: vừa báo thành công ("Cập nhật ... thành công") vừa báo lỗi
 * ("Vui lòng kiểm tra các lỗi bên dưới"). Người viết trước để màu đỏ cho hợp
 * với ca báo lỗi, nên ca thành công bị đỏ oan.
 *
 * VẬY PHẢI TÁCH ĐÔI chứ không được đổi màu suông — đổi suông thì câu "Vui lòng
 * kiểm tra các lỗi bên dưới" sẽ hiện màu XANH, sai nặng hơn lỗi đang có.
 *
 * BA ĐIỀU TEST NÀY GÁC:
 *   1. $msg chỉ còn mang tin VUI  -> mọi view hiện nó bằng alert-success.
 *   2. Tin lỗi đi đường $msgError -> view nào hiện $msg cũng phải hiện $msgError,
 *      nếu không thông báo lỗi biến mất không dấu vết.
 *   3. Controller không còn flash('msg') với câu lỗi validate.
 */

require_once __DIR__ . '/_helpers.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

/** Thân khối hiện biến $bien trong một view (tới @endif gần nhất) */
function thanKhoi($noiDung, $bien){
    if (!preg_match('/empty\(\$' . $bien . '\)\s*\)(.*?)@endif/s', $noiDung, $m)) return null;
    return $m[1];
}

/** Lớp alert của khối, hoặc null khi không có */
function lopAlert($noiDung, $bien){
    $than = thanKhoi($noiDung, $bien);
    if ($than === null) return null;
    return preg_match('/alert-([a-z]+)/', $than, $mm) ? $mm[1] : null;
}

function moiView($goc){
    $ra = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($goc . 'app/views'));
    foreach ($it as $f){
        if ($f->isFile() && $f->getExtension() === 'php') $ra[] = $f->getPathname();
    }
    sort($ra);
    return $ra;
}

// ===========================================================================
section('1. Thong bao thanh cong phai XANH');

$do = [];
foreach (moiView($goc) as $f){
    $c = file_get_contents($f);
    if (strpos($c, 'empty($msg)') === false) continue;
    $than = thanKhoi($c, 'msg');
    if ($than === null) continue;
    /* Màu ĐỘNG là hợp lệ: màn Đối tượng vẽ đỏ khi có $errors, xanh khi không.
       Chỉ bắt lỗi khi khối KHÔNG hề có đường ra màu xanh — tức là tin thành
       công chắc chắn hiện đỏ. */
    if (strpos($than, 'alert-danger') !== false && strpos($than, 'alert-success') === false){
        $do[] = str_replace($goc, '', $f);
    }
}
ok(empty($do), 'Khong view nao hien $msg bang alert-danger',
   count($do) . ' view con do: ' . implode(', ', array_slice($do, 0, 5)));

// ===========================================================================
section('2. Tin loi van co duong ra man hinh');

$thieu = [];
foreach (moiView($goc) as $f){
    $c = file_get_contents($f);
    if (strpos($c, 'empty($msg)') === false) continue;
    // View chỉ đọc (danh sách) không nhận lỗi validate -> không bắt buộc
    if (strpos($c, '<form') === false) continue;
    if (strpos($c, 'msgError') === false) $thieu[] = str_replace($goc, '', $f);
}
ok(empty($thieu), 'View co form va hien $msg thi cung hien $msgError',
   count($thieu) . ' view thieu: ' . implode(', ', array_slice($thieu, 0, 5)));

$sai = [];
foreach (moiView($goc) as $f){
    $c = file_get_contents($f);
    if (strpos($c, 'empty($msgError)') === false) continue;
    $lop = lopAlert($c, 'msgError');
    /* danger hay warning đều được — miễn KHÔNG phải màu "tin vui". */
    if ($lop !== null && !in_array($lop, ['danger', 'warning'], true)){
        $sai[] = str_replace($goc, '', $f) . ' (' . $lop . ')';
    }
}
ok(empty($sai), '$msgError khong bao gio hien bang mau tin vui',
   implode(', ', array_slice($sai, 0, 5)));

// ===========================================================================
section('3. Controller khong con gui tin loi qua $msg');

$con = [];
foreach (glob($goc . 'app/controllers/admin/*.php') as $f){
    $c = codeOnly($f);
    if (strpos($c, "flash('msg', 'Vui lòng kiểm tra") !== false) $con[] = basename($f);
}
ok(empty($con), "Khong controller nao flash('msg') voi cau loi validate",
   count($con) . ' file: ' . implode(', ', array_slice($con, 0, 5)));

exit(summary());
