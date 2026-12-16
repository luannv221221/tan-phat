<?php

use App\core\Controller;
use App\core\Request;
use App\core\Response;
use App\core\Session;

/**
 * ĐƠN MUA — tài liệu khách gửi 29/10/2026.
 *
 * "Giống phiếu nhập kho nhưng thêm trường serial (đơn mua, nhà cung cấp, sản
 * phẩm, số lượng), dựa vào số lượng sẽ cho phép thêm số serial tương ứng. Từ
 * phiếu mua hàng sẽ chuyển thành phiếu nhập kho (như vậy có 2 cách nhập kho đi
 * từ phiếu mua và cách thức hiện đang dùng)."
 *
 * VÒNG ĐỜI:
 *     Nháp  ──[Chốt]──>  Đã chốt  ──[Tạo phiếu nhập kho]──>  có phiếu nhập
 *
 * CHỈ CHỐT RỒI MỚI TẠO ĐƯỢC PHIẾU NHẬP, và chỉ tạo ĐÚNG MỘT LẦN: cột
 * `goods_receipt_id` vừa là dấu "đã nhập" vừa là đường lần sang phiếu nhập.
 * Không chốt chặn thì bấm hai lần là hai phiếu nhập, tồn kho cộng đôi.
 *
 * PHIẾU NHẬP SINH RA Ở TRẠNG THÁI NHÁP, không tự ghi sổ — cùng lý do với Đặt
 * hàng kho tổng: ghi sổ là lúc tồn thật sự đổi, phải do người ở kho bấm khi
 * hàng về tới nơi, không phải hệ quả ngầm của việc khai đơn mua.
 *
 * GIÁ — SỬA 31/10/2026. Bản đầu không có ô giá nào, theo tài liệu 29/10 ("không
 * cần giá nhập"). Khách xem màn hình rồi hỏi lại "đơn mua sao không có giá" —
 * đúng, vì không có tiền thì không duyệt được mua bao nhiêu, cũng không đối
 * chiếu được với chính tờ hoá đơn NCC dán ngay bên trên. Giờ có đơn giá +
 * thành tiền + tổng cộng (migration 000103).
 *
 * GIÁ KHÔNG BẮT BUỘC — NCC chưa báo giá lúc lập đơn là chuyện thường:
 *
 *     đơn giá > 0   ->  phiếu nhập lấy ĐÚNG giá đã khai trên đơn mua
 *     đơn giá = 0   ->  rơi về GIÁ NHẬP GẦN NHẤT (giaNhapGanNhat), như bản cũ
 *
 * Hai đường này để đơn lập trước 31/10 không đơn nào hỏng. Dù đi đường nào
 * thì người ở kho vẫn soát lại giá trên phiếu nhập trước khi ghi sổ.
 */
class Purchaseorders extends Controller {

    private $__data = [];
    private $__model, $__item, $__serial, $__partner, $__part, $__warehouse, $__receipt, $__receiptItem;
    private $__request, $__response;

    private $routeBase = 'purchase-orders';
    private $labelOne  = 'đơn mua';
    private $labelMany = 'Đơn mua';
    private $viewDir   = 'admin/purchase-orders';

    function __construct(){
        $this->__model       = $this->model('PurchaseOrdersModel');
        $this->__item        = $this->model('PurchaseOrderItemsModel');
        $this->__serial      = $this->model('PurchaseSerialsModel');
        $this->__partner     = $this->model('PartnersModel');
        $this->__part        = $this->model('PartsModel');
        $this->__warehouse   = $this->model('WarehousesModel');
        $this->__receipt     = $this->model('GoodsReceiptsModel');
        $this->__receiptItem = $this->model('GoodsReceiptItemsModel');
        $this->__request     = new Request();
        $this->__response    = new Response();
    }

    private function baseData(){
        $c = &$this->__data['content'];
        $c['routeBase'] = $this->routeBase;
        $c['labelOne']  = $this->labelOne;
        $c['trangThai'] = PurchaseOrdersModel::$trangThai;
        $c['msg']       = Session::flash('msg');
        $c['msgError']  = Session::flash('msgError');
        $c['errors']    = Session::flash('errors');
        $c['old']       = Session::flash('old');
    }

    /** Dữ liệu dùng chung cho form thêm / sửa */
    private function formData(){
        $c = &$this->__data['content'];
        $c['suppliers'] = $this->__partner->getActiveTheoLoai('supplier');
        $c['warehouses'] = $this->__warehouse->getActive();
        /* Chỉ hàng hoá, KHÔNG có dịch vụ: mua của nhà cung cấp là mua vật tư,
           còn "công thợ thay dầu" thì không ai đi mua rồi nhập kho. */
        $c['parts'] = $this->__part->theoNguon(PartsModel::NGUON_GARA, (int) gara_hien_tai_id(), true);
        if (empty($c['parts'])) $c['parts'] = $this->__part->theoNguon(PartsModel::NGUON_TONG, 0, true);
    }

    public function index(){
        $f = $this->__request->getFields();

        $this->__data['sub_content'] = $this->viewDir . '/lists';
        $this->__data['page_title']  = $this->labelMany;

        $this->baseData();
        $c = &$this->__data['content'];
        $c['page_name'] = $this->labelMany;
        /* 'partner': lọc theo đối tượng — anh nhắn 16/12/2026 "tìm theo đối
           tượng (khách, nhà cc..) là dùng nhiều nhất". */
        $c['loc']       = ['status' => isset($f['status']) ? $f['status'] : '',
                           'tu' => isset($f['tu']) ? $f['tu'] : '',
                           'den' => isset($f['den']) ? $f['den'] : '',
                           'partner' => isset($f['partner']) ? (int) $f['partner'] : 0];
        $c['dataList']  = $this->__model->getLists($c['loc']);
        $c['filterPartner'] = $c['loc']['partner'];
        $c['partnerDs']     = $this->__partner->getActiveTheoLoai('supplier');

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function add(){
        $this->__data['sub_content'] = $this->viewDir . '/add';
        $this->__data['page_title']  = 'Lập ' . $this->labelOne;

        $this->baseData();
        $this->formData();
        $c = &$this->__data['content'];
        $c['page_name'] = 'Lập ' . $this->labelOne;
        $c['nextNo']    = $this->__model->nextNo();
        $c['item']      = null;
        $c['lines']     = [];
        $c['serials']   = [];

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postAdd(){
        $f   = $this->__request->getFields();
        $loi = $this->kiemTra($f);
        if (!empty($loi)){ $this->flash($loi, 'add'); return; }

        $hd = $this->taiHoaDon($loi);
        if ($hd === null){ $this->flash($loi, 'add'); return; }

        $id = $this->__model->add([
            'po_no'        => $this->__model->nextNo(),
            'partner_id'   => (int) $f['partner_id'],
            'partner_name' => $this->tenNcc((int) $f['partner_id']),
            'order_date'   => $f['order_date'],
            'invoice_no'   => $this->oChu($f, 'invoice_no', 100),
            'invoice_url'  => $this->oChu($f, 'invoice_url', 500),
            'invoice_file' => $hd,
            'note'         => $this->oChu($f, 'note', 255),
            'status'       => 0,
            'created_by'   => nguoi_dang_nhap_id(),
        ]);

        $tuChoi = $this->ghiDongVaSerial($id, $f);
        $this->chotTong($id, $this->docVat($f));
        $this->bao('Đã lập ' . $this->labelOne . ' ' . $this->__model->getDetail($id)['po_no'], $tuChoi);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . $id);
    }

    public function edit($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        $this->__data['sub_content'] = $this->viewDir . '/edit';
        $this->__data['page_title']  = 'Đơn mua ' . $item['po_no'];

        $this->baseData();
        $this->formData();
        $c = &$this->__data['content'];
        $c['page_name'] = 'Đơn mua ' . $item['po_no'];
        $c['item']      = $item;
        $c['lines']     = $this->__item->getByPo($id);
        // Hàng đang nằm trên đơn luôn có trong ô chọn (công ty tắt dùng chung vẫn sửa được đơn cũ)
        $c['parts']     = $this->__part->kemHangCuaPhieu($c['parts'], array_column((array) $c['lines'], 'part_id'));
        $c['serials']   = $this->__serial->getByPo($id);

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postEdit($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;
        if (!$this->suaDuoc($item)) return;

        $f   = $this->__request->getFields();
        $loi = $this->kiemTra($f);
        if (!empty($loi)){ $this->flash($loi, 'edit/' . (int) $id); return; }

        $hd = $this->taiHoaDon($loi);
        if ($hd === null){ $this->flash($loi, 'edit/' . (int) $id); return; }

        $data = [
            'partner_id'   => (int) $f['partner_id'],
            'partner_name' => $this->tenNcc((int) $f['partner_id']),
            'order_date'   => $f['order_date'],
            'invoice_no'   => $this->oChu($f, 'invoice_no', 100),
            'invoice_url'  => $this->oChu($f, 'invoice_url', 500),
            'note'         => $this->oChu($f, 'note', 255),
        ];
        /* Chỉ ghi đè bản chụp hoá đơn khi THỰC SỰ có file mới — ghi đè vô điều
           kiện là mỗi lần sửa ghi chú lại xoá mất bản chụp đã tải lên. */
        if ($hd !== '') $data['invoice_file'] = $hd;

        $this->__model->edit($data, $id);
        $tuChoi = $this->ghiDongVaSerial($id, $f);
        $this->chotTong($id, $this->docVat($f));
        $this->bao('Đã lưu đơn mua ' . $item['po_no'], $tuChoi);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id);
    }

    /** Chốt đơn — chốt rồi mới tạo được phiếu nhập kho */
    public function chot($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        if ($this->__item->demTheoPo($id) === 0){
            Session::flash('msgError', 'Đơn chưa có dòng hàng nào — chốt một đơn trống thì không nhập kho được gì.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id); return;
        }

        $this->__model->edit(['status' => 1], $id);
        Session::flash('msg', 'Đã chốt đơn mua ' . $item['po_no'] . ' — giờ tạo được phiếu nhập kho.');
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id);
    }

    /** Mở lại đơn đã chốt để sửa — chưa tạo phiếu nhập thì còn mở lại được */
    public function moLai($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        if (!empty($item['goods_receipt_id'])){
            Session::flash('msgError', 'Đơn đã sinh phiếu nhập kho ' . $item['pnk_no']
                . ' nên không mở lại được. Muốn sửa thì xử lý ở phiếu nhập đó.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id); return;
        }

        $this->__model->edit(['status' => 0], $id);
        Session::flash('msg', 'Đã mở lại đơn mua ' . $item['po_no']);
        $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id);
    }

    /**
     * TẠO PHIẾU NHẬP KHO TỪ ĐƠN MUA — đường nhập kho thứ hai của hệ thống.
     *
     * Ba chốt, mỗi chốt chặn một kiểu hỏng:
     *   - phải CHỐT đơn trước: đơn còn nháp là còn sửa, nhập kho theo một bản
     *     chưa chốt thì sửa tiếp là lệch giữa hai chứng từ
     *   - chỉ tạo MỘT LẦN: `goods_receipt_id` còn trống mới cho tạo, không thì
     *     bấm hai lần là tồn kho cộng đôi
     *   - phải CHỌN KHO: phiếu nhập không có kho thì không biết hàng vào đâu
     *
     * Cả việc tạo phiếu + gắn ngược id vào đơn nằm trong MỘT giao dịch: tạo
     * được phiếu mà không gắn được id là lần sau bấm lại ra phiếu thứ hai.
     */
    public function taoPhieuNhap($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        if ((int) $item['status'] !== 1){
            Session::flash('msgError', 'Phải chốt đơn mua trước khi tạo phiếu nhập kho.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id); return;
        }
        if (!empty($item['goods_receipt_id'])){
            Session::flash('msgError', 'Đơn này đã sinh phiếu nhập kho ' . $item['pnk_no'] . ' rồi.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id); return;
        }

        $f    = $this->__request->getFields();
        $kho  = isset($f['warehouse_id']) ? (int) $f['warehouse_id'] : 0;
        $dsKho = $this->__warehouse->getActive();
        $hopLe = false;
        foreach ($dsKho as $k){ if ((int) $k['id'] === $kho) $hopLe = true; }
        if (!$hopLe){
            Session::flash('msgError', 'Chọn kho nhận hàng trước đã.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id); return;
        }

        $dong = $this->__item->getByPo($id);
        if (empty($dong)){
            Session::flash('msgError', 'Đơn không có dòng hàng nào.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $id); return;
        }

        $pnkId = 0;
        $pnkNo = '';
        $this->__model->transaction(function() use (&$pnkId, &$pnkNo, $item, $dong, $kho, $id){
            $pnkNo = $this->__receipt->nextNo();
            $tong  = 0.0;
            $rows  = [];
            foreach ($dong as $d){
                /* GIÁ TRÊN ĐƠN ĐI TRƯỚC. Người lập đơn gõ đúng giá NCC báo mà
                   phiếu nhập vẫn lấy giá lần trước thì họ gõ để làm gì. Để trống
                   (= 0) mới rơi về giá nhập gần nhất — đơn cũ đều đi đường này. */
                $gia = (float) (isset($d['unit_price']) ? $d['unit_price'] : 0);
                if ($gia <= 0) $gia = $this->__model->giaNhapGanNhat((int) $d['part_id']);

                /* ───────────────────────────────────────────────────────────
                 * CHIẾT KHẤU VÀO GIÁ VỐN, VAT THÌ KHÔNG.
                 * ───────────────────────────────────────────────────────────
                 * Giảm giá 10% là tiền thật trả cho hàng giảm đi, nên giá vốn
                 * phải đi theo — không trừ thì lãi gộp của mọi hoá đơn bán sau
                 * này bị tính thiếu.
                 *
                 * Thuế GTGT đầu vào thì ngược lại: là khoản ĐƯỢC KHẤU TRỪ,
                 * không phải giá trị hàng tồn. Cộng nó vào đây là thổi giá vốn
                 * lên 8–10% ở mọi mặt hàng — sai âm thầm, không dòng nào báo.
                 * Vì vậy $tong dưới đây là tiền CHƯA THUẾ, và `total_amount`
                 * của phiếu nhập cũng vậy. */
                $ck = (float) (isset($d['discount_percent']) ? $d['discount_percent'] : 0);
                $ck = max(0, min(100, $ck));
                $giaSauCk = round($gia * (1 - $ck / 100), 2);

                $tt  = round($giaSauCk * (float) $d['quantity'], 2);
                $tong += $tt;
                $rows[] = ['part_id' => (int) $d['part_id'], 'quantity' => (float) $d['quantity'],
                           'unit_cost' => $giaSauCk, 'amount' => $tt,
                           'note' => 'Đơn mua ' . $item['po_no']
                                   . ($ck > 0 ? ' (đã trừ chiết khấu ' . rtrim(rtrim(number_format($ck, 2, '.', ''), '0'), '.') . '%)' : '')];
            }

            $pnkId = (int) $this->__receipt->add([
                'receipt_no'   => $pnkNo,
                'receipt_type' => 'nhap_mua',
                'warehouse_id' => $kho,
                'partner_id'   => !empty($item['partner_id']) ? (int) $item['partner_id'] : null,
                'partner_name' => $item['partner_name'],
                'receipt_date' => date('Y-m-d'),
                'reason'       => 'Theo đơn mua ' . $item['po_no']
                                . (!empty($item['invoice_no']) ? ' — HĐ NCC ' . $item['invoice_no'] : ''),
                'total_amount' => $tong,
                /* NHÁP. Ghi sổ là lúc tồn thật sự đổi — người ở kho bấm khi
                   hàng về tới nơi, và đó cũng là lúc soát lại giá nhập. */
                'status'       => 0,
                'created_by'   => nguoi_dang_nhap_id(),
            ]);
            $this->__receiptItem->syncForReceipt($pnkId, $rows);

            $this->__model->edit(['goods_receipt_id' => $pnkId], $id);
        });

        Session::flash('msg', 'Đã tạo phiếu nhập kho ' . $pnkNo . ' từ đơn mua ' . $item['po_no']
            . '. Dòng đã khai đơn giá thì lấy đúng giá đó, dòng để trống lấy theo lần nhập '
            . 'gần nhất — soát lại rồi ghi sổ ở màn Phiếu nhập kho.');
        $this->__response->redirect('admin/goods-receipts/edit/' . $pnkId);
    }

    public function delete($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        if (!empty($item['goods_receipt_id'])){
            Session::flash('msgError', 'Không xoá được: đơn đã sinh phiếu nhập kho ' . $item['pnk_no']
                . '. Xoá đơn thì phiếu nhập mất đường lần ngược về nguồn mua và serial.');
            $this->__response->redirect('admin/' . $this->routeBase); return;
        }

        $this->__model->remove($id);
        Session::flash('msg', 'Đã xoá đơn mua ' . $item['po_no']);
        $this->__response->redirect('admin/' . $this->routeBase);
    }

    // ===== Helper =====

    /**
     * Ghi dòng hàng rồi ghi serial — PHẢI THEO THỨ TỰ NÀY.
     *
     * syncForPo() của dòng hàng XOÁ RỒI GHI LẠI, mà `purchase_serials`.`poi_id`
     * có khoá ngoại CASCADE — nên xoá dòng là serial bay theo. Ghi serial
     * trước là ghi vào khoảng không.
     *
     * Serial gắn theo THỨ TỰ DÒNG trên form, không theo poi_id cũ: id mới sinh
     * sau mỗi lần lưu nên không giữ được, còn thứ tự thì form giữ nguyên.
     */
    private function ghiDongVaSerial($id, array $f){
        $rows = [];
        $parts = isset($f['part']) && is_array($f['part']) ? $f['part'] : [];
        /* VAT TỪNG DÒNG (khách 25/11/2026): dòng chọn thuế suất nào thì lấy
           đó; không chọn / chọn số ngoài danh sách thì lấy VAT NHẬP riêng của
           mặt hàng, chưa khai thì VAT mặc định đầu đơn. Máy chủ tự quyết, không
           tin con số JS gửi kèm. */
        $vatMacDinh = $this->docVat($f);
        $vatHang    = $this->__part->vatTheoHang($parts, 'vat_in');
        $vatGui     = isset($f['vat']) && is_array($f['vat']) ? $f['vat'] : [];
        foreach ($parts as $i => $p){
            $rows[] = ['part_id'    => (int) $p,
                       'quantity'   => isset($f['qty'][$i]) ? (float) preg_replace('/[^\d.]/', '', (string) $f['qty'][$i]) : 0,
                       /* Ô giá gõ "1.450.000" hay "1450000" đều phải ra một số, nên
                          bỏ MỌI ký tự không phải chữ số — tiền Việt tính theo đồng,
                          không có phần lẻ. Giữ lại dấu chấm như ô số lượng ở trên
                          thì "1.450.000" thành 1.45: sai một triệu lần, không báo gì. */
                       'unit_price' => isset($f['price'][$i])
                            ? (float) preg_replace('/[^\d]/', '', (string) $f['price'][$i]) : 0,
                       /* CHIẾT KHẤU giữ lại dấu chấm (khác ô giá ngay trên):
                          đây là phần trăm, "7.5" là con số có thật. Bỏ dấu
                          chấm ở đây thì 7.5% thành 75%. */
                       'discount_percent' => isset($f['disc'][$i])
                            ? (float) preg_replace('/[^\d.]/', '', (string) $f['disc'][$i]) : 0,
                       'vat_rate'   => vat_cho_dong(isset($vatGui[$i]) ? $vatGui[$i] : null,
                                                    isset($vatHang[(int) $p]) ? $vatHang[(int) $p] : null, $vatMacDinh),
                       'note'       => isset($f['line_note'][$i]) ? trim((string) $f['line_note'][$i]) : ''];
        }
        /* GIỮ LẠI SERIAL ĐÃ KHAI. syncForPo() dưới đây XOÁ SẠCH dòng hàng rồi
           ghi lại, mà `purchase_serials`.`poi_id` có ràng buộc CASCADE — nên
           serial bị xoá theo, im lặng.

           Trước 05/11 không thành vấn đề: form lập đơn mang theo cả serial
           nên chúng được ghi lại ngay bên dưới. Từ 05/11 serial khai ở MÀN
           RIÊNG (khách yêu cầu), form này không còn ô serial nào — không chép
           lại thì mở đơn ra sửa một chữ là mất hết tem đã quét.

           Gom theo part_id chứ không theo poi_id: id dòng cũ không còn tồn
           tại sau khi ghi lại. */
        $serialCu = $this->__serial->theoHang($id);

        $daGhi = $this->__item->syncForPo($id, $rows, $vatMacDinh);

        /* Khớp lại poi_id mới với thứ tự dòng trên form. syncForPo bỏ qua dòng
           trống nên hai danh sách không cùng chỉ số — phải đi song song. */
        $poiTheoThuTu = array_keys($daGhi);
        $viTri = 0;
        $banDoDong = [];
        foreach ($parts as $i => $p){
            $q = isset($f['qty'][$i]) ? (float) preg_replace('/[^\d.]/', '', (string) $f['qty'][$i]) : 0;
            if ((int) $p <= 0 || $q <= 0) continue;
            if (isset($poiTheoThuTu[$viTri])) $banDoDong[$i] = $poiTheoThuTu[$viTri];
            $viTri++;
        }

        /* FORM NÀY KHÔNG CÒN Ô SERIAL (từ 05/11/2026). Việc duy nhất còn lại là
           nối serial cũ vào đúng dòng hàng vừa ghi lại.

           Dòng nào bị xoá khỏi đơn thì serial của mặt hàng đó không còn chỗ
           neo — chúng biến mất, và đúng là phải thế: người dùng vừa bỏ mặt
           hàng ấy khỏi đơn.

           Một mặt hàng xuất hiện ở HAI dòng thì toàn bộ serial của nó dồn về
           dòng đầu. Hiếm (cùng mặt hàng mà tách hai dòng), và dồn về một chỗ
           vẫn tra cứu bảo hành đúng — serial vẫn trỏ về đúng đơn, đúng mặt
           hàng, đúng nhà cung cấp. */
        $sn = [];
        $daDung = [];
        foreach ($banDoDong as $i => $poiId){
            $partId = (int) $parts[$i];
            if (isset($daDung[$partId]) || empty($serialCu[$partId])) continue;
            $daDung[$partId] = true;
            foreach ($serialCu[$partId] as $s){
                $sn[] = ['poi_id' => $poiId, 'part_id' => $partId, 'serial' => (string) $s];
            }
        }
        return $this->__serial->syncForPo($id, $sn);
    }

    /* ======================================================================
     * KHAI SERIAL — màn riêng, mở sau khi đơn đã lưu.
     *
     * Tài liệu khách 05/11/2026, CRM mục 2: "Thêm serial theo phiếu mua (chọn
     * phiếu mua) tránh làm từ lúc tạo đơn mua", và mục 1: "serial cho nhập là
     * kiểu model popup tránh hiển thị nhiều dòng".
     *
     * VÌ SAO TÁCH RA. Lúc lập đơn, hàng chưa về — chưa ai cầm được cái tem để
     * đọc số. Bắt khai lúc đó nghĩa là hoặc để trống hết (ô serial vô dụng),
     * hoặc chép từ giấy báo giá (số sai mà không ai biết cho tới lúc bảo hành).
     *
     * KHAI ĐƯỢC CẢ KHI ĐƠN ĐÃ CHỐT, khác với sửa dòng hàng. Chốt đơn là chốt
     * MUA GÌ, GIÁ BAO NHIÊU; serial là thứ chỉ biết sau đó. Chặn ở đây thì
     * đúng lúc hàng về lại không khai được.
     * ====================================================================== */

    public function serial($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        $this->__data['sub_content'] = $this->viewDir . '/serial';
        $this->__data['page_title']  = 'Khai serial — ' . $item['po_no'];
        $this->baseData();

        $c = &$this->__data['content'];
        $c['page_name'] = 'Khai serial — ' . $item['po_no'];
        $c['item']      = $item;
        $c['lines']     = $this->__item->getByPo($id);
        $c['serials']   = $this->__serial->theoDong($id);

        $this->render('layouts/admin/master_admin', $this->__data);
    }

    public function postSerial($id){
        $item = $this->layCuaToi($id);
        if (empty($item)) return;

        $f    = $this->__request->getFields();
        $nhom = isset($f['serial']) && is_array($f['serial']) ? $f['serial'] : [];

        /* CHỈ NHẬN DÒNG THUỘC CHÍNH ĐƠN NÀY. Khoá của mảng là poi_id gửi lên
           từ trình duyệt — sửa được bằng tay. Không đối chiếu thì một POST
           dựng sẵn gắn được serial vào dòng hàng của đơn khác, kể cả đơn của
           gara khác. */
        $hopLe = [];
        foreach ((array) $this->__item->getByPo($id) as $d) $hopLe[(int) $d['id']] = (int) $d['part_id'];

        $tuChoi = [];
        $soDong = 0;
        foreach ($nhom as $poiId => $ds){
            $poiId = (int) $poiId;
            if (!isset($hopLe[$poiId]) || !is_array($ds)) continue;
            $tuChoi = array_merge($tuChoi, $this->__serial->ghiChoDong($id, $poiId, $hopLe[$poiId], $ds));
            $soDong++;
        }

        if ($soDong === 0){
            Session::flash('msgError', 'Không có dòng hàng nào để khai serial.');
        } else {
            $this->bao('Đã lưu serial cho ' . $this->labelOne . ' ' . $item['po_no'], $tuChoi);
        }
        $this->__response->redirect('admin/' . $this->routeBase . '/serial/' . (int) $id);
    }

    /**
     * Ghi lại tổng tiền của đơn sau mỗi lần lưu dòng hàng.
     *
     * ĐỌC LẠI TỪ CSDL chứ không cộng từ mảng vừa gửi lên: syncForPo() bỏ qua
     * dòng trống và làm tròn thành tiền, nên cộng ở hai nơi là có ngày lệch.
     *
     * THUẾ = TỔNG THUẾ TỪNG DÒNG (khách 25/11/2026), không còn là thuế suất đầu
     * đơn nhân với tổng. `vat_rate` đầu đơn giờ là "VAT mặc định cho dòng".
     */
    private function chotTong($id, $vatRate = null){
        $subtotal = (float) $this->__item->tongTheoPo($id);

        /* $vatRate = null nghĩa là "giữ nguyên thuế suất mặc định đang lưu" —
           dùng ở những đường không đi qua form (khai serial, mở lại đơn). Đọc
           lại từ CSDL thay vì mặc định 0: mặc định 0 là mỗi lần khai serial lại
           âm thầm đổi mặc định của đơn. */
        if ($vatRate === null){
            $cu = $this->__model->getDetail($id);
            $vatRate = !empty($cu['vat_rate']) ? (float) $cu['vat_rate'] : 0;
        }
        $vatRate = max(0, min(100, (float) $vatRate));
        $thue    = (float) $this->__item->thueTheoPo($id);

        $this->__model->edit([
            'vat_rate'     => $vatRate,
            'subtotal'     => $subtotal,
            'tax_amount'   => $thue,
            'total_amount' => $subtotal + $thue,
        ], $id);
    }

    /**
     * VAT mặc định cho dòng người dùng vừa CHỌN trên form. Chỉ nhận mức trong
     * muc_vat() — số khác (POST tự soạn) thành 0, đúng mặc định của đơn mua.
     */
    private function docVat(array $f){
        $v = vat_hop_le(isset($f['vat_rate']) ? $f['vat_rate'] : null);
        return $v !== null ? $v : 0.0;
    }

    private function bao($thanhCong, array $tuChoi){
        Session::flash('msg', $thanhCong);
        if (!empty($tuChoi)){
            $mo = [];
            foreach ($tuChoi as $t) $mo[] = $t['serial'] . ' (' . $t['ly_do'] . ')';
            Session::flash('msgError', 'Có ' . count($tuChoi) . ' serial không lưu được: '
                . implode('; ', $mo) . '. Những serial còn lại đã lưu bình thường.');
        }
    }

    private function kiemTra(array $f){
        $loi = [];
        if (empty($f['partner_id'])) $loi['partner_id'] = 'Chọn nhà cung cấp';
        if (empty($f['order_date'])) $loi['order_date'] = 'Chọn ngày mua';
        if (!empty($f['invoice_url']) && !preg_match('~^https?://~i', trim($f['invoice_url']))){
            $loi['invoice_url'] = 'Link hoá đơn phải bắt đầu bằng http:// hoặc https://';
        }
        return $loi;
    }

    /** '' = không có file mới, null = lỗi (đã ghi vào $loi), else = đường dẫn */
    private function taiHoaDon(&$loi){
        $up = upload_chung_tu('invoice_file', 'hoa-don-ncc', 'hd');
        if ($up['status'] === 'error'){ $loi['invoice_file'] = $up['message']; return null; }
        return $up['status'] === 'ok' ? $up['path'] : '';
    }

    private function oChu(array $f, $k, $max){
        return isset($f[$k]) && trim($f[$k]) !== '' ? mb_substr(trim($f[$k]), 0, $max) : null;
    }

    /** Tên NCC chốt tại thời điểm lập — đổi tên NCC không làm đổi đơn cũ */
    private function tenNcc($id){
        $p = $this->__partner->getDetail((int) $id);
        return !empty($p['name']) ? $p['name'] : null;
    }

    private function layCuaToi($id){
        $item = $this->__model->getDetail($id);
        if (empty($item)){
            Session::flash('msgError', 'Không tìm thấy ' . $this->labelOne);
            $this->__response->redirect('admin/' . $this->routeBase);
            return null;
        }
        return $item;
    }

    /** Đơn đã chốt / đã nhập kho thì không sửa nội dung được nữa */
    private function suaDuoc($item){
        if ((int) $item['status'] === 1 || !empty($item['goods_receipt_id'])){
            Session::flash('msgError', 'Đơn đã chốt — mở lại rồi mới sửa được.');
            $this->__response->redirect('admin/' . $this->routeBase . '/edit/' . (int) $item['id']);
            return false;
        }
        return true;
    }

    private function flash($loi, $back){
        Session::flash('errors', $loi);
        Session::flash('old', $this->__request->getFields());
        Session::flash('msgError', 'Vui lòng kiểm tra các lỗi bên dưới');
        $this->__response->redirect('admin/' . $this->routeBase . '/' . $back);
    }
}
