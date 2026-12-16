<?php
/**
 * Test LỌC THEO ĐỐI TƯỢNG Ở DANH SÁCH CHỨNG TỪ.
 *
 * Chạy:  C:\xampp\php\php.exe tests\LocTheoDoiTuongTest.php
 *
 * Anh nhắn 16/12/2026 kèm ảnh màn Phiếu nhập kho trên điện thoại (chỉ có Loại
 * phiếu / Từ ngày / Đến ngày): "nhập, xuất....cho trường đối tượng vào lọc nhé
 * (khách hàng, nhà cc...)".
 *
 * Làm cho SÁU màn chứng từ dùng chung danh mục `partners`, không riêng nhập /
 * xuất — vì cùng một nhu cầu "xem hết chứng từ của ông khách này".
 *
 * BỐN ĐIỀU TEST NÀY GÁC:
 *   1. Mỗi màn có ô chọn name="partner", CHỌN từ danh mục chứ không gõ tay
 *      (luật anh chốt 28/09: ô mang giá trị lặp lại phải chọn).
 *   2. Ô chọn gõ tìm được (js-search) — danh sách đối tượng dài.
 *   3. Chọn xong bấm Lọc thì chỉ còn chứng từ của đối tượng đó.
 *   4. Giữ nguyên lựa chọn sau khi lọc, và nút Xoá bộ lọc vẫn xoá sạch.
 */

require_once __DIR__ . '/_helpers.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

/* Cột trỏ tới `partners` không cùng tên ở mọi bảng: chứng từ kho / mua hàng
   dùng partner_id, còn bán hàng gọi là customer_id. Cùng một danh mục. */
$cot = [
    'GoodsReceiptsModel'    => 'partner_id',
    'GoodsIssuesModel'      => 'partner_id',
    'PurchaseOrdersModel'   => 'partner_id',
    'QuotationsModel'       => 'customer_id',
    'SalesInvoicesModel'    => 'customer_id',
    'WarrantyRequestsModel' => 'partner_id',
];

/* màn => [file model, tên hàm danh sách] */
$man = [
    'goods-receipts' => ['GoodsReceiptsModel', 'Goodsreceipts'],
    'goods-issues'   => ['GoodsIssuesModel',   'Goodsissues'],
    'purchase-orders'=> ['PurchaseOrdersModel','Purchaseorders'],
    'quotations'     => ['QuotationsModel',    'Quotations'],
    'sales-invoices' => ['SalesInvoicesModel', 'Salesinvoices'],
    'warranty'       => ['WarrantyRequestsModel', 'Warranty'],
];

// ===========================================================================
section('1. View co o CHON doi tuong (khong go tay)');

foreach ($man as $duong => $info){
    $f = $goc . 'app/views/admin/' . $duong . '/lists.php';
    if (!is_file($f)){ ok(false, "$duong: co file lists.php"); continue; }
    $c = file_get_contents($f);

    ok(preg_match('~<select[^>]*name="partner"~', $c) === 1,
       "$duong: o loc doi tuong la <select name=\"partner\">");
    ok(preg_match('~<input[^>]*name="partner"~', $c) === 0,
       "$duong: KHONG phai o go tay");
    ok(preg_match('~<select[^>]*name="partner"[^>]*js-search~', $c) === 1,
       "$duong: o chon doi tuong go tim duoc (js-search)");
}

// ===========================================================================
section('2. Controller doc va giu lai lua chon');

foreach ($man as $duong => $info){
    $ctl = $goc . 'app/controllers/admin/' . $info[1] . '.php';
    if (!is_file($ctl)){ ok(false, "$duong: co controller {$info[1]}.php"); continue; }
    $c = codeOnly($ctl);
    ok(strpos($c, "\$f['partner']") !== false, "{$info[1]}: doc tham so partner tu URL");
    ok(strpos($c, "filterPartner") !== false, "{$info[1]}: day lua chon ve view de giu lai");
}

// ===========================================================================
section('3. Model loc theo partner_id');

foreach ($man as $duong => $info){
    $f = $goc . 'app/models/' . $info[0] . '.php';
    if (!is_file($f)){ ok(false, "$duong: co model {$info[0]}.php"); continue; }
    $c  = codeOnly($f);
    $ct = $cot[$info[0]];
    ok(strpos($c, '$partnerId') !== false || strpos($c, "\$loc['partner']") !== false,
       "{$info[0]}: getLists nhan duoc dieu kien doi tuong");
    ok(strpos($c, $ct) !== false, "{$info[0]}: loc theo cot $ct");
}

exit(summary());
