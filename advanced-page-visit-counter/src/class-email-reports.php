<?php

/**
 * Email reports: a summary of the last week sent to the site's admin email.
 *
 * Off until turned on in Settings. A daily WP-Cron event at 08:00 site time
 * sends the weekly report on the first day of the week (Settings > General),
 * covering the seven days before. Pro adds a monthly report, more recipients
 * and a choice of sections.
 *
 * @package Advanced_Page_Visit_Counter
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Email reports.
 */
class APVC_Email_Reports {
    const OPTION = 'apvc_email_reports';

    const EVENT = 'apvc_email_reports_tick';

    const SENT = 'apvc_email_reports_sent';

    /**
     * Sections a report can have, in the order they are shown.
     *
     * @return array<string,string> key => label.
     */
    public static function sections() {
        return array(
            'totals'    => __( 'Totals', 'advanced-page-visit-counter' ),
            'pages'     => __( 'Top pages', 'advanced-page-visit-counter' ),
            'sources'   => __( 'Traffic sources', 'advanced-page-visit-counter' ),
            'entry'     => __( 'Entry pages', 'advanced-page-visit-counter' ),
            'countries' => __( 'Countries', 'advanced-page-visit-counter' ),
        );
    }

    /**
     * Hook up.
     */
    public static function init() {
        add_action( self::EVENT, array(__CLASS__, 'tick') );
        add_action( 'init', array(__CLASS__, 'keep_schedule') );
    }

    /**
     * Whether the Pro report options apply on this site.
     *
     * @return bool
     */
    public static function is_pro() {
        return false;
    }

    /**
     * Saved settings with defaults filled in.
     *
     * @return array{enabled:string,frequency:string,recipients:string,sections:string[]}
     */
    public static function get_settings() {
        $saved = get_option( self::OPTION, array() );
        $saved = ( is_array( $saved ) ? $saved : array() );
        $out = array(
            'enabled'    => ( isset( $saved['enabled'] ) && 'on' === $saved['enabled'] ? 'on' : '' ),
            'frequency'  => 'weekly',
            'recipients' => '',
            'sections'   => array_keys( self::sections() ),
            'admin'      => (string) get_option( 'admin_email' ),
        );
        return $out;
    }

    /**
     * Clean and store settings, then fix the schedule.
     *
     * @param array $values Values from the Settings screen.
     * @return array Saved settings.
     */
    public static function save_settings( $values ) {
        $values = (array) $values;
        $clean = array(
            'enabled' => ( isset( $values['enabled'] ) && 'on' === $values['enabled'] ? 'on' : '' ),
        );
        update_option( self::OPTION, $clean, false );
        self::keep_schedule();
        return self::get_settings();
    }

    /**
     * Valid, unique addresses from a comma- or line-separated list, at most 10.
     *
     * @param string $list Addresses.
     * @return string[]
     */
    public static function clean_emails( $list ) {
        $out = array();
        foreach ( preg_split( '/[\\s,;]+/', $list ) as $email ) {
            $email = sanitize_email( $email );
            if ( $email && is_email( $email ) && !in_array( strtolower( $email ), array_map( 'strtolower', $out ), true ) ) {
                $out[] = $email;
            }
        }
        return array_slice( $out, 0, 10 );
    }

    /**
     * Who a report goes to: the admin email, plus Pro's extra recipients.
     *
     * @return string[]
     */
    public static function recipients() {
        $settings = self::get_settings();
        $admin = sanitize_email( $settings['admin'] );
        $list = ( $admin ? array($admin) : array() );
        foreach ( self::clean_emails( $settings['recipients'] ) as $email ) {
            if ( !in_array( strtolower( $email ), array_map( 'strtolower', $list ), true ) ) {
                $list[] = $email;
            }
        }
        return $list;
    }

    /**
     * Schedule the daily check when reports are on, clear it when they are off.
     */
    public static function keep_schedule() {
        $enabled = 'on' === self::get_settings()['enabled'];
        $next = wp_next_scheduled( self::EVENT );
        if ( $enabled && !$next ) {
            $at = new DateTimeImmutable('today 08:00', wp_timezone());
            if ( $at->getTimestamp() <= time() ) {
                $at = $at->modify( '+1 day' );
            }
            wp_schedule_event( $at->getTimestamp(), 'daily', self::EVENT );
        } elseif ( !$enabled && $next ) {
            wp_clear_scheduled_hook( self::EVENT );
        }
    }

    /**
     * The period a report sent on a given day covers, or null when no report
     * is due that day.
     *
     * @param DateTimeImmutable $day       Day in the site's time zone.
     * @param string            $frequency weekly or monthly.
     * @return array{start:string,end:string,key:string}|null
     */
    public static function due_period( DateTimeImmutable $day, $frequency ) {
        $day = $day->setTime( 0, 0 );
        if ( (int) $day->format( 'w' ) !== (int) get_option( 'start_of_week', 1 ) ) {
            return null;
        }
        $end = $day->modify( '-1 day' );
        $start = $end->modify( '-6 days' );
        return array(
            'start' => $start->format( 'Y-m-d' ),
            'end'   => $end->format( 'Y-m-d' ),
            'key'   => 'weekly-' . $start->format( 'Y-m-d' ),
        );
    }

    /**
     * The daily cron check: send the report if one is due and not sent yet.
     */
    public static function tick() {
        $settings = self::get_settings();
        if ( 'on' !== $settings['enabled'] ) {
            return;
        }
        $period = self::due_period( new DateTimeImmutable('now', wp_timezone()), $settings['frequency'] );
        if ( !$period || get_option( self::SENT ) === $period['key'] ) {
            return;
        }
        if ( self::send( $period['start'], $period['end'], self::recipients() ) ) {
            update_option( self::SENT, $period['key'], false );
        }
    }

    /**
     * The period a test or preview covers: the last seven days, or for
     * monthly reports the last full calendar month.
     *
     * @return array{start:string,end:string}
     */
    public static function sample_period() {
        $settings = self::get_settings();
        $yesterday = new DateTimeImmutable('yesterday', wp_timezone());
        if ( 'monthly' === $settings['frequency'] ) {
            $last = new DateTimeImmutable('last day of previous month', wp_timezone());
            return array(
                'start' => $last->modify( 'first day of this month' )->format( 'Y-m-d' ),
                'end'   => $last->format( 'Y-m-d' ),
            );
        }
        return array(
            'start' => $yesterday->modify( '-6 days' )->format( 'Y-m-d' ),
            'end'   => $yesterday->format( 'Y-m-d' ),
        );
    }

    /**
     * Send one report.
     *
     * @param string   $start First day, Y-m-d.
     * @param string   $end   Last day, Y-m-d.
     * @param string[] $to    Recipients.
     * @return bool Whether wp_mail accepted it.
     */
    public static function send( $start, $end, $to ) {
        if ( empty( $to ) ) {
            return false;
        }
        $report = self::build( $start, $end );
        return wp_mail(
            $to,
            $report['subject'],
            $report['html'],
            array('Content-Type: text/html; charset=UTF-8')
        );
    }

    /**
     * The numbers a report shows.
     *
     * @param string $start First day, Y-m-d.
     * @param string $end   Last day, Y-m-d.
     * @return array
     */
    public static function data( $start, $end ) {
        $range = new APVC_Stats($start, $end);
        $previous = $range->previous();
        $sections = self::get_settings()['sections'];
        $data = array(
            'start'    => $range->start->format( 'Y-m-d' ),
            'end'      => $range->end->format( 'Y-m-d' ),
            'sections' => $sections,
            'totals'   => $range->totals(),
            'previous' => $previous->totals(),
        );
        if ( in_array( 'pages', $sections, true ) ) {
            $data['pages'] = $range->top_pages( 5 );
            $before = $previous->views_for_pages( wp_list_pluck( $data['pages'], 'id' ) );
            foreach ( $data['pages'] as &$page ) {
                $page['previous_views'] = ( isset( $before[$page['id']] ) ? $before[$page['id']] : 0 );
            }
            unset($page);
        }
        if ( in_array( 'sources', $sections, true ) ) {
            $data['sources'] = $range->sources()['groups'];
        }
        if ( in_array( 'entry', $sections, true ) ) {
            $data['entry'] = $range->entry_exit( 'entry', 5 );
        }
        if ( in_array( 'countries', $sections, true ) ) {
            $data['countries'] = $range->breakdown( 'country', 5 );
        }
        return $data;
    }

    /**
     * "+12%" / "−4%" / "new" against the previous period.
     *
     * @param int $now    This period.
     * @param int $before Previous period.
     * @return array{text:string,color:string}
     */
    private static function change( $now, $before ) {
        if ( !$before ) {
            return array(
                'text'  => ( $now ? __( 'new', 'advanced-page-visit-counter' ) : '–' ),
                'color' => '#646970',
            );
        }
        $pct = (int) round( ($now - $before) / $before * 100 );
        if ( 0 === $pct ) {
            return array(
                'text'  => '0%',
                'color' => '#646970',
            );
        }
        return array(
            'text'  => (( $pct > 0 ? '+' : '−' )) . number_format_i18n( abs( $pct ) ) . '%',
            'color' => ( $pct > 0 ? '#008a20' : '#b32d2e' ),
        );
    }

    /**
     * Subject and HTML body of a report.
     *
     * @param string $start First day, Y-m-d.
     * @param string $end   Last day, Y-m-d.
     * @return array{subject:string,html:string,data:array}
     */
    public static function build( $start, $end ) {
        $data = self::data( $start, $end );
        $site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        $tz = wp_timezone();
        $from = DateTimeImmutable::createFromFormat( '!Y-m-d', $data['start'], $tz );
        $to = DateTimeImmutable::createFromFormat( '!Y-m-d', $data['end'], $tz );
        $dates = sprintf( 
            /* translators: 1: first day, 2: last day. */
            __( '%1$s – %2$s', 'advanced-page-visit-counter' ),
            wp_date( 'j M', $from->getTimestamp(), $tz ),
            wp_date( 'j M Y', $to->getTimestamp(), $tz )
         );
        $subject = sprintf( 
            /* translators: 1: site name, 2: date range. */
            __( '%1$s visits, %2$s', 'advanced-page-visit-counter' ),
            $site,
            $dates
         );
        $muted = 'color:#646970;';
        $cell = 'padding:8px 0;border-bottom:1px solid #f0f0f1;font-size:14px;';
        $num = $cell . 'text-align:right;white-space:nowrap;padding-left:12px;';
        $head = 'margin:28px 0 8px;font-size:16px;font-weight:600;color:#1d2327;';
        $html = '<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $subject ) . '</title></head>';
        $html .= '<body style="margin:0;padding:0;background:#f6f7f7;">';
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f7f7;"><tr><td align="center" style="padding:24px 12px;">';
        $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #dcdcde;border-radius:8px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#1d2327;"><tr><td style="padding:28px 28px 32px;">';
        $html .= '<p style="margin:0 0 4px;font-size:13px;' . $muted . '">' . esc_html( $site ) . '</p>';
        $html .= '<h1 style="margin:0;font-size:22px;line-height:1.3;">' . esc_html( $dates ) . '</h1>';
        if ( in_array( 'totals', $data['sections'], true ) ) {
            $cards = array(
                'views'    => __( 'Views', 'advanced-page-visit-counter' ),
                'visitors' => __( 'Visitors', 'advanced-page-visit-counter' ),
                'sessions' => __( 'Visits', 'advanced-page-visit-counter' ),
            );
            $html .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:20px;"><tr>';
            foreach ( $cards as $key => $label ) {
                $diff = self::change( (int) $data['totals'][$key], (int) $data['previous'][$key] );
                $html .= '<td width="33%" valign="top" style="padding:14px;border:1px solid #f0f0f1;border-radius:6px;">';
                $html .= '<div style="font-size:13px;' . $muted . '">' . esc_html( $label ) . '</div>';
                $html .= '<div style="font-size:24px;font-weight:700;margin-top:4px;">' . esc_html( number_format_i18n( (int) $data['totals'][$key] ) ) . '</div>';
                $html .= '<div style="font-size:13px;margin-top:2px;color:' . esc_attr( $diff['color'] ) . ';">' . esc_html( $diff['text'] ) . '</div>';
                $html .= '</td>';
            }
            $html .= '</tr></table>';
            $html .= '<p style="margin:8px 0 0;font-size:12px;' . $muted . '">' . esc_html__( 'Change is against the period of the same length just before.', 'advanced-page-visit-counter' ) . '</p>';
        }
        $table = function ( $title, $col, $rows ) use(
            $head,
            $cell,
            $num,
            $muted
        ) {
            $out = '<h2 style="' . $head . '">' . esc_html( $title ) . '</h2>';
            $out .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
            $out .= '<tr><td style="' . $cell . 'font-size:12px;' . $muted . '">' . esc_html( $col[0] ) . '</td><td style="' . $num . 'font-size:12px;' . $muted . '">' . esc_html( $col[1] ) . '</td></tr>';
            if ( !$rows ) {
                $out .= '<tr><td colspan="2" style="' . $cell . $muted . '">' . esc_html__( 'Nothing in this period.', 'advanced-page-visit-counter' ) . '</td></tr>';
            }
            foreach ( $rows as $row ) {
                $label = ( $row['url'] ? '<a href="' . esc_url( $row['url'] ) . '" style="color:#2271b1;text-decoration:none;">' . esc_html( $row['label'] ) . '</a>' : esc_html( $row['label'] ) );
                $out .= '<tr><td style="' . $cell . '">' . $label . '</td><td style="' . $num . '">' . esc_html( $row['value'] ) . '</td></tr>';
            }
            return $out . '</table>';
        };
        if ( isset( $data['pages'] ) ) {
            $rows = array();
            foreach ( $data['pages'] as $page ) {
                $diff = self::change( $page['views'], $page['previous_views'] );
                $rows[] = array(
                    'label' => $page['title'],
                    'url'   => $page['url'],
                    'value' => number_format_i18n( $page['views'] ) . ' (' . $diff['text'] . ')',
                );
            }
            $html .= $table( __( 'Top pages', 'advanced-page-visit-counter' ), array(__( 'Page', 'advanced-page-visit-counter' ), __( 'Views', 'advanced-page-visit-counter' )), $rows );
        }
        if ( isset( $data['sources'] ) ) {
            $total = array_sum( wp_list_pluck( $data['sources'], 'visits' ) );
            $rows = array();
            foreach ( $data['sources'] as $group ) {
                if ( !$group['visits'] ) {
                    continue;
                }
                $rows[] = array(
                    'label' => $group['label'],
                    'url'   => '',
                    'value' => number_format_i18n( $group['visits'] ) . ' (' . number_format_i18n( ( $total ? $group['visits'] / $total * 100 : 0 ) ) . '%)',
                );
            }
            $html .= $table( __( 'Traffic sources', 'advanced-page-visit-counter' ), array(__( 'Source', 'advanced-page-visit-counter' ), __( 'Visits', 'advanced-page-visit-counter' )), $rows );
        }
        if ( isset( $data['entry'] ) ) {
            $rows = array();
            foreach ( $data['entry'] as $page ) {
                $rows[] = array(
                    'label' => $page['title'],
                    'url'   => $page['url'],
                    'value' => number_format_i18n( $page['visits'] ),
                );
            }
            $html .= $table( __( 'Where visits started', 'advanced-page-visit-counter' ), array(__( 'Page', 'advanced-page-visit-counter' ), __( 'Visits', 'advanced-page-visit-counter' )), $rows );
        }
        if ( isset( $data['countries'] ) ) {
            $rows = array();
            foreach ( $data['countries'] as $country ) {
                $rows[] = array(
                    'label' => $country['label'],
                    'url'   => '',
                    'value' => number_format_i18n( $country['visits'] ),
                );
            }
            $html .= $table( __( 'Countries', 'advanced-page-visit-counter' ), array(__( 'Country', 'advanced-page-visit-counter' ), __( 'Visits', 'advanced-page-visit-counter' )), $rows );
        }
        $dashboard = add_query_arg( array(
            'page'    => APVC_DASHBOARD_PAGE_SLUG,
            'range'   => 'custom',
            'start'   => $data['start'],
            'end'     => $data['end'],
            'compare' => '1',
        ), admin_url( 'admin.php' ) );
        $settings = add_query_arg( array(
            'page'   => APVC_DASHBOARD_PAGE_SLUG,
            'screen' => 'settings',
        ), admin_url( 'admin.php' ) );
        $html .= '<p style="margin:28px 0 0;"><a href="' . esc_url( $dashboard ) . '" style="display:inline-block;background:#2271b1;color:#ffffff;text-decoration:none;padding:10px 16px;border-radius:4px;font-size:14px;">' . esc_html__( 'Open the full report', 'advanced-page-visit-counter' ) . '</a></p>';
        $html .= '</td></tr></table>';
        $html .= '<p style="max-width:600px;margin:16px auto 0;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;font-size:12px;line-height:1.5;' . $muted . '">';
        $html .= esc_html__( 'Sent by Advanced Page Visit Counter because email reports are turned on for this site.', 'advanced-page-visit-counter' ) . ' <a href="' . esc_url( $settings ) . '" style="color:#646970;">' . esc_html__( 'Change or stop these emails', 'advanced-page-visit-counter' ) . '</a></p>';
        $html .= '</td></tr></table></body></html>';
        return array(
            'subject' => $subject,
            'html'    => $html,
            'data'    => $data,
        );
    }

}
