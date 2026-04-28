/**
 * Promo Page Slider – Frontend
 *
 * Focal-point horizontal carousel.
 * The active banner is always centered in the visible window.
 * Clicking a side banner activates it (and centers it).
 * Prev / Next arrows step through banners one at a time.
 * Touch / swipe and keyboard arrows also step through banners.
 * The active banner's product grid is shown below the carousel.
 */
(function () {
  'use strict';

  // ── Init all sliders on the page ─────────────────────────────────────────
  function initAll() {
    document.querySelectorAll('.pps-slider-wrapper').forEach(initSlider);
  }

  function initSlider(wrapper) {
    var track       = wrapper.querySelector('.pps-track');
    var clip        = wrapper.querySelector('.pps-track-clip');
    var slides      = Array.from(wrapper.querySelectorAll('.pps-slide'));
    var panels      = Array.from(wrapper.querySelectorAll('.pps-product-panel'));
    var prevBtn     = wrapper.querySelector('.pps-nav--prev');
    var nextBtn     = wrapper.querySelector('.pps-nav--next');
    var scrollThumb = wrapper.querySelector('.pps-scrollbar__thumb');
    var total       = slides.length;

    if (!total || !clip || !track) return;

    var viewStart   = 0;   // index of leftmost visible slide
    var activeIndex = 0;   // the "focal" banner (drives product panel)

    // ── Measure ──────────────────────────────────────────────────────────
    function getPerView() {
      var raw = getComputedStyle(wrapper).getPropertyValue('--pps-per-view').trim();
      return Math.max(1, parseInt(raw, 10) || 3);
    }

    function getGap() {
      var raw = getComputedStyle(wrapper).getPropertyValue('--pps-gap').trim();
      return parseFloat(raw) || 16;
    }

    // CSS sets slide widths via container queries; we just read the result.
    function getSlideWidth() {
      return slides[0] ? slides[0].offsetWidth : 0;
    }

    // ── Translate the track so viewStart is the leftmost visible slide ──
    function applyTranslate() {
      var offset = viewStart * (getSlideWidth() + getGap());
      track.style.transform = 'translateX(-' + offset + 'px)';
    }

    // ── Clamp + apply a new viewStart ────────────────────────────────────
    function scrollTo(index) {
      var maxStart = Math.max(0, total - getPerView());
      viewStart    = Math.max(0, Math.min(maxStart, index));
      applyTranslate();
      updateScrollbar();
    }

    // ── Center a given banner index in the visible window ────────────────
    function centerOn(index) {
      var perView   = getPerView();
      var halfView  = Math.floor(perView / 2);
      scrollTo(index - halfView);
    }

    // ── Update prev / next button states ─────────────────────────────────
    function updateNav() {
      if (prevBtn) prevBtn.disabled = (activeIndex <= 0);
      if (nextBtn) nextBtn.disabled = (activeIndex >= total - 1);
    }

    // ── Update scrollbar thumb (tracks active banner position) ───────────
    function updateScrollbar() {
      if (!scrollThumb) return;
      if (total <= 1) {
        scrollThumb.style.width     = '100%';
        scrollThumb.style.transform = 'translateX(0)';
        return;
      }
      var thumbW = (1 / total) * 100;
      var thumbX = (activeIndex / (total - 1)) * (100 - thumbW);
      scrollThumb.style.width     = thumbW + '%';
      scrollThumb.style.transform = 'translateX(' + (thumbX / thumbW * 100) + '%)';
    }

    // ── Activate a banner: center it, highlight it, show its products ─────
    function activate(index) {
      index       = Math.max(0, Math.min(total - 1, index));
      activeIndex = index;

      slides.forEach(function (s, i) {
        var on = (i === index);
        s.classList.toggle('pps-slide--active', on);
        s.setAttribute('aria-pressed', on ? 'true' : 'false');
      });

      panels.forEach(function (p, i) {
        p.classList.toggle('pps-product-panel--active', i === index);
      });

      centerOn(index);
      updateNav();
      updateScrollbar();
    }

    // ── Arrow navigation (step one banner at a time) ──────────────────────
    if (prevBtn) {
      prevBtn.addEventListener('click', function () { activate(activeIndex - 1); });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function () { activate(activeIndex + 1); });
    }

    // ── Slide click ───────────────────────────────────────────────────────
    slides.forEach(function (slide) {
      slide.addEventListener('click', function () {
        var idx = parseInt(slide.dataset.index, 10);
        if (idx !== activeIndex) activate(idx);
      });

      // Keyboard: Enter / Space
      slide.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          activate(parseInt(slide.dataset.index, 10));
        }
      });
    });

    // ── Keyboard arrows on wrapper ────────────────────────────────────────
    wrapper.setAttribute('tabindex', '-1');
    wrapper.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft')  { activate(activeIndex - 1); e.preventDefault(); }
      if (e.key === 'ArrowRight') { activate(activeIndex + 1); e.preventDefault(); }
    });

    // ── Touch / Swipe ─────────────────────────────────────────────────────
    var touchStartX = null;
    var touchStartY = null;
    var axisLocked  = null;
    var THRESHOLD   = 50;
    var AXIS_LOCK   = 10;

    clip.addEventListener('touchstart', function (e) {
      touchStartX = e.touches[0].clientX;
      touchStartY = e.touches[0].clientY;
      axisLocked  = null;
    }, { passive: true });

    clip.addEventListener('touchmove', function (e) {
      if (!touchStartX) return;
      var dx = e.touches[0].clientX - touchStartX;
      var dy = e.touches[0].clientY - touchStartY;
      if (!axisLocked && (Math.abs(dx) > AXIS_LOCK || Math.abs(dy) > AXIS_LOCK)) {
        axisLocked = Math.abs(dx) > Math.abs(dy) ? 'h' : 'v';
      }
      if (axisLocked === 'h') e.preventDefault();
    }, { passive: false });

    clip.addEventListener('touchend', function (e) {
      if (!touchStartX || axisLocked !== 'h') {
        touchStartX = touchStartY = null; axisLocked = null; return;
      }
      var dx = e.changedTouches[0].clientX - touchStartX;
      if (Math.abs(dx) >= THRESHOLD) {
        activate(dx < 0 ? activeIndex + 1 : activeIndex - 1);
      }
      touchStartX = touchStartY = null; axisLocked = null;
    }, { passive: true });

    // ── Add-to-cart ───────────────────────────────────────────────────────
    wrapper.addEventListener('click', function (e) {
      var btn = e.target.closest('.pps-product-card__atc[data-product-id]');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();

      var productId = btn.dataset.productId;
      var card      = btn.closest('.pps-product-card');
      var qtyInput  = card ? card.querySelector('.pps-product-card__qty') : null;
      var qty       = qtyInput ? Math.max(1, parseInt(qtyInput.value, 10) || 1) : 1;
      var origText  = btn.textContent;
      btn.textContent = 'Adding\u2026';
      btn.disabled    = true;

      var wcAjaxUrl = (window.ppsPublic && ppsPublic.wcAjaxUrl) || '/?wc-ajax=add_to_cart';
      var data = new URLSearchParams({
        product_id: productId,
        quantity:   qty
      });
      fetch(wcAjaxUrl, {
        method: 'POST',
        body:   data
      }).then(function (response) {
        return response.text();
      }).then(function (text) {
        var json = null;
        try {
          var trimmed = text.trim();
          var start   = trimmed.indexOf('{');
          if (start > 0) trimmed = trimmed.slice(start);
          json = JSON.parse(trimmed);
        } catch (e) { /* non-JSON response — treat as success */ }

        if (json && json.error) {
          btn.textContent = origText;
          btn.disabled    = false;
          return;
        }
        btn.textContent = 'Added \u2713';
        if (typeof jQuery !== 'undefined') {
          if (json && json.fragments) {
            jQuery(document.body).trigger('added_to_cart', [json.fragments, json.cart_hash]);
          } else {
            jQuery(document.body).trigger('wc_fragment_refresh');
          }
        }
        setTimeout(function () { btn.textContent = origText; btn.disabled = false; }, 2200);
      }).catch(function () {
        btn.textContent = origText;
        btn.disabled    = false;
      });
    });

    // ── Quantity steppers ─────────────────────────────────────────────────
    wrapper.addEventListener('click', function (e) {
      var btn = e.target.closest('.pps-qty-btn');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();
      var card  = btn.closest('.pps-product-card');
      var input = card ? card.querySelector('.pps-product-card__qty') : null;
      if (!input) return;
      var val = parseInt(input.value, 10) || 1;
      input.value = btn.classList.contains('pps-qty-minus')
        ? Math.max(1, val - 1)
        : Math.min(99, val + 1);
    });

    // ── Free gift / promo eligibility ─────────────────────────────────────
    function checkPromoEligibility(section) {
      var coupon = section.dataset.promoCoupon;
      if (!coupon) return;
      var ajaxUrl = (window.ppsPublic && ppsPublic.ajaxUrl) || '/wp-admin/admin-ajax.php';

      var params = {
        action:     'pps_check_promo',
        coupon:     coupon,
        slider_id:  section.dataset.sliderId  || '',
        banner_id:  section.dataset.bannerId  || ''
      };
      // For % discount sections, verify at least one promoted product is in cart
      if (section.dataset.promoType === 'discount' && section.dataset.productIds) {
        params.banner_product_ids = section.dataset.productIds;
      }

      fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams(params) })
      .then(function (r) { return r.json(); })
      .then(function (resp) {
        var shortfallEl  = section.querySelector('.pps-free-gift-shortfall');
        var descLocked   = section.querySelector('.pps-free-gift-desc--locked');
        var descUnlocked = section.querySelector('.pps-free-gift-desc--unlocked');
        var claimBtn     = section.querySelector('.pps-free-gift-claim');

        if (!resp.success) {
          // Server error — keep section visible but locked
          lockSection(section, 'Add the required products to your cart to unlock.', shortfallEl, descLocked, descUnlocked, claimBtn);
          return;
        }

        var d = resp.data;

        if (d.eligible) {
          var wasLocked = section.classList.contains('pps-free-gift-section--locked');
          section.classList.remove('pps-free-gift-section--locked');

          if (descLocked)   descLocked.style.display   = 'none';
          if (descUnlocked) descUnlocked.style.display = '';
          if (shortfallEl)  shortfallEl.textContent    = '';

          // Restore "already applied" state — only for discount sections
          if (d.already_applied && section.dataset.promoType === 'discount') {
            section.classList.add('pps-free-gift-section--claimed');
            if (claimBtn) {
              claimBtn.disabled    = true;
              claimBtn.textContent = '\u2713 Discount applied!';
            }
          } else {
            checkAllGroupsSelected(section);
          }

          if (wasLocked) {
            section.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          }
        } else {
          // Not yet eligible — show locked preview with progress message
          section.classList.remove('pps-free-gift-section--claimed');
          var msg = '';
          if (d.shortfall_formatted) {
            msg = 'Spend ' + d.shortfall_formatted + ' more to unlock.';
          } else {
            msg = 'Add the required products to your cart to unlock.';
          }
          lockSection(section, msg, shortfallEl, descLocked, descUnlocked, claimBtn);
        }
      })
      .catch(function () {
        var shortfallEl  = section.querySelector('.pps-free-gift-shortfall');
        var descLocked   = section.querySelector('.pps-free-gift-desc--locked');
        var descUnlocked = section.querySelector('.pps-free-gift-desc--unlocked');
        var claimBtn     = section.querySelector('.pps-free-gift-claim');
        lockSection(section, '', shortfallEl, descLocked, descUnlocked, claimBtn);
      });

      function lockSection(section, msg, shortfallEl, descLocked, descUnlocked, claimBtn) {
        section.classList.add('pps-free-gift-section--locked');
        if (descLocked)   descLocked.style.display   = '';
        if (descUnlocked) descUnlocked.style.display = 'none';
        if (shortfallEl)  shortfallEl.textContent    = msg;
        if (claimBtn) {
          claimBtn.disabled    = true;
          claimBtn.textContent = section.dataset.promoType === 'discount' ? 'Apply Discount' : 'Select a product from each group to claim';
        }
      }
    }

    // Check active panel on init; re-check on banner switch
    function checkActivePromos() {
      wrapper.querySelectorAll('.pps-product-panel--active .pps-free-gift-section').forEach(checkPromoEligibility);
    }
    checkActivePromos();

    // Patch activate() to re-check on panel switch
    var _origActivate = activate;
    activate = function (index) {
      _origActivate(index);
      checkActivePromos();
    };

    // Re-check after any cart change (covers all WC + theme variants)
    if (typeof jQuery !== 'undefined') {
      jQuery(document.body).on(
        'added_to_cart removed_from_cart updated_cart_totals wc_fragments_refreshed wc_fragments_loaded wc_fragment_refresh cart_page_refreshed',
        function () { checkActivePromos(); }
      );
    }

    // ── Free gift item selection (group-aware) ────────────────────────────
    function checkAllGroupsSelected(section) {
      var claimBtn = section.querySelector('.pps-free-gift-claim');
      if (!claimBtn) return;

      // Never re-enable the button once the promotion has been claimed
      if (section.classList.contains('pps-free-gift-section--claimed')) {
        return;
      }

      // % discount section: no product selection needed — button is always ready
      if (section.dataset.promoType === 'discount') {
        claimBtn.disabled = false;
        return;
      }

      // Free gift section: every group must have enough qty selected
      var groups = Array.from(section.querySelectorAll('.pps-free-gift-group'));
      var allSelected;
      if (groups.length > 0) {
        allSelected = groups.every(function (g) {
          var pick  = Math.max(1, parseInt(g.dataset.pick, 10) || 1);
          var total = 0;
          g.querySelectorAll('.pps-free-gift-item--selected').forEach(function (it) {
            var qtyInput = it.querySelector('.pps-fg-qty-input');
            total += qtyInput ? (Math.max(1, parseInt(qtyInput.value, 10) || 1)) : 1;
          });
          return total >= pick;
        });
      } else {
        allSelected = section.querySelector('.pps-free-gift-item--selected') !== null;
      }
      claimBtn.disabled = !allSelected;
      if (allSelected) claimBtn.textContent = 'Claim Free Gift';
    }

    wrapper.addEventListener('click', function (e) {
      var item = e.target.closest('.pps-free-gift-item');
      if (!item) return;
      // Ignore clicks on the qty stepper — those are handled by their own listener
      if (e.target.closest('.pps-fg-qty-wrap')) return;
      var group   = item.closest('.pps-free-gift-group');
      var section = item.closest('.pps-free-gift-section');
      if (!section || section.classList.contains('pps-free-gift-section--locked')) return;

      if (group) {
        var pick = Math.max(1, parseInt(group.dataset.pick, 10) || 1);
        if (item.classList.contains('pps-free-gift-item--selected')) {
          // Toggle off — hide and reset qty
          item.classList.remove('pps-free-gift-item--selected');
          var qw = item.querySelector('.pps-fg-qty-wrap');
          if (qw) { qw.style.display = 'none'; var inp = qw.querySelector('.pps-fg-qty-input'); if (inp) inp.value = 1; }
        } else {
          // Compute current total selected qty in this group
          var totalQty = 0;
          group.querySelectorAll('.pps-free-gift-item--selected').forEach(function (it) {
            var qi = it.querySelector('.pps-fg-qty-input');
            totalQty += qi ? (Math.max(1, parseInt(qi.value, 10) || 1)) : 1;
          });
          if (totalQty >= pick) {
            // Deselect the first selected item to make room
            var first = group.querySelector('.pps-free-gift-item--selected');
            if (first) {
              first.classList.remove('pps-free-gift-item--selected');
              var fqw = first.querySelector('.pps-fg-qty-wrap');
              if (fqw) { fqw.style.display = 'none'; var fi = fqw.querySelector('.pps-fg-qty-input'); if (fi) fi.value = 1; }
            }
          }
          item.classList.add('pps-free-gift-item--selected');
          var qwShow = item.querySelector('.pps-fg-qty-wrap');
          if (qwShow && pick > 1) qwShow.style.display = '';
        }
      } else {
        // Legacy flat layout — deselect all, then select clicked
        section.querySelectorAll('.pps-free-gift-item').forEach(function (i) {
          i.classList.remove('pps-free-gift-item--selected');
          var qw = i.querySelector('.pps-fg-qty-wrap');
          if (qw) { qw.style.display = 'none'; var inp = qw.querySelector('.pps-fg-qty-input'); if (inp) inp.value = 1; }
        });
        item.classList.add('pps-free-gift-item--selected');
      }
      checkAllGroupsSelected(section);
    });

    // ── Free gift qty steppers ────────────────────────────────────────────
    wrapper.addEventListener('click', function (e) {
      var btn = e.target.closest('.pps-fg-qty-btn');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation(); // don't bubble up to item click handler
      var item  = btn.closest('.pps-free-gift-item');
      var group = item ? item.closest('.pps-free-gift-group') : null;
      var inp   = btn.closest('.pps-fg-qty-wrap') ? btn.closest('.pps-fg-qty-wrap').querySelector('.pps-fg-qty-input') : null;
      if (!inp) return;
      var pick   = group ? Math.max(1, parseInt(group.dataset.pick, 10) || 1) : 1;
      var curVal = Math.max(1, parseInt(inp.value, 10) || 1);
      if (btn.classList.contains('pps-fg-qty-minus')) {
        inp.value = Math.max(1, curVal - 1);
      } else {
        inp.value = Math.min(pick, curVal + 1);
      }
      var section = btn.closest('.pps-free-gift-section');
      if (section) checkAllGroupsSelected(section);
    });

    // ── Free gift / discount claim ────────────────────────────────────────
    wrapper.addEventListener('click', function (e) {
      var btn = e.target.closest('.pps-free-gift-claim');
      if (!btn || btn.disabled) return;

      var coupon     = btn.dataset.coupon;
      var nonce      = btn.dataset.nonce || (window.ppsPublic && ppsPublic.nonce) || '';
      var section    = btn.closest('.pps-free-gift-section');
      var isDiscount = section && section.dataset.promoType === 'discount';
      if (!coupon || !section) return;

      // Collect selected gift products (free gift flow only)
      var productIds = [];
      if (!isDiscount) {
        var groups = Array.from(section.querySelectorAll('.pps-free-gift-group'));
        if (groups.length > 0) {
          groups.forEach(function (g) {
            g.querySelectorAll('.pps-free-gift-item--selected').forEach(function (sel) {
              if (sel.dataset.productId) productIds.push(sel.dataset.productId);
            });
          });
        } else {
          var sel = section.querySelector('.pps-free-gift-item--selected');
          if (sel && sel.dataset.productId) productIds.push(sel.dataset.productId);
        }
        if (!productIds.length) return;
      }

      var origText = btn.textContent;
      btn.textContent = isDiscount ? 'Applying\u2026' : 'Claiming\u2026';
      btn.disabled    = true;

      // Guard: section must not be locked (conditions not met)
      if (section.classList.contains('pps-free-gift-section--locked')) return;

      var ajaxUrl = (window.ppsPublic && ppsPublic.ajaxUrl) || '/wp-admin/admin-ajax.php';
      var body = new URLSearchParams({
        action:    'pps_claim_free_gift',
        nonce:     nonce,
        coupon:    coupon,
        slider_id: section.dataset.sliderId || '',
        banner_id: section.dataset.bannerId || ''
      });

      if (isDiscount) {
        // % discount flow: send the banner's product IDs so the server can restrict
        // the coupon to only those products during WC discount calculation
        var bannerIds = (section.dataset.productIds || '').split(',').filter(Boolean);
        bannerIds.forEach(function (id) { body.append('banner_product_ids[]', id); });
      } else {
        // Free gift flow: send product_ids[] + product_qtys[] in parallel
        var groups2 = Array.from(section.querySelectorAll('.pps-free-gift-group'));
        if (groups2.length > 0) {
          groups2.forEach(function (g) {
            g.querySelectorAll('.pps-free-gift-item--selected').forEach(function (sel) {
              if (!sel.dataset.productId) return;
              var qi  = sel.querySelector('.pps-fg-qty-input');
              var qty = qi ? Math.max(1, parseInt(qi.value, 10) || 1) : 1;
              body.append('product_ids[]',  sel.dataset.productId);
              body.append('product_qtys[]', qty);
            });
          });
        } else {
          var flatSel = section.querySelector('.pps-free-gift-item--selected');
          if (flatSel && flatSel.dataset.productId) {
            body.append('product_ids[]',  flatSel.dataset.productId);
            body.append('product_qtys[]', 1);
          }
        }
      }

      fetch(ajaxUrl, { method: 'POST', body: body })
      .then(function (r) { return r.json(); })
      .then(function (resp) {
        if (resp.success) {
          // Mark the section as claimed so cart-change re-checks don't re-enable
          // the button or re-trigger the scroll animation.
          section.classList.add('pps-free-gift-section--claimed');

          if (isDiscount) {
            btn.textContent = '\u2713 Discount applied!';
            btn.disabled    = true;
          } else {
            btn.textContent = '\u2713 Gift added to cart!';
            section.querySelectorAll('.pps-free-gift-item').forEach(function (i) {
              i.style.pointerEvents = 'none';
              i.style.opacity = '0.45';
            });
            productIds.forEach(function (pid) {
              var claimed = section.querySelector('[data-product-id="' + pid + '"]');
              if (claimed) { claimed.style.opacity = '1'; }
            });
          }
          if (typeof jQuery !== 'undefined') {
            var frags = (resp.data && resp.data.fragments) ? resp.data.fragments : {};
            var hash  = (resp.data && resp.data.cart_hash)  ? resp.data.cart_hash  : '';
            jQuery(document.body).trigger('added_to_cart',    [frags, hash]);
            jQuery(document.body).trigger('wc_fragment_refresh');
          }
        } else {
          btn.textContent = origText;
          btn.disabled    = false;
          alert(resp.data || (isDiscount ? 'Could not apply discount. Please try again.' : 'Could not claim free gift. Please try again.'));
        }
      })
      .catch(function () {
        btn.textContent = origText;
        btn.disabled    = false;
      });
    });

    // ── Resize handler ────────────────────────────────────────────────────
    var resizeTimer;
    window.addEventListener('resize', function () {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(function () {
        // Re-center the active slide with the new dimensions / per-view
        track.style.transition = 'none';
        centerOn(activeIndex);
        updateNav();
        updateScrollbar();
        requestAnimationFrame(function () {
          requestAnimationFrame(function () {
            track.style.transition = '';
          });
        });
      }, 80);
    });

    // ── Initial render ────────────────────────────────────────────────────
    // Suppress transition on first paint to avoid FOUC
    track.style.transition = 'none';
    centerOn(0);
    updateNav();
    updateScrollbar();
    requestAnimationFrame(function () {
      requestAnimationFrame(function () {
        track.style.transition = '';
      });
    });
  }

  // ── Boot ──────────────────────────────────────────────────────────────
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }

  document.addEventListener('pps:reinit', initAll);

})();
