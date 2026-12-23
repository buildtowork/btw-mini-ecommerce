/* =====================================================================
   BTW Mini Ecommerce - storefront & admin interactions (vanilla JS)
   ===================================================================== */
(function () {
    'use strict';

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') || '' : '';

    function rupiah(value) {
        return 'Rp ' + Math.round(Number(value) || 0).toLocaleString('id-ID');
    }

    function showToast(message, isError) {
        var container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        var toast = document.createElement('div');
        toast.className = 'toast' + (isError ? ' toast-error' : '');
        toast.textContent = message;
        container.appendChild(toast);
        window.setTimeout(function () {
            toast.classList.add('toast-hide');
            window.setTimeout(function () {
                toast.remove();
            }, 300);
        }, 2600);
    }

    /* ---------- Cart forms (AJAX, progressive fallback to normal POST) ---------- */
    document.querySelectorAll('form[data-cart-form]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var button = form.querySelector('button[type="submit"]');
            var originalLabel = button ? button.textContent : '';
            if (button) {
                button.disabled = true;
            }

            fetch(form.getAttribute('action') || '/cart/add', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: new FormData(form)
            }).then(function (response) {
                return response.json().catch(function () {
                    return null;
                });
            }).then(function (data) {
                if (data && data.ok) {
                    if (data.cart) {
                        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
                            el.textContent = String(data.cart.count);
                        });
                        var subtotalEl = document.querySelector('[data-cart-subtotal]');
                        if (subtotalEl && data.cart.subtotal_formatted) {
                            subtotalEl.textContent = data.cart.subtotal_formatted;
                        }
                    }
                    showToast(data.message || 'Keranjang diperbarui.');
                    if (form.hasAttribute('data-cart-reload')) {
                        window.setTimeout(function () {
                            window.location.reload();
                        }, 450);
                    } else if (button) {
                        button.textContent = 'Ditambahkan';
                    }
                } else {
                    showToast((data && data.message) || 'Gagal memperbarui keranjang.', true);
                }
            }).catch(function () {
                showToast('Koneksi bermasalah. Silakan coba lagi.', true);
            }).finally(function () {
                if (button) {
                    button.disabled = false;
                    if (!form.hasAttribute('data-cart-reload')) {
                        window.setTimeout(function () {
                            button.textContent = originalLabel;
                        }, 1600);
                    }
                }
            });
        });
    });

    /* ---------- Confirmation dialogs (admin destructive actions) ---------- */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm') || 'Lanjutkan?')) {
                event.preventDefault();
            }
        });
    });

    /* ---------- Admin image preview ---------- */
    document.querySelectorAll('input[data-image-input]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (!file) {
                return;
            }
            var preview = document.querySelector('[data-image-preview]');
            var wrap = document.querySelector('[data-image-preview-wrap]');
            if (preview && preview.tagName === 'IMG') {
                preview.src = URL.createObjectURL(file);
            }
            if (wrap) {
                wrap.hidden = false;
            }
        });
    });

    /* ---------- Checkout: shipping calculator & city autocomplete ---------- */
    var checkout = document.querySelector('[data-checkout]');
    if (!checkout) {
        return;
    }

    var calcButton = checkout.querySelector('[data-shipping-calc]');
    var optionsBox = checkout.querySelector('[data-shipping-options]');
    var cityInput = checkout.querySelector('[data-city-input]');
    var destinationInput = checkout.querySelector('[data-destination-id]');
    var cityList = checkout.querySelector('[data-city-list]');
    var courierSelect = checkout.querySelector('[data-courier]');
    var shippingTotalEl = document.querySelector('[data-shipping-total]');
    var grandTotalEl = document.querySelector('[data-grand-total]');
    var subtotal = Number(checkout.getAttribute('data-subtotal') || 0);
    var searchTimer = null;

    function updateTotals(shippingCost) {
        if (shippingTotalEl) {
            shippingTotalEl.textContent = rupiah(shippingCost);
        }
        if (grandTotalEl) {
            grandTotalEl.textContent = rupiah(subtotal + Number(shippingCost || 0));
        }
    }

    function bindOptionRadios() {
        if (!optionsBox) {
            return;
        }
        optionsBox.querySelectorAll('input[name="service"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                updateTotals(Number(radio.getAttribute('data-cost') || 0));
            });
        });
        var checked = optionsBox.querySelector('input[name="service"]:checked');
        if (checked) {
            updateTotals(Number(checked.getAttribute('data-cost') || 0));
        }
    }

    function renderOptions(options) {
        optionsBox.innerHTML = '';
        if (!options || !options.length) {
            var empty = document.createElement('p');
            empty.className = 'muted small';
            empty.textContent = 'Layanan pengiriman tidak tersedia.';
            optionsBox.appendChild(empty);
            return;
        }
        options.forEach(function (option, index) {
            var label = document.createElement('label');
            label.className = 'shipping-option';

            var radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'service';
            radio.value = option.service || '';
            radio.required = true;
            radio.checked = index === 0;
            radio.setAttribute('data-cost', String(option.cost || 0));

            var textWrap = document.createElement('span');
            textWrap.className = 'shipping-option-text';
            var strong = document.createElement('strong');
            strong.textContent = (option.service || 'Layanan') + (option.etd ? ' - ' + option.etd : '');
            var meta = document.createElement('span');
            meta.className = 'muted small';
            meta.textContent = option.description || '';
            textWrap.appendChild(strong);
            textWrap.appendChild(meta);

            var price = document.createElement('span');
            price.className = 'shipping-price';
            price.textContent = option.cost_formatted || rupiah(option.cost);

            label.appendChild(radio);
            label.appendChild(textWrap);
            label.appendChild(price);
            optionsBox.appendChild(label);
        });
        bindOptionRadios();
        updateTotals(Number(options[0].cost || 0));
    }

    bindOptionRadios();

    if (calcButton) {
        calcButton.addEventListener('click', function () {
            if (!destinationInput || !courierSelect || !optionsBox) {
                return;
            }
            var courier = courierSelect.value;
            if (!courier) {
                showToast('Pilih kurir pengiriman terlebih dahulu.', true);
                return;
            }

            var body = new URLSearchParams();
            body.set('destination_id', destinationInput.value || '');
            body.set('courier', courier);

            calcButton.disabled = true;
            optionsBox.textContent = 'Menghitung ongkos kirim...';

            fetch('/api/shipping-cost', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                    'X-CSRF-Token': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString()
            }).then(function (response) {
                return response.json().catch(function () {
                    return null;
                });
            }).then(function (data) {
                if (data && data.ok) {
                    renderOptions(data.options);
                } else {
                    optionsBox.textContent = (data && data.message) || 'Gagal menghitung ongkos kirim.';
                }
            }).catch(function () {
                optionsBox.textContent = 'Koneksi bermasalah. Silakan coba lagi.';
            }).finally(function () {
                calcButton.disabled = false;
            });
        });
    }

    if (cityInput && cityList && destinationInput) {
        cityInput.addEventListener('input', function () {
            destinationInput.value = '';
            var query = cityInput.value.trim();
            if (query.length < 3) {
                cityList.innerHTML = '';
                return;
            }
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                fetch('/api/destinations?q=' + encodeURIComponent(query), {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (response) {
                    return response.json().catch(function () {
                        return null;
                    });
                }).then(function (data) {
                    cityList.innerHTML = '';
                    if (data && data.ok && Array.isArray(data.items)) {
                        data.items.forEach(function (item) {
                            var option = document.createElement('option');
                            option.value = item.label;
                            option.setAttribute('data-id', item.id);
                            cityList.appendChild(option);
                        });
                    }
                }).catch(function () {
                    /* keep manual city input usable when the lookup fails */
                });
            }, 350);
        });

        var syncDestination = function () {
            var match = null;
            cityList.querySelectorAll('option').forEach(function (option) {
                if (option.value === cityInput.value) {
                    match = option;
                }
            });
            destinationInput.value = match ? match.getAttribute('data-id') || '' : '';
        };
        cityInput.addEventListener('input', syncDestination);
        cityInput.addEventListener('change', syncDestination);
    }
})();
