<?php
/* ---------------------------------------------------------------------------
 * Dòng hoá đơn tách làm HAI TAB: Hàng hoá và Dịch vụ — cùng kiểu với báo giá.
 *
 * Ô của tab dịch vụ mang tiền tố `sv_` thay vì `line_`; hai bảng dùng chung
 * một tên ô thì thứ tự phần tử phụ thuộc thứ tự DOM, đổi chỗ tab một cái là
 * số lượng nhảy sang mặt hàng khác mà chẳng có lỗi nào báo.
 *
 * KHÁC BÁO GIÁ Ở CHỖ KHO: hoá đơn có hàng hoá thì bắt buộc chọn kho xuất
 * (ghi sổ mới biết trừ ở đâu), còn hoá đơn toàn dịch vụ thì để trống kho.
 * Trước đây luật này thể hiện bằng cách LỌC ô chọn hàng: chưa chọn kho thì ô
 * chọn chỉ còn dịch vụ. Nay đã có tab riêng cho dịch vụ nên luật gọn hơn:
 * chưa chọn kho -> KHOÁ hẳn tab Hàng hoá và nói rõ lý do.
 * --------------------------------------------------------------------------- */

// Chia mặt hàng về đúng tab.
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

// Dòng người dùng vừa nhập (form quay lại vì lỗi) — đọc theo tiền tố của tab.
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
$initHang   = $doiDong('line_');
$initDichVu = $doiDong('sv_');

$vatInit = isset($old['vat_rate']) ? $old['vat_rate'] : '10';

$tabs = [
    ['ma' => 'hang',   'nhan' => 'Hàng hoá', 'cot' => 'Hàng hoá', 'icon' => 'fa-boxes'],
    ['ma' => 'dichvu', 'nhan' => 'Dịch vụ',  'cot' => 'Dịch vụ',  'icon' => 'fa-screwdriver-wrench'],
];
?>
<form action="" method="post">
    <?php echo csrf_field(); ?>
    <?php /* Lập từ phiếu tiếp nhận: giữ mã phiếu để chứng từ gắn vào đúng
             lần vào xưởng, và nói rõ cho người lập biết. */ ?>
    @if (!empty($old['reception_id']))
    <input type="hidden" name="reception_id" value="{{$old['reception_id']}}"/>
    @endif
    @if (!empty($tuPhieu))
    <div class="alert alert-info"><i class="fas fa-clipboard-check mr-1"></i>
        Lập từ phiếu tiếp nhận <b>{{$tuPhieu['phieu']['reception_no']}}</b>
        — xe <b class="text-uppercase">{{$tuPhieu['xe']['bien_so']}}</b>.
        Chứng từ này sẽ gắn vào lần vào xưởng đó.
    </div>
    @endif
    @if (!empty($msg))
    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
    @endif
    @if (!empty($msgError))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
    @endif

    <div class="card card-outline card-success">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-file-invoice mr-2"></i>{{$page_name}}</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Ngày <span class="text-danger">*</span></label>
                    <input type="date" name="invoice_date" class="form-control" value="{{!empty($old['invoice_date'])?$old['invoice_date']:$today}}"/>
                    {!! !empty($errors['invoice_date'])?'<small class="text-danger">'.e($errors['invoice_date']).'</small>':false !!}
                </div>
                <div class="form-group col-md-5">
                    <label>Kho xuất</label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">— Không cần (hoá đơn chỉ có dịch vụ) —</option>
                        @foreach ($warehouses as $w)
                        <option value="{{$w['id']}}" {{(!empty($old['warehouse_id']) && $old['warehouse_id']==$w['id'])?'selected':''}}>{{$w['code'].' - '.$w['name']}}</option>
                        @endforeach
                    </select>
                    <small class="form-text text-muted">Có dòng hàng hoá thì bắt buộc chọn; toàn dịch vụ thì để trống.</small>
                    {!! !empty($errors['warehouse_id'])?'<small class="text-danger">'.e($errors['warehouse_id']).'</small>':false !!}
                </div>
                <div class="form-group col-md-2">
                    <?php /* "VAT mặc định cho dòng" (25/11/2026): thuế suất nằm ở TỪNG
                             DÒNG; dòng có mặt hàng đã khai VAT xuất thì theo mặt hàng,
                             còn lại theo ô này. Chỉ CHỌN, không gõ tay. */ ?>
                    <label>VAT mặc định cho dòng (%)</label>
                    {!! o_chon_vat('vat_rate', $vatInit, ['id' => 'vat_rate', 'class' => 'form-control']) !!}
                </div>
                <div class="form-group col-md-2">
                    <label>&nbsp;</label>
                    <div class="text-muted small">Giá vốn tính khi ghi sổ</div>
                </div>
            </div>
            <div class="form-row" data-xe-khach="customer_id" data-url="<?php echo _WEB_URL; ?>/admin/vehicles">
                <div class="form-group col-md-4">
                    <label>Khách hàng</label>
                    <div class="input-group">
                        <select name="customer_id" class="form-control js-search" data-placeholder="Gõ tên hoặc mã để tìm...">
                            <option value="">— Chọn / vãng lai —</option>
                            @foreach ($partners as $pn)
                            <option value="{{$pn['id']}}" {{(!empty($old['customer_id']) && $old['customer_id']==$pn['id'])?'selected':''}}>{{$pn['code'].' - '.$pn['name']}}</option>
                            @endforeach
                        </select>
                        <div class="input-group-append">{!! nut_them_khach('customer_id') !!}</div>
                    </div>
                    <script src="{{asset('public/assets/js/them-khach-nhanh.js')}}"></script>
                </div>

                <?php /* XE CỦA PHIẾU. Chuyển từ báo giá sang thì hai ô này đã
                         được điền sẵn — xem Quotations::convert(). */ ?>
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
                           placeholder="VD: 40G-474.89"
                           value="{{!empty($old['bien_so'])?$old['bien_so']:''}}"/>
                    <small class="form-text text-muted js-xe-nhac">Gõ kiểu nào cũng được — hệ thống tự chuẩn hoá để tra cứu.</small>
                </div>
                <div class="form-group col-md-3">
                    <label>Số km vào</label>
                    <input type="text" name="so_km" class="form-control text-right"
                           placeholder="VD: 100.000"
                           value="{{!empty($old['so_km'])?$old['so_km']:''}}"/>
                    <small class="form-text text-muted js-xe-km">Gõ số km đọc trên đồng hồ lúc xe vào.</small>
                </div>
            </div>
            <script src="{{asset('public/assets/js/xe-danh-muc.js')}}"></script>
            <script src="{{asset('public/assets/js/them-nhanh.js')}}"></script>
            <script src="{{asset('public/assets/js/xe-cua-khach.js')}}"></script>
            <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Ghi sổ sẽ <b>trừ tồn kho</b> và chốt <b>giá vốn</b> theo bình quân gia quyền tại thời điểm ghi. Ghi sổ rồi thì phải huỷ ghi sổ mới sửa được.</p>
        </div>
    </div>

    <?php /* Nút "Chép từ chứng từ cũ".
             Khách quay lại làm đúng gói bảo dưỡng tháng trước, hoặc khách đã có
             báo giá và giờ chốt đơn. Gõ lại từng dòng là việc thừa.
             Đặt NGAY TRÊN bảng dòng hàng vì nó thay cho việc nhập tay ở chính
             bảng đó. */ ?>
    <div class="d-flex justify-content-end mb-2">
        <button type="button" class="btn btn-outline-info btn-sm" id="btn-chep">
            <i class="fas fa-copy mr-1"></i> Chép từ chứng từ cũ
        </button>
    </div>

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
            <?php /* Chỉ tab Hàng hoá mới có cảnh báo này. Hiện/ẩn bằng JS theo ô Kho xuất. */ ?>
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
                    <?php /* Tổng tiền nằm trong <tfoot> của chính bảng dòng hàng để cột tiền
                             thẳng hàng với cột "Thành tiền". Vẽ ở CẢ HAI tab (vòng lặp này
                             chạy 2 lần) nên mở tab nào cũng thấy đủ tổng — vì vậy dùng class
                             chứ không dùng id, id trùng nhau thì getElementById chỉ thấy
                             bản đầu. */ ?>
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
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu (nháp)</button>
        <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Quay lại</a>
    </div></div>
</form>

<?php /* Hộp thoại chép — tự dựng, KHÔNG dùng modal của Bootstrap.
         Trang này dùng Bootstrap 4 của theme admin, mà phần JS modal phụ thuộc
         jQuery nạp ở CUỐI trang — gọi sớm là hụt. Một lớp phủ + một hộp là đủ,
         không kéo thêm phụ thuộc nào. */ ?>
<div id="chep-phu" style="display:none;position:fixed;inset:0;z-index:1090;background:rgba(15,23,42,.45)"></div>
<div id="chep-hop" style="display:none;position:fixed;z-index:1091;top:50%;left:50%;transform:translate(-50%,-50%);
     width:min(920px,94vw);max-height:86vh;background:#fff;border-radius:10px;box-shadow:0 20px 50px rgba(15,23,42,.35);
     display:none;flex-direction:column;overflow:hidden">

    <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
        <h5 class="mb-0"><i class="fas fa-copy mr-2"></i>Chép từ chứng từ cũ</h5>
        <button type="button" class="close" id="chep-dong"><span>&times;</span></button>
    </div>

    <?php /* Hai nguồn: hoá đơn cũ (lặp lại đơn cũ) và báo giá (chốt đơn từ báo
             giá đã gửi khách). Hoá đơn đứng trước vì đó là việc hay làm hơn. */ ?>
    <ul class="nav nav-tabs px-3 pt-2" id="chep-tabs">
        <li class="nav-item">
            <a class="nav-link active" href="#" data-tu="hoadon"><i class="fas fa-file-invoice mr-1"></i>Hoá đơn cũ</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="#" data-tu="baogia"><i class="fas fa-file-invoice-dollar mr-1"></i>Đơn bán</a>
        </li>
    </ul>

    <div class="px-3 py-2 border-bottom bg-light">
        <div class="d-flex flex-wrap align-items-center" style="gap:12px">
            <input type="search" id="chep-tim" class="form-control form-control-sm" style="max-width:280px"
                   placeholder="Lọc theo số chứng từ hoặc tên khách..."/>
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="chep-gia-moi" checked/>
                <label class="custom-control-label" for="chep-gia-moi">Lấy giá hiện tại</label>
            </div>
            <small class="text-muted">Bỏ tick nếu muốn giữ nguyên đơn giá của chứng từ cũ.</small>
        </div>
    </div>

    <div id="chep-ds" class="p-0" style="overflow:auto;flex:1;min-height:120px">
        <div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Đang tải...</div>
    </div>

    <div class="px-3 py-2 border-top text-muted small">
        Chép sẽ <b>thay toàn bộ</b> dòng hàng đang có trên phiếu. Phần đầu phiếu (ngày, kho, thuế) giữ nguyên.
        Mặt hàng <b>thiếu tồn</b> ở kho đang chọn vẫn được chép nhưng sẽ báo rõ.
    </div>
</div>

<script>
(function () {
    // JS không tự biết đường dẫn gốc của admin — PHP nhét vào đây.
    var GOC_ADMIN = {!! json_encode(_WEB_URL . '/admin') !!};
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

        /* xoaHet/napLai lo cho nut "Chep tu chung tu cu": no phai don sach bang
           roi do dong moi vao. napLai de cac o chon dung lai danh sach sau khi
           da them mot loat dong — them tung dong thi dong them TRUOC khong biet
           dong them SAU da giu mat hang nao. */
        function xoaHet(){ tbody.innerHTML = ''; }

        return { addRow: addRow, tong: tong, thue: thue, theoMacDinh: theoMacDinh, dem: dem, tbody: tbody,
                 xoaHet: xoaHet, napLai: napLaiTatCa };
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

    /* ==================================================================
       CHÉP DÒNG HÀNG TỪ CHỨNG TỪ CŨ

       Khác bản ở màn Đơn bán ở hai điểm:
         1. Chép được từ HAI nguồn — hoá đơn cũ và đơn bán
         2. Có kiểm TỒN KHO: hoá đơn trừ tồn, nên phải nói ngay mặt hàng nào
            không đủ hàng ở kho đang chọn. Chép xong mới phát hiện lúc ghi sổ
            là quá muộn — người lập đã in phiếu đưa khách rồi.
       ================================================================== */
    (function (){
        var GOC   = GOC_ADMIN;
        var nut   = document.getElementById('btn-chep');
        var phu   = document.getElementById('chep-phu');
        var hop   = document.getElementById('chep-hop');
        var dsEl  = document.getElementById('chep-ds');
        var tim   = document.getElementById('chep-tim');
        var tabs  = document.getElementById('chep-tabs');
        var oGiaMoi = document.getElementById('chep-gia-moi');
        if (!nut || !hop) return;

        var DS = [];
        var nguon = 'hoadon';

        function esc(s){
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        function tien(n){ return (n || 0).toLocaleString('vi-VN') + ' đ'; }
        function nhanNguon(){ return nguon === 'baogia' ? 'đơn bán' : 'hoá đơn'; }

        function mo(){
            phu.style.display = 'block';
            hop.style.display = 'flex';
            tim.value = '';
            tai();
            setTimeout(function (){ tim.focus(); }, 50);
        }
        function dong(){ phu.style.display = 'none'; hop.style.display = 'none'; }

        function ve(){
            var tu  = (tim.value || '').toLowerCase().trim();
            var loc = DS.filter(function (q){
                if (!tu) return true;
                return (q.quote_no + ' ' + q.khach).toLowerCase().indexOf(tu) >= 0;
            });

            if (!loc.length){
                dsEl.innerHTML = '<div class="text-center text-muted py-4">'
                    + '<i class="fas fa-inbox fa-2x d-block mb-2"></i>'
                    + (DS.length ? 'Không có ' + nhanNguon() + ' nào khớp'
                                 : 'Chưa có ' + nhanNguon() + ' nào để chép')
                    + '</div>';
                return;
            }

            var h = '<table class="table table-hover table-sm mb-0"><thead><tr>'
                  + '<th>Số chứng từ</th><th>Ngày</th><th>Khách hàng</th>'
                  + '<th class="text-center">Số dòng</th><th class="text-right">Tổng tiền</th>'
                  + '<th style="width:90px"></th></tr></thead><tbody>';

            loc.forEach(function (q){
                // Chứng từ 0 dòng chép về cũng chẳng được gì -> không cho bấm
                var trong = q.so_dong === 0;
                h += '<tr' + (q.cua_khach_nay ? ' class="table-info"' : '') + '>'
                   + '<td class="font-weight-bold">' + esc(q.quote_no)
                   + (q.cua_khach_nay ? ' <span class="badge badge-info">khách này</span>' : '')
                   + '</td>'
                   + '<td>' + esc(q.ngay) + '</td>'
                   + '<td>' + esc(q.khach) + '</td>'
                   + '<td class="text-center">' + q.so_dong + '</td>'
                   + '<td class="text-right">' + tien(q.tong) + '</td>'
                   + '<td class="text-right">'
                   + (trong
                        ? '<span class="text-muted small">trống</span>'
                        : '<button type="button" class="btn btn-sm btn-primary js-chon" data-id="' + q.id + '">Chép</button>')
                   + '</td></tr>';
            });
            dsEl.innerHTML = h + '</tbody></table>';
        }

        function tai(){
            dsEl.innerHTML = '<div class="text-center text-muted py-4">'
                           + '<i class="fas fa-spinner fa-spin mr-1"></i> Đang tải...</div>';
            var kh = custSel ? custSel.value : '';
            var qs = '?tu=' + encodeURIComponent(nguon)
                   + (kh ? '&customer_id=' + encodeURIComponent(kh) : '');
            fetch(GOC + '/sales-invoices/copy-list' + qs, { credentials: 'same-origin' })
                .then(function (r){ return r.json(); })
                .then(function (j){ DS = (j && j.items) || []; ve(); })
                .catch(function (){
                    dsEl.innerHTML = '<div class="text-center text-danger py-4">'
                                   + 'Không tải được danh sách</div>';
                });
        }

        function chep(id){
            /* Gửi kèm kho ĐANG CHỌN để máy chủ tra đúng tồn của kho đó. Người
               dùng có thể đã đổi kho trước khi bấm Chép. */
            var kho = whEl ? whEl.value : '';
            var qs  = '?tu=' + encodeURIComponent(nguon)
                    + (kho ? '&warehouse_id=' + encodeURIComponent(kho) : '');

            fetch(GOC + '/sales-invoices/copy-lines/' + id + qs, { credentials: 'same-origin' })
                .then(function (r){ return r.json(); })
                .then(function (j){
                    if (!j || j.error){ alert(j && j.error ? j.error : 'Không đọc được chứng từ'); return; }

                    var layGiaMoi = oGiaMoi.checked;

                    ['hang', 'dichvu'].forEach(function (ma){
                        bang[ma].xoaHet();
                        (j[ma] || []).forEach(function (d){
                            bang[ma].addRow({
                                part_id: d.part_id,
                                qty:     d.qty,
                                price:   layGiaMoi ? d.gia_moi : d.gia_cu,
                                disc:    d.disc,
                                vat:     d.vat,
                                note:    d.note
                            });
                        });
                        // Tab nào không có dòng nào thì vẫn để lại một dòng trống
                        // để nhập tay, không bỏ bảng rỗng không bấm được gì.
                        if (!(j[ma] || []).length) bang[ma].addRow();
                        bang[ma].napLai();
                    });

                    /* Khách hàng: CHỈ điền khi ô đang bỏ trống. Người lập đã chọn
                       khách rồi thì đó là chủ ý — chép dòng hàng của đơn khách
                       khác về là chuyện bình thường, không được nhân đó mà đổi
                       luôn khách của phiếu. */
                    if (custSel && !custSel.value && j.customer_id){
                        custSel.value = String(j.customer_id);
                        custSel.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    recompute();
                    apLuatKho();
                    dong();

                    /* Báo rõ những gì KHÔNG chép được và những gì thiếu hàng.
                       Im lặng bỏ bớt dòng là kiểu sai tệ nhất ở đây: người lập
                       tưởng đã chép đủ, in phiếu đưa khách một hoá đơn thiếu mục. */
                    var bo = j.bo_qua || {};
                    var canhBao = [];
                    if (bo.da_xoa)    canhBao.push(bo.da_xoa + ' dòng có mặt hàng đã bị xoá');
                    if (bo.ngung_ban) canhBao.push(bo.ngung_ban + ' dòng có mặt hàng đã ngừng kinh doanh');

                    var loi = '';
                    if (canhBao.length) loi += '\n\nBỏ qua: ' + canhBao.join(', ') + '.';
                    if (bo.thieu_hang){
                        loi += '\n\nCẢNH BÁO: ' + bo.thieu_hang
                             + ' mặt hàng KHÔNG ĐỦ TỒN ở kho đang chọn.'
                             + '\nVẫn chép về để bạn sửa số lượng, nhưng ghi sổ sẽ bị chặn.';
                    }
                    if (loi) alert('Đã chép từ ' + j.quote_no + '.' + loi);
                })
                .catch(function (){ alert('Không đọc được chứng từ'); });
        }

        nut.addEventListener('click', function (){
            // Chép là THAY SẠCH, nên đang có dòng thì phải hỏi trước
            var dangCo = bang.hang.dem() + bang.dichvu.dem();
            if (dangCo > 0 &&
                !confirm('Phiếu đang có ' + dangCo + ' dòng.\nChép từ chứng từ cũ sẽ THAY TOÀN BỘ. Tiếp tục?')) return;
            mo();
        });

        tabs.addEventListener('click', function (e){
            var a = e.target.closest('a[data-tu]');
            if (!a) return;
            e.preventDefault();
            if (a.getAttribute('data-tu') === nguon) return;
            nguon = a.getAttribute('data-tu');
            this.querySelectorAll('a[data-tu]').forEach(function (x){
                x.classList.toggle('active', x.getAttribute('data-tu') === nguon);
            });
            tai();
        });

        document.getElementById('chep-dong').addEventListener('click', dong);
        phu.addEventListener('click', dong);
        tim.addEventListener('input', ve);
        dsEl.addEventListener('click', function (e){
            var b = e.target.closest('.js-chon');
            if (b) chep(b.getAttribute('data-id'));
        });
        document.addEventListener('keydown', function (e){
            if (e.key === 'Escape' && hop.style.display !== 'none') dong();
        });
    })();
})();
</script>

<?php /* Cảnh báo gõ số lượng vượt tồn (anh nhắn 16/12/2026). Máy chủ vẫn kiểm
         lại khi lưu và khi ghi sổ — đây chỉ là lớp báo sớm cho người nhập. */ ?>
<script>window.TON_KHO = {!! json_encode(isset($tonKho) ? $tonKho : [], JSON_HEX_TAG) !!};</script>
<script src="{{asset('public/assets/js/canh-bao-ton.js')}}"></script>
