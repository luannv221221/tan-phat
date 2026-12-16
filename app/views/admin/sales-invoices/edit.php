<?php
/* Sửa hoá đơn — hai tab Hàng hoá / Dịch vụ, cùng bố cục với màn hình Lập hoá đơn.
   Xem chú thích đầy đủ ở app/views/admin/sales-invoices/add.php. */

$hangJs = $dichVuJs = [];
foreach ($parts as $p){
    $row = [
        'id'    => (int) $p['id'],
        'label' => $p['code'] . ' - ' . $p['name'] . (!empty($p['unit_name']) ? ' (' . $p['unit_name'] . ')' : ''),
        'price' => (int) (!empty($p['sale_price']) ? $p['sale_price'] : $p['price']),
        'img'   => !empty($p['image']) ? _WEB_URL . '/public/assets/uploads/parts/' . $p['image'] : '',
        // VAT XUẤT riêng của mặt hàng (25/11/2026) — null = "theo phiếu". Xem quotations/add.php
        'vat'   => vat_so(isset($p['vat_out']) ? $p['vat_out'] : null),
    ];
    if ($p['item_type'] === PartsModel::LOAI_DICH_VU) $dichVuJs[] = $row;
    else                                              $hangJs[]   = $row;
}

$doiDong = function($tienTo) use ($old){
    $rows = [];
    if (empty($old[$tienTo . 'part']) || !is_array($old[$tienTo . 'part'])) return $rows;
    foreach ($old[$tienTo . 'part'] as $i => $p){
        $rows[] = [
            'part_id' => (int) $p,
            'qty'     => isset($old[$tienTo . 'qty'][$i])   ? $old[$tienTo . 'qty'][$i]   : '',
            'price'   => isset($old[$tienTo . 'price'][$i]) ? $old[$tienTo . 'price'][$i] : '',
            'disc'    => isset($old[$tienTo . 'disc'][$i])  ? $old[$tienTo . 'disc'][$i]  : '',
            'note'    => isset($old[$tienTo . 'note'][$i])  ? $old[$tienTo . 'note'][$i]  : '',
            'vat'     => isset($old[$tienTo . 'vat'][$i])   ? $old[$tienTo . 'vat'][$i]   : '',
        ];
    }
    return $rows;
};

if (!empty($old)){
    $initHang   = $doiDong('line_');
    $initDichVu = $doiDong('sv_');
} else {
    /* Dòng đã lưu: xếp về đúng tab theo item_type. Hoá đơn cũ (lập trước khi có
       tab) chỉ toàn hàng hoá nên vẫn về tab 1. */
    $initHang = $initDichVu = [];
    foreach ($items as $it){
        $row = [
            'part_id' => (int) $it['part_id'],
            'qty'     => rtrim(rtrim((string) $it['quantity'], '0'), '.'),
            'price'   => (int) $it['unit_price'],
            'disc'    => rtrim(rtrim((string) $it['discount_percent'], '0'), '.'),
            'note'    => $it['note'],
            // VAT đã lưu của dòng (25/11/2026) — mở phiếu ra phải thấy đúng mức đó
            'vat'     => vat_so(isset($it['vat_rate']) ? $it['vat_rate'] : null),
        ];
        if (isset($it['item_type']) && $it['item_type'] === PartsModel::LOAI_DICH_VU) $initDichVu[] = $row;
        else                                                                          $initHang[]   = $row;
    }
}

$tabs = [
    ['ma' => 'hang',   'nhan' => 'Hàng hoá', 'cot' => 'Hàng hoá', 'icon' => 'fa-boxes'],
    ['ma' => 'dichvu', 'nhan' => 'Dịch vụ',  'cot' => 'Dịch vụ',  'icon' => 'fa-screwdriver-wrench'],
];

$posted = ((int) $item['status'] === 1);
$sel = function($field, $default = '') use ($old, $item){ return isset($old[$field]) ? $old[$field] : (isset($item[$field]) ? $item[$field] : $default); };
$profit = (float) $item['subtotal'] - (float) $item['cost_amount'];

/* Nhãn thuế suất ở màn hoá đơn đã ghi sổ (25/11/2026): thuế suất nằm ở từng
   dòng — mọi dòng chung một mức thì ghi mức đó, khác nhau thì "nhiều mức".
   `vat_rate` đầu phiếu chỉ còn là mặc định cho dòng, in nó ra là in sai. */
$__mucThue = muc_thue_theo_dong((array) $items, $item['vat_rate']);
$__mucDau  = reset($__mucThue);
$nhanVat   = count($__mucThue) > 1 ? 'nhiều mức'
           : vat_chu($__mucDau ? $__mucDau['rate'] : $item['vat_rate']) . '%';
?>

@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif
@if (!empty($msgCanhBao))
<div class="alert alert-warning alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-triangle mr-1"></i> {{$msgCanhBao}}</div>
@endif

<?php
/* ======================================================================
   THANH TRÊN — theo mẫu EMB-don-ban.html anh gửi 10/12/2026 ("các nút
   button em sửa thành dạng select cho tất cả các chức năng"), cùng kiểu màn
   Đơn bán (quotations/edit.php).

   Trước đây: chân form có Ghi sổ + In + Word + Xoá (nháp), hoặc In + Word +
   Huỷ ghi sổ (đã ghi sổ) — điện thoại rớt mấy dòng. Giờ:
     - Ô CHỌN trạng thái Nháp ↔ Đã ghi sổ: chọn là đi đúng URL nút cũ
       (/post/<id>, /unpost/<id>), hỏi lại đúng câu cũ;
     - menu "In / Xuất file": In / Lưu PDF, Tải Word, Xuất XML HĐĐT — CHUNG
       cho cả nháp lẫn đã ghi sổ (ghi sổ xong mới là lúc in đưa khách);
     - menu "Thao tác": Thu hồi HĐĐT, Xoá. Không làm được vì trạng thái thì
       KHOÁ kèm lý do (không ẩn).
   Khối Hoá đơn điện tử (form phát hành có ô nhập riêng) giữ nguyên bên dưới.
   Controller tự kiểm lại mọi điều kiện (post, unpost, delete, einvoice*):
   khoá ở đây chỉ để nhìn. Quyền: route() false thì bỏ hẳn mục.
   ====================================================================== */
$idHd       = (int) $item['id'];
$quyenSua   = route('admin/' . $routeBase . '/edit/' . $idHd) !== false;
$daPhatHanh = isset($item['einvoice_status']) && $item['einvoice_status'] === 'issued';

$dsTrangThai = [0 => 'Nháp', 1 => 'Đã ghi sổ'];
$urlTrangThai = [1 => _WEB_URL . '/admin/' . $routeBase . '/post/' . $idHd,
                 0 => _WEB_URL . '/admin/' . $routeBase . '/unpost/' . $idHd];
$hoiTrangThai = [1 => 'Ghi sổ hoá đơn này? (lưu trước nếu vừa sửa)',
                 0 => 'Huỷ ghi sổ sẽ hoàn tồn kho. Tiếp tục?'];

$khoaHddt = !$posted ? 'Chưa ghi sổ' : (!$daPhatHanh ? 'Chưa phát hành' : '');
$mucIn = [
    ['nhan' => 'In / Lưu PDF', 'icon' => 'fa-print', 'moi_tab' => true,
     'url' => _WEB_URL.'/admin/'.$routeBase.'/print/'.$item['id'].'?in=1'],
    ['nhan' => 'Tải Word', 'icon' => 'fa-file-word',
     'url' => _WEB_URL.'/admin/'.$routeBase.'/print/'.$item['id'].'?word=1'],
    /* Vạch ngăn chỉ thêm khi có mục theo sau: menu_thao_tac() bỏ vạch ở đầu
       menu nhưng vẫn vẽ vạch thừa ở cuối nếu sau nó không còn mục nào. */
    $quyenSua ? ['chia' => true] : null,
    $quyenSua ? ['nhan' => 'Xuất XML HĐĐT', 'icon' => 'fa-file-code', 'khoa' => $khoaHddt,
                 'url' => _WEB_URL . '/admin/' . $routeBase . '/einvoice-xml/' . $idHd] : null,
];

$urlXoaHd = route('admin/' . $routeBase . '/delete/' . $idHd);
$mucThaoTac = [
    $quyenSua ? ['nhan' => 'Thu hồi HĐĐT', 'icon' => 'fa-undo', 'khoa' => $khoaHddt,
                 'url' => _WEB_URL . '/admin/' . $routeBase . '/einvoice-revoke/' . $idHd,
                 'hoi' => 'Thu hồi HĐĐT này?'] : null,
    $urlXoaHd !== false ? ['chia' => true] : null,
    $urlXoaHd !== false ? ['nhan' => 'Xoá hoá đơn', 'icon' => 'fa-trash', 'nguy' => true,
                           'khoa' => $posted ? 'Đã ghi sổ, huỷ ghi sổ trước' : '',
                           'url' => $urlXoaHd, 'hoi' => 'Xoá hoá đơn nháp này?'] : null,
];
/* Không có quyền nào trong menu (chỉ được xem) thì khỏi vẽ nút "Thao tác" rỗng */
$coThaoTac = (bool) array_filter($mucThaoTac, function($m){ return !empty($m) && empty($m['chia']); });
?>
<div class="card {{$posted?'card-outline card-primary':'card-outline card-secondary'}}">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-file-invoice mr-2"></i>Hoá đơn <code>{{$item['invoice_no']}}</code></h3>
        <div class="card-tools">
            {!! $posted ? '<span class="badge badge-primary p-2">Đã ghi sổ</span>' : '<span class="badge badge-secondary p-2">Nháp</span>' !!}
        </div>
    </div>
    <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:8px">
        <span class="small text-muted">Trạng thái:</span>
        {!! o_chon_trang_thai($dsTrangThai, $posted ? 1 : 0, '', [], $quyenSua, $hoiTrangThai, $urlTrangThai) !!}
        {!! menu_thao_tac('In / Xuất file', $mucIn, ['icon' => 'fa-print']) !!}
        @if ($coThaoTac)
        <div class="ml-auto">
            {!! menu_thao_tac('Thao tác', $mucThaoTac, ['kieu' => 'primary', 'phai' => true, 'icon' => 'fa-bolt']) !!}
        </div>
        @endif
    </div>
    <?php
    /* TỪ BÁO GIÁ NÀO RA — trước đây chỉ có một câu chữ nằm trong ô ghi chú,
       đọc được mà không bấm sang được. Chỉ hiện khi còn quyền xem báo giá. */
    $bgCua  = !empty($baoGia) ? $baoGia : null;
    $urlBg  = !empty($bgCua) ? route('admin/quotations/edit/' . (int) $bgCua['id']) : false;
    ?>
    <?php if (!empty($bgCua)): ?>
    <div class="card-body py-2 border-top">
        <span class="small text-muted mr-2"><i class="fas fa-file-invoice-dollar mr-1"></i> Lập từ đơn bán</span>
        <?php if ($urlBg !== false): ?>
        <a href="<?php echo e($urlBg); ?>" class="btn btn-sm btn-outline-primary"><?php echo e($bgCua['quote_no']); ?></a>
        <?php else: ?>
        <code><?php echo e($bgCua['quote_no']); ?></code>
        <?php endif; ?>
        <?php if (!empty($phieuXuatDon)): ?>
        <span class="small text-muted ml-2">
            · đơn đã xuất kho qua <?php echo e(implode(', ', array_column($phieuXuatDon, 'issue_no'))); ?> —
            ghi sổ hoá đơn chỉ trừ kho phần chưa xuất, giá vốn phần đã xuất lấy theo phiếu.
        </span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

@if ($posted)
    <div class="card"><div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Ngày</dt><dd class="col-sm-9">{{$item['invoice_date']}}</dd>
            <dt class="col-sm-3">Khách hàng</dt><dd class="col-sm-9">{{!empty($item['customer_name'])?$item['customer_name']:'Khách vãng lai'}}</dd>
            <dt class="col-sm-3">Kho xuất</dt><dd class="col-sm-9">{{!empty($item['warehouse_name']) ? $item['warehouse_name'] : '—'}}</dd>
            <dt class="col-sm-3">Doanh thu chưa thuế</dt><dd class="col-sm-9">{{number_format((float)$item['subtotal'],0,',','.')}} ₫</dd>
            <dt class="col-sm-3">Thuế GTGT ({{$nhanVat}})</dt><dd class="col-sm-9">{{number_format((float)$item['tax_amount'],0,',','.')}} ₫</dd>
            <dt class="col-sm-3">Tổng thanh toán</dt><dd class="col-sm-9 font-weight-bold">{{number_format((float)$item['total_amount'],0,',','.')}} ₫</dd>
            <dt class="col-sm-3">Giá vốn</dt><dd class="col-sm-9">{{number_format((float)$item['cost_amount'],0,',','.')}} ₫</dd>
            <dt class="col-sm-3">Lãi gộp</dt><dd class="col-sm-9 font-weight-bold {{$profit>=0?'text-success':'text-danger'}}">{{number_format($profit,0,',','.')}} ₫</dd>
        </dl>
    </div></div>

    <div class="card card-outline card-info">
        <div class="card-header"><h3 class="card-title">Dòng hàng đã bán</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm mb-0">
                <thead><tr><th>Hàng hoá</th><th class="text-right">SL</th><th class="text-right">Đơn giá</th><th class="text-right">CK %</th><th class="text-right">Thành tiền</th><th class="text-right">VAT %</th><th class="text-right">Giá vốn/đv</th></tr></thead>
                <tbody>
                @foreach ($items as $it)
                <tr>
                    <td><code>{{$it['part_code']}}</code> {{$it['part_name']}}</td>
                    <td class="text-right">{{rtrim(rtrim(number_format((float)$it['quantity'],3,',','.'),'0'),',')}} {{$it['unit_name']}}</td>
                    <td class="text-right">{{number_format((float)$it['unit_price'],0,',','.')}}</td>
                    <td class="text-right">{{(float)$it['discount_percent']>0?rtrim(rtrim(number_format((float)$it['discount_percent'],2,'.',''),'0'),'.').'%':'—'}}</td>
                    <td class="text-right">{{number_format((float)$it['amount'],0,',','.')}}</td>
                    <td class="text-right">{{vat_chu($it['vat_rate'])}}%</td>
                    <td class="text-right text-muted">{{number_format((float)$it['unit_cost'],0,',','.')}}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-outline card-warning">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-file-code mr-2"></i>Hoá đơn điện tử</h3>
            <div class="card-tools">{!! $item['einvoice_status']==='issued' ? '<span class="badge badge-success p-2">Đã phát hành</span>' : '<span class="badge badge-secondary p-2">Chưa phát hành</span>' !!}</div>
        </div>
        <div class="card-body">
        @if ($item['einvoice_status']==='issued')
            <dl class="row mb-2">
                <dt class="col-sm-3">Ký hiệu</dt><dd class="col-sm-9"><code>{{$item['einvoice_serial']}}</code></dd>
                <dt class="col-sm-3">Mẫu số</dt><dd class="col-sm-9">{{$item['einvoice_form']}}</dd>
                <dt class="col-sm-3">Số hoá đơn</dt><dd class="col-sm-9"><b>{{$item['einvoice_no']}}</b></dd>
                <dt class="col-sm-3">Ngày phát hành</dt><dd class="col-sm-9">{{$item['einvoice_issued_at']}}</dd>
            </dl>
            <?php /* Hai nút Xuất XML + Thu hồi đã lên thanh trên (mẫu EMB 10/12/2026):
                     "Xuất XML HĐĐT" ở menu In / Xuất file, "Thu hồi HĐĐT" ở menu Thao tác.
                     Form phát hành (có ô nhập) vẫn ở nguyên khối này. */ ?>
            <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Tải XML ở menu <b>In / Xuất file</b>, thu hồi ở menu <b>Thao tác</b> phía trên. XML theo cấu trúc tham khảo (TT78/NĐ123) để nộp phần mềm HĐĐT. Hệ thống không nối trực tiếp nhà cung cấp HĐĐT.</p>
        @else
            @if (route('admin/'.$routeBase.'/edit/'.$item['id']))
            <form action="{{_WEB_URL.'/admin/'.$routeBase.'/einvoice/'.$item['id']}}" method="post" class="form-row align-items-end">
                <?php echo csrf_field(); ?>
                <div class="form-group col-md-3"><label class="small mb-1">Ký hiệu</label><input type="text" name="einvoice_serial" class="form-control form-control-sm" value="{{$eiDefaults['serial']}}"/></div>
                <div class="form-group col-md-2"><label class="small mb-1">Mẫu số</label><input type="text" name="einvoice_form" class="form-control form-control-sm" value="{{$eiDefaults['form']}}"/></div>
                <div class="form-group col-md-3"><label class="small mb-1">Số hoá đơn</label><input type="text" name="einvoice_no" class="form-control form-control-sm" value="{{$eiDefaults['nextNo']}}"/></div>
                <div class="form-group col-md-3"><button class="btn btn-sm btn-warning"><i class="fas fa-stamp mr-1"></i> Phát hành HĐĐT</button></div>
            </form>
            <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Phát hành để gán số hoá đơn điện tử rồi xuất XML nộp phần mềm HĐĐT.</p>
            @else
            <p class="text-muted mb-0">Bạn không có quyền phát hành HĐĐT.</p>
            @endif
        @endif
        </div>
    </div>

    <div class="card"><div class="card-body">
        <?php /* In / Word / Huỷ ghi sổ đã lên thanh trên (mẫu EMB 10/12/2026):
                 Huỷ ghi sổ = chọn "Nháp" ở ô Trạng thái. */ ?>
        <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Về danh sách</a>
    </div></div>
@else
    <form action="{{_WEB_URL.'/admin/'.$routeBase.'/edit/'.$item['id']}}" method="post">
        <?php echo csrf_field(); ?>
        <div class="card"><div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Ngày <span class="text-danger">*</span></label>
                    <input type="date" name="invoice_date" class="form-control" value="{{$sel('invoice_date')}}"/>
                    {!! !empty($errors['invoice_date'])?'<small class="text-danger">'.e($errors['invoice_date']).'</small>':false !!}
                </div>
                <div class="form-group col-md-5">
                    <label>Kho xuất</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">— Không cần (hoá đơn chỉ có dịch vụ) —</option>
                        @foreach ($warehouses as $w)
                        <option value="{{$w['id']}}" {{$sel('warehouse_id')==$w['id']?'selected':''}}>{{$w['code'].' - '.$w['name']}}</option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">Có dòng hàng hoá thì bắt buộc chọn; toàn dịch vụ thì để trống.</small>
                    {!! !empty($errors['warehouse_id'])?'<small class="text-danger">'.e($errors['warehouse_id']).'</small>':false !!}
                </div>
                <div class="form-group col-md-2">
                    <?php /* "VAT mặc định cho dòng" (25/11/2026) — xem sales-invoices/add.php */ ?>
                    <label>VAT mặc định cho dòng (%)</label>
                    {!! o_chon_vat('vat_rate', $sel('vat_rate', '10'), ['id' => 'vat_rate', 'class' => 'form-control']) !!}
                </div>
            </div>
            <div class="form-row" data-xe-khach="customer_id" data-url="<?php echo _WEB_URL; ?>/admin/vehicles">
                <div class="form-group col-md-4">
                    <label>Khách hàng</label>
                    <div class="input-group">
                        <select name="customer_id" class="form-control js-search" data-placeholder="Gõ tên hoặc mã để tìm...">
                            <option value="">— Chọn / vãng lai —</option>
                            @foreach ($partners as $pn)
                            <option value="{{$pn['id']}}" {{$sel('customer_id')==$pn['id']?'selected':''}}>{{$pn['code'].' - '.$pn['name']}}</option>
                            @endforeach
                        </select>
                        <div class="input-group-append">{!! nut_them_khach('customer_id') !!}</div>
                    </div>
                    <script src="{{asset('public/assets/js/them-khach-nhanh.js')}}"></script>
                </div>

                <?php /* XE CỦA PHIẾU — xem chú thích ở add.php */ ?>
                <div class="form-group col-md-4">
                    <label>Biển số xe</label>
                    <div class="input-group js-xe-cum d-none">
                        <select class="form-control js-xe-list"></select>
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary js-xe-them d-none"
                                    title="Khai xe mới cho khách này"><i class="fas fa-plus"></i></button>
                        </div>
                    </div>
                    <input type="text" name="bien_so" class="form-control text-uppercase js-xe-go"
                           placeholder="VD: 40G-474.89" value="{{$sel('bien_so')}}"/>
                    <small class="form-text text-muted js-xe-nhac">Gõ kiểu nào cũng được — hệ thống tự chuẩn hoá để tra cứu.</small>
                </div>
                <div class="form-group col-md-3">
                    <label>Số km vào</label>
                    <input type="text" name="so_km" class="form-control text-right"
                           placeholder="VD: 100.000" value="{{$sel('so_km')}}"/>
                    <small class="form-text text-muted js-xe-km">Gõ số km đọc trên đồng hồ lúc xe vào.</small>
                </div>
            </div>
            <script src="{{asset('public/assets/js/xe-danh-muc.js')}}"></script>
            <script src="{{asset('public/assets/js/them-nhanh.js')}}"></script>
            <script src="{{asset('public/assets/js/xe-cua-khach.js')}}"></script>
        </div></div>

        <div class="card card-outline card-info">
            <div class="card-header p-0 pt-1 border-bottom-0">
                <ul class="nav nav-tabs" id="line-tabs">
                    <?php foreach ($tabs as $i => $t): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $i === 0 ? 'active' : ''; ?>" href="#"
                           data-pane="<?php echo e($t['ma']); ?>">
                            <i class="fas <?php echo e($t['icon']); ?> mr-1"></i><?php echo e($t['nhan']); ?>
                            <span class="badge badge-secondary ml-1" id="dem-<?php echo e($t['ma']); ?>">0</span>
                        </a>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <?php foreach ($tabs as $i => $t): ?>
            <div class="pane-dong" id="pane-<?php echo e($t['ma']); ?>" <?php echo $i === 0 ? '' : 'style="display:none"'; ?>>
                <?php if ($t['ma'] === 'hang'): ?>
                <div class="alert alert-warning mb-0 rounded-0" id="canh-bao-kho" style="display:none">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Chưa chọn <b>Kho xuất</b> nên không thêm được dòng hàng hoá — ghi sổ sẽ không biết trừ tồn ở kho nào.
                    Chọn kho ở trên, hoặc chuyển sang tab <b>Dịch vụ</b> nếu hoá đơn này chỉ có công thợ.
                </div>
                <?php endif; ?>
                <div class="card-body py-2 border-bottom text-right">
                    <button type="button" class="btn btn-sm btn-info" id="add-<?php echo e($t['ma']); ?>">
                        <i class="fas fa-plus mr-1"></i> Thêm dòng <?php echo e(mb_strtolower($t['nhan'], 'UTF-8')); ?>
                    </button>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm mb-0 bang-dong-hang">
                        <thead><tr>
                            <?php /* Cột "VAT %" (25/11/2026) đứng SAU "Thành tiền" (tiền chưa
                                     thuế); các hàng tổng trải 3 ô cuối thay vì 2. */ ?>
                            <th style="width:28%"><?php echo e($t['cot']); ?></th>
                            <th style="width:9%" class="text-right">Số lượng</th>
                            <th style="width:13%" class="text-right">Đơn giá bán</th>
                            <th style="width:8%" class="text-right">CK %</th>
                            <th style="width:13%" class="text-right">Thành tiền</th>
                            <th style="width:11%" class="text-right">VAT %</th>
                            <th>Ghi chú</th>
                            <th style="width:44px"></th>
                        </tr></thead>
                        <tbody id="lines-<?php echo e($t['ma']); ?>"></tbody>
                        <tfoot>
                            <tr><th colspan="4" class="text-right font-weight-normal">Tiền hàng hoá</th>
                                <th class="text-right font-weight-normal"><span class="js-tong-hang">0</span> ₫</th>
                                <th colspan="3"></th></tr>
                            <tr><th colspan="4" class="text-right font-weight-normal">Tiền dịch vụ</th>
                                <th class="text-right font-weight-normal"><span class="js-tong-dichvu">0</span> ₫</th>
                                <th colspan="3"></th></tr>
                            <tr><th colspan="4" class="text-right">Cộng chưa thuế</th>
                                <th class="text-right"><span class="js-sub-total">0</span> ₫</th>
                                <th colspan="3"></th></tr>
                            <tr><th colspan="4" class="text-right">Thuế GTGT</th>
                                <th class="text-right"><span class="js-tax-total">0</span> ₫</th>
                                <th colspan="3"></th></tr>
                            <tr><th colspan="4" class="text-right">Tổng thanh toán</th>
                                <th class="text-right text-danger"><span class="js-grand-total">0</span> ₫</th>
                                <th colspan="3"></th></tr>
                        </tfoot>
                    </table>
                </div>
                <?php /* TỔNG TRÊN MÀN HẸP (13/12/2026) — như Đơn bán: <tfoot> chạy theo lưới cột nên
                         trên điện thoại nhãn tổng nằm ngoài vùng 333px nhìn thấy, dưới bảng chỉ còn
                         mấy dòng trống. Khối này ở NGOÀI khung cuộn, CSS bật / tắt (admin-theme.css
                         mục 17). Cùng class .js-* nên recompute() ghi luôn, không phải nguồn số thứ hai. */ ?>
                <div class="card-body py-2 tong-man-hep">
                    <div><span>Tiền hàng hoá</span><span><span class="js-tong-hang">0</span> ₫</span></div>
                    <div><span>Tiền dịch vụ</span><span><span class="js-tong-dichvu">0</span> ₫</span></div>
                    <div><span>Cộng chưa thuế</span><span><span class="js-sub-total">0</span> ₫</span></div>
                    <div><span>Thuế GTGT</span><span><span class="js-tax-total">0</span> ₫</span></div>
                    <div class="tong-man-hep__cuoi"><span>Tổng thanh toán</span><span class="text-danger"><span class="js-grand-total">0</span> ₫</span></div>
                </div>
            </div>
            <?php endforeach; ?>
            {!! !empty($errors['lines'])?'<div class="card-body py-2"><small class="text-danger">'.e($errors['lines']).'</small></div>':false !!}
        </div>

        <div class="card"><div class="card-body">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu</button>
            <?php /* Ghi sổ / In / Word / Xoá đã lên thanh trên (mẫu EMB 10/12/2026):
                     Ghi sổ = chọn "Đã ghi sổ" ở ô Trạng thái. */ ?>
            <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default">Về danh sách</a>
        </div></div>
    </form>

    <script>
    (function () {
        var DU_LIEU = {
            hang:   {!! json_encode($hangJs, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!},
            dichvu: {!! json_encode($dichVuJs, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!}
        };
        var BAN_DAU = {
            hang:   {!! json_encode($initHang, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!},
            dichvu: {!! json_encode($initDichVu, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!}
        };
        var DISC = {!! json_encode((object)$partnerDiscounts, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};

        /* GIÁ BÁN THEO LOẠI KHÁCH — khách chốt 11/11/2026.
           NHOM_KH: khách nào thuộc nhóm nào.  GIA_NHOM: nhóm nào bán mã nào bao nhiêu.
           Mang sẵn cả bảng xuống đây chứ không hỏi lại máy chủ mỗi lần đổi khách:
           đổi khách là lúc đang nhập liệu, chèn một vòng chờ mạng vào đó là thấy giật. */
        var NHOM_KH  = {!! json_encode((object)$partnerGroups, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};
        var GIA_NHOM = {!! json_encode((object)$giaTheoNhom,  JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};

        var vatEl   = document.getElementById('vat_rate');
        var custSel = document.querySelector('select[name="customer_id"]');
        var whEl    = document.querySelector('select[name="warehouse_id"]');

    /* VAT TỪNG DÒNG (khách 25/11/2026: "VAT nhập, VAT xuất ... các phiếu thêm
       trường này"). Danh sách mức lấy từ muc_vat() — cùng nguồn với chốt máy
       chủ, nên ô chọn không bao giờ có mức máy chủ từ chối. Ô đầu phiếu
       (vatEl) giờ là "VAT mặc định cho dòng". */
    var MUC_VAT = {!! json_encode(muc_vat_js(), JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};
    /* VAT XUẤT riêng của mặt hàng đang chọn ở dòng (data-vat), hoặc null nếu
       mặt hàng chưa khai -> dòng theo VAT mặc định đầu phiếu. */
    function vatCuaHang(sel){
        var o = sel.options[sel.selectedIndex];
        var v = o ? o.getAttribute('data-vat') : null;
        return (v === null || v === '') ? null : v;
    }
    /* Đặt ô VAT của dòng về mức giaTri; mức lạ thì về VAT mặc định đầu phiếu. */
    function datVat(s, giaTri){
        var f = parseFloat(giaTri), khop = false;
        Array.prototype.forEach.call(s.options, function (o){
            if (!khop && parseFloat(o.value) === f){ s.value = o.value; khop = true; }
        });
        if (!khop) s.value = vatEl.value;
    }
    function oVat(ten, giaTri){
        var s = document.createElement('select');
        s.name = ten;
        s.className = 'form-control form-control-sm o-vat';
        MUC_VAT.forEach(function (m){
            var o = document.createElement('option');
            o.value = m.v; o.textContent = m.n;
            s.appendChild(o);
        });
        datVat(s, giaTri);
        return s;
    }

        function fmt(n){ return (n || 0).toLocaleString('vi-VN'); }
        function num(v){ return parseFloat(String(v || '').replace(/[^\d.]/g, '')) || 0; }
        function money(v){ return parseInt(String(v || '').replace(/[^\d]/g, ''), 10) || 0; }
        function groupDisc(){ var v = custSel ? custSel.value : ''; return (v && DISC[v] != null) ? parseFloat(DISC[v]) : 0; }

        /* Giá bán của mặt hàng cho LOẠI KHÁCH đang chọn, hoặc null.
           null có ba nghĩa, và cả ba đều phải dẫn tới "giữ nguyên giá niêm yết":
             - chưa chọn khách
             - khách chưa được gán nhóm
             - mã này chưa có trong bảng giá (chưa từng nhập kho nên chưa có giá vốn)
           Trả 0 thay vì null là mọi dòng về 0 đồng mà không có gì báo. */
        function giaNhom(partId){
            var kh = custSel ? custSel.value : '';
            if (!kh) return null;
            var nh = NHOM_KH[kh];
            if (!nh) return null;
            var bang = GIA_NHOM[nh];
            if (!bang) return null;
            var g = bang[partId];
            return (g != null && g > 0) ? Math.round(g) : null;
        }
        function coKho(){ return !!(whEl && whEl.value !== ''); }

        var bang = {};

        // Khối tổng vẽ ở cả hai tab nên phải ghi vào MỌI ô cùng tên, không phải một ô.
        function dat(ten, giaTri){
            document.querySelectorAll('.js-' + ten).forEach(function (e){ e.textContent = giaTri; });
        }

        function recompute(){
            var tHang   = bang.hang.tong();
            var tDichVu = bang.dichvu.tong();
            var sub     = tHang + tDichVu;
            // Thuế = TỔNG thuế từng dòng (25/11/2026), không còn là VAT đầu phiếu x tổng
        var tax     = bang.hang.thue() + bang.dichvu.thue();

            dat('tong-hang',   fmt(tHang));
            dat('tong-dichvu', fmt(tDichVu));
            dat('sub-total',   fmt(sub));
            dat('tax-total',   fmt(tax));
            dat('grand-total', fmt(sub + tax));

            document.getElementById('dem-hang').textContent   = bang.hang.dem();
            document.getElementById('dem-dichvu').textContent = bang.dichvu.dem();
        }

        function taoBang(ma, tienTo, DS, nhanTrong){
            var tbody = document.getElementById('lines-' + ma);

            function partSelect(selected){
                var s = document.createElement('select');
                s.name = tienTo + 'part[]';
                s.className = 'form-control form-control-sm part-sel js-search';
                s.setAttribute('data-placeholder', nhanTrong);
                napOption(s, selected);
                return s;
            }

            /* Nạp danh sách cho MỘT ô chọn.

               TRƯỚC 13/11/2026 hàm này BỎ những mặt hàng đã có ở dòng khác (khách 19/08:
               "chọn PT-0008 ở một dòng rồi vẫn chọn lại được ở dòng dưới"). Nay mặt hàng
               KHÔNG bị lọc nữa: chọn lại một mặt hàng đã có thì gopNeuTrung() cộng vào số
               lượng của dòng đó — xem ngay dưới. Cùng đích (không có hai dòng trùng), nhưng
               người dùng không phải đi tìm dòng cũ rồi tự sửa số lượng.

               GIỮ LẠI mặt hàng chính dòng này đang chọn, kể cả khi nó không có trong nguồn
               đang hiện: phiếu lập trước khi có luật này có thể đã có dòng trùng (HD-000005
               đang có 2 dòng PT-0006). Mở phiếu cũ ra KHÔNG bị dồn dòng sau lưng — dòng dựng
               từ dữ liệu đã lưu không đi qua sự kiện change nên gopNeuTrung không chạy.

               Ô tìm kiếm phủ bên trên đọc thẳng select.options mỗi lần gõ, nên sửa
               ở đây là nó tự theo, không phải đụng gì thêm. */
            function napOption(sel, dangChon){
                if (dangChon === undefined) dangChon = sel.value;


                sel.textContent = '';
                var o0 = document.createElement('option');
                o0.value = ''; o0.textContent = nhanTrong; sel.appendChild(o0);

                DS.forEach(function (op){
                    var o = document.createElement('option');
                    o.value = op.id; o.textContent = op.label; o.setAttribute('data-price', op.price);
                if (op.vat !== null && op.vat !== undefined) o.setAttribute('data-vat', op.vat);
                    if (op.img) o.setAttribute('data-img', op.img);
                    if (String(op.id) === String(dangChon)) o.selected = true;
                    sel.appendChild(o);
                });
            }

            // Đổi/xoá một dòng là danh sách của MỌI dòng khác đều đổi theo
            function napLaiTatCa(){
                tbody.querySelectorAll('.line-row select.part-sel').forEach(function (s){ napOption(s); });
            }

            // Hết hàng để chọn thì thôi đẻ dòng trống, không thì ra một dòng rỗng
            // mà mở danh sách ra chẳng có gì.
            function conHangDeChon(){
                var dung = {};
                tbody.querySelectorAll('.line-row select.part-sel').forEach(function (s){ if (s.value) dung[s.value] = true; });
                return DS.some(function (op){ return !dung[op.id]; });
            }
            function td(child, cls){ var t = document.createElement('td'); if (cls) t.className = cls; if (child) t.appendChild(child); return t; }
            function inp(name, cls, val){ var i = document.createElement('input'); i.type = 'text'; i.name = name; i.className = 'form-control form-control-sm ' + cls; i.value = (val === 0 || val) ? val : ''; return i; }

            /* CHỌN TRÙNG MỘT MẶT HÀNG -> CỘNG VÀO SỐ LƯỢNG DÒNG ĐÃ CÓ, KHÔNG ĐẺ DÒNG THỨ HAI.

               Khách 13/11/2026 nói về Đơn mua ("chọn 2 sản phẩm giống nhau phải tăng số
               lượng đấy chứ lại thành 2 dòng"), anh chốt làm luôn cho đơn bán / hoá đơn.

               Dòng vừa chọn (tr) là dòng BỊ GỘP: số lượng của nó cộng vào dòng cũ rồi nó
               biến mất. Giá, chiết khấu, ghi chú giữ của dòng cũ — người dùng đã chỉnh chúng
               ở dòng đó. Nếu dòng vừa chọn là dòng trống cuối bảng thì đẻ lại một dòng trống
               mới, để người dùng nhập tiếp không phải bấm "Thêm dòng".

               Trả true nếu đã gộp (dòng này không còn nữa, handler phải dừng ngay). */
            function gopNeuTrung(tr, sel){
                if (!sel.value) return false;
                var dongCu = null, thuTu = 0, i = 0;
                tbody.querySelectorAll('.line-row').forEach(function (r){
                    i++;
                    if (r === tr || dongCu) return;
                    var s = r.querySelector('select.part-sel');
                    if (s && s.value === sel.value){ dongCu = r; thuTu = i; }
                });
                if (!dongCu) return false;

                var qCu = dongCu.querySelector('.qty'), qMoi = tr.querySelector('.qty');
                var them = num(qMoi && qMoi.value) || 1;
                var nay  = Math.round((num(qCu.value) + them) * 1000) / 1000;
                qCu.value = String(nay);

                var ten = sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].textContent : '';
                var laDongCuoi = (tr === tbody.lastElementChild);
                tr.remove();
                if (laDongCuoi && conHangDeChon()) addRow();
                recompute();

                dongCu.style.transition = 'background-color .3s';
                dongCu.style.backgroundColor = '#fff3cd';
                setTimeout(function (){ dongCu.style.backgroundColor = ''; }, 2200);
                if (dongCu.scrollIntoView) dongCu.scrollIntoView({ block: 'nearest' });

                var khung = tbody.closest('.table-responsive') || tbody.parentNode;
                var bao = khung.previousElementSibling;
                if (!bao || !bao.classList.contains('bao-gop')){
                    bao = document.createElement('div');
                    bao.className = 'alert alert-info py-2 px-3 mb-0 small bao-gop';
                    bao.setAttribute('role', 'status');
                    khung.parentNode.insertBefore(bao, khung);
                }
                bao.textContent = ten + ' đã có ở dòng ' + thuTu + ' — đã cộng thêm ' + them + ' vào số lượng (nay là ' + nay + ').';
                bao.style.display = 'block';
                clearTimeout(bao.__an);
                bao.__an = setTimeout(function (){ bao.style.display = 'none'; }, 6000);
                return true;
            }

            function addRow(data){
                data = data || {};
                var tr = document.createElement('tr'); tr.className = 'line-row';
                var sel = partSelect(data.part_id);
                var price = oTien(inp(tienTo + 'price[]', 'price text-right', data.price));

                sel.addEventListener('change', function (){
                    if (gopNeuTrung(tr, sel)) return;   // đã cộng vào dòng cũ, dòng này không còn
                    var o = sel.options[sel.selectedIndex];
                    var p = o ? o.getAttribute('data-price') : 0;
                    /* Đổi mặt hàng thì giá PHẢI đi theo mặt hàng mới.

                       Bản cũ là `if (p && !money(price.value))` — chỉ điền khi ô giá
                       đang trống, với ý "đừng đè giá người dùng tự gõ". Nhưng nó
                       không phân biệt được giá người dùng gõ với giá do CHÍNH NÓ
                       vừa điền cho mặt hàng TRƯỚC ĐÓ. Hậu quả: chọn Ắc quy
                       (1.380.000) rồi đổi dòng đó sang Bugi thì giá vẫn nằm nguyên
                       1.380.000 — hoá đơn lưu sai giá mà không có gì báo.
                       Đã xảy ra thật trên HD-000006.

                       Chọn mặt hàng là hành động rõ ràng, giá theo đó là đúng.
                       Muốn giá riêng thì gõ đè sau khi đã chọn xong hàng. Mở phiếu
                       cũ ra sửa KHÔNG bị ảnh hưởng: dòng cũ dựng thẳng từ dữ liệu
                       đã lưu, không đi qua sự kiện change này. */
                    /* GIÁ CỦA LOẠI KHÁCH ĐI TRƯỚC giá niêm yết (khách 11/11/2026).
                       Khách chưa chọn / chưa có nhóm / mã chưa có giá vốn thì
                       giaNhom() trả null và dòng này giữ nguyên nếp cũ. */
                    var gn = sel.value ? giaNhom(sel.value) : null;
                    if (gn != null)   price.value = gn;
                    else if (p)       price.value = p;
                    // Mặt hàng vừa đổi -> mọi ô chọn khác phải bỏ/thêm nó lại
                    napLaiTatCa();
                    recompute();
                    // Chọn xong ở dòng CUỐI thì tự đẻ dòng trống kế tiếp — xem giải
                    // thích đầy đủ ở quotations/add.php.
                    if (sel.value && tr === tbody.lastElementChild && conHangDeChon()) addRow();
                });
                tr.appendChild(td(sel));

                var q = inp(tienTo + 'qty[]', 'qty text-right', data.qty); soLuong(q);
                q.addEventListener('input', recompute); tr.appendChild(td(q));

                price.addEventListener('input', recompute); tr.appendChild(td(price));

                var discVal = (data.disc === 0 || data.disc) ? data.disc : '';
                if (discVal === '' || discVal == null){ var gd = groupDisc(); if (gd > 0) discVal = gd; }
                var disc = oPhanTram(inp(tienTo + 'disc[]', 'disc text-right', discVal));
                disc.addEventListener('input', recompute); tr.appendChild(td(disc));

                var amtTd = document.createElement('td'); amtTd.className = 'text-right align-middle';
                var amtSpan = document.createElement('span'); amtSpan.className = 'amt'; amtSpan.textContent = '0';
                amtTd.appendChild(amtSpan); tr.appendChild(amtTd);
            /* VAT % CỦA DÒNG: dòng đã lưu / chép mang mức của nó; dòng mới lấy
               VAT xuất của mặt hàng, chưa khai thì VAT mặc định đầu phiếu. */
            var vat = oVat(tienTo + 'vat[]', (data.vat === 0 || data.vat) ? data.vat
                           : (vatCuaHang(sel) !== null ? vatCuaHang(sel) : vatEl.value));
            vat.addEventListener('change', recompute);
            tr.appendChild(td(vat));
            /* Chọn / đổi mặt hàng thì VAT dòng đi theo mặt hàng mới — như giá.
               Chạy SAU handler chọn hàng ở trên; dòng vừa bị gộp vào dòng cũ
               (gopNeuTrung) thì đã rời bảng, bỏ qua. */
            sel.addEventListener('change', function (){
                if (!tr.parentNode) return;
                var vh = vatCuaHang(sel);
                datVat(vat, vh !== null ? vh : vatEl.value);
                recompute();
            });

                tr.appendChild(td(inp(tienTo + 'note[]', '', data.note)));

                var rm = document.createElement('button'); rm.type = 'button';
                rm.className = 'btn btn-sm btn-outline-danger rm-row'; rm.innerHTML = '&times;';
                tr.appendChild(td(rm, 'text-center'));

                tbody.appendChild(tr); recompute();
            }

        /* Tổng thuế của bảng — tong() tính luôn trong cùng một vòng. */
        var thueBang = 0;
        function thue(){ return thueBang; }

        /* ĐỔI VAT MẶC ĐỊNH ĐẦU PHIẾU: dòng nào mặt hàng CHƯA khai VAT xuất (hoặc
           chưa chọn hàng) thì theo mức mới; dòng có VAT riêng của mặt hàng giữ
           nguyên — đúng như lúc chọn hàng. */
        function theoMacDinh(){
            tbody.querySelectorAll('.line-row').forEach(function (r){
                var s = r.querySelector('select.part-sel'), v = r.querySelector('select.o-vat');
                if (!v) return;
                if (s && s.value && vatCuaHang(s) !== null) return;
                datVat(v, vatEl.value);
            });
        }

            function tong(){
                var s = 0; thueBang = 0;
                tbody.querySelectorAll('.line-row').forEach(function (r){
                    var d = num(r.querySelector('.disc').value); if (d < 0) d = 0; if (d > 100) d = 100;
                    var amt = Math.round(num(r.querySelector('.qty').value) * money(r.querySelector('.price').value) * (1 - d / 100));
                    r.querySelector('.amt').textContent = fmt(amt); s += amt;
                /* Thuế TỪNG DÒNG, làm tròn từng dòng rồi mới cộng — đúng cách máy chủ
                   làm (thue_dong()), để màn hình và CSDL không lệch nhau vài đồng. */
                var oV = r.querySelector('select.o-vat');
                thueBang += Math.round(amt * (oV ? num(oV.value) : 0) / 100);
                });
                return s;
            }

            /* Chỉ đếm dòng ĐÃ chọn mặt hàng. 'select.part-sel' chứ không phải
               '.part-sel': ô tìm kiếm phủ lên trên chép nguyên className của select
               nên cũng mang class đó — bỏ 'select.' đi là mỗi dòng đếm thành hai. */
            function dem(){
                var n = 0;
                tbody.querySelectorAll('.line-row select.part-sel').forEach(function (s){ if (s.value) n++; });
                return n;
            }

            document.getElementById('add-' + ma).addEventListener('click', function (){ addRow(); });
            tbody.addEventListener('click', function (e){
                if (e.target && e.target.classList.contains('rm-row')){
                    var r = e.target.closest('.line-row'); if (r) r.remove(); napLaiTatCa(); recompute();
                }
            });

            return { addRow: addRow, tong: tong, thue: thue, theoMacDinh: theoMacDinh, dem: dem, tbody: tbody };
        }

        bang.hang   = taoBang('hang',   'line_', DU_LIEU.hang,   '— Chọn hàng hoá —');
        bang.dichvu = taoBang('dichvu', 'sv_',   DU_LIEU.dichvu, '— Chọn dịch vụ —');

        /* Chưa chọn kho -> chặn THÊM dòng hàng hoá và nói rõ lý do.

           CỐ Ý KHÔNG disable các ô của dòng đã nhập. Ô disabled thì trình duyệt
           KHÔNG gửi lên — đo được: nhập 1 dòng hàng rồi bỏ kho đi, form gửi lên
           0 dòng hàng hoá. Hoá đơn sẽ lưu êm ru và mất hàng, mà chốt "có hàng thì
           phải có kho" phía máy chủ cũng không kêu vì nó có thấy dòng nào đâu.

           Để nguyên cho gửi lên thì controller chặn kèm thông báo, và form quay
           lại vẫn còn đủ những gì đã gõ. Cảnh báo hiện ngay nên người dùng biết
           trước chứ không phải bấm Lưu mới biết. */
        function apLuatKho(){
            var mo   = coKho();
            var canh = document.getElementById('canh-bao-kho');
            var nut  = document.getElementById('add-hang');
            var pane = document.getElementById('pane-hang');

            if (canh) canh.style.display = mo ? 'none' : '';
            if (nut)  nut.disabled = !mo;
            pane.style.opacity = mo ? '' : '.65';
        }

        document.getElementById('line-tabs').addEventListener('click', function (e){
            var a = e.target.closest('a[data-pane]');
            if (!a) return;
            e.preventDefault();
            this.querySelectorAll('a[data-pane]').forEach(function (x){ x.classList.remove('active'); });
            a.classList.add('active');
            document.querySelectorAll('.pane-dong').forEach(function (p){ p.style.display = 'none'; });
            document.getElementById('pane-' + a.getAttribute('data-pane')).style.display = '';
        });

        if (custSel){
            custSel.addEventListener('change', function (){
                var gd = groupDisc();
                document.querySelectorAll('.pane-dong .line-row .disc').forEach(function (d){ d.value = gd > 0 ? gd : ''; });

                /* ĐỔI KHÁCH THÌ ĐƠN GIÁ ĐI THEO LOẠI KHÁCH MỚI.
                   Cùng một lẽ với ô chiết khấu ngay trên: lập dở cho khách lẻ rồi
                   đổi sang đại lý mà giá đứng yên là phiếu ghi giá của loại khách
                   cũ — sai tiền mà không có gì báo.
                   Mã nào chưa có giá theo nhóm thì KHÔNG đụng vào: giữ giá niêm
                   yết, hoặc giữ đúng con số người dùng vừa gõ đè. */
                document.querySelectorAll('.pane-dong .line-row').forEach(function (r){
                    var s = r.querySelector('select.part-sel');
                    if (!s || !s.value) return;
                    var gn = giaNhom(s.value);
                    if (gn != null) r.querySelector('.price').value = gn;
                });
                recompute();
            });
        }
        if (whEl) whEl.addEventListener('change', apLuatKho);
        /* Đổi VAT mặc định đầu phiếu -> các dòng "theo phiếu" đổi theo (xem theoMacDinh) */
    vatEl.addEventListener('change', function (){
        bang.hang.theoMacDinh(); bang.dichvu.theoMacDinh(); recompute();
    });

        ['hang', 'dichvu'].forEach(function (ma){
            if (BAN_DAU[ma].length) BAN_DAU[ma].forEach(function (r){ bang[ma].addRow(r); });
            else bang[ma].addRow();
        });
        recompute();
        apLuatKho();
    })();
    </script>
@endif

<?php /* Cảnh báo gõ số lượng vượt tồn (anh nhắn 16/12/2026). Máy chủ vẫn kiểm
         lại khi lưu và khi ghi sổ — đây chỉ là lớp báo sớm cho người nhập. */ ?>
<script>window.TON_KHO = {!! json_encode(isset($tonKho) ? $tonKho : [], JSON_HEX_TAG) !!};</script>
<script src="{{asset('public/assets/js/canh-bao-ton.js')}}"></script>
