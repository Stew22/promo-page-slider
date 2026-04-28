<?php
/**
 * Registers and renders the [promo_slider] shortcode.
 *
 * Attributes:
 *   id         (required) – post ID of the pps_slider
 *   columns    (optional) – product grid columns, default 4
 *   show_title (optional) – show banner title overlay, default 'yes'
 */

defined( 'ABSPATH' ) || exit;

class PPS_Shortcode {

	public function __construct() {
		add_shortcode( 'promo_slider', [ $this, 'render' ] );
		add_action( 'wp_enqueue_scripts', [ $this, 'register_assets' ] );
	}

	// ── Asset registration ────────────────────────────────────────────────────

	public function register_assets() {
		wp_register_style(
			'pps-public',
			PPS_ASSETS_URL . 'css/pps-public.css',
			[],
			PPS_VERSION
		);

		wp_register_script(
			'pps-public',
			PPS_ASSETS_URL . 'js/pps-public.js',
			[ 'jquery' ],
			PPS_VERSION,
			true
		);

		wp_localize_script( 'pps-public', 'ppsPublic', [
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'wcAjaxUrl' => function_exists( 'WC' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '/?wc-ajax=add_to_cart',
			'nonce'     => wp_create_nonce( 'pps_free_gift' ),
		] );
	}

	// ── Shortcode render ──────────────────────────────────────────────────────

	public function render( $atts ) {
		$atts = shortcode_atts( [
			'id'         => 0,
			'columns'    => 4,
			'show_title' => 'yes',
		], $atts, 'promo_slider' );

		$slider_id  = absint( $atts['id'] );
		$columns    = max( 2, min( 6, absint( $atts['columns'] ) ) );
		$show_title = ( strtolower( $atts['show_title'] ) !== 'no' );

		if ( ! $slider_id ) {
			return $this->dev_notice( __( 'Promo Slider: missing id attribute.', 'promo-page-slider' ) );
		}

		$post = get_post( $slider_id );
		if ( ! $post || $post->post_type !== PPS_Post_Type::CPT ) {
			return $this->dev_notice( __( 'Promo Slider: slider not found.', 'promo-page-slider' ) );
		}

		$all_banners  = PPS_Post_Type::get_banners( $slider_id );
		$banners      = PPS_Post_Type::filter_banners_for_user( $all_banners );

		if ( empty( $banners ) ) {
			return ''; // Nothing to show for this user
		}

		// Enqueue assets on demand
		wp_enqueue_style( 'pps-public' );
		wp_enqueue_script( 'pps-public' );

		// Preload product data for JS
		$products_data = $this->preload_products( $banners );

		$total = count( $banners );
		ob_start();
		?>
		<div class="pps-slider-wrapper" id="pps-slider-<?php echo esc_attr( $slider_id ); ?>"
			data-slider-id="<?php echo esc_attr( $slider_id ); ?>"
			data-columns="<?php echo esc_attr( $columns ); ?>"
			data-total="<?php echo esc_attr( $total ); ?>"
			aria-label="<?php echo esc_attr( $post->post_title ); ?>">

			<!-- ── Slider Stage ─────────────────────────────────────── -->
			<div class="pps-stage" role="region" aria-label="<?php esc_attr_e( 'Banner slider', 'promo-page-slider' ); ?>">

				<?php if ( $total > 1 ): ?>
				<button class="pps-nav pps-nav--prev" aria-label="<?php esc_attr_e( 'Scroll left', 'promo-page-slider' ); ?>" disabled>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
				<?php endif; ?>

				<div class="pps-track-clip">
					<div class="pps-track" role="list">
						<?php foreach ( $banners as $i => $banner ):
							$is_active  = ( $i === 0 );
							$label      = ! empty( $banner['title'] ) ? $banner['title'] : sprintf( __( 'Banner %d', 'promo-page-slider' ), $i + 1 );
						?>
						<div class="pps-slide<?php echo $is_active ? ' pps-slide--active' : ''; ?>"
							role="listitem"
							tabindex="0"
							data-index="<?php echo esc_attr( $i ); ?>"
							aria-label="<?php echo esc_attr( $label ); ?>"
							aria-pressed="<?php echo $is_active ? 'true' : 'false'; ?>">

							<?php if ( ! empty( $banner['image_url'] ) ): ?>
							<img src="<?php echo esc_url( $banner['image_url'] ); ?>"
								alt="<?php echo esc_attr( $label ); ?>"
								loading="<?php echo $is_active ? 'eager' : 'lazy'; ?>"
								draggable="false">
							<?php else: ?>
							<div class="pps-slide__placeholder">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
							</div>
							<?php endif; ?>

							<?php if ( $show_title && ( ! empty( $banner['title'] ) || ! empty( $banner['subtitle'] ) ) ): ?>
							<div class="pps-slide__overlay">
								<?php if ( ! empty( $banner['title'] ) ): ?>
								<h3 class="pps-slide__title"><?php echo esc_html( $banner['title'] ); ?></h3>
								<?php endif; ?>
								<?php if ( ! empty( $banner['subtitle'] ) ): ?>
								<p class="pps-slide__subtitle"><?php echo esc_html( $banner['subtitle'] ); ?></p>
								<?php endif; ?>
							</div>
							<?php endif; ?>

							<!-- Active indicator bar -->
							<div class="pps-slide__active-bar"></div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>

				<?php if ( $total > 1 ): ?>
				<button class="pps-nav pps-nav--next" aria-label="<?php esc_attr_e( 'Scroll right', 'promo-page-slider' ); ?>">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
				</button>
				<?php endif; ?>
			</div>
			<!-- /.pps-stage -->

			<!-- Progress bar / scroll indicator -->
			<?php if ( $total > 1 ): ?>
			<div class="pps-scrollbar" role="presentation">
				<div class="pps-scrollbar__thumb" id="pps-thumb-<?php echo esc_attr( $slider_id ); ?>"></div>
			</div>
			<?php endif; ?>

			<!-- ── Product Grid ─────────────────────────────────────── -->
			<div class="pps-products-section" aria-live="polite" aria-label="<?php esc_attr_e( 'Featured products', 'promo-page-slider' ); ?>">
				<?php foreach ( $banners as $i => $banner ):
					$is_active = ( $i === 0 );
					$pg_groups = $this->get_banner_product_groups( $banner );
				?>
				<div class="pps-product-panel <?php echo $is_active ? 'pps-product-panel--active' : ''; ?>"
					data-banner-index="<?php echo esc_attr( $i ); ?>">

					<?php if ( ! empty( $pg_groups ) ): ?>

					<?php if ( ! empty( $banner['title'] ) ): ?>
					<div class="pps-product-panel__header">
						<h4 class="pps-product-panel__label"><?php echo esc_html( $banner['title'] ); ?></h4>
					</div>
					<?php endif; ?>

					<?php foreach ( $pg_groups as $pg_group ):
						$pg_name     = $pg_group['name'] ?? '';
						$pg_required = absint( $pg_group['required'] ?? 0 );
						$pg_products = $this->get_products_from_ids( $pg_group['products'] ?? [] );
						if ( empty( $pg_products ) ) continue;
					?>

					<?php if ( $pg_name || $pg_required > 0 ): ?>
					<div class="pps-product-group__header">
						<?php if ( $pg_name ): ?>
						<h5 class="pps-product-group__name"><?php echo esc_html( $pg_name ); ?></h5>
						<?php endif; ?>
						<?php if ( $pg_required > 0 ): ?>
						<span class="pps-product-group__required">
							<?php echo esc_html( sprintf( _n( 'Buy %d from this group', 'Buy %d from this group', $pg_required, 'promo-page-slider' ), $pg_required ) ); ?>
						</span>
						<?php endif; ?>
					</div>
					<?php endif; ?>

					<ul class="pps-products-grid pps-products-grid--cols-<?php echo esc_attr( $columns ); ?>" role="list">
						<?php foreach ( $pg_products as $product ):
							$product_id  = $product->get_id();
							$thumb_url   = get_the_post_thumbnail_url( $product_id, 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
							$permalink   = get_permalink( $product_id );
							$name        = $product->get_name();
							$price_html  = $product->get_price_html();
							$on_sale     = $product->is_on_sale();
						?>
					<li class="pps-product-card" role="listitem">
					<a href="<?php echo esc_url( $permalink ); ?>" class="pps-product-card__link" tabindex="0">
						<div class="pps-product-card__thumb">
							<img src="<?php echo esc_url( $thumb_url ); ?>"
								alt="<?php echo esc_attr( $name ); ?>"
								loading="lazy">
							<?php if ( $on_sale ): ?>
							<span class="pps-product-card__badge pps-product-card__badge--sale">
								<?php esc_html_e( 'Sale', 'promo-page-slider' ); ?>
							</span>
							<?php endif; ?>
						</div>
						<div class="pps-product-card__info">
							<h5 class="pps-product-card__name"><?php echo esc_html( $name ); ?></h5>
							<div class="pps-product-card__price"><?php echo wp_kses_post( $price_html ); ?></div>
						</div>
					</a>
					<?php if ( $product->is_purchasable() && $product->is_in_stock() ): ?>
					<div class="pps-product-card__actions">
						<div class="pps-qty-wrap">
							<button type="button" class="pps-qty-btn pps-qty-minus" aria-label="<?php esc_attr_e( 'Decrease quantity', 'promo-page-slider' ); ?>">&#8722;</button>
							<input type="number" class="pps-product-card__qty" value="1" min="1" max="99" step="1" aria-label="<?php esc_attr_e( 'Quantity', 'promo-page-slider' ); ?>">
							<button type="button" class="pps-qty-btn pps-qty-plus" aria-label="<?php esc_attr_e( 'Increase quantity', 'promo-page-slider' ); ?>">&#43;</button>
						</div>
						<button type="button" class="pps-product-card__atc" data-product-id="<?php echo esc_attr( $product_id ); ?>">
							<?php esc_html_e( 'Add to cart', 'promo-page-slider' ); ?>
						</button>
					</div>
					<?php else: ?>
					<div class="pps-product-card__actions pps-product-card__actions--view">
						<a href="<?php echo esc_url( $permalink ); ?>" class="pps-product-card__atc pps-product-card__atc--view">
							<?php esc_html_e( 'View product', 'promo-page-slider' ); ?>
						</a>
					</div>
					<?php endif; ?>
					</li>
						<?php endforeach; ?>
					</ul>
					<?php endforeach; ?>


					<?php
					$promo_coupon  = $banner['promo_coupon'] ?? '';
					$fg_groups     = $banner['free_gift_groups'] ?? [];
					$has_fg_groups = false;
					foreach ( $fg_groups as $fg_g ) {
						if ( ! empty( $fg_g['products'] ) ) { $has_fg_groups = true; break; }
					}
					if ( $promo_coupon && $has_fg_groups ):
						?>
					<div class="pps-free-gift-section pps-free-gift-section--locked"
						data-promo-coupon="<?php echo esc_attr( $promo_coupon ); ?>"
						data-promo-type="free_gift"
						data-slider-id="<?php echo esc_attr( $slider_id ); ?>"
						data-banner-id="<?php echo esc_attr( $banner['id'] ?? $i ); ?>"
						data-banner-index="<?php echo esc_attr( $i ); ?>">
						<div class="pps-free-gift-header">
							<span class="pps-free-gift-badge"><?php esc_html_e( 'Free Gift', 'promo-page-slider' ); ?></span>
							<h4 class="pps-free-gift-title"><?php esc_html_e( 'Choose Your Free Products', 'promo-page-slider' ); ?></h4>
							<p class="pps-free-gift-desc pps-free-gift-desc--unlocked" style="display:none;"><?php esc_html_e( "You've qualified! Select your free gift(s) below.", 'promo-page-slider' ); ?></p>
							<p class="pps-free-gift-desc pps-free-gift-desc--locked"><?php esc_html_e( 'Add the required products to your cart to unlock your free gift.', 'promo-page-slider' ); ?></p>
						</div>
						<div class="pps-free-gift-groups-wrap">
						<?php foreach ( $fg_groups as $fg_group ):
							$fg_group_id   = esc_attr( $fg_group['id'] ?? '' );
							$fg_group_name = $fg_group['name'] ?? '';
							$fg_group_pick = max( 1, absint( $fg_group['pick'] ?? 1 ) );
							$fg_group_prods = [];
							foreach ( $fg_group['products'] ?? [] as $fgpid ) {
								$fgp = wc_get_product( absint( $fgpid ) );
								if ( $fgp && $fgp->is_visible() ) $fg_group_prods[] = $fgp;
							}
							if ( empty( $fg_group_prods ) ) continue;
						?>
						<div class="pps-free-gift-group" data-group-id="<?php echo $fg_group_id; ?>" data-pick="<?php echo esc_attr( $fg_group_pick ); ?>">
							<div class="pps-free-gift-group__header">
								<?php if ( $fg_group_name ): ?>
								<h5 class="pps-free-gift-group__name"><?php echo esc_html( $fg_group_name ); ?></h5>
								<?php endif; ?>
								<span class="pps-free-gift-group__pick">
									<?php echo esc_html( sprintf( _n( 'Pick %d', 'Pick %d', $fg_group_pick, 'promo-page-slider' ), $fg_group_pick ) ); ?>
								</span>
							</div>
							<ul class="pps-free-gift-grid">
								<?php foreach ( $fg_group_prods as $fgp ):
									$fg_id    = $fgp->get_id();
									$fg_name  = $fgp->get_name();
									$fg_thumb = get_the_post_thumbnail_url( $fg_id, 'woocommerce_thumbnail' ) ?: wc_placeholder_img_src();
								?>
								<li class="pps-free-gift-item"
									data-product-id="<?php echo esc_attr( $fg_id ); ?>"
									data-group-id="<?php echo $fg_group_id; ?>"
									role="button" tabindex="0"
									aria-label="<?php echo esc_attr( sprintf( __( 'Select %s as your free gift', 'promo-page-slider' ), $fg_name ) ); ?>">
									<div class="pps-free-gift-item__check">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
									</div>
									<img src="<?php echo esc_url( $fg_thumb ); ?>" alt="<?php echo esc_attr( $fg_name ); ?>" loading="lazy">
									<span class="pps-free-gift-item__name"><?php echo esc_html( $fg_name ); ?></span>
									<span class="pps-free-gift-item__price">
										<ins><?php esc_html_e( 'Free', 'promo-page-slider' ); ?></ins>
									</span>
									<?php if ( $fg_group_pick > 1 ): ?>
									<div class="pps-fg-qty-wrap" style="display:none;">
										<button type="button" class="pps-fg-qty-btn pps-fg-qty-minus">&#8722;</button>
										<input type="number" class="pps-fg-qty-input" value="1" min="1" max="<?php echo esc_attr( $fg_group_pick ); ?>">
										<button type="button" class="pps-fg-qty-btn pps-fg-qty-plus">&#43;</button>
									</div>
									<?php endif; ?>
								</li>
								<?php endforeach; ?>
							</ul>
						</div>
						<?php endforeach; ?>
						</div><!-- /.pps-free-gift-groups-wrap -->
						<div class="pps-free-gift-footer">
							<button type="button" class="pps-free-gift-claim" disabled
								data-coupon="<?php echo esc_attr( $promo_coupon ); ?>"
								data-nonce="<?php echo esc_attr( wp_create_nonce( 'pps_free_gift' ) ); ?>">
								<?php esc_html_e( 'Select a product from each group to claim', 'promo-page-slider' ); ?>
							</button>
							<span class="pps-free-gift-shortfall"></span>
						</div>
					</div>
					<?php elseif ( $promo_coupon ): ?>
					<div class="pps-free-gift-section pps-promo-discount-section pps-free-gift-section--locked"
						data-promo-coupon="<?php echo esc_attr( $promo_coupon ); ?>"
						data-promo-type="discount"
						data-product-ids="<?php echo esc_attr( implode( ',', array_map( 'absint', $banner['products'] ?? [] ) ) ); ?>"
						data-slider-id="<?php echo esc_attr( $slider_id ); ?>"
						data-banner-id="<?php echo esc_attr( $banner['id'] ?? $i ); ?>"
						data-banner-index="<?php echo esc_attr( $i ); ?>">
						<div class="pps-free-gift-header">
							<span class="pps-free-gift-badge"><?php esc_html_e( 'Promo', 'promo-page-slider' ); ?></span>
							<h4 class="pps-free-gift-title"><?php esc_html_e( "You've Qualified for a Discount!", 'promo-page-slider' ); ?></h4>
							<p class="pps-free-gift-desc pps-free-gift-desc--unlocked" style="display:none;"><?php esc_html_e( 'Click below to apply your promotional discount to the items above.', 'promo-page-slider' ); ?></p>
							<p class="pps-free-gift-desc pps-free-gift-desc--locked"><?php esc_html_e( 'Add the required products to your cart to unlock your discount.', 'promo-page-slider' ); ?></p>
						</div>
						<div class="pps-free-gift-footer">
							<button type="button" class="pps-free-gift-claim"
								data-coupon="<?php echo esc_attr( $promo_coupon ); ?>"
								data-nonce="<?php echo esc_attr( wp_create_nonce( 'pps_free_gift' ) ); ?>">
								<?php esc_html_e( 'Apply Discount', 'promo-page-slider' ); ?>
							</button>
							<span class="pps-free-gift-shortfall"></span>
						</div>
					</div>
					<?php endif; ?>

					<?php else: ?>
					<div class="pps-product-panel__empty">
						<p><?php esc_html_e( 'No products linked to this banner.', 'promo-page-slider' ); ?></p>
					</div>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>
			<!-- /.pps-products-section -->

		</div>
		<!-- /.pps-slider-wrapper -->

		<script>
		(function(){
			var el = document.getElementById('pps-slider-<?php echo esc_js( $slider_id ); ?>');
			if(el){ el.dataset.bannerCount = '<?php echo count( $banners ); ?>'; }
		})();
		</script>
		<?php
		return ob_get_clean();
	}

	// ── Helpers ───────────────────────────────────────────────────────────────

	/**
	 * Return a CSS position class for a slide given current index.
	 */
	private function get_position_class( $index, $active, $total ) {
		if ( $index === $active ) {
			return 'pps-slide--active';
		}

		$diff = $index - $active;
		// Wrap-around
		if ( $diff > $total / 2 ) $diff -= $total;
		if ( $diff < -$total / 2 ) $diff += $total;

		if ( $diff === -1 ) return 'pps-slide--prev-1';
		if ( $diff ===  1 ) return 'pps-slide--next-1';
		if ( $diff === -2 ) return 'pps-slide--prev-2';
		if ( $diff ===  2 ) return 'pps-slide--next-2';
		return 'pps-slide--hidden';
	}

	/**
	 * Return product groups for a banner, falling back to a single default group
	 * when only the legacy flat `products` array is present.
	 *
	 * @return array  [ ['name'=>'', 'required'=>0, 'products'=>[id,...]], ... ]
	 */
	private function get_banner_product_groups( $banner ) {
		$groups = $banner['product_groups'] ?? [];

		// Backward compat: old banners have a flat `products` list
		if ( empty( $groups ) && ! empty( $banner['products'] ) ) {
			$groups = [ [ 'id' => 'default', 'name' => '', 'required' => 0, 'products' => $banner['products'] ] ];
		}

		return $groups;
	}

	/**
	 * Turn an array of product IDs into visible WC_Product objects.
	 */
	private function get_products_from_ids( array $ids ) {
		$products = [];
		foreach ( $ids as $pid ) {
			$product = wc_get_product( absint( $pid ) );
			if ( $product && $product->is_visible() ) {
				$products[] = $product;
			}
		}
		return $products;
	}

	/**
	 * Get WooCommerce product objects for a banner (legacy helper).
	 */
	private function get_banner_products( $banner ) {
		return $this->get_products_from_ids( $banner['products'] ?? [] );
	}

	/**
	 * Build a preload map for JS (products by banner index).
	 * Currently unused on the frontend since we use CSS show/hide,
	 * but available if AJAX loading is preferred.
	 */
	private function preload_products( $banners ) {
		$map = [];
		foreach ( $banners as $i => $banner ) {
			$map[ $i ] = array_map( 'absint', $banner['products'] ?? [] );
		}
		return $map;
	}

	/**
	 * Show a notice only to users who can manage options (dev/admin hint).
	 */
	private function dev_notice( $msg ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}
		return '<p class="pps-dev-notice" style="background:#fff3cd;border:1px solid #ffecb5;padding:8px 12px;border-radius:4px;font-size:13px;">'
			. '<strong>Promo Page Slider:</strong> ' . esc_html( $msg ) . '</p>';
	}
}
