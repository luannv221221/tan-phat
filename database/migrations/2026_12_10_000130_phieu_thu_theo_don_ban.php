<?php
/**
 * PHIẾU THU THEO ĐƠN BÁN — gắn phiếu thu (bảng `acc_vouchers`, loai = 'thu')
 * với đơn bán (bảng `quotations`).
 *
 * Anh gửi 10/12/2026 file mẫu EMB-don-ban.html: màn đơn bán có thẻ "Thu tiền
 * theo đơn" (tổng thanh toán / đã thu / còn phải thu + lịch sử phiếu thu) và
 * nút "Thu tiền nhanh" — giống "Xuất kho theo đơn" đã làm ở 000127.
 *
 * Một đơn bán -> nhiều phiếu thu (khách trả nhiều lần, tiền mặt lẫn chuyển
 * khoản). Cột này cho biết phiếu thu nào thuộc đơn nào, để:
 *   - tính phần CÒN PHẢI THU của đơn mỗi lần lập phiếu mới;
 *   - chặn thu quá đơn (lúc lập, lúc sửa, lúc bỏ huỷ một phiếu cũ).
 *
 * NULL = phiếu thu lập tay như trước — mọi phiếu cũ giữ nguyên.
 * KHÔNG khoá ngoại: xoá đơn đang có phiếu thu đã bị chặn trong code (báo lý do
 * cho người dùng thay vì lỗi CSDL); phiếu thu thì không bao giờ xoá, chỉ huỷ.
 *
 * AN TOÀN KHI CHẠY TRƯỚC KHI ĐẨY CODE: chỉ thêm một cột cho phép NULL; code cũ
 * không đọc nó. Chạy lại được (kiểm cột trước khi thêm).
 *
 * Chạy tay trong phpMyAdmin (nếu không chạy migrate.php):
 *
 *   ALTER TABLE `acc_vouchers` ADD COLUMN `quotation_id` INT(11) NULL DEFAULT NULL AFTER `user_id`,
 *                              ADD KEY `idx_av_quotation` (`quotation_id`);
 */

use App\core\Migration;

return new class extends Migration {

    public function up(){
        if (!$this->hasTable('acc_vouchers')) return;
        if (!$this->hasColumn('acc_vouchers', 'quotation_id')){
            $this->run("ALTER TABLE `acc_vouchers` ADD COLUMN `quotation_id` INT(11) NULL DEFAULT NULL AFTER `user_id`,
                        ADD KEY `idx_av_quotation` (`quotation_id`)");
            echo "  Da them `acc_vouchers`.`quotation_id`.\n";
        }
    }

    public function down(){
        if ($this->hasColumn('acc_vouchers', 'quotation_id')){
            $this->run("ALTER TABLE `acc_vouchers` DROP KEY `idx_av_quotation`, DROP COLUMN `quotation_id`");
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
