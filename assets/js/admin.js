document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-dismiss]').forEach((btn) => {
        btn.addEventListener('click', () => btn.closest('.flash')?.remove());
    });

    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            if (!window.confirm(el.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('input[data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.preview);
            const file = input.files?.[0];
            if (!target || !file) return;
            target.src = URL.createObjectURL(file);
            target.classList.remove('hidden');
        });
    });

    /* Modal */
    const openModal = (modal) => {
        modal.classList.add('open');
        document.body.classList.add('modal-open');
    };
    const closeModal = (modal) => {
        modal.classList.remove('open');
        if (!document.querySelector('[data-modal].open')) {
            document.body.classList.remove('modal-open');
        }
    };
    document.querySelectorAll('[data-modal-open]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const modal = document.querySelector(btn.dataset.modalOpen);
            if (modal) openModal(modal);
        });
    });
    document.querySelectorAll('[data-modal-close]').forEach((el) => {
        el.addEventListener('click', () => {
            const modal = el.closest('[data-modal]');
            if (modal) closeModal(modal);
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            document.querySelectorAll('[data-modal].open').forEach(closeModal);
        }
    });
    if (document.querySelector('[data-modal].open')) {
        document.body.classList.add('modal-open');
    }

    /* Gắn nhãn cột để bảng hiển thị dạng card trên mobile */
    document.querySelectorAll('table.data-table').forEach((table) => {
        const headers = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());
        table.querySelectorAll('tbody tr').forEach((row) => {
            Array.from(row.children).forEach((cell, index) => {
                if (cell.tagName !== 'TD' || cell.hasAttribute('colspan')) return;
                const label = headers[index] || '';
                if (label) {
                    cell.dataset.label = label;
                }
            });
        });
    });

    /* Thanh điều hướng quản trị: nút mũi tên + nhớ vị trí cuộn */
    const adminNav = document.querySelector('[data-admin-nav]');
    const adminNavPrev = document.querySelector('[data-admin-nav-prev]');
    const adminNavNext = document.querySelector('[data-admin-nav-next]');
    if (adminNav && adminNavPrev && adminNavNext) {
        const navStorageKey = 'adminNavScroll';
        let saveTimer = null;

        const syncAdminNav = () => {
            const maxScroll = adminNav.scrollWidth - adminNav.clientWidth;
            if (maxScroll <= 4) {
                adminNavPrev.classList.add('hidden');
                adminNavNext.classList.add('hidden');
                return;
            }
            adminNavPrev.classList.remove('hidden');
            adminNavNext.classList.remove('hidden');
            adminNavPrev.disabled = adminNav.scrollLeft <= 4;
            adminNavNext.disabled = adminNav.scrollLeft >= maxScroll - 4;
        };
        const saveAdminNav = () => {
            sessionStorage.setItem(navStorageKey, String(adminNav.scrollLeft));
        };
        const scrollAdminNav = (direction) => {
            adminNav.scrollBy({ left: direction * 260, behavior: 'smooth' });
        };

        const savedScroll = sessionStorage.getItem(navStorageKey);
        const restoreAdminNav = (value) => {
            const previous = adminNav.style.scrollBehavior;
            adminNav.style.scrollBehavior = 'auto';
            adminNav.scrollLeft = value;
            adminNav.style.scrollBehavior = previous;
        };
        if (savedScroll !== null) {
            restoreAdminNav(parseInt(savedScroll, 10) || 0);
        } else {
            const activePill = adminNav.querySelector('.admin-nav-pill.active');
            if (activePill) {
                restoreAdminNav(Math.max(0, activePill.offsetLeft - (adminNav.clientWidth - activePill.offsetWidth) / 2));
            }
        }

        adminNavPrev.addEventListener('click', () => scrollAdminNav(-1));
        adminNavNext.addEventListener('click', () => scrollAdminNav(1));
        adminNav.addEventListener(
            'scroll',
            () => {
                syncAdminNav();
                window.clearTimeout(saveTimer);
                saveTimer = window.setTimeout(saveAdminNav, 120);
            },
            { passive: true },
        );
        adminNav.querySelectorAll('.admin-nav-pill').forEach((link) => {
            link.addEventListener('click', saveAdminNav);
        });
        window.addEventListener('resize', syncAdminNav);
        syncAdminNav();
    }

    /* Nút thao tác nhanh (FAB) */ const adminFab = document.querySelector('[data-admin-fab]');
    if (adminFab) {
        const fabToggle = adminFab.querySelector('[data-admin-fab-toggle]');
        const setFabOpen = (open) => {
            adminFab.classList.toggle('open', open);
            fabToggle?.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        fabToggle?.addEventListener('click', () => setFabOpen(!adminFab.classList.contains('open')));
        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-admin-fab]')) setFabOpen(false);
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') setFabOpen(false);
        });
    }

    /* Tăng/giảm nhanh tồn kho */
    document.querySelectorAll('[data-stock-step]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const editor = btn.closest('.stock-editor');
            const input = editor?.querySelector('input[type="number"]');
            if (!input) return;
            const step = Number(btn.dataset.stockStep) || 1;
            const min = Number(input.min || 0);
            input.value = Math.max(min, (Number(input.value) || 0) + step);
            input.classList.remove('stock-low', 'stock-out');
        });
    });
});
