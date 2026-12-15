<?php
/**
 * BIỂU MẪU IN — LỆNH SỬA CHỮA (15/12/2026).
 *
 * Phiếu giao xuống xưởng: cùng số, cùng danh sách việc với đơn bán / báo giá
 * nhưng KHÔNG CÓ GIÁ — thợ cần biết làm gì, không cần biết giá. Bố cục theo mẫu
 * "Mẫu lệch.xlsx" khách gửi: thông tin công ty (kèm số tài khoản), 1. Thông tin
 * xe, 2. Khách hàng, 3. Nội dung công việc (STT / Tên / ĐVT / SL).
 *
 * Bản Excel cùng nội dung: App\core\ExcelSuaChua::lenh().
 *
 * Biến vào: $ct, $khach, $dong, $settings, $urlExcel
 */
$s = function($key, $mac = '') use ($settings){
    return isset($settings[$key]) && $settings[$key] !== '' ? $settings[$key] : $mac;
};
$ngayVn = function($d){
    if (empty($d)) return '';
    $t = date_create($d);
    return $t ? $t->format('d/m/Y') : $d;
};
$soLuong = function($v){ return rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ','); };

$logo = logo_in_an($settings);

$nhom = ['PHẦN PHỤ TÙNG' => [], 'PHẦN DỊCH VỤ' => []];
foreach ($dong as $d){
    $nhom[isset($d['item_type']) && $d['item_type'] === 'service' ? 'PHẦN DỊCH VỤ' : 'PHẦN PHỤ TÙNG'][] = $d;
}
$nhom = array_filter($nhom);
$stt = 0;
?><!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8"/>
<title><?php echo e('LỆNH SỬA CHỮA ' . $ct['so']); ?></title>
<style>
@page { size: A4 portrait; margin: 12mm; }
body { font-family: "Times New Roman", Times, serif; font-size: 13pt; color: #000;
       margin: 0; padding: 12mm; background: #f0f0f0; }
.to-in { background: #fff; box-sizing: border-box; width: 210mm; max-width: 100%;
         margin: 0 auto; padding: 10mm; box-shadow: 0 1px 6px rgba(0,0,0,.15); }
.thanh-cong-cu { max-width: 210mm; margin: 0 auto 10px; font-family: Arial, sans-serif; font-size: 11pt; }
.thanh-cong-cu a, .thanh-cong-cu button {
    display: inline-block; padding: 8px 16px; margin-right: 6px; border: 0; border-radius: 4px;
    background: #2f6fbf; color: #fff; text-decoration: none; cursor: pointer; font-size: 11pt; }
.thanh-cong-cu .phu { background: #6c757d; }

table { width: 100%; border-collapse: collapse; }
.dau-trang td { vertical-align: top; border: 0; padding: 0; }
.dau-trang img { max-height: 22mm; max-width: 60mm; }
.ten-cty { font-size: 14pt; font-weight: bold; text-transform: uppercase; }
.dong-nho { font-size: 11pt; line-height: 1.5; }

h1.tieu-de { text-align: center; font-size: 20pt; margin: 8mm 0 2mm; text-transform: uppercase; letter-spacing: 1px; }
.so-ngay { text-align: center; font-size: 11pt; margin-bottom: 6mm; }

table.thong-tin { margin-bottom: 4mm; }
table.thong-tin td { border: 0; padding: 1px 0; vertical-align: top; font-size: 12pt; }
table.thong-tin .muc { font-weight: bold; padding-bottom: 2px; }
table.thong-tin .nhan { width: 24mm; }

.muc-cv { font-weight: bold; margin-bottom: 2mm; }
table.bang-hang { border: 1px solid #000; margin-bottom: 4mm; }
table.bang-hang th, table.bang-hang td { border: 1px solid #000; padding: 4px 5px; font-size: 12pt; }
table.bang-hang th { background: #e8e8e8; text-align: center; font-weight: bold; }
table.bang-hang td.giua { text-align: center; white-space: nowrap; }
tr.nhom td { background: #f4f4f4; font-weight: bold; }
.khoi-nh { margin-bottom: 6mm; font-size: 11.5pt; line-height: 1.6; }

@media print {
    body { background: #fff; padding: 0; font-size: 12pt; }
    .to-in { padding: 0; width: auto; max-width: none; box-shadow: none; }
    .thanh-cong-cu { display: none !important; }
    table.bang-hang thead { display: table-header-group; }
    tr { page-break-inside: avoid; }
}
</style>
</head>
<body>

<div class="thanh-cong-cu">
    <button type="button" onclick="window.print()">In / Lưu thành PDF</button>
    <?php if (!empty($urlExcel)): ?>
    <a class="phu" href="<?php echo e($urlExcel); ?>">Tải file Excel</a>
    <?php endif; ?>
    <a class="phu" href="javascript:window.close()">Đóng</a>
    <span style="margin-left:10px;color:#555">Phiếu giao xưởng — không in giá.</span>
</div>

<div class="to-in">

    <table class="dau-trang">
        <tr>
            <td style="width:62mm">
                <?php if ($logo !== ''): ?><img src="<?php echo e($logo); ?>" alt=""/><?php endif; ?>
            </td>
            <td>
                <div class="ten-cty"><?php echo e($s('site_name', 'Tân Phát')); ?></div>
                <?php
                $__lh = [];
                if ($s('hotline') !== '') $__lh[] = 'Điện thoại: ' . $s('hotline');
                if ($s('email') !== '')   $__lh[] = 'Email: ' . $s('email');
                $__dau = [];
                if ($s('address') !== '')  $__dau[] = 'Địa chỉ: ' . $s('address');
                if (!empty($__lh))         $__dau[] = implode(" \u{00A0}|\u{00A0} ", $__lh);
                if ($s('tax_code') !== '') $__dau[] = 'Mã số thuế: ' . $s('tax_code');
                if ($s('bank_account') !== '') $__dau[] = 'Số TK: ' . $s('bank_account') . ($s('bank_name') !== '' ? ' tại ' . $s('bank_name') : '');
                ?>
                <div class="dong-nho"><?php foreach ($__dau as $__i => $__x): ?><?php if ($__i > 0): ?><br/><?php endif; ?><?php echo e($__x); ?><?php endforeach; ?></div>
            </td>
        </tr>
    </table>

    <h1 class="tieu-de">LỆNH SỬA CHỮA</h1>
    <div class="so-ngay">
        Số báo giá: <b><?php echo e($ct['so']); ?></b>
        &nbsp;—&nbsp; Ngày báo giá: <?php echo e($ngayVn($ct['ngay'])); ?>
    </div>

    <table class="thong-tin">
        <tr>
            <td style="width:50%">
                <div class="muc">1. Thông tin xe</div>
                <table>
                    <tr><td class="nhan">Biển số:</td><td><b><?php echo e(!empty($ct['bienSo']) ? $ct['bienSo'] : ''); ?></b></td></tr>
                    <tr><td class="nhan">Loại xe:</td><td><b><?php echo e(!empty($ct['loaiXe']) ? $ct['loaiXe'] : ''); ?></b></td></tr>
                    <?php if (!empty($ct['soKm'])): ?>
                    <tr><td class="nhan">Số km:</td><td><b><?php echo e(number_format((float) $ct['soKm'], 0, ',', '.')); ?></b></td></tr>
                    <?php endif; ?>
                </table>
            </td>
            <td style="width:50%">
                <div class="muc">2. Khách hàng</div>
                <table>
                    <tr><td class="nhan">Chủ xe:</td><td><b><?php echo e(!empty($khach['name']) ? $khach['name'] : 'Khách lẻ'); ?></b></td></tr>
                    <tr><td class="nhan">SĐT:</td><td><b><?php echo e(!empty($khach['phone']) ? $khach['phone'] : ''); ?></b></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="muc-cv">3. Nội dung công việc:</div>
    <table class="bang-hang">
        <thead>
            <tr>
                <th style="width:10mm">STT</th>
                <th>Tên hàng hoá / Dịch vụ</th>
                <th style="width:16mm">ĐVT</th>
                <th style="width:14mm">SL</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($nhom as $__ten => $__ds): ?>
            <tr class="nhom"><td colspan="4"><?php echo e($__ten); ?></td></tr>
            <?php foreach ($__ds as $d): $stt++; ?>
            <tr>
                <td class="giua"><?php echo (int) $stt; ?></td>
                <td><?php echo e($d['part_name']); ?><?php
                    echo !empty($d['note']) ? '<br/><i style="font-size:10.5pt">' . e($d['note']) . '</i>' : ''; ?></td>
                <td class="giua"><?php echo e(!empty($d['unit_name']) ? $d['unit_name'] : ''); ?></td>
                <td class="giua"><?php echo e($soLuong($d['quantity'])); ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if (empty($dong)): ?>
            <tr><td colspan="4" class="giua" style="padding:10px">(Chưa có dòng hàng nào)</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <?php if (!empty($ct['ghiChu'])): ?>
    <div class="khoi-nh">Ghi chú: <?php echo e($ct['ghiChu']); ?></div>
    <?php endif; ?>

</div>

<?php if (!empty($ct['tuMoHopIn'])): ?>
<script>
window.addEventListener('load', function () { window.print(); });
</script>
<?php endif; ?>

</body>
</html>
