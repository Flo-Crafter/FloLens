<?php
namespace UserFlo\Commerce;

defined( 'ABSPATH' ) || exit;

/** Which WooCommerce order statuses count as sales. The owner chooses which statuses count; the default is Processing and Completed. */
final class Statuses {

	const DEFAULT_COUNTED = array( 'processing', 'completed' );

	/** @return array<string,string> Status key (without "wc-") => label, for the settings screen. */
	public static function all() {
		$out = array( 'pending' => 'Pending payment', 'processing' => 'Processing', 'on-hold' => 'On hold', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded', 'failed' => 'Failed' );
		if ( function_exists( 'wc_get_order_statuses' ) ) {
			$out = array();
			foreach ( (array) wc_get_order_statuses() as $k => $label ) {
				$out[ 0 === strpos( $k, 'wc-' ) ? substr( $k, 3 ) : $k ] = (string) $label;
			}
		}
		return (array) apply_filters( 'userflo_commerce_statuses', $out );
	}

	/** @return string[] The statuses that count as sales: the owner's choice in Settings, or Processing and Completed. */
	public static function counted() {
		$saved = \UserFlo\Settings\Settings::get( 'woo_statuses' );
		$list  = is_array( $saved ) ? array_values( array_filter( array_map( 'sanitize_key', $saved ) ) ) : array();
		$list  = $list ? $list : self::DEFAULT_COUNTED;
		return array_values( array_map( 'strval', (array) apply_filters( 'userflo_commerce_counted', $list ) ) );
	}

	/**
	 * Settings sanitiser. A form that does not post the field (another tab, the wizard) leaves the saved choice unchanged; an empty
	 * selection falls back to the default pair; unknown statuses are dropped.
	 */
	public static function sanitize( array $input, array $stored ) {
		$keep = isset( $stored['woo_statuses'] ) && is_array( $stored['woo_statuses'] ) ? array_values( $stored['woo_statuses'] ) : self::DEFAULT_COUNTED;
		if ( ! isset( $input['woo_statuses'] ) || ! is_array( $input['woo_statuses'] ) ) {
			return $keep;
		}
		$picked = array_values( array_intersect( array_map( 'sanitize_key', $input['woo_statuses'] ), array_keys( self::all() ) ) );
		return $picked ? $picked : self::DEFAULT_COUNTED;
	}
}
