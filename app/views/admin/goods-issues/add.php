<?php
$partJs = [];
foreach ($parts as $p){
    $label = $p['code'] . ' - ' . $p['name'] . (!empty($p['unit_name']) ? ' (' . $p['unit_name'] . ')' : '');
    $partJs[] = ['id' => (int) $p['id'], 'label' => $label, 'img' => !empty($p['image']) ? _WEB_URL . '/public/assets/uploads/parts/' . $p['image'] : ''];
}
$initRows = [];
if (!empty($old['line_part']) && is_array($old['line_part'])){
    foreach ($old['line_part'] as $i => $p){
        $initRows[] = [
            'part_id' => (int) $p,
            'qty'     => isset($old['line_qty'][$i]) ? $old['line_qty'][$i] : '',
            'note'    => isset($old['line_note'][$i]) ? $old['line_note'][$i] : '',
        ];
    }
}
$selType = !empty($old['type']) ? $old['type'] : 'xuat_ban';
?>
<form action="" method="post">
    <?php echo csrf_field(); ?>

    @if (!empty($msg))
    <div class="alert alert-success"><i class="fas fa-exclamation-circle mr-1"></i> {{$msg}}</div>
    @endif
    @if (!empty($msgError))
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
    @endif

    <div class="card card-outline card-danger">
        <div class="card-header"><h3 class="card-title"><i class="fas fa-dolly mr-2"></i>{{$page_name}}</h3></div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Loại phiếu <span class="text-danger">*</span></label>
                    <select name="type" class="form-control">
                        @foreach ($types as $k => $label)
                        <option value="{{$k}}" {{$selType==$k?'selected':''}}>{{$label}}</option>
                        @endforeach
                    </select>
                    {!! !empty($errors['type'])?'<small class="text-danger">'.e($errors['type']).'</small>':false !!}
                </div>
                <div class="form-group col-md-3">
                    <label>Ngày <span class="text-danger">*</span></label>
                    <input type="date" name="issue_date" class="form-control" value="{{!empty($old['issue_date'])?$old['issue_date']:$today}}"/>
                    {!! !empty($errors['issue_date'])?'<small class="text-danger">'.e($errors['issue_date']).'</small>':false !!}
                </div>
                <div class="form-group col-md-6">
                    <label>Kho xuất <span class="text-danger">*</span></label>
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
            <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Giá vốn tính <b>khi ghi sổ</b> theo bình quân gia quyền.</p>
        </div>
    </div>

    <div class="card card-outline card-info">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list-ol mr-2"></i>Dòng hàng xuất</h3>
            <div class="card-tools"><button type="button" id="add-line" class="btn btn-sm btn-info"><i class="fas fa-plus mr-1"></i> Thêm dòng</button></div>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm mb-0 bang-dong-kho">
                <thead>
                    <tr>
                        <th style="width:40%">Hàng hoá</th>
                        <th style="width:16%" class="text-right">Số lượng</th>
                        <th>Ghi chú</th>
                        <th style="width:44px"></th>
                    </tr>
                </thead>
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
        tr.appendChild(td(soLuong(inp('line_qty[]','text-right',data.qty))));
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

<?php /* Cảnh báo gõ số lượng vượt tồn (anh nhắn 16/12/2026). Máy chủ vẫn kiểm
         lại khi lưu và khi ghi sổ — đây chỉ là lớp báo sớm cho người nhập. */ ?>
<script>window.TON_KHO = {!! json_encode(isset($tonKho) ? $tonKho : [], JSON_HEX_TAG) !!};</script>
<script src="{{asset('public/assets/js/canh-bao-ton.js')}}"></script>
