/* NÚT + THÊM KHÁCH NHANH cạnh ô chọn khách — anh nhắn 11/12/2026: "cho anh
 * thêm nhanh phần khách hàng ở mục tạo đơn".
 *
 * Khách mới tới quầy thì trước đây phải bỏ dở đơn, sang CSKH › Khách hàng thêm,
 * rồi quay lại lập từ đầu. Nút này mở một hộp nhỏ (họ tên + SĐT, email tuỳ
 * chọn), thêm xong là ô khách chọn luôn người vừa thêm — các phần đi theo khách
 * (giá theo nhóm khách, danh sách xe của khách) chạy như khi chọn bằng tay.
 *
 * Gõ tìm khách không thấy rồi mới bấm +: chữ vừa gõ được điền sẵn — toàn số thì
 * vào ô SĐT, có chữ thì vào ô họ tên.
 *
 * TRÙNG SĐT: máy chủ không tạo mà trả khách cũ về. Hộp hỏi lại: "Chọn khách
 * này" (thường gặp: khách quen quay lại) hay "Vẫn tạo khách mới" (vợ chồng
 * dùng chung số).
 *
 * Trong view, dùng helper PHP nut_them_khach('customer_id') — xem functions.php.
 */
(function () {

    var hop = null, nutDang = null, goDo = '';

    function dungHop() {
        if (hop) return hop;

        hop = document.createElement('div');
        hop.style.cssText = 'position:fixed;top:0;left:0;right:0;bottom:0;z-index:2000;display:none;'
                          + 'background:rgba(0,0,0,.45);align-items:center;justify-content:center;padding:16px';
        /* KHÔNG dùng <form>: hộp gắn vào <body> nhưng vẫn tránh mọi nguy cơ ô ở
           đây bị gửi kèm khi lưu chứng từ. */
        hop.innerHTML =
            '<div style="background:#fff;border-radius:6px;max-width:440px;width:100%;box-shadow:0 8px 32px rgba(0,0,0,.3)">'
          + '<div style="padding:12px 16px;border-bottom:1px solid #dee2e6;font-weight:600">'
          + '<i class="fas fa-user-plus mr-1"></i> Thêm khách mới</div>'
          + '<div style="padding:16px">'
          + '<div class="form-group mb-2"><label class="mb-1" style="font-size:.875rem">Họ tên <span class="text-danger">*</span></label>'
          + '<input type="text" class="form-control" data-vt="ten" placeholder="VD: Nguyễn Văn Nam" autocomplete="off"/></div>'
          + '<div class="form-group mb-2"><label class="mb-1" style="font-size:.875rem">Số điện thoại</label>'
          + '<input type="tel" inputmode="tel" class="form-control" data-vt="sdt" placeholder="VD: 0912 345 678" autocomplete="off"/></div>'
          + '<div class="form-group mb-1"><label class="mb-1" style="font-size:.875rem">Email <span class="text-muted">(không bắt buộc)</span></label>'
          + '<input type="email" class="form-control" data-vt="email" autocomplete="off"/></div>'
          + '<div class="text-muted small">Cần số điện thoại hoặc email. Mã khách tự cấp (KH-xxxx); địa chỉ, nhóm khách bổ sung sau ở CSKH › Khách hàng.</div>'
          + '<div class="text-danger small mt-2" data-vt="loi" style="display:none"></div>'
          + '<div class="alert alert-warning small mt-2 mb-0 p-2" data-vt="trung" style="display:none">'
          + '<div data-vt="trung-chu"></div>'
          + '<div class="mt-2">'
          + '<button type="button" class="btn btn-sm btn-primary mr-1 mb-1" data-vt="chon-cu"></button>'
          + '<button type="button" class="btn btn-sm btn-outline-secondary mb-1" data-vt="tao-moi">Vẫn tạo khách mới</button>'
          + '</div></div>'
          + '</div>'
          + '<div style="padding:12px 16px;border-top:1px solid #dee2e6;text-align:right">'
          + '<button type="button" class="btn btn-default btn-sm mr-1" data-vt="thoi">Thôi</button>'
          + '<button type="button" class="btn btn-primary btn-sm" data-vt="luu">Thêm khách</button>'
          + '</div></div>';
        document.body.appendChild(hop);

        o('thoi').addEventListener('click', dong);
        hop.addEventListener('click', function (e) { if (e.target === hop) dong(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && hop.style.display !== 'none') dong();
        });
        o('luu').addEventListener('click', function () { gui(false); });
        o('tao-moi').addEventListener('click', function () { gui(true); });
        ['ten', 'sdt', 'email'].forEach(function (vt) {
            o(vt).addEventListener('keydown', function (e) {
                if (e.key === 'Enter') { e.preventDefault(); gui(false); }
            });
        });
        return hop;
    }

    function o(vt) { return hop.querySelector('[data-vt="' + vt + '"]'); }
    function dong() { if (hop) hop.style.display = 'none'; nutDang = null; }

    function baoLoi(chu) {
        o('loi').textContent = chu || '';
        o('loi').style.display = chu ? '' : 'none';
    }

    function anTrung() { o('trung').style.display = 'none'; }

    function oDich(nut) {
        var form = nut.form || (nut.closest ? nut.closest('form') : null);
        var ten  = nut.getAttribute('data-o');
        return (form && ten) ? form.querySelector('[name="' + ten + '"]') : null;
    }

    /* Đặt ô chọn về khách (thêm dòng nếu chưa có) rồi bắn 'change' như khi
       chọn tay: giá theo nhóm khách, danh sách xe của khách, ô tìm hiện tên. */
    function chon(dich, c, n) {
        var da = null, i;
        for (i = 0; i < dich.options.length; i++)
            if (String(dich.options[i].value) === String(c)) da = dich.options[i];
        if (!da) dich.appendChild(new Option(n, c));
        dich.value = String(c);
        dich.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function mo(nut) {
        dungHop();
        nutDang = nut;
        o('ten').value = ''; o('sdt').value = ''; o('email').value = '';
        /* Chữ đang gõ dở trong ô tìm: toàn số -> SĐT, có chữ -> họ tên */
        var go = (goDo || '').trim();
        if (go) {
            if (/^[\d\s.+()-]+$/.test(go)) o('sdt').value = go; else o('ten').value = go;
        }
        goDo = '';
        baoLoi(''); anTrung();
        hop.style.display = 'flex';
        (o('ten').value ? o('sdt') : o('ten')).focus();
    }

    function gui(xacNhanTrung) {
        var nut = nutDang;
        if (!nut) return;
        var dich = oDich(nut);
        if (!dich) { baoLoi('Không tìm thấy ô khách trên form'); return; }

        var ten = o('ten').value.trim(), sdt = o('sdt').value.trim(), email = o('email').value.trim();
        if (!ten) { baoLoi('Nhập họ tên khách'); o('ten').focus(); return; }
        if (!sdt && !email) { baoLoi('Nhập số điện thoại hoặc email'); o('sdt').focus(); return; }

        var luu = o('luu');
        luu.disabled = true; luu.textContent = 'Đang thêm…';
        baoLoi(''); anTrung();

        var d = new FormData();
        d.append('ten', ten);
        d.append('sdt', sdt);
        d.append('email', email);
        if (xacNhanTrung) d.append('xac_nhan_trung', '1');
        var form = nut.form || nut.closest('form');
        var tok = form ? form.querySelector('input[name="_token"]') : null;
        if (tok) d.append('_token', tok.value);

        fetch(nut.getAttribute('data-url'), { method: 'POST', body: d, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (kq) {
                luu.disabled = false; luu.textContent = 'Thêm khách';
                if (kq && kq.ok) { chon(dich, kq.c, kq.n); dong(); return; }
                if (kq && kq.trung) {
                    /* Trùng SĐT: mời chọn lại khách cũ */
                    anTrung();
                    o('trung-chu').textContent = kq.loi || 'Số này đã có khách.';
                    var nutCu = o('chon-cu');
                    nutCu.textContent = 'Chọn khách này: ' + kq.trung.n;
                    nutCu.onclick = function () { chon(dich, kq.trung.c, kq.trung.n); dong(); };
                    o('trung').style.display = '';
                    return;
                }
                baoLoi((kq && kq.loi) || 'Không thêm được khách');
            })
            .catch(function () {
                luu.disabled = false; luu.textContent = 'Thêm khách';
                baoLoi('Không gọi được máy chủ — thử lại');
            });
    }

    /* Giữ chữ đang gõ trong ô tìm TRƯỚC khi ô tìm tự đóng (đóng là nó đặt lại
       chữ theo khách đang chọn). pointerdown chạy trước click. */
    document.addEventListener('pointerdown', function (e) {
        var nut = e.target.closest ? e.target.closest('[data-them-khach]') : null;
        if (!nut) return;
        var dich = oDich(nut);
        var bao  = dich && dich.closest ? dich.closest('.ss') : null;
        var oGo  = bao ? bao.querySelector('.ss__input') : null;
        var dangChon = (dich && dich.selectedIndex > 0) ? dich.options[dich.selectedIndex].textContent.trim() : '';
        goDo = (oGo && oGo.value.trim() !== dangChon) ? oGo.value : '';
    }, true);

    /* Bắt ở document: nút trong khối sinh sau khi tải trang vẫn chạy */
    document.addEventListener('click', function (e) {
        var nut = e.target.closest ? e.target.closest('[data-them-khach]') : null;
        if (nut) { e.preventDefault(); mo(nut); }
    });
})();
