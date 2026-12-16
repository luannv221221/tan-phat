<?php

use App\core\Model;

/**
 * KHO — Phiếu xuất kho (đầu chứng từ).
 *
 * Loại: xuat_ban (giá vốn) / xuat_khac / xuat_tra (xuất trả NCC) / xuat_bao_hanh /
 * xuat_noi_bo (dùng trong xưởng).
 * Giá vốn xuất tính tại thời điểm GHI SỔ theo bình quân gia quyền hiện tại.
 */
class GoodsIssuesModel extends Model {

    protected $_table   = 'goods_issues';
    protected $_fields  = '*';
    protected $_primary = 'id';
    protected $_theoGara = true;   // RIÊNG từng gara; số phiếu đánh riêng trong mỗi gara

    public static $types = [
        'xuat_ban'  => 'Xuất bán (giá vốn)',
        'xuat_khac' => 'Xuất khác',
        'xuat_tra'  => 'Xuất trả NCC',
        /* Khách yêu cầu 25/11/2026: hàng đem bảo hành cho khách và hàng lấy
           dùng trong xưởng trước phải ghi "Xuất khác", cuối tháng không tách
           ra được. Không có logic nào rẽ nhánh theo loại — chỉ là nhãn để lọc. */
        'xuat_bao_hanh' => 'Xuất bảo hành',
        'xuat_noi_bo'   => 'Xuất dùng nội bộ',
    ];

    public function getLists($type = '', $from = '', $to = '', $partnerId = 0){
        $q = $this->bangGara()
            ->select('`goods_issues`.*, `warehouses`.`name` AS warehouse_name, '
                   . '`partners`.`name` AS partner_full')
            ->joinOn('warehouses', 'goods_issues.warehouse_id', 'warehouses.id')
            ->leftJoinOn('partners', 'goods_issues.partner_id', 'partners.id');

        if ($type !== '') $q = $q->where('goods_issues.issue_type', '=', $type);
        if ($from !== '') $q = $q->where('goods_issues.issue_date', '>=', $from);
        if ($to !== '')   $q = $q->where('goods_issues.issue_date', '<=', $to);

        /* Lọc theo ĐỐI TƯỢNG (khách hàng / nhà cung cấp) — anh nhắn 16/12/2026:
           "tìm theo đối tượng (khách, nhà cc..) là dùng nhiều nhất". */
        if ((int) $partnerId > 0) $q = $q->where('goods_issues.partner_id', '=', (int) $partnerId);

        return $q->orderBy('goods_issues.issue_date', 'DESC')
                 ->orderBy('goods_issues.id', 'DESC')->get();
    }

    public function getDetail($id){ return $this->getFirst($id); }

    public function findByNo($no){
        return $this->bangGara()->where('issue_no', '=', $no)->first();
    }

    /** Sinh số phiếu kế tiếp PXK-000001 */
    public function nextNo(){
        $row = $this->bangGara()
                    ->select('`issue_no`')
                    ->orderBy('id', 'DESC')->first();
        $n = 0;
        if (!empty($row) && preg_match('/(\d+)$/', $row['issue_no'], $m)){
            $n = (int) $m[1];
        }
        return 'PXK-' . str_pad($n + 1, 6, '0', STR_PAD_LEFT);
    }

    public function add($data){
        $data['create_at'] = date('Y-m-d H:i:s');
        $this->addNew($data);
        return $this->lastId();
    }

    public function edit($data, $id){
        $data['update_at'] = date('Y-m-d H:i:s');
        return $this->updateById($data, $id);
    }

    public function remove($id){
        return $this->deleteById($id); // items CASCADE
    }

    // ===================== XUẤT KHO THEO ĐƠN BÁN =====================
    /*
     * Khách 30/11/2026 (file Tracking, sheet tracking2, mục 3): "Từ đơn bán sau
     * khi chốt tạo được nhiều phiếu xuất kho, hết trên đơn thì thôi".
     * Một đơn bán (`quotations`) -> nhiều phiếu xuất, nối bằng `quotation_id`
     * (migration 000127).
     *
     * HAI CÁCH ĐẾM "ĐÃ XUẤT", dùng ở hai lúc khác nhau:
     *   - Lúc LẬP / SỬA phiếu: đếm cả phiếu NHÁP — nháp đang "giữ chỗ", không
     *     thì hai người cùng lập hai phiếu nháp, mỗi phiếu lấy hết phần còn lại.
     *   - Lúc GHI SỔ và lúc hoá đơn trừ kho: chỉ đếm phiếu ĐÃ GHI SỔ — đó mới là
     *     hàng thật sự đã ra khỏi kho. Một phiếu nháp bỏ quên không được chặn
     *     phiếu khác ghi sổ.
     */

    /**
     * Phiếu xuất của một đơn bán, cũ trước mới sau (đã lọc theo công ty).
     * Kèm `sl` = tổng số lượng trên phiếu — cột "SL" của "Lịch sử xuất kho" ở
     * màn đơn bán (mẫu EMB anh gửi 10/12/2026).
     */
    public function theoDonBan($quotationId){
        list($dk, $b) = $this->dkGara('gi');
        return $this->getRaw(
            'SELECT `gi`.`id`, `gi`.`issue_no`, `gi`.`issue_date`, `gi`.`issue_type`, `gi`.`status`, `gi`.`total_amount`,
                    COALESCE((SELECT SUM(`it`.`quantity`) FROM `goods_issue_items` `it` WHERE `it`.`issue_id` = `gi`.`id`), 0) AS `sl`
               FROM `goods_issues` `gi`
              WHERE `gi`.`quotation_id` = ? AND ' . $dk . '
              ORDER BY `gi`.`id` ASC',
            array_merge([(int) $quotationId], $b));
    }

    /**
     * Số lượng + giá vốn đã xuất theo đơn: [part_id => ['sl' => , 'gv' => ]].
     *
     * @param bool $chiGhiSo true = chỉ phiếu đã ghi sổ (giá vốn `gv` chỉ có
     *                       nghĩa ở phiếu đã ghi sổ); false = cả phiếu nháp
     * @param int  $truPhieu bỏ phiếu này ra (phiếu đang sửa / đang ghi sổ)
     */
    public function daXuatTheoDon($quotationId, $chiGhiSo = false, $truPhieu = 0){
        list($dk, $b) = $this->dkGara('gi');
        $sql = 'SELECT `it`.`part_id`, SUM(`it`.`quantity`) AS `sl`, SUM(`it`.`amount`) AS `gv`
                  FROM `goods_issue_items` `it`
                  JOIN `goods_issues` `gi` ON `gi`.`id` = `it`.`issue_id`
                 WHERE `gi`.`quotation_id` = ? AND ' . $dk;
        $p = array_merge([(int) $quotationId], $b);
        if ($chiGhiSo) $sql .= ' AND `gi`.`status` = 1';
        if ((int) $truPhieu > 0){ $sql .= ' AND `gi`.`id` <> ?'; $p[] = (int) $truPhieu; }
        $sql .= ' GROUP BY `it`.`part_id`';

        $ra = [];
        foreach ((array) $this->getRaw($sql, $p) as $r){
            $ra[(int) $r['part_id']] = ['sl' => (float) $r['sl'], 'gv' => (float) $r['gv']];
        }
        return $ra;
    }

    /**
     * Từng mặt hàng CÓ KHO trên đơn: đặt bao nhiêu, đã xuất (ghi sổ / nháp),
     * còn lại bao nhiêu. Dịch vụ không đi qua kho nên không có ở đây.
     *
     * @param array $dongDon dòng của đơn (QuotationItemsModel::getByQuotation)
     * @param int   $truPhieu bỏ phiếu này ra khi tính (phiếu đang sửa)
     * @return array [part_id => ['ma','ten','dvt','dat','ghi_so','nhap','con']]
     */
    public function conLaiTheoDon($quotationId, array $dongDon, $truPhieu = 0){
        $ghiSo = $this->daXuatTheoDon($quotationId, true, $truPhieu);
        $tatCa = $this->daXuatTheoDon($quotationId, false, $truPhieu);

        $ra = [];
        foreach ($dongDon as $d){
            $pid = (int) $d['part_id'];
            if (!PartsModel::coKho(isset($d['item_type']) ? $d['item_type'] : PartsModel::LOAI_PHU_TUNG)) continue;
            if (!isset($ra[$pid])){
                $ra[$pid] = ['ma' => isset($d['part_code']) ? $d['part_code'] : '', 'ten' => isset($d['part_name']) ? $d['part_name'] : '',
                             'dvt' => isset($d['unit_name']) ? $d['unit_name'] : '', 'dat' => 0.0];
            }
            $ra[$pid]['dat'] += (float) $d['quantity'];      // cùng hàng hai dòng thì cộng lại
        }
        foreach ($ra as $pid => &$r){
            $r['ghi_so'] = isset($ghiSo[$pid]) ? $ghiSo[$pid]['sl'] : 0.0;
            $r['nhap']   = (isset($tatCa[$pid]) ? $tatCa[$pid]['sl'] : 0.0) - $r['ghi_so'];
            $r['con']    = max(0.0, round($r['dat'] - $r['ghi_so'] - $r['nhap'], 3));
        }
        unset($r);
        return $ra;
    }

    /**
     * Kiểm dòng hàng của một phiếu xuất theo đơn. Trả về câu lỗi, '' = hợp lệ.
     *
     * @param bool $chiGhiSo true lúc GHI SỔ (chỉ so với phiếu đã ghi sổ khác),
     *                       false lúc LẬP / SỬA (nháp khác cũng đang giữ chỗ)
     */
    public function kiemTheoDon($quotationId, $soDon, array $dongDon, array $lines, $truPhieu = 0, $chiGhiSo = false){
        $ghiSo = $this->daXuatTheoDon($quotationId, true, $truPhieu);
        $daXuat = $chiGhiSo ? $ghiSo : $this->daXuatTheoDon($quotationId, false, $truPhieu);
        $dat = [];
        $ten = [];
        foreach ($this->conLaiTheoDon($quotationId, $dongDon, $truPhieu) as $pid => $r){
            $dat[$pid] = $r['dat'];
            $ten[$pid] = trim($r['ma'] . ' - ' . $r['ten'], ' -');
        }

        $can = [];
        foreach ($lines as $ln){
            $pid = (int) $ln['part_id'];
            $can[$pid] = (isset($can[$pid]) ? $can[$pid] : 0) + (float) $ln['quantity'];
        }

        $khongCo = []; $vuot = [];
        foreach ($can as $pid => $sl){
            if (!isset($dat[$pid])){ $khongCo[] = '#' . $pid; continue; }
            $con = max(0.0, round($dat[$pid] - (isset($daXuat[$pid]) ? $daXuat[$pid]['sl'] : 0.0), 3));
            if ($sl > $con + 1e-9){
                $vuot[] = $ten[$pid] . ' (còn ' . self::slGon($con) . ', ghi ' . self::slGon($sl) . ')';
            }
        }
        if (!empty($khongCo)){
            return 'Phiếu xuất theo đơn bán ' . $soDon . ' chỉ được có hàng hoá trên đơn đó — bỏ dòng hàng không có trên đơn.';
        }
        if (!empty($vuot)){
            return 'Vượt phần còn lại của đơn bán ' . $soDon . ': ' . implode('; ', $vuot) . '.';
        }
        return '';
    }

    /** 2.000 -> "2", 1.5 -> "1.5" — số lượng trong câu thông báo */
    public static function slGon($n){
        return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.');
    }
}
