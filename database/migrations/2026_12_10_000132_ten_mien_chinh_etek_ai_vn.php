<?php
/**
 * ĐỔI TÊN MIỀN CHÍNH SANG <mã>.etek.ai.vn — CHỈ CHẠY TAY, SAU KHI CÓ CHỨNG CHỈ.
 *
 *     php migrate.php chay 000132          (chạy)
 *     php migrate.php rollback 000132      (trả tên chính về như cũ)
 *
 * `php migrate.php` trơn BỎ QUA migration này ($chiChayTay). Trình chạy CŨ (máy
 * chủ chưa kéo core/Migrator.php mới) không biết bỏ qua -> up() ném lỗi ngay dòng
 * đầu, KHÔNG đổi gì và không bị ghi là đã chạy.
 *
 * ──────────────────────────────────────────────────────────────────────────
 *  TÊN CHÍNH DÙNG VÀO ĐÂU (đọc code 10/12/2026)
 * ──────────────────────────────────────────────────────────────────────────
 *   1. TÊN MIỀN GỐC của công ty mở sau: MoGaraModel::tenMienGoc() = tên chính
 *      của công ty tổng bỏ nhãn mã. Sau migration này gốc = etek.ai.vn -> công
 *      ty mở mới nhận CHÍNH `<mã>.etek.ai.vn`, kèm tên phụ trên mọi đuôi cũ
 *      (`<mã>.eteksofts.vn`, `<mã>.etek.eteksofts.vn`, `<mã>.etek.rikkeiedu.org`
 *      — MoGaraModel::cacDuoiPhu).
 *   2. Cột "Tên miền" ở màn Quản lý công ty + màn Tên miền (thẻ "Tên miền gốc",
 *      "Gợi ý theo mã") — địa chỉ người ta chép đưa cho khách.
 *   KHÔNG dùng vào: nhận công ty theo host (mọi tên ĐANG BẬT đều vào được), link
 *   "Xem trang chủ", link thanh toán /thanh-toan/<mã>, canonical, sitemap — các
 *   chỗ đó lấy _WEB_URL = tên miền ĐANG MỞ. Không chuyển hướng nào theo tên
 *   chính. Hệ thống không gửi email nào mang địa chỉ.
 *
 * ĐỔI TRƯỚC KHI CÓ SSL THÌ HỎNG GÌ: không link cũ nào chết (mục "không dùng
 * vào" ở trên). Nhưng (1) công ty mở mới nhận tên chính `<mã>.etek.ai.vn` — chưa
 * có bản ghi DNS `*` thì không phân giải được, có DNS mà chưa có chứng chỉ thì
 * `https://` báo "kết nối không riêng tư"; (2) màn Quản lý công ty hiện
 * `<mã>.etek.ai.vn` cho MỌI công ty — ai chép địa chỉ đó gửi khách là gửi
 * địa chỉ báo lỗi. Vì vậy chỉ chạy khi `https://etek.ai.vn` và
 * `https://<mã>.etek.ai.vn` đã có ổ khoá (Bước 5 của tài liệu).
 *
 * ──────────────────────────────────────────────────────────────────────────
 *  LÀM GÌ (công ty tổng TRƯỚC — tên chính của nó quyết định tên miền gốc)
 * ──────────────────────────────────────────────────────────────────────────
 *   - Mọi công ty (kể cả đang khoá): tên chính -> `<mã>.etek.ai.vn` (khai nếu
 *     chưa có). Công ty tổng -> `tp01.etek.ai.vn`, như 000122 đã làm với
 *     `tp01.eteksofts.vn`; `etek.ai.vn` trần vẫn ra Tân Phát (tên phụ). Muốn
 *     `etek.ai.vn` trần làm chính thì bấm "Đặt làm chính" ở màn Tên miền — tên
 *     miền gốc vẫn suy ra đúng `etek.ai.vn`.
 *   - Tên cũ GIỮ NGUYÊN, đang bật vẫn bật — thành tên phụ. Không tắt, không xoá.
 *   - BỎ QUA (giữ nguyên tên chính) khi: `<mã>.etek.ai.vn` thuộc công ty khác;
 *     anh đã TẮT nó ở màn Tên miền; mã không thành tên miền được; hoặc công ty
 *     đang dùng TÊN MIỀN RIÊNG làm chính (vd `garaabc.vn` — không phải tên hệ
 *     thống cấp dạng `<mã>.<đuôi của công ty tổng>`).
 *   - GHI LẠI tên chính cũ từng công ty (site_settings
 *     `ten_mien_chinh_truoc_000132`) -> down() trả về ĐÚNG tên đó.
 *
 * down(): công ty nào 000132 đã đổi mà tên chính VẪN là `<mã>.etek.ai.vn` thì
 * trả về tên chính cũ (nếu tên đó còn, còn bật). Anh đã đổi tay sau đó, hoặc tên
 * cũ đã bị xoá / tắt -> giữ nguyên, báo ra. Công ty mở SAU 000132 không đụng tới
 * (vẫn có `<mã>.eteksofts.vn` làm tên phụ — đổi tay ở màn Tên miền nếu cần).
 */

use App\core\Migration;

return new class extends Migration {

    public $chiChayTay  = true;
    public $dangChayTay = false;

    const GOC     = 'etek.ai.vn';
    const GHI_CHU = 'ten_mien_chinh_truoc_000132';

    /** Mã công ty -> nhãn tên miền: cùng slugify() với MoGaraModel; thiếu thì gột tối thiểu. */
    private function nhan($ma){
        if (function_exists('slugify')) return slugify((string) $ma);
        $s = strtolower(trim((string) $ma));
        if (function_exists('iconv')){
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT', $s);
            if ($t !== false) $s = strtolower($t);
        }
        return trim(preg_replace('~[^a-z0-9]+~', '-', $s), '-');
    }

    /** [garage_id => tên chính cũ] */
    private function docGhiChu(){
        $r = $this->db->firstRaw('SELECT `svalue` FROM `site_settings` WHERE `skey` = ? LIMIT 1', [self::GHI_CHU]);
        $ds = !empty($r['svalue']) ? json_decode($r['svalue'], true) : [];
        return is_array($ds) ? $ds : [];
    }

    private function ghiGhiChu(array $ds){
        $now  = date('Y-m-d H:i:s');
        $json = json_encode($ds, JSON_FORCE_OBJECT);
        $co   = $this->db->firstRaw('SELECT `id` FROM `site_settings` WHERE `skey` = ? LIMIT 1', [self::GHI_CHU]);
        if (!empty($co['id'])) $this->db->update('site_settings', ['svalue' => $json, 'update_at' => $now], '`id` = ?', [(int) $co['id']]);
        else                   $this->db->insert('site_settings', ['skey' => self::GHI_CHU, 'svalue' => $json, 'update_at' => $now]);
    }

    private function chinhCua($gid){
        $r = $this->db->firstRaw('SELECT `host` FROM `garage_domains` WHERE `garage_id` = ? AND `is_primary` = 1
                                   ORDER BY `id` LIMIT 1', [(int) $gid]);
        return !empty($r['host']) ? (string) $r['host'] : '';
    }

    private function datChinh($gid, $host){
        $this->db->transaction(function($db) use ($gid, $host){
            $db->query('UPDATE `garage_domains` SET `is_primary` = 0 WHERE `garage_id` = ?', [(int) $gid]);
            $db->query('UPDATE `garage_domains` SET `is_primary` = 1, `update_at` = ? WHERE `host` = ? AND `garage_id` = ?',
                       [date('Y-m-d H:i:s'), $host, (int) $gid]);
            return true;
        });
    }

    /**
     * ĐUÔI HỆ THỐNG: mọi host của công ty tổng — host mở đầu bằng `<mã tổng>.` thì
     * lấy phần đuôi, còn lại lấy nguyên (tên trần: eteksofts.vn, etek.rikkeiedu.org...).
     * Tên chính `<mã>.<một đuôi này>` (hay tên trần, với công ty tổng) là tên hệ
     * thống cấp -> đổi được. Ngoài ra là tên miền riêng công ty tự chọn -> giữ.
     */
    private function cacDuoi($tongId, $maTong){
        $duoi = [];
        foreach ((array) $this->db->getRaw('SELECT `host` FROM `garage_domains` WHERE `garage_id` = ?', [(int) $tongId]) as $r){
            $h = (string) $r['host'];
            if ($maTong !== '' && strpos($h, $maTong . '.') === 0) $h = substr($h, strlen($maTong) + 1);
            if ($h !== '') $duoi[$h] = true;
        }
        return array_keys($duoi);
    }

    private function laTenHeThong($host, $nhan, $laTong, array $duoi){
        foreach ($duoi as $d){
            if ($host === $nhan . '.' . $d) return true;
            if ($laTong && $host === $d)   return true;
        }
        return false;
    }

    public function up(){
        if (!$this->dangChayTay){
            throw new \RuntimeException('Migration 000132 (doi ten mien chinh sang <ma>.' . self::GOC . ') CHI CHAY TAY,'
                . ' SAU KHI https://' . self::GOC . ' va https://<ma>.' . self::GOC . ' da co o khoa:'
                . ' php migrate.php chay 000132 — xem deploy/TEN-MIEN-ETEK-AI-VN.md Buoc 6.'
                . ' Cac migration dung truoc no da chay xong, KHONG doi gi them — khong sao.');
        }
        if (!$this->hasTable('garages') || !$this->hasTable('garage_domains') || !$this->hasTable('site_settings')){
            throw new \RuntimeException('Thieu bang garages / garage_domains / site_settings — khong doi gi.');
        }

        $tong = $this->db->firstRaw('SELECT `id`, `code` FROM `garages` WHERE `is_master` = 1 ORDER BY `id` LIMIT 1');
        if (empty($tong['id'])) throw new \RuntimeException('Khong co cong ty tong — khong doi gi.');
        $coGoc = $this->db->firstRaw('SELECT `id` FROM `garage_domains` WHERE `garage_id` = ? AND `host` = ? AND `status` = 1 LIMIT 1',
                                     [(int) $tong['id'], self::GOC]);
        if (empty($coGoc['id'])){
            throw new \RuntimeException('Cong ty tong chua co ' . self::GOC . ' (chua chay migration 000131, hoac ten do dang tat)'
                . ' — chay `php migrate.php` truoc. Khong doi gi.');
        }

        $duoi = $this->cacDuoi((int) $tong['id'], $this->nhan($tong['code']));
        $ghi  = $this->docGhiChu();
        $doi  = 0; $boQua = [];

        foreach ((array) $this->db->getRaw('SELECT `id`, `code`, `is_master` FROM `garages` ORDER BY `is_master` DESC, `id` ASC') as $g){
            $id   = (int) $g['id'];
            $ma   = (string) $g['code'];
            $nhan = $this->nhan($ma);
            if ($nhan === ''){ $boQua[] = "$ma (ma khong thanh ten mien duoc)"; continue; }
            $host = $nhan . '.' . self::GOC;

            $co = $this->db->firstRaw('SELECT `garage_id`, `status` FROM `garage_domains` WHERE `host` = ? LIMIT 1', [$host]);
            if (!empty($co) && (int) $co['garage_id'] !== $id){ $boQua[] = "$ma ($host thuoc cong ty khac)"; continue; }
            if (!empty($co) && (int) $co['status'] !== 1)     { $boQua[] = "$ma ($host dang tat)"; continue; }

            $cu = $this->chinhCua($id);
            if ($cu === $host) continue;                                  // đã đúng (chạy lại)
            if ($cu !== '' && !$this->laTenHeThong($cu, $nhan, !empty($g['is_master']), $duoi)){
                $boQua[] = "$ma (dang dung ten mien rieng $cu lam chinh — giu)";
                continue;
            }

            if (empty($co)){
                $this->db->insert('garage_domains', ['garage_id' => $id, 'host' => $host, 'is_primary' => 0,
                                                     'status' => 1, 'create_at' => date('Y-m-d H:i:s')]);
            }
            $this->datChinh($id, $host);
            if (!array_key_exists((string) $id, $ghi)) $ghi[(string) $id] = $cu;   // chạy lại: giữ tên CŨ NHẤT
            $doi++;
            echo "  $ma: " . ($cu !== '' ? $cu : '(chua co ten chinh)') . " -> $host\n";
        }

        if ($doi > 0) $this->ghiGhiChu($ghi);
        echo "  Da doi ten chinh cho $doi cong ty. Ten cu van chay (ten phu)."
           . (!empty($boQua) ? ' Bo qua: ' . implode('; ', $boQua) . '.' : '') . "\n";
    }

    public function down(){
        if (!$this->hasTable('garage_domains') || !$this->hasTable('site_settings')) return;

        $ghi = $this->docGhiChu();
        if (empty($ghi)){
            echo "  Khong co ghi chu ten chinh cu cua 000132 — khong doi gi.\n";
            return;
        }

        $traVe = 0; $giu = [];
        foreach ($ghi as $gid => $cu){
            $gid = (int) $gid;
            $g   = $this->db->firstRaw('SELECT `code` FROM `garages` WHERE `id` = ? LIMIT 1', [$gid]);
            if (empty($g)) continue;                                      // công ty đã xoá
            $ma  = (string) $g['code'];
            $moi = $this->nhan($ma) . '.' . self::GOC;

            $nay = $this->chinhCua($gid);
            if ($nay !== $moi){ $giu[] = "$ma (ten chinh da doi tay thanh $nay — giu)"; continue; }
            if ($cu === '')   { $giu[] = "$ma (truoc 000132 khong co ten chinh — giu $moi)"; continue; }

            $r = $this->db->firstRaw('SELECT `status` FROM `garage_domains` WHERE `host` = ? AND `garage_id` = ? LIMIT 1', [$cu, $gid]);
            if (empty($r) || (int) $r['status'] !== 1){
                $giu[] = "$ma (ten cu $cu " . (empty($r) ? 'da bi xoa' : 'dang tat') . " — giu $moi)";
                continue;
            }
            $this->datChinh($gid, $cu);
            $traVe++;
            echo "  $ma: $moi -> $cu\n";
        }

        $this->db->delete('site_settings', '`skey` = ?', [self::GHI_CHU]);
        echo "  Da tra ten chinh ve nhu cu cho $traVe cong ty. Cac ten " . self::GOC . ' van la ten phu.'
           . (!empty($giu) ? ' Giu nguyen: ' . implode('; ', $giu) . '.' : '') . "\n";
    }
};
