/* ============================================================================
 * CẢNH BÁO GÕ SỐ LƯỢNG VƯỢT TỒN KHO — dùng chung cho mọi màn có dòng hàng.
 *
 * Anh nhắn 16/12/2026: "check logic cho anh phần số lượng sản phẩm ở các chỗ
 * không được điền vượt quá số lượng trong kho".
 *
 * TRƯỚC ĐÓ: mọi kiểm tồn đều nằm ở bước GHI SỔ. Nhân viên gõ 100 trong khi kho
 * còn 5 vẫn lưu được, in được, gửi khách được — tới lúc ghi sổ mới đỏ lên, phải
 * quay lại sửa cả phiếu. Màn điền cũng không hiện tồn nên không ai biết mà tránh.
 *
 * FILE NÀY LO PHẦN NHÌN THẤY NGAY: hiện tồn dưới ô số lượng, gõ quá thì ô đỏ
 * kèm câu "vượt tồn". Máy chủ VẪN kiểm lại khi lưu và khi ghi sổ — JS có thể bị
 * tắt, và tồn có thể tụt vì phiếu của người khác.
 *
 * CẦN GÌ Ở TRANG: window.TON_KHO = { "<kho>_<hàng>": số lượng } do view đổ ra.
 * Không có khoá nghĩa là tồn 0. Không có TON_KHO thì file này nằm im.
 * ========================================================================== */
(function (w, d){
    'use strict';

    function so(v){
        var n = parseFloat(String(v == null ? '' : v).replace(',', '.'));
        return isFinite(n) ? n : 0;
    }

    /* Kho đang chọn trên phiếu. Chuyển kho lấy KHO NGUỒN — kho đến thì không
       có gì để thiếu. Màn nào không có ô kho (đơn bán) trả 0 -> bỏ qua. */
    function khoCua(el){
        var form = el.closest ? el.closest('form') : null;
        if (!form) return 0;
        var o = form.querySelector('select[name="from_warehouse_id"]')
             || form.querySelector('select[name="warehouse_id"]')
             || form.querySelector('input[name="warehouse_id"]');
        return o ? parseInt(o.value, 10) || 0 : 0;
    }

    function oSoLuong(tr){
        return tr.querySelector('input[name="line_qty[]"], input[name="sv_qty[]"]');
    }
    function oChonHang(tr){
        return tr.querySelector('select[name="line_part[]"], select[name="sv_part[]"]');
    }

    function tonCua(kho, pid){
        var m = w.TON_KHO;
        if (!m || !kho || !pid) return null;          // null = không biết, đừng kêu
        var v = m[kho + '_' + pid];
        return v === undefined ? 0 : so(v);
    }

    /* Dòng chữ nhỏ dưới ô số lượng. Tạo một lần rồi dùng lại. */
    function dongBao(tr){
        var b = tr.querySelector('.ton-bao');
        if (!b){
            var o = oSoLuong(tr);
            if (!o || !o.parentNode) return null;
            b = d.createElement('div');
            b.className = 'ton-bao small text-muted mt-1';
            o.parentNode.appendChild(b);
        }
        return b;
    }

    function ravet(n){
        return String(Math.round(n * 1000) / 1000);
    }

    function soat(tr){
        var oQty = oSoLuong(tr), oSel = oChonHang(tr);
        if (!oQty || !oSel) return;

        var pid = parseInt(oSel.value, 10) || 0;
        var ton = tonCua(khoCua(oQty), pid);
        var bao = dongBao(tr);
        if (!bao) return;

        if (ton === null || !pid){                    // chưa chọn hàng / chưa có bản đồ tồn
            bao.textContent = '';
            oQty.classList.remove('is-invalid');
            return;
        }

        var can = so(oQty.value);
        if (can > ton + 1e-9){
            oQty.classList.add('is-invalid');
            bao.className = 'ton-bao small text-danger mt-1';
            bao.textContent = 'Vượt tồn — kho còn ' + ravet(ton);
        } else {
            oQty.classList.remove('is-invalid');
            bao.className = 'ton-bao small text-muted mt-1';
            bao.textContent = 'Tồn kho: ' + ravet(ton);
        }
    }

    function soatHet(goc){
        var tbody = (goc || d).querySelector ? (goc || d).querySelectorAll('tr') : [];
        Array.prototype.forEach.call(tbody, function (tr){
            if (oSoLuong(tr) && oChonHang(tr)) soat(tr);
        });
    }

    d.addEventListener('DOMContentLoaded', function (){
        if (!w.TON_KHO) return;

        /* Bắt trên document: dòng hàng do JS của từng màn dựng sau, không thể
           gắn sự kiện từng ô lúc tải trang. */
        d.addEventListener('input', function (e){
            var t = e.target;
            if (!t.matches || !t.matches('input[name="line_qty[]"], input[name="sv_qty[]"]')) return;
            var tr = t.closest('tr'); if (tr) soat(tr);
        });
        d.addEventListener('change', function (e){
            var t = e.target;
            if (!t.matches) return;
            if (t.matches('select[name="line_part[]"], select[name="sv_part[]"]')){
                var tr = t.closest('tr'); if (tr) soat(tr);
            }
            /* Đổi kho thì mọi dòng phải tính lại — tồn là của kho khác rồi. */
            if (t.matches('select[name="warehouse_id"], select[name="from_warehouse_id"]')) soatHet(d);
        });

        /* Dòng dựng sẵn khi mở phiếu cũ */
        if (w.MutationObserver){
            new MutationObserver(function (ms){
                ms.forEach(function (m){
                    Array.prototype.forEach.call(m.addedNodes, function (n){
                        if (n.nodeType !== 1) return;
                        if (n.tagName === 'TR' && oSoLuong(n) && oChonHang(n)) soat(n);
                        else soatHet(n);
                    });
                });
            }).observe(d.body, { childList: true, subtree: true });
        }
        soatHet(d);
    });
})(window, document);
