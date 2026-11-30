<?php
/**
 * DANH SÁCH NHÓM QUYỀN.
 *
 * Từ 08/10/2026 mỗi gara có bộ nhóm riêng, nên Tân Phát có thể thấy BỐN dòng
 * cùng tên "Manager" — tên công ty là thứ duy nhất phân biệt được chúng.
 *
 * 30/11/2026 — khách: "bỏ cột tên công ty" (công ty con chỉ thấy nhóm của mình,
 * cột đó ghi cùng một tên ở mọi dòng) + thanh trượt chạy sai (bảng trần trong
 * `.container`, tràn ra ngoài nên CẢ TRANG trượt ngang — xem users/lists.php).
 * Nay: khuôn thẻ như mọi màn danh sách, bảng trong `.table-responsive`; tên công
 * ty thành dòng chữ nhỏ dưới tên nhóm, CHỈ khi danh sách trộn nhiều công ty.
 *
 * Nút Sửa / Xoá / Phân quyền ẩn theo `$item['sua_duoc']` do controller tính,
 * KHÔNG theo route(): route() chỉ biết "nhóm có quyền vào màn này không", nó
 * không biết dòng này có phải nhóm của gara mình. Chốt thật nằm ở controller
 * (Groups::layNhom) — ẩn nút ở đây chỉ để khỏi bấm vào rồi nhận câu từ chối.
 */
$__cacCongTy = [];
foreach ((array) $dataGroups as $__g) {
    $__cacCongTy[isset($__g['garage_id']) ? (string) $__g['garage_id'] : ''] = 1;
}
$__tronCongTy = count($__cacCongTy) > 1;
?>
@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-user-shield mr-2"></i>{{$page_name}}</h3>
        @if (route('admin/groups/add'))
        <div class="card-tools"><a href="{{_WEB_URL.'/admin/groups/add'}}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Thêm nhóm</a></div>
        @endif
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap mb-0">
            <thead>
                <tr>
                    <th style="width:60px" class="text-center">STT</th>
                    <th>Tên nhóm</th>
                    <th style="width:90px" class="text-center">Số người</th>
                    <th style="width:220px" class="text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @if (!empty($dataGroups))
                @foreach ($dataGroups as $key => $item)
                <tr>
                    <td class="text-center text-muted">{{$key+1}}</td>
                    <td>
                        <span class="font-weight-bold">{{$item['name']}}</span>
                        @if ($item['id']==$nhomCuaToi)
                        <span class="badge badge-info">nhóm của bạn</span>
                        @endif
                        @if ($__tronCongTy)
                        <div class="small text-muted">{{!empty($item['garage_name']) ? $item['garage_name'] : 'Hệ thống (Tân Phát)'}}</div>
                        @endif
                    </td>
                    <td class="text-center">{{$item['so_nguoi']}}</td>
                    <td class="text-center">
                        @if (!empty($item['sua_duoc']))
                        <a href="{{_WEB_URL.'/admin/groups/permission/'.$item['id']}}" class="btn btn-primary btn-sm"><i class="fas fa-key mr-1"></i> Phân quyền</a>
                        @endif
                        @if (!empty($item['sua_duoc']) && route('admin/groups/edit/'.$item['id']))
                        <a href="{{_WEB_URL.'/admin/groups/edit/'.$item['id']}}" class="btn btn-warning btn-sm" title="Sửa"><i class="fas fa-edit"></i></a>
                        @endif
                        @if (!empty($item['sua_duoc']) && empty($item['so_nguoi']) && route('admin/groups/delete/'.$item['id']))
                        <a onclick="return confirm('Bạn có chắc chắn?')" href="{{_WEB_URL.'/admin/groups/delete/'.$item['id']}}" class="btn btn-danger btn-sm" title="Xoá"><i class="fas fa-trash"></i></a>
                        @endif
                    </td>
                </tr>
                @endforeach
            @else
                <tr><td colspan="4" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x d-block mb-2"></i> Không có dữ liệu</td></tr>
            @endif
            </tbody>
        </table>
    </div>

    @if (empty($toanQuyen))
    <div class="card-footer text-muted small">
        Bạn chỉ thấy và sửa được nhóm của công ty mình, và chỉ cấp được những quyền
        nhóm của chính bạn đang có. Nhóm của bạn thì Tân Phát sửa.
    </div>
    @endif
</div>
