<?php
/**
 * Admin menu and dashboard page.
 *
 * Every screen is drawn by the admin app (admin/app). Links to the screens of
 * versions before 11.0 (?section=…) are sent on to the matching new screen.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The plugin's admin menu entry and its page.
 */
class APVC_Admin_Menu_Dashboard {

	/**
	 * Old ?section= values and the screen (and tab) each moved to.
	 */
	const OLD_SECTIONS = array(
		'apvc-reports'             => array( 'reports', '' ),
		'apvc-referrers'           => array( 'reports', 'referrers' ),
		'apvc-trending'            => array( 'reports', 'locations' ),
		'apvc-export-data'         => array( 'reports', 'export' ),
		'apvc-export-wizard'       => array( 'reports', 'export' ),
		'apvc-settings'            => array( 'settings', '' ),
		'apvc-shortcodes'          => array( 'counters', '' ),
		'apvc-shortcode-generator' => array( 'counters', 'builder' ),
		'apvc-real-time-stats'     => array( 'realtime', '' ),
		'apvc-smart-campaigns'     => array( 'campaigns', '' ),
		'apvc-campaign-creator'    => array( 'campaigns', '' ),
		'apvc-wc-stats'            => array( 'woocommerce', '' ),
		'apvc-promotion'           => array( 'realtime', '' ),
	);

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'apvc_admin_dashboard_menu_init' ) );
		add_action( 'admin_init', array( $this, 'maybe_force_migration' ) );
		add_action( 'admin_init', array( $this, 'redirect_old_sections' ) );
	}

	/**
	 * The old dashboard section in the URL, or ''.
	 *
	 * @return string
	 */
	public static function current_section() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen switch.
		return isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
	}

	/**
	 * Send links to pre-11.0 screens to the screen that replaced them.
	 */
	public function redirect_old_sections() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect.
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$section = self::current_section();
		if ( APVC_DASHBOARD_PAGE_SLUG !== $page || '' === $section ) {
			return;
		}
		$target = self::OLD_SECTIONS[ $section ] ?? array( 'dashboard', '' );
		wp_safe_redirect( APVC_Admin_App::screen_url( $target[0], $target[1] ) );
		exit;
	}

	/**
	 * Re-show the legacy migration screen (support link: needs a nonce).
	 */
	public function maybe_force_migration() {
		if ( ! isset( $_GET['force_migration'], $_GET['_wpnonce'] ) ) {
			return;
		}
		if ( ! current_user_can( apply_filters( 'apvc_manage_page_permissions', 'manage_options' ) ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'apvc_force_migration' ) ) {
			wp_die( esc_html__( 'The link has expired. Please try again.', 'advanced-page-visit-counter' ), '', array( 'response' => 403 ) );
		}
		update_option( 'apvc_migration_process_bulk_90x', 'not_started' );
		wp_safe_redirect( APVC_DASHBOARD_PAGE_LINK );
		exit;
	}

	public function apvc_admin_dashboard_menu_init() {
		add_menu_page(
			__( 'APVC Dashboard', 'advanced-page-visit-counter' ),
			__( 'APVC Dashboard', 'advanced-page-visit-counter' ),
			apply_filters( 'apvc_manage_page_permissions', 'manage_options' ),
			APVC_DASHBOARD_PAGE_SLUG,
			array( $this, 'apvc_admin_dashboard_page' ),
			'dashicons-chart-area',
			80
		);
	}

	public function apvc_admin_dashboard_page() {
		APVC_Admin_App::render();
	}
}
