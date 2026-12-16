<?php
// Dữ liệu dropdown dòng hàng
$partJs = [];
foreach ($parts as $p){
    $label = $p['code'] . ' - ' . $p['name'] . (!empty($p['unit_name']) ? ' (' . $p['unit_name'] . ')' : '');
    $partJs[] = ['id' => (int) $p['id'], 'label' => $label, 'img' => !empty($p['image']) ? _WEB_URL . '/public/assets/uploads/parts/' . $p['image'] : ''];
}
// Dòng khởi tạo (giữ khi lỗi validate)
$initRows = [];
if (!empty($old['line_part']) && is_array($old['line_part'])){
    foreach ($old['line_part'] as $i => $p){
        $initRows[] = [
            'part_id'  => (int) $p,
            'qty'      => isset($old['line_qty'][$i]) ? $old['line_qty'][$i] : '',
            'cost'     => isset($old['line_cost'][$i]) ? $old['line_cost'][$i] : '',
            'loc_id'   => isset($old['line_loc_id'][$i]) ? (int) $old['line_loc_id'][$i] : 0,
            'note'     => isset($old['line_note'][$i]) ? $old['line_note'][$i] : '',
        ];
    }
}
// Vị trí trong kho cho select (id, kho, đường dẫn)
$locJs = [];
foreach ($locations as $l){
    $locJs[] = ['id' => (int) $l['id'], 'wh' => (int) $l['warehouse_id'], 'path' => $l['full_path']];
}
$selType = !empty($old['type']) ? $old['type'] : 'nhap_mua';
?>
<form action="" method="post">
    <?php echo csrf_field(); ?>

    @if (!empty($msg))
    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
    @endif
    @if (!empty($msgError))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-dolly-flatbed mr-2"></i>{{$page_name}}</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Loại phiếu <span class="text-danger">*</span></label>
                    <?php /* $typesChon, KHÔNG phải $types: loại "Tồn kho đầu kỳ" chỉ
                             sinh ra từ màn Kho › Tồn kho đầu kỳ, nơi có chốt riêng
                             (mặt hàng phải chưa có phát sinh ở kho đó). Cho chọn tay
                             ở đây là đi vòng qua đúng chốt ấy, mà phiếu vẫn mang nhãn
                             "Tồn kho đầu kỳ" nên nhìn vào tưởng đã qua. */ ?>
                    <select name="type" class="form-control">
                        @foreach ($typesChon as $k => $label)
                        <option value="{{$k}}" {{$selType==$k?'selected':''}}>{{$label}}</option>
                        @endforeach
                    </select>
                    {!! !empty($errors['type'])?'<small class="text-danger">'.e($errors['type']).'</small>':false !!}
                </div>
                <div class="form-group col-md-3">
                    <label>Ngày <span class="text-danger">*</span></label>
                    <input type="date" name="receipt_date" class="form-control" value="{{!empty($old['receipt_date'])?$old['receipt_date']:$today}}"/>
                    {!! !empty($errors['receipt_date'])?'<small class="text-danger">'.e($errors['receipt_date']).'</small>':false !!}
                </div>
                <div class="form-group col-md-6">
                    <label>Kho nhập <span class="text-danger">*</span></label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">— Chọn kho —</option>
                        @foreach ($warehouses as $w)
                        <option value="{{$w['id']}}" {{(!empty($old['warehouse_id']) && $old['warehouse_id']==$w['id'])?'selected':''}}>{{$w['code'].' - '.$w['name']}}</option>
                        @endforeach
                    </select>
                    {!! !empty($errors['warehouse_id'])?'<small class="text-danger">'.e($errors['warehouse_id']).'</small>':false !!}
                </div>
            </div>
            <?php
            /* Đối tượng chọn giống phiếu thu / chi (khách 30/11/2026) */
            echo o_doi_tuong_phieu_kho([
                'dt_loai'    => !empty($old['dt_loai']) ? $old['dt_loai'] : 'partner',
                'partner_id' => !empty($old['partner_id']) ? $old['partner_id'] : 0,
                'user_id'    => !empty($old['user_id']) ? $old['user_id'] : 0,
                'dt_ten'     => !empty($old['dt_ten']) ? $old['dt_ten'] : '',
            ], (array) $partners, (array) $dsNhanVien, !empty($errors['doi_tuong']) ? $errors['doi_tuong'] : '');
            ?>
            <div class="form-row">
                <div class="form-group col-md-8">
                    <label>Diễn giải</label>
                    <input type="text" name="reason" class="form-control" value="{{!empty($old['reason'])?$old['reason']:''}}"/>
                </div>
            </div>
            <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Ghi sổ sẽ cập nhật tồn kho theo bình quân gia quyền.</p>
        </div>
    </div>

    <div class="card card-outline card-info">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list-ol mr-2"></i>Dòng hàng nhập</h3>
            <div class="card-tools"><button type="button" id="add-line" class="btn btn-sm btn-info"><i class="fas fa-plus mr-1"></i> Thêm dòng</button></div>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm mb-0 bang-dong-kho">
                <thead>
                    <tr>
                        <th style="width:32%">Hàng hoá</th>
                        <th style="width:12%" class="text-right">Số lượng</th>
                        <th style="width:16%" class="text-right">Đơn giá</th>
                        <th style="width:16%" class="text-right">Thành tiền</th>
                        <th>Vị trí / Ghi chú</th>
                        <th style="width:44px"></th>
                    </tr>
                </thead>
                <tbody id="lines"></tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-right">Tổng cộng</th>
                        <th class="text-right"><span id="lines-total">0</span> ₫</th>
                        <th colspan="2"></th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php /* Màn hẹp: "Tổng cộng" trong <tfoot> chạy theo lưới cột, nằm ngoài vùng nhìn
                 thấy — hiện khối này ngoài vùng cuộn (như báo giá / đơn mua). */ ?>
        <div class="tong-man-hep px-3 py-2 border-top"><div class="tong-man-hep__cuoi"><span>Tổng cộng</span><span><span id="lines-total-hep">0</span> ₫</span></div></div>
        {!! !empty($errors['lines'])?'<div class="card-body py-2"><small class="text-danger">'.e($errors['lines']).'</small></div>':false !!}
    </div>

    <div class="card"><div class="card-body">
        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Lưu (nháp)</button>
        <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-default"><i class="fas fa-arrow-left mr-1"></i> Quay lại</a>
    </div></div>
</form>

<?php /* Gộp dòng trùng mặt hàng — dùng chung 8 màn phiếu kho (khách 25/11/2026). */ ?>
<script src="{{asset('public/assets/js/dong-hang-kho.js')}}"></script>
<script>
(function () {
    var PARTS = {!! json_encode($partJs, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};
    var INIT  = {!! json_encode($initRows, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};
    var LOCS  = {!! json_encode($locJs, JSON_HEX_TAG|JSON_UNESCAPED_UNICODE) !!};
    var whSelect = document.querySelector('select[name="warehouse_id"]');

    // Vị trí đang bật của kho đang chọn
    function currentWh(){ return whSelect ? whSelect.value : ''; }
    function locsOfWh(){ var wh = currentWh(); return LOCS.filter(function(l){ return String(l.wh) === String(wh); }); }
    function whHasLocs(){ return locsOfWh().length > 0; }

    // Dựng/nạp lại 1 select vị trí, giữ lựa chọn cũ nếu còn hợp lệ
    function fillLocSelect(sel, selected){
        var opts = locsOfWh();
        sel.innerHTML = '';
        var o0 = document.createElement('option');
        o0.value = '';
        o0.textContent = opts.length ? '— Chọn vị trí —' : '(kho chưa khai báo vị trí)';
        sel.appendChild(o0);
        opts.forEach(function(l){
            var o = document.createElement('option'); o.value = l.id; o.textContent = l.path;
            if (String(l.id) === String(selected)) o.selected = true;
            sel.appendChild(o);
        });
        sel.required = opts.length > 0;
    }

    var tbody = document.getElementById('lines');
    var totalEl = document.getElementById('lines-total');
    function fmt(n){ return (n || 0).toLocaleString('vi-VN'); }
    function num(v){ return parseFloat(String(v || '').replace(/[^\d.]/g, '')) || 0; }
    function money(v){ return parseInt(String(v || '').replace(/[^\d]/g, ''), 10) || 0; }

    function recompute(){
        var t = 0;
        tbody.querySelectorAll('.line-row').forEach(function (r){
            var q = num(r.querySelector('.qty').value);
            var c = money(r.querySelector('.cost').value);
            var amt = Math.round(q * c);
            r.querySelector('.amt').textContent = fmt(amt);
            t += amt;
        });
        totalEl.textContent = fmt(t); var tHep = document.getElementById('lines-total-hep'); if (tHep) tHep.textContent = fmt(t);
    }

    function buildSelect(name, opts, selected){
        var s = document.createElement('select'); s.name = name; s.className='form-control form-control-sm js-search'; s.setAttribute('data-placeholder','— Chọn hàng hoá —');
        var o0 = document.createElement('option'); o0.value=''; o0.textContent='— Chọn hàng hoá —'; s.appendChild(o0);
        opts.forEach(function (op){ var o = document.createElement('option'); o.value=op.id; o.textContent=op.label; if (op.img) o.setAttribute('data-img', op.img); if (String(op.id)===String(selected)) o.selected=true; s.appendChild(o); });
        return s;
    }
    function td(child, cls){ var t = document.createElement('td'); if (cls) t.className = cls; if (child) t.appendChild(child); return t; }
    function inp(name, cls, val){ var i = document.createElement('input'); i.type='text'; i.name=name; i.className='form-control form-control-sm '+cls; i.value=val||''; return i; }

    function addRow(data){
        data = data || {};
        var tr = document.createElement('tr'); tr.className = 'line-row';
        tr.appendChild(td(buildSelect('line_part[]', PARTS, data.part_id)));

        var q = inp('line_qty[]', 'qty text-right', data.qty); soLuong(q); q.addEventListener('input', recompute);
        tr.appendChild(td(q));
        var c = oTien(inp('line_cost[]', 'cost text-right', data.cost)); c.addEventListener('input', recompute);
        tr.appendChild(td(c));

        var amtTd = document.createElement('td'); amtTd.className='text-right align-middle';
        var amtSpan = document.createElement('span'); amtSpan.className='amt'; amtSpan.textContent='0'; amtTd.appendChild(amtSpan);
        tr.appendChild(amtTd);

        var wrap = document.createElement('div'); wrap.className='d-flex';
        var loc = document.createElement('select'); loc.name='line_loc_id[]'; loc.className='form-control form-control-sm loc-sel mr-1'; loc.style.maxWidth='150px';
        fillLocSelect(loc, data.loc_id);
        var note = inp('line_note[]', '', data.note); note.placeholder='Ghi chú';
        wrap.appendChild(loc); wrap.appendChild(note);
        tr.appendChild(td(wrap));

        var rm = document.createElement('button'); rm.type='button'; rm.className='btn btn-sm btn-outline-danger rm-row nut-xoa-dong'; rm.innerHTML='<i class="fas fa-trash-alt"></i>'; rm.title='Xoá dòng';
        tr.appendChild(td(rm, 'text-center'));

        tbody.appendChild(tr); recompute();
    }

    document.getElementById('add-line').addEventListener('click', function (){ addRow(); });
    tbody.addEventListener('click', function (e){ var nutX = e.target && e.target.closest ? e.target.closest('.rm-row') : null; if (nutX){ var r=nutX.closest('.line-row'); if (r) r.remove(); recompute(); } });
    // Đổi kho -> nạp lại danh sách vị trí cho mọi dòng
    if (whSelect){ whSelect.addEventListener('change', function (){ tbody.querySelectorAll('.loc-sel').forEach(function (sel){ fillLocSelect(sel, sel.value); }); }); }
    if (INIT.length){ INIT.forEach(addRow); } else { addRow(); }
})();
</script>
