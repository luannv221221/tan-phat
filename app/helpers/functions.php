<?php
function isRole($moduleId, $role, $permissionData){

    if (!empty($permissionData)){
        foreach ($permissionData as $item){
            if (!empty($item['module_id']) && $item['module_id']==$moduleId && !empty($item['role']) && $item['role']==$role){
                return true;
            }
        }
    }


    return false;
}

function get_client_ip() {
    $ipaddress = '';
    if (isset($_SERVER['HTTP_CLIENT_IP']))
        $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
    else if(isset($_SERVER['HTTP_X_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_X_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
    else if(isset($_SERVER['HTTP_FORWARDED_FOR']))
        $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
    else if(isset($_SERVER['HTTP_FORWARDED']))
        $ipaddress = $_SERVER['HTTP_FORWARDED'];
    else if(isset($_SERVER['REMOTE_ADDR']))
        $ipaddress = $_SERVER['REMOTE_ADDR'];
    else
        $ipaddress = 'UNKNOWN';
    return $ipaddress;
}

/**
 * Sinh thẻ input ẩn chứa CSRF token.
 *
 * Đặt vào MỌI form POST:
 *   <form method="post">
 *       <?php echo csrf_field(); ?>
 *       ...
 *   </form>
 *
 * Thiếu nó thì CsrfMiddleware sẽ từ chối request (HTTP 419).
 */
function csrf_field(){
    $token = \App\core\Session::csrfToken();
    return '<input type="hidden" name="_token" value="'
         . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

/** Lấy giá trị CSRF token (dùng cho AJAX qua header X-CSRF-Token) */
function csrf_token(){
    return \App\core\Session::csrfToken();
}

/** Request gửi bằng fetch / AJAX (header X-Requested-With) — trả JSON thay vì chuyển trang. */
function la_ajax(){
    return isset($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Escape dữ liệu trước khi in ra HTML — chống XSS.
 *
 * View hiện trộn 2 kiểu: {{ }} của Template có htmlentities,
 * còn PHP thuần thì KHÔNG escape gì. Dùng e() cho kiểu thứ hai.
 */
function e($value){
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Chuyển chuỗi tiếng Việt thành slug URL.
 *
 *   slugify('Dầu (Diesel)')      => 'dau-diesel'
 *   slugify('Toyota Vios 2018')  => 'toyota-vios-2018'
 *
 * KHÔNG dùng iconv('UTF-8','ASCII//TRANSLIT') vì kết quả phụ thuộc locale
 * của máy chủ — cùng một chuỗi ra khác nhau trên Windows và Linux.
 * Bảng thay thế tường minh cho kết quả giống nhau ở mọi nơi.
 */
function slugify($str){
    $str = trim(mb_strtolower((string) $str, 'UTF-8'));

    $map = [
        'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
        'e' => 'éèẻẽẹêếềểễệ',
        'i' => 'íìỉĩị',
        'o' => 'óòỏõọôốồổỗộơớờởỡợ',
        'u' => 'úùủũụưứừửữự',
        'y' => 'ýỳỷỹỵ',
        'd' => 'đ',
    ];

    foreach ($map as $ascii => $accents){
        $chars = preg_split('//u', $accents, -1, PREG_SPLIT_NO_EMPTY);
        $str = str_replace($chars, $ascii, $str);
    }

    // Còn lại: chữ, số, khoảng trắng, gạch ngang -> giữ; thứ khác -> bỏ
    $str = preg_replace('/[^a-z0-9\s-]/u', '', $str);

    // Gộp khoảng trắng và gạch ngang thành 1 dấu gạch
    $str = preg_replace('/[\s-]+/', '-', $str);

    return trim($str, '-');
}

/**
 * Upload 1 ảnh an toàn (validate đuôi + kích thước + là ảnh thật).
 * Trả về:
 *   ['status'=>'none']                         không có file gửi lên
 *   ['status'=>'error','message'=>...]         lỗi
 *   ['status'=>'ok','path'=>'public/assets/uploads/<sub>/<file>']  thành công
 */
function upload_image($key, $subDir, $baseName = 'img'){
    $allowed  = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $maxBytes = 3 * 1024 * 1024;

    if (empty($_FILES[$key]) || !isset($_FILES[$key]['error'])
        || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE){
        return ['status' => 'none'];
    }
    $file = $_FILES[$key];
    if ($file['error'] !== UPLOAD_ERR_OK)  return ['status' => 'error', 'message' => 'Tải ảnh thất bại (mã ' . (int) $file['error'] . ')'];
    if ($file['size'] > $maxBytes)         return ['status' => 'error', 'message' => 'Ảnh vượt quá 3MB'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true))   return ['status' => 'error', 'message' => 'Chỉ chấp nhận ảnh: ' . implode(', ', $allowed)];
    if (getimagesize($file['tmp_name']) === false) return ['status' => 'error', 'message' => 'File không phải ảnh hợp lệ'];

    $dir = 'public/assets/uploads/' . trim($subDir, '/') . '/';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $slug = slugify($baseName); if ($slug === '') $slug = 'img';
    $name = $slug . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)){
        return ['status' => 'error', 'message' => 'Không lưu được ảnh'];
    }
    return ['status' => 'ok', 'path' => $dir . $name];
}

/**
 * Tải lên BẢN CHỤP CHỨNG TỪ (hoá đơn nhà cung cấp…) — ảnh HOẶC PDF.
 *
 * Tách khỏi upload_image() chứ không nới danh sách đuôi của nó: upload_image()
 * gác bằng getimagesize(), mà PDF thì getimagesize() trả false — nới đuôi
 * không thôi là mọi PDF đều bị đá, còn bỏ getimagesize() đi là mất lớp gác của
 * đường ảnh. Hai loại tệp, hai cách kiểm.
 *
 * THƯ MỤC NÀY ĐƯỢC WEB PHỤC VỤ nên đuôi tệp là thứ duy nhất ngăn người ta tải
 * lên một tệp chạy được. Vì vậy:
 *   - danh sách đuôi là DANH SÁCH TRẮNG, không phải danh sách đen
 *   - tên tệp do mình đặt lại hoàn toàn (slug + 4 byte ngẫu nhiên), KHÔNG dùng
 *     lại tên người dùng gửi lên — "hoadon.php.pdf" là một cái tên hợp lệ với
 *     mắt người mà đổi nghĩa tuỳ cấu hình máy chủ
 *   - ảnh vẫn phải qua getimagesize(), PDF phải bắt đầu bằng "%PDF-"
 *
 * @return array ['status' => none|ok|error, 'path' => ..., 'message' => ...]
 */
function upload_chung_tu($key, $subDir, $baseName = 'ct'){
    $anh      = ['jpg', 'jpeg', 'png', 'webp'];
    $maxBytes = 8 * 1024 * 1024;   // hoá đơn chụp bằng điện thoại dễ quá 3MB

    if (empty($_FILES[$key]) || !isset($_FILES[$key]['error'])
        || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE){
        return ['status' => 'none'];
    }
    $file = $_FILES[$key];
    if ($file['error'] !== UPLOAD_ERR_OK){
        return ['status' => 'error', 'message' => 'Tải file thất bại (mã ' . (int) $file['error'] . ')'];
    }
    if ($file['size'] > $maxBytes) return ['status' => 'error', 'message' => 'File vượt quá 8MB'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf' && !in_array($ext, $anh, true)){
        return ['status' => 'error', 'message' => 'Chỉ nhận PDF hoặc ảnh: ' . implode(', ', $anh)];
    }

    if ($ext === 'pdf'){
        $dau = (string) @file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($dau !== '%PDF-') return ['status' => 'error', 'message' => 'File không phải PDF hợp lệ'];
    } elseif (@getimagesize($file['tmp_name']) === false){
        return ['status' => 'error', 'message' => 'File không phải ảnh hợp lệ'];
    }

    $dir = 'public/assets/uploads/' . trim($subDir, '/') . '/';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $slug = slugify($baseName); if ($slug === '') $slug = 'ct';
    $name = $slug . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)){
        return ['status' => 'error', 'message' => 'Không lưu được file'];
    }
    return ['status' => 'ok', 'path' => $dir . $name];
}

/**
 * Tải lên TỆP CHO KHÁCH TẢI VỀ (bảng giá, catalogue, hồ sơ năng lực…).
 * Tài liệu khách 05/11/2026 — "Phần download, Upload có link trực tiếp và
 * link gián tiếp".
 *
 * KHÁC HAI HÀM TRÊN Ở CHỖ QUAN TRỌNG NHẤT: tệp KHÔNG vào public/.
 * `storage/` đã bị chặn khỏi web bằng .htaccess, nên mọi lượt tải buộc phải
 * đi qua PHP. Đó là điều kiện để đếm được lượt tải và chặn được người chưa
 * đăng nhập — để trong public/ thì ai đoán ra đường dẫn cũng tải thẳng, hai
 * thứ kia thành trang trí.
 *
 * Vì tệp nằm ngoài tầm web server, danh sách đuôi ở đây rộng hơn (zip, docx…)
 * mà vẫn an toàn: không có đường nào để máy chủ CHẠY chúng. Dù vậy vẫn là
 * DANH SÁCH TRẮNG, và tên tệp trên đĩa do mình đặt lại hoàn toàn — tên người
 * dùng gửi lên chỉ được cất riêng để trả lại đúng tên lúc tải về.
 *
 * @return array ['status' => none|ok|error, 'path' =>, 'name' =>, 'size' =>,
 *                'mime' =>, 'message' =>]
 */
function upload_tai_lieu($key, $baseName = 'tai-lieu'){
    $duoi = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
             'zip', 'rar', '7z', 'txt', 'csv', 'jpg', 'jpeg', 'png'];
    $maxBytes = 25 * 1024 * 1024;

    if (empty($_FILES[$key]) || !isset($_FILES[$key]['error'])
        || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE){
        return ['status' => 'none'];
    }
    $file = $_FILES[$key];
    if ($file['error'] !== UPLOAD_ERR_OK){
        return ['status' => 'error', 'message' => 'Tải tệp thất bại (mã ' . (int) $file['error'] . ')'];
    }
    if ($file['size'] <= 0)        return ['status' => 'error', 'message' => 'Tệp rỗng'];
    if ($file['size'] > $maxBytes) return ['status' => 'error', 'message' => 'Tệp vượt quá 25MB'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $duoi, true)){
        return ['status' => 'error', 'message' => 'Chỉ nhận: ' . implode(', ', $duoi)];
    }

    $dir = dirname(__DIR__, 2) . '/storage/downloads/';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)){
        return ['status' => 'error', 'message' => 'Không tạo được thư mục lưu tệp'];
    }
    $slug = slugify($baseName); if ($slug === '') $slug = 'tai-lieu';
    $ten  = $slug . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . $ten)){
        return ['status' => 'error', 'message' => 'Không lưu được tệp'];
    }

    /* Tên gốc để trả lại lúc tải về. Cắt bỏ mọi thành phần đường dẫn: trình
       duyệt gửi lên "..\\..\\web.config" là chuyện đã từng xảy ra thật, và
       tên này về sau đi thẳng vào header Content-Disposition. */
    $tenGoc = basename(str_replace('\\', '/', (string) $file['name']));
    $tenGoc = preg_replace('/[\x00-\x1F"\\\\]+/', '', $tenGoc);
    if ($tenGoc === '' || $tenGoc === null) $tenGoc = $ten;

    return ['status' => 'ok',
            'path'   => 'storage/downloads/' . $ten,
            'name'   => mb_substr($tenGoc, 0, 200),
            'size'   => (int) $file['size'],
            'mime'   => mb_substr((string) $file['type'], 0, 100)];
}

/** URL hiển thị ảnh: giữ nguyên nếu là URL ngoài (http), else ghép _WEB_URL */
function media_url($path){
    if (empty($path)) return '';
    if (preg_match('~^https?://~i', $path)) return $path;
    return _WEB_URL . '/' . ltrim($path, '/');
}

/**
 * Trích YouTube video ID từ URL (youtube.com/watch?v= | youtu.be/ | /embed/).
 * Rỗng nếu không phải YouTube.
 *
 * Nhận luôn MÃ TRẦN 11 ký tự: dữ liệu trong `gallery_items.video_url` có sẵn
 * mấy dòng chỉ lưu đúng mã (không kèm tên miền). Không nhận thì mấy video đó
 * hiện ra khung trống — mà nhìn vào CSDL vẫn thấy có dữ liệu, rất khó lần.
 */
/**
 * Link YouTube dạng chuẩn https://www.youtube.com/watch?v=<mã>, hoặc '' nếu chuỗi
 * không phải link / mã YouTube. Video hàng hoá (khách 25/11/2026) chỉ nhận YouTube:
 * nhúng link bất kỳ vào <iframe> là để người khác quyết định trang khách chạy gì.
 */
function link_youtube($url){
    $ma = youtube_id((string) $url);
    return $ma !== '' ? 'https://www.youtube.com/watch?v=' . $ma : '';
}

function youtube_id($url){
    if (empty($url)) return '';
    $url = trim($url);

    if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)){
        return $m[1];
    }
    // Mã trần: đúng 11 ký tự hợp lệ và không chứa gì khác
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)){
        return $url;
    }
    return '';
}

/**
 * Đơn vị hành chính Việt Nam — 34 tỉnh/thành, 2 cấp (tỉnh → phường/xã).
 *
 * Theo cơ cấu sau sáp nhập 2025: bỏ cấp quận/huyện, dưới tỉnh là phường/xã.
 * Dữ liệu nằm ở public/assets/data/vn-administrative.json, dạng:
 *   [{"c":1,"n":"Thành phố Hà Nội","w":[{"c":4,"n":"Phường Ba Đình"}, ...]}, ...]
 *
 * Đọc từ file thay vì bảng DB: dữ liệu tĩnh, rất ít thay đổi, và deploy chỉ
 * cần copy file — không phải chạy thêm migration seed 3.321 dòng.
 *
 * @return array
 */
function vn_admin_units(){
    static $data = null;
    if ($data === null){
        $file = __DIR__ . '/../../public/assets/data/vn-administrative.json';
        $json = is_file($file) ? file_get_contents($file) : '';
        $data = $json !== '' ? json_decode($json, true) : [];
        if (!is_array($data)) $data = [];
    }
    return $data;
}

/**
 * Tra tên tỉnh + phường từ mã, đồng thời KIỂM TRA phường có thuộc tỉnh đó không.
 *
 * Bắt buộc phải kiểm tra ở server: client gửi lên mã gì cũng được, không thể
 * tin danh sách đã lọc ở trình duyệt.
 *
 * @return array|null ['province' => ..., 'ward' => ...] hoặc null nếu không hợp lệ
 */
function vn_admin_lookup($provinceCode, $wardCode){
    $provinceCode = (int) $provinceCode;
    $wardCode     = (int) $wardCode;
    if ($provinceCode <= 0 || $wardCode <= 0) return null;

    foreach (vn_admin_units() as $p){
        if ((int) $p['c'] !== $provinceCode) continue;

        foreach ($p['w'] as $w){
            if ((int) $w['c'] === $wardCode){
                return ['province' => $p['n'], 'ward' => $w['n']];
            }
        }
        return null; // đúng tỉnh nhưng phường không thuộc tỉnh này
    }
    return null;
}

/**
 * Ghép địa chỉ đầy đủ của đơn hàng: "số nhà, phường/xã, tỉnh/thành".
 *
 * Đơn đặt TRƯỚC khi tách địa chỉ không có province_name/ward_name -> chỉ trả
 * về `address` như cũ, không hiện dấu phẩy thừa.
 *
 * @param array $order dòng bảng `orders`
 */
function order_full_address($order){
    $parts = [];
    if (!empty($order['address']))       $parts[] = $order['address'];
    if (!empty($order['ward_name']))     $parts[] = $order['ward_name'];
    if (!empty($order['province_name'])) $parts[] = $order['province_name'];

    return implode(', ', $parts);
}

/**
 * Chuẩn hoá số điện thoại: bỏ ký tự phân cách, đổi +84/84 thành 0.
 *
 *   normalize_phone('091 234 5678')  => '0912345678'
 *   normalize_phone('+84912345678')  => '0912345678'
 */
function normalize_phone($value){
    $digits = preg_replace('/[\s.\-()]/', '', (string) $value);
    return preg_replace('/^(\+?84)/', '0', $digits);
}

/**
 * Số điện thoại Việt Nam có hợp lệ không.
 *
 *   Di động : 10 số, đầu 03/05/07/08/09   -> 0912345678
 *   Cố định : 11 số, đầu 02 + mã vùng     -> 02438765432 (024 3876 5432)
 *
 * Chuỗi rỗng trả về false — nơi nào cho phép bỏ trống thì tự kiểm tra rỗng trước.
 *
 * Dùng chung cho cả rule `phone` của Request (form admin) lẫn các controller
 * storefront tự validate tay, để mọi nơi cùng một luật.
 */
function is_phone($value){
    $digits = normalize_phone($value);
    return (bool) preg_match('/^(0[35789][0-9]{8}|02[0-9]{9})$/', $digits);
}

/**
 * URL của 1 file tĩnh, kèm ?v=<thời điểm sửa file> để phá cache trình duyệt.
 *
 *   asset('public/assets/storefront/js/script.js')
 *   => http://host/app/public/assets/storefront/js/script.js?v=1769521234
 *
 * VÌ SAO CẦN: sửa xong file JS/CSS rồi deploy, trình duyệt người dùng vẫn
 * dùng bản cũ trong cache — lỗi đã sửa nhưng họ vẫn thấy. Gắn mtime vào URL
 * thì file đổi là URL đổi, trình duyệt buộc phải tải lại; file không đổi thì
 * URL giữ nguyên nên vẫn được cache bình thường.
 *
 * @param string $path Đường dẫn tương đối từ gốc dự án (không có dấu / đầu)
 */
function asset($path){
    $path = ltrim((string) $path, '/');
    $full = __DIR__ . '/../../' . $path;
    $url  = _WEB_URL . '/' . $path;

    return is_file($full) ? $url . '?v=' . filemtime($full) : $url;
}

/**
 * In 1 icon Lucide từ sprite.
 *
 *   icon('shopping-bag')                 => <svg class="ic"><use href="#i-shopping-bag"/></svg>
 *   icon('chevron-down', 'adm-nav__caret')
 *
 * Sprite phải được nhúng 1 lần vào trang bằng icon_sprite() — đặt ngay
 * sau <body>. Không dùng <use href="file.svg#id"> vì tham chiếu SVG ngoài
 * không chạy ổn định trên mọi trình duyệt.
 */
function icon($name, $class = ''){
    $name  = preg_replace('/[^a-z0-9-]/', '', strtolower((string) $name));
    $class = trim('ic ' . $class);
    return '<svg class="' . e($class) . '" aria-hidden="true"><use href="#i-' . $name . '"></use></svg>';
}

/** Nội dung sprite Lucide, nhúng 1 lần mỗi trang. */
function icon_sprite(){
    static $svg = null;
    if ($svg === null){
        $file = __DIR__ . '/../../public/assets/vendor/lucide/lucide.svg';
        $svg  = is_file($file) ? file_get_contents($file) : '';
    }
    return $svg;
}

/** URL cho mục menu web: rỗng->trang chủ; http->giữ; else ghép _WEB_URL */
function nav_url($url){
    if (empty($url)) return _WEB_URL . '/';
    if (preg_match('~^https?://~i', $url)) return $url;
    return _WEB_URL . '/' . ltrim($url, '/');
}

/* ==========================================================================
 * PHÂN TRANG DANH SÁCH ADMIN
 *
 * Trước đây chỉ Hàng hoá và Khách hàng có phân trang, mọi màn hình còn lại
 * đổ HẾT bản ghi ra một trang. Danh sách chứng từ (báo giá, hoá đơn, phiếu
 * kho...) chỉ dài thêm chứ không ngắn đi, nên sớm muộn cũng thành trang vài
 * nghìn dòng.
 *
 * Cách cắt ở ĐÂY là cắt trên MẢNG đã lấy về, không phải LIMIT/OFFSET dưới
 * CSDL. Đổi lại chỉ thêm 2 dòng cho mỗi controller thay vì phải sửa chữ ký
 * getLists() của từng model (mỗi model một kiểu tham số). Với quy mô một
 * gara thì truy vấn vẫn y như hiện tại — chỗ này không làm chậm thêm gì so
 * với trước, chỉ cắt bớt phần đem ra vẽ.
 *
 * Màn hình nào ĐÃ cắt dưới CSDL (Hàng hoá, Khách hàng) thì giữ nguyên đường
 * đó, chỉ mượn lại phần giao diện phan_trang_html().
 * ========================================================================== */

/** Các mức số dòng/trang cho ô chọn. 0 = xem tất cả (thêm riêng ở dưới). */
function phan_trang_muc(){
    return [10, 20, 50, 100];
}

/**
 * Cắt $rows theo tham số ?page= và ?per_page= trên URL.
 *
 * @param  array $rows    toàn bộ bản ghi đã lấy về
 * @param  int   $macDinh số dòng/trang khi URL chưa chọn gì
 * @return array ['rows','total','perPage','page','totalPages','from','to']
 *               perPage = 0 nghĩa là đang xem tất cả.
 */
function phan_trang_so_dong($macDinh = 20){
    $raw = isset($_GET['per_page']) ? strtolower(trim((string) $_GET['per_page'])) : '';

    if ($raw === 'all') return 0;                                   // xem tất cả
    if ($raw !== '' && in_array((int) $raw, phan_trang_muc(), true)) return (int) $raw;

    // Giá trị lạ (?per_page=99999) rơi về mặc định chứ không tin theo URL —
    // không thì ai cũng ép được trang đổ hết bảng ra.
    return (int) $macDinh;
}

function phan_trang(array $rows, $macDinh = 20){
    $perPage = phan_trang_so_dong($macDinh);
    $total   = count($rows);

    // ceil(0/20) = 0 -> phải kẹp về 1, không thì $page thành 0 và offset âm,
    // array_slice() với offset âm đếm ngược từ cuối mảng (trang rỗng ra dữ liệu).
    $totalPages = $perPage > 0 ? (int) ceil($total / $perPage) : 1;
    if ($totalPages < 1) $totalPages = 1;

    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1) $page = 1;
    if ($page > $totalPages) $page = $totalPages;

    $offset = ($page - 1) * $perPage;

    return [
        // GIỮ KHOÁ (tham số thứ 4 = true): nhiều bảng đánh số thứ tự bằng
        // {{$key+1}}. Đánh số lại từ 0 thì sang trang 2 cột STT lại chạy từ 1.
        'rows'       => $perPage > 0 ? array_slice($rows, $offset, $perPage, true) : $rows,
        'total'      => $total,
        'perPage'    => $perPage,
        'page'       => $page,
        'totalPages' => $totalPages,
        'from'       => $total > 0 ? $offset + 1 : 0,
        'to'         => $perPage > 0 ? min($offset + $perPage, $total) : $total,
    ];
}

/**
 * Chuỗi query giữ nguyên bộ lọc hiện tại, bỏ các tham số của chính phân trang.
 *
 * `module` là tham số ĐƯỜNG DẪN do rewrite sinh ra (xem .htaccess), không phải
 * bộ lọc — kéo theo là link ra /admin/quotations?module=admin/quotations.
 */
function phan_trang_qs(array $boThem = []){
    $p = $_GET;
    foreach (array_merge(['module', 'page', 'per_page'], $boThem) as $k){
        unset($p[$k]);
    }
    return http_build_query($p);
}

/**
 * Thanh phân trang (đặt trong .card-footer). Trả về chuỗi HTML.
 *
 * @param array  $pg      kết quả phan_trang()
 * @param string $baseUrl URL danh sách. Để trống thì lấy chính URL đang mở —
 *                        đúng cho mọi màn hình danh sách nên không view nào
 *                        phải tự ghép, và không lệ thuộc biến $routeBase (có
 *                        view không đặt biến này).
 * @param string $nhan    danh từ đếm được: "báo giá", "hoá đơn"...
 */
function phan_trang_html(array $pg, $baseUrl = null, $nhan = 'dòng'){
    if ($baseUrl === null){
        $mod = isset($_GET['module']) ? trim((string) $_GET['module'], '/') : 'admin';
        $baseUrl = _WEB_URL . '/' . $mod;
    }
    $qs = phan_trang_qs();

    $lk = function($page, $perPage) use ($baseUrl, $qs){
        $p = [];
        if ($qs !== '') parse_str($qs, $p);
        if ($perPage !== null) $p['per_page'] = $perPage;
        elseif (isset($_GET['per_page'])) $p['per_page'] = $_GET['per_page'];
        if ($page > 1) $p['page'] = $page;
        $s = http_build_query($p);
        return e($baseUrl . ($s !== '' ? '?' . $s : ''));
    };

    $total   = (int) $pg['total'];
    $page    = (int) $pg['page'];
    $pages   = (int) $pg['totalPages'];
    $perPage = (int) $pg['perPage'];

    // Ô chọn số dòng/trang. Là <select> chứ không phải chuỗi link vì có 5 mức,
    // xếp hàng ngang thì chật và dễ bấm nhầm sang số trang ngay cạnh.
    $opts = '';
    foreach (phan_trang_muc() as $m){
        $opts .= '<option value="' . $m . '"' . ($perPage === $m ? ' selected' : '') . '>' . $m . '</option>';
    }
    $opts .= '<option value="all"' . ($perPage === 0 ? ' selected' : '') . '>Tất cả</option>';

    $chon = '<div class="d-flex align-items-center">'
          . '<span class="text-muted small mr-2">Hiển thị</span>'
          . '<select class="form-control form-control-sm js-per-page" style="width:auto"'
          . ' data-base="' . e($baseUrl) . '" data-qs="' . e($qs) . '">' . $opts . '</select>'
          . '<span class="text-muted small ml-2">'
          . ($total > 0 ? (int) $pg['from'] . '–' . (int) $pg['to'] . ' / ' . $total : '0')
          . ' ' . e($nhan) . '</span></div>';

    if ($pages <= 1) return $chon;

    // Cửa sổ 7 số quanh trang hiện tại; hai đầu luôn có trang 1 và trang cuối.
    $start = max(1, $page - 3);
    $end   = min($pages, $page + 3);

    $ds = '<li class="page-item ' . ($page <= 1 ? 'disabled' : '') . '">'
        . '<a class="page-link" href="' . $lk($page - 1, null) . '">&laquo;</a></li>';
    if ($start > 1){
        $ds .= '<li class="page-item"><a class="page-link" href="' . $lk(1, null) . '">1</a></li>'
             . '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }
    for ($i = $start; $i <= $end; $i++){
        $ds .= '<li class="page-item ' . ($i === $page ? 'active' : '') . '">'
             . '<a class="page-link" href="' . $lk($i, null) . '">' . $i . '</a></li>';
    }
    if ($end < $pages){
        $ds .= '<li class="page-item disabled"><span class="page-link">…</span></li>'
             . '<li class="page-item"><a class="page-link" href="' . $lk($pages, null) . '">' . $pages . '</a></li>';
    }
    $ds .= '<li class="page-item ' . ($page >= $pages ? 'disabled' : '') . '">'
         . '<a class="page-link" href="' . $lk($page + 1, null) . '">&raquo;</a></li>';

    return $chon . '<nav><ul class="pagination pagination-sm mb-0">' . $ds . '</ul></nav>';
}

/* ==========================================================================
 * BIỂU MẪU IN (báo giá / hoá đơn)
 * ========================================================================== */

/**
 * ĐƯỜNG DẪN FILE logo in lên chứng từ, '' nếu không có — dùng chung cho bản in
 * (logo_in_an, nhúng base64) và file Excel (App\core\ExcelSuaChua, nhúng ảnh).
 *
 * Gara (không phải Tân Phát) chưa đặt logo thì KHÔNG có logo: rơi về logo mặc
 * định của website là in logo Tân Phát lên phiếu của gara khác.
 */
function duong_dan_logo_in_an(array $settings = []){
    $goc = __DIR__ . '/../../';
    if (empty($settings['logo']) && !empty($settings['khong_logo_mac_dinh'])) return '';

    $duongDan = !empty($settings['logo'])
        ? $goc . ltrim($settings['logo'], '/')
        : $goc . 'public/assets/storefront/images/logo.png';
    return is_file($duongDan) ? $duongDan : '';
}

/**
 * Logo dạng data URI để nhúng thẳng vào biểu mẫu in.
 *
 * KHÔNG trả về URL: file Word tải về sẽ được mở ở máy khác, lúc đó
 * <img src="http://localhost:88/..."> chỉ ra ô ảnh vỡ. Nhúng base64 thì logo
 * đi theo file, in ở đâu cũng có. Logo hiện 7KB nên không đáng ngại.
 *
 * Ưu tiên logo đã cấu hình trong Cấu hình chung, chưa đặt thì lấy logo
 * mặc định của giao diện — đúng cái đang hiện ở đầu trang bán hàng.
 */
function logo_in_an(array $settings = []){
    $duongDan = duong_dan_logo_in_an($settings);
    if ($duongDan === '') return '';

    $duoi = strtolower(pathinfo($duongDan, PATHINFO_EXTENSION));
    $mime = ($duoi === 'jpg' || $duoi === 'jpeg') ? 'image/jpeg'
          : ($duoi === 'svg' ? 'image/svg+xml' : ($duoi === 'gif' ? 'image/gif' : 'image/png'));

    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($duongDan));
}

/**
 * Thông tin ĐƠN VỊ in lên đầu phiếu (báo giá, hoá đơn, biên bản...) — của GARA
 * LẬP PHIẾU, dạng mảng cùng khoá với Cấu hình chung để mẫu in dùng như cũ.
 *
 * Gara độc lập (22/09/2026): báo giá của gara B phải in tên, địa chỉ, SĐT, mã
 * số thuế, logo của gara B — in "Tân Phát" lên đó là giấy tờ sai người bán.
 *
 *   Gara tổng (Tân Phát)  Cấu hình chung như cũ; ô nào ở đó để trống thì lấy
 *                         từ bảng `garages`.
 *   Gara khác             Lấy từ bảng `garages`. KHÔNG mang số tài khoản ngân
 *                         hàng của Tân Phát, không rơi về logo của website.
 *
 * @param int|null $garaId gara của chứng từ; null = gara làm việc
 */
function cau_hinh_in_an($garaId = null){
    $chung = \App\core\Load::model('SettingsModel')->map();
    $g = !empty($garaId) ? \App\core\Load::model('GaragesModel')->getDetail((int) $garaId) : gara_hien_tai();
    $tu = ['site_name' => 'name', 'address' => 'address', 'hotline' => 'phone',
           'email' => 'email', 'tax_code' => 'tax_code', 'logo' => 'logo'];

    if (empty($g) || (int) $g['is_master'] === 1){
        foreach ($tu as $k => $cot){
            if (empty($chung[$k]) && !empty($g[$cot])) $chung[$k] = $g[$cot];
        }
        return $chung;
    }

    $ra = ['khong_logo_mac_dinh' => 1];
    foreach ($tu as $k => $cot) $ra[$k] = isset($g[$cot]) && $g[$cot] !== null ? (string) $g[$cot] : '';

    /* Ô GARA TỰ KHAI Ở MÀN CẤU HÌNH ĐÈ LÊN DÒNG `garages`.
       Logo, tên, địa chỉ, số tài khoản của một gara đặt được ở HAI nơi: Tân
       Phát khai hộ lúc mở gara (Quản lý gara → sửa, ghi vào `garages`), và
       chính gara sửa sau đó (Cấu hình, ghi vào `garage_settings`). Chỉ đọc
       chỗ đầu thì gara tải logo của mình lên ở màn Cấu hình xong giấy tờ in
       ra vẫn trắng trơn, mà nhìn vào màn Cấu hình thì thấy logo nằm đó — chỗ
       sai này im lặng, không báo gì.
       Cái gara tự khai là cái mới hơn và do chính họ đặt, nên nó thắng.

       rieng() CHỨ KHÔNG PHẢI map(): map() lấy Cấu hình chung làm nền, mà nền
       đó là của Tân Phát — gara chưa điền tên thì tờ báo giá của họ mang tên
       Tân Phát. Đúng cái $ra đang tránh. */
    /* `site_short_name` KHÔNG có cột tương ứng trong bảng `garages` — nó chỉ
       tồn tại ở Cấu hình. Để trong danh sách này để gara tự khai được; chưa
       khai thì rỗng, nơi dùng tự rơi về tên đầy đủ. */
    /* `bank_bin` (16/11/2026): mã ngân hàng NAPAS gara chọn ở màn Cấu hình —
       thiếu nó thì hoá đơn của gara không dựng được mã QR chuyển khoản. */
    $khoa = ['site_name', 'site_short_name', 'address', 'hotline', 'email', 'tax_code', 'logo',
             'bank_bin', 'bank_name', 'bank_account', 'bank_holder'];
    /* trongGara(): rieng() lọc theo gara ĐANG LÀM VIỆC, mà hàm này in phiếu của
       gara $g — hai cái đó khác nhau khi in lại phiếu cũ của gara đã chuyển. Gọi
       thẳng là lấy nhầm nhận diện của gara đang mở màn hình dán lên phiếu người
       khác, mà mọi ô đều có giá trị nên không chỗ nào vỡ ra để thấy. */
    $rieng = \App\core\Model::trongGara((int) $g['id'], function(){
        return \App\core\Load::model('GarageSettingsModel')->rieng();
    });
    foreach ($khoa as $k){
        if (!empty($rieng[$k])) $ra[$k] = (string) $rieng[$k];
    }
    return $ra;
}

/**
 * Số tiền bằng chữ — dòng bắt buộc trên hoá đơn Việt Nam.
 *
 * Luật đọc tiếng Việt có mấy chỗ bẫy, xử lý đủ ở đây:
 *   15    -> "mười lăm"        (không phải "mười năm")
 *   21    -> "hai mươi mốt"    (không phải "hai mươi một")
 *   24    -> "hai mươi tư"     (nhưng 104 vẫn là "một trăm linh bốn")
 *   105   -> "một trăm linh năm"
 *   nhóm giữa phải đọc đủ 3 chữ số: 1.309.000 -> "một triệu ba trăm linh
 *   chín nghìn", bỏ "linh" đi là thành "ba trăm chín nghìn" — sai số.
 */
function doc_so_tien($so){
    $so = (int) round((float) $so);
    if ($so === 0) return 'Không đồng';

    $am = $so < 0;
    $so = abs($so);

    $chuSo = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];

    /* Đọc một nhóm 3 chữ số. $day = còn nhóm lớn hơn đứng trước, khi đó phải
       đọc đủ cả hàng trăm dù nó bằng 0. */
    $docNhom = function($n, $day) use ($chuSo){
        $tram  = intdiv($n, 100);
        $chuc  = intdiv($n % 100, 10);
        $donVi = $n % 10;

        $s = '';
        if ($tram > 0 || $day) $s .= $chuSo[$tram] . ' trăm';

        if ($chuc === 0){
            if ($donVi > 0) $s .= ($tram > 0 || $day) ? ' linh ' . $chuSo[$donVi] : $chuSo[$donVi];
        } elseif ($chuc === 1){
            $s .= ' mười';
            if ($donVi === 5)      $s .= ' lăm';
            elseif ($donVi > 0)    $s .= ' ' . $chuSo[$donVi];
        } else {
            $s .= ' ' . $chuSo[$chuc] . ' mươi';
            if ($donVi === 1)      $s .= ' mốt';
            elseif ($donVi === 4)  $s .= ' tư';
            elseif ($donVi === 5)  $s .= ' lăm';
            elseif ($donVi > 0)    $s .= ' ' . $chuSo[$donVi];
        }
        return trim($s);
    };

    // Tách thành từng nhóm 3 chữ số, tính từ hàng đơn vị đi lên
    $nhom = [];
    while ($so > 0){ $nhom[] = $so % 1000; $so = intdiv($so, 1000); }

    $donViNhom = ['', ' nghìn', ' triệu', ' tỷ'];
    $phan = [];
    for ($i = count($nhom) - 1; $i >= 0; $i--){
        if ($nhom[$i] === 0) continue;
        // Nhóm vượt quá "tỷ" (>= 1000 tỷ): đọc tiếp bằng "tỷ" ghép, hiếm gặp
        // với hoá đơn nhưng thà đọc dài còn hơn ra chuỗi cụt.
        $dv = isset($donViNhom[$i]) ? $donViNhom[$i] : str_repeat(' tỷ', intdiv($i, 3));
        $phan[] = $docNhom($nhom[$i], $i < count($nhom) - 1) . $dv;
    }

    $ket = implode(' ', $phan) . ' đồng';
    if ($am) $ket = 'Âm ' . $ket;

    return mb_strtoupper(mb_substr($ket, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($ket, 1, null, 'UTF-8');
}

/* ==========================================================================
 * THUẾ GTGT THEO HÀNG HOÁ + TỪNG DÒNG PHIẾU — khách yêu cầu 25/11/2026:
 * "thêm vào hàng hóa 2 trường (VAT nhập, VAT xuất) dùng cho các phiếu mua hàng
 * và bán hàng (các phiếu thêm trường này)". Migration 000117.
 *
 *   `parts`.`vat_in` / `vat_out`   NULL = "theo phiếu" (dùng VAT mặc định đầu phiếu)
 *   `*_items`.`vat_rate` / `tax_amount`   thuế suất + tiền thuế của TỪNG DÒNG
 *   thuế đầu phiếu = TỔNG thuế các dòng (máy chủ tự tính lại, không tin JS)
 *
 * Thuế suất là giá trị lặp lại nên chỉ CHỌN, không gõ tay (luật anh chốt
 * 28/09/2026). Mọi ô chọn thuế suất — đầu phiếu, từng dòng, form hàng hoá —
 * lấy chung danh sách muc_vat(); máy chủ cũng chỉ nhận đúng danh sách đó.
 * ========================================================================== */

/** Các mức thuế suất GTGT được chọn. Đổi danh sách là đổi ở MỌI ô chọn + chốt máy chủ. */
function muc_vat(){
    return [0, 5, 8, 10];
}

/** 8.00 -> "8", 7.50 -> "7.5" — cách viết thuế suất trên màn hình / giấy in. */
function vat_chu($m){
    return rtrim(rtrim(number_format((float) $m, 2, '.', ''), '0'), '.');
}

/** Nhãn của một mức trong ô chọn. Mức 0 ghi rõ nghĩa để khỏi lẫn với "quên chọn". */
function nhan_muc_vat($m){
    return (float) $m == 0 ? '0% (không chịu thuế)' : vat_chu($m) . '%';
}

/** Số cho JSON xuống JS: "8.00" -> 8, null / '' -> null (= "theo phiếu"). */
function vat_so($m){
    if ($m === null || $m === '') return null;
    $f = (float) $m;
    return $f == (int) $f ? (int) $f : $f;
}

/**
 * Thuế suất gửi lên có nằm trong danh sách được chọn không.
 * @return float|null  mức đã chuẩn hoá (8.0), hoặc null nếu không hợp lệ / để trống
 */
function vat_hop_le($v){
    if ($v === null || is_array($v) || is_bool($v)) return null;
    $s = str_replace(',', '.', trim((string) $v));
    if ($s === '' || !is_numeric($s)) return null;
    $f = round((float) $s, 2);
    foreach (muc_vat() as $m){
        if (abs($f - $m) < 0.001) return (float) $m;
    }
    return null;
}

/**
 * Thuế suất của MỘT DÒNG phiếu, theo thứ tự ưu tiên:
 *   1. người dùng chọn trên dòng (hợp lệ)
 *   2. VAT riêng của mặt hàng (`vat_in` với đơn mua, `vat_out` với phiếu bán)
 *   3. VAT mặc định đầu phiếu
 * Gửi số ngoài danh sách (POST tự soạn) thì coi như không gửi — rơi xuống 2, 3.
 */
function vat_cho_dong($guiLen, $cuaHang, $macDinh){
    $v = vat_hop_le($guiLen);
    if ($v !== null) return $v;
    $v = vat_hop_le($cuaHang);
    if ($v !== null) return $v;
    $v = vat_hop_le($macDinh);
    return $v !== null ? $v : 0.0;
}

/** Tiền thuế của một dòng, làm tròn tới đồng — JS trên form tính đúng y như vậy. */
function thue_dong($thanhTien, $thueSuat){
    return round((float) $thanhTien * (float) $thueSuat / 100);
}

/** Danh sách mức cho JS dựng ô chọn của từng dòng: [{v: "8", n: "8%"}, ...] */
function muc_vat_js(){
    $ra = [];
    foreach (muc_vat() as $m) $ra[] = ['v' => vat_chu($m), 'n' => nhan_muc_vat($m)];
    return $ra;
}

/**
 * Ô CHỌN thuế suất (HTML đã escape — in bằng {!! !!}).
 *
 * @param array $tuyChon 'theo_phieu' => true thêm lựa chọn đầu "— Theo phiếu —"
 *                       (giá trị rỗng = NULL, dùng ở form hàng hoá);
 *                       'id', 'class', 'khoa' (disabled)
 */
function o_chon_vat($ten, $dangChon, array $tuyChon = []){
    $chon = vat_hop_le($dangChon);
    $h = '<select name="' . e($ten) . '"';
    if (!empty($tuyChon['id'])) $h .= ' id="' . e($tuyChon['id']) . '"';
    $h .= ' class="' . e(isset($tuyChon['class']) ? $tuyChon['class'] : 'form-control') . '"';
    if (!empty($tuyChon['khoa'])) $h .= ' disabled';
    $h .= '>';
    if (!empty($tuyChon['theo_phieu'])){
        $h .= '<option value=""' . ($chon === null ? ' selected' : '') . '>— Theo phiếu —</option>';
    }
    foreach (muc_vat() as $m){
        $h .= '<option value="' . e(vat_chu($m)) . '"' . ($chon !== null && $chon == $m ? ' selected' : '') . '>'
            . e(nhan_muc_vat($m)) . '</option>';
    }
    return $h . '</select>';
}

/* =========================================================================
 * ĐỐI TƯỢNG TRÊN PHIẾU XUẤT / NHẬP KHO — chọn giống phiếu thu / chi
 *
 * Khách 30/11/2026 (file Tracking, sheet tracking2, mục 4): "Phiếu xuất kho,
 * nhập kho có thêm chọn đối tượng giống thu /chi". Ba loại như
 * AccVouchersModel::$doiTuong: Khách hàng / Nhà cung cấp, Nhân viên, Khác (gõ
 * tay). Lưu `dt_loai` + `partner_id` / `user_id` + TÊN chụp lúc lập ở
 * `partner_name` (migration 000129). Một chỗ cho cả bốn form của hai màn.
 * ========================================================================= */

/**
 * Ba loại đối tượng — CÙNG nhãn với AccVouchersModel::$doiTuong (phiếu thu / chi).
 * Không gọi thẳng lớp model đó: model không tự nạp theo tên lớp, gọi từ helper
 * trước khi có ai Load::model() nó là lỗi "Class not found".
 */
function loai_doi_tuong_phieu_kho(){
    return [
        'partner' => 'Khách hàng / Nhà cung cấp',
        'user'    => 'Nhân viên',
        'khac'    => 'Khác (gõ tay)',
    ];
}

/** Nhân viên ĐANG BẬT của công ty đang làm việc — cho ô chọn đối tượng */
function nhan_vien_cong_ty(){
    static $cache = null;
    if ($cache !== null) return $cache;
    $gid = gara_hien_tai_id();
    if (empty($gid)) return $cache = [];
    return $cache = (array) \App\core\Load::model('UsersModel')->getLists(['users.garage_id' => (int) $gid, 'users.status' => 1]);
}

/**
 * Đọc đối tượng từ form phiếu kho.
 * @return array ['dt_loai','partner_id','user_id','partner_name','loi'] — 'loi' rỗng là hợp lệ
 */
function doc_doi_tuong_phieu_kho(array $f, $partnerModel){
    $loai = isset($f['dt_loai']) && isset(loai_doi_tuong_phieu_kho()[$f['dt_loai']]) ? $f['dt_loai'] : 'partner';
    $ra = ['dt_loai' => $loai, 'partner_id' => null, 'user_id' => null, 'partner_name' => null, 'loi' => ''];

    if ($loai === 'partner'){
        /* Để trống = vãng lai, như trước. Chọn thì chụp TÊN lúc lập: sửa tên
           khách sau này không làm đổi phiếu đã in. */
        $id = !empty($f['partner_id']) ? (int) $f['partner_id'] : 0;
        $p  = $id > 0 ? $partnerModel->getDetail($id) : null;
        if (!empty($p)){
            $ra['partner_id']   = (int) $p['id'];
            $ra['partner_name'] = mb_substr((string) $p['name'], 0, 255);
        }
    } elseif ($loai === 'user'){
        /* CHỈ nhân viên của chính công ty — gửi tay id của người công ty khác
           là bị loại, không lưu được. */
        $id = !empty($f['user_id']) ? (int) $f['user_id'] : 0;
        foreach (nhan_vien_cong_ty() as $u){
            if ((int) $u['id'] === $id){
                $ra['user_id']      = $id;
                $ra['partner_name'] = mb_substr((string) $u['name'], 0, 255);
                break;
            }
        }
        if ($ra['user_id'] === null) $ra['loi'] = 'Chọn nhân viên của công ty';
    } else {
        $ten = isset($f['dt_ten']) ? trim((string) $f['dt_ten']) : '';
        if ($ten === '') $ra['loi'] = 'Gõ tên đối tượng (chọn "Khác" thì phải có tên)';
        else $ra['partner_name'] = mb_substr($ten, 0, 255);
    }
    return $ra;
}

/** Nhãn ngắn của loại đối tượng để in cạnh tên: "Nhân viên", "Khác"... */
function nhan_doi_tuong_phieu_kho($dtLoai){
    if ($dtLoai === 'user') return 'Nhân viên';
    if ($dtLoai === 'khac') return 'Khác';
    return '';
}

/**
 * Ô chọn đối tượng cho form phiếu kho (một khối `form-row`).
 *
 * @param array  $dang  ['dt_loai','partner_id','user_id','dt_ten'] đang chọn
 * @param string $loi   câu lỗi (nếu có) hiện dưới khối
 */
function o_doi_tuong_phieu_kho(array $dang, array $dsPartner, array $dsNhanVien, $loi = ''){
    $loai = isset($dang['dt_loai']) && isset(loai_doi_tuong_phieu_kho()[$dang['dt_loai']]) ? $dang['dt_loai'] : 'partner';
    $pDang = !empty($dang['partner_id']) ? (int) $dang['partner_id'] : 0;
    $uDang = !empty($dang['user_id']) ? (int) $dang['user_id'] : 0;
    $tDang = isset($dang['dt_ten']) ? (string) $dang['dt_ten'] : '';
    $khoi  = 'dtk-' . substr(md5(uniqid('', true)), 0, 8);

    $h  = '<div class="form-row dtk-khoi" id="' . e($khoi) . '">';
    $h .= '<div class="form-group col-12 mb-2"><label class="d-block mb-1">Đối tượng</label>';
    foreach (loai_doi_tuong_phieu_kho() as $k => $nhan){
        $id = $khoi . '-' . $k;
        $h .= '<div class="custom-control custom-radio custom-control-inline">'
            . '<input type="radio" class="custom-control-input dtk-loai" id="' . e($id) . '" name="dt_loai" value="' . e($k) . '"'
            . ($loai === $k ? ' checked' : '') . '>'
            . '<label class="custom-control-label" for="' . e($id) . '">' . e($nhan) . '</label></div>';
    }
    $h .= '</div>';

    $h .= '<div class="form-group col-md-6 dtk-o" data-cho="partner">'
        . '<select name="partner_id" class="form-control js-search" style="width:100%" data-placeholder="Gõ tên hoặc mã để tìm...">'
        . '<option value="">— Chọn / vãng lai —</option>';
    foreach ($dsPartner as $p){
        $h .= '<option value="' . (int) $p['id'] . '"' . ($pDang === (int) $p['id'] ? ' selected' : '') . '>'
            . e($p['code'] . ' - ' . $p['name']) . '</option>';
    }
    $h .= '</select></div>';

    $h .= '<div class="form-group col-md-6 dtk-o" data-cho="user">'
        . '<select name="user_id" class="form-control"><option value="">— Chọn nhân viên —</option>';
    foreach ($dsNhanVien as $u){
        $h .= '<option value="' . (int) $u['id'] . '"' . ($uDang === (int) $u['id'] ? ' selected' : '') . '>'
            . e($u['name'] . (!empty($u['email']) ? ' — ' . $u['email'] : '')) . '</option>';
    }
    $h .= '</select></div>';

    $h .= '<div class="form-group col-md-6 dtk-o" data-cho="khac">'
        . '<input type="text" name="dt_ten" class="form-control" maxlength="255" placeholder="Tên người / đơn vị nhận hoặc giao hàng" value="' . e($tDang) . '">'
        . '</div>';

    if ($loi !== '') $h .= '<div class="col-12"><small class="text-danger">' . e($loi) . '</small></div>';
    $h .= '</div>';

    /* Hiện đúng ô của loại đang chọn — cùng cách màn thu / chi (acc-vouchers). */
    $h .= '<script>(function(){var k=document.getElementById(' . json_encode($khoi, JSON_HEX_TAG) . ');if(!k)return;'
        . 'function ve(){var c=k.querySelector(".dtk-loai:checked"),v=c?c.value:"partner";'
        . 'k.querySelectorAll(".dtk-o").forEach(function(o){o.style.display=o.getAttribute("data-cho")===v?"":"none";});}'
        . 'k.querySelectorAll(".dtk-loai").forEach(function(r){r.addEventListener("change",ve);});ve();})();</script>';
    return $h;
}

/**
 * Gom thuế theo từng mức thuế suất của các dòng — cho bản in, HĐĐT, màn xem.
 *
 * Dòng không mang `vat_rate` (dữ liệu dựng tay, phiếu rất cũ) thì theo thuế
 * suất đầu phiếu; không mang `tax_amount` thì tính bằng thue_dong().
 *
 * @return array [ "8" => ['rate' => 8.0, 'tien' => Σ thành tiền, 'thue' => Σ thuế], ... ]
 *               xếp theo thuế suất tăng dần
 */
function muc_thue_theo_dong(array $dong, $vatDauPhieu){
    $ra = [];
    foreach ($dong as $d){
        $rate = isset($d['vat_rate']) ? (float) $d['vat_rate'] : (float) $vatDauPhieu;
        $tien = isset($d['amount']) ? (float) $d['amount'] : 0.0;
        $thue = isset($d['tax_amount']) ? (float) $d['tax_amount'] : thue_dong($tien, $rate);
        $k = vat_chu($rate);
        if (!isset($ra[$k])) $ra[$k] = ['rate' => $rate, 'tien' => 0.0, 'thue' => 0.0];
        $ra[$k]['tien'] += $tien;
        $ra[$k]['thue'] += $thue;
    }
    uasort($ra, function($a, $b){ return $a['rate'] <=> $b['rate']; });
    return $ra;
}

/**
 * Dòng của phiếu lập TRƯỚC KHI có VAT từng dòng — đọc ra theo thuế suất đầu phiếu.
 *
 * Migration 000117 điền sẵn VAT cho dòng phiếu cũ. Nhưng máy chủ chạy migration
 * TRƯỚC rồi mới đẩy code: phiếu nào code CŨ lập trong khoảng giữa thì dòng mang
 * VAT 0 (mặc định của cột) trong khi đầu phiếu có thuế 10%. Không xử lý thì mở
 * ra sửa thấy mọi dòng 0%, bấm Lưu là mất thuế; ghi sổ hoá đơn là thuế đầu ra
 * về 0; bản in ghi "Thuế GTGT (0%)" cạnh số thuế 10%.
 *
 * Nhận ra phiếu đó: đầu phiếu có thuế suất, có tiền thuế (hoặc chưa có tiền
 * hàng), mà KHÔNG dòng nào mang thuế suất / tiền thuế. Code mới luôn ghi thuế
 * đầu phiếu = tổng thuế dòng nên không bao giờ sinh ra phiếu như vậy — dòng
 * người dùng cố ý chọn 0% (thuế đầu phiếu 0) không bị đụng. Cùng điều kiện với
 * bước điền của migration 000117.
 *
 * Chỉ đổi dữ liệu ĐỌC RA; lần Lưu kế tiếp mới ghi xuống CSDL.
 */
function vat_dong_phieu_cu($dong, $dauPhieu){
    if (empty($dong) || !is_array($dong) || empty($dauPhieu)) return $dong;
    $rate = isset($dauPhieu['vat_rate']) ? (float) $dauPhieu['vat_rate'] : 0.0;
    if ($rate == 0) return $dong;
    $thueDau = isset($dauPhieu['tax_amount']) ? (float) $dauPhieu['tax_amount'] : 0.0;
    $tienDau = isset($dauPhieu['subtotal']) ? (float) $dauPhieu['subtotal'] : 0.0;
    if ($thueDau == 0 && $tienDau != 0) return $dong;
    foreach ($dong as $d){
        if (!array_key_exists('vat_rate', $d)) return $dong;
        if ((float) $d['vat_rate'] != 0 || (float) (isset($d['tax_amount']) ? $d['tax_amount'] : 0) != 0) return $dong;
    }
    foreach ($dong as $i => $d){
        $dong[$i]['vat_rate']   = number_format($rate, 2, '.', '');
        $dong[$i]['tax_amount'] = number_format(thue_dong(isset($d['amount']) ? $d['amount'] : 0, $rate), 2, '.', '');
    }
    return $dong;
}

/**
 * Dựng biểu mẫu in cho một chứng từ (báo giá / hoá đơn).
 *
 * KHÔNG đi qua Controller::render(): view này phải ra HTML nguyên vẹn từng
 * byte. render() đẩy view qua Template::run() — bộ này quét {{ }}, @if,
 * @foreach... bằng regex trên toàn văn bản, mà biểu mẫu in có sẵn CSS
 * `@media print { ... }`, `@page`. Nay chưa đụng nhau, nhưng thêm một quy tắc
 * CSS nữa là có ngày trúng. In ấn thì không đáng đánh cược.
 *
 * @param array  $ct       thông tin chứng từ (loai, so, ngay, nhanKy...)
 * @param mixed  $khach    dòng partners hoặc ['name' => 'Khách vãng lai']
 * @param array  $dong     dòng hàng, mỗi dòng cần có item_type + amount
 * @param array  $settings cấu hình chung (tên công ty, địa chỉ, logo...)
 * @param string $urlWord  link tải bản Word
 * @param bool   $laWord   true = đang xuất Word (ẩn thanh công cụ)
 */
function in_chung_tu(array $ct, $khach, array $dong, array $settings, $urlWord = '', $laWord = false){
    /* Tiền hàng hoá / tiền dịch vụ tính LẠI từ dòng, còn cộng-thuế-tổng thì
       lấy số đã lưu ở đầu chứng từ. Số đã lưu mới là số chứng từ thực sự mang
       (hoá đơn ghi sổ rồi thì nó là căn cứ kế toán); tính lại hết là in ra một
       con số khác với con số trong sổ. */
    $tong = ['hang' => 0.0, 'dichvu' => 0.0];
    foreach ($dong as $d){
        $amt = (float) $d['amount'];
        if (isset($d['item_type']) && $d['item_type'] === 'service') $tong['dichvu'] += $amt;
        else                                                        $tong['hang']   += $amt;
    }
    $tong['subtotal'] = (float) $ct['subtotal'];
    $tong['vat_rate'] = (float) $ct['vatRate'];
    $tong['tax']      = (float) $ct['tax'];
    $tong['total']    = (float) $ct['total'];

    /* VAT TỪNG DÒNG (khách 25/11/2026). Cột `vat_rate` đầu phiếu nay chỉ là
       "mặc định cho dòng" — in nó ra là in sai khi mọi dòng cùng 8% mà mặc định
       để 10%. Nên:
         - mọi dòng CÙNG một mức -> một dòng "Thuế GTGT (x%)" như cũ, x là mức
           THẬT của các dòng, số thuế vẫn là số đã lưu ở đầu phiếu;
         - NHIỀU mức -> mỗi mức một dòng "Thuế GTGT x%" với thuế của mức đó. */
    $tong['mucThue'] = muc_thue_theo_dong($dong, $tong['vat_rate']);
    if (count($tong['mucThue']) === 1){
        $__m = reset($tong['mucThue']);
        $tong['vat_rate'] = $__m['rate'];
    }

    /* BẢO HIỂM: báo giá đi qua hãng bảo hiểm thì phần hãng trả và phần khách
       trả là hai số khác nhau, khách chỉ phải xem số của mình. Chứng từ không
       có bảo hiểm thì hai dòng này không in ra — mọi phiếu đều mang thêm một
       dòng "Bảo hiểm trả 0" là rác giấy. Kẹp lại bằng tổng: gõ nhầm số bảo
       hiểm vượt tổng mà in ra "khách trả -2.000.000" là nhìn như gara nợ khách.
    */
    $tong['baoHiem']  = isset($ct['baoHiem']) ? (float) $ct['baoHiem'] : 0.0;
    if ($tong['baoHiem'] > $tong['total']) $tong['baoHiem'] = $tong['total'];
    $tong['khachTra'] = $tong['total'] - $tong['baoHiem'];

    /* MÃ QR CHUYỂN KHOẢN (VietQR, 16/11/2026) — chỉ trên chứng từ đòi tiền
       (hienNganHang: hoá đơn có, báo giá không). Số tiền là số KHÁCH trả, cùng
       lý do với dòng "bằng chữ": quét ra tổng cộng là khách chuyển luôn phần
       bảo hiểm chịu. Gara chưa chọn ngân hàng / chưa có số TK -> null, mẫu in
       chỉ in chữ như cũ. Bản Word không vẽ được (không chạy JS) — mẫu in tự bỏ. */
    $qr = !empty($ct['hienNganHang'])
        ? \App\core\VietQr::choHoaDon($settings, $tong['khachTra'], isset($ct['so']) ? $ct['so'] : '')
        : null;

    /* NHẮC VÌ SAO KHÔNG CÓ QR (16/11/2026). Gara chưa chọn ngân hàng thì hoá đơn
       im lặng không có mã — anh mở hoá đơn gara Sài Gòn trên điện thoại, hỏi
       "qr chỗ này đâu". Chỉ nhắc ở chứng từ đòi tiền, có tiền để chuyển; mẫu in
       đặt câu nhắc trong thanh công cụ (ẩn khi in), không ra giấy.
         'chua-khai' : chưa có số tài khoản
         'chon-lai'  : có số tài khoản nhưng ngân hàng gõ tay, chưa chọn từ danh
                       sách (dữ liệu cũ) — không có mã NAPAS thì không dựng QR. */
    $nhacQr = null;
    if (!empty($ct['hienNganHang']) && empty($qr) && $tong['khachTra'] > 0){
        $nhacQr = trim((string) ($settings['bank_account'] ?? '')) === '' ? 'chua-khai' : 'chon-lai';
    }
    /* Link sang màn Cấu hình chỉ khi người đang xem có quyền vào đó (route() hỏi
       middleware). Chạy từ dòng lệnh (test) thì không có request để hỏi. */
    $urlCauHinh = ($nhacQr !== null && empty($laWord) && isset($_SERVER['REQUEST_METHOD']))
        ? route('admin/settings') : false;

    require __DIR__ . '/../views/admin/print/chung-tu.php';
}

/**
 * IN LỆNH SỬA CHỮA — phiếu giao xưởng, cùng số và cùng việc với đơn bán nhưng
 * KHÔNG có giá (mẫu "lệnh" khách gửi 15/12/2026). Dữ liệu vào như in_chung_tu(),
 * thêm $ct['loaiXe']. Bản Excel: App\core\ExcelSuaChua::lenh().
 *
 * @param string $urlExcel link tải bản Excel ('' = không hiện nút)
 */
function in_lenh_sua_chua(array $ct, $khach, array $dong, array $settings, $urlExcel = ''){
    require __DIR__ . '/../views/admin/print/lenh-sua-chua.php';
}

/** Header để trình duyệt tải về dạng file Word thay vì mở trên trang */
function header_word($tenFile){
    header('Content-Type: application/msword; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '', $tenFile) . '.doc"');
    header('Cache-Control: max-age=0');
}

/**
 * Header tải file Excel (.xlsx). Tên file chỉ giữ chữ không dấu / số / . _ -
 * (vd "Bao-gia-TPBG-000123") — tên có dấu mỗi trình duyệt hiểu một kiểu.
 */
function header_excel($tenFile){
    $ten = preg_replace('/[^A-Za-z0-9._-]/', '', str_replace(' ', '-', (string) $tenFile));
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . ($ten !== '' ? $ten : 'chung-tu') . '.xlsx"');
    header('Cache-Control: max-age=0');
}

/**
 * URL đang là trang quản trị (`admin` hoặc `admin/...`) — đọc thẳng
 * $_GET['module'] như App::handleUrl() và menu trái.
 */
function la_request_quan_tri(){
    $m = isset($_GET['module']) ? trim((string) $_GET['module'], '/') : '';
    return $m === 'admin' || strpos($m, 'admin/') === 0;
}

/**
 * Id tài khoản quản trị đang đăng nhập, hoặc null.
 *
 * Không chỉ đọc 'dataUser': AppServiceProvider::boot() chạy TRƯỚC
 * AuthMiddleware — mà 'dataUser' do middleware đặt. Ở request đầu tiên sau khi
 * đăng nhập chỉ có 'dataToken', nên phải suy từ token.
 */
function nguoi_dang_nhap_id(){
    $id = \App\core\Session::get('dataUser');
    if (!empty($id)) return (int) $id;
    $tk = \App\core\Session::get('dataToken');
    if (!empty($tk)){
        $row = \App\core\Load::model('LoginToken')->getToken($tk);
        if (!empty($row['user_id'])) return (int) $row['user_id'];
    }
    return null;
}

/**
 * Tài khoản quản trị đang đăng nhập — cả dòng `users`, hoặc null.
 *
 * Nhớ kết quả TÌM ĐƯỢC trong request, vì ba nơi hỏi tới nó (AuthMiddleware,
 * gara_hien_tai, màn hình) và mỗi lần hỏi là một truy vấn.
 *
 * KHÔNG nhớ null: ở request khôi phục phiên từ cookie "Ghi nhớ đăng nhập",
 * lúc AppServiceProvider::boot() hỏi thì chưa có phiên, tới lúc AuthMiddleware
 * hỏi thì đã có — nhớ null từ lần đầu là đá oan người dùng ra. Cùng lý do với
 * gara_hien_tai().
 */
function nguoi_dang_nhap(){
    static $cache = false;
    if ($cache !== false) return $cache;

    $id = nguoi_dang_nhap_id();
    if (empty($id)) return null;

    $u = \App\core\Load::model('UsersModel')->getDetail($id);
    if (empty($u)) return null;
    return $cache = $u;
}

/**
 * Tài khoản $u có được vào trang quản trị không (CHƯA xét gara).
 *
 * `users`.`status` = 0 nghĩa là tài khoản đã bị tắt. Từ 08/10/2026 cờ này THẬT
 * SỰ chặn: trước đó nó chỉ là một cột để hiển thị — checkLogin() chỉ verify mật
 * khẩu, Auth::postLogin() chỉ kiểm gara, AuthMiddleware cũng vậy. Tắt một tài
 * khoản ở màn Người dùng thì danh sách hiện "Ngừng" mà người đó vẫn đăng nhập
 * và làm việc bình thường — đúng loại lỗi không ai phát hiện, vì màn hình nói
 * rằng đã xong.
 */
function tai_khoan_dang_bat($u){
    return !empty($u) && (int) $u['status'] === 1;
}

/**
 * Gara làm việc của request này — [id, code, name, is_master, ...] hoặc null.
 *
 * GARA ĐỘC LẬP (22/09/2026): mỗi tài khoản thuộc đúng MỘT gara và chỉ làm việc
 * trên gara đó. Không còn ô đổi gara — với các gara độc lập, "đổi gara" chính
 * là xem dữ liệu của doanh nghiệp khác.
 *
 *   Trang quản trị     -> gara ghi trên tài khoản, và gara đó phải đang hoạt
 *                         động. Không có / đang khoá -> null (AuthMiddleware đá ra).
 *   Website, dòng lệnh -> gara tổng: website, giỏ hàng, đơn web là của Tân Phát.
 *
 * KHÔNG đọc session `garage_id` — ô đổi gara cũ ghi vào đó.
 *
 * Chỉ NHỚ kết quả tìm được. Kết quả null không nhớ: ở request khôi phục phiên
 * từ cookie "Ghi nhớ đăng nhập", lúc boot() hỏi thì chưa có phiên, tới lúc
 * AuthMiddleware hỏi thì đã có — nhớ null từ lần đầu là đá oan người dùng ra.
 */
function gara_hien_tai(){
    static $cache = false;
    if ($cache !== false) return $cache;

    $model       = \App\core\Load::model('GaragesModel');
    $theoTenMien = gara_theo_ten_mien();

    if (PHP_SAPI === 'cli' || !la_request_quan_tri()){
        /* Trang người dùng: gara của TÊN MIỀN đang mở. Host chưa khai (máy chạy
           thử, dòng lệnh) thì về gara tổng như trước. */
        $g = $theoTenMien !== null ? $theoTenMien : $model->getMaster();
        if (!empty($g)) $cache = $g;
        return !empty($g) ? $g : null;
    }

    $u = nguoi_dang_nhap();
    if (empty($u['garage_id'])) return null;

    $g = $model->getDetail((int) $u['garage_id']);
    if (empty($g) || (int) $g['status'] !== 1) return null;

    /* TÊN MIỀN ĐÃ CHỈ ĐÍCH DANH MỘT GARA THÌ TÀI KHOẢN PHẢI THUỘC GARA ĐÓ.
       Không chặn thì nhân viên gara A gõ địa chỉ quản trị của gara B là vào
       được và làm việc trên dữ liệu gara B — mọi lớp lọc phía dưới đều tin vào
       gara_hien_tai(), nên sai ở đây là sai toàn hệ thống.
       Trả null, AuthMiddleware lo phần đá ra và báo lý do. */
    if ($theoTenMien !== null && (int) $theoTenMien['id'] !== (int) $g['id']) return null;

    return $cache = $g;
}

/** Host của request này, nguyên văn trình duyệt gửi lên (chưa chuẩn hoá). */
function host_hien_tai(){
    return isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : '';
}

/**
 * Host của máy chạy thử — không phải tên miền thật của ai.
 *
 * Dùng để BIẾT KHI NÀO ĐƯỢC PHÉP bỏ qua luật tên miền: máy lập trình và bộ
 * test chạy ở localhost, không có tên miền gara nào trỏ về đó.
 */
function la_host_noi_bo($host){
    $host = GarageDomainsModel::chuanHoaHost($host);
    if ($host === '') return true;                       // dòng lệnh, không có host
    if ($host === 'localhost' || $host === '127.0.0.1' || $host === '[::1]') return true;
    if (substr($host, -10) === '.localhost') return true;
    if (substr($host, -5) === '.test') return true;
    return strpos($host, '.') === false;                 // tên máy trong mạng nội bộ
}

/**
 * Gara mà TÊN MIỀN đang mở trỏ tới, hoặc null khi host chưa khai.
 *
 * Nhớ kết quả cả khi là null: một request chỉ có đúng một host, hỏi lại cũng ra
 * từng ấy — khác với gara_hien_tai() (phụ thuộc phiên đăng nhập, phiên có thể
 * được khôi phục giữa chừng nên không được nhớ null).
 */
function gara_theo_ten_mien(){
    static $cache = false;
    if ($cache !== false) return $cache;

    if (PHP_SAPI === 'cli') return $cache = null;

    $host = host_hien_tai();
    if ($host === '') return $cache = null;

    $g = \App\core\Load::model('GarageDomainsModel')->theoHost($host);
    return $cache = (!empty($g) ? $g : null);
}

/** Id của gara đang làm việc, hoặc null — dùng khi lưu chứng từ */
function gara_hien_tai_id(){
    $g = gara_hien_tai();
    return !empty($g['id']) ? (int) $g['id'] : null;
}

/**
 * LĨNH VỰC của đơn vị đang làm việc — 'gara' hoặc 'phu_tung'.
 *
 * Yêu cầu 29/10/2026: "thiết kế trong cấu hình hệ thống, cho chọn là gara ô tô
 * thì hiện ra báo giá hiện tại, nếu không thì coi như bán phụ tùng, thiết bị".
 *
 * MẶC ĐỊNH 'gara'. Chưa ai khai gì thì mọi màn giữ nguyên như trước — thêm một
 * ô cấu hình mà làm biến mất mấy ô trên báo giá của người đang dùng là đổi
 * hành vi sau lưng họ.
 *
 * ĐỌC QUA map() (có trộn Cấu hình chung làm nền), KHÁC với mấy ô nhận diện
 * trong cau_hinh_in_an(): ở đây thừa hưởng là ĐÚNG — Tân Phát đặt một lần làm
 * mặc định, gara nào khác ngành thì tự chọn lại. Nhận diện (tên, số tài khoản)
 * thì ngược lại, thừa hưởng là in nhầm người bán.
 */
function linh_vuc_hien_tai(){
    static $cache = null;
    if ($cache !== null) return $cache;
    $v = \App\core\Load::model('GarageSettingsModel')->val('linh_vuc', 'gara');
    return $cache = ($v === 'phu_tung' ? 'phu_tung' : 'gara');
}

/** Đơn vị đang làm việc là GARA SỬA XE (không phải chỗ chỉ bán phụ tùng) */
function la_linh_vuc_gara(){
    return linh_vuc_hien_tai() === 'gara';
}

/** Gara làm việc là gara tổng (Tân Phát) — mở các màn "chỉ Tân Phát" */
function la_gara_tong(){
    $g = gara_hien_tai();
    return !empty($g) && (int) $g['is_master'] === 1;
}

/**
 * Tài khoản $u có gara đang hoạt động không. Không có thì không vào được trang
 * quản trị: mọi màn nghiệp vụ lọc theo gara, không gara là không có gì để xem.
 */
function tai_khoan_co_gara($u){
    if (empty($u['garage_id'])) return false;
    $g = \App\core\Load::model('GaragesModel')->getDetail((int) $u['garage_id']);
    return !empty($g) && (int) $g['status'] === 1;
}

/**
 * Chuẩn hoá biển số xe: bỏ hết dấu, viết hoa.
 *
 *   "30A-123.45"  -> "30A12345"
 *   " 30a 123 45" -> "30A12345"
 *
 * Ở ĐÂY chứ không phải trong model, vì giờ có ba nơi dùng: màn Xe của khách,
 * form Lập báo giá, form Lập hoá đơn. Model chỉ được nạp khi ai đó gọi
 * $this->model(...), nên controller gọi thẳng static của nó là chết ngay —
 * mà thêm một dòng nạp model chỉ để dùng một hàm thuần tuý là thừa.
 *
 * MỘT bản duy nhất là điều kiện sống còn: lưu chuẩn hoá kiểu này mà tra cứu
 * chuẩn hoá kiểu khác thì tìm mãi không ra, đúng loại lỗi khó đoán nhất.
 * MemberVehiclesModel::chuanHoaBienSo() gọi lại đúng hàm này.
 */
function chuan_hoa_bien_so($s){
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $s));
}

/**
 * Hạn bảo trì kế tiếp của MỘT xe / thiết bị — theo tháng HOẶC km, cái nào tới trước.
 *
 *   $lanCuoi  ['ngay' => 'Y-m-d' ngày hoàn tất lần bảo trì cuối, 'km' => int|null]
 *   $docKm    các lần ghi số km của CÙNG xe trên mọi chứng từ: [['ngay' => ..., 'km' => ...], ...]
 *   $cfg      ['thang' => 6, 'km' => 5000]   km = 0 là không nhắc theo km
 *
 * Phần mềm không biết đồng hồ xe HÔM NAY chỉ bao nhiêu — chỉ biết những lần
 * khách mang xe tới và ai đó ghi số km lên báo giá / hoá đơn / phiếu. Nên:
 *   mốc km        = km lúc bảo trì + chu kỳ km
 *   tốc độ        = (km lần ghi mới nhất - km lần ghi cũ nhất) / số ngày giữa hai lần
 *   ngày chạm mốc = ngày ghi mới nhất + (mốc - km mới nhất) / tốc độ
 *   lần ghi mới nhất ĐÃ vượt mốc -> hạn là chính ngày ghi đó (đã quá)
 * Chỉ có một lần ghi, hoặc km không tăng (gõ nhầm) thì không ước — dùng mốc tháng.
 *
 * Trả: theo_thang, moc_km, km_gan_nhat, km_moi_ngay, theo_km, han, ly_do ('thang' | 'km').
 * Hàm thuần — không đọc CSDL, không đọc đồng hồ — nên test được bằng số cố định.
 */
function han_bao_tri(array $lanCuoi, array $docKm, array $cfg){
    $kq = ['theo_thang' => null, 'moc_km' => null, 'km_gan_nhat' => null,
           'km_moi_ngay' => null, 'theo_km' => null, 'han' => null, 'ly_do' => null];

    $ngayHopLe = function($s){
        $s = substr((string) $s, 0, 10);
        $d = \DateTime::createFromFormat('!Y-m-d', $s);
        return ($d && $d->format('Y-m-d') === $s) ? $d : null;   // chặn 2026-02-31
    };

    $d = $ngayHopLe($lanCuoi['ngay'] ?? '');
    if ($d === null) return $kq;
    $ngay = $d->format('Y-m-d');

    /* Cộng tháng KẸP VỀ CUỐI THÁNG: 31/08 + 6 tháng là 28/02, không phải 03/03
       như DateTime::modify('+6 months') tự nhảy sang tháng sau. */
    $thang = max(1, (int) ($cfg['thang'] ?? 6));
    $m = (int) $d->format('n') - 1 + $thang;
    $y = (int) $d->format('Y') + intdiv($m, 12);
    $m = $m % 12 + 1;
    $cuoiThang = (int) date('t', mktime(0, 0, 0, $m, 1, $y));
    $kq['theo_thang'] = sprintf('%04d-%02d-%02d', $y, $m, min((int) $d->format('j'), $cuoiThang));
    $kq['han']   = $kq['theo_thang'];
    $kq['ly_do'] = 'thang';

    $chuKy = (int) ($cfg['km'] ?? 0);
    $kmLan = (isset($lanCuoi['km']) && $lanCuoi['km'] !== '' && $lanCuoi['km'] !== null) ? (int) $lanCuoi['km'] : null;
    if ($chuKy <= 0 || $kmLan === null) return $kq;
    $kq['moc_km'] = $kmLan + $chuKy;

    // Mọi lần ghi hợp lệ, KỂ CẢ chính lần bảo trì
    $ds = [['ngay' => $ngay, 'km' => $kmLan]];
    foreach ($docKm as $r){
        $dr = $ngayHopLe($r['ngay'] ?? '');
        if ($dr === null || !isset($r['km']) || $r['km'] === '' || $r['km'] === null) continue;
        $ds[] = ['ngay' => $dr->format('Y-m-d'), 'km' => (int) $r['km']];
    }
    usort($ds, function($a, $b){ return [$a['ngay'], $a['km']] <=> [$b['ngay'], $b['km']]; });
    $dau  = $ds[0];
    $cuoi = $ds[count($ds) - 1];
    $kq['km_gan_nhat'] = $cuoi;

    if ($cuoi['km'] >= $kq['moc_km']){
        $kq['theo_km'] = $cuoi['ngay'];
    } else {
        $soNgay = (int) $ngayHopLe($dau['ngay'])->diff($ngayHopLe($cuoi['ngay']))->days;
        $tang   = $cuoi['km'] - $dau['km'];
        if ($soNgay > 0 && $tang > 0){
            $kq['km_moi_ngay'] = $tang / $soNgay;
            $can = (int) ceil(($kq['moc_km'] - $cuoi['km']) / $kq['km_moi_ngay']);
            $kq['theo_km'] = $ngayHopLe($cuoi['ngay'])->modify('+' . $can . ' days')->format('Y-m-d');
        }
    }

    if ($kq['theo_km'] !== null && $kq['theo_km'] < $kq['theo_thang']){
        $kq['han']   = $kq['theo_km'];
        $kq['ly_do'] = 'km';
    }
    return $kq;
}

/* ===========================================================================
 * ĐƠN VỊ HÀNH CHÍNH cho các ô chọn địa chỉ — GỌI API NGOÀI, có nhớ tạm.
 *
 * Thứ tự lấy dữ liệu, hỏng chỗ nào thì xuống chỗ dưới:
 *   1. API ngoài (provinces.open-api.vn v2 — 34 tỉnh, 2 cấp sau sáp nhập 2025)
 *   2. bản nhớ tạm đã tải trước đó, kể cả quá hạn — cũ vẫn hơn không có gì
 *   3. file tĩnh public/assets/data/vn-administrative.json (xem vn_admin_units)
 * Mã của API TRÙNG mã trong file tĩnh (Hà Nội = 1, Ba Đình = 4), nên rơi
 * xuống bước 3 không làm lệch dữ liệu đã lưu.
 *
 * Vì sao vẫn nhớ tạm dù "gọi API mỗi lần": mở form nào cũng chờ mạng thì nhập
 * liệu rất nặng, mà danh sách này mấy năm mới đổi một lần.
 * ========================================================================= */

/** Gốc API — đổi được trong test qua $GLOBALS['dia_gioi_api'] */
function dia_gioi_api_goc(){
    return isset($GLOBALS['dia_gioi_api'])
        ? (string) $GLOBALS['dia_gioi_api']
        : 'https://provinces.open-api.vn/api/v2';
}

/** Thư mục nhớ tạm (ngoài webroot) */
function dia_gioi_thu_muc_nho(){
    return __DIR__ . '/../../storage/cache/dia-gioi';
}

/** Xoá nhớ tạm — dùng khi đổi API hoặc trong test */
function dia_gioi_xoa_nho(){
    $n = 0;
    foreach ((array) glob(dia_gioi_thu_muc_nho() . '/*.json') as $f){ if (@unlink($f)) $n++; }
    return $n;
}

/**
 * Gọi một đường dẫn của API, nhớ kết quả ra file.
 *
 * @return array|null Mảng đã giải mã, hoặc null nếu không lấy được ở đâu cả.
 */
function dia_gioi_goi($duong, $ten){
    $thuMuc = dia_gioi_thu_muc_nho();
    $file   = $thuMuc . '/' . $ten . '.json';
    $ttl    = isset($GLOBALS['dia_gioi_ttl']) ? (int) $GLOBALS['dia_gioi_ttl'] : 86400;

    $docNho = function() use ($file){
        if (!is_file($file)) return null;
        $d = json_decode((string) file_get_contents($file), true);
        return (is_array($d) && !empty($d)) ? $d : null;
    };

    // 1. Nhớ tạm còn hạn
    if (is_file($file) && (time() - (int) filemtime($file)) < $ttl){
        $d = $docNho();
        if ($d !== null) return $d;
    }

    // 2. Gọi API
    $body = '';
    if (function_exists('curl_init')){
        $ch = curl_init(rtrim(dia_gioi_api_goc(), '/') . $duong);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body = (string) curl_exec($ch);
        if ((int) curl_getinfo($ch, CURLINFO_HTTP_CODE) !== 200) $body = '';
        curl_close($ch);
    }
    $d = $body !== '' ? json_decode($body, true) : null;
    if (is_array($d) && !empty($d)){
        if (!is_dir($thuMuc)) @mkdir($thuMuc, 0775, true);
        @file_put_contents($file, json_encode($d, JSON_UNESCAPED_UNICODE));
        return $d;
    }

    // 3. Nhớ tạm quá hạn còn hơn không có gì
    return $docNho();
}

/** Danh sách tỉnh / thành: [['c' => 1, 'n' => 'Thành phố Hà Nội'], ...] */
function dia_gioi_tinh(){
    $d = dia_gioi_goi('/', 'tinh');
    if (is_array($d)){
        $ds = [];
        foreach ($d as $p){
            if (!isset($p['code'], $p['name'])) continue;
            $ds[] = ['c' => (int) $p['code'], 'n' => (string) $p['name']];
        }
        if (!empty($ds)) return $ds;
    }
    $ds = [];
    foreach (vn_admin_units() as $p) $ds[] = ['c' => (int) $p['c'], 'n' => (string) $p['n']];
    return $ds;
}

/** Phường / xã của một tỉnh */
function dia_gioi_xa($tinhCode){
    $tinhCode = (int) $tinhCode;
    if ($tinhCode <= 0) return [];

    $d = dia_gioi_goi('/p/' . $tinhCode . '?depth=2', 'xa-' . $tinhCode);
    if (is_array($d) && !empty($d['wards']) && is_array($d['wards'])){
        $ds = [];
        foreach ($d['wards'] as $w){
            if (!isset($w['code'], $w['name'])) continue;
            $ds[] = ['c' => (int) $w['code'], 'n' => (string) $w['name']];
        }
        if (!empty($ds)) return $ds;
    }
    foreach (vn_admin_units() as $p){
        if ((int) $p['c'] !== $tinhCode) continue;
        $ds = [];
        foreach ($p['w'] as $w) $ds[] = ['c' => (int) $w['c'], 'n' => (string) $w['n']];
        return $ds;
    }
    return [];
}

/**
 * Tra tên tỉnh + phường từ mã, ĐỒNG THỜI kiểm tra phường có thuộc tỉnh đó không.
 *
 * Bắt buộc kiểm ở server: trình duyệt gửi lên mã gì cũng được, không thể tin
 * danh sách đã lọc ở client.
 *
 * @return array|null ['province' => ..., 'ward' => ...] hoặc null nếu không hợp lệ
 */
function dia_gioi_tra($tinhCode, $xaCode){
    $tinhCode = (int) $tinhCode;
    $xaCode   = (int) $xaCode;
    if ($tinhCode <= 0 || $xaCode <= 0) return null;

    $tenTinh = null;
    foreach (dia_gioi_tinh() as $p){
        if ($p['c'] === $tinhCode){ $tenTinh = $p['n']; break; }
    }
    if ($tenTinh === null) return null;

    foreach (dia_gioi_xa($tinhCode) as $w){
        if ($w['c'] === $xaCode) return ['province' => $tenTinh, 'ward' => $w['n']];
    }
    return null;   // đúng tỉnh nhưng phường không thuộc tỉnh này
}

/**
 * Ghép địa chỉ đầy đủ: "số nhà, phường/xã, tỉnh/thành".
 * Dùng cho mọi dòng có bốn cột address / ward_name / province_name.
 * Dòng cũ chưa có tỉnh/phường thì chỉ ra `address`, không thừa dấu phẩy.
 */
function dia_chi_day_du($row){
    if (!is_array($row)) return '';   // khách lẻ: bản in truyền null
    $parts = [];
    foreach (['address', 'ward_name', 'province_name'] as $k){
        if (!empty($row[$k])) $parts[] = $row[$k];
    }
    return implode(', ', $parts);
}

/* ===========================================================================
 * NỐI CHỨNG TỪ VÀO XE VÀ PHIẾU TIẾP NHẬN
 *
 * Mô hình: một khách nhiều XE, một xe nhiều PHIẾU TIẾP NHẬN, mỗi phiếu nhiều
 * chứng từ (báo giá / hoá đơn / phiếu bảo hành). Trước đây biển số là chữ gõ
 * tay rời rạc trên từng chứng từ, không có gì nối chúng lại: tra lịch sử một
 * xe là ghép chuỗi, gõ hai kiểu là thành hai xe.
 * ========================================================================= */

/**
 * Phiếu tiếp nhận + xe của nó.
 * @return array|null ['phieu' => ..., 'xe' => ...] hoặc null nếu không có
 */
function phieu_tiep_nhan($id){
    $id = (int) $id;
    if ($id <= 0) return null;
    $p = \App\core\Load::model('ReceptionsModel')->getDetail($id);
    if (empty($p)) return null;
    $xe = \App\core\Load::model('VehiclesModel')->getDetail((int) $p['vehicle_id']);
    return ['phieu' => $p, 'xe' => !empty($xe) ? $xe : null];
}

/** Xe theo biển số — nhận mọi cách gõ (xem chuan_hoa_bien_so) */
function xe_theo_bien_so($bienSo){
    if (chuan_hoa_bien_so($bienSo) === '') return null;
    $xe = \App\core\Load::model('VehiclesModel')->theoBienSo($bienSo);
    return !empty($xe) ? $xe : null;
}

/**
 * Các cột xe của một chứng từ, lấy từ dữ liệu form.
 *
 *   - Lập TỪ PHIẾU TIẾP NHẬN: lấy xe và số km của phiếu. Không tin biển số gõ
 *     tay trên form, vì phiếu mới là thứ quyết định xe nào.
 *   - Lập TAY: biển số gõ vào mà trùng một xe đã có thì vẫn nối vào xe đó —
 *     nhờ vậy lịch sử xe không bị đứt chỉ vì người lập không đi qua phiếu.
 *   - Biển số lạ: vẫn lưu bản chụp `bien_so`, `vehicle_id` để trống (bán lẻ
 *     phụ tùng qua quầy thì không có xe nào cả).
 *   - Số km lớn hơn số đã ghi nhận của xe thì cập nhật cho xe; nhỏ hơn thì bỏ
 *     qua (đồng hồ không quay lui — xem VehiclesModel::capNhatKm).
 *
 * `bien_so` giữ NGUYÊN VĂN và `bien_so_chuan` chuẩn hoá ngay lúc lưu: chứng từ
 * là bản chụp lúc lập, xe sau này đổi biển thì giấy đã giao khách vẫn đúng.
 *
 * @return array [reception_id, vehicle_id, bien_so, bien_so_chuan, so_km]
 */
function lien_ket_xe($f){
    $ra = ['reception_id' => null, 'vehicle_id' => null,
           'bien_so' => null, 'bien_so_chuan' => null, 'so_km' => null];

    $bienSo = isset($f['bien_so']) ? trim((string) $f['bien_so']) : '';
    $km     = isset($f['so_km']) ? (int) preg_replace('/[^\d]/', '', (string) $f['so_km']) : 0;

    $tu = !empty($f['reception_id']) ? phieu_tiep_nhan($f['reception_id']) : null;
    if ($tu !== null){
        $ra['reception_id'] = (int) $tu['phieu']['id'];
        $ra['vehicle_id']   = (int) $tu['phieu']['vehicle_id'];
        if (!empty($tu['xe']['bien_so'])) $bienSo = $tu['xe']['bien_so'];
        if ($km <= 0){
            if ($tu['phieu']['km_vao'] !== null)              $km = (int) $tu['phieu']['km_vao'];
            elseif (!empty($tu['xe']) && $tu['xe']['so_km'] !== null) $km = (int) $tu['xe']['so_km'];
        }
    } elseif ($bienSo !== ''){
        $xe = xe_theo_bien_so($bienSo);
        if ($xe !== null){
            $ra['vehicle_id'] = (int) $xe['id'];
            $bienSo = $xe['bien_so'];   // lấy đúng cách viết đã lưu của xe
        }
    }

    if ($bienSo !== ''){
        $ra['bien_so']       = $bienSo;
        $ra['bien_so_chuan'] = chuan_hoa_bien_so($bienSo);
    }
    if ($km > 0){
        $ra['so_km'] = $km;
        if ($ra['vehicle_id'] !== null){
            \App\core\Load::model('VehiclesModel')->capNhatKm($ra['vehicle_id'], $km);
        }
    }
    return $ra;
}
/**
 * NÚT + CẠNH Ô CHỌN — thêm nhanh một dòng danh mục ngay trên form.
 *
 * Ô chọn nào cũng gặp cùng chỗ tắc: danh mục không bao giờ đủ. Người dùng đang
 * lập phiếu, gặp một đơn vị tính chưa có, mà phải bỏ dở sang màn Danh mục rồi
 * quay lại làm từ đầu. Nút này thêm tại chỗ rồi chọn luôn.
 *
 * Trả về HTML của nút. Đặt trong `.input-group-append` cạnh ô chọn, CÙNG form:
 *
 *   <div class="input-group">
 *       <select name="unit_id" class="form-control">…</select>
 *       <div class="input-group-append">
 *           {!! nut_them_nhanh('part-unit', 'unit_id', ['nhan' => 'đơn vị tính', 'vd' => 'VD: Cái']) !!}
 *       </div>
 *   </div>
 *
 * Nhớ nạp public/assets/js/them-nhanh.js trên view đó.
 *
 * $loai  — khớp DanhMucNhanhModel::$loai, hoặc hang / model / nam / mau (danh
 *          mục xe). Máy chủ có danh sách trắng và tự kiểm quyền THÊM.
 * $o     — name của ô chọn sẽ được điền.
 * $tuy   — nhan, vd, cha (name ô chọn cha), nhan_cha, cha_bat_buoc, day
 *          (ô này là đầu một chuỗi: thêm xong ô sau phải nạp lại).
 */
function nut_them_nhanh($loai, $o, array $tuy = []){
    $nhan = isset($tuy['nhan']) ? $tuy['nhan'] : 'dòng mới';
    $at   = [
        'type'            => 'button',
        'class'           => 'btn btn-outline-secondary',
        'title'           => 'Thêm ' . $nhan . ' vào danh mục',
        'data-them-nhanh' => $loai,
        'data-o'          => $o,
        'data-nhan'       => $nhan,
        'data-url'        => _WEB_URL . '/admin/them-nhanh/danh-muc',
    ];
    if (!empty($tuy['vd']))           $at['data-vd']            = $tuy['vd'];
    if (!empty($tuy['cha']))          $at['data-cha']           = $tuy['cha'];
    if (!empty($tuy['nhan_cha']))     $at['data-nhan-cha']      = $tuy['nhan_cha'];
    if (!empty($tuy['cha_bat_buoc'])) $at['data-cha-bat-buoc']  = '1';
    if (!empty($tuy['day']))          $at['data-day']           = '1';

    $chuoi = '';
    foreach ($at as $k => $v) $chuoi .= ' ' . $k . '="' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '"';

    return '<button' . $chuoi . '><i class="fas fa-plus"></i></button>';
}

/**
 * Nút + THÊM KHÁCH NHANH cạnh ô chọn khách (anh nhắn 11/12/2026: "cho anh thêm
 * nhanh phần khách hàng ở mục tạo đơn").
 *
 * Khác nut_them_nhanh(): khách cần họ tên + SĐT / email, và trùng SĐT thì mời
 * chọn lại khách cũ — hộp do public/assets/js/them-khach-nhanh.js dựng, đường
 * POST là admin/them-nhanh/khach (Themnhanh::khach).
 *
 * Không có quyền THÊM ở màn Khách hàng lẫn Đối tượng thì trả chuỗi rỗng: nút
 * bấm vào chỉ để nhận câu "không có quyền" là nút thừa. Máy chủ vẫn tự kiểm.
 *
 *   <div class="input-group">
 *       <select name="customer_id" class="form-control js-search">…</select>
 *       <div class="input-group-append">{!! nut_them_khach('customer_id') !!}</div>
 *   </div>
 *   <script src="{{asset('public/assets/js/them-khach-nhanh.js')}}"></script>
 *
 * @param string $o name của ô chọn khách sẽ được điền
 */
function nut_them_khach($o){
    if (route('admin/customers/add') === false && route('admin/partners/add') === false) return '';
    return '<button type="button" class="btn btn-outline-secondary" title="Thêm khách mới"'
         . ' data-them-khach="1" data-o="' . htmlspecialchars((string) $o, ENT_QUOTES, 'UTF-8') . '"'
         . ' data-url="' . htmlspecialchars(_WEB_URL . '/admin/them-nhanh/khach', ENT_QUOTES, 'UTF-8') . '">'
         . '<i class="fas fa-user-plus"></i></button>';
}

/**
 * Số điện thoại rút về dạng bấm gọi / mở Zalo được: chỉ còn chữ số, và
 * +84 / 84 đổi về 0.
 *
 * Người nhập mỗi người một kiểu: "0912 345 678", "+84912345678",
 * "0912.345.678". Dán nguyên văn vào tel: hay zalo.me là hỏng link.
 */
function sdt_chuan($phone){
    $so = preg_replace('/\D+/', '', (string) $phone);
    if ($so === '') return '';
    if (strpos($so, '84') === 0 && strlen($so) >= 11) $so = '0' . substr($so, 2);
    return $so;
}

/**
 * Nhóm nút LIÊN HỆ NHANH với khách: Zalo, gọi, nhắn tin, email.
 *
 * Tất cả dựng từ số điện thoại và email ĐÃ CÓ trong hồ sơ, không phải khai
 * thêm gì. Thiếu số hoặc thiếu email thì nút tương ứng hiện MỜ và không bấm
 * được — bỏ hẳn nút sẽ làm các dòng trong bảng so le nhau, nhìn rất khó dò.
 *
 * Zalo không có icon trong bộ Font Awesome nên dùng chữ "Zalo"; đoán vẽ lại
 * logo thương hiệu thì vừa sai vừa không cần.
 */
function nut_lien_he($phone, $email = ''){
    $so    = sdt_chuan($phone);
    $email = trim((string) $email);
    $eOk   = $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL);

    $mo = function($url, $nhan, $title, $mau, $moTab = false){
        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"'
             . ' class="btn ' . $mau . ' btn-sm" title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '"'
             . ($moTab ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . $nhan . '</a>';
    };
    $tat = function($nhan, $title, $mau){
        return '<span class="btn ' . $mau . ' btn-sm disabled" style="opacity:.4;cursor:not-allowed"'
             . ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">' . $nhan . '</span>';
    };

    $zalo = '<b style="font-size:11px;line-height:1">Zalo</b>';
    $ra   = $so !== ''
        ? $mo('https://zalo.me/' . $so, $zalo, 'Nhắn Zalo tới ' . $so, 'btn-primary', true)
        : $tat($zalo, 'Chưa có số điện thoại', 'btn-primary');

    $ra .= ' ' . ($so !== ''
        ? $mo('tel:' . $so, '<i class="fas fa-phone"></i>', 'Gọi ' . $so, 'btn-success')
        : $tat('<i class="fas fa-phone"></i>', 'Chưa có số điện thoại', 'btn-success'));

    $ra .= ' ' . ($so !== ''
        ? $mo('sms:' . $so, '<i class="fas fa-comment-dots"></i>', 'Nhắn tin tới ' . $so, 'btn-secondary')
        : $tat('<i class="fas fa-comment-dots"></i>', 'Chưa có số điện thoại', 'btn-secondary'));

    $ra .= ' ' . ($eOk
        ? $mo('mailto:' . $email, '<i class="fas fa-envelope"></i>', 'Gửi email tới ' . $email, 'btn-light')
        : $tat('<i class="fas fa-envelope"></i>', 'Chưa có email', 'btn-light'));

    return $ra;
}
/**
 * Dòng này có thuộc GARA ĐANG LÀM VIỆC không — cho các bảng "chung và riêng"
 * (hàng hoá, danh mục hàng hoá, thương hiệu, xuất xứ, hãng sản xuất, đơn vị
 * tính, thông số kỹ thuật). Xem Model::$_chungVaRieng.
 *
 *     gara tổng -> dòng của danh mục tổng (`garage_id` rỗng)
 *     gara khác -> dòng có `garage_id` đúng bằng gara mình
 *
 * DÙNG ĐỂ ẨN NÚT, KHÔNG PHẢI ĐỂ CHẶN. Chốt thật nằm ở tầng Model
 * (updateById / deleteById đã lọc theo sở hữu) và ở controller. Ẩn nút chỉ để
 * người dùng khỏi bấm Sửa rồi mới nhận câu "hàng này của kho tổng".
 *
 * Trả về false khi không xác định được gara: thà ẩn nút còn hơn mời bấm vào một
 * việc sẽ bị từ chối.
 */
function dong_cua_gara($row){
    $g = gara_hien_tai();
    if (empty($g['id'])) return false;

    $cua = isset($row['garage_id']) && $row['garage_id'] !== null && $row['garage_id'] !== ''
         ? (int) $row['garage_id'] : null;

    return (int) $g['is_master'] === 1 ? $cua === null : $cua === (int) $g['id'];
}

/**
 * Nhãn cho dòng của DANH MỤC DÙNG CHUNG khi một gara (không phải gara tổng) xem.
 *
 * @param string $nhan  chữ hiện trên nhãn. Mặc định "Kho tổng" vì chỗ dùng đầu
 *                      tiên là danh mục hàng hoá. Màn nào không nói về hàng thì
 *                      PHẢI truyền chữ của mình: nhãn "Kho tổng" trên một dòng
 *                      của danh mục tài khoản kế toán là vô nghĩa, và người đọc
 *                      sẽ đi tìm xem nó liên quan gì tới kho.
 * @param string $giaiThich chữ hiện khi rê chuột
 */
function nhan_kho_tong($row, $nhan = 'Kho tổng', $giaiThich = 'Của kho tổng — công ty không sửa được'){
    if (dong_cua_gara($row)) return '';
    $cua = isset($row['garage_id']) && $row['garage_id'] !== null && $row['garage_id'] !== ''
         ? (int) $row['garage_id'] : null;
    /* Dòng của gara KHÁC thì lẽ ra không hiện ở đây (model đã lọc). Nếu lọt ra
       thì nói đúng là "của gara khác" chứ không gán cho phần dùng chung — gán
       sai là người dùng đi tìm nó ở chỗ không có. */
    return $cua === null
        ? ' <span class="badge badge-info" title="' . e($giaiThich) . '">' . e($nhan) . '</span>'
        : ' <span class="badge badge-secondary" title="Của công ty khác">Công ty khác</span>';
}

/* ==========================================================================
 * LỌC HTML TRƯỚC KHI LƯU — đi kèm trình soạn thảo có định dạng (05/11/2026).
 *
 * VÌ SAO PHẢI CÓ. Nội dung bài viết được in ra trang khách bằng `{!! !!}`,
 * tức là KHÔNG escape — bắt buộc phải thế, nếu escape thì <strong> hiện ra
 * thành chữ "<strong>" chứ không in đậm. Nghĩa là mọi thứ lưu được vào cột
 * `content` đều chạy thật trên trình duyệt người xem.
 *
 * Trước khi có trình soạn thảo, ô nội dung là textarea HTML trần và chỉ quản
 * trị viên đụng tới. Thêm trình soạn thảo không làm lỗ hổng này to ra, nhưng
 * nó mở cửa cho dán nội dung từ web khác vào — mà dán từ web khác là đường
 * phổ biến nhất để một đoạn <script> lọt vào mà người dán không hề biết.
 *
 * CÁCH LÀM: DANH SÁCH CHO PHÉP, không phải danh sách cấm. Danh sách cấm bao
 * giờ cũng thiếu — bỏ <script> thì còn <iframe>, bỏ <iframe> thì còn
 * onerror=, bỏ onerror= thì còn href="javascript:". Cho phép thì ngược lại:
 * thứ gì không có tên trong bảng dưới đây đều không qua được, kể cả thứ chưa
 * ai nghĩ ra.
 *
 * BA MỨC XỬ LÝ, khác nhau có chủ ý:
 *   - thẻ nguy hiểm (script, iframe, form...) -> XOÁ CẢ NỘI DUNG BÊN TRONG
 *   - thẻ lạ (marquee, custom-tag...)         -> BỎ THẺ, GIỮ CHỮ bên trong
 *   - thẻ cho phép                            -> giữ, nhưng lọc thuộc tính
 *
 * Giữ chữ của thẻ lạ vì phần lớn chúng vô hại và người viết sẽ mất nguyên
 * đoạn văn nếu xoá sạch. Thẻ nguy hiểm thì ngược lại: "nội dung" của
 * <script> chính là mã.
 * ========================================================================== */

/** Thẻ được giữ => danh sách thuộc tính được giữ của thẻ đó */
function html_the_cho_phep(){
    return [
        'p' => [], 'br' => [], 'hr' => [],
        'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 's' => [],
        'sub' => [], 'sup' => [], 'mark' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [],
        'ul' => [], 'ol' => ['start'], 'li' => [],
        'blockquote' => [], 'pre' => [], 'code' => [],
        'a'   => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'figure' => [], 'figcaption' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tfoot' => [], 'caption' => [],
        'tr' => [], 'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan'],
        /* span/div giữ được `class` để đoạn văn dán vào không vỡ bố cục, nhưng
           KHÔNG giữ `style`: style nhận url(), expression() và position:fixed —
           đủ để phủ một lớp trong suốt lên cả trang và ăn mọi cú bấm. */
        'span' => ['class'], 'div' => ['class'],
    ];
}

/** Thẻ bị xoá CẢ NỘI DUNG bên trong */
function html_the_cam(){
    return ['script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed',
            'applet', 'form', 'input', 'button', 'select', 'option', 'textarea',
            'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript'];
}

/**
 * Địa chỉ có an toàn để đặt vào href/src không.
 *
 * CHẶN THEO GIAO THỨC. `javascript:alert(1)` là một URL hợp lệ về mặt cú pháp;
 * thứ phân biệt nó với một đường dẫn bình thường chỉ có mỗi phần giao thức.
 *
 * `data:` bị chặn cả ở ảnh. Ảnh data: thì vô hại, nhưng `data:text/html` thì
 * không, và phân biệt hai cái đó bằng chuỗi người dùng gửi lên là trò đuổi bắt.
 * Ảnh thật thì tải lên, có đường dẫn đàng hoàng.
 */
function html_url_an_toan($url){
    $u = trim((string) $url);
    if ($u === '') return false;

    /* Bỏ ký tự điều khiển và khoảng trắng TRƯỚC khi xét giao thức:
       "java\nscript:" và "java\tscript:" đều được trình duyệt hiểu là
       javascript:, nhưng nhìn thì không khớp chuỗi "javascript:". */
    $sach = preg_replace('/[\x00-\x20]+/', '', $u);
    $sach = strtolower($sach);

    foreach (['javascript:', 'vbscript:', 'data:', 'file:', 'about:'] as $xau){
        if (strpos($sach, $xau) === 0) return false;
    }

    // Đường dẫn tương đối, neo trong trang, mailto, tel, http(s) — đều nhận
    return true;
}

/**
 * Lọc một đoạn HTML người dùng gửi lên, trả về HTML đã sạch.
 *
 * Chuỗi rỗng vào thì chuỗi rỗng ra. Không bao giờ ném lỗi: nội dung hỏng tới
 * đâu cũng chỉ mất phần hỏng, vì ném lỗi ở đây nghĩa là người viết bấm Lưu
 * và mất cả bài.
 */
/**
 * MÔ TẢ HÀNG HOÁ in ra trang khách. Từ 25/11/2026 ô Mô tả có bộ soạn thảo
 * (khách: "các mô tả thiếu bộ ckeditor hoặc tương đương"), nên có hai loại dữ
 * liệu cùng nằm trong một cột:
 *   - MỚI: HTML từ bộ soạn thảo -> in sau khi lọc (loc_html_an_toan) để giữ
 *     in đậm, gạch đầu dòng, bảng thông số.
 *   - CŨ / nhập Excel: chữ trơn có xuống dòng -> escape + nl2br như trước.
 *     Chữ trơn có dấu "<" ("a<b", "<3") không được thành thẻ.
 * Phân biệt bằng có thẻ thật hay không (<p>, <strong>, </li>...).
 */
function mo_ta_hang_hoa($s){
    $s = trim((string) $s);
    if ($s === '') return '';
    if (preg_match('~</?[a-z][a-z0-9]*(\s[^<>]*)?/?>~i', $s)) return loc_html_an_toan($s);
    return nl2br(e($s));
}

function loc_html_an_toan($html){
    $html = (string) $html;
    if (trim($html) === '') return '';
    if (!class_exists('DOMDocument')) return strip_tags($html);   // không có ext-dom

    $cho = html_the_cho_phep();
    $cam = array_flip(html_the_cam());

    $doc = new DOMDocument();
    $cu  = libxml_use_internal_errors(true);

    /* Tiền tố XML báo bảng mã: không có nó, DOMDocument đoán là ISO-8859-1 và
       mọi chữ tiếng Việt thành ký tự lạ. Bọc trong <div id="goc-loc"> để lấy
       lại đúng phần bên trong, không dính <html><body> do DOM tự thêm. */
    $ok = $doc->loadHTML(
        '<?xml encoding="utf-8" ?><div id="goc-loc">' . $html . '</div>',
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
    );
    libxml_clear_errors();
    libxml_use_internal_errors($cu);
    if (!$ok) return strip_tags($html);

    $goc = $doc->getElementById('goc-loc');
    if ($goc === null) return strip_tags($html);

    html_don_nut($goc, $cho, $cam);

    $ra = '';
    foreach ($goc->childNodes as $con){
        $ra .= $doc->saveHTML($con);
    }
    return trim($ra);
}

/**
 * Dọn đệ quy các con của một nút.
 *
 * DUYỆT NGƯỢC TỪ CUỐI LÊN ĐẦU. `childNodes` là danh sách SỐNG: xoá hay thay
 * một nút là các chỉ số phía sau tụt xuống một bậc, nên duyệt xuôi sẽ nhảy
 * cóc qua đúng nút nằm ngay sau nút vừa xoá. Đã là chỗ sai kinh điển của mọi
 * bộ lọc viết bằng DOM.
 */
function html_don_nut($nut, array $cho, array $cam){
    for ($i = $nut->childNodes->length - 1; $i >= 0; $i--){
        $con = $nut->childNodes->item($i);
        if ($con === null) continue;

        // Chú thích HTML: bỏ. Có thể chứa cả đoạn mã người ta "tạm tắt".
        if ($con->nodeType === XML_COMMENT_NODE){
            $nut->removeChild($con);
            continue;
        }
        if ($con->nodeType !== XML_ELEMENT_NODE) continue;   // chữ thường: giữ

        $ten = strtolower($con->nodeName);

        if (isset($cam[$ten])){
            $nut->removeChild($con);                          // xoá cả bên trong
            continue;
        }

        if (!isset($cho[$ten])){
            // Thẻ lạ: dọn bên trong trước, rồi nhấc các con ra thay chỗ thẻ này
            html_don_nut($con, $cho, $cam);
            while ($con->firstChild !== null){
                $nut->insertBefore($con->firstChild, $con);
            }
            $nut->removeChild($con);
            continue;
        }

        html_don_thuoc_tinh($con, $cho[$ten]);
        html_don_nut($con, $cho, $cam);
    }
}

/** Bỏ mọi thuộc tính không có tên trong danh sách cho phép của thẻ đó */
function html_don_thuoc_tinh($el, array $choPhep){
    $bo = [];
    foreach ($el->attributes as $tt){
        $ten = strtolower($tt->nodeName);

        if (!in_array($ten, $choPhep, true)){ $bo[] = $tt->nodeName; continue; }

        if (($ten === 'href' || $ten === 'src') && !html_url_an_toan($tt->nodeValue)){
            $bo[] = $tt->nodeName;
        }
    }
    foreach ($bo as $ten) $el->removeAttribute($ten);

    /* Link mở tab mới PHẢI có rel="noopener": thiếu nó thì trang được mở ra
       giữ được tham chiếu window.opener và tự đổi địa chỉ trang gốc sang một
       trang giả — người dùng quay lại tab cũ thì đang ở trang đăng nhập giả. */
    if (strtolower($el->nodeName) === 'a' && $el->getAttribute('target') === '_blank'){
        $el->setAttribute('rel', 'noopener noreferrer');
    }
}

/**
 * NGỮ CẢNH "WEBSITE" CỦA MÀN HÀNG HOÁ / DANH MỤC (12/11/2026).
 *
 * Khách yêu cầu: trong Quản lý website, mục Sản phẩm "chỉ cho những sản phẩm
 * hiển thị ở website xuống, và khi thêm mới ở đó mặc định là sản phẩm hiển thị
 * trên web" — chứ không phải một lối tắt tới đúng màn Hàng hoá (bấm vào thì cả
 * hai nhóm menu cùng sáng, thêm xong lại văng về màn Hàng hoá thường).
 *
 * LÀ MỘT THAM SỐ `?nguon=web`, KHÔNG PHẢI MODULE HAY ĐƯỜNG DẪN MỚI. Đây là
 * quyết định có chủ ý: RoleMiddleware nhận ra màn đang mở bằng đầu đường dẫn
 * so với `modules`.`link`, và đường admin không thuộc module nào thì được CHO
 * QUA (xem Fix B ngày 11/11). Dựng một đường dẫn mới cho "sản phẩm website"
 * mà quên đăng ký module là mở toang cửa ghi cho mọi tài khoản đã đăng nhập.
 * Cùng đường dẫn, cùng module, cùng quyền — chỉ khác cách hiển thị.
 *
 * ĐỌC CẢ $_GET LẪN $_POST: form gửi `action=""` giữ nguyên chuỗi truy vấn nên
 * `nguon` vẫn nằm trong $_GET lúc POST, nhưng ô ẩn trong form cũng được chấp
 * nhận — đừng bắt mọi view phải nhớ làm đúng một kiểu.
 *
 * @return bool
 */
function ngu_canh_website(){
    $v = isset($_GET['nguon']) ? $_GET['nguon'] : (isset($_POST['nguon']) ? $_POST['nguon'] : '');
    return $v === 'web';
}

/**
 * Hậu tố để nối vào mọi liên kết / chuyển hướng trong màn có ngữ cảnh website,
 * để thêm xong, sửa xong, xoá xong vẫn ở lại ngữ cảnh đó.
 *
 * @param string $dau '?' khi URL chưa có tham số, '&' khi đã có
 * @return string
 */
function ngu_canh_qs($dau = '?'){
    return ngu_canh_website() ? $dau . 'nguon=web' : '';
}

/* ==========================================================================
 * LỐI TẮT TRÊN THANH TRÊN CÙNG — MỖI NGƯỜI TỰ ĐẶT (12/11/2026)
 *
 * Khách: "làm cả cái nút shortcut trên menu cho anh người ta có thể chủ động
 * set". Xem migration 000111 (vì sao một cột JSON trên `users`) và
 * app/controllers/admin/Loitat.php (màn đặt lối tắt).
 * ========================================================================== */

/** Số lối tắt tối đa trên thanh trên. Thanh chỉ rộng chừng ấy: nhiều hơn là
 *  nút tràn đè lên tên trang và tên gara ngay cạnh. */
function loi_tat_toi_da(){
    return 6;
}

/** Bộ MẶC ĐỊNH — đúng ba nút từng viết cứng từ 05/11/2026. Người chưa tuỳ
 *  chỉnh (cột `shortcuts` = NULL) vẫn thấy y như hôm qua. */
function loi_tat_mac_dinh(){
    return ['quotations/add', 'purchase-orders/add', 'customers'];
}

/**
 * DANH MỤC NHỮNG GÌ ĐƯỢC PHÉP GHIM: khoá => ['icon', 'ngan' (chữ trên thanh),
 * 'dai' (chữ ở màn đặt), 'nhom'].
 *
 * KHOÁ LÀ ĐƯỜNG DẪN BỎ TIỀN TỐ `admin/`, và CHỈ NHỮNG KHOÁ CÓ TRONG DANH MỤC
 * này mới được lưu hay hiện. Không bao giờ nhận một địa chỉ do người dùng gõ:
 * lối tắt in ra thành <a href> trên MỌI trang của họ, nên cho nhập URL tự do là
 * cho nhét `javascript:` hay một đường dẫn ra ngoài vào đúng chỗ họ bấm nhiều
 * nhất. Danh mục đóng thì POST gửi tay khoá lạ cũng chỉ bị bỏ qua.
 *
 * Hai nhóm:
 *   - "Lập nhanh": màn LẬP MỚI (…/add). Trỏ thẳng vào form thay vì danh sách,
 *     vì vào danh sách thì vẫn phải tìm nút "Thêm", mà nó nằm chỗ khác nhau
 *     trên từng màn.
 *   - "Mở màn hình": màn danh sách của mọi module — lấy từ bảng `modules` nên
 *     module mới tự có mặt, không phải sửa danh mục này.
 *
 * Danh mục CHƯA lọc theo quyền — việc đó làm ở chỗ dùng, bằng route(). Lọc ở
 * đây thì phải biết người dùng là ai, mà hàm này cần gọi được ở cả chỗ kiểm
 * khoá hợp lệ lẫn chỗ vẽ màn đặt.
 *
 * @param array|null $modules các dòng bảng `modules` (cần `link`, `name`)
 * @return array
 */
function loi_tat_danh_muc($modules = null){

    $dm = [];

    foreach ([
        ['quotations/add',      'shopping-cart', 'Bán hàng',   'Lập đơn bán'],
        ['sales-invoices/add',  'receipt',       'Hoá đơn',    'Lập hoá đơn bán'],
        ['purchase-orders/add', 'truck',         'Mua hàng',   'Lập đơn mua'],
        ['goods-receipts/add',  'warehouse',     'Nhập kho',   'Lập phiếu nhập kho'],
        ['goods-issues/add',    'warehouse',     'Xuất kho',   'Lập phiếu xuất kho'],
        ['phieu-thu/add',       'receipt',       'Phiếu thu',  'Lập phiếu thu'],
        ['phieu-chi/add',       'receipt',       'Phiếu chi',  'Lập phiếu chi'],
        ['products/add',        'package',       'Thêm hàng',  'Thêm hàng hoá'],
        ['customers/add',       'users',         'Thêm khách', 'Thêm khách hàng'],
        ['vehicles/add',        'car',           'Thêm xe',    'Thêm xe của khách'],
    ] as $m){
        $dm[$m[0]] = ['icon' => $m[1], 'ngan' => $m[2], 'dai' => $m[3], 'nhom' => 'Lập nhanh'];
    }

    /* Chữ + hình riêng cho vài màn đã quen mặt. `customers` giữ nhãn "Chăm
       sóc" vì đó là tên nút từ 05/11 mà bộ mặc định dùng — đổi thành "Khách
       hàng" là người đang quen đột nhiên thấy nút đổi tên. */
    $rieng = [
        'customers'      => ['headset',       'Chăm sóc',  'Chăm sóc khách hàng'],
        'quotations'     => ['shopping-cart', 'Đơn bán',   null],
        'sales-invoices' => ['receipt',       'Hoá đơn',   null],
        'orders'         => ['shopping-cart', 'Đơn hàng',  null],
        'products'       => ['package',       'Hàng hoá',  null],
        'users'          => ['users',         'Người dùng', null],
    ];

    /* CHỈ NHỮNG MODULE CÓ MÀN DANH SÁCH THẬT. route() trả "được phép" cả với
       đường dẫn không tồn tại (không khớp tuyến nào thì không có middleware
       nào chặn), nên nếu không tự kiểm thì một module không có tuyến chỉ mục
       sẽ mọc ra thành nút dẫn tới 404. */
    $co = [];
    if (is_array($modules) && !empty($modules)){
        $dsTuyen = (new \App\core\Route())->getRouteInGroup('admin');
        $co = is_array($dsTuyen) ? array_flip($dsTuyen) : [];
    }

    $man = [];
    foreach ((array) $modules as $m){
        if (empty($m['link']) || empty($m['name'])) continue;
        $k = $m['link'];
        if (!isset($co['admin/' . $k])) continue;
        if (isset($dm[$k])) continue;

        $r = isset($rieng[$k]) ? $rieng[$k] : null;
        $man[$k] = [
            'icon' => $r ? $r[0] : 'star',
            'ngan' => $r ? $r[1] : $m['name'],
            'dai'  => ($r && $r[2]) ? $r[2] : $m['name'],
            'nhom' => 'Mở màn hình',
        ];
    }
    uasort($man, function($a, $b){ return strcmp($a['dai'], $b['dai']); });

    return $dm + $man;
}

/** Giải mã cột `shortcuts` thành danh sách khoá. NULL / hỏng -> bộ mặc định. */
function loi_tat_giai_ma($tho){
    if ($tho === null || $tho === '') return loi_tat_mac_dinh();
    $ds = json_decode((string) $tho, true);
    return is_array($ds) ? $ds : loi_tat_mac_dinh();
}

/**
 * Danh sách nút để vẽ trên thanh trên: [[url, icon, chữ], ...].
 *
 * LỌC HAI LẦN, ở LÚC VẼ chứ không chỉ lúc lưu:
 *   - khoá phải còn trong danh mục (module bị gỡ thì nút biến mất);
 *   - người dùng phải CÒN quyền vào màn đó. Quyền đổi được sau khi họ ghim —
 *     người làm kho bị rút quyền Bán hàng mà thanh trên vẫn còn nút "Bán hàng"
 *     thì bấm vào ăn trang từ chối, một cái bẫy bày đúng chỗ dễ bấm nhất.
 *
 * @param string|null $tho cột `shortcuts` của người dùng
 * @param array|null  $modules bảng `modules` (để biết khoá nào hợp lệ)
 * @return array
 */
function loi_tat_cua_toi($tho, $modules = null){

    $dm = loi_tat_danh_muc($modules);
    $ra = [];

    foreach (loi_tat_giai_ma($tho) as $k){
        if (!is_string($k) || !isset($dm[$k])) continue;

        $url = route('admin/' . $k);    // false nếu không có quyền
        if (!$url) continue;

        $ra[] = [$url, $dm[$k]['icon'], $dm[$k]['ngan']];
        if (count($ra) >= loi_tat_toi_da()) break;
    }

    return $ra;
}


/* ===========================================================================
   THANH CHỨNG TỪ: Ô CHỌN TRẠNG THÁI + MENU THẢ XUỐNG
   Anh gửi mẫu EMB-don-ban.html 10/12/2026: "các nút button em sửa thành dạng
   select cho tất cả các chức năng như cái anh làm nhé, nhìn đẹp hơn".

   Trước đây mỗi màn chứng từ bày một hàng nút ngang (trạng thái, in, word,
   xuất kho, chuyển hoá đơn, xoá...) — trên điện thoại hàng nút rớt ba bốn
   dòng. Mẫu của anh gom lại thành: một Ô CHỌN trạng thái, một menu "In / Xuất
   file ▾", một menu "Thao tác ▾" (mục chưa làm được thì khoá kèm lý do).

   Dùng Bootstrap dropdown sẵn có của AdminLTE (data-toggle="dropdown") — không
   thêm thư viện, không thêm CSS riêng.
   =========================================================================== */

/**
 * Menu thả xuống cho thanh chứng từ.
 *
 * @param string $nhan  chữ trên nút ("Thao tác", "In / Xuất file")
 * @param array  $muc   mỗi mục một mảng (mục null / [] bị bỏ qua — chỗ gọi
 *                      viết `$dk ? [...] : null` cho gọn):
 *   'nhan'    chữ của mục
 *   'url'     đường dẫn; trống = mục chỉ để đọc (khoá)
 *   'icon'    lớp Font Awesome, vd 'fa-print'
 *   'khoa'    LÝ DO khoá — có thì mục xám "🔒 nhãn — lý do", không bấm được.
 *             Mẫu của anh cố ý KHÔNG ẩn mục khoá: thấy "Thu tiền nhanh — Đã đủ"
 *             là biết luôn đơn đã thu đủ, khỏi đi tìm.
 *   'hoi'     câu hỏi confirm() trước khi đi
 *   'moi_tab' true = mở tab mới (in / lưu PDF)
 *   'nguy'    true = chữ đỏ (xoá, huỷ)
 *   'chia'    true = vạch ngăn giữa hai nhóm
 * @param array  $tuy   'kieu' => lớp màu nút ('primary', 'outline-secondary'...),
 *                      'icon' => icon trên nút, 'phai' => true (menu canh phải)
 * @return string HTML đã escape
 */
/**
 * Nút GHI SỔ / HUỶ GHI SỔ đứng cạnh nút Lưu ở chân phiếu kho.
 *
 * Anh nhắn 16/12/2026: "phần ghi sổ này để nút như cũ đi, cái ghi sổ nó quan
 * trọng lắm, chỉ có lưu, ghi sổ, huỷ ghi sổ nên cho nó cạnh nhau".
 *
 * Trước đó (mẫu EMB 10/12) mọi màn chứng từ đều gom trạng thái vào ô chọn. Với
 * phiếu kho thì gom lại thành dở: cả màn chỉ có đúng ba việc, mà việc quan
 * trọng nhất — ghi sổ, tức là lúc tồn kho thật sự thay đổi — bị giấu sau một ô
 * chọn phải bấm hai lần mới thấy. Màn Đơn bán / Đơn mua vẫn giữ ô chọn vì ở đó
 * có nhiều việc hơn hẳn.
 *
 * @param bool   $daGhi Phiếu đã ghi sổ chưa
 * @param string $url   Đường dẫn post (khi chưa ghi) hoặc unpost (khi đã ghi)
 * @param string $hoi   Câu hỏi xác nhận
 * @param bool   $duoc  Có quyền đổi trạng thái không — không có thì không vẽ
 * @param array  $nhan  ['ghi' => 'Ghi sổ', 'huy' => 'Huỷ ghi sổ'] — kiểm kê
 *                      dùng "Chốt kiểm kê" / "Huỷ chốt"
 */
function nut_ghi_so($daGhi, $url, $hoi, $duoc = true, array $nhan = []){
    if (!$duoc) return '';

    $chu  = $daGhi
          ? (isset($nhan['huy']) ? $nhan['huy'] : 'Huỷ ghi sổ')
          : (isset($nhan['ghi']) ? $nhan['ghi'] : 'Ghi sổ');
    $kieu = $daGhi ? 'btn-outline-danger' : 'btn-success';
    $icon = $daGhi ? 'fa-rotate-left' : 'fa-check-circle';

    /* Câu hỏi rỗng = KHÔNG hỏi lại. Dùng cho thao tác trả lại trạng thái cũ
       (bỏ huỷ phiếu thu / chi) — bản cũ cũng không hỏi, và bắt bấm OK trước
       một hộp thoại trống thì vô nghĩa. */
    $onclick = ((string) $hoi === '') ? ''
             : ' onclick="' . e('return confirm(' . json_encode((string) $hoi,
                   JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ')') . '"';

    return '<a href="' . e($url) . '" class="btn ' . $kieu . '"' . $onclick . '>'
         . '<i class="fas ' . $icon . ' mr-1"></i> ' . e($chu) . '</a>';
}

function menu_thao_tac($nhan, array $muc, array $tuy = []){
    $kieu = isset($tuy['kieu']) ? preg_replace('/[^a-z\-]/', '', (string) $tuy['kieu']) : 'outline-secondary';
    $html = '<div class="dropdown d-inline-block menu-ct">'
          . '<button type="button" class="btn btn-sm btn-' . $kieu . ' dropdown-toggle" data-toggle="dropdown"'
          . ' aria-haspopup="true" aria-expanded="false">'
          . (!empty($tuy['icon']) ? '<i class="fas ' . e($tuy['icon']) . ' mr-1"></i>' : '')
          . e($nhan) . '</button>'
          . '<div class="dropdown-menu' . (!empty($tuy['phai']) ? ' dropdown-menu-right' : '') . '">';

    /* Vạch ngăn chỉ vẽ GIỮA hai nhóm có mục: hoãn tới khi gặp mục thật kế tiếp —
       mục sau vạch bị bỏ (không có quyền -> null) thì không để vạch thừa ở đáy
       menu, hai vạch liền nhau gộp một, không mở đầu bằng vạch. */
    $coMuc = false; $choVach = false;
    foreach ($muc as $m){
        if (empty($m)) continue;
        if (!empty($m['chia'])){ $choVach = $coMuc; continue; }
        if ($choVach) $html .= '<div class="dropdown-divider"></div>';
        $coMuc = true; $choVach = false;
        $icon = !empty($m['icon']) ? '<i class="fas ' . e($m['icon']) . ' fa-fw mr-2"></i>' : '';
        $chu  = e(isset($m['nhan']) ? $m['nhan'] : '');

        if (!empty($m['khoa']) || empty($m['url'])){
            $html .= '<span class="dropdown-item disabled" aria-disabled="true">'
                   . (!empty($m['khoa']) ? '<i class="fas fa-lock fa-fw mr-2"></i>' . $chu . ' — ' . e($m['khoa']) : $icon . $chu)
                   . '</span>';
            continue;
        }
        $html .= '<a class="dropdown-item' . (!empty($m['nguy']) ? ' text-danger' : '') . '" href="' . e($m['url']) . '"'
               . (!empty($m['moi_tab']) ? ' target="_blank" rel="noopener"' : '')
               . (!empty($m['hoi']) ? ' onclick="' . e('return confirm(' . json_encode((string) $m['hoi'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ')') . '"' : '')
               . '>' . $icon . $chu . '</a>';
    }
    return $html . '</div></div>';
}

/**
 * Ô CHỌN trạng thái của chứng từ — chọn là chuyển trạng thái ngay (đi tới
 * đường dẫn của lựa chọn đó, giống bấm nút cũ).
 *
 * @param array  $ds    [mã => nhãn]
 * @param string $dang  mã đang ở
 * @param string $mau   đường dẫn có chỗ {ma}, vd ".../set-status/7?status={ma}"
 * @param array  $khoa  [mã => lý do] — lựa chọn bị khoá (disabled, kèm lý do ở title)
 * @param bool   $duoc  false = không có quyền đổi: cả ô bị khoá
 * @param array  $hoi   [mã => câu hỏi] — hỏi confirm() trước khi chuyển sang mã đó
 *                      (vd "Ghi sổ phiếu này? Tồn kho sẽ thay đổi."); bấm Huỷ thì ô
 *                      quay về trạng thái đang ở, không đi đâu cả.
 * @param array  $url   [mã => đường dẫn riêng] — khi mã đó không đi qua $mau
 *                      (vd chứng từ kho: "Đã ghi sổ" = /post/<id>, "Nháp" = /unpost/<id>)
 * @return string HTML đã escape
 */
function o_chon_trang_thai(array $ds, $dang, $mau, array $khoa = [], $duoc = true, array $hoi = [], array $url = []){
    $html = '<select class="custom-select custom-select-sm w-auto js-chon-trang-thai" aria-label="Trạng thái"'
          . ($duoc ? ' onchange="var o=this.options[this.selectedIndex];if(this.value&amp;&amp;(!o.getAttribute(' . "'data-hoi'" . ')||confirm(o.getAttribute(' . "'data-hoi'" . ')))){location.href=this.value}else{this.value=' . "''" . '}"' : ' disabled') . '>';
    foreach ($ds as $ma => $nhan){
        $ma = (string) $ma;
        if ($ma === (string) $dang){
            $html .= '<option value="" selected>' . e($nhan) . '</option>';
            continue;
        }
        $di  = isset($url[$ma]) ? (string) $url[$ma] : str_replace('{ma}', rawurlencode($ma), (string) $mau);
        $them = isset($hoi[$ma]) ? ' data-hoi="' . e($hoi[$ma]) . '"' : '';
        $html .= isset($khoa[$ma])
            ? '<option value="' . e($di) . '" disabled title="' . e($khoa[$ma]) . '">' . e($nhan) . ' — ' . e($khoa[$ma]) . '</option>'
            : '<option value="' . e($di) . '"' . $them . '>' . e($nhan) . '</option>';
    }
    return $html . '</select>';
}
