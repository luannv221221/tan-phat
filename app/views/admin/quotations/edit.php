<?php
/* Sửa báo giá — cùng bố cục 2 tab như màn hình Lập báo giá.
   Xem chú thích đầy đủ ở app/views/admin/quotations/add.php. */

$hangJs = $dichVuJs = [];
foreach ($parts as $p){
    $row = [
        'id'    => (int) $p['id'],
        'label' => $p['code'] . ' - ' . $p['name'] . (!empty($p['unit_name']) ? ' (' . $p['unit_name'] . ')' : ''),
        'price' => (int) (!empty($p['sale_price']) ? $p['sale_price'] : $p['price']),
        // Ảnh phụ tùng trong ô chọn (26/10/2026) — xem chú thích ở add.php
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
    /* Dòng đã lưu: xếp về đúng tab theo item_type của mặt hàng.
       Báo giá cũ (lập trước khi có tab) chỉ toàn hàng hoá nên vẫn về tab 1 —
       trừ dòng nào trỏ vào mặt hàng nay đã đổi thành dịch vụ, và đó chính là
       chỗ nó nên nằm. */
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

$badge = ['draft' => 'secondary', 'sent' => 'info', 'accepted' => 'success', 'rejected' => 'danger'];
$sel = function($field, $default = '') use ($old, $item){ return isset($old[$field]) ? $old[$field] : (isset($item[$field]) ? $item[$field] : $default); };

$tabs = [
    ['ma' => 'hang',   'nhan' => 'Hàng hoá', 'cot' => 'Hàng hoá', 'icon' => 'fa-boxes'],
    ['ma' => 'dichvu', 'nhan' => 'Dịch vụ',  'cot' => 'Dịch vụ',  'icon' => 'fa-screwdriver-wrench'],
];
?>

@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-2"></i>Đơn bán <code>{{$item['quote_no']}}</code></h3>
        <div class="card-tools"><span class="badge badge-{{$badge[$item['status']] ?? 'secondary'}} p-2">{{$statuses[$item['status']] ?? $item['status']}}</span></div>
    </div>
    <div class="card-body py-2">
        <span class="mr-2 small text-muted">Chuyển trạng thái:</span>
        @if (route('admin/'.$routeBase.'/edit/'.$item['id']))
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/set-status/'.$item['id'].'?status=sent'}}" class="btn btn-sm btn-outline-info">Đã gửi</a>
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/set-status/'.$item['id'].'?status=accepted'}}" class="btn btn-sm btn-outline-success">Chấp nhận</a>
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/set-status/'.$item['id'].'?status=rejected'}}" class="btn btn-sm btn-outline-danger">Từ chối</a>
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/set-status/'.$item['id'].'?status=draft'}}" class="btn btn-sm btn-outline-secondary">Nháp</a>
        @endif
        <span class="mx-2 text-muted">|</span>
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/print/'.$item['id'].'?in=1'}}" target="_blank" class="btn btn-sm btn-outline-dark"><i class="fas fa-print mr-1"></i> In / Lưu PDF</a>
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/print/'.$item['id'].'?word=1'}}" class="btn btn-sm btn-outline-dark"><i class="fas fa-file-word mr-1"></i> Tải Word</a>
        <?php
        /* PHP thuần: bộ biên dịch view không có @elseif (core/Template.php).
           Đã chuyển rồi thì KHÔNG mời bấm nữa — bấm lại cũng không tạo thêm
           (Quotations::convert() đã chốt), nhưng nút mời bấm mà không làm gì
           mới là thứ gây hoang mang. */
        $hdCua     = !empty($hoaDon) ? $hoaDon : null;
        $daTuChoi  = isset($item['status']) && $item['status'] === 'rejected';
        $urlThemHd = route('admin/sales-invoices/add');

        /* PHIẾU XUẤT KHO THEO ĐƠN (khách 30/11/2026): chỉ mời bấm khi đơn đã
           chốt, còn hàng chưa xuất, hoá đơn của đơn chưa ghi sổ và người dùng
           được thêm phiếu xuất. Quotations::xuatKho() kiểm lại đủ cả bốn. */
        $conHang   = 0.0;
        foreach ((array) (isset($conLai) ? $conLai : []) as $cl) $conHang += (float) $cl['con'];
        $hdGhiSo   = !empty($hdCua) && (int) $hdCua['status'] === 1;
        $moiXuat   = isset($item['status']) && $item['status'] === 'accepted' && $conHang > 0 && !$hdGhiSo
                     && route('admin/goods-issues/add') !== false;
        ?>
        <?php if ($moiXuat): ?>
        <a href="<?php echo e(_WEB_URL . '/admin/' . $routeBase . '/xuat-kho/' . (int) $item['id']); ?>" onclick="return confirm('Lập phiếu xuất kho (nháp) với số lượng còn lại của đơn này?')" class="btn btn-sm btn-outline-primary ml-1"><i class="fas fa-dolly mr-1"></i> Phiếu xuất kho</a>
        <?php endif; ?>
        <?php if (!empty($hdCua)): ?>
            <?php $urlHdCua = route('admin/sales-invoices/edit/' . (int) $hdCua['id']); ?>
            <span class="float-right">
                <span class="small text-muted mr-2">Đã thành hoá đơn</span>
                <?php if ($urlHdCua !== false): ?>
                <a href="<?php echo e($urlHdCua); ?>" class="btn btn-sm btn-success"><i class="fas fa-file-invoice mr-1"></i> <?php echo e($hdCua['invoice_no']); ?></a>
                <?php else: ?>
                <code><?php echo e($hdCua['invoice_no']); ?></code>
                <?php endif; ?>
            </span>
        <?php elseif ($daTuChoi): ?>
            <span class="float-right small text-muted"><i class="fas fa-ban mr-1"></i> Khách đã từ chối — không xuất hoá đơn</span>
        <?php elseif ($urlThemHd !== false): ?>
            <a href="<?php echo e(_WEB_URL . '/admin/' . $routeBase . '/convert/' . (int) $item['id']); ?>" onclick="return confirm('Tạo hoá đơn bán (nháp) từ đơn bán này?')" class="btn btn-sm btn-primary float-right"><i class="fas fa-file-export mr-1"></i> Chuyển thành hoá đơn</a>
        <?php endif; ?>
    </div>
</div>

<?php
/* XUẤT KHO THEO ĐƠN — từng mặt hàng đặt / đã xuất / còn lại + các phiếu xuất
   đã lập. Hiện khi đơn đã chốt hoặc đã có phiếu (đơn đổi trạng thái sau khi
   xuất vẫn phải thấy phiếu của nó). */
$coPhieuXuat = !empty($phieuXuat);
$hienXuatKho = ($coPhieuXuat || (isset($item['status']) && $item['status'] === 'accepted')) && !empty($conLai);
?>
<?php if ($hienXuatKho): ?>
<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-dolly mr-2"></i>Xuất kho theo đơn</h3>
        <div class="card-tools small text-muted pt-1">
            <?php echo $conHang > 0 ? 'Còn hàng chưa xuất' : 'Đã xuất đủ'; ?>
            <?php if (!empty($hdGhiSo)): ?>
            · hoá đơn đã ghi sổ (đã tính phần chưa xuất)
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Hàng hoá</th><th class="text-right">Đặt</th><th class="text-right">Đã xuất</th><th class="text-right">Phiếu nháp</th><th class="text-right">Còn lại</th></tr></thead>
                <tbody>
                <?php foreach ($conLai as $cl): ?>
                <tr>
                    <td><code><?php echo e($cl['ma']); ?></code> <?php echo e($cl['ten']); ?></td>
                    <td class="text-right"><?php echo e(GoodsIssuesModel::slGon($cl['dat'])); ?> <?php echo e($cl['dvt']); ?></td>
                    <td class="text-right"><?php echo e(GoodsIssuesModel::slGon($cl['ghi_so'])); ?></td>
                    <td class="text-right text-muted"><?php echo $cl['nhap'] > 0 ? e(GoodsIssuesModel::slGon($cl['nhap'])) : '—'; ?></td>
                    <td class="text-right font-weight-bold<?php echo $cl['con'] > 0 ? ' text-primary' : ' text-success'; ?>"><?php echo e(GoodsIssuesModel::slGon($cl['con'])); ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($coPhieuXuat): ?>
        <div class="px-3 py-2 border-top small">
            Phiếu xuất của đơn:
            <?php foreach ($phieuXuat as $px): ?>
            <?php $urlPx = route('admin/goods-issues/edit/' . (int) $px['id']); ?>
            <span class="mr-2">
                <?php if ($urlPx !== false): ?>
                <a href="<?php echo e($urlPx); ?>"><code><?php echo e($px['issue_no']); ?></code></a>
                <?php else: ?>
                <code><?php echo e($px['issue_no']); ?></code>
                <?php endif; ?>
                <span class="badge badge-<?php echo (int) $px['status'] === 1 ? 'primary' : 'secondary'; ?>"><?php echo (int) $px['status'] === 1 ? 'Đã ghi sổ' : 'Nháp'; ?></span>
            </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<form action="{{_WEB_URL.'/admin/'.$routeBase.'/edit/'.$item['id']}}" method="post">
    <?php echo csrf_field(); ?>
    <div class="card"><div class="card-body">
        <div class="form-row">
            <div class="form-group col-md-3">
                <label>Ngày <span class="text-danger">*</span></label>
                <input type="date" name="quote_date" class="form-control" value="{{$sel('quote_date')}}"/>
                {!! !empty($errors['quote_date'])?'<small class="text-danger">'.e($errors['quote_date']).'</small>':false !!}
            </div>
            <div class="form-group col-md-3">
                <label>Hiệu lực đến</label>
                <input type="date" name="valid_until" class="form-control" value="{{$sel('valid_until')}}"/>
            </div>
            <div class="form-group col-md-2">
                <?php /* "VAT mặc định cho dòng" (25/11/2026) — xem quotations/add.php */ ?>
                <label>VAT mặc định cho dòng (%)</label>
                {!! o_chon_vat('vat_rate', $sel('vat_rate', '10'), ['id' => 'vat_rate', 'class' => 'form-control']) !!}
            </div>
            <div class="form-group col-md-4">
                <label>Khách hàng</label>
                <select name="customer_id" class="form-control js-search" data-placeholder="Gõ tên hoặc mã để tìm...">
                    <option value="">— Chọn / vãng lai —</option>
                    @foreach ($partners as $pn)
                    <option value="{{$pn['id']}}" {{$sel('customer_id')==$pn['id']?'selected':''}}>{{$pn['code'].' - '.$pn['name']}}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <?php
        /* ====================================================================
           KHỐI NÀY CHỈ HIỆN VỚI GARA Ô TÔ — yêu cầu 29/10/2026, xem add.php.

           NHƯNG Ở MÀN SỬA CÒN MỘT ĐIỀU KIỆN THỨ HAI, và nó quan trọng hơn:
           phiếu cũ ĐÃ CÓ bảo hiểm hoặc biển số thì vẫn phải hiện, kể cả khi
           gara vừa đổi lĩnh vực sang "bán phụ tùng".

           Ẩn vô điều kiện thì mấy ô đó không được gửi lên, mà headerData() đọc
           `isset($f['bao_hiem_tra']) ? ... : 0` và lien_ket_xe() cũng coi
           không gửi là để trống — nên chỉ cần mở phiếu cũ ra sửa một dòng hàng
           rồi bấm Lưu là BẢO HIỂM VÀ BIỂN SỐ BỊ XOÁ TRẮNG, không lời cảnh báo
           nào. Đổi một ô cấu hình mà làm mất dữ liệu của phiếu đã lập là cái
           giá không ai chấp nhận được. */
        $coXeBaoHiem = !empty($sel('insurer_id')) || (float) $sel('bao_hiem_tra', 0) > 0
                    || trim((string) $sel('bien_so')) !== '' || trim((string) $sel('so_km')) !== '';
        ?>
        <?php if (la_linh_vuc_gara() || $coXeBaoHiem): ?>
        <?php if (!la_linh_vuc_gara()): ?>
        <div class="alert alert-info py-2 mx-3">
            <i class="fas fa-info-circle mr-1"></i>
            Đơn vị đang khai lĩnh vực <b>bán phụ tùng</b>, nhưng phiếu này đã có
            bảo hiểm / xe nên vẫn hiện để không mất dữ liệu đã nhập.
        </div>
        <?php endif; ?>
        <?php /* BAO HIEM — tai lieu khach gui 14/10/2026: "khi tao bao gia co muc:
                     khach tra, bao hiem tra va load ten hang bao hiem".

                     Chi nhap BAO HIEM TRA; "khach tra" = tong cong - so nay, hien
                     o khoi tong cuoi bang hang. Nhap ca hai thi hai o chong nhau. */ ?>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Hãng bảo hiểm</label>
                    <select name="insurer_id" class="form-control">
                        <option value="">— Không có bảo hiểm —</option>
                        <?php foreach ((array) $insurers as $ins): ?>
                        <option value="<?php echo (int) $ins['id']; ?>" <?php echo ((int) $sel('insurer_id') === (int) $ins['id']) ? 'selected' : ''; ?>>
                            <?php echo e($ins['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="form-text text-muted">Khai thêm hãng ở <em>Bán hàng › Danh mục bảo hiểm</em>.</small>
                </div>
                <div class="form-group col-md-3">
                    <label>Bảo hiểm trả</label>
                    <div class="input-group">
                        <input type="number" min="0" step="1" name="bao_hiem_tra" id="bao_hiem_tra"
                               class="form-control text-right" value="{{$sel('bao_hiem_tra','0')}}"/>
                        <div class="input-group-append"><span class="input-group-text">₫</span></div>
                    </div>
                    <small class="form-text text-muted">Phần còn lại là khách trả.</small>
                </div>
            </div>


        <?php /* XE CỦA PHIẾU — xem chú thích ở add.php */ ?>
        <div class="form-row" data-xe-khach="customer_id" data-url="<?php echo _WEB_URL; ?>/admin/vehicles">
            <div class="form-group col-md-4 mb-0">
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
            <div class="form-group col-md-3 mb-0">
                <label>Số km vào</label>
                <input type="text" name="so_km" class="form-control text-right"
                       placeholder="VD: 100.000" value="{{$sel('so_km')}}"/>
                <small class="form-text text-muted js-xe-km">Gõ số km đọc trên đồng hồ lúc xe vào.</small>
            </div>
        </div>
        <script src="{{asset('public/assets/js/xe-danh-muc.js')}}"></script>
            <script src="{{asset('public/assets/js/them-nhanh.js')}}"></script>
            <script src="{{asset('public/assets/js/xe-cua-khach.js')}}"></script>
        <?php endif; ?>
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
                        <th style="width:13%" class="text-right">Đơn giá</th>
                        <th style="width:8%" class="text-right">CK %</th>
                        <th style="width:13%" class="text-right">Thành tiền</th>
                        <th style="width:11%" class="text-right">VAT %</th>
                        <th>Ghi chú</th>
                        <th style="width:44px"></th>
                    </tr></thead>
                    <tbody id="lines-<?php echo e($t['ma']); ?>"></tbody>
                    <?php /* Tổng tiền đặt trong <tfoot> của CHÍNH bảng dòng hàng, giống
                             hoá đơn / phiếu nhập / phiếu xuất — cột tiền nhờ thế thẳng
                             hàng với cột "Thành tiền" ở trên.

                             Bản đầu tiên để riêng một .card-footer với
                             <div class="col-md-6 offset-md-6">: offset chừa trống nửa
                             trái, đo được 496 x 236 px nền trắng trơn ngay dưới bảng,
                             nhìn như nội dung nạp hỏng.

                             Vẽ ở CẢ HAI tab (vòng lặp này chạy 2 lần) nên đang mở tab
                             nào cũng thấy đủ tổng — vì vậy dùng class chứ không dùng id,
                             id trùng nhau thì getElementById chỉ thấy bản đầu. */ ?>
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
                        <tr><th colspan="4" class="text-right">Tổng cộng</th>
                            <th class="text-right text-danger"><span class="js-grand-total">0</span> ₫</th>
                            <th colspan="3"></th></tr>
                        <?php /* BAO HIEM — anh minh hoa so 3 cua tai lieu. Hai dong nay
                                 chi hien khi co so bao hiem tra: bao gia thuong (khong
                                 qua bao hiem) ma bay ra "Bao hiem tra 0 / Khach tra =
                                 tong cong" la hai dong thua o moi phieu. JS bat/tat. */ ?>
                        <tr class="js-dong-bh" style="display:none">
                            <th colspan="4" class="text-right font-weight-normal">Bảo hiểm trả</th>
                            <th class="text-right font-weight-normal"><span class="js-bh-tra">0</span> ₫</th>
                            <th colspan="3"></th></tr>
                        <tr class="js-dong-bh" style="display:none">
                            <th colspan="4" class="text-right">Khách trả</th>
                            <th class="text-right text-danger"><span class="js-khach-tra">0</span> ₫</th>
                            <th colspan="3"></th></tr>
                    </tfoot>
                </table>
            </div>
            <?php /* TỔNG TRÊN MÀN HẸP — nằm NGOÀI khung cuộn ngang.

                     Khối <tfoot> ở trên chạy theo lưới cột của bảng: nhãn
                     "Tổng cộng" gộp 4 cột đầu rồi canh phải, tức nó nằm ở mốc
                     515px, còn điện thoại chỉ nhìn thấy 333px. Trên máy tính
                     thì đẹp (cột tiền thẳng hàng với "Thành tiền"), nhưng trên
                     điện thoại người dùng thấy năm dòng TRỐNG TRƠN dưới bảng
                     và phải kéo sang phải mới đọc được tổng — mà tổng lại là
                     con số họ cần nhất.

                     Nên màn hẹp dùng khối này, màn rộng dùng <tfoot>; CSS bật
                     tắt, chỉ một trong hai hiện (xem admin-theme.css mục 17).

                     KHÔNG phải nguồn số thứ hai: recompute() ghi bằng
                     querySelectorAll('.js-...') nên mọi ô cùng tên đều được
                     cập nhật, y như cách hai tab dùng chung một bộ class. */ ?>
            <div class="card-body py-2 tong-man-hep">
                <div><span>Tiền hàng hoá</span><span><span class="js-tong-hang">0</span> ₫</span></div>
                <div><span>Tiền dịch vụ</span><span><span class="js-tong-dichvu">0</span> ₫</span></div>
                <div><span>Cộng chưa thuế</span><span><span class="js-sub-total">0</span> ₫</span></div>
                <div><span>Thuế GTGT</span><span><span class="js-tax-total">0</span> ₫</span></div>
                <div class="tong-man-hep__cuoi"><span>Tổng cộng</span><span class="text-danger"><span class="js-grand-total">0</span> ₫</span></div>
                <div class="js-dong-bh" style="display:none"><span>Bảo hiểm trả</span><span><span class="js-bh-tra">0</span> ₫</span></div>
                <div class="js-dong-bh tong-man-hep__cuoi" style="display:none"><span>Khách trả</span><span class="text-danger"><span class="js-khach-tra">0</span> ₫</span></div>
            </div>
        </div>
        <?php endforeach; ?>

        {!! !empty($errors['lines'])?'<div class="card-body py-2"><small class="text-danger">'.e($errors['lines']).'</small></div>':false !!}
    </div>

    <div class="card"><div class="card-body">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu</button>
        @if (route('admin/'.$routeBase.'/delete/'.$item['id']))
        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/delete/'.$item['id']}}" onclick="return confirm('Xoá đơn bán này?')" class="btn btn-outline-danger"><i class="fas fa-trash mr-1"></i> Xoá</a>
        @endif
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
    var bhEl    = document.getElementById('bao_hiem_tra');
    var custSel = document.querySelector('select[name="customer_id"]');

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

        /* BAO HIEM: khach tra = tong cong − bao hiem tra.
           Go bao hiem tra VUOT tong cong (them mot so 0) thi "khach tra" am,
           nhin nhu gara no lai khach — kep lai bang tong thay vi de am. */
        var bh = Math.min(money(bhEl ? bhEl.value : 0), sub + tax);
        dat('bh-tra',    fmt(bh));
        dat('khach-tra', fmt(sub + tax - bh));
        document.querySelectorAll('.js-dong-bh').forEach(function (e){
            e.style.display = bh > 0 ? '' : 'none';
        });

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

        /* Chỉ đếm dòng ĐÃ chọn mặt hàng — dòng trống cuối bảng không phải hàng thật.

           'select.part-sel' chứ không phải '.part-sel': ô tìm kiếm phủ lên trên
           (buildSearchSelect trong admin.js) chép nguyên className của select,
           nên nó cũng mang class part-sel và có value là nhãn đang hiện. Bỏ
           'select.' đi là mỗi dòng đếm thành hai. */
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
    /* Đổi VAT mặc định đầu phiếu -> các dòng "theo phiếu" đổi theo (xem theoMacDinh) */
    vatEl.addEventListener('change', function (){
        bang.hang.theoMacDinh(); bang.dichvu.theoMacDinh(); recompute();
    });
    if (bhEl) bhEl.addEventListener('input', recompute);

    ['hang', 'dichvu'].forEach(function (ma){
        if (BAN_DAU[ma].length) BAN_DAU[ma].forEach(function (r){ bang[ma].addRow(r); });
        else bang[ma].addRow();
    });
    recompute();
})();
</script>
