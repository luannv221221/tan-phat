<?php
/**
 * Menu dọc bên trái.
 *
 * - $listModules : do AppServiceProvider share ra (mọi module có trong bảng modules)
 * - route('admin/<link>') : trả truthy nếu user có quyền view -> dùng để lọc link
 * - Highlight: so link với URL hiện tại ($_GET['module'])
 *
 * Icon dùng Lucide (sprite nhúng trong master_admin.php), gọi qua icon().
 */

$currentUrl = isset($_GET['module']) ? trim($_GET['module'], '/') : '';

/* NGỮ CẢNH WEBSITE (12/11/2026) — xem ngu_canh_website() ở functions.php.
   `products` có HAI LỐI VÀO trên menu: một ở nhóm Hàng hoá và một ở Quản lý
   website mở cùng màn đó với `?nguon=web`.

   DANH MỤC HÀNG HOÁ KHÔNG CÓ LỐI VÀO Ở QUẢN LÝ WEBSITE — khách chốt 12/11/2026:
   "bỏ cái danh mục hàng hoá ở quản lý website đi, nó không hợp lý". Danh mục là
   dữ liệu nền dùng chung cho kho, báo giá, hoá đơn; website chỉ là một nơi nó
   hiện ra, không phải nơi nó thuộc về. Lần trước em kê nó vào nhóm này như một
   lối tắt rồi tới lần sau còn định dựng ngữ cảnh riêng cho nó — cả hai đều sai
   hướng, và đã gỡ hết. Lối ảo ghi là
   '<module>@web'. Chỉ MỘT trong hai lối được sáng tại một thời điểm: sáng cả
   hai thì người dùng không biết mình đang đứng ở đâu — đó chính là cái khách
   chê ở bản lối tắt ("bấm mục trên mà mục dưới cũng bật"). */
$coLoiAo = ['products'];
$nguonWeb = function_exists('ngu_canh_website') && ngu_canh_website();

$isActive = function ($link) use ($currentUrl, $coLoiAo, $nguonWeb) {
    if (substr($link, -4) === '@web') {
        $goc = substr($link, 0, -4);
        return $nguonWeb && ($currentUrl === 'admin/' . $goc
            || strpos($currentUrl, 'admin/' . $goc . '/') === 0);
    }
    $khop = $currentUrl === 'admin/' . $link
        || strpos($currentUrl, 'admin/' . $link . '/') === 0;
    // đang ở ngữ cảnh website thì lối "thường" của module có lối ảo không sáng
    if ($khop && $nguonWeb && in_array($link, $coLoiAo, true)) return false;
    return $khop;
};

/**
 * Bố cục menu — xếp theo TẦN SUẤT DÙNG THẬT của một gara.
 *
 * Gara vận hành thủ công là chính, web chỉ là kênh bán thêm. Nên thứ tự là:
 * việc làm hằng ngày ở quầy trước (bán hàng, kho), rồi tới dữ liệu nền
 * (hàng hoá, danh mục xe), rồi khách hàng. Ba nhóm nội dung web bị đẩy hẳn
 * xuống một khu riêng vì cả tuần mới đụng tới một lần.
 *
 * `products` ("Quản lý hàng hoá") trước đây nằm chung nhóm với tin tức/banner.
 * Đó là danh mục sản phẩm lõi, không phải nội dung website — nay về nhóm
 * "Hàng hoá", đứng cạnh chính các danh mục phụ trợ của nó.
 *
 * `services` ("Dịch vụ") nằm NGAY DƯỚI `products` trong cùng nhóm chứ không
 * tách thành nhóm riêng: dịch vụ vẫn là dòng trong bảng `parts`, và một nhóm
 * chỉ chứa đúng một mục thì bấm hai lần mới tới nơi.
 */
$menuGroups = [
    // --- Khu 1: việc hằng ngày ở quầy ---
    /* `partners` (Đối tượng khách/NCC) ĐÃ ẩn khỏi menu 02/10/2026 rồi KHÔI PHỤC
       ngay trong ngày. Đây là nơi KHAI khách và nhà cung cấp — thêm mới, sửa,
       xoá, đặt mã và MST. Màn CSKH › Khách hàng là nơi CHĂM SÓC: xem lại danh
       sách đó, xếp nhóm và liên hệ (Zalo, gọi, nhắn tin, email).

       Hai màn cùng sửa MỘT dòng `partners`, nhưng phân vai rõ chứ không trùng
       nhau: khai ở đây, chăm sóc ở kia. */
    /* `insurers` (danh muc bao hiem) dung trong nhom Ban hang, canh `partners`:
       no la MOT DANH MUC DOI TAC nua, va cho duy nhat dung toi no la luc lap
       bao gia. Dat thanh nhom rieng cho mot muc thi bam hai lan moi toi noi. */
    /* MUA HÀNG (29/10/2026) — đứng TRƯỚC Bán hàng, đúng thứ tự tài liệu vẽ và
       đúng mạch việc: mua về rồi mới bán ra. `partners` có mặt ở CẢ HAI nhóm —
       tài liệu ghi rõ "nhà cc (link của đối tượng)", tức cùng một màn Đối
       tượng, vào từ hai lối. Menu chỉ vẽ link user có quyền nên không sinh
       thêm quyền nào; đây là lối tắt, không phải màn thứ hai. */
    'Mua hàng'           => ['purchase-orders', 'serials', 'partners'],
    'Bán hàng'           => ['quotations', 'sales-invoices', 'orders', 'partners', 'insurers', 'bao-cao-ban-hang'],
    // Kế toán đứng NGAY SAU Bán hàng: phiếu thu sinh ra từ hoá đơn bán,
    // phiếu chi từ phiếu nhập — tiền vào tiền ra là bước kế tiếp của việc
    // bán hàng, chưa phải một khu quản trị riêng.
    /* Hai danh mục nền (`acc-accounts`, `acc-voucher-types`) đứng SAU hai màn
       phiếu, dù phải khai chúng trước mới lập được phiếu: khai một lần rồi
       gần như không đụng nữa, còn phiếu thu / chi thì ngày nào cũng vào. Menu
       này xếp theo tần suất dùng thật, không theo thứ tự cài đặt. */
    /* `part-prices` (Bảng tính giá) NẰM Ở ĐÂY — khách yêu cầu 13/11/2026: "cho
       vào kế toán cho anh nhé, đừng để ở hàng hoá". Trước đó (11/11) nó đứng
       ngay sau `products` với lý do "bảng tính giá là danh sách hàng hoá nhìn từ
       phía giá"; khách nhìn nó là việc của giá vốn và lãi gộp, tức số liệu kế
       toán. Đứng SAU `bao-cao-ke-toan`: nó là việc làm theo kỳ (bấm Cập nhật giá
       hằng ngày / tuần / tháng), không phải việc hằng ngày như hai màn phiếu. */
    'Kế toán'            => ['phieu-thu', 'phieu-chi', 'bao-cao-ke-toan', 'part-prices', 'acc-voucher-types', 'acc-accounts'],
    /* `dat-hang-kho-tong` dung TRUOC `goods-receipts`: dat hang xong moi co
       phieu nhap de ghi so, di dung mot mach. */
    /* `ton-kho-dau-ky` xếp CUỐI nhóm Kho, cạnh Danh mục kho: nó là việc làm
       đúng MỘT LẦN lúc mở sổ, không phải việc hằng ngày — mà menu này xếp theo
       tần suất dùng thật. Đặt lên đầu thì ngày nào cũng phải đọc lướt qua một
       mục không bao giờ bấm nữa. Đúng thứ tự khách vẽ trong cây Kho hàng. */
    /* `bao-cao-nhap-xuat-ton` (30/11/2026) đứng NGAY SAU `ton-kho`: Tồn kho là
       tồn hôm nay, Nhập xuất tồn là tồn theo kỳ — cùng một câu hỏi nhìn theo
       hai mốc thời gian, nên đứng liền nhau. */
    'Kho'                => ['dat-hang-kho-tong', 'goods-receipts', 'goods-issues', 'transfers', 'stock-takes', 'ton-kho', 'bao-cao-nhap-xuat-ton', 'ton-kho-lau', 'bien-dong-ton', 'the-kho', 'ton-kho-dau-ky', 'warehouses', 'warehouse-locations'],
    // `garage-catalog` đứng ngay sau `services`: nó là danh mục hàng hoá nhìn
    // từ phía một gara, nên thuộc nhóm Hàng hoá chứ không phải nhóm Hệ thống.
    /* `part-prices` ĐÃ CHUYỂN SANG NHÓM KẾ TOÁN (13/11/2026) — xem ghi chú ở
       nhóm đó. Từng đứng ngay sau `products` từ 11/11/2026. */
    'Hàng hoá'           => ['products', 'services', 'garage-catalog', 'part-categories', 'attributes', 'product-brands', 'product-origins', 'product-manufacturers', 'product-units'],
    'Danh mục xe'        => ['car-brands', 'car-models', 'car-years', 'car-body-types', 'car-fuels', 'car-colors'],
    'CSKH'               => ['customers', 'customer-groups', 'vehicles', 'receptions', 'warranty', 'lich-bao-hanh', 'nhac-bao-tri', 'chat', 'contact-messages', 'reviews', 'newsletter', 'tai-khoan-web', 'bao-cao-cskh'],

    // --- Khu 2: trang bán hàng trên web ---
    /* `downloads` đứng cạnh `galleries`: cả hai là kho tệp cho khách — một
       bên ảnh/video để xem, một bên tài liệu để tải. (Tài liệu 05/11/2026) */
    /* `products@web` — "Sản phẩm website". Khách yêu cầu 12/11/2026: trong Quản
       lý website, mục Sản phẩm "chỉ cho những sản phẩm hiển thị ở website xuống,
       và khi thêm mới ở đó mặc định là sản phẩm hiển thị trên web".

       Là LỐI VÀO ẢO tới màn Hàng hoá với `?nguon=web` (xem $loiAo và
       ngu_canh_website()), KHÔNG phải module hay đường dẫn mới: cùng module
       `products`, cùng RoleMiddleware, không sinh thêm dòng quyền nào.

       KHÔNG NHẤC KHỎI NHÓM HÀNG HOÁ. `products` là danh mục hàng hoá lõi: phiếu
       nhập, phiếu xuất, báo giá, hoá đơn đều đọc nó — website chỉ là một trong
       những nơi nó hiện ra. Thủ kho muốn sửa đơn vị tính của một mã hàng không
       nên phải vào mục Quản lý website mới thấy.

       DANH MỤC HÀNG HOÁ KHÔNG CÓ MẶT Ở ĐÂY (khách chốt 12/11/2026: "nó không
       hợp lý") — xem ghi chú ở $coLoiAo. */
    'Quản lý website'    => ['products@web', 'news', 'news-categories', 'du-an', 'galleries', 'downloads', 'banners', 'menus', 'cau-hinh-website'],

    // --- Khu 3: quản trị ---
    // `modules` đứng NGAY SAU `groups`: hai màn hình này đi liền một mạch —
    // đăng ký màn hình ở Quản lý module rồi mới cấp quyền cho nhóm ở Nhóm >
    // Phân quyền. Tách xa nhau thì người dùng không thấy được mạch đó.
    // `garages` đứng TRƯỚC `users`: gara là đơn vị, nhân viên được gán vào gara
    // ở màn Người dùng — nên phải khai gara xong mới có gì mà chọn.
    'Hệ thống'           => ['garages', 'users', 'groups', 'modules', 'settings', 'thong-ke'],
];

/**
 * THỬ NGHIỆM 16/10/2026 — MENU GỌN CHO KHO TỔNG (_KHO_TONG_MENU_GON).
 *
 * Kho tổng không bán lẻ, không thu chi với khách, không chăm sóc khách và
 * không chạy trang web bán hàng — bốn nhóm đó là việc của GARA. Để nguyên
 * trên menu của Tân Phát thì mỗi lần vào phải đọc lướt qua bốn nhóm không
 * bao giờ bấm, và người mới nhìn vào không biết đâu mới là việc của mình.
 *
 * Đổi `_KHO_TONG_MENU_GON` về false ở config.php là trở lại menu cũ.
 *
 * CHỈ ẨN TRÊN MENU. Đường dẫn vẫn vào được — xem ghi chú ở config.php.
 */
/* DANH MUC CUA GARA — AN VOI KHO TONG (30/10/2026, theo yeu cau).
 *
 * Man do tra loi cau hoi "trong hang chung, gara toi lam nhung mon nao". Kho
 * tong khong co cau hoi do: danh muc chung CHINH LA cua no. Dung o ghe Tan
 * Phat thi man nay va man Quan ly hang hoa gan nhu trung nhau (17 dong / 18
 * dong), nhin khong ra khac cho nao — chinh anh cung hoi.
 *
 * KHONG gan vao _KHO_TONG_MENU_GON. Cong tac do la mot BAN THU ve bo cuc
 * menu, con day la mot su that ve nghiep vu: tat ban thu di thi su that do
 * van dung. Gan chung thi tat mot cai hoa tat ca hai.
 *
 * Chi an tren menu, giong moi cho khac — duong dan van vao duoc, va man do
 * tu noi ro vi sao kho tong khong dung no.
 */
if (!empty($garaHienTai['is_master'])){
    $menuGroups['Hàng hoá'] = array_values(array_diff($menuGroups['Hàng hoá'], ['garage-catalog']));
}

/* Cong ty da TAT "Cho dung chung du lieu tu tong" (000125) khong thay hang kho
 * tong nen khong dat hang kho tong duoc — an muc do khoi menu. Duong dan van vao
 * duoc va man do tu noi ly do (cung nep voi garage-catalog ngay tren). */
if (empty($garaHienTai['is_master']) && isset($garaHienTai['dung_chung_tong'])
    && (int) $garaHienTai['dung_chung_tong'] === 0 && isset($menuGroups['Kho'])){
    $menuGroups['Kho'] = array_values(array_diff($menuGroups['Kho'], ['dat-hang-kho-tong']));
}

$anNhom  = [];
$menuDon = [];
if (defined('_KHO_TONG_MENU_GON') && _KHO_TONG_MENU_GON && !empty($garaHienTai['is_master'])){
    $anNhom = ['Bán hàng', 'Kế toán', 'CSKH', 'Quản lý website'];

    /* "Quản lý các gara" ra MỘT MỤC RIÊNG ngoài menu, không nằm trong Hệ thống.
       Với kho tổng thì đây là màn hình chính của họ — danh sách gara đang dùng
       phần mềm — chứ không phải một mục cài đặt bấm vài tháng một lần.

       Rút khỏi nhóm Hệ thống luôn: để cả hai chỗ thì cùng một màn hiện hai lần
       trên một menu, người dùng tưởng là hai thứ khác nhau. */
    $menuDon['garages'] = 'factory';
    $menuGroups['Hệ thống'] = array_values(array_diff($menuGroups['Hệ thống'], ['garages']));

    /* ĐƠN HÀNG PHẢI Ở LẠI, dù cả nhóm Bán hàng bị ẩn — sửa 12/11/2026.
       Lý do viết ở đầu khối là "kho tổng ... không chạy trang web bán hàng".
       Câu đó SAI: gian hàng của Tân Phát đang nhận đơn thật, mọi đơn web hiện
       có trong CSDL đều mang garage_id = 1. Đơn vẫn lưu đúng chỗ, nhưng người
       của Tân Phát không có lối nào trên menu để tới xem — khách đặt thử xong
       đi tìm không thấy, tưởng đơn rơi mất (anh báo 12/11/2026).

       Ra MỘT MỤC RIÊNG chứ không mở lại cả nhóm Bán hàng: báo giá, hoá đơn,
       phiếu thu chi thì đúng là việc của gara, bản thử nghiệm menu gọn vẫn
       giữ nguyên ý của nó. */
    $menuDon['orders'] = 'shopping-cart';

    /* CẤU HÌNH WEBSITE CŨNG Ở LẠI — sửa 12/11/2026, cùng lý do với Đơn hàng.
       Cùng ngày, tên website / logo / hotline / địa chỉ được chuyển từ Cấu hình
       chung (nằm trong nhóm Hệ thống, luôn hiện) sang Cấu hình website (nằm
       trong nhóm Quản lý website, bị ẩn ở trên). Không dặn gì thêm thì Tân
       Phát mất lối vào để sửa nhận diện của chính mình — mà Tân Phát CÓ website
       thật (tp01 / etek.rikkeiedu.org trong garage_domains) và có đơn thật.

       Chỉ ra MỘT MỤC này, không mở lại cả nhóm: bài viết, banner, menu website
       vẫn do bản thử "menu gọn" quyết định — câu hỏi đó chưa ai đóng, và mở
       cả nhóm là đổi nó sau lưng người ta. */
    $menuDon['cau-hinh-website'] = 'folder-open';

    /* BẢNG TÍNH GIÁ CŨNG Ở LẠI — 13/11/2026, cùng họ lỗi với Đơn hàng và Cấu hình
       website ở trên. Khách chuyển nó từ nhóm Hàng hoá sang nhóm Kế toán, mà bản
       thử "menu gọn" ẩn cả nhóm Kế toán khỏi menu Tân Phát. Chuyển mà không dặn
       gì thêm thì Tân Phát đang vào được màn này bằng menu hôm qua, hôm nay hết
       lối vào — không ai quyết định chuyện đó, nó chỉ là hậu quả của việc dời.

       Ra MỘT MỤC RIÊNG chứ không mở lại nhóm Kế toán: phiếu thu / chi vẫn là việc
       của gara, ý của bản thử vẫn nguyên. Nếu Tân Phát thực sự không dùng bảng
       giá thì bỏ dòng này là xong, nhưng đó là quyết định của khách chứ không
       phải của việc dời menu. */
    $menuDon['part-prices'] = 'receipt';
}
foreach ($anNhom as $g) unset($menuGroups[$g]);

$groupIcons = [
    'Mua hàng'           => 'truck',
    'Bán hàng'           => 'shopping-cart',
    'Kế toán'            => 'receipt',
    'Kho'                => 'warehouse',
    'Hàng hoá'           => 'cog',
    'Danh mục xe'        => 'car',
    'CSKH'               => 'headset',
    'Quản lý website'    => 'folder-open',
    'Hệ thống'           => 'sliders-horizontal',
];

// Nhóm nào MỞ ĐẦU một khu vực thì vẽ vạch ngăn phía trên. Để dạng danh sách
// chứ không viết cứng một tên, sau này tách thêm khu chỉ cần thêm vào đây.
$groupSeparators = ['Quản lý website', 'Hệ thống'];

// Mục con trong nhóm không có icon (giống mẫu), nên không cần bảng icon riêng.

// Chỉ giữ module user có quyền, index theo link
$allowed = [];
if (!empty($listModules)) {
    foreach ($listModules as $m) {
        if (route('admin/' . $m['link'])) {
            $allowed[$m['link']] = $m;
        }
    }
}

/* LỐI VÀO ẢO — dùng ĐÚNG quyền của module gốc, không sinh module hay dòng
   quyền nào. Ai xem được Hàng hoá thì thấy "Sản phẩm website"; ai không thì
   không. Hai lối cùng mở một màn, cùng một RoleMiddleware. */
$loiAo = [
    'products@web' => ['products', 'Sản phẩm website', 'products?nguon=web'],
];
foreach ($loiAo as $khoa => $a) {
    if (isset($allowed[$a[0]])) {
        $allowed[$khoa] = ['name' => $a[1], 'link' => $khoa, 'url' => $a[2]];
    }
}

// KHÔNG có nhóm "Khác". Module nào không nằm trong $menuGroups thì không lên menu.
// Chiều ngược lại cũng đúng: tên có trong $menuGroups mà bảng `modules` không có
// dòng tương ứng thì nút vẫn không mọc ra — phải khai module bằng migration.
//
// Phân hệ kế toán cũ (accounts, vouchers, journal, so-cai...) đã bị gỡ HẲN: mã
// nguồn từ commit 12b18ac, còn 9 bảng + 13 dòng `modules` + 40 dòng quyền thì từ
// migration 000048. Nhóm "Kế toán" ở trên là làm LẠI TỪ ĐẦU (migration 000082),
// hiện mới có chỗ đứng trên menu, chưa có nghiệp vụ.
?>
<aside class="adm-sidebar">

    <?php
    /* NHẬN DIỆN CỦA ĐƠN VỊ ĐANG LÀM VIỆC — LOGO và TÊN CÔNG TY khai ở màn
       Cấu hình (chốt 26/10/2026, theo yêu cầu).

       Ô này từng là một cái nhà xám dùng chung, rồi là chữ cái đầu của tên
       đơn vị. Cả hai đều bị bỏ: chúng là hình thay thế, mà chỗ này phải là
       nhận diện thật của đơn vị. CHƯA KHAI LOGO thì KHÔNG VẼ Ô NÀO — chỉ còn
       tên công ty, sạch hơn một chữ cái không mang thông tin gì.

       TÊN LẤY TỪ CẤU HÌNH chứ không lấy cột `name` của bảng `garages`: cột đó
       là tên gara do Tân Phát đặt lúc mở ("Gara mẫu Sài Gòn"), còn ô Tên ở
       màn Cấu hình là tên doanh nghiệp do chính họ khai ("Công ty TNHH…") —
       đó mới là thứ chủ gara muốn thấy trên trang quản trị của mình. Chưa khai
       thì vẫn rơi về tên gara, không để trống.

       cau_hinh_in_an() chứ không đọc thẳng bảng: gara khai nhận diện được ở
       hai nơi (Tân Phát khai hộ ở Quản lý gara, gara tự sửa ở Cấu hình) và
       hàm đó là chỗ đã gộp hai nguồn, dùng chung với biểu mẫu in — nhờ vậy
       logo và tên trên menu luôn khớp với tờ báo giá in ra.

       TÊN VIẾT TẮT ĐỨNG TRƯỚC TÊN ĐẦY ĐỦ (yêu cầu 29/10/2026). Tên đầy đủ
       ("Công ty TNHH Phụ tùng Ô tô Tân Phát" — 35 ký tự) trong sidebar 232px
       phải kẹp lại hai dòng mới vừa; ô Tên viết tắt ở Cấu hình là chỗ để chủ
       gara tự chọn cái ngắn. Chưa khai thì vẫn lấy tên đầy đủ, không để trống. */
    $__cf   = cau_hinh_in_an();
    $__ten  = !empty($__cf['site_short_name']) ? $__cf['site_short_name']
            : (!empty($__cf['site_name']) ? $__cf['site_name']
            : (!empty($garaHienTai['name']) ? $garaHienTai['name'] : 'Tân Phát'));
    $__logo = !empty($__cf['logo']) ? media_url($__cf['logo']) : '';
    ?>
    <a href="<?php echo _WEB_URL.'/admin'; ?>" class="adm-brand <?php echo $__logo === '' ? 'adm-brand--khong-logo' : ''; ?>">
        <?php if ($__logo !== ''): ?>
        <span class="adm-brand__tile adm-brand__tile--logo">
            <img src="<?php echo e($__logo); ?>" alt="<?php echo e($__ten); ?>"/>
        </span>
        <?php endif; ?>
        <div class="adm-brand__name"><?php echo e($__ten); ?></div>
        <?php /* Ảnh đại diện (Hồ sơ của tôi, 25/11/2026) đứng trước tên người dùng;
                 chưa đặt ảnh thì chỉ có tên như trước. */ ?>
        <div class="adm-brand__role"><?php if (!empty($infoUser['avatar'])): ?><img class="adm-brand__avatar" src="<?php echo e(media_url($infoUser['avatar'])); ?>" alt=""/><?php endif; ?><?php echo e(!empty($infoUser['name']) ? $infoUser['name'] : 'Quản trị viên'); ?></div>
    </a>

    <nav class="adm-nav">
        <ul>

            <li>
                <a href="<?php echo _WEB_URL.'/admin'; ?>"
                   class="adm-nav__link <?php echo ($currentUrl === 'admin' || $currentUrl === '') ? 'is-active' : ''; ?>"
                   title="Tổng quan">
                    <?php echo icon('gauge'); ?>
                    <span class="adm-nav__text">Tổng quan</span>
                </a>
            </li>

            <?php /* MỤC ĐƠN — màn hình đứng thẳng ngoài menu, không gói trong
                     nhóm nào. Hiện chỉ dùng cho "Quản lý các gara" ở bản menu
                     gọn của kho tổng; $menuDon rỗng thì khối này không vẽ gì. */ ?>
            <?php $veDon = 0; ?>
            <?php foreach ($menuDon as $link => $ic): if (!isset($allowed[$link])) continue; ?>
            <?php $veDon++; ?>
            <li>
                <a href="<?php echo e(_WEB_URL.'/admin/'.$link); ?>"
                   class="adm-nav__link <?php echo $isActive($link) ? 'is-active' : ''; ?>"
                   title="<?php echo e($allowed[$link]['name']); ?>">
                    <?php echo icon($ic); ?>
                    <span class="adm-nav__text"><?php echo e($allowed[$link]['name']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>

            <?php $drawn = 0; ?>
            <?php foreach ($menuGroups as $groupName => $links): ?>
                <?php
                // các link trong nhóm mà user có quyền
                $visible = [];
                foreach ($links as $l) { if (isset($allowed[$l])) { $visible[] = $l; } }
                if (empty($visible)) { continue; }

                // nhóm mở nếu có 1 link đang active
                $groupActive = false;
                foreach ($visible as $l) { if ($isActive($l)) { $groupActive = true; break; } }

                // Vạch ngăn khu vực. Chỉ vẽ khi ĐÃ có nhóm nào hiện phía trên —
                // user quyền hẹp có thể không thấy nhóm nào ở khu trước, lúc đó
                // vạch sẽ nằm chỏng chơ trên đỉnh menu.
                /* Mục đơn vẽ ở trên thì nhóm ĐẦU TIÊN phải có vạch ngăn, nếu không
                   "Quản lý các gara" dính liền vào nhóm Kho như thể là mục con. */
                $sep = ($drawn > 0 && in_array($groupName, $groupSeparators, true))
                    || ($drawn === 0 && $veDon > 0);
                $drawn++;
                ?>
                <li class="adm-group <?php echo $groupActive ? 'is-open' : ''; ?> <?php echo $sep ? 'adm-group--sep' : ''; ?>">
                    <?php /* title: sidebar hẹp nên nhãn dài bị cắt còn "Quản lý hàng ...",
                             và ở chế độ thu gọn thì nhãn bị ẩn hẳn. Dùng title chứ không
                             vẽ tooltip bằng CSS vì .adm-nav có overflow-x:hidden — tooltip
                             tràn ra ngoài sẽ bị cắt cụt. */ ?>
                    <a href="#" class="adm-nav__link <?php echo $groupActive ? 'is-active' : ''; ?>"
                       title="<?php echo e($groupName); ?>">
                        <?php echo icon($groupIcons[$groupName]); ?>
                        <span class="adm-nav__text"><?php echo e($groupName); ?></span>
                        <?php echo icon('chevron-down', 'adm-nav__caret'); ?>
                    </a>
                    <ul class="adm-sub">
                        <?php foreach ($visible as $l): $m = $allowed[$l]; ?>
                            <li>
                                <a href="<?php echo e(_WEB_URL.'/admin/'.(isset($m['url']) ? $m['url'] : $l)); ?>"
                                   class="adm-nav__link <?php echo $isActive($l) ? 'is-active' : ''; ?>"
                                   title="<?php echo e($m['name']); ?>">
                                    <span class="adm-nav__text"><?php echo e($m['name']); ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>
            <?php endforeach; ?>

        </ul>
    </nav>

    <div class="adm-sidebar__foot">
        <button type="button" class="adm-collapse-btn" aria-label="Thu gọn menu">
            <?php echo icon('chevron-left'); ?>
        </button>
    </div>
</aside>
