(function () {
    'use strict';

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const flashWrap = document.getElementById('flashWrap');

    window.RB = {
        csrf,
        money(value) {
            return '₹' + Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        },
    };

    // Auto-dismiss server flash messages.
    if (flashWrap) {
        setTimeout(() => {
            flashWrap.querySelectorAll('.alert').forEach((alert) => {
                if (window.bootstrap) {
                    window.bootstrap.Alert.getOrCreateInstance(alert)?.close();
                }
            });
        }, 6500);
    }

    // Toast helper used by cart + tracking scripts.
    window.rbToast = function (message, type = 'success') {
        let host = document.getElementById('rbToastHost');
        if (!host) {
            host = document.createElement('div');
            host.id = 'rbToastHost';
            host.className = 'flash-wrap';
            document.body.appendChild(host);
        }

        const el = document.createElement('div');
        el.className = `alert alert-${type} alert-dismissible fade show`;
        el.innerHTML = `<span></span><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
        el.querySelector('span').textContent = message;
        host.appendChild(el);

        setTimeout(() => {
            if (window.bootstrap) {
                window.bootstrap.Alert.getOrCreateInstance(el)?.close();
            } else {
                el.remove();
            }
        }, 5500);
    };

    // Quantity steppers.
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-qty-step]');
        if (!button) return;

        const input = document.querySelector(button.dataset.qtyTarget || '#quantity');
        if (!input) return;

        const step = parseInt(button.dataset.qtyStep, 10) || 1;
        const min = parseInt(input.min || '1', 10);
        const max = parseInt(input.max || '50', 10);
        const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + step));
        input.value = next;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Progressive-enhancement add-to-cart.
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form.js-add-to-cart');
        if (!form) return;

        event.preventDefault();

        const button = form.querySelector('[type="submit"]');
        const original = button ? button.innerHTML : '';
        if (button) {
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Adding';
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: new FormData(form),
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                window.rbToast(data.message || 'Could not add this dish.', 'danger');
            } else {
                window.rbToast(data.message || 'Added to your cart.', 'success');
                document.querySelectorAll('[data-cart-count]').forEach((el) => {
                    el.textContent = data.count;
                    el.classList.toggle('d-none', !data.count);
                });
            }
        } catch (error) {
            window.rbToast('Network error. Please try again.', 'danger');
        } finally {
            if (button) {
                button.disabled = false;
                button.innerHTML = original;
            }
        }
    });

    // Confirm before destructive actions.
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form) return;
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });

    // Copy-to-clipboard helpers (UPI IDs, tracking links).
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) return;

        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            window.rbToast('Copied to clipboard.', 'success');
        } catch (error) {
            window.rbToast('Copy failed — please select the text manually.', 'warning');
        }
    });

    // Browser geolocation: fill address coordinate fields.
    document.querySelectorAll('[data-geolocate-address]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!navigator.geolocation) {
                window.rbToast('This browser does not support location access.', 'warning');
                return;
            }

            const original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const latInput = document.querySelector(button.dataset.latTarget);
                    const lngInput = document.querySelector(button.dataset.lngTarget);

                    if (latInput) latInput.value = position.coords.latitude.toFixed(6);
                    if (lngInput) lngInput.value = position.coords.longitude.toFixed(6);

                    button.disabled = false;
                    button.innerHTML = original;
                    window.rbToast('Location added to the address.', 'success');
                },
                () => {
                    button.disabled = false;
                    button.innerHTML = original;
                    window.rbToast('We could not read your location. You can still save the address without coordinates.', 'warning');
                },
                { enableHighAccuracy: true, timeout: 9000, maximumAge: 60000 }
            );
        });
    });

    // Browser geolocation: nearest kitchens.
    document.querySelectorAll('[data-geolocate]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!navigator.geolocation) {
                window.rbToast('This browser does not support location access.', 'warning');
                return;
            }

            const original = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Locating';

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const url = new URL(button.dataset.geolocate, window.location.origin);
                    url.searchParams.set('lat', position.coords.latitude.toFixed(6));
                    url.searchParams.set('lng', position.coords.longitude.toFixed(6));
                    window.location.href = url.toString();
                },
                () => {
                    button.disabled = false;
                    button.innerHTML = original;
                    window.rbToast('We could not read your location. Pick your area manually instead.', 'warning');
                },
                { enableHighAccuracy: true, timeout: 9000, maximumAge: 60000 }
            );
        });
    });
})();
