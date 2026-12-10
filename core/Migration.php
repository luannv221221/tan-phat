<?php
/**
 * Lớp cha cho mọi migration.
 *
 * Mỗi file migration trả về một anonymous class kế thừa lớp này:
 *
 *   <?php
 *   use App\core\Migration;
 *
 *   return new class extends Migration {
 *       public function up(){
 *           $this->run("CREATE TABLE `xe` (...)");
 *       }
 *       public function down(){
 *           $this->run("DROP TABLE `xe`");
 *       }
 *   };
 *
 * Dùng anonymous class để không phải nghĩ tên class cho 60 bảng
 * và không bao giờ bị trùng tên.
 */

namespace App\core;

abstract class Migration {

    /** @var Database */
    protected $db;

    /**
     * CHỈ CHẠY TAY (10/12/2026). Đặt `true` cho migration chỉ được chạy khi người
     * vận hành chủ động gọi, sau một việc ngoài hệ thống (vd. 000132 đổi tên
     * miền chính — phải chờ có chứng chỉ SSL):
     *
     *   php migrate.php              -> BỎ QUA nó (vẫn ở trạng thái chờ, có nhắc lệnh)
     *   php migrate.php chay 000132  -> chạy riêng nó, một batch riêng
     *   php migrate.php rollback 000132 -> gỡ riêng nó, bất kể batch
     *
     * Migrator đặt `$dangChayTay = true` ngay trước khi gọi up() theo lệnh `chay`.
     * Migration chỉ-chạy-tay nên tự KIỂM cờ đó và ném lỗi nếu chưa bật: trình
     * chạy CŨ (máy chủ chưa kéo code mới) không biết bỏ qua, gặp lỗi thì dừng mà
     * không ghi là đã chạy — đỡ hơn lặng lẽ chạy sớm.
     */
    public $chiChayTay  = false;
    public $dangChayTay = false;

    public function setDb(Database $db){
        $this->db = $db;
        return $this;
    }

    /** Chạy khi migrate lên */
    abstract public function up();

    /** Chạy khi rollback. Phải đảo ngược đúng những gì up() làm. */
    abstract public function down();

    /**
     * Chạy một câu lệnh SQL thô (DDL).
     *
     * Dùng cho CREATE/ALTER/DROP — những lệnh không có tham số người dùng.
     * KHÔNG dùng hàm này với dữ liệu từ bên ngoài.
     */
    protected function run($sql){
        return $this->db->query($sql);
    }

    /** Kiểm tra bảng đã tồn tại chưa (hữu ích khi viết migration cho DB đang chạy) */
    protected function hasTable($table){
        try {
            $this->db->query("SELECT 1 FROM `$table` LIMIT 1");
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
