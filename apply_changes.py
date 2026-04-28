import sys
sys.stdout = open(sys.stdout.fileno(), mode='w', encoding='utf-8', buffering=1)

with open('d:/Work Files/Coding/Woocommerce Plugins/promo-page-slider/includes/class-pps-shortcode.php', 'rb') as f:
    content = f.read().decode('utf-8')

# Change 4: Replace product card HTML block
old4 = (
    "\t\t\t\t\t<li class=\"pps-product-card\" role=\"listitem\">\n"
    "\t\t\t\t\t\t\t<a href=\"<?php echo esc_url( $permalink ); ?>\" class=\"pps-product-card__link\" tabindex=\"0\">\n"
    "\t\t\t\t\t\t\t\t<div class=\"pps-product-card__thumb\">\n"
    "\t\t\t\t\t\t\t\t\t<img src=\"<?php echo esc_url( $thumb_url ); ?>\"\n"
    "\t\t\t\t\t\t\t\t\t\talt=\"<?php echo esc_attr( $name ); ?>\"\n"
    "\t\t\t\t\t\t\t\t\t\tloading=\"lazy\">\n"
    "\t\t\t\t\t\t\t\t\t<?php if ( $on_sale ): ?>\n"
    "\t\t\t\t\t\t\t\t\t<span class=\"pps-product-card__badge pps-product-card__badge--sale\">\n"
    "\t\t\t\t\t\t\t\t\t\t<?php esc_html_e( 'Sale', 'promo-page-slider' ); ?>\n"
    "\t\t\t\t\t\t\t\t\t</span>\n"
    "\t\t\t\t\t\t\t\t\t<?php endif; ?>\n"
    "\t\t\t\t\t\t\t\t\t<div class=\"pps-product-card__hover\">\n"
    "\t\t\t\t\t\t\t\t\t\t<?php\n"
    "\t\t\t\t\t\t\t\t\t\t$add_to_cart_text = $product->is_purchasable() && $product->is_in_stock()\n"
    "\t\t\t\t\t\t\t\t\t\t\t? __( 'Add to cart', 'promo-page-slider' )\n"
    "\t\t\t\t\t\t\t\t\t\t\t: __( 'View product', 'promo-page-slider' );\n"
    "\t\t\t\t\t\t\t\t\t\t?>\n"
    "\t\t\t\t\t\t\t\t\t\t<button class=\"pps-product-card__atc button alt\"\n"
    "\t\t\t\t\t\t\t\t\t\t\t<?php if ( $product->is_purchasable() && $product->is_in_stock() ): ?>\n"
    "\t\t\t\t\t\t\t\t\t\t\tdata-product-id=\"<?php echo esc_attr( $product_id ); ?>\"\n"
    "\t\t\t\t\t\t\t\t\t\t\t<?php endif; ?>>\n"
    "\t\t\t\t\t\t\t\t\t\t\t<?php echo esc_html( $add_to_cart_text ); ?>\n"
    "\t\t\t\t\t\t\t\t\t\t</button>\n"
    "\t\t\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t\t\t<div class=\"pps-product-card__info\">\n"
    "\t\t\t\t\t\t\t\t\t<h5 class=\"pps-product-card__name\"><?php echo esc_html( $name ); ?></h5>\n"
    "\t\t\t\t\t\t\t\t\t<div class=\"pps-product-card__price\"><?php echo wp_kses_post( $price_html ); ?></div>\n"
    "\t\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t\t</a>\n"
    "\t\t\t\t\t\t</li>\n"
)

new4 = (
    "\t\t\t\t\t<li class=\"pps-product-card\" role=\"listitem\">\n"
    "\t\t\t\t\t\t<a href=\"<?php echo esc_url( $permalink ); ?>\" class=\"pps-product-card__link\" tabindex=\"0\">\n"
    "\t\t\t\t\t\t\t<div class=\"pps-product-card__thumb\">\n"
    "\t\t\t\t\t\t\t\t<img src=\"<?php echo esc_url( $thumb_url ); ?>\"\n"
    "\t\t\t\t\t\t\t\t\talt=\"<?php echo esc_attr( $name ); ?>\"\n"
    "\t\t\t\t\t\t\t\t\tloading=\"lazy\">\n"
    "\t\t\t\t\t\t\t\t<?php if ( $on_sale ): ?>\n"
    "\t\t\t\t\t\t\t\t<span class=\"pps-product-card__badge pps-product-card__badge--sale\">\n"
    "\t\t\t\t\t\t\t\t\t<?php esc_html_e( 'Sale', 'promo-page-slider' ); ?>\n"
    "\t\t\t\t\t\t\t\t</span>\n"
    "\t\t\t\t\t\t\t\t<?php endif; ?>\n"
    "\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t\t<div class=\"pps-product-card__info\">\n"
    "\t\t\t\t\t\t\t\t<h5 class=\"pps-product-card__name\"><?php echo esc_html( $name ); ?></h5>\n"
    "\t\t\t\t\t\t\t\t<div class=\"pps-product-card__price\"><?php echo wp_kses_post( $price_html ); ?></div>\n"
    "\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t</a>\n"
    "\t\t\t\t\t\t<?php if ( $product->is_purchasable() && $product->is_in_stock() ): ?>\n"
    "\t\t\t\t\t\t<div class=\"pps-product-card__actions\">\n"
    "\t\t\t\t\t\t\t<div class=\"pps-qty-wrap\">\n"
    "\t\t\t\t\t\t\t\t<button type=\"button\" class=\"pps-qty-btn pps-qty-minus\" aria-label=\"<?php esc_attr_e( 'Decrease quantity', 'promo-page-slider' ); ?>\">&#8722;</button>\n"
    "\t\t\t\t\t\t\t\t<input type=\"number\" class=\"pps-product-card__qty\" value=\"1\" min=\"1\" max=\"99\" step=\"1\" aria-label=\"<?php esc_attr_e( 'Quantity', 'promo-page-slider' ); ?>\">\n"
    "\t\t\t\t\t\t\t\t<button type=\"button\" class=\"pps-qty-btn pps-qty-plus\" aria-label=\"<?php esc_attr_e( 'Increase quantity', 'promo-page-slider' ); ?>\">&#43;</button>\n"
    "\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t\t<button type=\"button\" class=\"pps-product-card__atc\" data-product-id=\"<?php echo esc_attr( $product_id ); ?>\">\n"
    "\t\t\t\t\t\t\t\t<?php esc_html_e( 'Add to cart', 'promo-page-slider' ); ?>\n"
    "\t\t\t\t\t\t\t</button>\n"
    "\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t<?php else: ?>\n"
    "\t\t\t\t\t\t<div class=\"pps-product-card__actions pps-product-card__actions--view\">\n"
    "\t\t\t\t\t\t\t<a href=\"<?php echo esc_url( $permalink ); ?>\" class=\"pps-product-card__atc pps-product-card__atc--view\">\n"
    "\t\t\t\t\t\t\t\t<?php esc_html_e( 'View product', 'promo-page-slider' ); ?>\n"
    "\t\t\t\t\t\t\t</a>\n"
    "\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t<?php endif; ?>\n"
    "\t\t\t\t\t</li>\n"
)

assert old4 in content, "OLD STRING 4 NOT FOUND"
content = content.replace(old4, new4, 1)
print("Change 4: OK")

# Change 5: Add free gift section after </ul> closing products grid
old5 = (
    "\t\t\t\t\t</ul>\n"
    "\n"
    "\t\t\t\t\t<?php else: ?>\n"
    "\t\t\t\t\t<div class=\"pps-product-panel__empty\">\n"
    "\t\t\t\t\t\t<p><?php esc_html_e( 'No products linked to this banner.', 'promo-page-slider' ); ?></p>\n"
    "\t\t\t\t\t</div>\n"
    "\t\t\t\t\t<?php endif; ?>\n"
    "\t\t\t\t</div>\n"
)

new5 = (
    "\t\t\t\t\t</ul>\n"
    "\n"
    "\t\t\t\t\t<?php\n"
    "\t\t\t\t\t$promo_coupon       = $banner['promo_coupon'] ?? '';\n"
    "\t\t\t\t\t$free_gift_ids      = $banner['free_gift_products'] ?? [];\n"
    "\t\t\t\t\t$free_gift_products_list = [];\n"
    "\t\t\t\t\tforeach ( $free_gift_ids as $fgid ) {\n"
    "\t\t\t\t\t\t$fgp = wc_get_product( absint( $fgid ) );\n"
    "\t\t\t\t\t\tif ( $fgp && $fgp->is_visible() ) $free_gift_products_list[] = $fgp;\n"
    "\t\t\t\t\t}\n"
    "\t\t\t\t\tif ( $promo_coupon && ! empty( $free_gift_products_list ) ):\n"
    "\t\t\t\t\t?>\n"
    "\t\t\t\t\t<div class=\"pps-free-gift-section\" style=\"display:none;\"\n"
    "\t\t\t\t\t\tdata-promo-coupon=\"<?php echo esc_attr( $promo_coupon ); ?>\"\n"
    "\t\t\t\t\t\tdata-banner-index=\"<?php echo esc_attr( $i ); ?>\">\n"
    "\t\t\t\t\t\t<div class=\"pps-free-gift-header\">\n"
    "\t\t\t\t\t\t\t<span class=\"pps-free-gift-badge\"><?php esc_html_e( 'Free Gift', 'promo-page-slider' ); ?></span>\n"
    "\t\t\t\t\t\t\t<h4 class=\"pps-free-gift-title\"><?php esc_html_e( 'Choose Your Free Product', 'promo-page-slider' ); ?></h4>\n"
    "\t\t\t\t\t\t\t<p class=\"pps-free-gift-desc\"><?php esc_html_e( \"You've qualified for a free product! Select one below to add it to your cart.\", 'promo-page-slider' ); ?></p>\n"
    "\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t<ul class=\"pps-free-gift-grid\">\n"
    "\t\t\t\t\t\t\t<?php foreach ( $free_gift_products_list as $fgp ):\n"
    "\t\t\t\t\t\t\t\t$fg_id    = $fgp->get_id();\n"
    "\t\t\t\t\t\t\t\t$fg_name  = $fgp->get_name();\n"
    "\t\t\t\t\t\t\t\t$fg_thumb = get_the_post_thumbnail_url( $fg_id, 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();\n"
    "\t\t\t\t\t\t\t\t$fg_price = $fgp->get_price_html();\n"
    "\t\t\t\t\t\t\t?>\n"
    "\t\t\t\t\t\t\t<li class=\"pps-free-gift-item\" data-product-id=\"<?php echo esc_attr( $fg_id ); ?>\" role=\"button\" tabindex=\"0\"\n"
    "\t\t\t\t\t\t\t\taria-label=\"<?php echo esc_attr( sprintf( __( 'Select %s as your free gift', 'promo-page-slider' ), $fg_name ) ); ?>\">\n"
    "\t\t\t\t\t\t\t\t<div class=\"pps-free-gift-item__check\">\n"
    "\t\t\t\t\t\t\t\t\t<svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"3\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><polyline points=\"20 6 9 17 4 12\"/></svg>\n"
    "\t\t\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t\t\t\t<img src=\"<?php echo esc_url( $fg_thumb ); ?>\" alt=\"<?php echo esc_attr( $fg_name ); ?>\" loading=\"lazy\">\n"
    "\t\t\t\t\t\t\t\t<span class=\"pps-free-gift-item__name\"><?php echo esc_html( $fg_name ); ?></span>\n"
    "\t\t\t\t\t\t\t\t<span class=\"pps-free-gift-item__price\">\n"
    "\t\t\t\t\t\t\t\t\t<del><?php echo wp_kses_post( $fg_price ); ?></del>\n"
    "\t\t\t\t\t\t\t\t\t<ins><?php echo wp_kses_post( wc_price( 0 ) ); ?></ins>\n"
    "\t\t\t\t\t\t\t\t</span>\n"
    "\t\t\t\t\t\t\t</li>\n"
    "\t\t\t\t\t\t\t<?php endforeach; ?>\n"
    "\t\t\t\t\t\t</ul>\n"
    "\t\t\t\t\t\t<div class=\"pps-free-gift-footer\">\n"
    "\t\t\t\t\t\t\t<button type=\"button\" class=\"pps-free-gift-claim\" disabled\n"
    "\t\t\t\t\t\t\t\tdata-coupon=\"<?php echo esc_attr( $promo_coupon ); ?>\"\n"
    "\t\t\t\t\t\t\t\tdata-nonce=\"<?php echo esc_attr( wp_create_nonce( 'pps_free_gift' ) ); ?>\">\n"
    "\t\t\t\t\t\t\t\t<?php esc_html_e( 'Select a product above to claim', 'promo-page-slider' ); ?>\n"
    "\t\t\t\t\t\t\t</button>\n"
    "\t\t\t\t\t\t\t<span class=\"pps-free-gift-shortfall\"></span>\n"
    "\t\t\t\t\t\t</div>\n"
    "\t\t\t\t\t</div>\n"
    "\t\t\t\t\t<?php endif; ?>\n"
    "\n"
    "\t\t\t\t\t<?php else: ?>\n"
    "\t\t\t\t\t<div class=\"pps-product-panel__empty\">\n"
    "\t\t\t\t\t\t<p><?php esc_html_e( 'No products linked to this banner.', 'promo-page-slider' ); ?></p>\n"
    "\t\t\t\t\t</div>\n"
    "\t\t\t\t\t<?php endif; ?>\n"
    "\t\t\t\t</div>\n"
)

assert old5 in content, "OLD STRING 5 NOT FOUND. Check: " + repr(content[8200:8700])
content = content.replace(old5, new5, 1)
print("Change 5: OK")

# Change 6: Update wp_localize_script to add nonce
old6 = (
    "\t\twp_localize_script( 'pps-public', 'ppsPublic', [\n"
    "\t\t\t'ajaxUrl'   => admin_url( 'admin-ajax.php' ),\n"
    "\t\t\t'wcAjaxUrl' => function_exists( 'WC' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '/?wc-ajax=add_to_cart',\n"
    "\t\t] );\n"
)

new6 = (
    "\t\twp_localize_script( 'pps-public', 'ppsPublic', [\n"
    "\t\t\t'ajaxUrl'   => admin_url( 'admin-ajax.php' ),\n"
    "\t\t\t'wcAjaxUrl' => function_exists( 'WC' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '/?wc-ajax=add_to_cart',\n"
    "\t\t\t'nonce'     => wp_create_nonce( 'pps_free_gift' ),\n"
    "\t\t] );\n"
)

assert old6 in content, "OLD STRING 6 NOT FOUND"
content = content.replace(old6, new6, 1)
print("Change 6: OK")

with open('d:/Work Files/Coding/Woocommerce Plugins/promo-page-slider/includes/class-pps-shortcode.php', 'wb') as f:
    f.write(content.encode('utf-8'))
print("class-pps-shortcode.php changes 4-6: WRITTEN OK")
