/**
=========================================================================
=========================================================================
Template Name: Light-able - Admin Template
Author: Phoenixcoded
Support: https://phoenixcoded.authordesk.app
File: themes.js
Mô tả: tệp này thiết lập giao diện chung và xử lý
              các tùy chỉnh như chế độ tối/sáng, chiều đọc LTR/RTL,
              bộ màu, bố cục, độ tương phản và những thiết lập tương tự.
=========================================================================
=========================================================================

*/

/**
 * Bộ quản lý chế độ màu dùng chung của Vynx.
 *
 * Dự án vẫn dùng các thuộc tính data-pc-* của mẫu giao diện, nên bộ quản lý
 * giữ chúng đồng bộ với thuộc tính data-theme tương thích shadcn.
 * Mặc định dùng chế độ tối khi người xem chưa lưu lựa chọn riêng.
 */
(function () {
  'use strict';

  const storageKey = 'vynx-theme';

  function readStoredTheme() {
    try {
      const value = window.localStorage.getItem(storageKey);
      if (value === 'light' || value === 'dark') return value;

      const legacyValue = window.localStorage.getItem('vynx-landing-theme');
      if (legacyValue === 'light' || legacyValue === 'dark') {
        window.localStorage.setItem(storageKey, legacyValue);
        return legacyValue;
      }

      return null;
    } catch (error) {
      return null;
    }
  }

  function storeTheme(theme) {
    try {
      window.localStorage.setItem(storageKey, theme);
    } catch (error) {
      // Khi không dùng được bộ nhớ trình duyệt, giao diện vẫn áp dụng được cho trang hiện tại.
    }
  }

  function normalizeTheme(theme) {
    return theme === 'light' ? 'light' : 'dark';
  }

  function updateToggle(toggle, theme) {
    const nextTheme = theme === 'dark' ? 'light' : 'dark';
    const label = nextTheme === 'dark' ? 'Chuyển sang giao diện tối' : 'Chuyển sang giao diện sáng';

    toggle.setAttribute('aria-label', label);
    toggle.setAttribute('title', label);
    toggle.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
  }

  function updateToggles(theme) {
    document.querySelectorAll('[data-theme-toggle]').forEach(function (toggle) {
      updateToggle(toggle, theme);
    });
  }

  function applyTheme(theme, persist) {
    const normalizedTheme = normalizeTheme(theme);
    const root = document.documentElement;

    root.setAttribute('data-theme', normalizedTheme);
    root.classList.toggle('dark', normalizedTheme === 'dark');
    root.classList.toggle('dark-mode', normalizedTheme === 'dark');

    if (document.body) {
      document.body.setAttribute('data-pc-theme', normalizedTheme);
      document.body.setAttribute('data-pc-sidebar-theme', normalizedTheme === 'dark' ? 'dark' : 'light');
    }

    updateToggles(normalizedTheme);

    if (persist) {
      storeTheme(normalizedTheme);
    }

    document.dispatchEvent(new CustomEvent('vynx:theme-change', {
      detail: { theme: normalizedTheme }
    }));

    return normalizedTheme;
  }

  function currentTheme() {
    return normalizeTheme(document.documentElement.getAttribute('data-theme'));
  }

  function toggleTheme() {
    return applyTheme(currentTheme() === 'dark' ? 'light' : 'dark', true);
  }

  const initialTheme = readStoredTheme() || (window.VYNX_DEFAULT_THEME === 'light' ? 'light' : 'dark');
  applyTheme(initialTheme, false);

  document.addEventListener('DOMContentLoaded', function () {
    applyTheme(document.documentElement.getAttribute('data-theme') || initialTheme, false);

    document.querySelectorAll('[data-theme-toggle]').forEach(function (toggle) {
      if (toggle.dataset.themeBound === 'true') return;
      toggle.dataset.themeBound = 'true';
      toggle.addEventListener('click', toggleTheme);
    });
  });

  window.addEventListener('storage', function (event) {
    if (event.key === storageKey && (event.newValue === 'light' || event.newValue === 'dark')) {
      applyTheme(event.newValue, false);
    }
  });

  window.VynxTheme = {
    apply: applyTheme,
    toggle: toggleTheme,
    current: currentTheme,
    storageKey: storageKey
  };
})();

var rtl_flag = false;
var dark_flag = false;

function layout_change_default() {
  // Xác định bố cục ban đầu theo tùy chọn màu của hệ điều hành người dùng
  const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
  let dark_layout = prefersDarkScheme.matches ? 'dark' : 'light';

  // Áp dụng bố cục ban đầu
  layout_change(dark_layout);

  // Đánh dấu nút giao diện mặc định là đang chọn, nếu nút đó có trên trang
  const btn_control = document.querySelector('.theme-layout .btn[data-value="default"]');
  if (btn_control) {
    btn_control.classList.add('active');
  }

  // Theo dõi thay đổi chế độ màu trong thiết lập hệ điều hành
  prefersDarkScheme.addEventListener('change', (event) => {
    dark_layout = event.matches ? 'dark' : 'light';
    layout_change(dark_layout);
  });
}

// Nút chuyển chế độ tối
function dark_mode() {
  const darkModeToggle = document.getElementById('dark-mode');

  // Kiểm tra phần tử có tồn tại trước khi xử lý tiếp
  if (!darkModeToggle) return;

  // Chuyển giữa chế độ tối và sáng theo trạng thái ô chọn
  const mode = darkModeToggle.checked ? 'dark' : 'light';
  layout_change(mode);
}

// // Bộ màu có sẵn
document.addEventListener('DOMContentLoaded', function () {
  //   // Xử lý khi người dùng đổi bộ màu
  const presetColors = document.querySelectorAll('.preset-color > a');
  if (presetColors.length) {
    presetColors.forEach((colorElement) => {
      colorElement.addEventListener('click', function (event) {
        let targetElement = event.target;

        // Tìm ngược lên phần tử cha để xác định đúng nút được bấm
        if (targetElement.tagName === 'SPAN') {
          targetElement = targetElement.parentNode;
        } else if (targetElement.tagName === 'IMG') {
          targetElement = targetElement.closest('a');
        }

        const presetValue = targetElement.getAttribute('data-value');
        preset_change(presetValue);
      });
    });
  }

  // Khởi tạo SimpleBar nếu có phần tử .pct-body
  const pctBody = document.querySelector('.pct-body');
  if (pctBody) {
    new SimpleBar(pctBody);
  }

  // Xử lý đặt lại bố cục
  const layoutResetBtn = document.querySelector('#layoutreset');
  if (layoutResetBtn) {
    layoutResetBtn.addEventListener('click', () => location.reload());
  }
});

function layout_sidebar_change(value) {
  if (value == 'dark') {
    // Đặt giao diện thanh bên sang chế độ tối
    document.getElementsByTagName('body')[0].setAttribute('data-pc-sidebar-theme', 'dark');

    // Tìm nút đang được chọn trong bộ điều khiển thanh bên và bỏ lớp active của nó
    var control = document.querySelector('.theme-sidebar-color .btn.active');
    if (control) {
      control.classList.remove('active'); // Bỏ lớp active khỏi nút hiện tại
    }
    if (document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])')) {
      document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])').setAttribute('src', '../assets/images/logo-white.svg');
    }

    // Thêm lớp active vào nút đại diện chế độ tối
    var darkBtn = document.querySelector(".theme-sidebar-color .btn[data-value='true']");
    if (darkBtn) {
      darkBtn.classList.add('active'); // Đánh dấu chế độ tối đang được chọn
    }
  } else {
    // Đặt giao diện thanh bên sang chế độ sáng
    document.getElementsByTagName('body')[0].setAttribute('data-pc-sidebar-theme', 'light');

    // Tìm nút đang được chọn trong bộ điều khiển thanh bên và bỏ lớp active của nó
    var control = document.querySelector('.theme-sidebar-color .btn.active');
    if (control) {
      control.classList.remove('active'); // Bỏ lớp active khỏi nút hiện tại
    }
    if (document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])')) {
      document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])').setAttribute('src', '../assets/images/logo-dark.svg');
    }

    // Thêm lớp active vào nút đại diện chế độ sáng
    var lightBtn = document.querySelector(".theme-sidebar-color .btn[data-value='false']");
    if (lightBtn) {
      lightBtn.classList.add('active'); // Đánh dấu chế độ sáng đang được chọn
    }
  }
}

function layout_caption_change(value) {
  document.body.setAttribute('data-pc-sidebar-caption', value);
  var control = document.querySelector('.theme-nav-caption .btn.active');
  if (control) {
    control.classList.remove('active');
  }
  var newActive = document.querySelector(`.theme-nav-caption .btn[data-value='${value}']`);
  if (newActive) {
    newActive.classList.add('active');
  }
}

function preset_change(value) {
  const body = document.querySelector('body');
  const control = document.querySelector('.pct-offcanvas');

  // Đặt thuộc tính data-pc-preset trên body để áp dụng bộ màu
  body.setAttribute('data-pc-preset', value);

  // Cập nhật trạng thái đang chọn nếu có bộ điều khiển trên giao diện
  if (control) {
    const activeElement = document.querySelector('.preset-color > a.active');
    const newActiveElement = document.querySelector(`.preset-color > a[data-value='${value}']`);

    if (activeElement) {
      activeElement.classList.remove('active');
    }
    if (newActiveElement) {
      newActiveElement.classList.add('active');
    }
  }
}

function layout_rtl_change(value) {
  const body = document.querySelector('body');
  const html = document.querySelector('html');
  const directionControl = document.querySelector('.theme-direction .btn.active');
  const rtlBtn = document.querySelector(".theme-direction .btn[data-value='true']");
  const ltrBtn = document.querySelector(".theme-direction .btn[data-value='false']");

  if (value === 'true') {
    rtl_flag = true;
    body.setAttribute('data-pc-direction', 'rtl');
    html.setAttribute('dir', 'rtl');
    html.setAttribute('lang', 'ar');

    // Cập nhật nút đang chọn cho chiều đọc từ phải sang trái (RTL)
    if (directionControl) directionControl.classList.remove('active');
    if (rtlBtn) rtlBtn.classList.add('active');
  } else {
    rtl_flag = false;
    body.setAttribute('data-pc-direction', 'ltr');
    html.removeAttribute('dir');
    html.removeAttribute('lang');

    // Cập nhật nút đang chọn cho chiều đọc từ trái sang phải (LTR)
    if (directionControl) directionControl.classList.remove('active');
    if (ltrBtn) ltrBtn.classList.add('active');
  }
}

function layout_change(layout) {
  if (window.VynxTheme) {
    window.VynxTheme.apply(layout, true);
  }
  var control = document.querySelector('.pct-offcanvas');
  document.getElementsByTagName('body')[0].setAttribute('data-pc-theme', layout);

  var btn_control = document.querySelector('.theme-layout .btn[data-value="default"]');
  if (btn_control) {
    btn_control.classList.remove('active');
  }
  if (layout == 'dark') {
    dark_flag = true;
    if (document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])')) {
      document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])').setAttribute('src', '../assets/images/logo-white.svg');
    }

    if (document.querySelector('.navbar-brand .logo-lg')) {
      document.querySelector('.navbar-brand .logo-lg').setAttribute('src', '../assets/images/logo-white.svg');
    }
    if (document.querySelector('.landing-logo')) {
      document.querySelector('.landing-logo').setAttribute('src', 'assets/images/logo-white.svg');
    }
    if (document.querySelector('.auth-main.v1 .auth-sidefooter')) {
      document.querySelector('.auth-main.v1 .auth-sidefooter img').setAttribute('src', '../assets/images/logo-white.svg');
    }
    if (document.querySelector('.footer-top .footer-logo')) {
      document.querySelector('.footer-top .footer-logo').setAttribute('src', '../assets/images/logo-white.svg');
    }
    var control = document.querySelector('.theme-layout .btn.active');
    if (control) {
      document.querySelector('.theme-layout .btn.active').classList.remove('active');
      document.querySelector(".theme-layout .btn[data-value='false']").classList.add('active');
    }
  } else {
    dark_flag = false;
    if (document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])')) {
      document.querySelector('.pc-sidebar .m-header .logo-lg:not([data-vynx-static-logo])').setAttribute('src', '../assets/images/logo-dark.svg');
    }
    if (document.querySelector('.navbar-brand .logo-lg')) {
      document.querySelector('.navbar-brand .logo-lg').setAttribute('src', '../assets/images/logo-dark.svg');
    }

    if (document.querySelector('.landing-logo')) {
      document.querySelector('.landing-logo').setAttribute('src', 'assets/images/logo-dark.svg');
    }
    if (document.querySelector('.auth-main.v1 .auth-sidefooter')) {
      document.querySelector('.auth-main.v1 .auth-sidefooter img').setAttribute('src', '../assets/images/logo-dark.svg');
    }
    if (document.querySelector('.footer-top .footer-logo')) {
      document.querySelector('.footer-top .footer-logo').setAttribute('src', '../assets/images/logo-dark.svg');
    }
    var control = document.querySelector('.theme-layout .btn.active');
    if (control) {
      document.querySelector('.theme-layout .btn.active').classList.remove('active');
      document.querySelector(".theme-layout .btn[data-value='true']").classList.add('active');
    }
  }
}

    function change_box_container(value) {
  const content = document.querySelector('.pc-content');
  const footer = document.querySelector('.footer-wrapper');

  // náº¿u khĂ´ng cĂ³ content thĂ¬ dá»«ng luĂ´n
  if (!content) return;

  if (value === 'true') {
    content.classList.add('container');

    if (footer) {
      footer.classList.add('container');
      footer.classList.remove('container-fluid');
    }

    const control = document.querySelector('.theme-container .btn.active');
    if (control) {
      control.classList.remove('active');
      const btn = document.querySelector(".theme-container .btn[data-value='true']");
      if (btn) btn.classList.add('active');
    }
  } else {
    content.classList.remove('container');

    if (footer) {
      footer.classList.remove('container');
      footer.classList.add('container-fluid');
    }

    const control = document.querySelector('.theme-container .btn.active');
    if (control) {
      control.classList.remove('active');
      const btn = document.querySelector(".theme-container .btn[data-value='false']");
      if (btn) btn.classList.add('active');
    }
  }
}
