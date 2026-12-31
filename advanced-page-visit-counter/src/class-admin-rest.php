<?php
/**
 * REST routes for the 11.0 admin app: settings, tools and counters.
 *
 * Settings keep the option names and value formats the plugin has always
 * used, so saved settings carry over and the front end reads them as before.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings, maintenance tools and counter shortcodes for the admin app.
 */
class APVC_Admin_Rest {

	/**
	 * Register on rest_api_init.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Setting groups: option name, fields and their defaults.
	 *
	 * Field types: bool ('on' or ''), enum, int (min/max), text, color, and
	 * list (an array whose items are checked against "items").
	 *
	 * @return array[]
	 */
	public static function groups() {
		$groups = array(
			'tracking'   => array(
				'option' => 'apvc_basic_settings',
				'fields' => array(
					'apvc_enable_counter' => array(
						'type'    => 'bool',
						'default' => 'on',
					),
					'apvc_post_types'     => array(
						'type'    => 'list',
						'items'   => 'post_types',
						'default' => array( 'post', 'page' ),
					),
					'apvc_exclude_users'  => array(
						'type'    => 'list',
						'items'   => 'users',
						'default' => array(),
					),
					'apvc_exclude_posts'  => array(
						'type'    => 'list',
						'items'   => 'posts',
						'default' => array(),
					),
					'apvc_exclude_ips'    => array(
						'type'    => 'list',
						'items'   => 'ips',
						'default' => array(),
					),
				),
			),
			'advanced'   => array(
				'option' => 'apvc_advanced_settings',
				'fields' => array(
					'apvc_show_shorthand_counter' => array(
						'type'    => 'bool',
						'default' => '',
					),
					'apvc_track_loggedin_users'   => array(
						'type'    => 'bool',
						'default' => '',
					),
				),
			),
			'visibility' => array(
				'option' => 'apvc_widget_visibility_settings',
				'fields' => array(
					'apvc_total_visits_cr_page' => array(
						'type'    => 'bool',
						'default' => '',
					),
					'apvc_show_total_counts'    => array(
						'type'    => 'bool',
						'default' => '',
					),
					'apvc_show_today_counts'    => array(
						'type'    => 'bool',
						'default' => 'on',
					),
				),
			),
			'template'   => array(
				'option' => 'apvc_widget_template_settings',
				'fields' => array(
					'apvc_widget_templates' => array(
						'type'    => 'enum',
						'choices' => array_merge( array( '-' ), array_keys( APVC_Shortcode_Templates::apvc_get_shortcode_templates() ) ),
						'default' => '-',
					),
				),
			),
			'widget'     => array(
				'option' => 'apvc_widget_settings',
				'fields' => array(
					'apvc_show_icon'                    => array(
						'type'    => 'bool',
						'default' => 'on',
					),
					'apvc_widget_display'               => array(
						'type'    => 'enum',
						'choices' => array( 'disable', 'above_the_content', 'below_the_content' ),
						'default' => 'disable',
					),
					'apvc_default_counter_text_color'   => array(
						'type'    => 'color',
						'default' => '#000000',
					),
					'apvc_default_counter_border_color' => array(
						'type'    => 'color',
						'default' => '#000000',
					),
					'apvc_default_background_color'     => array(
						'type'    => 'color',
						'default' => '#E5E5E59E',
					),
					'apvc_default_border_radius'        => array(
						'type'    => 'int',
						'min'     => 0,
						'max'     => 20,
						'default' => 5,
					),
					'apvc_default_border_style'         => array(
						'type'    => 'enum',
						'choices' => array( 'none', 'dotted', 'dashed', 'solid', 'double' ),
						'default' => 'solid',
					),
					'apvc_default_font_style'           => array(
						'type'    => 'enum',
						'choices' => array( 'normal', 'bold', 'italic' ),
						'default' => 'normal',
					),
					'apvc_default_border_width'         => array(
						'type'    => 'int',
						'min'     => 0,
						'max'     => 20,
						'default' => 2,
					),
					'apvc_widget_display_fe'            => array(
						'type'    => 'enum',
						'choices' => array( 'left', 'right', 'center' ),
						'default' => 'center',
					),
					'apvc_widget_width'                 => array(
						'type'    => 'int',
						'min'     => 10,
						'max'     => 5000,
						'default' => 300,
					),
					'apvc_widget_padding'               => array(
						'type'    => 'int',
						'min'     => 0,
						'max'     => 1000,
						'default' => 5,
					),
					'apvc_default_label'                => array(
						'type'    => 'text',
						'default' => __( 'Total Visits:', 'advanced-page-visit-counter' ),
					),
					'apvc_today_label'                  => array(
						'type'    => 'text',
						'default' => __( "Today's Visits:", 'advanced-page-visit-counter' ),
					),
					'apvc_total_counts_label'           => array(
						'type'    => 'text',
						'default' => __( 'All time total visits:', 'advanced-page-visit-counter' ),
					),
				),
			),
		);

		/**
		 * Filters the settings groups shown in the admin app.
		 *
		 * @param array[] $groups Groups keyed by id.
		 */
		return apply_filters( 'apvc_settings_groups', $groups );
	}

	/**
	 * Register the routes.
	 */
	public static function register_routes() {
		$namespace  = 'apvc/' . APVC_REST_VERSION;
		$permission = array( 'APVC_Admin_Rest_API', 'can_manage' );
		$group      = array(
			'type'     => 'string',
			'required' => true,
			'enum'     => array_merge( array_keys( self::groups() ), array( 'data', 'email' ) ),
		);

		register_rest_route(
			$namespace,
			'/email-reports/test',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'email_test' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$namespace,
			'/email-reports/preview',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'email_preview' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$namespace,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_settings' ),
					'permission_callback' => $permission,
					'args'                => array(
						'group'  => $group,
						'values' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/settings/reset',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'reset_settings' ),
				'permission_callback' => $permission,
				'args'                => array( 'group' => $group ),
			)
		);

		register_rest_route(
			$namespace,
			'/settings/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'search' ),
				'permission_callback' => $permission,
				'args'                => array(
					'type'   => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'users', 'posts' ),
					),
					'search' => array(
						'type'              => 'string',
						'default'           => '',
						'maxLength'         => 100,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/tools/geo-update',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'geo_update' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$namespace,
			'/tools/delete-all',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'delete_all' ),
				'permission_callback' => $permission,
				'args'                => array(
					'confirm' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'DELETE' ),
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/tools/legacy',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'legacy' ),
				'permission_callback' => $permission,
				'args'                => array(
					'action' => array(
						'type'     => 'string',
						'required' => true,
						'enum'     => array( 'fresh', 'clean' ),
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/pages/(?P<id>\d+)/starting-count',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'set_starting_count' ),
				'permission_callback' => $permission,
				'args'                => array(
					'id'    => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
					'count' => array(
						'type'     => 'integer',
						'required' => true,
						'minimum'  => 0,
						'maximum'  => 1000000000,
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/counters',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_counters' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'save_counter' ),
					'permission_callback' => $permission,
					'args'                => array(
						'title' => array(
							'type'              => 'string',
							'required'          => true,
							'minLength'         => 1,
							'maxLength'         => 200,
							'sanitize_callback' => 'sanitize_text_field',
						),
						'attrs' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/counters/preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'preview_counter' ),
				'permission_callback' => $permission,
				'args'                => array(
					'attrs' => array(
						'type'     => 'object',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			$namespace,
			'/counters/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'delete_counter' ),
				'permission_callback' => $permission,
				'args'                => array(
					'id' => array(
						'type'    => 'integer',
						'minimum' => 1,
					),
				),
			)
		);
	}

	/**
	 * Saved values of one group, with defaults for anything missing.
	 *
	 * @param array $group Group definition.
	 * @return array
	 */
	private static function group_values( $group ) {
		$saved = get_option( $group['option'], array() );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = array();
		foreach ( $group['fields'] as $key => $field ) {
			if ( array_key_exists( $key, $saved ) && null !== $saved[ $key ] ) {
				$out[ $key ] = 'list' === $field['type'] ? array_values( (array) $saved[ $key ] ) : $saved[ $key ];
			} elseif ( array() !== $saved && 'bool' === $field['type'] ) {
				// The old forms left an unticked box out of the option entirely.
				$out[ $key ] = '';
			} else {
				$out[ $key ] = $field['default'];
			}
			if ( 'bool' === $field['type'] ) {
				$out[ $key ] = 'on' === $out[ $key ] ? 'on' : '';
			}
		}
		return $out;
	}

	/**
	 * One submitted value, checked against its field.
	 *
	 * @param array $field Field definition.
	 * @param mixed $value Submitted value.
	 * @return mixed
	 */
	private static function clean_value( $field, $value ) {
		switch ( $field['type'] ) {
			case 'bool':
				return ( true === $value || 'on' === $value || '1' === $value || 1 === $value ) ? 'on' : '';
			case 'enum':
				$value = is_scalar( $value ) ? (string) $value : '';
				return in_array( $value, $field['choices'], true ) ? $value : $field['default'];
			case 'int':
				$value = is_numeric( $value ) ? (int) $value : (int) $field['default'];
				return max( $field['min'], min( $field['max'], $value ) );
			case 'color':
				$value = is_string( $value ) ? trim( $value ) : '';
				return preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value ) ? $value : $field['default'];
			case 'text':
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : $field['default'];
			case 'list':
				return self::clean_list( $field['items'], is_array( $value ) ? $value : array() );
		}
		return $field['default'];
	}

	/**
	 * A list setting, keeping only items that exist.
	 *
	 * @param string $items What the list holds.
	 * @param array  $value Submitted items.
	 * @return array
	 */
	private static function clean_list( $items, $value ) {
		$value = array_filter( array_map( 'strval', array_filter( $value, 'is_scalar' ) ), 'strlen' );
		switch ( $items ) {
			case 'post_types':
				return array_values( array_intersect( array_map( 'sanitize_key', $value ), array_keys( self::post_type_choices() ) ) );
			case 'users':
				return array_values( array_filter( array_unique( array_map( 'absint', $value ) ), 'get_userdata' ) );
			case 'posts':
				return array_values(
					array_filter(
						array_unique( array_map( 'absint', $value ) ),
						function ( $id ) {
							return $id && get_post( $id );
						}
					)
				);
			case 'ips':
				return array_values( (array) APVC_Admin_Helpers::extract( implode( ' ', $value ) ) );
			case 'roles':
				return array_values( array_intersect( array_map( 'sanitize_key', $value ), array_keys( wp_roles()->get_names() ) ) );
			case 'countries':
				return array_values( array_intersect( array_map( 'sanitize_text_field', $value ), array_values( APVC_Shortcode_Templates::get_country_names() ) ) );
		}
		return array();
	}

	/**
	 * Public post types, as value => label.
	 *
	 * @return array<string,string>
	 */
	private static function post_type_choices() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			$out[ $type->name ] = $type->labels->singular_name;
		}
		return $out;
	}

	/**
	 * Labels for the users and posts already chosen in the tracking group.
	 *
	 * @param array $values Tracking group values.
	 * @return array{users:array[],posts:array[]}
	 */
	private static function chosen_labels( $values ) {
		$users = array();
		foreach ( (array) ( $values['apvc_exclude_users'] ?? array() ) as $id ) {
			$user = get_userdata( absint( $id ) );
			if ( $user ) {
				$users[] = array(
					'value' => (string) $user->ID,
					'label' => $user->display_name . ' (' . $user->user_login . ')',
				);
			}
		}
		$posts = array();
		foreach ( (array) ( $values['apvc_exclude_posts'] ?? array() ) as $id ) {
			$post = get_post( absint( $id ) );
			if ( $post ) {
				$posts[] = array(
					'value' => (string) $post->ID,
					'label' => self::post_label( $post ),
				);
			}
		}
		return array(
			'users' => $users,
			'posts' => $posts,
		);
	}

	/**
	 * "Title (Type)" for a post.
	 *
	 * @param WP_Post $post Post.
	 * @return string
	 */
	private static function post_label( $post ) {
		$type  = get_post_type_object( $post->post_type );
		$title = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'advanced-page-visit-counter' );
		return wp_strip_all_tags( $title ) . ' (' . ( $type ? $type->labels->singular_name : $post->post_type ) . ')';
	}

	/**
	 * Every setting group with its values and the choices the screen needs.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_settings() {
		$values = array();
		foreach ( self::groups() as $id => $group ) {
			$values[ $id ] = self::group_values( $group );
		}
		$values['data']  = APVC_Data_Tools::get_settings();
		$values['email'] = APVC_Email_Reports::get_settings();

		$roles = array();
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$roles[] = array(
				'value' => $key,
				'label' => translate_user_role( $name ),
			);
		}

		$templates = array();
		foreach ( APVC_Shortcode_Templates::apvc_get_shortcode_templates() as $key => $template ) {
			$templates[] = array(
				'value' => $key,
				'label' => self::template_name( $template['name'] ),
			);
		}

		$post_types = array();
		foreach ( self::post_type_choices() as $key => $label ) {
			$post_types[] = array(
				'value' => $key,
				'label' => $label,
			);
		}

		$geo_date = get_option( 'apvc_geo_database_date', '' );

		return rest_ensure_response(
			array(
				'values'  => $values,
				'choices' => array(
					'post_types' => $post_types,
					'roles'      => $roles,
					'templates'  => $templates,
					'chosen'     => self::chosen_labels( $values['tracking'] ),
					'countries'  => isset( self::groups()['premium'] ) ? self::country_choices() : array(),
				),
				'geo'     => array(
					'present'     => file_exists( APVC_GEO_DB_FILE ),
					'updated'     => is_string( $geo_date ) ? $geo_date : '',
					'downloading' => (bool) get_option( 'apvc_is_database_downloading', false ),
				),
			)
		);
	}

	/**
	 * Countries as value/label pairs.
	 *
	 * @return array[]
	 */
	private static function country_choices() {
		$out = array();
		foreach ( APVC_Shortcode_Templates::get_country_names() as $name => $code ) {
			$out[] = array(
				'value' => $code,
				'label' => $name,
			);
		}
		return $out;
	}

	/**
	 * Save one group. Unknown keys are ignored; missing keys keep their value.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function save_settings( WP_REST_Request $request ) {
		$id     = $request['group'];
		$values = (array) $request['values'];

		if ( 'data' === $id ) {
			$saved = APVC_Data_Tools::get_settings();
			APVC_Data_Tools::save_settings(
				isset( $values['retention_months'] ) ? absint( $values['retention_months'] ) : $saved['retention_months'],
				isset( $values['delete_on_uninstall'] ) ? ( 'on' === $values['delete_on_uninstall'] ? 'on' : '' ) : $saved['delete_on_uninstall']
			);
			return rest_ensure_response( array( 'values' => APVC_Data_Tools::get_settings() ) );
		}
		if ( 'email' === $id ) {
			return rest_ensure_response( array( 'values' => APVC_Email_Reports::save_settings( $values ) ) );
		}

		$group   = self::groups()[ $id ];
		$current = self::group_values( $group );
		foreach ( $group['fields'] as $key => $field ) {
			if ( array_key_exists( $key, $values ) ) {
				$current[ $key ] = self::clean_value( $field, $values[ $key ] );
			}
		}
		update_option( $group['option'], $current );
		self::flush_counter_cache();

		return rest_ensure_response( array( 'values' => self::group_values( $group ) ) );
	}

	/**
	 * Put one group back to its defaults.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function reset_settings( WP_REST_Request $request ) {
		$id = $request['group'];
		if ( 'data' === $id ) {
			APVC_Data_Tools::save_settings( 0, '' );
			return rest_ensure_response( array( 'values' => APVC_Data_Tools::get_settings() ) );
		}
		if ( 'email' === $id ) {
			return rest_ensure_response( array( 'values' => APVC_Email_Reports::save_settings( array() ) ) );
		}
		$group    = self::groups()[ $id ];
		$defaults = wp_list_pluck( $group['fields'], 'default' );
		update_option( $group['option'], $defaults );
		self::flush_counter_cache();
		return rest_ensure_response( array( 'values' => self::group_values( $group ) ) );
	}

	/**
	 * Send a sample report to the signed-in user.
	 *
	 * @return WP_REST_Response|WP_Error
	 */
	public static function email_test() {
		$user = wp_get_current_user();
		if ( ! $user->exists() || ! is_email( $user->user_email ) ) {
			return new WP_Error( 'apvc_no_email', __( 'Your account has no email address.', 'advanced-page-visit-counter' ), array( 'status' => 400 ) );
		}
		$period = APVC_Email_Reports::sample_period();
		if ( ! APVC_Email_Reports::send( $period['start'], $period['end'], array( $user->user_email ) ) ) {
			return new WP_Error( 'apvc_mail_failed', __( 'WordPress could not send the email. Check that this site can send mail, for example with an SMTP plugin.', 'advanced-page-visit-counter' ), array( 'status' => 500 ) );
		}
		return rest_ensure_response(
			array(
				/* translators: %s: email address. */
				'message' => sprintf( __( 'A sample report was sent to %s.', 'advanced-page-visit-counter' ), $user->user_email ),
			)
		);
	}

	/**
	 * The HTML of a sample report, for the preview on the Settings screen.
	 *
	 * @return WP_REST_Response
	 */
	public static function email_preview() {
		$period = APVC_Email_Reports::sample_period();
		$report = APVC_Email_Reports::build( $period['start'], $period['end'] );
		return rest_ensure_response(
			array(
				'subject'    => $report['subject'],
				'html'       => $report['html'],
				'recipients' => APVC_Email_Reports::recipients(),
			)
		);
	}

	/**
	 * Counter markup on cached pages depends on settings; drop the plugin's caches.
	 */
	private static function flush_counter_cache() {
		if ( function_exists( 'wp_cache_flush_group' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( 'apvc' );
		}
	}

	/**
	 * Users or posts matching a search, for the exclusion fields.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function search( WP_REST_Request $request ) {
		$search = (string) $request['search'];
		$out    = array();
		if ( 'users' === $request['type'] ) {
			$users = get_users(
				array(
					'search'         => '' === $search ? '' : '*' . $search . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name', 'user_nicename' ),
					'number'         => 20,
					'fields'         => array( 'ID', 'display_name', 'user_login' ),
				)
			);
			foreach ( $users as $user ) {
				$out[] = array(
					'value' => (string) $user->ID,
					'label' => $user->display_name . ' (' . $user->user_login . ')',
				);
			}
		} else {
			$posts = get_posts(
				array(
					's'              => $search,
					'post_type'      => array_keys( self::post_type_choices() ),
					'post_status'    => 'any',
					'posts_per_page' => 20,
					'orderby'        => '' === $search ? 'date' : 'relevance',
				)
			);
			foreach ( $posts as $post ) {
				$out[] = array(
					'value' => (string) $post->ID,
					'label' => self::post_label( $post ),
				);
			}
		}
		return rest_ensure_response( array( 'items' => $out ) );
	}

	/**
	 * Download the location database again in the background.
	 *
	 * @return WP_REST_Response
	 */
	public static function geo_update() {
		$geo = new APVC_Geo_Database();
		$geo->maybe_dispatch_download_job();
		return rest_ensure_response( array( 'scheduled' => true ) );
	}

	/**
	 * Delete every recorded view and visit. Settings stay.
	 *
	 * @return WP_REST_Response
	 */
	public static function delete_all() {
		APVC_Query::reset_everything();
		self::clear_stats_cache();
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/**
	 * Finish the move from a pre-9.0 install: start fresh, or drop the old tables.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function legacy( WP_REST_Request $request ) {
		if ( 'clean' === $request['action'] ) {
			APVC_Migration::clean_old_stats();
		} else {
			APVC_Migration::start_fresh( 'fresh' );
			update_option( 'apvc_new_version_show_notice', 'no' );
		}
		return rest_ensure_response( array( 'done' => true ) );
	}

	/**
	 * Remove cached report results.
	 */
	public static function clear_stats_cache() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Deleting the plugin's own transients by prefix.
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_apvc_' ) . '%', $wpdb->esc_like( '_transient_timeout_apvc_' ) . '%' ) );
	}

	/**
	 * Set the number a page's counter starts from.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function set_starting_count( WP_REST_Request $request ) {
		$id = (int) $request['id'];
		if ( ! get_post( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return new WP_Error( 'apvc_forbidden', __( 'You cannot change this page.', 'advanced-page-visit-counter' ), array( 'status' => 403 ) );
		}
		APVC_Query::set_starting_count( $id, (int) $request['count'] );
		return rest_ensure_response(
			array(
				'id'    => $id,
				'count' => (int) get_post_meta( $id, 'apvc_starting_count', true ),
			)
		);
	}

	/**
	 * Shortcode attributes the counter builder may set, and how each is checked.
	 *
	 * @return array<string,string>
	 */
	private static function counter_attributes() {
		return array(
			'template'                       => 'template',
			'border_size'                    => 'int',
			'border_style'                   => 'text',
			'border_color'                   => 'color',
			'border_radius'                  => 'int',
			'font_color'                     => 'color',
			'background_color'               => 'color',
			'font_style'                     => 'text',
			'padding'                        => 'int',
			'width'                          => 'int',
			'for_specific_post'              => 'int',
			'show_current_page_total_visits' => 'bool',
			'counter_label'                  => 'text',
			'show_today_visits'              => 'bool',
			'today_counter_label'            => 'text',
			'show_global_visits'             => 'bool',
			'global_counter_label'           => 'text',
			'show_icon'                      => 'bool',
		);
	}

	/**
	 * A shortcode string built from checked attributes.
	 *
	 * @param array $attrs Submitted attributes.
	 * @return string
	 */
	private static function build_shortcode( $attrs ) {
		$templates = array_keys( APVC_Shortcode_Templates::apvc_get_shortcode_templates() );
		$content   = '';
		foreach ( self::counter_attributes() as $name => $type ) {
			if ( ! isset( $attrs[ $name ] ) || ! is_scalar( $attrs[ $name ] ) || '' === (string) $attrs[ $name ] ) {
				continue;
			}
			$value = (string) $attrs[ $name ];
			switch ( $type ) {
				case 'template':
					$value = in_array( $value, $templates, true ) ? $value : '';
					break;
				case 'int':
					$value = (string) absint( $value );
					break;
				case 'color':
					$value = preg_match( '/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value ) ? $value : '';
					break;
				case 'bool':
					$value = ( 'false' === $value || '0' === $value ) ? '' : 'yes';
					break;
				default:
					$value = sanitize_text_field( str_replace( array( '[', ']', '"' ), '', $value ) );
			}
			if ( '' === $value ) {
				continue;
			}
			if ( 'show_icon' === $name ) {
				$value = '1';
			}
			$content .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		return '[apvc_widget' . $content . ']';
	}

	/**
	 * Templates with a rendered preview, and the saved shortcodes.
	 *
	 * @return WP_REST_Response
	 */
	public static function get_counters() {
		$templates = array();
		foreach ( APVC_Shortcode_Templates::apvc_get_shortcode_templates() as $key => $template ) {
			$shortcode   = self::build_shortcode(
				array(
					'template'                       => $key,
					'show_current_page_total_visits' => 'yes',
					'counter_label'                  => __( 'Visits:', 'advanced-page-visit-counter' ),
					'show_today_visits'              => 'yes',
					'today_counter_label'            => __( 'Today:', 'advanced-page-visit-counter' ),
					'show_icon'                      => 'no' !== $template['icon'] ? 'yes' : '',
				)
			);
			$templates[] = array(
				'key'       => $key,
				'name'      => self::template_name( $template['name'] ),
				'pro'       => false !== strpos( $template['name'], '<span' ),
				'shortcode' => $shortcode,
				'preview'   => self::render( $shortcode ),
			);
		}

		$saved = array();
		foreach ( (array) APVC_Query::get_custom_shortcodes() as $row ) {
			$saved[] = array(
				'id'        => (int) $row->id,
				'title'     => sanitize_text_field( (string) $row->title ),
				'shortcode' => sanitize_text_field( (string) $row->shortcode ),
				'date'      => (string) $row->date,
			);
		}

		return rest_ensure_response(
			array(
				'templates'     => $templates,
				'saved'         => $saved,
				'moreTemplates' => ! apvc_fs()->can_use_premium_code(),
			)
		);
	}

	/**
	 * A template's name without the "Premium" badge markup.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	private static function template_name( $name ) {
		return trim( wp_strip_all_tags( (string) preg_replace( '#<span[^>]*>.*?</span>#s', '', (string) $name ) ) );
	}

	/**
	 * Shortcode output for the admin preview, as safe HTML.
	 *
	 * @param string $shortcode Shortcode.
	 * @return string
	 */
	private static function render( $shortcode ) {
		$allowed          = wp_kses_allowed_html( 'post' );
		$allowed['style'] = array();
		return wp_kses( do_shortcode( $shortcode ), $allowed );
	}

	/**
	 * Build and preview a counter shortcode.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function preview_counter( WP_REST_Request $request ) {
		$shortcode = self::build_shortcode( (array) $request['attrs'] );
		return rest_ensure_response(
			array(
				'shortcode' => $shortcode,
				'preview'   => self::render( $shortcode ),
			)
		);
	}

	/**
	 * Save a built shortcode under a name.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function save_counter( WP_REST_Request $request ) {
		$shortcode = self::build_shortcode( (array) $request['attrs'] );
		$id        = APVC_Query::save_shortcode( $request['title'], $shortcode );
		return rest_ensure_response(
			array(
				'id'        => (int) $id,
				'title'     => $request['title'],
				'shortcode' => $shortcode,
			)
		);
	}

	/**
	 * Delete a saved shortcode.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function delete_counter( WP_REST_Request $request ) {
		if ( ! APVC_Query::delete_shortcode( (int) $request['id'] ) ) {
			return new WP_Error( 'apvc_not_found', __( 'That shortcode no longer exists.', 'advanced-page-visit-counter' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( array( 'deleted' => true ) );
	}
}
