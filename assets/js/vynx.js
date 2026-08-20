const mobileMenuBtn = document.getElementById("mobile-menu-btn");
const mobileMenu = document.getElementById("mobile-menu");
const siteHeader = document.querySelector("[data-site-header]");

if (siteHeader) {
    const setHeaderScrollState = () => {
        siteHeader.classList.toggle("is-scrolled", window.scrollY > 18);
    };

    setHeaderScrollState();
    window.addEventListener("scroll", setHeaderScrollState, { passive: true });
}

if (mobileMenuBtn && mobileMenu) {
    const setMobileMenuState = (isOpen) => {
        mobileMenu.classList.toggle("hidden", !isOpen);
        mobileMenu.classList.toggle("is-open", isOpen);
        mobileMenuBtn.classList.toggle("is-open", isOpen);
        mobileMenu.setAttribute("aria-hidden", String(!isOpen));
        document.body.classList.toggle("vynx-menu-open", isOpen);
        mobileMenuBtn.setAttribute("aria-expanded", String(isOpen));
        mobileMenuBtn.setAttribute("aria-label", isOpen ? "Đóng menu" : "Mở menu");
        const icon = mobileMenuBtn.querySelector(".material-symbols-outlined");
        if (icon) {
            icon.textContent = isOpen ? "close" : "menu";
        }
    };

    mobileMenuBtn.addEventListener("click", () => {
        setMobileMenuState(mobileMenu.classList.contains("hidden"));
    });

    mobileMenu.querySelectorAll("a, [data-mobile-menu-close]").forEach((control) => {
        control.addEventListener("click", () => setMobileMenuState(false));
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && !mobileMenu.classList.contains("hidden")) {
            setMobileMenuState(false);
        }
    });
}

const revealElements = document.querySelectorAll(".reveal");

if ("IntersectionObserver" in window && revealElements.length > 0) {
    const revealObserver = new IntersectionObserver((entries, observer) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add("active");
                observer.unobserve(entry.target);
            }
        });
    }, {
        rootMargin: "0px 0px -12% 0px",
        threshold: 0.08,
    });

    revealElements.forEach((element) => revealObserver.observe(element));
} else {
    revealElements.forEach((element) => element.classList.add("active"));
}

const typewriterTarget = document.querySelector("[data-vynx-typewriter]");

if (typewriterTarget) {
    let phrases = [];

    try {
        phrases = JSON.parse(typewriterTarget.dataset.phrases || "[]");
    } catch (error) {
        phrases = [];
    }

    phrases = phrases.filter((phrase) => typeof phrase === "string" && phrase.trim() !== "");

    const longestPhrase = phrases.reduce((longest, phrase) => (phrase.length > longest.length ? phrase : longest), "");
    const typeSlot = Math.max(longestPhrase.length + 1, typewriterTarget.textContent.length + 1, 14);
    typewriterTarget.closest(".vynx-type-line")?.style.setProperty("--vynx-type-slot", `${typeSlot}ch`);

    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (phrases.length > 1 && !reduceMotion) {
        let phraseIndex = 0;
        let charIndex = typewriterTarget.textContent.length;
        let isDeleting = true;

        const tick = () => {
            const current = phrases[phraseIndex] || "";

            if (isDeleting) {
                charIndex -= 1;
                typewriterTarget.textContent = current.slice(0, Math.max(0, charIndex));

                if (charIndex <= 0) {
                    isDeleting = false;
                    phraseIndex = (phraseIndex + 1) % phrases.length;
                    window.setTimeout(tick, 180);
                    return;
                }

                window.setTimeout(tick, 18);
                return;
            }

            const next = phrases[phraseIndex] || "";
            charIndex += 1;
            typewriterTarget.textContent = next.slice(0, charIndex);

            if (charIndex >= next.length) {
                isDeleting = true;
                window.setTimeout(tick, 3200);
                return;
            }

            window.setTimeout(tick, 28);
        };

        window.setTimeout(tick, 3200);
    }
}

document.querySelectorAll("[data-demo-form]").forEach((form) => {
    form.addEventListener("submit", (event) => {
        event.preventDefault();
        const feedback = form.querySelector("[data-form-feedback]");
        const submit = form.querySelector('button[type="submit"]');
        const original = submit ? submit.textContent : "";

        if (submit) {
            submit.disabled = true;
            submit.textContent = "Đang xử lý...";
        }

        window.setTimeout(() => {
            if (submit) {
                submit.disabled = false;
                submit.textContent = original;
            }
            if (feedback) {
                feedback.textContent = "Giao diện đã nhận thao tác. Khi nối backend, bước này sẽ gửi dữ liệu thật.";
            }
        }, 650);
    });
});

const accountShell = document.querySelector("[data-account-shell]");
const sidebarToggle = document.querySelector("[data-sidebar-toggle]");

if (accountShell && sidebarToggle) {
    sidebarToggle.addEventListener("click", () => {
        const isCollapsed = accountShell.classList.toggle("is-sidebar-collapsed");
        sidebarToggle.setAttribute("aria-expanded", String(!isCollapsed));
        sidebarToggle.setAttribute("aria-label", isCollapsed ? "Mở rộng menu tài khoản" : "Thu gọn menu tài khoản");

        const icon = sidebarToggle.querySelector(".material-symbols-outlined");
        if (icon) {
            icon.textContent = isCollapsed ? "chevron_right" : "chevron_left";
        }
    });
}

const avatarActions = document.querySelector(".vynx-avatar-actions");

if (avatarActions) {
    const avatarMenu = avatarActions.querySelector(".vynx-avatar-actions-menu");
    const syncAvatarMenuOpenState = () => {
        document.body.classList.toggle("vynx-avatar-modal-open", avatarActions.open);
    };
    const positionAvatarMenu = () => {
        if (!avatarMenu || !avatarActions.open) {
            return;
        }

        const container = avatarActions.closest(".vynx-account-card") || document.body;
        const content = avatarActions.closest(".vynx-account-page")?.querySelector(".vynx-account-content");
        const rect = container.getBoundingClientRect();
        const contentRect = content ? content.getBoundingClientRect() : null;
        const centerX = contentRect ? contentRect.left + contentRect.width / 2 : window.innerWidth / 2;
        const top = window.innerWidth <= 900 ? 92 : 92;

        avatarMenu.style.setProperty("--avatar-menu-left", `${centerX - rect.left}px`);
        avatarMenu.style.setProperty("--avatar-menu-top", `${top - rect.top}px`);
        avatarActions.style.setProperty("--avatar-backdrop-top", `${80 - rect.top}px`);
    };

    avatarActions.querySelectorAll("[data-avatar-close]").forEach((button) => {
        button.addEventListener("click", () => {
            avatarActions.removeAttribute("open");
        });
    });

    avatarActions.addEventListener("toggle", () => {
        syncAvatarMenuOpenState();
        positionAvatarMenu();
    });
    window.addEventListener("resize", positionAvatarMenu);

    document.addEventListener("click", (event) => {
        if (event.target.closest("[data-avatar-crop-modal]")) {
            return;
        }

        if (!avatarActions.contains(event.target)) {
            avatarActions.removeAttribute("open");
            syncAvatarMenuOpenState();
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
            avatarActions.removeAttribute("open");
            syncAvatarMenuOpenState();
        }
    });
}

const avatarFileInput = document.querySelector(".vynx-file-input");
const avatarFileName = document.querySelector("[data-file-name]");
const avatarFrameFileInput = document.querySelector(".vynx-frame-file-input");
const avatarFrameFileName = document.querySelector("[data-frame-file-name]");
let avatarObjectUrl = "";
const avatarCropModal = document.querySelector("[data-avatar-crop-modal]");
const avatarCropStage = document.querySelector("[data-avatar-crop-stage]");
const avatarCropImage = document.querySelector("[data-avatar-crop-image]");
const avatarCropZoom = document.querySelector("[data-avatar-crop-zoom]");
const avatarCropConfirm = document.querySelector("[data-avatar-crop-confirm]");
const avatarCropCancelButtons = document.querySelectorAll("[data-avatar-crop-cancel]");
const vynxAvatarPreviewStacks = document.querySelectorAll("[data-avatar-preview], .vynx-account-side-head .vynx-avatar-stack, .vynx-user-avatar");
let avatarCroppedUrl = "";
let avatarBaseScale = 1;
let avatarZoom = 1;
let avatarOffsetX = 0;
let avatarOffsetY = 0;
let avatarDragStart = null;
let avatarCropConfirmed = false;

const vynxSetAvatarPreview = (src) => {
    vynxAvatarPreviewStacks.forEach((preview) => {
        let image = preview.querySelector(".vynx-avatar-img");
        const initials = preview.querySelector(".vynx-avatar-initials");
        const frame = preview.querySelector(".vynx-avatar-frame, .vynx-user-avatar-frame");

        if (initials) {
            initials.remove();
        }

        if (!image) {
            image = document.createElement("img");
            image.className = "vynx-avatar-img";
            image.alt = "Avatar đang chọn";
            if (frame) {
                preview.insertBefore(image, frame);
            } else {
                preview.appendChild(image);
            }
        }

        image.src = src;
        preview.classList.add("has-image");
    });
};

const vynxSetAvatarFramePreview = (frameUrl, frameKey) => {
    vynxAvatarPreviewStacks.forEach((preview) => {
        Array.from(preview.classList)
            .filter((className) => className.startsWith("vynx-frame-"))
            .forEach((className) => preview.classList.remove(className));

        let frame = preview.querySelector(".vynx-avatar-frame, .vynx-user-avatar-frame");
        const isHeaderAvatar = preview.classList.contains("vynx-user-avatar");
        const frameClass = isHeaderAvatar ? "vynx-user-avatar-frame" : "vynx-avatar-frame";
        const image = preview.querySelector(".vynx-avatar-img, img:not(.vynx-user-avatar-frame):not(.vynx-avatar-frame)");

        if (!frameUrl) {
            if (frame) {
                frame.remove();
            }
            preview.classList.remove("has-frame");
            return;
        }

        if (!frame) {
            frame = document.createElement("img");
            frame.className = frameClass;
            frame.alt = "";
            frame.setAttribute("aria-hidden", "true");
            if (image) {
                image.insertAdjacentElement("afterend", frame);
            } else {
                preview.appendChild(frame);
            }
        }

        frame.src = frameUrl;
        preview.classList.add("has-frame");
        if (frameKey) {
            preview.classList.add(`vynx-frame-${frameKey}`);
        }
    });
};

const vynxCropBox = () => {
    const stageRect = avatarCropStage.getBoundingClientRect();
    const size = Math.min(420, window.innerWidth * 0.72, window.innerHeight * 0.58, stageRect.width - 32, stageRect.height - 32);
    return { stageRect, size: Math.max(180, size) };
};

const vynxClampAvatarOffset = () => {
    if (!avatarCropImage || !avatarCropImage.naturalWidth || !avatarCropStage) {
        return;
    }

    const { size } = vynxCropBox();
    const scale = avatarBaseScale * avatarZoom;
    const scaledWidth = avatarCropImage.naturalWidth * scale;
    const scaledHeight = avatarCropImage.naturalHeight * scale;
    const maxX = Math.max(0, (scaledWidth - size) / 2);
    const maxY = Math.max(0, (scaledHeight - size) / 2);
    avatarOffsetX = Math.min(maxX, Math.max(-maxX, avatarOffsetX));
    avatarOffsetY = Math.min(maxY, Math.max(-maxY, avatarOffsetY));
};

const vynxRenderAvatarCrop = () => {
    if (!avatarCropImage || !avatarCropImage.naturalWidth) {
        return;
    }

    vynxClampAvatarOffset();
    const scale = avatarBaseScale * avatarZoom;
    avatarCropImage.style.width = `${avatarCropImage.naturalWidth * scale}px`;
    avatarCropImage.style.height = `${avatarCropImage.naturalHeight * scale}px`;
    avatarCropImage.style.transform = `translate(-50%, -50%) translate(${avatarOffsetX}px, ${avatarOffsetY}px)`;
};

const vynxOpenAvatarCrop = (file) => {
    if (!avatarCropModal || !avatarCropImage || !avatarCropZoom) {
        return;
    }

    if (avatarObjectUrl) {
        URL.revokeObjectURL(avatarObjectUrl);
    }

    avatarCropConfirmed = false;
    avatarObjectUrl = URL.createObjectURL(file);
    avatarCropImage.src = avatarObjectUrl;
    avatarCropZoom.value = "1";
    avatarZoom = 1;
    avatarOffsetX = 0;
    avatarOffsetY = 0;
    avatarCropModal.hidden = false;
    document.body.style.overflow = "hidden";
};

const vynxCloseAvatarCrop = (resetInput = true) => {
    if (!avatarCropModal) {
        return;
    }

    avatarCropModal.hidden = true;
    document.body.style.overflow = "";
    avatarDragStart = null;
    avatarCropStage?.classList.remove("is-dragging");

    if (resetInput && !avatarCropConfirmed && avatarFileInput) {
        avatarFileInput.value = "";
        if (avatarFileName) {
            avatarFileName.textContent = "JPG, PNG, WEBP hoặc GIF, tối đa 8MB";
        }
    }
};

if (avatarFileInput) {
    avatarFileInput.addEventListener("change", (event) => {
        const file = avatarFileInput.files && avatarFileInput.files[0] ? avatarFileInput.files[0] : null;
        if (!file || !file.type.startsWith("image/") || !avatarCropModal) {
            return;
        }

        event.stopImmediatePropagation();
        if (avatarFileName) {
            avatarFileName.textContent = file.name;
        }
        vynxOpenAvatarCrop(file);
    }, true);
}

if (avatarCropImage) {
    avatarCropImage.addEventListener("load", () => {
        const { size } = vynxCropBox();
        avatarBaseScale = Math.max(size / avatarCropImage.naturalWidth, size / avatarCropImage.naturalHeight);
        avatarZoom = Number.parseFloat(avatarCropZoom?.value || "1");
        avatarOffsetX = 0;
        avatarOffsetY = 0;
        vynxRenderAvatarCrop();
    });
}

if (avatarCropZoom) {
    avatarCropZoom.addEventListener("input", () => {
        avatarZoom = Number.parseFloat(avatarCropZoom.value || "1");
        vynxRenderAvatarCrop();
    });
}

if (avatarCropStage) {
    avatarCropStage.addEventListener("pointerdown", (event) => {
        avatarDragStart = {
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            offsetX: avatarOffsetX,
            offsetY: avatarOffsetY,
        };
        avatarCropStage.setPointerCapture(event.pointerId);
        avatarCropStage.classList.add("is-dragging");
    });

    avatarCropStage.addEventListener("pointermove", (event) => {
        if (!avatarDragStart) {
            return;
        }

        avatarOffsetX = avatarDragStart.offsetX + event.clientX - avatarDragStart.x;
        avatarOffsetY = avatarDragStart.offsetY + event.clientY - avatarDragStart.y;
        vynxRenderAvatarCrop();
    });

    const endAvatarDrag = (event) => {
        if (avatarDragStart && event.pointerId === avatarDragStart.pointerId) {
            avatarDragStart = null;
            avatarCropStage.classList.remove("is-dragging");
        }
    };

    avatarCropStage.addEventListener("pointerup", endAvatarDrag);
    avatarCropStage.addEventListener("pointercancel", endAvatarDrag);
}

avatarCropCancelButtons.forEach((button) => {
    button.addEventListener("click", () => vynxCloseAvatarCrop(true));
});

if (avatarCropConfirm && avatarFileInput && avatarCropImage) {
    avatarCropConfirm.addEventListener("click", () => {
        const { stageRect, size } = vynxCropBox();
        const scale = avatarBaseScale * avatarZoom;
        const imageLeft = stageRect.width / 2 + avatarOffsetX - (avatarCropImage.naturalWidth * scale) / 2;
        const imageTop = stageRect.height / 2 + avatarOffsetY - (avatarCropImage.naturalHeight * scale) / 2;
        const cropLeft = stageRect.width / 2 - size / 2;
        const cropTop = stageRect.height / 2 - size / 2;
        const sourceX = Math.max(0, (cropLeft - imageLeft) / scale);
        const sourceY = Math.max(0, (cropTop - imageTop) / scale);
        const sourceSize = Math.min(avatarCropImage.naturalWidth - sourceX, avatarCropImage.naturalHeight - sourceY, size / scale);
        const canvas = document.createElement("canvas");
        canvas.width = 512;
        canvas.height = 512;
        const context = canvas.getContext("2d");

        if (!context || sourceSize <= 0) {
            return;
        }

        context.drawImage(avatarCropImage, sourceX, sourceY, sourceSize, sourceSize, 0, 0, 512, 512);
        canvas.toBlob((blob) => {
            if (!blob) {
                return;
            }

            const croppedFile = new File([blob], "avatar-cropped.jpg", { type: "image/jpeg", lastModified: Date.now() });
            const transfer = new DataTransfer();
            transfer.items.add(croppedFile);
            avatarFileInput.files = transfer.files;

            if (avatarCroppedUrl) {
                URL.revokeObjectURL(avatarCroppedUrl);
            }

            avatarCroppedUrl = URL.createObjectURL(croppedFile);
            avatarCropConfirmed = true;
            if (avatarFileName) {
                avatarFileName.textContent = "avatar-cropped.jpg";
            }
            vynxSetAvatarPreview(avatarCroppedUrl);
            vynxCloseAvatarCrop(false);
        }, "image/jpeg", 0.92);
    });
}

if (avatarFileInput && avatarFileName) {
    avatarFileInput.addEventListener("change", () => {
        const file = avatarFileInput.files && avatarFileInput.files[0] ? avatarFileInput.files[0] : null;
        avatarFileName.textContent = file ? file.name : "JPG, PNG, WEBP hoặc GIF, tối đa 8MB";

        if (!file || !file.type.startsWith("image/")) {
            return;
        }

        if (avatarObjectUrl) {
            URL.revokeObjectURL(avatarObjectUrl);
        }

        avatarObjectUrl = URL.createObjectURL(file);
        document.querySelectorAll("[data-avatar-preview]").forEach((preview) => {
            let image = preview.querySelector(".vynx-avatar-img");
            const initials = preview.querySelector(".vynx-avatar-initials");
            const frame = preview.querySelector(".vynx-avatar-frame");

            if (initials) {
                initials.remove();
            }

            if (!image) {
                image = document.createElement("img");
                image.className = "vynx-avatar-img";
                image.alt = "Avatar đang chọn";
                if (frame) {
                    preview.insertBefore(image, frame);
                } else {
                    preview.appendChild(image);
                }
            }

            image.src = avatarObjectUrl;
            preview.classList.add("has-image");
        });
    });
}

if (avatarFrameFileInput && avatarFrameFileName) {
    avatarFrameFileInput.addEventListener("change", () => {
        const file = avatarFrameFileInput.files && avatarFrameFileInput.files[0] ? avatarFrameFileInput.files[0] : null;
        avatarFrameFileName.textContent = file ? file.name : "PNG, WEBP, GIF hoặc JPG, tối đa 16MB";
    });
}

const avatarScaleInput = document.querySelector("[data-avatar-scale-input]");
const avatarScaleOutput = document.querySelector("[data-avatar-scale-output]");
const avatarScaleValue = document.querySelector("#avatar_scale");
const avatarPreviewStacks = document.querySelectorAll("[data-avatar-preview], .vynx-account-side-head .vynx-avatar-stack, .vynx-user-avatar");

if (avatarScaleInput) {
    const updateAvatarScale = () => {
        const scale = Number.parseFloat(avatarScaleInput.value || "1");
        avatarPreviewStacks.forEach((stack) => {
            stack.style.setProperty("--vynx-avatar-user-scale", String(scale));
        });
        document.querySelectorAll(".vynx-frame-preview, .vynx-frame-preview-avatar").forEach((preview) => {
            preview.style.setProperty("--vynx-avatar-user-scale", String(scale));
        });
        if (avatarScaleValue) {
            avatarScaleValue.value = scale.toFixed(2);
        }
        if (avatarScaleOutput) {
            avatarScaleOutput.textContent = `${Math.round(scale * 100)}%`;
        }
    };

    avatarScaleInput.addEventListener("input", updateAvatarScale);
    updateAvatarScale();
}

document.querySelectorAll(".vynx-frame-option input[type='radio']").forEach((radio) => {
    radio.addEventListener("change", () => {
        document.querySelectorAll(".vynx-frame-option").forEach((option) => option.classList.remove("active"));
        const selected = radio.closest(".vynx-frame-option");
        if (selected) {
            selected.classList.add("active");
        }
        vynxSetAvatarFramePreview(radio.dataset.frameUrl || "", radio.dataset.frameKey || "");
    });
});

document.querySelectorAll(".vynx-frame-delete").forEach((button) => {
    button.addEventListener("click", (event) => {
        event.stopPropagation();

        const message = button.dataset.confirm || "Xóa khung avatar này?";
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
});

const checkoutSummary = document.querySelector("[data-unit-price]");

if (checkoutSummary) {
    const unitPrice = Number.parseFloat(checkoutSummary.dataset.unitPrice || "0");
    const totalTarget = checkoutSummary.querySelector("[data-checkout-total]");
    const monthsTarget = checkoutSummary.querySelector("[data-checkout-months]");
    const formatter = new Intl.NumberFormat("vi-VN");

    document.querySelectorAll("[data-checkout-billing] input[type='radio']").forEach((radio) => {
        radio.addEventListener("change", () => {
            document.querySelectorAll("[data-checkout-billing] label").forEach((label) => label.classList.remove("active"));
            radio.closest("label")?.classList.add("active");

            const months = Number.parseInt(radio.dataset.months || radio.value || "1", 10);
            if (monthsTarget) {
                monthsTarget.textContent = `${months} tháng`;
            }
            if (totalTarget) {
                totalTarget.textContent = `${formatter.format(unitPrice * months)}đ`;
            }
        });
    });
}
