<?php
/**
 * DỰNG FILE EXCEL (.xlsx) BẰNG PHP THUẦN — một sheet, đủ cho biểu mẫu in.
 *
 * Vì sao tự viết (15/12/2026): khách đòi báo giá ra file Excel (hãng bảo hiểm
 * nhận Excel). Dự án không có gói composer nào (xem app/views/admin/print/
 * chung-tu.php), PhpSpreadsheet nặng vài chục MB. Còn ZipArchive thì không
 * chắc máy chủ bật ext-zip — nên file zip cũng tự ghép ở đây (deflate bằng
 * gzdeflate nếu có zlib, không thì để nguyên).
 *
 * Làm được: chữ / số / công thức (kèm giá trị tính sẵn, Excel tính lại khi mở),
 * gộp ô, độ rộng cột, chiều cao dòng, kiểu chữ (đậm, nghiêng, cỡ), căn lề,
 * xuống dòng, viền mảnh, nền, định dạng số, một ảnh (logo), khổ in A4 vừa một
 * trang ngang, chân trang số trang.
 *
 *   $x = new Xlsx('Báo giá');
 *   $x->cot(['A' => 6, 'B' => 30]);
 *   $x->o('A1', 'Xin chào', ['dam' => true, 'co' => 14]);
 *   $x->ghiGop('A2:C2', 'Ô gộp có viền', ['vien' => true, 'can' => 'center']);
 *   $x->congThuc('C5', 'A5*B5', 1400000, ['so' => '#,##0']);
 *   $bytes = $x->taoFile();
 *
 * Kiểu ô ($kieu): dam, nghieng, gach (gạch chân), co (cỡ chữ), can (left |
 * center | right), doc (top | center | bottom — mặc định center), xuong (tự
 * xuống dòng), vien (viền mảnh 4 cạnh), nen ('E8E8E8'), so ('#,##0').
 */

namespace App\core;

class Xlsx {

    const PHONG = 'Times New Roman';
    const CO    = 11;

    private $tenSheet;
    private $o     = [];   // [dòng][cột] = ['t' => s|n|f|e, 'v' => .., 'f' => .., 's' => xf]
    private $rong  = [];   // cột => độ rộng
    private $cao   = [];   // dòng => chiều cao (pt)
    private $gop   = [];
    private $anh   = [];
    private $chan  = '';
    private $trang = ['ngang' => false, 'vuaNgang' => true, 'giuaNgang' => true,
                      'le' => [0.3, 0.3, 0.4, 0.4]];

    // Bảng kiểu — chỉ số 0 luôn là mặc định
    private $fonts   = [];
    private $fills   = [];
    private $borders = [];
    private $numFmts = [];
    private $xfs     = [];

    public function __construct($tenSheet = 'Sheet1'){
        $this->tenSheet = self::tenSheetHopLe($tenSheet);
        $this->fonts   = [json_encode([false, false, false, (float) self::CO]) => 0];
        $this->fills   = ['none' => 0, 'gray125' => 1];
        $this->borders = ['' => 0];
        $this->xfs     = [json_encode([0, 0, 0, 0, '', '', false]) => 0];
    }

    /* ------------------------------------------------------------------ */
    /* GHI Ô                                                               */
    /* ------------------------------------------------------------------ */

    /** Độ rộng cột: ['A' => 6, 'B' => 20] (đơn vị ký tự như ô Column Width của Excel) */
    public function cot(array $rong){
        foreach ($rong as $c => $w) $this->rong[is_int($c) ? $c : self::soCot($c)] = (float) $w;
        return $this;
    }

    public function caoDong($dong, $pt){
        $this->cao[(int) $dong] = (float) $pt;
        return $this;
    }

    /**
     * Ghi một ô. Số (int / float) ghi thành số; còn lại ghi thành chữ — chuỗi
     * "700000" vẫn là chữ, nơi gọi phải ép kiểu nếu muốn Excel cộng được.
     * null = ô rỗng (vẫn mang kiểu, vd viền).
     */
    public function o($ref, $giaTri, array $kieu = []){
        [$c, $r] = self::tachO($ref);
        $s = $this->xf($kieu);
        if ($giaTri === null || $giaTri === ''){
            $this->o[$r][$c] = ['t' => 'e', 's' => $s];
        } elseif (is_int($giaTri) || is_float($giaTri)){
            $this->o[$r][$c] = ['t' => 'n', 'v' => $giaTri, 's' => $s];
        } else {
            $this->o[$r][$c] = ['t' => 's', 'v' => (string) $giaTri, 's' => $s];
        }
        return $this;
    }

    /**
     * Công thức (không có dấu = đầu) kèm GIÁ TRỊ TÍNH SẴN — trình xem không tự
     * tính (Zalo, xem trước trên điện thoại) vẫn hiện đúng số; Excel mở ra thì
     * tính lại (fullCalcOnLoad).
     */
    public function congThuc($ref, $congThuc, $giaTri, array $kieu = []){
        [$c, $r] = self::tachO($ref);
        $this->o[$r][$c] = ['t' => 'f', 'f' => ltrim((string) $congThuc, '='), 'v' => $giaTri, 's' => $this->xf($kieu)];
        return $this;
    }

    /**
     * Gộp vùng. Có $kieu thì mọi ô trong vùng mang kiểu đó — viền của ô gộp
     * Excel vẽ theo TỪNG ô, chỉ đặt viền ở ô đầu là chỉ có cạnh trái + trên.
     */
    public function gop($vung, $kieu = null){
        [$c1, $r1, $c2, $r2] = self::tachVung($vung);
        if ($c1 === $c2 && $r1 === $r2) return $this;
        $this->gop[] = self::tenCot($c1) . $r1 . ':' . self::tenCot($c2) . $r2;
        if ($kieu !== null){
            $s = $this->xf($kieu);
            for ($r = $r1; $r <= $r2; $r++){
                for ($c = $c1; $c <= $c2; $c++){
                    if (isset($this->o[$r][$c])) $this->o[$r][$c]['s'] = $s;
                    else                         $this->o[$r][$c] = ['t' => 'e', 's' => $s];
                }
            }
        }
        return $this;
    }

    /** Ghi giá trị vào ô đầu của vùng rồi gộp, cả vùng cùng một kiểu */
    public function ghiGop($vung, $giaTri, array $kieu = []){
        [$c1, $r1] = self::tachVung($vung);
        $this->o(self::tenCot($c1) . $r1, $giaTri, $kieu);
        return $this->gop($vung, $kieu);
    }

    /**
     * Một ảnh (logo) đặt ở góc trên-trái ô $ref, cao $caoPx điểm ảnh, không
     * rộng quá $rongToiDa. Nhận PNG / JPEG / GIF; loại khác (SVG...) bỏ qua.
     *
     * @return bool đã thêm hay không
     */
    public function anh($duongDan, $ref, $caoPx, $rongToiDa = null){
        if (!is_string($duongDan) || $duongDan === '' || !is_file($duongDan)) return false;
        $kt = @getimagesize($duongDan);
        if (empty($kt) || $kt[0] <= 0 || $kt[1] <= 0) return false;
        $duoi = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_GIF => 'gif'];
        if (!isset($duoi[$kt[2]])) return false;

        $h = (float) $caoPx;
        $w = $h * $kt[0] / $kt[1];
        if ($rongToiDa !== null && $w > $rongToiDa){ $w = (float) $rongToiDa; $h = $w * $kt[1] / $kt[0]; }

        [$c, $r] = self::tachO($ref);
        $this->anh[] = ['data' => file_get_contents($duongDan), 'duoi' => $duoi[$kt[2]],
                        'cot' => $c - 1, 'dong' => $r - 1, 'w' => (int) round($w), 'h' => (int) round($h)];
        return true;
    }

    /** Khổ in: ngang (bool), vuaNgang (vừa 1 trang bề ngang), giuaNgang, le [trái, phải, trên, dưới] (inch) */
    public function trang(array $tuy){
        $this->trang = array_merge($this->trang, $tuy);
        return $this;
    }

    /** Chân trang giữa, mã của Excel: '&P/&N' = trang / tổng số trang */
    public function chanTrang($chu){
        $this->chan = (string) $chu;
        return $this;
    }

    /* ------------------------------------------------------------------ */
    /* XUẤT FILE                                                           */
    /* ------------------------------------------------------------------ */

    /** @return string nội dung file .xlsx */
    public function taoFile(){
        $coAnh = !empty($this->anh);
        $tep = [];

        $kieuAnh = '';
        foreach (array_unique(array_column($this->anh, 'duoi')) as $d){
            $kieuAnh .= '<Default Extension="' . $d . '" ContentType="image/' . $d . '"/>';
        }
        $tep['[Content_Types].xml'] = self::DAU
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>' . $kieuAnh
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . ($coAnh ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '')
            . '</Types>';

        $tep['_rels/.rels'] = self::DAU
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $tep['xl/workbook.xml'] = self::DAU
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<bookViews><workbookView/></bookViews>'
            . '<sheets><sheet name="' . self::x($this->tenSheet) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '<calcPr calcId="191029" fullCalcOnLoad="1"/>'
            . '</workbook>';

        $tep['xl/_rels/workbook.xml.rels'] = self::DAU
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $tep['xl/worksheets/sheet1.xml'] = $this->xmlSheet();
        $tep['xl/styles.xml'] = $this->xmlKieu();

        if ($coAnh){
            $tep['xl/worksheets/_rels/sheet1.xml.rels'] = self::DAU
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/drawing" Target="../drawings/drawing1.xml"/>'
                . '</Relationships>';
            $quanHe = '';
            foreach ($this->anh as $i => $a){
                $n = $i + 1;
                $tep['xl/media/image' . $n . '.' . $a['duoi']] = $a['data'];
                $quanHe .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="../media/image' . $n . '.' . $a['duoi'] . '"/>';
            }
            $tep['xl/drawings/_rels/drawing1.xml.rels'] = self::DAU
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $quanHe . '</Relationships>';
            $tep['xl/drawings/drawing1.xml'] = $this->xmlHinh();
        }

        return self::zip($tep);
    }

    const DAU = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";

    private function xmlSheet(){
        $hangMax = 1; $cotMax = 1;
        foreach ($this->o as $r => $hang){
            $hangMax = max($hangMax, $r);
            foreach ($hang as $c => $_) $cotMax = max($cotMax, $c);
        }
        foreach ($this->cao as $r => $_) $hangMax = max($hangMax, $r);

        $x = self::DAU
           . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
           . '<sheetPr><pageSetUpPr fitToPage="' . (!empty($this->trang['vuaNgang']) ? 1 : 0) . '"/></sheetPr>'
           . '<dimension ref="A1:' . self::tenCot($cotMax) . $hangMax . '"/>'
           . '<sheetViews><sheetView workbookViewId="0" showGridLines="0"/></sheetViews>'
           . '<sheetFormatPr defaultRowHeight="15"/>';

        if (!empty($this->rong)){
            ksort($this->rong);
            $x .= '<cols>';
            foreach ($this->rong as $c => $w){
                $x .= '<col min="' . $c . '" max="' . $c . '" width="' . self::so($w) . '" customWidth="1"/>';
            }
            $x .= '</cols>';
        }

        $x .= '<sheetData>';
        $dongs = array_unique(array_merge(array_keys($this->o), array_keys($this->cao)));
        sort($dongs);
        foreach ($dongs as $r){
            $x .= '<row r="' . $r . '"' . (isset($this->cao[$r]) ? ' ht="' . self::so($this->cao[$r]) . '" customHeight="1"' : '') . '>';
            if (!empty($this->o[$r])){
                ksort($this->o[$r]);
                foreach ($this->o[$r] as $c => $o){
                    $ref = self::tenCot($c) . $r;
                    $s   = $o['s'] ? ' s="' . $o['s'] . '"' : '';
                    if ($o['t'] === 'e'){
                        $x .= '<c r="' . $ref . '"' . $s . '/>';
                    } elseif ($o['t'] === 'n'){
                        $x .= '<c r="' . $ref . '"' . $s . '><v>' . self::so($o['v']) . '</v></c>';
                    } elseif ($o['t'] === 'f'){
                        $v = $o['v'];
                        $x .= (is_int($v) || is_float($v))
                            ? '<c r="' . $ref . '"' . $s . '><f>' . self::x($o['f']) . '</f><v>' . self::so($v) . '</v></c>'
                            : '<c r="' . $ref . '"' . $s . ' t="str"><f>' . self::x($o['f']) . '</f><v>' . self::x((string) $v) . '</v></c>';
                    } else {
                        $x .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">'
                            . self::x(mb_substr($o['v'], 0, 32767)) . '</t></is></c>';
                    }
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData>';

        if (!empty($this->gop)){
            $x .= '<mergeCells count="' . count($this->gop) . '">';
            foreach ($this->gop as $g) $x .= '<mergeCell ref="' . $g . '"/>';
            $x .= '</mergeCells>';
        }

        $le = $this->trang['le'];
        $x .= '<printOptions' . (!empty($this->trang['giuaNgang']) ? ' horizontalCentered="1"' : '') . '/>'
            . '<pageMargins left="' . self::so($le[0]) . '" right="' . self::so($le[1]) . '" top="' . self::so($le[2])
            . '" bottom="' . self::so($le[3]) . '" header="0.2" footer="0.2"/>'
            . '<pageSetup paperSize="9" orientation="' . (!empty($this->trang['ngang']) ? 'landscape' : 'portrait') . '"'
            . (!empty($this->trang['vuaNgang']) ? ' fitToWidth="1" fitToHeight="0"' : '') . '/>';
        if ($this->chan !== '') $x .= '<headerFooter><oddFooter>' . self::x('&C' . $this->chan) . '</oddFooter></headerFooter>';
        if (!empty($this->anh)) $x .= '<drawing r:id="rId1"/>';

        return $x . '</worksheet>';
    }

    private function xmlHinh(){
        $emu = 9525; // 1 điểm ảnh = 9525 EMU
        $x = self::DAU . '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"'
           . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
           . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        foreach ($this->anh as $i => $a){
            $cx = $a['w'] * $emu; $cy = $a['h'] * $emu;
            $x .= '<xdr:oneCellAnchor>'
                . '<xdr:from><xdr:col>' . $a['cot'] . '</xdr:col><xdr:colOff>' . (4 * $emu) . '</xdr:colOff>'
                . '<xdr:row>' . $a['dong'] . '</xdr:row><xdr:rowOff>' . (4 * $emu) . '</xdr:rowOff></xdr:from>'
                . '<xdr:ext cx="' . $cx . '" cy="' . $cy . '"/>'
                . '<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="' . ($i + 2) . '" name="Logo ' . ($i + 1) . '"/>'
                . '<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
                . '<xdr:blipFill><a:blip r:embed="rId' . ($i + 1) . '"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
                . '<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm>'
                . '<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic>'
                . '<xdr:clientData/></xdr:oneCellAnchor>';
        }
        return $x . '</xdr:wsDr>';
    }

    /* ------------------------------------------------------------------ */
    /* KIỂU Ô                                                              */
    /* ------------------------------------------------------------------ */

    private function xf(array $k){
        $font = json_encode([!empty($k['dam']), !empty($k['nghieng']), !empty($k['gach']),
                             isset($k['co']) ? (float) $k['co'] : (float) self::CO]);
        if (!isset($this->fonts[$font])) $this->fonts[$font] = count($this->fonts);

        $nen = !empty($k['nen']) ? strtoupper(preg_replace('/[^0-9a-fA-F]/', '', (string) $k['nen'])) : 'none';
        if (!isset($this->fills[$nen])) $this->fills[$nen] = count($this->fills);

        $vien = !empty($k['vien']) ? 'thin' : '';
        if (!isset($this->borders[$vien])) $this->borders[$vien] = count($this->borders);

        $fmt = 0;
        if (!empty($k['so'])){
            $coSan = ['0' => 1, '0.00' => 2, '#,##0' => 3, '#,##0.00' => 4, '@' => 49];
            if (isset($coSan[$k['so']])) $fmt = $coSan[$k['so']];
            else {
                if (!isset($this->numFmts[$k['so']])) $this->numFmts[$k['so']] = 164 + count($this->numFmts);
                $fmt = $this->numFmts[$k['so']];
            }
        }

        $can = isset($k['can']) && in_array($k['can'], ['left', 'center', 'right'], true) ? $k['can'] : '';
        $doc = isset($k['doc']) && in_array($k['doc'], ['top', 'center', 'bottom'], true) ? $k['doc'] : 'center';
        $khoa = json_encode([$this->fonts[$font], $this->fills[$nen], $this->borders[$vien], $fmt, $can, $doc, !empty($k['xuong'])]);
        if (!isset($this->xfs[$khoa])) $this->xfs[$khoa] = count($this->xfs);
        return $this->xfs[$khoa];
    }

    private function xmlKieu(){
        $x = self::DAU . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">';

        if (!empty($this->numFmts)){
            $x .= '<numFmts count="' . count($this->numFmts) . '">';
            foreach ($this->numFmts as $ma => $id) $x .= '<numFmt numFmtId="' . $id . '" formatCode="' . self::x($ma) . '"/>';
            $x .= '</numFmts>';
        }

        $x .= '<fonts count="' . count($this->fonts) . '">';
        foreach ($this->fonts as $khoa => $_){
            [$dam, $nghieng, $gach, $co] = json_decode($khoa, true);
            $x .= '<font>' . ($dam ? '<b/>' : '') . ($nghieng ? '<i/>' : '') . ($gach ? '<u/>' : '')
                . '<sz val="' . self::so($co) . '"/><name val="' . self::PHONG . '"/><family val="1"/></font>';
        }
        $x .= '</fonts>';

        $x .= '<fills count="' . count($this->fills) . '">';
        foreach ($this->fills as $nen => $_){
            $x .= ($nen === 'none' || $nen === 'gray125')
                ? '<fill><patternFill patternType="' . $nen . '"/></fill>'
                : '<fill><patternFill patternType="solid"><fgColor rgb="FF' . $nen . '"/><bgColor indexed="64"/></patternFill></fill>';
        }
        $x .= '</fills>';

        $x .= '<borders count="' . count($this->borders) . '">';
        foreach ($this->borders as $vien => $_){
            if ($vien === ''){ $x .= '<border><left/><right/><top/><bottom/><diagonal/></border>'; continue; }
            $canh = '';
            foreach (['left', 'right', 'top', 'bottom'] as $c) $canh .= '<' . $c . ' style="' . $vien . '"><color auto="1"/></' . $c . '>';
            $x .= '<border>' . $canh . '<diagonal/></border>';
        }
        $x .= '</borders>';

        $x .= '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>';
        $x .= '<cellXfs count="' . count($this->xfs) . '">';
        foreach ($this->xfs as $khoa => $_){
            [$font, $fill, $border, $fmt, $can, $doc, $xuong] = json_decode($khoa, true);
            $canLe = ($can !== '' ? ' horizontal="' . $can . '"' : '') . ($doc !== '' ? ' vertical="' . $doc . '"' : '')
                   . ($xuong ? ' wrapText="1"' : '');
            $x .= '<xf numFmtId="' . $fmt . '" fontId="' . $font . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0"'
                . ($fmt ? ' applyNumberFormat="1"' : '') . ($font ? ' applyFont="1"' : '')
                . ($fill ? ' applyFill="1"' : '') . ($border ? ' applyBorder="1"' : '')
                . ($canLe !== '' ? ' applyAlignment="1"><alignment' . $canLe . '/></xf>' : '/>');
        }
        $x .= '</cellXfs>';
        $x .= '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>';

        return $x . '</styleSheet>';
    }

    /* ------------------------------------------------------------------ */
    /* TIỆN ÍCH                                                            */
    /* ------------------------------------------------------------------ */

    /** "AB12" -> [28, 12] */
    public static function tachO($ref){
        if (!preg_match('/^([A-Z]{1,3})(\d+)$/', strtoupper(trim((string) $ref)), $m)){
            throw new \InvalidArgumentException('Ô không hợp lệ: ' . $ref);
        }
        return [self::soCot($m[1]), (int) $m[2]];
    }

    /** "A1:C3" -> [1, 1, 3, 3]; "A1" -> [1, 1, 1, 1] */
    public static function tachVung($vung){
        $p = explode(':', (string) $vung);
        [$c1, $r1] = self::tachO($p[0]);
        [$c2, $r2] = isset($p[1]) ? self::tachO($p[1]) : [$c1, $r1];
        return [min($c1, $c2), min($r1, $r2), max($c1, $c2), max($r1, $r2)];
    }

    public static function soCot($chu){
        $n = 0;
        foreach (str_split(strtoupper($chu)) as $k) $n = $n * 26 + (ord($k) - 64);
        return $n;
    }

    public static function tenCot($n){
        $s = '';
        for ($n = (int) $n; $n > 0; $n = intdiv($n - 1, 26)) $s = chr(65 + ($n - 1) % 26) . $s;
        return $s;
    }

    /**
     * Tên sheet Excel chấp nhận: bỏ [ ] : * ? / \, tối đa 31 ký tự, không rỗng.
     * Sai luật này là Excel báo "tìm thấy nội dung không đọc được" khi mở.
     */
    public static function tenSheetHopLe($ten){
        $ten = trim(preg_replace('/\s+/u', ' ', str_replace(['[', ']', ':', '*', '?', '/', '\\'], '', (string) $ten)));
        $ten = trim(mb_substr($ten, 0, 31), " '");
        return $ten !== '' ? $ten : 'Sheet1';
    }

    /** Escape XML + bỏ ký tự điều khiển XML không cho phép (dán từ Word hay dính) */
    private static function x($s){
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $s);
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /** Số ra chuỗi kiểu máy: dấu chấm thập phân, không dấu ngăn nghìn, không 1.0E+15 */
    private static function so($v){
        if (is_int($v)) return (string) $v;
        $v = (float) $v;
        if (!is_finite($v)) return '0';
        if ($v == floor($v) && abs($v) < 1e15) return number_format($v, 0, '.', '');
        return rtrim(rtrim(number_format($v, 10, '.', ''), '0'), '.');
    }

    /**
     * Ghép file zip (định dạng PKZIP 2.0) — không cần ext-zip. Mỗi tệp nén
     * deflate nếu có zlib (gần như luôn có), không thì để nguyên (method 0).
     */
    private static function zip(array $tep){
        $gio = getdate();
        $tg  = ($gio['hours'] << 11) | ($gio['minutes'] << 5) | intdiv($gio['seconds'], 2);
        $ng  = (max(0, $gio['year'] - 1980) << 9) | ($gio['mon'] << 5) | $gio['mday'];

        $than = ''; $muc = ''; $dem = 0;
        foreach ($tep as $ten => $noiDung){
            $crc = crc32($noiDung);
            $nen = function_exists('gzdeflate') ? gzdeflate($noiDung, 6) : false;
            $cach = ($nen !== false && strlen($nen) < strlen($noiDung)) ? 8 : 0;
            $data = $cach === 8 ? $nen : $noiDung;
            $viTri = strlen($than);

            $than .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0, $cach, $tg, $ng, $crc, strlen($data), strlen($noiDung), strlen($ten), 0)
                   . $ten . $data;
            $muc  .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, $cach, $tg, $ng, $crc, strlen($data), strlen($noiDung),
                          strlen($ten), 0, 0, 0, 0, 0, $viTri) . $ten;
            $dem++;
        }
        return $than . $muc . pack('VvvvvVVv', 0x06054b50, 0, 0, $dem, $dem, strlen($muc), strlen($than), 0);
    }
}
