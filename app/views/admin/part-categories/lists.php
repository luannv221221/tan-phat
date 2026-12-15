<?php $pg = phan_trang((array) $dataList); $dataList = $pg['rows']; ?>
@if (!empty($msg))
<div class="alert alert-success alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <i class="fas fa-check-circle mr-1"></i> {{$msg}}
</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible">
    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
    <i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}
</div>
@endif

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-sitemap mr-2"></i>{{$page_name}}</h3>
        @if (route('admin/'.$routeBase.'/add'))
        <div class="card-tools">
            <a href="{{_WEB_URL.'/admin/'.$routeBase.'/add'}}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i> Thêm {{$labelOne}}
            </a>
        </div>
        @endif
    </div>

    <div class="card-body table-responsive p-0">
        <table class="table table-hover text-nowrap mb-0">
            <thead>
                <tr>
                    <th style="width:60px" class="text-center">STT</th>
                    <th style="width:80px" class="text-center">Ảnh</th>
                    <th>Tên nhóm hàng</th>
                    <th style="width:22%">Slug</th>
                    <th style="width:80px" class="text-center">Thứ tự</th>
                    <th style="width:120px" class="text-center">Trạng thái</th>
                    <th style="width:130px" class="text-center">Thao tác</th>
                </tr>
            </thead>
            <tbody>
            @if (!empty($dataList))
                @foreach ($dataList as $key => $item)
                <tr>
                    <td class="text-center text-muted">{{$key+1}}</td>
                    <td class="text-center">
                        {!! !empty($item['image']) ? '<img src="'.e(media_url($item['image'])).'" alt="" style="height:34px;max-width:70px;object-fit:contain">' : '<span class="text-muted">—</span>' !!}
                    </td>
                    <td>
                        <span style="padding-left:{{$item['depth']*22}}px">
                            {!! $item['depth']>0 ? '<i class="fas fa-level-up-alt fa-rotate-90 text-muted mr-1"></i>' : '<i class="fas fa-folder text-warning mr-1"></i>' !!}
                            {!! $item['depth']==0 ? '<strong>'.e($item['name']).'</strong>' : e($item['name']) !!}
                            {!! nhan_kho_tong($item) !!}
                        </span>
                    </td>
                    <td><code>{{$item['slug']}}</code></td>
                    <td class="text-center">{{$item['sort_order']}}</td>
                    <td class="text-center">
                        {!! $item['status']==1 ? '<span class="badge badge-success">Hiển thị</span>' : '<span class="badge badge-secondary">Ẩn</span>' !!}
                    </td>
                    <td class="o-thao-tac">
                        <?php /* Danh mục của kho tổng: gara gán hàng của mình vào được, nhưng
                                 không sửa / xoá được (chốt 07/10/2026). Ẩn nút ở đây cho khỏi
                                 bấm vào rồi mới nhận câu từ chối — chốt thật ở tầng Model. */ ?>
                        @if (dong_cua_gara($item))
                        @if (route('admin/'.$routeBase.'/edit/'.$item['id']))
                        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/edit/'.$item['id']}}" class="btn btn-warning btn-sm" title="Sửa"><i class="fas fa-edit"></i></a>
                        @endif
                        @if (route('admin/'.$routeBase.'/delete/'.$item['id']))
                        <a onclick="return confirm('Bạn có chắc chắn muốn xoá nhóm hàng này?')" href="{{_WEB_URL.'/admin/'.$routeBase.'/delete/'.$item['id']}}" class="btn btn-danger btn-sm" title="Xoá"><i class="fas fa-trash"></i></a>
                        @endif
                        @else
                        <span class="text-muted" title="Nhóm hàng của kho tổng — chỉ Tân Phát sửa được">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <i class="fas fa-inbox fa-2x d-block mb-2"></i> Chưa có dữ liệu
                    </td>
                </tr>
            @endif
            </tbody>
        </table>
    </div>
<?php if ($pg['total'] > 0): ?>
    <div class="card-footer d-flex justify-content-between align-items-center flex-wrap" style="gap:.5rem">
        {!! phan_trang_html($pg) !!}
    </div>
<?php endif; ?>
</div>
