<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * CSKH — Phiếu bảo hành / bảo trì (CS-01).
 *
 * Một màn cho cả hai loại (xem WarrantyRequestsModel). Loại chọn lúc lập và
 * KHÔNG đổi được sau đó: số phiếu đã mang tiền tố của loại (BH- / BT-).
 */
class Warranty extends Controller {

    private $__data = [];
    private $__model, $__partner, $__part, $__handover, $__user, $__request, $__response;

    private $routeBase = 'warranty';
    private $labelOne  = 'phiếu';
    private $labelMany = 'Phiếu bảo hành / bảo trì';
    private $viewDir   = 'admin/warranty';

    function __construct(){
        $this->__model    = $this->model('WarrantyRequestsModel');
        $this->__partner  = $this->model('PartnersModel');
        $this->__part     = $this->model('PartsModel');
        $this->__handover = $this->model('WarrantyHandoversModel');
        $this->__user     = $this->model('UsersModel');
        $this->__request  = new Request();
        $this->__response = new Response();
    }

    /** "phiếu bảo hành" / "phiếu bảo trì" — cho tiêu đề và câu thông báo */
    private function tenPhieu($loai){
        return 'phiếu ' . mb_strtolower(WarrantyRequestsModel::$loais[WarrantyRequestsModel::loaiHopLe($loai)]);
    }

    private function baseData(){
        $this->__data['content']['routeBase'] = $this->routeBase;
        $this->__data['content']['labelOne']  = $this->labelOne;
        $this->__data['content']['statuses']  = WarrantyRequestsModel::$statuses;
        $this->__data['content']['loais']     = WarrantyRequestsModel::$loais;
    }

    private function formData(){
        $this->__data['content']['partners'] = $this->__partner->getActive();
        // Kho tổng + danh mục của gara (hàng / thiết bị riêng của gara cũng bảo hành được)
        $this->__data['content']['parts']    = $this->__part->choGara();
        // Kỹ thuật viên là nhân viên CỦA GARA NÀY — không liệt kê người gara khác
        $this->__data['content']['ktvDs']    = $this->__user->getLists([
            'users.status' => 1, 'users.garage_id' => gara_hien_tai_id()]);
    }

    /** Nhân viên thuộc gara làm việc — kỹ thuật viên gửi lên phải là người của gara mình */
    private function laNhanVienGara($userId){
        $u = $this->__user->getDetail((int) $userId);
        return !empty($u) && (int) $u['garage_id'] === (int) gara_hien_tai_id();
    }

    private function nhanVien($userId){
        return $this->__user->getDetail((int) $userId);
    }

    public function index(){
        $this->__data['sub_content'] = $this->viewDir . '/lists';
        $this->__data['page_title']  = $this->labelMany;

        $this->baseData();
        $f       = $this->__request->getFields();
        $status  = isset($f['status']) && isset(WarrantyRequestsModel::$statuses[$f['status']]) ? $f['status'] : '';
        $loai    = isset($f['loai']) ? WarrantyRequestsModel::loaiHopLe($f['loai'], '') : '';
        $from    = isset($f['from']) ? trim($f['from']) : '';
        $to      = isset($f['to'])   ? trim($f['to'])   : '';
        $keyword = isset($f['q'])    ? trim($f['q'])    : '';
        /* Lọc theo ĐỐI TƯỢNG — anh nhắn 16/12/2026. */
        $partner = isset($f['partner']) ? (int) $f['partner'] : 0;

        $this->__data['content']['page_name']    = $this->labelMany;
        $this->__data['content']['dataList']     = $this->__model->getLists($status, $from, $to, $keyword, $loai, $partner);
        $this->__data['content']['filterStatus'] = $status;
        $this->__data['content']['filterLoai']   = $loai;
        $this->__data['content']['filterFrom']   = $from;
        $this->__data['content']['filterTo']     = $to;
        $this->__data['content']['filterKeyword']= $keyword;
        $this->__data['content']['filterPartner'] = $partner;
        $this->__data['content']['partnerDs']     = $this->__partner->getActiveTheoLoai('customer');
        $this->__data['content']['msg']          = Session::flash('msg');
        $this->__data['content']['msgError']     = Session::flash('msgError');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function add(){
        $f    = $this->__request->getFields();
        $old  = Session::flash('old');
        $loai = WarrantyRequestsModel::loaiHopLe(!empty($old['loai']) ? $old['loai'] : ($f['loai'] ?? ''));

        /* "Lập lần bảo trì kế tiếp" (từ màn Nhắc bảo trì hoặc từ phiếu đã xong):
           điền sẵn khách và xe của lần trước — khỏi gõ lại, và vì cùng biển số
           / serial nên phiếu mới THẾ CHỖ phiếu cũ trong danh sách nhắc. */
        $tu = null;
        if (empty($old) && !empty($f['tu'])){
            $tu = $this->__model->getDetail((int) $f['tu']);
            if (!empty($tu)){
                $old = [
                    'partner_id'    => $tu['partner_id'],
                    'customer_name' => $tu['customer_name'],
                    'phone'         => $tu['phone'],
                    'part_id'       => $tu['part_id'],
                    'product_name'  => $tu['product_name'],
                    'serial_no'     => $tu['serial_no'],
                    'bien_so'       => $tu['bien_so'],
                    'issue'         => 'Bảo trì định kỳ — lần trước: ' . $tu['request_no']
                                     . (!empty($tu['completed_date']) ? ' ngày ' . $tu['completed_date'] : ''),
                ];
            }
        }

        $this->__data['sub_content'] = $this->viewDir . '/add';
        $this->__data['page_title']  = 'Lập ' . $this->tenPhieu($loai);

        $this->baseData();
        $this->formData();
        $this->__data['content']['page_name'] = 'Lập ' . $this->tenPhieu($loai);
        $this->__data['content']['loai']      = $loai;
        $this->__data['content']['tu']        = $tu;
        $this->__data['content']['today']     = date('Y-m-d');
        $this->__data['content']['item']      = null;
        $this->__data['content']['msg']       = Session::flash('msg');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = $old;

        /* Lập từ PHIẾU TIẾP NHẬN (nút trên phiếu): điền sẵn khách, xe, số km */
        $tuTN = !empty($f['reception_id']) ? phieu_tiep_nhan($f['reception_id']) : null;
        if ($tuTN !== null && empty($old)){
            $this->__data['content']['old'] = [
                'reception_id' => (int) $tuTN['phieu']['id'],
                'partner_id'   => $tuTN['phieu']['partner_id'],
                'bien_so'      => !empty($tuTN['xe']['bien_so']) ? $tuTN['xe']['bien_so'] : '',
                'so_km'        => $tuTN['phieu']['km_vao'] !== null ? (int) $tuTN['phieu']['km_vao']
                                : (!empty($tuTN['xe']) && $tuTN['xe']['so_km'] !== null ? (int) $tuTN['xe']['so_km'] : ''),
                'issue'        => !empty($tuTN['phieu']['yeu_cau_khach']) ? $tuTN['phieu']['yeu_cau_khach'] : '',
            ];
        }
        $this->__data['content']['tuPhieu'] = $tuTN;

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postAdd(){
        $f    = $this->__request->getFields();
        $loai = WarrantyRequestsModel::loaiHopLe($f['loai'] ?? '');

        $errors = $this->validate();
        if (!empty($errors)){ $this->flash($errors, 'add?loai=' . $loai); return; }

        $no = $this->__model->nextNo($loai);
        $id = $this->__model->add(array_merge($this->buildData(), [
            'request_no' => $no,
            'loai'       => $loai,
            'status'     => 'received',
            'created_by' => Session::get('dataUser'),
            // Gắn vào phiếu tiếp nhận chỉ khi lập
            'reception_id' => lien_ket_xe($f)['reception_id'],
        ]));

        Session::flash('msg', 'Đã lập ' . $this->tenPhieu($loai) . ' ' . $no);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    public function edit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $this->__data['sub_content'] = $this->viewDir . '/edit';
        $this->__data['page_title']  = 'Phiếu ' . $item['request_no'];

        $this->baseData();
        $this->formData();
        $this->__data['content']['page_name'] = 'Phiếu ' . $item['request_no'];
        $this->__data['content']['item']      = $item;
        // Sản phẩm trên phiếu luôn có trong ô chọn (công ty tắt dùng chung vẫn sửa được phiếu cũ)
        $this->__data['content']['parts']     = $this->__part->kemHangCuaPhieu(
            $this->__data['content']['parts'], !empty($item['part_id']) ? [(int) $item['part_id']] : []);
        $this->__data['content']['loai']      = WarrantyRequestsModel::loaiHopLe($item['loai'] ?? '');
        $this->__data['content']['handovers'] = $this->__handover->getByWarranty($id);
        $this->__data['content']['handoverTypes'] = WarrantyHandoversModel::$types;
        $this->__data['content']['msg']       = Session::flash('msg');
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
        $errors = $this->validate();
        if (!empty($errors)){ $this->flash($errors, 'edit/' . $id); return; }

        // buildData() không có `loai` — loại không đổi sau khi lập
        $this->__model->edit($this->buildData(), $id);
        Session::flash('msg', 'Cập nhật ' . $this->tenPhieu($item['loai'] ?? '') . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** Đổi trạng thái + tự set ngày hoàn tất khi done */
    public function setStatus($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/' . $this->routeBase . '/edit/' . $id)){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }
        $f = $this->__request->getFields();
        $st = isset($f['status']) ? $f['status'] : '';
        if (!isset(WarrantyRequestsModel::$statuses[$st])){
            Session::flash('msgError', 'Trạng thái không hợp lệ');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        $data = ['status' => $st];
        $data['completed_date'] = ($st === 'done') ? date('Y-m-d') : null;
        $this->__model->edit($data, $id);
        Session::flash('msg', 'Đã chuyển trạng thái: ' . WarrantyRequestsModel::$statuses[$st]);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    public function delete($id){
        if (empty($this->__model->getDetail($id))){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        $this->__model->remove($id);
        Session::flash('msg', 'Xoá ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== CSKH-2: Biên bản giao nhận thiết bị =====

    /** Kiểm tra quyền thao tác trên phiếu (dùng chung quyền edit warranty) */
    private function canManage($id){
        return (bool) route('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** Thông tin khách + thiết bị để dựng biên bản */
    private function handoverContext($item){
        $customer = !empty($item['customer_name']) ? $item['customer_name'] : '';
        $phone    = !empty($item['phone']) ? $item['phone'] : '';
        if (!empty($item['partner_id'])){
            $pn = $this->__partner->getDetail((int) $item['partner_id']);
            if (!empty($pn)){
                if ($customer === '') $customer = $pn['name'];
                if ($phone === '' && !empty($pn['phone'])) $phone = $pn['phone'];
            }
        }
        $product = !empty($item['product_name']) ? $item['product_name'] : '';
        if ($product === '' && !empty($item['part_id'])){
            $pt = $this->__part->getDetail((int) $item['part_id']);
            if (!empty($pt)) $product = $pt['name'];
        }
        return ['customer' => $customer, 'phone' => $phone, 'product' => $product];
    }

    /** Form lập biên bản (type = receive | return) */
    public function handoverAdd($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!$this->canManage($id)){ $this->__response->redirect('admin/khong-co-quyen'); return; }

        $f = $this->__request->getFields();
        $type = (isset($f['type']) && isset(WarrantyHandoversModel::$types[$f['type']])) ? $f['type'] : 'receive';

        $this->__data['sub_content'] = $this->viewDir . '/handover-add';
        $this->__data['page_title']  = 'Lập biên bản giao nhận';
        $this->baseData();
        $this->__data['content']['page_name'] = 'Biên bản giao nhận — phiếu ' . $item['request_no'];
        $this->__data['content']['item']      = $item;
        $this->__data['content']['type']       = $type;
        $this->__data['content']['typeLabel']  = WarrantyHandoversModel::$types[$type];
        $this->__data['content']['ctx']        = $this->handoverContext($item);
        $this->__data['content']['today']      = date('Y-m-d');
        $this->__data['content']['errors']     = Session::flash('errors');
        $this->__data['content']['old']        = Session::flash('old');
        $this->render('layouts/admin/master_admin', $this->__data);
    }

    /** Lưu biên bản */
    public function handoverStore($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!$this->canManage($id)){ $this->__response->redirect('admin/khong-co-quyen'); return; }

        $f = $this->__request->getFields();
        $type = (isset($f['type']) && isset(WarrantyHandoversModel::$types[$f['type']])) ? $f['type'] : 'receive';

        $errors = [];
        if (empty($f['handover_date'])) $errors['handover_date'] = 'Chọn ngày lập biên bản';
        if (!empty($errors)){
            Session::flash('errors', $errors);
            Session::flash('old', $f);
            $this->__response->redirect('admin/' . $this->routeBase . '/handover-add/' . $id . '?type=' . $type);
            return;
        }

        $hid = $this->__handover->add([
            'handover_no'    => $this->__handover->nextNo(),
            'warranty_id'    => (int) $id,
            'type'           => $type,
            'handover_date'  => $f['handover_date'],
            'deliverer'      => !empty($f['deliverer']) ? trim($f['deliverer']) : null,
            'receiver'       => !empty($f['receiver']) ? trim($f['receiver']) : null,
            'accessories'    => !empty($f['accessories']) ? trim($f['accessories']) : null,
            'condition_note' => !empty($f['condition_note']) ? trim($f['condition_note']) : null,
            'note'           => !empty($f['note']) ? trim($f['note']) : null,
            'created_by'     => Session::get('dataUser'),
        ]);

        Session::flash('msg', 'Đã lập biên bản giao nhận ' . $this->__handover->getDetail($hid)['handover_no']);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** Bản in A4 (trang độc lập, không layout admin) */
    public function handoverPrint($hid){
        $h = $this->__handover->getDetail($hid);
        if (empty($h)){ echo 'Không tìm thấy biên bản'; return; }
        $item = $this->__model->getDetail($h['warranty_id']);
        if (empty($item)){ echo 'Không tìm thấy phiếu'; return; }
        if (!$this->canManage($h['warranty_id'])){ $this->__response->redirect('admin/khong-co-quyen'); return; }

        // Đầu biên bản là GARA của phiếu, không phải Tân Phát
        $dv = cau_hinh_in_an(!empty($item['garage_id']) ? (int) $item['garage_id'] : null);

        $this->render($this->viewDir . '/handover-print', [
            'h'         => $h,
            'item'      => $item,
            'tenPhieu'  => $this->tenPhieu($item['loai'] ?? ''),
            'typeLabel' => isset(WarrantyHandoversModel::$types[$h['type']]) ? WarrantyHandoversModel::$types[$h['type']] : $h['type'],
            'ctx'       => $this->handoverContext($item),
            'company'   => !empty($dv['site_name']) ? $dv['site_name'] : 'CÔNG TY TÂN PHÁT',
            'address'   => isset($dv['address']) ? (string) $dv['address'] : '',
            'phone'     => isset($dv['hotline']) ? (string) $dv['hotline'] : '',
        ]);
    }

    /** Xoá biên bản */
    public function handoverDelete($hid){
        $h = $this->__handover->getDetail($hid);
        if (empty($h)){
            Session::flash('msgError', 'Không tìm thấy biên bản');
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!$this->canManage($h['warranty_id'])){ $this->__response->redirect('admin/khong-co-quyen'); return; }
        $this->__handover->remove($hid);
        Session::flash('msg', 'Đã xoá biên bản giao nhận');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $h['warranty_id']);
    }

    // ===== Helper =====

    private function validate(){
        $f = $this->__request->getFields();
        $errors = [];
        if (empty($f['received_date'])) $errors['received_date'] = 'Chọn ngày tiếp nhận';
        /* Khách CHỈ CHỌN từ danh sách đối tượng — ô gõ tên đã bỏ. 13/13 phiếu
           cũ đều gõ tay nên không gom được phiếu theo khách. Khách lẻ thì khai
           ở màn Khách hàng trước, một lần, rồi dùng mãi. */
        $pid = !empty($f['partner_id']) ? (int) $f['partner_id'] : 0;
        if ($pid <= 0){
            $errors['partner_id'] = 'Chọn khách hàng';
        } elseif (empty($this->__partner->getDetail($pid))){
            $errors['partner_id'] = 'Khách hàng không hợp lệ';
        }

        $partId = !empty($f['part_id']) ? (int) $f['part_id'] : 0;
        /* Bảo dưỡng xe thì đối tượng là CHÍNH CHIẾC XE — không bắt chọn sản
           phẩm. Cần một trong hai: sản phẩm trong danh mục, hoặc chiếc xe. */
        $bienSo = !empty($f['bien_so']) ? chuan_hoa_bien_so($f['bien_so']) : '';
        if ($partId <= 0 && $bienSo === ''){
            $errors['part_id'] = 'Chọn phụ tùng trong danh mục, hoặc chọn xe';
        }

        $ktv = !empty($f['technician_id']) ? (int) $f['technician_id'] : 0;
        if ($ktv > 0 && !$this->laNhanVienGara($ktv)){
            $errors['technician_id'] = 'Kỹ thuật viên không thuộc công ty này';
        }

        return $errors;
    }

    private function buildData(){
        $f = $this->__request->getFields();
        $xe = lien_ket_xe($f);   // xe + biển số + số km, dùng chung mọi chứng từ
        $pid  = !empty($f['partner_id']) ? (int) $f['partner_id'] : 0;
        $partId = !empty($f['part_id']) ? (int) $f['part_id'] : 0;
        $ktv  = !empty($f['technician_id']) ? (int) $f['technician_id'] : 0;

        /* Tên khách / tên hàng / tên kỹ thuật viên KHÔNG còn gõ tay: lấy từ
           bản ghi đã chọn và lưu lại như một BẢN CHỤP lúc lập phiếu. Khách đổi
           tên về sau thì phiếu cũ vẫn in ra đúng tên lúc đó. */
        $khach = $pid > 0 ? $this->__partner->getDetail($pid) : null;
        $hang  = $partId > 0 ? $this->__part->getDetail($partId) : null;
        $nguoi = $ktv > 0 && $this->laNhanVienGara($ktv) ? $this->nhanVien($ktv) : null;

        return [
            'partner_id'       => !empty($khach) ? $pid : null,
            'customer_name'    => !empty($khach) ? $khach['name'] : null,
            'phone'            => !empty($khach['phone']) ? $khach['phone'] : null,
            'part_id'          => !empty($hang) ? $partId : null,
            'product_name'     => !empty($hang) ? $hang['name'] : null,
            'serial_no'        => !empty($f['serial_no']) ? trim($f['serial_no']) : null,
            'received_date'    => $f['received_date'],
            'appointment_date' => !empty($f['appointment_date']) ? $f['appointment_date'] : null,
            /* Xe mang phụ tùng đó. Để trống được — bảo hành thiết bị cầm tay
               thì không có xe nào. Cả bốn cột do lien_ket_xe() dựng: nó chuẩn
               hoá biển số, nối vào bản ghi xe, và cập nhật số km cho xe. */
            'bien_so'          => $xe['bien_so'],
            'bien_so_chuan'    => $xe['bien_so_chuan'],
            'so_km'            => $xe['so_km'],
            'vehicle_id'       => $xe['vehicle_id'],

            'issue'            => !empty($f['issue']) ? trim($f['issue']) : null,
            'diagnosis'        => !empty($f['diagnosis']) ? trim($f['diagnosis']) : null,
            'technician_id'    => !empty($nguoi) ? $ktv : null,
            'technician'       => !empty($nguoi) ? $nguoi['name'] : null,
            'fee'              => isset($f['fee']) ? (float) preg_replace('/[^\d]/', '', (string) $f['fee']) : 0,
            'note'             => !empty($f['note']) ? trim($f['note']) : null,
        ];
    }

    /** Số km: bỏ dấu ngăn nghìn người dùng hay gõ ("100.000", "100,000") */
    private function soKm($f){
        if (!isset($f['so_km'])) return null;
        $v = preg_replace('/[^\d]/', '', (string) $f['so_km']);
        return $v === '' ? null : (int) $v;
    }

    private function flash($errors, $back){
        Session::flash('errors', $errors);
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
        $this->__response->redirect('admin/' . $this->routeBase . '/' . $back);
    }
}
