<?php
/**
 * KHO — BÁO CÁO NHẬP XUẤT TỒN (mục 6 file khách, mẫu khách gửi 30/11/2026).
 *
 * Bảng theo mẫu: Hàng hoá (tên, dưới là "MÃ · đơn vị") | Đầu kỳ | Nhập (xanh) |
 * Xuất (đỏ) | Cuối kỳ (đậm). Nút "Số lượng" / "Giá trị (VNĐ)" đổi CÙNG bảng đó
 * giữa hai loại số — là link giữ nguyên bộ lọc (?xem=), không phải JS, nên
 * chuyển trang vẫn giữ chế độ đang xem.
 *
 * Điện thoại: bảng trượt ngang trong .table-responsive (admin.js tự gắn dòng
 * "Vuốt ngang để xem đủ các cột"). KHÔNG ghim cột, KHÔNG xếp thẻ — khách đã bác
 * cả hai (13/11/2026).
 *
 * Ba thẻ và dòng Tổng cộng tính trên CẢ BỘ LỌC, không phải trang đang xem.
 *
 * Tên hàng là lối sang Thẻ kho cùng kỳ (người có quyền xem Thẻ kho): thấy số
 * lạ ở đây thì bấm vào là ra từng chứng từ làm nên con số đó. Xem tất cả kho
 * thì không gửi kho — Thẻ kho tự chọn kho mặc định (thẻ kho đi theo từng kho).
 */
$pg   = phan_trang((array) $rows); $dong = $pg['rows'];
$laGt = $xem === 'gia_tri';
$sl   = function($n){ return rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ','); };
$tien = function($n){ return number_format((float) $n, 0, ',', '.'); };
$so   = function($n) use ($laGt, $sl, $tien){ return $laGt ? $tien($n) : $sl($n); };
$mau  = function($n, $lop){ return (float) $n == 0 ? 'text-muted' : $lop; };
$lkXem = function($cheDo){
    $p = $_GET;
    unset($p['module'], $p['page']);
    $p['xem'] = $cheDo;
    return _WEB_URL . '/admin/bao-cao-nhap-xuat-ton?' . http_build_query($p);
};
$tenKho = 'Tất cả kho';
foreach ((array) $warehouses as $w){
    if ((int) $w['id'] === (int) $filterWh) $tenKho = $w['code'] . ' - ' . $w['name'];
}
$xemTheKho = route('admin/the-kho');
?>
<div class="card card-outline card-info">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-exchange-alt mr-2"></i>{{$page_name}}</h3>
    </div>

    <div class="card-body border-bottom">
        <form method="get" class="form-row align-items-end">
            <input type="hidden" name="xem" value="{{$xem}}"/>
            <div class="form-group col-md-2 col-6 mb-2">
                <label class="mb-1 small">Từ ngày</label>
                <input type="date" name="tu" value="{{$filterTu}}" class="form-control form-control-sm"/>
            </div>
            <div class="form-group col-md-2 col-6 mb-2">
                <label class="mb-1 small">Đến ngày</label>
                <input type="date" name="den" value="{{$filterDen}}" class="form-control form-control-sm"/>
            </div>
            <div class="form-group col-md-2 mb-2">
                <label class="mb-1 small">Kho hàng</label>
                <select name="warehouse_id" class="form-control form-control-sm">
                    <option value="0">— Tất cả kho —</option>
                    @foreach ($warehouses as $w)
                    <option value="{{$w['id']}}" {{(int)$filterWh===(int)$w['id']?'selected':''}}>{{$w['code'].' - '.$w['name']}}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-2 mb-2">
                <label class="mb-1 small">Trạng thái tồn kho</label>
                <select name="trang_thai" class="form-control form-control-sm">
                    @foreach ($trangThais as $k => $ten)
                    <option value="{{$k}}" {{$filterTt===$k?'selected':''}}>{{$ten}}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group col-md-2 mb-2">
                <label class="mb-1 small">Tìm kiếm</label>
                <input type="text" name="keyword" value="{{$filterKeyword}}" class="form-control form-control-sm"
                       placeholder="Tìm mã hàng, tên phụ tùng..."/>
            </div>
            <div class="form-group col-md-2 mb-2 text-nowrap">
                <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-search mr-1"></i> Lọc</button>
                <a href="{{_WEB_URL.'/admin/bao-cao-nhap-xuat-ton'}}" class="btn btn-sm btn-default">Xoá</a>
            </div>
        </form>
        <p class="text-muted small mb-0">
            <i class="fas fa-info-circle mr-1"></i> Chỉ tính chứng từ đã ghi sổ. Giá trị theo giá vốn bình quân gia quyền lúc ghi sổ.
            Xem tất cả kho thì hàng chuyển giữa các kho của công ty không tính vào Nhập / Xuất.
        </p>
    </div>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="info-box">
            <div class="info-box-content">
                <span class="info-box-text">Mã hàng còn tồn</span>
                <span class="info-box-number">{{(int)$tong['con_ton']}} <small class="text-muted">mã</small></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <div class="info-box-content">
                <span class="info-box-text">Giá trị tồn đầu kỳ</span>
                <span class="info-box-number">{{$tien($tong['dau_gt'])}} <small class="text-muted">₫</small></span>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="info-box">
            <div class="info-box-content">
                <span class="info-box-text">Giá trị tồn cuối kỳ</span>
                <span class="info-box-number">{{$tien($tong['cuoi_gt'])}} <small class="text-muted">₫</small></span>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center" style="gap:.5rem 1rem">
        <h3 class="card-title mb-0">
            {{date('d/m/Y', strtotime($filterTu))}} – {{date('d/m/Y', strtotime($filterDen))}}
            <span class="text-muted small">· {{$tenKho}}</span>
        </h3>
        <div class="btn-group btn-group-sm ml-auto" role="group" aria-label="Xem theo">
            <a href="{{$lkXem('so_luong')}}" class="btn {{$laGt ? 'btn-default' : 'btn-info'}}">Số lượng</a>
            <a href="{{$lkXem('gia_tri')}}" class="btn {{$laGt ? 'btn-info' : 'btn-default'}}">Giá trị (VNĐ)</a>
        </div>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap mb-0">
            <thead>
                <tr>
                    <th>Hàng hoá</th>
                    <th style="width:15%" class="text-right">Đầu kỳ</th>
                    <th style="width:15%" class="text-right text-success">Nhập</th>
                    <th style="width:15%" class="text-right text-danger">Xuất</th>
                    <th style="width:15%" class="text-right">Cuối kỳ</th>
                </tr>
            </thead>
            <tbody>
            @if (!empty($dong))
                @foreach ($dong as $r)
                <tr>
                    <td>
                        <?php if ($xemTheKho): ?>
                        <a class="font-weight-bold" href="{{_WEB_URL.'/admin/the-kho?'.http_build_query(array_filter(['part_id' => $r['part_id'], 'warehouse_id' => (int) $filterWh, 'from' => $filterTu, 'to' => $filterDen]))}}" title="Xem thẻ kho">{{$r['name']}}</a>
                        <?php else: ?>
                        <span class="font-weight-bold">{{$r['name']}}</span>
                        <?php endif; ?>
                        <br><small class="text-muted">{{$r['code']}}<?php if (!empty($r['unit_name'])): ?> · {{$r['unit_name']}}<?php endif; ?></small>
                    </td>
                    <td class="text-right">{{$so($laGt ? $r['dau_gt'] : $r['dau_sl'])}}</td>
                    <td class="text-right {{$mau($laGt ? $r['nhap_gt'] : $r['nhap_sl'], 'text-success')}}">{{$so($laGt ? $r['nhap_gt'] : $r['nhap_sl'])}}</td>
                    <td class="text-right {{$mau($laGt ? $r['xuat_gt'] : $r['xuat_sl'], 'text-danger')}}">{{$so($laGt ? $r['xuat_gt'] : $r['xuat_sl'])}}</td>
                    <td class="text-right font-weight-bold">{{$so($laGt ? $r['cuoi_gt'] : $r['cuoi_sl'])}}</td>
                </tr>
                @endforeach
            @else
                <tr><td colspan="5" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x d-block mb-2"></i> Không có hàng hoá nào khớp bộ lọc trong kỳ này</td></tr>
            @endif
            </tbody>
            @if (!empty($rows))
            <tfoot>
                <tr class="bg-light">
                    <th class="text-right">Tổng cộng ({{count($rows)}} mã)</th>
                    <th class="text-right">{{$so($laGt ? $tong['dau_gt'] : $tong['dau_sl'])}}</th>
                    <th class="text-right text-success">{{$so($laGt ? $tong['nhap_gt'] : $tong['nhap_sl'])}}</th>
                    <th class="text-right text-danger">{{$so($laGt ? $tong['xuat_gt'] : $tong['xuat_sl'])}}</th>
                    <th class="text-right">{{$so($laGt ? $tong['cuoi_gt'] : $tong['cuoi_sl'])}}</th>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
<?php if ($pg['total'] > 0): ?>
    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
        {!! phan_trang_html($pg, null, 'mã hàng') !!}
    </div>
<?php endif; ?>
</div>
