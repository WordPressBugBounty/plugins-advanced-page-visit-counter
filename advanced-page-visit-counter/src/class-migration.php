<?php

/**
 * Database schema, default settings and the pre-9.0 migration.
 *
 * @package Advanced_Page_Visit_Counter
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
class APVC_Migration extends APVC_Query {
    private static $referrers = array(
        array(
            'name'    => 'Google',
            'type'    => 'Search',
            'domains' => array(
                'www.google.com',
                'mail.google.com',
                'www.google.ad',
                'www.google.ae',
                'www.google.com.af',
                'www.google.com.ag',
                'www.google.com.ai',
                'www.google.al',
                'www.google.am',
                'www.google.co.ao',
                'www.google.com.ar',
                'www.google.as',
                'www.google.at',
                'www.google.com.au',
                'www.google.az',
                'www.google.ba',
                'www.google.com.bd',
                'www.google.be',
                'www.google.bf',
                'www.google.bg',
                'www.google.com.bh',
                'www.google.bi',
                'www.google.bj',
                'www.google.com.bn',
                'www.google.com.bo',
                'www.google.com.br',
                'www.google.bs',
                'www.google.bt',
                'www.google.co.bw',
                'www.google.by',
                'www.google.com.bz',
                'www.google.ca',
                'www.google.cd',
                'www.google.cf',
                'www.google.cg',
                'www.google.ch',
                'www.google.ci',
                'www.google.co.ck',
                'www.google.cl',
                'www.google.cm',
                'www.google.cn',
                'www.google.com.co',
                'www.google.co.cr',
                'www.google.com.cu',
                'www.google.cv',
                'www.google.com.cy',
                'www.google.cz',
                'www.google.de',
                'www.google.dj',
                'www.google.dk',
                'www.google.dm',
                'www.google.com.do',
                'www.google.dz',
                'www.google.com.ec',
                'www.google.ee',
                'www.google.com.eg',
                'www.google.es',
                'www.google.com.et',
                'www.google.fi',
                'www.google.com.fj',
                'www.google.fm',
                'www.google.fr',
                'www.google.ga',
                'www.google.ge',
                'www.google.gg',
                'www.google.com.gh',
                'www.google.com.gi',
                'www.google.gl',
                'www.google.gm',
                'www.google.gr',
                'www.google.com.gt',
                'www.google.gy',
                'www.google.com.hk',
                'www.google.hn',
                'www.google.hr',
                'www.google.ht',
                'www.google.hu',
                'www.google.co.id',
                'www.google.ie',
                'www.google.co.il',
                'www.google.im',
                'www.google.co.in',
                'www.google.iq',
                'www.google.is',
                'www.google.it',
                'www.google.je',
                'www.google.com.jm',
                'www.google.jo',
                'www.google.co.jp',
                'www.google.co.ke',
                'www.google.com.kh',
                'www.google.ki',
                'www.google.kg',
                'www.google.co.kr',
                'www.google.com.kw',
                'www.google.kz',
                'www.google.la',
                'www.google.com.lb',
                'www.google.li',
                'www.google.lk',
                'www.google.co.ls',
                'www.google.lt',
                'www.google.lu',
                'www.google.lv',
                'www.google.com.ly',
                'www.google.co.ma',
                'www.google.md',
                'www.google.me',
                'www.google.mg',
                'www.google.mk',
                'www.google.ml',
                'www.google.com.mm',
                'www.google.mn',
                'www.google.ms',
                'www.google.com.mt',
                'www.google.mu',
                'www.google.mv',
                'www.google.mw',
                'www.google.com.mx',
                'www.google.com.my',
                'www.google.co.mz',
                'www.google.com.na',
                'www.google.com.ng',
                'www.google.com.ni',
                'www.google.ne',
                'www.google.nl',
                'www.google.no',
                'www.google.com.np',
                'www.google.nr',
                'www.google.nu',
                'www.google.co.nz',
                'www.google.com.om',
                'www.google.com.pa',
                'www.google.com.pe',
                'www.google.com.pg',
                'www.google.com.ph',
                'www.google.com.pk',
                'www.google.pl',
                'www.google.pn',
                'www.google.com.pr',
                'www.google.ps',
                'www.google.pt',
                'www.google.com.py',
                'www.google.com.qa',
                'www.google.ro',
                'www.google.ru',
                'www.google.rw',
                'www.google.com.sa',
                'www.google.com.sb',
                'www.google.sc',
                'www.google.se',
                'www.google.com.sg',
                'www.google.sh',
                'www.google.si',
                'www.google.sk',
                'www.google.com.sl',
                'www.google.sn',
                'www.google.so',
                'www.google.sm',
                'www.google.sr',
                'www.google.st',
                'www.google.com.sv',
                'www.google.td',
                'www.google.tg',
                'www.google.co.th',
                'www.google.com.tj',
                'www.google.tl',
                'www.google.tm',
                'www.google.tn',
                'www.google.to',
                'www.google.com.tr',
                'www.google.tt',
                'www.google.com.tw',
                'www.google.co.tz',
                'www.google.com.ua',
                'www.google.co.ug',
                'www.google.co.uk',
                'www.google.com.uy',
                'www.google.co.uz',
                'www.google.com.vc',
                'www.google.co.ve',
                'www.google.vg',
                'www.google.co.vi',
                'www.google.com.vn',
                'www.google.vu',
                'www.google.ws',
                'www.google.rs',
                'www.google.co.za',
                'www.google.co.zm',
                'www.google.co.zw',
                'www.google.cat',
                'com.google.android.gm'
            ),
        ),
        array(
            'name'    => 'Google Docs',
            'type'    => 'Referrer',
            'domains' => array('docs.google.com'),
        ),
        array(
            'name'    => 'Yahoo',
            'type'    => 'Search',
            'domains' => array(
                'search.yahoo.com',
                'at.search.yahoo.com',
                'be.search.yahoo.com',
                'br.search.yahoo.com',
                'ca.search.yahoo.com',
                'ch.search.yahoo.com',
                'de.search.yahoo.com',
                'es.search.yahoo.com',
                'espanol.search.yahoo.com',
                'fi.search.yahoo.com',
                'fr.search.yahoo.com',
                'gr.search.yahoo.com',
                'hk.search.yahoo.com',
                'id.search.yahoo.com',
                'ie.search.yahoo.com',
                'il.search.yahoo.com',
                'in.search.yahoo.com',
                'it.search.yahoo.com',
                'malaysia.search.yahoo.com',
                'nl.search.yahoo.com',
                'no.search.yahoo.com',
                'ph.search.yahoo.com',
                'pl.search.yahoo.com',
                'qc.search.yahoo.com',
                'r.search.yahoo.com',
                'ro.search.yahoo.com',
                'ru.search.yahoo.com',
                'se.search.yahoo.com',
                'sg.search.yahoo.com',
                'tr.search.yahoo.com',
                'tw.search.yahoo.com',
                'ua.search.yahoo.com',
                'uk.search.yahoo.com',
                'vn.search.yahoo.com',
                'za.search.yahoo.com',
                'uk.search.yahoo.com',
                'search.yahoo.co.jp',
                'co.search.yahoo.com'
            ),
        ),
        array(
            'name'    => 'Bing',
            'type'    => 'Search',
            'domains' => array('www.bing.com', 'cn.bing.com'),
        ),
        array(
            'name'    => 'Yandex',
            'type'    => 'Search',
            'domains' => array(
                'yandex.com',
                'yandex.ru',
                'yandex.ua',
                'yandex.by',
                'yandex.kz',
                'yandex.uz',
                'yandex.com.tr',
                'yandex.fr',
                'yandex.az',
                'yandex.com.ge',
                'yandex.com.am',
                'yandex.co.il',
                'yandex.lv',
                'yandex.lt',
                'yandex.ee',
                'yandex.md',
                'yandex.tm',
                'yandex.tj'
            ),
        ),
        array(
            'name'    => 'DuckDuckGo',
            'type'    => 'Search',
            'domains' => array('duckduckgo.com'),
        ),
        array(
            'name'    => 'Ecosia',
            'type'    => 'Search',
            'domains' => array('www.ecosia.org'),
        ),
        array(
            'name'    => 'Qwant',
            'type'    => 'Search',
            'domains' => array('www.qwant.com'),
        ),
        array(
            'name'    => 'AlohaFind',
            'type'    => 'Search',
            'domains' => array('alohafind.com'),
        ),
        array(
            'name'    => 'Brave',
            'type'    => 'Search',
            'domains' => array('search.brave.com'),
        ),
        array(
            'name'    => 'Presearch',
            'type'    => 'Search',
            'domains' => array('presearch.com'),
        ),
        array(
            'name'    => 'Twitter',
            'type'    => 'Social',
            'domains' => array(
                'twitter.com',
                't.co',
                'x.com',
                'mobile.twitter.com'
            ),
        ),
        array(
            'name'    => 'Threads',
            'type'    => 'Social',
            'domains' => array(
                'www.threads.net',
                'threads.net',
                'www.threads.com',
                'l.threads.com'
            ),
        ),
        array(
            'name'    => 'Bluesky',
            'type'    => 'Social',
            'domains' => array('bsky.app'),
        ),
        array(
            'name'    => 'Facebook',
            'type'    => 'Social',
            'domains' => array(
                'www.facebook.com',
                'm.facebook.com',
                'lm.facebook.com',
                'l.facebook.com'
            ),
        ),
        array(
            'name'    => 'Instagram',
            'type'    => 'Social',
            'domains' => array('www.instagram.com', 'l.instagram.com', 'lm.instagram.com'),
        ),
        array(
            'name'    => 'TikTok',
            'type'    => 'Social',
            'domains' => array('www.tiktok.com'),
        ),
        array(
            'name'    => 'LinkedIn',
            'type'    => 'Social',
            'domains' => array('www.linkedin.com', 'com.linkedin.android'),
        ),
        array(
            'name'    => 'Pinterest',
            'type'    => 'Social',
            'domains' => array('www.pinterest.com'),
        ),
        array(
            'name'    => 'YouTube',
            'type'    => 'Social',
            'domains' => array('www.youtube.com'),
        ),
        array(
            'name'    => 'ArtStation',
            'type'    => 'Social',
            'domains' => array('www.artstation.com'),
        ),
        array(
            'name'    => 'Bandcamp',
            'type'    => 'Social',
            'domains' => array('bandcamp.com'),
        ),
        array(
            'name'    => 'Behance',
            'type'    => 'Social',
            'domains' => array('www.behance.net'),
        ),
        array(
            'name'    => 'Bitbucket',
            'type'    => 'Social',
            'domains' => array('bitbucket.org'),
        ),
        array(
            'name'    => 'CodePen',
            'type'    => 'Social',
            'domains' => array('codepen.io'),
        ),
        array(
            'name'    => 'DeviantArt',
            'type'    => 'Social',
            'domains' => array('www.deviantart.com'),
        ),
        array(
            'name'    => 'Discord',
            'type'    => 'Social',
            'domains' => array('discord.com'),
        ),
        array(
            'name'    => 'Dribble',
            'type'    => 'Social',
            'domains' => array('dribbble.com'),
        ),
        array(
            'name'    => 'Flickr',
            'type'    => 'Social',
            'domains' => array('flickr.com'),
        ),
        array(
            'name'    => 'GitHub',
            'type'    => 'Social',
            'domains' => array('gist.github.com', 'github.com'),
        ),
        array(
            'name'    => 'Goodreads',
            'type'    => 'Social',
            'domains' => array('www.goodreads.com'),
        ),
        array(
            'name'    => 'Hacker News',
            'type'    => 'Social',
            'domains' => array('news.ycombinator.com'),
        ),
        array(
            'name'    => 'Meetup',
            'type'    => 'Social',
            'domains' => array('www.meetup.com'),
        ),
        array(
            'name'    => 'Mixcloud',
            'type'    => 'Social',
            'domains' => array('www.mixcloud.com'),
        ),
        array(
            'name'    => 'Patreon',
            'type'    => 'Social',
            'domains' => array('www.patreon.com'),
        ),
        array(
            'name'    => 'Quora',
            'type'    => 'Social',
            'domains' => array('bn.quora.com', 'www.quora.com'),
        ),
        array(
            'name'    => 'Tencent QQ',
            'type'    => 'Social',
            'domains' => array('www.qq.com'),
        ),
        array(
            'name'    => 'Ravelry',
            'type'    => 'Social',
            'domains' => array('www.ravelry.com'),
        ),
        array(
            'name'    => 'Reddit',
            'type'    => 'Social',
            'domains' => array('out.reddit.com', 'www.reddit.com'),
        ),
        array(
            'name'    => 'Slack',
            'type'    => 'Social',
            'domains' => array('slack.com'),
        ),
        array(
            'name'    => 'SlideShare',
            'type'    => 'Social',
            'domains' => array('www.slideshare.net'),
        ),
        array(
            'name'    => 'Snapchat',
            'type'    => 'Social',
            'domains' => array('www.snapchat.com'),
        ),
        array(
            'name'    => 'SoundCloud',
            'type'    => 'Social',
            'domains' => array('soundcloud.com'),
        ),
        array(
            'name'    => 'Stack Overflow',
            'type'    => 'Social',
            'domains' => array('stackoverflow.com'),
        ),
        array(
            'name'    => 'StumbleUpon',
            'type'    => 'Social',
            'domains' => array('www.stumbleupon.com'),
        ),
        array(
            'name'    => 'Telegram',
            'type'    => 'Social',
            'domains' => array('telegram.org'),
        ),
        array(
            'name'    => 'Weibo',
            'type'    => 'Social',
            'domains' => array('weibo.com'),
        ),
        array(
            'name'    => 'Tumblr',
            'type'    => 'Social',
            'domains' => array('www.tumblr.com'),
        ),
        array(
            'name'    => 'Twitch',
            'type'    => 'Social',
            'domains' => array('www.twitch.tv'),
        ),
        array(
            'name'    => 'Vimeo',
            'type'    => 'Social',
            'domains' => array('vimeo.com'),
        ),
        array(
            'name'    => 'WeChat',
            'type'    => 'Social',
            'domains' => array('www.wechat.com'),
        ),
        array(
            'name'    => 'WhatsApp',
            'type'    => 'Social',
            'domains' => array('www.whatsapp.com'),
        ),
        array(
            'name'    => 'Udemy',
            'type'    => 'Social',
            'domains' => array('www.udemy.com'),
        ),
        array(
            'name'    => '500px',
            'type'    => 'Social',
            'domains' => array('500px.com'),
        ),
        array(
            'name'    => 'WordPress.org',
            'type'    => 'Social',
            'domains' => array(
                'wordpress.org',
                'ru.wordpress.org',
                'ca.wordpress.org',
                'fr.wordpress.org',
                'pl.wordpress.org',
                'id.wordpress.org',
                'ur.wordpress.org',
                'bn.wordpress.org',
                'ja.wordpress.org',
                'pt.wordpress.org',
                'it.wordpress.org',
                'hy.wordpress.org',
                'hi.wordpress.org',
                'de.wordpress.org',
                'ar.wordpress.org',
                'es.wordpress.org',
                'cn.wordpress.org'
            ),
        )
    );

    /**
     * Schema version stored in apvc_db_schema. Bump it when the tables change.
     */
    const SCHEMA_VERSION = '4';

    /**
     * Up to 10.x, page_views.page held the pagination number (nearly always 1).
     * From 11.0 it holds the views_data id of the page viewed, which every
     * report joins on. Older rows are converted once, in batches, through cron.
     */
    const PAGE_COLUMN_OPTION = 'apvc_page_column';

    const PAGE_COLUMN_HOOK = 'apvc_convert_page_column';

    const PAGE_COLUMN_BATCH = 20000;

    public function __construct() {
        add_action( 'apvc_start_migration', array($this, 'start_migration') );
    }

    public function is_migrating() {
        return 'inprogress' === get_option( 'apvc_migration_process_bulk_90x', true );
    }

    public function start_migration() {
        delete_post_meta_by_key( 'post_starting_count' );
        update_option( 'apvc_migration_process_bulk_90x', 'completed' );
        update_option( 'apvc_db_version', '1' );
    }

    /**
     * Move pre-9.0 view counts into each post's starting count.
     *
     * The admin screen calls this until it reports "completed". Old per-visit
     * rows are not replayed; only the totals carry over.
     *
     * @param int $chunk_index Chunk number; 0 creates the new tables first.
     * @param int $chunk_size  Unused, kept for the admin script.
     * @return void Sends JSON.
     */
    public function migrating_data( $chunk_index, $chunk_size ) {
        unset($chunk_size);
        update_option( 'apvc_migration_process_bulk_90x', 'in_progress' );
        if ( 0 === absint( $chunk_index ) ) {
            self::create_tables_and_settings();
        }
        self::create_records_to_starting_number();
        return wp_send_json_success( array(
            'status' => 'completed',
        ) );
    }

    public static function create_records_to_starting_number() {
        global $wpdb;
        $history_table = self::get_table_name( self::OLD_STATS_TABLE, 'yes' );
        if ( !self::is_table_exists( $history_table ) ) {
            return;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off read of the legacy table.
        $old_records = $wpdb->get_results( $wpdb->prepare( 'SELECT COUNT(*) AS views, article_id AS id FROM %i WHERE article_id != 0 GROUP BY article_id', $history_table ) );
        foreach ( (array) $old_records as $record ) {
            update_post_meta( absint( $record->id ), 'apvc_starting_count', absint( $record->views ) );
        }
    }

    /**
     * Default settings, added only when an option does not exist yet.
     */
    private static function add_default_options() {
        $defaults = array(
            'apvc_basic_settings'             => array(
                'apvc_enable_counter' => 'on',
                'apvc_post_types'     => array('post', 'page'),
                'apvc_exclude_users'  => array(),
                'apvc_exclude_posts'  => array(),
                'apvc_exclude_ips'    => array(),
            ),
            'apvc_widget_settings'            => array(
                'apvc_show_icon'                    => 'on',
                'apvc_widget_display'               => 'disable',
                'apvc_default_counter_text_color'   => '#000000',
                'apvc_default_counter_border_color' => '#000000',
                'apvc_default_background_color'     => '#E5E5E59E',
                'apvc_default_border_radius'        => 5,
                'apvc_default_border_style'         => 'solid',
                'apvc_default_font_style'           => 'normal',
                'apvc_default_border_width'         => 2,
                'apvc_widget_display_fe'            => 'center',
                'apvc_widget_width'                 => 300,
                'apvc_widget_padding'               => 5,
                'apvc_default_label'                => __( 'Total Visits:', 'advanced-page-visit-counter' ),
                'apvc_today_label'                  => __( "Today's Visits:", 'advanced-page-visit-counter' ),
                'apvc_total_counts_label'           => __( 'All time total visits:', 'advanced-page-visit-counter' ),
            ),
            'apvc_widget_visibility_settings' => array(
                'apvc_total_visits_cr_page' => '',
                'apvc_show_total_counts'    => '',
                'apvc_show_today_counts'    => 'on',
            ),
            'apvc_widget_template_settings'   => array(
                'apvc_widget_templates' => '-',
            ),
            'apvc_advanced_settings'          => array(
                'apvc_show_shorthand_counter' => '',
                'apvc_track_loggedin_users'   => '',
            ),
        );
        foreach ( $defaults as $option => $value ) {
            if ( false === get_option( $option, false ) ) {
                add_option( $option, $value );
            }
        }
    }

    /**
     * CREATE TABLE statements in dbDelta() format.
     *
     * @return string[]
     */
    private static function table_schemas() {
        global $wpdb;
        $c = $wpdb->get_charset_collate();
        $schemas = array(
            'CREATE TABLE ' . self::get_table_name( self::REFERRERS ) . " (\n  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  domain_name varchar(256) NOT NULL,\n  PRIMARY KEY  (id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::SESSIONS ) . " (\n  user_session_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  visitor_id varchar(256) NULL,\n  first_view_id bigint(20) unsigned NULL,\n  last_view_id bigint(20) unsigned NULL,\n  referrer_id bigint(20) unsigned NULL,\n  campaign_id bigint(20) unsigned NULL,\n  created_at datetime NULL,\n  device_type varchar(256) NULL,\n  device_os varchar(256) NULL,\n  device_browser varchar(256) NULL,\n  device_browser_ver varchar(256) NULL,\n  city_id bigint(20) unsigned NULL,\n  state_id bigint(20) unsigned NULL,\n  country_id bigint(20) unsigned NULL,\n  site_id bigint(20) unsigned NULL,\n  session_ended_at datetime NULL,\n  PRIMARY KEY  (user_session_id),\n  KEY visitor_id (visitor_id(191),first_view_id,last_view_id,referrer_id,campaign_id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::CITIES ) . " (\n  city_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  country_id bigint(20) unsigned NULL,\n  city varchar(64) NULL,\n  PRIMARY KEY  (city_id),\n  KEY city_id (city_id,country_id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::STATES ) . " (\n  state_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  country_id bigint(20) unsigned NULL,\n  state_name varchar(64) NULL,\n  PRIMARY KEY  (state_id),\n  KEY state_id (state_id,country_id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::COUNTRIES ) . " (\n  country_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  country_code varchar(4) NULL,\n  country varchar(64) NULL,\n  continent varchar(16) NULL,\n  PRIMARY KEY  (country_id),\n  KEY country_id (country_id,country)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::VIEWS ) . " (\n  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  page_id bigint(20) unsigned NULL,\n  viewed_at datetime NULL DEFAULT CURRENT_TIMESTAMP,\n  page bigint(20) unsigned NULL,\n  user_session_id bigint(20) unsigned NULL,\n  exit_page varchar(256) NULL,\n  PRIMARY KEY  (id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::VIEWS_DATA ) . " (\n  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  type varchar(256) NULL,\n  singular_id bigint(20) unsigned NULL,\n  author_id bigint(20) unsigned NULL,\n  date_archive varchar(256) NULL,\n  search_querystring varchar(256) NULL,\n  post_type varchar(256) NULL,\n  term_id varchar(256) NULL,\n  stored_title varchar(256) NULL,\n  stored_url varchar(256) NULL,\n  stored_type varchar(256) NULL,\n  stored_type_label varchar(256) NULL,\n  stored_author_id varchar(256) NULL,\n  stored_author varchar(256) NULL,\n  stored_date varchar(256) NULL,\n  stored_category varchar(256) NULL,\n  views bigint(20) NULL,\n  PRIMARY KEY  (id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::REFERRER_TYPES ) . " (\n  referrer_group_id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  name varchar(2048) NULL,\n  domain varchar(2048) NULL,\n  domain_to_match varchar(2048) NULL,\n  type enum('Search','Social','Referrer') NULL,\n  PRIMARY KEY  (referrer_group_id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::WC_ORDERS ) . " (\n  order_id bigint(20) unsigned NOT NULL,\n  view_id bigint(20) unsigned NULL,\n  visitor_id varchar(2048) NULL,\n  order_total bigint(20) unsigned NULL,\n  total_refunded bigint(20) unsigned NULL,\n  total_refunds bigint(20) unsigned NULL,\n  discount bigint(20) unsigned NULL,\n  coupon_used varchar(2048) NULL,\n  integration varchar(2048) NULL,\n  order_status varchar(2048) NULL,\n  created_at datetime NULL,\n  PRIMARY KEY  (order_id)\n) {$c};",
            'CREATE TABLE ' . self::get_table_name( self::SHORTCODES ) . " (\n  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n  title varchar(2048) NULL,\n  shortcode varchar(2048) NULL,\n  configuration varchar(2048) NULL,\n  date datetime NULL,\n  PRIMARY KEY  (id)\n) {$c};"
        );
        return $schemas;
    }

    /**
     * Create or update every table, the upload folders and the default settings.
     * Safe to run on every activation and upgrade: existing data is kept.
     */
    public static function install() {
        wp_mkdir_p( APVC_EXPORT_DIR );
        wp_mkdir_p( APVC_GEO_DB_DIR );
        self::add_default_options();
        self::fix_states_primary_key();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( self::table_schemas() );
        self::seed_referrer_types();
        self::start_page_column_conversion();
        update_option( 'apvc_db_schema', self::SCHEMA_VERSION, false );
    }

    /**
     * Mark where the old-format rows end and start converting them.
     * Runs once; rows recorded after this point are already in the new format.
     */
    public static function start_page_column_conversion() {
        global $wpdb;
        if ( false !== get_option( self::PAGE_COLUMN_OPTION, false ) ) {
            return;
        }
        $table = self::get_table_name( self::VIEWS );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-off read of the plugin's own table.
        $last = ( self::is_table_exists( $table ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT MAX(id) FROM %i', $table ) ) : 0 );
        if ( $last < 1 ) {
            update_option( self::PAGE_COLUMN_OPTION, array(
                'done' => true,
            ), false );
            return;
        }
        update_option( self::PAGE_COLUMN_OPTION, array(
            'done' => false,
            'next' => 0,
            'last' => $last,
        ), false );
        if ( !wp_next_scheduled( self::PAGE_COLUMN_HOOK ) ) {
            wp_schedule_single_event( time(), self::PAGE_COLUMN_HOOK );
        }
    }

    /**
     * Convert one batch of old rows: each view of a post points at that post's
     * views_data row. Views 10.x did not tie to a post (archives, the home page)
     * cannot be placed and are left without a page. Reschedules itself until done.
     *
     * @return bool Whether every old row is converted.
     */
    public static function convert_page_column() {
        global $wpdb;
        $state = get_option( self::PAGE_COLUMN_OPTION, false );
        if ( !is_array( $state ) || !empty( $state['done'] ) ) {
            return true;
        }
        $from = (int) $state['next'];
        $to = min( (int) $state['last'], $from + self::PAGE_COLUMN_BATCH );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batched one-off update of the plugin's own table.
        $wpdb->query( $wpdb->prepare(
            "UPDATE %i AS v\n\t\t\t\tLEFT JOIN ( SELECT singular_id, MIN(id) AS id FROM %i WHERE type = 'singular' GROUP BY singular_id ) AS d ON d.singular_id = v.page_id\n\t\t\t\tSET v.page = d.id\n\t\t\t\tWHERE v.id > %d AND v.id <= %d",
            self::get_table_name( self::VIEWS ),
            self::get_table_name( self::VIEWS_DATA ),
            $from,
            $to
        ) );
        $state['next'] = $to;
        $state['done'] = $to >= (int) $state['last'];
        update_option( self::PAGE_COLUMN_OPTION, $state, false );
        if ( $state['done'] ) {
            // Cached reports were built from the old values.
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Clearing the plugin's own cached reports.
            $wpdb->query( $wpdb->prepare(
                'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
                $wpdb->options,
                $wpdb->esc_like( '_transient_apvc_' ) . '%',
                $wpdb->esc_like( '_transient_timeout_apvc_' ) . '%'
            ) );
            return true;
        }
        wp_schedule_single_event( time(), self::PAGE_COLUMN_HOOK );
        return false;
    }

    /**
     * Run install() once after an update that changed the schema.
     */
    public static function maybe_upgrade() {
        if ( self::SCHEMA_VERSION !== get_option( 'apvc_db_schema' ) ) {
            self::install();
        }
    }

    /**
     * Older versions made country_id the states table's primary key, so only one
     * state per country could be stored. Move the key to state_id.
     */
    private static function fix_states_primary_key() {
        global $wpdb;
        $table = self::get_table_name( self::STATES );
        if ( !self::is_table_exists( $table ) ) {
            return;
        }
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- One-off fix to the plugin's own table.
        $primary = $wpdb->get_col( $wpdb->prepare( 'SHOW KEYS FROM %i WHERE Key_name = %s', $table, 'PRIMARY' ), 4 );
        if ( array('country_id') === $primary ) {
            $wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP PRIMARY KEY, ADD PRIMARY KEY (state_id)', $table ) );
        }
        // phpcs:enable
    }

    /**
     * Add the known search and social referrers that are not stored yet.
     */
    private static function seed_referrer_types() {
        global $wpdb;
        $table = self::get_table_name( self::REFERRER_TYPES );
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Plugin's own table.
        $existing = $wpdb->get_col( $wpdb->prepare( 'SELECT domain_to_match FROM %i', $table ) );
        $existing = array_flip( (array) $existing );
        foreach ( self::$referrers as $group ) {
            foreach ( $group['domains'] as $domain ) {
                if ( isset( $existing[$domain] ) ) {
                    continue;
                }
                $wpdb->insert( $table, array(
                    'name'            => $group['name'],
                    'domain'          => $group['domains'][0],
                    'domain_to_match' => $domain,
                    'type'            => $group['type'],
                ), array(
                    '%s',
                    '%s',
                    '%s',
                    '%s'
                ) );
                $existing[$domain] = true;
            }
        }
        // phpcs:enable
    }

    /**
     * Create the tables, then empty the stats (used by migration and "Start fresh").
     *
     * @param string $action 'fresh' to mark the migration as done.
     * @return bool
     */
    public static function create_tables_and_settings( $action = 'default' ) {
        if ( 'completed' === get_option( 'apvc_migration_process_bulk_90x', true ) && self::is_table_exists( self::get_table_name( self::VIEWS ) ) && 'fresh' !== $action ) {
            return false;
        }
        self::install();
        global $wpdb;
        $tables = array(
            self::REFERRERS,
            self::SESSIONS,
            self::VIEWS,
            self::VIEWS_DATA,
            self::SHORTCODES,
            self::CITIES,
            self::STATES,
            self::COUNTRIES,
            self::WC_ORDERS
        );
        foreach ( $tables as $table ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Emptying the plugin's own table on request.
            $wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', self::get_table_name( $table ) ) );
        }
        if ( 'fresh' === $action ) {
            return update_option( 'apvc_migration_process_bulk_90x', 'completed', false );
        }
        return update_option( 'apvc_version', ADVANCED_PAGE_VISIT_COUNTER_VERSION, false );
    }

    public static function migrate_records_count() {
        global $wpdb;
        $history_table = self::get_table_name( self::OLD_STATS_TABLE, 'yes' );
        if ( !self::is_table_exists( $history_table ) ) {
            return null;
        }
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Legacy table.
        return $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE id > %d', $history_table, 0 ) );
    }

    /**
     * Whether a table exists.
     *
     * @param string $table_name Full table name.
     * @return bool
     */
    public static function is_table_exists( $table_name ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Schema check.
        return $table_name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table_name ) ) );
    }

    public static function update_migration() {
        update_option( 'apvc_migration_process_bulk_90x', 'completed' );
    }

    public static function start_fresh( $action ) {
        return self::create_tables_and_settings( $action );
    }

    /**
     * Drop the pre-9.0 tables once their data has been carried over.
     *
     * @return int|bool
     */
    public static function clean_old_stats() {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Removing the plugin's own legacy tables on request.
        $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'apvc_user_locations' ) );
        return $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::get_table_name( self::OLD_STATS_TABLE, 'yes' ) ) );
        // phpcs:enable
    }

}
