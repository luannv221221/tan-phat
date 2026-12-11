<?php
$v = function($field, $default = '') use ($old, $item){
    if (isset($old[$field])) return $old[$field];
    return isset($item[$field]) && $item[$field] !== null ? $item[$field] : $default;
};
$badge = ['received' => 'secondary', 'processing' => 'warning', 'done' => 'success', 'cancelled' => 'danger'];
$__laBaoTri = ($loai === 'bao_tri');

/* ======================================================================
   THANH TRÊN — theo mẫu EMB-don-ban.html anh gửi 10/12/2026 ("các nút
   button em sửa thành dạng select cho tất cả các chức năng"), cùng kiểu màn
   Đơn bán (quotations/edit.php).

   Trước đây: hàng 4 nút trạng thái + "Hẹn lần bảo trì kế tiếp", hai nút BB ở
   đầu thẻ Biên bản, nút Xoá ở chân form. Giờ:
     - Ô CHỌN trạng thái đi set-status cũ (nút cũ không hỏi lại);
     - menu "In / Xuất file": in từng biên bản giao nhận (bảng biên bản bên
       dưới vẫn giữ nút In / Xoá từng dòng);
     - menu "Thao tác": lập BB nhận / trả thiết bị, Hẹn lần bảo trì kế tiếp
       (chỉ phiếu bảo trì; chưa Hoàn tất thì KHOÁ kèm lý do — trước đây ẩn),
       Xoá phiếu.
   ====================================================================== */
$idPhieu  = (int) $item['id'];
$quyenSua = route('admin/' . $routeBase . '/edit/' . $idPhieu) !== false;

$mucIn = [];
foreach ((array) $handovers as $h){
    $mucIn[] = ['nhan' => 'In ' . $h['handover_no'] . ($h['type'] === 'return' ? ' (trả thiết bị)' : ' (nhận thiết bị)'),
                'icon' => 'fa-print', 'moi_tab' => true,
                'url' => _WEB_URL . '/admin/' . $routeBase . '/handover-print/' . (int) $h['id']];
}
if (empty($mucIn)) $mucIn[] = ['nhan' => 'In biên bản', 'khoa' => 'Chưa có biên bản'];

$urlXoaPhieu = route('admin/' . $routeBase . '/delete/' . $idPhieu);
$mucThaoTac = [
    $quyenSua ? ['nhan' => 'Lập BB nhận thiết bị', 'icon' => 'fa-arrow-down',
                 'url' => _WEB_URL . '/admin/' . $routeBase . '/handover-add/' . $idPhieu . '?type=receive'] : null,
    $quyenSua ? ['nhan' => 'Lập BB trả thiết bị', 'icon' => 'fa-arrow-up',
                 'url' => _WEB_URL . '/admin/' . $routeBase . '/handover-add/' . $idPhieu . '?type=return'] : null,
    /* Bảo trì xong thì hẹn luôn lần sau khi khách còn đứng ở quầy — điền sẵn
       khách và xe, người trực chỉ chọn ngày hẹn. */
    ($__laBaoTri && route('admin/' . $routeBase . '/add'))
        ? ['nhan' => 'Hẹn lần bảo trì kế tiếp', 'icon' => 'fa-redo',
           'khoa' => $item['status'] !== 'done' ? 'Chưa hoàn tất' : '',
           'url' => _WEB_URL . '/admin/' . $routeBase . '/add?loai=bao_tri&tu=' . $idPhieu] : null,
    /* Vạch ngăn chỉ thêm khi có mục Xoá theo sau: menu_thao_tac() bỏ vạch ở đầu
       menu nhưng vẫn vẽ vạch thừa ở cuối nếu sau nó không còn mục nào. */
    $urlXoaPhieu !== false ? ['chia' => true] : null,
    $urlXoaPhieu !== false ? ['nhan' => 'Xoá phiếu', 'icon' => 'fa-trash', 'nguy' => true,
                              'url' => $urlXoaPhieu, 'hoi' => 'Xoá phiếu này?'] : null,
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

<div class="card card-outline {{$__laBaoTri ? 'card-info' : 'card-primary'}}">
    <div class="card-header">
        <h3 class="card-title">
            <i class="fas {{$__laBaoTri ? 'fa-oil-can' : 'fa-tools'}} mr-2"></i>
            <span class="badge badge-{{$__laBaoTri ? 'info' : 'primary'}} mr-1">{{$loais[$loai]}}</span>
            Phiếu <code>{{$item['request_no']}}</code>
        </h3>
        <div class="card-tools">
            @if (!empty($item['completed_date']))
            <span class="small text-muted mr-2">Hoàn tất: {{$item['completed_date']}}</span>
            @endif
            <span class="badge badge-{{$badge[$item['status']] ?? 'secondary'}} p-2">{{$statuses[$item['status']] ?? $item['status']}}</span>
        </div>
    </div>
    <div class="card-body py-2 d-flex flex-wrap align-items-center" style="gap:8px">
        <span class="small text-muted">Trạng thái:</span>
        {!! o_chon_trang_thai($statuses, $item['status'], _WEB_URL . '/admin/' . $routeBase . '/set-status/' . $idPhieu . '?status={ma}', [], $quyenSua) !!}
        {!! menu_thao_tac('In / Xuất file', $mucIn, ['icon' => 'fa-print']) !!}
        @if ($coThaoTac)
        <div class="ml-auto">
            {!! menu_thao_tac('Thao tác', $mucThaoTac, ['kieu' => 'primary', 'phai' => true, 'icon' => 'fa-bolt']) !!}
        </div>
        @endif
    </div>
</div>

<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-file-signature mr-2"></i>Biên bản giao nhận thiết bị</h3>
        <?php /* Hai nút lập BB nhận / trả đã lên menu "Thao tác" ở thanh trên (mẫu EMB 10/12/2026). */ ?>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm mb-0">
            <thead>
                <tr>
                    <th style="width:130px">Số BB</th>
                    <th>Loại</th>
                    <th style="width:110px">Ngày</th>
                    <th>Bên giao → Bên nhận</th>
                    <th style="width:120px" class="text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @if (!empty($handovers))
                @foreach ($handovers as $h)
                <tr>
                    <td><code>{{$h['handover_no']}}</code></td>
                    <td>{!! $h['type']==='return' ? '<span class="badge badge-success">Trả thiết bị</span>' : '<span class="badge badge-info">Nhận thiết bị</span>' !!}</td>
                    <td>{{$h['handover_date']}}</td>
                    <td class="text-muted small">{{!empty($h['deliverer'])?$h['deliverer']:'—'}} → {{!empty($h['receiver'])?$h['receiver']:'—'}}</td>
                    <td class="o-thao-tac">
                        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/handover-print/'.$h['id']}}" target="_blank" class="btn btn-sm btn-outline-primary" title="In"><i class="fas fa-print"></i></a>
                        @if (route('admin/'.$routeBase.'/delete/'.$item['id']))
                        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/handover-delete/'.$h['id']}}" onclick="return confirm('Xoá biên bản này?')" class="btn btn-sm btn-outline-danger" title="Xoá"><i class="fas fa-trash"></i></a>
                        @endif
                    </td>
                </tr>
                @endforeach
            @else
                <tr><td colspan="5" class="text-center text-muted py-3">Chưa có biên bản. Ở menu <b>Thao tác</b> phía trên: chọn <b>Lập BB nhận thiết bị</b> khi tiếp nhận, <b>Lập BB trả thiết bị</b> khi hoàn tất.</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>

<form action="{{_WEB_URL.'/admin/'.$routeBase.'/edit/'.$item['id']}}" method="post">
    <?php echo csrf_field(); ?>
    <div class="card"><div class="card-body">
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>Khách hàng <span class="text-danger">*</span></label>
                <div class="input-group">
                    <select name="partner_id" class="form-control js-search" data-placeholder="Gõ tên hoặc mã để tìm...">
                        <option value="">— Chọn khách —</option>
                        @foreach ($partners as $pn)
                        <option value="{{$pn['id']}}" {{$v('partner_id')==$pn['id']?'selected':''}}>{{$pn['code'].' - '.$pn['name']}}</option>
                        @endforeach
                    </select>
                    <div class="input-group-append">{!! nut_them_khach('partner_id') !!}</div>
                </div>
                <script src="{{asset('public/assets/js/them-khach-nhanh.js')}}"></script>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group col-md-4">
                <label>Sản phẩm (trong danh mục)</label>
                <select name="part_id" class="form-control">
                    <option value="">— Không chọn —</option>
                    @foreach ($parts as $p)
                    <option value="{{$p['id']}}" {{$v('part_id')==$p['id']?'selected':''}}>{{$p['code'].' - '.$p['name']}}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-4">
                <label>Số serial</label>
                <input type="text" name="serial_no" class="form-control" value="{{$v('serial_no')}}"/>
                <small class="form-text text-muted">Serial của phụ tùng, khác biển số xe bên dưới.</small>
            </div>
        </div>

        <?php /* XE MANG PHỤ TÙNG ĐÓ — xem chú thích ở add.php */ ?>
        <div class="form-row" data-xe-khach="partner_id" data-url="<?php echo _WEB_URL; ?>/admin/vehicles">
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
                       placeholder="VD: 30A-123.45" value="{{$v('bien_so')}}"/>
                <small class="form-text text-muted js-xe-nhac">Bảo dưỡng xe thì chỉ cần biển số, không phải chọn sản phẩm.</small>
            </div>
            <div class="form-group col-md-3">
                <label>Số km</label>
                <input type="text" name="so_km" class="form-control text-right"
                       placeholder="VD: 100.000" value="{{$v('so_km')}}"/>
                <small class="form-text text-muted js-xe-km">Gõ số km đọc trên đồng hồ lúc xe vào.</small>
            </div>
        </div>
        <script src="{{asset('public/assets/js/xe-danh-muc.js')}}"></script>
            <script src="{{asset('public/assets/js/them-nhanh.js')}}"></script>
            <script src="{{asset('public/assets/js/xe-cua-khach.js')}}"></script>
        <div class="form-row">
            <div class="form-group col-md-3">
                <label>Ngày tiếp nhận <span class="text-danger">*</span></label>
                <input type="date" name="received_date" class="form-control" value="{{$v('received_date')}}"/>
                {!! !empty($errors['received_date'])?'<small class="text-danger">'.e($errors['received_date']).'</small>':false !!}
            </div>
            <div class="form-group col-md-3">
                <label>Ngày hẹn</label>
                <input type="date" name="appointment_date" class="form-control" value="{{$v('appointment_date')}}"/>
            </div>
            <div class="form-group col-md-3">
                <label>Kỹ thuật viên</label>
                <select name="technician_id" class="form-control">
                        <option value="">— Chọn nhân viên —</option>
                        @if (!empty($ktvDs))
                        @foreach ($ktvDs as $u)
                        <option value="{{$u['id']}}" {{(int)$v('technician_id')===(int)$u['id']?'selected':''}}>{{$u['name']}}</option>
                        @endforeach
                        @endif
                    </select>
            </div>
            <div class="form-group col-md-3">
                <label>Phí (₫)</label>
                <input type="number" min="0" step="1" name="fee" class="form-control text-right" value="{{$v('fee','0')}}"/>
            </div>
        </div>
        <div class="form-group">
            <label>Tình trạng / việc cần làm</label>
            <textarea name="issue" class="form-control" rows="2">{{$v('issue')}}</textarea>
        </div>
        <div class="form-group">
            <label>Chẩn đoán / đã làm</label>
            <textarea name="diagnosis" class="form-control" rows="2">{{$v('diagnosis')}}</textarea>
        </div>
        <div class="form-group mb-0">
            <label>Ghi chú</label>
            <input type="text" name="note" class="form-control" value="{{$v('note')}}"/>
        </div>
    </div>
    <div class="card-footer">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu</button>
        <?php /* Xoá đã lên menu "Thao tác" ở thanh trên (mẫu EMB 10/12/2026). */ ?>
        <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default">Về danh sách</a>
    </div>
    </div>
</form>
