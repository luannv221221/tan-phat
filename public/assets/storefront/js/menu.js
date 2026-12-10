/* ==========================================================================
   MENU WEBSITE — ngăn kéo trên điện thoại + mở / đóng menu con

   Viết lại 10/12/2026 sau khi khách mở web DMSG trên điện thoại báo "click
   vào menu lỗi tùm lum". Bản cũ (theme mua sẵn):
     - Chụp window.innerWidth MỘT LẦN lúc tải trang, chỉ gắn sự kiện mở menu
       con khi lúc đó <= 767px. Tải trang ở khổ ngang rồi xoay dọc (hoặc kéo
       cửa sổ hẹp lại) là bấm mũi tên không có gì xảy ra.
     - Tự chèn thẻ <i> 27x18px làm mũi tên — chỗ duy nhất bấm mở được menu
       con. Chạm lệch là bị đưa sang trang của mục cha.
     - Mở menu con bằng max-height:100vh (danh sách dài bị cắt cụt) và xoay
       mũi tên bằng style gán tay, lệch với CSS.
     - console.log("Cấp 1") / ("Cấp 2") mỗi lần chạm.

   Nay PHP in sẵn nút thật (.menu__mo, có aria-expanded) cho mục có menu con;
   file này chỉ bật / tắt lớp `.mo` trên <li> — CSS lo phần hiện / ẩn và xoay
   mũi tên (theme.css mục 6c). Không đo bề ngang: trên máy tính nút chỉ là
   mũi tên để nhìn (pointer-events:none), rê chuột vẫn mở như cũ; ai dùng bàn
   phím Tab tới nút rồi Enter thì cũng mở được.
   ========================================================================== */
(function () {
  var nganKeo = document.querySelector(".header__primary-menu");
  if (!nganKeo) return;

  var nutMo = document.querySelector(".menu-toggle");
  var nutDong = nganKeo.querySelector(".close");
  var goc = document.documentElement;

  /** Nút .menu__mo là con TRỰC TIẾP của li (không lấy nhầm nút của cấp dưới) */
  function nutCua(li) {
    for (var i = 0; i < li.children.length; i++) {
      if (li.children[i].classList.contains("menu__mo")) return li.children[i];
    }
    return null;
  }

  function datMuc(li, mo) {
    li.classList.toggle("mo", mo);
    var nut = nutCua(li);
    if (nut) nut.setAttribute("aria-expanded", mo ? "true" : "false");
    // Gập cha thì gập luôn các cấp con đang mở — mở lại không bung cả cây
    if (!mo) dongHet(li);
  }

  function dongHet(trong) {
    var ds = trong.querySelectorAll("li.mo");
    for (var i = 0; i < ds.length; i++) datMuc(ds[i], false);
  }

  function datNganKeo(mo) {
    nganKeo.classList.toggle("open", mo);
    // Khoá cuộn trang nền khi ngăn kéo đang mở (CSS: html.menu-dang-mo)
    goc.classList.toggle("menu-dang-mo", mo);
    if (nutMo) nutMo.setAttribute("aria-expanded", mo ? "true" : "false");
    if (!mo) dongHet(nganKeo);
  }

  if (nutMo) {
    nutMo.addEventListener("click", function () {
      datNganKeo(!nganKeo.classList.contains("open"));
    });
  }
  if (nutDong) {
    nutDong.addEventListener("click", function () {
      datNganKeo(false);
    });
  }

  // Một bộ nghe cho mọi nút .menu__mo, ở bất kỳ cấp nào
  nganKeo.addEventListener("click", function (e) {
    var nut = e.target.closest ? e.target.closest(".menu__mo") : null;
    if (!nut || !nganKeo.contains(nut)) return;
    e.preventDefault();

    var li = nut.parentElement;
    var mo = !li.classList.contains("mo");

    // Mở mục này thì gập các mục CÙNG CẤP đang mở — danh sách không dài ra vô tận
    var anhEm = li.parentElement ? li.parentElement.children : [];
    for (var i = 0; i < anhEm.length; i++) {
      if (anhEm[i] !== li && anhEm[i].classList.contains("mo")) datMuc(anhEm[i], false);
    }
    datMuc(li, mo);
  });

  // Máy tính: menu con mở bằng bàn phím thì bấm ra ngoài là gập lại
  document.addEventListener("click", function (e) {
    if (!nganKeo.contains(e.target)) dongHet(nganKeo);
  });

  document.addEventListener("keydown", function (e) {
    if (e.key !== "Escape") return;
    if (nganKeo.classList.contains("open")) {
      datNganKeo(false);
      if (nutMo) nutMo.focus();
    } else {
      dongHet(nganKeo);
    }
  });

  // Xoay ngang / kéo rộng cửa sổ qua 768px khi ngăn kéo đang mở: đóng lại,
  // không thì lớp khoá cuộn còn dính và trang máy tính không cuộn được.
  if (window.matchMedia) {
    var khoDienThoai = window.matchMedia("(max-width: 767.98px)");
    var doiKho = function (e) {
      if (!e.matches) datNganKeo(false);
    };
    if (khoDienThoai.addEventListener) khoDienThoai.addEventListener("change", doiKho);
    else if (khoDienThoai.addListener) khoDienThoai.addListener(doiKho);
  }
})();
