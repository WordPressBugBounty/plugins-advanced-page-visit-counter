<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://pagevisitcounter.com
 * @since             7.0.0
 * @package           Advanced_Page_Visit_Counter
 *
 * @wordpress-plugin
 * Plugin Name:       Advanced Page Visit Counter
 * Plugin URI:        https://pagevisitcounter.com/
 * Description:       Self-hosted visitor analytics for WordPress: page views, visitors, devices and locations, stored in your own database.
 * Version:           11.0.1
 * Author:            Page Visit Counter
 * Author URI:        https://iamankitpanchal.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       advanced-page-visit-counter
 * Domain Path:       /languages
 */
// If this file is called directly, abort.
if ( !defined( 'WPINC' ) ) {
    die;
}
if ( function_exists( 'apvc_fs' ) ) {
    apvc_fs()->set_basename( false, __FILE__ );
} else {
    // DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE `function_exists` CALL ABOVE TO PROPERLY WORK.
    if ( !function_exists( 'apvc_fs' ) ) {
        // Create a helper function for easy SDK access.
        function apvc_fs() {
            global $apvc_fs;
            if ( !isset( $apvc_fs ) ) {
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/includes/freemius/start.php';
                $apvc_fs = fs_dynamic_init( array(
                    'id'               => '5937',
                    'slug'             => 'advanced-page-visit-counter',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_6ffe7478cb9ec6a6bfcf3496b571b',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Premium',
                    'has_addons'       => false,
                    'has_paid_plans'   => true,
                    'trial'            => array(
                        'days'               => 3,
                        'is_require_payment' => true,
                    ),
                    'has_affiliation'  => 'all',
                    'menu'             => array(
                        'slug'       => 'advanced-page-visit-counter-dashboard',
                        'first-path' => 'admin.php?page=advanced-page-visit-counter-dashboard',
                        'network'    => true,
                    ),
                    'is_live'          => true,
                    'is_org_compliant' => true,
                ) );
            }
            return $apvc_fs;
        }

        // Init Freemius.
        apvc_fs();
        // Signal that SDK was initiated.
        do_action( 'apvc_fs_loaded' );
    }
    /**
     * Currently plugin version.
     * Start at version 1.0.0 and use SemVer - https://semver.org
     * Rename this for your plugin and update it as you release new versions.
     */
    if ( !defined( 'ADVANCED_PAGE_VISIT_COUNTER_VERSION' ) ) {
        define( 'ADVANCED_PAGE_VISIT_COUNTER_VERSION', '11.0.1' );
    }
    // Plugin Folder Path.
    if ( !defined( 'APVC_PLUGIN_DIR' ) ) {
        define( 'APVC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
    }
    $apvc_upload_dir = wp_upload_dir();
    if ( !defined( 'APVC_UPLOAD_DIR' ) ) {
        define( 'APVC_UPLOAD_DIR', $apvc_upload_dir['basedir'] );
    }
    if ( !defined( 'APVC_EXPORT_DIR' ) ) {
        define( 'APVC_EXPORT_DIR', $apvc_upload_dir['basedir'] . '/apvc_export' );
    }
    if ( !defined( 'APVC_GEO_DB_DIR' ) ) {
        // On a network every site shares the main site's copy of the location
        // database, so subsites count visits without their own large download.
        $apvc_geo_base = $apvc_upload_dir['basedir'];
        if ( is_multisite() && !is_main_site() ) {
            switch_to_blog( get_main_site_id() );
            $apvc_geo_base = wp_upload_dir( null, false )['basedir'];
            restore_current_blog();
        }
        define( 'APVC_GEO_DB_DIR', $apvc_geo_base . '/apvc_geo_db' );
    }
    if ( !defined( 'APVC_GEO_DB_FILE' ) ) {
        define( 'APVC_GEO_DB_FILE', APVC_GEO_DB_DIR . '/apvc-location-database.mmdb' );
    }
    // Plugin Folder URL.
    if ( !defined( 'APVC_UPLOAD_DIR_URL' ) ) {
        define( 'APVC_UPLOAD_DIR_URL', plugin_dir_url( __FILE__ ) );
    }
    if ( !defined( 'APVC_EXPORT_DIR_URL' ) ) {
        define( 'APVC_EXPORT_DIR_URL', $apvc_upload_dir['baseurl'] . '/apvc_export' );
    }
    unset($apvc_upload_dir);
    // Date format.
    if ( !defined( 'APVC_DATE_FORMAT' ) ) {
        define( 'APVC_DATE_FORMAT', 'Y-m-d H:i:s' );
    }
    // Page slug.
    if ( !defined( 'APVC_DASHBOARD_PAGE_SLUG' ) ) {
        define( 'APVC_DASHBOARD_PAGE_SLUG', 'advanced-page-visit-counter-dashboard' );
    }
    // Dashboard page link.
    if ( !defined( 'APVC_DASHBOARD_PAGE_LINK' ) ) {
        define( 'APVC_DASHBOARD_PAGE_LINK', get_admin_url() . 'admin.php?page=advanced-page-visit-counter-dashboard' );
    }
    // Dashboard page link.
    if ( !defined( 'APVC_DASHBOARD_SETTINGS_PAGE_LINK' ) ) {
        define( 'APVC_DASHBOARD_SETTINGS_PAGE_LINK', get_admin_url() . 'admin.php?page=advanced-page-visit-counter-dashboard&screen=settings' );
    }
    if ( !defined( 'APVC_ASSETS_PREFIX' ) ) {
        define( 'APVC_ASSETS_PREFIX', 'apvc-' );
    }
    if ( !defined( 'APVC_REST_VERSION' ) ) {
        define( 'APVC_REST_VERSION', 'v1' );
    }
    if ( !defined( 'APVC_VIEW_ICON' ) ) {
        define( 'APVC_VIEW_ICON', APVC_UPLOAD_DIR_URL . 'public/images/eye-icon.png' );
    }
    if ( !defined( 'APVC_SITE_URL' ) ) {
        define( 'APVC_SITE_URL', 'https://www.pagevisitcounter.com' );
    }
    /**
     * The code that runs during plugin activation.
     * This action is documented in includes/class-advanced-page-visit-counter-activator.php
     */
    function apvc_activate_plugin() {
        if ( version_compare( PHP_VERSION, '7.4.0', '<' ) ) {
            deactivate_plugins( basename( __FILE__ ) );
            wp_die( esc_html__( 'Advanced Page Visit Counter requires PHP 7.4 or later.', 'advanced-page-visit-counter' ), esc_html__( 'Plugin activation error', 'advanced-page-visit-counter' ), array(
                'response'  => 200,
                'back_link' => TRUE,
            ) );
        }
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-advanced-page-visit-counter-activator.php';
        APVC_Activator::activate();
    }

    /**
     * The code that runs during plugin deactivation.
     * This action is documented in includes/class-advanced-page-visit-counter-deactivator.php
     */
    function apvc_deactivate_plugin() {
        require_once plugin_dir_path( __FILE__ ) . 'includes/class-advanced-page-visit-counter-deactivator.php';
        APVC_Deactivator::deactivate();
    }

    register_activation_hook( __FILE__, 'apvc_activate_plugin' );
    register_deactivation_hook( __FILE__, 'apvc_deactivate_plugin' );
    require plugin_dir_path( __FILE__ ) . 'includes/class-advanced-page-visit-counter.php';
    // Autoload Composer packages.
    require_once APVC_PLUGIN_DIR . 'vendor/autoload.php';
    /**
     * The core plugin class that is used to define internationalization,
     * admin-specific hooks, and public-facing site hooks.
     */
    require plugin_dir_path( __FILE__ ) . 'src/class-helper-functions.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-query.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-geo-database.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-salt.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-visitor.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-register-view.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-url-support.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-views-cache.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-rest-api.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-shortcodes.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-migration.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-data-tools.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-stats.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-stats-rest.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-admin-rest.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-blocks.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-traffic-sources.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-dashboard-widget.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-editor-panel.php';
    require plugin_dir_path( __FILE__ ) . 'src/class-email-reports.php';
    APVC_Blocks::init();
    APVC_Dashboard_Widget::init();
    APVC_Editor_Panel::init();
    APVC_Email_Reports::init();
    APVC_Stats_Rest::init();
    APVC_Admin_Rest::init();
    APVC_Data_Tools::init();
    // Freemius runs the uninstall hook, so cleanup goes through it instead of uninstall.php.
    apvc_fs()->add_action( 'after_uninstall', array('APVC_Data_Tools', 'uninstall') );
    /*
     * Admin files
     */
    require plugin_dir_path( __FILE__ ) . 'admin/src/class-admin-dashboard.php';
    require plugin_dir_path( __FILE__ ) . 'admin/src/class-admin-helpers.php';
    require plugin_dir_path( __FILE__ ) . 'admin/src/admin-templates/class-shortcode-templates.php';
    require plugin_dir_path( __FILE__ ) . 'admin/src/class-timezone-helpers.php';
    require plugin_dir_path( __FILE__ ) . 'admin/src/class-admin-app.php';
    APVC_Admin_App::init();
    /*
     * Public files
     */
    require plugin_dir_path( __FILE__ ) . 'public/class-shortcode-api.php';
    /**
     * Begins execution of the plugin.
     *
     * Since everything within the plugin is registered via hooks,
     * then kicking off the plugin from this point in the file does
     * not affect the page life cycle.
     *
     * @since    1.0.0
     */
    function apvc_run_plugin() {
        $apvc_plugin = new Advanced_Page_Visit_Counter();
        $apvc_plugin->run();
        // On init, not plugins_loaded: the upgrade saves translated default labels.
        add_action( 'init', array('APVC_Migration', 'maybe_upgrade'), 5 );
        add_action( APVC_Migration::PAGE_COLUMN_HOOK, array('APVC_Migration', 'convert_page_column') );
        new APVC_Admin_Menu_Dashboard();
        new APVC_Admin_Rest_API();
        new APVC_view_cache();
    }

    apvc_run_plugin();
}