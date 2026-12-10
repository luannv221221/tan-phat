<?php
$v = function($k, $mac = '') use ($old, $item){
    if (isset($old[$k])) return $old[$k];
    return isset($item[$k]) && $item[$k] !== null ? $item[$k] : $mac;
};
$badge = ['tiep_nhan' => 'secondary', 'dang_sua' => 'warning', 'hoan_tat' => 'info', 'da_giao' => 'success', 'huy' => 'danger'];
$tien  = function($x){ return $x === null || $x === '' ? '—' : number_format((float) $x, 0, ',', '.'); };
$soCT  = count($chungTu['quotations']) + count($chungTu['sales_invoices']) + count($chungTu['warranty']);

/* ======================================================================
   THANH TRÊN — theo mẫu EMB-don-ban.html anh gửi 10/12/2026 ("các nút
   button em sửa thành dạng select cho tất cả các chức năng"), cùng kiểu màn
   Đơn bán (quotations/edit.php).

   Trước đây: hàng 5 nút trạng thái, 4 nút "Lập ..." ở đầu thẻ Chứng từ, nút
   Xoá ở chân form. Giờ:
     - Ô CHỌN trạng thái đi set-status cũ (nút cũ không hỏi lại nên ô chọn
       cũng không hỏi);
     - menu "Thao tác": lập đơn bán / hoá đơn / phiếu bảo hành / phiếu bảo
       trì GẮN VÀO phiếu này (tự lấy xe, biển số, số km), Xoá. Phiếu đã có
       chứng từ thì Xoá KHOÁ kèm lý do (trước đây ẩn nút + một dòng giải thích).
   Phiếu tiếp nhận không có bản in nên không có menu In.
   ====================================================================== */
$idTn     = (int) $item['id'];
$quyenSua = route('admin/' . $routeBase . '/edit/' . $idTn) !== false;
$quyenBh  = route('admin/warranty/add') !== false;
$urlXoaTn = route('admin/' . $routeBase . '/delete/' . $idTn);
$mucThaoTac = [
    route('admin/quotations/add') ? ['nhan' => 'Lập đơn bán', 'icon' => 'fa-file-alt',
        'url' => _WEB_URL . '/admin/quotations/add?reception_id=' . $idTn] : null,
    route('admin/sales-invoices/add') ? ['nhan' => 'Lập hoá đơn', 'icon' => 'fa-file-invoice-dollar',
        'url' => _WEB_URL . '/admin/sales-invoices/add?reception_id=' . $idTn] : null,
    $quyenBh ? ['nhan' => 'Lập phiếu bảo hành', 'icon' => 'fa-tools',
        'url' => _WEB_URL . '/admin/warranty/add?loai=bao_hanh&reception_id=' . $idTn] : null,
    $quyenBh ? ['nhan' => 'Lập phiếu bảo trì', 'icon' => 'fa-oil-can',
        'url' => _WEB_URL . '/admin/warranty/add?loai=bao_tri&reception_id=' . $idTn] : null,
    /* Vạch ngăn chỉ thêm khi có mục Xoá theo sau: menu_thao_tac() bỏ vạch ở đầu
       menu nhưng vẫn vẽ vạch thừa ở cuối nếu sau nó không còn mục nào. */
    $urlXoaTn !== false ? ['chia' => true] : null,
    $urlXoaTn !== false ? ['nhan' => 'Xoá phiếu tiếp nhận', 'icon' => 'fa-trash', 'nguy' => true,
        'khoa' => $soCT > 0 ? 'Đã có ' . $soCT . ' chứng từ' : '',
        'url' => $urlXoaTn, 'hoi' => 'Xoá phiếu tiếp nhận này?'] : null,
];
/* Không có quyền nào trong menu (chỉ được xem) thì khỏi vẽ nút "Thao tác" rỗng */
$coThaoTac = (bool) array_filter($mucThaoTac, function($m){ return !empty($m) && empty($m['chia']); });
?>
@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas fa-clipboard-check mr-2"></i>Phiếu <code>{{$item['reception_no']}}</code>
            <span class="text-muted">— xe <span class="text-uppercase">{{$item['bien_so']}}</span> {{$tenXe !== '' ? '· '.$tenXe : ''}}</span>
        </h3>
        <div class="card-tools"><span class="badge badge-{{$badge[$item['status']] ?? 'secondary'}} p-2">{{$statuses[$item['status']] ?? $item['status']}}</span></div>
    </div>
    <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:8px">
        <span class="small text-muted">Trạng thái:</span>
        {!! o_chon_trang_thai($statuses, $item['status'], _WEB_URL . '/admin/' . $routeBase . '/set-status/' . $idTn . '?status={ma}', [], $quyenSua) !!}
        @if ($coThaoTac)
        <div class="ml-auto">
            {!! menu_thao_tac('Thao tác', $mucThaoTac, ['kieu' => 'primary', 'phai' => true, 'icon' => 'fa-bolt']) !!}
        </div>
        @endif
    </div>
    <div class="card-body pt-0 pb-2">
        <div class="text-muted small">
            Chủ xe:
            @if (!empty($item['chu_ten']))
                <b>{{$item['chu_ten']}}</b> {{!empty($item['chu_sdt']) ? '· '.$item['chu_sdt'] : ''}}
            @else
                <span class="text-danger">chưa gán chủ</span>
            @endif
            · Km vào / ra: <b>{{$tien($item['km_vao'])}}</b> / <b>{{$tien($item['km_ra'])}}</b>
            @if (route('admin/vehicles/edit/'.$item['vehicle_id']))
            · <a href="{{_WEB_URL.'/admin/vehicles/edit/'.$item['vehicle_id']}}">Xem lịch sử xe</a>
            @endif
        </div>
    </div>
</div>

<?php /* CHỨNG TỪ CỦA LẦN VÀO XƯỞNG NÀY — đây là chỗ trả lời "hôm ấy xe vào
         làm những gì, hết bao nhiêu". Lập từ menu "Thao tác" ở thanh trên (trước
         10/12/2026 là bốn nút ở đầu thẻ này) thì chứng từ tự gắn vào phiếu và tự
         lấy xe, biển số, số km — không gõ lại. */ ?>
<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-file-invoice mr-2"></i>Chứng từ của lần vào xưởng này</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <h6 class="text-muted">Đơn bán</h6>
                @if (!empty($chungTu['quotations']))
                <ul class="list-unstyled mb-0">
                    @foreach ($chungTu['quotations'] as $x)
                    <li><a href="{{_WEB_URL.'/admin/quotations/edit/'.$x['id']}}"><code>{{$x['so']}}</code></a>
                        <span class="text-muted small">{{$x['ngay']}} · {{$tien($x['tien'])}} ₫</span></li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small mb-0">Chưa có</p>
                @endif
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Hoá đơn bán</h6>
                @if (!empty($chungTu['sales_invoices']))
                <ul class="list-unstyled mb-0">
                    @foreach ($chungTu['sales_invoices'] as $x)
                    <li><a href="{{_WEB_URL.'/admin/sales-invoices/edit/'.$x['id']}}"><code>{{$x['so']}}</code></a>
                        <span class="text-muted small">{{$x['ngay']}} · {{$tien($x['tien'])}} ₫</span></li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small mb-0">Chưa có</p>
                @endif
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Bảo hành / bảo trì</h6>
                @if (!empty($chungTu['warranty']))
                <ul class="list-unstyled mb-0">
                    @foreach ($chungTu['warranty'] as $x)
                    <li><a href="{{_WEB_URL.'/admin/warranty/edit/'.$x['id']}}"><code>{{$x['so']}}</code></a>
                        <span class="text-muted small">{{$x['ngay']}} · {{$x['loai']==='bao_tri' ? 'Bảo trì' : 'Bảo hành'}}</span></li>
                    @endforeach
                </ul>
                @else
                <p class="text-muted small mb-0">Chưa có</p>
                @endif
            </div>
        </div>
    </div>
</div>

<form action="{{_WEB_URL.'/admin/'.$routeBase.'/edit/'.$item['id']}}" method="post">
    <?php echo csrf_field(); ?>
    <div class="card">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-edit mr-2"></i>Nội dung phiếu</h3></div>
        <div class="card-body">
            <?php /* Xe KHÔNG đổi được: chứng từ đã gắn vào phiếu, đổi xe là trộn
                     lịch sử hai xe. Lập nhầm thì chuyển trạng thái Đã huỷ. */ ?>
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Ngày vào <span class="text-danger">*</span></label>
                    <input type="date" name="ngay_vao" class="form-control" value="{{$v('ngay_vao')}}"/>
                    {!! !empty($errors['ngay_vao'])?'<small class="text-danger">'.e($errors['ngay_vao']).'</small>':false !!}
                </div>
                <div class="form-group col-md-3">
                    <label>Ngày ra</label>
                    <input type="date" name="ngay_ra" class="form-control" value="{{$v('ngay_ra')}}"/>
                    {!! !empty($errors['ngay_ra'])?'<small class="text-danger">'.e($errors['ngay_ra']).'</small>':false !!}
                </div>
                <div class="form-group col-md-3">
                    <label>Km vào</label>
                    <input type="text" name="km_vao" class="form-control text-right" value="{{$v('km_vao')}}"/>
                    {!! !empty($errors['km_vao'])?'<small class="text-danger">'.e($errors['km_vao']).'</small>':false !!}
                </div>
                <div class="form-group col-md-3">
                    <label>Km ra</label>
                    <input type="text" name="km_ra" class="form-control text-right" value="{{$v('km_ra')}}"/>
                    {!! !empty($errors['km_ra'])?'<small class="text-danger">'.e($errors['km_ra']).'</small>':false !!}
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-8">
                    <label>Cố vấn dịch vụ</label>
                    <select name="co_van_id" class="form-control">
                        <option value="">— Chọn nhân viên —</option>
                        @if (!empty($coVanDs))
                        @foreach ($coVanDs as $u)
                        <option value="{{$u['id']}}" {{(int)$v('co_van_id')===(int)$u['id']?'selected':''}}>{{$u['name']}}</option>
                        @endforeach
                        @endif
                    </select>
                    {!! !empty($errors['co_van_id'])?'<small class="text-danger">'.e($errors['co_van_id']).'</small>':false !!}
                    <small class="form-text text-muted">Chọn từ nhân viên của công ty — người chưa có tài khoản thì thêm ở màn Người dùng.</small>
                </div>
                <div class="form-group col-md-4">
                    <label>Trạng thái</label>
                    <select name="status" class="form-control">
                        @foreach ($statuses as $k => $ten)
                        <option value="{{$k}}" {{$v('status')===$k?'selected':''}}>{{$ten}}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Nội dung khách yêu cầu</label>
                <textarea name="yeu_cau_khach" class="form-control" rows="2">{{$v('yeu_cau_khach')}}</textarea>
            </div>
            <div class="form-group">
                <label>Tình trạng xe khi vào</label>
                <textarea name="tinh_trang_xe" class="form-control" rows="2">{{$v('tinh_trang_xe')}}</textarea>
            </div>
            <div class="form-group mb-0">
                <label>Ghi chú</label>
                <input type="text" name="note" class="form-control" value="{{$v('note')}}"/>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu</button>
            <?php /* Xoá đã lên menu "Thao tác" ở thanh trên (mẫu EMB 10/12/2026); phiếu đã
                     có chứng từ thì mục Xoá khoá kèm lý do. Lý do trong mục phải ngắn (điện
                     thoại không xuống dòng trong menu) nên cách xử lý vẫn ghi ở đây. */ ?>
            @if ($soCT > 0)
            <span class="text-muted small ml-2">Phiếu đã có {{$soCT}} chứng từ nên không xoá được — lập nhầm thì chuyển trạng thái "Đã huỷ".</span>
            @endif
            <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default float-right">Về danh sách</a>
        </div>
    </div>
</form>
