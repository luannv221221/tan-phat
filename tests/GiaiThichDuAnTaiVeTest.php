<?php
/**
 * Test HỘP "MÀN NÀY ĐỂ LÀM GÌ?" Ở HAI MÀN DỰ ÁN VÀ TỆP TẢI VỀ.
 *
 * Chạy:  C:\xampp\php\php.exe tests\GiaiThichDuAnTaiVeTest.php
 *
 * Khách 30/11/2026: "Dự án và tệp tải về không rõ, để làm gì". Hai màn nằm trong
 * nhóm Quản lý website (tài liệu khách 05/11/2026, commit b6e77f5 / 2d93d43) nhưng
 * trên màn quản trị không có chữ nào nói chúng hiện ra Ở ĐÂU trên website, cho AI
 * xem. KHÔNG bỏ hai màn — chỉ nói rõ:
 *   - là cái gì, hiện ở trang nào của website công ty (kèm link mở tab mới,
 *     dựng từ _WEB_URL — website nhiều tên miền, mỗi công ty mở trang quản trị
 *     trên chính tên miền của mình nên _WEB_URL là website CỦA CÔNG TY ĐANG LÀM);
 *   - một hai ví dụ cụ thể.
 *
 * TÊN MỤC MENU KHÔNG ĐỔI: chữ trên menu lấy từ bảng `modules` — đổi là phải có
 * migration (và màn Phân quyền / Lối tắt đọc cùng cột đó). Chỉ làm rõ tiêu đề
 * trang, mà tiêu đề vẫn BẮT ĐẦU bằng đúng chữ trên menu để người dùng nhận ra.
 */

require_once __DIR__ . '/_helpers.php';

echo 'PHP ' . PHP_VERSION . "\n";
$goc = __DIR__ . '/../';

$hop = function($src){
    return preg_match('~<div class="callout callout-info giai-thich-man">(.*?)</div>\s*(?:<\?php|\n\s*<div class="card)~su', $src, $m) ? $m[1] : '';
};

// ---------------------------------------------------------------------------
section('Du an — hop giai thich');

$vDa = file_get_contents($goc . 'app/views/admin/du-an/lists.php');
$hDa = $hop($vDa);
ok($hDa !== '', 'Man Du an co hop giai thich `.giai-thich-man` o dau trang');
ok(mb_strpos($hDa, 'Màn này để làm gì?') !== false, 'Hop mo dau bang cau hoi "Màn này để làm gì?"');
ok(mb_strpos($hDa, 'khoe') !== false && mb_strpos($hDa, 'đã làm') !== false,
   'Noi ro: noi khoe voi khach nhung viec cong ty DA LAM');
ok(strpos($hDa, "_WEB_URL.'/du-an'") !== false, 'Link toi trang /du-an cua website cong ty (dung _WEB_URL)');
ok(preg_match('~href="\{\{_WEB_URL\.\'/du-an\'\}\}"[^>]*target="_blank"[^>]*rel="noopener"~', $hDa) === 1,
   'Link mo TAB MOI (target=_blank, rel=noopener)');
ok(mb_strpos($hDa, 'Đã đăng') !== false && mb_strpos($hDa, 'Nháp') !== false,
   'Noi ro chi du an "Đã đăng" moi hien, "Nháp" thi khong');
ok(mb_strpos($hDa, 'Ví dụ') !== false, 'Co vi du cu the');

// ---------------------------------------------------------------------------
section('Tep tai ve — hop giai thich');

$vTv = file_get_contents($goc . 'app/views/admin/downloads/lists.php');
$hTv = $hop($vTv);
ok($hTv !== '', 'Man Tep tai ve co hop giai thich `.giai-thich-man` o dau trang');
ok(mb_strpos($hTv, 'Màn này để làm gì?') !== false, 'Hop mo dau bang cau hoi "Màn này để làm gì?"');
foreach (['catalogue', 'bảng giá', 'hướng dẫn sử dụng'] as $chu){
    ok(mb_stripos($hTv, $chu) !== false, "Vi du tai lieu cho khach: \"$chu\"");
}
ok(preg_match('~href="\{\{_WEB_URL\.\'/tai-ve\'\}\}"[^>]*target="_blank"[^>]*rel="noopener"~', $hTv) === 1,
   'Link toi trang /tai-ve cua website cong ty, mo tab moi');
/* /tai-ve KHONG co san tren menu / chan trang website (khac /du-an) — khong noi
   ra thi cong ty tai tep len xong ma khach khong co loi nao toi. */
ok(mb_strpos($hTv, 'Menu website') !== false && strpos($hTv, 'tai-ve') !== false,
   'Chi cach dua trang Tai ve len menu website (chua co san)');
ok(mb_strpos($hTv, 'gián tiếp') !== false && mb_strpos($hTv, 'trực tiếp') !== false,
   'Noi ro hai loai link (gian tiep: dan len web; truc tiep: gui rieng)');
ok(mb_strpos($hTv, 'thành viên') !== false, 'Noi ro tuy chon "chi thanh vien moi tai duoc"');

// ---------------------------------------------------------------------------
section('Tieu de trang ro hon, van bat dau bang chu tren menu');

$cDa = file_get_contents($goc . 'app/controllers/admin/Projectportfolio.php');
$cTv = file_get_contents($goc . 'app/controllers/admin/Downloads.php');
ok(preg_match('~\$labelMany\s*=\s*\'Dự án[^\']*đã làm\'~u', $cDa) === 1,
   'Tieu de man Du an noi ro "da lam" (van bat dau bang "Dự án" nhu menu)');
ok(preg_match('~\$labelMany\s*=\s*\'Tệp tải về[^\']*khách\'~u', $cTv) === 1,
   'Tieu de man Tep tai ve noi ro "cho khach" (van bat dau bang "Tệp tải về" nhu menu)');

// ---------------------------------------------------------------------------
section('Chay that: hai man hien hop giai thich, link ve website dang mo');

$base = web_goc();
$jar  = tempnam(sys_get_temp_dir(), 'gt');
$http = function($url, $post = null) use ($jar){
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 30]);
    if ($post !== null){ curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $b = curl_exec($ch);
    $c = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $c, 'body' => (string) $b,
            'text' => html_entity_decode((string) $b, ENT_QUOTES | ENT_HTML5, 'UTF-8')];
};

$r = $http("$base/dang-nhap");
if ($r['code'] === 0){ echo "\n[SKIP] Apache khong chay (localhost:88).\n"; exit(summary()); }
/* Mat khau tai khoan thu lay tu hang MK_MAU cua tool sinh du lieu — khong chep lai. */
preg_match("~const MK_MAU = '([^']+)'~", file_get_contents($goc . 'tools/tao-du-lieu-gara-mau.php'), $mk);
preg_match('~name="_token"[^>]*value="([^"]+)"~', $r['body'], $tk);
$http("$base/dang-nhap", ['_token' => $tk[1] ?? '', 'email' => 'admin@gara-mau.test', 'password' => $mk[1] ?? '']);

$r = $http("$base/admin/du-an");
if ($r['code'] !== 200 || strpos($r['body'], 'card-title') === false){
    echo "\n[SKIP] Khong dang nhap duoc admin@gara-mau.test (tao lai bang tools/tao-du-lieu-gara-mau.php).\n";
    @unlink($jar); exit(summary());
}
ok(strpos($r['body'], 'giai-thich-man') !== false, 'Man Du an: hop giai thich hien that');
ok(strpos($r['body'], 'href="' . $base . '/du-an"') !== false,
   'Man Du an: link tro dung website dang mo (' . $base . '/du-an)');
ok(mb_strpos($r['text'], 'Dự án / công trình đã làm') !== false, 'Man Du an: tieu de moi');

$r = $http("$base/admin/downloads");
ok($r['code'] === 200 && strpos($r['body'], 'giai-thich-man') !== false, 'Man Tep tai ve: hop giai thich hien that');
ok(strpos($r['body'], 'href="' . $base . '/tai-ve"') !== false,
   'Man Tep tai ve: link tro dung website dang mo (' . $base . '/tai-ve)');
ok(mb_strpos($r['text'], 'Tệp tải về cho khách') !== false, 'Man Tep tai ve: tieu de moi');

/* Hai trang cong khai ma link tro toi phai mo duoc that (khong 404). */
ok($http("$base/du-an")['code'] === 200, 'Trang cong khai /du-an mo duoc');
ok($http("$base/tai-ve")['code'] === 200, 'Trang cong khai /tai-ve mo duoc');

@unlink($jar);
exit(summary());
