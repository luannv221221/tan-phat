<?php
$partJs = [];
foreach ($parts as $p){ $partJs[] = ['id' => (int) $p['id'], 'label' => $p['code'] . ' - ' . $p['name'] . (!empty($p['unit_name']) ? ' (' . $p['unit_name'] . ')' : ''), 'img' => !empty($p['image']) ? _WEB_URL . '/public/assets/uploads/parts/' . $p['image'] : '']; }
$initRows = [];
if (!empty($old['line_part']) && is_array($old['line_part'])){
    foreach ($old['line_part'] as $i => $p){ $initRows[] = ['part_id' => (int) $p, 'actual' => isset($old['line_actual'][$i]) ? $old['line_actual'][$i] : '', 'note' => isset($old['line_note'][$i]) ? $old['line_note'][$i] : '']; }
}
?>
<form action="" method="post">
    <?php echo csrf_field(); ?>
    @if (!empty($msg))
    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
    @endif
    @if (!empty($msgError))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
    @endif

    <div class="card card-outline card-warning">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-clipboard-check mr-2"></i>{{$page_name}}</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Ngày <span class="text-danger">*</span></label>
                    <input type="date" name="take_date" class="form-control" value="{{!empty($old['take_date'])?$old['take_date']:$today}}"/>
                    {!! !empty($errors['take_date'])?'<small class="text-danger">'.e($errors['take_date']).'</small>':false !!}
                </div>
                <div class="form-group col-md-5">
                    <label>Kho kiểm kê <span class="text-danger">*</span></label>
                    <select name="warehouse_id" class="form-control">
                        <option value="">— Chọn kho —</option>
                        @foreach ($warehouses as $w)
                        <option value="{{$w['id']}}" {{(!empty($old['warehouse_id']) && $old['warehouse_id']==$w['id'])?'selected':''}}>{{$w['code'].' - '.$w['name']}}</option>
                        @endforeach
                    </select>
                    {!! !empty($errors['warehouse_id'])?'<small class="text-danger">'.e($errors['warehouse_id']).'</small>':false !!}
                </div>
                <div class="form-group col-md-4">
                    <label>Lý do</label>
                    <input type="text" name="reason" class="form-control" value="{{!empty($old['reason'])?$old['reason']:''}}"/>
                </div>
            </div>
            <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Nhập số lượng THỰC TẾ đếm được. Khi chốt, hệ thống so với tồn trên sổ và tự điều chỉnh: thừa thì nhập thêm, thiếu thì xuất bớt, theo giá vốn bình quân đang có.</p>
        </div>
    </div>

    <div class="card card-outline card-info">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list-ol mr-2"></i>Hàng hoá kiểm kê</h3>
            <div class="card-tools"><button type="button" id="add-line" class="btn btn-sm btn-info"><i class="fas fa-plus mr-1"></i> Thêm dòng</button></div>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm mb-0 bang-dong-kho">
                <thead><tr><th style="width:45%">Hàng hoá</th><th style="width:20%" class="text-right">SL thực tế</th><th>Ghi chú</th><th style="width:44px"></th></tr></thead>
                <tbody id="lines"></tbody>
            </table>
        </div>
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
    var tbody = document.getElementById('lines');
    function buildSelect(name, opts, selected){
        var s = document.createElement('select'); s.name=name; s.className='form-control form-control-sm js-search'; s.setAttribute('data-placeholder','— Chọn hàng hoá —');
        var o0 = document.createElement('option'); o0.value=''; o0.textContent='— Chọn hàng hoá —'; s.appendChild(o0);
        opts.forEach(function (op){ var o=document.createElement('option'); o.value=op.id; o.textContent=op.label; if (op.img) o.setAttribute('data-img', op.img); if (String(op.id)===String(selected)) o.selected=true; s.appendChild(o); });
        return s;
    }
    function td(child, cls){ var t=document.createElement('td'); if (cls) t.className=cls; if (child) t.appendChild(child); return t; }
    function inp(name, cls, val){ var i=document.createElement('input'); i.type='text'; i.name=name; i.className='form-control form-control-sm '+cls; i.value=val||''; return i; }
    function addRow(data){
        data = data || {};
        var tr = document.createElement('tr'); tr.className='line-row';
        tr.appendChild(td(buildSelect('line_part[]', PARTS, data.part_id)));
        tr.appendChild(td(soDem(inp('line_actual[]','text-right',data.actual))));
        tr.appendChild(td(inp('line_note[]','',data.note)));
        var rm = document.createElement('button'); rm.type='button'; rm.className='btn btn-sm btn-outline-danger rm-row nut-xoa-dong'; rm.innerHTML='<i class="fas fa-trash-alt"></i>'; rm.title='Xoá dòng';
        tr.appendChild(td(rm,'text-center'));
        tbody.appendChild(tr);
    }
    document.getElementById('add-line').addEventListener('click', function (){ addRow(); });
    tbody.addEventListener('click', function (e){ var nutX = e.target && e.target.closest ? e.target.closest('.rm-row') : null; if (nutX){ var r=nutX.closest('.line-row'); if (r) r.remove(); } });
    if (INIT.length){ INIT.forEach(addRow); } else { addRow(); }
})();
</script>
