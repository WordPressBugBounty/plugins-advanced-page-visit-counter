<?php
/**
 * Admin REST API for the dashboard, reports and tools.
 *
 * Every route requires the same capability as the plugin's admin menu
 * (filterable with apvc_manage_page_permissions, default manage_options).
 * The admin scripts authenticate with the standard wp_rest nonce.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APVC_Admin_Rest_API {

	/**
	 * Whether the current user may use the plugin's admin screens and API.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( apply_filters( 'apvc_manage_page_permissions', 'manage_options' ) );
	}

	/**
	 * Kept for backwards compatibility with code that called it.
	 *
	 * @return bool
	 */
	public function get_custom_users_data() {
		return self::can_manage();
	}
}
