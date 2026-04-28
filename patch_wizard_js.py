#!/usr/bin/env python3
TARGET = "d:/Work Files/Coding/Woocommerce Plugins/promo-page-slider/admin/js/pps-admin.js"

with open(TARGET, "r", encoding="utf-8") as f:
    content = f.read()

OLD_START = "  /* \u2550" * 1  # find the SETUP WIZARD comment
OLD_START = "  /* \u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\u2550\n     SETUP WIZARD"
OLD_END   = "\n  wizard.init();\n"

start_idx = content.find(OLD_START)
end_idx   = content.find(OLD_END) + len(OLD_END)

assert start_idx != -1, "Could not find wizard start"
assert end_idx   != -1, "Could not find wizard end"

NEW_WIZARD = r"""  /* ══════════════════════════════════════════════════════════════════════
     SETUP WIZARD  (4 steps: Welcome → Name → Build Banners → Done)
     ══════════════════════════════════════════════════════════════════ */

  var wizard = {
    currentStep:     1,
    totalSteps:      4,
    createdSliderId: null,
    banners:         [],   // [{id, imageId, imageUrl, products:[], mediaFrame:null}]

    $el: null,

    /* ── init ──────────────────────────────────────────────────────────── */
    init: function () {
      this.$el = $('#pps-wizard');
      if (!this.$el.length) return;

      var self = this;

      $(document).on('click', '.pps-wizard-trigger', function () { self.open(); });
      $('#pps-wizard-close').on('click',              function () { self.close(); });
      this.$el.on('click', function (e) {
        if ($(e.target).is('#pps-wizard')) self.close();
      });
      $(document).on('keydown', function (e) {
        if (self.$el.is(':visible') && e.key === 'Escape') self.close();
      });

      $('#pps-wizard-next').on('click', function () { self.next(); });
      $('#pps-wizard-prev').on('click', function () { self.prev(); });

      // Add banner button (step 3)
      $(document).on('click', '#pps-wiz-add-banner', function () { self.addBanner(); });

      // Copy shortcode (step 4)
      $('#pps-wizard-copy-shortcode').on('click', function () {
        var text = $('#pps-wizard-shortcode-output').text();
        if (navigator.clipboard) {
          navigator.clipboard.writeText(text).then(function () { showToast(PPSAdmin.strings.copySuccess); });
        }
      });
    },

    /* ── open / close ──────────────────────────────────────────────────── */
    open: function () {
      this.banners = [];
      this.$el.fadeIn(200);
      this.goTo(1);
      $('body').css('overflow', 'hidden');
    },

    close: function () {
      this.$el.fadeOut(200);
      $('body').css('overflow', '');
    },

    /* ── goTo(step) ────────────────────────────────────────────────────── */
    goTo: function (step) {
      this.currentStep = step;

      this.$el.find('.pps-wizard-panel').hide();
      this.$el.find('.pps-wizard-panel[data-step="' + step + '"]').show();

      // Progress dots
      this.$el.find('.pps-wizard-step-dot').each(function () {
        var s = parseInt($(this).data('step'), 10);
        $(this).removeClass('pps-wizard-step-dot--active pps-wizard-step-dot--done');
        if (s < step)   $(this).addClass('pps-wizard-step-dot--done');
        if (s === step) $(this).addClass('pps-wizard-step-dot--active');
      });

      // Connectors
      this.$el.find('.pps-wizard-step-connector').each(function (i) {
        $(this).toggleClass('pps-wizard-step-connector--done', i < step - 1);
      });

      // Step label
      $('#pps-wizard-step-label').text('Step ' + step + ' of ' + this.totalSteps);

      // Back button
      $('#pps-wizard-prev').css('visibility', step === 1 ? 'hidden' : 'visible');

      // Next button label
      var labels = { 1: 'Get Started', 2: 'Continue', 3: 'Create Slider', 4: 'Open Editor' };
      var $next = $('#pps-wizard-next');
      if (step === 4) {
        $next.html('<span class="dashicons dashicons-edit"></span> Open Editor');
      } else {
        $next.html(labels[step] + ' <span class="dashicons dashicons-arrow-right-alt"></span>');
      }

      // When entering step 3, ensure at least one banner card exists
      if (step === 3 && this.banners.length === 0) {
        this.addBanner();
      }
    },

    /* ── next / prev ────────────────────────────────────────────────────── */
    next: function () {
      var self = this;

      if (this.currentStep === 1) {
        self.goTo(2);

      } else if (this.currentStep === 2) {
        var title = $('#pps-wizard-slider-title').val().trim();
        if (!title) { showToast('Please enter a slider name.', 'error'); $('#pps-wizard-slider-title').focus(); return; }
        self.goTo(3);

      } else if (this.currentStep === 3) {
        // Validate: at least one banner must exist
        if (self.banners.length === 0) { showToast('Please add at least one banner.', 'error'); return; }
        // Create the slider
        self.createSlider(function (sliderId) {
          $('#pps-wizard-shortcode-output').text('[promo_slider id="' + sliderId + '"]');
          self.goTo(4);
        });

      } else if (this.currentStep === 4) {
        // Mark wizard complete, go to editor
        $.post(PPSAdmin.ajaxUrl, { action: 'pps_complete_wizard', nonce: PPSAdmin.nonce });
        if (self.createdSliderId) {
          window.location = PPSAdmin.editPageUrl + '&slider_id=' + self.createdSliderId;
        } else {
          window.location = PPSAdmin.dashboardUrl;
        }
      }
    },

    prev: function () {
      if (this.currentStep > 1) this.goTo(this.currentStep - 1);
    },

    /* ── addBanner() ────────────────────────────────────────────────────── */
    addBanner: function () {
      var banner = { id: generateId(), imageId: null, imageUrl: null, products: [], mediaFrame: null };
      this.banners.push(banner);

      var $list = $('#pps-wiz-banner-list');
      var $card = this.renderCard(banner, this.banners.length);
      $list.append($card);
      this.bindCard($card, banner);

      // Auto-expand the new card, collapse others
      $list.find('.pps-wiz-banner').not($card).addClass('pps-wiz-banner--collapsed');
      $card.removeClass('pps-wiz-banner--collapsed');

      this.updateCount();
      $card[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    },

    /* ── renderCard(banner, num) ─────────────────────────────────────────── */
    renderCard: function (banner, num) {
      var html =
        '<div class="pps-wiz-banner" data-wiz-id="' + banner.id + '">' +
          '<div class="pps-wiz-banner__header">' +
            '<div class="pps-wiz-banner__thumb" data-wiz-thumb>' +
              '<span class="dashicons dashicons-format-image"></span>' +
            '</div>' +
            '<div class="pps-wiz-banner__meta">' +
              '<strong>Banner ' + num + '</strong>' +
              '<span class="pps-wiz-banner__prod-count" data-wiz-prod-count>No products linked</span>' +
            '</div>' +
            '<div class="pps-wiz-banner__header-btns">' +
              '<button type="button" class="pps-icon-btn pps-wiz-toggle" title="Expand / Collapse">' +
                '<span class="dashicons dashicons-arrow-up-alt2"></span>' +
              '</button>' +
              '<button type="button" class="pps-icon-btn pps-wiz-remove" title="Remove banner">' +
                '<span class="dashicons dashicons-trash"></span>' +
              '</button>' +
            '</div>' +
          '</div>' +

          '<div class="pps-wiz-banner__body" data-wiz-body>' +
            '<div class="pps-wiz-banner__cols">' +

              '<!-- Image column -->' +
              '<div class="pps-wiz-banner__img-col">' +
                '<div class="pps-label" style="margin-bottom:6px;">Banner Image</div>' +
                '<div class="pps-wiz-upload" data-wiz-upload>' +
                  '<div class="pps-wiz-upload__placeholder" data-wiz-img-placeholder>' +
                    '<span class="dashicons dashicons-upload"></span>' +
                    '<strong>Upload Image</strong>' +
                    '<span>1080 × 1350 px</span>' +
                    '<button type="button" class="pps-btn pps-btn--outline pps-btn--sm pps-wiz-upload-btn">Choose</button>' +
                  '</div>' +
                  '<div class="pps-wiz-upload__preview" data-wiz-img-preview style="display:none;">' +
                    '<img src="" alt="" data-wiz-preview-img>' +
                    '<button type="button" class="pps-btn pps-btn--sm pps-btn--white pps-wiz-change-img">Change</button>' +
                  '</div>' +
                '</div>' +
              '</div>' +

              '<!-- Products column -->' +
              '<div class="pps-wiz-banner__prod-col">' +
                '<div class="pps-label" style="margin-bottom:6px;">Linked Products</div>' +
                '<div class="pps-product-search-wrap">' +
                  '<span class="pps-search-icon dashicons dashicons-search"></span>' +
                  '<input type="text" class="pps-input pps-input--search pps-wiz-prod-search" placeholder="Search products..." autocomplete="off">' +
                  '<div class="pps-product-dropdown" style="display:none;"></div>' +
                '</div>' +
                '<div class="pps-selected-products" data-wiz-products-list></div>' +
              '</div>' +

            '</div>' +
          '</div>' +
        '</div>';

      return $(html);
    },

    /* ── bindCard($card, banner) ─────────────────────────────────────────── */
    bindCard: function ($card, banner) {
      var self = this;

      // Toggle collapse
      $card.on('click', '.pps-wiz-toggle', function () {
        $card.toggleClass('pps-wiz-banner--collapsed');
        var $icon = $(this).find('.dashicons');
        $icon.toggleClass('dashicons-arrow-up-alt2 dashicons-arrow-down-alt2');
      });

      // Click header to expand (when collapsed)
      $card.on('click', '.pps-wiz-banner__header', function (e) {
        if ($(e.target).closest('button').length) return;
        if ($card.hasClass('pps-wiz-banner--collapsed')) {
          $card.removeClass('pps-wiz-banner--collapsed');
          $card.find('.pps-wiz-toggle .dashicons').removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
        }
      });

      // Remove
      $card.on('click', '.pps-wiz-remove', function () {
        self.banners = self.banners.filter(function (b) { return b.id !== banner.id; });
        $card.fadeOut(180, function () {
          $(this).remove();
          self.updateCount();
          // Re-number remaining cards
          $('#pps-wiz-banner-list .pps-wiz-banner').each(function (i) {
            $(this).find('.pps-wiz-banner__meta strong').text('Banner ' + (i + 1));
          });
        });
      });

      // Image upload
      $card.on('click', '.pps-wiz-upload-btn, .pps-wiz-change-img, [data-wiz-img-placeholder]', function (e) {
        if (!$(e.target).is('[data-wiz-img-placeholder]') && !$(e.target).closest('button').length) return;
        self.openMediaFor(banner, $card);
      });

      // Product search
      var $input    = $card.find('.pps-wiz-prod-search');
      var $dropdown = $card.find('.pps-product-dropdown');
      var $list     = $card.find('[data-wiz-products-list]');
      var timer;

      $input.on('input', function () {
        clearTimeout(timer);
        var q = $(this).val().trim();
        if (!q) { $dropdown.hide(); return; }
        $dropdown.html('<div class="pps-dropdown-loading"></div>').show();
        timer = setTimeout(function () {
          self.searchProducts(q, $dropdown, $list, $input, banner, $card);
        }, 300);
      });

      $input.on('focus', function () { if ($(this).val().trim()) $dropdown.show(); });

      $(document).on('click.wiz-' + banner.id, function (e) {
        if (!$card.find('.pps-product-search-wrap').find(e.target).length) $dropdown.hide();
      });

      $list.on('click', '.pps-product-tag__remove', function () {
        var pid = $(this).closest('.pps-product-tag').data('product-id');
        banner.products = banner.products.filter(function (p) { return p.id !== pid; });
        $(this).closest('.pps-product-tag').remove();
        self.updateCardCount($card, banner);
      });
    },

    /* ── openMediaFor(banner, $card) ─────────────────────────────────────── */
    openMediaFor: function (banner, $card) {
      if (banner.mediaFrame) { banner.mediaFrame.open(); return; }

      banner.mediaFrame = wp.media({
        title:   PPSAdmin.strings.chooseImage,
        button:  { text: PPSAdmin.strings.useImage },
        library: { type: 'image' },
        multiple: false
      });

      banner.mediaFrame.on('select', function () {
        var att = banner.mediaFrame.state().get('selection').first().toJSON();
        var url = att.sizes && att.sizes.large ? att.sizes.large.url : att.url;
        banner.imageId  = att.id;
        banner.imageUrl = url;
        $card.find('[data-wiz-preview-img]').attr('src', url);
        $card.find('[data-wiz-img-placeholder]').hide();
        $card.find('[data-wiz-img-preview]').show();
        $card.find('[data-wiz-thumb]').html('<img src="' + url + '" alt="">');
      });

      banner.mediaFrame.open();
    },

    /* ── searchProducts(...) ─────────────────────────────────────────────── */
    searchProducts: function (q, $dropdown, $list, $input, banner, $card) {
      var self = this;
      $.post(PPSAdmin.ajaxUrl, { action: 'pps_search_products', nonce: PPSAdmin.nonce, search: q }, function (resp) {
        if (!resp.success || !resp.data.length) {
          $dropdown.html('<div class="pps-dropdown-empty">' + escHtml(PPSAdmin.strings.noProducts) + '</div>');
          return;
        }
        var html = '';
        $.each(resp.data, function (i, p) {
          var already = banner.products.some(function (x) { return x.id == p.id; });
          html += '<div class="pps-product-dropdown-item' + (already ? ' pps-product-dropdown-item--added' : '') + '"'
            + ' data-id="' + p.id + '" data-name="' + escAttr(p.name) + '" data-thumb="' + escAttr(p.thumb) + '" data-price="' + escAttr(p.price) + '">'
            + '<img src="' + escAttr(p.thumb) + '" alt="">'
            + '<div class="pps-product-dropdown-item__info">'
            + '<div class="pps-product-dropdown-item__name">' + escHtml(p.name) + '</div>'
            + '<div class="pps-product-dropdown-item__price">' + p.price + '</div>'
            + '</div>'
            + '<span class="pps-product-dropdown-item__add">' + (already ? '&#10003;' : '+') + '</span>'
            + '</div>';
        });
        $dropdown.html(html);

        $dropdown.find('.pps-product-dropdown-item:not(.pps-product-dropdown-item--added)').on('click', function () {
          var id = $(this).data('id'), name = $(this).data('name'), thumb = $(this).data('thumb'), price = $(this).data('price');
          banner.products.push({ id: id, name: name, thumb: thumb, price: price });

          var tag = '<div class="pps-product-tag" data-product-id="' + id + '">'
            + '<div class="pps-product-tag__img">' + (thumb ? '<img src="' + escAttr(thumb) + '" alt="">' : '<span class="dashicons dashicons-format-image"></span>') + '</div>'
            + '<div class="pps-product-tag__body"><span class="pps-product-tag__name">' + escHtml(name) + '</span><span class="pps-product-tag__price">' + (price || '') + '</span></div>'
            + '<button type="button" class="pps-product-tag__remove" title="Remove"><span class="dashicons dashicons-no-alt"></span></button>'
            + '</div>';
          $list.append(tag);

          $(this).addClass('pps-product-dropdown-item--added').find('.pps-product-dropdown-item__add').html('&#10003;');
          $input.val('').focus();
          self.updateCardCount($card, banner);
        });
      });
    },

    /* ── updateCardCount($card, banner) ─────────────────────────────────── */
    updateCardCount: function ($card, banner) {
      var c = banner.products.length;
      $card.find('[data-wiz-prod-count]').text(c > 0 ? (c + (c === 1 ? ' product' : ' products') + ' linked') : 'No products linked');
    },

    /* ── updateCount() ───────────────────────────────────────────────────── */
    updateCount: function () {
      var c = this.banners.length;
      $('#pps-wiz-banner-total').text(c + (c === 1 ? ' banner' : ' banners'));
      $('#pps-wiz-add-banner').toggle(true);
    },

    /* ── createSlider() ──────────────────────────────────────────────────── */
    createSlider: function (callback) {
      var self  = this;
      var $btn  = $('#pps-wizard-next');
      $btn.addClass('pps-btn--loading');

      var title   = $('#pps-wizard-slider-title').val().trim();
      var banners = this.banners.map(function (b, i) {
        return {
          id:        b.id,
          image_id:  b.imageId ? parseInt(b.imageId, 10) : 0,
          image_url: b.imageUrl || '',
          title:     '',
          subtitle:  '',
          products:  b.products.map(function (p) { return parseInt(p.id, 10); }),
          roles:     [],
          order:     i
        };
      });

      $.post(PPSAdmin.ajaxUrl, {
        action:    'pps_save_slider',
        nonce:     PPSAdmin.nonce,
        slider_id: 0,
        title:     title,
        banners:   JSON.stringify(banners)
      }, function (resp) {
        $btn.removeClass('pps-btn--loading');
        if (resp.success) {
          self.createdSliderId = resp.data.slider_id;
          callback(resp.data.slider_id);
        } else {
          showToast(resp.data || PPSAdmin.strings.error, 'error');
        }
      }).fail(function () {
        $btn.removeClass('pps-btn--loading');
        showToast(PPSAdmin.strings.error, 'error');
      });
    }
  };

  wizard.init();

"""

content = content[:start_idx] + NEW_WIZARD + content[end_idx:]

with open(TARGET, "w", encoding="utf-8") as f:
    f.write(content)

print("Done. Length:", len(content))
