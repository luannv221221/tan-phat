<?php
/**
 * CÔNG TY — CÔNG TẮC "CHO DÙNG CHUNG DỮ LIỆU TỪ TỔNG".
 *
 * Khách ghi (file yêu cầu 30/11/2026, mục 8): "Phần công ty cho dùng chung dữ
 * liệu (hàng hoá, danh mục, xe,…) nếu tắt là không nhìn thấy bất kỳ dữ liệu từ
 * tổng". Hình mẫu: màn Sửa công ty có công tắc cạnh tiêu đề.
 *
 *   dung_chung_tong  TINYINT(1) NOT NULL DEFAULT 1
 *     1 = như hôm nay: công ty thấy hàng hoá / danh mục của Tân Phát cộng phần
 *         riêng của mình.
 *     0 = công ty chỉ thấy dòng CỦA CHÍNH MÌNH ở các bảng chung-và-riêng (xem
 *         Model::$_theoCongTacDungChung). Danh mục kế toán không theo cột này.
 *
 * Mặc định 1 cho MỌI công ty đang có và công ty mở sau: chạy xong không ai thấy
 * khác gì, cho tới khi Tân Phát tự tắt cho một công ty.
 *
 * AN TOÀN KHI CHẠY TRƯỚC KHI ĐẨY CODE: chỉ thêm một cột có mặc định, code cũ
 * không đọc / ghi nó (mọi INSERT cũ vào `garages` vẫn chạy). Code mới mà chưa
 * chạy migration thì coi như mọi công ty đang bật (đọc `SELECT *`, thiếu cột =
 * bật) — chỉ là chưa lưu được công tắc. Chạy lại được.
 *
 * Chạy tay trong phpMyAdmin (báo "Duplicate column" là đã có, bỏ qua):
 *
 *   ALTER TABLE `garages` ADD COLUMN `dung_chung_tong` TINYINT(1) NOT NULL DEFAULT 1;
 *
 * Gỡ (tương đương down()):
 *
 *   ALTER TABLE `garages` DROP COLUMN `dung_chung_tong`;
 */

use App\core\Migration;

return new class extends Migration {

    public function up(){
        if (!$this->hasTable('garages')) return;
        if ($this->hasColumn('garages', 'dung_chung_tong')) return;
        $this->run("ALTER TABLE `garages` ADD COLUMN `dung_chung_tong` TINYINT(1) NOT NULL DEFAULT 1
                    COMMENT '1 = cong ty thay du lieu dung chung cua cong ty tong; 0 = chi thay du lieu cua minh'");
        echo "  Da them `garages`.`dung_chung_tong` (mac dinh 1 = dung chung nhu cu).\n";
    }

    public function down(){
        if ($this->hasColumn('garages', 'dung_chung_tong')){
            $this->run("ALTER TABLE `garages` DROP COLUMN `dung_chung_tong`");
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
