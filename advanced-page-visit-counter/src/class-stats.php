<?php
/**
 * Date-range statistics for the admin app.
 *
 * Views and sessions are stored in UTC. A range is given as two dates in the
 * site's time zone, turned into a UTC window, and grouped back into site days.
 * Like the dashboard before 11.0, only sessions with a resolved country count
 * (sessions without one are incomplete or come from bots).
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reports on the plugin's own tables; results are cached per range in APVC_Stats_Rest.

/**
 * Statistics queries for one date range.
 */
class APVC_Stats {

	/**
	 * Breakdown dimensions the API accepts.
	 *
	 * @var string[]
	 */
	const DIMENSIONS = array( 'country', 'state', 'city', 'device', 'browser', 'os', 'referrer' );

	/**
	 * First day, in the site's time zone.
	 *
	 * @var DateTimeImmutable
	 */
	public $start;

	/**
	 * Last day, in the site's time zone.
	 *
	 * @var DateTimeImmutable
	 */
	public $end;

	/**
	 * Build a range from two Y-m-d dates in the site's time zone.
	 *
	 * @param string $start First day.
	 * @param string $end   Last day.
	 */
	public function __construct( $start, $end ) {
		$tz          = wp_timezone();
		$this->start = DateTimeImmutable::createFromFormat( '!Y-m-d', $start, $tz );
		$this->end   = DateTimeImmutable::createFromFormat( '!Y-m-d', $end, $tz );
		if ( ! $this->start || ! $this->end ) {
			$this->end   = new DateTimeImmutable( 'today', $tz );
			$this->start = $this->end->modify( '-29 days' );
		}
		if ( $this->start > $this->end ) {
			list( $this->start, $this->end ) = array( $this->end, $this->start );
		}
	}

	/**
	 * Number of days in the range.
	 *
	 * @return int
	 */
	public function days() {
		return (int) $this->start->diff( $this->end )->days + 1;
	}

	/**
	 * The same number of days, right before this range.
	 *
	 * @return APVC_Stats
	 */
	public function previous() {
		$days = $this->days();
		$end  = $this->start->modify( '-1 day' );
		return new self( $end->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' ), $end->format( 'Y-m-d' ) );
	}

	/**
	 * The range as UTC datetimes for the WHERE clause.
	 *
	 * @return string[] Start and end, Y-m-d H:i:s in UTC.
	 */
	private function utc_window() {
		$utc = new DateTimeZone( 'UTC' );
		return array(
			$this->start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			$this->end->setTime( 23, 59, 59 )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Totals for the range.
	 *
	 * @return array{views:int,visitors:int,new_visitors:int,sessions:int,pages_per_session:float}
	 */
	public function totals() {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$row = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT COUNT(*) AS views, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(DISTINCT s.user_session_id) AS sessions
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL',
				APVC_Query::get_table_name( APVC_Query::VIEWS ),
				APVC_Query::get_table_name( APVC_Query::SESSIONS ),
				$from,
				$to
			),
			ARRAY_A
		);

		// Visitors whose first session ever started in this range.
		$new_visitors = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM (
					SELECT visitor_id, MIN(created_at) AS first_seen FROM %i
					WHERE country_id IS NOT NULL AND visitor_id IS NOT NULL
					GROUP BY visitor_id
				) AS firsts WHERE first_seen BETWEEN %s AND %s',
				APVC_Query::get_table_name( APVC_Query::SESSIONS ),
				$from,
				$to
			)
		);

		$views    = isset( $row['views'] ) ? (int) $row['views'] : 0;
		$sessions = isset( $row['sessions'] ) ? (int) $row['sessions'] : 0;

		return array(
			'views'             => $views,
			'visitors'          => isset( $row['visitors'] ) ? (int) $row['visitors'] : 0,
			'new_visitors'      => $new_visitors,
			'sessions'          => $sessions,
			'pages_per_session' => $sessions > 0 ? round( $views / $sessions, 2 ) : 0,
		);
	}

	/**
	 * Views, visitors and sessions per site day, with empty days filled in.
	 *
	 * @param int $post_id Only views of this post; 0 for the whole site.
	 * @return array{dates:string[],views:int[],visitors:int[],sessions:int[]}
	 */
	public function daily( $post_id = 0 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();
		$post_id           = absint( $post_id );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(CONVERT_TZ(v.viewed_at, '+00:00', %s), %s) AS day, COUNT(*) AS views, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(DISTINCT s.user_session_id) AS sessions
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND ( %d = 0 OR v.page_id = %d )
				GROUP BY day",
				APVC_Query::get_site_utc_offset(),
				'%Y-%m-%d',
				APVC_Query::get_table_name( APVC_Query::VIEWS ),
				APVC_Query::get_table_name( APVC_Query::SESSIONS ),
				$from,
				$to,
				$post_id,
				$post_id
			),
			OBJECT_K
		);

		$out = array(
			'dates'    => array(),
			'views'    => array(),
			'visitors' => array(),
			'sessions' => array(),
		);
		for ( $day = $this->start; $day <= $this->end; $day = $day->modify( '+1 day' ) ) {
			$key             = $day->format( 'Y-m-d' );
			$out['dates'][]    = $key;
			$out['views'][]    = isset( $rows[ $key ] ) ? (int) $rows[ $key ]->views : 0;
			$out['visitors'][] = isset( $rows[ $key ] ) ? (int) $rows[ $key ]->visitors : 0;
			$out['sessions'][] = isset( $rows[ $key ] ) ? (int) $rows[ $key ]->sessions : 0;
		}
		return $out;
	}

	/**
	 * Most viewed pages in the range.
	 *
	 * @param int $limit Rows.
	 * @return array[]
	 */
	public function top_pages( $limit = 10 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT v.page AS id, d.singular_id, d.stored_title AS title, d.stored_url AS url, d.stored_type_label AS type, COUNT(*) AS views, COUNT(DISTINCT s.user_session_id) AS sessions
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				LEFT JOIN %i AS d ON d.id = v.page
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
				GROUP BY v.page, d.singular_id, d.stored_title, d.stored_url, d.stored_type_label
				ORDER BY views DESC
				LIMIT %d',
				APVC_Query::get_table_name( APVC_Query::VIEWS ),
				APVC_Query::get_table_name( APVC_Query::SESSIONS ),
				APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ),
				$from,
				$to,
				absint( $limit )
			),
			ARRAY_A
		);

		return array_map(
			function ( $row ) {
				return array(
					'id'       => (int) $row['id'],
					'post_id'  => (int) $row['singular_id'],
					'title'    => '' !== (string) $row['title'] ? wp_strip_all_tags( (string) $row['title'] ) : __( '(no title)', 'advanced-page-visit-counter' ),
					'url'      => esc_url_raw( (string) $row['url'] ),
					'type'     => (string) $row['type'],
					'views'    => (int) $row['views'],
					'sessions' => (int) $row['sessions'],
				);
			},
			(array) $rows
		);
	}

	/**
	 * Views per page for the given page ids, for comparing with a previous range.
	 *
	 * @param int[] $ids views_data ids.
	 * @return array<int,int> id => views.
	 */
	public function views_for_pages( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( empty( $ids ) ) {
			return array();
		}
		list( $from, $to ) = $this->utc_window();

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT v.page AS id, COUNT(*) AS views
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND FIND_IN_SET(v.page, %s)
				GROUP BY v.page',
				APVC_Query::get_table_name( APVC_Query::VIEWS ),
				APVC_Query::get_table_name( APVC_Query::SESSIONS ),
				$from,
				$to,
				implode( ',', $ids )
			)
		);

		$out = array();
		foreach ( (array) $rows as $row ) {
			$out[ (int) $row->id ] = (int) $row->views;
		}
		return $out;
	}

	/**
	 * Visits and visitors grouped by one dimension.
	 *
	 * @param string $dimension One of self::DIMENSIONS.
	 * @param int    $limit     Rows.
	 * @return array[] label, visits, visitors, views.
	 */
	public function breakdown( $dimension, $limit = 10 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$views    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$limit    = absint( $limit );

		// One literal query per dimension, so no column name is built from input.
		switch ( $dimension ) {
			case 'country':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT c.country AS label, c.country_code AS code, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						LEFT JOIN %i AS c ON c.country_id = s.country_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY c.country, c.country_code ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						APVC_Query::get_table_name( APVC_Query::COUNTRIES ),
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			case 'state':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT st.state_name AS label, c.country_code AS code, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						LEFT JOIN %i AS st ON st.state_id = s.state_id
						LEFT JOIN %i AS c ON c.country_id = s.country_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY st.state_name, c.country_code ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						APVC_Query::get_table_name( APVC_Query::STATES ),
						APVC_Query::get_table_name( APVC_Query::COUNTRIES ),
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			case 'city':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT ci.city AS label, c.country_code AS code, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						LEFT JOIN %i AS ci ON ci.city_id = s.city_id
						LEFT JOIN %i AS c ON c.country_id = s.country_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY ci.city, c.country_code ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						APVC_Query::get_table_name( APVC_Query::CITIES ),
						APVC_Query::get_table_name( APVC_Query::COUNTRIES ),
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			case 'device':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT s.device_type AS label, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY s.device_type ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			case 'browser':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT s.device_browser AS label, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY s.device_browser ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			case 'os':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT s.device_os AS label, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY s.device_os ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			case 'referrer':
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						'SELECT r.domain_name AS label, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(*) AS views
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						LEFT JOIN %i AS r ON r.id = s.referrer_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY r.domain_name ORDER BY visits DESC LIMIT %d',
						$views,
						$sessions,
						APVC_Query::get_table_name( APVC_Query::REFERRERS ),
						$from,
						$to,
						$limit
					),
					ARRAY_A
				);
				break;
			default:
				return array();
		}

		return array_map(
			function ( $row ) use ( $dimension ) {
				$label = trim( wp_strip_all_tags( (string) $row['label'] ) );
				if ( '' === $label ) {
					$label = ( 'referrer' === $dimension ) ? __( 'Direct', 'advanced-page-visit-counter' ) : __( 'Unknown', 'advanced-page-visit-counter' );
					if ( in_array( $dimension, array( 'state', 'city' ), true ) && ! empty( $row['code'] ) ) {
						/* translators: %s: two-letter country code. */
						$label = sprintf( __( 'Unknown (%s)', 'advanced-page-visit-counter' ), strtoupper( sanitize_key( (string) $row['code'] ) ) );
					}
				}
				return array(
					'label'    => $label,
					'code'     => isset( $row['code'] ) ? strtoupper( sanitize_key( (string) $row['code'] ) ) : '',
					'visits'   => (int) $row['visits'],
					'visitors' => (int) $row['visitors'],
					'views'    => (int) $row['views'],
				);
			},
			(array) $rows
		);
	}

	/**
	 * Every page viewed in the range, a page of rows at a time.
	 *
	 * @param array $args post_type, search, page, per_page.
	 * @return array{rows:array[],total:int}
	 */
	public function pages( $args ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$post_type = isset( $args['post_type'] ) ? sanitize_key( $args['post_type'] ) : '';
		$search    = isset( $args['search'] ) ? sanitize_text_field( $args['search'] ) : '';
		$like      = '' === $search ? '' : '%' . $wpdb->esc_like( $search ) . '%';
		$per_page  = max( 1, min( 100, absint( $args['per_page'] ?? 20 ) ) );
		$offset    = ( max( 1, absint( $args['page'] ?? 1 ) ) - 1 ) * $per_page;

		$views_t    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions_t = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$data_t     = APVC_Query::get_table_name( APVC_Query::VIEWS_DATA );

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT v.page)
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				LEFT JOIN %i AS d ON d.id = v.page
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
				AND ( %s = '' OR d.stored_type = %s ) AND ( %s = '' OR d.stored_title LIKE %s )",
				$views_t,
				$sessions_t,
				$data_t,
				$from,
				$to,
				$post_type,
				$post_type,
				$like,
				$like
			)
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT v.page AS id, d.singular_id, d.stored_title AS title, d.stored_url AS url, d.stored_type_label AS type, d.views AS all_time,
				COUNT(*) AS views, COUNT(DISTINCT s.user_session_id) AS sessions, COUNT(DISTINCT s.visitor_id) AS visitors
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				LEFT JOIN %i AS d ON d.id = v.page
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
				AND ( %s = '' OR d.stored_type = %s ) AND ( %s = '' OR d.stored_title LIKE %s )
				GROUP BY v.page, d.singular_id, d.stored_title, d.stored_url, d.stored_type_label, d.views
				ORDER BY views DESC, v.page ASC
				LIMIT %d OFFSET %d",
				$views_t,
				$sessions_t,
				$data_t,
				$from,
				$to,
				$post_type,
				$post_type,
				$like,
				$like,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$out = array();
		foreach ( (array) $rows as $row ) {
			$post_id = (int) $row['singular_id'];
			$out[]   = array(
				'id'             => (int) $row['id'],
				'post_id'        => $post_id,
				'title'          => '' !== (string) $row['title'] ? wp_strip_all_tags( (string) $row['title'] ) : __( '(no title)', 'advanced-page-visit-counter' ),
				'url'            => esc_url_raw( (string) $row['url'] ),
				'type'           => (string) $row['type'],
				'views'          => (int) $row['views'],
				'sessions'       => (int) $row['sessions'],
				'visitors'       => (int) $row['visitors'],
				'all_time'       => (int) $row['all_time'],
				'starting_count' => $post_id ? (int) get_post_meta( $post_id, 'apvc_starting_count', true ) : 0,
				'can_edit'       => $post_id && current_user_can( 'edit_post', $post_id ),
			);
		}

		return array(
			'rows'  => $out,
			'total' => $total,
		);
	}

	/**
	 * Single views of one page in the range, newest first.
	 *
	 * @param int   $page_id views_data id.
	 * @param array $args    device, os, browser, page, per_page.
	 * @return array{page:array|null,rows:array[],total:int}
	 */
	public function page_views( $page_id, $args ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$page_id  = absint( $page_id );
		$device   = isset( $args['device'] ) ? sanitize_text_field( $args['device'] ) : '';
		$os       = isset( $args['os'] ) ? sanitize_text_field( $args['os'] ) : '';
		$browser  = isset( $args['browser'] ) ? sanitize_text_field( $args['browser'] ) : '';
		$per_page = max( 1, min( 100, absint( $args['per_page'] ?? 25 ) ) );
		$offset   = ( max( 1, absint( $args['page'] ?? 1 ) ) - 1 ) * $per_page;

		$page = $wpdb->get_row(
			$wpdb->prepare(
				'SELECT id, singular_id, stored_title AS title, stored_url AS url, stored_type_label AS type, views FROM %i WHERE id = %d',
				APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ),
				$page_id
			),
			ARRAY_A
		);
		if ( ! $page ) {
			return array(
				'page'  => null,
				'rows'  => array(),
				'total' => 0,
			);
		}

		$views_t    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions_t = APVC_Query::get_table_name( APVC_Query::SESSIONS );

		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				WHERE v.page = %d AND v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
				AND ( %s = '' OR s.device_type = %s ) AND ( %s = '' OR s.device_os = %s ) AND ( %s = '' OR s.device_browser = %s )",
				$views_t,
				$sessions_t,
				$page_id,
				$from,
				$to,
				$device,
				$device,
				$os,
				$os,
				$browser,
				$browser
			)
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT v.id, v.viewed_at, s.device_type, s.device_os, s.device_browser, s.device_browser_ver, ci.city, st.state_name, c.country, c.country_code, r.domain_name
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				LEFT JOIN %i AS ci ON ci.city_id = s.city_id
				LEFT JOIN %i AS st ON st.state_id = s.state_id
				LEFT JOIN %i AS c ON c.country_id = s.country_id
				LEFT JOIN %i AS r ON r.id = s.referrer_id
				WHERE v.page = %d AND v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
				AND ( %s = '' OR s.device_type = %s ) AND ( %s = '' OR s.device_os = %s ) AND ( %s = '' OR s.device_browser = %s )
				ORDER BY v.viewed_at DESC, v.id DESC
				LIMIT %d OFFSET %d",
				$views_t,
				$sessions_t,
				APVC_Query::get_table_name( APVC_Query::CITIES ),
				APVC_Query::get_table_name( APVC_Query::STATES ),
				APVC_Query::get_table_name( APVC_Query::COUNTRIES ),
				APVC_Query::get_table_name( APVC_Query::REFERRERS ),
				$page_id,
				$from,
				$to,
				$device,
				$device,
				$os,
				$os,
				$browser,
				$browser,
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$utc  = new DateTimeZone( 'UTC' );
		$site = wp_timezone();
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$when  = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', (string) $row['viewed_at'], $utc );
			$out[] = array(
				'id'       => (int) $row['id'],
				'time'     => $when ? $when->setTimezone( $site )->format( 'Y-m-d H:i' ) : '',
				'device'   => (string) $row['device_type'],
				'os'       => (string) $row['device_os'],
				'browser'  => trim( $row['device_browser'] . ' ' . $row['device_browser_ver'] ),
				'location' => implode( ', ', array_filter( array( (string) $row['city'], (string) $row['state_name'], (string) $row['country'] ) ) ),
				'referrer' => (string) $row['domain_name'],
			);
		}

		return array(
			'page'  => array(
				'id'             => (int) $page['id'],
				'post_id'        => (int) $page['singular_id'],
				'title'          => '' !== (string) $page['title'] ? wp_strip_all_tags( (string) $page['title'] ) : __( '(no title)', 'advanced-page-visit-counter' ),
				'url'            => esc_url_raw( (string) $page['url'] ),
				'type'           => (string) $page['type'],
				'all_time'       => (int) $page['views'],
				'starting_count' => (int) $page['singular_id'] ? (int) get_post_meta( (int) $page['singular_id'], 'apvc_starting_count', true ) : 0,
			),
			'rows'  => $out,
			'total' => $total,
		);
	}

	/**
	 * Pages where visits start (entry) or end (exit).
	 *
	 * A visit's entry is its first view in the range and its exit is its last.
	 * For entries, a bounce is a visit with one view; for exits, the exit rate
	 * is exits divided by all views of that page.
	 *
	 * @param string $which 'entry' or 'exit'.
	 * @param int    $limit Rows.
	 * @return array[] id, post_id, title, url, type, visits, bounces|views.
	 */
	public function entry_exit( $which, $limit = 10 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$views_t    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions_t = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$data_t     = APVC_Query::get_table_name( APVC_Query::VIEWS_DATA );
		$limit      = absint( $limit );

		if ( 'exit' === $which ) {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT v.page AS id, d.singular_id, d.stored_title AS title, d.stored_url AS url, d.stored_type_label AS type, COUNT(*) AS visits, SUM( e.n = 1 ) AS bounces
					FROM (
						SELECT v.user_session_id, MAX(v.id) AS view_id, COUNT(*) AS n
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY v.user_session_id
					) AS e
					INNER JOIN %i AS v ON v.id = e.view_id
					LEFT JOIN %i AS d ON d.id = v.page
					GROUP BY v.page, d.singular_id, d.stored_title, d.stored_url, d.stored_type_label
					ORDER BY visits DESC, v.page ASC
					LIMIT %d',
					$views_t,
					$sessions_t,
					$from,
					$to,
					$views_t,
					$data_t,
					$limit
				),
				ARRAY_A
			);
		} else {
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT v.page AS id, d.singular_id, d.stored_title AS title, d.stored_url AS url, d.stored_type_label AS type, COUNT(*) AS visits, SUM( e.n = 1 ) AS bounces
					FROM (
						SELECT v.user_session_id, MIN(v.id) AS view_id, COUNT(*) AS n
						FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
						WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL
						GROUP BY v.user_session_id
					) AS e
					INNER JOIN %i AS v ON v.id = e.view_id
					LEFT JOIN %i AS d ON d.id = v.page
					GROUP BY v.page, d.singular_id, d.stored_title, d.stored_url, d.stored_type_label
					ORDER BY visits DESC, v.page ASC
					LIMIT %d',
					$views_t,
					$sessions_t,
					$from,
					$to,
					$views_t,
					$data_t,
					$limit
				),
				ARRAY_A
			);
		}

		$rows  = (array) $rows;
		$views = 'exit' === $which ? $this->views_for_pages( wp_list_pluck( $rows, 'id' ) ) : array();

		return array_map(
			function ( $row ) use ( $which, $views ) {
				$out = array(
					'id'      => (int) $row['id'],
					'post_id' => (int) $row['singular_id'],
					'title'   => '' !== (string) $row['title'] ? wp_strip_all_tags( (string) $row['title'] ) : __( '(no title)', 'advanced-page-visit-counter' ),
					'url'     => esc_url_raw( (string) $row['url'] ),
					'type'    => (string) $row['type'],
					'visits'  => (int) $row['visits'],
				);
				if ( 'exit' === $which ) {
					$out['views'] = isset( $views[ $out['id'] ] ) ? $views[ $out['id'] ] : $out['visits'];
				} else {
					$out['bounces'] = (int) $row['bounces'];
				}
				return $out;
			},
			$rows
		);
	}

	/**
	 * Visits grouped by where they came from: search, social, referral,
	 * direct and campaign, plus the sites behind each group.
	 *
	 * Each visit has one referrer and at most one campaign, so the groups add
	 * up to the total number of visits.
	 *
	 * @param int $post_id Only visits that viewed this post; 0 for the whole site.
	 * @return array{groups:array[],sites:array[]}
	 */
	public function sources( $post_id = 0 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();
		$post_id           = absint( $post_id );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT IF( c.campaign_id IS NULL, 0, s.campaign_id ) AS campaign_id, c.utm_campaign AS campaign, c.utm_source AS campaign_source, r.domain_name AS domain,
				COUNT(DISTINCT s.user_session_id) AS visits, COUNT(*) AS views
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				LEFT JOIN %i AS r ON r.id = s.referrer_id
				LEFT JOIN %i AS c ON c.campaign_id = s.campaign_id AND s.campaign_id > 0
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND ( %d = 0 OR v.page_id = %d )
				GROUP BY IF( c.campaign_id IS NULL, 0, s.campaign_id ), c.utm_campaign, c.utm_source, r.domain_name',
				APVC_Query::get_table_name( APVC_Query::VIEWS ),
				APVC_Query::get_table_name( APVC_Query::SESSIONS ),
				APVC_Query::get_table_name( APVC_Query::REFERRERS ),
				APVC_Query::get_table_name( APVC_Query::CAMPAIGNS ),
				$from,
				$to,
				$post_id,
				$post_id
			),
			ARRAY_A
		);

		$groups = array();
		foreach ( APVC_Traffic_Sources::groups() as $key => $label ) {
			$groups[ $key ] = array(
				'key'    => $key,
				'label'  => $label,
				'visits' => 0,
				'views'  => 0,
			);
		}
		$sites = array();

		foreach ( (array) $rows as $row ) {
			$visits = (int) $row['visits'];
			$views  = (int) $row['views'];

			if ( (int) $row['campaign_id'] > 0 ) {
				$group = 'campaign';
				$name  = trim( wp_strip_all_tags( (string) $row['campaign'] ) );
				if ( '' === $name ) {
					$name = trim( wp_strip_all_tags( (string) $row['campaign_source'] ) );
				}
				if ( '' === $name ) {
					$name = __( '(unnamed campaign)', 'advanced-page-visit-counter' );
				}
			} else {
				$match = APVC_Traffic_Sources::classify( (string) $row['domain'] );
				$group = $match['group'];
				$name  = $match['name'];
			}

			$groups[ $group ]['visits'] += $visits;
			$groups[ $group ]['views']  += $views;

			if ( 'direct' === $group ) {
				continue;
			}
			$key = $group . '|' . $name;
			if ( ! isset( $sites[ $key ] ) ) {
				$sites[ $key ] = array(
					'label'  => $name,
					'group'  => $group,
					'visits' => 0,
					'views'  => 0,
				);
			}
			$sites[ $key ]['visits'] += $visits;
			$sites[ $key ]['views']  += $views;
		}

		$sites = array_values( $sites );
		usort(
			$sites,
			function ( $a, $b ) {
				return ( $b['visits'] - $a['visits'] ) ?: strcmp( $a['label'], $b['label'] );
			}
		);

		return array(
			'groups' => array_values( $groups ),
			'sites'  => $sites,
		);
	}

	/**
	 * Views per author, with each author's top posts.
	 *
	 * @param int $limit Authors.
	 * @return array[] id, label, url, views, visits, visitors, posts, top.
	 */
	public function authors( $limit = 10 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$views_t    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions_t = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$data_t     = APVC_Query::get_table_name( APVC_Query::VIEWS_DATA );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT p.post_author AS gid, COUNT(*) AS views, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(DISTINCT d.singular_id) AS posts
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				INNER JOIN %i AS d ON d.id = v.page
				INNER JOIN %i AS p ON p.ID = d.singular_id
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND d.singular_id > 0
				GROUP BY p.post_author
				ORDER BY views DESC, gid ASC
				LIMIT %d',
				$views_t,
				$sessions_t,
				$data_t,
				$wpdb->posts,
				$from,
				$to,
				absint( $limit )
			),
			ARRAY_A
		);
		$rows = (array) $rows;
		if ( ! $rows ) {
			return array();
		}

		$top = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT p.post_author AS gid, d.singular_id AS post_id, d.stored_title AS title, d.stored_url AS url, COUNT(*) AS views
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				INNER JOIN %i AS d ON d.id = v.page
				INNER JOIN %i AS p ON p.ID = d.singular_id
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND d.singular_id > 0 AND FIND_IN_SET(p.post_author, %s)
				GROUP BY p.post_author, d.singular_id, d.stored_title, d.stored_url
				ORDER BY views DESC, post_id ASC',
				$views_t,
				$sessions_t,
				$data_t,
				$wpdb->posts,
				$from,
				$to,
				implode( ',', array_map( 'absint', wp_list_pluck( $rows, 'gid' ) ) )
			),
			ARRAY_A
		);

		return self::with_top_posts(
			$rows,
			(array) $top,
			function ( $id ) {
				$user = get_userdata( $id );
				return array(
					'label' => $user ? $user->display_name : __( '(no author)', 'advanced-page-visit-counter' ),
					'url'   => $user ? get_author_posts_url( $id ) : '',
				);
			}
		);
	}

	/**
	 * Views per category or tag, with each one's top posts. A post in two
	 * categories counts towards both.
	 *
	 * @param string $taxonomy 'category' or 'post_tag'.
	 * @param int    $limit    Terms.
	 * @return array[] id, label, url, views, visits, visitors, posts, top.
	 */
	public function terms( $taxonomy, $limit = 10 ) {
		global $wpdb;
		list( $from, $to ) = $this->utc_window();

		$taxonomy = in_array( $taxonomy, array( 'category', 'post_tag' ), true ) ? $taxonomy : 'category';

		$views_t    = APVC_Query::get_table_name( APVC_Query::VIEWS );
		$sessions_t = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$data_t     = APVC_Query::get_table_name( APVC_Query::VIEWS_DATA );

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT tt.term_id AS gid, COUNT(*) AS views, COUNT(DISTINCT s.user_session_id) AS visits, COUNT(DISTINCT s.visitor_id) AS visitors, COUNT(DISTINCT d.singular_id) AS posts
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				INNER JOIN %i AS d ON d.id = v.page
				INNER JOIN %i AS tr ON tr.object_id = d.singular_id
				INNER JOIN %i AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = %s
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND d.singular_id > 0
				GROUP BY tt.term_id
				ORDER BY views DESC, gid ASC
				LIMIT %d',
				$views_t,
				$sessions_t,
				$data_t,
				$wpdb->term_relationships,
				$wpdb->term_taxonomy,
				$taxonomy,
				$from,
				$to,
				absint( $limit )
			),
			ARRAY_A
		);
		$rows = (array) $rows;
		if ( ! $rows ) {
			return array();
		}

		$top = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT tt.term_id AS gid, d.singular_id AS post_id, d.stored_title AS title, d.stored_url AS url, COUNT(*) AS views
				FROM %i AS v
				INNER JOIN %i AS s ON v.user_session_id = s.user_session_id
				INNER JOIN %i AS d ON d.id = v.page
				INNER JOIN %i AS tr ON tr.object_id = d.singular_id
				INNER JOIN %i AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = %s
				WHERE v.viewed_at BETWEEN %s AND %s AND s.country_id IS NOT NULL AND d.singular_id > 0 AND FIND_IN_SET(tt.term_id, %s)
				GROUP BY tt.term_id, d.singular_id, d.stored_title, d.stored_url
				ORDER BY views DESC, post_id ASC',
				$views_t,
				$sessions_t,
				$data_t,
				$wpdb->term_relationships,
				$wpdb->term_taxonomy,
				$taxonomy,
				$from,
				$to,
				implode( ',', array_map( 'absint', wp_list_pluck( $rows, 'gid' ) ) )
			),
			ARRAY_A
		);

		return self::with_top_posts(
			$rows,
			(array) $top,
			function ( $id ) use ( $taxonomy ) {
				$term = get_term( $id, $taxonomy );
				if ( ! $term || is_wp_error( $term ) ) {
					return array(
						'label' => __( '(deleted)', 'advanced-page-visit-counter' ),
						'url'   => '',
					);
				}
				$link = get_term_link( $term );
				return array(
					'label' => $term->name,
					'url'   => is_wp_error( $link ) ? '' : $link,
				);
			}
		);
	}

	/**
	 * Shape author or term rows and attach the top three posts of each.
	 *
	 * @param array[]  $rows  gid, views, visits, visitors, posts.
	 * @param array[]  $top   gid, post_id, title, url, views; most viewed first.
	 * @param callable $named Returns label and url for an id.
	 * @return array[]
	 */
	private static function with_top_posts( $rows, $top, $named ) {
		$posts = array();
		foreach ( $top as $row ) {
			$gid = (int) $row['gid'];
			if ( isset( $posts[ $gid ] ) && count( $posts[ $gid ] ) >= 3 ) {
				continue;
			}
			$posts[ $gid ][] = array(
				'post_id' => (int) $row['post_id'],
				'title'   => '' !== (string) $row['title'] ? wp_strip_all_tags( (string) $row['title'] ) : __( '(no title)', 'advanced-page-visit-counter' ),
				'url'     => esc_url_raw( (string) $row['url'] ),
				'views'   => (int) $row['views'],
			);
		}

		return array_map(
			function ( $row ) use ( $posts, $named ) {
				$id   = (int) $row['gid'];
				$name = call_user_func( $named, $id );
				return array(
					'id'       => $id,
					'label'    => wp_strip_all_tags( (string) $name['label'] ),
					'url'      => esc_url_raw( (string) $name['url'] ),
					'views'    => (int) $row['views'],
					'visits'   => (int) $row['visits'],
					'visitors' => (int) $row['visitors'],
					'posts'    => (int) $row['posts'],
					'top'      => isset( $posts[ $id ] ) ? $posts[ $id ] : array(),
				);
			},
			$rows
		);
	}

	/**
	 * Values the page-detail filters can take, from the sessions table.
	 *
	 * @return array{device:string[],os:string[],browser:string[],post_types:array[]}
	 */
	public static function filter_options() {
		global $wpdb;
		$sessions_t = APVC_Query::get_table_name( APVC_Query::SESSIONS );
		$clean      = function ( $values ) {
			return array_values( array_filter( array_map( 'sanitize_text_field', (array) $values ) ) );
		};

		$types = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT DISTINCT stored_type AS value, stored_type_label AS label FROM %i WHERE stored_type IS NOT NULL AND stored_type <> %s ORDER BY stored_type_label',
				APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ),
				''
			),
			ARRAY_A
		);

		return array(
			'device'     => $clean( $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT device_type FROM %i ORDER BY device_type', $sessions_t ) ) ),
			'os'         => $clean( $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT device_os FROM %i ORDER BY device_os', $sessions_t ) ) ),
			'browser'    => $clean( $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT device_browser FROM %i ORDER BY device_browser', $sessions_t ) ) ),
			'post_types' => array_map(
				function ( $row ) {
					return array(
						'value' => sanitize_key( (string) $row['value'] ),
						'label' => sanitize_text_field( '' !== (string) $row['label'] ? (string) $row['label'] : (string) $row['value'] ),
					);
				},
				(array) $types
			),
		);
	}
}
