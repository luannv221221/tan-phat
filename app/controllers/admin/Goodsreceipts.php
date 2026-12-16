<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * KHO — Phiếu nhập kho (bình quân gia quyền + KT-6).
 *
 * Nháp (status=0) mới sửa/xoá. GHI SỔ -> cập nhật tồn + sinh phiếu kế toán:
 *   Nợ 156 Hàng hóa / Có [TK đối ứng] (mặc định 331 với nhập mua).
 * HUỶ GHI SỔ chỉ được nếu phiếu là phát sinh cuối cùng của mọi hàng hoá (bình
 * quân gia quyền không đảo ngược được nếu đã có nhập/xuất chen sau).
 */
class Goodsreceipts extends Controller {

    const INVENTORY_CODE = '156'; // TK hàng hóa
    const DEFAULT_COUNTER = '331'; // TK đối ứng mặc định (phải trả NCC)
    const DOC_TYPE = 'receipt';

    private $__data = [];
    private $__model, $__itemModel, $__stock, $__warehouse, $__partner, $__part, $__location;
    private $__request, $__response;
    private $__locMap = null;

    private $routeBase = 'goods-receipts';
    private $labelOne  = 'phiếu nhập';
    private $labelMany = 'Phiếu nhập kho';
    private $viewDir   = 'admin/goods-receipts';

    function __construct(){
        $this->__model        = $this->model('GoodsReceiptsModel');
        $this->__itemModel    = $this->model('GoodsReceiptItemsModel');
        $this->__stock        = $this->model('StocksModel');
        $this->__warehouse    = $this->model('WarehousesModel');
        $this->__partner      = $this->model('PartnersModel');
        $this->__part         = $this->model('PartsModel');
        $this->__location     = $this->model('WarehouseLocationsModel');
        $this->__request      = new Request();
        $this->__response     = new Response();
    }

    private function baseData(){
        $this->__data['content']['routeBase'] = $this->routeBase;
        $this->__data['content']['labelOne']  = $this->labelOne;
        $this->__data['content']['types']     = GoodsReceiptsModel::$types;
        /* Ô chọn loại ở form THÊM dùng danh sách hẹp hơn: `ton_dau_ky` chỉ sinh
           ra từ màn Tồn kho đầu kỳ, nơi có chốt riêng. Danh sách + bộ lọc vẫn
           dùng $types đầy đủ để hiện đúng tên loại phiếu. */
        $this->__data['content']['typesChon'] = GoodsReceiptsModel::loaiTuChon();
    }

    private function formData(){
        $this->__data['content']['warehouses'] = $this->__warehouse->getActive();
        $this->__data['content']['partners']   = $this->__partner->getActive();
        $this->__data['content']['dsNhanVien'] = nhan_vien_cong_ty();
        $this->__data['content']['parts']      = $this->__part->choGara(true);
        // KHO-3: vị trí trong kho (select phụ thuộc kho) cho ô "Vị trí" dòng hàng
        $this->__data['content']['locations']  = $this->__location->getActiveList();
    }

    /** Map id vị trí -> row (dùng khi build dòng + validate) */
    private function locMap(){
        if ($this->__locMap === null){
            $this->__locMap = [];
            foreach ($this->__location->getActiveList() as $l){
                $this->__locMap[(int) $l['id']] = $l;
            }
        }
        return $this->__locMap;
    }

    public function index(){
        $this->__data['sub_content'] = $this->viewDir . '/lists';
        $this->__data['page_title']  = $this->labelMany;

        $this->baseData();
        $f    = $this->__request->getFields();
        $type = isset($f['type']) && isset(GoodsReceiptsModel::$types[$f['type']]) ? $f['type'] : '';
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
        $this->__data['content']['partnerDs']     = $this->__partner->getActiveTheoLoai('supplier');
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

        $id = $this->__model->add([
            'receipt_no'         => $this->__model->nextNo(),
            'receipt_type'       => $f['type'],
            'warehouse_id'       => (int) $f['warehouse_id'],
            /* Đối tượng chọn giống phiếu thu / chi (khách 30/11/2026) */
            'partner_id'         => $dt['partner_id'],
            'partner_name'       => $dt['partner_name'],
            'dt_loai'            => $dt['dt_loai'],
            'user_id'            => $dt['user_id'],
            'receipt_date'       => $f['receipt_date'],
            'reason'             => !empty($f['reason']) ? trim($f['reason']) : null,
            'total_amount'       => 0,
            'status'             => 0,
        ]);

        $total = $this->__itemModel->syncForReceipt($id, $lines);
        $this->__model->edit(['total_amount' => $total], $id);

        Session::flash('msg', 'Đã lập ' . $this->labelOne . ' (nháp). Kiểm tra rồi bấm "Ghi sổ".');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    public function edit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $this->__data['sub_content'] = $this->viewDir . '/edit';
        $this->__data['page_title']  = 'Phiếu ' . $item['receipt_no'];

        $this->baseData();
        $this->formData();
        $this->__data['content']['page_name'] = 'Phiếu ' . $item['receipt_no'];
        $this->__data['content']['item']      = $item;
        $this->__data['content']['items']     = $this->__itemModel->getByReceipt($id);
        // Hàng đang nằm trên phiếu luôn có trong ô chọn (công ty tắt dùng chung vẫn sửa được phiếu cũ)
        $this->__data['content']['parts'] = $this->__part->kemHangCuaPhieu(
            $this->__data['content']['parts'], array_column($this->__data['content']['items'], 'part_id'));
        $this->__data['content']['voucher']   = null;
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

        $this->__model->edit([
            'receipt_type'       => $f['type'],
            'warehouse_id'       => (int) $f['warehouse_id'],
            /* Đối tượng chọn giống phiếu thu / chi (khách 30/11/2026) */
            'partner_id'         => $dt['partner_id'],
            'partner_name'       => $dt['partner_name'],
            'dt_loai'            => $dt['dt_loai'],
            'user_id'            => $dt['user_id'],
            'receipt_date'       => $f['receipt_date'],
            'reason'             => !empty($f['reason']) ? trim($f['reason']) : null,
        ], $id);

        $total = $this->__itemModel->syncForReceipt($id, $lines);
        $this->__model->edit(['total_amount' => $total], $id);

        Session::flash('msg', 'Cập nhật ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** GHI SỔ: cập nhật tồn (bình quân gia quyền) + sinh bút toán KT-6 */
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

        $items = $this->__itemModel->getByReceipt($id);
        if (empty($items)){
            Session::flash('msgError', 'Phiếu chưa có dòng hàng, không thể ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $wh   = (int) $item['warehouse_id'];
        $date = $item['receipt_date'];
        $no   = $item['receipt_no'];

        // Chặn ghi sổ lùi ngày — báo trước cho tử tế, engine cũng chặn lần nữa.
        $lui = $this->__stock->kiemLuiNgay($wh, array_column($items, 'part_id'), $date, $this->__part);
        if (!empty($lui)){
            Session::flash('msgError', 'Phiếu đề ngày cũ hơn phát sinh đã có, sẽ làm sai tồn đầu kỳ của báo cáo: ' . implode('; ', $lui));
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $this->__model->transaction(function($db) use ($id, $item, $items, $wh, $date, $no){
            $total = 0.0;
            foreach ($items as $it){
                $this->__stock->applyIn($wh, (int) $it['part_id'], (float) $it['quantity'],
                    (float) $it['unit_cost'], self::DOC_TYPE, $id, $no, $date, $it['note']);
                $total += (float) $it['amount'];
            }

            $this->__model->edit(['status' => 1, 'total_amount' => $total], $id);
        });

        Session::flash('msg', 'Đã ghi sổ ' . $no . ' — cập nhật tồn kho.');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** HUỶ GHI SỔ: đảo tồn + xoá bút toán (chỉ khi là phát sinh cuối cùng) */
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

        $items = $this->__itemModel->getByReceipt($id);
        $wh = (int) $item['warehouse_id'];

        // Chặn nếu có phát sinh sau ở bất kỳ hàng hoá nào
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
            }
            $this->__model->edit(['status' => 0], $id);
        });

        Session::flash('msg', 'Đã huỷ ghi sổ ' . $item['receipt_no'] . ' — hoàn tồn kho.');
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
        $this->__model->remove($id); // items CASCADE
        Session::flash('msg', 'Xoá ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== Helper =====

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

        if (empty($f['type']) || !isset(GoodsReceiptsModel::$types[$f['type']])){
            $errors['type'] = 'Chọn loại phiếu nhập';
        }
        $whId = !empty($f['warehouse_id']) ? (int) $f['warehouse_id'] : 0;
        if ($whId <= 0 || empty($this->__warehouse->getDetail($whId))){
            $errors['warehouse_id'] = 'Chọn kho nhập';
        }
        if (empty($f['receipt_date'])){
            $errors['receipt_date'] = 'Chọn ngày phiếu';
        }
        $lines = $this->buildLines();
        if (empty($lines)){
            $errors['lines'] = 'Phiếu phải có ít nhất 1 dòng hàng (hàng hoá + số lượng > 0)';
        } elseif ($whId > 0 && $this->__location->countActiveInWarehouse($whId) > 0){
            // Kho có khai báo vị trí -> mỗi dòng BẮT BUỘC chọn vị trí đúng kho
            $map = $this->locMap();
            foreach ($lines as $ln){
                $lid = !empty($ln['location_id']) ? (int) $ln['location_id'] : 0;
                if ($lid <= 0 || !isset($map[$lid]) || (int) $map[$lid]['warehouse_id'] !== $whId){
                    $errors['lines'] = 'Kho này đã khai báo vị trí — mỗi dòng hàng phải chọn vị trí thuộc kho đã chọn.';
                    break;
                }
            }
        }
        // Mặt hàng phải thuộc kho tổng hoặc danh mục riêng CỦA GARA NÀY
        $ids  = array_values(array_unique(array_map('intval', array_column($this->buildLines(), 'part_id'))));
        $lech = array_diff($ids, $this->__part->dungDuoc($ids));
        if (!empty($lech)) $errors['lines'] = 'Có mặt hàng không thuộc kho tổng hay hàng riêng của công ty — chọn lại dòng hàng';
        return $errors;
    }

    /** Ghép mảng song song line_part[]/line_qty[]/line_cost[]... thành dòng hợp lệ */
    private function buildLines(){
        $f     = $this->__request->getFields();
        $parts   = isset($f['line_part'])   && is_array($f['line_part'])   ? $f['line_part']   : [];
        $qtys    = isset($f['line_qty'])    && is_array($f['line_qty'])    ? $f['line_qty']    : [];
        $costs   = isset($f['line_cost'])   && is_array($f['line_cost'])   ? $f['line_cost']   : [];
        $locIds  = isset($f['line_loc_id']) && is_array($f['line_loc_id']) ? $f['line_loc_id'] : [];
        $notes   = isset($f['line_note'])   && is_array($f['line_note'])   ? $f['line_note']   : [];
        $map     = $this->locMap();

        $lines = [];
        foreach ($parts as $i => $p){
            $partId = (int) $p;
            $qty    = $this->parseNum(isset($qtys[$i]) ? $qtys[$i] : 0);
            $cost   = $this->parseMoney(isset($costs[$i]) ? $costs[$i] : 0);
            if ($partId <= 0 || $qty <= 0) continue;

            $locId  = isset($locIds[$i]) ? (int) $locIds[$i] : 0;
            $locTxt = ($locId > 0 && isset($map[$locId])) ? $map[$locId]['full_path'] : '';
            $lines[] = [
                'part_id'     => $partId,
                'quantity'    => $qty,
                'unit_cost'   => $cost,
                'location'    => $locTxt,
                'location_id' => ($locId > 0 && isset($map[$locId])) ? $locId : null,
                'note'        => isset($notes[$i]) ? trim($notes[$i]) : '',
            ];
        }
        return $lines;
    }

    private function parseNum($val){
        $s = str_replace(',', '.', (string) $val);
        $s = preg_replace('/[^\d.]/', '', $s);
        return $s === '' ? 0 : (float) $s;
    }

    private function parseMoney($val){
        $digits = preg_replace('/[^\d]/', '', (string) $val);
        return $digits === '' ? 0 : (float) $digits;
    }

    private function flash($errors, $back){
        Session::flash('errors', $errors);
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
        $this->__response->redirect('admin/' . $this->routeBase . '/' . $back);
    }
}
