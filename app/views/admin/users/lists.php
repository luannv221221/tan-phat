<?php
/**
 * DANH SÁCH NGƯỜI DÙNG.
 *
 * 30/11/2026 — khách: "Quản lý người dùng và nhóm thanh trượt bị chạy sai, bỏ
 * cột tên công ty". Màn này (cùng màn Nhóm) là hai màn cuối còn bố cục cũ
 * `.container` + bảng trần, đo thật thì:
 *   - Bảng KHÔNG nằm trong `.table-responsive` -> tràn ra ngoài khung, CẢ TRANG
 *     trượt ngang (điện thoại 375px: trang rộng 758px), thanh trên cùng trôi
 *     theo; thanh trượt / dòng gợi ý của admin.js không áp vào được.
 *   - Hàng lọc dùng `col-2` cố định: dưới ~1200px nút "Tìm kiếm" + "×" không
 *     vừa cột, nút "×" đỏ rớt xuống và ĐÈ lên góc phải đầu bảng.
 * Nay dựng lại theo khuôn thẻ của mọi màn danh sách khác.
 *
 * CỘT "CÔNG TY" BỎ. Công ty con chỉ thấy người của mình — cột đó ghi cùng một
 * tên ở mọi dòng (ảnh khách: "lotus" từ trên xuống dưới). Tân Phát xem lẫn
 * nhiều công ty thì tên công ty thành một dòng chữ nhỏ dưới tên người — CHỈ khi
 * danh sách thật sự trộn nhiều công ty ($__tronCongTy). Tài khoản chưa gán công
 * ty thì luôn ghi rõ: không gán là không đăng nhập được, phải thấy để còn gán.
 */
$__f = request()->getFields();
$__themDuoc = $toanQuyen || !empty($garaCuaToi);
$__cacCongTy = [];
foreach ((array) $dataUsers as $__u) {
    $__cacCongTy[isset($__u['garage_id']) ? (string) $__u['garage_id'] : ''] = 1;
}
$__tronCongTy = count($__cacCongTy) > 1;

/* Cột của hàng lọc THEO KHỔ MÀN (không còn col-2 cố định). Màn rộng (>= 1200px)
   một hàng; hẹp hơn thì hai hàng, mỗi ô đủ rộng để đọc được chữ trong ô chọn;
   điện thoại mỗi ô một nửa / một hàng. Tân Phát có thêm ô Công ty nên chia khác. */
$__cot = $toanQuyen
    ? ['loc' => 'col-md-4 col-xl-2', 'cty' => 'col-md-4 col-xl-3', 'tim' => 'col-md-8 col-xl-3', 'nut' => 'col-md-4 col-xl-2']
    : ['loc' => 'col-md-3 col-xl-2', 'cty' => '',                  'tim' => 'col-md-3 col-xl-6', 'nut' => 'col-md-3 col-xl-2'];
?>
@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif

<?php /* Người bị giới hạn (vd. Manager) phải biết mình đang thấy một phần:
         không có dòng này thì tưởng cả hệ thống chỉ có từng ấy người. */ ?>
@if (!$toanQuyen && !empty($garaCuaToi))
<div class="alert alert-info">
    Bạn đang quản lý nhân viên của <strong>{{$garaCuaToi['name']}}</strong>.
    Tài khoản bạn tạo luôn thuộc công ty này; nhóm bạn cấp được: <strong>{{$tenNhomGiaoDuoc}}</strong>.
</div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-users mr-2"></i>{{$page_name}}</h3>
        @if ($__themDuoc && route('admin/users/add'))
        <div class="card-tools"><a href="{{_WEB_URL.'/admin/users/add'}}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Thêm người dùng</a></div>
        @endif
    </div>

    <div class="card-body border-bottom">
        <form method="get" class="form-row align-items-end">
            <div class="form-group col-sm-6 {{$__cot['loc']}} mb-2">
                <label class="mb-1 small">Trạng thái</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="all">— Tất cả —</option>
                    <option value="0" {{isset($__f['status']) && $__f['status']==='0'?'selected':''}}>Chưa kích hoạt</option>
                    <option value="1" {{isset($__f['status']) && $__f['status']==='1'?'selected':''}}>Kích hoạt</option>
                </select>
            </div>

            <div class="form-group col-sm-6 {{$__cot['loc']}} mb-2">
                <label class="mb-1 small">Nhóm</label>
                <select name="group_id" class="form-control form-control-sm">
                    <option value="0">— Tất cả —</option>
                    @if (!empty($groupData))
                    @foreach ($groupData as $item)
                    <option value="{{$item['id']}}" {{!empty($__f['group_id']) && $__f['group_id']==$item['id']?'selected':''}}>{{$item['name']}}</option>
                    @endforeach
                    @endif
                </select>
            </div>

            @if ($toanQuyen)
            <div class="form-group col-sm-6 {{$__cot['cty']}} mb-2">
                <label class="mb-1 small">Công ty</label>
                <select name="garage_id" class="form-control form-control-sm">
                    <option value="">— Tất cả công ty —</option>
                    @if (!empty($listGarage))
                    @foreach ($listGarage as $g)
                    <option value="{{$g['id']}}" {{$locGara===(string)$g['id']?'selected':''}}>{{$g['name']}}</option>
                    @endforeach
                    @endif
                    <?php /* Chưa gán gara thì không đăng nhập được — lọc riêng
                             ra để còn biết mà gán. */ ?>
                    <option value="none" {{$locGara==='none'?'selected':''}}>Chưa gán công ty (không đăng nhập được)</option>
                </select>
            </div>
            @endif

            <div class="form-group col-sm-6 {{$__cot['tim']}} mb-2">
                <label class="mb-1 small">Tìm tên / email</label>
                <input type="search" name="keyword" class="form-control form-control-sm" value="{{!empty($__f['keyword'])?$__f['keyword']:''}}"/>
            </div>

            <div class="form-group {{$__cot['nut']}} mb-2 text-nowrap">
                <button type="submit" class="btn btn-sm btn-info"><i class="fas fa-search mr-1"></i> Lọc</button>
                <a href="{{_WEB_URL.'/admin/users'}}" class="btn btn-sm btn-default">Xoá</a>
            </div>
        </form>
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap mb-0">
            <thead>
                <tr>
                    <th style="width:60px" class="text-center">STT</th>
                    <th>Tên</th>
                    <th>Email</th>
                    <th style="width:140px" class="text-center">Trạng thái</th>
                    <th>Nhóm</th>
                    <th style="width:120px" class="text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @if (!empty($dataUsers))
                @foreach ($dataUsers as $key => $item)
                <?php /* Cùng luật với Users::trongPhamVi() — ở đây chỉ để ẩn nút,
                         controller mới là chỗ chặn thật. */
                      $__suaDuoc = $toanQuyen || in_array((int) $item['group_id'], $nhomIds, true); ?>
                <tr>
                    <td class="text-center text-muted">{{$key+1}}</td>
                    <td>
                        <span class="font-weight-bold">{{$item['name']}}</span>
                        <?php if (empty($item['garage_name'])): ?>
                        <div class="small text-danger">chưa gán công ty (không đăng nhập được)</div>
                        <?php elseif ($__tronCongTy): ?>
                        <div class="small text-muted">{{$item['garage_name']}}</div>
                        <?php endif; ?>
                    </td>
                    <td>{{$item['email']}}</td>
                    <td class="text-center">
                        @if ($item['status']==0)
                        <span class="badge badge-warning">Chưa kích hoạt</span>
                        @else
                        <span class="badge badge-success">Kích hoạt</span>
                        @endif
                    </td>
                    <td>{{$item['group_name']}}</td>
                    <td class="text-center">
                        @if ($__suaDuoc && route('admin/users/edit/'.$item['id']))
                        <a href="{{_WEB_URL.'/admin/users/edit/'.$item['id']}}" class="btn btn-warning btn-sm" title="Sửa"><i class="fas fa-edit"></i></a>
                        @endif
                        @if ($__suaDuoc && route('admin/users/delete/'.$item['id']))
                        @if ($item['id']!=$infoUser['id'])
                        <a onclick="return confirm('Bạn có chắc chắn?')" href="{{_WEB_URL.'/admin/users/delete/'.$item['id']}}" class="btn btn-danger btn-sm" title="Xoá"><i class="fas fa-trash"></i></a>
                        @else
                        <a href="#" onclick="alert('Không thể xoá vì người dùng đang hoạt động');return false;" class="btn btn-danger btn-sm disabled" title="Không xoá được tài khoản đang đăng nhập"><i class="fas fa-trash"></i></a>
                        @endif
                        @endif
                    </td>
                </tr>
                @endforeach
            @else
                <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x d-block mb-2"></i> Không có dữ liệu</td></tr>
            @endif
            </tbody>
        </table>
    </div>
</div>
