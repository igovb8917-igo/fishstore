/**
 * assets/js/main.js
 * FishStore - glowny plik JavaScript
 */

'use strict';

/* ================================================================
   UTILITY
   ================================================================ */

/** Pobiera token CSRF z meta tagu wstrzyknietego przez PHP */
function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
}

/** Pobiera URL endpointu AJAX koszyka */
function getCartUrl() {
    var meta = document.querySelector('meta[name="app-url"]');
    if (meta && meta.content) {
        return meta.content + '/pages/cart_ajax.php';
    }
    // fallback: szukaj /fishstore/ w pathname
    var path = window.location.pathname;
    var idx   = path.indexOf('/fishstore/');
    if (idx !== -1) {
        return window.location.origin + path.substring(0, idx) + '/fishstore/pages/cart_ajax.php';
    }
    return '/fishstore/pages/cart_ajax.php';
}

/** Pokazuje toast (komunikat flash) bez przeladowania strony */
function showToast(type, msg) {
    var icons   = { success: '✓', error: '✕', warning: '⚠', info: 'ℹ' };
    var icon    = icons[type] || 'ℹ';
    var stack   = document.querySelector('.flash-stack');
    if (!stack) {
        stack = document.createElement('div');
        stack.className = 'flash-stack';
        document.body.appendChild(stack);
    }
    var div = document.createElement('div');
    div.className = 'flash flash--' + type;
    div.innerHTML =
        '<span class="flash__icon">' + icon + '</span>' +
        '<span>' + msg + '</span>' +
        '<button class="flash__close" onclick="this.parentElement.remove()">&#215;</button>';
    stack.appendChild(div);
    setTimeout(function() { if (div.parentNode) div.remove(); }, 5000);
}

/** Aktualizuje licznik koszyka w navbarze */
function updateCartBadge(count) {
    var badge = document.getElementById('cart-count');
    if (!badge) return;
    badge.textContent = count > 0 ? count : '';
    badge.classList.remove('cart-badge--bump');
    void badge.offsetWidth;
    badge.classList.add('cart-badge--bump');
    setTimeout(function() { badge.classList.remove('cart-badge--bump'); }, 400);
}

/* ================================================================
   CART AJAX
   ================================================================ */

/**
 * Wysyla zadanie POST do cart_ajax.php
 * @param {object} data - klucz:wartosc do wyslania
 * @returns Promise<object>
 */
function cartPost(data) {
    var token = getCsrfToken();
    var fd    = new FormData();

    fd.append('csrf_token', token);
    Object.keys(data).forEach(function(k) {
        fd.append(k, String(data[k]));
    });

    return fetch(getCartUrl(), {
        method:      'POST',
        body:        fd,
        credentials: 'same-origin'
    }).then(function(res) {
        return res.json();
    });
}

/** Dodaje produkt do koszyka */
function addToCart(productId, qty) {
    return cartPost({
        action:     'add',
        product_id: productId,
        qty:        qty || 1
    });
}

/** Aktualizuje ilosc w koszyku */
function updateCart(productId, qty) {
    return cartPost({
        action:     'update',
        product_id: productId,
        qty:        qty
    });
}

/** Usuwa produkt z koszyka */
function removeFromCart(productId) {
    return cartPost({
        action:     'remove',
        product_id: productId
    });
}

/** Czysci caly koszyk */
function clearCart() {
    return cartPost({ action: 'clear' });
}

/* ================================================================
   INICJALIZACJA - po zaladowaniu DOM
   ================================================================ */

document.addEventListener('DOMContentLoaded', function() {

    /* ------------------------------------------------------------
       1. Przyciski "Dodaj do koszyka" (karty produktow)
       ------------------------------------------------------------ */
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('[data-add-to-cart]');
        if (!btn) return;

        e.preventDefault();
        if (btn.disabled) return;

        var pid    = parseInt(btn.dataset.addToCart, 10);
        var useQty = btn.dataset.useQty === 'true';
        var qty    = 1;

        if (useQty) {
            var qtyInput = document.getElementById('qty-input');
            if (qtyInput) qty = parseInt(qtyInput.value, 10) || 1;
        }

        // Zablokuj przycisk na czas requestu
        btn.disabled = true;
        var originalHtml = btn.innerHTML;
        btn.innerHTML = '<span style="display:inline-block;animation:spin .6s linear infinite">&#8635;</span>';

        addToCart(pid, qty)
            .then(function(res) {
                if (res.ok) {
                    updateCartBadge(res.count);
                    showToast('success', res.message || 'Dodano do koszyka!');
                } else {
                    showToast('error', res.error || 'Blad dodawania do koszyka.');
                }
            })
            .catch(function(err) {
                showToast('error', 'Blad sieci. Sprawdz polaczenie.');
                console.error('Cart error:', err);
            })
            .finally(function() {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
    });

    /* ------------------------------------------------------------
       2. Strona koszyka - zmiana ilosci i usuwanie
       ------------------------------------------------------------ */
    var cartTable = document.getElementById('cart-table');
    if (cartTable) {

        // Klikniecia +/- i usun
        cartTable.addEventListener('click', function(e) {
            var minusBtn  = e.target.closest('.cart-qty-minus');
            var plusBtn   = e.target.closest('.cart-qty-plus');
            var removeBtn = e.target.closest('.cart-remove');

            if (minusBtn || plusBtn) {
                var pid   = (minusBtn || plusBtn).dataset.id;
                var input = cartTable.querySelector('.cart-qty-input[data-id="' + pid + '"]');
                if (!input) return;
                var newQty = parseInt(input.value, 10) + (minusBtn ? -1 : 1);
                if (newQty < 1) {
                    if (confirm('Usunac ten produkt z koszyka?')) {
                        doRemove(pid);
                    }
                } else {
                    input.value = newQty;
                    doUpdate(pid, newQty);
                }
            }

            if (removeBtn) {
                var pid2 = removeBtn.dataset.id;
                if (confirm('Usunac ten produkt z koszyka?')) {
                    doRemove(pid2);
                }
            }
        });

        // Zmiana wartosci inputa (bezposrednio)
        var debounceTimer;
        cartTable.addEventListener('change', function(e) {
            if (!e.target.classList.contains('cart-qty-input')) return;
            clearTimeout(debounceTimer);
            var pid = e.target.dataset.id;
            var qty = parseInt(e.target.value, 10);
            debounceTimer = setTimeout(function() {
                doUpdate(pid, qty);
            }, 400);
        });

        function doUpdate(pid, qty) {
            updateCart(pid, qty).then(function(res) {
                if (!res.ok) { showToast('error', res.error || 'Blad.'); return; }
                updateCartBadge(res.count);
                var subtotalEl = document.querySelector('[data-subtotal="' + pid + '"]');
                if (subtotalEl && res.subtotal) subtotalEl.textContent = res.subtotal;
                refreshSummary(res);
            }).catch(function() {
                showToast('error', 'Blad sieci.');
            });
        }

        function doRemove(pid) {
            removeFromCart(pid).then(function(res) {
                if (!res.ok) { showToast('error', res.error || 'Blad.'); return; }
                updateCartBadge(res.count);
                var row = document.querySelector('.cart-row[data-id="' + pid + '"]');
                if (row) {
                    row.style.transition = 'opacity .25s, transform .25s';
                    row.style.opacity    = '0';
                    row.style.transform  = 'translateX(30px)';
                    setTimeout(function() { row.remove(); refreshSummary(res); }, 280);
                }
            }).catch(function() {
                showToast('error', 'Blad sieci.');
            });
        }

        function refreshSummary(res) {
            var subtotalEl = document.getElementById('summary-subtotal');
            var totalEl    = document.getElementById('summary-total');
            if (subtotalEl && res.total)      subtotalEl.textContent = res.total;
            if (totalEl && res.cart_total !== undefined) {
                var shipping = parseFloat(res.cart_total) >= 299 ? 0 : 12.99;
                var grand    = (parseFloat(res.cart_total) + shipping).toFixed(2).replace('.', ',');
                totalEl.textContent = grand + ' zl';
            }
        }

        // Wyczysc koszyk
        var clearBtn = document.getElementById('clear-cart-btn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function() {
                if (!confirm('Wyczyscic caly koszyk?')) return;
                clearCart().then(function(res) {
                    if (res.ok) location.reload();
                });
            });
        }
    }

    /* ------------------------------------------------------------
       3. Nawigacja mobilna (hamburger)
       ------------------------------------------------------------ */
    var navToggle = document.getElementById('nav-toggle');
    var mainNav   = document.getElementById('main-nav');
    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function() {
            var open = mainNav.classList.toggle('main-nav--open');
            navToggle.setAttribute('aria-expanded', open);
        });
        document.addEventListener('click', function(e) {
            if (!navToggle.contains(e.target) && !mainNav.contains(e.target)) {
                mainNav.classList.remove('main-nav--open');
                navToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ------------------------------------------------------------
       4. Flash messages - auto-zamknij po 5s
       ------------------------------------------------------------ */
    document.querySelectorAll('.flash').forEach(function(el) {
        setTimeout(function() {
            el.style.transition = 'opacity .4s';
            el.style.opacity    = '0';
            setTimeout(function() { if (el.parentNode) el.remove(); }, 450);
        }, 5000);
    });

    /* ------------------------------------------------------------
       5. Pokaz/ukryj haslo
       ------------------------------------------------------------ */
    document.querySelectorAll('.password-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = document.getElementById(btn.dataset.target);
            if (!target) return;
            target.type = target.type === 'password' ? 'text' : 'password';
        });
    });

    /* ------------------------------------------------------------
       6. Sila hasla (pasek)
       ------------------------------------------------------------ */
    var pwdInput = document.getElementById('password');
    var pwdBar   = document.getElementById('pwd-strength');
    if (pwdInput && pwdBar) {
        pwdInput.addEventListener('input', function() {
            var v = pwdInput.value;
            var score = 0;
            if (v.length >= 8)               score++;
            if (v.length >= 12)              score++;
            if (/[A-Z]/.test(v))             score++;
            if (/[0-9]/.test(v))             score++;
            if (/[^A-Za-z0-9]/.test(v))     score++;
            var levels = [
                { pct:'20%', color:'#ff5c6e' },
                { pct:'40%', color:'#ff5c6e' },
                { pct:'60%', color:'#ffa532' },
                { pct:'80%', color:'#4fa3f7' },
                { pct:'100%',color:'#00c896' }
            ];
            var lvl = levels[Math.min(score, 4)];
            pwdBar.style.setProperty('--strength',       lvl.pct);
            pwdBar.style.setProperty('--strength-color', lvl.color);
        });
    }

    /* ------------------------------------------------------------
       7. Upload zdjecia - podglad
       ------------------------------------------------------------ */
    var fileInput   = document.getElementById('image');
    var previewArea = document.getElementById('upload-preview');
    var dropArea    = document.getElementById('upload-area');

    if (fileInput && previewArea) {
        fileInput.addEventListener('change', function() {
            var file = fileInput.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function(e) {
                previewArea.innerHTML = '<img src="' + e.target.result + '" style="max-width:100%;border-radius:8px;margin-top:.5rem;">';
            };
            reader.readAsDataURL(file);
        });
    }

    if (dropArea && fileInput) {
        dropArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            dropArea.classList.add('upload-area--drag');
        });
        dropArea.addEventListener('dragleave', function() {
            dropArea.classList.remove('upload-area--drag');
        });
        dropArea.addEventListener('drop', function(e) {
            e.preventDefault();
            dropArea.classList.remove('upload-area--drag');
            var file = e.dataTransfer.files[0];
            if (file && file.type.startsWith('image/')) {
                var dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    }

    /* ------------------------------------------------------------
       8. Metody platnosci - aktywne podswietlenie
       ------------------------------------------------------------ */
    document.querySelectorAll('.payment-method').forEach(function(label) {
        label.addEventListener('click', function() {
            document.querySelectorAll('.payment-method').forEach(function(l) {
                l.classList.remove('payment-method--selected');
            });
            label.classList.add('payment-method--selected');
        });
    });

    /* ------------------------------------------------------------
       9. Zakresla kodu pocztowego (auto format XX-XXX)
       ------------------------------------------------------------ */
    var postalInput = document.getElementById('postal_code');
    if (postalInput) {
        postalInput.addEventListener('input', function() {
            var v = postalInput.value.replace(/\D/g, '').slice(0, 5);
            if (v.length > 2) v = v.slice(0, 2) + '-' + v.slice(2);
            postalInput.value = v;
        });
    }

});

/* ================================================================
   CSS dla animacji spinnera (dodany dynamicznie)
   ================================================================ */
(function() {
    var s = document.createElement('style');
    s.textContent = '@keyframes spin { to { transform: rotate(360deg); } }';
    document.head.appendChild(s);
})();
