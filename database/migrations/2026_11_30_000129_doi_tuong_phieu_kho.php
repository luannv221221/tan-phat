<?php
/**
 * ĐỐI TƯỢNG TRÊN PHIẾU XUẤT / NHẬP KHO — chọn giống phiếu thu / chi.
 *
 * Khách ghi 30/11/2026 (file Tracking, sheet tracking2, mục 4): "Phiếu xuất kho,
 * nhập kho có thêm chọn đối tượng giống thu /chi". Phiếu thu / chi chọn được
 * Khách hàng / Nhà cung cấp, Nhân viên, hoặc Khác (gõ tay) — xem
 * AccVouchersModel::$doiTuong. Phiếu kho trước đây chỉ có `partner_id`.
 *
 * Thêm cho CẢ `goods_issues` lẫn `goods_receipts`:
 *   - `dt_loai`  'partner' | 'user' | 'khac'. NULL = phiếu cũ = 'partner'.
 *   - `user_id`  nhân viên (khi dt_loai = 'user').
 * Tên đối tượng chụp lúc lập nằm ở cột có sẵn `partner_name` (trước đây không
 * ô nào ghi vào nó).
 *
 * AN TOÀN KHI CHẠY TRƯỚC KHI ĐẨY CODE: chỉ thêm cột cho phép NULL; code cũ không
 * đọc chúng. Chạy lại được (kiểm cột trước khi thêm).
 *
 * Chạy tay trong phpMyAdmin (nếu không chạy migrate.php):
 *
 *   ALTER TABLE `goods_issues`   ADD COLUMN `dt_loai` VARCHAR(10) NULL DEFAULT NULL AFTER `partner_name`,
 *                                ADD COLUMN `user_id` INT(11) NULL DEFAULT NULL AFTER `dt_loai`;
 *   ALTER TABLE `goods_receipts` ADD COLUMN `dt_loai` VARCHAR(10) NULL DEFAULT NULL AFTER `partner_name`,
 *                                ADD COLUMN `user_id` INT(11) NULL DEFAULT NULL AFTER `dt_loai`;
 */

use App\core\Migration;

return new class extends Migration {

    const BANG = ['goods_issues', 'goods_receipts'];

    public function up(){
        foreach (self::BANG as $b){
            if (!$this->hasTable($b)) continue;
            if (!$this->hasColumn($b, 'dt_loai')){
                $this->run("ALTER TABLE `$b` ADD COLUMN `dt_loai` VARCHAR(10) NULL DEFAULT NULL AFTER `partner_name`");
                echo "  Da them `$b`.`dt_loai`.\n";
            }
            if (!$this->hasColumn($b, 'user_id')){
                $this->run("ALTER TABLE `$b` ADD COLUMN `user_id` INT(11) NULL DEFAULT NULL AFTER `dt_loai`");
                echo "  Da them `$b`.`user_id`.\n";
            }
        }
    }

    public function down(){
        foreach (self::BANG as $b){
            foreach (['user_id', 'dt_loai'] as $cot){
                if ($this->hasColumn($b, $cot)) $this->run("ALTER TABLE `$b` DROP COLUMN `$cot`");
            }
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
