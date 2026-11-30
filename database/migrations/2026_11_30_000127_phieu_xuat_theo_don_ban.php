<?php
/**
 * PHIẾU XUẤT KHO THEO ĐƠN BÁN — gắn phiếu xuất với đơn bán (bảng `quotations`).
 *
 * Khách ghi 30/11/2026 (file Tracking, sheet tracking2, mục 3): "Từ đơn bán sau
 * khi chốt tạo được nhiều phiếu xuất kho, hết trên đơn thì thôi".
 *
 * Một đơn bán -> nhiều phiếu xuất (giao nhiều lần). Cột này cho biết phiếu xuất
 * nào thuộc đơn nào, để:
 *   - tính phần CÒN LẠI của đơn (đặt − đã xuất) mỗi lần lập phiếu mới;
 *   - hoá đơn lập từ đơn đó KHÔNG trừ kho lần hai cho phần đã xuất qua phiếu.
 *
 * NULL = phiếu xuất lập tay như trước — mọi phiếu cũ giữ nguyên.
 * KHÔNG khoá ngoại: xoá đơn đang có phiếu xuất đã bị chặn trong code (báo lý do
 * cho người dùng thay vì lỗi CSDL).
 *
 * AN TOÀN KHI CHẠY TRƯỚC KHI ĐẨY CODE: chỉ thêm một cột cho phép NULL; code cũ
 * không đọc nó. Chạy lại được (kiểm cột trước khi thêm).
 *
 * Chạy tay trong phpMyAdmin (nếu không chạy migrate.php):
 *
 *   ALTER TABLE `goods_issues` ADD COLUMN `quotation_id` INT(11) NULL DEFAULT NULL AFTER `partner_name`,
 *                              ADD KEY `idx_gi_quotation` (`quotation_id`);
 */

use App\core\Migration;

return new class extends Migration {

    public function up(){
        if (!$this->hasTable('goods_issues')) return;
        if (!$this->hasColumn('goods_issues', 'quotation_id')){
            $this->run("ALTER TABLE `goods_issues` ADD COLUMN `quotation_id` INT(11) NULL DEFAULT NULL AFTER `partner_name`,
                        ADD KEY `idx_gi_quotation` (`quotation_id`)");
            echo "  Da them `goods_issues`.`quotation_id`.\n";
        }
    }

    public function down(){
        if ($this->hasColumn('goods_issues', 'quotation_id')){
            $this->run("ALTER TABLE `goods_issues` DROP KEY `idx_gi_quotation`, DROP COLUMN `quotation_id`");
        }
    }

    protected function hasColumn($bang, $cot){
        try {
            $rows = $this->db->query("SHOW COLUMNS FROM `$bang`")->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\Throwable $e){ return false; }
        foreach ($rows as $r){
            if (isset($r['Field']) && $r['Field'] === $cot) return true;
        }
        return false;
    }
};
