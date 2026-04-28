<?php
/**
 * Admin UI: dashboard, slider editor, wizard, help page.
 * All heavy lifting happens here; pages are rendered via output-buffered methods.
 */

defined( 'ABSPATH' ) || exit;

class PPS_Admin {

	const NONCE_ACTION = 'pps_admin_nonce';
	const PAGE_SLUG    = 'promo-page-slider';

	public function __construct() {
		add_action( 'admin_menu',            [ $this, 'register_menu' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// AJAX handlers
		add_action( 'wp_ajax_pps_save_slider',       [ $this, 'ajax_save_slider' ] );
		add_action( 'wp_ajax_pps_delete_slider',     [ $this, 'ajax_delete_slider' ] );
		add_action( 'wp_ajax_pps_search_products',   [ $this, 'ajax_search_products' ] );
		add_action( 'wp_ajax_pps_lookup_skus',       [ $this, 'ajax_lookup_skus' ] );
		add_action( 'wp_ajax_pps_check_promo',            [ $this, 'ajax_check_promo' ] );
		add_action( 'wp_ajax_nopriv_pps_check_promo',     [ $this, 'ajax_check_promo' ] );
		add_action( 'wp_ajax_pps_claim_free_gift',         [ $this, 'ajax_claim_free_gift' ] );
		add_action( 'wp_ajax_nopriv_pps_claim_free_gift',  [ $this, 'ajax_claim_free_gift' ] );
		add_action( 'wp_ajax_pps_get_slider',        [ $this, 'ajax_get_slider' ] );
		add_action( 'wp_ajax_pps_complete_wizard',   [ $this, 'ajax_complete_wizard' ] );

		// Restore pps_free_gift flag when cart is loaded from session
		add_filter( 'woocommerce_get_cart_item_from_session', [ $this, 'restore_free_gift_cart_item' ], 10, 2 );

		// Cart/checkout display: add a named negative fee so the customer sees the
		// discount value next to the promo code in the cart totals.
		add_action( 'woocommerce_cart_calculate_fees', [ $this, 'apply_free_gift_discount_fee' ] );

		// Order creation: zero the free gift line_total on each product line item
		// so Sage receives the item at R0.00.
		add_action( 'woocommerce_checkout_create_order_line_item', [ $this, 'zero_free_gift_order_line_item' ], 10, 4 );

		// Order creation: zero the promo fee amount (keep the promo code as the name)
		// so Sage sees the promo code as a R0.00 named line item.
		add_action( 'woocommerce_checkout_create_order', [ $this, 'zero_free_gift_fee_order_line' ], 10, 2 );

		// Restrict PPS promo coupons to specific banner products when session data is set
		add_filter( 'woocommerce_coupon_is_valid_for_product', [ $this, 'restrict_pps_coupon_to_banner_products' ], 10, 4 );

		// Hide zero-value coupons from cart totals display
		add_filter( 'woocommerce_cart_totals_coupon_html', [ $this, 'hide_zero_value_coupon_html' ], 10, 3 );
	}

	// ── Menu ─────────────────────────────────────────────────────────────────

	public function register_menu() {
		add_menu_page(
			__( 'Promo Sliders', 'promo-page-slider' ),
			__( 'Promo Sliders', 'promo-page-slider' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'page_dashboard' ],
			'dashicons-images-alt2',
			58
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'All Sliders', 'promo-page-slider' ),
			__( 'All Sliders', 'promo-page-slider' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'page_dashboard' ]
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Add New Slider', 'promo-page-slider' ),
			__( 'Add New', 'promo-page-slider' ),
			'manage_options',
			self::PAGE_SLUG . '-new',
			[ $this, 'page_editor' ]
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Edit Slider', 'promo-page-slider' ),
			'',   // hidden from nav
			'manage_options',
			self::PAGE_SLUG . '-edit',
			[ $this, 'page_editor' ]
		);

		add_submenu_page(
			self::PAGE_SLUG,
			__( 'Help & Documentation', 'promo-page-slider' ),
			__( 'Help', 'promo-page-slider' ),
			'manage_options',
			self::PAGE_SLUG . '-help',
			[ $this, 'page_help' ]
		);
	}

	// ── Assets ───────────────────────────────────────────────────────────────

	public function enqueue_assets( $hook ) {
		$pps_pages = [
			'toplevel_page_promo-page-slider',
			'promo-sliders_page_promo-page-slider-new',
			'promo-sliders_page_promo-page-slider-edit',
			'promo-sliders_page_promo-page-slider-help',
		];

		if ( ! in_array( $hook, $pps_pages, true ) ) {
			return;
		}

		// WordPress core assets
		wp_enqueue_media();
		wp_enqueue_script( 'jquery-ui-sortable' );

		// Our admin assets
		wp_enqueue_style(
			'pps-admin',
			PPS_ADMIN_URL . 'css/pps-admin.css',
			[],
			PPS_VERSION
		);

		wp_enqueue_script(
			'pps-admin',
			PPS_ADMIN_URL . 'js/pps-admin.js',
			[ 'jquery', 'jquery-ui-sortable', 'wp-util' ],
			PPS_VERSION,
			true
		);

		wp_localize_script( 'pps-admin', 'PPSAdmin', [
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'nonce'            => wp_create_nonce( self::NONCE_ACTION ),
			'editPageUrl'      => admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-edit' ),
			'dashboardUrl'     => admin_url( 'admin.php?page=' . self::PAGE_SLUG ),
			'wizardCompleted'  => (bool) get_option( 'pps_wizard_completed', 0 ),
			'allRoles'         => PPS_Post_Type::get_all_roles(),
			'strings'          => [
				'confirmDelete'  => __( 'Delete this slider? This cannot be undone.', 'promo-page-slider' ),
				'confirmBanner'  => __( 'Remove this banner?', 'promo-page-slider' ),
				'saving'         => __( 'Saving…', 'promo-page-slider' ),
				'saved'          => __( 'Saved!', 'promo-page-slider' ),
				'error'          => __( 'Something went wrong. Please try again.', 'promo-page-slider' ),
				'chooseImage'    => __( 'Choose Banner Image', 'promo-page-slider' ),
				'useImage'       => __( 'Use this image', 'promo-page-slider' ),
				'searchProducts' => __( 'Search products…', 'promo-page-slider' ),
				'noProducts'     => __( 'No products found.', 'promo-page-slider' ),
				'copySuccess'    => __( 'Shortcode copied!', 'promo-page-slider' ),
			],
		] );
	}

	// ── Dashboard page ───────────────────────────────────────────────────────

	public function page_dashboard() {
		$sliders        = PPS_Post_Type::get_all();
		$wizard_done    = (bool) get_option( 'pps_wizard_completed', 0 );
		$show_wizard    = ! $wizard_done && empty( $sliders );
		?>
		<div class="wrap pps-wrap">
			<div class="pps-page-header">
				<div class="pps-page-header__left">
					<h1 class="pps-page-title">
						<span class="dashicons dashicons-images-alt2"></span>
						<?php esc_html_e( 'Promo Sliders', 'promo-page-slider' ); ?>
					</h1>
					<p class="pps-page-subtitle"><?php esc_html_e( 'Manage your promotional banner sliders with linked product grids.', 'promo-page-slider' ); ?></p>
				</div>
				<div class="pps-page-header__right">
					<?php if ( ! $wizard_done ): ?>
					<button class="pps-btn pps-btn--ghost pps-wizard-trigger">
						<span class="dashicons dashicons-superhero-alt"></span>
						<?php esc_html_e( 'Setup Wizard', 'promo-page-slider' ); ?>
					</button>
					<?php endif; ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-new' ) ); ?>" class="pps-btn pps-btn--primary">
						<span class="dashicons dashicons-plus-alt2"></span>
						<?php esc_html_e( 'New Slider', 'promo-page-slider' ); ?>
					</a>
				</div>
			</div>

			<?php if ( $show_wizard ): ?>
			<div class="pps-empty-state">
				<div class="pps-empty-state__icon">🎨</div>
				<h2><?php esc_html_e( "You haven't created any sliders yet", 'promo-page-slider' ); ?></h2>
				<p><?php esc_html_e( 'Use the Setup Wizard to create your first promo slider in minutes, or add one manually.', 'promo-page-slider' ); ?></p>
				<div class="pps-empty-state__actions">
					<button class="pps-btn pps-btn--primary pps-btn--lg pps-wizard-trigger">
						<span class="dashicons dashicons-superhero-alt"></span>
						<?php esc_html_e( 'Launch Setup Wizard', 'promo-page-slider' ); ?>
					</button>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-new' ) ); ?>" class="pps-btn pps-btn--ghost pps-btn--lg">
						<?php esc_html_e( 'Create Manually', 'promo-page-slider' ); ?>
					</a>
				</div>
			</div>
			<?php else: ?>

			<div class="pps-slider-grid">
				<?php foreach ( $sliders as $slider ) :
					$banners     = PPS_Post_Type::get_banners( $slider->ID );
					$banner_count = count( $banners );
					$first_image  = ! empty( $banners[0]['image_url'] ) ? $banners[0]['image_url'] : '';
					$shortcode    = '[promo_slider id="' . $slider->ID . '"]';
				?>
				<div class="pps-slider-card" data-slider-id="<?php echo esc_attr( $slider->ID ); ?>">
					<div class="pps-slider-card__thumb" style="<?php echo $first_image ? 'background-image:url(' . esc_url( $first_image ) . ')' : ''; ?>">
						<?php if ( ! $first_image ): ?>
						<span class="dashicons dashicons-format-image pps-slider-card__placeholder-icon"></span>
						<?php endif; ?>
						<div class="pps-slider-card__badge">
							<?php echo esc_html( sprintf( _n( '%d banner', '%d banners', $banner_count, 'promo-page-slider' ), $banner_count ) ); ?>
						</div>
					</div>
					<div class="pps-slider-card__body">
						<h3 class="pps-slider-card__title"><?php echo esc_html( $slider->post_title ); ?></h3>
						<div class="pps-slider-card__shortcode">
							<code class="pps-code"><?php echo esc_html( $shortcode ); ?></code>
							<button class="pps-copy-btn" data-shortcode="<?php echo esc_attr( $shortcode ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'promo-page-slider' ); ?>">
								<span class="dashicons dashicons-clipboard"></span>
							</button>
						</div>
					</div>
					<div class="pps-slider-card__footer">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-edit&slider_id=' . $slider->ID ) ); ?>" class="pps-btn pps-btn--sm pps-btn--outline">
							<span class="dashicons dashicons-edit"></span>
							<?php esc_html_e( 'Edit', 'promo-page-slider' ); ?>
						</a>
						<button class="pps-btn pps-btn--sm pps-btn--danger pps-delete-slider" data-slider-id="<?php echo esc_attr( $slider->ID ); ?>">
							<span class="dashicons dashicons-trash"></span>
							<?php esc_html_e( 'Delete', 'promo-page-slider' ); ?>
						</button>
					</div>
				</div>
				<?php endforeach; ?>
			</div>

			<?php endif; ?>
		</div>

		<?php $this->render_wizard_modal(); ?>
		<?php
	}

	// ── Editor page ──────────────────────────────────────────────────────────

	public function page_editor() {
		$slider_id = isset( $_GET['slider_id'] ) ? absint( $_GET['slider_id'] ) : 0;
		$is_new    = ( $slider_id === 0 );
		$slider    = $slider_id ? get_post( $slider_id ) : null;

		if ( ! $is_new && ( ! $slider || $slider->post_type !== PPS_Post_Type::CPT ) ) {
			wp_die( esc_html__( 'Slider not found.', 'promo-page-slider' ) );
		}

		$title   = $slider ? $slider->post_title : '';
		$banners = $slider ? PPS_Post_Type::get_banners( $slider_id ) : [];
		$roles   = PPS_Post_Type::get_all_roles();
		?>
		<div class="wrap pps-wrap pps-editor-wrap">
			<div class="pps-page-header">
				<div class="pps-page-header__left">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ); ?>" class="pps-back-link">
						<span class="dashicons dashicons-arrow-left-alt"></span>
						<?php esc_html_e( 'All Sliders', 'promo-page-slider' ); ?>
					</a>
					<h1 class="pps-page-title">
						<?php echo $is_new
							? esc_html__( 'Create New Slider', 'promo-page-slider' )
							: esc_html__( 'Edit Slider', 'promo-page-slider' );
						?>
					</h1>
				</div>
				<div class="pps-page-header__right">
					<?php if ( ! $is_new ): ?>
					<div class="pps-shortcode-display">
						<span><?php esc_html_e( 'Shortcode:', 'promo-page-slider' ); ?></span>
						<code class="pps-code">[promo_slider id="<?php echo esc_html( $slider_id ); ?>"]</code>
						<button class="pps-copy-btn" data-shortcode='[promo_slider id="<?php echo esc_attr( $slider_id ); ?>"]'>
							<span class="dashicons dashicons-clipboard"></span>
						</button>
					</div>
					<?php endif; ?>
					<button class="pps-btn pps-btn--primary pps-save-slider" id="pps-save-btn">
						<span class="dashicons dashicons-saved"></span>
						<span class="pps-save-label"><?php echo $is_new ? esc_html__( 'Create Slider', 'promo-page-slider' ) : esc_html__( 'Save Changes', 'promo-page-slider' ); ?></span>
					</button>
				</div>
			</div>

			<div class="pps-editor-layout">
				<!-- Left: Settings panel -->
				<div class="pps-editor-sidebar">
					<div class="pps-card">
						<div class="pps-card__header">
							<span class="dashicons dashicons-admin-settings"></span>
							<?php esc_html_e( 'Slider Settings', 'promo-page-slider' ); ?>
						</div>
						<div class="pps-card__body">
							<input type="hidden" id="pps-slider-id" value="<?php echo esc_attr( $slider_id ); ?>">
							<div class="pps-field">
								<label for="pps-slider-title" class="pps-label">
									<?php esc_html_e( 'Slider Name', 'promo-page-slider' ); ?>
									<span class="pps-required">*</span>
								</label>
								<input type="text" id="pps-slider-title" class="pps-input"
									value="<?php echo esc_attr( $title ); ?>"
									placeholder="<?php esc_attr_e( 'e.g. Summer Sale 2025', 'promo-page-slider' ); ?>">
								<p class="pps-hint"><?php esc_html_e( 'Internal name — not shown on the front end.', 'promo-page-slider' ); ?></p>
							</div>
						</div>
					</div>

					<div class="pps-card pps-card--info">
						<div class="pps-card__header">
							<span class="dashicons dashicons-info-outline"></span>
							<?php esc_html_e( 'Quick Tips', 'promo-page-slider' ); ?>
						</div>
						<div class="pps-card__body">
							<ul class="pps-tip-list">
								<li><?php esc_html_e( 'Recommended image size: 1080 × 1350 px (vertical).', 'promo-page-slider' ); ?></li>
								<li><?php esc_html_e( 'Drag banners to reorder them.', 'promo-page-slider' ); ?></li>
								<li><?php esc_html_e( 'Leave "Visible to roles" empty to show a banner to everyone.', 'promo-page-slider' ); ?></li>
								<li><?php esc_html_e( 'Administrators always see all banners.', 'promo-page-slider' ); ?></li>
							</ul>
						</div>
					</div>
				</div>

				<!-- Right: Banner list -->
				<div class="pps-editor-main">
					<div class="pps-banners-header">
						<h2 class="pps-section-title">
							<span class="dashicons dashicons-format-image"></span>
							<?php esc_html_e( 'Banners', 'promo-page-slider' ); ?>
							<span class="pps-banner-count" id="pps-banner-count"><?php echo esc_html( count( $banners ) ); ?></span>
						</h2>
						<button class="pps-btn pps-btn--outline pps-add-banner" id="pps-add-banner">
							<span class="dashicons dashicons-plus-alt2"></span>
							<?php esc_html_e( 'Add Banner', 'promo-page-slider' ); ?>
						</button>
					</div>

					<div id="pps-banners-list" class="pps-banners-list">
						<?php if ( empty( $banners ) ): ?>
						<div class="pps-empty-banners" id="pps-empty-banners">
							<div class="pps-empty-banners__icon">🖼️</div>
							<p><?php esc_html_e( 'No banners yet. Click "Add Banner" to get started.', 'promo-page-slider' ); ?></p>
						</div>
						<?php else: ?>
						<?php foreach ( $banners as $banner ): ?>
						<?php echo $this->render_banner_row( $banner, $roles ); ?>
						<?php endforeach; ?>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>

		<!-- Template for new banner rows (JS will clone this) -->
		<script type="text/html" id="tmpl-pps-banner">
			<?php echo $this->render_banner_row( [], $roles, true ); ?>
		</script>
		<?php
	}

	/**
	 * Render a single banner row (used in editor and in JS template).
	 */
	private function render_banner_row( $banner = [], $roles = [], $is_template = false ) {
		$id        = $is_template ? '{{data.id}}'        : esc_attr( $banner['id'] ?? '' );
		$image_id  = $is_template ? ''                   : absint( $banner['image_id'] ?? 0 );
		$image_url = $is_template ? ''                   : esc_url( $banner['image_url'] ?? '' );
		$title     = $is_template ? ''                   : esc_attr( $banner['title'] ?? '' );
		$subtitle  = $is_template ? ''                   : esc_attr( $banner['subtitle'] ?? '' );
		$products  = $is_template ? []                   : (array) ( $banner['products'] ?? [] );
		$b_roles   = $is_template ? []                   : (array) ( $banner['roles'] ?? [] );

		ob_start();
		?>
		<div class="pps-banner-row <?php echo $is_template ? 'pps-banner-row--template' : ''; ?>" data-banner-id="<?php echo $id; ?>">
			<div class="pps-banner-row__handle" title="<?php esc_attr_e( 'Drag to reorder', 'promo-page-slider' ); ?>">
				<span class="dashicons dashicons-menu"></span>
			</div>

			<div class="pps-banner-row__thumb" data-thumb-wrap>
				<?php if ( ! $is_template && $image_url ): ?>
				<img src="<?php echo esc_url( $image_url ); ?>" alt="">
				<?php else: ?>
				<div class="pps-thumb-placeholder">
					<span class="dashicons dashicons-format-image"></span>
				</div>
				<?php endif; ?>
			</div>

			<div class="pps-banner-row__content">
				<!-- Accordion toggle -->
				<div class="pps-banner-row__summary" data-accordion-toggle>
					<div class="pps-banner-row__info">
						<span class="pps-banner-row__label">
							<?php if ( $is_template ): ?>
							<?php esc_html_e( 'New Banner', 'promo-page-slider' ); ?>
							<?php else: ?>
							<?php echo ! empty( $banner['title'] ) ? esc_html( $banner['title'] ) : esc_html__( 'Untitled Banner', 'promo-page-slider' ); ?>
							<?php endif; ?>
						</span>
						<span class="pps-banner-row__meta">
							<?php if ( ! $is_template && ! empty( $products ) ): ?>
							<?php echo esc_html( sprintf( _n( '%d product', '%d products', count( $products ), 'promo-page-slider' ), count( $products ) ) ); ?>
							<?php endif; ?>
							<?php if ( ! $is_template && ! empty( $b_roles ) ): ?>
							&bull; <?php echo esc_html( sprintf( __( 'Restricted to %d role(s)', 'promo-page-slider' ), count( $b_roles ) ) ); ?>
							<?php endif; ?>
						</span>
					</div>
					<div class="pps-banner-row__actions">
						<button type="button" class="pps-icon-btn pps-remove-banner" title="<?php esc_attr_e( 'Remove banner', 'promo-page-slider' ); ?>">
							<span class="dashicons dashicons-trash"></span>
						</button>
						<span class="pps-accordion-chevron dashicons dashicons-arrow-down-alt2"></span>
					</div>
				</div>

				<!-- Accordion body -->
				<div class="pps-banner-row__fields" data-accordion-body>
					<div class="pps-banner-fields">

						<!-- Image -->
						<div class="pps-field pps-field--image">
							<label class="pps-label"><?php esc_html_e( 'Banner Image', 'promo-page-slider' ); ?> <span class="pps-required">*</span></label>
							<div class="pps-image-upload-area" data-image-upload>
								<input type="hidden" class="pps-image-id" name="image_id" value="<?php echo $is_template ? '' : esc_attr( $image_id ); ?>">
								<input type="hidden" class="pps-image-url" name="image_url" value="<?php echo $is_template ? '' : esc_attr( $image_url ); ?>">
								<div class="pps-image-preview" data-image-preview <?php echo ( ! $is_template && $image_url ) ? '' : 'style="display:none"'; ?>>
									<?php if ( ! $is_template && $image_url ): ?>
									<img src="<?php echo esc_url( $image_url ); ?>" alt="">
									<?php endif; ?>
									<div class="pps-image-overlay">
										<button type="button" class="pps-btn pps-btn--sm pps-btn--white pps-change-image">
											<?php esc_html_e( 'Change Image', 'promo-page-slider' ); ?>
										</button>
										<button type="button" class="pps-btn pps-btn--sm pps-btn--danger-ghost pps-remove-image">
											<?php esc_html_e( 'Remove', 'promo-page-slider' ); ?>
										</button>
									</div>
								</div>
								<div class="pps-image-placeholder" data-image-placeholder <?php echo ( ! $is_template && $image_url ) ? 'style="display:none"' : ''; ?>>
									<span class="dashicons dashicons-upload"></span>
									<strong><?php esc_html_e( 'Upload Banner Image', 'promo-page-slider' ); ?></strong>
									<span><?php esc_html_e( '1080 × 1350 px recommended', 'promo-page-slider' ); ?></span>
									<button type="button" class="pps-btn pps-btn--outline pps-btn--sm pps-upload-image">
										<?php esc_html_e( 'Choose Image', 'promo-page-slider' ); ?>
									</button>
								</div>
							</div>
						</div>

						<div class="pps-fields-row">
							<!-- Title -->
							<div class="pps-field">
								<label class="pps-label"><?php esc_html_e( 'Banner Title', 'promo-page-slider' ); ?></label>
								<input type="text" class="pps-input pps-banner-title" name="title"
									value="<?php echo $is_template ? '' : esc_attr( $banner['title'] ?? '' ); ?>"
									placeholder="<?php esc_attr_e( 'Optional overlay title…', 'promo-page-slider' ); ?>">
							</div>
							<!-- Subtitle -->
							<div class="pps-field">
								<label class="pps-label"><?php esc_html_e( 'Subtitle', 'promo-page-slider' ); ?></label>
								<input type="text" class="pps-input pps-banner-subtitle" name="subtitle"
									value="<?php echo $is_template ? '' : esc_attr( $banner['subtitle'] ?? '' ); ?>"
									placeholder="<?php esc_attr_e( 'Optional sub-line…', 'promo-page-slider' ); ?>">
							</div>
						</div>

						<!-- Product Groups -->
						<div class="pps-field pps-field--product-groups">
							<div class="pps-field-header">
								<label class="pps-label">
									<span class="dashicons dashicons-cart"></span>
									<?php esc_html_e( 'Product Groups', 'promo-page-slider' ); ?>
								</label>
							</div>
							<p class="pps-hint"><?php esc_html_e( 'Organise the products shown in this banner\'s grid into named groups (e.g. \'Main Course\', \'Side Dish\'). Set \'Required in cart\' > 0 on a group to gate the free gift on customers buying from it.', 'promo-page-slider' ); ?></p>
							<div class="pps-product-groups-list" data-product-groups-list>
								<?php
								$pg_groups = [];
								if ( ! $is_template ) {
									$pg_groups = $banner['product_groups'] ?? [];
									// Backward compat: migrate flat products into a default group
									if ( empty( $pg_groups ) && ! empty( $products ) ) {
										$pg_groups = [ [ 'id' => 'default', 'name' => '', 'required' => 0, 'products' => $products ] ];
									}
								}
								foreach ( $pg_groups as $pg_group ):
									$pg_id       = esc_attr( $pg_group['id'] ?? '' );
									$pg_name     = esc_attr( $pg_group['name'] ?? '' );
									$pg_required = absint( $pg_group['required'] ?? 0 );
									$pg_prods    = $pg_group['products'] ?? [];
								?>
								<div class="pps-product-group-row" data-group-id="<?php echo $pg_id; ?>">
									<div class="pps-product-group-row__header">
										<input type="text" class="pps-input pps-product-group-name"
											value="<?php echo $pg_name; ?>"
											placeholder="<?php esc_attr_e( 'Group name (e.g. Main Course)', 'promo-page-slider' ); ?>">
										<label class="pps-product-group-required-label" title="<?php esc_attr_e( 'Min. items from this group that must be in cart to unlock the free gift (0 = display only)', 'promo-page-slider' ); ?>">
											<?php esc_html_e( 'Required in cart', 'promo-page-slider' ); ?>
											<input type="number" class="pps-input pps-product-group-required"
												value="<?php echo $pg_required; ?>" min="0" max="99">
										</label>
										<button type="button" class="pps-icon-btn pps-remove-product-group" title="<?php esc_attr_e( 'Remove group', 'promo-page-slider' ); ?>">
											<span class="dashicons dashicons-no-alt"></span>
										</button>
									</div>
									<div class="pps-product-search-wrap pps-product-group-search-wrap">
										<span class="pps-search-icon dashicons dashicons-search"></span>
										<input type="text" class="pps-input pps-input--search pps-product-group-search"
											placeholder="<?php esc_attr_e( 'Search products for this group…', 'promo-page-slider' ); ?>"
											autocomplete="off">
										<div class="pps-product-group-dropdown" style="display:none;"></div>
									</div>
									<div class="pps-selected-products" data-group-products-list>
										<?php foreach ( $pg_prods as $pg_pid ):
											$pg_product = wc_get_product( $pg_pid );
											if ( ! $pg_product ) continue;
											$pg_thumb = get_the_post_thumbnail_url( $pg_pid, 'thumbnail' );
											$pg_price = wp_strip_all_tags( wc_price( $pg_product->get_price() ) );
										?>
										<div class="pps-product-tag" data-product-id="<?php echo esc_attr( $pg_pid ); ?>">
											<div class="pps-product-tag__img">
												<?php if ( $pg_thumb ): ?><img src="<?php echo esc_url( $pg_thumb ); ?>" alt=""><?php else: ?><span class="dashicons dashicons-format-image"></span><?php endif; ?>
											</div>
											<div class="pps-product-tag__body">
												<span class="pps-product-tag__name"><?php echo esc_html( $pg_product->get_name() ); ?></span>
												<span class="pps-product-tag__price"><?php echo esc_html( $pg_price ); ?></span>
											</div>
											<button type="button" class="pps-product-tag__remove" title="<?php esc_attr_e( 'Remove', 'promo-page-slider' ); ?>">
												<span class="dashicons dashicons-no-alt"></span>
											</button>
										</div>
										<?php endforeach; ?>
										<?php if ( empty( $pg_prods ) ): ?>
										<div class="pps-products-empty">
											<span class="dashicons dashicons-cart"></span>
											<span><?php esc_html_e( 'No products in this group yet.', 'promo-page-slider' ); ?></span>
										</div>
										<?php endif; ?>
									</div>
								</div>
								<?php endforeach; ?>
								<?php if ( empty( $pg_groups ) ): ?>
								<div class="pps-product-groups-empty">
									<span class="dashicons dashicons-cart"></span>
									<span><?php esc_html_e( 'No groups yet. Click “Add Product Group” to start.', 'promo-page-slider' ); ?></span>
								</div>
								<?php endif; ?>
							</div>
							<button type="button" class="pps-btn pps-btn--outline pps-btn--sm pps-add-product-group">
								<span class="dashicons dashicons-plus-alt2"></span>
								<?php esc_html_e( 'Add Product Group', 'promo-page-slider' ); ?>
							</button>
						</div>

												<!-- Role Restrictions -->
						<div class="pps-field pps-field--roles">
							<div class="pps-field-header">
								<label class="pps-label">
									<span class="dashicons dashicons-groups"></span>
									<?php esc_html_e( 'Visible to Roles', 'promo-page-slider' ); ?>
								</label>
								<span class="pps-roles-status" data-roles-status>
									<?php if ( ! $is_template && ! empty( $b_roles ) ): ?>
									<span class="pps-roles-status__dot pps-roles-status__dot--restricted"></span>
									<?php esc_html_e( 'Restricted', 'promo-page-slider' ); ?>
									<?php else: ?>
									<span class="pps-roles-status__dot pps-roles-status__dot--public"></span>
									<?php esc_html_e( 'Public', 'promo-page-slider' ); ?>
									<?php endif; ?>
								</span>
							</div>
							<p class="pps-hint"><?php esc_html_e( 'Select which roles can see this banner. Leave all off to show it to everyone including guests.', 'promo-page-slider' ); ?></p>

							<div class="pps-roles-public-badge" data-roles-public <?php echo ( ! $is_template && ! empty( $b_roles ) ) ? 'style="display:none"' : ''; ?>>
								<span class="dashicons dashicons-globe"></span>
								<span><?php esc_html_e( 'Visible to everyone (no restriction)', 'promo-page-slider' ); ?></span>
							</div>

							<div class="pps-role-pills">
								<?php
								$role_icons = [
									'administrator'  => 'dashicons-shield',
									'shop_manager'   => 'dashicons-store',
									'customer'       => 'dashicons-businessman',
									'subscriber'     => 'dashicons-email-alt',
									'editor'         => 'dashicons-edit',
									'author'         => 'dashicons-admin-users',
									'contributor'    => 'dashicons-admin-users',
									'default'        => 'dashicons-groups',
								];
								foreach ( $roles as $role_slug => $role_label ):
									$icon    = $role_icons[ $role_slug ] ?? $role_icons['default'];
									$checked = ! $is_template && in_array( $role_slug, $b_roles, true );
								?>
								<label class="pps-role-pill <?php echo $checked ? 'pps-role-pill--active' : ''; ?>" data-role="<?php echo esc_attr( $role_slug ); ?>">
									<input type="checkbox" class="pps-role-checkbox" name="roles[]"
										value="<?php echo esc_attr( $role_slug ); ?>"
										<?php if ( $checked ) echo 'checked'; ?>>
									<span class="pps-role-pill__icon dashicons <?php echo esc_attr( $icon ); ?>"></span>
									<span class="pps-role-pill__name"><?php echo esc_html( $role_label ); ?></span>
									<span class="pps-role-pill__check dashicons dashicons-yes"></span>
								</label>
								<?php endforeach; ?>
							</div>
						</div>

					</div>
					<!-- Schedule -->
					<div class="pps-field pps-field--schedule">
						<div class="pps-field-header">
							<label class="pps-label">
								<span class="dashicons dashicons-calendar-alt"></span>
								<?php esc_html_e( 'Schedule', 'promo-page-slider' ); ?>
							</label>
							<span class="pps-schedule-badge" data-schedule-badge>
								<?php if ( ! $is_template && ( ! empty( $banner['schedule_start'] ) || ! empty( $banner['schedule_end'] ) ) ): ?>
								<span class="pps-schedule-badge__dot pps-schedule-badge__dot--active"></span>
								<?php esc_html_e( 'Scheduled', 'promo-page-slider' ); ?>
								<?php else: ?>
								<span class="pps-schedule-badge__dot"></span>
								<?php esc_html_e( 'Always visible', 'promo-page-slider' ); ?>
								<?php endif; ?>
							</span>
						</div>
						<p class="pps-hint"><?php esc_html_e( 'Set a date range for this banner. Leave empty to always show. Admins always see all banners.', 'promo-page-slider' ); ?></p>
						<div class="pps-fields-row">
							<div class="pps-field">
								<label class="pps-label"><?php esc_html_e( 'Show from', 'promo-page-slider' ); ?></label>
								<input type="datetime-local" class="pps-input pps-schedule-start" name="schedule_start"
									value="<?php echo $is_template ? '' : esc_attr( $banner['schedule_start'] ?? '' ); ?>">
							</div>
							<div class="pps-field">
								<label class="pps-label"><?php esc_html_e( 'Show until', 'promo-page-slider' ); ?></label>
								<input type="datetime-local" class="pps-input pps-schedule-end" name="schedule_end"
									value="<?php echo $is_template ? '' : esc_attr( $banner['schedule_end'] ?? '' ); ?>">
							</div>
						</div>
					</div>

					<!-- Promotion -->
					<div class="pps-field pps-field--promotion">
						<div class="pps-field-header">
							<label class="pps-label">
								<span class="dashicons dashicons-tag"></span>
								<?php esc_html_e( 'Promotion / Free Gift', 'promo-page-slider' ); ?>
							</label>
						</div>
						<p class="pps-hint"><?php esc_html_e( 'Link a coupon code to this banner. When the customer\'s cart meets the coupon\'s minimum spend, they\'ll be offered a free product choice from the list below.', 'promo-page-slider' ); ?></p>
						<div class="pps-field">
							<label class="pps-label"><?php esc_html_e( 'Coupon Code', 'promo-page-slider' ); ?></label>
							<input type="text" class="pps-input pps-promo-coupon" name="promo_coupon"
								value="<?php echo $is_template ? '' : esc_attr( $banner['promo_coupon'] ?? '' ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. FREEGIFT20', 'promo-page-slider' ); ?>">
						</div>
						<div class="pps-field pps-field--free-gift-groups">
							<div class="pps-field-header">
								<label class="pps-label"><?php esc_html_e( 'Free Gift Groups', 'promo-page-slider' ); ?></label>
							</div>
							<p class="pps-hint"><?php esc_html_e( 'Add one or more groups. Each group has a name, a \'pick N\' count, and its own product list. Customers must select from every group before claiming.', 'promo-page-slider' ); ?></p>
							<div class="pps-gift-groups-list" data-gift-groups-list>
								<?php
								$fg_groups = $is_template ? [] : ( $banner['free_gift_groups'] ?? [] );
								foreach ( $fg_groups as $fg_group ):
									$grp_id       = esc_attr( $fg_group['id'] ?? '' );
									$grp_name     = esc_attr( $fg_group['name'] ?? '' );
									$grp_pick     = absint( $fg_group['pick'] ?? 1 );
									$grp_products = $fg_group['products'] ?? [];
								?>
								<div class="pps-gift-group-row" data-group-id="<?php echo $grp_id; ?>">
									<div class="pps-gift-group-row__header">
										<input type="text" class="pps-input pps-gift-group-name"
											value="<?php echo $grp_name; ?>"
											placeholder="<?php esc_attr_e( 'Group name (e.g. Choose a Drink)', 'promo-page-slider' ); ?>">
										<label class="pps-gift-group-pick-label">
											<?php esc_html_e( 'Pick', 'promo-page-slider' ); ?>
											<input type="number" class="pps-input pps-gift-group-pick"
												value="<?php echo $grp_pick; ?>" min="1" max="10">
										</label>
										<button type="button" class="pps-icon-btn pps-remove-gift-group" title="<?php esc_attr_e( 'Remove group', 'promo-page-slider' ); ?>">
											<span class="dashicons dashicons-no-alt"></span>
										</button>
									</div>
									<div class="pps-product-search-wrap pps-gift-group-search-wrap">
										<span class="pps-search-icon dashicons dashicons-search"></span>
										<input type="text" class="pps-input pps-input--search pps-gift-group-search"
											placeholder="<?php esc_attr_e( 'Search products for this group…', 'promo-page-slider' ); ?>"
											autocomplete="off">
										<div class="pps-gift-group-dropdown" style="display:none;"></div>
									</div>
									<div class="pps-selected-products" data-group-products-list>
										<?php if ( ! empty( $grp_products ) ): ?>
										<?php foreach ( $grp_products as $grp_pid ):
											$grp_product = wc_get_product( $grp_pid );
											if ( ! $grp_product ) continue;
											$grp_thumb = get_the_post_thumbnail_url( $grp_pid, 'thumbnail' );
											$grp_price = wp_strip_all_tags( wc_price( $grp_product->get_price() ) );
										?>
										<div class="pps-product-tag" data-product-id="<?php echo esc_attr( $grp_pid ); ?>">
											<div class="pps-product-tag__img">
												<?php if ( $grp_thumb ): ?><img src="<?php echo esc_url( $grp_thumb ); ?>" alt=""><?php else: ?><span class="dashicons dashicons-format-image"></span><?php endif; ?>
											</div>
											<div class="pps-product-tag__body">
												<span class="pps-product-tag__name"><?php echo esc_html( $grp_product->get_name() ); ?></span>
												<span class="pps-product-tag__price"><?php echo esc_html( $grp_price ); ?></span>
											</div>
											<button type="button" class="pps-product-tag__remove" title="<?php esc_attr_e( 'Remove', 'promo-page-slider' ); ?>">
												<span class="dashicons dashicons-no-alt"></span>
											</button>
										</div>
										<?php endforeach; ?>
										<?php else: ?>
										<div class="pps-products-empty">
											<span class="dashicons dashicons-tag"></span>
											<span><?php esc_html_e( 'No products in this group yet.', 'promo-page-slider' ); ?></span>
										</div>
										<?php endif; ?>
									</div>
								</div>
								<?php endforeach; ?>
								<?php if ( empty( $fg_groups ) ): ?>
								<div class="pps-gift-groups-empty">
									<span class="dashicons dashicons-tag"></span>
									<span><?php esc_html_e( 'No groups yet. Click &ldquo;Add Gift Group&rdquo; below to start.', 'promo-page-slider' ); ?></span>
								</div>
								<?php endif; ?>
							</div>
							<button type="button" class="pps-btn pps-btn--outline pps-btn--sm pps-add-gift-group">
								<span class="dashicons dashicons-plus-alt2"></span>
								<?php esc_html_e( 'Add Gift Group', 'promo-page-slider' ); ?>
							</button>
						</div>
					</div>

				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	// ── Help page ────────────────────────────────────────────────────────────

	public function page_help() {
		?>
		<div class="wrap pps-wrap pps-help-wrap">
			<div class="pps-page-header">
				<div class="pps-page-header__left">
					<h1 class="pps-page-title">
						<span class="dashicons dashicons-editor-help"></span>
						<?php esc_html_e( 'Help & Documentation', 'promo-page-slider' ); ?>
					</h1>
				</div>
			</div>

			<div class="pps-help-layout">
				<div class="pps-help-nav">
					<ul>
						<li><a href="#getting-started"><?php esc_html_e( 'Getting Started', 'promo-page-slider' ); ?></a></li>
						<li><a href="#shortcode"><?php esc_html_e( 'Shortcode Usage', 'promo-page-slider' ); ?></a></li>
						<li><a href="#banners"><?php esc_html_e( 'Managing Banners', 'promo-page-slider' ); ?></a></li>
						<li><a href="#products"><?php esc_html_e( 'Product Grids', 'promo-page-slider' ); ?></a></li>
						<li><a href="#roles"><?php esc_html_e( 'Role Restrictions', 'promo-page-slider' ); ?></a></li>
						<li><a href="#theming"><?php esc_html_e( 'Theming & CSS', 'promo-page-slider' ); ?></a></li>
						<li><a href="#faq"><?php esc_html_e( 'FAQ', 'promo-page-slider' ); ?></a></li>
					</ul>
				</div>
				<div class="pps-help-content">

					<section id="getting-started" class="pps-help-section">
						<h2>🚀 <?php esc_html_e( 'Getting Started', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( 'Promo Page Slider lets you create gorgeous vertical banner carousels with linked WooCommerce product grids, all without writing a single line of code.', 'promo-page-slider' ); ?></p>
						<div class="pps-steps">
							<div class="pps-step"><span class="pps-step__num">1</span><div><strong><?php esc_html_e( 'Create a Slider', 'promo-page-slider' ); ?></strong><p><?php esc_html_e( 'Go to Promo Sliders → Add New, give your slider a name, and click Create Slider.', 'promo-page-slider' ); ?></p></div></div>
							<div class="pps-step"><span class="pps-step__num">2</span><div><strong><?php esc_html_e( 'Add Banners', 'promo-page-slider' ); ?></strong><p><?php esc_html_e( 'Upload your 1080×1350 banner images, add optional text overlays, and link WooCommerce products to each banner.', 'promo-page-slider' ); ?></p></div></div>
							<div class="pps-step"><span class="pps-step__num">3</span><div><strong><?php esc_html_e( 'Embed on a Page', 'promo-page-slider' ); ?></strong><p><?php esc_html_e( 'Copy the shortcode from the dashboard and paste it into any page, post, or WoodMart block.', 'promo-page-slider' ); ?></p></div></div>
						</div>
					</section>

					<section id="shortcode" class="pps-help-section">
						<h2>📋 <?php esc_html_e( 'Shortcode Usage', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( 'Use the following shortcode to embed a slider on any page:', 'promo-page-slider' ); ?></p>
						<pre class="pps-code-block">[promo_slider id="123"]</pre>
						<p><?php esc_html_e( 'Replace 123 with the ID shown on your slider card in the dashboard.', 'promo-page-slider' ); ?></p>
						<h4><?php esc_html_e( 'Optional attributes:', 'promo-page-slider' ); ?></h4>
						<table class="pps-table">
							<thead><tr><th><?php esc_html_e( 'Attribute', 'promo-page-slider' ); ?></th><th><?php esc_html_e( 'Default', 'promo-page-slider' ); ?></th><th><?php esc_html_e( 'Description', 'promo-page-slider' ); ?></th></tr></thead>
							<tbody>
								<tr><td><code>id</code></td><td>—</td><td><?php esc_html_e( 'Required. The slider post ID.', 'promo-page-slider' ); ?></td></tr>
								<tr><td><code>columns</code></td><td>4</td><td><?php esc_html_e( 'Product grid columns (2–6).', 'promo-page-slider' ); ?></td></tr>
								<tr><td><code>show_title</code></td><td>yes</td><td><?php esc_html_e( 'Show banner title overlay (yes/no).', 'promo-page-slider' ); ?></td></tr>
							</tbody>
						</table>
						<p><?php esc_html_e( 'Example with all attributes:', 'promo-page-slider' ); ?></p>
						<pre class="pps-code-block">[promo_slider id="123" columns="3" show_title="yes"]</pre>
					</section>

					<section id="banners" class="pps-help-section">
						<h2>🖼️ <?php esc_html_e( 'Managing Banners', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( 'Each slider can have unlimited banners. Here\'s what you can do:', 'promo-page-slider' ); ?></p>
						<ul class="pps-feature-list">
							<li><strong><?php esc_html_e( 'Reorder:', 'promo-page-slider' ); ?></strong> <?php esc_html_e( 'Drag banners by the ☰ handle on the left to change their order.', 'promo-page-slider' ); ?></li>
							<li><strong><?php esc_html_e( 'Recommended size:', 'promo-page-slider' ); ?></strong> <?php esc_html_e( '1080 × 1350 px (portrait). Other sizes work but may be cropped.', 'promo-page-slider' ); ?></li>
							<li><strong><?php esc_html_e( 'Overlay text:', 'promo-page-slider' ); ?></strong> <?php esc_html_e( 'Title and Subtitle fields add text overlays on the banner. Leave blank to show only the image.', 'promo-page-slider' ); ?></li>
						</ul>
					</section>

					<section id="products" class="pps-help-section">
						<h2>🛒 <?php esc_html_e( 'Product Grids', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( 'When a visitor clicks or navigates to a banner, the product grid below the slider automatically updates to show only the products linked to that banner.', 'promo-page-slider' ); ?></p>
						<p><?php esc_html_e( 'Products are shown using WooCommerce\'s native product card, so they inherit your WoodMart theme\'s styling automatically.', 'promo-page-slider' ); ?></p>
					</section>

					<section id="roles" class="pps-help-section">
						<h2>👥 <?php esc_html_e( 'Role Restrictions', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( 'You can restrict individual banners to specific user roles:', 'promo-page-slider' ); ?></p>
						<ul class="pps-feature-list">
							<li><?php esc_html_e( 'Open the banner\'s "Visible to Roles" section.', 'promo-page-slider' ); ?></li>
							<li><?php esc_html_e( 'Check the roles that should see this banner.', 'promo-page-slider' ); ?></li>
							<li><?php esc_html_e( 'Leave all unchecked to show the banner to everyone (including guests).', 'promo-page-slider' ); ?></li>
							<li><?php esc_html_e( 'Administrators always see every banner regardless of restrictions.', 'promo-page-slider' ); ?></li>
						</ul>
						<div class="pps-callout pps-callout--info">
							<span class="dashicons dashicons-info"></span>
							<?php esc_html_e( 'Role filtering happens server-side. Restricted banners are never included in the page HTML for users who don\'t have the required role.', 'promo-page-slider' ); ?>
						</div>
					</section>

					<section id="theming" class="pps-help-section">
						<h2>🎨 <?php esc_html_e( 'Theming & CSS', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( 'The slider uses CSS custom properties for easy theming. Add these to your child theme\'s style.css or the WoodMart custom CSS panel:', 'promo-page-slider' ); ?></p>
						<pre class="pps-code-block">.pps-slider-wrapper {
  --pps-accent-color: #e91e63;   /* nav dots / arrows */
  --pps-slide-border-radius: 10px;
  --pps-slide-gap: 20px;
  --pps-transition-speed: 0.4s;
  --pps-side-scale: 0.82;         /* scale of side banners */
  --pps-side-opacity: 0.75;       /* opacity of side banners */
}</pre>
					</section>

					<section id="faq" class="pps-help-section">
						<h2>❓ <?php esc_html_e( 'FAQ', 'promo-page-slider' ); ?></h2>
						<?php $faqs = [
							[
								'q' => __( 'Can I use multiple sliders on the same page?', 'promo-page-slider' ),
								'a' => __( 'Yes. Use separate shortcodes for each slider. Each slider instance is fully independent.', 'promo-page-slider' ),
							],
							[
								'q' => __( 'Do banners auto-play?', 'promo-page-slider' ),
								'a' => __( 'Not currently. Navigation is manual (click arrows or dots). Auto-play may be added in a future release.', 'promo-page-slider' ),
							],
							[
								'q' => __( 'Is the slider mobile-friendly?', 'promo-page-slider' ),
								'a' => __( 'Yes. The slider supports touch/swipe gestures and has a responsive layout that stacks nicely on small screens.', 'promo-page-slider' ),
							],
							[
								'q' => __( 'Can guests (logged-out visitors) see role-restricted banners?', 'promo-page-slider' ),
								'a' => __( 'No. Logged-out users have no role. If a banner requires a role, it will be invisible to guests.', 'promo-page-slider' ),
							],
						]; ?>
						<div class="pps-faq-list">
							<?php foreach ( $faqs as $faq ): ?>
							<details class="pps-faq-item">
								<summary><?php echo esc_html( $faq['q'] ); ?></summary>
								<p><?php echo esc_html( $faq['a'] ); ?></p>
							</details>
							<?php endforeach; ?>
						</div>
					</section>

				</div>
			</div>
		</div>
		<?php
	}

	// ── Wizard modal ─────────────────────────────────────────────────────────

	private function render_wizard_modal() {
		?>
		<div id="pps-wizard" class="pps-wizard-overlay" style="display:none;" aria-modal="true" role="dialog">
			<div class="pps-wizard-modal">
				<button class="pps-wizard-close" id="pps-wizard-close" aria-label="<?php esc_attr_e( 'Close wizard', 'promo-page-slider' ); ?>">×</button>

				<div class="pps-wizard-progress">
					<?php
					$step_labels = [
						1 => __( 'Welcome',  'promo-page-slider' ),
						2 => __( 'Name',     'promo-page-slider' ),
						3 => __( 'Banners',  'promo-page-slider' ),
						4 => __( 'Done!',    'promo-page-slider' ),
					];
					foreach ( $step_labels as $i => $label ):
					?>
					<div class="pps-wizard-step-dot" data-step="<?php echo $i; ?>">
						<div class="pps-wizard-step-dot__circle"><?php echo $i; ?></div>
						<div class="pps-wizard-step-dot__label"><?php echo esc_html( $label ); ?></div>
					</div>
					<?php if ( $i < 4 ): ?>
					<div class="pps-wizard-step-connector"></div>
					<?php endif; ?>
					<?php endforeach; ?>
				</div>

				<div class="pps-wizard-body">

					<!-- Step 1: Welcome -->
					<div class="pps-wizard-panel" data-step="1">
						<div class="pps-wizard-icon">🎉</div>
						<h2><?php esc_html_e( 'Welcome to Promo Page Slider!', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( "This wizard will walk you through creating your first promotional banner slider in just a few minutes.", 'promo-page-slider' ); ?></p>
						<ul class="pps-wizard-feature-list">
							<li>🖼️ <?php esc_html_e( 'Upload multiple vertical promo banners (1080 × 1350 px)', 'promo-page-slider' ); ?></li>
							<li>🛒 <?php esc_html_e( 'Link products to each banner individually', 'promo-page-slider' ); ?></li>
							<li>👥 <?php esc_html_e( 'Restrict banners by user role', 'promo-page-slider' ); ?></li>
							<li>📋 <?php esc_html_e( 'Embed anywhere with a simple shortcode', 'promo-page-slider' ); ?></li>
						</ul>
					</div>

					<!-- Step 2: Name -->
					<div class="pps-wizard-panel" data-step="2" style="display:none;">
						<div class="pps-wizard-icon">📝</div>
						<h2><?php esc_html_e( 'Name Your Slider', 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( "Give your slider an internal name. This is only shown in the admin area.", 'promo-page-slider' ); ?></p>
						<div class="pps-field">
							<input type="text" id="pps-wizard-slider-title" class="pps-input pps-input--lg"
								placeholder="<?php esc_attr_e( 'e.g. Summer Sale 2025', 'promo-page-slider' ); ?>">
						</div>
					</div>

					<!-- Step 3: Build banners (multi-banner, each with image + products) -->
					<div class="pps-wizard-panel pps-wizard-panel--banners" data-step="3" style="display:none;">
						<div class="pps-wiz-banners-header">
							<div>
								<h2 style="margin:0 0 4px;"><?php esc_html_e( 'Add Your Banners', 'promo-page-slider' ); ?></h2>
								<p style="margin:0; font-size:13px; color:#6b7280;"><?php esc_html_e( 'Each banner can have its own image and linked products.', 'promo-page-slider' ); ?></p>
							</div>
							<span class="pps-wiz-banner-total" id="pps-wiz-banner-total">0</span>
						</div>

						<div class="pps-wiz-banner-list" id="pps-wiz-banner-list">
							<!-- JS renders banner cards here -->
						</div>

						<button type="button" class="pps-btn pps-btn--outline pps-wiz-add-banner-btn" id="pps-wiz-add-banner">
							<span class="dashicons dashicons-plus-alt2"></span>
							<?php esc_html_e( 'Add Another Banner', 'promo-page-slider' ); ?>
						</button>

						<p class="pps-hint" style="margin-top:10px;"><?php esc_html_e( 'You can add, remove, and reorder banners anytime in the editor.', 'promo-page-slider' ); ?></p>
					</div>

					<!-- Step 4: Done -->
					<div class="pps-wizard-panel" data-step="4" style="display:none;">
						<div class="pps-wizard-icon">🎊</div>
						<h2><?php esc_html_e( "You're all set!", 'promo-page-slider' ); ?></h2>
						<p><?php esc_html_e( "Your slider has been created. Copy the shortcode below and paste it into any page or post.", 'promo-page-slider' ); ?></p>
						<div class="pps-wizard-shortcode">
							<code id="pps-wizard-shortcode-output" class="pps-code"></code>
							<button class="pps-btn pps-btn--outline pps-copy-btn" id="pps-wizard-copy-shortcode">
								<span class="dashicons dashicons-clipboard"></span>
								<?php esc_html_e( 'Copy', 'promo-page-slider' ); ?>
							</button>
						</div>
						<p><?php esc_html_e( 'Open the editor to add more banners, drag to reorder, or set role restrictions.', 'promo-page-slider' ); ?></p>
					</div>

				</div><!-- /.pps-wizard-body -->

				<div class="pps-wizard-footer">
					<button class="pps-btn pps-btn--ghost" id="pps-wizard-prev" style="visibility:hidden;">
						<span class="dashicons dashicons-arrow-left-alt"></span>
						<?php esc_html_e( 'Back', 'promo-page-slider' ); ?>
					</button>
					<div class="pps-wizard-footer__center">
						<span id="pps-wizard-step-label"><?php esc_html_e( 'Step 1 of 4', 'promo-page-slider' ); ?></span>
					</div>
					<button class="pps-btn pps-btn--primary" id="pps-wizard-next">
						<?php esc_html_e( 'Get Started', 'promo-page-slider' ); ?>
						<span class="dashicons dashicons-arrow-right-alt"></span>
					</button>
				</div>
			</div>
		</div>
		<?php
	}

	// ── AJAX: Save slider ─────────────────────────────────────────────────────

	public function ajax_save_slider() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$slider_id = absint( $_POST['slider_id'] ?? 0 );
		$title     = sanitize_text_field( $_POST['title'] ?? '' );
		$banners   = json_decode( stripslashes( $_POST['banners'] ?? '[]' ), true );

		if ( empty( $title ) ) {
			wp_send_json_error( __( 'Please enter a slider name.', 'promo-page-slider' ) );
		}

		if ( $slider_id ) {
			PPS_Post_Type::update_title( $slider_id, $title );
		} else {
			$slider_id = PPS_Post_Type::create( $title );
			if ( is_wp_error( $slider_id ) ) {
				wp_send_json_error( $slider_id->get_error_message() );
			}
		}

		if ( is_array( $banners ) ) {
			PPS_Post_Type::save_banners( $slider_id, $banners );
		}

		wp_send_json_success( [
			'slider_id' => $slider_id,
			'shortcode' => '[promo_slider id="' . $slider_id . '"]',
			'edit_url'  => admin_url( 'admin.php?page=' . self::PAGE_SLUG . '-edit&slider_id=' . $slider_id ),
		] );
	}

	// ── AJAX: Delete slider ───────────────────────────────────────────────────

	public function ajax_delete_slider() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$slider_id = absint( $_POST['slider_id'] ?? 0 );
		if ( ! $slider_id ) {
			wp_send_json_error( 'Invalid ID' );
		}

		PPS_Post_Type::delete( $slider_id );
		wp_send_json_success();
	}

	// ── AJAX: Search products ─────────────────────────────────────────────────

	public function ajax_search_products() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$search = sanitize_text_field( $_POST['search'] ?? '' );

		$products = wc_get_products( [
			's'       => $search,
			'limit'   => 15,
			'status'  => 'publish',
			'orderby' => 'title',
			'order'   => 'ASC',
		] );

		$results = array_map( function ( $product ) {
			return [
				'id'    => $product->get_id(),
				'name'  => $product->get_name(),
				'price' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
				'thumb' => get_the_post_thumbnail_url( $product->get_id(), 'thumbnail' ) ?: wc_placeholder_img_src( 'thumbnail' ),
				'sku'   => $product->get_sku(),
			];
		}, $products );

		wp_send_json_success( $results );
	}

	// ── AJAX: Lookup products by SKU ───────────────────────────────────────────

	public function ajax_lookup_skus() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$raw_skus = array_map( 'sanitize_text_field', (array) ( $_POST['skus'] ?? [] ) );
		$raw_skus = array_values( array_filter( array_unique( $raw_skus ) ) );

		$results = [];
		foreach ( $raw_skus as $sku ) {
			$product_id = wc_get_product_id_by_sku( $sku );
			if ( ! $product_id ) {
				$results[] = [ 'sku' => $sku, 'found' => false ];
				continue;
			}
			$product = wc_get_product( $product_id );
			if ( ! $product || $product->get_status() !== 'publish' ) {
				$results[] = [ 'sku' => $sku, 'found' => false ];
				continue;
			}
			$results[] = [
				'sku'   => $sku,
				'found' => true,
				'id'    => $product->get_id(),
				'name'  => $product->get_name(),
				'price' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
				'thumb' => get_the_post_thumbnail_url( $product->get_id(), 'thumbnail' ) ?: wc_placeholder_img_src( 'thumbnail' ),
			];
		}

		wp_send_json_success( $results );
	}

	// ── AJAX: Get slider ──────────────────────────────────────────────────────

	public function ajax_get_slider() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$slider_id = absint( $_POST['slider_id'] ?? 0 );
		$post      = get_post( $slider_id );

		if ( ! $post || $post->post_type !== PPS_Post_Type::CPT ) {
			wp_send_json_error( 'Not found' );
		}

		wp_send_json_success( [
			'id'      => $slider_id,
			'title'   => $post->post_title,
			'banners' => PPS_Post_Type::get_banners( $slider_id ),
		] );
	}

	// ── AJAX: Complete wizard ─────────────────────────────────────────────────

	public function ajax_complete_wizard() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		update_option( 'pps_wizard_completed', 1 );
		wp_send_json_success();
	}

	// ── Free gift discount fee ───────────────────────────────────────────────

	/**
	 * Adds a negative fee to the cart equal to the total value of all free gift
	 * items, grouped by coupon code.
	 *
	 * This is the correct WooCommerce pattern for "item is free" because:
	 *  - The item stays at its real price in the cart (visible, in mini cart, etc.)
	 *  - A named discount line appears below the subtotal showing -Rvalue
	 *  - The coupon code is the fee name, so Sage sees it as a named promo line
	 *  - The cart total is reduced correctly
	 *  - No display filters or price object manipulation needed
	 */
	public function apply_free_gift_discount_fee( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		// Accumulate discount per coupon code
		$discounts = []; // [ coupon_code => total_value ]

		foreach ( $cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item['pps_free_gift'] ) ) {
				continue;
			}
			$product = $cart_item['data'];
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$code  = ! empty( $cart_item['pps_coupon'] ) ? strtoupper( $cart_item['pps_coupon'] ) : 'FREE GIFT';
			// Use line_total — WooCommerce calculates this from the active price × qty,
			// so it is always correct regardless of sale prices or other discounts.
			$value = isset( $cart_item['line_total'] ) ? (float) $cart_item['line_total'] : (float) $product->get_price() * (int) $cart_item['quantity'];
			$discounts[ $code ] = ( $discounts[ $code ] ?? 0.0 ) + $value;
		}

		foreach ( $discounts as $code => $total ) {
			if ( $total > 0 ) {
				// Negative amount = discount. Tax status 'none' keeps it clean.
				$cart->add_fee( $code, -$total, false );
			}
		}
	}

	/**
	 * Fired for each product line item when the order is created at checkout.
	 * Zeros the line_total and line_subtotal for free gift items so Sage
	 * receives the product at R0.00 regardless of its regular price.
	 */
	public function zero_free_gift_order_line_item( $item, $cart_item_key, $values, $order ) {
		if ( ! empty( $values['pps_free_gift'] ) ) {
			$item->set_subtotal( 0 );
			$item->set_total( 0 );
			$item->set_subtotal_tax( 0 );
			$item->set_total_tax( 0 );
		}
	}

	/**
	 * Fired after the order is assembled from the cart.
	 * Finds the PPS promo fee lines (added by apply_free_gift_discount_fee) and
	 * sets their amount to R0.00 — the name (promo code) is kept so Sage can
	 * match it as a promotion code line item.
	 *
	 * The negative fee is only for cart/checkout display (so the customer sees the
	 * saving). On the saved order Sage needs the promo code at R0.00, not -Rvalue.
	 */
	public function zero_free_gift_fee_order_line( $order, $data ) {
		// Collect promo codes used for free gifts in this cart
		$promo_codes = [];
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( ! empty( $cart_item['pps_free_gift'] ) && ! empty( $cart_item['pps_coupon'] ) ) {
				$promo_codes[ strtoupper( $cart_item['pps_coupon'] ) ] = true;
			}
		}
		if ( empty( $promo_codes ) ) {
			return;
		}

		foreach ( $order->get_items( 'fee' ) as $fee_item ) {
			if ( isset( $promo_codes[ $fee_item->get_name() ] ) ) {
				$fee_item->set_amount( 0 );
				$fee_item->set_total( 0 );
				$fee_item->set_total_tax( 0 );
			}
		}
	}

	/**
	 * When WooCommerce loads a cart item from the session, restore the pps_free_gift flag.
	 */
	public function restore_free_gift_cart_item( $cart_item, $values ) {
		if ( ! empty( $values['pps_free_gift'] ) ) {
			$cart_item['pps_free_gift'] = true;
		}
		return $cart_item;
	}

	/**
	 * When a PPS promo coupon has been applied with product restrictions stored in the
	 * WooCommerce session, limit the coupon's discount to only those products.
	 * This ensures a % discount only affects the specific banner products.
	 */
	public function restrict_pps_coupon_to_banner_products( $valid, $product, $coupon, $values ) {
		if ( ! WC()->session ) {
			return $valid;
		}
		$session_key = 'pps_restrict_' . md5( strtolower( $coupon->get_code() ) );
		$restricted  = WC()->session->get( $session_key );
		if ( is_array( $restricted ) && ! empty( $restricted ) ) {
			return in_array( $product->get_id(), $restricted, true );
		}
		return $valid;
	}

	public function hide_zero_value_coupon_html( $coupon_html, $coupon, $discount_amount ) {
		if ( '0' === $discount_amount || '0.00' === $discount_amount || 0 == (float) strip_tags( $discount_amount ) ) {
			return '';
		}
		return $coupon_html;
	}

	// ── AJAX: Check promo coupon eligibility ────────────────────────────────────────────

	public function ajax_check_promo() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( 'WooCommerce cart not available' );
		}

		$coupon_code = sanitize_text_field( $_POST['coupon'] ?? '' );
		if ( ! $coupon_code ) {
			wp_send_json_error( 'No coupon specified' );
		}

		$coupon = new WC_Coupon( $coupon_code );
		if ( ! $coupon->get_id() ) {
			wp_send_json_error( 'Invalid coupon' );
		}

		// Check expiry
		$expiry = $coupon->get_date_expires();
		if ( $expiry && $expiry->getTimestamp() < time() ) {
			wp_send_json_success( [ 'eligible' => false, 'reason' => 'expired' ] );
		}

		$discount_type   = $coupon->get_discount_type(); // 'percent', 'fixed_cart', 'fixed_product'
		$discount_amount = (float) $coupon->get_amount();
		$min_amount      = (float) $coupon->get_minimum_amount();
		$subtotal        = (float) WC()->cart->get_subtotal();
		$already_applied = WC()->cart->has_discount( $coupon_code );

		// ── Load banner's product group requirements directly from the database ────
		// This is more reliable than passing requirements through the frontend.
		$slider_id = absint( $_POST['slider_id'] ?? 0 );
		$banner_id = sanitize_text_field( $_POST['banner_id'] ?? '' );
		$pg_active = [];

		if ( $slider_id && $banner_id ) {
			$all_banners = PPS_Post_Type::get_banners( $slider_id );
			foreach ( $all_banners as $b ) {
				if ( (string) ( $b['id'] ?? '' ) === (string) $banner_id ) {
					foreach ( $b['product_groups'] ?? [] as $pgr ) {
						$required = absint( $pgr['required'] ?? 0 );
						$products = array_values( array_filter( array_map( 'absint', (array)( $pgr['products'] ?? [] ) ) ) );
						if ( $required > 0 && ! empty( $products ) ) {
							$pg_active[] = [ 'required' => $required, 'products' => $products ];
						}
					}
					break;
				}
			}
		}

		// ── Step 1: Minimum spend check ──────────────────────────────────────────
		if ( $min_amount > 0 ) {
			$eligible  = $subtotal >= $min_amount;
			$shortfall = $eligible ? 0 : round( $min_amount - $subtotal, 2 );
		} else {
			$eligible  = true;
			$shortfall = 0;
		}

		// If no conditions are configured at all the section stays locked.
		if ( $min_amount <= 0 && empty( $pg_active ) ) {
			wp_send_json_success( [ 'eligible' => false, 'reason' => 'no_conditions_configured', 'shortfall_formatted' => '' ] );
		}

		// ── Step 2: Product group requirements ───────────────────────────────────
		if ( $eligible && ! empty( $pg_active ) ) {
			// Build qty map keyed by both product_id and variation_id.
			$cart_product_qtys = [];
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$pid = (int) $cart_item['product_id'];
				$vid = (int) ( $cart_item['variation_id'] ?? 0 );
				$qty = (int) $cart_item['quantity'];
				$cart_product_qtys[ $pid ] = ( $cart_product_qtys[ $pid ] ?? 0 ) + $qty;
				if ( $vid && $vid !== $pid ) {
					$cart_product_qtys[ $vid ] = ( $cart_product_qtys[ $vid ] ?? 0 ) + $qty;
				}
			}
			foreach ( $pg_active as $pgr ) {
				$required    = $pgr['required'];
				$qty_in_cart = 0;
				foreach ( $pgr['products'] as $gid ) {
					$qty_in_cart += $cart_product_qtys[ $gid ] ?? 0;
				}
				if ( $qty_in_cart < $required ) {
					$eligible  = false;
					$shortfall = 0;
					break;
				}
			}
		}

		// ── Step 3: Discount section — verify at least one banner product in cart ──
		$banner_product_ids = array_values( array_filter( array_map( 'absint',
			explode( ',', sanitize_text_field( $_POST['banner_product_ids'] ?? '' ) )
		) ) );
		if ( $eligible && ! empty( $banner_product_ids ) ) {
			$in_cart = false;
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( in_array( (int) $cart_item['product_id'], $banner_product_ids, true ) ) {
					$in_cart = true;
					break;
				}
			}
			if ( ! $in_cart ) {
				$eligible  = false;
				$shortfall = 0;
			}
		}

		wp_send_json_success( [
			'eligible'            => $eligible,
			'min_amount'          => $min_amount,
			'min_formatted'       => $min_amount ? wp_strip_all_tags( wc_price( $min_amount ) ) : '',
			'shortfall'           => $shortfall,
			'shortfall_formatted' => $shortfall > 0 ? wp_strip_all_tags( wc_price( $shortfall ) ) : '',
			'discount_type'       => $discount_type,
			'discount_amount'     => $discount_amount,
			'already_applied'     => $already_applied,
		] );
	}

	// ── AJAX: Claim free gift ─────────────────────────────────────────────────

	public function ajax_claim_free_gift() {
		check_ajax_referer( 'pps_free_gift', 'nonce' );

		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			wp_send_json_error( 'WooCommerce cart not available' );
		}

		$coupon_code = sanitize_text_field( $_POST['coupon'] ?? '' );

		// Accept product_ids[] + optional product_qtys[] (parallel arrays)
		$product_ids  = array_values( array_filter( array_map( 'absint', (array)( $_POST['product_ids'] ?? [] ) ) ) );
		$product_qtys = array_map( function( $q ) { return max( 1, absint( $q ) ); }, (array)( $_POST['product_qtys'] ?? [] ) );
		if ( empty( $product_ids ) && ! empty( $_POST['product_id'] ) ) {
			$product_ids = [ absint( $_POST['product_id'] ) ];
		}

		// Banner product IDs sent for % discount promotions (no free gift selection)
		$banner_product_ids = array_values( array_filter( array_map( 'absint', (array)( $_POST['banner_product_ids'] ?? [] ) ) ) );

		if ( ! $coupon_code || ( empty( $product_ids ) && empty( $banner_product_ids ) ) ) {
			wp_send_json_error( 'Missing required fields' );
		}

		// Validate coupon
		$coupon = new WC_Coupon( $coupon_code );
		if ( ! $coupon->get_id() ) {
			wp_send_json_error( 'Invalid coupon' );
		}

		// ── Re-verify eligibility (mirrors ajax_check_promo) ────────────────────
		$min_amount = (float) $coupon->get_minimum_amount();
		if ( $min_amount > 0 && (float) WC()->cart->get_subtotal() < $min_amount ) {
			wp_send_json_error( 'Minimum spend not yet met' );
		}

		// Load product group requirements from the database (same logic as ajax_check_promo)
		$slider_id_claim = absint( $_POST['slider_id'] ?? 0 );
		$banner_id_claim = sanitize_text_field( $_POST['banner_id'] ?? '' );
		$pg_active_claim = [];

		if ( $slider_id_claim && $banner_id_claim ) {
			$all_banners = PPS_Post_Type::get_banners( $slider_id_claim );
			foreach ( $all_banners as $b ) {
				if ( (string) ( $b['id'] ?? '' ) === (string) $banner_id_claim ) {
					foreach ( $b['product_groups'] ?? [] as $pgr ) {
						$required = absint( $pgr['required'] ?? 0 );
						$products = array_values( array_filter( array_map( 'absint', (array)( $pgr['products'] ?? [] ) ) ) );
						if ( $required > 0 && ! empty( $products ) ) {
							$pg_active_claim[] = [ 'required' => $required, 'products' => $products ];
						}
					}
					break;
				}
			}
		}

		if ( ! empty( $pg_active_claim ) ) {
			$cart_qtys = [];
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$pid = (int) $cart_item['product_id'];
				$vid = (int) ( $cart_item['variation_id'] ?? 0 );
				$qty = (int) $cart_item['quantity'];
				$cart_qtys[ $pid ] = ( $cart_qtys[ $pid ] ?? 0 ) + $qty;
				if ( $vid && $vid !== $pid ) {
					$cart_qtys[ $vid ] = ( $cart_qtys[ $vid ] ?? 0 ) + $qty;
				}
			}
			foreach ( $pg_active_claim as $pgr ) {
				$qty_in_cart = 0;
				foreach ( $pgr['products'] as $gid ) {
					$qty_in_cart += $cart_qtys[ $gid ] ?? 0;
				}
				if ( $qty_in_cart < $pgr['required'] ) {
					wp_send_json_error( 'Cart requirements not met' );
				}
			}
		}

		// ── % / fixed discount flow (no free gift product selection) ──────────────
		if ( empty( $product_ids ) && ! empty( $banner_product_ids ) ) {
			// Confirm at least one banner product is already in the cart
			$cart_has_banner_product = false;
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				if ( in_array( (int) $cart_item['product_id'], $banner_product_ids, true ) ) {
					$cart_has_banner_product = true;
					break;
				}
			}
			if ( ! $cart_has_banner_product ) {
				wp_send_json_error( 'Add one of the promotion products to your cart first' );
			}

			// Store the banner product IDs in the session so the coupon is restricted
			// to only those products during WooCommerce discount calculation.
			if ( WC()->session ) {
				$session_key = 'pps_restrict_' . md5( strtolower( $coupon_code ) );
				WC()->session->set( $session_key, $banner_product_ids );
			}

			WC()->cart->calculate_totals();

			$fragments = apply_filters( 'woocommerce_add_to_cart_fragments', [] );

			wp_send_json_success( [
				'fragments'  => $fragments,
				'cart_hash'  => WC()->cart->get_cart_hash(),
			] );
		}

		// ── Free gift flow: add selected products to cart at £0 ──────────────────
		$added_names = [];
		foreach ( $product_ids as $i => $product_id ) {
			$qty     = isset( $product_qtys[ $i ] ) ? $product_qtys[ $i ] : 1;
			$product = wc_get_product( $product_id );
			if ( ! $product || ! $product->is_purchasable() ) {
				wp_send_json_error( 'Invalid product: ' . $product_id );
			}
			$cart_item_key = WC()->cart->add_to_cart( $product_id, $qty, 0, [], [ 'pps_free_gift' => true, 'pps_coupon' => $coupon_code ] );
			if ( ! $cart_item_key ) {
				wp_send_json_error( 'Could not add product to cart' );
			}
			$added_names[] = $product->get_name();
		}

		WC()->cart->calculate_totals();

		$fragments = apply_filters( 'woocommerce_add_to_cart_fragments', [] );

		wp_send_json_success( [
			'product_names' => $added_names,
			'fragments'     => $fragments,
			'cart_hash'     => WC()->cart->get_cart_hash(),
		] );
	}
}
