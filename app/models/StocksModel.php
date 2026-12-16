<?php

use App\core\Model;

/**
 * KHO — Engine tồn kho BÌNH QUÂN GIA QUYỀN tức thời.
 *
 * `stocks`      = số dư tồn tức thời theo (kho x phụ tùng).
 * `stock_cards` = sổ append-only; mỗi nhập/xuất 1 dòng, có số dư luỹ kế.
 *
 * ⚠️ Các hàm applyIn/applyOut/reverseDoc KHÔNG tự mở transaction — controller
 * bọc cả phiên ghi sổ trong 1 transaction để nguyên tử (tồn + thẻ kho + bút toán).
 *
 * GARA ĐỘC LẬP (22/09/2026): bảng này không có cột gara — nó đi theo KHO, mà
 * kho thuộc gara. Mọi truy vấn "mọi kho" giới hạn vào kho của gara làm việc
 * (locKhoGara); website thì là kho của Tân Phát. Ghi sổ vào kho không thuộc
 * gara thì từ chối (chanKhoLa) — lớp chặn thứ hai, sau việc controller kiểm kho.
 */
class StocksModel extends Model {

    protected $_table   = 'stocks';
    protected $_fields  = '*';
    protected $_primary = 'id';

    /** Ghi sổ vào kho của gara khác: từ chối (transaction của controller rollback) */
    private function chanKhoLa($warehouseId){
        if (!$this->khoThuocGara($warehouseId)){
            throw new \RuntimeException('Kho ' . (int) $warehouseId . ' khong thuoc cong ty lam viec — khong ghi so.');
        }
    }

    /** Dòng tồn hiện tại của (kho, phụ tùng) hoặc null — kho của gara khác coi như không có */
    public function getRow($warehouseId, $partId){
        if (!$this->khoThuocGara($warehouseId)) return null;
        return $this->table($this->_table)
                    ->where('warehouse_id', '=', (int) $warehouseId)
                    ->where('part_id', '=', (int) $partId)
                    ->first();
    }

    /**
     * Như getRow() nhưng KHOÁ dòng tới hết transaction (SELECT ... FOR UPDATE).
     *
     * applyIn/applyOut là đọc-tính-ghi đè. Hai người ghi sổ cùng lúc cho cùng
     * một (kho, phụ tùng) mà không khoá thì cả hai đọc ra cùng số dư cũ, người
     * ghi sau đè mất phần của người ghi trước — tồn sai mà không ai biết.
     *
     * Ngoài transaction thì FOR UPDATE chỉ là câu SELECT bình thường, vô hại.
     */
    private function getRowForUpdate($warehouseId, $partId){
        $this->chanKhoLa($warehouseId);
        $row = $this->firstRaw(
            'SELECT * FROM `stocks` WHERE `warehouse_id` = ? AND `part_id` = ? FOR UPDATE',
            [(int) $warehouseId, (int) $partId]
        );
        return !empty($row) ? $row : null;
    }

    /** Số lượng tồn hiện tại (0 nếu chưa có) */
    public function available($warehouseId, $partId){
        $r = $this->getRow($warehouseId, $partId);
        return $r ? (float) $r['quantity'] : 0.0;
    }

    /**
     * Tồn của NHIỀU mặt hàng trong một kho: [part_id => số lượng].
     *
     * Một truy vấn cho cả danh sách thay vì gọi available() từng dòng. Chép một
     * hoá đơn 15 dòng mà hỏi 15 lần là 15 truy vấn thừa cho một thao tác mà
     * người dùng đang đứng chờ.
     *
     * Mặt hàng chưa có dòng tồn nào thì KHÔNG có mặt trong kết quả — nơi gọi
     * phải hiểu "không có khoá" là tồn 0, giống available().
     */
    public function tonTheoNhieuHang($warehouseId, array $partIds){
        $ids = array_values(array_unique(array_map('intval', $partIds)));
        $ids = array_filter($ids, function($v){ return $v > 0; });
        // Tồn ở kho của gara khác: không trả — hỏi bằng ?warehouse_id= là đọc được tồn của họ
        if (empty($ids) || !$this->khoThuocGara($warehouseId)) return [];

        $holes = implode(',', array_fill(0, count($ids), '?'));
        $rows  = $this->getRaw(
            'SELECT `part_id`, `quantity` FROM `stocks`
              WHERE `warehouse_id` = ? AND `part_id` IN (' . $holes . ')',
            array_merge([(int) $warehouseId], $ids)
        );

        $map = [];
        foreach ($rows ?: [] as $r) $map[(int) $r['part_id']] = (float) $r['quantity'];
        return $map;
    }

    /**
     * Những mặt hàng KHÔNG đủ tồn để xuất, mô tả sẵn cho người dùng đọc.
     *
     * @param  int   $warehouseId Kho xuất hàng
     * @param  array $need        [part_id => số lượng cần] — đã gộp dòng trùng
     * @return array Mảng chuỗi "MÃ - Tên (tồn 5, cần 100)". RỖNG nghĩa là đủ.
     *
     * VÌ SAO GOM VÀO ĐÂY: trước 16/12/2026 bốn màn (phiếu xuất, chuyển kho, hoá
     * đơn bán, đơn hàng web) mỗi nơi chép một vòng lặp kiểm tồn gần giống nhau,
     * lại còn gọi available() HAI lần cho mỗi mặt hàng thiếu. Sửa luật ở một
     * chỗ thì ba chỗ kia vẫn theo luật cũ.
     *
     * DỊCH VỤ KHÔNG TRỪ KHO nên tự bỏ qua ở đây — nơi gọi không phải tự lọc,
     * quên lọc là chặn oan cả dòng công thợ.
     *
     * Số lượng <= 0 cũng bỏ qua: dòng chưa điền, hoặc phần đã xuất qua phiếu
     * khác rồi nên không cần trừ nữa.
     */
    public function thieuTon($warehouseId, array $need){
        $can = [];
        foreach ($need as $pid => $qty){
            $pid = (int) $pid; $qty = (float) $qty;
            if ($pid > 0 && $qty > 1e-9) $can[$pid] = ($can[$pid] ?? 0) + $qty;
        }
        if (empty($can)) return [];

        /* Loại dịch vụ + lấy sẵn mã/tên để ghép câu thông báo: một truy vấn
           cho cả phiếu, thay vì getDetail() từng dòng. */
        $holes = implode(',', array_fill(0, count($can), '?'));
        $rows  = $this->getRaw(
            'SELECT `id`, `code`, `name`, `item_type` FROM `parts` WHERE `id` IN (' . $holes . ')',
            array_keys($can)
        );
        $hang = [];
        foreach ($rows ?: [] as $r) $hang[(int) $r['id']] = $r;

        /* Nạp PartsModel để dùng được hằng loại hàng: model trong dự án này
           KHÔNG autoload, quên nạp là "Class PartsModel not found". */
        \App\core\Load::model('PartsModel');

        $ton    = $this->tonTheoNhieuHang($warehouseId, array_keys($can));
        $thieu  = [];
        foreach ($can as $pid => $qty){
            $loai = isset($hang[$pid]['item_type']) ? $hang[$pid]['item_type'] : \PartsModel::LOAI_PHU_TUNG;
            if (!\PartsModel::coKho($loai)) continue;

            $co = isset($ton[$pid]) ? (float) $ton[$pid] : 0.0;
            if ($co + 1e-9 >= $qty) continue;

            $ten = isset($hang[$pid])
                 ? $hang[$pid]['code'] . ' - ' . $hang[$pid]['name']
                 : ('#' . $pid);
            $thieu[] = $ten . ' (tồn ' . self::soGon($co) . ', cần ' . self::soGon($qty) . ')';
        }
        return $thieu;
    }

    /**
     * Tồn của MỌI kho trong gara, phẳng thành ["<kho>_<hàng>" => số lượng].
     *
     * Để màn lập phiếu hiện tồn ngay cạnh ô số lượng mà không phải gọi AJAX mỗi
     * lần đổi kho hay đổi mặt hàng. Chỉ những cặp ĐANG CÓ dòng tồn mới có mặt —
     * không có khoá nghĩa là tồn 0, hệt available().
     *
     * Gọn vì bảng `stocks` chỉ giữ cặp (kho, hàng) từng phát sinh, không phải
     * tích của toàn bộ danh mục.
     */
    public function mapTonTheoKho(){
        $khos = $this->khoCuaGara();
        if ($khos === []) return [];                       // gara chưa có kho nào

        $sql = 'SELECT `warehouse_id`, `part_id`, `quantity` FROM `stocks`';
        $bd  = [];
        if (is_array($khos) && !empty($khos)){
            $sql .= ' WHERE `warehouse_id` IN (' . implode(',', array_fill(0, count($khos), '?')) . ')';
            $bd   = $khos;
        }
        $map = [];
        foreach ($this->getRaw($sql, $bd) ?: [] as $r){
            $map[(int) $r['warehouse_id'] . '_' . (int) $r['part_id']] = (float) $r['quantity'];
        }
        return $map;
    }

    /** Số lượng bỏ số 0 thừa ở đuôi: 5.000 -> "5", 2.500 -> "2.5" */
    public static function soGon($n){
        return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
    }

    /** Đơn giá bình quân hiện tại */
    public function avgCost($warehouseId, $partId){
        $r = $this->getRow($warehouseId, $partId);
        return $r ? (float) $r['avg_cost'] : 0.0;
    }

    /**
     * Bình quân của 1 phụ tùng ở BẤT KỲ kho nào đang còn hàng.
     *
     * Dùng khi kiểm kê phát hiện thừa một mã chưa từng có ở kho đó: lấy giá
     * vốn ở kho khác còn hơn là nhập vào với giá 0 rồi kéo bình quân về 0.
     * Bình quân theo lượng chứ không lấy đại một kho.
     */
    public function avgCostAnyWarehouse($partId){
        // "Bất kỳ kho nào" CỦA GARA NÀY — giá vốn của gara khác không phải giá vốn của mình
        $r = $this->locKhoGara($this->table($this->_table), 'warehouse_id')
                  ->select('SUM(`quantity` * `avg_cost`) AS gia_tri, SUM(`quantity`) AS so_luong')
                  ->where('part_id', '=', (int) $partId)
                  ->where('quantity', '>', 0)
                  ->first();

        $sl = (float) ($r['so_luong'] ?? 0);
        return $sl > 0 ? round((float) $r['gia_tri'] / $sl, 2) : 0.0;
    }

    /** Ghi thẳng số dư stocks (upsert theo kho+phụ tùng) */
    private function setBalance($warehouseId, $partId, $qty, $avg){
        $now = date('Y-m-d H:i:s');
        $row = $this->getRow($warehouseId, $partId);
        if (empty($row)){
            $this->insert('stocks', [
                'warehouse_id' => (int) $warehouseId,
                'part_id'      => (int) $partId,
                'quantity'     => $qty,
                'avg_cost'     => $avg,
                'update_at'    => $now,
            ]);
        } else {
            $this->update('stocks',
                ['quantity' => $qty, 'avg_cost' => $avg, 'update_at' => $now],
                '`id` = ?', [(int) $row['id']]);
        }
    }

    /**
     * NHẬP: cộng tồn + cập nhật bình quân gia quyền, ghi 1 dòng thẻ kho.
     *   bq_mới = (SL_cũ*bq_cũ + SL_nhập*giá_nhập) / (SL_cũ + SL_nhập)
     */
    public function applyIn($warehouseId, $partId, $qty, $unitCost, $docType, $docId, $docNo, $date, $note = null){
        $this->chanKhoLa($warehouseId);
        $this->chanLuiNgay($warehouseId, $partId, $date);

        $qty      = (float) $qty;
        $unitCost = (float) $unitCost;

        $r      = $this->getRowForUpdate($warehouseId, $partId);
        $oldQty = $r ? (float) $r['quantity'] : 0.0;
        $oldAvg = $r ? (float) $r['avg_cost'] : 0.0;

        $newQty = $oldQty + $qty;
        $newAvg = $newQty > 0 ? (($oldQty * $oldAvg) + ($qty * $unitCost)) / $newQty : 0.0;
        $newAvg = round($newAvg, 2);

        $this->setBalance($warehouseId, $partId, $newQty, $newAvg);
        $this->addCard($warehouseId, $partId, $date, $docType, $docId, $docNo,
                       $qty, 0, $unitCost, $newQty, round($newQty * $newAvg, 2), $note);
    }

    /**
     * XUẤT: trừ tồn theo bình quân hiện tại (bq KHÔNG đổi khi xuất).
     * @return float đơn giá bình quân đã dùng (giá vốn/đơn vị)
     */
    public function applyOut($warehouseId, $partId, $qty, $docType, $docId, $docNo, $date, $note = null){
        $this->chanKhoLa($warehouseId);
        $this->chanLuiNgay($warehouseId, $partId, $date);

        $qty = (float) $qty;

        $r      = $this->getRowForUpdate($warehouseId, $partId);
        $oldQty = $r ? (float) $r['quantity'] : 0.0;
        $avg    = $r ? (float) $r['avg_cost'] : 0.0;

        $newQty = $oldQty - $qty;

        /* LƯỚI CUỐI chặn tồn âm.
         *
         * Controller nào cũng đã kiểm tồn trước khi ghi sổ, nhưng kiểm nằm
         * NGOÀI transaction: hai người bấm ghi sổ cùng lúc thì cả hai đều thấy
         * đủ tồn rồi cùng trừ. Chặn ở đây là chốt cuối — ném exception để
         * transaction của controller rollback, thay vì để tồn âm nằm im trong
         * CSDL (tồn âm không có nghĩa gì về nghiệp vụ và rất khó truy lại).
         *
         * Dung sai 1e-9 vì số lượng là DECIMAL(15,3), so bằng 0 tuyệt đối sẽ
         * vướng sai số dấu phẩy động.
         */
        if ($newQty < -1e-9){
            throw new \RuntimeException(
                'Ton kho khong du: kho ' . (int) $warehouseId . ', phu tung ' . (int) $partId
                . ' con ' . $oldQty . ' ma xuat ' . $qty
            );
        }

        $this->setBalance($warehouseId, $partId, $newQty, $avg);
        $this->addCard($warehouseId, $partId, $date, $docType, $docId, $docNo,
                       0, $qty, $avg, $newQty, round($newQty * $avg, 2), $note);
        return $avg;
    }

    /**
     * Ngày phát sinh gần nhất của (kho, phụ tùng), hoặc null nếu chưa có.
     * Lấy theo move_date lớn nhất chứ không theo id: thẻ ghi sau chưa chắc có
     * ngày muộn hơn.
     */
    public function lastMoveDate($warehouseId, $partId){
        $r = $this->table('stock_cards')
                  ->select('MAX(`move_date`) AS ngay')
                  ->where('warehouse_id', '=', (int) $warehouseId)
                  ->where('part_id', '=', (int) $partId)
                  ->first();

        return !empty($r['ngay']) ? substr($r['ngay'], 0, 10) : null;
    }

    /**
     * CHẶN GHI SỔ LÙI NGÀY.
     *
     * balance_qty trên thẻ là số dư luỹ kế theo THỨ TỰ GHI SỔ. Ghi sổ một phiếu
     * đề ngày cũ hơn phát sinh cuối cùng thì thẻ mới mang ngày cũ nhưng số dư
     * lại tính sau — mọi báo cáo cắt theo move_date (tồn đầu kỳ của thẻ kho,
     * biến động theo ngày) đọc ra số sai.
     *
     * Chốt 04/08/2026: chặn hẳn thay vì dựng lại số dư theo ngày.
     *
     * Gọi ở ĐẦU applyIn/applyOut, TRƯỚC khi đụng vào số dư. Đặt ở addCard()
     * là quá muộn: setBalance() chạy trước nó, nên ném lỗi ở đó sẽ để lại tồn
     * đã sửa mà không có thẻ kho tương ứng. Ngoài transaction thì trạng thái
     * hỏng đó nằm lại luôn.
     */
    private function chanLuiNgay($warehouseId, $partId, $date){
        $cuoi = $this->lastMoveDate($warehouseId, $partId);
        if ($cuoi !== null && substr($date, 0, 10) < $cuoi){
            throw new \RuntimeException(
                'Khong ghi so lui ngay duoc: phu tung ' . (int) $partId . ' o kho ' . (int) $warehouseId
                . ' da co phat sinh ngay ' . $cuoi . ', phieu nay de ngay ' . substr($date, 0, 10)
            );
        }
    }

    /**
     * Kiểm trước xem phiếu có bị lùi ngày không, để controller báo lỗi tử tế
     * thay vì để exception của addCard() bắn ra trang lỗi.
     *
     * @return array mô tả từng mã vướng; rỗng nghĩa là ghi sổ được
     */
    public function kiemLuiNgay($warehouseId, array $partIds, $date, $partModel = null){
        $ngay = substr($date, 0, 10);
        $loi  = [];

        foreach (array_unique(array_map('intval', $partIds)) as $pid){
            if ($pid <= 0) continue;
            $cuoi = $this->lastMoveDate($warehouseId, $pid);
            if ($cuoi !== null && $ngay < $cuoi){
                $ten = '#' . $pid;
                if ($partModel !== null){
                    $p = $partModel->getDetail($pid);
                    if (!empty($p)) $ten = $p['code'] . ' - ' . $p['name'];
                }
                $loi[] = $ten . ' (đã có phát sinh ngày ' . $cuoi . ')';
            }
        }
        return $loi;
    }

    private function addCard($warehouseId, $partId, $date, $docType, $docId, $docNo,
                             $qtyIn, $qtyOut, $unitCost, $balanceQty, $balanceValue, $note){


        $this->insert('stock_cards', [
            'warehouse_id'  => (int) $warehouseId,
            'part_id'       => (int) $partId,
            'move_date'     => $date,
            'doc_type'      => $docType,
            'doc_id'        => (int) $docId,
            'doc_no'        => $docNo,
            'qty_in'        => $qtyIn,
            'qty_out'       => $qtyOut,
            'unit_cost'     => $unitCost,
            'balance_qty'   => $balanceQty,
            'balance_value' => $balanceValue,
            'note'          => $note,
            'create_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Phiếu này có phải PHÁT SINH CUỐI CÙNG của (kho, phụ tùng)?
     * Chỉ khi đúng mới cho huỷ ghi sổ (bình quân gia quyền không đảo ngược được
     * nếu đã có nhập/xuất khác chen sau).
     */
    public function isLastMovement($warehouseId, $partId, $docType, $docId){
        $globalMax = $this->table('stock_cards')
            ->select('`id`')
            ->where('warehouse_id', '=', (int) $warehouseId)
            ->where('part_id', '=', (int) $partId)
            ->orderBy('id', 'DESC')->first();
        if (empty($globalMax)) return true; // không có thẻ nào -> không chặn

        $myMax = $this->table('stock_cards')
            ->select('`id`')
            ->where('warehouse_id', '=', (int) $warehouseId)
            ->where('part_id', '=', (int) $partId)
            ->where('doc_type', '=', $docType)
            ->where('doc_id', '=', (int) $docId)
            ->orderBy('id', 'DESC')->first();
        if (empty($myMax)) return true; // phiếu chưa ghi thẻ cho phụ tùng này

        return (int) $globalMax['id'] === (int) $myMax['id'];
    }

    /**
     * Phiếu này có sinh thẻ kho cho (kho, phụ tùng) không. Hoá đơn lập từ đơn
     * bán đã xuất kho qua phiếu xuất thì có dòng KHÔNG trừ kho (30/11/2026) —
     * huỷ ghi sổ phải bỏ qua dòng đó thay vì đảo một phát sinh không có.
     */
    public function coThe($warehouseId, $partId, $docType, $docId){
        $r = $this->table('stock_cards')
            ->select('`id`')
            ->where('warehouse_id', '=', (int) $warehouseId)
            ->where('part_id', '=', (int) $partId)
            ->where('doc_type', '=', $docType)
            ->where('doc_id', '=', (int) $docId)
            ->first();
        return !empty($r);
    }

    /**
     * Đảo phát sinh của 1 phiếu cho (kho, phụ tùng): xoá thẻ kho của phiếu,
     * khôi phục tồn về số dư của thẻ liền trước. Giả định đã kiểm isLastMovement.
     */
    public function reverseDoc($warehouseId, $partId, $docType, $docId){
        $this->chanKhoLa($warehouseId);
        $this->delete('stock_cards',
            '`warehouse_id` = ? AND `part_id` = ? AND `doc_type` = ? AND `doc_id` = ?',
            [(int) $warehouseId, (int) $partId, $docType, (int) $docId]);

        $prev = $this->table('stock_cards')
            ->where('warehouse_id', '=', (int) $warehouseId)
            ->where('part_id', '=', (int) $partId)
            ->orderBy('id', 'DESC')->first();

        if (empty($prev)){
            // Không còn phát sinh -> tồn 0
            $this->setBalance($warehouseId, $partId, 0, 0);
        } else {
            $qty = (float) $prev['balance_qty'];
            $val = (float) $prev['balance_value'];
            $avg = $qty > 0 ? round($val / $qty, 2) : 0.0;
            $this->setBalance($warehouseId, $partId, $qty, $avg);
        }
    }

    /**
     * Khoá mọi dòng tồn của các phụ tùng này tới hết transaction.
     *
     * Dùng khi cần "kiểm rồi mới ghi" mà không được để hai phiên chen nhau:
     * hai khách cùng đặt cái cuối cùng thì cả hai đều thấy còn hàng nếu không
     * khoá. Khoá xong phải ĐỌC LẠI tồn rồi mới quyết định.
     *
     * Chỉ có tác dụng khi đang trong transaction.
     */
    public function lockParts(array $partIds){
        $ids = array_values(array_unique(array_map('intval', $partIds)));
        if (empty($ids)) return;

        $holes = implode(',', array_fill(0, count($ids), '?'));
        $this->getRaw('SELECT `id` FROM `stocks` WHERE `part_id` IN (' . $holes . ') FOR UPDATE', $ids);
    }

    /** Tổng tồn của 1 phụ tùng trên mọi kho CỦA GARA (website: kho của Tân Phát — TASK_79) */
    public function totalByPart($partId){
        $r = $this->locKhoGara($this->table($this->_table), 'warehouse_id')
                  ->select('SUM(`quantity`) AS total')
                  ->where('part_id', '=', (int) $partId)->first();
        return (float) ($r['total'] ?? 0);
    }

    /**
     * Tồn KHẢ DỤNG bán = tổng tồn - tổng đang giữ (đơn web chưa xuất hoá đơn).
     * Dùng cho hiển thị tồn ở storefront để không bán quá phần đã giữ.
     */
    public function sellableByPart($partId){
        $total = $this->totalByPart($partId);
        $r = $this->table('stock_reservations')
                  ->select('SUM(`quantity`) AS total')
                  ->where('part_id', '=', (int) $partId)->first();
        $reserved = (float) ($r['total'] ?? 0);
        $avail = $total - $reserved;
        return $avail > 0 ? $avail : 0.0;
    }

    // ---------- Báo cáo ----------

    /** Tồn kho hiện tại kèm thông tin phụ tùng; lọc theo kho + từ khoá */
    public function getStockList($warehouseId = 0, $keyword = ''){
        $q = $this->table($this->_table)
            ->select('`stocks`.*, `parts`.`code` AS part_code, `parts`.`name` AS part_name, '
                   . '`parts`.`oem_code` AS oem_code, `part_units`.`name` AS unit_name, '
                   . '`warehouses`.`name` AS warehouse_name, `warehouses`.`code` AS warehouse_code')
            ->joinOn('parts', 'stocks.part_id', 'parts.id')
            ->joinOn('warehouses', 'stocks.warehouse_id', 'warehouses.id')
            ->leftJoinOn('part_units', 'parts.unit_id', 'part_units.id');
        $q = $this->locKhoGara($q, 'stocks.warehouse_id');

        if ($warehouseId > 0){
            $q = $q->where('stocks.warehouse_id', '=', (int) $warehouseId);
        }
        if ($keyword !== ''){
            $q = $q->where(function($sub) use ($keyword){
                $like = '%' . $keyword . '%';
                $sub->whereLike('parts.name', $like);
                $sub->whereOrLike('parts.code', $like);
                $sub->whereOrLike('parts.oem_code', $like);
            });
        }

        return $q->orderBy('parts.name', 'ASC')->get();
    }

    /** Thẻ kho 1 phụ tùng trong khoảng ngày (tăng dần để cộng dồn) */
    public function getCards($partId, $warehouseId = 0, $from = '', $to = ''){
        $q = $this->table('stock_cards')
            ->select('`stock_cards`.*, `warehouses`.`name` AS warehouse_name')
            ->joinOn('warehouses', 'stock_cards.warehouse_id', 'warehouses.id')
            ->where('stock_cards.part_id', '=', (int) $partId);
        $q = $this->locKhoGara($q, 'stock_cards.warehouse_id');

        if ($warehouseId > 0) $q = $q->where('stock_cards.warehouse_id', '=', (int) $warehouseId);
        if ($from !== '')     $q = $q->where('stock_cards.move_date', '>=', $from);
        if ($to !== '')       $q = $q->where('stock_cards.move_date', '<=', $to);

        return $q->orderBy('stock_cards.id', 'ASC')->get();
    }

    /**
     * KHO-3 — Hàng tồn lâu: mỗi dòng tồn (qty>0) kèm NGÀY PHÁT SINH GẦN NHẤT
     * và số ngày nằm kho tới $asOf. Lọc theo kho + ngưỡng tồn tối thiểu $minDays.
     * @return array các dòng, đã sắp số ngày giảm dần.
     */
    public function getAging($warehouseId = 0, $minDays = 0, $asOf = null){
        $asOf = $asOf ?: date('Y-m-d');

        $rows = $this->getStockList($warehouseId, '');
        $out = [];
        foreach ($rows ?: [] as $r){
            $qty = (float) $r['quantity'];
            if ($qty <= 0) continue;

            // Ngày phát sinh gần nhất của (kho, phụ tùng)
            $last = $this->table('stock_cards')
                ->select('`move_date`')
                ->where('warehouse_id', '=', (int) $r['warehouse_id'])
                ->where('part_id', '=', (int) $r['part_id'])
                ->orderBy('move_date', 'DESC')
                ->orderBy('id', 'DESC')->first();

            $lastDate = !empty($last) ? $last['move_date'] : null;
            $days = ($lastDate !== null) ? $this->daysBetween($lastDate, $asOf) : null;
            if ($days !== null && $days < 0) $days = 0;

            if ($minDays > 0 && ($days === null || $days < $minDays)) continue;

            $r['last_move_date'] = $lastDate;
            $r['days_idle']      = $days;
            $r['value']          = round($qty * (float) $r['avg_cost'], 2);
            $out[] = $r;
        }

        usort($out, function($a, $b){
            return ($b['days_idle'] ?? -1) <=> ($a['days_idle'] ?? -1);
        });
        return $out;
    }

    /**
     * KHO-3 — Biến động tồn theo ngày cho 1 phụ tùng (dựng biểu đồ).
     * Gộp nhập/xuất theo ngày + số dư cuối ngày (cộng dồn từ tồn đầu kỳ).
     * @return array ['opening'=>float, 'rows'=>[['date','in','out','balance'],...]]
     */
    public function getMovementByDay($partId, $warehouseId = 0, $from = '', $to = ''){
        $partId = (int) $partId;

        // Tồn đầu kỳ (trước 'from')
        $opening = 0.0;
        if ($from !== ''){
            if ($warehouseId > 0){
                $opening = $this->getBalanceBefore($partId, (int) $warehouseId, $from)['qty'];
            } else {
                $whs = $this->locKhoGara($this->table('stock_cards'), 'warehouse_id')->select('DISTINCT `warehouse_id`')
                            ->where('part_id', '=', $partId)->get();
                foreach ($whs ?: [] as $w){
                    $opening += $this->getBalanceBefore($partId, (int) $w['warehouse_id'], $from)['qty'];
                }
            }
        }

        $q = $this->locKhoGara($this->table('stock_cards'), 'warehouse_id')
                  ->select('`move_date`, `qty_in`, `qty_out`')
                  ->where('part_id', '=', $partId);
        if ($warehouseId > 0) $q = $q->where('warehouse_id', '=', (int) $warehouseId);
        if ($from !== '')     $q = $q->where('move_date', '>=', $from);
        if ($to !== '')       $q = $q->where('move_date', '<=', $to);
        $cards = $q->orderBy('move_date', 'ASC')->orderBy('id', 'ASC')->get();

        $byDay = [];
        foreach ($cards ?: [] as $c){
            $d = substr($c['move_date'], 0, 10);
            if (!isset($byDay[$d])) $byDay[$d] = ['in' => 0.0, 'out' => 0.0];
            $byDay[$d]['in']  += (float) $c['qty_in'];
            $byDay[$d]['out'] += (float) $c['qty_out'];
        }
        ksort($byDay);

        $rows = [];
        $bal  = $opening;
        foreach ($byDay as $d => $v){
            $bal += $v['in'] - $v['out'];
            $rows[] = ['date' => $d, 'in' => $v['in'], 'out' => $v['out'], 'balance' => round($bal, 3)];
        }
        return ['opening' => round($opening, 3), 'rows' => $rows];
    }

    /** Số ngày lịch giữa 2 mốc (chỉ tính phần ngày, tránh lệch do DST) */
    private function daysBetween($fromDate, $toDate){
        try {
            $d1 = new \DateTime(substr($fromDate, 0, 10));
            $d2 = new \DateTime(substr($toDate, 0, 10));
        } catch (\Exception $e){
            return null;
        }
        $days = (int) $d1->diff($d2)->days;
        return ($d2 < $d1) ? -$days : $days;
    }

    /**
     * Số dư (số lượng, giá trị) của phụ tùng NGAY TRƯỚC ngày $from — cho tồn đầu kỳ
     * của báo cáo thẻ kho. Lấy thẻ cuối cùng có move_date < $from.
     */
    public function getBalanceBefore($partId, $warehouseId, $from){
        if ($from === '') return ['qty' => 0.0, 'value' => 0.0];

        /* Kho = 0 nghĩa là "mọi kho" -> phải CỘNG số dư của từng kho.
         *
         * Bản cũ chỉ bỏ điều kiện warehouse_id rồi lấy thẻ mới nhất, mà
         * balance_qty là số dư luỹ kế RIÊNG của kho ghi thẻ đó — nên phụ tùng
         * nằm ở 2 kho sẽ trả về tồn của đúng một kho và coi đó là tổng.
         * Hiện Thekho tự chọn kho mặc định nên chưa lộ, nhưng bỏ mặc định đi
         * là sai ngay.
         */
        if ((int) $warehouseId <= 0){
            $whs = $this->locKhoGara($this->table('stock_cards'), 'warehouse_id')->select('DISTINCT `warehouse_id`')
                        ->where('part_id', '=', (int) $partId)->get();

            $qty = 0.0; $val = 0.0;
            foreach ($whs ?: [] as $w){
                $r = $this->getBalanceBefore($partId, (int) $w['warehouse_id'], $from);
                $qty += $r['qty'];
                $val += $r['value'];
            }
            return ['qty' => $qty, 'value' => $val];
        }

        if (!$this->khoThuocGara($warehouseId)) return ['qty' => 0.0, 'value' => 0.0];
        $row = $this->table('stock_cards')
            ->where('part_id', '=', (int) $partId)
            ->where('move_date', '<', $from)
            ->where('warehouse_id', '=', (int) $warehouseId)
            ->orderBy('id', 'DESC')->first();

        if (empty($row)) return ['qty' => 0.0, 'value' => 0.0];
        return ['qty' => (float) $row['balance_qty'], 'value' => (float) $row['balance_value']];
    }

    // ---------- Báo cáo nhập xuất tồn (mục 6 file khách, 30/11/2026) ----------

    /** Ô "Trạng thái tồn kho" của báo cáo nhập xuất tồn: khoá => nhãn */
    public static $trangThaiNxt = [
        'tat_ca'    => 'Tất cả hàng hoá',
        'con_ton'   => 'Còn tồn',
        'het_hang'  => 'Hết hàng',
        'phat_sinh' => 'Có phát sinh trong kỳ',
    ];

    /**
     * NHẬP XUẤT TỒN theo kỳ [$tu, $den] — mỗi mặt hàng một dòng:
     *   Đầu kỳ  = số dư trên thẻ kho NGAY TRƯỚC $tu (đúng luật getBalanceBefore:
     *             thẻ cuối cùng có move_date < $tu, cộng từng kho)
     *   Nhập / Xuất = phát sinh trên thẻ kho trong [$tu, $den]
     *   Cuối kỳ = Đầu kỳ + Nhập − Xuất
     * Cả số lượng (`*_sl`) lẫn giá trị (`*_gt`).
     *
     * ĐỌC `stock_cards`, KHÔNG đọc các bảng phiếu. Mọi chứng từ ghi sổ (phiếu
     * nhập / xuất, hoá đơn bán, chuyển kho, kiểm kê, đơn web, tồn kho đầu kỳ)
     * đều đi qua applyIn/applyOut ở trên; phiếu nháp chưa có thẻ, huỷ ghi sổ
     * thì reverseDoc() xoá thẻ. Nên "chỉ chứng từ đã ghi sổ" là tự nhiên đúng,
     * và không có nơi thứ hai tính ra một con số khác.
     *
     * GIÁ TRỊ = giá thẻ kho đã ghi lúc ghi sổ (`unit_cost`): dòng nhập là giá
     * nhập, dòng xuất là giá vốn BÌNH QUÂN GIA QUYỀN lúc xuất. Không tính lại
     * giá vốn kiểu nào khác. Đầu kỳ lấy `balance_value` của thẻ.
     *
     * CHUYỂN KHO (transfer_out / transfer_in, xem Transfers::DT_OUT/DT_IN):
     *   - Xem MỘT kho: chuyển đến là Nhập, chuyển đi là Xuất của kho đó.
     *   - Xem TẤT CẢ kho: hàng không vào, không ra khỏi công ty — chỉ phần
     *     CHÊNH giữa hai chân phiếu mới tính (cùng một phiếu, cùng giá vốn nên
     *     gần như luôn bằng 0). Không bù trừ thì chuyển 100 cái qua lại giữa
     *     hai kho là Nhập 100, Xuất 100 dù công ty chẳng mua bán gì.
     *
     * Mặt hàng có mặt khi đã từng có thẻ kho trong phạm vi kho tới $den. Mã chỉ
     * có phát sinh SAU $den thì chưa tồn tại trong kỳ, không hiện.
     *
     * CÁCH LY: chỉ kho CỦA CÔNG TY làm việc (khoCuaGara); hỏi một kho của công
     * ty khác qua ?warehouse_id= thì trả rỗng — không lặng lẽ đổi sang "tất cả".
     *
     * @return array các dòng, xếp theo tên hàng
     */
    public function nhapXuatTon($tu, $den, $warehouseId = 0, $keyword = '', $trangThai = 'tat_ca'){
        $tu  = substr(trim((string) $tu), 0, 10);
        $den = substr(trim((string) $den), 0, 10);
        if ($tu === '')  $tu  = '1000-01-01';
        if ($den === '') $den = '9999-12-31';
        if ($tu > $den){ $t = $tu; $tu = $den; $den = $t; }
        if (!isset(self::$trangThaiNxt[$trangThai])) $trangThai = 'tat_ca';

        // Kho trong phạm vi: null = mọi kho (dòng lệnh chưa ép công ty)
        $ds = $this->khoCuaGara();
        $warehouseId = (int) $warehouseId;
        if ($warehouseId > 0){
            if ($ds !== null && !in_array($warehouseId, $ds, true)) return [];
            $kho = [$warehouseId];
        } else {
            $kho = $ds;
        }
        if ($kho !== null && empty($kho)) return [];

        $dkKho = function($bi = '') use ($kho){
            if ($kho === null) return ['1 = 1', []];
            $cot = ($bi !== '' ? '`' . $bi . '`.' : '') . '`warehouse_id`';
            return [$cot . ' IN (' . implode(',', array_fill(0, count($kho), '?')) . ')', array_values($kho)];
        };

        /* 1. Mặt hàng: đã từng có thẻ kho trong phạm vi tới $den (+ ô tìm) */
        list($dk, $bd) = $dkKho('c');
        $sql = 'SELECT `p`.`id`, `p`.`code`, `p`.`name`, `p`.`oem_code`, `u`.`name` AS `unit_name`
                  FROM `parts` `p`
                  LEFT JOIN `part_units` `u` ON `u`.`id` = `p`.`unit_id`
                 WHERE `p`.`id` IN (SELECT DISTINCT `c`.`part_id` FROM `stock_cards` `c`
                                     WHERE `c`.`move_date` <= ? AND ' . $dk . ')';
        $bdHang = array_merge([$den], $bd);
        $keyword = trim((string) $keyword);
        if ($keyword !== ''){
            $sql .= ' AND (`p`.`name` LIKE ? OR `p`.`code` LIKE ? OR `p`.`oem_code` LIKE ?)';
            $like = '%' . $keyword . '%';
            array_push($bdHang, $like, $like, $like);
        }
        $hang = $this->getRaw($sql . ' ORDER BY `p`.`name` ASC, `p`.`id` ASC', $bdHang);
        if (empty($hang)) return [];

        /* 2. Đầu kỳ: thẻ cuối cùng TRƯỚC $tu của từng (kho, hàng), cộng theo hàng */
        list($dk, $bd) = $dkKho();
        $dau = [];
        foreach ((array) $this->getRaw(
            'SELECT `c`.`part_id`, SUM(`c`.`balance_qty`) AS `sl`, SUM(`c`.`balance_value`) AS `gt`
               FROM `stock_cards` `c`
               JOIN (SELECT MAX(`id`) AS `id` FROM `stock_cards`
                      WHERE `move_date` < ? AND ' . $dk . '
                      GROUP BY `warehouse_id`, `part_id`) `m` ON `m`.`id` = `c`.`id`
              GROUP BY `c`.`part_id`', array_merge([$tu], $bd)) as $r){
            $dau[(int) $r['part_id']] = $r;
        }

        /* 3. Phát sinh trong kỳ; chuyển kho tách riêng để bù trừ khi xem mọi kho */
        $ck = "`doc_type` IN ('transfer_out', 'transfer_in')";
        $ps = [];
        foreach ((array) $this->getRaw(
            "SELECT `part_id`,
                    SUM(CASE WHEN $ck THEN 0 ELSE `qty_in` END)                AS `nhap_sl`,
                    SUM(CASE WHEN $ck THEN 0 ELSE `qty_in` * `unit_cost` END)  AS `nhap_gt`,
                    SUM(CASE WHEN $ck THEN 0 ELSE `qty_out` END)               AS `xuat_sl`,
                    SUM(CASE WHEN $ck THEN 0 ELSE `qty_out` * `unit_cost` END) AS `xuat_gt`,
                    SUM(CASE WHEN $ck THEN `qty_in` ELSE 0 END)                AS `ck_vao_sl`,
                    SUM(CASE WHEN $ck THEN `qty_in` * `unit_cost` ELSE 0 END)  AS `ck_vao_gt`,
                    SUM(CASE WHEN $ck THEN `qty_out` ELSE 0 END)               AS `ck_ra_sl`,
                    SUM(CASE WHEN $ck THEN `qty_out` * `unit_cost` ELSE 0 END) AS `ck_ra_gt`
               FROM `stock_cards`
              WHERE `move_date` >= ? AND `move_date` <= ? AND $dk
              GROUP BY `part_id`", array_merge([$tu, $den], $bd)) as $r){
            $ps[(int) $r['part_id']] = $r;
        }

        $motKho = $warehouseId > 0;
        $so = function($x, $le){ $x = round((float) $x, $le); return abs($x) < 1e-9 ? 0.0 : $x; };

        $out = [];
        foreach ($hang as $h){
            $id = (int) $h['id'];
            $d  = isset($dau[$id]) ? $dau[$id] : ['sl' => 0, 'gt' => 0];
            $p  = isset($ps[$id]) ? $ps[$id] : null;

            $nhapSl = 0.0; $nhapGt = 0.0; $xuatSl = 0.0; $xuatGt = 0.0;
            if ($p !== null){
                $nhapSl = (float) $p['nhap_sl']; $nhapGt = (float) $p['nhap_gt'];
                $xuatSl = (float) $p['xuat_sl']; $xuatGt = (float) $p['xuat_gt'];
                if ($motKho){
                    $nhapSl += (float) $p['ck_vao_sl']; $nhapGt += (float) $p['ck_vao_gt'];
                    $xuatSl += (float) $p['ck_ra_sl'];  $xuatGt += (float) $p['ck_ra_gt'];
                } else {
                    $chenhSl = (float) $p['ck_vao_sl'] - (float) $p['ck_ra_sl'];
                    $chenhGt = (float) $p['ck_vao_gt'] - (float) $p['ck_ra_gt'];
                    if ($chenhSl > 0) $nhapSl += $chenhSl; else $xuatSl -= $chenhSl;
                    if ($chenhGt > 0) $nhapGt += $chenhGt; else $xuatGt -= $chenhGt;
                }
            }

            $dong = [
                'part_id'   => $id,
                'code'      => $h['code'],
                'name'      => $h['name'],
                'oem_code'  => $h['oem_code'],
                'unit_name' => $h['unit_name'],
                'dau_sl'    => $so($d['sl'], 3),
                'dau_gt'    => $so($d['gt'], 2),
                'nhap_sl'   => $so($nhapSl, 3),
                'nhap_gt'   => $so($nhapGt, 2),
                'xuat_sl'   => $so($xuatSl, 3),
                'xuat_gt'   => $so($xuatGt, 2),
            ];
            $dong['cuoi_sl'] = $so($dong['dau_sl'] + $dong['nhap_sl'] - $dong['xuat_sl'], 3);
            $dong['cuoi_gt'] = $so($dong['dau_gt'] + $dong['nhap_gt'] - $dong['xuat_gt'], 2);

            if ($trangThai === 'con_ton'   && !($dong['cuoi_sl'] > 0)) continue;
            if ($trangThai === 'het_hang'  && $dong['cuoi_sl'] > 0)    continue;
            if ($trangThai === 'phat_sinh' && $dong['nhap_sl'] == 0 && $dong['xuat_sl'] == 0
                                           && $dong['nhap_gt'] == 0 && $dong['xuat_gt'] == 0) continue;
            $out[] = $dong;
        }
        return $out;
    }

    /**
     * Cộng các dòng nhapXuatTon() cho ba thẻ đầu màn + dòng tổng: số mã còn tồn
     * (cuối kỳ > 0) và tổng từng cột. Cộng trên CẢ BỘ LỌC, không phải trang
     * đang xem — cộng mỗi trang đầu thì con số sai mà nhìn không ra.
     */
    public function tongNhapXuatTon(array $rows){
        $cot = ['dau_sl', 'dau_gt', 'nhap_sl', 'nhap_gt', 'xuat_sl', 'xuat_gt', 'cuoi_sl', 'cuoi_gt'];
        $t   = ['con_ton' => 0];
        foreach ($cot as $c) $t[$c] = 0.0;
        foreach ($rows as $r){
            foreach ($cot as $c) $t[$c] += (float) $r[$c];
            if ((float) $r['cuoi_sl'] > 0) $t['con_ton']++;
        }
        foreach ($cot as $c) $t[$c] = round($t[$c], substr($c, -2) === 'sl' ? 3 : 2);
        return $t;
    }
}
