<?php
/**
 * TÊN MÀN HÌNH: "BÁO GIÁ" -> "ĐƠN BÁN".
 *
 * Khách ghi 30/11/2026 (file Tracking, sheet tracking2, mục 2): "đổi tên báo giá
 * thành ĐƠN BÁN". Chữ trong code đổi cùng đợt; tên màn hình nằm trong bảng
 * `modules` (menu trái và trang Phân quyền đọc tên từ đây) nên phải đổi bằng
 * migration — giống 000121 (gara -> công ty).
 *
 * CHỈ ĐỔI khi tên còn đúng như bản gốc — ai đã tự đặt tên khác ở màn Quản lý
 * module thì giữ của họ. `link` (quotations) KHÔNG đổi: nó là đường dẫn + khoá
 * phân quyền.
 *
 * AN TOÀN KHI CHẠY TRƯỚC HAY SAU KHI ĐẨY CODE: chỉ đổi chữ hiển thị. Chạy lại được.
 *
 * Chạy tay trong phpMyAdmin (nếu không chạy migrate.php):
 *
 *   UPDATE modules SET name = 'Đơn bán' WHERE link = 'quotations' AND name = 'Báo giá';
 *
 * Khong doi cau truc CSDL.
 */

use App\core\Migration;

return new class extends Migration {

    public function up(){
        if (!$this->hasTable('modules')) return;
        $this->db->query('UPDATE `modules` SET `name` = ? WHERE `link` = ? AND `name` = ?',
                         ['Đơn bán', 'quotations', 'Báo giá']);
        echo "  Da doi ten man hinh Bao gia -> Don ban (neu con ten goc).\n";
    }

    public function down(){
        if (!$this->hasTable('modules')) return;
        $this->db->query('UPDATE `modules` SET `name` = ? WHERE `link` = ? AND `name` = ?',
                         ['Báo giá', 'quotations', 'Đơn bán']);
    }
};
