<?php

use App\core\Controller;
use App\core\Request;

/**
 * KHO — BÁO CÁO NHẬP XUẤT TỒN (mục 6 file khách: "Thêm bảng nhập, xuất, tồn").
 * Chỉ xem.
 *
 * Theo mẫu khách gửi: lọc Từ ngày / Đến ngày (mặc định đầu tháng -> hôm nay),
 * Kho hàng, Trạng thái tồn kho, ô tìm; ba thẻ "Mã hàng còn tồn", "Giá trị tồn
 * đầu kỳ", "Giá trị tồn cuối kỳ"; nút chuyển bảng giữa Số lượng và Giá trị.
 *
 * Mọi con số do StocksModel::nhapXuatTon() tính từ thẻ kho — xem ghi chú ở đó
 * (chỉ chứng từ đã ghi sổ, giá vốn bình quân lúc ghi sổ, chuyển kho nội bộ bù
 * trừ khi xem tất cả kho, chỉ kho của công ty đang làm việc).
 */
class Baocaonhapxuatton extends Controller {

    private $__data = [];
    private $__stock, $__warehouse, $__request;

    function __construct(){
        $this->__stock     = $this->model('StocksModel');
        $this->__warehouse = $this->model('WarehousesModel');
        $this->__request   = new Request();
    }

    public function index(){
        $this->__data['sub_content'] = 'admin/bao-cao-nhap-xuat-ton/index';
        $this->__data['page_title']  = 'Báo cáo nhập xuất tồn';

        $f   = $this->__request->getFields();
        $tu  = $this->ngay(isset($f['tu'])  ? $f['tu']  : '', date('Y-m-01'));
        $den = $this->ngay(isset($f['den']) ? $f['den'] : '', date('Y-m-d'));
        if ($tu > $den){ $t = $tu; $tu = $den; $den = $t; }

        $whId      = !empty($f['warehouse_id']) ? (int) $f['warehouse_id'] : 0;
        $keyword   = isset($f['keyword']) ? trim((string) $f['keyword']) : '';
        $trangThai = isset($f['trang_thai']) && isset(StocksModel::$trangThaiNxt[$f['trang_thai']])
                   ? $f['trang_thai'] : 'tat_ca';
        $xem       = isset($f['xem']) && $f['xem'] === 'gia_tri' ? 'gia_tri' : 'so_luong';

        /* Kho của công ty khác (sửa tay ?warehouse_id=) -> model trả rỗng; ô chọn
           thì chỉ có kho của công ty mình nên không chọn được kho đó. */
        $rows = $this->__stock->nhapXuatTon($tu, $den, $whId, $keyword, $trangThai);

        $this->__data['content']['page_name']     = 'BÁO CÁO NHẬP XUẤT TỒN';
        $this->__data['content']['rows']          = $rows;
        $this->__data['content']['tong']          = $this->__stock->tongNhapXuatTon($rows);
        $this->__data['content']['warehouses']    = $this->__warehouse->getActive();
        $this->__data['content']['trangThais']    = StocksModel::$trangThaiNxt;
        $this->__data['content']['filterTu']      = $tu;
        $this->__data['content']['filterDen']     = $den;
        $this->__data['content']['filterWh']      = $whId;
        $this->__data['content']['filterKeyword'] = $keyword;
        $this->__data['content']['filterTt']      = $trangThai;
        $this->__data['content']['xem']           = $xem;

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    /** Ngày dạng YYYY-MM-DD hợp lệ, không thì giá trị mặc định */
    private function ngay($v, $macDinh){
        $v = trim((string) $v);
        if (preg_match('~^(\d{4})-(\d{2})-(\d{2})$~', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) return $v;
        return $macDinh;
    }
}
