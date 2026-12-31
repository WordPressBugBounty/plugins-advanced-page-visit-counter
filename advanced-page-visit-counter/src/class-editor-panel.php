<?php
/**
 * "Page visits" panel in the block editor's post sidebar: the post's views,
 * a 30-day chart and where its visits came from. The script is in
 * admin/editor/ and is built to admin/build/editor.js.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Block editor panel.
 */
class APVC_Editor_Panel {

	const HANDLE = 'apvc-editor-panel';

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Load the panel when a public post type is being edited.
	 */
	public static function enqueue() {
		$asset_file = APVC_PLUGIN_DIR . 'admin/build/editor.asset.php';
		if ( ! file_exists( $asset_file ) || ! (bool) apply_filters( 'apvc_show_editor_panel', true ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'post' !== $screen->base || ! $screen->post_type || ! is_post_type_viewable( $screen->post_type ) ) {
			return;
		}

		$asset = include $asset_file;
		$url   = plugin_dir_url( APVC_PLUGIN_DIR . 'advanced-page-visit-counter.php' ) . 'admin/build/';
		wp_enqueue_script( self::HANDLE, $url . 'editor.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'advanced-page-visit-counter', APVC_PLUGIN_DIR . 'languages' );
		if ( file_exists( APVC_PLUGIN_DIR . 'admin/build/style-editor.css' ) ) {
			wp_enqueue_style( self::HANDLE, $url . 'style-editor.css', array(), $asset['version'] );
			wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		}
		wp_add_inline_script(
			self::HANDLE,
			'window.apvcEditor = ' . wp_json_encode(
				array(
					'namespace'  => 'apvc/' . APVC_REST_VERSION,
					'locale'     => str_replace( '_', '-', get_user_locale() ),
					'reportsUrl' => APVC_Admin_Rest_API::can_manage() ? add_query_arg(
						array(
							'page'   => APVC_DASHBOARD_PAGE_SLUG,
							'screen' => 'reports',
						),
						admin_url( 'admin.php' )
					) : '',
				)
			) . ';',
			'before'
		);
	}
}
