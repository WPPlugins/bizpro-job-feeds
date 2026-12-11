<?php
/**
 * Global plugin options (the Settings screen), stored in one option.
 * Per-feed settings live in BizPro_Job_Feeds_Settings.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Options {

	const OPTION = 'bizpro_job_feeds_options';

	/** @var array|null Per-request cache of all(). */
	private static $cache = null;

	/** @return array Default values. */
	public static function defaults() {
		return array(
			'jobs_enabled' => false,
			'jobs_public'  => true,
			'jobs_slug'    => 'jobs',
			'company_name' => '',
			'company_url'  => '',
			'delete_data'  => true,
		);
	}

	/** @return array All options, with defaults filled in. */
	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = wp_parse_args( is_array( $stored ) ? $stored : array(), self::defaults() );
		}
		return self::$cache;
	}

	/**
	 * @param string $key Option name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Whether the Built-in Jobs post type is built into this version. Until it
	 * is, the Settings switch is shown disabled and always saved as off.
	 *
	 * @return bool
	 */
	public static function jobs_available() {
		return class_exists( 'BizPro_Job_Feeds_Jobs' );
	}

	/** @return string[] Options that change the job URLs or whether they exist. */
	public static function url_keys() {
		return array( 'jobs_enabled', 'jobs_public', 'jobs_slug' );
	}

	/**
	 * Site title as plain text. get_bloginfo() returns it HTML-escaped
	 * ("Harbor &amp; Pine"), which would be escaped again in the feed.
	 *
	 * @return string
	 */
	public static function site_name() {
		return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}

	/** @return string Company name, falling back to the site title. */
	public static function company_name() {
		$name = (string) self::get( 'company_name' );
		return '' !== $name ? $name : self::site_name();
	}

	/** @return string Company website, falling back to the site address. */
	public static function company_url() {
		$url = (string) self::get( 'company_url' );
		return '' !== $url ? $url : home_url( '/' );
	}

	/**
	 * Clean untrusted input. Unknown keys are dropped and missing keys keep
	 * their current value.
	 *
	 * @param array $input Raw values (unslashed).
	 * @return array
	 */
	public static function sanitize( array $input ) {
		$clean = self::all();

		foreach ( array( 'jobs_enabled', 'jobs_public', 'delete_data' ) as $flag ) {
			if ( array_key_exists( $flag, $input ) ) {
				$clean[ $flag ] = rest_sanitize_boolean( $input[ $flag ] );
			}
		}
		if ( isset( $input['jobs_slug'] ) && is_scalar( $input['jobs_slug'] ) ) {
			$slug = sanitize_title( (string) $input['jobs_slug'] );
			// The feed URLs own their own prefix, so jobs cannot share it.
			if ( '' !== $slug && BizPro_Job_Feeds_Endpoint::base() !== $slug ) {
				$clean['jobs_slug'] = $slug;
			}
		}
		if ( isset( $input['company_name'] ) && is_scalar( $input['company_name'] ) ) {
			$clean['company_name'] = sanitize_text_field( (string) $input['company_name'] );
		}
		if ( isset( $input['company_url'] ) && is_scalar( $input['company_url'] ) ) {
			$clean['company_url'] = esc_url_raw( trim( (string) $input['company_url'] ), array( 'http', 'https' ) );
		}

		if ( ! self::jobs_available() ) {
			$clean['jobs_enabled'] = false;
		}

		return array_intersect_key( $clean, self::defaults() );
	}

	/**
	 * Save options (already sanitized).
	 *
	 * @param array $options Options.
	 */
	public static function save( array $options ) {
		update_option( self::OPTION, $options, true );
		self::$cache = null;
	}
}
