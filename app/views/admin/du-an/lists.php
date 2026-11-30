<?php $pg = phan_trang((array) $dataList); $dataList = $pg['rows']; ?>
@if (!empty($msg))
<div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-check-circle mr-1"></i> {{$msg}}</div>
@endif
@if (!empty($msgError))
<div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button><i class="fas fa-exclamation-circle mr-1"></i> {{$msgError}}</div>
@endif

<?php /* "MÀN NÀY ĐỂ LÀM GÌ?" — khách 30/11/2026: "Dự án và tệp tải về không rõ,
         để làm gì". Link dựng từ _WEB_URL: mỗi công ty mở trang quản trị trên
         chính tên miền của mình, nên đó là website CỦA CÔNG TY ĐANG LÀM (giống
         mục "Xem trang chủ" ở menu tài khoản). Test: GiaiThichDuAnTaiVeTest. */ ?>
<div class="callout callout-info giai-thich-man">
    <div class="font-weight-bold mb-1"><i class="fas fa-circle-info mr-1"></i> Màn này để làm gì?</div>
    <p class="mb-1">
        Nơi <strong>khoe với khách những công trình, những chiếc xe công ty đã làm xong</strong>.
        Mỗi dự án là một bài có ảnh, tên khách hàng, địa điểm, ngày hoàn thành và phần mô tả —
        khách mới xem thấy việc thật mình đã làm thì dễ tin hơn.
    </p>
    <p class="mb-1">
        Khách xem ở trang <strong>Dự án</strong> trên website của công ty (có sẵn link "Dự án" ở chân trang website).
        Chỉ dự án <strong>Đã đăng</strong> mới hiện ra; dự án <strong>Nháp</strong> chỉ người trong công ty thấy ở đây.
        <a href="{{_WEB_URL.'/du-an'}}" target="_blank" rel="noopener" class="text-nowrap">Mở trang Dự án trên website <i class="fas fa-up-right-from-square small"></i></a>
    </p>
    <p class="mb-0 text-muted small">
        Ví dụ: "Lắp cầu nâng 2 trụ cho xưởng sửa xe ở Bình Dương", "Đại tu máy Toyota Fortuner 2019",
        "Sơn lại toàn bộ Mazda CX-5 sau va quệt". Không dùng thì cứ để trống, website vẫn chạy bình thường.
    </p>
</div>

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-briefcase mr-2"></i>{{$page_name}}</h3>
        <div class="card-tools">
            @if (route('admin/'.$routeBase.'/add'))
            <a href="{{_WEB_URL.'/admin/'.$routeBase.'/add'}}" class="btn btn-primary btn-sm"><i class="fas fa-plus mr-1"></i> Thêm dự án</a>
            @endif
        </div>
    </div>
    <div class="card-body border-bottom">
        <form method="get" class="form-row align-items-end">
            <div class="form-group col-md-3 mb-2">
                <label class="mb-1 small">Trạng thái</label>
                <select name="status" class="form-control form-control-sm">
                    <option value="">— Tất cả —</option>
                    <option value="1" {{$filterStatus==='1'?'selected':''}}>Đã đăng</option>
                    <option value="0" {{$filterStatus==='0'?'selected':''}}>Nháp</option>
                </select>
            </div>
            <div class="form-group col-md-4 mb-2"><label class="mb-1 small">Tìm tên</label><input type="text" name="q" class="form-control form-control-sm" value="{{$filterKeyword}}"/></div>
            <div class="form-group col-md-3 mb-2"><button type="submit" class="btn btn-sm btn-info"><i class="fas fa-search mr-1"></i> Lọc</button> <a href="{{_WEB_URL.'/admin/'.$routeBase}}" class="btn btn-sm btn-default">Xoá</a></div>
        </form>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead><tr><th style="width:60px" class="text-center">STT</th><th>Tên dự án</th><th style="width:20%">Khách hàng</th><th style="width:130px">Hoàn thành</th><th style="width:110px" class="text-center">Trạng thái</th><th style="width:130px" class="text-center">Thao tác</th></tr></thead>
            <tbody>
            @if (!empty($dataList))
                @foreach ($dataList as $key => $item)
                <tr>
                    <td class="text-center text-muted">{{$key+1}}</td>
                    <td><b>{{$item['name']}}</b><div class="text-muted small"><code>{{$item['slug']}}</code></div></td>
                    <td>{{!empty($item['client'])?$item['client']:'—'}}</td>
                    <td>{{!empty($item['completed_at'])?$item['completed_at']:'—'}}</td>
                    <td class="text-center">{!! $item['is_published']==1 ? '<span class="badge badge-success">Đã đăng</span>' : '<span class="badge badge-secondary">Nháp</span>' !!}</td>
                    <td class="text-center">
                        @if (route('admin/'.$routeBase.'/edit/'.$item['id']))
                        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/edit/'.$item['id']}}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i></a>
                        @endif
                        @if (route('admin/'.$routeBase.'/delete/'.$item['id']))
                        <a href="{{_WEB_URL.'/admin/'.$routeBase.'/delete/'.$item['id']}}" onclick="return confirm('Xoá dự án này?')" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></a>
                        @endif
                    </td>
                </tr>
                @endforeach
            @else
                <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-inbox fa-2x d-block mb-2"></i> Chưa có dự án nào. Bấm "Thêm dự án" để đưa công trình / xe đã làm lên website.</td></tr>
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
