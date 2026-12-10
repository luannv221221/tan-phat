<?php $badge = ['new' => 'warning', 'confirmed' => 'info', 'shipping' => 'primary', 'completed' => 'success', 'cancelled' => 'danger']; ?>
@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif

<?php
/* ======================================================================
   THANH TRÊN — theo mẫu EMB-don-ban.html anh gửi 10/12/2026 ("các nút
   button em sửa thành dạng select cho tất cả các chức năng"), cùng kiểu màn
   Đơn bán (quotations/edit.php).

   Trước đây: hàng 5 nút trạng thái + chân trang Tạo hoá đơn / Xoá đơn. Giờ:
     - Ô CHỌN trạng thái: đúng 5 lựa chọn của 5 nút cũ (Xác nhận, Đang giao,
       Hoàn thành, Hoàn hàng, Huỷ) đi set-status cũ; "Chờ xử lý" chỉ hiện khi
       đơn đang ở đó (nút cũ không có đường quay về). Hoàn thành / Hoàn hàng
       hỏi lại đúng câu cũ vì động tới tồn kho.
     - menu "Thao tác": Tạo hoá đơn bán / Mở hoá đơn, Xoá đơn.
   Đơn web không có bản in nên không có menu In. Controller (setStatus,
   invoice, delete) tự kiểm lại mọi điều kiện — kể cả cờ stock_applied.
   ====================================================================== */
$idDh     = (int) $item['id'];
$quyenSua = route('admin/' . $routeBase . '/edit/' . $idDh) !== false;

$coNut = ['confirmed', 'shipping', 'completed', 'returned', 'cancelled'];
$dsTrangThai = [];
foreach ($statuses as $ma => $nhanTT){
    if ($ma === $item['status'] || in_array($ma, $coNut, true)) $dsTrangThai[$ma] = $nhanTT;
}
$hoiTrangThai = [
    'completed' => 'Hoàn thành đơn này sẽ TRỪ TỒN KHO. Tiếp tục?',
    'returned'  => 'Hoàn hàng sẽ CỘNG TỒN KHO trở lại. Tiếp tục?',
];

$mucHoaDon = null;
if (!empty($invoice)){
    $urlHdDon = route('admin/sales-invoices/edit/' . (int) $invoice['id']);
    if ($urlHdDon !== false){
        $mucHoaDon = ['nhan' => 'Mở hoá đơn ' . $invoice['invoice_no'] . ((int) $invoice['status'] === 1 ? ' (đã ghi sổ)' : ' (nháp)'),
                      'icon' => 'fa-file-invoice', 'url' => $urlHdDon];
    }
} elseif ($quyenSua && route('admin/sales-invoices/add')){
    $mucHoaDon = ['nhan' => 'Tạo hoá đơn bán', 'icon' => 'fa-file-invoice-dollar',
                  'url' => _WEB_URL . '/admin/' . $routeBase . '/invoice/' . $idDh,
                  'hoi' => 'Tạo hoá đơn bán từ đơn này? (ghi sổ hoá đơn sẽ trừ tồn kho & ghi doanh thu)'];
}
$urlXoaDh = route('admin/' . $routeBase . '/delete/' . $idDh);
/* Vạch ngăn chỉ thêm khi có mục Xoá theo sau: menu_thao_tac() bỏ vạch ở đầu
   menu nhưng vẫn vẽ vạch thừa ở cuối nếu sau nó không còn mục nào. */
$mucThaoTac = [
    $mucHoaDon,
    $urlXoaDh !== false ? ['chia' => true] : null,
    $urlXoaDh !== false ? ['nhan' => 'Xoá đơn', 'icon' => 'fa-trash', 'nguy' => true,
                           'url' => $urlXoaDh, 'hoi' => 'Xoá đơn này?'] : null,
];
/* Không có quyền nào trong menu (chỉ được xem) thì khỏi vẽ nút "Thao tác" rỗng */
$coThaoTac = (bool) array_filter($mucThaoTac, function($m){ return !empty($m) && empty($m['chia']); });
?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-shopping-bag mr-2"></i>Đơn <code>{{$item['order_no']}}</code></h3>
        <div class="card-tools">
            <?php if (!empty($invoice)): ?>
            <span class="small text-muted mr-2">Hoá đơn <code><?php echo e($invoice['invoice_no']); ?></code></span>
            <?php endif; ?>
            {!! !empty($reserving) ? '<span class="badge badge-secondary p-2 mr-1" title="Đang giữ tồn cho đơn này"><i class="fas fa-lock mr-1"></i>Đang giữ tồn</span>' : '' !!}<span class="badge badge-{{$badge[$item['status']] ?? 'secondary'}} p-2">{{$statuses[$item['status']] ?? $item['status']}}</span>
        </div>
    </div>
    <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:8px">
        <span class="small text-muted">Trạng thái:</span>
        {!! o_chon_trang_thai($dsTrangThai, $item['status'], _WEB_URL . '/admin/' . $routeBase . '/set-status/' . $idDh . '?status={ma}', [], $quyenSua, $hoiTrangThai) !!}
        @if ($coThaoTac)
        <div class="ml-auto">
            {!! menu_thao_tac('Thao tác', $mucThaoTac, ['kieu' => 'primary', 'phai' => true, 'icon' => 'fa-bolt']) !!}
        </div>
        @endif
    </div>
    {!! !empty($item['stock_applied'])
        ? '<div class="card-body pt-0 pb-2 small text-success"><i class="fas fa-check-circle mr-1"></i>Đơn này ĐÃ trừ tồn kho'
          . (!empty($warehouseName) ? ' tại ' . e($warehouseName) : '') . '.</div>'
        : '' !!}
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card"><div class="hd card-header"><h3 class="card-title">Thông tin khách</h3></div><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-4">Họ tên</dt><dd class="col-sm-8">{{$item['customer_name']}}</dd>
                <dt class="col-sm-4">Điện thoại</dt><dd class="col-sm-8">{{$item['phone']}}</dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{!empty($item['email'])?$item['email']:'—'}}</dd>
                <dt class="col-sm-4">Địa chỉ</dt><dd class="col-sm-8">{{order_full_address($item) !== '' ? order_full_address($item) : '—'}}</dd>
                <dt class="col-sm-4">Thanh toán</dt><dd class="col-sm-8">{{$payments[$item['payment_method']] ?? $item['payment_method']}}</dd>
                <dt class="col-sm-4">Ghi chú</dt><dd class="col-sm-8">{{!empty($item['note'])?$item['note']:'—'}}</dd>
                <dt class="col-sm-4">Ngày đặt</dt><dd class="col-sm-8">{{$item['create_at']}}</dd>
            </dl>
        </div></div>
    </div>
    <div class="col-md-7">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Sản phẩm</h3></div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Sản phẩm</th><th class="text-center">SL</th><th class="text-right">Đơn giá</th><th class="text-right">Thành tiền</th></tr></thead>
                    <tbody>
                    @foreach ($items as $it)
                    <tr>
                        <?php /* NHÃN ĐẶT TRƯỚC — người soạn hàng phải nhìn ra ngay
                                 dòng nào phải đi lấy từ kho tổng về. Số lượng chứ
                                 không phải cái dấu tích: khách đặt 5, kho còn 2 thì
                                 2 cái giao ngay, 3 cái đợi — chỉ một dòng này thôi
                                 đã là hai việc khác nhau. (Migration 000110) */ ?>
                        <td>
                            <code>{{$it['part_code']}}</code> {{$it['part_name']}}
                            @if (!empty($it['preorder_qty']) && (float)$it['preorder_qty'] > 0)
                            <span class="badge badge-warning ml-1" title="Công ty chưa có sẵn lúc khách đặt — phải lấy về">
                                Đặt trước {{rtrim(rtrim(number_format((float)$it['preorder_qty'], 3), '0'), '.')}}
                            </span>
                            @endif
                        </td>
                        <td class="text-center">{{(int)$it['quantity']}}</td>
                        <td class="text-right">{{number_format((float)$it['unit_price'],0,',','.')}}</td>
                        <td class="text-right">{{number_format((float)$it['amount'],0,',','.')}}</td>
                    </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3" class="text-right">Tổng cộng</th><th class="text-right">{{number_format((float)$item['total_amount'],0,',','.')}} ₫</th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card"><div class="card-body">
    <?php /* Tạo hoá đơn bán / Mở hoá đơn / Xoá đơn đã lên menu "Thao tác" ở thanh trên (mẫu EMB 10/12/2026). */ ?>
    <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default">Về danh sách</a>
</div></div>
