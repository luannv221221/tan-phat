<?php
/**
 * MÀN "BÁO CÁO NHẬP XUẤT TỒN" (mục 6 file khách: "Thêm bảng nhập, xuất, tồn").
 *
 * KHÔNG THÊM BẢNG NÀO, KHÔNG ĐỔI CỘT NÀO. Báo cáo đọc thẳng sổ kho
 * `stock_cards` — nơi mọi chứng từ ĐÃ GHI SỔ (phiếu nhập / xuất, hoá đơn bán,
 * chuyển kho, kiểm kê, đơn web, tồn kho đầu kỳ) đều để lại một dòng kèm giá vốn
 * bình quân lúc ghi sổ. Xem StocksModel::nhapXuatTon().
 *
 * Migration này chỉ làm hai việc để màn hiện ra trên menu và qua được
 * RoleMiddleware:
 *   1. Khai dòng `modules` (chi_tan_phat = 0: màn của MỌI công ty — mỗi công
 *      ty xem kho của chính mình).
 *   2. Cấp quyền `view` cho ĐÚNG những nhóm đang xem được màn Tồn kho
 *      (`ton-kho`). Ai xem được tồn hôm nay thì xem được tồn theo kỳ — chép
 *      một quyết định đã có, không tự nghĩ luật mới (cùng cách 000107 chép
 *      quyền Bảng tính giá theo `products`). Nhờ chép theo NHÓM nên đủ cả bộ
 *      nhóm riêng của từng công ty (từ 000093).
 *
 * CHỈ `view`: báo cáo chỉ xem, không có đường ghi nào.
 *
 * Chỉ THÊM dòng — chạy được khi code cũ còn chạy, nên chạy TRƯỚC khi đẩy code
 * như mọi migration khác. CHẠY LẠI ĐƯỢC: có rồi thì bỏ qua.
 */

use App\core\Migration;

return new class extends Migration {

    const LINK = 'bao-cao-nhap-xuat-ton';
    const TEN  = 'Báo cáo nhập xuất tồn';
    const MAU  = 'ton-kho';

    public function up(){
        if (!$this->hasTable('modules') || !$this->hasTable('permissions')){
            echo "  Thieu bang modules / permissions — bo qua.\n";
            return;
        }

        $m = $this->db->query('SELECT `id` FROM `modules` WHERE `link` = ? LIMIT 1', [self::LINK])->fetch(\PDO::FETCH_ASSOC);
        if (empty($m)){
            $this->db->query('INSERT INTO `modules` (`name`, `link`, `create_at`, `chi_tan_phat`) VALUES (?, ?, NOW(), 0)',
                             [self::TEN, self::LINK]);
            $m = $this->db->query('SELECT `id` FROM `modules` WHERE `link` = ? LIMIT 1', [self::LINK])->fetch(\PDO::FETCH_ASSOC);
            echo "  Da khai man hinh \"Bao cao nhap xuat ton\" (/admin/" . self::LINK . ").\n";
        } else {
            echo "  Man hinh da co san.\n";
        }
        $mid = !empty($m) ? (int) $m['id'] : 0;
        if ($mid <= 0) return;

        /* Đọc hết ra PHP rồi mới ghi: MySQL không cho vừa SELECT vừa INSERT
           trên cùng một bảng trong một câu lệnh. */
        $nhom = $this->db->query(
            'SELECT DISTINCT p.`group_id`
               FROM `permissions` p
               JOIN `modules` m ON m.`id` = p.`module_id`
              WHERE m.`link` = ? AND p.`role` = ?', [self::MAU, 'view']
        )->fetchAll(\PDO::FETCH_COLUMN);

        $daCo = array_map('intval', (array) $this->db->query(
            'SELECT `group_id` FROM `permissions` WHERE `module_id` = ? AND `role` = ?', [$mid, 'view']
        )->fetchAll(\PDO::FETCH_COLUMN));

        $them = 0;
        foreach ((array) $nhom as $g){
            $g = (int) $g;
            if (in_array($g, $daCo, true)) continue;
            $this->db->query('INSERT INTO `permissions` (`module_id`, `group_id`, `role`) VALUES (?, ?, ?)', [$mid, $g, 'view']);
            $daCo[] = $g;
            $them++;
        }
        echo "  Da cap quyen xem cho $them nhom (chep theo man Ton kho).\n";
    }

    public function down(){
        if (!$this->hasTable('modules')) return;
        $m = $this->db->query('SELECT `id` FROM `modules` WHERE `link` = ? LIMIT 1', [self::LINK])->fetch(\PDO::FETCH_ASSOC);
        if (empty($m)) return;
        $this->db->query('DELETE FROM `permissions` WHERE `module_id` = ?', [(int) $m['id']]);
        $this->db->query('DELETE FROM `modules` WHERE `id` = ?', [(int) $m['id']]);
        /* Không có số liệu nào để gỡ: báo cáo không có bảng riêng. */
        echo "  Da go man Bao cao nhap xuat ton.\n";
    }
};
