<?php
/**
 * FILE EXCEL cho ĐƠN BÁN có sửa xe: BÁO GIÁ SỬA CHỮA và LỆNH SỬA CHỮA.
 *
 * Bố cục theo mẫu khách (Ô tô Hồng Đức) gửi 15/12/2026 — "Mẫu bg.xlsx" và
 * "Mẫu lệch.xlsx" (lệnh). Hãng bảo hiểm nhận báo giá bằng Excel để duyệt và
 * sửa số, nên:
 *   - Thành tiền, tổng cộng, thuế, tổng thanh toán là CÔNG THỨC (bảo hiểm sửa
 *     đơn giá là tổng tự tính lại), kèm giá trị tính sẵn cho trình xem không
 *     tự tính (xem App\core\Xlsx::congThuc).
 *   - Dòng "Bằng chữ" là chữ cố định — sửa số trong Excel thì dòng này không
 *     tự đổi theo.
 * Lệnh sửa chữa là phiếu giao xưởng: cùng số, cùng việc nhưng KHÔNG có giá.
 *
 * Dữ liệu vào giống in_chung_tu() (xem Quotations::inAn), thêm $ct['loaiXe'].
 */

namespace App\core;

class ExcelSuaChua {

    /* Cột: A STT | B-C Tên (B rộng cho logo đè lên đầu trang) | D ĐVT | E SL |
       F Đơn giá | G Tiền CK | H Thành tiền. Tổng ~106 ký tự, vừa A4 dọc. */
    const COT = ['A' => 6, 'B' => 20, 'C' => 26, 'D' => 8, 'E' => 7, 'F' => 13, 'G' => 11, 'H' => 15];

    const VIEN     = ['vien' => true];
    const SO_TIEN  = '#,##0';

    /** @return string nội dung file .xlsx */
    public static function baoGia(array $ct, $khach, array $dong, array $settings){
        $x = new Xlsx('Báo giá');
        $x->cot(self::COT)->chanTrang('&P/&N');
        $r = self::dauTrang($x, $settings, false);

        $coXe = !empty($ct['bienSo']) || !empty($ct['loaiXe']);
        $r = self::tieuDe($x, $r, $coXe ? 'BÁO GIÁ SỬA CHỮA' : 'BÁO GIÁ');
        $r = self::soNgay($x, $r, $ct);

        $tenKhach = !empty($khach['name']) ? $khach['name'] : 'Khách lẻ';
        $kinhGui  = !empty($ct['baoHiemTen']) ? $ct['baoHiemTen'] : $tenKhach;
        $x->ghiGop("A$r:B$r", 'Kính gửi:', ['dam' => true]);
        $x->ghiGop("C$r:H$r", $kinhGui, ['dam' => true]);
        $x->caoDong($r++, 18);

        $r = self::xeVaKhach($x, $r, $ct, $khach, ['Biển số:', 'Loại xe:'], ['Khách hàng:', 'Số điện thoại:']);
        $x->caoDong($r++, 6);

        $x->ghiGop("A$r:H$r", 'Nội dung công việc:', ['dam' => true]);
        $x->caoDong($r++, 18);

        /* Tiêu đề bảng */
        $tieu = ['dam' => true, 'can' => 'center', 'xuong' => true, 'vien' => true, 'nen' => 'E8E8E8'];
        $x->o("A$r", 'STT', $tieu);
        $x->ghiGop("B$r:C$r", 'Tên hàng hóa / Dịch vụ', $tieu);
        foreach (['D' => 'ĐVT', 'E' => 'SL', 'F' => 'Đơn giá', 'G' => 'Tiền CK', 'H' => 'Thành tiền'] as $c => $chu){
            $x->o("$c$r", $chu, $tieu);
        }
        $x->caoDong($r++, 22);

        /* Dòng hàng theo nhóm */
        $dau = $r; $stt = 0;
        foreach (self::nhom($dong) as $tenNhom => $ds){
            $x->ghiGop("A$r:H$r", $tenNhom, ['dam' => true, 'vien' => true]);
            $x->caoDong($r++, 20);
            foreach ($ds as $d){
                $sl   = self::soLuong($d['quantity']);
                $gia  = (float) $d['unit_price'];
                $tien = (float) $d['amount'];
                /* Tiền CK = phần chênh giữa SL x đơn giá và thành tiền ĐÃ LƯU —
                   công thức Thành tiền tính lại đúng con số trong hệ thống. */
                $ck = round($sl * $gia - $tien, 2);

                $x->o("A$r", ++$stt, ['can' => 'center', 'vien' => true]);
                $ten = self::tenDong($d);
                $x->ghiGop("B$r:C$r", $ten, ['xuong' => true, 'vien' => true]);
                $x->o("D$r", (string) ($d['unit_name'] ?? ''), ['can' => 'center', 'vien' => true]);
                $x->o("E$r", $sl, ['can' => 'center', 'vien' => true]);
                $x->o("F$r", $gia, ['so' => self::SO_TIEN, 'can' => 'right', 'vien' => true]);
                $x->o("G$r", $ck, ['so' => self::SO_TIEN, 'can' => 'right', 'vien' => true]);
                $x->congThuc("H$r", "E$r*F$r-G$r", $tien, ['so' => self::SO_TIEN, 'can' => 'right', 'vien' => true]);
                $x->caoDong($r++, self::caoTheoChu($ten, self::COT['B'] + self::COT['C']));
            }
        }
        if ($stt === 0){
            $x->ghiGop("A$r:H$r", '(Chưa có dòng hàng nào)', ['can' => 'center', 'nghieng' => true, 'vien' => true]);
            $x->caoDong($r++, 20);
        }
        $cuoi = $r - 1;

        /* Tổng — công thức, giá trị tính sẵn là số ĐÃ LƯU ở đầu phiếu (như bản in) */
        $nhan = ['dam' => true, 'can' => 'right', 'vien' => true];
        $so   = ['dam' => true, 'can' => 'right', 'vien' => true, 'so' => self::SO_TIEN];

        $rTong = $r;
        $x->ghiGop("A$r:G$r", 'Tổng cộng:', $nhan);
        if ($stt > 0) $x->congThuc("H$r", "SUM(H$dau:H$cuoi)", (float) $ct['subtotal'], $so);
        else          $x->o("H$r", 0, $so);
        $x->caoDong($r++, 20);

        $mucThue = muc_thue_theo_dong($dong, isset($ct['vatRate']) ? $ct['vatRate'] : 0);
        $oThue = [];
        if (count($mucThue) > 1){
            foreach ($mucThue as $m){
                $x->ghiGop("A$r:G$r", 'Thuế GTGT ' . vat_chu($m['rate']) . '%:', $nhan);
                $x->o("H$r", (float) round($m['thue']), $so);
                $oThue[] = "H$r";
                $x->caoDong($r++, 20);
            }
        } else {
            $m = reset($mucThue);
            $rate = $m !== false ? (float) $m['rate'] : (float) ($ct['vatRate'] ?? 0);
            $x->ghiGop("A$r:G$r", 'Thuế GTGT (' . vat_chu($rate) . '%):', $nhan);
            $x->congThuc("H$r", "ROUND(H$rTong*" . self::soCongThuc($rate) . "/100,0)", (float) $ct['tax'], $so);
            $oThue[] = "H$r";
            $x->caoDong($r++, 20);
        }

        $rTt = $r;
        $x->ghiGop("A$r:G$r", 'Tổng thanh toán:', $nhan + ['co' => 12]);
        $x->congThuc("H$r", "H$rTong+" . implode('+', $oThue), (float) $ct['total'], $so + ['co' => 12]);
        $x->caoDong($r++, 22);

        /* Bảo hiểm trả một phần: thêm hai dòng, đọc chữ số KHÁCH trả (như bản in) */
        $total   = (float) $ct['total'];
        $baoHiem = min(isset($ct['baoHiem']) ? (float) $ct['baoHiem'] : 0.0, $total);
        $docSo   = $total;
        if ($baoHiem > 0){
            $x->ghiGop("A$r:G$r", 'Bảo hiểm trả' . (!empty($ct['baoHiemTen']) ? ' (' . $ct['baoHiemTen'] . ')' : '') . ':', $nhan);
            $x->o("H$r", $baoHiem, $so);
            $rBh = $r;
            $x->caoDong($r++, 20);
            $x->ghiGop("A$r:G$r", 'Khách hàng phải trả:', $nhan + ['co' => 12]);
            $x->congThuc("H$r", "H$rTt-H$rBh", $total - $baoHiem, $so + ['co' => 12]);
            $x->caoDong($r++, 22);
            $docSo = $total - $baoHiem;
        }

        $x->ghiGop("A$r:H$r", 'Bằng chữ: ' . doc_so_tien($docSo) . '.', ['nghieng' => true, 'xuong' => true]);
        $x->caoDong($r++, 20);

        /* Ghi chú */
        $ghi = [];
        if (!empty($ct['ghiChu']))  $ghi[] = '- ' . $ct['ghiChu'];
        if (!empty($ct['hieuLuc'])) $ghi[] = '- Báo giá trên có hiệu lực đến hết ngày ' . self::ngay($ct['hieuLuc']) . '.';
        if ($coXe) $ghi[] = '- Trong quá trình sửa chữa nếu phát sinh ngoài báo giá, công ty chúng tôi sẽ thông báo lại.';
        if (!empty($ghi)){
            $x->ghiGop("A$r:H$r", 'Ghi chú:', ['dam' => true, 'co' => 10]);
            $x->caoDong($r++, 16);
            $chu = implode("\n", $ghi);
            $x->ghiGop("A$r:H$r", $chu, ['nghieng' => true, 'co' => 10, 'xuong' => true, 'doc' => 'top']);
            $x->caoDong($r++, self::caoTheoChu($chu, array_sum(self::COT), 13));
        }

        $x->caoDong($r++, 8);
        $x->ghiGop("E$r:H$r", 'Trân trọng!', ['dam' => true, 'can' => 'center']);
        $x->caoDong($r++, 18);
        $x->ghiGop("A$r:C$r", 'ĐẠI DIỆN KHÁCH HÀNG', ['dam' => true, 'can' => 'center']);
        $x->ghiGop("E$r:H$r", 'ĐẠI DIỆN CÔNG TY', ['dam' => true, 'can' => 'center']);
        $x->caoDong($r++, 18);
        $x->ghiGop("A$r:C$r", '(Ký, họ tên)', ['nghieng' => true, 'can' => 'center', 'co' => 9]);
        $x->ghiGop("E$r:H$r", '(Ký, họ tên)', ['nghieng' => true, 'can' => 'center', 'co' => 9]);
        $x->caoDong($r++, 16);

        return $x->taoFile();
    }

    /**
     * LỆNH SỬA CHỮA — phiếu giao xưởng, không có giá.
     * @return string nội dung file .xlsx
     */
    public static function lenh(array $ct, $khach, array $dong, array $settings){
        $x = new Xlsx('Lệnh sửa chữa');
        $x->cot(self::COT)->chanTrang('&P/&N');
        $r = self::dauTrang($x, $settings, true);
        $r = self::tieuDe($x, $r, 'LỆNH SỬA CHỮA');
        $r = self::soNgay($x, $r, $ct);

        $x->ghiGop("A$r:C$r", '1. Thông tin xe', ['dam' => true]);
        $x->ghiGop("D$r:H$r", '2. Khách hàng', ['dam' => true]);
        $x->caoDong($r++, 18);
        $r = self::xeVaKhach($x, $r, $ct, $khach, ['Biển số:', 'Loại xe:'], ['Chủ xe:', 'SĐT:']);
        if (!empty($ct['soKm'])){
            $x->ghiGop("A$r:B$r", 'Số km:', []);
            $x->o("C$r", number_format((float) $ct['soKm'], 0, ',', '.'), ['dam' => true, 'can' => 'left']);
            $x->caoDong($r++, 18);
        }
        $x->caoDong($r++, 6);

        $x->ghiGop("A$r:H$r", '3. Nội dung công việc:', ['dam' => true]);
        $x->caoDong($r++, 18);

        $tieu = ['dam' => true, 'can' => 'center', 'xuong' => true, 'vien' => true, 'nen' => 'E8E8E8'];
        $x->o("A$r", 'STT', $tieu);
        $x->ghiGop("B$r:F$r", 'Tên hàng hóa / Dịch vụ', $tieu);
        $x->o("G$r", 'ĐVT', $tieu);
        $x->o("H$r", 'SL', $tieu);
        $x->caoDong($r++, 22);

        $rongTen = self::COT['B'] + self::COT['C'] + self::COT['D'] + self::COT['E'] + self::COT['F'];
        $stt = 0;
        foreach (self::nhom($dong) as $tenNhom => $ds){
            $x->ghiGop("A$r:H$r", $tenNhom, ['dam' => true, 'vien' => true]);
            $x->caoDong($r++, 20);
            foreach ($ds as $d){
                $ten = self::tenDong($d);
                $x->o("A$r", ++$stt, ['can' => 'center', 'vien' => true]);
                $x->ghiGop("B$r:F$r", $ten, ['xuong' => true, 'vien' => true]);
                $x->o("G$r", (string) ($d['unit_name'] ?? ''), ['can' => 'center', 'vien' => true]);
                $x->o("H$r", self::soLuong($d['quantity']), ['can' => 'center', 'vien' => true]);
                $x->caoDong($r++, self::caoTheoChu($ten, $rongTen));
            }
        }
        if ($stt === 0){
            $x->ghiGop("A$r:H$r", '(Chưa có dòng hàng nào)', ['can' => 'center', 'nghieng' => true, 'vien' => true]);
            $x->caoDong($r++, 20);
        }

        if (!empty($ct['ghiChu'])){
            $x->caoDong($r++, 6);
            $chu = 'Ghi chú: ' . $ct['ghiChu'];
            $x->ghiGop("A$r:H$r", $chu, ['nghieng' => true, 'xuong' => true, 'doc' => 'top']);
            $x->caoDong($r++, self::caoTheoChu($chu, array_sum(self::COT)));
        }

        return $x->taoFile();
    }

    /* ------------------------------------------------------------------ */

    /**
     * Đầu trang: logo bên trái, tên + địa chỉ + điện thoại + MST công ty bên
     * phải; $coSoTk = thêm dòng số tài khoản (mẫu lệnh có, mẫu báo giá không —
     * báo giá chưa phải chứng từ đòi tiền, cùng lý do với bản in).
     * @return int dòng kế tiếp
     */
    private static function dauTrang(Xlsx $x, array $settings, $coSoTk){
        $s = function($k) use ($settings){ return isset($settings[$k]) ? trim((string) $settings[$k]) : ''; };

        $dongs = [[$s('site_name') !== '' ? $s('site_name') : 'Tân Phát', ['dam' => true, 'co' => 12, 'xuong' => true], 20]];
        if ($s('address') !== '') $dongs[] = ['Địa chỉ: ' . $s('address'), ['co' => 10, 'xuong' => true], 16];
        $lh = [];
        if ($s('hotline') !== '') $lh[] = 'Điện thoại: ' . $s('hotline');
        if ($s('email') !== '')   $lh[] = 'Email: ' . $s('email');
        if (!empty($lh)) $dongs[] = [implode('   |   ', $lh), ['co' => 10, 'xuong' => true], 16];
        if ($s('tax_code') !== '') $dongs[] = ['Mã số thuế: ' . $s('tax_code'), ['co' => 10], 16];
        if ($coSoTk && $s('bank_account') !== ''){
            $dongs[] = ['Số TK: ' . $s('bank_account') . ($s('bank_name') !== '' ? ' tại ' . $s('bank_name') : ''), ['co' => 10, 'xuong' => true], 16];
        }

        $r = 1; $caoPt = 0; $caoCuoi = 0;
        foreach ($dongs as [$chu, $kieu, $cao]){
            $x->ghiGop("C$r:H$r", $chu, $kieu);
            $x->caoDong($r++, $cao);
            $caoPt += $cao; $caoCuoi = $cao;
        }
        /* Logo cao bằng khối chữ (pt -> px: x4/3), tối đa ~ bề ngang cột A+B */
        $coLogo = $x->anh(duong_dan_logo_in_an($settings), 'A1', max(40, min(80, $caoPt * 4 / 3 - 8)), 175);
        /* Công ty khai ít thông tin (1-2 dòng) mà có logo: kéo dòng cuối của khối
           chữ ra cho logo (cao tối thiểu 40px = 30pt) khỏi đè xuống tiêu đề */
        if ($coLogo && $caoPt < 36) $x->caoDong($r - 1, $caoCuoi + (36 - $caoPt));
        return $r;
    }

    private static function tieuDe(Xlsx $x, $r, $chu){
        $x->caoDong($r++, 8);
        $x->ghiGop("A$r:H$r", $chu, ['dam' => true, 'co' => 17, 'can' => 'center']);
        $x->caoDong($r++, 30);
        return $r;
    }

    private static function soNgay(Xlsx $x, $r, array $ct){
        $x->ghiGop("A$r:B$r", 'Số báo giá:', ['dam' => true]);
        $x->o("C$r", (string) $ct['so'], ['dam' => true, 'nghieng' => true, 'can' => 'left']);
        $x->ghiGop("D$r:F$r", 'Ngày báo giá:', ['dam' => true, 'can' => 'right']);
        $x->ghiGop("G$r:H$r", self::ngay($ct['ngay']), ['dam' => true, 'nghieng' => true, 'can' => 'left']);
        $x->caoDong($r++, 20);
        return $r;
    }

    /** Hai dòng: [nhãn xe 1, 2] bên trái, [nhãn khách 1, 2] bên phải */
    private static function xeVaKhach(Xlsx $x, $r, array $ct, $khach, array $nhanXe, array $nhanKhach){
        $giaTri = [
            [!empty($ct['bienSo']) ? $ct['bienSo'] : '', !empty($khach['name']) ? $khach['name'] : 'Khách lẻ'],
            [!empty($ct['loaiXe']) ? $ct['loaiXe'] : '', !empty($khach['phone']) ? $khach['phone'] : ''],
        ];
        foreach ([0, 1] as $i){
            $x->ghiGop("A$r:B$r", $nhanXe[$i], []);
            $x->o("C$r", (string) $giaTri[$i][0], ['dam' => true, 'can' => 'left']);
            $x->ghiGop("D$r:E$r", $nhanKhach[$i], []);
            $x->ghiGop("F$r:H$r", (string) $giaTri[$i][1], ['dam' => true, 'can' => 'left']);
            $x->caoDong($r++, 18);
        }
        return $r;
    }

    /** ['PHẦN PHỤ TÙNG' => [...], 'PHẦN DỊCH VỤ' => [...]] — nhóm rỗng bỏ hẳn */
    private static function nhom(array $dong){
        $ra = ['PHẦN PHỤ TÙNG' => [], 'PHẦN DỊCH VỤ' => []];
        foreach ($dong as $d){
            $laDv = isset($d['item_type']) && $d['item_type'] === 'service';
            $ra[$laDv ? 'PHẦN DỊCH VỤ' : 'PHẦN PHỤ TÙNG'][] = $d;
        }
        return array_filter($ra);
    }

    private static function tenDong(array $d){
        $ten = (string) ($d['part_name'] ?? '');
        if (!empty($d['note'])) $ten .= "\n" . $d['note'];
        return $ten;
    }

    /** Số lượng: nguyên thì ghi số nguyên (Excel hiện "1" chứ không "1.000") */
    private static function soLuong($v){
        $f = (float) $v;
        return $f == floor($f) ? (int) $f : $f;
    }

    /** Thuế suất trong công thức: 8 / 8.5 — dấu chấm, không số 0 thừa */
    private static function soCongThuc($v){
        $f = (float) $v;
        return $f == floor($f) ? (string) (int) $f : rtrim(rtrim(number_format($f, 4, '.', ''), '0'), '.');
    }

    private static function ngay($d){
        if (empty($d)) return '';
        $t = date_create((string) $d);
        return $t ? $t->format('d/m/Y') : (string) $d;
    }

    /**
     * Chiều cao dòng (pt) cho chữ tự xuống dòng trong ô gộp — Excel KHÔNG tự
     * giãn dòng có ô gộp, chữ dài sẽ bị cắt. Ước ~1,15 ký tự / đơn vị rộng.
     */
    private static function caoTheoChu($chu, $rong, $ptMoiDong = 15){
        $moiDong = max(10, (int) floor($rong * 1.15));
        $soDong = 0;
        foreach (explode("\n", (string) $chu) as $doan){
            $soDong += max(1, (int) ceil(mb_strlen($doan) / $moiDong));
        }
        return max(20, $soDong * $ptMoiDong + 5);
    }
}
