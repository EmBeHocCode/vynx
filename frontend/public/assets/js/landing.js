(function () {
    'use strict';

    var root = document.documentElement;
    var themeToggles = document.querySelectorAll('[data-landing-theme-toggle]');
    var themeColor = document.querySelector('[data-landing-theme-color]');
    var menuToggle = document.querySelector('[data-landing-menu-toggle]');
    var navigation = document.querySelector('[data-landing-navigation]');
    var accountMenu = document.querySelector('[data-landing-account-menu]');
    var accountToggle = document.querySelector('[data-landing-account-toggle]');
    var accountDropdown = document.querySelector('[data-landing-account-dropdown]');
    var liveClock = document.querySelector('[data-landing-clock]');
    var liveClockDate = liveClock ? liveClock.querySelector('[data-landing-date]') : null;
    var liveClockTime = liveClock ? liveClock.querySelector('[data-landing-time]') : null;
    var zaloOpenButtons = document.querySelectorAll('[data-zalo-open]');
    var zaloModal = document.querySelector('[data-zalo-modal]');
    var zaloCloseButtons = document.querySelectorAll('[data-zalo-close]');
    var zaloReturnFocus = null;
    var storageKey = 'vynx-theme';
    var storedTheme = null;

    function initLiveClock() {
        if (!liveClock || !liveClockDate || !liveClockTime || !window.Intl) return;

        var dateFormatter = new Intl.DateTimeFormat('vi-VN', {
            weekday: 'long',
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            timeZone: 'Asia/Ho_Chi_Minh'
        });
        var timeFormatter = new Intl.DateTimeFormat('vi-VN', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
            timeZone: 'Asia/Ho_Chi_Minh'
        });

        function updateClock() {
            var now = new Date();
            var formattedDate = dateFormatter.format(now);
            liveClockDate.textContent = formattedDate.charAt(0).toUpperCase() + formattedDate.slice(1);
            liveClockTime.textContent = timeFormatter.format(now);
            liveClock.dateTime = now.toISOString();
        }

        updateClock();
        window.setInterval(updateClock, 1000);
    }

    initLiveClock();

    try {
        storedTheme = localStorage.getItem(storageKey) || localStorage.getItem('vynx-landing-theme');
    } catch (error) {
        storedTheme = null;
    }

    function getCurrentTheme() {
        return root.dataset.landingTheme === 'dark' ? 'dark' : 'light';
    }

    function syncThemeControls(theme) {
        themeToggles.forEach(function (button) {
            var isDark = theme === 'dark';
            button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            button.setAttribute('aria-label', isDark ? 'Chuyển sang giao diện sáng' : 'Chuyển sang giao diện tối');
        });

        if (themeColor) {
            themeColor.setAttribute('content', theme === 'dark' ? '#111113' : '#fafafa');
        }
    }

    function applyTheme(theme, persist) {
        root.dataset.landingTheme = theme;
        root.dataset.theme = theme;
        root.classList.toggle('dark', theme === 'dark');
        root.classList.toggle('dark-mode', theme === 'dark');
        syncThemeControls(theme);

        if (persist) {
            try {
                localStorage.setItem(storageKey, theme);
                storedTheme = theme;
            } catch (error) {
                storedTheme = theme;
            }
        }
    }

    themeToggles.forEach(function (button) {
        button.addEventListener('click', function () {
            applyTheme(getCurrentTheme() === 'dark' ? 'light' : 'dark', true);
        });
    });

    window.addEventListener('storage', function (event) {
        if (event.key === storageKey && (event.newValue === 'light' || event.newValue === 'dark')) {
            storedTheme = event.newValue;
            applyTheme(event.newValue, false);
        }
    });

    function setMenuOpen(isOpen) {
        if (!menuToggle || !navigation) return;
        if (!isOpen) setAccountMenuOpen(false);
        navigation.classList.toggle('is-open', isOpen);
        menuToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        menuToggle.setAttribute('aria-label', isOpen ? 'Đóng menu điều hướng' : 'Mở menu điều hướng');
        menuToggle.innerHTML = isOpen
            ? '<i class="ri-close-line" aria-hidden="true"></i>'
            : '<i class="ri-menu-3-line" aria-hidden="true"></i>';
    }

    if (menuToggle && navigation) {
        menuToggle.addEventListener('click', function () {
            setMenuOpen(!navigation.classList.contains('is-open'));
        });

        navigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setMenuOpen(false);
            });
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && (!accountDropdown || accountDropdown.hidden)) {
                var wasOpen = navigation.classList.contains('is-open');
                setMenuOpen(false);
                if (wasOpen) menuToggle.focus();
            }
        });

        document.addEventListener('click', function (event) {
            if (document.body.classList.contains('landing-v2')) return;
            var path = event.composedPath ? event.composedPath() : [];
            if (!navigation.contains(event.target) && !menuToggle.contains(event.target) && path.indexOf(menuToggle) === -1) setMenuOpen(false);
        });

        navigation.querySelectorAll('[data-support-chat-open]').forEach(function (button) {
            button.addEventListener('click', function () { setMenuOpen(false); });
        });

        navigation.addEventListener('focusout', function (event) {
            if (!event.relatedTarget) return;
            window.setTimeout(function () {
                if (!navigation.contains(document.activeElement) && document.activeElement !== menuToggle) {
                    setMenuOpen(false);
                }
            }, 0);
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth > (document.body.classList.contains('landing-v2') ? 1080 : 900)) {
                setMenuOpen(false);
            }
        });
    }

    if (!document.body.classList.contains('landing-v2') && document.querySelector('.landing-v2') && 'IntersectionObserver' in window) {
        var sectionLinks = document.querySelectorAll('.landing-nav a[href^="#"]');
        var sectionObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                sectionLinks.forEach(function (link) {
                    if (link.hash === '#' + entry.target.id) {
                        link.setAttribute('aria-current', 'location');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });
            });
        }, { rootMargin: '-15% 0px -55% 0px' });
        sectionLinks.forEach(function (link) {
            var section = document.getElementById(link.hash.slice(1));
            if (section) sectionObserver.observe(section);
        });
    }

    function setAccountMenuOpen(isOpen) {
        if (!accountMenu || !accountToggle || !accountDropdown) return;
        accountMenu.classList.toggle('is-open', isOpen);
        accountDropdown.hidden = !isOpen;
        accountToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    }

    if (accountMenu && accountToggle && accountDropdown) {
        accountToggle.addEventListener('click', function (event) {
            event.preventDefault();
            setAccountMenuOpen(accountDropdown.hidden);
        });

        document.addEventListener('click', function (event) {
            if (!accountMenu.contains(event.target)) {
                setAccountMenuOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !accountDropdown.hidden) {
                setAccountMenuOpen(false);
                accountToggle.focus();
                event.preventDefault();
            }
        });

        accountMenu.addEventListener('focusout', function (event) {
            if (event.relatedTarget && !accountMenu.contains(event.relatedTarget)) {
                setAccountMenuOpen(false);
            }
        });

        accountDropdown.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setAccountMenuOpen(false);
            });
        });
    }

    function setZaloModalOpen(isOpen) {
        if (!zaloModal) return;

        zaloModal.hidden = !isOpen;
        document.body.classList.toggle('landing-modal-open', isOpen);

        if (isOpen) {
            var closeButton = zaloModal.querySelector('.landing-zalo-dialog [data-zalo-close]');
            if (closeButton) closeButton.focus();
        } else if (zaloReturnFocus) {
            zaloReturnFocus.focus();
            zaloReturnFocus = null;
        }
    }

    zaloOpenButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            zaloReturnFocus = button;
            setZaloModalOpen(true);
        });
    });

    zaloCloseButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            setZaloModalOpen(false);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && zaloModal && !zaloModal.hidden) {
            setZaloModalOpen(false);
            event.preventDefault();
        } else if (event.key === 'Tab' && zaloModal && !zaloModal.hidden) {
            var controls = zaloModal.querySelectorAll('.landing-zalo-dialog button, .landing-zalo-dialog a[href]');
            var first = controls[0], last = controls[controls.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                last.focus(); event.preventDefault();
            } else if (!event.shiftKey && document.activeElement === last) {
                first.focus(); event.preventDefault();
            }
        }
    });

    function initCustomCursor() {
        var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        var scriptUrl = document.currentScript && document.currentScript.src
            ? document.currentScript.src
            : window.location.href;
        var cursorImages = {
            normal: new URL('../images/cursor-mouse/Hatsune-Miku-Set-2ca6b40b/web/miku-normal-cursor.webp', scriptUrl).href,
            link: new URL('../images/cursor-mouse/Hatsune-Miku-Set-2ca6b40b/web/miku-link-cursor.webp', scriptUrl).href
        };
        var cursor = null;
        var cursorImage = null;
        var cursorState = 'normal';
        var x = -80;
        var y = -80;
        var rafId = null;
        var stateClasses = [
            'is-link',
            'is-text',
            'is-unavailable',
            'is-wait',
            'is-move',
            'is-resize-x',
            'is-resize-y',
            'is-resize-diagonal',
            'is-help',
            'is-precision'
        ];

        function canRunCursor() {
            return root.dataset.vynxCustomCursor !== 'off'
                && window.innerWidth >= 768
                && finePointer.matches
                && !reducedMotion.matches;
        }

        function isInteractiveTarget(target) {
            return Boolean(target && target.closest && target.closest('a, button, summary, [role="button"], .landing-button, .landing-icon-button, .landing-menu-toggle, [onclick]'));
        }

        function isTypingTarget(target) {
            return Boolean(target && target.closest && target.closest('input, textarea, select, [contenteditable="true"]'));
        }

        function isUnavailableTarget(target) {
            return Boolean(target && target.closest && target.closest('[disabled], [aria-disabled="true"], .disabled, .is-disabled'));
        }

        function getCursorValue(target) {
            var element = target && target.nodeType === 1 ? target : target && target.parentElement;

            while (element && element !== document.documentElement) {
                var value = window.getComputedStyle(element).cursor;
                if (value && value !== 'auto' && value !== 'default') {
                    return value;
                }
                element = element.parentElement;
            }

            return '';
        }

        function getCursorState(target) {
            var cursorValue = getCursorValue(target);

            if (isUnavailableTarget(target) || /not-allowed|no-drop/.test(cursorValue)) return 'unavailable';
            if (isTypingTarget(target) || /text|vertical-text/.test(cursorValue)) return 'text';
            if (/wait|progress/.test(cursorValue)) return 'wait';
            if (/move|grab|grabbing|all-scroll/.test(cursorValue)) return 'move';
            if (/ew-resize|e-resize|w-resize|col-resize/.test(cursorValue)) return 'resize-x';
            if (/ns-resize|n-resize|s-resize|row-resize/.test(cursorValue)) return 'resize-y';
            if (/nesw-resize|nwse-resize|ne-resize|nw-resize|se-resize|sw-resize/.test(cursorValue)) return 'resize-diagonal';
            if (/help/.test(cursorValue)) return 'help';
            if (/crosshair|cell/.test(cursorValue)) return 'precision';
            if (isInteractiveTarget(target) || /pointer/.test(cursorValue)) return 'link';

            return 'normal';
        }

        function setCursorState(nextState) {
            if (!cursor || !cursorImage || cursorState === nextState) return;

            cursorState = nextState;
            stateClasses.forEach(function (className) {
                cursor.classList.remove(className);
            });

            if (nextState !== 'normal') {
                cursor.classList.add('is-' + nextState);
            }

            cursorImage.src = nextState === 'link' ? cursorImages.link : cursorImages.normal;
        }

        function renderCursor() {
            rafId = null;
            if (!cursor) return;
            cursor.style.transform = 'translate3d(' + x + 'px, ' + y + 'px, 0)';
        }

        function queueRender() {
            if (rafId === null) {
                rafId = window.requestAnimationFrame(renderCursor);
            }
        }

        function handlePointerMove(event) {
            if (!cursor || event.pointerType === 'touch') return;
            x = event.clientX;
            y = event.clientY;
            cursor.classList.add('is-visible');
            setCursorState(getCursorState(event.target));
            queueRender();
        }

        function handlePointerLeave() {
            if (cursor) cursor.classList.remove('is-visible');
        }

        function enableCursor() {
            if (!canRunCursor() || cursor) return;

            cursor = document.createElement('div');
            cursor.className = 'landing-custom-cursor';
            cursor.setAttribute('aria-hidden', 'true');
            cursorImage = document.createElement('img');
            cursorImage.src = cursorImages.normal;
            cursorImage.alt = '';
            cursor.appendChild(cursorImage);
            document.body.appendChild(cursor);
            root.classList.add('landing-custom-cursor-enabled');

            window.addEventListener('pointermove', handlePointerMove, { passive: true });
            document.addEventListener('pointerleave', handlePointerLeave);
        }

        function disableCursor() {
            root.classList.remove('landing-custom-cursor-enabled');
            window.removeEventListener('pointermove', handlePointerMove);
            document.removeEventListener('pointerleave', handlePointerLeave);
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
            if (cursor) {
                cursor.remove();
                cursor = null;
                cursorImage = null;
            }
        }

        function syncCursor() {
            if (canRunCursor()) {
                enableCursor();
            } else {
                disableCursor();
            }
        }

        syncCursor();
        if (finePointer.addEventListener) {
            finePointer.addEventListener('change', syncCursor);
            reducedMotion.addEventListener('change', syncCursor);
        } else {
            finePointer.addListener(syncCursor);
            reducedMotion.addListener(syncCursor);
        }
        window.addEventListener('resize', syncCursor);
        window.addEventListener('vynx:cursor-setting-change', syncCursor);
    }

    initCustomCursor();
    syncThemeControls(getCurrentTheme());

    // Bản chụp trong lịch sử có thể có từ trước lúc đăng nhập/đăng xuất; để PHP dựng lại phần đầu trang.
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) window.location.reload();
    });
}());
