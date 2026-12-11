<?php
/**
 * Registry of available feed formats.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Formats {

	/** @var BizPro_Job_Feeds_Format[]|null */
	private static $formats = null;

	/**
	 * All registered formats, keyed by id.
	 *
	 * Add-ons can register more:
	 *     add_filter( 'bizpro_job_feeds_formats', function ( $formats ) {
	 *         $formats['indeed'] = new My_Indeed_Format();
	 *         return $formats;
	 *     } );
	 *
	 * @return BizPro_Job_Feeds_Format[]
	 */
	public static function all() {
		if ( null === self::$formats ) {
			$formats = array( 'linkedin' => new BizPro_Job_Feeds_Format_LinkedIn() );
			$formats = apply_filters( 'bizpro_job_feeds_formats', $formats );

			self::$formats = array();
			foreach ( $formats as $format ) {
				if ( $format instanceof BizPro_Job_Feeds_Format ) {
					self::$formats[ $format->id() ] = $format;
				}
			}
		}
		return self::$formats;
	}

	/**
	 * @param string $id Format id.
	 * @return BizPro_Job_Feeds_Format
	 */
	public static function get( $id ) {
		$all = self::all();
		return isset( $all[ $id ] ) ? $all[ $id ] : $all['linkedin'];
	}
}
