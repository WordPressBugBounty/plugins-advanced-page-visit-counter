<?php
/**
 * Loads the 11.0 admin app (React, built with @wordpress/scripts).
 *
 * The source is in admin/app/, the built files in admin/build/. Every screen
 * of the plugin's admin page is drawn by the app; ?screen= picks which one.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin app loader.
 */
class APVC_Admin_App {

	const HANDLE = 'apvc-admin-app';

	/**
	 * Screens of the app.
	 */
	const SCREENS = array( 'dashboard', 'reports', 'realtime', 'campaigns', 'woocommerce', 'counters', 'settings' );

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Whether the built files exist.
	 *
	 * @return bool
	 */
	public static function is_built() {
		return file_exists( APVC_PLUGIN_DIR . 'admin/build/index.asset.php' );
	}

	/**
	 * Whether the current admin request is the plugin's page.
	 *
	 * @return bool
	 */
	public static function is_app_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which screen to draw.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		return APVC_DASHBOARD_PAGE_SLUG === $page && self::is_built();
	}

	/**
	 * The screen asked for in the URL.
	 *
	 * @return string
	 */
	public static function current_screen() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides which screen to draw.
		$screen = isset( $_GET['screen'] ) ? sanitize_key( wp_unslash( $_GET['screen'] ) ) : 'dashboard';
		if ( 'woocommerce' === $screen && ! class_exists( 'WooCommerce' ) ) {
			return 'dashboard';
		}
		return in_array( $screen, self::SCREENS, true ) ? $screen : 'dashboard';
	}

	/**
	 * Link to a screen, and optionally a tab on it.
	 *
	 * @param string $screen Screen id.
	 * @param string $tab    Tab id.
	 * @return string
	 */
	public static function screen_url( $screen, $tab = '' ) {
		$args = array( 'page' => APVC_DASHBOARD_PAGE_SLUG );
		if ( 'dashboard' !== $screen ) {
			$args['screen'] = $screen;
		}
		if ( '' !== $tab ) {
			$args['tab'] = $tab;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Whether a pre-9.0 install still has to be moved over.
	 *
	 * @return bool
	 */
	private static function needs_legacy_step() {
		$migration = get_option( 'apvc_migration_process_bulk_90x' );
		return 'not_started' === $migration || 'in_progress' === $migration;
	}

	/**
	 * Screens in the app's menu. Pro screens are listed for everyone; without
	 * Pro they explain the feature instead.
	 *
	 * @return array[]
	 */
	private static function nav_items() {
		$items = array(
			array(
				'id'    => 'dashboard',
				'label' => __( 'Dashboard', 'advanced-page-visit-counter' ),
			),
			array(
				'id'    => 'reports',
				'label' => __( 'Reports', 'advanced-page-visit-counter' ),
			),
			array(
				'id'    => 'realtime',
				'label' => __( 'Real-time', 'advanced-page-visit-counter' ),
				'pro'   => true,
			),
			array(
				'id'    => 'campaigns',
				'label' => __( 'Campaigns', 'advanced-page-visit-counter' ),
				'pro'   => true,
			),
		);
		if ( class_exists( 'WooCommerce' ) ) {
			$items[] = array(
				'id'    => 'woocommerce',
				'label' => __( 'WooCommerce', 'advanced-page-visit-counter' ),
				'pro'   => true,
			);
		}
		$items[] = array(
			'id'    => 'counters',
			'label' => __( 'Counters & Blocks', 'advanced-page-visit-counter' ),
		);
		$items[] = array(
			'id'    => 'settings',
			'label' => __( 'Settings', 'advanced-page-visit-counter' ),
		);

		foreach ( $items as &$item ) {
			$item['url'] = self::screen_url( $item['id'] );
			$item['pro'] = ! empty( $item['pro'] );
		}
		return $items;
	}

	/**
	 * Enqueue the app on its screens.
	 */
	public static function enqueue() {
		if ( ! self::is_app_screen() ) {
			return;
		}

		$asset = include APVC_PLUGIN_DIR . 'admin/build/index.asset.php';
		$url   = plugin_dir_url( APVC_PLUGIN_DIR . 'advanced-page-visit-counter.php' ) . 'admin/build/';

		/**
		 * Filters the scripts the admin app waits for, so add-ons can load first
		 * and register their screens with wp.hooks.
		 *
		 * @param string[] $dependencies Script handles.
		 */
		$dependencies = apply_filters( 'apvc_admin_app_dependencies', $asset['dependencies'] );
		wp_enqueue_script( self::HANDLE, $url . 'index.js', $dependencies, $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'advanced-page-visit-counter', APVC_PLUGIN_DIR . 'languages' );

		wp_enqueue_style( 'wp-components' );
		if ( file_exists( APVC_PLUGIN_DIR . 'admin/build/style-index.css' ) ) {
			wp_enqueue_style( self::HANDLE, $url . 'style-index.css', array( 'wp-components' ), $asset['version'] );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		}

		$premium  = apvc_fs()->can_use_premium_code();
		$settings = array(
			'version'      => ADVANCED_PAGE_VISIT_COUNTER_VERSION,
			'logoUrl'      => plugin_dir_url( APVC_PLUGIN_DIR . 'advanced-page-visit-counter.php' ) . 'admin/images/apvc-logo.svg',
			'namespace'    => 'apvc/' . APVC_REST_VERSION,
			'locale'       => str_replace( '_', '-', get_user_locale() ),
			'today'        => wp_date( 'Y-m-d' ),
			'weekStartsOn' => (int) get_option( 'start_of_week', 1 ),
			'screen'       => self::current_screen(),
			'nav'          => self::nav_items(),
			'isPremium'    => $premium,
			'upgradeUrl'   => $premium ? '' : apvc_fs()->get_upgrade_url(),
			'geoMissing'   => ! file_exists( APVC_GEO_DB_FILE ),
			'legacy'       => self::needs_legacy_step() ? array(
				'oldTables' => APVC_Migration::is_table_exists( APVC_Query::get_table_name( APVC_Query::OLD_STATS_TABLE, 'yes' ) ),
			) : null,
			'reportsUrl'   => self::screen_url( 'reports' ),
			'settingsUrl'  => self::screen_url( 'settings' ),
			'countersUrl'  => self::screen_url( 'counters' ),
			'homeUrl'      => home_url( '/' ),
			'userId'       => get_current_user_id(),
		);
		wp_add_inline_script( self::HANDLE, 'window.apvcAdmin = ' . wp_json_encode( $settings ) . ';', 'before' );
	}

	/**
	 * Draw the app's root element.
	 */
	public static function render() {
		if ( ! self::is_built() ) {
			echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'The plugin files are incomplete. Please reinstall Advanced Page Visit Counter.', 'advanced-page-visit-counter' ) . '</p></div></div>';
			return;
		}
		echo '<div class="wrap apvc-app-wrap"><div id="apvc-admin-app"></div><noscript>' . esc_html__( 'The Visit Counter screens need JavaScript.', 'advanced-page-visit-counter' ) . '</noscript></div>';
	}
}
