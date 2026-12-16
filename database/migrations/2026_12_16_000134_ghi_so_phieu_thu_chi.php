<?php
/**
 * GHI SỔ PHIẾU THU / PHIẾU CHI — thêm `acc_vouchers`.`posted`.
 *
 * Khách nhắn 16/12/2026:
 *     "phiếu thu, chi mà không có ghi sổ là ăn cám luôn đấy em nhé"
 *     "chỉ ghi sổ mới được tính trừ, cộng công nợ"
 *
 * Trước đợt này phiếu thu / chi KHÔNG có nháp: lập xong là vào ngay sổ quỹ,
 * trừ ngay công nợ, cộng ngay "đã thu" của đơn bán. Kế toán không có chỗ dừng
 * để soát lại trước khi số liệu động vào sổ.
 *
 * Ba trạng thái kể từ đây:
 *     Nháp       posted = 0, status = 1    sửa thoải mái, KHÔNG vào sổ
 *     Đã ghi sổ  posted = 1, status = 1    vào sổ, khoá sửa
 *     Đã huỷ     status = 0                không vào sổ (như trước)
 *
 * MỌI PHIẾU CŨ ĐẶT posted = 1. Khách đang nhập liệu thật trên máy chủ: phiếu
 * cũ mà rơi về nháp thì sổ quỹ và công nợ của họ sai ngay hôm nâng cấp. Chỉ
 * phiếu lập từ sau khi nâng cấp mới bắt đầu ở nháp.
 *
 * PHẢI CHẠY TRƯỚC KHI ĐẨY CODE. Code mới lọc `posted` = 1; đẩy code trước thì
 * trong khoảng giữa mọi truy vấn sổ quỹ đều lỗi "Unknown column". Chạy trước
 * thì an toàn: code cũ không đọc cột này, và mọi phiếu đã là 1 nên số liệu
 * không đổi một đồng nào. Chạy lại được (kiểm cột trước khi thêm).
 *
 * Chạy tay trong phpMyAdmin (nếu không chạy migrate.php):
 *
 *   ALTER TABLE `acc_vouchers` ADD COLUMN `posted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;
 *   UPDATE `acc_vouchers` SET `posted` = 1;
 *   ALTER TABLE `acc_vouchers` ADD KEY `idx_av_posted` (`posted`);
 */

use App\core\Migration;

return new class extends Migration {

    public function up(){
        if (!$this->hasTable('acc_vouchers')) return;
        if ($this->hasColumn('acc_vouchers', 'posted')) return;

        $this->run("ALTER TABLE `acc_vouchers`
                    ADD COLUMN `posted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`");

        /* Phiếu đã có từ trước = đã ghi sổ. KHÔNG phân biệt status: phiếu đã
           huỷ cũng đặt 1, vì status = 0 mới là thứ giữ nó ngoài sổ, và nếu ai
           bỏ huỷ một phiếu cũ thì nó phải trở lại đúng chỗ cũ trong sổ chứ
           không rơi về nháp. */
        $this->run("UPDATE `acc_vouchers` SET `posted` = 1");

        $this->run("ALTER TABLE `acc_vouchers` ADD KEY `idx_av_posted` (`posted`)");
        echo "  Da them `acc_vouchers`.`posted` (moi phieu cu = da ghi so).\n";
    }

    public function down(){
        if ($this->hasColumn('acc_vouchers', 'posted')){
            $this->run("ALTER TABLE `acc_vouchers` DROP KEY `idx_av_posted`, DROP COLUMN `posted`");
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
