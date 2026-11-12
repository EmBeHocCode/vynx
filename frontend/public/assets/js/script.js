/**
=========================================================================
=========================================================================
Template Name: Light-able - Admin Template
Author: Phoenixcoded
Support: https://phoenixcoded.authordesk.app
File: script.js
Mô tả: tệp này chứa hành vi, thuộc tính, chức năng
              và tương tác của các thành phần giao diện nhỏ
              được dùng để dựng bố cục giao diện.
=========================================================================
=========================================================================
*/

'use strict';
var flg = '0';
document.addEventListener('DOMContentLoaded', function () {
  // Bắt đầu khởi tạo biểu tượng Feather
  if (window.feather && typeof feather.replace === 'function') {
    feather.replace();
  }
  // Kết thúc khởi tạo biểu tượng Feather

  // Bắt đầu gỡ màn hình chờ tải
  setTimeout(function () {
    var loaderBg = document.querySelector('.loader-bg');
    if (loaderBg) {
      loaderBg.remove();
    }
  }, 400);

  // Kết thúc gỡ màn hình chờ tải
  if (document.body.hasAttribute('data-pc-layout') && document.body.getAttribute('data-pc-layout') === 'horizontal') {
    if (window.innerWidth <= 1024) {
      add_scroller();
    }
  } else {
    add_scroller();
  }

  var hamburger = document.querySelector('.hamburger');
  if (hamburger && !hamburger.classList.contains('is-active')) {
    hamburger.addEventListener('click', function () {
      // Bật/tắt lớp is-active theo trạng thái
      hamburger.classList.toggle('is-active');
    });
  }

  // Bắt đầu xử lý bố cục lớp phủ menu
  var temp_overlay_menu = document.querySelector('#overlay-menu');
  if (temp_overlay_menu) {
    temp_overlay_menu.addEventListener('click', function () {
      var pcSidebar = document.querySelector('.pc-sidebar');
      menu_click(); // Khởi tạo các tương tác menu cần dùng tại đây

      if (pcSidebar.classList.contains('pc-over-menu-active')) {
        remove_overlay_menu();
      } else {
        pcSidebar.classList.add('pc-over-menu-active');

        // Kiểm tra lớp phủ đã có chưa trước khi thêm
        if (!document.querySelector('.pc-menu-overlay')) {
          pcSidebar.insertAdjacentHTML('beforeend', '<div class="pc-menu-overlay"></div>');

          // Khi bấm lớp phủ, đóng menu và gỡ lớp phủ
          document.querySelector('.pc-menu-overlay').addEventListener('click', function () {
            remove_overlay_menu();
            document.querySelector('.hamburger').classList.remove('is-active'); // Đưa nút menu ba gạch về trạng thái đóng
          });
        }
      }
    });
  }
  // Kết thúc xử lý bố cục lớp phủ menu

  // Bắt đầu xử lý nút thu gọn menu
  var mobile_collapse_over = document.querySelector('#mobile-collapse');
  if (mobile_collapse_over) {
    mobile_collapse_over.addEventListener('click', function () {
      var temp_sidebar = document.querySelector('.pc-sidebar');
      if (temp_sidebar) {
        if (temp_sidebar.classList.contains('mob-sidebar-active')) {
          rm_menu(); // Đóng menu nếu nó đang mở
        } else {
          temp_sidebar.classList.add('mob-sidebar-active');

          // Chỉ thêm lớp phủ khi chưa có
          if (!document.querySelector('.pc-menu-overlay')) {
            temp_sidebar.insertAdjacentHTML('beforeend', '<div class="pc-menu-overlay"></div>');

            // Gắn sự kiện đóng menu khi người dùng bấm lớp phủ
            document.querySelector('.pc-menu-overlay').addEventListener('click', function () {
              rm_menu();
            });
          }
        }
      }
    });
  }
  // Kết thúc xử lý nút thu gọn menu

  // Bắt đầu xử lý nút thu gọn menu
  var topbar_link_list = document.querySelectorAll('.pc-horizontal .topbar .pc-navbar > li > a');
  if (topbar_link_list.length) {
    topbar_link_list.forEach((link) => {
      link.addEventListener('click', function (e) {
        var targetElement = e.target;
        setTimeout(function () {
          var secondChild = targetElement.parentNode.children[1];
          if (secondChild) {
            secondChild.removeAttribute('style');
          }
        }, 1000);
      });
    });
  }
  // Kết thúc xử lý nút thu gọn menu
  // Bắt đầu xử lý bấm menu ngang
  var topbar_link_list = document.querySelectorAll('.pc-horizontal .topbar .pc-navbar > li > a');
  if (topbar_link_list) {
    topbar_link_list.forEach((link) => {
      link.addEventListener('click', function (e) {
        var targetElement = e.target;
        setTimeout(function () {
          targetElement.parentNode.children[1].removeAttribute('style');
        }, 1000);
      });
    });
  }
  // Kết thúc xử lý bấm menu ngang

  // Bắt đầu tạo thanh cuộn cho menu thả xuống ở đầu trang
  function initializeSimpleBar(selector) {
    const element = document.querySelector(selector);
    if (element) {
      new SimpleBar(element);
    }
  }
  // Khởi tạo SimpleBar cho vùng cuộn tin nhắn thông báo
  initializeSimpleBar('.profile-notification-scroll');
  // Khởi tạo SimpleBar cho vùng cuộn thông báo đầu trang
  initializeSimpleBar('.header-notification-scroll');
  // Kết thúc tạo thanh cuộn menu thả xuống ở đầu trang

  // Bắt đầu tạo thanh cuộn cho các thành phần
  const cardBody = document.querySelector('.component-list-card .card-body');
  if (cardBody) {
    new SimpleBar(cardBody);
  }
  // Kết thúc tạo thanh cuộn cho thành phần thả xuống

  // Sự kiện bật/tắt thanh bên
  const sidebarHideBtn = document.querySelector('#sidebar-hide');
  const sidebar = document.querySelector('.pc-sidebar');

  if (sidebarHideBtn && sidebar) {
    sidebarHideBtn.addEventListener('click', () => {
      sidebar.classList.toggle('pc-sidebar-hide');
    });
  }

  var accountMenuToggle = document.querySelector('[data-account-menu-toggle]');
  var accountSidebar = document.querySelector('.account-sidebar');

  if (accountMenuToggle && accountSidebar) {
    accountMenuToggle.addEventListener('click', function () {
      var isOpen = accountSidebar.classList.toggle('is-open');
      accountMenuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  }

  document.querySelectorAll('.pc-sidebar .pc-link[href]:not([href^="javascript"])').forEach(function (link) {
    link.addEventListener('click', function () {
      if (window.innerWidth <= 1024) {
        rm_menu();
      }
    });
  });

  // Sự kiện mở tìm kiếm dạng thả xuống
  const searchDrp = document.querySelector('.trig-drp-search');
  if (searchDrp) {
    searchDrp.addEventListener('shown.bs.dropdown', () => {
      const searchInput = document.querySelector('.drp-search input');
      if (searchInput) {
        searchInput.focus();
      }
    });
  }
});

// Bắt đầu xử lý bấm menu
function add_scroller() {
  // Khởi tạo hành vi bấm menu
  menu_click();

  // Giữ tham chiếu vùng nội dung thanh điều hướng để dùng lại
  var navbarContent = document.querySelector('.navbar-content');

  // Chỉ khởi tạo khi có vùng nội dung thanh điều hướng và vùng đó chưa có SimpleBar
  if (navbarContent && !navbarContent.SimpleBar) {
    new SimpleBar(navbarContent);
  }
  // Kết thúc phần thanh cuộn menu
}

// Bắt đầu xử lý bấm menu
function menu_click() {
  var vw = window.innerWidth;
  var menuItems = document.querySelectorAll('.pc-navbar li');

  // Gỡ các sự kiện bấm đã gắn trước đó
  menuItems.forEach((item) => {
    item.removeEventListener('click', function () {});
  });

  // Ban đầu ẩn tất cả menu con
  var subMenus = document.querySelectorAll('.pc-navbar li:not(.pc-trigger) .pc-submenu');
  subMenus.forEach((subMenu) => {
    subMenu.style.display = 'none';
  });

  // Bắt sự kiện bấm chung cho các mục menu chính
  var navbar = document.querySelectorAll('.pc-navbar');
  // Duyệt từng mục trong thanh điều hướng
  if (navbar) {
    navbar.forEach(function (navItem) {
      navItem.addEventListener('click', function (event) {
        // Tìm phần tử li.pc-hasmenu gần nhất bao quanh vị trí vừa bấm
        var target = event.target.closest('li.pc-hasmenu');
        if (target) {
          event.stopPropagation(); // Chặn sự kiện lan tiếp lên phần tử cha
          toggleMenu(target); // Gọi toggleMenu để đổi trạng thái menu
        }
      });
    });
  }

  // Hàm hỗ trợ mở/đóng menu
  function toggleMenu(targetElement) {
    // Xử lý mục menu hiện tại
    if (targetElement.classList.contains('pc-trigger')) {
      targetElement.classList.remove('pc-trigger');
      slideUp(targetElement.children[1], 200);
      setTimeout(() => {
        targetElement.children[1].removeAttribute('style');
        targetElement.children[1].style.display = 'none';
      }, 200);
    } else {
      closeAllMenus(); // Đóng những menu khác đang mở
      targetElement.classList.add('pc-trigger');
      slideDown(targetElement.children[1], 200);
    }
  }

  // Đóng toàn bộ menu đang mở
  function closeAllMenus() {
    var openMenus = document.querySelectorAll('li.pc-trigger');
    openMenus.forEach((menu) => {
      menu.classList.remove('pc-trigger');
      slideUp(menu.children[1], 200);
      setTimeout(() => {
        menu.children[1].removeAttribute('style');
        menu.children[1].style.display = 'none';
      }, 200);
    });
  }

  // Xử lý bấm menu con qua sự kiện được bắt ở phần tử chung
  var subMenuItems = document.querySelectorAll('.pc-navbar > li:not(.pc-caption) li');
  subMenuItems.forEach((subMenuItem) => {
    subMenuItem.addEventListener('click', function (event) {
      var target = event.target.closest('li');
      if (target) {
        event.stopPropagation();
        toggleSubMenu(target);
      }
    });
  });

  // Hàm hỗ trợ mở/đóng menu con
  function toggleSubMenu(targetElement) {
    if (targetElement.classList.contains('pc-hasmenu')) {
      if (targetElement.classList.contains('pc-trigger')) {
        targetElement.classList.remove('pc-trigger');
        slideUp(targetElement.children[1], 200);
      } else {
        closeSiblingMenus(targetElement.parentNode.children);
        targetElement.classList.add('pc-trigger');
        slideDown(targetElement.children[1], 200);
      }
    }
  }

  // Đóng các menu cùng cấp
  function closeSiblingMenus(siblings) {
    Array.from(siblings).forEach((sibling) => {
      if (sibling.classList.contains('pc-trigger')) {
        sibling.classList.remove('pc-trigger');
        slideUp(sibling.children[1], 200);
      }
    });
  }
}

// Ẩn menu trong giao diện điện thoại
function rm_menu() {
  // Giữ tham chiếu các phần tử cần dùng để tránh tìm lại nhiều lần
  var sidebar = document.querySelector('.pc-sidebar');
  var topbar = document.querySelector('.topbar');
  var sidebarOverlay = document.querySelector('.pc-sidebar .pc-menu-overlay');
  var topbarOverlay = document.querySelector('.topbar .pc-menu-overlay');

  // Bỏ lớp active khỏi thanh bên nếu đang có
  if (sidebar) {
    sidebar.classList.remove('mob-sidebar-active');
  }

  // Bỏ lớp active khỏi thanh trên nếu đang có
  if (topbar) {
    topbar.classList.remove('mob-sidebar-active');
  }

  // Gỡ lớp phủ thanh bên nếu có
  if (sidebarOverlay) {
    sidebarOverlay.remove();
  }

  // Gỡ lớp phủ thanh trên nếu có
  if (topbarOverlay) {
    topbarOverlay.remove();
  }
}

// Gỡ lớp phủ
function remove_overlay_menu() {
  var sidebar = document.querySelector('.pc-sidebar');
  var topbar = document.querySelector('.topbar');
  var sidebarOverlay = document.querySelector('.pc-sidebar .pc-menu-overlay');
  var topbarOverlay = document.querySelector('.topbar .pc-menu-overlay');

  // Bỏ lớp active khỏi thanh bên
  if (sidebar) {
    sidebar.classList.remove('pc-over-menu-active');
  }

  // Bỏ lớp active khỏi thanh trên nếu có
  if (topbar) {
    topbar.classList.remove('mob-sidebar-active');
  }

  // Gỡ các phần tử lớp phủ đang tồn tại
  if (sidebarOverlay) {
    sidebarOverlay.remove();
  }

  if (topbarOverlay) {
    topbarOverlay.remove();
  }
}

// Khởi tạo các thành phần Bootstrap
window.addEventListener('load', function () {
  var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
  var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });
  var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
  var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
    return new bootstrap.Popover(popoverTriggerEl);
  });
  var toastElList = [].slice.call(document.querySelectorAll('.toast'));
  var toastList = toastElList.map(function (toastEl) {
    return new bootstrap.Toast(toastEl);
  });
});

// Bắt đầu đánh dấu mục menu đang được chọn
var elem = document.querySelectorAll('.pc-sidebar .pc-navbar a');
for (var l = 0; l < elem.length; l++) {
  var pageUrl = window.location.href.split(/[?#]/)[0];
  if (elem[l].href == pageUrl && elem[l].getAttribute('href') != '') {
    elem[l].parentNode.classList.add('active');

    elem[l].parentNode.parentNode.parentNode.classList.add('pc-trigger');
    elem[l].parentNode.parentNode.parentNode.classList.add('active');
    elem[l].parentNode.parentNode.style.display = 'block';

    elem[l].parentNode.parentNode.parentNode.parentNode.parentNode.classList.add('pc-trigger');
    elem[l].parentNode.parentNode.parentNode.parentNode.style.display = 'block';
  }
}

// Sự kiện bấm thích
var likeInputs = document.querySelectorAll('.prod-likes .form-check-input');
likeInputs.forEach(function (likeInput) {
  likeInput.addEventListener('change', function (event) {
    var parentElement = event.target.parentNode;

    if (event.target.checked) {
      // Thêm HTML cho hiệu ứng thích
      parentElement.insertAdjacentHTML(
        'beforeend',
        `<div class="pc-like">
          <div class="like-wrapper">
            <span>
              <span class="pc-group">
                <span class="pc-dots"></span>
                <span class="pc-dots"></span>
                <span class="pc-dots"></span>
                <span class="pc-dots"></span>
              </span>
            </span>
          </div>
        </div>`
      );

      // Thêm lớp CSS để chạy hiệu ứng
      parentElement.querySelector('.pc-like').classList.add('pc-like-animate');

      // Gỡ hiệu ứng thích sau 3 giây
      setTimeout(function () {
        var likeElement = parentElement.querySelector('.pc-like');
        if (likeElement) {
          likeElement.remove();
        }
      }, 3000);
    } else {
      // Gỡ hiệu ứng thích nếu đang có
      var likeElement = parentElement.querySelector('.pc-like');
      if (likeElement) {
        likeElement.remove();
      }
    }
  });
});

// Ảnh logo ở khu vực xác thực
// Tìm các phần tử img-brand nằm trong .auth-main.v2
var tc = document.querySelectorAll('.auth-main.v2 .img-brand');

// Duyệt từng phần tử vừa tìm
for (var t = 0; t < tc.length; t++) {
  // Đổi thuộc tính src sang đường dẫn logo mới
  tc[t].setAttribute('src', 'https://html.phoenixcoded.net/light-able/bootstrap/assets/images/logo-white.svg');
}

// =======================================================
// =======================================================

function removeClassByPrefix(node, prefix) {
  for (let i = 0; i < node.classList.length; i++) {
    let value = node.classList[i];
    if (value.startsWith(prefix)) {
      node.classList.remove(value);
    }
  }
}

let slideUp = (target, duration = 0) => {
  target.style.transitionProperty = 'height, margin, padding';
  target.style.transitionDuration = duration + 'ms';
  target.style.boxSizing = 'border-box';
  target.style.height = target.offsetHeight + 'px';
  target.offsetHeight;
  target.style.overflow = 'hidden';
  target.style.height = 0;
  target.style.paddingTop = 0;
  target.style.paddingBottom = 0;
  target.style.marginTop = 0;
  target.style.marginBottom = 0;
};

let slideDown = (target, duration = 0) => {
  target.style.removeProperty('display');
  let display = window.getComputedStyle(target).display;

  if (display === 'none') display = 'block';

  target.style.display = display;
  let height = target.offsetHeight;
  target.style.overflow = 'hidden';
  target.style.height = 0;
  target.style.paddingTop = 0;
  target.style.paddingBottom = 0;
  target.style.marginTop = 0;
  target.style.marginBottom = 0;
  target.offsetHeight;
  target.style.boxSizing = 'border-box';
  target.style.transitionProperty = 'height, margin, padding';
  target.style.transitionDuration = duration + 'ms';
  target.style.height = height + 'px';
  target.style.removeProperty('padding-top');
  target.style.removeProperty('padding-bottom');
  target.style.removeProperty('margin-top');
  target.style.removeProperty('margin-bottom');
  window.setTimeout(() => {
    target.style.removeProperty('height');
    target.style.removeProperty('overflow');
    target.style.removeProperty('transition-duration');
    target.style.removeProperty('transition-property');
  }, duration);
};

var slideToggle = (target, duration = 0) => {
  if (window.getComputedStyle(target).display === 'none') {
    return slideDown(target, duration);
  } else {
    return slideUp(target, duration);
  }
};

// =======================================================
// =======================================================
