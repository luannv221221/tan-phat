<?php
/* ---------------------------------------------------------------------------
 * Dòng báo giá tách làm HAI TAB: Hàng hoá và Dịch vụ.
 *
 * Cùng đổ xuống bảng `quotation_items` như trước, chỉ khác chỗ nhập. Ô của
 * tab dịch vụ mang tiền tố `sv_` thay vì `line_` — hai bảng dùng chung một
 * tên ô thì thứ tự phần tử phụ thuộc thứ tự DOM, đổi chỗ tab một cái là số
 * lượng nhảy sang mặt hàng khác mà chẳng có lỗi nào báo.
 *
 * Tổng cộng = tiền hàng hoá + tiền dịch vụ, rồi mới tính thuế trên tổng đó.
 * --------------------------------------------------------------------------- */

/* Chia mặt hàng về đúng tab. Ô chọn của tab Dịch vụ CHỈ có dịch vụ và ngược
   lại — để trộn lẫn thì người lập báo giá gõ "thay dầu" ở tab Hàng hoá vẫn ra.

   Làm việc này HAI LẦN, một lần cho mỗi nguồn danh mục:
     tổng  — kho tổng của Tân Phát, giá tham khảo (giá bán lẻ), gara sửa được
     gara  — hàng riêng + hàng tổng gara đã chọn, giá đã áp bảng giá riêng
   Người lập báo giá bấm nút để đổi qua lại; đổi nguồn chỉ đổi DANH SÁCH GỢI Ý,
   dòng đã chọn giữ nguyên. */
$chiaTab = function (array $ds){
    $hang = $dv = [];
    foreach ($ds as $p){
        $row = [
            'id'    => (int) $p['id'],
            'label' => $p['code'] . ' - ' . $p['name'] . (!empty($p['unit_name']) ? ' (' . $p['unit_name'] . ')' : ''),
            'price' => (int) (!empty($p['sale_price']) ? $p['sale_price'] : $p['price']),
            /* ẢNH PHỤ TÙNG trong ô chọn — theo yêu cầu 26/10/2026. Màn Lập hoá
               đơn vốn đã có, màn này thì không: cùng một ô chọn, cùng một danh
               mục, mà bên thấy ảnh bên không.

               theoNguon() đã kèm sẵn `image` (ảnh đại diện, lấy một lượt bằng
               primaryImageMap() nên không sinh N+1), chỉ là chỗ này không
               chuyển nó xuống JS. Mặt hàng chưa có ảnh thì để chuỗi rỗng —
               admin.js vẫn chừa một ô trống cho các dòng thẳng hàng. */
            'img'   => !empty($p['image']) ? _WEB_URL . '/public/assets/uploads/parts/' . $p['image'] : '',
            /* VAT XUẤT riêng của mặt hàng (khách 25/11/2026) — chọn hàng là dòng
               tự lấy mức này; null = "theo phiếu" (VAT mặc định đầu phiếu). */
            'vat'   => vat_so(isset($p['vat_out']) ? $p['vat_out'] : null),
        ];
        if ($p['item_type'] === PartsModel::LOAI_DICH_VU) $dv[]   = $row;
        else                                              $hang[] = $row;
    }
    return ['hang' => $hang, 'dichvu' => $dv];
};

$nguonTong = $chiaTab($partsTong);
$nguonGara = $chiaTab($partsGara);

/* Tên MỌI mặt hàng của cả hai nguồn. Cần để giữ lại dòng đã chọn khi người
   dùng đổi sang nguồn không có mặt hàng đó — nếu không thì ô chọn hoá trống và
   bấm Lưu là mất dòng, chẳng có lỗi nào báo. */
$tenHang = [];
foreach ($parts as $p){
    $tenHang[(int) $p['id']] = $p['code'] . ' - ' . $p['name'];
}

// Nguồn mặc định: có danh mục gara thì dùng nó, chưa cấu hình thì về kho tổng.
$nguonMacDinh = !empty($partsGara) ? 'gara' : 'tong';

// Hai biến dưới giữ nguyên tên cũ để phần còn lại của file không phải sửa.
$hangJs   = $nguonMacDinh === 'gara' ? $nguonGara['hang']   : $nguonTong['hang'];
$dichVuJs = $nguonMacDinh === 'gara' ? $nguonGara['dichvu'] : $nguonTong['dichvu'];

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

// Cấu hình 2 tab — dùng chung cho cả phần tab lẫn phần bảng bên dưới.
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

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-file-invoice-dollar mr-2"></i>{{$page_name}}</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Ngày <span class="text-danger">*</span></label>
                    <input type="date" name="quote_date" class="form-control" value="{{!empty($old['quote_date'])?$old['quote_date']:$today}}"/>
                    {!! !empty($errors['quote_date'])?'<small class="text-danger">'.e($errors['quote_date']).'</small>':false !!}
                </div>
                <div class="form-group col-md-3">
                    <label>Hiệu lực đến</label>
                    <input type="date" name="valid_until" class="form-control" value="{{!empty($old['valid_until'])?$old['valid_until']:''}}"/>
                </div>
                <?php /* Từ 25/11/2026 thuế suất nằm ở TỪNG DÒNG (khách: "VAT nhập, VAT
                         xuất ... các phiếu thêm trường này"). Ô này thành "VAT mặc định
                         cho dòng": dòng có mặt hàng đã khai VAT xuất thì theo mặt hàng,
                         còn lại theo ô này. Chỉ CHỌN, không gõ tay. */ ?>
                <div class="form-group col-md-2">
                    <label>VAT mặc định cho dòng (%)</label>
                    {!! o_chon_vat('vat_rate', $vatInit, ['id' => 'vat_rate', 'class' => 'form-control']) !!}
                </div>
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
            </div>

<?php /* ====================================================================
                     KHỐI NÀY CHỈ HIỆN VỚI GARA Ô TÔ — yêu cầu 29/10/2026.

                     Chỗ chỉ bán phụ tùng / thiết bị thì Hãng bảo hiểm, Bảo hiểm
                     trả, Biển số xe và Số km vào là bốn ô thừa ở MỌI phiếu —
                     khách ghi thẳng trên ảnh minh hoạ "khi bán phụ tùng, thiết
                     bị không cần phần này". Lĩnh vực khai ở Cấu hình, mặc định
                     là gara nên ai chưa đụng tới thì không thấy gì đổi.

                     MÀN SỬA BÁO GIÁ CÒN MỘT ĐIỀU KIỆN NỮA, xem quotations/edit.php:
                     phiếu cũ đã có bảo hiểm / biển số thì vẫn phải hiện, không
                     thì mở ra sửa một dòng hàng là xoá trắng mấy ô đó.
                     ==================================================================== */ ?>
            <?php if (la_linh_vuc_gara()): ?>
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
                        <option value="<?php echo (int) $ins['id']; ?>" <?php echo (!empty($old['insurer_id']) && $old['insurer_id'] == $ins['id']) ? 'selected' : ''; ?>>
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
                               class="form-control text-right" value="{{!empty($old['bao_hiem_tra'])?$old['bao_hiem_tra']:'0'}}"/>
                        <div class="input-group-append"><span class="input-group-text">₫</span></div>
                    </div>
                    <small class="form-text text-muted">Phần còn lại là khách trả.</small>
                </div>
            </div>

            <?php /* XE CỦA PHIẾU — gara sửa xe thì chứng từ phải nói rõ nó cho
                     chiếc xe nào. Để trống được: bán lẻ phụ tùng qua quầy thì
                     không có xe nào cả. */ ?>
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
                           placeholder="VD: 40G-474.89"
                           value="{{!empty($old['bien_so'])?$old['bien_so']:''}}"/>
                    <small class="form-text text-muted js-xe-nhac">Gõ kiểu nào cũng được — hệ thống tự chuẩn hoá để tra cứu.</small>
                </div>
                <div class="form-group col-md-3 mb-0">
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
            <?php endif; ?>
        </div>
    </div>

    <?php /* Nút "Chép từ báo giá cũ".
             Gara hay lặp lại đúng một đơn — chi nhánh mới mở đặt y hệt chi
             nhánh cũ, khách cũ đặt lại combo bảo dưỡng. Gõ lại từng dòng là
             việc thừa. Đặt NGAY TRÊN bảng dòng hàng vì nó thay cho việc nhập
             tay ở chính bảng đó. */ ?>
    <div class="d-flex justify-content-end mb-2">
        <button type="button" class="btn btn-outline-info btn-sm" id="btn-chep">
            <i class="fas fa-copy mr-1"></i> Chép từ đơn bán cũ
        </button>
    </div>

    <?php /* -----------------------------------------------------------------
       CHỌN NGUỒN DANH MỤC

       Đặt NGAY TRÊN bảng dòng hàng chứ không ở đầu phiếu: nó quyết định ô chọn
       bên dưới có gì, nên phải nằm cạnh thứ nó ảnh hưởng.

       LUÔN HIỆN khi hệ thống đã khai gara, KỂ CẢ khi gara chưa có danh mục
       riêng. Bản đầu ẩn đi trong trường hợp đó, với lý do "một nút chọn giữa
       kho tổng và một danh sách rỗng thì bối rối". Sai: gara vừa mở, chưa nhập
       gì, chính là lúc người ta cần bấm "kho tổng" nhất — ẩn nút đi thì họ
       không biết là có đường lấy hàng từ danh mục chung.

       Nút của gara khi rỗng thì mờ và không bấm được, kèm chữ "chưa có" —
       nói rõ vì sao thay vì biến mất không dấu vết.
       ----------------------------------------------------------------- */ ?>
    <?php /* KHO TONG CHI CO MOT NGUON (30/10/2026) — khong ve o chon nay.
             Danh muc chung la cua chinh no, nen "Cong ty" va "Kho tong" tro
             thanh mot thu. Hai nut giong het nhau canh nhau thi nguoi dung
             bam thu ca hai de tim khac biet khong co that. */ ?>
    <?php /* Công ty đã tắt "Cho dùng chung dữ liệu từ tổng" (000125): nguồn Kho
             tổng rỗng, chỉ còn một nguồn — không vẽ nút "Kho tổng 0" vô nghĩa. */ ?>
    <?php if (!empty($partsTong)): ?>
    <?php if (!empty($garaCuaPhieu) && empty($garaCuaPhieu['is_master'])): ?>
    <?php $__garaTrong = empty($partsGara); ?>
    <div class="card card-outline card-secondary mb-2">
        <div class="card-body py-2 d-flex align-items-center flex-wrap" style="gap:.75rem">
            <span class="text-muted"><i class="fas fa-list-ul mr-1"></i> Lấy hàng từ:</span>

            <div class="btn-group btn-group-sm" role="group" id="chon-nguon">
                <?php /* "Công ty" / "Kho tổng" — chốt 17/10/2026, theo yêu cầu.
                         Nút đầu trước đây là "Kho nhà" (chốt 09/10), trước nữa là
                         "Giá của gara". Đổi lần này là đi theo đúng cách người
                         dùng nói: đứng ở gara thì hàng của mình là "hàng công ty
                         mình", còn hàng lấy về từ Tân Phát là "kho tổng".

                         CHỮ "công ty" TỪNG CHỈ TÂN PHÁT ở ngay cạnh đây — title
                         của nút kia và cả hai câu trong veMoTa() đều ghi "bảng
                         giá chung của công ty". Để nguyên thì một màn hình có
                         chữ "công ty" mang hai nghĩa ngược nhau, mà hai chỗ đó
                         cách nhau đúng một con chuột. Đã đổi hết sang "kho
                         tổng" — sửa nhãn nút mà quên mấy câu kia là tự dựng
                         một cái bẫy đọc.

                         BỎ CHỮ "kho" Ở NÚT ĐẦU LẠI HOÁ HAY: "kho" trùng nghĩa
                         với Kho › Danh mục kho (nơi chứa hàng thật, có số
                         lượng) — đã có người đi tìm "Kho nhà" trong ô chọn kho
                         của màn Nhập kho, không thấy, tưởng hệ thống thiếu.
                         Dòng mô tả dưới hai nút vẫn mở đầu bằng "bảng giá" ở
                         CẢ HAI nguồn (xem veMoTa()), đừng rút gọn mất.

                         Vẫn KHÔNG lấy TÊN GARA làm nhãn: đứng ở gara Tân Phát mà
                         thấy nút "Tân Phát" thì không đoán ra nó khác gì bên kia.
                         Tên gara vẫn còn ở title khi rê chuột. */ ?>
                <button type="button" data-nguon="gara"
                        class="btn btn-outline-primary <?php echo $nguonMacDinh === 'gara' ? 'active' : ''; ?>"
                        <?php echo $__garaTrong
                            ? 'disabled title="Công ty này chưa chọn mặt hàng nào — vào Hàng hoá → Hàng công ty kinh doanh để chọn"'
                            : 'title="Bảng giá của ' . e($garaCuaPhieu['name']) . '"'; ?>>
                    <i class="fas fa-tags mr-1"></i> Công ty
                    <span class="badge badge-light ml-1"><?php echo $__garaTrong ? 'chưa có' : count($partsGara); ?></span>
                </button>
                <button type="button" data-nguon="tong"
                        class="btn btn-outline-primary <?php echo $nguonMacDinh === 'tong' ? 'active' : ''; ?>"
                        title="Bảng giá chung của kho tổng (Tân Phát)">
                    <i class="fas fa-building mr-1"></i> Kho tổng
                    <span class="badge badge-light ml-1"><?php echo count($partsTong); ?></span>
                </button>
            </div>

            <span class="text-muted small" id="nguon-mo-ta"></span>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>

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
                    <?php /* Cột "VAT %" (25/11/2026) đứng SAU "Thành tiền" — thành tiền
                             là tiền chưa thuế. Các hàng tổng bên dưới vì thế trải 3 ô
                             cuối (VAT %, Ghi chú, nút xoá) thay vì 2. */ ?>
                    <thead><tr>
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
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu (nháp)</button>
        <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Quay lại</a>
    </div></div>
</form>
<?php /* Hộp chọn báo giá để chép. Tự dựng bằng CSS/JS thay vì modal của
         Bootstrap: trang này đang dùng bản Bootstrap 4 của theme admin, mà
         phần JS modal phụ thuộc jQuery nạp ở cuối trang — gọi sớm là hụt.
         Một lớp phủ + một hộp là đủ, không kéo thêm phụ thuộc nào. */ ?>
<div id="chep-phu" style="display:none;position:fixed;inset:0;z-index:1090;background:rgba(15,23,42,.45)"></div>
<div id="chep-hop" style="display:none;position:fixed;z-index:1091;top:50%;left:50%;transform:translate(-50%,-50%);
     width:min(880px,94vw);max-height:86vh;background:#fff;border-radius:10px;box-shadow:0 20px 50px rgba(15,23,42,.35);
     display:none;flex-direction:column;overflow:hidden">

    <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
        <h5 class="mb-0"><i class="fas fa-copy mr-2"></i>Chép từ đơn bán cũ</h5>
        <button type="button" class="close" id="chep-dong"><span>&times;</span></button>
    </div>

    <div class="px-3 py-2 border-bottom bg-light">
        <div class="d-flex flex-wrap align-items-center" style="gap:12px">
            <input type="search" id="chep-tim" class="form-control form-control-sm" style="max-width:280px"
                   placeholder="Lọc theo số đơn bán hoặc tên khách..."/>
            <div class="custom-control custom-checkbox">
                <input type="checkbox" class="custom-control-input" id="chep-gia-moi" checked/>
                <label class="custom-control-label" for="chep-gia-moi">Lấy giá hiện tại</label>
            </div>
            <small class="text-muted">
                Bỏ tick nếu muốn giữ nguyên đơn giá của đơn bán cũ.
            </small>
        </div>
    </div>

    <div id="chep-ds" class="p-0" style="overflow:auto;flex:1;min-height:120px">
        <div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin mr-1"></i> Đang tải...</div>
    </div>

    <div class="px-3 py-2 border-top text-muted small">
        Chép sẽ <b>thay toàn bộ</b> dòng hàng đang có trên phiếu. Phần đầu phiếu (ngày, thuế) giữ nguyên.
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

    // Hai nguồn danh mục + tên mọi mặt hàng của cả hai (để giữ dòng lạc nguồn)
    var NGUON = {
        gara: {!! json_encode($nguonGara, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!},
        tong: {!! json_encode($nguonTong, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!}
    };
    var TEN_HANG     = {!! json_encode((object) $tenHang, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};
    var nguonDangDung = {!! json_encode($nguonMacDinh) !!};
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

    /* Một bảng dòng hàng. Gọi hai lần với hai bộ dữ liệu + hai tiền tố tên ô.
       Trước đây đoạn này viết thẳng một lần cho một bảng; gói lại thành hàm để
       tab Dịch vụ không phải chép nguyên si rồi sau này sửa sót một bên. */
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

            var thayDangChon = false;
            DS.forEach(function (op){
                var o = document.createElement('option');
                o.value = op.id; o.textContent = op.label; o.setAttribute('data-price', op.price);
                if (op.vat !== null && op.vat !== undefined) o.setAttribute('data-vat', op.vat);
                if (op.img) o.setAttribute('data-img', op.img);
                if (String(op.id) === String(dangChon)){ o.selected = true; thayDangChon = true; }
                sel.appendChild(o);
            });

            /* Mặt hàng dòng này đang chọn KHÔNG có trong nguồn vừa đổi sang.
               Vẫn phải giữ lại nó, gắn nhãn cho người dùng biết: bỏ đi thì ô
               hoá trống, bấm Lưu một cái là mất dòng mà chẳng có lỗi nào báo.
               Người dùng muốn bỏ thì tự bấm nút xoá dòng — đó là quyết định
               của họ, không phải hệ quả ngầm của việc đổi nguồn. */
            if (dangChon && !thayDangChon){
                var oL = document.createElement('option');
                oL.value = dangChon;
                oL.textContent = (TEN_HANG[dangChon] || 'Mặt hàng #' + dangChon) + '  (ngoài nguồn đang chọn)';
                oL.selected = true;
                sel.appendChild(oL);
            }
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
                // Chọn xong ở dòng CUỐI thì tự đẻ dòng trống kế tiếp, khỏi bắt
                // người nhập bấm "Thêm dòng" sau mỗi mặt hàng. Chỉ xét dòng cuối:
                // đổi hàng ở một dòng giữa bảng là sửa lại, không phải nhập thêm.
                // Dòng trống thừa lúc lưu không sao: buildLines() bỏ qua dòng
                // chưa chọn hàng hoặc số lượng <= 0.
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

        /* xoaHet/napLai lo cho nut "Chép từ đơn bán cũ": no phai don sach
           bang roi do dong moi vao. napLai de cac o chon dung lai danh sach
           sau khi da them mot loat dong — them tung dong thi dong them TRUOC
           khong biet dong them SAU da giu mat hang nao. */
        function xoaHet(){ tbody.innerHTML = ''; }

        /* Đổi nguồn danh mục. DS là biến của closure nên gán lại ở đây là mọi
           ô chọn dùng danh sách mới ngay, không phải dựng lại cả bảng — dựng
           lại thì mất hết số lượng, chiết khấu, ghi chú người dùng đã gõ. */
        function doiNguon(dsMoi){ DS = dsMoi || []; napLaiTatCa(); }

        return { addRow: addRow, tong: tong, thue: thue, theoMacDinh: theoMacDinh, dem: dem, tbody: tbody,
                 xoaHet: xoaHet, napLai: napLaiTatCa, doiNguon: doiNguon };
    }

    bang.hang   = taoBang('hang',   'line_', DU_LIEU.hang,   '— Chọn hàng hoá —');
    bang.dichvu = taoBang('dichvu', 'sv_',   DU_LIEU.dichvu, '— Chọn dịch vụ —');

    /* ------------------------------------------------------------------
       ĐỔI NGUỒN DANH MỤC

       Chỉ đổi DANH SÁCH GỢI Ý. Dòng đã chọn, số lượng, chiết khấu, ghi chú
       giữ nguyên hết — người dùng đang lập dở một phiếu, bấm nhầm nút mà mất
       việc đã gõ thì không ai dám bấm nữa.

       Giá cũng KHÔNG tự đổi theo: giá đang nằm trên dòng có thể là giá người
       dùng tự gõ. Đổi nguồn xong muốn lấy giá mới thì chọn lại mặt hàng ở
       dòng đó — lúc đó giá mới đi theo, đúng như mọi lần chọn mặt hàng khác.
       ------------------------------------------------------------------ */
    var oNguon = document.getElementById('chon-nguon');
    var moTaEl = document.getElementById('nguon-mo-ta');

    function veMoTa(){
        if (!moTaEl) return;
        /* CẢ HAI CÂU ĐỀU MỞ ĐẦU BẰNG "Bảng giá". Nút "Kho tổng" mang chữ
           "kho", mà "kho" ở đây KHÔNG phải kho chứa hàng (Kho › Danh mục kho,
           nơi có số lượng tồn) — đã có người đi tìm "Kho nhà" (nhãn cũ của nút
           đầu) trong ô chọn kho của màn Nhập kho, không thấy, tưởng hệ thống
           thiếu. Dòng này là chỗ nói ra điều đó, nên đừng rút gọn mất chữ
           "bảng giá" ở một trong hai nhánh.

           "công ty" ở đây là TÂN PHÁT hay là GARA? Từ 17/10/2026 nút đầu tên
           là "Công ty" (= gara đang lập phiếu), nên mấy câu dưới phải nói "kho
           tổng", không được nói "công ty" — xem chú thích ở khối hai nút. */
        if (nguonDangDung === 'gara'){
            moTaEl.textContent = 'Bảng giá của công ty: những món công ty này làm, theo giá riêng của công ty.';
        } else if (!NGUON.gara.hang.length && !NGUON.gara.dichvu.length){
            // Nói luôn đường đi tiếp, đừng để người dùng đoán vì sao nút kia mờ
            moTaEl.textContent = 'Bảng giá chung của kho tổng, giá tham khảo (sửa được trên từng dòng). '
                               + 'Công ty này chưa chọn hàng kinh doanh nào — chọn ở Hàng hoá → Hàng công ty kinh doanh.';
        } else {
            moTaEl.textContent = 'Bảng giá chung của kho tổng, giá tham khảo (sửa được trên từng dòng).';
        }
    }

    if (oNguon){
        oNguon.addEventListener('click', function (e){
            var nut = e.target.closest('button[data-nguon]');
            if (!nut) return;
            var moi = nut.getAttribute('data-nguon');
            if (moi === nguonDangDung) return;

            nguonDangDung = moi;
            this.querySelectorAll('button[data-nguon]').forEach(function (b){
                b.classList.toggle('active', b.getAttribute('data-nguon') === moi);
            });

            bang.hang.doiNguon(NGUON[moi].hang);
            bang.dichvu.doiNguon(NGUON[moi].dichvu);
            veMoTa();
        });
        veMoTa();
    }

    /* Tab tự xử lý, không nhờ plugin: hai pane đều nằm sẵn trong CÙNG một form
       nên dù đang ẩn vẫn được gửi lên bình thường. Đổi tab chỉ là ẩn/hiện. */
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

    /* ==================================================================
       CHÉP TỪ ĐƠN BÁN CŨ

       Gara hay lặp lại đúng một đơn: chi nhánh mới mở đặt y hệt chi nhánh
       cũ, khách cũ đặt lại combo bảo dưỡng. Gõ lại từng dòng là việc thừa.

       Gọi bằng fetch chứ không tải lại trang: phần đầu phiếu (ngày, hiệu
       lực, thuế) người dùng có thể đã gõ dở, tải lại là mất sạch.
       ================================================================== */
    (function chepTuBaoGiaCu(){
        var nut  = document.getElementById('btn-chep');
        var phu  = document.getElementById('chep-phu');
        var hop  = document.getElementById('chep-hop');
        var dsEl = document.getElementById('chep-ds');
        var tim  = document.getElementById('chep-tim');
        var oGiaMoi = document.getElementById('chep-gia-moi');
        if (!nut || !hop) return;

        var DS  = [];
        var GOC = GOC_ADMIN;

        function esc(s){
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        function tien(n){ return (n || 0).toLocaleString('vi-VN') + ' d'; }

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
                    + (DS.length ? 'Không có đơn bán nào khớp' : 'Chưa có đơn bán nào để chép')
                    + '</div>';
                return;
            }

            var h = '<table class="table table-hover table-sm mb-0"><thead><tr>'
                  + '<th>Số đơn bán</th><th>Ngày</th><th>Khách hàng</th>'
                  + '<th class="text-center">So dong</th><th class="text-right">Tong tien</th>'
                  + '<th style="width:90px"></th></tr></thead><tbody>';

            loc.forEach(function (q){
                // Đơn bán 0 dòng chép về cũng chẳng được gì -> không cho bấm
                var trong = q.so_dong === 0;
                h += '<tr' + (q.cua_khach_nay ? ' class="table-info"' : '') + '>'
                   + '<td class="font-weight-bold">' + esc(q.quote_no)
                   + (q.cua_khach_nay ? ' <span class="badge badge-info">khach nay</span>' : '')
                   + '</td>'
                   + '<td>' + esc(q.ngay) + '</td>'
                   + '<td>' + esc(q.khach) + '</td>'
                   + '<td class="text-center">' + q.so_dong + '</td>'
                   + '<td class="text-right">' + tien(q.tong) + '</td>'
                   + '<td class="text-right">'
                   + (trong
                        ? '<span class="text-muted small">trong</span>'
                        : '<button type="button" class="btn btn-sm btn-primary js-chon" data-id="' + q.id + '">Chep</button>')
                   + '</td></tr>';
            });
            dsEl.innerHTML = h + '</tbody></table>';
        }

        function tai(){
            dsEl.innerHTML = '<div class="text-center text-muted py-4">'
                           + '<i class="fas fa-spinner fa-spin mr-1"></i> Dang tai...</div>';
            var kh = custSel ? custSel.value : '';
            fetch(GOC + '/quotations/copy-list' + (kh ? '?customer_id=' + encodeURIComponent(kh) : ''),
                  { credentials: 'same-origin' })
                .then(function (r){ return r.json(); })
                .then(function (j){ DS = (j && j.items) || []; ve(); })
                .catch(function (){
                    dsEl.innerHTML = '<div class="text-center text-danger py-4">'
                                   + 'Không tải được danh sách đơn bán</div>';
                });
        }

        function chep(id){
            fetch(GOC + '/quotations/copy-lines/' + id, { credentials: 'same-origin' })
                .then(function (r){ return r.json(); })
                .then(function (j){
                    if (!j || j.error){ alert(j && j.error ? j.error : 'Không đọc được đơn bán'); return; }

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

                    /* Khách hàng: CHỈ điền khi ô đang bỏ trống. Người lập đã
                       chọn khách rồi thì đó là chủ ý — chép dòng hàng của đơn
                       khách khác về là chuyện bình thường, không được nhân đó
                       mà đổi luôn khách của phiếu. */
                    if (custSel && !custSel.value && j.customer_id){
                        custSel.value = String(j.customer_id);
                        custSel.dispatchEvent(new Event('change', { bubbles: true }));
                    }

                    recompute();
                    dong();

                    /* Báo rõ những gì KHÔNG chép được. Im lặng bỏ bớt dòng là
                       kiểu sai tệ nhất ở đây: người lập tưởng đã chép đủ, gửi
                       cho khách một đơn bán thiếu mục. */
                    var bo = j.bo_qua || {};
                    var canhBao = [];
                    if (bo.da_xoa)    canhBao.push(bo.da_xoa + ' dong co mat hang da bi xoa');
                    if (bo.ngung_ban) canhBao.push(bo.ngung_ban + ' dong co mat hang da ngung kinh doanh');
                    if (canhBao.length){
                        alert('Da chep tu ' + j.quote_no + '.\n\nBo qua: ' + canhBao.join(', ') + '.');
                    }
                })
                .catch(function (){ alert('Không đọc được đơn bán'); });
        }

        nut.addEventListener('click', function (){
            // Chép là THAY SẠCH, nên đang có dòng thì phải hỏi trước
            var dangCo = bang.hang.dem() + bang.dichvu.dem();
            if (dangCo > 0 &&
                !confirm('Phiếu đang có ' + dangCo + ' dòng.\nChép từ đơn bán cũ sẽ THAY TOÀN BỘ. Tiếp tục?')) return;
            mo();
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
