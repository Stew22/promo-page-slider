import sys
sys.stdout = open(sys.stdout.fileno(), mode='w', encoding='utf-8', buffering=1)

with open('d:/Work Files/Coding/Woocommerce Plugins/promo-page-slider/admin/js/pps-admin.js', 'rb') as f:
    content = f.read().decode('utf-8')

# Change 10: Update banners.push to include new fields
old10 = (
    "        banners.push({\r\n"
    "          id:        id,\r\n"
    "          image_id:  parseInt($row.find('.pps-image-id').val(), 10) || 0,\r\n"
    "          image_url: $row.find('.pps-image-url').val(),\r\n"
    "          title:     $row.find('.pps-banner-title').val(),\r\n"
    "          subtitle:  $row.find('.pps-banner-subtitle').val(),\r\n"
    "          products:  products,\r\n"
    "          roles:     roles,\r\n"
    "          order:     i\r\n"
    "        });\r\n"
)

new10 = (
    "        banners.push({\r\n"
    "          id:                 id,\r\n"
    "          image_id:           parseInt($row.find('.pps-image-id').val(), 10) || 0,\r\n"
    "          image_url:          $row.find('.pps-image-url').val(),\r\n"
    "          title:              $row.find('.pps-banner-title').val(),\r\n"
    "          subtitle:           $row.find('.pps-banner-subtitle').val(),\r\n"
    "          products:           products,\r\n"
    "          roles:              roles,\r\n"
    "          schedule_start:     $row.find('.pps-schedule-start').val(),\r\n"
    "          schedule_end:       $row.find('.pps-schedule-end').val(),\r\n"
    "          promo_coupon:       $row.find('.pps-promo-coupon').val(),\r\n"
    "          free_gift_products: (function() {\r\n"
    "            var ids = [];\r\n"
    "            $row.find('[data-free-gifts-list] .pps-product-tag').each(function() {\r\n"
    "              ids.push(parseInt($(this).data('product-id'), 10));\r\n"
    "            });\r\n"
    "            return ids;\r\n"
    "          })(),\r\n"
    "          order:              i\r\n"
    "        });\r\n"
)

assert old10 in content, "OLD STRING 10 NOT FOUND"
content = content.replace(old10, new10, 1)
print("Change 10: OK")

# Change 11: Add bindFreeGiftSearch and updateFreeGiftCount functions after updateProductCount
old11 = (
    "      $row.find('.pps-banner-row__meta').text(meta);\r\n"
    "    }\r\n"
    "\r\n"
    "    /* \u2500\u2500 Save slider \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500 */\r\n"
)

new11 = (
    "      $row.find('.pps-banner-row__meta').text(meta);\r\n"
    "    }\r\n"
    "\r\n"
    "    /* \u2500\u2500 Free gift search \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500 */\r\n"
    "\r\n"
    "    function updateFreeGiftCount($row) {\r\n"
    "      var count  = $row.find('[data-free-gifts-list] .pps-product-tag').length;\r\n"
    "      var $badge = $row.find('[data-free-gift-count]');\r\n"
    "      var $empty = $row.find('[data-free-gifts-list] .pps-products-empty');\r\n"
    "\r\n"
    "      if (count > 0) {\r\n"
    "        $badge.text(count + ' ' + (count === 1 ? 'product' : 'products'));\r\n"
    "        $badge.addClass('pps-product-count-badge--has-items');\r\n"
    "        $empty.hide();\r\n"
    "      } else {\r\n"
    "        $badge.text('None added');\r\n"
    "        $badge.removeClass('pps-product-count-badge--has-items');\r\n"
    "        $empty.show();\r\n"
    "      }\r\n"
    "    }\r\n"
    "\r\n"
    "    function bindFreeGiftSearch($row) {\r\n"
    "      var $input    = $row.find('.pps-free-gift-search');\r\n"
    "      var $dropdown = $row.find('.pps-free-gift-dropdown');\r\n"
    "      var $list     = $row.find('[data-free-gifts-list]');\r\n"
    "      var searchTimer;\r\n"
    "\r\n"
    "      $input.on('input', function () {\r\n"
    "        clearTimeout(searchTimer);\r\n"
    "        var q = $(this).val().trim();\r\n"
    "        if (!q) { $dropdown.hide(); return; }\r\n"
    "        $dropdown.html('<div class=\"pps-dropdown-loading\"></div>').show();\r\n"
    "\r\n"
    "        searchTimer = setTimeout(function () {\r\n"
    "          doProductSearch(q, $dropdown, $list, $input, $row, true);\r\n"
    "        }, 300);\r\n"
    "      });\r\n"
    "\r\n"
    "      $input.on('focus', function () {\r\n"
    "        if ($(this).val().trim()) $dropdown.show();\r\n"
    "      });\r\n"
    "\r\n"
    "      $(document).on('click.pps-fgsearch', function (e) {\r\n"
    "        if (!$row.find('.pps-free-gift-search-wrap').find(e.target).length) {\r\n"
    "          $dropdown.hide();\r\n"
    "        }\r\n"
    "      });\r\n"
    "\r\n"
    "      $list.on('click', '.pps-product-tag__remove', function () {\r\n"
    "        $(this).closest('.pps-product-tag').remove();\r\n"
    "        updateFreeGiftCount($row);\r\n"
    "      });\r\n"
    "    }\r\n"
    "\r\n"
    "    /* \u2500\u2500 Save slider \u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500\u2500 */\r\n"
)

assert old11 in content, "OLD STRING 11 NOT FOUND"
content = content.replace(old11, new11, 1)
print("Change 11: OK")

# Change 12: Also call bindFreeGiftSearch where bindProductSearch is called
old12 = (
    "      // Product search\r\n"
    "      bindProductSearch($row);\r\n"
    "    }\r\n"
    "\r\n"
    "    function updateRolesStatus"
)

new12 = (
    "      // Product search\r\n"
    "      bindProductSearch($row);\r\n"
    "      bindFreeGiftSearch($row);\r\n"
    "    }\r\n"
    "\r\n"
    "    function updateRolesStatus"
)

assert old12 in content, "OLD STRING 12 NOT FOUND"
content = content.replace(old12, new12, 1)
print("Change 12: OK")

with open('d:/Work Files/Coding/Woocommerce Plugins/promo-page-slider/admin/js/pps-admin.js', 'wb') as f:
    f.write(content.encode('utf-8'))
print("pps-admin.js changes 10-12: WRITTEN OK")
