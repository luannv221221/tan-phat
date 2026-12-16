<?php
/* Form dịch vụ — CỐ TÌNH gọn hơn form hàng hoá.
   Bắt buộc đúng 2 ô: Tên và Giá. Mọi ô còn lại bỏ trống vẫn lưu được.
   Không có mã OEM / thương hiệu / hãng / xuất xứ / lắp cho đời xe / thông số
   kỹ thuật / ảnh — dịch vụ không mang mấy thuộc tính đó. */
$o = function($key, $default = '') use ($old){ return isset($old[$key]) ? $old[$key] : $default; };
?>
<div class="row justify-content-center">
    <div class="col-md-10 col-lg-8">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-plus-circle mr-2"></i>{{$page_name}}</h3>
            </div>

            <form action="" method="post">
                <?php echo csrf_field(); ?>
                <div class="card-body">
                    @if (!empty($msg))
                    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
                    @endif
                    @if (!empty($msgError))
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
                    @endif

                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label>Tên dịch vụ <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" placeholder="Ví dụ: Thay dầu máy" value="{{$o('name')}}"/>
                            {!! !empty($errors['name'])?'<small class="text-danger">'.e($errors['name']).'</small>':false !!}
                        </div>
                        <div class="form-group col-md-4">
                            <label>Giá <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" min="0" step="1000" class="form-control text-right" name="price" value="{{$o('price')}}"/>
                                <div class="input-group-append"><span class="input-group-text">₫</span></div>
                            </div>
                            {!! !empty($errors['price'])?'<small class="text-danger">'.e($errors['price']).'</small>':false !!}
                        </div>
                    </div>

                    <?php /* VAT NHẬP / VAT XUẤT — khách 25/11/2026: "thêm vào hàng hóa 2 trường
                             (VAT nhập, VAT xuất) dùng cho các phiếu mua hàng và bán hàng".
                             Dịch vụ cũng lên báo giá / hoá đơn nên có đủ hai ô như hàng hoá. */ ?>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>VAT nhập (%)</label>
                            {!! o_chon_vat('vat_in', $o('vat_in', null), ['theo_phieu' => true]) !!}
                        </div>
                        <div class="form-group col-md-4">
                            <label>VAT xuất (%)</label>
                            {!! o_chon_vat('vat_out', $o('vat_out', null), ['theo_phieu' => true]) !!}
                            <small class="form-text text-muted">"Theo phiếu" = lấy VAT mặc định của đơn bán / hoá đơn.</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Mã dịch vụ</label>
                            <input type="text" class="form-control" name="code" placeholder="{{$maGoiY}}" value="{{$o('code')}}"/>
                            <small class="form-text text-muted">Bỏ trống sẽ tự đặt <code>{{$maGoiY}}</code>.</small>
                            {!! !empty($errors['code'])?'<small class="text-danger">'.e($errors['code']).'</small>':false !!}
                        </div>
                        <div class="form-group col-md-4">
                            <label>Nhóm dịch vụ</label>
                            <div class="input-group">
                                <select name="category_id" class="form-control">
                                    <option value="">— Không phân nhóm —</option>
                                    @foreach ($categories as $c)
                                    <option value="{{$c['id']}}" {{$o('category_id')==$c['id']?'selected':''}}>{{str_repeat('— ', (int)$c['depth']).$c['name']}}</option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-cat', 'category_id', ['nhan' => 'nhóm dịch vụ', 'vd' => 'VD: Dịch vụ đồng sơn']) !!}</div>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Đơn vị tính</label>
                            <div class="input-group">
                                <select name="unit_id" class="form-control">
                                    <option value="">— Không có —</option>
                                    @foreach ($units as $u)
                                    <option value="{{$u['id']}}" {{$o('unit_id')==$u['id']?'selected':''}}>{{$u['name']}}</option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-unit', 'unit_id', ['nhan' => 'đơn vị tính', 'vd' => 'VD: Lần']) !!}</div>
                            </div>
                            <small class="form-text text-muted">Dịch vụ hay dùng: Lần, Giờ, Gói.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Mô tả</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Nội dung công việc, phạm vi bảo hành...">{{$o('description')}}</textarea>
                    </div>

                    <div class="form-row mb-0">
                        <div class="form-group col-md-6 mb-0">
                            <?php /* Ô tick không tick thì trình duyệt không gửi gì. Input hidden cùng
                                     tên đứng trước để lúc nào cũng có giá trị gửi lên. */ ?>
                            <input type="hidden" name="status" value="0"/>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" name="status" id="status" value="1" {{$o('status','1')?'checked':''}}/>
                                <label class="custom-control-label" for="status">Đang nhận làm dịch vụ này</label>
                            </div>
                        </div>
                        <div class="form-group col-md-6 mb-0">
                            <input type="hidden" name="show_on_web" value="0"/>
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" name="show_on_web" id="show_on_web" value="1" {{$o('show_on_web')?'checked':''}}/>
                                <label class="custom-control-label" for="show_on_web">Hiển thị trên website</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Thêm mới</button>
                    <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Quay lại</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{asset('public/assets/js/soan-thao.js')}}"></script>
<script>
/* Ô Mô tả thành bộ soạn thảo — khách ghi 25/11/2026 "các mô tả thiếu bộ ckeditor
   hoặc tương đương". Thiếu file js thì ô vẫn là textarea gõ được. */
(function(){
    if (window.oSoanThao) window.oSoanThao(document.querySelector('[name="description"]'));
})();
</script>
<script src="{{asset('public/assets/js/them-nhanh.js')}}"></script>
