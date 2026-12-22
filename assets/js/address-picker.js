document.addEventListener('DOMContentLoaded', () => {
    /* Chọn địa chỉ: tỉnh/thành phố và xã/phường */
    const provincePicker = document.querySelector('[data-address-picker][data-type="province"]');
    const wardPicker = document.querySelector('[data-address-picker][data-type="ward"]');

    const setWardProvince = (code) => {
        if (wardPicker) {
            wardPicker.dataset.provinceCode = code || '';
        }
    };

    document.querySelectorAll('[data-address-picker]').forEach((picker) => {
        const type = picker.dataset.type;
        const input = picker.querySelector('[data-address-input]');
        const search = picker.querySelector('[data-address-search]');
        const list = picker.querySelector('[data-address-list]');
        const endpoint = picker.dataset.endpoint;
        let searchTimer = null;
        let request = null;

        const close = () => picker.classList.remove('open');

        const render = (items) => {
            if (!list) return;
            list.innerHTML = '';
            if (!items.length) {
                const empty = document.createElement('li');
                empty.className = 'address-empty';
                empty.textContent = 'Không tìm thấy kết quả';
                list.appendChild(empty);
                return;
            }
            items.forEach((item) => {
                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'address-option';
                btn.setAttribute('role', 'option');

                const main = document.createElement('span');
                main.textContent = item.full_name || item.name;
                btn.appendChild(main);

                if (type === 'ward' && (item.province_full_name || item.province_name)) {
                    const sub = document.createElement('span');
                    sub.className = 'address-option-sub';
                    sub.textContent = item.province_full_name || item.province_name;
                    btn.appendChild(sub);
                }

                btn.addEventListener('click', () => {
                    if (input) {
                        input.value = item.full_name || item.name;
                    }
                    if (type === 'province') {
                        setWardProvince(item.code);
                        const wardInput = wardPicker?.querySelector('[data-address-input]');
                        if (wardInput) {
                            wardInput.value = '';
                        }
                        const wardSearch = wardPicker?.querySelector('[data-address-search]');
                        if (wardSearch) {
                            wardSearch.value = '';
                        }
                    } else {
                        const provinceInput = provincePicker?.querySelector('[data-address-input]');
                        if (provinceInput) {
                            provinceInput.value = item.province_full_name || item.province_name || '';
                        }
                        setWardProvince(item.province_code || '');
                    }
                    close();
                });

                li.appendChild(btn);
                list.appendChild(li);
            });
        };

        const load = (query) => {
            if (!endpoint || !list) return;
            const params = new URLSearchParams({
                type: type === 'province' ? 'provinces' : 'wards',
            });
            if (query) {
                params.set('q', query);
            }
            if (type === 'ward' && wardPicker?.dataset.provinceCode) {
                params.set('province', wardPicker.dataset.provinceCode);
            }

            if (request) {
                request.abort();
            }
            request = new AbortController();
            list.innerHTML = '<li class="address-loading">Đang tải…</li>';

            fetch(`${endpoint}?${params.toString()}`, {
                signal: request.signal,
            })
                .then((response) => response.json())
                .then((data) => render(data.items || []))
                .catch((error) => {
                    if (error.name === 'AbortError') return;
                    list.innerHTML = '<li class="address-empty">Không tải được dữ liệu</li>';
                });
        };

        const open = (query = '') => {
            if (!picker.classList.contains('open')) {
                document.querySelectorAll('[data-address-picker].open').forEach((other) => other.classList.remove('open'));
                picker.classList.add('open');
            }
            load(query);
        };

        input?.addEventListener('focus', () => {
            if (search) {
                search.value = '';
            }
            open('');
        });
        input?.addEventListener('input', () => {
            if (type === 'province') {
                setWardProvince('');
                const wardInput = wardPicker?.querySelector('[data-address-input]');
                if (wardInput) {
                    wardInput.value = '';
                }
            }
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => open(input.value.trim()), 200);
        });
        search?.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => load(search.value.trim()), 250);
        });
        search?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                load(search.value.trim());
            }
        });
        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-address-picker]')) {
                close();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
            }
        });
    });
});
