<?php
/**
 * Blocks: registration and the data they show.
 *
 * The blocks are built from blocks/src into blocks/build and rendered on the
 * server (render.php next to each block.json). Pro blocks live under
 * blocks/*\/premium/ and are registered from src/premium/class-pro-blocks.php.
 *
 * Numbers shown to visitors are cached for a few minutes.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin's own tables; results are cached in self::remember().

/**
 * Block registration and data.
 */
class APVC_Blocks {

	/**
	 * Free blocks, by folder under blocks/build.
	 */
	const BLOCKS = array( 'view-counter', 'popular-posts', 'site-stats' );

	/**
	 * Seconds that block numbers are cached.
	 */
	const TTL = 300;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the free blocks.
	 */
	public static function register() {
		foreach ( self::BLOCKS as $block ) {
			self::register_folder( $block );
		}
	}

	/**
	 * Register one built block folder, if it was built.
	 *
	 * @param string $folder Path under blocks/build.
	 */
	public static function register_folder( $folder ) {
		$dir = APVC_PLUGIN_DIR . 'blocks/build/' . $folder;
		if ( file_exists( $dir . '/block.json' ) ) {
			register_block_type( $dir );
		}
	}

	/**
	 * Cache a computed value for a few minutes.
	 *
	 * The key starts with apvc_ so "Delete all statistics" clears it too.
	 *
	 * @param string   $name     Short name.
	 * @param array    $args     Arguments that change the result.
	 * @param callable $callback Computes the value.
	 * @param int      $ttl      Seconds.
	 * @return mixed
	 */
	public static function remember( $name, $args, $callback, $ttl = self::TTL ) {
		$key    = 'apvc_blk_' . $name . '_' . md5( wp_json_encode( $args ) );
		$cached = get_transient( $key );
		if ( false !== $cached ) {
			return $cached;
		}
		$value = call_user_func( $callback );
		set_transient( $key, $value, $ttl );
		return $value;
	}

	/**
	 * A count for display: 1,234 or, short, 1.2K.
	 *
	 * @param int  $count Count.
	 * @param bool $short Short form.
	 * @return string
	 */
	public static function format( $count, $short = false ) {
		$count = (int) $count;
		if ( ! $short || $count < 1000 ) {
			return number_format_i18n( $count );
		}
		$units = array(
			1000000000 => _x( 'B', 'billions, short', 'advanced-page-visit-counter' ),
			1000000    => _x( 'M', 'millions, short', 'advanced-page-visit-counter' ),
			1000       => _x( 'K', 'thousands, short', 'advanced-page-visit-counter' ),
		);
		foreach ( $units as $size => $unit ) {
			if ( $count >= $size ) {
				$value = floor( $count / $size * 10 ) / 10;
				return number_format_i18n( $value, ( floor( $value ) === $value ) ? 0 : 1 ) . $unit;
			}
		}
		return number_format_i18n( $count );
	}

	/**
	 * The word after a count. The default label "views" is translated and
	 * agrees with the number; a label the site owner typed is kept as typed.
	 *
	 * @param string $label Label from the block.
	 * @param int    $count Count it follows.
	 * @return string
	 */
	public static function views_label( $label, $count ) {
		if ( 'views' === $label ) {
			return _n( 'view', 'views', (int) $count, 'advanced-page-visit-counter' );
		}
		return (string) $label;
	}

	/**
	 * Start of today in the site's time zone, as a UTC datetime string.
	 *
	 * @param int $days_ago 0 for today.
	 * @return string
	 */
	public static function day_start_utc( $days_ago = 0 ) {
		$start = new DateTimeImmutable( 'today', wp_timezone() );
		if ( $days_ago ) {
			$start = $start->modify( '-' . absint( $days_ago ) . ' days' );
		}
		return $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * A post's views: all time (with its starting count) and today.
	 *
	 * @param int $post_id Post ID.
	 * @return array{total:int,today:int}
	 */
	public static function post_counts( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return array(
				'total' => 0,
				'today' => 0,
			);
		}
		return self::remember(
			'post',
			array( $post_id, wp_date( 'Y-m-d' ) ),
			function () use ( $post_id ) {
				global $wpdb;
				$total = (int) $wpdb->get_var(
					$wpdb->prepare(
						"SELECT views FROM %i WHERE singular_id = %d AND type = 'singular'",
						APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ),
						$post_id
					)
				);
				$today = (int) $wpdb->get_var(
					$wpdb->prepare(
						'SELECT COUNT(*) FROM %i WHERE page_id = %d AND viewed_at >= %s',
						APVC_Query::get_table_name( APVC_Query::VIEWS ),
						$post_id,
						self::day_start_utc()
					)
				);
				return array(
					'total' => $total + absint( get_post_meta( $post_id, 'apvc_starting_count', true ) ),
					'today' => $today,
				);
			},
			60
		);
	}

	/**
	 * Most viewed published posts.
	 *
	 * @param array $args { number, period (days, 0 for all time), post_type, category, skip_post }.
	 * @return array[] Rows of id and views.
	 */
	public static function popular( $args ) {
		$args = array(
			'number'    => max( 1, min( 20, absint( $args['number'] ?? 5 ) ) ),
			'period'    => in_array( absint( $args['period'] ?? 30 ), array( 0, 1, 7, 30, 90, 365 ), true ) ? absint( $args['period'] ?? 30 ) : 30,
			'post_type' => sanitize_key( $args['post_type'] ?? 'post' ),
			'category'  => absint( $args['category'] ?? 0 ),
			'skip_post' => absint( $args['skip_post'] ?? 0 ),
		);
		return self::remember(
			'popular',
			$args,
			function () use ( $args ) {
				global $wpdb;
				if ( 0 === $args['period'] ) {
					$rows = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT d.singular_id AS id, d.views + COALESCE( CAST( m.meta_value AS UNSIGNED ), 0 ) AS views
							FROM %i AS d
							INNER JOIN %i AS p ON p.ID = d.singular_id
							LEFT JOIN %i AS m ON m.post_id = d.singular_id AND m.meta_key = 'apvc_starting_count'
							WHERE d.type = 'singular' AND p.post_status = 'publish' AND p.post_password = ''
								AND ( %s = '' OR p.post_type = %s )
								AND p.ID <> %d
								AND ( %d = 0 OR EXISTS (
									SELECT 1 FROM %i AS tr INNER JOIN %i AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
									WHERE tr.object_id = p.ID AND tt.taxonomy = 'category' AND tt.term_id = %d
								) )
							ORDER BY views DESC, d.singular_id DESC LIMIT %d",
							APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ),
							$wpdb->posts,
							$wpdb->postmeta,
							$args['post_type'],
							$args['post_type'],
							$args['skip_post'],
							$args['category'],
							$wpdb->term_relationships,
							$wpdb->term_taxonomy,
							$args['category'],
							$args['number']
						),
						ARRAY_A
					);
				} else {
					$rows = $wpdb->get_results(
						$wpdb->prepare(
							"SELECT v.page_id AS id, COUNT(*) AS views
							FROM %i AS v
							INNER JOIN %i AS d ON d.id = v.page AND d.type = 'singular'
							INNER JOIN %i AS p ON p.ID = v.page_id
							WHERE v.viewed_at >= %s AND p.post_status = 'publish' AND p.post_password = ''
								AND ( %s = '' OR p.post_type = %s )
								AND p.ID <> %d
								AND ( %d = 0 OR EXISTS (
									SELECT 1 FROM %i AS tr INNER JOIN %i AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
									WHERE tr.object_id = p.ID AND tt.taxonomy = 'category' AND tt.term_id = %d
								) )
							GROUP BY v.page_id ORDER BY views DESC, v.page_id DESC LIMIT %d",
							APVC_Query::get_table_name( APVC_Query::VIEWS ),
							APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ),
							$wpdb->posts,
							self::day_start_utc( $args['period'] - 1 ),
							$args['post_type'],
							$args['post_type'],
							$args['skip_post'],
							$args['category'],
							$wpdb->term_relationships,
							$wpdb->term_taxonomy,
							$args['category'],
							$args['number']
						),
						ARRAY_A
					);
				}
				return array_map(
					function ( $row ) {
						return array(
							'id'    => (int) $row['id'],
							'views' => (int) $row['views'],
						);
					},
					(array) $rows
				);
			}
		);
	}

	/**
	 * Whole-site numbers.
	 *
	 * @return array{views:int,visitors:int,today:int}
	 */
	public static function site_counts() {
		return self::remember(
			'site',
			array( wp_date( 'Y-m-d' ) ),
			function () {
				global $wpdb;
				return array(
					'views'    => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(views) FROM %i', APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ) ) ),
					'visitors' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT visitor_id) FROM %i WHERE visitor_id IS NOT NULL', APVC_Query::get_table_name( APVC_Query::SESSIONS ) ) ),
					'today'    => (int) $wpdb->get_var(
						$wpdb->prepare(
							'SELECT COUNT(*) FROM %i WHERE viewed_at >= %s',
							APVC_Query::get_table_name( APVC_Query::VIEWS ),
							self::day_start_utc()
						)
					),
				);
			}
		);
	}

	/**
	 * A ranked list of posts, shared by Popular Posts and Trending Now.
	 *
	 * @param array[]  $rows       Rows with an id.
	 * @param array    $attributes Block attributes (heading, showRank, showThumbnail, showViews).
	 * @param string   $class_name The block's own class.
	 * @param callable $meta       Returns the plain text shown after a title.
	 * @param string   $empty_text Shown in the editor when there are no rows.
	 * @return string HTML.
	 */
	public static function post_list( $rows, $attributes, $class_name, $meta, $empty_text ) {
		$items = '';
		foreach ( $rows as $row ) {
			$post = get_post( $row['id'] );
			if ( ! $post ) {
				continue;
			}
			$thumb = '';
			if ( ! empty( $attributes['showThumbnail'] ) ) {
				$thumb = has_post_thumbnail( $post )
					? get_the_post_thumbnail( $post, 'thumbnail', array( 'class' => 'apvc-post-list__thumb', 'alt' => '' ) )
					: '<span class="apvc-post-list__thumb apvc-post-list__thumb--empty" aria-hidden="true"></span>';
			}
			$items .= sprintf(
				'<li class="apvc-post-list__item">%1$s<span class="apvc-post-list__body"><a class="apvc-post-list__title" href="%2$s">%3$s</a>%4$s</span></li>',
				$thumb,
				esc_url( get_permalink( $post ) ),
				esc_html( get_the_title( $post ) ? get_the_title( $post ) : __( '(no title)', 'advanced-page-visit-counter' ) ),
				empty( $attributes['showViews'] ) ? '' : '<span class="apvc-post-list__meta">' . esc_html( call_user_func( $meta, $row ) ) . '</span>'
			);
		}

		$heading = empty( $attributes['heading'] ) ? '' : '<h2 class="apvc-post-list__heading">' . esc_html( $attributes['heading'] ) . '</h2>';
		if ( '' === $items ) {
			$body = '<p class="apvc-post-list__empty">' . esc_html( $empty_text ) . '</p>';
		} else {
			$body = sprintf(
				'<ol class="apvc-post-list__items%1$s">%2$s</ol>',
				empty( $attributes['showRank'] ) ? ' apvc-post-list__items--plain' : '',
				$items
			);
		}

		return sprintf(
			'<div %1$s>%2$s</div>',
			self::wrapper_attributes( array( 'class' => 'apvc-post-list ' . $class_name ) ),
			wp_kses( $heading . $body, self::allowed_html() )
		);
	}

	/**
	 * The post a block is about: its context, else the current post.
	 *
	 * @param WP_Block|null $block Block.
	 * @return int 0 when there is none.
	 */
	public static function context_post_id( $block ) {
		if ( $block instanceof WP_Block && ! empty( $block->context['postId'] ) ) {
			return absint( $block->context['postId'] );
		}
		if ( is_singular() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return absint( get_the_ID() );
		}
		return 0;
	}

	/**
	 * Whether this render is the block editor's preview (the block-renderer
	 * REST route), not a page or a REST post's rendered content.
	 *
	 * @return bool
	 */
	public static function is_editor_preview() {
		global $wp;
		if ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST || ! isset( $wp->query_vars['rest_route'] ) ) {
			return false;
		}
		return 0 === strpos( (string) $wp->query_vars['rest_route'], '/wp/v2/block-renderer/' );
	}

	/**
	 * The block's wrapper attributes. In the editor preview the editor draws
	 * the wrapper (with colours and spacing), so only a plain class is sent.
	 *
	 * @param array $extra Extra attributes, such as a class.
	 * @return string Escaped attributes.
	 */
	public static function wrapper_attributes( $extra = array() ) {
		if ( self::is_editor_preview() ) {
			$class = 'apvc-block-preview' . ( empty( $extra['class'] ) ? '' : ' ' . $extra['class'] );
			return 'class="' . esc_attr( $class ) . '"';
		}
		return get_block_wrapper_attributes( $extra );
	}

	/**
	 * Markup the blocks print: post HTML plus the inline SVG they draw.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$svg = array(
			'class'               => true,
			'width'               => true,
			'height'              => true,
			'viewbox'             => true,
			'fill'                => true,
			'stroke'              => true,
			'stroke-width'        => true,
			'stroke-linecap'      => true,
			'stroke-linejoin'     => true,
			'aria-hidden'         => true,
			'aria-label'          => true,
			'role'                => true,
			'focusable'           => true,
			'preserveaspectratio' => true,
		);
		$shape = array(
			'd'                  => true,
			'cx'                 => true,
			'cy'                 => true,
			'r'                  => true,
			'points'             => true,
			'class'              => true,
			'fill'               => true,
			'stroke'             => true,
			'stroke-width'       => true,
			'fill-opacity'       => true,
			'vector-effect'      => true,
			'stroke-linecap'     => true,
			'stroke-linejoin'    => true,
		);
		return array_merge(
			wp_kses_allowed_html( 'post' ),
			array(
				'svg'      => $svg,
				'path'     => $shape,
				'circle'   => $shape,
				'polyline' => $shape,
				'title'    => array(),
			)
		);
	}

	/**
	 * The eye icon, sized by the text around it.
	 *
	 * @return string
	 */
	public static function icon() {
		return '<svg class="apvc-block-icon" width="1em" height="1em" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12c3-6 6.5-8 10-8s7 2 10 8c-3 6-6.5 8-10 8s-7-2-10-8z"/><circle cx="12" cy="12" r="3"/></svg>';
	}
}
