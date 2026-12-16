<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * BÁN HÀNG — Hoá đơn bán. GHI SỔ khép vòng doanh thu + công nợ + giá vốn + tồn:
 *   Nợ 131 / Có 511  (doanh thu chưa thuế)
 *   Nợ 131 / Có 3331 (thuế GTGT, nếu có)
 *   Nợ 632 / Có 156  (giá vốn — bình quân gia quyền, tính lúc ghi sổ)
 * và trừ tồn kho. Công nợ khách tự lên qua TK 131 (admin/debt).
 */
class Salesinvoices extends Controller {

    const RECEIVABLE = '131';
    const REVENUE    = '511';
    const TAX        = '3331';
    const COGS       = '632';
    const INVENTORY  = '156';
    const DOC_TYPE   = 'sale_invoice';

    private $__data = [];
    private $__model, $__itemModel, $__stock, $__warehouse, $__partner, $__part;
    private $__settings, $__request, $__response;

    private $routeBase = 'sales-invoices';
    private $labelOne  = 'hoá đơn';
    private $labelMany = 'Hoá đơn bán';
    private $viewDir   = 'admin/sales-invoices';

    function __construct(){
        $this->__model        = $this->model('SalesInvoicesModel');
        $this->__itemModel    = $this->model('SalesInvoiceItemsModel');
        $this->__stock        = $this->model('StocksModel');
        $this->__warehouse    = $this->model('WarehousesModel');
        $this->__partner      = $this->model('PartnersModel');
        $this->__part         = $this->model('PartsModel');
        $this->__settings     = $this->model('SettingsModel');
        $this->__request      = new Request();
        $this->__response     = new Response();
    }

    private function baseData(){
        $this->__data['content']['routeBase'] = $this->routeBase;
        $this->__data['content']['labelOne']  = $this->labelOne;
    }

    private function formData(){
        $this->__data['content']['warehouses'] = $this->__warehouse->getActive();
        $this->__data['content']['partners']   = $this->__partner->getActive();
        /* Kho tổng + danh mục của gara. getForSelect() chỉ có kho tổng, nên hàng
           và dịch vụ riêng của gara không bao giờ lên được hoá đơn. */
        $this->__data['content']['parts']      = $this->__part->choGara();
        $this->__data['content']['tonKho']     = $this->__stock->mapTonTheoKho();
        $this->__data['content']['partnerDiscounts'] = $this->__partner->groupDiscountMap();
        /* GIÁ BÁN THEO LOẠI KHÁCH — khách chốt 11/11/2026 ("giá khách lẻ" trên
           bảng đơn hàng trong sơ đồ). Chọn khách xong thì đơn giá từng dòng
           lấy theo nhóm của khách đó; vẫn gõ đè được ("giá bán tùy chỉnh").
           Mặt hàng chưa có trong bảng giá thì giữ nguyên giá niêm yết. */
        $this->__data['content']['partnerGroups'] = $this->__partner->nhomCuaKhach();
        $this->__data['content']['giaTheoNhom']   = $this->model('PartPricesModel')->mapMoiNhom();
    }

    /* ==================================================================
     * CHÉP DÒNG HÀNG TỪ CHỨNG TỪ CŨ
     *
     * Khách quay lại làm đúng gói bảo dưỡng tháng trước, hoặc khách đã có báo
     * giá và giờ chốt đơn. Gõ lại từng dòng là việc thừa.
     *
     * CHÉP ĐƯỢC TỪ HAI NGUỒN:
     *   hoadon  — hoá đơn bán cũ (lặp lại đơn cũ)
     *   baogia  — báo giá (chốt đơn từ báo giá đã gửi khách)
     *
     * Khác bản ở màn Báo giá ở MỘT ĐIỂM QUAN TRỌNG: hoá đơn trừ tồn kho, nên
     * kết quả trả về kèm TỒN HIỆN CÓ của từng mặt hàng ở kho đang chọn. Chép
     * xong mới phát hiện thiếu hàng lúc ghi sổ là quá muộn.
     *
     * Hai endpoint trả JSON, form gọi bằng fetch nên không phải tải lại trang
     * và không mất những gì đang gõ dở ở phần đầu phiếu.
     * ================================================================== */

    /** Nguồn hợp lệ -> [nhãn, model chứng từ, model dòng, cột số hiệu] */
    private function nguonChep($tu){
        if ($tu === 'baogia'){
            return ['nhan' => 'đơn bán', 'cot_so' => 'quote_no',
                    'ct' => $this->model('QuotationsModel'),
                    'dong' => $this->model('QuotationItemsModel')];
        }
        return ['nhan' => 'hoá đơn', 'cot_so' => 'invoice_no',
                'ct' => $this->__model, 'dong' => $this->__itemModel];
    }

    /** Danh sách chứng từ để chọn. ?tu=hoadon|baogia & ?customer_id= */
    public function copyList(){
        if (!route('admin/' . $this->routeBase . '/add')){ $this->jsonLoi('Không có quyền', 403); return; }

        $f  = $this->__request->getFields();
        $tu = (isset($f['tu']) && $f['tu'] === 'baogia') ? 'baogia' : 'hoadon';
        $kh = !empty($f['customer_id']) ? (int) $f['customer_id'] : 0;
        $n  = $this->nguonChep($tu);

        $ra = [];
        foreach ($n['ct']->danhSachDeChep($kh, 50) ?: [] as $ct){
            $ngay = $tu === 'baogia' ? $ct['quote_date'] : $ct['invoice_date'];
            $ra[] = [
                'id'       => (int) $ct['id'],
                'quote_no' => $ct[$n['cot_so']],
                'ngay'     => !empty($ngay) ? date('d/m/Y', strtotime($ngay)) : '',
                'khach'    => $ct['khach'] !== '' ? $ct['khach'] : '—',
                'so_dong'  => (int) $ct['so_dong'],
                'tong'     => (float) $ct['total_amount'],
                'cua_khach_nay' => ((int) $ct['uu_tien'] === 0 && $kh > 0),
            ];
        }
        $this->json(['tu' => $tu, 'items' => $ra]);
    }

    /** Dòng hàng của một chứng từ, tách sẵn theo tab Hàng hoá / Dịch vụ. */
    public function copyLines($id){
        if (!route('admin/' . $this->routeBase . '/add')){ $this->jsonLoi('Không có quyền', 403); return; }

        $f  = $this->__request->getFields();
        $tu = (isset($f['tu']) && $f['tu'] === 'baogia') ? 'baogia' : 'hoadon';
        $n  = $this->nguonChep($tu);

        $ct = $n['ct']->getDetail($id);
        if (empty($ct)){ $this->jsonLoi('Không tìm thấy ' . $n['nhan'], 404); return; }

        $dong    = $n['dong']->dongDeChep($id);
        $tongGoc = $n['dong']->demDong($id);

        /* Tồn ở KHO ĐANG CHỌN trên form, không phải kho mặc định: người dùng có
           thể đã đổi kho trước khi bấm Chép. Không truyền kho thì bỏ qua phần
           tồn thay vì báo một con số của kho khác — sai còn tệ hơn không có. */
        $khoId = !empty($f['warehouse_id']) ? (int) $f['warehouse_id'] : 0;
        $ton   = $khoId > 0
            ? $this->__stock->tonTheoNhieuHang($khoId, array_map(function($d){ return $d['part_id']; }, $dong ?: []))
            : [];

        $hang = $dichvu = [];
        $boQuaNgungBan = 0;
        $thieuHang     = 0;

        foreach ($dong ?: [] as $d){
            if ((int) $d['con_ban'] !== 1){ $boQuaNgungBan++; continue; }

            $pid = (int) $d['part_id'];
            $row = [
                'part_id'  => $pid,
                'qty'      => rtrim(rtrim(number_format((float) $d['quantity'], 3, '.', ''), '0'), '.'),
                'gia_cu'   => (int) $d['unit_price'],
                'gia_moi'  => (int) $d['gia_bay_gio'],
                'disc'     => (float) $d['discount_percent'],
                // Thuế suất của dòng chép y nguyên, như chiết khấu (25/11/2026)
                'vat'      => vat_so($d['vat_rate']),
                'note'     => (string) $d['note'],
                'ten'      => $d['part_code'] . ' - ' . $d['part_name'],
            ];

            if ($d['item_type'] === PartsModel::LOAI_DICH_VU){
                // Dịch vụ không trừ kho nên không có khái niệm thiếu hàng.
                $dichvu[] = $row;
            } else {
                if ($khoId > 0){
                    $co = isset($ton[$pid]) ? $ton[$pid] : 0.0;
                    $row['ton'] = $co;
                    $row['thieu'] = $co < (float) $d['quantity'];
                    if ($row['thieu']) $thieuHang++;
                }
                $hang[] = $row;
            }
        }

        $daXoa = max(0, $tongGoc - count($dong ?: []));

        $this->json([
            'tu'          => $tu,
            'quote_no'    => $ct[$n['cot_so']],
            'customer_id' => (int) $ct['customer_id'],
            'vat_rate'    => (float) $ct['vat_rate'],
            'hang'        => $hang,
            'dichvu'      => $dichvu,
            'bo_qua'      => ['da_xoa' => $daXoa, 'ngung_ban' => $boQuaNgungBan, 'thieu_hang' => $thieuHang],
        ]);
    }

    private function json(array $data, $code = 200){
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    private function jsonLoi($msg, $code){
        $this->json(['error' => $msg], $code);
    }

    public function index(){
        $this->__data['sub_content'] = $this->viewDir . '/lists';
        $this->__data['page_title']  = $this->labelMany;

        $this->baseData();
        $f      = $this->__request->getFields();
        $status = isset($f['status']) ? trim($f['status']) : '';
        $from   = isset($f['from']) ? trim($f['from']) : '';
        $to     = isset($f['to'])   ? trim($f['to'])   : '';
        /* Lọc theo ĐỐI TƯỢNG — anh nhắn 16/12/2026. */
        $partner = isset($f['partner']) ? (int) $f['partner'] : 0;

        $this->__data['content']['page_name']    = $this->labelMany;
        $this->__data['content']['dataList']     = $this->__model->getLists($status, $from, $to, $partner);
        $this->__data['content']['filterStatus'] = $status;
        $this->__data['content']['filterFrom']   = $from;
        $this->__data['content']['filterTo']     = $to;
        $this->__data['content']['filterPartner'] = $partner;
        $this->__data['content']['partnerDs']     = $this->__partner->getActiveTheoLoai('customer');
        /* Cột "Thanh toán" (18/11/2026): mã QR nhỏ + nút Gửi. Tài khoản đọc MỘT lần
           cho cả trang — mọi dòng đều là hoá đơn của gara đang làm việc. */
        $this->__data['content']['cfGara']       = cau_hinh_in_an();
        $this->__data['content']['msg']          = Session::flash('msg');
        $this->__data['content']['msgError']     = Session::flash('msgError');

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

        /* Lập từ PHIẾU TIẾP NHẬN: điền sẵn khách, biển số, số km của lần vào
           xưởng đó, và giữ mã phiếu để chứng từ gắn đúng vào phiếu. */
        $fTN = $this->__request->getFields();
        $tu  = !empty($fTN['reception_id']) ? phieu_tiep_nhan($fTN['reception_id']) : null;
        $oldTN = $this->__data['content']['old'];
        if ($tu !== null && empty($oldTN)){
            $oldTN = [
                'reception_id' => (int) $tu['phieu']['id'],
                'customer_id'  => $tu['phieu']['partner_id'],
                'bien_so'      => !empty($tu['xe']['bien_so']) ? $tu['xe']['bien_so'] : '',
                'so_km'        => $tu['phieu']['km_vao'] !== null ? (int) $tu['phieu']['km_vao']
                                : (!empty($tu['xe']) && $tu['xe']['so_km'] !== null ? (int) $tu['xe']['so_km'] : ''),
            ];
        }
        $this->__data['content']['old']     = $oldTN;
        $this->__data['content']['tuPhieu'] = $tu;

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postAdd(){
        $errors = $this->validateInput();
        if (!empty($errors)){ $this->flash($errors, 'add'); return; }

        $f     = $this->__request->getFields();
        $lines = $this->buildLines();

        $id = $this->__model->add(array_merge($this->headerData($f), [
            'invoice_no' => $this->__model->nextNo(),
            'status'     => 0,
            'created_by' => Session::get('dataUser'),
            // Gắn vào phiếu tiếp nhận chỉ khi lập (xem chú thích ở báo giá)
            'reception_id' => lien_ket_xe($f)['reception_id'],
        ]));

        $this->syncTotals($id, $lines, $f);
        $this->canhBaoThieuTon($id);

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
        $this->__data['page_title']  = 'Hoá đơn ' . $item['invoice_no'];

        $this->baseData();
        $this->formData();
        $this->__data['content']['page_name'] = 'Hoá đơn ' . $item['invoice_no'];
        $this->__data['content']['item']      = $item;
        $this->__data['content']['items']     = $this->__itemModel->getByInvoice($id);
        // Hàng đang nằm trên phiếu luôn có trong ô chọn (công ty tắt dùng chung vẫn sửa được phiếu cũ)
        $this->__data['content']['parts'] = $this->__part->kemHangCuaPhieu(
            $this->__data['content']['parts'], array_column($this->__data['content']['items'], 'part_id'));
        $this->__data['content']['voucher']   = null;
        $this->__data['content']['eiDefaults'] = [
            'serial' => $this->__settings->val('einvoice_serial', 'K' . date('y') . 'TTP'),
            'form'   => $this->__settings->val('einvoice_form', '1'),
            'nextNo' => $this->__model->nextEinvoiceNo(),
        ];
        /* Báo giá đã sinh ra hoá đơn này (nếu có) — để màn hoá đơn bấm quay
           về được, không chỉ có một câu chữ trong ô ghi chú. */
        $this->__data['content']['baoGia'] = !empty($item['quotation_id'])
            ? $this->model('QuotationsModel')->getDetail((int) $item['quotation_id'])
            : null;
        /* Phiếu xuất ĐÃ GHI SỔ của đơn đó: hoá đơn chỉ trừ kho phần chưa xuất
           (post()) — nói ra để tồn kho không đứng yên mà không ai hiểu vì sao. */
        $this->__data['content']['phieuXuatDon'] = !empty($this->__data['content']['baoGia'])
            ? array_values(array_filter((array) $this->model('GoodsIssuesModel')->theoDonBan((int) $item['quotation_id']),
                                        function($px){ return (int) $px['status'] === 1; }))
            : [];
        $this->__data['content']['msg']       = Session::flash('msg');
        /* THIẾU DÒNG NÀY thì mọi lỗi của post() / unpost() / issueEinvoice()
           bị nuốt im lặng — kể cả "Tồn không đủ để xuất bán" và "phải chọn
           kho xuất". Người dùng bấm Ghi sổ, không thấy gì xảy ra, không có lời
           giải thích nào. View đã có khối hiện $msgError từ trước. */
        $this->__data['content']['msgError']  = Session::flash('msgError');
        $this->__data['content']['msgCanhBao'] = Session::flash('msgCanhBao');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = Session::flash('old');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    /**
     * Phần thực sự phải trừ kho của hoá đơn: [part_id => số lượng].
     *
     * KHÔNG phải cứ `quantity` là trừ kho. Hoá đơn lập từ đơn bán đã có phiếu
     * xuất ghi sổ thì phần đó kho đã trừ rồi — lấy cả `quantity` mà kiểm sẽ báo
     * thiếu OAN đúng những ca làm đủ quy trình (xuất kho trước, xuất hoá đơn
     * sau). Dùng lại đúng phép tách của post() để hai bước không lệch nhau.
     */
    private function canTruKho($item, array $items){
        $loai = $this->__part->loaiTheoId(array_column($items, 'part_id'));
        $tach = $this->tachTheoPhieuXuat($item, $items, $loai);
        $need = [];
        foreach ($items as $it){
            $pid = (int) $it['part_id'];
            if (!PartsModel::coKho($loai[$pid] ?? PartsModel::LOAI_PHU_TUNG)) continue;
            $kho = isset($tach[(int) $it['id']]['kho']) ? (float) $tach[(int) $it['id']]['kho'] : 0.0;
            if ($kho > 1e-9) $need[$pid] = ($need[$pid] ?? 0) + $kho;
        }
        return $need;
    }

    /**
     * CẢNH BÁO (không chặn) khi lưu nháp mà tồn không đủ — anh nhắn 16/12/2026.
     *
     * Vì sao cảnh báo chứ không chặn như phiếu xuất: hoá đơn NHÁP chưa trừ kho,
     * và phép tách phần đã xuất chỉ chạy được sau khi dòng đã có id. Chặn cứng
     * ở đây vừa thừa vừa dễ chặn oan. Ghi sổ vẫn chặn thật.
     */
    private function canhBaoThieuTon($id){
        $item = $this->__model->getDetail($id);
        if (empty($item) || (int) $item['status'] === 1) return;
        $wh = (int) ($item['warehouse_id'] ?? 0);
        if ($wh <= 0) return;

        $items = $this->__itemModel->getByInvoice($id);
        if (empty($items)) return;

        $thieu = $this->__stock->thieuTon($wh, $this->canTruKho($item, $items));
        if (!empty($thieu)){
            Session::flash('msgCanhBao', 'Tồn không đủ để xuất bán: ' . implode('; ', $thieu)
                . '. Vẫn lưu nháp được, nhưng bấm Ghi sổ sẽ bị chặn.');
        }
    }

    public function postEdit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if ((int) $item['status'] === 1){
            Session::flash('msgError', 'Hoá đơn đã ghi sổ — huỷ ghi sổ trước khi sửa.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $errors = $this->validateInput();
        if (!empty($errors)){ $this->flash($errors, 'edit/' . $id); return; }

        $f     = $this->__request->getFields();
        $lines = $this->buildLines();

        $this->__model->edit($this->headerData($f), $id);
        $this->syncTotals($id, $lines, $f);
        $this->canhBaoThieuTon($id);

        Session::flash('msg', 'Cập nhật ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** GHI SỔ: giá vốn + trừ tồn + doanh thu/thuế/giá vốn (KT-6) */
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
            Session::flash('msgError', 'Hoá đơn đã ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $items = $this->__itemModel->getByInvoice($id);
        if (empty($items)){
            Session::flash('msgError', 'Hoá đơn chưa có dòng hàng, không thể ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $wh = (int) $item['warehouse_id'];

        /* DỊCH VỤ không đi qua kho: "thay dầu" tồn luôn bằng 0, kiểm tồn nó là
           chặn mọi hoá đơn dịch vụ. Tách ra ngay từ đây rồi dùng chung $loai
           cho cả bước kiểm lẫn bước ghi sổ, để hai bước không lệch nhau. */
        $loai = $this->__part->loaiTheoId(array_column($items, 'part_id'));

        /* HÀNG ĐÃ XUẤT QUA PHIẾU XUẤT CỦA ĐƠN BÁN (khách 30/11/2026: đơn bán chốt
           xong lập được nhiều phiếu xuất kho). Phiếu xuất ghi sổ đã TRỪ KHO phần
           đó; hoá đơn trừ thêm là trừ hai lần. Mỗi dòng tách làm hai:
             'phieu' — lấy từ phần đã xuất: không đụng kho, giá vốn lấy của phiếu;
             'kho'   — phần còn lại: trừ kho + giá vốn bình quân như cũ.
           Báo cáo lãi gộp đọc giá vốn từ HOÁ ĐƠN, nên phần 'phieu' vẫn phải mang
           giá vốn vào đây — chỉ là không sinh thẻ kho. Hoá đơn không lập từ đơn
           bán (hay đơn chưa có phiếu xuất ghi sổ) thì 'phieu' = 0: y như trước. */
        $tach = $this->tachTheoPhieuXuat($item, $items, $loai);

        // Hoá đơn để trống kho nhưng lại có hàng thật -> không biết trừ ở đâu.
        // Xảy ra khi hoá đơn lập lúc chỉ có dịch vụ, sau đó thêm dòng hàng vào.
        $canKho = false;
        foreach ($items as $it){
            if (PartsModel::coKho($loai[(int) $it['part_id']] ?? PartsModel::LOAI_PHU_TUNG)
                && $tach[(int) $it['id']]['kho'] > 1e-9){ $canKho = true; break; }
        }
        if ($canKho && $wh <= 0){
            Session::flash('msgError', 'Hoá đơn có hàng hoá nên phải chọn kho xuất trước khi ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        // Chặn nếu tồn không đủ — chỉ phần THỰC SỰ phải trừ kho
        $need  = [];
        foreach ($items as $it){
            $pid = (int) $it['part_id'];
            if (!PartsModel::coKho($loai[$pid] ?? PartsModel::LOAI_PHU_TUNG)) continue;
            if ($tach[(int) $it['id']]['kho'] <= 1e-9) continue;          // đã xuất qua phiếu
            $need[$pid] = ($need[$pid] ?? 0) + $tach[(int) $it['id']]['kho'];
        }
        $thieu = $this->__stock->thieuTon($wh, $need);
        if (!empty($thieu)){
            Session::flash('msgError', 'Tồn không đủ để xuất bán: ' . implode('; ', $thieu));
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $date = $item['invoice_date'];
        $no   = $item['invoice_no'];

        // Chặn ghi sổ lùi ngày — báo trước cho tử tế, engine cũng chặn lần nữa.
        $lui = $this->__stock->kiemLuiNgay($wh, array_keys($need), $date, $this->__part);
        if (!empty($lui)){
            Session::flash('msgError', 'Hoá đơn đề ngày cũ hơn phát sinh đã có, sẽ làm sai tồn đầu kỳ của báo cáo: ' . implode('; ', $lui));
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $this->__model->transaction(function($db) use ($id, $item, $items, $wh, $date, $no, $loai, $tach){
            /* THUẾ GTGT ĐẦU RA (Có 3331 — báo cáo đọc `tax_amount`) = TỔNG THUẾ
               TỪNG DÒNG (khách 25/11/2026). Bản cũ tính lại thuế suất đầu phiếu
               x tổng ngay lúc ghi sổ: hoá đơn có dòng 8% lẫn 10% sẽ ghi sai thuế.
               $items đã qua vat_dong_phieu_cu(): hoá đơn lập trước khi có VAT
               dòng vẫn ra đúng thuế đầu phiếu của nó. */
            $subtotal = 0.0; $cost = 0.0; $tax = 0.0;
            foreach ($items as $it){
                $pid = (int) $it['part_id'];
                $tax += (float) (isset($it['tax_amount']) ? $it['tax_amount'] : 0);

                // Dịch vụ: không trừ kho, không sinh thẻ kho. Giá vốn = 0 —
                // công thợ chưa được theo dõi ở đâu cả, ghi bừa một con số vào
                // đây là làm sai lãi gộp. Doanh thu vẫn ghi nhận đầy đủ.
                if (!PartsModel::coKho($loai[$pid] ?? PartsModel::LOAI_PHU_TUNG)){
                    $this->__itemModel->setCost((int) $it['id'], 0, 0);
                    $subtotal += (float) $it['amount'];
                    continue;
                }

                $t = $tach[(int) $it['id']];
                $costAmt = round($t['phieu'] * $t['gia_phieu'], 2);
                if ($t['kho'] > 1e-9){
                    $avg = $this->__stock->applyOut($wh, $pid, $t['kho'],
                        self::DOC_TYPE, $id, $no, $date, $it['note']);
                    $costAmt += round($t['kho'] * $avg, 2);
                }
                $sl = (float) $it['quantity'];
                $this->__itemModel->setCost((int) $it['id'], $sl > 0 ? round($costAmt / $sl, 2) : 0, $costAmt);
                $subtotal += (float) $it['amount'];
                $cost     += $costAmt;
            }
            $total = $subtotal + $tax;

            $this->__model->edit(['status' => 1, 'subtotal' => $subtotal, 'tax_amount' => $tax,
                'total_amount' => $total, 'cost_amount' => $cost], $id);
        });

        Session::flash('msg', 'Đã ghi sổ ' . $no . ' — trừ tồn kho & ghi nhận giá vốn.');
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
            Session::flash('msgError', 'Hoá đơn chưa ghi sổ.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $items = $this->__itemModel->getByInvoice($id);
        $wh = (int) $item['warehouse_id'];

        $blocked = [];
        foreach ($items as $it){
            if (!$this->__stock->isLastMovement($wh, (int) $it['part_id'], self::DOC_TYPE, $id)){
                $blocked[] = $it['part_code'] . ' - ' . $it['part_name'];
            }
        }
        if (!empty($blocked)){
            Session::flash('msgError', 'Không huỷ được: đã có nhập/xuất sau hoá đơn này ở — ' . implode('; ', $blocked)
                . '. Huỷ các phiếu sau trước.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $loaiHuy = $this->__part->loaiTheoId(array_column($items, 'part_id'));
        $this->__model->transaction(function($db) use ($id, $items, $wh, $loaiHuy){
            foreach ($items as $it){
                $pid = (int) $it['part_id'];

                // Dịch vụ lúc ghi sổ không sinh thẻ kho nên cũng không có gì để
                // đảo. Gọi reverseDoc cho nó là tự đẻ ra một dòng `stocks` với
                // số lượng 0 — rác trong báo cáo tồn.
                /* Hàng đã xuất hết qua phiếu xuất của đơn bán thì lúc ghi sổ hoá
                   đơn KHÔNG sinh thẻ kho (xem post()) — không có gì để đảo. */
                if (PartsModel::coKho($loaiHuy[$pid] ?? PartsModel::LOAI_PHU_TUNG)
                    && $this->__stock->coThe($wh, $pid, self::DOC_TYPE, $id)){
                    $this->__stock->reverseDoc($wh, $pid, self::DOC_TYPE, $id);
                }
                $this->__itemModel->setCost((int) $it['id'], 0, 0);
            }
            $this->__model->edit(['status' => 0, 'cost_amount' => 0], $id);
        });

        Session::flash('msg', 'Đã huỷ ghi sổ ' . $item['invoice_no'] . ' — hoàn tồn kho.');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    // ===== HĐĐT nội bộ (ký hiệu/số HĐ + xuất XML, KHÔNG nối nhà cung cấp) =====

    /** Phát hành HĐĐT: gán ký hiệu/mẫu số/số HĐ + đánh dấu đã phát hành (chỉ khi đã ghi sổ) */
    public function issueEinvoice($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/' . $this->routeBase . '/edit/' . $id)){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }
        if ((int) $item['status'] !== 1){
            Session::flash('msgError', 'Phải ghi sổ hoá đơn trước khi phát hành HĐĐT.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        if ($item['einvoice_status'] === 'issued'){
            Session::flash('msgError', 'Hoá đơn đã phát hành HĐĐT.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        $f      = $this->__request->getFields();
        $serial = !empty($f['einvoice_serial']) ? trim($f['einvoice_serial']) : $this->__settings->val('einvoice_serial', 'K' . date('y') . 'TTP');
        $form   = !empty($f['einvoice_form']) ? trim($f['einvoice_form']) : $this->__settings->val('einvoice_form', '1');
        $no     = !empty($f['einvoice_no']) ? trim($f['einvoice_no']) : $this->__model->nextEinvoiceNo();

        $this->__model->edit([
            'einvoice_status'    => 'issued',
            'einvoice_serial'    => $serial,
            'einvoice_form'      => $form,
            'einvoice_no'        => $no,
            'einvoice_issued_at' => date('Y-m-d H:i:s'),
        ], $id);
        Session::flash('msg', 'Đã phát hành HĐĐT số ' . $no . ' (ký hiệu ' . $serial . ').');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** Thu hồi HĐĐT (đưa về chưa phát hành) */
    public function revokeEinvoice($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/' . $this->routeBase . '/edit/' . $id)){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }
        $this->__model->edit([
            'einvoice_status'    => 'none',
            'einvoice_no'        => null,
            'einvoice_issued_at' => null,
        ], $id);
        Session::flash('msg', 'Đã thu hồi HĐĐT ' . $item['invoice_no'] . '.');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** Xuất XML HĐĐT để nộp phần mềm hoá đơn (tải file) */
    public function einvoiceXml($id){
        $item = $this->__model->getDetail($id);
        if (empty($item) || !route('admin/' . $this->routeBase . '/edit/' . $id)){
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if ($item['einvoice_status'] !== 'issued'){
            Session::flash('msgError', 'Hoá đơn chưa phát hành HĐĐT.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        $items = $this->__itemModel->getByInvoice($id);
        $xml   = $this->buildEinvoiceXml($item, $items);

        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="HDDT_' . preg_replace('/[^A-Za-z0-9_\-]/', '', $item['invoice_no']) . '.xml"');
        echo $xml;
        exit;
    }

    /** Dựng XML HĐĐT (cấu trúc TĐiệp/HĐon tham khảo TT78/NĐ123 — nộp phần mềm HĐĐT) */
    private function buildEinvoiceXml($item, $items){
        $x = function($v){ return htmlspecialchars((string) $v, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        /* Người bán là GARA LẬP HOÁ ĐƠN — mỗi gara một mã số thuế. In tên / MST
           của Tân Phát lên hoá đơn điện tử của gara khác là hoá đơn sai người bán. */
        $dv = cau_hinh_in_an(!empty($item['garage_id']) ? (int) $item['garage_id'] : null);
        $sellerName = !empty($dv['site_name']) ? $dv['site_name'] : 'CÔNG TY TÂN PHÁT';
        $sellerTax  = isset($dv['tax_code']) ? (string) $dv['tax_code'] : '';
        $sellerAddr = isset($dv['address']) ? (string) $dv['address'] : '';
        $sellerTel  = isset($dv['hotline']) ? (string) $dv['hotline'] : '';
        $buyerName  = !empty($item['customer_name']) ? $item['customer_name'] : 'Khách lẻ';

        /* THUẾ SUẤT THEO TỪNG DÒNG (khách 25/11/2026): mỗi <HHDVu> mang <TSuat> +
           <TThue> của chính nó; phần tổng có thêm bảng tổng hợp theo từng mức
           (<THTTLTSuat>). Tổng thuế đầu hoá đơn đã là tổng thuế dòng (syncTotals /
           post), nên phần tổng khớp với cộng các dòng. */
        $lines = '';
        $stt = 0;
        foreach ($items as $it){
            $stt++;
            $disc = (float) ($it['discount_percent'] ?? 0);
            $rate = isset($it['vat_rate']) ? (float) $it['vat_rate'] : (float) $item['vat_rate'];
            $thue = isset($it['tax_amount']) ? (float) $it['tax_amount'] : thue_dong($it['amount'], $rate);
            $lines .= '      <HHDVu>' . "\n"
                . '        <STT>' . $stt . '</STT>' . "\n"
                . '        <THHDVu>' . $x($it['part_name']) . '</THHDVu>' . "\n"
                . '        <MHHDVu>' . $x($it['part_code']) . '</MHHDVu>' . "\n"
                . '        <DVTinh>' . $x(!empty($it['unit_name']) ? $it['unit_name'] : '') . '</DVTinh>' . "\n"
                . '        <SLuong>' . (float) $it['quantity'] . '</SLuong>' . "\n"
                . '        <DGia>' . (float) $it['unit_price'] . '</DGia>' . "\n"
                . '        <TLCKhau>' . $disc . '</TLCKhau>' . "\n"
                . '        <ThTien>' . (float) $it['amount'] . '</ThTien>' . "\n"
                . '        <TSuat>' . $x(vat_chu($rate)) . '</TSuat>' . "\n"
                . '        <TThue>' . $thue . '</TThue>' . "\n"
                . '      </HHDVu>' . "\n";
        }

        $mucThue = muc_thue_theo_dong($items, $item['vat_rate']);
        $tongHop = '';
        foreach ($mucThue as $m){
            $tongHop .= '          <LTSuat>' . "\n"
                . '            <TSuat>' . $x(vat_chu($m['rate'])) . '</TSuat>' . "\n"
                . '            <ThTien>' . (float) $m['tien'] . '</ThTien>' . "\n"
                . '            <TThue>' . (float) $m['thue'] . '</TThue>' . "\n"
                . '          </LTSuat>' . "\n";
        }
        /* <TSuat> ở phần tổng giữ như cũ khi cả hoá đơn chung MỘT mức; nhiều mức
           thì không có một con số chung nào đúng — xem bảng tổng hợp. */
        $tSuatChung = count($mucThue) === 1 ? reset($mucThue)['rate']
                    : (count($mucThue) === 0 ? (float) $item['vat_rate'] : null);

        $subtotal = (float) $item['subtotal'];
        $tax      = (float) $item['tax_amount'];
        $total    = (float) $item['total_amount'];

        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<HDon>' . "\n";
        $xml .= '  <DLHDon>' . "\n";
        $xml .= '    <TTChung>' . "\n";
        $xml .= '      <KHMSHDon>' . $x($item['einvoice_form']) . '</KHMSHDon>' . "\n";
        $xml .= '      <KHHDon>' . $x($item['einvoice_serial']) . '</KHHDon>' . "\n";
        $xml .= '      <SHDon>' . $x($item['einvoice_no']) . '</SHDon>' . "\n";
        $xml .= '      <NLap>' . $x($item['invoice_date']) . '</NLap>' . "\n";
        $xml .= '      <DVTTe>VND</DVTTe>' . "\n";
        $xml .= '    </TTChung>' . "\n";
        $xml .= '    <NDHDon>' . "\n";
        $xml .= '      <NBan>' . "\n";
        $xml .= '        <Ten>' . $x($sellerName) . '</Ten>' . "\n";
        $xml .= '        <MST>' . $x($sellerTax) . '</MST>' . "\n";
        $xml .= '        <DChi>' . $x($sellerAddr) . '</DChi>' . "\n";
        $xml .= '        <DThoai>' . $x($sellerTel) . '</DThoai>' . "\n";
        $xml .= '      </NBan>' . "\n";
        $xml .= '      <NMua>' . "\n";
        $xml .= '        <Ten>' . $x($buyerName) . '</Ten>' . "\n";
        $xml .= '      </NMua>' . "\n";
        $xml .= '      <DSHHDVu>' . "\n" . $lines . '      </DSHHDVu>' . "\n";
        $xml .= '      <TToan>' . "\n";
        $xml .= '        <THTTLTSuat>' . "\n" . $tongHop . '        </THTTLTSuat>' . "\n";
        $xml .= '        <TgTCThue>' . $subtotal . '</TgTCThue>' . "\n";
        $xml .= '        <TgTThue>' . $tax . '</TgTThue>' . "\n";
        if ($tSuatChung !== null) $xml .= '        <TSuat>' . $x(vat_chu($tSuatChung)) . '</TSuat>' . "\n";
        $xml .= '        <TgTTTBSo>' . $total . '</TgTTTBSo>' . "\n";
        $xml .= '      </TToan>' . "\n";
        $xml .= '    </NDHDon>' . "\n";
        $xml .= '  </DLHDon>' . "\n";
        $xml .= '</HDon>' . "\n";
        return $xml;
    }

    /**
     * BIỂU MẪU IN — mở trên trình duyệt để in / lưu PDF, hoặc ?word=1 để tải .doc.
     * Dùng chung mẫu với báo giá: app/views/admin/print/chung-tu.php
     */
    public function inAn($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $f      = $this->__request->getFields();
        $laWord = !empty($f['word']);

        $khach = !empty($item['customer_id']) ? $this->__partner->getDetail((int) $item['customer_id']) : null;
        if (empty($khach) && !empty($item['customer_name'])) $khach = ['name' => $item['customer_name']];

        $ct = [
            'loai'         => 'HOÁ ĐƠN BÁN HÀNG',
            'so'           => $item['invoice_no'],
            'ngay'         => $item['invoice_date'],
            'hieuLuc'      => null,
            'ghiChu'       => $item['note'],
            // Xe của phiếu — in ngay dưới số chứng từ
            'bienSo'       => isset($item['bien_so']) ? $item['bien_so'] : null,
            'soKm'         => isset($item['so_km']) ? $item['so_km'] : null,
            'subtotal'     => $item['subtotal'],
            'vatRate'      => $item['vat_rate'],
            'tax'          => $item['tax_amount'],
            'total'        => $item['total_amount'],
            // Hoá đơn là chứng từ đòi tiền -> in kèm số tài khoản để khách chuyển khoản
            'hienNganHang' => true,
            'nhanKy'       => ['NGƯỜI MUA HÀNG', 'ĐẠI DIỆN BÊN BÁN'],
            /* Chỉ tự bật hộp thoại In khi tới từ nút "In / Lưu PDF" (?in=1).
               Mở thẳng /print/<id> thì chỉ xem — dán link cho người khác mà
               nó tự nhảy hộp thoại in là khó chịu, và không kịp soát lại
               chứng từ trước khi in. */
            'tuMoHopIn'    => !$laWord && !empty($f['in']),
        ];

        if ($laWord) header_word($item['invoice_no']);

        // Đầu phiếu in thông tin của GARA LẬP HOÁ ĐƠN, không phải của Tân Phát
        in_chung_tu($ct, $khach, $this->__itemModel->getByInvoice($id),
            cau_hinh_in_an(!empty($item['garage_id']) ? (int) $item['garage_id'] : null),
            _WEB_URL . '/admin/' . $this->routeBase . '/print/' . (int) $id . '?word=1',
            $laWord);
    }

    /**
     * LINK THANH TOÁN — nút "Gửi" ở danh sách hoá đơn. Anh yêu cầu 18/11/2026:
     * "cho anh cái nút gửi link qrcode luôn không phải vào in".
     *
     * Trả JSON: link công khai /thanh-toan/<mã>, tin nhắn soạn sẵn, số điện thoại
     * khách (cho nút Zalo / SMS) và chuỗi QR để hộp thoại vẽ mã to.
     *
     * getDetail() lọc theo gara đang làm việc: gara khác gõ id hoá đơn của nhau
     * thì 404, không sinh mã, không lộ mã. Gara chưa khai tài khoản thì TỪ CHỐI
     * tạo link — gửi cho khách một trang chẳng có gì để chuyển khoản chỉ làm
     * khách gọi lại hỏi.
     */
    public function linkThanhToan($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){ $this->jsonLoi('Không tìm thấy hoá đơn', 404); return; }

        $cf = cau_hinh_in_an(!empty($item['garage_id']) ? (int) $item['garage_id'] : null);
        $qr = \App\core\VietQr::choHoaDon($cf, $item['total_amount'], $item['invoice_no']);
        if ($qr === null){
            $this->jsonLoi(empty($cf['bank_bin']) || empty($cf['bank_account'])
                ? 'Công ty chưa khai tài khoản ngân hàng. Vào Hệ thống › Cấu hình, chọn ngân hàng và nhập số tài khoản rồi gửi lại.'
                : 'Hoá đơn không còn số tiền nào phải trả.', 409);
            return;
        }

        $ma = $this->__model->maThanhToan((int) $id);
        if ($ma === null){ $this->jsonLoi('Không tạo được link thanh toán, thử lại.', 500); return; }

        $link  = _WEB_URL . '/thanh-toan/' . $ma;
        $ngay  = date_create((string) $item['invoice_date']);
        $tenGara = !empty($cf['site_name']) ? $cf['site_name'] : 'Công ty';
        $tin = $tenGara . ' gửi anh/chị hoá đơn ' . $item['invoice_no']
             . ($ngay ? ' ngày ' . $ngay->format('d/m/Y') : '')
             . ', số tiền ' . number_format((float) $qr['so_tien'], 0, ',', '.') . ' đ.'
             . ' Mở link để quét mã QR chuyển khoản: ' . $link;

        $sdt = '';
        if (!empty($item['customer_id'])){
            $kh = $this->__partner->getDetail((int) $item['customer_id']);
            if (!empty($kh['phone'])) $sdt = preg_replace('~[^0-9+]~', '', (string) $kh['phone']);
        }

        $this->json([
            'link'     => $link,
            'so'       => $item['invoice_no'],
            'soTien'   => (int) $qr['so_tien'],
            'tinNhan'  => $tin,
            'sdt'      => $sdt,
            'tenKhach' => !empty($item['customer_full']) ? $item['customer_full']
                        : (!empty($item['customer_name']) ? $item['customer_name'] : ''),
            'qr'       => $qr,
        ]);
    }

    public function delete($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if ((int) $item['status'] === 1){
            Session::flash('msgError', 'Hoá đơn đã ghi sổ — huỷ ghi sổ trước khi xoá.');
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        $this->__model->remove($id);
        Session::flash('msg', 'Xoá ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== Helper =====

    /**
     * KHÔNG còn ghi customer_name và note: hai ô đó đã bỏ khỏi form (04/08/2026).
     *
     * Phải bỏ khỏi ĐÂY chứ không chỉ bỏ ô ngoài giao diện — hàm này dùng chung
     * cho cả thêm lẫn sửa, ô không còn thì $f rỗng, để nguyên là mỗi lần sửa
     * một hoá đơn cũ sẽ XOÁ TRẮNG tên khách vãng lai và ghi chú đã lưu.
     *
     * Cột trong CSDL giữ nguyên. Hoá đơn tạo từ đơn hàng web vẫn được gán
     * customer_name (xem Orders::invoice) nên chỗ đó không mất tên khách.
     */
    private function headerData($f){
        // Xe + biển số + số km: một chỗ duy nhất cho mọi chứng từ (xem lien_ket_xe)
        $xe = lien_ket_xe($f);

        return [
            'customer_id'   => $this->customerId(),
            // NULL khi hoá đơn toàn dịch vụ — không gán bừa một kho để rồi
            // báo cáo kho nhìn như có phát sinh ở đó.
            'warehouse_id'  => !empty($f['warehouse_id']) ? (int) $f['warehouse_id'] : null,
            'invoice_date'  => $f['invoice_date'],
            // "VAT mặc định cho dòng" — chỉ nhận mức trong muc_vat() (25/11/2026)
            'vat_rate'      => $this->vatMacDinh($f),

            /* Xe của phiếu — để trống được (bán lẻ phụ tùng qua quầy).
               `vehicle_id` nối vào bản ghi xe: lịch sử xe lấy theo mã xe, nên
               xe đổi biển số vẫn còn đủ chứng từ cũ. */
            'bien_so'       => $xe['bien_so'],
            'bien_so_chuan' => $xe['bien_so_chuan'],
            'so_km'         => $xe['so_km'],
            'vehicle_id'    => $xe['vehicle_id'],
        ];
    }

    /**
     * THUẾ = TỔNG THUẾ TỪNG DÒNG (khách 25/11/2026), đọc lại từ CSDL sau khi ghi
     * dòng — không tin tổng JS gửi lên, không nhân thuế suất đầu phiếu với tổng.
     */
    private function syncTotals($id, $lines, $f){
        $subtotal = $this->__itemModel->syncForInvoice($id, $lines, $this->vatMacDinh($f));
        $tax      = $this->__itemModel->tongThue($id);
        $this->__model->edit(['subtotal' => $subtotal, 'tax_amount' => $tax,
            'total_amount' => $subtotal + $tax], $id);
    }

    /** VAT mặc định cho dòng — mức trong muc_vat(), số khác (POST tự soạn) thành 0 */
    private function vatMacDinh($f){
        $v = vat_hop_le(isset($f['vat_rate']) ? $f['vat_rate'] : null);
        return $v !== null ? $v : 0.0;
    }

    /**
     * Thuế suất từng dòng: dòng chọn gì lấy đó; không chọn / chọn số ngoài danh
     * sách thì lấy VAT XUẤT riêng của mặt hàng, chưa khai thì mặc định đầu phiếu.
     */
    private function ganVat(array $lines){
        if (empty($lines)) return $lines;
        $macDinh = $this->vatMacDinh($this->__request->getFields());
        $cuaHang = $this->__part->vatTheoHang(array_column($lines, 'part_id'), 'vat_out');
        foreach ($lines as $i => $l){
            $lines[$i]['vat_rate'] = vat_cho_dong($l['vat_gui'],
                isset($cuaHang[(int) $l['part_id']]) ? $cuaHang[(int) $l['part_id']] : null, $macDinh);
            unset($lines[$i]['vat_gui']);
        }
        return $lines;
    }

    private function customerId(){
        $f = $this->__request->getFields();
        $id = !empty($f['customer_id']) ? (int) $f['customer_id'] : 0;
        if ($id <= 0) return null;
        return !empty($this->__partner->getDetail($id)) ? $id : null;
    }

    private function validateInput(){
        $f = $this->__request->getFields();
        $errors = [];
        $lines = $this->buildLines();

        /* Kho xuất chỉ BẮT BUỘC khi hoá đơn có hàng thật.
           Hoá đơn toàn dịch vụ ("thay dầu", "bảo dưỡng") không xuất gì khỏi kho
           cả — bắt chọn kho là bắt điền một thông tin vô nghĩa, và người dùng
           sẽ chọn đại một kho rồi số liệu kho nhìn như có phát sinh. */
        $whId = !empty($f['warehouse_id']) ? (int) $f['warehouse_id'] : 0;
        if ($this->coHangCanKho($lines)){
            if ($whId <= 0 || empty($this->__warehouse->getDetail($whId))){
                $errors['warehouse_id'] = 'Hoá đơn có hàng hoá nên phải chọn kho xuất';
            }
        } elseif ($whId > 0 && empty($this->__warehouse->getDetail($whId))){
            $errors['warehouse_id'] = 'Kho không hợp lệ';
        }

        if (empty($f['invoice_date'])) $errors['invoice_date'] = 'Chọn ngày hoá đơn';
        if (empty($lines)) $errors['lines'] = 'Hoá đơn phải có ít nhất 1 dòng hàng';

        // Mặt hàng phải thuộc kho tổng hoặc danh mục riêng CỦA GARA NÀY
        $ids  = array_values(array_unique(array_map('intval', array_column($lines, 'part_id'))));
        $lech = array_diff($ids, $this->__part->dungDuoc($ids));
        if (!empty($lech)) $errors['lines'] = 'Có mặt hàng không thuộc kho tổng hay hàng riêng của công ty — chọn lại dòng hàng';
        return $errors;
    }

    /** Hoá đơn có ít nhất một dòng đi qua kho (tức không phải toàn dịch vụ) */
    private function coHangCanKho($lines){
        if (empty($lines)) return false;

        $loai = $this->__part->loaiTheoId(array_column($lines, 'part_id'));
        foreach ($lines as $ln){
            if (PartsModel::coKho($loai[(int) $ln['part_id']] ?? PartsModel::LOAI_PHU_TUNG)) return true;
        }
        return false;
    }

    /**
     * Dòng hoá đơn gộp từ CẢ HAI tab: Hàng hoá (line_*) và Dịch vụ (sv_*).
     *
     * Xuống CSDL vẫn là `sales_invoice_items` chung một bảng, phân biệt nhau
     * bằng `parts.item_type` — nên bước ghi sổ (trừ kho, tính giá vốn) không
     * phải biết gì về tab.
     *
     * Tên ô của hai bảng phải KHÁC nhau (line_ / sv_): dùng chung một tên thì
     * thứ tự phần tử phụ thuộc thứ tự DOM, đổi chỗ tab một cái là số lượng
     * nhảy sang mặt hàng khác mà chẳng có lỗi nào báo.
     */
    private function buildLines(){
        return $this->ganVat(array_merge($this->docDong('line_'), $this->docDong('sv_')));
    }

    /** Đọc một bảng dòng hàng theo tiền tố tên ô ('line_' hoặc 'sv_') */
    private function docDong($tienTo){
        $f   = $this->__request->getFields();
        $lay = function($ten) use ($f, $tienTo){
            $k = $tienTo . $ten;
            return isset($f[$k]) && is_array($f[$k]) ? $f[$k] : [];
        };

        $parts  = $lay('part');
        $qtys   = $lay('qty');
        $prices = $lay('price');
        $discs  = $lay('disc');
        $notes  = $lay('note');
        $vats   = $lay('vat');

        $lines = [];
        foreach ($parts as $i => $p){
            $partId = (int) $p;
            $qty    = $this->parseNum(isset($qtys[$i]) ? $qtys[$i] : 0);
            $price  = $this->parseMoney(isset($prices[$i]) ? $prices[$i] : 0);
            if ($partId <= 0 || $qty <= 0) continue;
            $lines[] = ['part_id' => $partId, 'quantity' => $qty, 'unit_price' => $price,
                        'discount_percent' => $this->parseRate(isset($discs[$i]) ? $discs[$i] : 0),
                        'note' => isset($notes[$i]) ? trim($notes[$i]) : '',
                        // thuế suất THÔ người dùng chọn — ganVat() mới quyết định
                        'vat_gui' => isset($vats[$i]) ? $vats[$i] : null];
        }
        return $lines;
    }

    /**
     * Tách mỗi dòng hàng có kho: phần đã xuất qua phiếu xuất (ĐÃ GHI SỔ) của đơn
     * bán gốc và phần còn phải trừ kho. Lấy dần theo thứ tự dòng — cùng mặt hàng
     * hai dòng thì dòng trước lấy trước.
     * @return array [item_id => ['phieu' => sl, 'kho' => sl, 'gia_phieu' => giá vốn đơn vị của phiếu]]
     */
    private function tachTheoPhieuXuat($item, array $items, array $loai){
        $daXuat = !empty($item['quotation_id'])
            ? $this->model('GoodsIssuesModel')->daXuatTheoDon((int) $item['quotation_id'], true) : [];
        $con = [];
        foreach ($daXuat as $pid => $r) $con[$pid] = $r['sl'];

        $ra = [];
        foreach ($items as $it){
            $pid = (int) $it['part_id'];
            $sl  = (float) $it['quantity'];
            $lay = 0.0;
            if (PartsModel::coKho($loai[$pid] ?? PartsModel::LOAI_PHU_TUNG) && !empty($con[$pid])){
                $lay = min($sl, max(0.0, $con[$pid]));
                $con[$pid] -= $lay;
            }
            $gia = (!empty($daXuat[$pid]) && $daXuat[$pid]['sl'] > 0) ? $daXuat[$pid]['gv'] / $daXuat[$pid]['sl'] : 0.0;
            $ra[(int) $it['id']] = ['phieu' => $lay, 'kho' => max(0.0, $sl - $lay), 'gia_phieu' => $gia];
        }
        return $ra;
    }

    private function fmtQty($n){ return rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.'); }
    private function parseNum($val){
        $s = preg_replace('/[^\d.]/', '', str_replace(',', '.', (string) $val));
        return $s === '' ? 0 : (float) $s;
    }
    private function parseMoney($val){
        $d = preg_replace('/[^\d]/', '', (string) $val);
        return $d === '' ? 0 : (float) $d;
    }
    private function parseRate($val){
        $s = preg_replace('/[^\d.]/', '', str_replace(',', '.', (string) $val));
        return $s === '' ? 0.0 : (float) $s;
    }

    private function flash($errors, $back){
        Session::flash('errors', $errors);
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
        $this->__response->redirect('admin/' . $this->routeBase . '/' . $back);
    }
}
