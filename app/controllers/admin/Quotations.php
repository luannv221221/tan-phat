<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * BÁN HÀNG — Báo giá. Chỉ đề xuất giá (không tác động tồn/kế toán).
 * Có trạng thái nháp/đã gửi/chấp nhận/từ chối; báo giá "chấp nhận" chuyển thành hoá đơn.
 */
class Quotations extends Controller {

    private $__data = [];
    private $__model, $__itemModel, $__partner, $__part, $__invoice, $__warehouse, $__gara, $__request, $__response;

    private $routeBase = 'quotations';
    private $labelOne  = 'đơn bán';
    private $labelMany = 'Đơn bán';
    private $viewDir   = 'admin/quotations';

    function __construct(){
        $this->__model     = $this->model('QuotationsModel');
        $this->__itemModel = $this->model('QuotationItemsModel');
        $this->__partner   = $this->model('PartnersModel');
        $this->__part      = $this->model('PartsModel');
        $this->__invoice   = $this->model('SalesInvoicesModel');
        $this->__warehouse = $this->model('WarehousesModel');
        $this->__gara      = $this->model('GaragesModel');
        $this->__request   = new Request();
        $this->__response  = new Response();
    }

    private function baseData(){
        $this->__data['content']['routeBase'] = $this->routeBase;
        $this->__data['content']['labelOne']  = $this->labelOne;
        $this->__data['content']['statuses']  = QuotationsModel::$statuses;
    }

    /**
     * Dữ liệu cho form: khách, và mặt hàng theo HAI NGUỒN.
     *
     *   partsTong  Danh mục tổng — hàng chung, giá gốc
     *   partsGara  Danh mục của gara — hàng riêng + hàng tổng gara đã chọn,
     *              giá đã áp bảng giá riêng
     *   parts      HỢP của hai cái trên, dùng để tra tên mặt hàng
     *
     * VÌ SAO `parts` PHẢI LÀ HỢP CHỨ KHÔNG PHẢI RIÊNG DANH MỤC TỔNG
     * Màn Sửa báo giá dựng ô chọn từ `parts`. Một phiếu đã có hàng riêng của
     * gara mà danh sách chỉ có hàng tổng thì mở phiếu ra ô chọn TRỐNG, bấm Lưu
     * một cái là bay mất dòng đó — không có lỗi nào báo.
     *
     * @param int|null $garageId Gara của phiếu (khi sửa) — mặc định gara đang chọn.
     *                           Sửa phiếu của chi nhánh khác thì phải lấy danh mục
     *                           của CHI NHÁNH ĐÓ, không phải của người đang mở.
     */
    private function formData($garageId = null){
        if ($garageId === null) $garageId = gara_hien_tai_id();
        $garageId = (int) $garageId;

        $tong = $this->__part->theoNguon(PartsModel::NGUON_TONG);
        $gara = $garageId > 0 ? $this->__part->theoNguon(PartsModel::NGUON_GARA, $garageId) : [];

        $c = &$this->__data['content'];
        $c['partners']         = $this->__partner->getActive();
        $c['partsTong']        = $tong;
        $c['partsGara']        = $gara;
        $c['parts']            = $this->hopNhatHang($tong, $gara);
        /* Tồn kho để cảnh báo ngay khi gõ số lượng (16/12/2026) */
        $c['tonKho']           = $this->model('StocksModel')->mapTonTheoKho();
        $c['garaCuaPhieu']     = $garageId > 0 ? $this->__gara->getDetail($garageId) : null;
        $c['partnerDiscounts'] = $this->__partner->groupDiscountMap();
        /* GIÁ BÁN THEO LOẠI KHÁCH — khách chốt 11/11/2026 ("giá khách lẻ" trên
           bảng đơn hàng trong sơ đồ). Chọn khách xong thì đơn giá từng dòng
           lấy theo nhóm của khách đó; vẫn gõ đè được ("giá bán tùy chỉnh").
           Mặt hàng chưa có trong bảng giá thì giữ nguyên giá niêm yết. */
        $c['partnerGroups'] = $this->__partner->nhomCuaKhach();

        /* ĐỌC BẢNG GIÁ CỦA ĐÚNG GARA MANG PHIẾU, không phải gara đang bấm.
           Danh mục hàng ngay trên đã lấy theo $garageId (theoNguon NGUON_GARA),
           nên giá cũng phải theo gara đó — nếu không thì mở phiếu của gara A
           ra sửa lại thấy giá của gara B. Chuyện này có thật khi Tân Phát mở
           phiếu của một gara ra xem. trongGara() trả gara cũ về trong finally
           nên không có đường nào quên tắt. */
        $giaModel = $this->model('PartPricesModel');
        $c['giaTheoNhom'] = $garageId > 0
            ? PartPricesModel::trongGara($garageId, function () use ($giaModel){ return $giaModel->mapMoiNhom(); })
            : $giaModel->mapMoiNhom();
        /* Hang bao hiem cho o chon "bao hiem tra" (tai lieu 14/10/2026). */
        $c['insurers']         = $this->model('InsurersModel')->getActive();
    }

    /**
     * Gộp hai danh sách theo id. Bản của GARA thắng khi trùng — nó mang giá đã
     * áp bảng giá riêng, còn bản tổng mang giá gốc.
     */
    private function hopNhatHang(array $tong, array $gara){
        $map = [];
        foreach ($tong as $r) $map[(int) $r['id']] = $r;
        foreach ($gara as $r) $map[(int) $r['id']] = $r;
        return array_values($map);
    }

    /* ==================================================================
     * CHÉP TỪ BÁO GIÁ CŨ
     *
     * Gara hay lặp lại đúng một đơn: chi nhánh mới mở đặt y hệt chi nhánh cũ,
     * hoặc khách cũ đặt lại combo bảo dưỡng. Gõ lại từng dòng là việc thừa.
     *
     * Hai endpoint trả JSON, form gọi bằng fetch nên không phải tải lại trang
     * và không mất những gì đang gõ dở ở phần đầu phiếu.
     * ================================================================== */

    /** Danh sách báo giá để chọn. ?customer_id= để đẩy đơn của khách đó lên đầu. */
    public function copyList(){
        if (!route('admin/' . $this->routeBase . '/add')){ $this->jsonLoi('Không có quyền', 403); return; }

        $f   = $this->__request->getFields();
        $kh  = !empty($f['customer_id']) ? (int) $f['customer_id'] : 0;
        $ds  = $this->__model->danhSachDeChep($kh, 50);

        $ra = [];
        foreach ($ds ?: [] as $q){
            $ra[] = [
                'id'       => (int) $q['id'],
                'quote_no' => $q['quote_no'],
                'ngay'     => !empty($q['quote_date']) ? date('d/m/Y', strtotime($q['quote_date'])) : '',
                'khach'    => $q['khach'] !== '' ? $q['khach'] : '—',
                'so_dong'  => (int) $q['so_dong'],
                'tong'     => (float) $q['total_amount'],
                'cua_khach_nay' => ((int) $q['uu_tien'] === 0 && $kh > 0),
            ];
        }
        $this->json(['items' => $ra]);
    }

    /** Dòng hàng của một báo giá, đã tách sẵn theo tab Hàng hoá / Dịch vụ. */
    public function copyLines($id){
        if (!route('admin/' . $this->routeBase . '/add')){ $this->jsonLoi('Không có quyền', 403); return; }

        $bg = $this->__model->getDetail($id);
        if (empty($bg)){ $this->jsonLoi('Không tìm thấy đơn bán', 404); return; }

        $dong    = $this->__itemModel->dongDeChep($id);
        $tongGoc = $this->__itemModel->demDong($id);

        $hang = $dichvu = [];
        $boQuaNgungBan = 0;

        foreach ($dong ?: [] as $d){
            // Mặt hàng đã ngừng kinh doanh: bỏ ngay ở đây thay vì để tới lúc
            // lưu mới báo lỗi.
            if ((int) $d['con_ban'] !== 1){ $boQuaNgungBan++; continue; }

            $row = [
                'part_id'  => (int) $d['part_id'],
                'qty'      => rtrim(rtrim(number_format((float) $d['quantity'], 3, '.', ''), '0'), '.'),
                'gia_cu'   => (int) $d['unit_price'],
                'gia_moi'  => (int) $d['gia_bay_gio'],
                'disc'     => (float) $d['discount_percent'],
                // Thuế suất của dòng chép y nguyên, như chiết khấu (25/11/2026)
                'vat'      => vat_so($d['vat_rate']),
                'note'     => (string) $d['note'],
                'ten'      => $d['part_code'] . ' - ' . $d['part_name'],
            ];

            if ($d['item_type'] === PartsModel::LOAI_DICH_VU) $dichvu[] = $row;
            else                                              $hang[]   = $row;
        }

        // Chênh lệch = số dòng có mặt hàng đã bị XOÁ hẳn khỏi bảng `parts`
        $daXoa = max(0, $tongGoc - count($dong ?: []));

        $this->json([
            'quote_no'    => $bg['quote_no'],
            'customer_id' => (int) $bg['customer_id'],
            'vat_rate'    => (float) $bg['vat_rate'],
            'hang'        => $hang,
            'dichvu'      => $dichvu,
            'bo_qua'      => ['da_xoa' => $daXoa, 'ngung_ban' => $boQuaNgungBan],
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
        $status = isset($f['status']) && isset(QuotationsModel::$statuses[$f['status']]) ? $f['status'] : '';
        $from   = isset($f['from']) ? trim($f['from']) : '';
        $to     = isset($f['to'])   ? trim($f['to'])   : '';
        /* Lọc theo ĐỐI TƯỢNG — anh nhắn 16/12/2026. */
        $partner = isset($f['partner']) ? (int) $f['partner'] : 0;

        $dataList = (array) $this->__model->getLists($status, $from, $to, $partner);

        $this->__data['content']['page_name']    = $this->labelMany;
        $this->__data['content']['dataList']     = $dataList;
        /* Báo giá nào đã thành hoá đơn — MỘT truy vấn cho cả trang, để danh
           sách hiện đúng "Chuyển" hay "đã thành HD-xxx" mà không phải mở từng
           phiếu ra mới biết. */
        $this->__data['content']['hoaDonTheoBaoGia'] =
            $this->__invoice->theoNhieuBaoGia(array_column($dataList, 'id'));
        $this->__data['content']['filterPartner'] = $partner;
        $this->__data['content']['partnerDs']     = $this->__partner->getActiveTheoLoai('customer');
        $this->__data['content']['filterStatus'] = $status;
        $this->__data['content']['filterFrom']   = $from;
        $this->__data['content']['filterTo']     = $to;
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

        /* `garage_id` chỉ ghi lúc LẬP, không ghi lúc sửa: phiếu thuộc về chi
           nhánh đã lập ra nó. Nhét vào headerData() (dùng chung cho cả sửa) thì
           người chi nhánh khác mở phiếu ra sửa một chữ là phiếu đổi chủ. */
        $id = $this->__model->add(array_merge($this->headerData($f), [
            'quote_no'   => $this->__model->nextNo(),
            'status'     => 'draft',
            'created_by' => Session::get('dataUser'),
            'garage_id'  => gara_hien_tai_id(),
            /* Gắn vào phiếu tiếp nhận CHỈ khi lập, như `garage_id`: sửa phiếu
               về sau không được làm chứng từ rơi khỏi lần vào xưởng của nó. */
            'reception_id' => lien_ket_xe($f)['reception_id'],
        ]));

        $this->syncTotals($id, $lines, $f);
        $this->canhBaoThieuTon($id);

        Session::flash('msg', 'Đã lập ' . $this->labelOne . ' (nháp).');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    public function edit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $this->__data['sub_content'] = $this->viewDir . '/edit';
        $this->__data['page_title']  = 'Đơn bán ' . $item['quote_no'];

        $this->baseData();
        /* Lấy danh mục của gara ĐÃ LẬP phiếu, không phải của người đang mở.
           Ngược lại thì mở phiếu chi nhánh khác ra, hàng riêng của họ không có
           trong danh sách nên ô chọn trống — bấm Lưu là bay mất dòng. */
        $this->formData(!empty($item['garage_id']) ? (int) $item['garage_id'] : null);
        $this->__data['content']['page_name'] = 'Đơn bán ' . $item['quote_no'];
        $this->__data['content']['item']      = $item;
        $this->__data['content']['items']     = $this->__itemModel->getByQuotation($id);
        /* Hàng đang nằm trên phiếu luôn có trong ô chọn — công ty đã tắt "dùng
           chung dữ liệu từ tổng" mở phiếu cũ có hàng kho tổng ra vẫn còn dòng. */
        $this->__data['content']['parts'] = $this->__part->kemHangCuaPhieu(
            $this->__data['content']['parts'], array_column($this->__data['content']['items'], 'part_id'));
        /* Hoá đơn đã sinh ra từ phiếu này (nếu có) — nút "Chuyển" đổi thành
           đường dẫn sang hoá đơn đó. */
        $this->__data['content']['hoaDon']    = $this->__invoice->theoBaoGia($id);
        /* XUẤT KHO THEO ĐƠN (khách 30/11/2026): các phiếu xuất đã lập từ đơn này
           + từng mặt hàng đặt / đã xuất / còn lại — nút "Phiếu xuất kho" chỉ mời
           bấm khi còn hàng chưa xuất. */
        $GI = $this->model('GoodsIssuesModel');
        $this->__data['content']['phieuXuat'] = $GI->theoDonBan($id);
        $this->__data['content']['conLai']    = $GI->conLaiTheoDon($id, (array) $this->__data['content']['items']);
        /* THU TIỀN THEO ĐƠN (mẫu EMB anh gửi 10/12/2026, migration 000130):
           các phiếu thu gắn với đơn + tổng đã thu (chỉ phiếu hiệu lực). */
        $AV = $this->model('AccVouchersModel');
        $this->__data['content']['phieuThu']  = $AV->theoDonBan($id);
        /* "Đã thu" = tiền ĐÃ VÀO SỔ (phiếu đã ghi sổ). Tiền của phiếu còn nháp
           hiện riêng ở dòng "đang chờ ghi sổ" — nó đã giữ chỗ của đơn nhưng
           chưa phải tiền trong sổ, gộp vào một con số thì kế toán đọc sai. */
        $this->__data['content']['daThu']     = $AV->daThuTheoDon($id);
        $this->__data['content']['choGhiSo']  = max(0.0,
            $AV->daThuTheoDon($id, null, true) - $AV->daThuTheoDon($id));
        $this->__data['content']['msg']       = Session::flash('msg');
        /* THIẾU DÒNG NÀY thì mọi lỗi của convert() / setStatus() bị nuốt im
           lặng: view có khối hiện $msgError, nhưng biến chưa bao giờ tới. */
        $this->__data['content']['msgError']  = Session::flash('msgError');
        $this->__data['content']['msgCanhBao'] = Session::flash('msgCanhBao');
        $this->__data['content']['errors']    = Session::flash('errors');
        $this->__data['content']['old']       = Session::flash('old');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    /**
     * CẢNH BÁO (không chặn) khi đơn bán có mặt hàng vượt tồn — anh nhắn 16/12/2026.
     *
     * KHÔNG chặn cứng như phiếu xuất: gara hay chốt đơn trước rồi mới gọi hàng
     * về, và đơn bán không trừ kho. Nhưng im lặng thì nhân viên chốt xong mới
     * vỡ ở khâu lập phiếu xuất — lúc đó khách đã ký đơn rồi.
     *
     * Đơn bán không gắn kho nên đo theo KHO MẶC ĐỊNH, đúng cái mà nút "Phiếu
     * xuất kho" của đơn sẽ dùng.
     */
    private function canhBaoThieuTon($id){
        $wh = $this->__warehouse->getDefault();
        if (empty($wh)) return;

        $items = $this->__itemModel->getByQuotation($id);
        if (empty($items)) return;

        $need = [];
        foreach ($items as $it){
            $pid = (int) $it['part_id'];
            if ($pid > 0) $need[$pid] = ($need[$pid] ?? 0) + (float) $it['quantity'];
        }
        /* thieuTon() tự bỏ dịch vụ, nên dòng công thợ không bị kêu oan. */
        $thieu = $this->model('StocksModel')->thieuTon((int) $wh['id'], $need);
        if (!empty($thieu)){
            Session::flash('msgCanhBao', 'Kho ' . $wh['name'] . ' chưa đủ hàng: ' . implode('; ', $thieu)
                . '. Vẫn chốt đơn được, nhưng phải nhập hàng về trước khi lập phiếu xuất kho.');
        }
    }

    public function postEdit($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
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

    /** Đổi trạng thái: sent / accepted / rejected / draft */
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
        if (!isset(QuotationsModel::$statuses[$st])){
            Session::flash('msgError', 'Trạng thái không hợp lệ');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        /* ĐƠN ĐÃ CÓ CHỨNG TỪ THÌ KHÔNG LÙI KHỎI "CHẤP NHẬN" (mẫu EMB: ô chọn
           trạng thái khoá các lựa chọn khác). Hàng đã giao / tiền đã thu theo
           đơn mà đơn lại thành "Nháp" hay "Từ chối" là sổ sách nói hai điều
           ngược nhau. Muốn lùi thì huỷ / xoá chứng từ trước. */
        if ($st !== 'accepted' && isset($item['status']) && $item['status'] === 'accepted'){
            $ct = $this->chungTuCuaDon($id);
            if (!empty($ct)){
                Session::flash('msgError', 'Đơn bán ' . $item['quote_no'] . ' đã có ' . implode(', ', $ct)
                    . ' — giữ trạng thái "Chấp nhận". Muốn đổi thì huỷ / xoá các chứng từ đó trước.');
                $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
            }
        }
        $this->__model->edit(['status' => $st], $id);
        Session::flash('msg', 'Đã chuyển trạng thái: ' . QuotationsModel::$statuses[$st]);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    /** Chuyển báo giá -> hoá đơn bán (nháp), copy dòng + giá + thuế */
    public function convert($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/sales-invoices/add')){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }

        /* CHỐT 1 — ĐÃ CHUYỂN RỒI THÌ KHÔNG TẠO THÊM.
         * Bấm hai lần (hoặc bấm rồi quay lại trang) trước đây sinh HAI hoá đơn
         * cùng nội dung; ghi sổ cả hai là trừ tồn hai lần và doanh thu đếm đôi.
         * Không báo lỗi suông mà đưa thẳng sang hoá đơn đã có — đó là thứ
         * người bấm đang muốn tìm. */
        $daCo = $this->__invoice->theoBaoGia($id);
        if (!empty($daCo)){
            Session::flash('msgError', 'Đơn bán ' . $item['quote_no'] . ' đã chuyển thành hoá đơn '
                . $daCo['invoice_no'] . ' — đây là hoá đơn đó, không tạo thêm cái mới.');
            $this->__response->redirect('admin/sales-invoices/edit/' . (int) $daCo['id']); return;
        }

        /* CHỐT 2 — KHÁCH ĐÃ TỪ CHỐI THÌ KHÔNG XUẤT HOÁ ĐƠN.
         * Nháp và Đã gửi vẫn cho chuyển: khách đứng tại quầy đồng ý bằng
         * miệng là chuyện thường, bắt bấm "Chấp nhận" trước chỉ thêm một bước.
         * Nhưng "Từ chối" là đã có người ghi nhận khách không mua. */
        if (isset($item['status']) && $item['status'] === 'rejected'){
            Session::flash('msgError', 'Đơn bán này khách đã TỪ CHỐI, không xuất hoá đơn được. '
                . 'Nếu khách đổi ý thì chuyển trạng thái sang "Chấp nhận" trước.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $items = $this->__itemModel->getByQuotation($id);
        if (empty($items)){
            Session::flash('msgError', 'Đơn bán chưa có dòng hàng.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        $wh = $this->__warehouse->getDefault();
        if (empty($wh)){
            Session::flash('msgError', 'Chưa có kho nào để xuất hàng.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }

        $invItem = $this->model('SalesInvoiceItemsModel');
        $invId = $this->__invoice->add([
            'invoice_no'    => $this->__invoice->nextNo(),
            'customer_id'   => $item['customer_id'] !== null ? (int) $item['customer_id'] : null,
            'customer_name' => $item['customer_name'],
            'warehouse_id'  => (int) $wh['id'],
            'quotation_id'  => (int) $id,
            'invoice_date'  => date('Y-m-d'),
            'vat_rate'      => (float) $item['vat_rate'],
            'subtotal'      => 0, 'tax_amount' => 0, 'total_amount' => 0, 'cost_amount' => 0,
            'status'        => 0,
            'note'          => 'Từ đơn bán ' . $item['quote_no'],
            'created_by'    => Session::get('dataUser'),
            /* Xe phải đi theo sang hoá đơn. Không chép thì báo giá ghi rõ xe
               nào, mà hoá đơn — thứ khách thực sự cầm về — lại trống trơn. */
            'bien_so'       => isset($item['bien_so']) ? $item['bien_so'] : null,
            'bien_so_chuan' => isset($item['bien_so_chuan']) ? $item['bien_so_chuan'] : null,
            'so_km'         => isset($item['so_km']) ? $item['so_km'] : null,
            // Hoá đơn cùng xe, cùng lần vào xưởng với báo giá (1 xe nhiều phiếu)
            'vehicle_id'    => !empty($item['vehicle_id']) ? (int) $item['vehicle_id'] : null,
            'reception_id'  => !empty($item['reception_id']) ? (int) $item['reception_id'] : null,
        ]);
        $lines = [];
        foreach ($items as $it){
            /* VAT TỪNG DÒNG đi theo sang hoá đơn (25/11/2026) — khách đồng ý
               báo giá với thuế nào thì hoá đơn mang đúng thuế đó. */
            $lines[] = ['part_id' => (int) $it['part_id'], 'quantity' => (float) $it['quantity'],
                        'unit_price' => (float) $it['unit_price'],
                        'discount_percent' => (float) ($it['discount_percent'] ?? 0), 'note' => $it['note'],
                        'vat_rate' => isset($it['vat_rate']) ? $it['vat_rate'] : null];
        }
        $subtotal = $invItem->syncForInvoice($invId, $lines, $item['vat_rate']);
        $tax = $invItem->tongThue($invId);
        $this->__invoice->edit(['subtotal' => $subtotal, 'tax_amount' => $tax,
            'total_amount' => $subtotal + $tax], $invId);

        Session::flash('msg', 'Đã tạo hoá đơn nháp từ đơn bán ' . $item['quote_no']);
        $this->__response->redirect('admin/sales-invoices/edit/' . $invId);
    }

    /**
     * LẬP PHIẾU XUẤT KHO THEO ĐƠN BÁN (khách 30/11/2026, file Tracking sheet
     * tracking2 mục 3: "Từ đơn bán sau khi chốt tạo được nhiều phiếu xuất kho,
     * hết trên đơn thì thôi").
     *
     * Mỗi lần bấm lập MỘT phiếu xuất NHÁP mang đúng phần CÒN LẠI của đơn (chỉ
     * hàng có kho — dịch vụ không qua kho), rồi đưa sang phiếu đó để sửa số
     * lượng nếu chỉ giao một phần. Giống "Chuyển thành hoá đơn": tạo nháp rồi
     * mở ra, người dùng kiểm rồi mới ghi sổ.
     *
     * Ba chốt:
     *   - đơn phải đã CHỐT (trạng thái "Chấp nhận") — đúng chữ khách: "sau khi chốt";
     *   - hoá đơn của đơn đã ghi sổ thì thôi: hoá đơn đã trừ kho phần còn lại;
     *   - hết phần còn lại thì không lập phiếu rỗng.
     * Quyền: việc này TẠO PHIẾU XUẤT, nên hỏi quyền THÊM ở màn phiếu xuất — quyền
     * xem đơn bán (cái RoleMiddleware kiểm cho đường dẫn này) là chưa đủ.
     */
    public function xuatKho($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        if (!route('admin/goods-issues/add')){
            $this->__response->redirect('admin/khong-co-quyen'); return;
        }
        $quay = 'admin/' . $this->routeBase . '/edit/' . $id;

        if (!isset($item['status']) || $item['status'] !== 'accepted'){
            Session::flash('msgError', 'Đơn bán ' . $item['quote_no'] . ' chưa chốt — bấm "Chấp nhận" trước rồi mới lập phiếu xuất kho.');
            $this->__response->redirect($quay); return;
        }
        $hd = $this->__invoice->theoBaoGia($id);
        if (!empty($hd) && (int) $hd['status'] === 1){
            Session::flash('msgError', 'Hoá đơn ' . $hd['invoice_no'] . ' của đơn này đã ghi sổ — hoá đơn đã trừ kho phần chưa xuất, '
                . 'không lập thêm phiếu xuất. Cần xuất thêm thì huỷ ghi sổ hoá đơn trước.');
            $this->__response->redirect($quay); return;
        }

        $GI     = $this->model('GoodsIssuesModel');
        $conLai = $GI->conLaiTheoDon($id, (array) $this->__itemModel->getByQuotation($id));
        $lines  = [];
        foreach ($conLai as $pid => $r){
            if ($r['con'] > 0) $lines[] = ['part_id' => (int) $pid, 'quantity' => $r['con'], 'note' => ''];
        }
        if (empty($lines)){
            Session::flash('msgError', empty($conLai)
                ? 'Đơn bán ' . $item['quote_no'] . ' không có hàng hoá cần xuất kho (chỉ có dịch vụ).'
                : 'Đơn bán ' . $item['quote_no'] . ' đã xuất đủ hàng (tính cả phiếu nháp) — không lập thêm phiếu. '
                  . 'Phiếu nháp không dùng nữa thì xoá đi để giải phóng số lượng.');
            $this->__response->redirect($quay); return;
        }
        $wh = $this->__warehouse->getDefault();
        if (empty($wh)){
            Session::flash('msgError', 'Chưa có kho nào để xuất hàng.');
            $this->__response->redirect($quay); return;
        }

        $soPhieu = $GI->nextNo();
        $pxId = $GI->add([
            'issue_no'     => $soPhieu,
            'issue_type'   => 'xuat_ban',
            'warehouse_id' => (int) $wh['id'],
            'partner_id'   => $item['customer_id'] !== null ? (int) $item['customer_id'] : null,
            'partner_name' => !empty($item['customer_name']) ? $item['customer_name'] : null,
            'dt_loai'      => 'partner',
            'quotation_id' => (int) $id,
            'issue_date'   => date('Y-m-d'),
            'reason'       => 'Xuất kho theo đơn bán ' . $item['quote_no'],
            'total_amount' => 0,
            'status'       => 0,
        ]);
        $this->model('GoodsIssueItemsModel')->syncForIssue($pxId, $lines);

        Session::flash('msg', 'Đã lập phiếu xuất nháp ' . $soPhieu . ' theo đơn bán ' . $item['quote_no']
            . ' với số lượng còn lại. Chỉ giao một phần thì sửa số lượng rồi Lưu, sau đó bấm "Ghi sổ".');
        $this->__response->redirect('admin/goods-issues/edit/' . $pxId);
    }

    /**
     * BIỂU MẪU IN — mở trên trình duyệt để in / lưu PDF, hoặc ?word=1 để tải .doc.
     *
     * Cùng một mẫu cho cả hai đường ra, xem app/views/admin/print/chung-tu.php.
     */
    public function inAn($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $f       = $this->__request->getFields();
        $laWord  = !empty($f['word']);
        /* ?excel=1 tải báo giá Excel (hãng bảo hiểm nhận Excel); ?lenh=1 là
           LỆNH SỬA CHỮA giao xưởng — cùng số, cùng việc, không giá (mẫu khách
           gửi 15/12/2026). ?lenh=1&excel=1 = lệnh bản Excel. */
        $laExcel = !empty($f['excel']);
        $laLenh  = !empty($f['lenh']);

        $khach = !empty($item['customer_id']) ? $this->__partner->getDetail((int) $item['customer_id']) : null;
        // Khách vãng lai không có dòng trong `partners`, chỉ còn cái tên trên phiếu
        if (empty($khach) && !empty($item['customer_name'])) $khach = ['name' => $item['customer_name']];

        /* Tên hãng bảo hiểm lấy từ danh mục chứ không chốt vào phiếu: hãng
           đổi tên thì báo giá cũ in ra tên mới, mà đây là báo giá — chưa phải
           chứng từ ghi sổ nên không cần đóng băng như số tiền. */
        $hang = !empty($item['insurer_id'])
              ? $this->model('InsurersModel')->getDetail((int) $item['insurer_id'])
              : null;

        $ct = [
            'loai'         => 'ĐƠN BÁN HÀNG',
            'so'           => $item['quote_no'],
            'ngay'         => $item['quote_date'],
            'hieuLuc'      => $item['valid_until'],
            // Xe của phiếu — in ngay dưới số chứng từ
            'bienSo'       => isset($item['bien_so']) ? $item['bien_so'] : null,
            'soKm'         => isset($item['so_km']) ? $item['so_km'] : null,
            'ghiChu'       => $item['note'],
            'subtotal'     => $item['subtotal'],
            'vatRate'      => $item['vat_rate'],
            'tax'          => $item['tax_amount'],
            'total'        => $item['total_amount'],
            /* Bảo hiểm trả — in ra thì mẫu tự tách thêm dòng "khách hàng phải
               trả"; báo giá không qua bảo hiểm thì cả hai dòng không in. */
            'baoHiem'      => isset($item['bao_hiem_tra']) ? $item['bao_hiem_tra'] : 0,
            'baoHiemTen'   => !empty($hang) ? $hang['name'] : null,
            // Báo giá chưa phải đòi tiền nên không in số tài khoản
            'hienNganHang' => false,
            'nhanKy'       => ['KHÁCH HÀNG', 'ĐẠI DIỆN BÊN BÁN'],
            /* Chỉ tự bật hộp thoại In khi tới từ nút "In / Lưu PDF" (?in=1).
               Mở thẳng /print/<id> thì chỉ xem — dán link cho người khác mà
               nó tự nhảy hộp thoại in là khó chịu, và không kịp soát lại
               chứng từ trước khi in. */
            'tuMoHopIn'    => !$laWord && !$laExcel && !empty($f['in']),
            /* "Loại xe" của mẫu báo giá / lệnh: hãng + model + năm của xe trên
               đơn. Đơn cũ chưa gắn xe thì tra theo biển số. */
            'loaiXe'       => $this->loaiXeCuaDon($item),
        ];

        $dong = $this->__itemModel->getByQuotation($id);
        // Đầu phiếu in thông tin của GARA LẬP PHIẾU, không phải của Tân Phát
        $caiDat = cau_hinh_in_an(!empty($item['garage_id']) ? (int) $item['garage_id'] : null);
        $urlIn  = _WEB_URL . '/admin/' . $this->routeBase . '/print/' . (int) $id;

        if ($laExcel){
            $file = $laLenh ? \App\core\ExcelSuaChua::lenh($ct, $khach, $dong, $caiDat)
                            : \App\core\ExcelSuaChua::baoGia($ct, $khach, $dong, $caiDat);
            header_excel(($laLenh ? 'Lenh-sua-chua-' : 'Bao-gia-') . $item['quote_no']);
            echo $file;
            return;
        }
        if ($laLenh){
            in_lenh_sua_chua($ct, $khach, $dong, $caiDat, $urlIn . '?lenh=1&excel=1');
            return;
        }

        if ($laWord) header_word($item['quote_no']);
        in_chung_tu($ct, $khach, $dong, $caiDat, $urlIn . '?word=1', $laWord);
    }

    public function delete($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }
        /* Đơn đã xuất kho thì xoá đơn là để phiếu xuất mồ côi: không còn biết
           hàng giao theo đơn nào, hoá đơn sau cũng không trừ đúng phần đã xuất. */
        $px = $this->model('GoodsIssuesModel')->theoDonBan($id);
        if (!empty($px)){
            Session::flash('msgError', 'Đơn bán ' . $item['quote_no'] . ' đã có ' . count($px)
                . ' phiếu xuất kho (' . implode(', ', array_column($px, 'issue_no')) . ') — xoá / huỷ các phiếu đó trước.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        /* Cùng lý do với phiếu thu theo đơn (000130): phiếu thu không xoá được,
           xoá đơn là để phiếu thu trỏ vào một đơn không còn. Phiếu đã huỷ thì
           không chặn — không thế đơn có phiếu huỷ sẽ không bao giờ xoá được. */
        if ($this->model('AccVouchersModel')->daThuTheoDon($id, null, true) > 0){
            Session::flash('msgError', 'Đơn bán ' . $item['quote_no'] . ' đã có phiếu thu tiền theo đơn — huỷ các phiếu thu đó trước.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id); return;
        }
        $this->__model->remove($id);
        Session::flash('msg', 'Xoá ' . $this->labelOne . ' thành công');
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== Helper =====

    /** "KIA Cerato 2019" của xe trên đơn — '' nếu đơn không có xe */
    private function loaiXeCuaDon(array $item){
        $xeModel = $this->model('VehiclesModel');
        $xe = !empty($item['vehicle_id']) ? $xeModel->getDetail((int) $item['vehicle_id']) : null;
        if (empty($xe) && !empty($item['bien_so'])){
            $tim = $xeModel->theoBienSo($item['bien_so']);
            if (!empty($tim['id'])) $xe = $xeModel->getDetail((int) $tim['id']);
        }
        return !empty($xe) ? \VehiclesModel::tenXe($xe) : '';
    }

    /**
     * Chứng từ đang bám vào đơn (để chặn lùi trạng thái): phiếu xuất (kể cả
     * nháp) và phiếu thu HIỆU LỰC. Trả danh sách mô tả ngắn, rỗng = không có.
     */
    private function chungTuCuaDon($id){
        $ct = [];
        $px = $this->model('GoodsIssuesModel')->theoDonBan($id);
        if (!empty($px)) $ct[] = count($px) . ' phiếu xuất kho';
        $soPt = 0;
        foreach ((array) $this->model('AccVouchersModel')->theoDonBan($id) as $p){
            if ((int) $p['status'] === 1) $soPt++;
        }
        if ($soPt > 0) $ct[] = $soPt . ' phiếu thu';
        return $ct;
    }

    /**
     * KHÔNG còn ghi customer_name và note: hai ô đó đã bỏ khỏi form (04/08/2026).
     *
     * Quan trọng là phải bỏ khỏi ĐÂY chứ không chỉ bỏ ô ngoài giao diện. Hàm
     * này dùng chung cho cả thêm lẫn sửa; ô không còn thì $f không có giá trị,
     * để nguyên hai dòng cũ là mỗi lần sửa một phiếu cũ sẽ XOÁ TRẮNG tên khách
     * vãng lai và ghi chú đã lưu trước đây.
     *
     * Cột trong CSDL giữ nguyên — dữ liệu cũ còn đó, màn hình danh sách vẫn đọc.
     */
    private function headerData($f){
        // Xe + biển số + số km: một chỗ duy nhất cho mọi chứng từ (xem lien_ket_xe)
        $xe = lien_ket_xe($f);

        return [
            'customer_id'   => $this->customerId(),
            'quote_date'    => $f['quote_date'],
            'valid_until'   => !empty($f['valid_until']) ? $f['valid_until'] : null,
            // "VAT mặc định cho dòng" — chỉ nhận mức trong muc_vat() (25/11/2026)
            'vat_rate'      => $this->vatMacDinh($f),

            /* Xe của phiếu. Cả ba để trống được — bán lẻ phụ tùng qua quầy thì
               không có xe nào cả. `vehicle_id` nối vào bản ghi xe để lịch sử
               của xe không phải ghép bằng chuỗi biển số. */
            'bien_so'       => $xe['bien_so'],
            'bien_so_chuan' => $xe['bien_so_chuan'],
            'so_km'         => $xe['so_km'],
            'vehicle_id'    => $xe['vehicle_id'],

            /* BAO HIEM (tai lieu 14/10/2026). Chi luu so BAO HIEM TRA;
               "khach tra" = tong cong - cot nay, tinh ra luc hien thi.
               Luu ca hai la hai nguon su that cho cung mot con so: sua dong
               hang lam tong doi ma "khach tra" da luu thi dung yen. */
            'insurer_id'    => $this->insurerId($f),
            'bao_hiem_tra'  => $this->parseTien(isset($f['bao_hiem_tra']) ? $f['bao_hiem_tra'] : 0),
        ];
    }

    /**
     * THUẾ = TỔNG THUẾ TỪNG DÒNG (khách 25/11/2026), đọc lại từ CSDL sau khi ghi
     * dòng — không tin tổng JS gửi lên, không nhân thuế suất đầu phiếu với tổng.
     */
    private function syncTotals($id, $lines, $f){
        $subtotal = $this->__itemModel->syncForQuotation($id, $lines, $this->vatMacDinh($f));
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

    /**
     * Hang bao hiem: phai la dong gara dang lam viec THAY DUOC, khong thi null.
     * Nhan id nguyen van tu form la gara gan bao gia vao hang noi bo cua gara
     * khac — va danh muc bao hiem la chung-va-rieng nen chuyen do xay ra duoc.
     */
    private function insurerId($f){
        $id = !empty($f['insurer_id']) ? (int) $f['insurer_id'] : 0;
        if ($id <= 0) return null;
        return !empty($this->model('InsurersModel')->getDetail($id)) ? $id : null;
    }

    /** "1.500.000" -> 1500000. O tien tren form la type=number nhung POST thi tu soan duoc. */
    private function parseTien($v){
        $d = preg_replace('/[^\d]/', '', (string) $v);
        return $d === '' ? 0.0 : (float) $d;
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
        if (empty($f['quote_date'])) $errors['quote_date'] = 'Chọn ngày đơn bán';
        // "hàng hoá HOẶC dịch vụ": báo giá chỉ toàn dịch vụ (thay dầu, rửa xe)
        // là hoàn toàn hợp lệ với một gara.
        $lines = $this->buildLines();
        if (empty($lines)) $errors['lines'] = 'Đơn bán phải có ít nhất 1 dòng hàng hoá hoặc dịch vụ';

        /* Mặt hàng phải thuộc kho tổng hoặc danh mục riêng CỦA GARA NÀY. Id hàng
           riêng của gara khác gửi lên từ form thì lưu vào là in ra tên / mã hàng
           riêng của họ. */
        $ids  = array_values(array_unique(array_map('intval', array_column($lines, 'part_id'))));
        $lech = array_diff($ids, $this->__part->dungDuoc($ids));
        if (!empty($lech)) $errors['lines'] = 'Có mặt hàng không thuộc kho tổng hay hàng riêng của công ty — chọn lại dòng hàng';
        return $errors;
    }

    /**
     * Dòng báo giá gộp từ CẢ HAI tab: Hàng hoá (line_*) và Dịch vụ (sv_*).
     *
     * Hai tab là chuyện của giao diện — xuống CSDL vẫn là `quotation_items`
     * chung một bảng, phân biệt nhau bằng `parts.item_type`. Nhờ vậy tổng tiền,
     * thuế và bước "chuyển thành hoá đơn" không phải biết gì về tab.
     *
     * Tên ô của hai bảng phải KHÁC nhau (line_ / sv_). Dùng chung một tên thì
     * thứ tự phần tử phụ thuộc thứ tự DOM — chỉ cần đổi chỗ hai tab hoặc bọc
     * thêm một thẻ là số lượng lệch sang mặt hàng khác mà không báo lỗi gì.
     */
    private function buildLines(){
        return $this->ganVat(array_merge($this->docDong('line_'), $this->docDong('sv_')));
    }

    /** Đọc một bảng dòng hàng theo tiền tố tên ô ('line_' hoặc 'sv_') */
    private function docDong($tienTo){
        $f      = $this->__request->getFields();
        $lay    = function($ten) use ($f, $tienTo){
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
