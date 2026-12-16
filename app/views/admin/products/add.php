<?php
// Đời xe gom theo HÃNG -> MODEL. Khách ghi 25/11/2026 "Bỏ phần dài này đi, click
// vào công ty mới hiện ra": bản cũ in mọi cặp hãng–model thành một cột dài phải
// cuộn mãi. Nay mỗi hãng một khối gập, bấm mới hiện (tests/DoiXeGapTheoHangTest.php).
$fitBrands = [];
if (!empty($carYears)){
    foreach ($carYears as $cy){
        $fitBrands[$cy['brand_name']][$cy['model_name']][] = $cy;
    }
}
$sel = !empty($selFitments) ? $selFitments : [];
if (!empty($old['fitments']) && is_array($old['fitments'])){
    $sel = array_map('intval', $old['fitments']);
}
?>
<form action="" method="post" enctype="multipart/form-data">
    {!! ngu_canh_website() ? '<input type="hidden" name="nguon" value="web"/>' : '' !!}
    <?php echo csrf_field(); ?>

    @if (!empty($msg))
    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
    @endif
    @if (!empty($msgError))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
    @endif

    <div class="row">
        <!-- Cột trái: thông tin hàng hoá -->
        <div class="col-lg-7">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-box mr-2"></i>{{$page_name}}</h3></div>
                <div class="card-body">
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label>Mã hàng hoá <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="code" placeholder="VD: PT-0001" value="{{!empty($old['code'])?$old['code']:''}}"/>
                            {!! !empty($errors['code'])?'<small class="text-danger">'.e($errors['code']).'</small>':false !!}
                        </div>
                        <div class="form-group col-md-6 js-theo-loai" data-loai="part">
                            <label>Mã OEM</label>
                            <input type="text" class="form-control" name="oem_code" value="{{!empty($old['oem_code'])?$old['oem_code']:''}}"/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Tên hàng hoá <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="name" placeholder="VD: Lọc gió động cơ" value="{{!empty($old['name'])?$old['name']:''}}"/>
                        {!! !empty($errors['name'])?'<small class="text-danger">'.e($errors['name']).'</small>':false !!}
                    </div>

                    <div class="form-group">
                        <label>Đường dẫn (slug)</label>
                        <input type="text" class="form-control" name="slug" placeholder="Bỏ trống sẽ tự sinh từ tên" value="{{!empty($old['slug'])?$old['slug']:''}}"/>
                        {!! !empty($errors['slug'])?'<small class="text-danger">'.e($errors['slug']).'</small>':false !!}
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Loại <span class="text-danger">*</span></label>
                            <select name="item_type" class="form-control">
                                @foreach (PartsModel::$loaiHang as $ma => $ten)
                                <option value="{{$ma}}" {{(!empty($old['item_type']) && $old['item_type']==$ma)?'selected':''}}>{{$ten}}</option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                Dịch vụ không có tồn kho: không nhập/xuất kho, bán ra không bị chặn vì thiếu hàng.
                            </small>
                        </div>
                        <div class="form-group col-md-8">
                            <label>Nhóm hàng</label>
                            <div class="input-group">
                                <select name="category_id" class="form-control">
                                    <option value="">— Không phân loại —</option>
                                    @if (!empty($categories))
                                        @foreach ($categories as $c)
                                        <option value="{{$c['id']}}" {{(!empty($old['category_id']) && $old['category_id']==$c['id'])?'selected':''}}>{!! str_repeat('— ', (int)$c['depth']).e($c['name']) !!}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-cat', 'category_id', ['nhan' => 'nhóm hàng', 'vd' => 'VD: Lọc gió']) !!}</div>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Đơn vị tính</label>
                            <div class="input-group">
                                <select name="unit_id" class="form-control">
                                    <option value="">—</option>
                                    @if (!empty($units))
                                        @foreach ($units as $u)
                                        <option value="{{$u['id']}}" {{(!empty($old['unit_id']) && $old['unit_id']==$u['id'])?'selected':''}}>{{$u['name']}}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-unit', 'unit_id', ['nhan' => 'đơn vị tính', 'vd' => 'VD: Cái']) !!}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-row js-theo-loai" data-loai="part equipment">
                        <div class="form-group col-md-4">
                            <label>Thương hiệu</label>
                            <div class="input-group">
                                <select name="brand_id" class="form-control">
                                    <option value="">—</option>
                                    @if (!empty($brands))
                                        @foreach ($brands as $b)
                                        <option value="{{$b['id']}}" {{(!empty($old['brand_id']) && $old['brand_id']==$b['id'])?'selected':''}}>{{$b['name']}}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-brand', 'brand_id', ['nhan' => 'thương hiệu', 'vd' => 'VD: Denso']) !!}</div>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Hãng sản xuất</label>
                            <div class="input-group">
                                <select name="manufacturer_id" class="form-control">
                                    <option value="">—</option>
                                    @if (!empty($manufacturers))
                                        @foreach ($manufacturers as $m)
                                        <option value="{{$m['id']}}" {{(!empty($old['manufacturer_id']) && $old['manufacturer_id']==$m['id'])?'selected':''}}>{{$m['name']}}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-mnf', 'manufacturer_id', ['nhan' => 'nhà sản xuất', 'vd' => 'VD: Denso Việt Nam']) !!}</div>
                            </div>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Xuất xứ</label>
                            <div class="input-group">
                                <select name="origin_id" class="form-control">
                                    <option value="">—</option>
                                    @if (!empty($origins))
                                        @foreach ($origins as $o)
                                        <option value="{{$o['id']}}" {{(!empty($old['origin_id']) && $old['origin_id']==$o['id'])?'selected':''}}>{{$o['name']}}</option>
                                        @endforeach
                                    @endif
                                </select>
                                <div class="input-group-append">{!! nut_them_nhanh('part-origin', 'origin_id', ['nhan' => 'xuất xứ', 'vd' => 'VD: Thái Lan']) !!}</div>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label>Giá bán (₫) <span class="text-danger">*</span></label>
                            <input type="number" min="0" step="1" class="form-control" name="price" placeholder="VD: 350000" value="{{!empty($old['price'])?$old['price']:''}}"/>
                            {!! !empty($errors['price'])?'<small class="text-danger">'.e($errors['price']).'</small>':false !!}
                        </div>
                        <div class="form-group col-md-4">
                            <label>Giá khuyến mãi (₫)</label>
                            <input type="number" min="0" step="1" class="form-control" name="sale_price" value="{{!empty($old['sale_price'])?$old['sale_price']:''}}"/>
                        </div>
                        <div class="form-group col-md-3">
                            <label>Bảo hành (tháng)</label>
                            <input type="number" class="form-control" name="warranty_month" value="{{!empty($old['warranty_month'])?$old['warranty_month']:''}}"/>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group col-md-5 mb-0">
                            <label>Chi phí cộng vào giá vốn (₫)</label>
                            <input type="number" min="0" step="1" class="form-control" name="cost_extra" placeholder="VD: 20000" value="{{!empty($old['cost_extra'])?$old['cost_extra']:''}}"/>
                            <small class="form-text text-muted">Vận chuyển, bao bì, công lắp… Bảng tính giá cộng khoản này vào giá vốn rồi mới nhân hệ số lãi của nhóm khách. Để trống là 0.</small>
                        </div>
                    </div>

                    <?php /* VAT NHẬP / VAT XUẤT — khách 25/11/2026: "thêm vào hàng hóa 2 trường
                             (VAT nhập, VAT xuất) dùng cho các phiếu mua hàng và bán hàng".
                             Chỉ CHỌN 0 / 5 / 8 / 10. "Theo phiếu" = dòng lấy VAT mặc định
                             đầu phiếu. */ ?>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>VAT nhập (%)</label>
                            {!! o_chon_vat('vat_in', isset($old['vat_in']) ? $old['vat_in'] : null, ['theo_phieu' => true]) !!}
                            <small class="form-text text-muted">Thuế suất khi mua — tự điền vào dòng đơn mua.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label>VAT xuất (%)</label>
                            {!! o_chon_vat('vat_out', isset($old['vat_out']) ? $old['vat_out'] : null, ['theo_phieu' => true]) !!}
                            <small class="form-text text-muted">Thuế suất khi bán — tự điền vào dòng đơn bán, hoá đơn.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Mô tả</label>
                        <textarea class="form-control" name="description" rows="3">{{!empty($old['description'])?$old['description']:''}}</textarea>
                    </div>

                    <?php /* VIDEO — khách 25/11/2026 "Thêm thông số cơ bản, video". Một link
                             YouTube; trang sản phẩm có tab Video. */ ?>
                    <div class="form-group">
                        <label>Video <span class="text-muted small">(link YouTube — bỏ trống nếu không có)</span></label>
                        <input type="text" class="form-control" name="video_url" value="{{!empty($old['video_url'])?$old['video_url']:''}}" placeholder="https://www.youtube.com/watch?v=..."/>
                        {!! !empty($errors['video_url'])?'<small class="text-danger">'.e($errors['video_url']).'</small>':false !!}
                    </div>


                    <?php /* META SEO — tài liệu khách 05/11/2026, Frontend mục 5:
                             "chọn sửa để bổ sung thêm các trường meta seo".
                             Để trống vẫn đúng: trang chi tiết tự lấy tên hàng và mô tả. */ ?>
                    <div class="form-row">
                        <div class="form-group col-md-5">
                            <label class="small text-muted">SEO — Thẻ meta tiêu đề</label>
                            <?php /* Textarea — xem lý do ở app/views/admin/news/add.php. */ ?>
                            <textarea id="o-meta-title" name="meta_title" class="form-control form-control-sm" rows="2">{{!empty($old['meta_title'])?$old['meta_title']:''}}</textarea>
                        </div>
                        <div class="form-group col-md-7">
                            <label class="small text-muted">SEO — Thẻ meta mô tả</label>
                            <textarea id="o-meta-desc" name="meta_description" class="form-control form-control-sm" rows="2">{{!empty($old['meta_description'])?$old['meta_description']:''}}</textarea>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Ảnh sản phẩm</label>
                        <div class="custom-file">
                            <input type="file" name="images[]" id="imgs" class="custom-file-input" accept="image/*" multiple/>
                            <label class="custom-file-label" for="imgs">Chọn ảnh (có thể nhiều)...</label>
                        </div>
                        <small class="form-text text-muted">
                            JPG, PNG, GIF, WEBP · tối đa 3MB mỗi ảnh. Chọn nhiều ảnh cùng lúc —
                            ảnh đầu tiên là ảnh đại diện, các ảnh còn lại chạy slide ở trang chi tiết.
                            Lưu xong vào trang sửa để đổi ảnh đại diện hoặc sắp xếp lại.
                        </small>
                    </div>

                    <div class="form-group mb-0">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" name="status" id="status" value="1" checked/>
                            <label class="custom-control-label" for="status">Đang kinh doanh</label>
                        </div>
                        <small class="form-text text-muted mb-2">
                            Tắt là gỡ khỏi mọi nơi: website, hoá đơn, đơn bán, phiếu kho.
                        </small>

                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" name="show_on_web" id="show_on_web" value="1" checked/>
                            <label class="custom-control-label" for="show_on_web">Hiển thị website</label>
                        </div>
                        <small class="form-text text-muted">
                            Tắt là chỉ gỡ khỏi website; vẫn xuất hoá đơn và nhập/xuất kho bình thường.
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột phải: lắp cho đời xe -->
        <div class="col-lg-5">
            <div class="card card-outline card-info js-theo-loai" data-loai="part">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-link mr-2"></i>Lắp cho đời xe</h3></div>
                <div class="card-body">
                    @if (empty($fitBrands))
                    <p class="text-muted mb-0"><i class="fas fa-info-circle mr-1"></i> Chưa có đời xe nào. Hãy tạo <b>Hãng → Model → Đời xe</b> trước.</p>
                    @else
                    <input type="text" id="fit-filter" class="form-control form-control-sm mb-2" placeholder="Lọc nhanh: gõ hãng / model / năm..."/>
                    <p class="text-muted small mb-1">Bấm vào hãng xe để chọn model, đời xe.</p>
                    <div style="max-height:460px;overflow:auto">
                        @foreach ($fitBrands as $hang => $models)
                        <?php
                        $demTick = 0;
                        foreach ($models as $__rs) foreach ($__rs as $__cy) if (in_array((int) $__cy['id'], $sel, true)) $demTick++;
                        ?>
                        <details class="fit-brand border rounded mb-1">
                            <summary class="px-2 py-1 font-weight-bold text-primary" style="cursor:pointer">{{$hang}}
                                <span class="badge badge-info ml-1 fit-dem" {!! $demTick > 0 ? '' : 'style="display:none"' !!}>{{$demTick}} đã chọn</span>
                            </summary>
                            <div class="px-2 pb-2">
                            @foreach ($models as $model => $rows)
                            <div class="fit-group mb-1">
                                <div class="small font-weight-bold mb-1">{{$model}}</div>
                                @foreach ($rows as $cy)
                                    <?php
                                    $label   = $cy['year_from'] . (!empty($cy['year_to']) ? '–' . $cy['year_to'] : '+');
                                    $checked = in_array((int) $cy['id'], $sel, true) ? 'checked' : '';
                                    ?>
                                    <div class="custom-control custom-checkbox fit-item" data-label="{{ mb_strtolower($hang.' '.$model.' '.$label) }}">
                                        <input type="checkbox" class="custom-control-input" name="fitments[]" value="{{$cy['id']}}" id="fit-{{$cy['id']}}" {!! $checked !!}/>
                                        <label class="custom-control-label" for="fit-{{$cy['id']}}">{{$label}}</label>
                                    </div>
                                @endforeach
                            </div>
                            @endforeach
                            </div>
                        </details>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>

            <!-- Thông số kỹ thuật (TASK_90) — gửi qua attr[attribute_id] -->
            <div class="card card-outline card-info">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-ruler-horizontal mr-2"></i>Thông số kỹ thuật</h3></div>
                <div class="card-body">
                    @if (empty($attributes))
                    <p class="text-muted mb-0"><i class="fas fa-info-circle mr-1"></i> Chưa có thông số nào. Tạo ở menu <b>Thông số kỹ thuật</b>.</p>
                    @else
                        @foreach ($attributes as $at)
                        <div class="form-group row mb-2 js-theo-loai" data-loai="{{$at['item_types']}}">
                            <label class="col-5 col-form-label col-form-label-sm">{{$at['name']}}{!! !empty($at['unit']) ? ' <span class="text-muted">('.e($at['unit']).')</span>' : '' !!}</label>
                            <div class="col-7">
                                <input type="text" class="form-control form-control-sm" name="attr[{{$at['id']}}]" value="{{ isset($attrValues[$at['id']]) ? $attrValues[$at['id']] : '' }}"/>
                            </div>
                        </div>
                        @endforeach
                        <p class="text-muted mb-0 js-khong-co-thong-so" style="display:none">
                            <i class="fas fa-info-circle mr-1"></i> Loại hàng này chưa có thông số nào.
                            Thêm ở menu <b>Thông số kỹ thuật</b> và tick đúng loại.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Phụ kiện đi kèm (TASK_81) — nằm trong form chính, gửi qua related[] -->
    <div class="card card-outline card-secondary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-plus-square mr-2"></i>Phụ kiện đi kèm</h3></div>
        <div class="card-body">
            <div class="position-relative" style="max-width:520px">
                <input type="text" id="rel-search" class="form-control" autocomplete="off"
                       placeholder="Gõ tên hoặc mã hàng hoá để thêm..."
                       data-url="{{_WEB_URL.'/admin/products/search-json'}}" data-exclude="0"/>
                <div id="rel-results" class="list-group position-absolute w-100 shadow-sm" style="z-index:30;max-height:240px;overflow:auto;display:none"></div>
            </div>
            <div id="rel-selected" class="mt-2 d-flex flex-wrap">
                @if (!empty($relatedParts))
                    @foreach ($relatedParts as $rp)
                    <span class="badge badge-light border p-2 mr-1 mb-1 rel-chip" data-id="{{$rp['id']}}">
                        {{$rp['code'].' — '.$rp['name']}}
                        <input type="hidden" name="related[]" value="{{$rp['id']}}"/>
                        <a href="#" class="text-danger ml-1 rel-remove">&times;</a>
                    </span>
                    @endforeach
                @endif
            </div>
            <small class="text-muted">Chọn các hàng hoá gợi ý bán kèm sản phẩm này.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Thêm hàng hoá</button>
            <a href="{{_WEB_URL.'/admin/'.$routeBase.ngu_canh_qs()}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Quay lại</a>
        </div>
    </div>
</form>

<script>
(function () {
    var box = document.getElementById('fit-filter');
    if (!box) return;
    /* Số đời đã tick hiện ngay trên dòng hãng — gập lại vẫn biết hãng nào đã chọn. */
    document.querySelectorAll('.fit-brand').forEach(function (b) {
        b.addEventListener('change', function () {
            var n = b.querySelectorAll('input[name="fitments[]"]:checked').length;
            var t = b.querySelector('.fit-dem');
            if (t){ t.textContent = n + ' đã chọn'; t.style.display = n ? '' : 'none'; }
        });
    });
    box.addEventListener('input', function () {
        var q = this.value.toLowerCase().trim();
        document.querySelectorAll('.fit-item').forEach(function (el) {
            el.style.display = el.getAttribute('data-label').indexOf(q) !== -1 ? '' : 'none';
        });
        document.querySelectorAll('.fit-group').forEach(function (g) {
            var any = g.querySelector('.fit-item:not([style*="none"])');
            g.style.display = any ? '' : 'none';
        });
        /* Gõ lọc thì tự mở hãng có kết quả; xoá ô lọc thì gập lại hết. */
        document.querySelectorAll('.fit-brand').forEach(function (b) {
            var any = b.querySelector('.fit-item:not([style*="none"])');
            b.style.display = any ? '' : 'none';
            b.open = q !== '' && !!any;
        });
    });
})();
</script>

<script>
(function () {
    var input = document.getElementById('rel-search');
    if (!input) return;
    var results  = document.getElementById('rel-results');
    var selected = document.getElementById('rel-selected');
    var url      = input.getAttribute('data-url');
    var exclude  = input.getAttribute('data-exclude') || '0';
    var timer    = null;

    function selectedIds() {
        return Array.prototype.map.call(
            selected.querySelectorAll('input[name="related[]"]'),
            function (i) { return i.value; }
        );
    }
    function hideResults() { results.style.display = 'none'; results.innerHTML = ''; }
    function addChip(id, label) {
        if (selectedIds().indexOf(String(id)) !== -1) return;
        var span = document.createElement('span');
        span.className = 'badge badge-light border p-2 mr-1 mb-1 rel-chip';
        span.setAttribute('data-id', id);
        span.appendChild(document.createTextNode(label + ' '));
        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'related[]'; inp.value = id;
        span.appendChild(inp);
        var rm = document.createElement('a');
        rm.href = '#'; rm.className = 'text-danger ml-1 rel-remove'; rm.textContent = '×';
        span.appendChild(rm);
        selected.appendChild(span);
    }

    input.addEventListener('input', function () {
        var q = this.value.trim();
        clearTimeout(timer);
        if (q === '') { hideResults(); return; }
        timer = setTimeout(function () {
            fetch(url + '?q=' + encodeURIComponent(q) + '&exclude=' + encodeURIComponent(exclude))
                .then(function (r) { return r.json(); })
                .then(function (list) {
                    results.innerHTML = '';
                    if (!list || !list.length) { hideResults(); return; }
                    list.forEach(function (p) {
                        var a = document.createElement('a');
                        a.href = '#';
                        a.className = 'list-group-item list-group-item-action py-1 px-2';
                        a.textContent = p.code + ' — ' + p.name;
                        a.addEventListener('click', function (e) {
                            e.preventDefault();
                            addChip(p.id, p.code + ' — ' + p.name);
                            input.value = ''; hideResults();
                        });
                        results.appendChild(a);
                    });
                    results.style.display = 'block';
                })
                .catch(function () { hideResults(); });
        }, 250);
    });

    selected.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('rel-remove')) {
            e.preventDefault();
            var chip = e.target.closest('.rel-chip');
            if (chip) chip.remove();
        }
    });

    document.addEventListener('click', function (e) {
        if (e.target !== input && !results.contains(e.target)) hideResults();
    });
})();
</script>

<script>
// Hiện số ảnh đã chọn lên nhãn (Bootstrap custom-file không tự làm)
document.addEventListener('change', function (e) {
    if (e.target && e.target.id === 'imgs') {
        var n = e.target.files.length;
        var lbl = e.target.parentNode.querySelector('.custom-file-label');
        if (lbl) lbl.textContent = n > 0 ? (n + ' ảnh đã chọn') : 'Chọn ảnh (có thể nhiều)...';
    }
});
</script>
<script src="{{asset('public/assets/js/seo-slug.js')}}"></script>
<script>
/* Tự điền đường dẫn theo tên hàng + thanh màu độ dài SEO.
   Mức 50–70 / 120–160 là khoảng Google hay cắt chuỗi; số khách ghi trong
   tài liệu (65–70 và 150) nằm gọn trong hai khoảng này. */
(function(){
    var ten  = document.querySelector('[name="name"]');
    var slug = document.querySelector('[name="slug"]');
    if (window.oSlugTuTieuDe) window.oSlugTuTieuDe(ten, slug);
    if (window.oDoDaiSeo){
        window.oDoDaiSeo(document.getElementById('o-meta-title'), 50, 70);
        window.oDoDaiSeo(document.getElementById('o-meta-desc'), 120, 160);
    }
})();
</script>
<script src="{{asset('public/assets/js/soan-thao.js')}}"></script>
<script>
/* Ô Mô tả thành bộ soạn thảo — khách ghi 25/11/2026 "các mô tả thiếu bộ ckeditor
   hoặc tương đương". Thiếu file js thì ô vẫn là textarea gõ được. */
(function(){
    if (window.oSoanThao) window.oSoanThao(document.querySelector('[name="description"]'));
})();
</script>
<script src="{{asset('public/assets/js/them-nhanh.js')}}"></script>
