<?php
/**
 * TÊN HAI MÀN HÀNG HOÁ: "Nhóm hàng hoá" + "Hàng công ty kinh doanh".
 *
 * Khách hỏi (12/2026) "danh mục của công ty và danh mục hàng hóa khác nhau thế
 * nào", rồi hiểu nhầm danh mục công ty là nơi tự gom hàng đã báo giá. Hai màn
 * khác hẳn nhau mà cùng chữ "Danh mục". Anh chốt 15/12/2026:
 *   part-categories  "Danh mục hàng hoá"    -> "Nhóm hàng hoá"
 *   garage-catalog   "Danh mục của công ty" -> "Hàng công ty kinh doanh"
 * Chữ trong code đổi cùng đợt; tên trên menu trái + trang Phân quyền đọc từ bảng
 * `modules` nên phải đổi ở đây.
 *
 * CHỈ ĐỔI khi tên còn đúng như bản trước — ai đã tự đặt tên khác ở màn Quản lý
 * module thì giữ của họ. `link` KHÔNG đổi (đường dẫn + khoá phân quyền).
 *
 * AN TOÀN KHI CHẠY TRƯỚC HAY SAU KHI ĐẨY CODE: chỉ đổi chữ hiển thị. Chạy lại
 * được.
 *
 * Chạy tay trong phpMyAdmin (nếu không chạy migrate.php):
 *
 *   UPDATE modules SET name = 'Nhóm hàng hoá'           WHERE link = 'part-categories' AND name = 'Danh mục hàng hoá';
 *   UPDATE modules SET name = 'Hàng công ty kinh doanh' WHERE link = 'garage-catalog'  AND name = 'Danh mục của công ty';
 *
 * Khong doi cau truc CSDL.
 */

use App\core\Migration;

return new class extends Migration {

    const DOI = [
        'part-categories' => ['Danh mục hàng hoá',    'Nhóm hàng hoá'],
        'garage-catalog'  => ['Danh mục của công ty', 'Hàng công ty kinh doanh'],
    ];

    public function up(){
        if (!$this->hasTable('modules')) return;
        foreach (self::DOI as $link => $ten){
            $this->db->query('UPDATE `modules` SET `name` = ? WHERE `link` = ? AND `name` = ?',
                             [$ten[1], $link, $ten[0]]);
        }
        echo "  Da doi ten: Nhom hang hoa + Hang cong ty kinh doanh (neu con ten cu).\n";
    }

    public function down(){
        if (!$this->hasTable('modules')) return;
        foreach (self::DOI as $link => $ten){
            $this->db->query('UPDATE `modules` SET `name` = ? WHERE `link` = ? AND `name` = ?',
                             [$ten[0], $link, $ten[1]]);
        }
    }
};
