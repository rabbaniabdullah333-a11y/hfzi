/**
 * AURA Luxury — Premium Frontend CRO Engine v3.0
 * ================================================
 * Features:
 * - Cart AJAX operations
 * - Quantity controls
 * - Checkout payment gateway toggle
 * - Scroll reveal observer
 * - Counter animation
 * - Notification toasts
 * - Newsletter forms
 * - Contact forms
 * - Analytics tracking
 * - Hero slider
 * - FAQ accordion
 * - Wishlist localStorage
 * - Magnetic button effects
 */

/* ─── DOMContentLoaded Init ────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function() {
    initQuantityControls();
    initCheckoutPaymentGatewayToggle();
    initAjaxForms();
    initScrollReveal();
    initCounterAnimation();
    initMagneticButtons();
    syncCartBadge();
    trackPageImpression();
});

/* ─── 1. Quantity Controls ─────────────────────────────────── */
function initQuantityControls() {
    document.addEventListener('click', function(e) {
        var btn = e.target.closest('.qty-btn');
        if (!btn) return;

        var wrapper = btn.closest('.qty-input');
        if (!wrapper) return;
        var input = wrapper.querySelector('input[type="number"]');
        if (!input) return;

        var val = parseInt(input.value) || 1;
        var max = parseInt(input.max) || 9999;
        var min = parseInt(input.min) || 1;

        if (btn.classList.contains('plus')) {
            input.value = Math.min(val + 1, max);
        } else if (btn.classList.contains('minus')) {
            input.value = Math.max(val - 1, min);
        }

        // Cart page row update
        var row = btn.closest('tr');
        if (row && row.dataset.productId) {
            updateCartQuantity(row.dataset.productId, input.value);
        }
    });
}

/* ─── 2. Cart Operations ───────────────────────────────────── */
function addToCart(productId, qty, element) {
    qty = qty || 1;
    var btn = element || null;
    if (btn) {
        var originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
    }

    var formData = new FormData();
    formData.append('action', 'add');
    formData.append('product_id', productId);
    formData.append('qty', qty);

    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/cart.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                updateCartHeaderCount(data.total_items);
                showNotification(
                    '<i class="fa-solid fa-bag-shopping"></i> Added to your bag!',
                    'success'
                );
                // Cart badge pulse animation
                var badge = document.querySelector('.cart-count');
                if (badge) {
                    badge.style.transform = 'scale(1.5)';
                    setTimeout(function() { badge.style.transform = ''; }, 300);
                }
            } else {
                showNotification(data.message || 'Error adding to cart.', 'error');
            }
            if (btn) { btn.disabled = false; btn.innerHTML = originalHTML; }
        })
        .catch(function(err) {
            console.error('Cart error:', err);
            showNotification('Failed to add to cart. Please try again.', 'error');
            if (btn) { btn.disabled = false; btn.innerHTML = originalHTML; }
        });
}

function updateCartQuantity(productId, qty) {
    var formData = new FormData();
    formData.append('action', 'update');
    formData.append('product_id', productId);
    formData.append('qty', qty);

    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/cart.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                window.location.reload();
            } else {
                showNotification(data.message || 'Failed to update quantity.', 'error');
            }
        })
        .catch(function(err) { console.error(err); });
}

function removeFromCart(productId) {
    var formData = new FormData();
    formData.append('action', 'remove');
    formData.append('product_id', productId);

    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/cart.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                window.location.reload();
            } else {
                showNotification(data.message || 'Failed to remove item.', 'error');
            }
        })
        .catch(function(err) { console.error(err); });
}

function applyCoupon() {
    var input = document.getElementById('couponInput');
    if (!input) return;
    var code = input.value.trim();
    if (!code) {
        showNotification('Please enter a coupon code.', 'error');
        return;
    }
    var btn = document.getElementById('couponBtn');
    if (btn) btn.disabled = true;

    var formData = new FormData();
    formData.append('action', 'apply_coupon');
    formData.append('coupon_code', code);

    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/cart.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                showNotification(data.message, 'success');
                setTimeout(function() { window.location.reload(); }, 600);
            } else {
                showNotification(data.message || 'Invalid coupon code.', 'error');
            }
        })
        .catch(function(err) {
            console.error(err);
            showNotification('Error applying coupon.', 'error');
        })
        .finally(function() {
            if (btn) btn.disabled = false;
        });
}

function removeCoupon() {
    var formData = new FormData();
    formData.append('action', 'remove_coupon');

    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/cart.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                showNotification(data.message, 'success');
                setTimeout(function() { window.location.reload(); }, 600);
            } else {
                showNotification('Failed to remove coupon.', 'error');
            }
        })
        .catch(function(err) {
            console.error(err);
            showNotification('Error removing coupon.', 'error');
        });
}

function updateCartHeaderCount(count) {
    var badges = document.querySelectorAll('.cart-count, .badge-dot.cart-count');
    badges.forEach(function(badge) {
        badge.textContent = count;
        badge.style.display = count > 0 ? 'flex' : 'none';
    });
}

function syncCartBadge() {
    // Called on init — relies on server-rendered value already being there
    var badge = document.querySelector('.cart-count');
    if (badge && badge.textContent === '0') {
        badge.style.display = 'none';
    }
}

/* ─── 3. Checkout Payment Gateway Toggle ───────────────────── */
function initCheckoutPaymentGatewayToggle() {
    var methods = document.querySelectorAll('.payment-method');
    if (!methods.length) return;

    methods.forEach(function(method) {
        var radio = method.querySelector('input[type="radio"]');
        method.addEventListener('click', function() {
            if (radio) radio.checked = true;
            methods.forEach(function(m) { m.classList.remove('active'); });
            method.classList.add('active');
            document.querySelectorAll('.payment-gateway-ui').forEach(function(ui) {
                ui.classList.remove('active');
            });
            if (radio) {
                var ui = document.getElementById(radio.value.toLowerCase() + '-ui');
                if (ui) ui.classList.add('active');
            }
        });
    });

    // Pre-select first
    if (methods[0]) methods[0].click();
}

/* ─── 4. Scroll Reveal ─────────────────────────────────────── */
function initScrollReveal() {
    var els = document.querySelectorAll('.reveal');
    if (!els.length) return;

    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                // Don't unobserve so re-entry works
            }
        });
    }, {
        threshold: 0.08,
        rootMargin: '0px 0px -40px 0px'
    });

    els.forEach(function(el) { observer.observe(el); });
}

/* ─── 5. Counter Animation ─────────────────────────────────── */
function initCounterAnimation() {
    var counters = document.querySelectorAll('.stat-number[data-target]');
    if (!counters.length) return;

    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                var el = entry.target;
                var target = parseInt(el.dataset.target) || 0;
                var suffix = el.dataset.suffix || '';
                var duration = 2000;
                var startTime = null;

                function step(ts) {
                    if (!startTime) startTime = ts;
                    var progress = Math.min((ts - startTime) / duration, 1);
                    var eased = 1 - Math.pow(1 - progress, 4);
                    el.textContent = Math.floor(eased * target).toLocaleString() + suffix;
                    if (progress < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
                observer.unobserve(el);
            }
        });
    }, { threshold: 0.5 });

    counters.forEach(function(el) { observer.observe(el); });
}

/* ─── 6. Magnetic Button Effects ───────────────────────────── */
function initMagneticButtons() {
    document.querySelectorAll('.btn-solid, .btn-lg').forEach(function(btn) {
        btn.addEventListener('mousemove', function(e) {
            var rect = btn.getBoundingClientRect();
            var x = e.clientX - rect.left - rect.width / 2;
            var y = e.clientY - rect.top - rect.height / 2;
            btn.style.transform = 'translate(' + (x * 0.15) + 'px, ' + (y * 0.2) + 'px)';
        });
        btn.addEventListener('mouseleave', function() {
            btn.style.transform = '';
        });
    });
}

/* ─── 7. AJAX Forms ────────────────────────────────────────── */
function initAjaxForms() {
    // Newsletter forms (multiple on page)
    document.querySelectorAll('.newsletter-form').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            var emailInput = form.querySelector('input[type="email"]');
            if (!emailInput || !emailInput.value) return;

            var submitBtn = form.querySelector('button[type="submit"]');
            var originalText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>';
            }

            var formData = new FormData();
            formData.append('email', emailInput.value);

            fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/newsletter.php', { method: 'POST', body: formData })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showNotification('🎉 You\'re in! Welcome to the AURA inner circle.', 'success');
                        emailInput.value = '';
                    } else {
                        showNotification(data.message || 'Subscription failed. Try again.', 'error');
                    }
                })
                .catch(function() { showNotification('Please try again.', 'error'); })
                .finally(function() {
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalText; }
                });
        });
    });

    // Contact form (skip if already handled inline with data-handled)
    var contactForm = document.querySelector('form.contact-form:not([data-handled])');
    if (contactForm) {
        contactForm.addEventListener('submit', function(e) {
            e.preventDefault();
            var formData = new FormData(contactForm);
            fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/contact.php', { method: 'POST', body: formData })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showNotification('✉️ Message sent! We\'ll respond within 24 hours.', 'success');
                        contactForm.reset();
                    } else {
                        showNotification(data.message || 'Failed to send. Try again.', 'error');
                    }
                })
                .catch(function() { showNotification('Connection error. Please try again.', 'error'); });
        });
    }
}

/* ─── 8. Analytics ─────────────────────────────────────────── */
function trackPageImpression() {
    var page = window.location.pathname.split('/').pop() || 'index.php';
    var formData = new FormData();
    formData.append('page', page);
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/analytics.php', { method: 'POST', body: formData })
        .catch(function() {}); // Silent fail
}

function trackCheckoutFunnel(stage) {
    var form = document.querySelector('.checkout-form');
    if (!form) return;
    var formData = new FormData();
    formData.append('stage', stage);
    formData.append('email', (form.email && form.email.value) || '');
    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/checkout.php', { method: 'POST', body: formData }).catch(function() {});
}

/* ─── 9. Notification Toast ────────────────────────────────── */
function showNotification(message, type) {
    type = type || 'success';

    // Remove existing
    var existing = document.querySelector('.custom-notification');
    if (existing) {
        existing.remove();
    }

    var icons = {
        success: '<i class="fa-solid fa-circle-check" style="color:#2eb872;font-size:1.1rem;"></i>',
        error:   '<i class="fa-solid fa-circle-xmark" style="color:#e63946;font-size:1.1rem;"></i>',
        info:    '<i class="fa-solid fa-circle-info" style="color:#4cc9f0;font-size:1.1rem;"></i>',
        warning: '<i class="fa-solid fa-triangle-exclamation" style="color:#ff9f1c;font-size:1.1rem;"></i>',
    };

    var notif = document.createElement('div');
    notif.className = 'custom-notification alert alert-' + type;
    notif.innerHTML = (icons[type] || '') + ' <span>' + message + '</span>';

    var colors = { success: '#2eb872', error: '#e63946', info: '#4cc9f0', warning: '#ff9f1c' };
    notif.style.borderLeftWidth = '3px';
    notif.style.borderLeftColor = colors[type] || colors.success;

    document.body.appendChild(notif);

    setTimeout(function() {
        notif.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        notif.style.opacity = '0';
        notif.style.transform = 'translateX(120%)';
        setTimeout(function() { if (notif.parentNode) notif.remove(); }, 500);
    }, 4000);
}

/* ─── 10. Wishlist (localStorage) ──────────────────────────── */
window.toggleWishlist = function(productId, btn) {
    var pid = parseInt(productId, 10);
    if (!pid) return;
    var wl = [];
    try {
        var parsed = JSON.parse(localStorage.getItem('aura_wishlist') || '[]');
        wl = Array.isArray(parsed) ? parsed.map(function(x) { return parseInt(x, 10); }).filter(Boolean) : [];
    } catch (e) { wl = []; }

    var idx = wl.indexOf(pid);

    if (idx === -1) {
        wl.push(pid);
        if (btn) { btn.classList.add('active'); }
        showNotification('<i class="fa-solid fa-heart" style="color:#e63946;"></i> Added to wishlist!', 'success');
    } else {
        wl.splice(idx, 1);
        if (btn) { btn.classList.remove('active'); }
        showNotification('Removed from wishlist', 'info');
    }

    try { localStorage.setItem('aura_wishlist', JSON.stringify(wl)); } catch (e) {}

    if (typeof window.syncWishlistBadge === 'function') {
        window.syncWishlistBadge();
    } else {
        var badge = document.getElementById('wishlist-badge');
        if (badge) {
            badge.textContent = wl.length;
            badge.style.display = wl.length > 0 ? 'flex' : 'none';
        }
    }
};

/* ─── 11. Quick View ────────────────────────────────────────── */
window.openQuickView = function(productId) {
    var overlay = document.getElementById('quickViewOverlay');
    var content = document.getElementById('quickViewContent');
    if (!overlay) return;

    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';

    if (content) {
        content.innerHTML = '<div style="padding:60px; text-align:center; grid-column:span 2;">' +
            '<i class="fa-solid fa-spinner fa-spin" style="font-size:2rem; color:var(--gold);"></i>' +
            '</div>';
    }

    fetch((typeof BASE_URL !== 'undefined' ? BASE_URL : '') + 'api/quick_view.php?id=' + encodeURIComponent(productId))
        .then(function(r) { return r.text(); })
        .then(function(html) {
            if (content) content.innerHTML = html;
        })
        .catch(function() {
            if (content) {
                var safeId = encodeURIComponent(String(productId || ''));
                content.innerHTML = '<div style="padding:40px; text-align:center; grid-column:span 2; color:var(--text-secondary);">' +
                    '<i class="fa-solid fa-gem" style="font-size:2rem; opacity:0.3; display:block; margin-bottom:16px;"></i>' +
                    'Unable to load product preview. <br><a href="product.php?id=' + safeId + '" style="color:var(--gold);margin-top:12px;display:inline-block;">View Full Page →</a>' +
                    '</div>';
            }
        });
};

window.closeQuickView = function() {
    var overlay = document.getElementById('quickViewOverlay');
    if (overlay) overlay.classList.remove('open');
    document.body.style.overflow = '';
};

/* ─── 12. FAQ Accordion (global) ────────────────────────────── */
window.toggleFAQ = function(btn) {
    var item = btn.closest('.faq-item');
    if (!item) return;
    var wasOpen = item.classList.contains('open');
    // Close all
    document.querySelectorAll('.faq-item.open').forEach(function(i) {
        i.classList.remove('open');
        var q = i.querySelector('.faq-question');
        if (q) q.setAttribute('aria-expanded', 'false');
    });
    // Open this one
    if (!wasOpen) {
        item.classList.add('open');
        btn.setAttribute('aria-expanded', 'true');
    }
};

/* ─── 13. Star Rating Selector (review form) ────────────────── */
window.hoverStars = function(n) {
    document.querySelectorAll('#starRater i').forEach(function(star, i) {
        star.className = i < n ? 'fa-solid fa-star' : 'fa-regular fa-star';
        star.style.color = i < n ? 'var(--gold)' : 'rgba(212,175,55,0.3)';
    });
};
window.resetStars = function() {
    var selected = parseInt(document.getElementById('ratingInput') && document.getElementById('ratingInput').value) || 5;
    document.querySelectorAll('#starRater i').forEach(function(star, i) {
        star.className = i < selected ? 'fa-solid fa-star' : 'fa-regular fa-star';
        star.style.color = i < selected ? 'var(--gold)' : 'rgba(212,175,55,0.3)';
    });
};
window.selectStar = function(n) {
    var input = document.getElementById('ratingInput');
    if (input) input.value = n;
    window.resetStars();
};

/* ─── 14. Product Gallery Swap ──────────────────────────────── */
window.swapGalleryImage = function(thumb, src) {
    var target = document.getElementById('view-target');
    if (target) {
        target.style.opacity = '0';
        setTimeout(function() {
            target.src = src;
            target.style.opacity = '1';
        }, 150);
    }
    document.querySelectorAll('.gallery-thumbs .thumb').forEach(function(t) {
        t.classList.remove('active');
    });
    if (thumb) thumb.classList.add('active');
};

/* ─── 15. Checkout Funnel Tracking ──────────────────────────── */
(function() {
    var checkoutInputs = document.querySelectorAll('.checkout-form input, .checkout-form textarea');
    checkoutInputs.forEach(function(input) {
        input.addEventListener('blur', function() {
            if (input.value.trim()) trackCheckoutFunnel('field_filled');
        });
    });
})();

/* ─── Keyboard Accessibility ────────────────────────────────── */
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeQuickView();
        var ep = document.getElementById('exitPopup');
        if (ep && ep.classList.contains('visible')) {
            ep.classList.remove('visible');
        }
    }
});
