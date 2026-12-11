<?php
namespace UserFlo\Insights;

use UserFlo\Core\Clock;
use UserFlo\Database\Tables;
use UserFlo\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Achievement badges built from the site's own tracking data. Computed on request (cached briefly), nothing is stored,
 * so badges reflect data still within retention. Tiers: copper < silver < gold < diamond < olympian.
 */
final class Achievements {

	const TIERS = array( 'copper', 'silver', 'gold', 'diamond', 'olympian' );

	/** Metric keys are produced by metrics(). Families expand to one badge per tier. */
	private static function families() {
		return array(
			// category, metric, [names per tier], description (%s = target), targets
			array( 'traffic', 'pageviews', array( __( 'First Hundred', 'flolens' ), __( 'Thousand Club', 'flolens' ), __( 'Ten Thousand Strong', 'flolens' ), __( 'Hundred Thousand Hall', 'flolens' ), __( 'Million Views', 'flolens' ) ), __( 'Record %s page views.', 'flolens' ), array( 100, 1000, 10000, 100000, 1000000 ) ),
			array( 'traffic', 'visitors', array( __( 'Open Doors', 'flolens' ), __( 'Growing Crowd', 'flolens' ), __( 'Busy Lobby', 'flolens' ), __( 'Packed House', 'flolens' ), __( 'City Square', 'flolens' ) ), __( 'Welcome %s different visitors.', 'flolens' ), array( 25, 250, 2500, 25000, 250000 ) ),
			array( 'traffic', 'sessions', array( __( 'Sessions Begin', 'flolens' ), __( 'Regular Rhythm', 'flolens' ), __( 'Session Machine', 'flolens' ), __( 'Session Tide', 'flolens' ), __( 'Session Ocean', 'flolens' ) ), __( 'Record %s sessions.', 'flolens' ), array( 50, 500, 5000, 50000, 500000 ) ),
			array( 'traffic', 'unique_pages', array( __( 'Page Explorer', 'flolens' ), __( 'Site Cartographer', 'flolens' ), __( 'Library Builder', 'flolens' ), __( 'Page Atlas', 'flolens' ), __( 'Endless Archive', 'flolens' ) ), __( 'Get views on %s different pages.', 'flolens' ), array( 5, 25, 100, 500, 2500 ) ),
			array( 'traffic', 'peak_day', array( __( 'Busy Day', 'flolens' ), __( 'Rush Hour Day', 'flolens' ), __( 'Spike Surfer', 'flolens' ), __( 'Traffic Tsunami', 'flolens' ), __( 'Viral Day', 'flolens' ) ), __( 'Reach %s sessions in a single day.', 'flolens' ), array( 10, 50, 250, 1000, 5000 ) ),
			array( 'engagement', 'engaged_hours', array( __( 'Attention Earned', 'flolens' ), __( 'Time Well Spent', 'flolens' ), __( 'Reading Room', 'flolens' ), __( 'Marathon Readers', 'flolens' ), __( 'Time Dilation', 'flolens' ) ), __( 'Accumulate %s hours of active engagement.', 'flolens' ), array( 1, 10, 100, 1000, 10000 ) ),
			array( 'engagement', 'deep_reads', array( __( 'Scroll Starter', 'flolens' ), __( 'Scroll Believers', 'flolens' ), __( 'Bottom Feeders', 'flolens' ), __( 'Reach The Footer', 'flolens' ), __( 'Footer Legends', 'flolens' ) ), __( 'Get %s page views scrolled to the very bottom.', 'flolens' ), array( 10, 100, 1000, 10000, 100000 ) ),
			array( 'engagement', 'long_session_min', array( __( 'Sticking Around', 'flolens' ), __( 'Settled In', 'flolens' ), __( 'Deep Dive', 'flolens' ), __( 'Camping Out', 'flolens' ), __( 'Moved In', 'flolens' ) ), __( 'Have a session last %s minutes.', 'flolens' ), array( 5, 15, 30, 60, 180 ) ),
			array( 'journeys', 'max_pages_session', array( __( 'Curious Click', 'flolens' ), __( 'Page Hopper', 'flolens' ), __( 'Journey Planner', 'flolens' ), __( 'Rabbit Hole', 'flolens' ), __( 'Odyssey', 'flolens' ) ), __( 'A single session visits %s pages.', 'flolens' ), array( 5, 10, 25, 50, 100 ) ),
			array( 'journeys', 'multi_page_sessions', array( __( 'Beyond The Landing', 'flolens' ), __( 'Browsing Habit', 'flolens' ), __( 'Funnel Walkers', 'flolens' ), __( 'Site Wanderers', 'flolens' ), __( 'Nomads', 'flolens' ) ), __( 'Have %s sessions that view 2+ pages.', 'flolens' ), array( 25, 250, 2500, 25000, 250000 ) ),
			array( 'identity', 'logged_in_visitors', array( __( 'First Member', 'flolens' ), __( 'Member Circle', 'flolens' ), __( 'Community', 'flolens' ), __( 'Membership Hall', 'flolens' ), __( 'Citizens', 'flolens' ) ), __( 'See %s logged-in visitors.', 'flolens' ), array( 1, 10, 100, 1000, 10000 ) ),
			array( 'identity', 'returning_visitors', array( __( 'Welcome Back', 'flolens' ), __( 'Familiar Faces', 'flolens' ), __( 'Loyal Following', 'flolens' ), __( 'Regulars Bar', 'flolens' ), __( 'Hall Of Regulars', 'flolens' ) ), __( 'Have %s visitors come back for another session.', 'flolens' ), array( 5, 50, 500, 5000, 50000 ) ),
			array( 'identity', 'loyal_visitors', array( __( 'Fifth Visit', 'flolens' ), __( 'Devoted', 'flolens' ), __( 'Superfans', 'flolens' ), __( 'Inner Circle', 'flolens' ), __( 'Legends', 'flolens' ) ), __( 'Have %s visitors with 5+ sessions.', 'flolens' ), array( 1, 10, 100, 1000, 10000 ) ),
			array( 'interactions', 'clicks', array( __( 'First Clicks', 'flolens' ), __( 'Click Rhythm', 'flolens' ), __( 'Click Storm', 'flolens' ), __( 'Click Avalanche', 'flolens' ), __( 'Click Eternity', 'flolens' ) ), __( 'Record %s tracked clicks.', 'flolens' ), array( 100, 1000, 10000, 100000, 1000000 ) ),
			array( 'interactions', 'outbound', array( __( 'Sending Visitors Out', 'flolens' ), __( 'Link Ambassador', 'flolens' ), __( 'Outbound Highway', 'flolens' ), __( 'Referral Engine', 'flolens' ), __( 'Link Empire', 'flolens' ) ), __( 'Record %s outbound link clicks.', 'flolens' ), array( 5, 50, 500, 5000, 50000 ) ),
			array( 'interactions', 'downloads', array( __( 'First Download', 'flolens' ), __( 'File Sharer', 'flolens' ), __( 'Download Depot', 'flolens' ), __( 'Download Hub', 'flolens' ), __( 'Download Titan', 'flolens' ) ), __( 'Record %s file downloads.', 'flolens' ), array( 1, 25, 250, 2500, 25000 ) ),
			array( 'interactions', 'forms', array( __( 'First Form', 'flolens' ), __( 'Form Filler', 'flolens' ), __( 'Form Factory', 'flolens' ), __( 'Lead Magnet', 'flolens' ), __( 'Form Legend', 'flolens' ) ), __( 'Record %s form submissions.', 'flolens' ), array( 1, 25, 250, 2500, 25000 ) ),
			array( 'interactions', 'media', array( __( 'Press Play', 'flolens' ), __( 'Showtime', 'flolens' ), __( 'Media Marathon', 'flolens' ), __( 'Screening Room', 'flolens' ), __( 'Cinema Palace', 'flolens' ) ), __( 'Record %s video or audio plays.', 'flolens' ), array( 1, 25, 250, 2500, 25000 ) ),
			array( 'interactions', 'custom', array( __( 'Custom Spark', 'flolens' ), __( 'Event Engineer', 'flolens' ), __( 'Signal Smith', 'flolens' ), __( 'Event Orchestra', 'flolens' ), __( 'Event Cosmos', 'flolens' ) ), __( 'Record %s custom events (UserFlo.track).', 'flolens' ), array( 1, 50, 500, 5000, 50000 ) ),
			array( 'interactions', 'commerce', array( __( 'First Basket', 'flolens' ), __( 'Shopping Spree', 'flolens' ), __( 'Cart Whisperer', 'flolens' ), __( 'Retail Therapy', 'flolens' ), __( 'Mall Of The World', 'flolens' ) ), __( 'Record %s shop events.', 'flolens' ), array( 1, 25, 250, 2500, 25000 ) ),
			array( 'devices', 'mobile_visitors', array( __( 'Pocket Visitors', 'flolens' ), __( 'Thumb Traffic', 'flolens' ), __( 'Mobile Majority', 'flolens' ), __( 'Pocket Crowd', 'flolens' ), __( 'Mobile Nation', 'flolens' ) ), __( 'Welcome %s visitors on phones.', 'flolens' ), array( 5, 50, 500, 5000, 50000 ) ),
			array( 'devices', 'desktop_visitors', array( __( 'Desk Duty', 'flolens' ), __( 'Workstation Crowd', 'flolens' ), __( 'Big Screen Club', 'flolens' ), __( 'Desktop Congregation', 'flolens' ), __( 'Desktop Empire', 'flolens' ) ), __( 'Welcome %s visitors on desktops.', 'flolens' ), array( 5, 50, 500, 5000, 50000 ) ),
			array( 'devices', 'tablet_visitors', array( __( 'Tablet Tapper', 'flolens' ), __( 'Couch Browsers', 'flolens' ), __( 'Tablet Tribe', 'flolens' ), __( 'Slate Society', 'flolens' ), __( 'Tablet Titans', 'flolens' ) ), __( 'Welcome %s visitors on tablets.', 'flolens' ), array( 1, 10, 100, 1000, 10000 ) ),
			array( 'devices', 'browsers', array( __( 'Two Browsers', 'flolens' ), __( 'Browser Zoo', 'flolens' ), __( 'Engine Collector', 'flolens' ), __( 'Browser Bazaar', 'flolens' ), __( 'Browser Cosmos', 'flolens' ) ), __( 'See %s different browsers.', 'flolens' ), array( 2, 4, 6, 8, 12 ) ),
			array( 'rhythm', 'streak', array( __( 'Three In A Row', 'flolens' ), __( 'Week Streak', 'flolens' ), __( 'Fortnight Flow', 'flolens' ), __( 'Month Streak', 'flolens' ), __( 'Quarter Streak', 'flolens' ) ), __( 'Get visitors on %s days in a row.', 'flolens' ), array( 3, 7, 14, 30, 90 ) ),
			array( 'rhythm', 'weekend_sessions', array( __( 'Weekend Visitors', 'flolens' ), __( 'Weekend Warriors', 'flolens' ), __( 'Saturday Crowd', 'flolens' ), __( 'Weekend Wave', 'flolens' ), __( 'Weekend Empire', 'flolens' ) ), __( 'Record %s weekend sessions.', 'flolens' ), array( 10, 100, 1000, 10000, 100000 ) ),
			array( 'rhythm', 'night_sessions', array( __( 'Night Owl Visit', 'flolens' ), __( 'Night Shift', 'flolens' ), __( 'After Hours', 'flolens' ), __( 'Insomniac Index', 'flolens' ), __( 'Never Sleeps', 'flolens' ) ), __( 'Record %s sessions between midnight and 5 am (site time).', 'flolens' ), array( 5, 50, 500, 5000, 50000 ) ),
		);
	}

	/** One-off badges: category, id, name, description, metric, target, secret. */
	private static function singles() {
		return array(
			array( 'setup', 'tracking_on', __( 'Eyes Open', 'flolens' ), __( 'Tracking is enabled and has recorded data.', 'flolens' ), 'tracking_ok', 1, 0 ),
			array( 'setup', 'consent_set', __( 'Consent Keeper', 'flolens' ), __( 'A consent mode is configured so tracking waits for permission.', 'flolens' ), 'consent_on', 1, 0 ),
			array( 'setup', 'ip_private', __( 'Privacy Guardian', 'flolens' ), __( 'Visitor IPs are anonymised, hashed or not stored.', 'flolens' ), 'ip_private', 1, 0 ),
			array( 'setup', 'retention', __( 'Tidy Archivist', 'flolens' ), __( 'A data retention period is set so old data is removed automatically.', 'flolens' ), 'retention_on', 1, 0 ),
			array( 'setup', 'heatmaps', __( 'Heat Seeker', 'flolens' ), __( 'Heatmaps are enabled and have recorded clicks.', 'flolens' ), 'heat_clicks', 1, 0 ),
			array( 'setup', 'exported', __( 'Data Courier', 'flolens' ), __( 'Export your data at least once.', 'flolens' ), 'exports', 1, 0 ),
			array( 'setup', 'integrated', __( 'Connected', 'flolens' ), __( 'Connect an analytics integration.', 'flolens' ), 'integrations', 1, 0 ),
			array( 'secret', 's_midnight', __( 'Witching Hour', 'flolens' ), __( 'Secret: someone visited at exactly 3 am (site time).', 'flolens' ), 'witching', 1, 1 ),
			array( 'secret', 's_marathon', __( 'Marathon Visitor', 'flolens' ), __( 'Secret: a single session lasted over 3 hours.', 'flolens' ), 'long_session_min', 180, 1 ),
			array( 'secret', 's_hundred', __( 'Perfect Hundred', 'flolens' ), __( 'Secret: one visitor viewed 100+ pages in total.', 'flolens' ), 'max_visitor_pages', 100, 1 ),
			array( 'secret', 's_everything', __( 'Full Spectrum', 'flolens' ), __( 'Secret: every event type has been recorded at least once.', 'flolens' ), 'event_types', 8, 1 ),
		);
	}

	public static function metrics() {
		global $wpdb;
		$v   = Tables::visitors();
		$s   = Tables::sessions();
		$p   = Tables::pageviews();
		$e   = Tables::events();
		$off = (int) wp_timezone()->getOffset( new \DateTime( 'now', new \DateTimeZone( 'UTC' ) ) );
		$m   = array();

		$row = $wpdb->get_row( "SELECT COUNT(*) AS visitors, COALESCE(SUM(session_count>1),0) AS returning_visitors, COALESCE(SUM(session_count>=5),0) AS loyal_visitors, COALESCE(SUM(user_id IS NOT NULL),0) AS logged_in_visitors, COALESCE(SUM(engaged_seconds),0) AS eng, COALESCE(MAX(pageview_count),0) AS max_visitor_pages FROM {$v}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.
		$m['visitors']           = (int) $row['visitors'];
		$m['returning_visitors'] = (int) $row['returning_visitors'];
		$m['loyal_visitors']     = (int) $row['loyal_visitors'];
		$m['logged_in_visitors'] = (int) $row['logged_in_visitors'];
		$m['engaged_hours']      = (int) floor( $row['eng'] / 3600 );
		$m['max_visitor_pages']  = (int) $row['max_visitor_pages'];

		// phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT COUNT(*) AS sessions, COALESCE(SUM(pageview_count>=2),0) AS multi, COALESCE(MAX(pageview_count),0) AS maxp, COALESCE(MAX(TIMESTAMPDIFF(MINUTE,started_at,last_activity_at)),0) AS longest,
			COALESCE(SUM(DAYOFWEEK(DATE_ADD(started_at, INTERVAL %d SECOND)) IN (1,7)),0) AS weekend, COALESCE(SUM(HOUR(DATE_ADD(started_at, INTERVAL %d SECOND)) < 5),0) AS night, COALESCE(SUM(HOUR(DATE_ADD(started_at, INTERVAL %d SECOND)) = 3),0) AS witching FROM {$s}", $off, $off, $off ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$m['sessions']            = (int) $row['sessions'];
		$m['multi_page_sessions'] = (int) $row['multi'];
		$m['max_pages_session']   = (int) $row['maxp'];
		$m['long_session_min']    = (int) $row['longest'];
		$m['weekend_sessions']    = (int) $row['weekend'];
		$m['night_sessions']      = (int) $row['night'];
		$m['witching']            = (int) $row['witching'];

		$row = $wpdb->get_row( "SELECT COUNT(*) AS pv, COUNT(DISTINCT url) AS urls, COALESCE(SUM(max_scroll>=100),0) AS deep FROM {$p}", ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.
		$m['pageviews']    = (int) $row['pv'];
		$m['unique_pages'] = (int) $row['urls'];
		$m['deep_reads']   = (int) $row['deep'];

		$types = array( 'click' => 'clicks', 'outbound' => 'outbound', 'download' => 'downloads', 'form' => 'forms', 'media' => 'media', 'custom' => 'custom', 'commerce' => 'commerce' );
		foreach ( $types as $k ) {
			$m[ $k ] = 0;
		}
		$m['event_types'] = 0;
		foreach ( (array) $wpdb->get_results( "SELECT type, COUNT(*) AS n FROM {$e} GROUP BY type" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.
			if ( isset( $types[ $r->type ] ) ) {
				$m[ $types[ $r->type ] ] = (int) $r->n;
			}
			if ( (int) $r->n > 0 ) {
				++$m['event_types'];
			}
		}

		$dev = array( 'mobile' => 'mobile_visitors', 'desktop' => 'desktop_visitors', 'tablet' => 'tablet_visitors' );
		foreach ( $dev as $k ) {
			$m[ $k ] = 0;
		}
		foreach ( (array) $wpdb->get_results( "SELECT device, COUNT(DISTINCT visitor_id) AS n FROM {$s} GROUP BY device" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.
			if ( isset( $dev[ $r->device ] ) ) {
				$m[ $dev[ $r->device ] ] = (int) $r->n;
			}
		}
		$m['browsers'] = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT browser) FROM {$s} WHERE browser <> ''" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.

		// Days with sessions (site time): peak day and longest streak.
		$days = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(DATE_ADD(started_at, INTERVAL %d SECOND)) AS d, COUNT(*) AS n FROM {$s} GROUP BY d ORDER BY d", $off ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Own tables: names are internal constants, values are prepared.
		$peak = 0;
		$run  = 0;
		$best = 0;
		$prev = null;
		foreach ( (array) $days as $d ) {
			$peak = max( $peak, (int) $d['n'] );
			$ts   = strtotime( $d['d'] . ' UTC' );
			$run  = ( null !== $prev && 86400 === $ts - $prev ) ? $run + 1 : 1;
			$best = max( $best, $run );
			$prev = $ts;
		}
		$m['peak_day'] = $peak;
		$m['streak']   = $best;

		$m['heat_clicks']   = (int) $wpdb->get_var( 'SELECT COALESCE(SUM(clicks),0) FROM ' . Tables::heat() ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Own tables: names are internal constants, values are prepared.
		$m['tracking_ok']   = ( Settings::get( 'enabled' ) && $m['pageviews'] > 0 ) ? 1 : 0;
		$m['consent_on']    = 'none' !== Settings::get( 'consent_mode' ) ? 1 : 0;
		$m['ip_private']    = 'full' !== Settings::get( 'ip_mode' ) ? 1 : 0;
		$m['retention_on']  = (int) Settings::get( 'retention_days' ) > 0 ? 1 : 0;
		$m['exports']       = get_option( 'userflo_export_jobs' ) ? 1 : 0;
		$ints               = get_option( 'userflo_integrations' );
		$m['integrations']  = is_array( $ints ) && $ints ? 1 : 0;
		return $m;
	}

	/** @return array{summary:array,items:array} One box per achievement family (its tier label climbs copper to olympian) plus single badges. */
	public static function evaluate( array $m ) {
		$items    = array();
		$unlocked = 0;
		$total    = 0;
		$disc     = 0;
		$secret   = 0;
		$high     = -1;
		foreach ( self::families() as $f ) {
			$value   = isset( $m[ $f[1] ] ) ? (int) $m[ $f[1] ] : 0;
			$tiers   = array();
			$reached = -1;
			foreach ( self::TIERS as $i => $tier ) {
				$done    = $value >= $f[4][ $i ];
				$tiers[] = array( 'tier' => $tier, 'name' => self::t_dyn( $f[2][ $i ] ), 'target' => $f[4][ $i ], 'reached' => $done );
				if ( $done ) {
					$reached = $i;
				}
				++$total;
			}
			$unlocked += $reached + 1;
			$high      = max( $high, $reached );
			$shown     = $reached >= 0 ? $reached : 0; // The box shows the highest earned tier, or the first while nothing is earned.
			$next      = $reached < 4 ? $reached + 1 : 4;
			$prev      = $reached >= 0 ? $f[4][ $reached ] : 0;
			$span      = max( 1, $f[4][ $next ] - ( $reached < 4 ? $prev : $f[4][3] ) );
			$progress  = 4 === $reached ? 1 : min( 1, max( 0, ( $value - $prev ) / $span ) );
			if ( $reached < 4 && $value > 0 && $reached < 0 ) {
				++$disc;
			}
			$items[] = array(
				'id'       => $f[1],
				'kind'     => 'family',
				'name'     => $tiers[ $shown ]['name'],
				'category' => $f[0],
				'desc'     => sprintf( self::t_dyn( $f[3] ), number_format_i18n( $f[4][ $next ] ) ),
				'tier'     => self::TIERS[ $reached >= 0 ? $reached : 0 ],
				'next'     => $reached < 4 ? self::TIERS[ $next ] : '',
				'status'   => $reached >= 0 ? 'unlocked' : ( $value > 0 ? 'discovered' : 'locked' ),
				'value'    => $value,
				'target'   => $f[4][ $next ],
				'progress' => round( $progress, 3 ),
				'tiers'    => $tiers,
			);
		}
		foreach ( self::singles() as $s ) {
			$value = isset( $m[ $s[4] ] ) ? (int) $m[ $s[4] ] : 0;
			$done  = $value >= $s[5];
			++$total;
			if ( $s[6] && ! $done && $value <= 0 ) {
				++$secret;
				$items[] = array( 'id' => $s[1], 'kind' => 'single', 'name' => '???', 'category' => $s[0], 'desc' => __( 'Secret achievement: hidden until your data shows the first matching signal.', 'flolens' ), 'tier' => 'gold', 'next' => '', 'status' => 'secret', 'value' => 0, 'target' => 0, 'progress' => 0, 'tiers' => array() );
				continue;
			}
			if ( $done ) {
				++$unlocked;
			} elseif ( $value > 0 ) {
				++$disc;
			}
			$items[] = array( 'id' => $s[1], 'kind' => 'single', 'name' => self::t_dyn( $s[2] ), 'category' => $s[0], 'desc' => self::t_dyn( $s[3] ), 'tier' => $s[6] ? 'gold' : 'copper', 'next' => '', 'status' => $done ? 'unlocked' : ( $value > 0 ? 'discovered' : 'locked' ), 'value' => $value, 'target' => $s[5], 'progress' => round( $s[5] > 0 ? min( 1, $value / $s[5] ) : 0, 3 ), 'tiers' => array(), 'metric' => $s[4] );
		}
		return array(
			'summary' => array( 'total' => $total, 'unlocked' => $unlocked, 'boxes' => count( $items ), 'discovered' => $disc, 'secret' => $secret, 'highest_tier' => $high >= 0 ? self::TIERS[ $high ] : '' ),
			'items'   => $items,
		);
	}

	/** Translates a string that was already marked by t() (the runtime lookup is the same). */
	private static function t_dyn( $text ) {
		return $text; // families()/singles() already return translated strings.
	}

	/** Metric key for an item id (single badges map to their metric). */
	public static function metric_for( $id ) {
		foreach ( self::families() as $f ) {
			if ( $f[1] === $id ) {
				return $id;
			}
		}
		foreach ( self::singles() as $s ) {
			if ( $s[1] === $id ) {
				return $s[4];
			}
		}
		return null;
	}

	/** @return array|null Tier definitions (tier, name, target) for a metric family. */
	public static function tiers_for( $metric ) {
		foreach ( self::families() as $f ) {
			if ( $f[1] === $metric ) {
				$out = array();
				foreach ( self::TIERS as $i => $tier ) {
					$out[] = array( 'tier' => $tier, 'name' => $f[2][ $i ], 'target' => $f[4][ $i ] );
				}
				return $out;
			}
		}
		return null;
	}
}
