<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use GeoIp2\Database\Reader;

/**
 * The admin-specific functionality of the plugin.
 *
 * @link       https://iamankitpanchal.com
 * @since      1.0.0
 *
 * @package    Advanced_Page_Visit_Counter
 * @subpackage Advanced_Page_Visit_Counter/admin
 */

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    Advanced_Page_Visit_Counter
 * @subpackage Advanced_Page_Visit_Counter/admin
 * @author     Page Visit Counter <developer@pagevisitcounter.com>
 */
class Advanced_Page_Visit_Counter_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	public function apvc_download_geo_files() {
		$geo_database = new APVC_Geo_Database();
		$geo_database->maybe_dispatch_download_job();
	}

	public function apvc_filter_connect_message_on_update( $message, $user_first_name, $product_title, $user_login, $site_link, $freemius_link ) {

		// Add the heading HTML.
		$plugin_name = 'Advanced Page Visit Counter';
		/* translators: %s: plugin name. */
		$title       = '<h3>' . esc_html( sprintf( __( 'We hope you love %s', 'advanced-page-visit-counter' ), $plugin_name ) ) . '</h3>';
		$html        = '';
		// Add the introduction HTML.
		$html .= '<p>';
		/* translators: 1: user's first name, 2: plugin name. */
		$html .= esc_html( sprintf( __( 'Hi, %1$s! This is an invitation to help the %2$s community.', 'advanced-page-visit-counter' ), $user_first_name, $plugin_name ) );
		$html .= ' <strong>';
		/* translators: %s: plugin name. */
		$html .= esc_html( sprintf( __( 'If you opt in, some data about your usage of %s will be shared with us', 'advanced-page-visit-counter' ), $plugin_name ) );
		$html .= '</strong> ';
		$html .= esc_html__( 'so we can improve the plugin. We will also share some helpful tips on getting the most out of your site analytics.', 'advanced-page-visit-counter' );
		$html .= '</p>';
		$html .= '<p>';
		/* translators: %s: plugin name. */
		$html .= esc_html( sprintf( __( 'And if you skip this, that is okay! %s will still work just fine.', 'advanced-page-visit-counter' ), $plugin_name ) );
		$html .= '</p>';
		return $title . $html;
	}

	public function plugin_action_links( $plugin_links ) {
		$settings_link = '<a class="calendar-link" href="' . esc_url( APVC_DASHBOARD_PAGE_LINK ) . '">' . esc_html__( 'Dashboard', 'advanced-page-visit-counter' ) . '</a>';
		// Add the link to the start of the array
		\array_unshift( $plugin_links, $settings_link );
		return $plugin_links;
	}

	public function apvc_admin_bar_items( WP_Admin_Bar $wp_admin_bar ) {
		$menu_id = 'advanced-page-visit-counter-admin-bar';
		$page_id = get_the_ID();

		$today     = APVC_Query::get_current_page_today_counts( $page_id );
		$pageTotal = APVC_Query::get_current_page_counts( $page_id );
		$allTime   = APVC_Query::get_total_counts();

		$wp_admin_bar->add_menu(
			array(
				'id'     => $menu_id,
				'parent' => null, // use 'top-secondary' for toggle menu position.
				'href'   => admin_url( 'admin.php?page=advanced-page-visit-counter-dashboard' ),
				'title'  => __( 'APVC: ', 'advanced-page-visit-counter' ) . $today . __( ' Views', 'advanced-page-visit-counter' ),
			)
		);

		$node = '<span class="ad_left">' . __( 'Page Today: ', 'advanced-page-visit-counter' ) . '</span><span style="float: right; font-weight: bold;">' . $today . '</span><br />';
		$node .= '<span class="ad_left">' . __( 'Page Total: ', 'advanced-page-visit-counter' ) . '</span><span style="float: right; font-weight: bold;">' . $pageTotal . '</span><br />';
		$node .= '<span class="ad_left">' . __( 'Total Views ', 'advanced-page-visit-counter' ) . '</span><span style="float: right; font-weight: bold;">' . $allTime . '</span>';
		$wp_admin_bar->add_menu(
			array(
				'parent' => $menu_id,
				'title'  => $node,
				'id'     => 'new-order-notification-disable',
			)
		);
	}

	public function custom_cron_schedule( $schedules ) {
		$schedules['every_two_weeks'] = array(
			'interval' => 2 * WEEK_IN_SECONDS,
			'display'  => __( 'Every Two Weeks', 'advanced-page-visit-counter' ),
		);
		return $schedules;
	}

	public function apvc_two_weeks_geo_data_update() {
		$geo_database = new APVC_Geo_Database();
		$geo_database->maybe_dispatch_download_job();
	}

	public function apvc_after_plugin_update_function() {
	}



}
