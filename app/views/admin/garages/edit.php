<?php
$val = function ($key) use ($item, $old) {
    if (isset($old[$key]) && $old[$key] !== '') return $old[$key];
    return isset($item[$key]) ? $item[$key] : '';
};
$batMaster = isset($old['is_master']) ? (int) $old['is_master'] === 1 : (int) $item['is_master'] === 1;
$batStatus = isset($old['status'])    ? (int) $old['status'] === 1    : (int) $item['status'] === 1;

/* Công tắc "Cho dùng chung dữ liệu từ tổng" (khách 30/11/2026, 000125). Form
   quay lại vì lỗi thì giữ đúng trạng thái người dùng vừa gạt. */
$coCongTac    = !empty($coCongTac);
$dangDungChung = !isset($dungChung) || !empty($dungChung);
$batDungChung = isset($old['co_o_dung_chung']) ? !empty($old['dung_chung_tong']) : $dangDungChung;
$tkTat        = isset($truocKhiTat) && is_array($truocKhiTat) ? $truocKhiTat : [];
$soTat        = function($k) use ($tkTat){ return isset($tkTat[$k]) ? (int) $tkTat[$k] : 0; };
?>
<div class="row justify-content-center">
    <div class="col-md-8 col-lg-7">
        <div class="card card-outline card-warning">
            <?php /* Form bọc CẢ đầu thẻ: công tắc dùng chung nằm cạnh tiêu đề (đúng
                     hình mẫu khách gửi) mà vẫn gửi cùng nút Cập nhật. */ ?>
            <form action="" method="post" enctype="multipart/form-data" id="form-sua-cong-ty">
            <?php echo csrf_field(); ?>
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-edit mr-2"></i>{{$page_name}}</h3>
                <div class="card-tools d-flex align-items-center flex-wrap" style="gap:.5rem">
                    @if ($coCongTac)
                    <div class="custom-control custom-switch" title="Tắt: công ty này không thấy hàng hoá và danh mục dùng chung của công ty tổng">
                        <input type="hidden" name="co_o_dung_chung" value="1"/>
                        <input type="checkbox" class="custom-control-input" name="dung_chung_tong" id="dung_chung_tong" value="1"
                               data-dang-bat="{{$dangDungChung?1:0}}" {{$batDungChung?'checked':''}}/>
                        <label class="custom-control-label font-weight-bold" for="dung_chung_tong">Cho dùng chung dữ liệu từ tổng</label>
                    </div>
                    @endif
                    <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-icon" title="Quay lại"><i class="fas fa-arrow-left"></i></a>
                </div>
            </div>

                <div class="card-body">
                    @if (!empty($msg))
                    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
                    @endif
                    @if (!empty($msgError))
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
                    @endif

                    @if ($coCongTac)
                    <?php /* Nói rõ công tắc làm gì NGAY DƯỚI nó — tắt là cả một công ty mất
                             danh mục, người bấm phải biết trước cái gì biến mất, cái gì còn. */ ?>
                    <div class="small text-muted border rounded px-2 py-2 mb-3 bg-light">
                        <b>Cho dùng chung dữ liệu từ tổng</b> —
                        <b>Bật</b> (mặc định): công ty thấy hàng hoá, danh mục dùng chung (nhóm hàng, thương hiệu,
                        hãng sản xuất, xuất xứ, đơn vị tính, thông số kỹ thuật), hãng bảo hiểm của công ty tổng
                        cộng với dữ liệu riêng của mình.
                        <b>Tắt</b>: công ty chỉ thấy dữ liệu <b>của chính mình</b> — hàng hoá và danh mục dùng chung của công ty
                        tổng biến khỏi mọi danh sách, ô chọn khi lập phiếu (đơn bán, hoá đơn, đơn mua, nhập / xuất /
                        kiểm kê / chuyển kho, tồn kho đầu kỳ), tìm kiếm, bảng tính giá, Hàng công ty kinh doanh và website
                        của công ty; không đặt hàng kho tổng được. Chứng từ cũ có hàng của công ty tổng vẫn mở, in được.
                        <br><b>Không theo công tắc này:</b> danh mục kế toán (tài khoản, loại phiếu — gán riêng ở nút
                        <i class="fas fa-book"></i> Danh mục kế toán của công ty, vì thiếu hệ thống tài khoản thì không lập được
                        phiếu thu / chi) và danh mục xe (hãng, model, đời xe, màu… dùng chung toàn hệ thống).
                    </div>

                    <?php /* CẢNH BÁO TRƯỚC KHI TẮT — bằng số, chỉ hiện khi gạt từ bật sang tắt.
                             data-* để màn hình (và bộ test) đọc được số mà không phải dò chữ. */ ?>
                    <div class="alert alert-warning py-2" id="canh-bao-tat-dung-chung" style="display:none"
                         data-chung-tu="{{$soTat('chung_tu')}}" data-ton-kho="{{$soTat('ton_kho')}}"
                         data-da-chon="{{$soTat('da_chon')}}" data-xep-chung="{{$soTat('xep_chung')}}">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <b>Sắp tắt dùng chung dữ liệu từ tổng.</b>
                        @if ($soTat('chung_tu') + $soTat('ton_kho') + $soTat('da_chon') + $soTat('xep_chung') > 0)
                        Công ty này đang dùng dữ liệu của công ty tổng:
                        <ul class="mb-1 pl-3">
                            @if ($soTat('chung_tu') > 0)
                            <li><b>{{$soTat('chung_tu')}}</b> mặt hàng đang nằm trên chứng từ — phiếu cũ vẫn mở, in được, nhưng phiếu mới không chọn được nữa.</li>
                            @endif
                            @if ($soTat('ton_kho') > 0)
                            <li><b>{{$soTat('ton_kho')}}</b> mặt hàng còn tồn trong kho của công ty — biến khỏi ô chọn hàng khi xuất bán / xuất kho / chuyển kho.</li>
                            @endif
                            @if ($soTat('da_chon') > 0)
                            <li><b>{{$soTat('da_chon')}}</b> mặt hàng đã chọn ở Hàng công ty kinh doanh — thôi hiện trên đơn bán và website (bật lại là có lại).</li>
                            @endif
                            @if ($soTat('xep_chung') > 0)
                            <li><b>{{$soTat('xep_chung')}}</b> hàng hoá riêng đang xếp vào danh mục / thương hiệu / đơn vị tính / thông số kỹ thuật của công ty tổng — sửa hàng đó thì phải chọn lại.</li>
                            @endif
                        </ul>
                        Vẫn tắt được; bấm <b>Cập nhật</b> để lưu.
                        @else
                        Công ty này chưa dùng hàng hoá nào của công ty tổng trên chứng từ hay trong kho — tắt không ảnh hưởng phiếu nào.
                        @endif
                    </div>
                    @endif

                    <?php /* Nói trước gara này đang gánh những gì — người sửa biết
                             mình đang đụng vào dữ liệu sống, không phải một dòng rỗng. */ ?>
                    @if (!empty($dangDung))
                    <div class="alert alert-info py-2">
                        <i class="fas fa-info-circle mr-1"></i> Công ty này đang có:
                        <?php
                        $__t = [];
                        foreach ($dangDung as $__nhan => $__n) $__t[] = '<b>' . (int) $__n . '</b> ' . e($__nhan);
                        echo implode(' · ', $__t);
                        ?>
                    </div>
                    @endif

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Mã công ty <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="code" value="{{$val('code')}}"/>
                            {!! !empty($errors['code'])?'<small class="text-danger">'.e($errors['code']).'</small>':false !!}
                        </div>
                        <div class="form-group col-md-8">
                            <label>Tên công ty <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" value="{{$val('name')}}"/>
                            {!! !empty($errors['name'])?'<small class="text-danger">'.e($errors['name']).'</small>':false !!}
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Địa chỉ</label>
                        <input type="text" class="form-control" name="address" value="{{$val('address')}}"/>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Điện thoại</label>
                            <input type="tel" class="form-control" name="phone" value="{{$val('phone')}}"/>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Thứ tự</label>
                            <input type="number" class="form-control" name="sort_order" value="{{$val('sort_order')}}"/>
                        </div>
                    </div>

                    <?php /* In lên đầu báo giá / hoá đơn / biên bản của gara này. Gara
                             độc lập là một doanh nghiệp riêng: phiếu phải mang tên, MST,
                             logo của chính gara, không phải của Tân Phát. */ ?>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Mã số thuế</label>
                            <input type="text" class="form-control" name="tax_code" value="{{$val('tax_code')}}"/>
                        </div>
                        <div class="form-group col-md-8">
                            <label>Email</label>
                            <input type="email" class="form-control" name="email" value="{{$val('email')}}"/>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Logo <span class="text-muted small">(in lên đầu phiếu — bỏ trống thì phiếu không có logo)</span></label>
                        @if (!empty($item['logo']))
                        <div class="mb-1"><img src="{{_WEB_URL.'/'.ltrim($item['logo'], '/')}}" alt="Logo" style="max-height:48px"/></div>
                        @endif
                        <input type="file" class="form-control-file" name="logo_file" accept="image/*"/>
                    </div>

                    @if ($laTong)
                    <p class="text-muted small"><span class="badge badge-info">Công ty tổng</span>
                        Nơi giữ hàng hoá và danh mục dùng chung cho mọi công ty — nên không có công tắc
                        "Cho dùng chung dữ liệu từ tổng"; bật / tắt ở màn Sửa của từng công ty.</p>
                    @endif

                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" name="status" id="status" value="1" {{$batStatus?'checked':''}}/>
                            <label class="custom-control-label" for="status">Hoạt động</label>
                        </div>
                    </div>
                </div>

                @if (!$laTong)
                <?php /* TÀI KHOẢN CHỦ GARA — màn Thêm có ba ô này, màn Sửa trước đây
                         không có: khai xong là không còn chỗ nào xem lại chủ gara đăng
                         nhập bằng email gì (khách báo 25/11/2026). Mật khẩu đã mã hoá
                         nên không hiện lại được — ô mật khẩu chỉ để ĐẶT MỚI. */
                $chuTen  = isset($old['chu_name'])  ? $old['chu_name']  : (!empty($chu) ? $chu['name']  : '');
                $chuMail = isset($old['chu_email']) ? $old['chu_email'] : (!empty($chu) ? $chu['email'] : '');
                ?>
                <div class="card-body border-top bg-light">
                    <h6 class="mb-1"><i class="fas fa-user-shield mr-1"></i> Tài khoản chủ công ty
                        @if (empty($chu))
                        <span class="text-muted small">(chưa có — khai đủ ba ô để tạo)</span>
                        @endif
                    </h6>
                    <p class="text-muted small mb-2">
                        @if (!empty($chu))
                        Đăng nhập bằng email dưới đây, tại địa chỉ riêng của công ty.
                        Mật khẩu đã được mã hoá nên không hiện lại được: <b>bỏ trống</b> ô mật khẩu
                        để giữ nguyên, <b>gõ mật khẩu mới</b> khi chủ công ty quên.
                        @if ((int) $chu['status'] !== 1)
                        <br><span class="text-danger">Tài khoản này đang bị tắt — bật lại ở màn Người dùng.</span>
                        @endif
                        @else
                        Tạo một tài khoản nhóm <b>Manager</b> thuộc công ty này. Để trống cả ba ô thì bỏ qua.
                        @endif
                    </p>
                    <div class="form-row">
                        <div class="form-group col-md-4 mb-0">
                            <label class="mb-1 small">Họ tên</label>
                            <input type="text" class="form-control" name="chu_name" value="{{$chuTen}}" autocomplete="off"/>
                        </div>
                        <div class="form-group col-md-4 mb-0">
                            <label class="mb-1 small">Email đăng nhập</label>
                            <input type="email" class="form-control" name="chu_email" value="{{$chuMail}}" autocomplete="off"/>
                        </div>
                        <div class="form-group col-md-4 mb-0">
                            <label class="mb-1 small">{{!empty($chu) ? 'Mật khẩu mới' : 'Mật khẩu'}} <span class="text-muted">(từ 6 ký tự)</span></label>
                            <input type="password" class="form-control" name="chu_password" autocomplete="new-password"
                                   placeholder="{{!empty($chu) ? 'Giữ nguyên' : ''}}"/>
                        </div>
                    </div>
                </div>
                @endif

                <div class="card-footer">
                    <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i> Cập nhật</button>
                    <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Quay lại</a>
                </div>
            </form>
        </div>
    </div>
</div>
@if ($coCongTac)
<script>
(function(){
    var o   = document.getElementById('dung_chung_tong');
    var hop = document.getElementById('canh-bao-tat-dung-chung');
    var f   = document.getElementById('form-sua-cong-ty');
    if (!o || !hop || !f) return;
    var dangBat = o.getAttribute('data-dang-bat') === '1';
    function ve(){ hop.style.display = (dangBat && !o.checked) ? '' : 'none'; }
    o.addEventListener('change', ve);
    ve();
    /* Hỏi lại một lần khi lưu mà công ty đang dùng dữ liệu tổng — vẫn cho tắt */
    f.addEventListener('submit', function(e){
        if (!dangBat || o.checked) return;
        var n = ['chung-tu', 'ton-kho', 'da-chon', 'xep-chung'].reduce(function(s, k){
            return s + (parseInt(hop.getAttribute('data-' + k), 10) || 0);
        }, 0);
        if (n > 0 && !window.confirm('Tắt dùng chung dữ liệu từ tổng cho công ty này?\n'
            + 'Hàng hoá và danh mục dùng chung của công ty tổng sẽ biến khỏi danh sách, ô chọn và website của công ty '
            + '(chứng từ cũ vẫn mở, in được). Xem chi tiết trong khung vàng.')){
            e.preventDefault();
        }
    });
})();
</script>
@endif
