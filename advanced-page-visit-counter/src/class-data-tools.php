<?php
/**
 * Scheduled jobs, data retention, privacy policy text and uninstall cleanup.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the plugin's own data in check: how long it is kept, what the
 * privacy policy says about it, and removing it when the site owner asks.
 */
class APVC_Data_Tools {

	/**
	 * Option holding the data settings.
	 */
	const OPTION = 'apvc_data_settings';

	/**
	 * Daily cleanup hook.
	 */
	const CLEANUP_HOOK = 'apvc_daily_cleanup';

	/**
	 * Rows deleted per query, and queries per cleanup run.
	 */
	const BATCH_SIZE  = 5000;
	const MAX_BATCHES = 20;

	/**
	 * Hourly jobs that rebuild the cached dashboard lists.
	 *
	 * @var string[]
	 */
	const REFRESH_HOOKS = array(
		'apvc_refresh_pages_widget',
		'apvc_refresh_posts_widget',
		'apvc_refresh_countries_widget',
		'apvc_refresh_states_widget',
		'apvc_refresh_cities_widget',
		'apvc_refresh_devices_widget',
		'apvc_refresh_devices_os_widget',
		'apvc_refresh_browsers_widget',
		'apvc_refresh_refer_trending_ref_widget',
		'apvc_refresh_refer_trending_ref_list_widget',
	);

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'schedule_events' ) );
		add_action( self::CLEANUP_HOOK, array( __CLASS__, 'delete_expired_data' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
		// Versions before 10.0.0 used Action Scheduler. When another plugin still
		// loads it, drop the old jobs so they do not run next to the WP-Cron ones.
		add_action( 'action_scheduler_init', array( __CLASS__, 'clear_action_scheduler_jobs' ) );
	}

	/**
	 * Saved data settings, with defaults.
	 *
	 * @return array{retention_months:int,delete_on_uninstall:string}
	 */
	public static function get_settings() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array(
			'retention_months'    => isset( $saved['retention_months'] ) ? absint( $saved['retention_months'] ) : 0,
			'delete_on_uninstall' => ( isset( $saved['delete_on_uninstall'] ) && 'on' === $saved['delete_on_uninstall'] ) ? 'on' : '',
		);
	}

	/**
	 * Retention choices in months. 0 keeps everything.
	 *
	 * @return int[]
	 */
	public static function retention_choices() {
		return array( 0, 3, 6, 12, 24, 36 );
	}

	/**
	 * Save the data settings.
	 *
	 * @param int    $retention_months    Months to keep views, 0 for always.
	 * @param string $delete_on_uninstall 'on' to delete everything on uninstall.
	 */
	public static function save_settings( $retention_months, $delete_on_uninstall ) {
		$retention_months = absint( $retention_months );
		if ( ! in_array( $retention_months, self::retention_choices(), true ) ) {
			$retention_months = 0;
		}
		update_option(
			self::OPTION,
			array(
				'retention_months'    => $retention_months,
				'delete_on_uninstall' => ( 'on' === $delete_on_uninstall ) ? 'on' : '',
			)
		);
	}

	/**
	 * Make sure every recurring job is scheduled once.
	 */
	public static function schedule_events() {
		foreach ( self::REFRESH_HOOKS as $index => $hook ) {
			if ( ! wp_next_scheduled( $hook ) ) {
				// Spread the first runs out so they do not all land on one request.
				wp_schedule_event( time() + 5 * ( $index + 1 ), 'hourly', $hook );
			}
		}
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
		}
		if ( ! wp_next_scheduled( 'apvc_two_weeks_geo_data_update' ) ) {
			wp_schedule_event( time(), 'every_two_weeks', 'apvc_two_weeks_geo_data_update' );
		}
	}

	/**
	 * Remove every scheduled job of the plugin.
	 */
	public static function unschedule_events() {
		$hooks   = self::REFRESH_HOOKS;
		$hooks[] = self::CLEANUP_HOOK;
		$hooks[] = 'apvc_two_weeks_geo_data_update';
		$hooks[] = 'apvc_download_geo_files';
		$hooks[] = 'apvc_email_reports_tick';
		$hooks[] = APVC_Migration::PAGE_COLUMN_HOOK;
		foreach ( $hooks as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}
		wp_unschedule_hook( 'apvc_export_data_cron' );
	}

	/**
	 * Cancel the Action Scheduler jobs left by older versions, once.
	 */
	public static function clear_action_scheduler_jobs() {
		if ( 'done' === get_option( 'apvc_action_scheduler_cleared' ) || ! function_exists( 'as_unschedule_all_actions' ) ) {
			return;
		}
		foreach ( self::REFRESH_HOOKS as $hook ) {
			as_unschedule_all_actions( $hook );
		}
		as_unschedule_all_actions( 'apvc_export_data_cron' );
		update_option( 'apvc_action_scheduler_cleared', 'done', false );
	}

	/**
	 * Delete views and sessions older than the retention period.
	 *
	 * Runs from the daily cleanup job. Deletes in batches so a large backlog
	 * is cleared over a few days instead of in one long query.
	 *
	 * @return int Rows deleted.
	 */
	public static function delete_expired_data() {
		global $wpdb;

		$settings = self::get_settings();
		if ( $settings['retention_months'] < 1 ) {
			return 0;
		}

		// Views and sessions are stored in UTC.
		$cutoff   = ( new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) )->modify( '-' . $settings['retention_months'] . ' months' )->format( 'Y-m-d H:i:s' );
		$views    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$deleted  = 0;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Bulk delete of the plugin's own tables.
		for ( $i = 0; $i < self::MAX_BATCHES; $i++ ) {
			$rows = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE viewed_at < %s LIMIT %d', $views, $cutoff, self::BATCH_SIZE ) );
			$deleted += $rows;
			if ( $rows < self::BATCH_SIZE ) {
				break;
			}
		}
		for ( $i = 0; $i < self::MAX_BATCHES; $i++ ) {
			$rows = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s LIMIT %d', $sessions, $cutoff, self::BATCH_SIZE ) );
			$deleted += $rows;
			if ( $rows < self::BATCH_SIZE ) {
				break;
			}
		}
		// phpcs:enable

		/**
		 * Fires after expired views and visits are deleted, so related data can go too.
		 *
		 * @param string $cutoff Oldest kept time, Y-m-d H:i:s in UTC.
		 */
		do_action( 'apvc_delete_expired_data', $cutoff );

		if ( $deleted > 0 ) {
			self::delete_transients();
		}
		return $deleted;
	}

	/**
	 * Suggested text for the site's privacy policy.
	 */
	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$settings = self::get_settings();
		$kept     = $settings['retention_months'] > 0
			/* translators: %d: number of months. */
			? sprintf( _n( 'Visit records are deleted after %d month.', 'Visit records are deleted after %d months.', $settings['retention_months'], 'advanced-page-visit-counter' ), $settings['retention_months'] )
			: __( 'Visit records are kept until the site owner deletes them.', 'advanced-page-visit-counter' );

		$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'Advanced Page Visit Counter counts page views and stores them in this site\'s own database. Nothing is sent to the plugin author. Edit the text below to match your settings.', 'advanced-page-visit-counter' ) . '</p>';
		$content .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'advanced-page-visit-counter' ) . ' </strong>';
		$content .= esc_html__( 'When you visit a page, this site records the page, the time, the referring site, your device type, operating system and browser, and your approximate location (country, region and city). Your IP address is used to work out the location and is not stored; instead a one-way code made from it identifies repeat visits. No cookies are set for this.', 'advanced-page-visit-counter' ) . ' ';
		$content .= esc_html( $kept ) . '</p>';

		wp_add_privacy_policy_content( 'Advanced Page Visit Counter', wp_kses_post( wpautop( $content, false ) ) );
	}

	/**
	 * Delete the plugin's cached lists.
	 */
	private static function delete_transients() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing the plugin's own transients.
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( '_transient_apvc_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_apvc_' ) . '%'
			)
		);
		wp_cache_delete( 'alloptions', 'options' );
	}

	/**
	 * Uninstall: delete everything the plugin stored, but only on sites where
	 * the owner turned on "Delete all data when the plugin is deleted".
	 *
	 * Runs from Freemius' after_uninstall action, which replaces uninstall.php.
	 */
	public static function uninstall() {
		if ( is_multisite() ) {
			$site_ids = get_sites(
				array(
					'fields' => 'ids',
					'number' => 0,
				)
			);
			foreach ( $site_ids as $site_id ) {
				switch_to_blog( $site_id );
				self::uninstall_site();
				restore_current_blog();
			}
			return;
		}
		self::uninstall_site();
	}

	/**
	 * Uninstall cleanup for the current site.
	 */
	private static function uninstall_site() {
		global $wpdb;

		self::unschedule_events();

		$settings = self::get_settings();
		if ( 'on' !== $settings['delete_on_uninstall'] ) {
			return;
		}

		$tables = array(
			APVC_Query::CAMPAIGN_URLS,
			APVC_Query::CAMPAIGNS,
			APVC_Query::REFERRER_TYPES,
			APVC_Query::REFERRERS,
			APVC_Query::VIEWS_DATA,
			APVC_Query::VIEWS,
			APVC_Query::VISITORS,
			APVC_Query::SESSIONS,
			APVC_Query::WC_ORDERS,
			APVC_Query::SHORTCODES,
			APVC_Query::EXPORTED_DATA,
			APVC_Query::SMART_NOTIFICATIONS,
			APVC_Query::CITIES,
			APVC_Query::COUNTRIES,
			APVC_Query::STATES,
			// Pro tables (link clicks, engagement, goals); dropped even if Pro is no longer active.
			APVC_Query::LINK_CLICKS,
			APVC_Query::ENGAGEMENT,
			APVC_Query::GOALS,
		);

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own tables and options on uninstall.
		foreach ( $tables as $table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', APVC_Query::get_table_name( $table ) ) );
		}
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', APVC_Query::get_table_name( APVC_Query::OLD_STATS_TABLE, 'yes' ) ) );

		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( 'apvc_' ) . '%',
				$wpdb->esc_like( '_transient_apvc_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_apvc_' ) . '%'
			)
		);
		// phpcs:enable
		wp_cache_delete( 'alloptions', 'options' );

		// Exported CSV files and the downloaded location database.
		self::delete_folder( 'apvc_export' );
		self::delete_folder( 'apvc_geo_db' );
	}

	/**
	 * Delete one of the plugin's upload folders.
	 *
	 * @param string $name Folder name inside this site's uploads folder.
	 */
	private static function delete_folder( $name ) {
		$uploads = wp_get_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . $name;
		if ( empty( $uploads['basedir'] ) || ! is_dir( $dir ) ) {
			return;
		}

		global $wp_filesystem;
		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
		}
		if ( $wp_filesystem ) {
			$wp_filesystem->delete( $dir, true, 'd' );
		}
	}
}
