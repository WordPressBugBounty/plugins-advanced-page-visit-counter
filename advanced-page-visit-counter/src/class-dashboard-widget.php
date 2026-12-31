<?php
/**
 * Widget on the main WordPress Dashboard: today, the last 7 days and the top
 * five pages of the last 7 days, for people who can see the reports.
 *
 * @package Advanced_Page_Visit_Counter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress Dashboard widget.
 */
class APVC_Dashboard_Widget {

	const ID  = 'apvc_dashboard_widget';
	const TTL = 300;

	/**
	 * Hook up.
	 */
	public static function init() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/**
	 * The widget's few styles, added to core's Dashboard stylesheet.
	 *
	 * @param string $hook Admin page hook.
	 */
	public static function styles( $hook ) {
		if ( 'index.php' !== $hook || ! APVC_Admin_Rest_API::can_manage() ) {
			return;
		}
		$id = '#' . self::ID;
		wp_add_inline_style(
			'dashboard',
			"{$id} .apvc-w__nums{display:flex;gap:24px;margin:4px 0 12px}
			{$id} .apvc-w__label{color:#646970;font-size:13px;margin:0 0 4px}
			{$id} .apvc-w__value{font-size:24px;font-weight:600;line-height:1.3}
			{$id} .apvc-w__change{font-size:12px;color:#646970}
			{$id} .apvc-w__change.is-up{color:#008a20}
			{$id} .apvc-w__change.is-down{color:#b32d2e}
			{$id} .apvc-w__bars{display:flex;align-items:flex-end;gap:4px;height:40px;margin-bottom:12px}
			{$id} .apvc-w__bars span{flex:1;background:#2271b1;border-radius:2px 2px 0 0;min-height:2px}
			{$id} .apvc-w__top{margin:0;border-top:1px solid #f0f0f1}
			{$id} .apvc-w__top li{display:flex;justify-content:space-between;gap:12px;margin:0;padding:6px 0;border-bottom:1px solid #f0f0f1}
			{$id} .apvc-w__top a{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}"
		);
	}

	/**
	 * Add the widget for people who can see the reports.
	 */
	public static function register() {
		if ( ! APVC_Admin_Rest_API::can_manage() || ! (bool) apply_filters( 'apvc_show_dashboard_widget', true ) ) {
			return;
		}
		wp_add_dashboard_widget( self::ID, __( 'Page visits', 'advanced-page-visit-counter' ), array( __CLASS__, 'render' ) );
	}

	/**
	 * The numbers the widget shows, cached for five minutes.
	 *
	 * @return array
	 */
	public static function data() {
		$today = wp_date( 'Y-m-d' );
		$key   = 'apvc_widget_' . $today;
		$data  = get_transient( $key );
		if ( is_array( $data ) ) {
			return $data;
		}

		$day   = new DateTimeImmutable( 'today', wp_timezone() );
		$week  = new APVC_Stats( $day->modify( '-6 days' )->format( 'Y-m-d' ), $today );
		$daily = $week->daily();

		$data = array(
			'today'    => (int) end( $daily['views'] ),
			'week'     => $week->totals()['views'],
			'previous' => $week->previous()->totals()['views'],
			'daily'    => $daily['views'],
			'top'      => $week->top_pages( 5 ),
		);
		set_transient( $key, $data, self::TTL );
		return $data;
	}

	/**
	 * "+12%" against the week before, or an empty string.
	 *
	 * @param int $now    This week.
	 * @param int $before Week before.
	 * @return array{text:string,class:string}
	 */
	private static function change( $now, $before ) {
		if ( ! $before ) {
			return array(
				'text'  => '',
				'class' => '',
			);
		}
		$pct = (int) round( ( $now - $before ) / $before * 100 );
		return array(
			/* translators: %s: percentage change, with its sign. */
			'text'  => sprintf( __( '%s vs the 7 days before', 'advanced-page-visit-counter' ), ( $pct > 0 ? '+' : ( $pct < 0 ? '−' : '' ) ) . number_format_i18n( abs( $pct ) ) . '%' ),
			'class' => $pct > 0 ? 'is-up' : ( $pct < 0 ? 'is-down' : '' ),
		);
	}

	/**
	 * Draw the widget.
	 */
	public static function render() {
		$data   = self::data();
		$change = self::change( $data['week'], $data['previous'] );
		$max    = max( 1, max( $data['daily'] ) );
		$url    = add_query_arg( 'page', APVC_DASHBOARD_PAGE_SLUG, admin_url( 'admin.php' ) );
		?>
		<div class="apvc-w__nums">
			<div>
				<div class="apvc-w__label"><?php esc_html_e( 'Today', 'advanced-page-visit-counter' ); ?></div>
				<div class="apvc-w__value"><?php echo esc_html( number_format_i18n( $data['today'] ) ); ?></div>
			</div>
			<div>
				<div class="apvc-w__label"><?php esc_html_e( 'Last 7 days', 'advanced-page-visit-counter' ); ?></div>
				<div class="apvc-w__value"><?php echo esc_html( number_format_i18n( $data['week'] ) ); ?></div>
				<?php if ( $change['text'] ) : ?>
					<div class="apvc-w__change <?php echo esc_attr( $change['class'] ); ?>"><?php echo esc_html( $change['text'] ); ?></div>
				<?php endif; ?>
			</div>
		</div>
		<div class="apvc-w__bars" role="img" aria-label="<?php echo esc_attr__( 'Views per day for the last 7 days', 'advanced-page-visit-counter' ); ?>">
			<?php foreach ( $data['daily'] as $views ) : ?>
				<span style="height:<?php echo esc_attr( (string) round( $views / $max * 100 ) ); ?>%" title="<?php echo esc_attr( number_format_i18n( $views ) ); ?>"></span>
			<?php endforeach; ?>
		</div>
		<?php if ( $data['top'] ) : ?>
			<p class="apvc-w__label"><?php esc_html_e( 'Top pages, last 7 days', 'advanced-page-visit-counter' ); ?></p>
			<ul class="apvc-w__top">
				<?php foreach ( $data['top'] as $page ) : ?>
					<li>
						<?php if ( $page['url'] ) : ?>
							<a href="<?php echo esc_url( $page['url'] ); ?>"><?php echo esc_html( $page['title'] ); ?></a>
						<?php else : ?>
							<span><?php echo esc_html( $page['title'] ); ?></span>
						<?php endif; ?>
						<strong><?php echo esc_html( number_format_i18n( $page['views'] ) ); ?></strong>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p><?php esc_html_e( 'No views in the last 7 days yet.', 'advanced-page-visit-counter' ); ?></p>
		<?php endif; ?>
		<p class="community-events-footer" style="margin:12px -12px -12px;padding:12px;border-top:1px solid #f0f0f1">
			<a href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Open the Visit Counter dashboard', 'advanced-page-visit-counter' ); ?></a>
		</p>
		<?php
	}
}
