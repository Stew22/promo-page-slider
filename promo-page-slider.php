<?php
/**
 * Plugin Name: Promo Page Slider
 * Plugin URI:  #
 * Description: Beautiful vertical promo banner sliders (1080×1350) with linked WooCommerce product grids, role-based visibility, and an easy setup wizard. Embed anywhere with [promo_slider id="X"].
 * Version:     1.0.0
 * Author:      Your Studio
 * Text Domain: promo-page-slider
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 8.9
 */

defined( 'ABSPATH' ) || exit;

// ─── Constants ────────────────────────────────────────────────────────────────
define( 'PPS_VERSION',     '1.0.0' );
define( 'PPS_FILE',        __FILE__ );
define( 'PPS_DIR',         plugin_dir_path( __FILE__ ) );
define( 'PPS_URL',         plugin_dir_url( __FILE__ ) );
define( 'PPS_ASSETS_URL',  PPS_URL . 'public/' );
define( 'PPS_ADMIN_URL',   PPS_URL . 'admin/' );

// ─── Autoloader ───────────────────────────────────────────────────────────────
spl_autoload_register( function ( $class ) {
	if ( strpos( $class, 'PPS_' ) !== 0 ) {
		return;
	}
	$file = PPS_DIR . 'includes/class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';
	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

// ─── Boot ─────────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', 'pps_boot' );

function pps_boot() {
	// WooCommerce guard
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error is-dismissible"><p>'
				. esc_html__( 'Promo Page Slider requires WooCommerce to be installed and active.', 'promo-page-slider' )
				. '</p></div>';
		} );
		return;
	}

	load_plugin_textdomain( 'promo-page-slider', false, dirname( plugin_basename( PPS_FILE ) ) . '/languages' );

	new PPS_Post_Type();
	new PPS_Admin();
	new PPS_Shortcode();
}

// ─── Activation / Deactivation ────────────────────────────────────────────────
register_activation_hook( PPS_FILE, 'pps_activate' );
register_deactivation_hook( PPS_FILE, 'pps_deactivate' );

function pps_activate() {
	add_option( 'pps_wizard_completed', 0 );
	add_option( 'pps_version', PPS_VERSION );
	flush_rewrite_rules();
}

function pps_deactivate() {
	flush_rewrite_rules();
}
