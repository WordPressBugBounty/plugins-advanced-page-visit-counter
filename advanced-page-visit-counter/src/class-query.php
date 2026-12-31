<?php
/**
 * Database queries for Advanced Page Visit Counter.
 *
 * Every query runs against the plugin's own analytics tables, which have no
 * WordPress API, so direct database calls are expected here. All values go
 * through $wpdb->prepare(); table names use the %i identifier placeholder.
 *
 * @package Advanced_Page_Visit_Counter
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom analytics tables; results are cached by the callers (transients) where it matters.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class APVC_Query {

	const CAMPAIGN_URLS       = 'campaign_urls';
	const CAMPAIGNS           = 'campaigns';
	const REFERRER_TYPES      = 'referrer_types';
	const REFERRERS           = 'referrers';
	const VIEWS_DATA          = 'views_data';
	const VIEWS               = 'page_views';
	const VISITORS            = 'users';
	const SESSIONS            = 'user_sessions';
	const WC_ORDERS           = 'ecommerce_orders';
	const SHORTCODES          = 'shortcodes';
	const EXPORTED_DATA       = 'exported_data';
	const SMART_NOTIFICATIONS = 'smart_notifications';
	const OLD_STATS_TABLE     = 'avc_page_visit_history';
	const CITIES              = 'cities';
	const COUNTRIES           = 'countries';
	const STATES              = 'states';
	// Pro tables, named here so uninstall can drop them in the free build too.
	const LINK_CLICKS = 'link_clicks';
	const ENGAGEMENT  = 'engagement';
	const GOALS       = 'goals';

	public function __construct() {}

	/**
	 * Full table name for one of the class constants, or null for anything else.
	 *
	 * @param string $name   One of the table constants.
	 * @param string $legacy 'yes' for the pre-9.0 table names without the apvc_ prefix.
	 * @return string|null
	 */
	public static function get_table_name( string $name, string $legacy = 'no' ) {
		global $wpdb;
		$reflection = new \ReflectionClass( static::class );
		$constants  = $reflection->getConstants();

		if ( ! in_array( $name, $constants, true ) ) {
			return null;
		}
		return ( 'yes' === $legacy ) ? $wpdb->prefix . $name : $wpdb->prefix . 'apvc_' . $name;
	}

	/**
	 * The site's UTC offset as +HH:MM, for CONVERT_TZ().
	 *
	 * @return string
	 */
	public static function get_site_utc_offset() {
		$seconds = wp_timezone()->getOffset( new \DateTime( 'now', new \DateTimeZone( 'UTC' ) ) );
		$sign    = ( $seconds < 0 ) ? '-' : '+';
		$seconds = abs( $seconds );
		return sprintf( '%s%02d:%02d', $sign, floor( $seconds / 3600 ), floor( ( $seconds % 3600 ) / 60 ) );
	}

	public static function create_country( $user_data = array() ) {
		global $wpdb;
		$table = self::get_table_name( self::COUNTRIES );

		$existing = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT country_id FROM %i WHERE country_code = %s AND country = %s AND continent = %s',
				$table,
				$user_data['country_code'],
				$user_data['country'],
				$user_data['continent']
			)
		);
		if ( ! empty( $existing ) ) {
			return $existing;
		}

		$wpdb->insert(
			$table,
			array(
				// Strings, never NULL: the lookup above compares with '' when the location is unknown.
				'country_code' => (string) $user_data['country_code'],
				'country'      => (string) $user_data['country'],
				'continent'    => (string) $user_data['continent'],
			),
			array( '%s', '%s', '%s' )
		);
		return $wpdb->insert_id;
	}

	public static function create_city( $user_data = array() ) {
		global $wpdb;
		$table = self::get_table_name( self::CITIES );

		$existing = $wpdb->get_var(
			$wpdb->prepare( 'SELECT city_id FROM %i WHERE city = %s', $table, $user_data['city'] )
		);
		if ( ! empty( $existing ) ) {
			return $existing;
		}

		$wpdb->insert(
			$table,
			array(
				'country_id' => $user_data['country_id'],
				'city'       => (string) $user_data['city'],
			),
			array( '%d', '%s' )
		);
		return $wpdb->insert_id;
	}

	public static function create_state( $user_data = array() ) {
		global $wpdb;
		$table = self::get_table_name( self::STATES );

		$existing = $wpdb->get_var(
			$wpdb->prepare( 'SELECT state_id FROM %i WHERE state_name = %s', $table, $user_data['state_name'] )
		);
		if ( ! empty( $existing ) ) {
			return $existing;
		}

		$wpdb->insert(
			$table,
			array(
				'country_id' => $user_data['country_id'],
				'state_name' => (string) $user_data['state_name'],
			),
			array( '%d', '%s' )
		);
		return $wpdb->insert_id;
	}

	public static function create_visitor( $user_data = array() ) {
		if ( ! is_array( $user_data ) ) {
			return;
		}

		global $wpdb;
		$table = self::get_table_name( self::VISITORS );

		$existing_count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE visitor_id = %s AND country_code = %s AND city = %s AND subdivision = %s AND country = %s AND continent = %s AND site_id = %d',
				$table,
				$user_data['visitor_id'],
				$user_data['country_code'],
				$user_data['city'],
				$user_data['subdivision'],
				$user_data['country'],
				$user_data['continent'],
				$user_data['site_id']
			)
		);
		if ( $existing_count > 0 ) {
			return;
		}

		$wpdb->insert(
			$table,
			array(
				'visitor_id'   => $user_data['visitor_id'],
				// Strings, never NULL: the lookup above compares with '' when the location is unknown.
				'country_code' => (string) $user_data['country_code'],
				'city'         => $user_data['city'],
				'subdivision'  => $user_data['subdivision'],
				'country'      => (string) $user_data['country'],
				'continent'    => (string) $user_data['continent'],
				'site_id'      => $user_data['site_id'],
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d' )
		);
		return $wpdb->insert_id;
	}

	/**
	 * The visitor's most recent session ID from the last 30 minutes.
	 *
	 * @param string $visitor_id Visitor identifier.
	 * @return string|null
	 */
	public static function get_current_user_session( $visitor_id ) {
		if ( is_null( $visitor_id ) ) {
			return null;
		}

		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare(
				'SELECT user_session_id FROM %i WHERE visitor_id = %s AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE) ORDER BY created_at DESC LIMIT 1',
				self::get_table_name( self::SESSIONS ),
				$visitor_id
			)
		);
	}

	/**
	 * Create a user session row.
	 *
	 * @param array $args Session fields.
	 * @return int The new session ID.
	 */
	public static function create_user_session( $args ) {
		global $wpdb;
		$wpdb->insert(
			self::get_table_name( self::SESSIONS ),
			array(
				'visitor_id'         => $args['visitor_id'],
				'referrer_id'        => $args['referrer_id'],
				'campaign_id'        => $args['campaign_id'],
				'created_at'         => $args['created_at'],
				'device_type'        => $args['device_type'],
				'device_os'          => $args['device_os'],
				'device_browser'     => $args['device_browser'],
				'device_browser_ver' => $args['device_browser_ver'],
				'city_id'            => $args['city_id'],
				'state_id'           => $args['state_id'],
				'country_id'         => $args['country_id'],
				'site_id'            => $args['site_id'],
				'session_ended_at'   => $args['ended_at'],
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s' )
		);
		return $wpdb->insert_id;
	}

	public static function get_view_count( $post_id ) {
		if ( is_null( $post_id ) ) {
			return 0;
		}

		global $wpdb;
		$count = $wpdb->get_var(
			$wpdb->prepare( 'SELECT views FROM %i WHERE singular_id = %d', self::get_table_name( self::VIEWS_DATA ), $post_id )
		);
		return $count ? $count : 0;
	}

	public static function create_referrer( $domain_name ) {
		if ( is_null( $domain_name ) ) {
			return null;
		}

		global $wpdb;
		$wpdb->insert( self::get_table_name( self::REFERRERS ), array( 'domain_name' => $domain_name ), array( '%s' ) );
		return $wpdb->insert_id;
	}

	public static function get_referrer( $domain_name ) {
		if ( is_null( $domain_name ) ) {
			return;
		}

		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT id FROM %i WHERE domain_name = %s LIMIT 1', self::get_table_name( self::REFERRERS ), $domain_name )
		);
	}

	public static function create_view( $args ) {
		if ( is_null( $args ) ) {
			return;
		}

		global $wpdb;
		$views_table      = self::get_table_name( self::VIEWS );
		$views_data_table = self::get_table_name( self::VIEWS_DATA );

		$wpdb->insert(
			$views_table,
			array(
				'page_id'         => $args['page_id'],
				'viewed_at'       => $args['viewed_at'],
				'page'            => $args['page'],
				'user_session_id' => $args['user_session_id'],
			),
			array( '%s', '%s', '%s', '%s' )
		);
		$view_id = $wpdb->insert_id;

		$count = $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE page_id = %d', $views_table, $args['page_id'] )
		);
		$wpdb->update(
			$views_data_table,
			array( 'views' => absint( $count ) ),
			array( 'singular_id' => $args['page_id'] ),
			array( '%d' ),
			array( '%d' )
		);

		return $view_id;
	}

	public static function get_dashboard_data( $args ) {
		if ( is_null( $args ) ) {
			return;
		}
	}

	public static function get_end_date( $end_date ) {
		return empty( $end_date ) ? new \DateTime() : new \DateTime( $end_date );
	}

	/**
	 * Views between two dates.
	 *
	 * @param \DateTime $from Start.
	 * @param \DateTime $to   End.
	 * @return int
	 */
	private static function count_views_between( $from, $to ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE viewed_at BETWEEN %s AND %s',
				self::get_table_name( self::VIEWS ),
				$from->format( APVC_DATE_FORMAT ),
				$to->format( APVC_DATE_FORMAT )
			)
		);
	}

	/**
	 * Current vs previous period, formatted for the dashboard cards.
	 *
	 * @param int $current  Views in the current period.
	 * @param int $previous Views in the previous period.
	 * @return array
	 */
	private static function compare_periods( $current, $previous ) {
		$difference = $current - $previous;
		return array(
			'current'    => APVC_Admin_Helpers::filter_count_format( $current ),
			'previous'   => APVC_Admin_Helpers::filter_count_format( $previous ),
			'status'     => ( $difference <= -1 ) ? 'neg' : 'pos',
			'difference' => APVC_Admin_Helpers::filter_count_format( $difference ),
		);
	}

	public static function get_yearly_stats_query( $start_date = '', $end_date = '' ) {
		if ( empty( $start_date ) ) {
			$start_date = new \DateTime();
			$start_date->setDate( (int) $start_date->format( 'Y' ), 1, 1 );
		}
		$old_date = clone $start_date;
		$old_date->modify( '-1 year' );

		$start_date = APVC_Timezone_Helpers::start_of_locale_day( $start_date );
		$end_date   = APVC_Timezone_Helpers::end_of_locale_day( self::get_end_date( $end_date ) );

		return self::compare_periods(
			self::count_views_between( $start_date, $end_date ),
			self::count_views_between( $old_date, $start_date )
		);
	}

	public static function get_monthly_stats_query( $start_date = '', $end_date = '' ) {
		if ( empty( $start_date ) ) {
			$start_date = new \DateTime( 'first day of this month 00:00:00' );
		}
		$old_date = clone $start_date;
		$old_date->modify( '-1 month' );

		$start_date = APVC_Timezone_Helpers::start_of_locale_day( $start_date );
		$end_date   = APVC_Timezone_Helpers::end_of_locale_day( self::get_end_date( $end_date ) );

		return self::compare_periods(
			self::count_views_between( $start_date, $end_date ),
			self::count_views_between( $old_date, $start_date )
		);
	}

	public static function get_weekly_stats_query( $start_date = '', $end_date = '' ) {
		$first_day_of_the_week = APVC_Timezone_Helpers::get_wp_day_name( get_option( 'start_of_week', true ) );

		$start_date = empty( $start_date ) ? new \DateTime( $first_day_of_the_week . ' last week 00:00:00' ) : $start_date;
		$old_date   = new \DateTime( $first_day_of_the_week . ' last week 00:00:00' );
		$old_date->modify( '-1 week' );

		$start_date = APVC_Timezone_Helpers::start_of_locale_day( $start_date );
		$end_date   = APVC_Timezone_Helpers::end_of_locale_day( self::get_end_date( $end_date ) );

		return self::compare_periods(
			self::count_views_between( $start_date, $end_date ),
			self::count_views_between( $old_date, $start_date )
		);
	}

	public static function get_daily_stats_query( $start_date = '', $end_date = '' ) {
		$start_date = APVC_Timezone_Helpers::start_of_locale_day( new \DateTime( 'today 00:00:00' ) );
		$end_date   = APVC_Timezone_Helpers::end_of_locale_day( self::get_end_date( $end_date ) );
		$start_date->setTime( 0, 0, 0 );

		return self::compare_periods(
			self::count_views_between( $start_date, $end_date ),
			self::count_views_between( new \DateTime( 'yesterday' ), new \DateTime( 'yesterday 23:59:59' ) )
		);
	}

	/**
	 * Daily views, visitors and sessions for a date range.
	 *
	 * @param string $start_date Start date (Y-m-d) or empty for the last 30 days.
	 * @param string $end_date   End date or empty for today.
	 * @param string $type       'refer' to count only sessions that came from a referrer.
	 * @return array
	 */
	public static function get_all_states_with_range( $start_date = '', $end_date = '', $type = '' ) {
		global $wpdb;

		$start_date_bs = empty( $start_date ) ? new \DateTime( '-30 days 00:00:00' ) : new \DateTime( $start_date );
		$start_date    = APVC_Timezone_Helpers::start_of_locale_day( $start_date_bs );
		$end_date      = APVC_Timezone_Helpers::end_of_locale_day( self::get_end_date( $end_date ) );
		$offset        = self::get_site_utc_offset();

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(CONVERT_TZ(views.viewed_at, '+00:00', %s), %s) AS date, COUNT(*) AS views, COUNT(DISTINCT sessions.visitor_id) AS visitors, COUNT(DISTINCT sessions.visitor_id) AS unq_visitors, COUNT(DISTINCT sessions.user_session_id) AS sessions
				FROM %i AS views
				LEFT JOIN %i AS sessions ON views.user_session_id = sessions.user_session_id
				WHERE views.viewed_at BETWEEN %s AND %s
				AND sessions.country_id IS NOT NULL
				AND ( %d = 0 OR sessions.referrer_id != 0 )
				GROUP BY DATE(CONVERT_TZ(views.viewed_at, '+00:00', %s))",
				$offset,
				'%e/%m',
				self::get_table_name( self::VIEWS ),
				self::get_table_name( self::SESSIONS ),
				$start_date->format( APVC_DATE_FORMAT ),
				$end_date->format( APVC_DATE_FORMAT ),
				( 'refer' === $type ) ? 1 : 0,
				$offset
			),
			ARRAY_A
		);
	}

	public static function get_dashboard_visitors_with_range_by_field( $field = '', $start_data = '', $end_date = '', $type = 'dashboard' ) {
		return array_sum( array_column( self::get_all_states_with_range( $start_data, $end_date, $type ), $field ) );
	}

	public static function get_dashboard_list_posts( $limit, $args = array() ) {
		global $wpdb;
		$post_type = isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : '';

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE ( %s = '' OR stored_type = %s ) ORDER BY views DESC LIMIT %d",
				self::get_table_name( self::VIEWS_DATA ),
				$post_type,
				$post_type,
				absint( $limit )
			)
		);
	}

	/**
	 * One page of the top-content report.
	 *
	 * @param int   $offset   Rows to skip (sent by the admin script as "limit").
	 * @param int   $per_page Rows to return.
	 * @param array $args     Optional post_type filter.
	 * @return array
	 */
	public static function get_dashboard_list_posts_with_pagination( $offset, $per_page, $args = array() ) {
		global $wpdb;
		$post_type = ! empty( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : '';

		$lists = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE ( %s = '' OR stored_type = %s ) ORDER BY views DESC LIMIT %d OFFSET %d",
				self::get_table_name( self::VIEWS_DATA ),
				$post_type,
				$post_type,
				absint( $per_page ),
				absint( $offset )
			)
		);

		$final_array = array();
		foreach ( $lists as $list ) {
			$final_array[] = array(
				'id'                => $list->id,
				'views'             => APVC_Admin_Helpers::filter_count_format( $list->views ),
				'stored_title'      => $list->stored_title,
				'singular_id'       => $list->singular_id,
				'stored_url'        => $list->stored_url,
				'stored_type_label' => $list->stored_type_label,
				'starting_count'    => APVC_Admin_Helpers::filter_count_format( self::get_starting_count( $list->singular_id ) ),
				'user_sessions'     => APVC_Admin_Helpers::filter_count_format( self::get_post_total_sessions( $list->singular_id ) ),
			);
		}
		return $final_array;
	}

	public static function get_post_total_sessions( $page_id ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(DISTINCT user_session_id) FROM %i WHERE page_id = %d', self::get_table_name( self::VIEWS ), $page_id )
		);
	}

	/**
	 * Clean the optional report filters.
	 *
	 * @param array $args Raw filters.
	 * @return array Values for the static WHERE clause; empty strings mean "no filter".
	 */
	private static function report_filters( $args ) {
		$has_range = ! empty( $args['startDate'] ) && ! empty( $args['endDate'] );
		return array(
			'has_range'   => $has_range ? 1 : 0,
			'start'       => $has_range ? sanitize_text_field( $args['startDate'] ) . ' 00:00:00' : '1970-01-01 00:00:00',
			'end'         => $has_range ? sanitize_text_field( $args['endDate'] ) . ' 23:59:59' : '9999-12-31 23:59:59',
			'device_type' => ! empty( $args['device_type'] ) ? sanitize_text_field( $args['device_type'] ) : '',
			'device_os'   => ! empty( $args['device_os'] ) ? sanitize_text_field( $args['device_os'] ) : '',
			'device_br'   => ! empty( $args['device_br'] ) ? sanitize_text_field( $args['device_br'] ) : '',
		);
	}

	/**
	 * Views of one page with session and location details.
	 *
	 * @param int   $p_id     Page ID.
	 * @param int   $per_page Rows to return.
	 * @param int   $offset   Rows to skip.
	 * @param array $args     Optional filters.
	 * @param bool  $sessions_required INNER (true) or LEFT (false) join on sessions.
	 * @return array
	 */
	private static function detailed_report_rows( $p_id, $per_page, $offset, $args, $sessions_required ) {
		global $wpdb;
		$f = self::report_filters( $args );

		$sql = 'SELECT * FROM %i AS v
			INNER JOIN %i AS vd ON v.page_id = vd.singular_id
			' . ( $sessions_required ? 'INNER' : 'LEFT' ) . ' JOIN %i AS s ON v.user_session_id = s.user_session_id
			LEFT JOIN %i AS ci ON s.city_id = ci.city_id
			LEFT JOIN %i AS st ON s.state_id = st.state_id
			LEFT JOIN %i AS co ON s.country_id = co.country_id
			WHERE v.page_id = %d
			AND ( %d = 0 OR v.viewed_at BETWEEN %s AND %s )
			AND ( %s = \'\' OR s.device_type = %s )
			AND ( %s = \'\' OR s.device_os = %s )
			AND ( %s = \'\' OR s.device_browser = %s )
			ORDER BY v.viewed_at DESC LIMIT %d OFFSET %d';

		return $wpdb->get_results(
			$wpdb->prepare(
				$sql, // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Fixed SQL; only INNER/LEFT is chosen in code, every value is a placeholder.
				self::get_table_name( self::VIEWS ),
				self::get_table_name( self::VIEWS_DATA ),
				self::get_table_name( self::SESSIONS ),
				self::get_table_name( self::CITIES ),
				self::get_table_name( self::STATES ),
				self::get_table_name( self::COUNTRIES ),
				absint( $p_id ),
				$f['has_range'],
				$f['start'],
				$f['end'],
				$f['device_type'],
				$f['device_type'],
				$f['device_os'],
				$f['device_os'],
				$f['device_br'],
				$f['device_br'],
				absint( $per_page ),
				absint( $offset )
			)
		);
	}

	public static function get_detailed_reports( $args, $limit ) {
		$p_id = isset( $args['p_id'] ) ? $args['p_id'] : 0;
		return self::detailed_report_rows( $p_id, $limit, 0, $args, false );
	}

	/**
	 * Paged detailed report.
	 *
	 * @param int   $p_id     Page ID.
	 * @param int   $offset   Rows to skip (sent by the admin script as "limit").
	 * @param int   $per_page Rows to return.
	 * @param array $args     Optional filters.
	 * @return array
	 */
	public static function get_detailed_reports_with_pagi( $p_id, $offset, $per_page = 20, $args = array() ) {
		return self::detailed_report_rows( $p_id, $per_page, $offset, $args, true );
	}

	public static function get_device_list() {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT device_type FROM %i GROUP BY device_type ORDER BY device_type ASC', self::get_table_name( self::SESSIONS ) )
		);
	}

	public static function get_device_os_list() {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare( 'SELECT device_os FROM %i GROUP BY device_os ORDER BY device_os ASC', self::get_table_name( self::SESSIONS ) )
		);
	}

	public static function get_device_br_list() {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT device_browser FROM %i WHERE device_browser IS NOT NULL AND device_browser != '' GROUP BY device_browser ORDER BY device_browser ASC",
				self::get_table_name( self::SESSIONS )
			)
		);
	}

	public static function get_trending_referrer_name( $start_date = '', $end_date = '' ) {
		global $wpdb;
		$has_range = ( ! empty( $start_date ) && ! empty( $end_date ) ) ? 1 : 0;

		$ref = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT referrer_id, COUNT(referrer_id) FROM %i WHERE ( %d = 0 OR created_at BETWEEN %s AND %s ) GROUP BY referrer_id HAVING COUNT(referrer_id) > 1',
				self::get_table_name( self::SESSIONS ),
				$has_range,
				$has_range ? sanitize_text_field( $start_date ) . ' 00:00:00' : '1970-01-01 00:00:00',
				$has_range ? sanitize_text_field( $end_date ) . ' 23:59:59' : '9999-12-31 23:59:59'
			)
		);

		if ( 0 === (int) $ref ) {
			return __( 'Direct', 'advanced-page-visit-counter' );
		}

		return $wpdb->get_var(
			$wpdb->prepare(
				"SELECT CONCAT(rt.name, '/', rt.type) FROM %i AS r INNER JOIN %i AS rt ON r.domain_name = rt.domain_to_match WHERE r.id = %d",
				self::get_table_name( self::REFERRERS ),
				self::get_table_name( self::REFERRER_TYPES ),
				$ref
			)
		);
	}

	public static function get_referrers_list() {
		global $wpdb;
		$referrers_table      = self::get_table_name( self::REFERRERS );
		$referrer_types_table = self::get_table_name( self::REFERRER_TYPES );

		$refs = $wpdb->get_results(
			$wpdb->prepare( 'SELECT referrer_id FROM %i GROUP BY referrer_id', self::get_table_name( self::SESSIONS ) )
		);

		$referrers_list = array();
		foreach ( (array) $refs as $refer ) {
			$referrer_id = absint( $refer->referrer_id );
			$row         = array(
				'visitors' => APVC_Admin_Helpers::filter_count_format( APVC_Helper_Functions::getTotalVisitorsForRef( $referrer_id ) ),
				'views'    => APVC_Admin_Helpers::filter_count_format( APVC_Helper_Functions::getTotalViewsForRef( $referrer_id ) ),
			);

			if ( 0 === $referrer_id ) {
				$row['referrer']  = __( 'Direct', 'advanced-page-visit-counter' );
				$row['type']      = __( 'Direct', 'advanced-page-visit-counter' );
				$referrers_list[] = $row;
				continue;
			}

			$ref_data = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT rt.name, rt.type FROM %i AS r INNER JOIN %i AS rt ON r.domain_name = rt.domain_to_match WHERE r.id = %d',
					$referrers_table,
					$referrer_types_table,
					$referrer_id
				)
			);
			if ( ! empty( $ref_data->name ) ) {
				$row['referrer']  = $ref_data->name;
				$row['type']      = $ref_data->type;
				$referrers_list[] = $row;
			}
		}

		return $referrers_list;
	}

	public static function save_shortcode( $title, $shortcode ) {
		global $wpdb;
		$wpdb->insert(
			self::get_table_name( self::SHORTCODES ),
			array(
				'title'     => $title,
				'shortcode' => $shortcode,
				'date'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s' )
		);
		return $wpdb->insert_id;
	}

	public static function delete_shortcode( $id ) {
		global $wpdb;
		return $wpdb->delete( self::get_table_name( self::SHORTCODES ), array( 'id' => absint( $id ) ), array( '%d' ) );
	}

	public static function get_custom_shortcodes() {
		global $wpdb;
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i', self::get_table_name( self::SHORTCODES ) ) );
	}

	public static function get_current_page_counts( $post_id ) {
		global $wpdb;
		$count = $wpdb->get_var(
			$wpdb->prepare( 'SELECT views FROM %i WHERE singular_id = %d', self::get_table_name( self::VIEWS_DATA ), $post_id )
		);

		$starting = get_post_meta( $post_id, 'apvc_starting_count', true );
		if ( ! empty( $starting ) && 0 < $starting ) {
			$count = absint( $count ) + absint( $starting );
		}
		return APVC_Admin_Helpers::filter_count_format( absint( $count ) );
	}

	public static function get_current_page_today_counts( $post_id ) {
		global $wpdb;
		$start_date = APVC_Timezone_Helpers::start_of_locale_day( new \DateTime( 'today 00:00:00' ) );
		$end_date   = APVC_Timezone_Helpers::end_of_locale_day( new \DateTime( 'today 23:59:00' ) );

		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM %i WHERE page_id = %d AND viewed_at BETWEEN %s AND %s',
				self::get_table_name( self::VIEWS ),
				$post_id,
				$start_date->format( APVC_DATE_FORMAT ),
				$end_date->format( APVC_DATE_FORMAT )
			)
		);
		return APVC_Admin_Helpers::filter_count_format( absint( $count ) );
	}

	public static function get_total_counts() {
		global $wpdb;
		$total = $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(views) FROM %i', self::get_table_name( self::VIEWS_DATA ) ) );
		return APVC_Admin_Helpers::filter_count_format( $total ?? 0 );
	}

	public static function get_starting_count( $id ) {
		$count = get_post_meta( $id, 'apvc_starting_count', true );
		return APVC_Admin_Helpers::filter_count_format( $count ? $count : 0 );
	}

	public static function set_starting_count( $id, $count = 0 ) {
		return update_post_meta( $id, 'apvc_starting_count', absint( $count ) );
	}

	public static function reset_everything() {
		global $wpdb;

		$tables = array( self::VIEWS, self::VIEWS_DATA, self::REFERRERS, self::SESSIONS, self::WC_ORDERS, self::CITIES, self::STATES, self::COUNTRIES );
		foreach ( $tables as $table ) {
			$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::get_table_name( $table ) ) );
		}

		$transients = array( 'pages', 'posts', 'countries', 'states', 'cities', 'devices', 'devices_os', 'browsers' );
		foreach ( $transients as $name ) {
			delete_transient( 'apvc_trend_top_' . $name );
		}
		delete_transient( 'apvc_trend_refferer' );
		delete_transient( 'apvc_trend_refferer_list' );

		return wp_send_json_success( 'Success' );
	}

	public static function get_top_articles( $type ) {
		global $wpdb;
		$pages = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT singular_id AS page_id, stored_title AS page_title, stored_url AS page_url, views FROM %i WHERE stored_type = %s ORDER BY views DESC LIMIT 10',
				self::get_table_name( self::VIEWS_DATA ),
				$type
			)
		);

		$pages_list = array();
		foreach ( (array) $pages as $page ) {
			$pages_list[] = array(
				'page_id'       => $page->page_id,
				'page_title'    => ( 45 < strlen( $page->page_title ) ) ? substr( $page->page_title, 0, 45 ) . '...' : $page->page_title,
				'page_url'      => $page->page_url,
				'views'         => APVC_Admin_Helpers::filter_count_format( $page->views ),
				'visitors'      => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_trending( absint( $page->page_id ) ) ),
				'user_sessions' => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_trending( absint( $page->page_id ) ) ),
			);
		}
		return $pages_list;
	}

	public static function get_user_sessions_for_trending( $page_id ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(DISTINCT user_session_id) FROM %i WHERE page_id = %d', self::get_table_name( self::VIEWS ), $page_id )
		);
	}

	public static function get_visitors_for_trending( $page_id ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT s.visitor_id) FROM %i AS s LEFT JOIN %i AS v ON s.user_session_id = v.user_session_id WHERE v.page_id = %d',
				self::get_table_name( self::SESSIONS ),
				self::get_table_name( self::VIEWS ),
				$page_id
			)
		);
	}

	/**
	 * Top 10 values of a location table by views.
	 *
	 * @param string $table  Location table constant.
	 * @param string $id_col Its ID column.
	 * @param string $name   Its name column.
	 * @return array Rows with views and the name column.
	 */
	private static function top_locations( $table, $id_col, $name ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				'SELECT COUNT(*) AS views, l.%i AS name FROM %i AS l LEFT JOIN %i AS s ON l.%i = s.%i LEFT JOIN %i AS v ON v.user_session_id = s.user_session_id WHERE l.%i IS NOT NULL GROUP BY l.%i ORDER BY views DESC LIMIT 10',
				$name,
				self::get_table_name( $table ),
				self::get_table_name( self::SESSIONS ),
				$id_col,
				$id_col,
				self::get_table_name( self::VIEWS ),
				$name,
				$name
			)
		);
	}

	public static function get_top_country() {
		$cnt_list = array();
		foreach ( (array) self::top_locations( self::COUNTRIES, 'country_id', 'country' ) as $row ) {
			$country_id = self::get_country_id( $row->name );
			$cnt_list[] = array(
				'country'       => $row->name,
				'views'         => APVC_Admin_Helpers::filter_count_format( $row->views ),
				'visitors'      => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_country( $country_id ) ),
				'user_sessions' => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_country( $country_id ) ),
			);
		}
		return $cnt_list;
	}

	public static function get_visitors_for_country( $country ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(country_id) FROM %i WHERE country_id = %d GROUP BY visitor_id', self::get_table_name( self::SESSIONS ), $country )
		);
	}

	public static function get_country_id( $country ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT country_id FROM %i WHERE country = %s', self::get_table_name( self::COUNTRIES ), $country )
		);
	}

	public static function get_user_sessions_for_country( $country ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(user_session_id) FROM %i WHERE country_id = %d', self::get_table_name( self::SESSIONS ), $country )
		);
	}

	public static function get_top_states() {
		$cnt_list = array();
		foreach ( (array) self::top_locations( self::STATES, 'state_id', 'state_name' ) as $row ) {
			$state_id   = APVC_Helper_Functions::get_state_id( $row->name );
			$cnt_list[] = array(
				'state'         => $row->name,
				'views'         => APVC_Admin_Helpers::filter_count_format( $row->views ),
				'visitors'      => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_states( $state_id ) ),
				'user_sessions' => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_states( $state_id ) ),
			);
		}
		return $cnt_list;
	}

	public static function get_visitors_for_states( $state_id ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(state_id) FROM %i WHERE state_id = %d', self::get_table_name( self::SESSIONS ), $state_id )
		);
	}

	public static function get_user_sessions_for_states( $state_id ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(user_session_id) FROM %i WHERE state_id = %d GROUP BY user_session_id', self::get_table_name( self::SESSIONS ), $state_id )
		);
	}

	public static function get_top_cities() {
		$city_list = array();
		foreach ( (array) self::top_locations( self::CITIES, 'city_id', 'city' ) as $row ) {
			$city_id     = APVC_Helper_Functions::get_city_id( $row->name );
			$city_list[] = array(
				'city'          => $row->name,
				'views'         => APVC_Admin_Helpers::filter_count_format( $row->views ),
				'visitors'      => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_cities( $city_id ) ),
				'user_sessions' => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_cities( $city_id ) ),
			);
		}
		return $city_list;
	}

	public static function get_visitors_for_cities( $city_id ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(city_id) FROM %i WHERE city_id = %d', self::get_table_name( self::SESSIONS ), $city_id )
		);
	}

	public static function get_user_sessions_for_cities( $city_id ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(user_session_id) FROM %i WHERE city_id = %d GROUP BY user_session_id', self::get_table_name( self::SESSIONS ), $city_id )
		);
	}

	/**
	 * Top 10 values of a device column by views.
	 *
	 * @param string $column device_type, device_os or device_browser.
	 * @return array Rows with views and the column.
	 */
	private static function top_device_values( $column ) {
		global $wpdb;
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COUNT(*) AS views, s.%i AS value FROM %i AS s LEFT JOIN %i AS v ON s.user_session_id = v.user_session_id WHERE s.%i != '' GROUP BY s.%i ORDER BY views DESC LIMIT 10",
				$column,
				self::get_table_name( self::SESSIONS ),
				self::get_table_name( self::VIEWS ),
				$column,
				$column
			)
		);
	}

	/**
	 * Distinct visitors for one device value.
	 *
	 * @param string $column Device column.
	 * @param string $value  Its value.
	 * @return int
	 */
	private static function device_visitors( $column, $value ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(DISTINCT visitor_id) FROM %i WHERE %i = %s', self::get_table_name( self::SESSIONS ), $column, $value )
		);
	}

	/**
	 * Sessions for one device value.
	 *
	 * @param string $column Device column.
	 * @param string $value  Its value.
	 * @return int
	 */
	private static function device_sessions( $column, $value ) {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(user_session_id) FROM %i WHERE %i = %s', self::get_table_name( self::SESSIONS ), $column, $value )
		);
	}

	public static function get_top_devices() {
		$list = array();
		foreach ( (array) self::top_device_values( 'device_type' ) as $row ) {
			$list[] = array(
				'device'        => $row->value,
				'views'         => APVC_Admin_Helpers::filter_count_format( $row->views ),
				'visitors'      => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_devices( $row->value ) ),
				'user_sessions' => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_devices( $row->value ) ),
			);
		}
		return $list;
	}

	public static function get_visitors_for_devices( $device_type ) {
		return self::device_visitors( 'device_type', $device_type );
	}

	public static function get_user_sessions_for_devices( $device_type ) {
		return self::device_sessions( 'device_type', $device_type );
	}

	public static function get_top_devices_os() {
		$list = array();
		foreach ( (array) self::top_device_values( 'device_os' ) as $row ) {
			$list[] = array(
				'device_os'     => $row->value,
				'views'         => APVC_Admin_Helpers::filter_count_format( $row->views ),
				'visitors'      => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_device_os( $row->value ) ),
				'user_sessions' => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_device_os( $row->value ) ),
			);
		}
		return $list;
	}

	public static function get_visitors_for_device_os( $device_os ) {
		return self::device_visitors( 'device_os', $device_os );
	}

	public static function get_user_sessions_for_device_os( $device_os ) {
		return self::device_sessions( 'device_os', $device_os );
	}

	public static function get_top_browsers() {
		$list = array();
		foreach ( (array) self::top_device_values( 'device_browser' ) as $row ) {
			$list[] = array(
				'device_browser' => $row->value,
				'views'          => APVC_Admin_Helpers::filter_count_format( $row->views ),
				'visitors'       => APVC_Admin_Helpers::filter_count_format( self::get_visitors_for_device_browser( $row->value ) ),
				'user_sessions'  => APVC_Admin_Helpers::filter_count_format( self::get_user_sessions_for_device_browser( $row->value ) ),
			);
		}
		return $list;
	}

	public static function get_visitors_for_device_browser( $device_browser ) {
		return self::device_visitors( 'device_browser', $device_browser );
	}

	public static function get_user_sessions_for_device_browser( $device_browser ) {
		return self::device_sessions( 'device_browser', $device_browser );
	}

	public static function get_campaign_full_url( $code ) {
		global $wpdb;
		return $wpdb->get_var(
			$wpdb->prepare( 'SELECT campaign_url FROM %i WHERE campaign_url_code = %s', self::get_table_name( self::CAMPAIGN_URLS ), $code )
		);
	}
}
