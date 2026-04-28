<?php
/**
 * Registers the pps_slider Custom Post Type and all related data helpers.
 *
 * Each slider post stores its banners as post-meta (JSON array).
 * Banner shape:
 * {
 *   id:        string  (unique UUID),
 *   image_id:  int,
 *   image_url: string,
 *   title:     string,
 *   subtitle:  string,
 *   products:  int[],
 *   roles:     string[]  (empty = visible to everyone),
 *   order:     int
 * }
 */

defined( 'ABSPATH' ) || exit;

class PPS_Post_Type {

	const CPT = 'pps_slider';
	const META_KEY = '_pps_banners';

	public function __construct() {
		add_action( 'init', [ $this, 'register_cpt' ] );
	}

	// ── CPT ──────────────────────────────────────────────────────────────────

	public function register_cpt() {
		register_post_type( self::CPT, [
			'labels'              => [
				'name'          => __( 'Promo Sliders', 'promo-page-slider' ),
				'singular_name' => __( 'Promo Slider',  'promo-page-slider' ),
				'add_new'       => __( 'Add New Slider', 'promo-page-slider' ),
			],
			'public'              => false,
			'show_ui'             => false,   // we manage our own pages
			'show_in_menu'        => false,
			'show_in_rest'        => false,
			'supports'            => [ 'title' ],
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		] );
	}

	// ── Data helpers ─────────────────────────────────────────────────────────

	/**
	 * Get all sliders as WP_Post array.
	 */
	public static function get_all() {
		return get_posts( [
			'post_type'      => self::CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		] );
	}

	/**
	 * Create a new slider post; returns post ID or WP_Error.
	 */
	public static function create( $title ) {
		return wp_insert_post( [
			'post_type'   => self::CPT,
			'post_status' => 'publish',
			'post_title'  => sanitize_text_field( $title ),
		] );
	}

	/**
	 * Update slider title.
	 */
	public static function update_title( $post_id, $title ) {
		wp_update_post( [
			'ID'         => absint( $post_id ),
			'post_title' => sanitize_text_field( $title ),
		] );
	}

	/**
	 * Delete slider (and all its meta).
	 */
	public static function delete( $post_id ) {
		wp_delete_post( absint( $post_id ), true );
	}

	/**
	 * Get banners for a slider.
	 */
	public static function get_banners( $post_id ) {
		$raw = get_post_meta( absint( $post_id ), self::META_KEY, true );
		if ( empty( $raw ) ) {
			return [];
		}
		$banners = json_decode( $raw, true );
		if ( ! is_array( $banners ) ) {
			return [];
		}
		// Sort by order field
		usort( $banners, fn( $a, $b ) => ( $a['order'] ?? 0 ) - ( $b['order'] ?? 0 ) );
		return $banners;
	}

	/**
	 * Save banners (replaces all existing).
	 * Sanitises each banner before saving.
	 */
	public static function save_banners( $post_id, array $banners ) {
		$clean = [];
		foreach ( $banners as $i => $banner ) {
			$products = array_filter( array_map( 'absint', (array) ( $banner['products'] ?? [] ) ) );
			$roles    = array_filter( array_map( 'sanitize_key', (array) ( $banner['roles'] ?? [] ) ) );

			$clean[] = [
				'id'                 => sanitize_key( $banner['id'] ?? wp_generate_uuid4() ),
				'image_id'           => absint( $banner['image_id'] ?? 0 ),
				'image_url'          => esc_url_raw( $banner['image_url'] ?? '' ),
				'title'              => sanitize_text_field( $banner['title'] ?? '' ),
				'subtitle'           => sanitize_text_field( $banner['subtitle'] ?? '' ),
				'products'           => array_values( $products ),
				'roles'              => array_values( $roles ),
				'schedule_start'     => sanitize_text_field( $banner['schedule_start'] ?? '' ),
				'schedule_end'       => sanitize_text_field( $banner['schedule_end']   ?? '' ),
				'promo_coupon'       => sanitize_text_field( $banner['promo_coupon']   ?? '' ),
				'product_groups'     => self::sanitize_product_groups( $banner['product_groups'] ?? [] ),
				'free_gift_groups'   => self::sanitize_free_gift_groups( $banner['free_gift_groups'] ?? [] ),
				'order'              => $i,
			];
		}
		update_post_meta( absint( $post_id ), self::META_KEY, wp_json_encode( $clean ) );
	}

	/**
	 * Filter banners visible to the current user (by role).
	 */
	public static function filter_banners_for_user( array $banners ) {
		if ( current_user_can( 'administrator' ) ) {
			return $banners; // Admins always see all
		}

		$user  = wp_get_current_user();
		$roles = (array) $user->roles;

		return array_values( array_filter( $banners, function ( $banner ) use ( $roles ) {
			// Empty roles array = public (all users)
			if ( empty( $banner['roles'] ) ) {
				return true;
			}
			// Check intersection
			return ! empty( array_intersect( $roles, $banner['roles'] ) );
		} ) );
	}

	/**
	 * Filter banners visible based on schedule (start/end dates).
	 * Admins bypass schedule filtering.
	 */
	public static function filter_banners_by_schedule( array $banners ) {
		if ( current_user_can( 'administrator' ) ) {
			return $banners; // Admins always see all banners regardless of schedule
		}
		$now = current_time( 'timestamp' );
		return array_values( array_filter( $banners, function ( $banner ) use ( $now ) {
			$start = $banner['schedule_start'] ?? '';
			$end   = $banner['schedule_end']   ?? '';
			if ( $start !== '' && strtotime( $start ) > $now ) return false;
			if ( $end   !== '' && strtotime( $end )   < $now ) return false;
			return true;
		} ) );
	}

	/**
	 * Sanitise and normalise free gift groups.
	 * Each group: { id, name, pick, products[] }
	 */
	private static function sanitize_free_gift_groups( $groups ) {
		if ( ! is_array( $groups ) ) return [];
		$clean = [];
		foreach ( $groups as $group ) {
			if ( ! is_array( $group ) ) continue;
			$products = array_values( array_filter( array_map( 'absint', (array)( $group['products'] ?? [] ) ) ) );
			if ( empty( $products ) ) continue;
			$clean[] = [
				'id'       => sanitize_key( $group['id'] ?? wp_generate_uuid4() ),
				'name'     => sanitize_text_field( $group['name'] ?? '' ),
				'pick'     => max( 1, absint( $group['pick'] ?? 1 ) ),
				'products' => $products,
			];
		}
		return $clean;
	}

	/**
	 * Sanitise and normalise product (buy) groups.
	 * Each group: { id, name, required, products[] }
	 * 'required' = min number of these products that must be in the cart for promo eligibility.
	 */
	private static function sanitize_product_groups( $groups ) {
		if ( ! is_array( $groups ) ) return [];
		$clean = [];
		foreach ( $groups as $group ) {
			if ( ! is_array( $group ) ) continue;
			$products = array_values( array_filter( array_map( 'absint', (array)( $group['products'] ?? [] ) ) ) );
			$clean[] = [
				'id'       => sanitize_key( $group['id'] ?? wp_generate_uuid4() ),
				'name'     => sanitize_text_field( $group['name'] ?? '' ),
				'required' => absint( $group['required'] ?? 0 ),
				'products' => $products,
			];
		}
		return $clean;
	}

	/**
	 * Get all WordPress roles as [ slug => label ] map.
	 */
	public static function get_all_roles() {
		global $wp_roles;
		$roles = [];
		foreach ( $wp_roles->roles as $slug => $data ) {
			$roles[ $slug ] = $data['name'];
		}
		return $roles;
	}
}
