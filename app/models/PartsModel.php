<?php

use App\core\Model;

/**
 * Phụ tùng — TASK_86, TASK_87, TASK_93.
 *
 * CHIA THEO GARA (`garage_id`, từ migration 000065):
 *     NULL  -> hàng của KHO TỔNG. Mọi gara đều chọn được để bán, nhưng chỉ gara
 *              tổng sửa được (chốt 07/10/2026).
 *     = X   -> hàng riêng của gara X.
 *
 * Cờ `$_chungVaRieng` lo ba việc ở lớp cha:
 *     addNew      -> gara nào thêm thì hàng thuộc gara đó. KHÔNG có nó thì gara
 *                    thêm hàng ở màn Quản lý hàng hoá là hàng rơi vào kho tổng
 *                    và cả hệ thống nhìn thấy.
 *     updateById  -> chỉ sửa được hàng của chính mình.
 *     deleteById  -> chỉ xoá được hàng của chính mình.
 *
 * Phần ĐỌC thì lớp này tự lo, vì luật đọc không giống các bảng danh mục:
 *     getDetail / findByCode / dungDuoc  -> kho tổng + hàng riêng của gara
 *                                           (locKhoTongVaGara)
 *     getLists  (màn quản trị)           -> CHỈ hàng của gara đang làm việc
 *                                           (applyFilters) — xem ghi chú ở đó
 *     theoNguon / choGara / chiHangLenWeb -> danh mục gara đã chọn làm
 */
class PartsModel extends Model {

    protected $_table   = 'parts';
    protected $_fields  = '*';
    protected $_primary = 'id';
    protected $_chungVaRieng = true;

    /**
     * Phân loại hàng hoá (cột `item_type`) — chốt 05/08/2026.
     *
     * Quyết định NGHIỆP VỤ, tách khỏi danh mục (danh mục chỉ lo hiển thị):
     *   part / equipment : có tồn kho, bán ra phải đủ tồn — chạy y như trước
     *   service          : KHÔNG có tồn, bỏ qua mọi chốt kho
     *
     * Thiếu cái này thì "thay dầu" có tồn = 0 và mọi hoá đơn dịch vụ bị chặn
     * ngay ở bước kiểm tồn.
     */
    const LOAI_PHU_TUNG = 'part';
    const LOAI_THIET_BI = 'equipment';
    const LOAI_DICH_VU  = 'service';

    public static $loaiHang = [
        self::LOAI_PHU_TUNG => 'Phụ tùng',
        self::LOAI_THIET_BI => 'Thiết bị',
        self::LOAI_DICH_VU  => 'Dịch vụ',
    ];

    /** Mặt hàng này có đi qua kho không (dịch vụ thì không) */
    public static function coKho($itemType){
        return $itemType !== self::LOAI_DICH_VU;
    }

    /** Tra loại của nhiều mặt hàng cùng lúc: [part_id => item_type] */
    public function loaiTheoId(array $partIds){
        $ids = array_values(array_unique(array_map('intval', $partIds)));
        if (empty($ids)) return [];

        $rows = $this->table($this->_table)
                     ->select('`id`, `item_type`')
                     ->whereIn('id', $ids)->get();

        $map = [];
        foreach ($rows ?: [] as $r){ $map[(int) $r['id']] = $r['item_type']; }
        return $map;
    }

    /** Các cột hay lấy kèm tên danh mục/thương hiệu */
    protected function selectWithJoins(){
        return $this->table($this->_table)
            ->select('`parts`.*, `part_categories`.`name` AS category_name, '
                   . '`part_brands`.`name` AS brand_name, '
                   . '`part_origins`.`name` AS origin_name, '
                   . '`part_units`.`name` AS unit_name')
            ->leftJoinOn('part_categories', 'parts.category_id', 'part_categories.id')
            ->leftJoinOn('part_brands', 'parts.brand_id', 'part_brands.id')
            ->leftJoinOn('part_origins', 'parts.origin_id', 'part_origins.id')
            ->leftJoinOn('part_units', 'parts.unit_id', 'part_units.id');
    }

    /**
     * Danh sách phụ tùng, lọc theo danh mục/thương hiệu + tìm theo từ khoá.
     * TASK_90 (lọc theo danh mục), TASK_91 (tìm kiếm).
     */
    public function getLists($filters = [], $keyword = '', $limit = 0, $offset = 0, $promoOnly = false, $attrId = 0, $attrVal = ''){
        $q = $this->selectWithJoins();
        $q = $this->applyFilters($q, $filters, $keyword, $promoOnly);
        $q = $this->applyAttr($q, $attrId, $attrVal);
        $q = $q->orderBy('parts.name', 'ASC');

        if ($limit > 0){
            $q = $q->limit((int) $limit, (int) $offset);
        }

        return $q->get();
    }

    /** Đếm tổng số phụ tùng khớp bộ lọc — cho phân trang */
    public function countLists($filters = [], $keyword = '', $promoOnly = false, $attrId = 0, $attrVal = ''){
        $q = $this->table($this->_table)->select('COUNT(*) AS total');
        $q = $this->applyFilters($q, $filters, $keyword, $promoOnly);
        $q = $this->applyAttr($q, $attrId, $attrVal);
        $r = $q->first();

        return (int) ($r['total'] ?? 0);
    }

    /** TASK_90 — lọc theo thông số kỹ thuật (join part_attribute_values) */
    private function applyAttr($q, $attrId, $attrVal){
        $attrId = (int) $attrId;
        if ($attrId > 0){
            // INNER JOIN: chỉ giữ phụ tùng CÓ thông số này. UNIQUE(part_id,attribute_id)
            // đảm bảo mỗi phụ tùng khớp tối đa 1 dòng -> không nhân bản.
            $q = $q->joinOn('part_attribute_values', 'parts.id', 'part_attribute_values.part_id')
                   ->where('part_attribute_values.attribute_id', '=', $attrId);
            if ($attrVal !== ''){
                $q = $q->whereLike('part_attribute_values.value', '%' . $attrVal . '%');
            }
        }
        return $q;
    }

    /** Áp bộ lọc + từ khoá (dùng chung cho getLists và countLists) */
    private function applyFilters($q, $filters, $keyword, $promoOnly = false){
        /* MÀN QUẢN LÝ HÀNG HOÁ / DỊCH VỤ CHỈ LIỆT KÊ HÀNG CỦA GARA ĐANG LÀM VIỆC.
         *
         *   gara tổng -> kho tổng (`garage_id IS NULL`). Hàng riêng của các gara
         *                KHÔNG hiện ở đây: Tân Phát không xem dữ liệu bên trong
         *                gara (gara độc lập, 22/09/2026).
         *   gara khác -> đúng hàng của nó.
         *
         * KHÔNG kèm hàng kho tổng cho gara, dù gara vẫn BÁN được hàng kho tổng.
         * Màn này là nơi KHAI / SỬA / XOÁ, mà hàng kho tổng gara không sửa được
         * (chốt 07/10/2026). Bày ra một danh sách phần lớn là dòng chỉ đọc thì
         * người dùng bấm Sửa rồi mới biết là không được. Hàng kho tổng gara
         * nhận làm thì chọn và đặt giá ở màn "Danh mục của gara".
         *
         * Dòng lệnh chưa ép gara (migrate, gieo dữ liệu) giữ nếp cũ: kho tổng.
         */
        $so = $this->garaSoHuu();
        if ($so === 0)         $q = $q->where('parts.id', '=', 0);   // không xác định được gara
        elseif ($so === null)  $q = $q->whereNull('parts.garage_id');
        else                   $q = $q->where('parts.garage_id', '=', $so);

        foreach ($filters as $field => $value){
            $q = $q->where($field, '=', $value);
        }

        // TASK_80 — chỉ hàng khuyến mãi (có sale_price)
        if ($promoOnly){
            $q = $q->whereNotNull('parts.sale_price');
        }

        if ($keyword !== ''){
            // Tìm theo tên HOẶC mã HOẶC mã OEM — bọc nhóm để không phá điều kiện lọc phía trên.
            $q = $q->where(function($sub) use ($keyword){
                $like = '%' . $keyword . '%';
                $sub->whereLike('parts.name', $like);
                $sub->whereOrLike('parts.code', $like);
                $sub->whereOrLike('parts.oem_code', $like);
            });
        }

        return $q;
    }

    public function findBySlug($slug){
        return $this->table($this->_table)->where('slug', '=', $slug)->first();
    }

    /**
     * Điều kiện để một mặt hàng ĐƯỢC LÊN WEBSITE.
     *
     * Hai cờ khác nhau, đừng gộp:
     *   status      — còn kinh doanh không (gác cả ô chọn hàng bên admin)
     *   show_on_web — có đăng lên web không
     * Hàng ngừng đăng web vẫn phải xuất hoá đơn và nhập/xuất kho được.
     */
    /**
     * Mặt hàng được phép lên WEBSITE CỦA GARA ĐANG PHỤC VỤ.
     *
     * 07/10/2026 — mỗi gara một website riêng (nhận gara theo tên miền). Trước
     * đó điều kiện ở đây là `parts.garage_id IS NULL`, nghĩa là web chỉ bán
     * hàng kho tổng và HÀNG RIÊNG CỦA GARA KHÔNG BAO GIỜ LÊN WEB.
     *
     * Nay:
     *   - Gara TỔNG: vẫn là toàn bộ danh mục kho tổng. Nó sở hữu danh mục đó,
     *     và giữ nguyên để trang đang chạy thật không đổi mặt hàng nào.
     *   - Gara KHÁC: hàng riêng của nó + hàng kho tổng nó ĐÃ CHỌN LÀM. Đúng
     *     bằng danh sách ở màn Hàng hoá › Danh mục của gara, cũng là danh sách
     *     dùng khi lập báo giá — web và báo giá phải nói cùng một thứ.
     *
     * Chốt ở đây chứ không chỉ dựa vào cờ `show_on_web`: cờ đó người dùng bật
     * tắt được, còn điều kiện này thì không được phép quên. Và chốt một chỗ
     * duy nhất — bảy nơi truy vấn storefront đều đi qua hàm này.
     */
    /* ======================================================================
     * GIÁ RIÊNG CỦA GARA TRÊN TRANG KHÁCH
     *
     * Trong trang quản trị, mỗi gara từ lâu đã đặt được giá riêng cho hàng
     * lấy từ kho tổng (`garage_part_prices`) — màn Lập báo giá dùng đúng giá
     * đó. Nhưng gian hàng công khai thì vẫn đọc thẳng `parts`.`price`, nên
     * khách vào web thấy GIÁ KHO TỔNG, còn gara báo giá lại ra số khác.
     *
     * Quy tắc đè giá chép NGUYÊN VĂN từ theoNguon() — nơi màn báo giá đang
     * dùng. Lệch một ly là web nói một đằng, phiếu báo giá nói một nẻo, và
     * không ai biết bên nào mới đúng:
     *
     *   giá      = giá riêng nếu có, không thì giá kho tổng
     *   giá KM   = gara đã tự định giá -> CHỈ dùng khuyến mãi của gara
     *              (giá khuyến mãi của kho tổng không còn liên quan)
     *              gara chưa định giá -> rơi hết về kho tổng, cả giá lẫn KM
     *
     * Dùng tên bảng đầy đủ chứ không đặt bí danh `gpp`: leftJoin() của bộ
     * dựng truy vấn bọc backtick cho tên bảng nên không nhận bí danh.
     * ====================================================================== */
    const GIA_WEB = 'COALESCE(`garage_part_prices`.`price`, `parts`.`price`)';
    const GIA_KM_WEB = 'CASE WHEN `garage_part_prices`.`price` IS NOT NULL
                             THEN `garage_part_prices`.`sale_price`
                             ELSE COALESCE(`garage_part_prices`.`sale_price`, `parts`.`sale_price`)
                        END';

    /**
     * Gara của GIAN HÀNG đang mở. 0 = dùng giá kho tổng, không đè gì.
     *
     * Lấy qua self::garaLoc() chứ không gọi gara_hien_tai() — cùng lý do đã
     * ghi trong chiHangLenWeb() ngay dưới.
     */
    private function garaGianHang(){
        $gid = self::garaLoc();
        if ($gid === null || (int) $gid <= 0) return 0;
        $gid = (int) $gid;

        $gara = \App\core\Load::model('GaragesModel')->getDetail($gid);
        // Kho tổng sở hữu danh mục chung — giá của nó CHÍNH LÀ giá gốc
        if (!empty($gara['is_master'])) return 0;
        return $gid;
    }

    /** Có đang áp giá riêng không — dùng để quyết định lọc/sắp xếp theo cột nào */
    private function coGiaRieng(){ return $this->garaGianHang() > 0; }

    /** Biểu thức giá hiệu lực, dùng CHUNG cho select / lọc / sắp xếp */
    private function cotGia(){
        return $this->coGiaRieng() ? self::GIA_WEB : '`parts`.`price`';
    }
    private function cotGiaKM(){
        return $this->coGiaRieng() ? self::GIA_KM_WEB : '`parts`.`sale_price`';
    }

    /**
     * selectWithJoins() + hai cột giá đã đè, cho các truy vấn TRANG KHÁCH.
     *
     * Alias trùng tên cột (`price`, `sale_price`) nên đứng SAU `parts`.* —
     * nhưng không dựa vào thứ tự đó: `parts`.* được liệt kê bằng tên từng cột
     * thì quá dài, nên vẫn dùng `parts`.*, và MySQL trả alias sau cùng nên
     * PDO::FETCH_ASSOC giữ đúng giá trị đã đè. Thêm `gia_goc` để màn hình
     * muốn khoe "giá kho tổng" vẫn còn số cũ mà dùng.
     */
    private function selectWithJoinsWeb(){
        $q = $this->selectWithJoins();
        if (!$this->coGiaRieng()) return $q;

        return $q->select('`parts`.*, `part_categories`.`name` AS category_name, '
                        . '`part_brands`.`name` AS brand_name, '
                        . '`part_origins`.`name` AS origin_name, '
                        . '`part_units`.`name` AS unit_name, '
                        . '`parts`.`price` AS `gia_goc`, '
                        . self::GIA_WEB . ' AS `price`, '
                        . self::GIA_KM_WEB . ' AS `sale_price`');
    }

    private function chiHangLenWeb($q){
        $q = $q->where('parts.status', '=', 1)
               ->where('parts.show_on_web', '=', 1);

        /* NỐI BẢNG GIÁ RIÊNG ngay tại đây — chokepoint duy nhất mà MỌI truy
           vấn trang khách đi qua. Nối ở nơi khác là sớm muộn có một đường
           quên nối, và đường đó âm thầm hiện giá kho tổng.

           Điều kiện gara nằm trong ON chứ không trong WHERE: đẩy xuống WHERE
           thì LEFT JOIN thành INNER JOIN, và mọi mặt hàng gara CHƯA đặt giá
           riêng biến mất khỏi gian hàng. */
        $gidGia = $this->garaGianHang();
        if ($gidGia > 0){
            $q = $q->leftJoin('garage_part_prices',
                    '`garage_part_prices`.`part_id` = `parts`.`id`'
                  . ' AND `garage_part_prices`.`garage_id` = ' . (int) $gidGia
                  . ' AND `garage_part_prices`.`status` = 1');
        }

        /* LẤY GARA QUA self::garaLoc(), ĐỪNG gọi thẳng gara_hien_tai().
           Hai đường này KHÔNG trả về cùng một thứ: garaLoc() tôn trọng
           Model::epGara() — cách cả tầng Model (và bộ test) ép gara ở dòng
           lệnh — còn gara_hien_tai() ở dòng lệnh luôn trả gara tổng. Dùng sai
           đường là phần hiển thị hàng nói một gara, còn các bộ lọc khác của
           cùng truy vấn nói một gara khác.

           null = dòng lệnh chưa ép gara (migrate, gieo dữ liệu) -> giữ nguyên
           nếp cũ là danh mục kho tổng. */
        $gid = self::garaLoc();
        if ($gid === null || (int) $gid <= 0){
            return $q->whereNull('parts.garage_id');
        }
        $gid = (int) $gid;

        $gara = \App\core\Load::model('GaragesModel')->getDetail($gid);
        if (!empty($gara['is_master'])){
            // Gara tổng sở hữu danh mục chung — gian hàng của nó là cả kho tổng
            return $q->whereNull('parts.garage_id');
        }

        /* Công ty đã TẮT "Cho dùng chung dữ liệu từ tổng" (000125): website
           của nó chỉ bán hàng của chính nó — kể cả món kho tổng từng chọn làm
           ở Danh mục của công ty cũng thôi hiện. */
        if (!$this->duocDungChungTong($gid)){
            return $q->where('parts.garage_id', '=', $gid);
        }

        /* Hàng kho tổng mà gara này đã chọn làm. Lấy ra danh sách id rồi lọc,
           thay vì join: hàm này chỉ nhận vào một truy vấn đã dựng sẵn ở nơi
           khác, thêm join vào đây dễ đụng các join có sẵn. Danh mục một gara
           cỡ vài trăm dòng nên danh sách id vẫn gọn. */
        $daChon = [];
        foreach ((array) $this->getRaw(
            'SELECT `part_id` FROM `garage_part_prices` WHERE `garage_id` = ? AND `status` = 1',
            [$gid]
        ) as $r){
            $daChon[] = (int) $r['part_id'];
        }

        if (empty($daChon)){
            // Chưa chọn món nào từ kho tổng -> chỉ còn hàng riêng của gara
            return $q->where('parts.garage_id', '=', $gid);
        }

        return $q->where(function ($sub) use ($gid, $daChon){
            $sub->where('parts.garage_id', '=', $gid);
            $sub->whereOrIn('parts.id', $daChon);
        });
    }

    /**
     * CHI TIẾT MỘT MẶT HÀNG THEO ID, NHÌN TỪ TRANG KHÁCH — giá đã đè theo gara.
     *
     * Vì sao không sửa thẳng getDetail(): hàm đó còn dùng để ĐỔ DỮ LIỆU VÀO
     * FORM SỬA HÀNG HOÁ bên quản trị. Trả về giá đã đè ở đó là bấm Lưu một
     * cái, giá riêng của gara bị ghi đè lên `parts`.`price` của kho tổng —
     * hỏng danh mục chung cho tất cả các gara còn lại.
     *
     * Hàm này KHẮT KHE HƠN getDetail(): phải là hàng đang bán, đang hiện trên
     * web, và thuộc gian hàng của gara đang mở. Đó mới là điều kiện để một
     * món xuất hiện được trong giỏ hàng.
     */
    public function chiTietWeb($id){
        $id = (int) $id;
        if ($id <= 0) return [];
        $r = $this->chiHangLenWeb($this->selectWithJoinsWeb())
                  ->where('parts.id', '=', $id)->first();
        return empty($r) ? [] : $r;
    }

    /** Chi tiết 1 phụ tùng kèm tên danh mục/thương hiệu/xuất xứ/đơn vị — cho storefront */
    public function getBySlugFull($slug){
        return $this->chiHangLenWeb(
            $this->selectWithJoinsWeb()->where('parts.slug', '=', $slug)
        )->first();
    }

    /**
     * ⭐ STOREFRONT — danh sách sản phẩm công khai + LỌC FACET (TASK_92).
     *
     * @param array $filters khoá hỗ trợ:
     *   categoryIds[], brandIds[], originIds[] : whereIn
     *   priceMin, priceMax : khoảng giá
     *   promo (bool)       : chỉ hàng có sale_price
     *   keyword            : tên/mã/oem
     *   carBrandId, carBodyTypeId, carModelId, carYearId
     *                      : chỉ phụ tùng lắp cho xe này (qua fitment) — xem hasCarFilter()
     *   sort               : 'new'|'price_asc'|'price_desc'|'name'
     */
    public function storefront($filters = [], $limit = 0, $offset = 0){
        $q = $this->applyStorefront($this->selectWithJoinsWeb(), $filters);

        // Một phụ tùng lắp cho nhiều đời xe sẽ ra nhiều dòng sau khi join
        // part_fitments — gom lại để thẻ sản phẩm không hiện trùng.
        // storefrontCount() KHÔNG gom: nó đã đếm COUNT(DISTINCT parts.id), thêm
        // GROUP BY vào đó thì mỗi nhóm đếm ra 1 và first() trả về tổng = 1.
        if ($this->hasCarFilter($filters)){
            $q = $q->groupBy('parts.id');
        }

        /* SẮP XẾP cũng theo giá hiệu lực — cùng lý do với bộ lọc ngay trên:
           xếp "giá tăng dần" theo cột gốc thì danh sách hiện ra lộn xộn ngay
           trước mắt khách, vì con số họ đọc được không phải con số dùng để
           xếp. */
        switch ($filters['sort'] ?? '') {
            case 'price_asc':  $q = $q->orderByRaw($this->cotGia(), 'ASC'); break;
            case 'price_desc': $q = $q->orderByRaw($this->cotGia(), 'DESC'); break;
            case 'new':        $q = $q->orderBy('parts.id', 'DESC'); break;
            default:           $q = $q->orderBy('parts.name', 'ASC');
        }
        if ($limit > 0) $q = $q->limit((int) $limit, (int) $offset);
        return $q->get();
    }

    public function storefrontCount($filters = []){
        $q = $this->applyStorefront($this->table($this->_table)->select('COUNT(DISTINCT `parts`.`id`) AS total'), $filters);
        $r = $q->first();
        return (int) ($r['total'] ?? 0);
    }

    /**
     * ⭐ STOREFRONT — "Sản phẩm liên quan" ở cuối trang chi tiết.
     *
     * Với phụ tùng ô tô, quan hệ mạnh nhất là LẮP VỪA CÙNG MỘT CHIẾC XE.
     * Khách đang xem lọc dầu cho Vios 2020 thì thứ đáng gợi ý là hàng cũng
     * lắp cho Vios 2020 — không phải một cái lọc dầu bất kỳ của xe khác.
     *
     * Nên xếp 3 mức, lấy dần cho đủ $limit rồi dừng:
     *   1. Cùng danh mục VÀ lắp chung ít nhất một đời xe   <- gần nhất
     *   2. Cùng danh mục
     *   3. Cùng thương hiệu
     *
     * Mức 3 là để cứu hai trường hợp có thật trong dữ liệu hiện tại: hàng
     * chưa khai fitment, và hàng nằm một mình trong danh mục của nó. Không
     * có mức này thì khối gợi ý trống trơn — trống còn tệ hơn là gợi ý hơi
     * xa. Vẫn có thể ra rỗng (shop mới, đúng một mặt hàng) nên phía view
     * BẮT BUỘC phải chịu được mảng rỗng.
     *
     * @param array $part    dòng phụ tùng đang xem (cần id, category_id, brand_id)
     * @param array $doiXe   id các đời xe mà phụ tùng này lắp vừa (car_year_id)
     * @param int   $limit   số thẻ tối đa
     * @param array $loaiTru id cần bỏ — thường là khối "phụ kiện đi kèm" ngay
     *                       phía trên, để hai khối không hiện trùng nhau
     */
    public function lienQuan(array $part, array $doiXe = [], $limit = 8, array $loaiTru = []){
        $limit = (int) $limit;
        $id    = (int) ($part['id'] ?? 0);
        if ($limit < 1 || $id < 1) return [];

        // Chính nó luôn bị loại — không thì trang chi tiết gợi ý ngược lại
        // đúng cái đang mở.
        $bo = [$id];
        foreach ($loaiTru as $x){ if ((int) $x > 0) $bo[] = (int) $x; }

        $catId = (int) ($part['category_id'] ?? 0);
        $brId  = (int) ($part['brand_id']    ?? 0);
        $doiXe = array_values(array_filter(array_map('intval', $doiXe)));

        $ids = [];
        if ($catId > 0 && !empty($doiXe)){
            $this->gomIdLienQuan($ids, $bo, $limit, $this->idLienQuan($bo, $limit, $catId, 0, $doiXe));
        }
        if (count($ids) < $limit && $catId > 0){
            $this->gomIdLienQuan($ids, $bo, $limit, $this->idLienQuan($bo, $limit, $catId, 0, []));
        }
        if (count($ids) < $limit && $brId > 0){
            $this->gomIdLienQuan($ids, $bo, $limit, $this->idLienQuan($bo, $limit, 0, $brId, []));
        }

        return $this->theoDanhSachId($ids);
    }

    /** Nối id mới vào $ids, cắt ở $limit, và ghi luôn vào $bo để mức sau không lấy lại */
    private function gomIdLienQuan(array &$ids, array &$bo, $limit, array $moi){
        foreach ($moi as $i){
            if (count($ids) >= $limit) return;
            $ids[] = $i;
            $bo[]  = $i;
        }
    }

    /**
     * Id phụ tùng cho MỘT mức liên quan. Chỉ lấy id, chưa lấy dữ liệu thẻ —
     * mức 1 phải join part_fitments nên một phụ tùng lắp cho nhiều đời xe sẽ
     * ra nhiều dòng; DISTINCT trên một cột id thì gọn, chứ DISTINCT trên cả
     * `parts`.* kèm 4 bảng join thì vừa nặng vừa không chắc gom đúng.
     */
    private function idLienQuan(array $bo, $limit, $catId, $brId, array $doiXe){
        $q = $this->chiHangLenWeb(
            $this->table($this->_table)->select('DISTINCT `parts`.`id`')
        );

        if (!empty($doiXe)){
            $q = $q->joinOn('part_fitments', 'parts.id', 'part_fitments.part_id')
                   ->whereIn('part_fitments.car_year_id', $doiXe);
        }
        if ((int) $catId > 0) $q = $q->where('parts.category_id', '=', (int) $catId);
        if ((int) $brId  > 0) $q = $q->where('parts.brand_id',    '=', (int) $brId);

        $rows = $q->whereNotIn('parts.id', $bo)
                  ->orderBy('parts.id', 'DESC')   // hàng mới lên trước
                  ->limit((int) $limit)
                  ->get();

        return array_map(function($r){ return (int) $r['id']; }, $rows ?: []);
    }

    /** Lấy đủ dữ liệu thẻ cho một danh sách id, GIỮ NGUYÊN thứ tự của $ids */
    private function theoDanhSachId(array $ids){
        if (empty($ids)) return [];

        $rows = $this->chiHangLenWeb($this->selectWithJoinsWeb())
                     ->whereIn('parts.id', $ids)->get();

        // whereIn trả về theo thứ tự MySQL thấy tiện, không theo thứ tự mình
        // truyền vào — mà thứ tự ở đây CHÍNH LÀ mức độ liên quan, đảo là hỏng
        // hết ý nghĩa xếp hạng ở trên.
        $theoId = [];
        foreach ($rows ?: [] as $r){ $theoId[(int) $r['id']] = $r; }

        $ket = [];
        foreach ($ids as $i){ if (isset($theoId[$i])) $ket[] = $theoId[$i]; }
        return $ket;
    }

    private function applyStorefront($q, $filters){
        $q = $this->chiHangLenWeb($q);

        if (!empty($filters['categoryIds'])) $q = $q->whereIn('parts.category_id', $filters['categoryIds']);
        if (!empty($filters['brandIds']))    $q = $q->whereIn('parts.brand_id', $filters['brandIds']);
        if (!empty($filters['originIds']))    $q = $q->whereIn('parts.origin_id', $filters['originIds']);

        /* LỌC THEO GIÁ HIỆU LỰC, không theo `parts`.`price`.
           Lọc cột gốc là: gara bán món đó 900k nhưng kho tổng ghi 400k, khách
           lọc "dưới 500k" vẫn thấy nó, bấm vào thì giá 900k. Người dùng đọc ra
           là bộ lọc hỏng, mà không có lỗi nào để lần. */
        $gia = $this->cotGia();
        if (isset($filters['priceMin']) && $filters['priceMin'] !== ''){
            $q = $q->whereRaw($gia . ' >= ?', [(float) $filters['priceMin']]);
        }
        if (isset($filters['priceMax']) && $filters['priceMax'] !== ''){
            $q = $q->whereRaw($gia . ' <= ?', [(float) $filters['priceMax']]);
        }

        /* "Đang khuyến mãi" cũng phải hỏi giá KM HIỆU LỰC: gara tự định giá
           thì khuyến mãi của kho tổng không còn áp dụng — để nguyên là gắn
           nhãn giảm giá cho món gara đang bán nguyên giá. */
        if (!empty($filters['promo'])) $q = $q->whereRaw($this->cotGiaKM() . ' IS NOT NULL');

        if (!empty($filters['keyword'])){
            $q = $q->where(function($sub) use ($filters){
                $like = '%' . $filters['keyword'] . '%';
                $sub->whereLike('parts.name', $like);
                $sub->whereOrLike('parts.code', $like);
                $sub->whereOrLike('parts.oem_code', $like);
            });
        }

        return $this->applyCarFilter($q, $filters);
    }

    /** Bộ lọc theo xe có được dùng không (dù chỉ 1 trong 4 mức) */
    private function hasCarFilter($filters){
        return !empty($filters['carBrandId']) || !empty($filters['carBodyTypeId'])
            || !empty($filters['carModelId']) || !empty($filters['carYearId']);
    }

    /**
     * Lọc theo xe: hãng / dòng xe (kiểu dáng) / model / đời xe — TASK_87/93.
     *
     * Phụ tùng nối vào xe qua part_fitments -> car_years, nên cả 4 mức dùng
     * chung một cặp join. Chỉ áp điều kiện HẸP NHẤT khách đã chọn: đời xe đã
     * hàm ý model, model đã hàm ý hãng lẫn kiểu dáng — xếp chồng thêm chỉ tốn
     * join chứ không loại thêm được dòng nào.
     */
    private function applyCarFilter($q, $filters){
        if (!$this->hasCarFilter($filters)) return $q;

        $q = $q->joinOn('part_fitments', 'parts.id', 'part_fitments.part_id')
               ->joinOn('car_years', 'part_fitments.car_year_id', 'car_years.id');

        if (!empty($filters['carYearId'])){
            return $q->where('car_years.id', '=', (int) $filters['carYearId']);
        }

        if (!empty($filters['carModelId'])){
            return $q->where('car_years.model_id', '=', (int) $filters['carModelId']);
        }

        $q = $q->joinOn('car_models', 'car_years.model_id', 'car_models.id');

        if (!empty($filters['carBrandId'])){
            $q = $q->where('car_models.brand_id', '=', (int) $filters['carBrandId']);
        }
        if (!empty($filters['carBodyTypeId'])){
            $q = $q->where('car_models.body_type_id', '=', (int) $filters['carBodyTypeId']);
        }

        return $q;
    }

    /**
     * Phụ tùng đang bật cho dropdown dòng hàng (nhập/xuất kho, báo giá, hoá đơn).
     * Kèm đơn vị + giá bán (price/sale_price) để form tự điền đơn giá khi chọn.
     *
     * @param bool $chiHangCoKho true = BỎ dịch vụ. Dùng cho màn hình kho: nhập
     *   một "lần thay dầu" vào kho là vô nghĩa, và nó sẽ đẻ ra thẻ kho rác.
     *   Báo giá / hoá đơn thì để false vì gara CÓ bán dịch vụ.
     */
    public function getForSelect($chiHangCoKho = false){
        // Toàn hàng kho tổng — công ty đã tắt dùng chung thì không có gì để chọn
        if ($this->anHangTong()) return [];

        $q = $this->table($this->_table)
            ->select('`parts`.`id`, `parts`.`code`, `parts`.`name`, `parts`.`price`, '
                   . '`parts`.`sale_price`, `parts`.`item_type`, `part_units`.`name` AS unit_name')
            ->leftJoinOn('part_units', 'parts.unit_id', 'part_units.id')
            /* CHỈ danh mục tổng. Hàng riêng của một gara không được lọt vào ô
               chọn của gara khác — muốn lấy hàng riêng thì gọi theoNguon(). */
            ->whereNull('parts.garage_id')
            ->where('parts.status', '=', 1);

        if ($chiHangCoKho){
            $q = $q->where('parts.item_type', '!=', self::LOAI_DICH_VU);
        }

        $rows = $q->orderBy('parts.name', 'ASC')->get();

        $imgs = $this->primaryImageMap();
        foreach ($rows as $i => $r){
            $rows[$i]['image'] = isset($imgs[(int) $r['id']]) ? $imgs[(int) $r['id']] : '';
        }

        return $rows;
    }

    /** Hai nguồn danh mục khi lập báo giá */
    const NGUON_TONG = 'tong';
    const NGUON_GARA = 'gara';

    /**
     * Danh sách hàng hoá theo NGUỒN, dạng dùng được ngay cho ô chọn ở báo giá.
     *
     *   NGUON_TONG  Danh mục tổng — mọi mặt hàng chung (`parts.garage_id IS NULL`),
     *               lấy giá gốc.
     *
     *   NGUON_GARA  Danh mục của gara — gồm HAI phần cộng lại:
     *                 a) hàng riêng của gara đó (`parts.garage_id = X`)
     *                 b) hàng của danh mục tổng mà gara đã chọn làm
     *                    (có dòng trong `garage_part_prices`)
     *               Giá lấy theo bảng giá riêng; bỏ trống ở đó thì rơi về giá gốc.
     *
     * VÌ SAO GARA CHƯA CHỌN GÌ THÌ PHẢI RA RỖNG
     * Cám dỗ ở đây là "gara chưa cấu hình thì cho xem tạm hàng tổng cho tiện".
     * Làm vậy thì hai nguồn giống hệt nhau, người dùng không hiểu nút mình vừa
     * bấm có tác dụng gì, và tệ hơn: họ tưởng gara đã có bảng giá riêng.
     *
     * Viết bằng SQL thô chứ không qua query builder: builder không dựng được
     * mệnh đề OR lồng với EXISTS, mà tách thành hai truy vấn rồi gộp trong PHP
     * thì mất thứ tự sắp xếp chung.
     *
     * @param string $nguon    NGUON_TONG | NGUON_GARA
     * @param int    $garageId Bắt buộc khi $nguon = NGUON_GARA
     */
    public function theoNguon($nguon, $garageId = 0, $chiHangCoKho = false){
        $garageId = (int) $garageId;
        $bind     = [];

        $loc = $chiHangCoKho
            ? " AND `parts`.`item_type` <> '" . self::LOAI_DICH_VU . "'"
            : '';

        if ($nguon === self::NGUON_GARA){
            if ($garageId <= 0) return [];

            /* KHO TONG KHONG CO "DANH MUC CUA GARA" (30/10/2026).
             *
             * Danh muc cua mot gara la "trong hang chung, toi lam nhung mon
             * nao". Cau hoi do vo nghia voi KHO TONG: danh muc chung CHINH LA
             * cua no. Truoc day no van tick duoc vao `garage_part_prices` nhu
             * mot gara thuong, va ket qua dung nhu da hong: 17/18 mon duoc
             * tick, mon thu 18 bien mat khoi o chon hang cua chinh Tan Phat
             * ma khong bao gi. Them mot mat hang moi vao kho tong thi no cung
             * khong tu hien ra — phai nho tick lan nua.
             *
             * Tra ve rong de noi dung mot cau: kho tong khong co danh muc
             * rieng. Cho goi (bao gia, don mua) deu da co duong lui ve danh
             * muc tong khi rong, nen ca hai man deu hien DU hang chung.
             *
             * Khong doc `garage_part_prices` cua kho tong nua, ke ca khi bang
             * do con dong cu. */
            if ($this->laGaraTongTheoId($garageId)) return [];

            /* Công ty đã TẮT "Cho dùng chung dữ liệu từ tổng" (000125): danh
               mục của nó chỉ còn hàng riêng. Món kho tổng từng tick chọn vẫn
               nằm trong `garage_part_prices` (bật lại là có lại ngay) nhưng
               không được đọc ra nữa. Hỏi theo $garageId chứ không theo công ty
               đang làm việc — giống cách cả hàm này lấy giá theo $garageId. */
            $phanTong = $this->duocDungChungTong($garageId)
                ? ' OR (`parts`.`garage_id` IS NULL AND `gpp`.`id` IS NOT NULL AND `gpp`.`status` = 1)'
                : '';

            /* `sale_price` KHÔNG được COALESCE thẳng về giá khuyến mãi của danh
               mục tổng.

               Cả hệ thống dùng quy ước "có sale_price thì lấy sale_price, không
               thì lấy price". Nên nếu gara đặt giá riêng 555.000 mà mặt hàng đó
               ở danh mục tổng đang khuyến mãi 1.380.000, COALESCE sẽ giữ lại
               1.380.000 và giá riêng của gara bị bỏ qua trong im lặng — form
               báo giá hiện đúng con số của kho tổng.

               Đặt giá riêng nghĩa là gara tự định giá mặt hàng đó: giá khuyến
               mãi của kho tổng không còn liên quan. Chỉ khi gara KHÔNG đặt giá
               thì mới rơi hết về danh mục tổng, cả giá lẫn khuyến mãi. */
            $sql = 'SELECT `parts`.`id`, `parts`.`code`, `parts`.`name`, `parts`.`item_type`,
                           COALESCE(`gpp`.`price`, `parts`.`price`) AS `price`,
                           CASE WHEN `gpp`.`price` IS NOT NULL
                                THEN `gpp`.`sale_price`
                                ELSE COALESCE(`gpp`.`sale_price`, `parts`.`sale_price`)
                           END AS `sale_price`,
                           `parts`.`price` AS `gia_tong`,
                           `gpp`.`price`   AS `gia_rieng`,
                           `parts`.`vat_in`, `parts`.`vat_out`,
                           (`parts`.`garage_id` IS NOT NULL) AS `hang_rieng`,
                           `part_units`.`name` AS `unit_name`
                      FROM `parts`
                      LEFT JOIN `part_units` ON `part_units`.`id` = `parts`.`unit_id`
                      LEFT JOIN `garage_part_prices` `gpp`
                             ON `gpp`.`part_id` = `parts`.`id` AND `gpp`.`garage_id` = ?
                     WHERE `parts`.`status` = 1' . $loc . '
                       AND (
                             `parts`.`garage_id` = ?' . $phanTong . '
                       )
                     ORDER BY `parts`.`name` ASC';
            $bind = [$garageId, $garageId];

        } else {
            /* Danh mục tổng nhìn từ một công ty đã TẮT dùng chung: không có gì.
               Nút "Kho tổng" ở Lập báo giá, Đặt hàng kho tổng, ô chọn chứng từ
               (choGara) đều đi qua đây. */
            if ($this->anHangTong()) return [];

            $sql = 'SELECT `parts`.`id`, `parts`.`code`, `parts`.`name`, `parts`.`item_type`,
                           `parts`.`price`, `parts`.`sale_price`,
                           `parts`.`price` AS `gia_tong`,
                           `parts`.`vat_in`, `parts`.`vat_out`,
                           NULL AS `gia_rieng`,
                           0 AS `hang_rieng`,
                           `part_units`.`name` AS `unit_name`
                      FROM `parts`
                      LEFT JOIN `part_units` ON `part_units`.`id` = `parts`.`unit_id`
                     WHERE `parts`.`status` = 1' . $loc . '
                       AND `parts`.`garage_id` IS NULL
                     ORDER BY `parts`.`name` ASC';
        }

        $rows = $this->getRaw($sql, $bind) ?: [];

        $imgs = $this->primaryImageMap();
        foreach ($rows as $i => $r){
            $rows[$i]['image'] = isset($imgs[(int) $r['id']]) ? $imgs[(int) $r['id']] : '';
        }
        return $rows;
    }

    /** Hàng riêng của một gara (không gồm hàng tổng gara đó chọn làm) */
    public function hangRiengCuaGara($garageId){
        return $this->table($this->_table)
                    ->select('`parts`.`id`, `parts`.`code`, `parts`.`name`, `parts`.`item_type`, '
                           . '`parts`.`price`, `parts`.`status`, `part_units`.`name` AS unit_name')
                    ->leftJoinOn('part_units', 'parts.unit_id', 'part_units.id')
                    ->where('parts.garage_id', '=', (int) $garageId)
                    ->orderBy('parts.name', 'ASC')
                    ->get();
    }

    /** Đếm hàng riêng — dùng để chặn xoá gara còn hàng */
    public function demHangRieng($garageId){
        $r = $this->table($this->_table)->select('COUNT(*) AS c')
                  ->where('garage_id', '=', (int) $garageId)->first();
        return !empty($r['c']) ? (int) $r['c'] : 0;
    }

    /**
     * Ảnh đại diện của mọi hàng hoá: [part_id => tên file].
     *
     * Ảnh nằm ở bảng `part_images` nên nếu hỏi từng dòng sẽ thành N+1 query —
     * lấy 1 lần rồi map theo part_id. Thứ tự sắp xếp giống primaryFor() nên
     * bản ghi đầu tiên của mỗi part chính là ảnh đại diện.
     */
    protected function primaryImageMap(){
        $rows = $this->table('part_images')
            ->select('`part_id`, `image`')
            ->orderBy('part_id', 'ASC')
            ->orderBy('is_primary', 'DESC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')->get();

        $map = [];
        foreach ($rows as $r){
            $pid = (int) $r['part_id'];
            if (!isset($map[$pid])){
                $map[$pid] = $r['image'];
            }
        }

        return $map;
    }

    /**
     * Tìm nhanh phụ tùng theo tên/mã — cho ô chọn "phụ kiện đi kèm" (TASK_81).
     * Trả về tối đa $limit dòng gồm id, code, name.
     */
    public function search($keyword, $excludeId = 0, $limit = 20){
        // Phụ kiện đi kèm là chuyện của kho tổng — không gợi ý hàng riêng của gara
        $q = $this->table($this->_table)->select('`id`, `code`, `name`');
        /* ... trừ công ty đã TẮT dùng chung (000125): nó không thấy hàng kho
           tổng, nên phụ kiện đi kèm của nó chỉ có thể là hàng của chính nó. */
        $an = $this->anHangTong();
        $q  = $an > 0 ? $q->where('garage_id', '=', $an) : $q->whereNull('garage_id');

        if ($excludeId > 0){
            $q = $q->where('id', '!=', (int) $excludeId);
        }

        if ($keyword !== ''){
            $q = $q->where(function($sub) use ($keyword){
                $like = '%' . $keyword . '%';
                $sub->whereLike('name', $like);
                $sub->whereOrLike('code', $like);
            });
        }

        return $q->orderBy('name', 'ASC')->limit((int) $limit, 0)->get();
    }

    /**
     * ⭐ TASK_87 — "Chọn xe sẽ lọc ra các phụ tùng".
     *
     * Trả về phụ tùng lắp được cho một ĐỜI XE cụ thể.
     *
     * @param int   $carYearId id trong car_years
     * @param array $filters   lọc thêm, vd ['parts.category_id' => 3]
     */
    public function getByCarYear($carYearId, $filters = []){
        $q = $this->chiHangLenWeb(
            $this->selectWithJoinsWeb()
                 ->joinOn('part_fitments', 'parts.id', 'part_fitments.part_id')
                 ->where('part_fitments.car_year_id', '=', $carYearId)
        );

        foreach ($filters as $field => $value){
            $q = $q->where($field, '=', $value);
        }

        return $q->orderBy('parts.name', 'ASC')->get();
    }

    /**
     * ⭐ TASK_93 — Tìm phụ tùng theo model + năm.
     *
     * Khách chọn "Vios đời 2020" chứ không biết car_year_id là gì.
     * Hàm này tự tìm đời xe chứa năm đó rồi lấy phụ tùng.
     *
     * @return array Mảng rỗng nếu model/năm không có đời nào khớp
     */
    public function getByModelAndYear($modelId, $year, $filters = []){
        $year = (int) $year;

        // Tìm đời xe chứa năm này. year_to = NULL nghĩa là còn sản xuất.
        $carYear = $this->table('car_years')
            ->where('model_id', '=', $modelId)
            ->where('year_from', '<=', $year)
            ->where(function($q) use ($year){
                $q->whereNull('year_to');
                $q->orWhere('year_to', '>=', $year);
            })
            ->first();

        if (empty($carYear)) return [];

        return $this->getByCarYear($carYear['id'], $filters);
    }

    /** Phụ tùng lắp cho bất kỳ đời nào của một model */
    public function getByModel($modelId, $filters = []){
        $q = $this->chiHangLenWeb(
            $this->selectWithJoins()
                 ->joinOn('part_fitments', 'parts.id', 'part_fitments.part_id')
                 ->joinOn('car_years', 'part_fitments.car_year_id', 'car_years.id')
                 ->where('car_years.model_id', '=', $modelId)
        );

        foreach ($filters as $field => $value){
            $q = $q->where($field, '=', $value);
        }

        return $q->groupBy('parts.id')->orderBy('parts.name', 'ASC')->get();
    }

    /**
     * Theo id — chỉ trong "kho tổng + hàng riêng của gara làm việc". Hàng riêng
     * của gara khác coi như không tồn tại: mở / sửa / chọn nó theo id là lộ tên,
     * mã, giá của gara kia.
     *
     * Công ty đã TẮT dùng chung (000125): hàng riêng + hàng kho tổng ĐÃ NẰM
     * trên chứng từ / trong kho của nó (hangTongDaDung) — xem locKhoTongVaGara().
     */
    public function getDetail($id){
        return $this->locKhoTongVaGara($this->table($this->_table)->where('id', '=', (int) $id))->first();
    }

    /**
     * Theo mã — trong "kho tổng + hàng riêng của gara làm việc". Đây là chỗ
     * kiểm trùng mã: chỉ mục (garage_id, code) không chặn được trùng giữa các
     * dòng garage_id NULL (MySQL coi các NULL là khác nhau), nên phải kiểm ở đây.
     *
     * Công ty đã TẮT dùng chung: chỉ trong hàng của chính nó. Nó không thấy mã
     * của kho tổng thì cũng không được báo "mã đã tồn tại" vì mã đó — chỉ mục
     * (garage_id, code) vẫn giữ mỗi công ty một mã một hàng.
     */
    public function findByCode($code){
        return $this->locTamNhin($this->table($this->_table)->where('code', '=', $code))->first();
    }

    /**
     * Mặt hàng gara làm việc SỞ HỮU — tức sửa / xoá được.
     *
     *   gara tổng -> hàng kho tổng (`garage_id IS NULL`)
     *   gara khác -> hàng riêng của chính nó
     *
     * KHÁC getDetail(): getDetail trả về cả hàng kho tổng cho một gara, vì gara
     * cần ĐỌC để lập báo giá, in phiếu, kiểm tồn. Đọc được không có nghĩa là
     * sửa được (chốt 07/10/2026: gara không sửa hàng của kho tổng).
     *
     * Dùng ở màn hình để nói đúng câu từ chối. Chốt THẬT nằm ở lớp cha —
     * updateById/deleteById đã lọc theo sở hữu nhờ cờ $_chungVaRieng, nên quên
     * gọi hàm này thì tệ nhất là lưu không ăn, không phải sửa trúng hàng kho tổng.
     */
    public function cuaToi($id){
        list($dk, $bd) = $this->dkSoHuuRieng($this->_table);
        return $this->firstRaw('SELECT * FROM `parts` WHERE `parts`.`id` = ? AND ' . $dk,
                               array_merge([(int) $id], $bd));
    }

    /**
     * Giới hạn truy vấn vào kho tổng (garage_id NULL) + hàng riêng của gara làm
     * việc — đường ĐỌC MỘT MẶT HÀNG mà chứng từ trỏ tới (getDetail, dungDuoc,
     * vatTheoHang, kemHangCuaPhieu).
     *
     * Công ty đã TẮT "Cho dùng chung dữ liệu từ tổng" (000125): hàng riêng +
     * đúng những món kho tổng ĐÃ NẰM trên chứng từ / trong kho của công ty đó.
     * Không giữ phần "đã dùng" thì tắt công tắc là phá chứng từ cũ: mở phiếu
     * nháp ra lưu lại bị chặn "mặt hàng không thuộc danh mục", báo thiếu tồn
     * không ra tên hàng, phiếu bảo hành mất tên sản phẩm. Món kho tổng CHƯA
     * dùng bao giờ thì vẫn không với tới được, kể cả gõ tay id.
     */
    private function locKhoTongVaGara($q){
        $g = self::garaLoc();
        if ($g === null) return $q;
        $an = $this->anHangTong();
        if ($an > 0){
            $daDung = $this->hangTongDaDung($an);
            return $q->where(function($s) use ($an, $daDung){
                $s->where('parts.garage_id', '=', $an);
                if (!empty($daDung)) $s->whereOrIn('parts.id', $daDung);
            });
        }
        return $q->where(function($s) use ($g){ $s->whereNull('parts.garage_id'); $s->orWhere('parts.garage_id', '=', $g); });
    }

    /**
     * Giới hạn truy vấn vào những gì công ty làm việc NHÌN THẤY khi tra cứu /
     * kiểm trùng (findByCode, nextCode): như locKhoTongVaGara(), nhưng công ty
     * đã tắt dùng chung thì CHỈ hàng của nó, không kèm phần "đã dùng".
     */
    private function locTamNhin($q){
        $an = $this->anHangTong();
        return $an > 0 ? $q->where('parts.garage_id', '=', $an) : $this->locKhoTongVaGara($q);
    }

    /**
     * Id công ty làm việc khi nó đã TẮT "Cho dùng chung dữ liệu từ tổng"
     * (000125) — tức phải giấu hàng kho tổng; 0 khi không phải giấu (đang bật,
     * công ty tổng, dòng lệnh chưa ép gara).
     */
    public function anHangTong(){
        return $this->anPhanChung();
    }

    /**
     * Id hàng KHO TỔNG mà công ty $garaId đã có trên chứng từ hoặc trong kho:
     * báo giá, hoá đơn bán, đơn mua, phiếu nhập / xuất / kiểm kê / chuyển kho,
     * phiếu bảo hành, đơn web, tồn kho, thẻ kho. Nháp cũng tính.
     *
     * Dùng cho công ty đã TẮT dùng chung: những món này là LỊCH SỬ của chính
     * công ty (chứng từ cũ phải mở / in / lưu lại được), khác với danh mục kho
     * tổng nó không còn được chọn thêm. Nhớ theo request (Model::quenBoNhoGara()
     * xoá).
     *
     * @return int[]
     */
    public function hangTongDaDung($garaId = null){
        $g = $garaId === null ? self::garaLoc() : $garaId;
        $g = (int) $g;
        if ($g <= 0) return [];
        $khoa = 'hangTongDaDung:' . $g;
        if (!array_key_exists($khoa, self::$_nhoTheoGara)){
            $ra = [];
            foreach ($this->cauHangCuaCongTy(true) as $cau){
                try {
                    $dong = $this->getRaw('SELECT DISTINCT x.`part_id` FROM (' . $cau . ') x
                                             JOIN `parts` p ON p.`id` = x.`part_id` AND p.`garage_id` IS NULL', [$g]);
                } catch (\Throwable $e){ continue; }   // bảng chưa có ở CSDL cũ — bỏ qua câu đó
                foreach ((array) $dong as $r) $ra[(int) $r['part_id']] = true;
            }
            self::$_nhoTheoGara[$khoa] = array_keys($ra);
        }
        return self::$_nhoTheoGara[$khoa];
    }

    /**
     * Câu SELECT `part_id` của từng loại chứng từ / kho THUỘC một công ty
     * (một dấu `?` = id công ty). Mỗi câu chạy riêng chứ không UNION cả mười
     * câu: bảng nào thiếu (CSDL cũ) thì chỉ bỏ câu đó, không đổ cả hàm.
     *
     * @param bool $kemKho true = kèm tồn kho + thẻ kho (không chỉ chứng từ)
     */
    private function cauHangCuaCongTy($kemKho){
        $ds = [
            'SELECT i.`part_id` FROM `quotation_items` i JOIN `quotations` h ON h.`id` = i.`quotation_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `sales_invoice_items` i JOIN `sales_invoices` h ON h.`id` = i.`invoice_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `purchase_order_items` i JOIN `purchase_orders` h ON h.`id` = i.`po_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `goods_receipt_items` i JOIN `goods_receipts` h ON h.`id` = i.`receipt_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `goods_issue_items` i JOIN `goods_issues` h ON h.`id` = i.`issue_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `stock_take_items` i JOIN `stock_takes` h ON h.`id` = i.`take_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `warehouse_transfer_items` i JOIN `warehouse_transfers` h ON h.`id` = i.`transfer_id` WHERE h.`garage_id` = ?',
            'SELECT i.`part_id` FROM `order_items` i JOIN `orders` h ON h.`id` = i.`order_id` WHERE h.`garage_id` = ?',
            'SELECT h.`part_id` FROM `warranty_requests` h WHERE h.`garage_id` = ? AND h.`part_id` IS NOT NULL',
        ];
        if ($kemKho){
            $ds[] = 'SELECT s.`part_id` FROM `stocks` s JOIN `warehouses` w ON w.`id` = s.`warehouse_id` WHERE w.`garage_id` = ?';
            $ds[] = 'SELECT s.`part_id` FROM `stock_cards` s JOIN `warehouses` w ON w.`id` = s.`warehouse_id` WHERE w.`garage_id` = ?';
        }
        return $ds;
    }

    /**
     * Thêm vào danh sách ô chọn ($ds, dạng theoNguon / choGara) những mặt hàng
     * ĐANG NẰM TRÊN PHIẾU mà danh sách chưa có.
     *
     * Màn Sửa phiếu dựng ô chọn từ danh sách hàng; dòng nào trỏ vào mặt hàng
     * không có trong đó thì ô chọn trống, bấm Lưu là mất dòng mà không có lỗi
     * nào báo. Gặp ngay khi công ty TẮT dùng chung: hàng kho tổng biến khỏi ô
     * chọn nhưng vẫn nằm trên phiếu nháp cũ. Chỉ đọc qua locKhoTongVaGara()
     * nên không thể kéo hàng riêng của công ty khác vào.
     */
    public function kemHangCuaPhieu(array $ds, array $partIds){
        $co = [];
        foreach ($ds as $r) $co[(int) $r['id']] = true;
        $thieu = [];
        foreach ($partIds as $pid){
            $pid = (int) $pid;
            if ($pid > 0 && !isset($co[$pid])) $thieu[$pid] = $pid;
        }
        if (empty($thieu)) return $ds;

        $rows = $this->locKhoTongVaGara(
            $this->table($this->_table)
                 ->select('`parts`.`id`, `parts`.`code`, `parts`.`name`, `parts`.`item_type`, '
                        . '`parts`.`price`, `parts`.`sale_price`, `parts`.`price` AS `gia_tong`, '
                        . '`parts`.`vat_in`, `parts`.`vat_out`, NULL AS `gia_rieng`, '
                        . '(`parts`.`garage_id` IS NOT NULL) AS `hang_rieng`, `part_units`.`name` AS `unit_name`')
                 ->leftJoinOn('part_units', 'parts.unit_id', 'part_units.id')
                 ->whereIn('parts.id', array_values($thieu))
        )->get();
        if (empty($rows)) return $ds;

        $imgs = $this->primaryImageMap();
        foreach ($rows as $r){
            $r['image'] = isset($imgs[(int) $r['id']]) ? $imgs[(int) $r['id']] : '';
            $ds[] = $r;
        }
        usort($ds, function($a, $b){ return strcmp(mb_strtolower($a['name']), mb_strtolower($b['name'])); });
        return $ds;
    }

    /**
     * Số liệu để CẢNH BÁO trước khi tắt dùng chung cho công ty $garaId:
     *
     *   chung_tu   số mặt hàng kho tổng đang nằm trên chứng từ của công ty
     *   ton_kho    số mặt hàng kho tổng công ty đang còn tồn (> 0)
     *   da_chon    số mặt hàng kho tổng đã chọn ở Danh mục của công ty
     *   xep_chung  số hàng RIÊNG của công ty đang xếp vào danh mục / thương
     *              hiệu / hãng / xuất xứ / đơn vị tính / thông số của Tân Phát
     *
     * Đọc thẳng theo $garaId (người hỏi là Tân Phát, đứng ở màn Quản lý công ty).
     */
    public function thongKeTruocKhiTat($garaId){
        $g  = (int) $garaId;
        $ra = ['chung_tu' => 0, 'ton_kho' => 0, 'da_chon' => 0, 'xep_chung' => 0];
        if ($g <= 0) return $ra;

        $tren = [];
        foreach ($this->cauHangCuaCongTy(false) as $cau){
            try {
                foreach ((array) $this->getRaw('SELECT DISTINCT x.`part_id` FROM (' . $cau . ') x
                                                  JOIN `parts` p ON p.`id` = x.`part_id` AND p.`garage_id` IS NULL', [$g]) as $r){
                    $tren[(int) $r['part_id']] = true;
                }
            } catch (\Throwable $e){ /* bảng chưa có ở CSDL cũ — bỏ qua */ }
        }
        $ra['chung_tu'] = count($tren);

        $dem = function($sql, $b){
            try { $r = $this->firstRaw($sql, $b); } catch (\Throwable $e){ return 0; }
            return !empty($r['c']) ? (int) $r['c'] : 0;
        };
        $ra['ton_kho'] = $dem('SELECT COUNT(*) AS c FROM (
                                 SELECT s.`part_id` FROM `stocks` s
                                   JOIN `warehouses` w ON w.`id` = s.`warehouse_id`
                                   JOIN `parts` p ON p.`id` = s.`part_id` AND p.`garage_id` IS NULL
                                  WHERE w.`garage_id` = ?
                                  GROUP BY s.`part_id` HAVING SUM(s.`quantity`) > 0) t', [$g]);
        $ra['da_chon'] = $dem('SELECT COUNT(*) AS c FROM `garage_part_prices` gpp
                                 JOIN `parts` p ON p.`id` = gpp.`part_id` AND p.`garage_id` IS NULL
                                WHERE gpp.`garage_id` = ? AND gpp.`status` = 1', [$g]);
        $ra['xep_chung'] = $dem('SELECT COUNT(*) AS c FROM `parts` p
                                   LEFT JOIN `part_categories` c ON c.`id` = p.`category_id`
                                   LEFT JOIN `part_brands` b ON b.`id` = p.`brand_id`
                                   LEFT JOIN `part_manufacturers` m ON m.`id` = p.`manufacturer_id`
                                   LEFT JOIN `part_origins` o ON o.`id` = p.`origin_id`
                                   LEFT JOIN `part_units` u ON u.`id` = p.`unit_id`
                                  WHERE p.`garage_id` = ?
                                    AND ((c.`id` IS NOT NULL AND c.`garage_id` IS NULL)
                                      OR (b.`id` IS NOT NULL AND b.`garage_id` IS NULL)
                                      OR (m.`id` IS NOT NULL AND m.`garage_id` IS NULL)
                                      OR (o.`id` IS NOT NULL AND o.`garage_id` IS NULL)
                                      OR (u.`id` IS NOT NULL AND u.`garage_id` IS NULL)
                                      OR EXISTS (SELECT 1 FROM `part_attribute_values` v
                                                   JOIN `part_attributes` a ON a.`id` = v.`attribute_id` AND a.`garage_id` IS NULL
                                                  WHERE v.`part_id` = p.`id`))', [$g]);
        return $ra;
    }

    /**
     * Trong $ids, mặt hàng nào ĐANG LÊN WEBSITE của gian hàng đang mở (cùng
     * luật chiHangLenWeb). Dùng để lọc "phụ kiện đi kèm" ở trang chi tiết: danh
     * sách đó lưu theo id lúc khai hàng, không tự biết món nào gian hàng này
     * không bán (công ty đã tắt dùng chung, hàng kho tổng chưa chọn làm).
     * @return int[]
     */
    public function idLenWeb(array $ids){
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];
        $q = $this->chiHangLenWeb($this->table($this->_table)->select('`parts`.`id`'))->whereIn('parts.id', $ids);
        return array_map('intval', array_column((array) $q->get(), 'id'));
    }

    /**
     * Trong $ids, mặt hàng nào gara làm việc ĐƯỢC dùng trên chứng từ: hàng kho
     * tổng hoặc hàng riêng CỦA CHÍNH gara đó. Hàng riêng của gara khác bị loại —
     * gửi id của nó lên form là in ra được tên / mã hàng riêng của gara kia.
     * @return int[]
     */
    public function dungDuoc(array $ids){
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];
        $q = $this->locKhoTongVaGara($this->table($this->_table)->select('`id`')->whereIn('id', $ids));
        return array_map('intval', array_column((array) $q->get(), 'id'));
    }

    /**
     * VAT riêng của nhiều mặt hàng một lượt (khách 25/11/2026).
     *
     * @param string $cot 'vat_in' (đơn mua) | 'vat_out' (báo giá, hoá đơn)
     * @return array [part_id => float|null] — null = "theo phiếu"
     *
     * Lọc kho tổng + hàng riêng của gara làm việc như getDetail(): hàng riêng
     * của gara khác thì coi như không có VAT riêng (nó cũng đã bị dungDuoc()
     * chặn khỏi chứng từ).
     */
    public function vatTheoHang(array $ids, $cot = 'vat_out'){
        $cot = $cot === 'vat_in' ? 'vat_in' : 'vat_out';
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (empty($ids)) return [];
        $q = $this->locKhoTongVaGara($this->table($this->_table)->select('`id`, `' . $cot . '`')->whereIn('id', $ids));
        $ra = [];
        foreach ((array) $q->get() as $r){
            $ra[(int) $r['id']] = $r[$cot] !== null ? (float) $r[$cot] : null;
        }
        return $ra;
    }

    /**
     * Mặt hàng gara làm việc dùng được trên chứng từ (hoá đơn, phiếu bảo hành,
     * phiếu kho): KHO TỔNG + DANH MỤC CỦA GARA (hàng riêng + hàng tổng gara đã
     * chọn, giá theo bảng giá riêng). Bản của gara thắng khi trùng id — nó mang
     * giá riêng. Thay cho getForSelect() ở màn của gara: getForSelect() chỉ có
     * kho tổng nên hàng / dịch vụ riêng của gara không lên được hoá đơn.
     */
    public function choGara($chiHangCoKho = false){
        $map = [];
        foreach ($this->theoNguon(self::NGUON_TONG, 0, $chiHangCoKho) as $r) $map[(int) $r['id']] = $r;
        /* garaLoc() chứ không gara_hien_tai_id(): trên web hai cái là một, nhưng
           garaLoc() còn tôn trọng Model::trongGara() — và theoNguon(NGUON_TONG)
           ngay trên đã hỏi theo garaLoc(). Hai nửa của một danh sách phải nói
           về cùng một công ty. */
        $gid = (int) self::garaLoc();
        if ($gid > 0){
            foreach ($this->theoNguon(self::NGUON_GARA, $gid, $chiHangCoKho) as $r) $map[(int) $r['id']] = $r;
        }
        $ds = array_values($map);
        usort($ds, function($a, $b){ return strcmp(mb_strtolower($a['name']), mb_strtolower($b['name'])); });
        return $ds;
    }

    /**
     * Ô chọn hàng của BÁO CÁO KHO (Thẻ kho, Biến động tồn) — xem lịch sử, không
     * lập phiếu mới.
     *
     * Như choGara(true), nhưng công ty đã TẮT dùng chung vẫn chọn được những
     * món kho tổng đã đi qua kho / chứng từ của nó: đó là lịch sử nhập xuất của
     * chính công ty, Tồn kho vẫn liệt kê, giấu khỏi đây là có tồn mà không mở
     * được thẻ kho.
     */
    public function choBaoCaoKho(){
        $ds = $this->choGara(true);
        return $this->anHangTong() > 0 ? $this->kemHangCuaPhieu($ds, $this->hangTongDaDung()) : $ds;
    }

    /**
     * Mã tự sinh theo tiền tố, ví dụ nextCode('DV-') -> 'DV-0001'.
     *
     * Đọc số ĐUÔI của mọi mã cùng tiền tố rồi +1, chứ không đếm số dòng: xoá
     * một dịch vụ giữa chừng là số dòng tụt xuống và mã mới đè lên mã cũ.
     * Vẫn kiểm tra lại bằng findByCode() phòng khi có mã nhập tay chen vào.
     */
    public function nextCode($prefix){
        $rows = $this->locKhoTongVaGara($this->table($this->_table)->select('`code`')
                     ->whereLike('code', $prefix . '%'))->get();

        $max = 0;
        foreach ($rows ?: [] as $r){
            if (preg_match('/(\d+)$/', $r['code'], $m)) $max = max($max, (int) $m[1]);
        }

        for ($i = $max + 1; $i < $max + 1000; $i++){
            $ma = $prefix . str_pad($i, 4, '0', STR_PAD_LEFT);
            if (empty($this->findByCode($ma))) return $ma;
        }
        return $prefix . time();
    }

    /**
     * Slug chưa ai dùng, sinh từ $ten. $boQuaId là chính bản ghi đang sửa.
     *
     * Màn hình Dịch vụ không có ô slug (khách chỉ nhập tên + tiền) nên phải tự
     * né trùng ở đây; hai dịch vụ trùng tên là chuyện thường ("Thay dầu").
     */
    public function slugTrong($ten, $boQuaId = null){
        $goc = slugify($ten);
        if ($goc === '') $goc = 'dich-vu';

        $slug = $goc;
        for ($i = 2; $i < 1000; $i++){
            $co = $this->findBySlug($slug);
            if (empty($co) || ($boQuaId !== null && (int) $co['id'] === (int) $boQuaId)) return $slug;
            $slug = $goc . '-' . $i;
        }
        return $goc . '-' . time();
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
        // part_fitments để ON DELETE CASCADE nên liên kết tự xoá theo.
        return $this->deleteById($id);
    }
}
