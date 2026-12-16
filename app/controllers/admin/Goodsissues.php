<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * KHO — Phiếu xuất kho (giá vốn bình quân gia quyền + KT-6).
 *
 * Giá vốn tính tại thời điểm GHI SỔ (bình quân hiện tại). Ghi sổ -> trừ tồn +
 * sinh phiếu kế toán: Nợ [đối ứng, mặc định 632 Giá vốn] / Có 156 Hàng hóa.
 * Phiếu xuất bán ở Kho chỉ ghi GIÁ VỐN; doanh thu do phân hệ Bán hàng sinh sau.
 */
class Goodsissues extends Controller {

    const INVENTORY_CODE  = '156';
    const DEFAULT_COUNTER = '632'; // giá vốn hàng bán
    const DOC_TYPE = 'issue';

    private $__data = [];
    private $__model, $__itemModel, $__stock, $__warehouse, $__partner, $__part;
    private $__request, $__response;

    private $routeBase = 'goods-issues';
    private $labelOne  = 'phiếu xuất';
    private $labelMany = 'Phiếu xuất kho';
    private $viewDir   = 'admin/goods-issues';

    function __construct(){
        $this->__model        = $this->model('GoodsIssuesModel');
        $this->__itemModel    = $this->model('GoodsIssueItemsModel');
        $this->__stock        = $this->model('StocksModel');
        $this->__warehouse    = $this->model('WarehousesModel');
        $this->__partner      = $this->model('PartnersModel');
        $this->__part         = $this->model('PartsModel');
        $this->__request      = new Request();
        $this->__response     = new Response();
    }

    private function baseData(){
        $this->__data['content']['routeBase'] = $this->routeBase;
        $this->__data['content']['labelOne']  = $this->labelOne;
        $this->__data['content']['types']     = GoodsIssuesModel::$types;
    }

    private function formData(){
        $this->__data['content']['warehouses'] = $this->__warehouse->getActive();
        $this->__data['content']['partners']   = $this->__partner->getActive();
        $this->__data['content']['dsNhanVien'] = nhan_vien_cong_ty();
        $this->__data['content']['parts']      = $this->__part->choGara(true);
        /* Tồn mọi kho, để màn lập phiếu hiện ngay cạnh ô số lượng (16/12/2026) */
        $this->__data['content']['tonKho']     = $this->__stock->mapTonTheoKho();
    }

    public function index(){
        $this->__data['sub_content'] = $this->viewDir . '/lists';
        $this->__data['page_title']  = $this->labelMany;

        $this->baseData();
        $f    = $this->__request->getFields();
        $type = isset($f['type']) && isset(GoodsIssuesModel::$types[$f['type']]) ? $f['type'] : '';
        $from = isset($f['from']) ? trim($f['from']) : '';
        $to   = isset($f['to'])   ? trim($f['to'])   : '';
        /* Lọc theo ĐỐI TƯỢNG — anh nhắn 16/12/2026: "tìm theo đối tượng
           (khách, nhà cc..) là dùng nhiều nhất". */
        $partner = isset($f['partner']) ? (int) $f['partner'] : 0;


        $this->__data['content']['page_name']  = $this->labelMany;
        $this->__data['content']['dataList']   = $this->__model->getLists($type, $from, $to, $partner);
        $this->__data['content']['filterType'] = $type;
        $this->__data['content']['filterFrom'] = $from;
        $this->__data['content']['filterTo']   = $to;
        $this->__data['content']['filterPartner'] = $partner;
        /* Phiếu xuất có thể xuất cho khách lẫn trả nhà cung cấp -> lấy cả hai phía. */
        $this->__data['content']['partnerDs']     = $this->__partner->getActive();
        $this->__data['content']['msg']        = Session::flash('msg');
        $this->__data['content']['msgError']   = Session::flash('msgError');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function add(){
        $this->__data['sub_content'] = $this->viewDir . '/add';
        $this->__data['page_title']  = 'Lập ' . $this->labelOne;

        $this->baseData();
        $this->formData();
        $this->__data['content']['page_name'] = 'Lập ' . $this->labelOne;
        $this->__data['content']['today']     = date('Y-m-d');
        $this->__data['content']['items']     = [];
        $this->__data['content']['msg']       = Session::flash('msg');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = Session::flash('old');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postAdd(){
        $errors = $this->validateInput();
        if (!empty($errors)){ $this->flash($errors, 'add'); return; }

        $f     = $this->__request->getFields();
        $lines = $this->buildLines();
        $dt    = doc_doi_tuong_phieu_kho($f, $this->__partner);

        $loiTon = $this->loiThieuTon((int) $f['warehouse_id'], $lines);
        if ($loiTon !== ''){ $this->flash(['lines' => $loiTon], 'add'); return; }

        $id = $this->__model->add([
            'issue_no'           => $this->__model->nextNo(),
            'issue_type'         => $f['type'],
            'warehouse_id'       => (int) $f['warehouse_id'],
            /* Đối tượng chọn giống phiếu thu / chi (khách 30/11/2026) */
            'partner_id'         => $dt['partner_id'],
            'partner_name'       => $dt['partner_name'],
            'dt_loai'            => $dt['dt_loai'],
            'user_id'            => $dt['user_id'],
            'issue_date'         => $f['issue_date'],
            'reason'             => !empty($f['reason']) ? trim($f['reason']) : null,
            'total_amount'       => 0,
            'status'             => 0,
        ]);

        $this->__itemModel->syncForIssue($id, $lines);

        Session::flash('msg', 'Đã lập ' . $this->labelOne . ' (nháp). Kiểm tra rồi bấm "Ghi sổ".');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /**
     * Gom [part_id => số lượng] từ các dòng đã dựng.
     * Dòng trùng mặt hàng phải CỘNG lại — hai dòng 3 cái của cùng một mã là
     * xuất 6 cái, kiểm riêng từng dòng sẽ lọt.
     */
    private function gomSoLuong(array $lines){
        $need = [];
        foreach ($lines as $l){
            $pid = (int) ($l['part_id'] ?? 0);
            if ($pid > 0) $need[$pid] = ($need[$pid] ?? 0) + (float) ($l['quantity'] ?? 0);
        }
        return $need;
    }

    /**
     * Chặn ngay khi LƯU nếu tồn không đủ (anh nhắn 16/12/2026).
     *
     * Trước đây chỉ chặn lúc ghi sổ: nhân viên gõ 100 trong khi kho còn 5 vẫn
     * lưu được, in được, gửi khách được — tới lúc ghi sổ mới vỡ, phải sửa lại
     * cả phiếu. Vẫn GIỮ kiểm ở post() vì tồn có thể tụt giữa hai lần bấm.
     *
     * @return string '' nếu đủ, ngược lại là câu báo cho người dùng
     */
    private function loiThieuTon($warehouseId, array $lines){
        $thieu = $this->__stock->thieuTon((int) $warehouseId, $this->gomSoLuong($lines));
        return empty($thieu) ? '' : ('Tồn không đủ để xuất: ' . implode('; ', $thieu));
    }

    public function edit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $this->__data['sub_content'] = $this->viewDir . '/edit';
        $this->__data['page_title']  = 'Phiếu ' . $item['issue_no'];

        $this->baseData();
        $this->formData();
        $items = $this->__itemModel->getByIssue($id);
        // Tồn hiện tại từng hàng hoá (để cảnh báo khi lập)
        $stockMap = [];
        foreach ($items as $it){
            $stockMap[(int) $it['part_id']] = $this->__stock->available((int) $item['warehouse_id'], (int) $it['part_id']);
        }

        $this->__data['content']['page_name'] = 'Phiếu ' . $item['issue_no'];
        $this->__data['content']['item']      = $item;
        $this->__data['content']['items']     = $items;
        // Hàng đang nằm trên phiếu luôn có trong ô chọn (công ty tắt dùng chung vẫn sửa được phiếu cũ)
        $this->__data['content']['parts'] = $this->__part->kemHangCuaPhieu(
            $this->__data['content']['parts'], array_column($items, 'part_id'));
        $this->__data['content']['stockMap']  = $stockMap;
        $this->__data['content']['voucher']   = null;
        /* Phiếu lập từ đơn bán: nói ra đơn nào + phần còn lại của đơn (không
           tính chính phiếu này) để người sửa biết được ghi tối đa bao nhiêu. */
        $don = $this->donCua($item);
        $this->__data['content']['donBan']    = $don;
        $this->__data['content']['conLaiDon'] = !empty($don)
            ? $this->__model->conLaiTheoDon((int) $don['id'], $this->dongDon((int) $don['id']), (int) $id) : [];
        $this->__data['content']['msg']       = Session::flash('msg');
        /* Lỗi của post / unpost / xoá quay về đây phải HIỆN ở đây — thiếu dòng này thì
           câu lỗi nằm chờ trong phiên và bật ra ở trang mở kế tiếp (LoiHienTrenPhieuKhoTest). */
        $this->__data['content']['msgError']  = Session::flash('msgError');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = Session::flash('old');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postEdit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if ((int) $item['status'] === 1){
            Session::flash('msgError', 'Phiếu đã ghi sổ — huỷ ghi sổ trước khi sửa.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $errors = $this->validateInput();
        if (!empty($errors)){ $this->flash($errors, 'edit/' . $id); return; }

        $f     = $this->__request->getFields();
        $lines = $this->buildLines();
        $dt    = doc_doi_tuong_phieu_kho($f, $this->__partner);

        /* Phiếu theo đơn bán: chỉ hàng trên đơn, không vượt phần còn lại
           (tính cả phiếu nháp khác của đơn — nháp đang giữ chỗ). */
        $don = $this->donCua($item);
        if (!empty($don)){
            $loi = $this->__model->kiemTheoDon((int) $don['id'], $don['quote_no'], $this->dongDon((int) $don['id']), $lines, (int) $id);
            if ($loi !== ''){ $this->flash(['lines' => $loi], 'edit/' . $id); return; }
        }

        $loiTon = $this->loiThieuTon((int) $f['warehouse_id'], $lines);
        if ($loiTon !== ''){ $this->flash(['lines' => $loiTon], 'edit/' . $id); return; }

        $this->__model->edit([
            'issue_type'         => $f['type'],
            'warehouse_id'       => (int) $f['warehouse_id'],
            /* Đối tượng chọn giống phiếu thu / chi (khách 30/11/2026) */
            'partner_id'         => $dt['partner_id'],
            'partner_name'       => $dt['partner_name'],
            'dt_loai'            => $dt['dt_loai'],
            'user_id'            => $dt['user_id'],
            'issue_date'         => $f['issue_date'],
            'reason'             => !empty($f['reason']) ? trim($f['reason']) : null,
        ], $id);

        $this->__itemModel->syncForIssue($id, $lines);

        Session::flash('msg', 'Cập nhật ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** GHI SỔ: tính giá vốn bình quân, trừ tồn + sinh bút toán KT-6 */
    public function post($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/' . $this->routeBase . '/edit/' . $id)){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }
        if ((int) $item['status'] === 1){
            Session::flash('msgError', 'Phiếu đã ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $items = $this->__itemModel->getByIssue($id);
        if (empty($items)){
            Session::flash('msgError', 'Phiếu chưa có dòng hàng, không thể ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        /* Phiếu theo đơn bán: hoá đơn của đơn đã ghi sổ thì thôi (hoá đơn đã
           trừ kho phần chưa xuất — ghi sổ phiếu này là trừ hai lần); và không
           vượt phần còn lại so với các phiếu ĐÃ GHI SỔ khác của đơn. */
        $don = $this->donCua($item);
        if (!empty($don)){
            $loi = $this->chanViHoaDon($don);
            if ($loi === ''){
                $loi = $this->__model->kiemTheoDon((int) $don['id'], $don['quote_no'], $this->dongDon((int) $don['id']),
                                                   array_map(function($it){ return ['part_id' => $it['part_id'], 'quantity' => $it['quantity']]; }, $items),
                                                   (int) $id, true);
            }
            if ($loi !== ''){
                Session::flash('msgError', 'Không ghi sổ được: ' . $loi);
                $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
            }
        }

        $wh = (int) $item['warehouse_id'];

        /* Vẫn kiểm lại lúc ghi sổ: lưu xong tồn có thể đã tụt vì phiếu khác. */
        $loiTon = $this->loiThieuTon($wh, $items);
        if ($loiTon !== ''){
            Session::flash('msgError', $loiTon);
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $date = $item['issue_date'];
        $no   = $item['issue_no'];

        // Chặn ghi sổ lùi ngày — báo trước cho tử tế, engine cũng chặn lần nữa.
        $lui = $this->__stock->kiemLuiNgay($wh, array_column($items, 'part_id'), $date, $this->__part);
        if (!empty($lui)){
            Session::flash('msgError', 'Phiếu đề ngày cũ hơn phát sinh đã có, sẽ làm sai tồn đầu kỳ của báo cáo: ' . implode('; ', $lui));
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $this->__model->transaction(function($db) use ($id, $item, $items, $wh, $date, $no){
            $total = 0.0;
            foreach ($items as $it){
                $avg = $this->__stock->applyOut($wh, (int) $it['part_id'], (float) $it['quantity'],
                    self::DOC_TYPE, $id, $no, $date, $it['note']);
                $amount = round((float) $it['quantity'] * $avg, 2);
                $this->__itemModel->setCost((int) $it['id'], $avg, $amount);
                $total += $amount;
            }

            $this->__model->edit(['status' => 1, 'total_amount' => $total], $id);
        });

        Session::flash('msg', 'Đã ghi sổ ' . $no . ' — trừ tồn kho & ghi giá vốn.');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** HUỶ GHI SỔ: hoàn tồn + xoá bút toán (chỉ khi là phát sinh cuối cùng) */
    public function unpost($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/' . $this->routeBase . '/edit/' . $id)){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }
        if ((int) $item['status'] !== 1){
            Session::flash('msgError', 'Phiếu chưa ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        /* Hoá đơn của đơn đã ghi sổ đã TÍNH phần hàng phiếu này xuất (không trừ
           kho lại phần đó). Huỷ phiếu bây giờ là hàng về kho mà hoá đơn vẫn
           coi như đã giao — phải huỷ ghi sổ hoá đơn trước. */
        $don = $this->donCua($item);
        if (!empty($don)){
            $loi = $this->chanViHoaDon($don);
            if ($loi !== ''){
                Session::flash('msgError', 'Không huỷ ghi sổ được: ' . $loi);
                $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
            }
        }

        $items = $this->__itemModel->getByIssue($id);
        $wh = (int) $item['warehouse_id'];

        $blocked = [];
        foreach ($items as $it){
            if (!$this->__stock->isLastMovement($wh, (int) $it['part_id'], self::DOC_TYPE, $id)){
                $blocked[] = $it['part_code'] . ' - ' . $it['part_name'];
            }
        }
        if (!empty($blocked)){
            Session::flash('msgError', 'Không huỷ được: đã có nhập/xuất sau phiếu này ở — ' . implode('; ', $blocked)
                . '. Huỷ các phiếu sau trước.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $this->__model->transaction(function($db) use ($id, $items, $wh){
            foreach ($items as $it){
                $this->__stock->reverseDoc($wh, (int) $it['part_id'], self::DOC_TYPE, $id);
                $this->__itemModel->setCost((int) $it['id'], 0, 0);
            }
            $this->__model->edit(['status' => 0, 'total_amount' => 0], $id);
        });

        Session::flash('msg', 'Đã huỷ ghi sổ ' . $item['issue_no'] . ' — hoàn tồn kho.');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    public function delete($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if ((int) $item['status'] === 1){
            Session::flash('msgError', 'Phiếu đã ghi sổ — huỷ ghi sổ trước khi xoá.');
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        $this->__model->remove($id);
        Session::flash('msg', 'Xoá ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== Helper =====

    /** Đơn bán của phiếu (null nếu phiếu lập tay) — đọc qua model đã lọc theo công ty */
    private function donCua($item){
        if (empty($item['quotation_id'])) return null;
        $don = $this->model('QuotationsModel')->getDetail((int) $item['quotation_id']);
        return !empty($don) ? $don : null;
    }

    private function dongDon($quotationId){
        return (array) $this->model('QuotationItemsModel')->getByQuotation((int) $quotationId);
    }

    /** '' nếu hoá đơn của đơn chưa ghi sổ (hoặc chưa có); không thì câu lý do */
    private function chanViHoaDon($don){
        $hd = $this->model('SalesInvoicesModel')->theoBaoGia((int) $don['id']);
        if (empty($hd) || (int) $hd['status'] !== 1) return '';
        return 'hoá đơn ' . $hd['invoice_no'] . ' của đơn bán ' . $don['quote_no']
             . ' đã ghi sổ và đã tính phần hàng xuất theo đơn — huỷ ghi sổ hoá đơn đó trước.';
    }

    private function partnerId(){
        $f = $this->__request->getFields();
        $id = !empty($f['partner_id']) ? (int) $f['partner_id'] : 0;
        if ($id <= 0) return null;
        return !empty($this->__partner->getDetail($id)) ? $id : null;
    }

    private function validateInput(){
        $f = $this->__request->getFields();
        $errors = [];

        // Đối tượng: "Khác" phải có tên; "Nhân viên" phải là người của công ty
        $dt = doc_doi_tuong_phieu_kho($f, $this->__partner);
        if ($dt['loi'] !== '') $errors['doi_tuong'] = $dt['loi'];

        if (empty($f['type']) || !isset(GoodsIssuesModel::$types[$f['type']])){
            $errors['type'] = 'Chọn loại phiếu xuất';
        }
        $whId = !empty($f['warehouse_id']) ? (int) $f['warehouse_id'] : 0;
        if ($whId <= 0 || empty($this->__warehouse->getDetail($whId))){
            $errors['warehouse_id'] = 'Chọn kho xuất';
        }
        if (empty($f['issue_date'])){
            $errors['issue_date'] = 'Chọn ngày phiếu';
        }
        if (empty($this->buildLines())){
            $errors['lines'] = 'Phiếu phải có ít nhất 1 dòng hàng (hàng hoá + số lượng > 0)';
        }
        // Mặt hàng phải thuộc kho tổng hoặc danh mục riêng CỦA GARA NÀY
        $ids  = array_values(array_unique(array_map('intval', array_column($this->buildLines(), 'part_id'))));
        $lech = array_diff($ids, $this->__part->dungDuoc($ids));
        if (!empty($lech)) $errors['lines'] = 'Có mặt hàng không thuộc kho tổng hay hàng riêng của công ty — chọn lại dòng hàng';
        return $errors;
    }

    private function buildLines(){
        $f     = $this->__request->getFields();
        $parts = isset($f['line_part']) && is_array($f['line_part']) ? $f['line_part'] : [];
        $qtys  = isset($f['line_qty'])  && is_array($f['line_qty'])  ? $f['line_qty']  : [];
        $notes = isset($f['line_note']) && is_array($f['line_note']) ? $f['line_note'] : [];

        $lines = [];
        foreach ($parts as $i => $p){
            $partId = (int) $p;
            $qty    = $this->parseNum(isset($qtys[$i]) ? $qtys[$i] : 0);
            if ($partId <= 0 || $qty <= 0) continue;
            $lines[] = [
                'part_id'  => $partId,
                'quantity' => $qty,
                'note'     => isset($notes[$i]) ? trim($notes[$i]) : '',
            ];
        }
        return $lines;
    }

    private function parseNum($val){
        $s = str_replace(',', '.', (string) $val);
        $s = preg_replace('/[^\d.]/', '', $s);
        return $s === '' ? 0 : (float) $s;
    }

    private function flash($errors, $back){
        Session::flash('errors', $errors);
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
        $this->__response->redirect('admin/' . $this->routeBase . '/' . $back);
    }
}
