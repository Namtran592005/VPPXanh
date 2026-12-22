document.addEventListener('DOMContentLoaded', () => {
    /* Menu mobile dạng drawer */
    const mainNav = document.getElementById('mainNav');
    const closeMenu = () => {
        mainNav?.classList.remove('open');
        document.body.classList.remove('menu-open');
        document.querySelectorAll('[data-menu-toggle]').forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    };
    document.querySelectorAll('[data-menu-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const willOpen = !mainNav?.classList.contains('open');
            mainNav?.classList.toggle('open', willOpen);
            document.body.classList.toggle('menu-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });
    document.querySelectorAll('[data-menu-close]').forEach((el) => el.addEventListener('click', closeMenu));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeMenu();
    });

    /* Hiện/ẩn thanh tìm kiếm trên mobile */
    const headerMain = document.querySelector('.header-main');
    const searchToggle = document.querySelector('[data-search-toggle]');
    if (headerMain && searchToggle) {
        searchToggle.addEventListener('click', () => {
            const open = headerMain.classList.toggle('search-open');
            searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                headerMain.querySelector('.search-form input[name="q"]')?.focus();
            }
        });
    }

    /* Nút xóa nhanh nội dung tìm kiếm */
    document.querySelectorAll('.search-form').forEach((form) => {
        const input = form.querySelector('input[name="q"]');
        const clearBtn = form.querySelector('[data-search-clear]');
        if (!input || !clearBtn) return;
        const syncClear = () => {
            clearBtn.hidden = input.value.length === 0;
        };
        input.addEventListener('input', syncClear);
        clearBtn.addEventListener('click', () => {
            input.value = '';
            syncClear();
            input.focus();
        });
        syncClear();
    });

    /* Đóng thông báo */
    document.querySelectorAll('[data-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.flash')?.remove());
    });
    document.querySelectorAll('.flash').forEach((flash) => {
        setTimeout(() => flash.remove(), 8000);
    });

    /* Tăng/giảm số lượng */
    document.querySelectorAll('.qty-control').forEach((control) => {
        const input = control.querySelector('input[type="number"]');
        if (!input) return;
        control.querySelectorAll('[data-qty]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const step = btn.dataset.qty === 'plus' ? 1 : -1;
                const min = parseInt(input.min || '1', 10);
                const max = parseInt(input.max || '999999', 10);
                const current = parseInt(input.value, 10) || min;
                input.value = Math.min(max, Math.max(min, current + step));
                if (input.dataset.autoSubmit === '1') {
                    input.closest('form')?.requestSubmit();
                }
            });
        });
    });

    /* Xác nhận trước thao tác nguy hiểm */
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            if (!window.confirm(el.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    /* Gửi form khi đổi lựa chọn */
    document.querySelectorAll('[data-auto-submit]').forEach((el) => {
        el.addEventListener('change', () => el.form?.requestSubmit());
    });

    /* Gửi form khi thay đổi giá trị nhập */
    document.querySelectorAll('input[data-auto-submit="1"]').forEach((input) => {
        input.addEventListener('change', () => input.closest('form')?.requestSubmit());
    });

    /* Hiện/ẩn mật khẩu */
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.querySelector(btn.dataset.togglePassword);
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('visible', show);
            btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Xem mật khẩu');
        });
    });

    /* Xem trước ảnh khi tải lên */
    document.querySelectorAll('input[data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.preview);
            const file = input.files?.[0];
            if (!target || !file) return;
            target.src = URL.createObjectURL(file);
            target.classList.remove('hidden');
        });
    });

    /* Thư viện ảnh sản phẩm */
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
        const main = gallery.querySelector('[data-gallery-main]');
        gallery.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => {
            thumb.addEventListener('click', () => {
                if (!main) return;
                main.src = thumb.dataset.src || '';
                gallery.querySelectorAll('[data-gallery-thumb]').forEach((t) => t.classList.remove('active'));
                thumb.classList.add('active');
            });
        });
    });

    /* Lightbox ảnh sản phẩm */
    const lightbox = document.querySelector('[data-lightbox]');
    const galleryBox = document.querySelector('[data-gallery]');
    if (lightbox && galleryBox) {
        const lightboxImage = lightbox.querySelector('[data-lightbox-img]');
        const lightboxCount = lightbox.querySelector('[data-lightbox-count]');
        const mainImage = galleryBox.querySelector('[data-gallery-main]');
        let images = [];
        let index = 0;

        const collectImages = () => {
            const list = [];
            if (mainImage?.src) {
                list.push(mainImage.src);
            }
            galleryBox.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => {
                const src = thumb.dataset.src;
                if (src) {
                    const absolute = new URL(src, window.location.href).href;
                    if (!list.includes(absolute)) {
                        list.push(absolute);
                    }
                }
            });
            return list;
        };
        const render = () => {
            if (!images.length || !lightboxImage) return;
            lightboxImage.src = images[index];
            lightboxImage.alt = mainImage?.alt || '';
            if (lightboxCount) {
                lightboxCount.textContent = `${index + 1} / ${images.length}`;
            }
            lightbox.classList.toggle('single', images.length < 2);
        };
        const openLightbox = () => {
            images = collectImages();
            index = Math.max(0, images.indexOf(mainImage?.src || ''));
            render();
            lightbox.classList.add('open');
            document.body.classList.add('lightbox-open');
        };
        const closeLightbox = () => {
            lightbox.classList.remove('open');
            document.body.classList.remove('lightbox-open');
        };
        const moveLightbox = (step) => {
            if (images.length < 2) return;
            index = (index + step + images.length) % images.length;
            render();
        };

        galleryBox.querySelector('[data-lightbox-open]')?.addEventListener('click', openLightbox);
        lightbox.querySelector('[data-lightbox-close]')?.addEventListener('click', closeLightbox);
        lightbox.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => moveLightbox(-1));
        lightbox.querySelector('[data-lightbox-next]')?.addEventListener('click', () => moveLightbox(1));
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) closeLightbox();
        });
        document.addEventListener('keydown', (event) => {
            if (!lightbox.classList.contains('open')) return;
            if (event.key === 'Escape') closeLightbox();
            if (event.key === 'ArrowLeft') moveLightbox(-1);
            if (event.key === 'ArrowRight') moveLightbox(1);
        });
    }

    /* Slider banner trang chủ */
    document.querySelectorAll('[data-slider]').forEach((slider) => {
        const track = slider.querySelector('[data-slider-track]');
        const slides = Array.from(slider.querySelectorAll('[data-slide]'));
        const dots = Array.from(slider.querySelectorAll('[data-slide-dot]'));
        if (!track || slides.length < 2) return;

        let index = 0;
        let timer = null;
        const go = (next) => {
            index = (next + slides.length) % slides.length;
            track.style.transform = `translateX(-${index * 100}%)`;
            slides.forEach((slide, i) => slide.classList.toggle('active', i === index));
            dots.forEach((dot, i) => dot.classList.toggle('active', i === index));
        };
        const stop = () => {
            if (timer) window.clearInterval(timer);
            timer = null;
        };
        const start = () => {
            stop();
            timer = window.setInterval(() => go(index + 1), 5000);
        };

        slider.querySelector('[data-slider-prev]')?.addEventListener('click', () => {
            go(index - 1);
            start();
        });
        slider.querySelector('[data-slider-next]')?.addEventListener('click', () => {
            go(index + 1);
            start();
        });
        dots.forEach((dot) =>
            dot.addEventListener('click', () => {
                go(Number(dot.dataset.slideDot));
                start();
            }),
        );
        slider.addEventListener('mouseenter', stop);
        slider.addEventListener('mouseleave', start);

        let touchStartX = 0;
        let touchStartY = 0;
        let touchDx = 0;
        let dragging = false;
        let suppressClick = false;

        slider.addEventListener(
            'touchstart',
            (event) => {
                if (event.touches.length !== 1) return;
                touchStartX = event.touches[0].clientX;
                touchStartY = event.touches[0].clientY;
                touchDx = 0;
                dragging = false;
                stop();
            },
            { passive: true },
        );

        slider.addEventListener(
            'touchmove',
            (event) => {
                if (event.touches.length !== 1) return;
                const dx = event.touches[0].clientX - touchStartX;
                const dy = event.touches[0].clientY - touchStartY;
                if (!dragging) {
                    if (Math.abs(dx) < 10 || Math.abs(dx) <= Math.abs(dy)) return;
                    dragging = true;
                }
                touchDx = dx;
                track.style.transition = 'none';
                track.style.transform = `translateX(calc(${-index * 100}% + ${dx}px))`;
            },
            { passive: true },
        );

        slider.addEventListener('touchend', () => {
            track.style.transition = '';
            if (!dragging) {
                start();
                return;
            }
            const threshold = Math.max(40, slider.clientWidth * 0.12);
            if (Math.abs(touchDx) > threshold) {
                go(index + (touchDx < 0 ? 1 : -1));
            } else {
                go(index);
            }
            suppressClick = true;
            window.setTimeout(() => {
                suppressClick = false;
            }, 350);
            start();
        });

        slider.addEventListener('touchcancel', () => {
            track.style.transition = '';
            go(index);
            start();
        });

        slider.addEventListener(
            'click',
            (event) => {
                if (suppressClick) {
                    event.preventDefault();
                    event.stopPropagation();
                    suppressClick = false;
                }
            },
            true,
        );

        go(0);
        start();
    });

    /* Bộ lọc sản phẩm dạng popup trên mobile */
    const filterSidebar = document.getElementById('shopFilters');
    const closeFilters = () => {
        filterSidebar?.classList.remove('open');
        document.body.classList.remove('filter-open');
        document.querySelectorAll('[data-filter-toggle]').forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    };
    document.querySelectorAll('[data-filter-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            filterSidebar?.classList.add('open');
            document.body.classList.add('filter-open');
            btn.setAttribute('aria-expanded', 'true');
        });
    });
    document.querySelectorAll('[data-filter-close]').forEach((el) => el.addEventListener('click', closeFilters));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeFilters();
    });

    /* Bộ lọc ngang dạng dropdown trên tablet/desktop */
    const desktopFilters = window.matchMedia('(min-width: 721px)');
    const closeFilterCards = () => {
        document.querySelectorAll('[data-filter].open').forEach((card) => {
            card.classList.remove('open');
            card.querySelector('[data-filter-trigger]')?.setAttribute('aria-expanded', 'false');
        });
    };
    document.querySelectorAll('[data-filter-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            if (!desktopFilters.matches) return;
            const card = trigger.closest('[data-filter]');
            const wasOpen = card?.classList.contains('open');
            closeFilterCards();
            if (card && !wasOpen) {
                card.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });
    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-filter]')) closeFilterCards();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeFilterCards();
    });

    /* Thanh kéo khoảng giá */
    document.querySelectorAll('[data-price-slider]').forEach((slider) => {
        const minInput = slider.querySelector('[data-range-min]');
        const maxInput = slider.querySelector('[data-range-max]');
        const fill = slider.querySelector('[data-range-fill]');
        const minLabel = slider.querySelector('[data-price-min-label]');
        const maxLabel = slider.querySelector('[data-price-max-label]');
        if (!minInput || !maxInput) return;

        const ceiling = Number(maxInput.max) || 1;
        const step = Number(minInput.step) || 1;
        const format = (value) => new Intl.NumberFormat('vi-VN').format(value) + ' đ';

        const render = () => {
            let min = Number(minInput.value);
            let max = Number(maxInput.value);
            if (min > max) {
                if (document.activeElement === minInput) {
                    min = max;
                    minInput.value = String(min);
                } else {
                    max = min;
                    maxInput.value = String(max);
                }
            }
            const left = (min / ceiling) * 100;
            const right = 100 - (max / ceiling) * 100;
            if (fill) {
                fill.style.left = left + '%';
                fill.style.right = right + '%';
            }
            if (minLabel) minLabel.textContent = format(min);
            if (maxLabel) maxLabel.textContent = format(max);
            minInput.style.zIndex = min >= ceiling - step ? '5' : '3';
            maxInput.style.zIndex = '4';
        };

        minInput.addEventListener('input', render);
        maxInput.addEventListener('input', render);
        render();
    });

    /* Popup chọn số lượng khi mua ngay */
    const buyModal = document.querySelector('[data-buy-modal]');
    if (buyModal) {
        const buyName = buyModal.querySelector('[data-buy-product-name]');
        const buyId = buyModal.querySelector('[data-buy-product-id]');
        const buyQty = buyModal.querySelector('input[name="qty"]');
        const buyStockNote = buyModal.querySelector('[data-buy-stock-note]');
        const closeBuyModal = () => {
            buyModal.classList.remove('open');
            document.body.classList.remove('buy-modal-open');
        };
        document.querySelectorAll('[data-buy-now]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const maxStock = Math.max(1, Number(btn.dataset.maxStock) || 1);
                if (buyId) buyId.value = btn.dataset.productId || '';
                if (buyName) buyName.textContent = btn.dataset.productName || '';
                if (buyQty) {
                    buyQty.value = '1';
                    buyQty.max = String(maxStock);
                }
                if (buyStockNote) buyStockNote.textContent = `Còn ${maxStock} sản phẩm`;
                buyModal.classList.add('open');
                document.body.classList.add('buy-modal-open');
            });
        });
        buyModal.querySelectorAll('[data-buy-close]').forEach((el) => el.addEventListener('click', closeBuyModal));
        buyModal.addEventListener('click', (event) => {
            if (event.target === buyModal) closeBuyModal();
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeBuyModal();
        });
    }

    /* Cập nhật giỏ hàng không tải lại trang */
    const showToast = (message, type = 'success') => {
        if (!message) return;
        let stack = document.querySelector('[data-toast-stack]');
        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'toast-stack';
            stack.setAttribute('data-toast-stack', '');
            stack.setAttribute('aria-live', 'polite');
            document.body.appendChild(stack);
        }
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        stack.appendChild(toast);
        window.setTimeout(() => {
            toast.classList.add('hide');
            window.setTimeout(() => toast.remove(), 200);
        }, 2600);
    };

    const updateCartCount = (value) => {
        const cartLink = document.querySelector('.cart-link');
        if (!cartLink) return;
        const count = Number(value) || 0;
        let badge = cartLink.querySelector('.cart-badge');
        if (count > 0) {
            if (!badge) {
                badge = document.createElement('em');
                badge.className = 'cart-badge';
                cartLink.appendChild(badge);
            }
            badge.textContent = count;
        } else if (badge) {
            badge.remove();
        }
        const label = cartLink.querySelector('span');
        if (label) {
            label.innerHTML = `<small>Giỏ hàng</small>${count} sản phẩm`;
        }
    };

    const updateCartSummary = (data) => {
        if (!data.totals) return;
        const setText = (selector, value) => {
            const el = document.querySelector(selector);
            if (el) el.textContent = value;
        };
        setText('[data-cart-subtotal]', data.totals.subtotal);
        setText('[data-cart-shipping]', data.totals.shipping);
        setText('[data-cart-total]', data.totals.total);
        setText('[data-cart-item-count]', String(data.totals.count));
        setText('[data-free-ship-text]', data.free_ship_text || '');

        const discountRow = document.querySelector('[data-cart-discount-row]');
        const discountEl = document.querySelector('[data-cart-discount]');
        if (discountRow && discountEl) {
            const hasDiscount = Number(data.totals.discount_value) > 0;
            discountRow.classList.toggle('hidden', !hasDiscount);
            discountEl.textContent = '−' + data.totals.discount;
        }
    };

    document.querySelectorAll('form[data-ajax-add]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const submitter = event.submitter;
            const formData = new FormData(form);
            if (submitter?.name) {
                formData.append(submitter.name, submitter.value);
            }
            if (submitter) {
                submitter.disabled = true;
                submitter.classList.add('is-loading');
            }
            try {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await response.json();
                showToast(data.message, data.ok ? 'success' : 'danger');
                if (data.ok) {
                    updateCartCount(data.cart_count);
                }
                if (data.ok && data.redirect) {
                    window.location.href = data.redirect;
                }
            } catch (error) {
                showToast('Có lỗi xảy ra, vui lòng thử lại.', 'danger');
            } finally {
                if (submitter) {
                    submitter.disabled = false;
                    submitter.classList.remove('is-loading');
                }
            }
        });
    });

    document.querySelectorAll('form[data-ajax-remove]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const row = form.closest('.cart-item');
            const button = form.querySelector('button[type="submit"]');
            if (button) button.disabled = true;
            try {
                const response = await fetch(form.getAttribute('action'), {
                    method: 'POST',
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                const data = await response.json();
                if (!data.ok) {
                    showToast(data.message || 'Không thể xóa sản phẩm.', 'danger');
                    return;
                }
                updateCartCount(data.cart_count);
                if (data.reload || data.empty) {
                    window.location.reload();
                    return;
                }
                updateCartSummary(data);
                showToast(data.message, 'success');
                if (row) {
                    row.style.height = `${row.offsetHeight}px`;
                    row.style.overflow = 'hidden';
                    row.style.transition = 'opacity .2s ease, transform .2s ease, height .2s ease, padding .2s ease';
                    window.requestAnimationFrame(() => {
                        row.style.opacity = '0';
                        row.style.transform = 'translateX(-10px)';
                        row.style.height = '0';
                        row.style.paddingTop = '0';
                        row.style.paddingBottom = '0';
                    });
                    window.setTimeout(() => row.remove(), 220);
                }
            } catch (error) {
                showToast('Không thể xóa sản phẩm, vui lòng thử lại.', 'danger');
            } finally {
                if (button) button.disabled = false;
            }
        });
    });

    /* Xử lý khi xoay màn hình hoặc đổi breakpoint */
    const mobileViewport = window.matchMedia('(max-width: 720px)');
    let orientationResetTimer = null;
    const resetMobilePanels = () => {
        document.body.classList.add('orientation-reset');
        closeMenu();
        closeFilters();
        headerMain?.classList.remove('search-open');
        searchToggle?.setAttribute('aria-expanded', 'false');
        window.clearTimeout(orientationResetTimer);
        orientationResetTimer = window.setTimeout(() => {
            document.body.classList.remove('orientation-reset');
        }, 400);
    };
    if (mobileViewport.addEventListener) {
        mobileViewport.addEventListener('change', resetMobilePanels);
    } else {
        mobileViewport.addListener(resetMobilePanels);
    }
    window.addEventListener('orientationchange', () => {
        resetMobilePanels();
        window.setTimeout(resetMobilePanels, 200);
    });

    /* Thu gọn header trên desktop */
    const headerCollapseBtn = document.querySelector('[data-header-collapse]');
    const desktopHeader = window.matchMedia('(min-width: 721px)');

    const setHeaderCollapsed = (collapsed) => {
        if (!desktopHeader.matches) {
            collapsed = false;
        }
        document.body.classList.toggle('header-collapsed', collapsed);
        headerCollapseBtn?.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        headerCollapseBtn?.setAttribute('aria-label', collapsed ? 'Mở header' : 'Thu gọn header');
    };

    headerCollapseBtn?.addEventListener('click', () => {
        setHeaderCollapsed(!document.body.classList.contains('header-collapsed'));
    });
    const handleDesktopHeaderChange = () => setHeaderCollapsed(false);
    if (desktopHeader.addEventListener) {
        desktopHeader.addEventListener('change', handleDesktopHeaderChange);
    } else {
        desktopHeader.addListener(handleDesktopHeaderChange);
    }

    /* Nút cuộn lên đầu trang */
    const scrollTopBtn = document.querySelector('[data-scroll-top]');
    if (scrollTopBtn) {
        const syncScrollTop = () => scrollTopBtn.classList.toggle('visible', window.scrollY > 400);
        window.addEventListener('scroll', syncScrollTop, { passive: true });
        scrollTopBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
        syncScrollTop();
    }
});
