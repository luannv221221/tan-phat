<?php
//File cấu hình route (phiên bản web)
/*
 * Có 2 cách làm:
 * - Cách 1: Dùng Class (Giống Laravel)
 * - Cách 2: Dùng mảng (Giống Codeigniter)
 *
 *
 * */

use App\core\Route;

Route::group('admin', function(){

   //Trang tổng quan admin
   Route::get('/', 'admin/dashboard');

   //Trang danh sách group
   Route::get('groups', 'admin/groups');
   
   //Trang thêm group
   Route::get('groups/add', 'admin/groups/add');
   
   Route::post('groups/add', 'admin/groups/postAdd');
   
   //Trang sửa group
   Route::get('groups/edit/(\d+)', 'admin/groups/edit/$1'); 
   
   Route::post('groups/edit/(\d+)', 'admin/groups/postEdit/$1');

   //Trang xoá group
   Route::get('groups/delete/(\d+)', 'admin/groups/delete/$1');

   //Trang phân quyền
   Route::get('groups/permission/(\d+)', 'admin/groups/permission/$1');

   Route::post('groups/permission/(\d+)', 'admin/groups/postPermission/$1');

   /* Quản lý module — đăng ký màn hình admin để phân quyền được.
      Đặt cạnh groups vì hai màn hình này đi liền một mạch: đăng ký module ở
      đây rồi mới cấp quyền cho từng nhóm ở groups/permission. */
   Route::get('modules',                 'admin/modules');
   Route::get('modules/add',             'admin/modules/add');
   Route::post('modules/add',            'admin/modules/postAdd');
   Route::get('modules/edit/(\d+)',      'admin/modules/edit/$1');
   Route::post('modules/edit/(\d+)',     'admin/modules/postEdit/$1');
   Route::get('modules/delete/(\d+)',    'admin/modules/delete/$1');

   /* Quản lý gara — đơn vị kinh doanh. Kho, nhân viên, báo giá đều thuộc về
      một gara. Đặt cạnh users vì nhân viên được gán vào gara ở màn Người dùng. */
   Route::get('garages',                 'admin/garages');
   Route::get('garages/add',             'admin/garages/add');
   Route::post('garages/add',            'admin/garages/postAdd');
   Route::get('garages/edit/(\d+)',      'admin/garages/edit/$1');
   Route::post('garages/edit/(\d+)',     'admin/garages/postEdit/$1');
   Route::get('garages/delete/(\d+)',    'admin/garages/delete/$1');
   // Gara đã có dữ liệu thì chỉ khoá / mở được, không xoá
   Route::get('garages/toggle/(\d+)',    'admin/garages/toggle/$1');

   /* TÊN MIỀN CỦA GARA — địa chỉ nào phục vụ gara nào.
      Nằm dưới `garages` chứ không thành module riêng: đây là một thuộc tính của
      gara, và module riêng thì phải cấp quyền riêng cho một việc mà ai sửa được
      gara đều phải làm được. Ba đường dưới nhận ID CỦA DÒNG TÊN MIỀN (không
      phải id gara) — controller tự tra ra gara rồi kiểm quyền `edit` của gara
      đó, vì RoleMiddleware chỉ gác được tới mức `garages/...` là quyền `view`. */
   Route::get('garages/ten-mien/(\d+)',         'admin/garages/tenMien/$1');
   Route::post('garages/ten-mien/(\d+)',        'admin/garages/postTenMien/$1');
   Route::get('garages/ten-mien-chinh/(\d+)',   'admin/garages/tenMienChinh/$1');
   Route::get('garages/ten-mien-tat/(\d+)',     'admin/garages/tenMienToggle/$1');
   Route::get('garages/ten-mien-xoa/(\d+)',     'admin/garages/tenMienXoa/$1');
   /* Danh muc ke toan cua cong ty — Tan Phat gan / bo gan tai khoan + loai phieu
      dung chung cho tung cong ty (anh chot 26/11/2026). POST kiem quyen edit trong controller. */
   Route::get('garages/ke-toan/(\d+)',          'admin/garages/keToan/$1');
   Route::post('garages/ke-toan/(\d+)',         'admin/garages/postKeToan/$1');
   /* Không còn route đổi gara (22/09/2026): các gara độc lập, gara làm việc
      luôn là gara của tài khoản — xem gara_hien_tai(). */

   /* Danh mục của gara — tầng 2 của "danh mục tổng".
      Không có /add, /edit/{id} kiểu CRUD: toàn bộ việc chọn hàng + đặt giá làm
      trên một trang, vì người dùng cần nhìn cả danh mục tổng lẫn phần mình đã
      chọn cùng lúc mới quyết được. */
   Route::get('garage-catalog',              'admin/garagecatalog');
   Route::post('garage-catalog/chon',        'admin/garagecatalog/postChon');
   Route::post('garage-catalog/them-rieng',  'admin/garagecatalog/postThemRieng');
   Route::get('garage-catalog/xoa-rieng/(\d+)', 'admin/garagecatalog/xoaRieng/$1');

   //Route users

   /* Khách hàng CỦA GARA (bảng `partners`, loại khách) — cùng bản ghi với màn
      Đối tượng. Xe khai ở màn Xe của khách (vehicles/add?ve=customer). Không có
      route xoá: khách đã có xe, phiếu; ngừng giao dịch thì tắt. */
   Route::get('customers', 'admin/customers');
   Route::get('customers/add', 'admin/customers/add');
   Route::post('customers/add', 'admin/customers/postAdd');
   Route::get('customers/edit/(\d+)', 'admin/customers/edit/$1');
   Route::post('customers/edit/(\d+)', 'admin/customers/postEdit/$1');
   Route::get('customers/toggle/(\d+)', 'admin/customers/toggle/$1');

   /* Tài khoản website (bảng `members`) — CHỈ Tân Phát. Khách tự đăng ký trên
      website; không có thêm, không có xoá, chỉ sửa / khoá / mở. */
   Route::get('tai-khoan-web', 'admin/taikhoanweb');
   Route::get('tai-khoan-web/edit/(\d+)', 'admin/taikhoanweb/edit/$1');
   Route::post('tai-khoan-web/edit/(\d+)', 'admin/taikhoanweb/postEdit/$1');
   Route::get('tai-khoan-web/toggle/(\d+)', 'admin/taikhoanweb/toggle/$1');

   Route::get('users', 'admin/users');

   Route::get('users/add', 'admin/users/add');

   Route::post('users/add', 'admin/users/postAdd');

   Route::get('users/edit/(\d+)', 'admin/users/edit/$1');

   Route::post('users/edit/(\d+)', 'admin/users/postEdit/$1');

   Route::get('users/delete/(\d+)', 'admin/users/delete/$1');

   /* Dịch vụ — cùng bảng `parts` với hàng hoá (item_type = 'service'), chỉ
      khác màn hình nhập: gọn còn tên + tiền. Xem app/controllers/admin/Services.php */
   Route::get('services', 'admin/services');
   Route::get('services/add', 'admin/services/add');
   Route::post('services/add', 'admin/services/postAdd');
   Route::get('services/edit/(\d+)', 'admin/services/edit/$1');
   Route::post('services/edit/(\d+)', 'admin/services/postEdit/$1');
   Route::get('services/delete/(\d+)', 'admin/services/delete/$1');

   /* Biểu mẫu in báo giá / hoá đơn. Cùng một route lo hai đường ra:
      không tham số -> mở trang in (Ctrl+P ra PDF); ?word=1 -> tải file .doc. */
   Route::get('quotations/print/(\d+)', 'admin/quotations/inAn/$1');
   Route::get('sales-invoices/print/(\d+)', 'admin/salesinvoices/inAn/$1');
   /* Nút "Gửi" ở danh sách hoá đơn (18/11/2026): trả JSON link thanh toán công khai
      + tin nhắn soạn sẵn. GET để tự đi qua Auth + quyền XEM hoá đơn như các tuyến
      GET khác của nhóm admin; việc ghi duy nhất là sinh mã link lần đầu, gọi lại
      ra đúng mã cũ. */
   Route::get('sales-invoices/link-thanh-toan/(\d+)', 'admin/salesinvoices/linkThanhToan/$1');

   //Route products (Quản lý phụ tùng — CRUD đầy đủ + gán đời xe)
   Route::get('products', 'admin/products');
   Route::get('products/add', 'admin/products/add');
   Route::post('products/add', 'admin/products/postAdd');
   Route::get('products/edit/(\d+)', 'admin/products/edit/$1');
   Route::post('products/edit/(\d+)', 'admin/products/postEdit/$1');
   Route::get('products/delete/(\d+)', 'admin/products/delete/$1');
   // Thư viện ảnh phụ tùng (TASK_77)
   Route::post('products/images/(\d+)', 'admin/products/postImages/$1');
   Route::get('products/image-delete/(\d+)', 'admin/products/imageDelete/$1');
   Route::get('products/image-primary/(\d+)', 'admin/products/imagePrimary/$1');
   // Import phụ tùng từ Excel/CSV (TASK_78)
   Route::get('products/import', 'admin/products/import');
   Route::post('products/import', 'admin/products/postImport');
   Route::get('products/import-template', 'admin/products/importTemplate');
   // Tìm phụ tùng (JSON) cho ô chọn phụ kiện đi kèm (TASK_81)
   Route::get('products/search-json', 'admin/products/searchJson');
   // Xuất catalogue CSV (TASK_85)
   Route::get('products/export', 'admin/products/export');

   /* BẢNG TÍNH GIÁ — giá vốn + giá bán theo từng nhóm khách (khách chốt 11/11/2026).
      Màn CHỈ ĐỌC, nên chỉ có một tuyến xem.

      Lệnh "Tính lại giá" cố ý nằm dưới `edit/`: RoleMiddleware kiểm quyền
      theo nhánh `.../edit/*` có sẵn, nên việc ghi đè cả bảng giá đòi quyền
      `edit` mà không phải thêm một cơ chế phân quyền thứ hai. Đặt tên khác
      (vd `part-prices/tinh-lai`) thì middleware chỉ đòi `view` — ai xem được
      bảng giá cũng tính lại được. */
   Route::get('part-prices', 'admin/partprices');
   Route::post('part-prices/edit/tinh-lai', 'admin/partprices/postTinhlai');
   /* Đặt lịch tự cập nhật (ngày / tuần / tháng) ngay trên màn Bảng tính giá — khách
      yêu cầu 13/11/2026. NẰM DƯỚI `edit/` để RoleMiddleware đòi quyền `edit`, như
      lệnh tính lại: ai tự tay tính lại được thì được dặn nó tự tính lại. */
   Route::post('part-prices/edit/lich', 'admin/partprices/postLich');

   /* =========================================================
    * CMS NỘI DUNG — Tin tức + Danh mục tin + Dự án (portfolio) + Thư viện
    * ========================================================= */
   $cmsModules = [
       'news'            => 'news',              // Tin tức
       'news-categories' => 'newscategories',    // Danh mục tin
       'du-an'           => 'projectportfolio',  // Dự án (KHÁC Projects/Mã vụ việc)
       'galleries'       => 'galleries',         // Thư viện ảnh/video
       'menus'           => 'menus',             // Menu website
       'banners'         => 'banners',           // Banner slider trang chủ
       'downloads'       => 'downloads',         // Tệp tải về (tài liệu 05/11/2026)
   ];
   foreach ($cmsModules as $url => $controller){
       Route::get($url,                 'admin/'.$controller);
       Route::get($url.'/add',          'admin/'.$controller.'/add');
       Route::post($url.'/add',         'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',   'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',  'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)', 'admin/'.$controller.'/delete/$1');
   }
   /* MENU WEBSITE: kéo thả đổi thứ tự / đổi cấp, lưu cả cây một lần.
      Tuyến CHỈ CÓ POST, và là tuyến GHI -> RoleMiddleware đòi quyền ghi trên
      module `menus` (xem core/Route.php::post()). */
   Route::post('menus/sap-xep', 'admin/menus/postSapXep');

   /* Tải về: đổi token = thu hồi mọi link TRỰC TIẾP đã phát ra.
      Dùng chung quyền `edit` của module downloads (kiểm trong controller). */
   Route::get('downloads/doi-token/(\d+)', 'admin/downloads/doiToken/$1');

   // Thư viện: quản lý ảnh/video trong album
   Route::post('galleries/images/(\d+)', 'admin/galleries/postImages/$1');
   Route::post('galleries/add-video/(\d+)', 'admin/galleries/addVideo/$1');
   Route::get('galleries/item-delete/(\d+)', 'admin/galleries/itemDelete/$1');

   /* =========================================================
    * DANH MỤC XE + DANH MỤC PHỤ TÙNG
    *
    * Mỗi danh mục có controller riêng trong app/controllers/admin/
    * (kế thừa thẳng App\core\Controller) và view riêng
    * app/views/admin/<route-base>/*.
    *
    * URL dùng gạch ngang (car-body-types) cho đẹp; controller đích
    * phải viết liền vì App::handleUrl() chỉ ucfirst() đoạn cuối
    * để tìm file (car-body-types -> Car-body-types.php, không tồn tại).
    *
    * Vòng lặp dưới chỉ nối URL -> controller; 6 route/danh mục giống
    * hệt nhau nên gom lại cho gọn, không liên quan tới base class.
    * ========================================================= */

   $lookupModules = [
       'car-body-types'        => 'carbodytypes',
       'car-fuels'             => 'carfuels',
       'car-colors'            => 'carcolors',
       'product-brands'        => 'productbrands',
       'product-origins'       => 'productorigins',
       'product-manufacturers' => 'productmanufacturers',
       'product-units'         => 'productunits',
   ];

   /* =========================================================
    * DANH MỤC XE CÓ QUAN HỆ (Ưu tiên 1)
    *
    * Cùng dạng 6 route/controller như trên, nhưng controller phức tạp hơn
    * (dropdown phụ thuộc, upload logo, cây cha-con) — xem từng file controller.
    * ========================================================= */
   $relationalModules = [
       'car-brands'      => 'carbrands',       // Hãng xe (upload logo)
       'car-models'      => 'carmodels',       // Model xe (dropdown hãng + kiểu dáng)
       'car-years'       => 'caryears',        // Đời xe (cascade hãng -> model)
       'part-categories' => 'partcategories',  // Danh mục phụ tùng (cây cha-con)
       'attributes'      => 'attributes',       // Thông số kỹ thuật (TASK_90)
   ];

   $lookupModules = array_merge($lookupModules, $relationalModules);

   foreach ($lookupModules as $url => $controller){
       Route::get($url,                    'admin/'.$controller);
       Route::get($url.'/add',             'admin/'.$controller.'/add');
       Route::post($url.'/add',            'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',      'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',     'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)',    'admin/'.$controller.'/delete/$1');
   }

   /* =========================================================
    * ĐỐI TƯỢNG (khách hàng / nhà cung cấp) — dùng chung Bán hàng & Kho
    * ========================================================= */
   // Đối tượng khách hàng / nhà cung cấp (dùng chung cho Bán hàng & Kho)
   $accModules = [
       'partners'   => 'partners',    // Đối tượng khách/NCC
   ];
   foreach ($accModules as $url => $controller){
       Route::get($url,                 'admin/'.$controller);
       Route::get($url.'/add',          'admin/'.$controller.'/add');
       Route::post($url.'/add',         'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',   'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',  'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)', 'admin/'.$controller.'/delete/$1');
   }

   /* =========================================================
    * KHO (WH) — theo KHO_BAN_HANG_SPEC.md
    *
    * Danh mục kho + phiếu nhập/xuất (CRUD giống nhau) + báo cáo tồn/thẻ kho.
    * URL gạch ngang -> controller viết liền (App::handleUrl chỉ ucfirst đoạn cuối).
    * ========================================================= */
   $whModules = [
       'warehouses'     => 'warehouses',      // Danh mục kho
       'goods-receipts' => 'goodsreceipts',   // Phiếu nhập kho
       'goods-issues'   => 'goodsissues',     // Phiếu xuất kho
   ];
   foreach ($whModules as $url => $controller){
       Route::get($url,                 'admin/'.$controller);
       Route::get($url.'/add',          'admin/'.$controller.'/add');
       Route::post($url.'/add',         'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',   'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',  'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)', 'admin/'.$controller.'/delete/$1');
   }
   // Phiếu nhập/xuất: ghi sổ / huỷ ghi sổ (cập nhật tồn + KT-6)
   Route::get('goods-receipts/post/(\d+)',   'admin/goodsreceipts/post/$1');
   Route::get('goods-receipts/unpost/(\d+)', 'admin/goodsreceipts/unpost/$1');
   Route::get('goods-issues/post/(\d+)',     'admin/goodsissues/post/$1');
   Route::get('goods-issues/unpost/(\d+)',   'admin/goodsissues/unpost/$1');
   // Báo cáo kho (chỉ xem)
   Route::get('ton-kho', 'admin/tonkho');
   Route::get('the-kho', 'admin/thekho');

   // KHO-2: điều chuyển kho + kiểm kê
   $whOps = [
       'transfers'   => 'transfers',    // Điều chuyển kho
       'stock-takes' => 'stocktakes',   // Kiểm kê kho
   ];
   foreach ($whOps as $url => $controller){
       Route::get($url,                 'admin/'.$controller);
       Route::get($url.'/add',          'admin/'.$controller.'/add');
       Route::post($url.'/add',         'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',   'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',  'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)', 'admin/'.$controller.'/delete/$1');
   }
   Route::get('transfers/post/(\d+)',     'admin/transfers/post/$1');
   Route::get('transfers/unpost/(\d+)',   'admin/transfers/unpost/$1');
   Route::get('stock-takes/post/(\d+)',   'admin/stocktakes/post/$1');
   Route::get('stock-takes/unpost/(\d+)', 'admin/stocktakes/unpost/$1');

   // KHO-3: vị trí trong kho (cây tối đa 5 cấp) + báo cáo hàng tồn lâu (chỉ xem)
   Route::get('warehouse-locations',              'admin/warehouselocations');
   Route::get('warehouse-locations/add',          'admin/warehouselocations/add');
   Route::post('warehouse-locations/add',         'admin/warehouselocations/postAdd');
   Route::get('warehouse-locations/edit/(\d+)',   'admin/warehouselocations/edit/$1');
   Route::post('warehouse-locations/edit/(\d+)',  'admin/warehouselocations/postEdit/$1');
   Route::get('warehouse-locations/delete/(\d+)', 'admin/warehouselocations/delete/$1');
   Route::get('ton-kho-lau', 'admin/tonkholau');
   Route::get('bien-dong-ton', 'admin/biendongton');
   /* Bao cao nhap xuat ton (muc 6 file khach, 30/11/2026) — chi xem: dau ky /
      nhap / xuat / cuoi ky theo khoang ngay, doc tu the kho (stock_cards). */
   Route::get('bao-cao-nhap-xuat-ton', 'admin/baocaonhapxuatton');

   /* =========================================================
    * BÁN HÀNG (SAL) — khép vòng doanh thu + công nợ khách
    *
    * Báo giá (không tác động kế toán) + Hoá đơn bán (ghi sổ sinh bút toán
    * doanh thu/thuế/giá vốn + trừ tồn). Công nợ khách xem ở admin/debt.
    * ========================================================= */
   $salModules = [
       'quotations'     => 'quotations',    // Báo giá
       'sales-invoices' => 'salesinvoices', // Hoá đơn bán
   ];
   foreach ($salModules as $url => $controller){
       Route::get($url,                 'admin/'.$controller);
       Route::get($url.'/add',          'admin/'.$controller.'/add');
       Route::post($url.'/add',         'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',   'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',  'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)', 'admin/'.$controller.'/delete/$1');
   }
   /* Chép từ báo giá cũ — hai endpoint JSON cho form Lập báo giá.
      Dùng chung quyền `add` của module quotations (kiểm trong controller). */
   Route::get('quotations/copy-list',       'admin/quotations/copyList');
   Route::get('quotations/copy-lines/(\d+)', 'admin/quotations/copyLines/$1');

   // Báo giá: đổi trạng thái + chuyển thành hoá đơn
   Route::get('quotations/set-status/(\d+)', 'admin/quotations/setStatus/$1');
   Route::get('quotations/convert/(\d+)',    'admin/quotations/convert/$1');
   /* Đơn bán đã chốt -> lập phiếu xuất kho (nháp) với phần còn lại; lập được
      nhiều lần, hết hàng trên đơn thì thôi (khách 30/11/2026). Quyền THÊM phiếu
      xuất kiểm trong controller. */
   Route::get('quotations/xuat-kho/(\d+)',   'admin/quotations/xuatKho/$1');
   // Hoá đơn: ghi sổ / huỷ ghi sổ (KT-6 + trừ tồn)
   /* Chép dòng hàng từ chứng từ cũ. ?tu=hoadon|baogia chọn nguồn; endpoint
      riêng chứ không dùng lại của quotations vì hai lẽ: quyền phải gác theo
      `sales-invoices/add` (người chỉ được lập hoá đơn vẫn phải chép được), và
      kết quả ở đây còn kèm tồn kho của kho đang chọn. */
   Route::get('sales-invoices/copy-list',       'admin/salesinvoices/copyList');
   Route::get('sales-invoices/copy-lines/(\d+)', 'admin/salesinvoices/copyLines/$1');

   Route::get('sales-invoices/post/(\d+)',   'admin/salesinvoices/post/$1');
   Route::get('sales-invoices/unpost/(\d+)', 'admin/salesinvoices/unpost/$1');
   // Hoá đơn điện tử nội bộ (phát hành / thu hồi / xuất XML)
   Route::post('sales-invoices/einvoice/(\d+)',        'admin/salesinvoices/issueEinvoice/$1');
   Route::get('sales-invoices/einvoice-revoke/(\d+)',  'admin/salesinvoices/revokeEinvoice/$1');
   Route::get('sales-invoices/einvoice-xml/(\d+)',     'admin/salesinvoices/einvoiceXml/$1');
   // Báo cáo bán hàng (chỉ xem)
   Route::get('bao-cao-ban-hang', 'admin/salesreport');

   /* =========================================================
    * KẾ TOÁN — PHIẾU THU / PHIẾU CHI
    *
    * Mới dựng CHỖ ĐỨNG: hai màn hình đã khai trong bảng `modules`
    * (migration 000082) nên hiện được trên menu trái, nhưng chưa có
    * nghiệp vụ — vào thì ra trang "đang xây dựng".
    *
    * Phải đăng ký route thật chứ không bỏ trống: Route::is() trả TRUE
    * cho đường dẫn chưa khai (không có route thì không có middleware để
    * hỏi), nên bỏ trống là nút hiện ra cho MỌI tài khoản, kể cả nhóm
    * chưa được cấp quyền. Có route thì RoleMiddleware mới gác được.
    * ========================================================= */
   /* DAT HANG KHO TONG — man cua GARA. Mot lan dat sinh hai phieu nhap/xuat
      o trang thai nhap (xem DatHangNoiBoModel). */
   Route::get('dat-hang-kho-tong',       'admin/dathangkhotong');
   Route::post('dat-hang-kho-tong/dat',  'admin/dathangkhotong/postDat');

   /* TON KHO DAU KY — so gara dang co luc bat dau dung phan mem.
      Khong co /edit, /delete: import ra PHIEU NHAP NHAP, moi viec soat / ghi
      so / huy / xoa deu lam o man Phieu nhap kho, noi da co du chot. */
   Route::get('ton-kho-dau-ky',          'admin/tonkhodauky');
   Route::get('ton-kho-dau-ky/file-mau', 'admin/tonkhodauky/fileMau');
   Route::post('ton-kho-dau-ky/import',  'admin/tonkhodauky/postImport');

   /* KE TOAN — hai danh muc nen (tai lieu khach gui 14/10/2026).
      `acc-accounts`      cay tai khoan (111 -> 1111 -> 111A)
      `acc-voucher-types` loai phieu: ma, ten, thu/chi, cap tai khoan no–co */
   Route::get('acc-accounts',                 'admin/accaccounts');
   Route::get('acc-accounts/add',             'admin/accaccounts/add');
   Route::post('acc-accounts/add',            'admin/accaccounts/postAdd');
   Route::get('acc-accounts/edit/(\d+)',      'admin/accaccounts/edit/$1');
   Route::post('acc-accounts/edit/(\d+)',     'admin/accaccounts/postEdit/$1');
   Route::get('acc-accounts/delete/(\d+)',    'admin/accaccounts/delete/$1');

   Route::get('acc-voucher-types',              'admin/accvouchertypes');
   Route::get('acc-voucher-types/add',          'admin/accvouchertypes/add');
   Route::post('acc-voucher-types/add',         'admin/accvouchertypes/postAdd');
   Route::get('acc-voucher-types/edit/(\d+)',   'admin/accvouchertypes/edit/$1');
   Route::post('acc-voucher-types/edit/(\d+)',  'admin/accvouchertypes/postEdit/$1');
   Route::get('acc-voucher-types/delete/(\d+)', 'admin/accvouchertypes/delete/$1');

   /* PHIEU THU / PHIEU CHI — hai man sinh doi, nghiep vu chung o
      AccVoucherBase. Khong co duong /delete: chung tu tien chi HUY duoc
      (status 1 -> 0), xem ghi chu dau AccVouchersModel.
      /ghi-so (16/12/2026): nhap <-> da ghi so. Chi phieu DA GHI SO moi vao so
      quy, moi tru cong no, moi cong "da thu" cua don ban. */
   Route::get('phieu-thu',                 'admin/phieuthu');
   Route::get('phieu-thu/add',             'admin/phieuthu/add');
   Route::post('phieu-thu/add',            'admin/phieuthu/postAdd');
   Route::get('phieu-thu/edit/(\d+)',      'admin/phieuthu/edit/$1');
   Route::post('phieu-thu/edit/(\d+)',     'admin/phieuthu/postEdit/$1');
   Route::get('phieu-thu/huy/(\d+)',       'admin/phieuthu/huy/$1');
   Route::get('phieu-thu/ghi-so/(\d+)',    'admin/phieuthu/ghiSo/$1');
   Route::get('phieu-thu/in/(\d+)',        'admin/phieuthu/in/$1');
   /* So du ban dau cua SO QUY (form o the So quy, Bao cao ke toan). Dat duoi
      phieu-thu chu khong duoi bao-cao-ke-toan: bao cao chi co quyen `view`,
      khong co duong ghi (BaoCaoVaBaoHiemTest). RoleMiddleware doi quyen GHI
      phieu thu; Phieuthu::postSoDuQuy() doi them quyen SUA ca thu lan chi. */
   Route::post('phieu-thu/so-du-quy',      'admin/phieuthu/postSoDuQuy');

   Route::get('phieu-chi',                 'admin/phieuchi');
   Route::get('phieu-chi/add',             'admin/phieuchi/add');
   Route::post('phieu-chi/add',            'admin/phieuchi/postAdd');
   Route::get('phieu-chi/edit/(\d+)',      'admin/phieuchi/edit/$1');
   Route::post('phieu-chi/edit/(\d+)',     'admin/phieuchi/postEdit/$1');
   Route::get('phieu-chi/huy/(\d+)',       'admin/phieuchi/huy/$1');
   Route::get('phieu-chi/ghi-so/(\d+)',    'admin/phieuchi/ghiSo/$1');
   Route::get('phieu-chi/in/(\d+)',        'admin/phieuchi/in/$1');

   /* BAO CAO KE TOAN — nam bao cao tai lieu yeu cau, gop vao mot man bon
      the (?tab=). Chi xem, khong co duong ghi nao. */
   Route::get('bao-cao-ke-toan', 'admin/baocaoketoan');

   /* DANH MUC BAO HIEM — dung khi lap bao gia co phan "bao hiem tra". */
   Route::get('insurers',              'admin/insurers');
   Route::get('insurers/add',          'admin/insurers/add');
   Route::post('insurers/add',         'admin/insurers/postAdd');
   Route::get('insurers/edit/(\d+)',   'admin/insurers/edit/$1');
   Route::post('insurers/edit/(\d+)',  'admin/insurers/postEdit/$1');
   Route::get('insurers/delete/(\d+)', 'admin/insurers/delete/$1');

   /* MUA HANG — don mua + serial (tai lieu 29/10/2026).
      Don mua la buoc TRUOC phieu nhap kho: ghi mua gi cua ai, serial tung
      chiec, hoa don NCC. Tu don mua bam mot nut de sinh phieu nhap. */
   Route::get('purchase-orders',                    'admin/purchaseorders');
   Route::get('purchase-orders/add',                'admin/purchaseorders/add');
   Route::post('purchase-orders/add',               'admin/purchaseorders/postAdd');
   Route::get('purchase-orders/edit/(\d+)',         'admin/purchaseorders/edit/$1');
   Route::post('purchase-orders/edit/(\d+)',        'admin/purchaseorders/postEdit/$1');
   Route::get('purchase-orders/delete/(\d+)',       'admin/purchaseorders/delete/$1');
   Route::get('purchase-orders/chot/(\d+)',         'admin/purchaseorders/chot/$1');
   Route::get('purchase-orders/mo-lai/(\d+)',       'admin/purchaseorders/moLai/$1');
   /* POST: sinh ra mot phieu nhap kho that, khong duoc de GET go thang vao
      dia chi la tao phieu. Chi tao duoc MOT lan — xem controller. */
   Route::post('purchase-orders/tao-phieu-nhap/(\d+)', 'admin/purchaseorders/taoPhieuNhap/$1');

   /* KHAI SERIAL SAU KHI ĐƠN ĐÃ LƯU — tài liệu khách 05/11/2026, CRM mục 2:
      "Thêm serial theo phiếu mua (chọn phiếu mua) tránh làm từ lúc tạo đơn mua".
      Màn riêng chứ không phải một phần của form lập đơn: lúc lập đơn hàng chưa
      về, chưa ai cầm được cái tem để đọc số. */
   Route::get('purchase-orders/serial/(\d+)',  'admin/purchaseorders/serial/$1');
   Route::post('purchase-orders/serial/(\d+)', 'admin/purchaseorders/postSerial/$1');

   /* QUAN LY SERIAL — CHI DOC. Khong co duong ghi nao: serial khai o Don mua,
      sua o day la tach serial khoi nguon mua. */
   Route::get('serials', 'admin/serials');

   /* THEM NHANH MOT DONG DANH MUC — nut + canh moi o chon tren moi man.
      Mot duong dung chung; controller tu kiem quyen THEM o dung man danh muc
      tuong ung, nen nut nay khong thanh duong vong qua phan quyen. */
   Route::post("them-nhanh/danh-muc", "admin/themnhanh/danhMuc");
   /* THEM NHANH KHACH ngay tren man tao don (anh nhan 11/12/2026). Khach can ho
      ten + SDT nen khong dung chung hop "chi co ten" cua danh muc. Controller
      kiem quyen THEM o man Khach hang / Doi tuong. */
   Route::post("them-nhanh/khach", "admin/themnhanh/khach");

   /* ĐỔI MẬT KHẨU của chính tài khoản đang đăng nhập (khách nhắn 11/11/2026:
      "thiếu đổi password em nhé").

      KHÔNG có module `doi-mat-khau` trong bảng `modules`, cố ý: đổi mật khẩu
      của chính mình không phải một quyền để cấp hay thu. Nhờ thế chỉ cần đăng
      nhập là vào được, giống `dia-gioi` ngay dưới.

      TUYẾN POST ĐẶT TRÙNG TÊN TUYẾN GET — nay chỉ còn là cho gọn, không còn
      là chuyện an toàn. Khi viết dòng này (11/11/2026) `Route::post()` chưa
      ghi tuyến vào nhóm `admin/*`, nên đặt tên khác (`doi-mat-khau/luu`) là
      tuyến POST đó mất luôn AuthMiddleware. Lỗ ấy đã vá ngay sau đó — xem
      core/Route.php::post() — nên giờ đặt tên nào cũng được bảo vệ. */
   /* LỐI TẮT TRÊN THANH TRÊN CÙNG do từng người tự đặt (khách yêu cầu 12/11/2026).
      Cũng KHÔNG có module `loi-tat`, cùng lý do với đổi mật khẩu: lối tắt của
      chính mình không phải một quyền để cấp hay thu. Mọi POST ở đây chỉ sửa
      dòng của người đang đăng nhập — xem app/controllers/admin/Loitat.php. */
   Route::get('loi-tat',            'admin/loitat');
   Route::post('loi-tat',           'admin/loitat/postLuu');
   Route::post('loi-tat/mac-dinh',  'admin/loitat/postMacDinh');

   /* Từ 25/11/2026 GET `doi-mat-khau` chỉ còn chuyển sang trang Hồ sơ của tôi
      (dấu trang cũ vẫn dùng được); POST `doi-mat-khau` vẫn là NƠI DUY NHẤT đổi
      mật khẩu — form trong trang hồ sơ gửi thẳng vào đây. */
   Route::get('doi-mat-khau',  'admin/doimatkhau');
   Route::post('doi-mat-khau', 'admin/doimatkhau/postDoi');

   /* HỒ SƠ CỦA TÔI — khách ghi 25/11/2026: "Cho sửa profile thay cho đổi mật
      khẩu, ảnh, tên, địa chỉ…". Người đang đăng nhập tự sửa tên / điện thoại /
      địa chỉ / ảnh đại diện của CHÍNH mình, cùng trang có phần đổi mật khẩu.
      KHÔNG có module `ho-so`, cùng lý do với đổi mật khẩu và lối tắt. */
   Route::get('ho-so',  'admin/hoso');
   Route::post('ho-so', 'admin/hoso/postLuu');

   /* Tỉnh / phường cho các ô chọn địa chỉ. Server gọi API ngoài rồi nhớ tạm;
      không có module `dia-gioi` trong bảng modules nên chỉ cần đăng nhập. */
   Route::get("dia-gioi/tinh",     "admin/diagioi/tinh");
   Route::get("dia-gioi/xa/(\d+)", "admin/diagioi/xa/$1");

   /* XE CUA KHACH + PHIEU TIEP NHAN
      Mot khach nhieu xe, mot xe nhieu phieu tiep nhan; bao gia / hoa don /
      bao hanh gan vao phieu tiep nhan. */
   foreach (["vehicles" => "vehicles", "receptions" => "receptions"] as $url => $ctl){
       Route::get($url,                  "admin/".$ctl);
       Route::get($url."/add",           "admin/".$ctl."/add");
       Route::post($url."/add",          "admin/".$ctl."/postAdd");
       Route::get($url."/edit/(\d+)",    "admin/".$ctl."/edit/$1");
       Route::post($url."/edit/(\d+)",   "admin/".$ctl."/postEdit/$1");
       Route::get($url."/delete/(\d+)",  "admin/".$ctl."/delete/$1");
   }
   // Danh muc xe cho o chon day chuyen hang -> model -> nam (JSON)
   Route::get("vehicles/models/(\d+)", "admin/vehicles/models/$1");
   Route::get("vehicles/years/(\d+)",  "admin/vehicles/years/$1");
   Route::get("vehicles/hang",         "admin/vehicles/hang");
   Route::get("vehicles/mau",          "admin/vehicles/mau");
   // Xe cua mot khach, cho o chon xe tren bao gia / hoa don / phieu bao hanh (JSON)
   Route::get("vehicles/xe-theo-khach/(\d+)", "admin/vehicles/xeTheoKhach/$1");
   /* Them nhanh ngay tren form: ca chiec xe cho khach dang chon.
      POST vi co ghi du lieu. */
   Route::post("vehicles/them-nhanh",    "admin/vehicles/themXeNhanh");
   // Phieu tiep nhan: doi trang thai
   Route::get("receptions/set-status/(\d+)", "admin/receptions/setStatus/$1");

   /* =========================================================
    * CSKH (Chăm sóc khách hàng) — theo CSKH_SPEC
    * ========================================================= */
   $cskhModules = [
       'warranty'        => 'warranty',        // Phiếu bảo hành
       'customer-groups' => 'customergroups',  // Nhóm khách hàng
   ];
   foreach ($cskhModules as $url => $controller){
       Route::get($url,                 'admin/'.$controller);
       Route::get($url.'/add',          'admin/'.$controller.'/add');
       Route::post($url.'/add',         'admin/'.$controller.'/postAdd');
       Route::get($url.'/edit/(\d+)',   'admin/'.$controller.'/edit/$1');
       Route::post($url.'/edit/(\d+)',  'admin/'.$controller.'/postEdit/$1');
       Route::get($url.'/delete/(\d+)', 'admin/'.$controller.'/delete/$1');
   }
   // Phiếu bảo hành: đổi trạng thái
   Route::get('warranty/set-status/(\d+)', 'admin/warranty/setStatus/$1');
   // CSKH-2: biên bản giao nhận thiết bị (lập / in / xoá) — dùng chung quyền warranty
   Route::get('warranty/handover-add/(\d+)',    'admin/warranty/handoverAdd/$1');
   Route::post('warranty/handover-store/(\d+)', 'admin/warranty/handoverStore/$1');
   Route::get('warranty/handover-print/(\d+)',  'admin/warranty/handoverPrint/$1');
   Route::get('warranty/handover-delete/(\d+)', 'admin/warranty/handoverDelete/$1');
   // Nhắc bảo trì tự động
   Route::get('nhac-bao-tri', 'admin/baotri');
   Route::post('nhac-bao-tri/save-config', 'admin/baotri/saveConfig');
   Route::get('nhac-bao-tri/mark/(\d+)', 'admin/baotri/markReminded/$1');
   Route::get('nhac-bao-tri/unremind/(\d+)', 'admin/baotri/unremind/$1');

   // Lịch bảo hành + Báo cáo CSKH (chỉ xem)
   Route::get('lich-bao-hanh', 'admin/warrantyschedule');
   Route::get('bao-cao-cskh',  'admin/cskhreport');
   // CSKH web: đăng ký bản tin + hộp thư liên hệ
   Route::get('newsletter', 'admin/subscribers');
   Route::get('newsletter/set-status/(\d+)', 'admin/subscribers/setStatus/$1');
   Route::get('newsletter/delete/(\d+)', 'admin/subscribers/delete/$1');
   Route::get('contact-messages', 'admin/contactmessages');
   Route::get('contact-messages/view/(\d+)', 'admin/contactmessages/view/$1');
   Route::get('contact-messages/set-status/(\d+)', 'admin/contactmessages/setStatus/$1');
   Route::get('contact-messages/delete/(\d+)', 'admin/contactmessages/delete/$1');

   // Kiểm duyệt đánh giá (TASK_84)
   Route::get('reviews', 'admin/reviews');
   Route::get('reviews/approve/(\d+)', 'admin/reviews/approve/$1');
   Route::get('reviews/hide/(\d+)',    'admin/reviews/hide/$1');
   Route::get('reviews/delete/(\d+)',  'admin/reviews/delete/$1');

   // Đơn hàng (storefront)
   Route::get('orders', 'admin/orders');
   Route::get('orders/edit/(\d+)', 'admin/orders/edit/$1');
   Route::get('orders/set-status/(\d+)', 'admin/orders/setStatus/$1');
   Route::get('orders/invoice/(\d+)', 'admin/orders/invoice/$1');
   Route::get('orders/delete/(\d+)', 'admin/orders/delete/$1');

   // Hỗ trợ / Chat (inbox)
   Route::get('chat', 'admin/chatadmin');
   Route::get('chat/view/(\d+)', 'admin/chatadmin/view/$1');
   Route::post('chat/reply/(\d+)', 'admin/chatadmin/reply/$1');
   Route::get('chat/poll/(\d+)', 'admin/chatadmin/poll/$1');       // man Hoi thoai tu hoi tin moi (26/11/2026)
   Route::post('chat/dang-go/(\d+)', 'admin/chatadmin/dangGo/$1'); // nhan vien dang go -> khach thay "dang tra loi"
   Route::get('chat/set-status/(\d+)', 'admin/chatadmin/setStatus/$1');
   Route::get('chat/delete/(\d+)', 'admin/chatadmin/delete/$1');

   // Thống kê truy cập
   Route::get('thong-ke', 'admin/thongke');

   // Cấu hình chung (liên hệ, mã số thuế, ngân hàng, giao diện website, SEO)
   Route::get('settings', 'admin/settings');
   Route::post('settings/save', 'admin/settings/save');

   /* CẤU HÌNH WEBSITE — tách khỏi Cấu hình chung 12/11/2026 theo yêu cầu
      khách. Vẫn do controller Settings xử lý: cùng hai bảng cấu hình, cùng
      quy tắc "gara tổng sửa mặc định chung, gara khác sửa riêng của mình",
      chỉ khác danh sách ô và chỗ đứng trên menu.

      ĐƯỜNG DẪN PHẢI BẮT ĐẦU BẰNG `cau-hinh-website` vì RoleMiddleware nhận ra
      module bằng cách so đầu đường dẫn với `modules`.`link`. Đặt là
      `settings/website` thì nó rơi vào module `settings` và mục menu riêng
      trở nên vô nghĩa. */
   Route::get('cau-hinh-website',       'admin/settings/website');
   Route::post('cau-hinh-website/save', 'admin/settings/saveWebsite');

   Route::get('khong-co-quyen', 'admin/dashboard/noPermission');

});

Route::get('dang-nhap', 'auth/login');

Route::post('dang-nhap', 'auth/postLogin');

Route::get('dang-xuat', 'auth/logout');

/* =========================================================
 * STOREFRONT (website công khai) — không thuộc group admin
 * nên KHÔNG bị AuthMiddleware/RoleMiddleware chặn.
 *
 * Trang chủ '/' -> controller mặc định Home (App::$controller='home').
 * ========================================================= */

// Danh sách + chi tiết sản phẩm (facet — TASK_92; gate tồn kho — TASK_79)
Route::get('san-pham', 'shop/index');

// Trang Khuyến mãi — dùng lại Shop::index nhưng ép bộ lọc promo.
// Phải đặt TRƯỚC route 'san-pham/([a-z0-9\-]+)' thì không sao vì khác tiền tố.
Route::get('khuyen-mai', 'shop/promo');
Route::post('san-pham/danh-gia', 'shop/postReview');   // gửi đánh giá (TASK_84)

// Gợi ý tìm kiếm (JSON) cho ô tìm ở thanh lọc header.
// Để tiền tố RIÊNG chứ không phải 'san-pham/goi-y': route chi tiết sản phẩm
// ngay dưới bắt mọi chuỗi a-z0-9- sau 'san-pham/', nên đặt chung tiền tố là
// phải canh thứ tự khai báo — tách hẳn ra thì không bao giờ đụng nhau.
Route::get('tim-kiem/goi-y', 'shop/suggest');

Route::get('san-pham/([a-z0-9\-]+)', 'shop/detail/$1');

// Giỏ hàng -> yêu cầu báo giá (TASK_83/94)
Route::get('gio-hang', 'cart/index');
Route::post('gio-hang/them', 'cart/add');
Route::post('gio-hang/cap-nhat', 'cart/update');
Route::get('gio-hang/xoa/(\d+)', 'cart/remove/$1');
Route::post('gio-hang/gui', 'cart/submit');
Route::get('gio-hang/hoan-tat', 'cart/done');

// Đặt hàng (chuyển khoản / COD — không cổng thẻ)
Route::get('dat-hang', 'cart/checkout');
Route::post('dat-hang', 'cart/placeOrder');
Route::get('dat-hang/hoan-tat', 'cart/orderDone');

// Trang giới thiệu (public)
Route::get('gioi-thieu', 'gioithieu/index');

// CMS công khai: Tin tức + Dự án
Route::get('tin-tuc', 'tintuc/index');
Route::get('tin-tuc/([a-z0-9\-]+)', 'tintuc/detail/$1');
Route::get('du-an', 'duan/index');
Route::get('du-an/([a-z0-9\-]+)', 'duan/detail/$1');
Route::get('thu-vien', 'thuvien/index');
Route::get('thu-vien/([a-z0-9\-]+)', 'thuvien/detail/$1');

/* TẢI VỀ (tài liệu khách 05/11/2026).
   /tai-ve           danh sách
   /tai-ve/<slug>    link GIÁN TIẾP — kiểm đăng nhập, đếm lượt
   /tai-ve/<slug>?k= link TRỰC TIẾP — tải thẳng, không kiểm, không đếm
   Cả hai cùng một đường: khác nhau ở query ?k=, xem Taive::file(). */
/* LINK THANH TOÁN HOÁ ĐƠN (18/11/2026) — khách mở không cần đăng nhập: mã QR
   chuyển khoản + số TK + số tiền + nội dung. Mã 32 hex ngẫu nhiên, không phải id
   (xem SalesInvoicesModel::maThanhToan). */
Route::get('thanh-toan/([a-f0-9]{32})', 'thanhtoan/hoaDon/$1');

Route::get('tai-ve', 'taive/index');
Route::get('tai-ve/([a-z0-9\-]+)', 'taive/file/$1');
Route::get('sitemap.xml', 'sitemap/index');

// Webchat khách (JSON, polling)
Route::post('chat/send', 'chat/send');
Route::get('chat/poll', 'chat/poll');
Route::post('chat/dang-go', 'chat/dangGo');   // khach dang go -> nhan vien thay "dang nhap" (26/11/2026)

// Đăng ký bản tin + Liên hệ (public)
Route::post('dang-ky-ban-tin', 'newsletter/subscribe');
Route::get('lien-he', 'contact/index');
Route::post('lien-he', 'contact/send');

// Thành viên
Route::get('thanh-vien', 'member/account');
Route::post('thanh-vien', 'member/postAccount');
Route::get('thanh-vien/dang-nhap', 'member/login');
Route::post('thanh-vien/dang-nhap', 'member/postLogin');
Route::get('thanh-vien/dang-ky', 'member/register');
Route::post('thanh-vien/dang-ky', 'member/postRegister');
Route::get('thanh-vien/dang-xuat', 'member/logout');
