<?php
/**
 * REST routes for the 11.0 admin app: apvc/v1/stats/*.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read-only statistics endpoints. Same capability as the admin menu.
 */
class APVC_Stats_Rest {

	/**
	 * Seconds a result is cached for the same range.
	 */
	const CACHE_TTL = 300;

	/**
	 * Register on rest_api_init.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Route arguments shared by every stats route.
	 *
	 * @return array
	 */
	private static function range_args() {
		$date = array(
			'type'              => 'string',
			'required'          => true,
			'validate_callback' => array( __CLASS__, 'validate_day' ),
			'sanitize_callback' => 'sanitize_text_field',
		);
		return array(
			'start'   => $date,
			'end'     => $date,
			'compare' => array(
				'type'    => 'boolean',
				'default' => false,
			),
		);
	}

	/**
	 * A real calendar day as Y-m-d.
	 *
	 * @param mixed $value Value.
	 * @return true|WP_Error
	 */
	public static function validate_day( $value ) {
		$day = is_string( $value ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $value ) : false;
		if ( ! $day || $day->format( 'Y-m-d' ) !== $value ) {
			return new WP_Error( 'rest_invalid_param', __( 'Dates must be given as YYYY-MM-DD.', 'advanced-page-visit-counter' ), array( 'status' => 400 ) );
		}
		return true;
	}

	/**
	 * Register the routes.
	 */
	public static function register_routes() {
		$namespace  = 'apvc/' . APVC_REST_VERSION;
		$permission = array( 'APVC_Admin_Rest_API', 'can_manage' );

		register_rest_route(
			$namespace,
			'/stats/overview',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'overview' ),
				'permission_callback' => $permission,
				'args'                => self::range_args(),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/top-pages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'top_pages' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + array(
					'limit' => array(
						'type'    => 'integer',
						'default' => 10,
						'minimum' => 1,
						'maximum' => 50,
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/breakdown',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'breakdown' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + array(
					'dimension' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => APVC_Stats::DIMENSIONS,
					),
					'limit'     => array(
						'type'    => 'integer',
						'default' => 10,
						'minimum' => 1,
						'maximum' => 100,
					),
				),
			)
		);

		$paging = array(
			'page'     => array(
				'type'    => 'integer',
				'default' => 1,
				'minimum' => 1,
			),
			'per_page' => array(
				'type'    => 'integer',
				'default' => 20,
				'minimum' => 1,
				'maximum' => 100,
			),
		);
		$text   = array(
			'type'              => 'string',
			'default'           => '',
			'maxLength'         => 100,
			'sanitize_callback' => 'sanitize_text_field',
		);

		register_rest_route(
			$namespace,
			'/stats/pages',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'pages' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + $paging + array(
					'post_type' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_key',
					),
					'search'    => $text,
				),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/page-views',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'page_views' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + $paging + array(
					'id'      => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
					'device'  => $text,
					'os'      => $text,
					'browser' => $text,
				),
			)
		);

		$limit = array(
			'type'    => 'integer',
			'default' => 10,
			'minimum' => 1,
			'maximum' => 100,
		);

		register_rest_route(
			$namespace,
			'/stats/entry-exit',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'entry_exit' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + array(
					'which' => array(
						'type'    => 'string',
						'default' => 'entry',
						'enum'    => array( 'entry', 'exit' ),
					),
					'limit' => $limit,
				),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/sources',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'sources' ),
				'permission_callback' => $permission,
				'args'                => self::range_args(),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/authors',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'authors' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + array( 'limit' => $limit ),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/terms',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'terms' ),
				'permission_callback' => $permission,
				'args'                => self::range_args() + array(
					'taxonomy' => array(
						'type'    => 'string',
						'default' => 'category',
						'enum'    => array( 'category', 'post_tag' ),
					),
					'limit'    => $limit,
				),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/post/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'post' ),
				'permission_callback' => array( __CLASS__, 'can_see_post' ),
				'args'                => array(
					'id' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 1,
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/stats/filters',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'filters' ),
				'permission_callback' => $permission,
			)
		);
	}

	/**
	 * Pages viewed in the range, paged, for the Reports screen.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function pages( WP_REST_Request $request ) {
		$range  = new APVC_Stats( $request['start'], $request['end'] );
		$result = $range->pages(
			array(
				'post_type' => $request['post_type'],
				'search'    => $request['search'],
				'page'      => (int) $request['page'],
				'per_page'  => (int) $request['per_page'],
			)
		);
		if ( $request['compare'] && $result['rows'] ) {
			$before = $range->previous()->views_for_pages( wp_list_pluck( $result['rows'], 'id' ) );
			foreach ( $result['rows'] as &$row ) {
				$row['previous_views'] = isset( $before[ $row['id'] ] ) ? $before[ $row['id'] ] : 0;
			}
			unset( $row );
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Add the previous period's value of one field to each row, matched on a key.
	 *
	 * @param array[] $rows   This period.
	 * @param array[] $before Previous period.
	 * @param string  $key    Field that identifies a row.
	 * @param string  $field  Field to compare.
	 * @return array[]
	 */
	private static function add_previous( $rows, $before, $key, $field ) {
		$map = array();
		foreach ( $before as $row ) {
			$map[ (string) $row[ $key ] ] = (int) $row[ $field ];
		}
		foreach ( $rows as &$row ) {
			$id                   = (string) $row[ $key ];
			$row[ 'previous_' . $field ] = isset( $map[ $id ] ) ? $map[ $id ] : 0;
		}
		unset( $row );
		return $rows;
	}

	/**
	 * Arguments every range route caches on.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param string[]        $extra   Other parameters that change the result.
	 * @return array
	 */
	private static function cache_args( WP_REST_Request $request, $extra = array() ) {
		$args = array(
			'start'   => $request['start'],
			'end'     => $request['end'],
			'compare' => (bool) $request['compare'],
		);
		foreach ( $extra as $name ) {
			$args[ $name ] = $request[ $name ];
		}
		return $args;
	}

	/**
	 * Entry or exit pages.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function entry_exit( WP_REST_Request $request ) {
		$args = self::cache_args( $request, array( 'which', 'limit' ) );
		return rest_ensure_response(
			self::cached(
				'entry-exit',
				$args,
				function () use ( $args ) {
					$range = new APVC_Stats( $args['start'], $args['end'] );
					$rows  = $range->entry_exit( $args['which'], (int) $args['limit'] );
					if ( $args['compare'] && $rows ) {
						$rows = self::add_previous( $rows, $range->previous()->entry_exit( $args['which'], 500 ), 'id', 'visits' );
					}
					return array( 'rows' => $rows );
				}
			)
		);
	}

	/**
	 * Traffic-source groups and the sites behind them.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function sources( WP_REST_Request $request ) {
		$args = self::cache_args( $request );
		return rest_ensure_response(
			self::cached(
				'sources',
				$args,
				function () use ( $args ) {
					$range = new APVC_Stats( $args['start'], $args['end'] );
					$data  = $range->sources();
					if ( $args['compare'] ) {
						$before         = $range->previous()->sources();
						$data['groups'] = self::add_previous( $data['groups'], $before['groups'], 'key', 'visits' );
						$sites          = array_map(
							function ( $row ) {
								$row['id'] = $row['group'] . '|' . $row['label'];
								return $row;
							},
							$data['sites']
						);
						$before_sites   = array_map(
							function ( $row ) {
								$row['id'] = $row['group'] . '|' . $row['label'];
								return $row;
							},
							$before['sites']
						);
						$data['sites']  = self::add_previous( $sites, $before_sites, 'id', 'visits' );
					}
					return $data;
				}
			)
		);
	}

	/**
	 * Views per author.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function authors( WP_REST_Request $request ) {
		$args = self::cache_args( $request, array( 'limit' ) );
		return rest_ensure_response(
			self::cached(
				'authors',
				$args,
				function () use ( $args ) {
					$range = new APVC_Stats( $args['start'], $args['end'] );
					$rows  = $range->authors( (int) $args['limit'] );
					if ( $args['compare'] && $rows ) {
						$rows = self::add_previous( $rows, $range->previous()->authors( 500 ), 'id', 'views' );
					}
					return array( 'rows' => $rows );
				}
			)
		);
	}

	/**
	 * Views per category or tag.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function terms( WP_REST_Request $request ) {
		$args = self::cache_args( $request, array( 'taxonomy', 'limit' ) );
		return rest_ensure_response(
			self::cached(
				'terms',
				$args,
				function () use ( $args ) {
					$range = new APVC_Stats( $args['start'], $args['end'] );
					$rows  = $range->terms( $args['taxonomy'], (int) $args['limit'] );
					if ( $args['compare'] && $rows ) {
						$rows = self::add_previous( $rows, $range->previous()->terms( $args['taxonomy'], 500 ), 'id', 'views' );
					}
					return array( 'rows' => $rows );
				}
			)
		);
	}

	/**
	 * Who may see one post's numbers: anyone who can see the reports, and the
	 * people who can edit that post (its author, editors).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function can_see_post( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		if ( APVC_Admin_Rest_API::can_manage() ) {
			return true;
		}
		return $post_id > 0 && current_user_can( 'edit_post', $post_id ) && (bool) apply_filters( 'apvc_editors_see_post_stats', true, $post_id );
	}

	/**
	 * One post's numbers for the editor panel: all time, today, the last 30
	 * days against the 30 before, views per day and traffic sources.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function post( WP_REST_Request $request ) {
		$post_id = (int) $request['id'];
		if ( ! get_post( $post_id ) ) {
			return new WP_Error( 'rest_post_invalid_id', __( 'Invalid post ID.', 'advanced-page-visit-counter' ), array( 'status' => 404 ) );
		}

		return rest_ensure_response(
			self::cached(
				'post',
				array(
					'id'    => $post_id,
					'today' => wp_date( 'Y-m-d' ),
				),
				function () use ( $post_id ) {
					$today  = new DateTimeImmutable( 'today', wp_timezone() );
					$range  = new APVC_Stats( $today->modify( '-29 days' )->format( 'Y-m-d' ), $today->format( 'Y-m-d' ) );
					$daily  = $range->daily( $post_id );
					$before = $range->previous()->daily( $post_id );
					$counts = APVC_Blocks::post_counts( $post_id );
					return array(
						'all_time' => (int) $counts['total'],
						'today'    => (int) $counts['today'],
						'views'    => array_sum( $daily['views'] ),
						'previous' => array_sum( $before['views'] ),
						'daily'    => array(
							'dates' => $daily['dates'],
							'views' => $daily['views'],
						),
						'sources'  => $range->sources( $post_id )['groups'],
					);
				}
			)
		);
	}

	/**
	 * Single views of one page, paged.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function page_views( WP_REST_Request $request ) {
		$range  = new APVC_Stats( $request['start'], $request['end'] );
		$result = $range->page_views(
			(int) $request['id'],
			array(
				'device'   => $request['device'],
				'os'       => $request['os'],
				'browser'  => $request['browser'],
				'page'     => (int) $request['page'],
				'per_page' => (int) $request['per_page'],
			)
		);
		if ( null === $result['page'] ) {
			return new WP_Error( 'apvc_not_found', __( 'That page has no recorded views.', 'advanced-page-visit-counter' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Values for the report filters.
	 *
	 * @return WP_REST_Response
	 */
	public static function filters() {
		return rest_ensure_response( self::cached( 'filters', array(), array( 'APVC_Stats', 'filter_options' ) ) );
	}

	/**
	 * Cache a result for a short time, keyed on the route and its arguments.
	 *
	 * @param string   $route Route name.
	 * @param array    $args  Arguments that change the result.
	 * @param callable $build Builds the result.
	 * @return mixed
	 */
	private static function cached( $route, $args, $build ) {
		$key    = 'apvc_stats_' . md5( $route . wp_json_encode( $args ) );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return $cached;
		}
		$result = call_user_func( $build );
		set_transient( $key, $result, self::CACHE_TTL );
		return $result;
	}

	/**
	 * Totals and the daily series, with the previous period when asked.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function overview( WP_REST_Request $request ) {
		$args = array(
			'start'   => $request['start'],
			'end'     => $request['end'],
			'compare' => (bool) $request['compare'],
		);

		$data = self::cached(
			'overview',
			$args,
			function () use ( $args ) {
				$range = new APVC_Stats( $args['start'], $args['end'] );
				$out   = array(
					'range'  => array(
						'start' => $range->start->format( 'Y-m-d' ),
						'end'   => $range->end->format( 'Y-m-d' ),
						'days'  => $range->days(),
					),
					'totals' => $range->totals(),
					'daily'  => $range->daily(),
				);
				if ( $args['compare'] ) {
					$previous         = $range->previous();
					$out['previous']  = array(
						'range'  => array(
							'start' => $previous->start->format( 'Y-m-d' ),
							'end'   => $previous->end->format( 'Y-m-d' ),
						),
						'totals' => $previous->totals(),
						'daily'  => $previous->daily(),
					);
				}
				return $out;
			}
		);

		return rest_ensure_response( $data );
	}

	/**
	 * Most viewed pages, with the previous period's views when asked.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function top_pages( WP_REST_Request $request ) {
		$args = array(
			'start'   => $request['start'],
			'end'     => $request['end'],
			'compare' => (bool) $request['compare'],
			'limit'   => (int) $request['limit'],
		);

		$data = self::cached(
			'top-pages',
			$args,
			function () use ( $args ) {
				$range = new APVC_Stats( $args['start'], $args['end'] );
				$pages = $range->top_pages( $args['limit'] );
				if ( $args['compare'] && $pages ) {
					$before = $range->previous()->views_for_pages( wp_list_pluck( $pages, 'id' ) );
					foreach ( $pages as &$page ) {
						$page['previous_views'] = isset( $before[ $page['id'] ] ) ? $before[ $page['id'] ] : 0;
					}
					unset( $page );
				}
				return array( 'pages' => $pages );
			}
		);

		return rest_ensure_response( $data );
	}

	/**
	 * Visits grouped by country, device, browser, operating system or referrer.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function breakdown( WP_REST_Request $request ) {
		$args = self::cache_args( $request, array( 'dimension', 'limit' ) );

		$data = self::cached(
			'breakdown',
			$args,
			function () use ( $args ) {
				$range = new APVC_Stats( $args['start'], $args['end'] );
				$rows  = $range->breakdown( $args['dimension'], (int) $args['limit'] );
				if ( $args['compare'] && $rows ) {
					$rows = self::add_previous( $rows, $range->previous()->breakdown( $args['dimension'], 500 ), 'label', 'visits' );
				}
				return array( 'rows' => $rows );
			}
		);

		return rest_ensure_response( $data );
	}
}
