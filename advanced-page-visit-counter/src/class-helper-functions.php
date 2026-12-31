<?php

/**
 * Shared helpers for tracking and reports.
 *
 * @package Advanced_Page_Visit_Counter
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class APVC_Helper_Functions {
    public static $chars = 'abcdfghjkmnpqrstvwxyz|ABCDFGHJKLMNPQRSTVWXYZ|0123456789';

    public static function apvc_is_pro() {
        return false;
    }

    public static function check_string( $string ) {
        if ( !isset( $string ) ) {
            return null;
        }
        $safe_string = trim( urldecode( $string ) );
        $safe_string = str_replace( '+', ' ', $safe_string );
        $safe_string = sanitize_text_field( $safe_string );
        if ( strlen( $safe_string ) === 0 ) {
            return null;
        }
        return $safe_string;
    }

    public static function get_page_type() {
        $page_type = array();
        if ( is_singular() ) {
            $type = 'singular';
            $meta_key = 'singular_id';
            $meta_value = get_queried_object_id();
        } elseif ( is_author() ) {
            $type = 'author_archive';
            $meta_key = 'author_id';
            $meta_value = get_queried_object_id();
        } elseif ( is_date() ) {
            $type = 'date_archive';
            $meta_key = 'date_archive';
            $meta_value = self::get_date_archive_date();
        } elseif ( is_post_type_archive() ) {
            $type = 'post_type_archive';
            $meta_key = 'post_type';
            $meta_value = get_queried_object()->name;
        } elseif ( is_category() || is_tag() || is_tax() ) {
            $type = 'term_archive';
            $meta_key = 'term_id';
            $meta_value = get_queried_object_id();
        } elseif ( is_search() ) {
            $type = 'search';
            $meta_key = 'search_query';
            $meta_value = get_search_query();
        } elseif ( is_home() ) {
            $type = 'home';
            $meta_key = null;
            $meta_value = null;
        } else {
            // Not-found pages are not counted (10.x built their path from a null URL,
            // so they never were, and PHP 8.1+ warned about it).
            return null;
        }
        $page_type['page_type'] = $type;
        $page_type['page_meta_key'] = $meta_key;
        $page_type['page_meta_value'] = $meta_value;
        return $page_type;
    }

    public static function get_page_type_db( $rawData ) {
        $payload = array_merge( $rawData );
        unset($payload['page']);
        // Page type => the column that identifies one resource of that type.
        $columns = array(
            'singular'          => 'singular_id',
            'author_archive'    => 'author_id',
            'date_archive'      => 'date_archive',
            'post_type_archive' => 'post_type',
            'term_archive'      => 'term_id',
            'search'            => 'search_query',
            'home'              => '',
            '404'               => 'not_found_url',
        );
        if ( !isset( $payload['type'], $columns[$payload['type']] ) ) {
            return null;
        }
        $column = $columns[$payload['type']];
        $resource = self::find_page_resource( $payload, $column );
        if ( is_null( $resource ) ) {
            global $wpdb;
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin's own table.
            $wpdb->insert( APVC_Query::get_table_name( APVC_Query::VIEWS_DATA ), $payload );
            $resource = self::find_page_resource( $payload, $column );
        }
        if ( is_null( $resource ) ) {
            return null;
        }
        switch ( $resource->type ) {
            case 'singular':
                APVC_view_cache::update_cache( 'singular_id', $resource );
                break;
            case 'author_archive':
                APVC_view_cache::update_cache( 'author_id', $resource );
                break;
            case 'post_type_archive':
                APVC_view_cache::update_cache( 'post_type', $resource );
                break;
            case 'term_archive':
                APVC_view_cache::update_cache( 'term_id', $resource );
                break;
            case 'home':
                APVC_view_cache::update_cache( 'home', $resource );
                break;
            case 'date_archive':
                APVC_view_cache::update_cache( 'date_archive', $resource );
                break;
            case '404':
                APVC_view_cache::update_cache( '404', $resource );
                break;
            case 'search':
                APVC_view_cache::update_cache( 'search', $resource );
                break;
        }
        return $resource->id;
    }

    /**
     * Look up a views_data row by page type and its identifying column.
     *
     * @param array  $payload Page data with a type key.
     * @param string $column  Identifying column, or '' for the home page.
     * @return object|null
     */
    private static function find_page_resource( $payload, $column ) {
        global $wpdb;
        $table = APVC_Query::get_table_name( APVC_Query::VIEWS_DATA );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
        if ( '' === $column ) {
            return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE type = %s', $table, $payload['type'] ) );
        }
        return $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM %i WHERE type = %s AND %i = %s',
            $table,
            $payload['type'],
            $column,
            ( isset( $payload[$column] ) ? (string) $payload[$column] : '' )
        ) );
        // phpcs:enable
    }

    /**
     * A sanitised query-string value, read only on admin report screens.
     *
     * @param string $parameter Key.
     * @return string|null
     */
    public static function get_parameter( $parameter ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filter; callers check capabilities.
        if ( isset( $_GET[$parameter] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- See above.
            return sanitize_text_field( wp_unslash( $_GET[$parameter] ) );
        }
        return null;
    }

    private static function get_date_archive_date() {
        $str = get_query_var( 'year' );
        if ( is_month() || is_day() ) {
            $month = get_query_var( 'monthnum' );
            $str = $str . '-' . str_pad(
                $month,
                2,
                '0',
                STR_PAD_LEFT
            );
        }
        if ( is_day() ) {
            $day = get_query_var( 'day' );
            $str = $str . '-' . str_pad(
                $day,
                2,
                '0',
                STR_PAD_LEFT
            );
        }
        return $str;
    }

    public static function get_ip_address() {
        $headers = array(
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_FORWARDED',
            'HTTP_FORWARDED_FOR',
            'HTTP_FORWARDED',
            'REMOTE_ADDR',
            'HTTP_CF_CONNECTING_IP',
            'HTTP_CLIENT_IP',
            'HTTP_INCAP_CLIENT_IP'
        );
        foreach ( $headers as $header ) {
            if ( isset( $_SERVER[$header] ) ) {
                $ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[$header] ) ) )[0] );
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }
        return 'null';
    }

    public static function get_user_agent() {
        return ( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' );
    }

    public static function getBrowser() {
        $u_agent = self::get_user_agent();
        $ub = 'other';
        $bname = 'Unknown';
        $platform = 'Unknown';
        $version = '';
        //First get the platform?
        if ( preg_match( '/linux/i', $u_agent ) ) {
            $platform = 'linux';
        } elseif ( preg_match( '/macintosh|mac os x/i', $u_agent ) ) {
            $platform = 'mac';
        } elseif ( preg_match( '/windows|win32/i', $u_agent ) ) {
            $platform = 'windows';
        }
        // Next get the name of the useragent yes seperately and for good reason
        if ( preg_match( '/MSIE/i', $u_agent ) && !preg_match( '/Opera/i', $u_agent ) ) {
            $bname = 'Internet Explorer';
            $ub = 'MSIE';
        } elseif ( preg_match( '/Firefox/i', $u_agent ) ) {
            $bname = 'Mozilla Firefox';
            $ub = 'Firefox';
        } elseif ( preg_match( '/Chrome/i', $u_agent ) ) {
            $bname = 'Google Chrome';
            $ub = 'Chrome';
        } elseif ( preg_match( '/Safari/i', $u_agent ) ) {
            $bname = 'Apple Safari';
            $ub = 'Safari';
        } elseif ( preg_match( '/Opera/i', $u_agent ) ) {
            $bname = 'Opera';
            $ub = 'Opera';
        } elseif ( preg_match( '/Netscape/i', $u_agent ) ) {
            $bname = 'Netscape';
            $ub = 'Netscape';
        }
        // finally get the correct version number
        $known = array('Version', $ub, 'other');
        $pattern = '#(?<browser>' . join( '|', $known ) . ')[/ ]+(?<version>[0-9.|a-zA-Z.]*)#';
        preg_match_all( $pattern, $u_agent, $matches );
        $versions = ( isset( $matches['version'] ) ? $matches['version'] : array() );
        // Two matches: Safari-style "Version/x" plus the browser name; use whichever comes last.
        if ( count( $versions ) > 1 ) {
            $version = ( strripos( $u_agent, 'Version' ) < strripos( $u_agent, (string) $ub ) ? $versions[0] : $versions[1] );
        } else {
            $version = ( isset( $versions[0] ) ? $versions[0] : '' );
        }
        // check if we have a number
        if ( $version == null || $version == '' ) {
            $version = '?';
        }
        return array(
            'name'    => $bname,
            'version' => $version,
        );
    }

    public static function get_user_device() {
        $browser = self::getBrowser();
        $device = array();
        $agent = strtolower( self::get_user_agent() );
        $isMob = false !== strpos( $agent, 'mobile' );
        $isTab = false !== strpos( $agent, 'tablet' );
        $isWin = false !== strpos( $agent, 'windows' );
        $isMac = false !== strpos( $agent, 'macintosh' );
        $isAndroid = false !== strpos( $agent, 'android' );
        $isIPhone = false !== strpos( $agent, 'iphone' );
        $isIPad = false !== strpos( $agent, 'ipad' );
        $isIOS = $isIPhone || $isIPad;
        if ( $browser ) {
            $device['device_browser'] = $browser['name'];
            $device['device_browser_ver'] = $browser['version'];
        }
        if ( $isMob ) {
            if ( $isTab ) {
                $device['device_type'] = 'Tablet';
            } else {
                $device['device_type'] = 'Mobile';
            }
        } else {
            $device['device_type'] = 'Desktop';
        }
        if ( $isIOS ) {
            $device['device_os'] = 'iOS';
        } elseif ( $isAndroid ) {
            $device['device_os'] = 'Android';
        } elseif ( $isWin ) {
            $device['device_os'] = 'Windows';
        } elseif ( $isMac ) {
            $device['device_os'] = 'Mac';
        }
        return $device;
    }

    public static function str_contains( $haystack, $needle ) {
        return '' === $needle || false !== strpos( $haystack, $needle );
    }

    public static function str_starts_with( $haystack, $needle ) {
        if ( '' === $needle ) {
            return true;
        }
        return 0 === strpos( $haystack, $needle );
    }

    public static function str_ends_with( $haystack, $needle ) {
        if ( '' === $haystack && '' !== $needle ) {
            return false;
        }
        $len = strlen( $needle );
        return 0 === substr_compare(
            $haystack,
            $needle,
            -$len,
            $len
        );
    }

    public static function is_internal_referrer( $referrer_url ) {
        return !empty( $referrer_url ) && self::str_starts_with( strtolower( $referrer_url ), strtolower( site_url() ) );
    }

    public static function get_user_session( $user_object ) {
        $current_session = self::get_current_user_session( $user_object->visitor->id() );
        if ( empty( $current_session ) ) {
            return self::create_session( $user_object );
        } else {
            return $current_session;
        }
    }

    public static function get_current_user_session( $user_id ) {
        $session = APVC_Query::get_current_user_session( $user_id );
        return ( isset( $session ) ? $session : '' );
    }

    public static function create_session( $user_object ) {
        $created_at = ( !empty( $user_object->viewed_at ) ? $user_object->viewed_at : ( new \DateTime() )->format( 'Y-m-d H:i:s' ) );
        $ended_at = ( !empty( $user_object->ended_at ) ? $user_object->ended_at : ( new \DateTime() )->format( 'Y-m-d H:i:s' ) );
        $campaign_id = 0;
        return APVC_Query::create_user_session( array(
            'visitor_id'         => $user_object->visitor->id(),
            'referrer_id'        => self::get_referrer( $user_object->referrer_url ),
            'campaign_id'        => $campaign_id,
            'created_at'         => $created_at,
            'ended_at'           => $ended_at,
            'device_type'        => $user_object->user_device['device_type'],
            'device_os'          => $user_object->user_device['device_os'],
            'device_browser'     => $user_object->user_device['device_browser'],
            'device_browser_ver' => $user_object->user_device['device_browser_ver'],
            'city_id'            => $user_object->city_id,
            'state_id'           => $user_object->state_id,
            'country_id'         => $user_object->country_id,
            'site_id'            => get_current_blog_id(),
        ) );
    }

    public static function get_referrer( $referrer_url ) {
        if ( !isset( $referrer_url ) || strlen( $referrer_url ) === 0 ) {
            return null;
        }
        $url = new APVC_URL($referrer_url);
        if ( !$url->is_valid_url() ) {
            return null;
        }
        if ( self::is_internal_referrer( $referrer_url ) ) {
            return null;
        }
        $referrer = APVC_Query::get_referrer( $url->get_domain() );
        if ( isset( $referrer ) ) {
            return $referrer->id;
        } else {
            return APVC_Query::create_referrer( $url->get_domain() );
        }
    }

    public static function create_view( $object_data ) {
        $created_at = ( !empty( $object_data->viewed_at ) ? $object_data->viewed_at : ( new \DateTime() )->format( 'Y-m-d H:i:s' ) );
        return APVC_Query::create_view( array(
            'page_id'         => $object_data->rawdata['singular_id'],
            'viewed_at'       => $created_at,
            'page'            => ( !empty( $object_data->resource ) ? absint( $object_data->resource ) : null ),
            'user_session_id' => $object_data->session,
        ) );
    }

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The functions below query the plugin's own tables.
    public static function set_session_int_view( $session_id, $view_id ) {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            'UPDATE %i SET first_view_id = %d WHERE user_session_id = %d AND first_view_id IS NULL',
            APVC_Query::get_table_name( APVC_Query::SESSIONS ),
            $view_id,
            $session_id
        ) );
    }

    public static function set_session_last_view( $view_id, $ended_at, $session_id ) {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            'UPDATE %i SET last_view_id = %d, session_ended_at = %s WHERE user_session_id = %d AND first_view_id IS NOT NULL',
            APVC_Query::get_table_name( APVC_Query::SESSIONS ),
            $view_id,
            $ended_at,
            $session_id
        ) );
    }

    // phpcs:enable
    public static function blocked_ip( $ip_address ) {
        $saved_option = get_option( 'apvc_basic_settings', true );
        if ( empty( $saved_option ) ) {
            return false;
        }
        if ( isset( $saved_option['apvc_exclude_ips'] ) && !empty( $saved_option['apvc_exclude_ips'] ) ) {
            if ( in_array( $ip_address, $saved_option['apvc_exclude_ips'] ) ) {
                return true;
            }
        }
    }

    public static function blocked_post_type( $singular_id ) {
        $post_type = get_post_type( absint( $singular_id ) );
        $saved_option = get_option( 'apvc_basic_settings', true );
        if ( empty( $saved_option ) ) {
            return false;
        }
        if ( isset( $saved_option['apvc_post_types'] ) && !empty( $saved_option['apvc_post_types'] ) ) {
            if ( !in_array( $post_type, $saved_option['apvc_post_types'] ) ) {
                return true;
            }
        }
        return false;
    }

    public static function blocked_users( $user_id ) {
        $saved_option = get_option( 'apvc_basic_settings', true );
        if ( empty( $saved_option ) ) {
            return false;
        }
        if ( isset( $saved_option['apvc_exclude_users'] ) && !empty( $saved_option['apvc_exclude_users'] ) ) {
            if ( in_array( absint( $user_id ), $saved_option['apvc_exclude_users'] ) ) {
                return true;
            }
        }
    }

    public static function blocked_posts( $singular_id ) {
        $saved_option = get_option( 'apvc_basic_settings', true );
        if ( empty( $saved_option ) ) {
            return false;
        }
        if ( isset( $saved_option['apvc_exclude_posts'] ) && !empty( $saved_option['apvc_exclude_posts'] ) ) {
            if ( in_array( absint( $singular_id ), $saved_option['apvc_exclude_posts'] ) ) {
                return true;
            }
        }
    }

    public static function track_loggedin_users_only( $user_id ) {
        $saved_option = get_option( 'apvc_advanced_settings', true );
        if ( !isset( $saved_option ) ) {
            return false;
        }
        if ( isset( $saved_option['apvc_track_loggedin_users'] ) && !empty( $saved_option['apvc_track_loggedin_users'] ) ) {
            if ( absint( $user_id ) === 0 ) {
                return true;
            }
        }
    }

    public static function getBetweenDates( $startDate, $endDate ) {
        $rangArray = array();
        $startDate = strtotime( $startDate );
        $endDate = strtotime( $endDate );
        for ($currentDate = $startDate; $currentDate <= $endDate; $currentDate += 86400) {
            $date = gmdate( 'Y-m-d', $currentDate );
            $rangArray[] = $date;
        }
        return $rangArray;
    }

    // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The functions below query the plugin's own tables.
    public static function getTotalVisitorsForRef( $ref_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(DISTINCT visitor_id) FROM %i WHERE referrer_id = %d', APVC_Query::get_table_name( APVC_Query::SESSIONS ), $ref_id ) );
    }

    public static function getTotalViewsForRef( $ref_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare(
            'SELECT COUNT(*) FROM %i AS v INNER JOIN %i AS s ON v.user_session_id = s.user_session_id WHERE s.referrer_id = %d',
            APVC_Query::get_table_name( APVC_Query::VIEWS ),
            APVC_Query::get_table_name( APVC_Query::SESSIONS ),
            $ref_id
        ) );
    }

    public static function most_recent_view_id() {
        global $wpdb;
        $id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM %i ORDER BY viewed_at DESC LIMIT 1', APVC_Query::get_table_name( APVC_Query::VIEWS ) ) );
        if ( \is_null( $id ) ) {
            return null;
        }
        return \intval( $id );
    }

    public static function get_geo_data_status() {
        $time = new DateTime('now');
        $db_file = get_option( 'apvc_geo_database_date', true );
        $final = absint( strtotime( $db_file ) - strtotime( $time->format( 'Y-m-d' ) ) );
        return floor( $final / 86400 );
    }

    public static function generate_random_string( $length = 18 ) {
        $sets = explode( '|', self::$chars );
        $all = '';
        $randString = '';
        foreach ( $sets as $set ) {
            $randString .= $set[array_rand( str_split( $set ) )];
            $all .= $set;
        }
        $all = str_split( $all );
        for ($i = 0; $i < $length - count( $sets ); $i++) {
            $randString .= $all[array_rand( $all )];
        }
        $randString = str_shuffle( $randString );
        return $randString;
    }

    public static function get_state_id( $state_name ) {
        global $wpdb;
        $id = $wpdb->get_var( $wpdb->prepare( 'SELECT state_id FROM %i WHERE state_name = %s', APVC_Query::get_table_name( APVC_Query::STATES ), $state_name ) );
        return ( \is_null( $id ) ? null : \intval( $id ) );
    }

    public static function get_city_id( $city_name ) {
        global $wpdb;
        $id = $wpdb->get_var( $wpdb->prepare( 'SELECT city_id FROM %i WHERE city = %s', APVC_Query::get_table_name( APVC_Query::CITIES ), $city_name ) );
        return ( \is_null( $id ) ? null : \intval( $id ) );
    }

    public static function get_city_name( $city_id ) {
        global $wpdb;
        return $wpdb->get_var( $wpdb->prepare( 'SELECT city FROM %i WHERE city_id = %d', APVC_Query::get_table_name( APVC_Query::CITIES ), $city_id ) );
    }

    public static function get_state_name( $state_id ) {
        global $wpdb;
        return $wpdb->get_var( $wpdb->prepare( 'SELECT state_name FROM %i WHERE state_id = %d', APVC_Query::get_table_name( APVC_Query::STATES ), $state_id ) );
    }

    public static function get_country_data( $country_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE country_id = %d', APVC_Query::get_table_name( APVC_Query::COUNTRIES ), $country_id ) );
    }

    // phpcs:enable
}
