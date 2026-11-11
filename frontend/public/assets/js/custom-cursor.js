(function () {
    // VYNX-FEATURE: UI_PREFERENCES | Cursor và select tùy biến cho Console; landing được bỏ qua để không chồng hiệu ứng riêng.
    'use strict';

    var root = document.documentElement;
    var cursorDisplayScale = 0.75;
    var scriptUrl = document.currentScript && document.currentScript.src
        ? document.currentScript.src
        : window.location.href;

    if (document.body && document.body.classList.contains('vynx-landing-page')) {
        return;
    }

    function initVynxCustomCursor() {
        var finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
        var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        var cursorBaseUrl = new URL('../images/cursor-mouse/Hatsune-Miku-Set-2ca6b40b/web/', scriptUrl);
        var cursorAssets = {
            normal: { file: 'miku-normal-cursor.webp', hotspot: [1, 1] },
            help: { file: 'miku-help-cursor.webp', hotspot: [2, 2] },
            progress: { file: 'miku-progress-cursor.webp', hotspot: [1, 1] },
            wait: { file: 'miku-wait-cursor.webp', hotspot: [7, 8] },
            precision: { file: 'miku-precision-cursor.webp', hotspot: [9, 9] },
            text: { file: 'miku-text-cursor.webp', hotspot: [4, 8] },
            handwriting: { file: 'miku-handwriting-cursor.webp', hotspot: [0, 0] },
            unavailable: { file: 'miku-unavailable-cursor.webp', hotspot: [9, 9] },
            'resize-y': { file: 'miku-resize-y-cursor.webp', hotspot: [5, 11] },
            'resize-x': { file: 'miku-resize-x-cursor.webp', hotspot: [12, 5] },
            'resize-nwse': { file: 'miku-resize-nwse-cursor.webp', hotspot: [10, 10] },
            'resize-nesw': { file: 'miku-resize-nesw-cursor.webp', hotspot: [9, 10] },
            move: { file: 'miku-move-cursor.webp', hotspot: [10, 10] },
            alternate: { file: 'miku-alternate-cursor.webp', hotspot: [5, 0] },
            link: { file: 'miku-link-cursor.webp', hotspot: [5, 0] }
        };
        var stateClasses = Object.keys(cursorAssets).map(function (state) {
            return 'is-' + state;
        });
        var cursor = null;
        var cursorImage = null;
        var cursorState = '';
        var hotspotX = 0;
        var hotspotY = 0;
        var x = -80;
        var y = -80;
        var rafId = null;
        var enhancedSelects = [];
        var openSelectController = null;
        var selectObserver = null;
        var selectSequence = 0;

        function canRunCursor() {
            // VYNX-FEATURE: UI_PREFERENCES | Chỉ bật trên desktop/pointer fine, khi asset sẵn sàng và không reduced-motion hoặc cờ tắt.
            return root.dataset.vynxCustomCursor !== 'off'
                && window.innerWidth >= 768
                && finePointer.matches
                && !reducedMotion.matches
                && cursorAssets.normal.ready === true;
        }

        function shouldSkipSelect(select) {
            // VYNX-FEATURE: UI_PREFERENCES | Không bọc lại multiple, listbox, Select2 hay select được đánh dấu native.
            if (!select || select.tagName !== 'SELECT' || select.dataset.vynxSelectEnhanced === 'true') {
                return true;
            }

            return select.multiple
                || (select.size && select.size > 1)
                || select.matches('.select2, .select2-hidden-accessible, .select2bs4, [data-toggle="select2"], [data-vynx-native-select]')
                || Boolean(select.closest('.select2-container'));
        }

        function getSelectAccessibleName(select) {
            var ariaLabel = select.getAttribute('aria-label');
            if (ariaLabel) return ariaLabel;
            if (select.labels && select.labels.length) {
                return select.labels[0].textContent.trim();
            }
            return select.getAttribute('title') || select.name || 'Chọn một giá trị';
        }

        function getEnabledOptionButtons(controller) {
            return controller.optionButtons.filter(function (button) {
                return !button.disabled;
            });
        }

        function positionSelectMenu(controller) {
            if (!controller || controller.menu.hidden) return;

            var triggerRect = controller.trigger.getBoundingClientRect();
            var viewportWidth = document.documentElement.clientWidth;
            var viewportHeight = document.documentElement.clientHeight;
            var viewportMargin = 8;
            var gap = 6;
            var menuWidth = Math.min(
                Math.max(triggerRect.width, 180),
                Math.max(180, viewportWidth - (viewportMargin * 2))
            );

            controller.menu.style.width = menuWidth + 'px';
            controller.menu.style.maxHeight = '320px';
            controller.menu.style.visibility = 'hidden';

            var desiredHeight = Math.min(controller.menu.scrollHeight + 2, 320);
            var availableBelow = viewportHeight - triggerRect.bottom - gap - viewportMargin;
            var availableAbove = triggerRect.top - gap - viewportMargin;
            var openAbove = availableBelow < Math.min(desiredHeight, 180) && availableAbove > availableBelow;
            var availableHeight = openAbove ? availableAbove : availableBelow;
            var menuHeight = Math.min(desiredHeight, Math.max(80, availableHeight));
            var left = Math.min(
                Math.max(viewportMargin, triggerRect.left),
                Math.max(viewportMargin, viewportWidth - menuWidth - viewportMargin)
            );
            var top = openAbove
                ? Math.max(viewportMargin, triggerRect.top - gap - menuHeight)
                : Math.min(viewportHeight - menuHeight - viewportMargin, triggerRect.bottom + gap);

            controller.menu.style.left = left + 'px';
            controller.menu.style.top = top + 'px';
            controller.menu.style.maxHeight = menuHeight + 'px';
            controller.menu.style.visibility = 'visible';
            controller.wrapper.classList.toggle('is-open-above', openAbove);
        }

        function focusSelectOption(controller, button) {
            if (!button) return;
            button.focus({ preventScroll: true });

            var optionTop = button.offsetTop;
            var optionBottom = optionTop + button.offsetHeight;
            if (optionTop < controller.menu.scrollTop) {
                controller.menu.scrollTop = optionTop;
            } else if (optionBottom > controller.menu.scrollTop + controller.menu.clientHeight) {
                controller.menu.scrollTop = optionBottom - controller.menu.clientHeight;
            }
        }

        function closeSelectMenu(controller, restoreFocus) {
            if (!controller || controller.menu.hidden) return;
            controller.menu.hidden = true;
            controller.trigger.setAttribute('aria-expanded', 'false');
            controller.wrapper.classList.remove('is-open', 'is-open-above');
            if (openSelectController === controller) {
                openSelectController = null;
            }
            if (restoreFocus) {
                controller.trigger.focus({ preventScroll: true });
            }
        }

        function openSelectMenu(controller, focusDirection) {
            if (!controller || controller.select.disabled) return;
            if (openSelectController && openSelectController !== controller) {
                closeSelectMenu(openSelectController, false);
            }

            controller.refresh();
            controller.menu.hidden = false;
            controller.trigger.setAttribute('aria-expanded', 'true');
            controller.wrapper.classList.add('is-open');
            openSelectController = controller;
            positionSelectMenu(controller);

            var enabledButtons = getEnabledOptionButtons(controller);
            var selectedButton = controller.optionButtons.find(function (button) {
                return button.getAttribute('aria-selected') === 'true' && !button.disabled;
            });
            if (focusDirection === 'last') {
                focusSelectOption(controller, enabledButtons[enabledButtons.length - 1]);
            } else {
                focusSelectOption(controller, selectedButton || enabledButtons[0]);
            }
        }

        function chooseSelectOption(controller, optionIndex) {
            var option = controller.select.options[optionIndex];
            if (!option || option.disabled || controller.select.disabled) return;

            controller.select.selectedIndex = optionIndex;
            controller.sync();
            closeSelectMenu(controller, true);
            controller.select.dispatchEvent(new Event('input', { bubbles: true }));
            controller.select.dispatchEvent(new Event('change', { bubbles: true }));
        }

        function moveSelectFocus(controller, direction) {
            var enabledButtons = getEnabledOptionButtons(controller);
            if (!enabledButtons.length) return;
            var currentIndex = enabledButtons.indexOf(document.activeElement);
            var nextIndex = currentIndex < 0
                ? (direction > 0 ? 0 : enabledButtons.length - 1)
                : (currentIndex + direction + enabledButtons.length) % enabledButtons.length;
            focusSelectOption(controller, enabledButtons[nextIndex]);
        }

        function handleSelectTypeahead(controller, key) {
            window.clearTimeout(controller.typeaheadTimer);
            controller.typeahead += key.toLocaleLowerCase('vi');
            controller.typeaheadTimer = window.setTimeout(function () {
                controller.typeahead = '';
            }, 650);

            var match = controller.optionButtons.find(function (button) {
                return !button.disabled
                    && button.textContent.trim().toLocaleLowerCase('vi').startsWith(controller.typeahead);
            });
            focusSelectOption(controller, match);
        }

        function buildSelectMenu(controller) {
            controller.menu.replaceChildren();
            controller.optionButtons = [];

            Array.prototype.forEach.call(controller.select.children, function (child) {
                var options = [];
                if (child.tagName === 'OPTGROUP') {
                    var groupLabel = document.createElement('div');
                    groupLabel.className = 'vynx-select__group';
                    groupLabel.textContent = child.label;
                    controller.menu.appendChild(groupLabel);
                    options = Array.prototype.slice.call(child.children);
                } else if (child.tagName === 'OPTION') {
                    options = [child];
                }

                options.forEach(function (option) {
                    var optionIndex = Array.prototype.indexOf.call(controller.select.options, option);
                    var optionButton = document.createElement('button');
                    optionButton.type = 'button';
                    optionButton.className = 'vynx-select__option';
                    optionButton.setAttribute('role', 'option');
                    optionButton.setAttribute('tabindex', '-1');
                    optionButton.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                    optionButton.disabled = option.disabled || Boolean(option.parentElement && option.parentElement.disabled);
                    optionButton.textContent = option.textContent;
                    optionButton.dataset.optionIndex = String(optionIndex);
                    optionButton.addEventListener('click', function () {
                        chooseSelectOption(controller, optionIndex);
                    });
                    controller.menu.appendChild(optionButton);
                    controller.optionButtons.push(optionButton);
                });
            });
        }

        function createSelectEnhancement(select) {
            // VYNX-FEATURE: UI_PREFERENCES | Giữ select gốc làm nguồn value/form, đo kích thước và tạo nút/menu có điều hướng bàn phím.
            if (shouldSkipSelect(select)) return null;

            var selectRect = select.getBoundingClientRect();
            var selectStyles = window.getComputedStyle(select);
            var measuredWidth = Math.ceil(selectRect.width);
            var measuredHeight = Math.ceil(selectRect.height);
            var controller = {
                select: select,
                originalTabIndex: select.getAttribute('tabindex'),
                originalAriaHidden: select.getAttribute('aria-hidden'),
                originalInlineMargin: select.style.getPropertyValue('margin'),
                originalInlineMarginPriority: select.style.getPropertyPriority('margin'),
                optionButtons: [],
                typeahead: '',
                typeaheadTimer: null
            };
            var wrapper = document.createElement('span');
            var trigger = document.createElement('button');
            var triggerLabel = document.createElement('span');
            var menu = document.createElement('div');
            var menuId = 'vynx-select-menu-' + (++selectSequence);

            wrapper.className = 'vynx-select';
            if (select.classList.contains('w-auto')) wrapper.classList.add('is-auto-width');
            if (select.classList.contains('form-select-sm') || select.classList.contains('form-control-sm')) {
                wrapper.classList.add('is-small');
            }
            if (measuredWidth > 0) {
                wrapper.style.setProperty('--vynx-select-measured-width', measuredWidth + 'px');
            }
            if (measuredHeight > 0) {
                wrapper.style.setProperty('--vynx-select-measured-height', measuredHeight + 'px');
            }
            wrapper.style.setProperty('--vynx-select-radius', selectStyles.borderRadius);
            wrapper.style.setProperty('--vynx-select-font-size', selectStyles.fontSize);
            wrapper.style.setProperty('--vynx-select-font-weight', selectStyles.fontWeight);
            wrapper.style.marginTop = selectStyles.marginTop;
            wrapper.style.marginRight = selectStyles.marginRight;
            wrapper.style.marginBottom = selectStyles.marginBottom;
            wrapper.style.marginLeft = selectStyles.marginLeft;
            select.style.setProperty('margin', '0', 'important');

            trigger.type = 'button';
            trigger.className = 'vynx-select__trigger';
            trigger.setAttribute('role', 'combobox');
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.setAttribute('aria-controls', menuId);
            trigger.setAttribute('aria-label', getSelectAccessibleName(select));
            triggerLabel.className = 'vynx-select__value';
            trigger.appendChild(triggerLabel);

            menu.id = menuId;
            menu.className = 'vynx-select__menu';
            menu.setAttribute('role', 'listbox');
            menu.hidden = true;

            controller.wrapper = wrapper;
            controller.trigger = trigger;
            controller.triggerLabel = triggerLabel;
            controller.menu = menu;
            controller.refresh = function () {
                buildSelectMenu(controller);
                controller.sync();
            };
            controller.sync = function () {
                var selectedOption = select.options[select.selectedIndex];
                triggerLabel.textContent = selectedOption ? selectedOption.textContent : 'Chọn một giá trị';
                trigger.disabled = select.disabled;
                trigger.setAttribute('aria-disabled', select.disabled ? 'true' : 'false');
                controller.optionButtons.forEach(function (button) {
                    button.setAttribute(
                        'aria-selected',
                        Number(button.dataset.optionIndex) === select.selectedIndex ? 'true' : 'false'
                    );
                });
            };

            select.dataset.vynxSelectEnhanced = 'true';
            select.classList.add('vynx-select__native');
            select.setAttribute('tabindex', '-1');
            select.setAttribute('aria-hidden', 'true');
            select.insertAdjacentElement('afterend', wrapper);
            wrapper.appendChild(trigger);
            document.body.appendChild(menu);
            controller.refresh();

            controller.handleTriggerClick = function () {
                if (menu.hidden) {
                    openSelectMenu(controller, 'selected');
                } else {
                    closeSelectMenu(controller, false);
                }
            };
            controller.handleTriggerKeydown = function (event) {
                if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openSelectMenu(controller, 'first');
                } else if (event.key === 'ArrowUp') {
                    event.preventDefault();
                    openSelectMenu(controller, 'last');
                }
            };
            controller.handleMenuKeydown = function (event) {
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    moveSelectFocus(controller, event.key === 'ArrowDown' ? 1 : -1);
                } else if (event.key === 'Home' || event.key === 'End') {
                    event.preventDefault();
                    var enabledButtons = getEnabledOptionButtons(controller);
                    focusSelectOption(controller, event.key === 'Home' ? enabledButtons[0] : enabledButtons[enabledButtons.length - 1]);
                } else if (event.key === 'Enter' || event.key === ' ') {
                    if (document.activeElement && document.activeElement.matches('.vynx-select__option')) {
                        event.preventDefault();
                        chooseSelectOption(controller, Number(document.activeElement.dataset.optionIndex));
                    }
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeSelectMenu(controller, true);
                } else if (event.key === 'Tab') {
                    closeSelectMenu(controller, false);
                } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                    handleSelectTypeahead(controller, event.key);
                }
            };
            controller.handleNativeChange = function () {
                controller.refresh();
            };
            controller.handleNativeFocus = function () {
                trigger.focus({ preventScroll: true });
            };
            controller.handleFormReset = function () {
                window.setTimeout(controller.refresh, 0);
            };

            trigger.addEventListener('click', controller.handleTriggerClick);
            trigger.addEventListener('keydown', controller.handleTriggerKeydown);
            menu.addEventListener('keydown', controller.handleMenuKeydown);
            select.addEventListener('change', controller.handleNativeChange);
            select.addEventListener('focus', controller.handleNativeFocus);
            if (select.form) select.form.addEventListener('reset', controller.handleFormReset);

            enhancedSelects.push(controller);
            return controller;
        }

        function destroySelectEnhancement(controller) {
            // VYNX-FEATURE: UI_PREFERENCES | Khi tắt hoặc tháo DOM phải nhả listener/timer và khôi phục margin, tabindex, aria gốc của select.
            if (!controller) return;
            closeSelectMenu(controller, false);
            window.clearTimeout(controller.typeaheadTimer);
            controller.trigger.removeEventListener('click', controller.handleTriggerClick);
            controller.trigger.removeEventListener('keydown', controller.handleTriggerKeydown);
            controller.menu.removeEventListener('keydown', controller.handleMenuKeydown);
            controller.select.removeEventListener('change', controller.handleNativeChange);
            controller.select.removeEventListener('focus', controller.handleNativeFocus);
            if (controller.select.form) {
                controller.select.form.removeEventListener('reset', controller.handleFormReset);
            }

            controller.select.classList.remove('vynx-select__native');
            delete controller.select.dataset.vynxSelectEnhanced;
            if (controller.originalInlineMargin) {
                controller.select.style.setProperty(
                    'margin',
                    controller.originalInlineMargin,
                    controller.originalInlineMarginPriority
                );
            } else {
                controller.select.style.removeProperty('margin');
            }
            if (controller.originalTabIndex === null) {
                controller.select.removeAttribute('tabindex');
            } else {
                controller.select.setAttribute('tabindex', controller.originalTabIndex);
            }
            if (controller.originalAriaHidden === null) {
                controller.select.removeAttribute('aria-hidden');
            } else {
                controller.select.setAttribute('aria-hidden', controller.originalAriaHidden);
            }
            controller.wrapper.remove();
            controller.menu.remove();
        }

        function enhanceSelectsWithin(rootNode) {
            if (!rootNode || !canRunCursor()) return;
            if (rootNode.matches && rootNode.matches('select')) {
                createSelectEnhancement(rootNode);
            }
            if (rootNode.querySelectorAll) {
                rootNode.querySelectorAll('select').forEach(createSelectEnhancement);
            }
        }

        function syncSelectEnhancements() {
            if (canRunCursor()) {
                enhanceSelectsWithin(document);
                return;
            }

            enhancedSelects.slice().forEach(destroySelectEnhancement);
            enhancedSelects = [];
        }

        function startSelectObserver() {
            // VYNX-FEATURE: UI_PREFERENCES | Theo dõi select thêm/đổi option và dọn controller bị tháo, không cần reload trang để đồng bộ.
            if (selectObserver || !window.MutationObserver) return;
            selectObserver = new MutationObserver(function (mutations) {
                mutations.forEach(function (mutation) {
                    if (mutation.type === 'childList') {
                        mutation.addedNodes.forEach(enhanceSelectsWithin);
                    }

                    var ownerSelect = mutation.target && mutation.target.closest
                        ? mutation.target.closest('select')
                        : null;
                    if (ownerSelect && ownerSelect.dataset.vynxSelectEnhanced === 'true') {
                        var controller = enhancedSelects.find(function (item) {
                            return item.select === ownerSelect;
                        });
                        if (controller) controller.refresh();
                    }
                });

                enhancedSelects = enhancedSelects.filter(function (controller) {
                    if (document.documentElement.contains(controller.select)) return true;
                    destroySelectEnhancement(controller);
                    return false;
                });
            });
            selectObserver.observe(document.body, {
                childList: true,
                subtree: true,
                characterData: true,
                attributes: true,
                attributeFilter: ['disabled', 'selected', 'label']
            });
        }

        function handleDocumentPointerDown(event) {
            if (!openSelectController) return;
            if (openSelectController.wrapper.contains(event.target) || openSelectController.menu.contains(event.target)) {
                return;
            }
            closeSelectMenu(openSelectController, false);
        }

        function handleViewportChange() {
            syncCursor();
            if (openSelectController) positionSelectMenu(openSelectController);
        }

        function preloadCursorAssets() {
            Object.keys(cursorAssets).forEach(function (state) {
                var asset = cursorAssets[state];
                var preloadImage = new Image();

                asset.url = new URL(asset.file, cursorBaseUrl).href;
                asset.ready = false;
                asset.failed = false;
                asset.preloadImage = preloadImage;

                preloadImage.onload = function () {
                    asset.ready = true;
                    if (state === 'normal') {
                        syncCursor();
                    }
                    if (cursor && cursorState === state) {
                        applyCursorAsset(state);
                    }
                };
                preloadImage.onerror = function () {
                    asset.failed = true;
                    if (state === 'normal') {
                        disableCursor();
                    }
                };
                preloadImage.src = asset.url;
            });
        }

        function closestElement(target, selector) {
            if (!target) return null;
            var element = target.nodeType === 1 ? target : target.parentElement;
            return element && element.closest ? element.closest(selector) : null;
        }

        function getExplicitCursorState(target) {
            var owner = closestElement(target, '[data-cursor-state]');
            if (!owner) return '';
            var state = owner.getAttribute('data-cursor-state') || '';
            return Object.prototype.hasOwnProperty.call(cursorAssets, state) ? state : '';
        }

        function isInteractiveTarget(target) {
            return Boolean(closestElement(
                target,
                'a, button, summary, select, label[for], [role="button"], .btn, .pc-link, .dropdown-item, [data-bs-toggle], [data-toggle], [onclick], input[type="button"], input[type="submit"], input[type="reset"], input[type="checkbox"], input[type="radio"], input[type="range"], input[type="file"]'
            ));
        }

        function isTypingTarget(target) {
            var field = closestElement(target, 'input, textarea, [contenteditable="true"], .cke');
            if (!field) return false;
            if (!field.matches('input')) return true;
            return !/^(button|submit|reset|checkbox|radio|range|color|file|image)$/i.test(field.type || 'text');
        }

        function isUnavailableTarget(target) {
            return Boolean(closestElement(target, '[disabled], [aria-disabled="true"], .disabled, .is-disabled, .btn.disabled'));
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
            var explicitState = getExplicitCursorState(target);
            var cursorValue = getCursorValue(target);

            if (explicitState) return explicitState;
            if (isUnavailableTarget(target) || /not-allowed|no-drop/.test(cursorValue)) return 'unavailable';
            if (isTypingTarget(target) || /text|vertical-text/.test(cursorValue)) return 'text';
            if (/progress/.test(cursorValue)) return 'progress';
            if (/wait/.test(cursorValue)) return 'wait';
            if (/nwse-resize|nw-resize|se-resize/.test(cursorValue)) return 'resize-nwse';
            if (/nesw-resize|ne-resize|sw-resize/.test(cursorValue)) return 'resize-nesw';
            if (/ew-resize|e-resize|w-resize|col-resize/.test(cursorValue)) return 'resize-x';
            if (/ns-resize|n-resize|s-resize|row-resize/.test(cursorValue)) return 'resize-y';
            if (/move|grab|grabbing|all-scroll/.test(cursorValue)) return 'move';
            if (/help/.test(cursorValue)) return 'help';
            if (/crosshair|cell/.test(cursorValue)) return 'precision';
            if (/alias|copy/.test(cursorValue)) return 'alternate';
            if (isInteractiveTarget(target) || /pointer/.test(cursorValue)) return 'link';

            return 'normal';
        }

        function applyCursorAsset(state) {
            if (!cursor || !cursorImage) return;

            var asset = cursorAssets[state];
            if (!asset || !asset.ready) {
                asset = cursorAssets.normal;
            }
            if (!asset || !asset.ready) {
                disableCursor();
                return;
            }

            cursorImage.src = asset.url;
            hotspotX = asset.hotspot[0] * cursorDisplayScale;
            hotspotY = asset.hotspot[1] * cursorDisplayScale;
            queueRender();
        }

        function setCursorState(nextState) {
            if (!cursor || !cursorImage || cursorState === nextState) return;

            cursorState = Object.prototype.hasOwnProperty.call(cursorAssets, nextState)
                ? nextState
                : 'normal';
            stateClasses.forEach(function (className) {
                cursor.classList.remove(className);
            });
            cursor.classList.add('is-' + cursorState);
            applyCursorAsset(cursorState);
        }

        function renderCursor() {
            rafId = null;
            if (!cursor) return;
            cursor.style.transform = 'translate3d('
                + (x - hotspotX) + 'px, '
                + (y - hotspotY) + 'px, 0)';
        }

        function queueRender() {
            // VYNX-FEATURE: UI_PREFERENCES | Gộp pointermove thành tối đa một requestAnimationFrame đang chờ để giảm cập nhật transform thừa.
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
            cursor.className = 'vynx-custom-cursor';
            cursor.setAttribute('aria-hidden', 'true');

            cursorImage = document.createElement('img');
            cursorImage.alt = '';
            cursorImage.draggable = false;

            cursor.appendChild(cursorImage);
            document.body.appendChild(cursor);
            cursorState = '';
            setCursorState('normal');
            root.classList.add('vynx-custom-cursor-enabled');

            window.addEventListener('pointermove', handlePointerMove, { passive: true });
            window.addEventListener('blur', handlePointerLeave);
            document.addEventListener('pointerleave', handlePointerLeave);
        }

        function disableCursor() {
            // VYNX-FEATURE: UI_PREFERENCES | Tắt phải hủy RAF/listener và node cursor; syncSelectEnhancements riêng khôi phục select native.
            root.classList.remove('vynx-custom-cursor-enabled');
            window.removeEventListener('pointermove', handlePointerMove);
            window.removeEventListener('blur', handlePointerLeave);
            document.removeEventListener('pointerleave', handlePointerLeave);

            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }

            if (cursor) {
                cursor.remove();
                cursor = null;
                cursorImage = null;
                cursorState = '';
            }
        }

        function syncCursor() {
            if (canRunCursor()) {
                enableCursor();
            } else {
                disableCursor();
            }
            syncSelectEnhancements();
        }

        preloadCursorAssets();
        startSelectObserver();
        document.addEventListener('pointerdown', handleDocumentPointerDown, true);
        window.addEventListener('scroll', function () {
            if (openSelectController) positionSelectMenu(openSelectController);
        }, true);
        syncCursor();

        if (finePointer.addEventListener) {
            finePointer.addEventListener('change', syncCursor);
            reducedMotion.addEventListener('change', syncCursor);
        } else {
            finePointer.addListener(syncCursor);
            reducedMotion.addListener(syncCursor);
        }

        window.addEventListener('resize', handleViewportChange);
        window.addEventListener('vynx:cursor-setting-change', syncCursor);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initVynxCustomCursor);
    } else {
        initVynxCustomCursor();
    }
}());
