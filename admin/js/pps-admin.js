/**
 * Promo Page Slider – Admin JavaScript
 * Handles: media uploader, product search, banner CRUD, sortable list, wizard, copy shortcode.
 */
/* global PPSAdmin, wp, jQuery */

(function ($) {
  'use strict';

  /* ── Helpers ──────────────────────────────────────────────────────────── */

  var $toast = null;

  function showToast(msg, type) {
    type = type || 'success';
    if ($toast) $toast.remove();
    $toast = $('<div class="pps-toast pps-toast--' + type + '">')
      .html('<span class="dashicons dashicons-' + (type === 'success' ? 'yes-alt' : 'warning') + '"></span>' + msg)
      .appendTo('body');
    setTimeout(function () { $toast.addClass('pps-toast--visible'); }, 10);
    setTimeout(function () {
      if ($toast) {
        $toast.removeClass('pps-toast--visible');
        setTimeout(function () { if ($toast) $toast.remove(); }, 320);
      }
    }, 3000);
  }

  function generateId() {
    return 'b_' + Math.random().toString(36).substr(2, 9);
  }

  /* ── Copy shortcode ───────────────────────────────────────────────────── */

  $(document).on('click', '.pps-copy-btn', function () {
    var text = $(this).data('shortcode');
    if (!text) {
      text = $(this).siblings('.pps-code').text();
    }
    if (navigator.clipboard) {
      navigator.clipboard.writeText(text).then(function () {
        showToast(PPSAdmin.strings.copySuccess, 'success');
      });
    } else {
      var $tmp = $('<input>').val(text).appendTo('body').select();
      document.execCommand('copy');
      $tmp.remove();
      showToast(PPSAdmin.strings.copySuccess, 'success');
    }
  });

  /* ── Delete slider (dashboard) ────────────────────────────────────────── */

  $(document).on('click', '.pps-delete-slider', function () {
    if (!window.confirm(PPSAdmin.strings.confirmDelete)) return;
    var $card = $(this).closest('.pps-slider-card');
    var sliderId = $(this).data('slider-id');

    $.post(PPSAdmin.ajaxUrl, {
      action:     'pps_delete_slider',
      nonce:      PPSAdmin.nonce,
      slider_id:  sliderId
    }, function (resp) {
      if (resp.success) {
        $card.fadeOut(300, function () {
          $(this).remove();
          if (!$('.pps-slider-card').length) {
            location.reload();
          }
        });
        showToast('Slider deleted.', 'success');
      } else {
        showToast(PPSAdmin.strings.error, 'error');
      }
    });
  });

  /* ══════════════════════════════════════════════════════════════════════
     EDITOR PAGE
     ══════════════════════════════════════════════════════════════════ */

  if ($('#pps-banners-list').length) {
    initEditor();
  }

  function initEditor() {

    /* ── Sortable ──────────────────────────────────────────────────────── */

    $('#pps-banners-list').sortable({
      handle:      '.pps-banner-row__handle',
      placeholder: 'pps-banner-row pps-banner-row ui-sortable-placeholder',
      axis:        'y',
      distance:    5,
      update: function () { updateBannerCount(); }
    });

    /* ── Add banner ───────────────────────────────────────────────────── */

    $('#pps-add-banner').on('click', function () {
      addBannerRow();
    });

    function addBannerRow(data) {
      $('#pps-empty-banners').hide();
      var template = wp.template('pps-banner');
      var id = (data && data.id) ? data.id : generateId();
      var html = template({ id: id });
      var $row = $(html).appendTo('#pps-banners-list');

      // Bind events to new row
      bindBannerRow($row);

      // Open it by default when freshly added
      $row.addClass('pps-banner-row--open');

      updateBannerCount();
      $row[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      return $row;
    }

    /* ── Bind events to a banner row ──────────────────────────────────── */

    function bindBannerRow($row) {
      // Accordion toggle
      $row.on('click', '[data-accordion-toggle]', function (e) {
        if ($(e.target).is('button, input, .pps-icon-btn, .pps-icon-btn *')) return;
        $row.toggleClass('pps-banner-row--open');
      });

      // Remove banner
      $row.on('click', '.pps-remove-banner', function () {
        if (!window.confirm(PPSAdmin.strings.confirmBanner)) return;
        $row.fadeOut(200, function () {
          $(this).remove();
          updateBannerCount();
          if (!$('.pps-banner-row').length) {
            $('#pps-empty-banners').show();
          }
        });
      });

      // Update label when title changes
      $row.on('input', '.pps-banner-title', function () {
        var val = $(this).val().trim();
        $row.find('.pps-banner-row__label').text(val || 'Untitled Banner');
      });

      // Role pill toggle
      $row.on('change', '.pps-role-checkbox', function () {
        var $pill = $(this).closest('.pps-role-pill');
        $pill.toggleClass('pps-role-pill--active', this.checked);
        updateRolesStatus($row);
      });

      // Image upload
      bindImageUpload($row);

      // Product groups (replaces old flat product search)
      bindProductGroups($row);
      bindGiftGroups($row);
    }

    function updateRolesStatus($row) {
      var anyChecked = $row.find('.pps-role-checkbox:checked').length > 0;
      var $status    = $row.find('[data-roles-status]');
      var $badge     = $row.find('[data-roles-public]');

      if (anyChecked) {
        $status.html('<span class="pps-roles-status__dot pps-roles-status__dot--restricted"></span>Restricted');
        $badge.hide();
      } else {
        $status.html('<span class="pps-roles-status__dot pps-roles-status__dot--public"></span>Public');
        $badge.show();
      }
    }

    // Bind events to all pre-existing rows
    $('.pps-banner-row').each(function () {
      bindBannerRow($(this));
    });

    /* ── Media / Image Upload ──────────────────────────────────────────── */

    function bindImageUpload($row) {
      var mediaFrame;

      function openMedia() {
        if (mediaFrame) { mediaFrame.open(); return; }

        mediaFrame = wp.media({
          title:    PPSAdmin.strings.chooseImage,
          button:   { text: PPSAdmin.strings.useImage },
          library:  { type: 'image' },
          multiple: false
        });

        mediaFrame.on('select', function () {
          var attachment = mediaFrame.state().get('selection').first().toJSON();
          var url = attachment.sizes && attachment.sizes.large
            ? attachment.sizes.large.url
            : attachment.url;

          $row.find('.pps-image-id').val(attachment.id);
          $row.find('.pps-image-url').val(url);
          $row.find('[data-image-preview] img').attr('src', url);
          $row.find('[data-image-placeholder]').hide();
          $row.find('[data-image-preview]').show();
          $row.find('[data-thumb-wrap]').html('<img src="' + url + '" alt="">');
        });

        mediaFrame.open();
      }

      $row.on('click', '.pps-upload-image, [data-image-placeholder]', function (e) {
        if ($(e.target).is('button') || $(e.target).closest('button').length) {
          openMedia();
        } else if ($(e.target).is('[data-image-placeholder]') || $(e.target).closest('[data-image-placeholder]').length) {
          openMedia();
        }
      });

      $row.on('click', '.pps-change-image', function () { openMedia(); });

      $row.on('click', '.pps-remove-image', function () {
        $row.find('.pps-image-id').val('');
        $row.find('.pps-image-url').val('');
        $row.find('[data-image-preview]').hide();
        $row.find('[data-image-placeholder]').show();
        $row.find('[data-thumb-wrap]').html('<div class="pps-thumb-placeholder"><span class="dashicons dashicons-format-image"></span></div>');
      });
    }

    /* ── Product groups manager ───────────────────────────────────────── */

    function bindProductGroups($row) {
      $row.on('click', '.pps-add-product-group', function () {
        addProductGroupRow($row, null);
      });
      $row.find('.pps-product-group-row').each(function () {
        bindProductGroupRow($(this), $row);
      });
      if ($row.find('.pps-product-group-row').length) {
        $row.find('.pps-product-groups-empty').hide();
      }
    }

    function addProductGroupRow($row, data) {
      var groupId = (data && data.id) ? data.id : generateId();
      var $list   = $row.find('.pps-product-groups-list');

      var $groupRow = $(
        '<div class="pps-product-group-row" data-group-id="' + groupId + '">'
        + '<div class="pps-product-group-row__header">'
        +   '<input type="text" class="pps-input pps-product-group-name"'
        +     ' value="' + escAttr((data && data.name) || '') + '"'
        +     ' placeholder="Group name (e.g. Main Course)">'
        +   '<label class="pps-product-group-required-label" title="Min. items from this group that must be in cart to unlock the free gift (0 = display only)">'
        +     'Required in cart'
        +     '<input type="number" class="pps-input pps-product-group-required"'
        +       ' value="' + ((data && data.required) || 0) + '" min="0" max="99">'
        +   '</label>'
        +   '<button type="button" class="pps-icon-btn pps-remove-product-group" title="Remove group">'
        +     '<span class="dashicons dashicons-no-alt"></span>'
        +   '</button>'
        + '</div>'
        + '<div class="pps-product-search-wrap pps-product-group-search-wrap">'
        +   '<span class="pps-search-icon dashicons dashicons-search"></span>'
        +   '<input type="text" class="pps-input pps-input--search pps-product-group-search"'
        +     ' placeholder="Search products for this group\u2026" autocomplete="off">'
        +   '<div class="pps-product-group-dropdown" style="display:none;"></div>'
        + '</div>'
        + '<div class="pps-selected-products" data-group-products-list>'
        +   '<div class="pps-products-empty">'
        +     '<span class="dashicons dashicons-cart"></span>'
        +     '<span>No products in this group yet.</span>'
        +   '</div>'
        + '</div>'
        + '</div>'
      );

      $list.find('.pps-product-groups-empty').hide();
      $list.append($groupRow);
      bindProductGroupRow($groupRow, $row);
    }

    function bindProductGroupRow($groupRow, $row) {
      var $input    = $groupRow.find('.pps-product-group-search');
      var $dropdown = $groupRow.find('.pps-product-group-dropdown');
      var $list     = $groupRow.find('[data-group-products-list]');
      var searchTimer;

      // Remove group
      $groupRow.on('click', '.pps-remove-product-group', function () {
        $groupRow.remove();
        if (!$row.find('.pps-product-group-row').length) {
          $row.find('.pps-product-groups-empty').show();
        }
        updateProductCount($row);
      });

      // Remove product tag within group
      $list.on('click', '.pps-product-tag__remove', function () {
        $(this).closest('.pps-product-tag').remove();
        if (!$list.find('.pps-product-tag').length) {
          $list.find('.pps-products-empty').show();
        }
        updateProductCount($row);
      });

      // Search input
      $input.on('input', function () {
        clearTimeout(searchTimer);
        var q = $(this).val().trim();
        if (!q) { $dropdown.hide(); return; }
        $dropdown.html('<div class="pps-dropdown-loading"></div>').show();
        searchTimer = setTimeout(function () {
          doProductSearch(q, $dropdown, $list, $input, $row);
        }, 300);
      });

      $input.on('focus', function () {
        if ($(this).val().trim()) $dropdown.show();
      });

      $(document).on('click.pps-pg-search', function (e) {
        if (!$groupRow.find('.pps-product-group-search-wrap').find(e.target).length) {
          $dropdown.hide();
        }
      });
    }

    /* ── Product search (legacy — kept for internal reuse) ────────────── */

    function bindProductSearch($row) {
      var $input    = $row.find('.pps-product-search');
      var $dropdown = $row.find('.pps-product-dropdown');
      var $list     = $row.find('[data-products-list]');
      var searchTimer;

      $input.on('input', function () {
        clearTimeout(searchTimer);
        var q = $(this).val().trim();
        if (!q) { $dropdown.hide(); return; }
        $dropdown.html('<div class="pps-dropdown-loading"></div>').show();

        searchTimer = setTimeout(function () {
          doProductSearch(q, $dropdown, $list, $input, $row);
        }, 300);
      });

      $input.on('focus', function () {
        if ($(this).val().trim()) $dropdown.show();
      });

      // Close dropdown on outside click
      $(document).on('click.pps-search', function (e) {
        if (!$row.find('.pps-product-search-wrap').find(e.target).length) {
          $dropdown.hide();
        }
      });

      // Remove product tag
      $list.on('click', '.pps-product-tag__remove', function () {
        $(this).closest('.pps-product-tag').remove();
        updateProductCount($row);
      });

      // SKU paste panel
      var $toggle    = $row.find('.pps-paste-sku-toggle');
      var $panel     = $row.find('.pps-sku-paste-panel');
      var $textarea  = $row.find('.pps-sku-paste-input');
      var $addBtn    = $row.find('.pps-sku-paste-add');
      var $cancelBtn = $row.find('.pps-sku-paste-cancel');
      var $results   = $row.find('.pps-sku-paste-results');

      $toggle.on('click', function () {
        $panel.toggle();
        if ($panel.is(':visible')) $textarea.focus();
      });

      $cancelBtn.on('click', function () {
        $panel.hide();
        $textarea.val('');
        $results.empty();
      });

      $addBtn.on('click', function () {
        var raw  = $textarea.val();
        var skus = raw.split(/[\n,]+/).map(function (s) { return s.trim(); }).filter(Boolean);
        if (!skus.length) return;

        $addBtn.prop('disabled', true).text('Adding\u2026');
        $results.html('<div class="pps-sku-paste-loading"></div>');

        $.post(PPSAdmin.ajaxUrl, {
          action: 'pps_lookup_skus',
          nonce:  PPSAdmin.nonce,
          skus:   skus
        }, function (resp) {
          $addBtn.prop('disabled', false).text('Add Products');
          if (!resp.success) {
            $results.html('<div class="pps-sku-paste-error">Error looking up SKUs.</div>');
            return;
          }

          var found = [], notFound = [];
          $.each(resp.data, function (i, item) {
            if (item.found) { found.push(item); } else { notFound.push(item.sku); }
          });

          $.each(found, function (i, p) {
            if ($list.find('[data-product-id="' + p.id + '"]').length) return;
            var tagHtml = '<div class="pps-product-tag" data-product-id="' + p.id + '">'
              + '<div class="pps-product-tag__img">'
              + (p.thumb
                ? '<img src="' + escAttr(p.thumb) + '" alt="">'
                : '<span class="dashicons dashicons-format-image"></span>'
              )
              + '</div>'
              + '<div class="pps-product-tag__body">'
              + '<span class="pps-product-tag__name">' + escHtml(p.name) + '</span>'
              + '<span class="pps-product-tag__price">' + (p.price || '') + '</span>'
              + '</div>'
              + '<button type="button" class="pps-product-tag__remove" title="Remove">'
              + '<span class="dashicons dashicons-no-alt"></span>'
              + '</button>'
              + '</div>';
            $list.find('.pps-products-empty').hide();
            $list.append(tagHtml);
          });

          updateProductCount($row);

          var html = '';
          if (found.length) {
            html += '<div class="pps-sku-paste-ok">' + found.length + ' product' + (found.length !== 1 ? 's' : '') + ' added.</div>';
          }
          if (notFound.length) {
            html += '<div class="pps-sku-paste-notfound">Not found: ' + notFound.map(escHtml).join(', ') + '</div>';
          }
          $results.html(html);

          if (!notFound.length) $textarea.val('');
        });
      });
    }

    function doProductSearch(q, $dropdown, $list, $input, $row) {
      $.post(PPSAdmin.ajaxUrl, {
        action:  'pps_search_products',
        nonce:   PPSAdmin.nonce,
        search:  q
      }, function (resp) {
        if (!resp.success || !resp.data.length) {
          $dropdown.html(
            '<div class="pps-dropdown-empty">'
            + '<span class="dashicons dashicons-search"></span>'
            + escHtml(PPSAdmin.strings.noProducts)
            + '</div>'
          );
          return;
        }

        var html = '';
        $.each(resp.data, function (i, p) {
          var already = $list.find('[data-product-id="' + p.id + '"]').length > 0;
          html += '<div class="pps-product-dropdown-item' + (already ? ' pps-product-dropdown-item--added' : '') + '"'
            + ' data-id="' + p.id + '"'
            + ' data-name="' + escAttr(p.name) + '"'
            + ' data-thumb="' + escAttr(p.thumb) + '"'
            + ' data-price="' + escAttr(p.price) + '">'
            + '<img src="' + escAttr(p.thumb) + '" alt="">'
            + '<div class="pps-product-dropdown-item__info">'
            + '<div class="pps-product-dropdown-item__name">' + escHtml(p.name) + '</div>'
            + '<div class="pps-product-dropdown-item__price">' + p.price
              + (p.sku ? ' &nbsp;&middot;&nbsp; <span style="color:#d1d5db">SKU: ' + escHtml(p.sku) + '</span>' : '')
              + '</div>'
            + '</div>'
            + '<span class="pps-product-dropdown-item__add">' + (already ? '&#10003;' : '+') + '</span>'
            + '</div>';
        });
        $dropdown.html(html);

        $dropdown.find('.pps-product-dropdown-item').on('click', function () {
          if ($(this).hasClass('pps-product-dropdown-item--added')) return;

          var id    = $(this).data('id');
          var name  = $(this).data('name');
          var thumb = $(this).data('thumb');
          var price = $(this).data('price');

          var tagHtml = '<div class="pps-product-tag" data-product-id="' + id + '">'
            + '<div class="pps-product-tag__img">'
            + (thumb
              ? '<img src="' + escAttr(thumb) + '" alt="">'
              : '<span class="dashicons dashicons-format-image"></span>'
            )
            + '</div>'
            + '<div class="pps-product-tag__body">'
            + '<span class="pps-product-tag__name">' + escHtml(name) + '</span>'
            + '<span class="pps-product-tag__price">' + (price || '') + '</span>'
            + '</div>'
            + '<button type="button" class="pps-product-tag__remove" title="Remove">'
            + '<span class="dashicons dashicons-no-alt"></span>'
            + '</button>'
            + '</div>';

          // Hide empty state if showing
          $list.find('.pps-products-empty').hide();
          $list.append(tagHtml);

          // Mark as added in dropdown
          $(this).addClass('pps-product-dropdown-item--added');
          $(this).find('.pps-product-dropdown-item__add').html('&#10003;');

          $input.val('').focus();
          updateProductCount($row);
        });
      });
    }

    function updateProductCount($row) {
      var count  = $row.find('[data-products-list] .pps-product-tag').length;
      var $badge = $row.find('[data-product-count]');
      var $empty = $row.find('.pps-products-empty');

      if (count > 0) {
        $badge.text(count + ' ' + (count === 1 ? 'product' : 'products'));
        $badge.addClass('pps-product-count-badge--has-items');
        $empty.hide();
      } else {
        $badge.text('None added');
        $badge.removeClass('pps-product-count-badge--has-items');
        $empty.show();
      }

      // Update summary line in accordion header
      var meta = '';
      if (count > 0) meta += count + (count === 1 ? ' product' : ' products');
      var roleCount = $row.find('.pps-role-checkbox:checked').length;
      if (roleCount > 0) meta += (meta ? ' \u00b7 ' : '') + 'Restricted to ' + roleCount + ' role' + (roleCount > 1 ? 's' : '');
      $row.find('.pps-banner-row__meta').text(meta);
    }

    /* ── Free gift groups manager ──────────────────────────────────────── */

    function bindGiftGroups($row) {
      // Bind the "Add Gift Group" button
      $row.on('click', '.pps-add-gift-group', function () {
        addGiftGroupRow($row, null);
      });

      // Bind any pre-existing group rows (populated from saved data)
      $row.find('.pps-gift-group-row').each(function () {
        bindGiftGroupRow($(this), $row);
      });

      // Hide the empty state if groups exist
      if ($row.find('.pps-gift-group-row').length) {
        $row.find('.pps-gift-groups-empty').hide();
      }
    }

    function addGiftGroupRow($row, data) {
      var groupId = (data && data.id) ? data.id : generateId();
      var $list   = $row.find('.pps-gift-groups-list');

      var $groupRow = $(
        '<div class="pps-gift-group-row" data-group-id="' + groupId + '">'
        + '<div class="pps-gift-group-row__header">'
        +   '<input type="text" class="pps-input pps-gift-group-name"'
        +     ' value="' + escAttr((data && data.name) || '') + '"'
        +     ' placeholder="Group name (e.g. Choose a Drink)">'
        +   '<label class="pps-gift-group-pick-label">Pick'
        +     '<input type="number" class="pps-input pps-gift-group-pick"'
        +       ' value="' + ((data && data.pick) || 1) + '" min="1" max="10">'
        +   '</label>'
        +   '<button type="button" class="pps-icon-btn pps-remove-gift-group" title="Remove group">'
        +     '<span class="dashicons dashicons-no-alt"></span>'
        +   '</button>'
        + '</div>'
        + '<div class="pps-product-search-wrap pps-gift-group-search-wrap">'
        +   '<span class="pps-search-icon dashicons dashicons-search"></span>'
        +   '<input type="text" class="pps-input pps-input--search pps-gift-group-search"'
        +     ' placeholder="Search products for this group\u2026" autocomplete="off">'
        +   '<div class="pps-gift-group-dropdown" style="display:none;"></div>'
        + '</div>'
        + '<div class="pps-selected-products" data-group-products-list>'
        +   '<div class="pps-products-empty">'
        +     '<span class="dashicons dashicons-tag"></span>'
        +     '<span>No products in this group yet.</span>'
        +   '</div>'
        + '</div>'
        + '</div>'
      );

      $list.find('.pps-gift-groups-empty').hide();
      $list.append($groupRow);
      bindGiftGroupRow($groupRow, $row);
    }

    function bindGiftGroupRow($groupRow, $row) {
      var $input    = $groupRow.find('.pps-gift-group-search');
      var $dropdown = $groupRow.find('.pps-gift-group-dropdown');
      var $list     = $groupRow.find('[data-group-products-list]');
      var searchTimer;

      // Remove group
      $groupRow.on('click', '.pps-remove-gift-group', function () {
        $groupRow.remove();
        var remaining = $row.find('.pps-gift-group-row').length;
        if (!remaining) {
          $row.find('.pps-gift-groups-empty').show();
        }
      });

      // Product tag remove
      $list.on('click', '.pps-product-tag__remove', function () {
        $(this).closest('.pps-product-tag').remove();
        if (!$list.find('.pps-product-tag').length) {
          $list.find('.pps-products-empty').show();
        }
      });

      // Search input
      $input.on('input', function () {
        clearTimeout(searchTimer);
        var q = $(this).val().trim();
        if (!q) { $dropdown.hide(); return; }
        $dropdown.html('<div class="pps-dropdown-loading"></div>').show();
        searchTimer = setTimeout(function () {
          doGroupProductSearch(q, $dropdown, $list, $input);
        }, 300);
      });

      $input.on('focus', function () {
        if ($(this).val().trim()) $dropdown.show();
      });

      $(document).on('click.pps-gg-search', function (e) {
        if (!$groupRow.find('.pps-gift-group-search-wrap').find(e.target).length) {
          $dropdown.hide();
        }
      });
    }

    function doGroupProductSearch(q, $dropdown, $list, $input) {
      $.post(PPSAdmin.ajaxUrl, {
        action: 'pps_search_products',
        nonce:  PPSAdmin.nonce,
        search: q
      }, function (resp) {
        if (!resp.success || !resp.data.length) {
          $dropdown.html('<div class="pps-dropdown-empty"><span class="dashicons dashicons-search"></span>' + escHtml(PPSAdmin.strings.noProducts) + '</div>');
          return;
        }
        var html = '';
        $.each(resp.data, function (i, p) {
          var already = $list.find('[data-product-id="' + p.id + '"]').length > 0;
          html += '<div class="pps-product-dropdown-item' + (already ? ' pps-product-dropdown-item--added' : '') + '"'
            + ' data-id="' + p.id + '"'
            + ' data-name="' + escAttr(p.name) + '"'
            + ' data-thumb="' + escAttr(p.thumb) + '"'
            + ' data-price="' + escAttr(p.price) + '">'
            + '<img src="' + escAttr(p.thumb) + '" alt="">'
            + '<div class="pps-product-dropdown-item__info">'
            + '<div class="pps-product-dropdown-item__name">' + escHtml(p.name) + '</div>'
            + '<div class="pps-product-dropdown-item__price">' + p.price
              + (p.sku ? ' &nbsp;&middot;&nbsp; <span style="color:#d1d5db">SKU: ' + escHtml(p.sku) + '</span>' : '')
              + '</div>'
            + '</div>'
            + '<span class="pps-product-dropdown-item__add">' + (already ? '&#10003;' : '+') + '</span>'
            + '</div>';
        });
        $dropdown.html(html);

        $dropdown.find('.pps-product-dropdown-item').on('click', function () {
          if ($(this).hasClass('pps-product-dropdown-item--added')) return;
          var id    = $(this).data('id');
          var name  = $(this).data('name');
          var thumb = $(this).data('thumb');
          var price = $(this).data('price');
          var tagHtml = '<div class="pps-product-tag" data-product-id="' + id + '">'
            + '<div class="pps-product-tag__img">'
            + (thumb ? '<img src="' + escAttr(thumb) + '" alt="">' : '<span class="dashicons dashicons-format-image"></span>')
            + '</div>'
            + '<div class="pps-product-tag__body">'
            + '<span class="pps-product-tag__name">' + escHtml(name) + '</span>'
            + '<span class="pps-product-tag__price">' + (price || '') + '</span>'
            + '</div>'
            + '<button type="button" class="pps-product-tag__remove" title="Remove">'
            + '<span class="dashicons dashicons-no-alt"></span></button>'
            + '</div>';
          $list.find('.pps-products-empty').hide();
          $list.append(tagHtml);
          $(this).addClass('pps-product-dropdown-item--added').find('.pps-product-dropdown-item__add').html('&#10003;');
          $input.val('').focus();
        });
      });
    }

    /* ── Save slider ───────────────────────────────────────────────────── */

    $('#pps-save-btn').on('click', function () {
      var $btn    = $(this);
      var $label  = $btn.find('.pps-save-label');
      var origText = $label.text();
      var title   = $('#pps-slider-title').val().trim();
      var sliderId = parseInt($('#pps-slider-id').val(), 10) || 0;

      if (!title) {
        showToast('Please enter a slider name.', 'error');
        $('#pps-slider-title').focus();
        return;
      }

      // Collect banners from DOM
      var banners = [];
      $('.pps-banner-row').each(function (i) {
        var $row  = $(this);
        var id    = $row.data('banner-id') || generateId();

        // Product groups (new) — also derive flat products[] for backward compat
        var productGroups = [];
        var allProducts   = [];
        $row.find('[data-product-groups-list] .pps-product-group-row').each(function () {
          var $gr   = $(this);
          var pgProds = [];
          $gr.find('[data-group-products-list] .pps-product-tag').each(function () {
            pgProds.push(parseInt($(this).data('product-id'), 10));
          });
          productGroups.push({
            id:       $gr.data('group-id') || generateId(),
            name:     $gr.find('.pps-product-group-name').val(),
            required: parseInt($gr.find('.pps-product-group-required').val(), 10) || 0,
            products: pgProds
          });
          allProducts = allProducts.concat(pgProds);
        });

        var roles = [];
        $row.find('.pps-role-checkbox:checked').each(function () {
          roles.push($(this).val());
        });
        var freeGiftGroups = [];
        $row.find('[data-gift-groups-list] .pps-gift-group-row').each(function () {
          var $gr = $(this);
          var grpProducts = [];
          $gr.find('[data-group-products-list] .pps-product-tag').each(function () {
            grpProducts.push(parseInt($(this).data('product-id'), 10));
          });
          if (!grpProducts.length) return; // skip empty groups
          freeGiftGroups.push({
            id:       $gr.data('group-id') || generateId(),
            name:     $gr.find('.pps-gift-group-name').val(),
            pick:     parseInt($gr.find('.pps-gift-group-pick').val(), 10) || 1,
            products: grpProducts
          });
        });

        banners.push({
          id:               id,
          image_id:         parseInt($row.find('.pps-image-id').val(), 10) || 0,
          image_url:        $row.find('.pps-image-url').val(),
          title:            $row.find('.pps-banner-title').val(),
          subtitle:         $row.find('.pps-banner-subtitle').val(),
          products:         allProducts,   // flat list derived from all groups
          product_groups:   productGroups,
          roles:            roles,
          schedule_start:   $row.find('.pps-schedule-start').val(),
          schedule_end:     $row.find('.pps-schedule-end').val(),
          promo_coupon:     $row.find('.pps-promo-coupon').val(),
          free_gift_groups: freeGiftGroups,
          order:            i
        });
      });

      $btn.addClass('pps-btn--loading');
      $label.text(PPSAdmin.strings.saving);

      $.post(PPSAdmin.ajaxUrl, {
        action:    'pps_save_slider',
        nonce:     PPSAdmin.nonce,
        slider_id: sliderId,
        title:     title,
        banners:   JSON.stringify(banners)
      }, function (resp) {
        $btn.removeClass('pps-btn--loading');
        $label.text(origText);

        if (resp.success) {
          var data = resp.data;
          // Update slider ID (important for new sliders)
          $('#pps-slider-id').val(data.slider_id);
          // Update shortcode display
          $('.pps-shortcode-display .pps-code').text(data.shortcode);
          $('.pps-shortcode-display .pps-copy-btn').data('shortcode', data.shortcode);
          showToast(PPSAdmin.strings.saved, 'success');

          // Redirect new slider to edit URL to get proper URL with ID
          if (!sliderId && data.edit_url) {
            history.replaceState(null, '', data.edit_url);
          }
        } else {
          showToast(resp.data || PPSAdmin.strings.error, 'error');
        }
      }).fail(function () {
        $btn.removeClass('pps-btn--loading');
        $label.text(origText);
        showToast(PPSAdmin.strings.error, 'error');
      });
    });

  } // end initEditor

  /* ══════════════════════════════════════════════════════════════════════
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


  /* ── Utility ──────────────────────────────────────────────────────────── */

  function updateBannerCount() {
    var count = $('.pps-banner-row').length;
    $('#pps-banner-count').text(count);
    if (!count) $('#pps-empty-banners').show();
  }

  function escHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function escAttr(str) {
    return String(str).replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

})(jQuery);
