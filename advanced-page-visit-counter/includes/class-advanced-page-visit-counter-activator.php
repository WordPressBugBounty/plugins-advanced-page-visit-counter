<?php
/**
 * Fired during plugin activation.
 *
 * @link       https://iamankitpanchal.com
 * @since      1.0.0
 *
 * @package    Advanced_Page_Visit_Counter
 * @subpackage Advanced_Page_Visit_Counter/includes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates the plugin's tables, folders and default settings on activation.
 *
 * The schema lives in APVC_Migration so activation, upgrades and "Start fresh"
 * all use the same definitions.
 *
 * @since      1.0.0
 * @package    Advanced_Page_Visit_Counter
 * @subpackage Advanced_Page_Visit_Counter/includes
 */
class APVC_Activator {

	/**
	 * Run on activation.
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		APVC_Migration::install();

		if ( ! file_exists( APVC_GEO_DB_DIR . '/apvc-location-database.mmdb' ) && ! wp_get_schedule( 'apvc_download_geo_files' ) ) {
			wp_schedule_single_event( time() + 10, 'apvc_download_geo_files' );
		}

		$old_data_table = APVC_Query::get_table_name( APVC_Query::OLD_STATS_TABLE, 'yes' );
		if ( APVC_Migration::is_table_exists( $old_data_table ) && 'completed' !== get_option( 'apvc_migration_process_bulk_90x', true ) ) {
			update_option( 'apvc_migration_process_bulk_90x', 'not_started' );
		}

		update_option( 'apvc_version', ADVANCED_PAGE_VISIT_COUNTER_VERSION, false );
	}

	/**
	 * Kept for backwards compatibility.
	 *
	 * @param string $table_name Full table name.
	 * @return bool True when the table exists.
	 */
	public static function is_table_exists( $table_name ) {
		return APVC_Migration::is_table_exists( $table_name );
	}
}
