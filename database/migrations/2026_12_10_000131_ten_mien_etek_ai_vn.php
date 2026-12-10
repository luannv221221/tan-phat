<?php
/**
 * KHAI TÊN MIỀN etek.ai.vn — CHỈ THÊM (anh nhắn 10/12/2026: "anh dùng cái tên
 * miền etek.ai.vn thay cái cũ cho dễ gõ hơn, em add vào giúp anh nhé, anh đã trỏ
 * sang IP bên em rồi").
 *
 * Đo từ ngoài 10/12/2026: `etek.ai.vn` A -> 103.74.101.148, `www` CNAME ->
 * etek.ai.vn, DNS do Mắt Bão giữ. `http://etek.ai.vn/` vào tới ứng dụng nhưng ra
 * 404 "Không tìm thấy công ty" — bảng `garage_domains` chưa có dòng nào cho tên
 * đó. Bản ghi `*` chưa có (dmsg.etek.ai.vn chưa phân giải) — anh thêm ở Mắt Bão.
 *
 * KHAI GÌ (giống vai trò eteksofts.vn hiện nay):
 *   - CÔNG TY TỔNG: `etek.ai.vn` (trang khách vào). `www.etek.ai.vn` KHÔNG cần
 *     dòng riêng: GarageDomainsModel::chuanHoaHost() bỏ "www." trước khi so.
 *   - MỌI CÔNG TY (kể cả công ty tổng, kể cả đang khoá): `<mã>.etek.ai.vn`.
 *     Công ty tổng có `tp01.etek.ai.vn` thì MoGaraModel::cacDuoiPhu() nhận ra
 *     đuôi `etek.ai.vn` -> công ty mở SAU migration này tự có thêm
 *     `<mã>.etek.ai.vn` (tên phụ). Không phải sửa code.
 *
 * KHÔNG ĐỔI TÊN CHÍNH, KHÔNG GỠ TÊN CŨ. Tên chính quyết định tên miền gốc của công
 * ty mở sau (MoGaraModel::tenMienGoc). Đổi sang etek.ai.vn khi https chưa có ổ
 * khoá là phát ra địa chỉ báo lỗi chứng chỉ — việc đó là migration 000132, chạy
 * tay SAU KHI có chứng chỉ (deploy/TEN-MIEN-ETEK-AI-VN.md). Vì vậy migration này
 * chạy được bất cứ lúc nào, trước hay sau khi kéo code, trước hay sau SSL.
 *
 * KHÔNG GIÀNH, KHÔNG BẬT LẠI: host đã có (thuộc công ty khác, hoặc anh đã TẮT ở
 * màn Tên miền) thì bỏ qua. Chạy lại không sinh dòng trùng (`host` UNIQUE).
 *
 * BẢNG RỖNG -> KHÔNG LÀM GÌ. `garage_domains` rỗng là luật tên miền đang TẮT
 * (TenMienMiddleware: chạy kiểu cũ). Thêm dòng vào đó là bật luật — mọi host
 * chưa khai thành 404. Nên chỉ khai khi công ty tổng đã có tên miền.
 *
 * GHI LẠI host đã thêm (site_settings `ten_mien_them_000131`) để down() gỡ đúng
 * những dòng đó — không gỡ nhầm dòng `.etek.ai.vn` có từ trước hay anh khai sau.
 */

use App\core\Migration;

return new class extends Migration {

    const GOC     = 'etek.ai.vn';
    const GHI_CHU = 'ten_mien_them_000131';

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

    private function docGhiChu(){
        if (!$this->hasTable('site_settings')) return [];
        $r = $this->db->firstRaw('SELECT `svalue` FROM `site_settings` WHERE `skey` = ? LIMIT 1', [self::GHI_CHU]);
        $ds = !empty($r['svalue']) ? json_decode($r['svalue'], true) : [];
        return is_array($ds) ? $ds : [];
    }

    private function ghiGhiChu(array $ds){
        if (!$this->hasTable('site_settings')) return;
        $now = date('Y-m-d H:i:s');
        $co  = $this->db->firstRaw('SELECT `id` FROM `site_settings` WHERE `skey` = ? LIMIT 1', [self::GHI_CHU]);
        if (!empty($co['id'])){
            $this->db->update('site_settings', ['svalue' => json_encode(array_values($ds)), 'update_at' => $now],
                              '`id` = ?', [(int) $co['id']]);
        } else {
            $this->db->insert('site_settings', ['skey' => self::GHI_CHU, 'svalue' => json_encode(array_values($ds)),
                                                'update_at' => $now]);
        }
    }

    public function up(){
        if (!$this->hasTable('garages') || !$this->hasTable('garage_domains')) return;

        $tong = $this->db->firstRaw('SELECT `id` FROM `garages` WHERE `is_master` = 1 ORDER BY `id` LIMIT 1');
        if (empty($tong['id'])){ echo "  Khong co cong ty tong — bo qua.\n"; return; }
        $coTenMien = $this->db->firstRaw('SELECT COUNT(*) AS `c` FROM `garage_domains` WHERE `garage_id` = ?',
                                         [(int) $tong['id']]);
        if (empty($coTenMien['c'])){
            echo "  Cong ty tong chua co ten mien nao (luat ten mien dang tat) — bo qua, khong bat luat.\n";
            return;
        }

        $daThem = $this->docGhiChu();
        $moi = 0; $boQua = [];

        $khai = function($gid, $host, $ma) use (&$daThem, &$moi, &$boQua){
            $co = $this->db->firstRaw('SELECT `garage_id`, `status` FROM `garage_domains` WHERE `host` = ? LIMIT 1', [$host]);
            if (!empty($co)){
                if ((int) $co['garage_id'] !== (int) $gid)  $boQua[] = "$ma ($host thuoc cong ty khac)";
                elseif ((int) $co['status'] !== 1)          $boQua[] = "$ma ($host dang tat — giu tat)";
                return;
            }
            $this->db->insert('garage_domains', [
                'garage_id'  => (int) $gid,
                'host'       => $host,
                'is_primary' => 0,              // KHÔNG BAO GIỜ là chính — việc của 000132
                'status'     => 1,
                'create_at'  => date('Y-m-d H:i:s'),
            ]);
            $daThem[] = $host;
            $moi++;
            echo "  $host -> $ma\n";
        };

        $khai((int) $tong['id'], self::GOC, 'cong ty tong');

        foreach ((array) $this->db->getRaw('SELECT `id`, `code` FROM `garages` ORDER BY `is_master` DESC, `id` ASC') as $g){
            $nhan = $this->nhan($g['code']);
            if ($nhan === ''){ $boQua[] = $g['code'] . ' (ma khong thanh ten mien duoc)'; continue; }
            $khai((int) $g['id'], $nhan . '.' . self::GOC, $g['code']);
        }

        if ($moi > 0) $this->ghiGhiChu(array_unique($daThem));
        echo "  Da khai $moi ten mien " . self::GOC . '. Ten chinh KHONG doi.'
           . (!empty($boQua) ? ' Bo qua: ' . implode('; ', $boQua) . '.' : '') . "\n";
    }

    public function down(){
        if (!$this->hasTable('garage_domains')) return;

        /* Chỉ gỡ đúng các dòng up() đã thêm (theo ghi chú), và chỉ khi nó KHÔNG
           đang là tên chính — đang chính tức là 000132 còn đó, phải gỡ 000132 trước. */
        $go = 0; $giu = [];
        foreach ($this->docGhiChu() as $host){
            $r = $this->db->firstRaw('SELECT `id`, `is_primary` FROM `garage_domains` WHERE `host` = ? LIMIT 1', [$host]);
            if (empty($r)) continue;
            if ((int) $r['is_primary'] === 1){ $giu[] = $host; continue; }
            $this->db->delete('garage_domains', '`id` = ?', [(int) $r['id']]);
            $go++;
        }
        if (!empty($giu))                       $this->ghiGhiChu($giu);   // còn nhớ để lần sau gỡ nốt
        elseif ($this->hasTable('site_settings')) $this->db->delete('site_settings', '`skey` = ?', [self::GHI_CHU]);
        echo "  Da go $go ten mien " . self::GOC . ' do 000131 them.'
           . (!empty($giu) ? ' GIU (dang la ten chinh — go 000132 truoc): ' . implode(', ', $giu) . '.' : '') . "\n";
    }
};
