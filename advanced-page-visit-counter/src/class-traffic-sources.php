<?php
/**
 * Sorts referring sites into traffic-source groups.
 *
 * The known search engines and social sites live in the referrer_types table
 * (seeded by APVC_Migration). A referrer is matched on its host, then on the
 * host with a "www." or mobile prefix added or taken away, so google.com,
 * www.google.com and m.facebook.com all find their entry.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Traffic-source groups.
 */
class APVC_Traffic_Sources {

	/**
	 * Host => array( name, group ), loaded once per request.
	 *
	 * @var array|null
	 */
	private static $map = null;

	/**
	 * The groups, in the order they are shown.
	 *
	 * @return array<string,string> key => label.
	 */
	public static function groups() {
		return array(
			'search'   => __( 'Search', 'advanced-page-visit-counter' ),
			'social'   => __( 'Social', 'advanced-page-visit-counter' ),
			'referral' => __( 'Referral', 'advanced-page-visit-counter' ),
			'campaign' => __( 'Campaigns', 'advanced-page-visit-counter' ),
			'direct'   => __( 'Direct', 'advanced-page-visit-counter' ),
		);
	}

	/**
	 * Known hosts from the referrer_types table.
	 *
	 * @return array
	 */
	private static function map() {
		if ( null !== self::$map ) {
			return self::$map;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own small lookup table, read once per request.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT name, domain_to_match, type FROM %i', APVC_Query::get_table_name( APVC_Query::REFERRER_TYPES ) ), ARRAY_A );

		self::$map = array();
		foreach ( (array) $rows as $row ) {
			$host = strtolower( trim( (string) $row['domain_to_match'] ) );
			if ( '' === $host ) {
				continue;
			}
			$type = strtolower( (string) $row['type'] );
			if ( 'search' !== $type && 'social' !== $type ) {
				$type = 'referral';
			}
			self::$map[ $host ] = array(
				'name'  => (string) $row['name'],
				'group' => $type,
			);
		}
		return self::$map;
	}

	/**
	 * The group and display name for a referring host.
	 *
	 * @param string $domain Host as stored in the referrers table; empty for direct visits.
	 * @return array{group:string,name:string}
	 */
	public static function classify( $domain ) {
		$host = strtolower( trim( (string) $domain ) );
		if ( '' === $host ) {
			return array(
				'group' => 'direct',
				'name'  => __( 'Direct', 'advanced-page-visit-counter' ),
			);
		}

		$map  = self::map();
		$bare = preg_replace( '/^(www|m|l|lm|mobile)\./', '', $host );
		foreach ( array( $host, $bare, 'www.' . $bare ) as $candidate ) {
			if ( isset( $map[ $candidate ] ) ) {
				return $map[ $candidate ];
			}
		}

		return array(
			'group' => 'referral',
			'name'  => $bare,
		);
	}
}
