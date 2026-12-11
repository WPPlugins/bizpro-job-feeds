<?php
/**
 * Feed settings storage.
 *
 * Feeds are stored in one option as an array keyed by feed id, so the data
 * model already supports several feeds. This plugin's screen manages one.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Settings {

	const OPTION     = 'bizpro_job_feeds_feeds';
	const DEFAULT_ID = 'main';

	/** @var array[]|null Per-request cache of all(). */
	private static $cache = null;

	/**
	 * Sensible starting settings for a feed.
	 *
	 * @param string $format_id Format id.
	 * @return array
	 */
	public static function defaults( $format_id = 'linkedin', $id = self::DEFAULT_ID ) {
		$format    = BizPro_Job_Feeds_Formats::get( $format_id );
		$post_type = self::guess_post_type();
		$fields    = $format->default_fields_for( $post_type );

		return array(
			'id'             => $id,
			'title'          => sprintf( /* translators: %s: format label. */ __( '%s Jobs', 'bizpro-job-feeds' ), $format->label() ),
			'slug'           => $format->id() . '-jobs',
			'format'         => $format->id(),
			'post_type'      => $post_type,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'limit'          => 0,
			'cache_minutes'  => 60,
			'access_key'     => '',
			'include_header' => false,
			'omit_empty'     => false,
			'static_file'    => '',
			'legacy_urls'    => '',
			'filters'        => array(),
			'fields'         => self::normalize_rows( null !== $fields ? $fields : $format->default_fields() ),
		);
	}

	/**
	 * Pick a likely jobs post type for first-time setup.
	 *
	 * @return string
	 */
	private static function guess_post_type() {
		foreach ( array( 'job_listing', 'job', 'jobs', 'employment', 'career', 'careers', 'position', 'opening', BizPro_Job_Feeds_Jobs::POST_TYPE ) as $candidate ) {
			if ( post_type_exists( $candidate ) ) {
				return $candidate;
			}
		}
		return 'post';
	}

	/**
	 * Post types a feed can publish: public content types with an admin
	 * screen, plus Built-in Jobs (which can be feed-only). A feed is public,
	 * so types a site keeps private (shop coupons, form entries, orders...)
	 * are never offered and a feed cannot expose them.
	 *
	 * @return WP_Post_Type[] name => object
	 */
	public static function post_types() {
		$types = array();
		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $name => $type ) {
			if ( $type->public || $type->publicly_queryable || BizPro_Job_Feeds_Jobs::POST_TYPE === $name ) {
				$types[ $name ] = $type;
			}
		}
		unset( $types['attachment'], $types['wp_block'], $types['wp_navigation'], $types['wp_template'], $types['wp_template_part'], $types['wp_font_family'], $types['wp_font_face'], $types['wp_global_styles'] );

		/**
		 * Filter the post types a feed may use. Only add a non-public type if
		 * everything in it may be published.
		 *
		 * @param WP_Post_Type[] $types name => object.
		 */
		return apply_filters( 'bizpro_job_feeds_post_types', $types );
	}

	/** Drop this request's cached feeds, after the option was written directly. */
	public static function forget() {
		self::$cache = null;
	}

	/** @return array[] All feeds keyed by id. */
	public static function all() {
		if ( null !== self::$cache ) {
			return self::$cache;
		}
		$feeds = get_option( self::OPTION, array() );
		if ( ! is_array( $feeds ) ) {
			$feeds = array();
		}
		foreach ( $feeds as $id => $feed ) {
			$feeds[ $id ] = wp_parse_args( $feed, self::defaults( isset( $feed['format'] ) ? $feed['format'] : 'linkedin', $id ) );
			// Older versions stored a path anywhere in uploads; copies now live in uploads/bizpro-job-feeds/.
			$feeds[ $id ]['static_file'] = BizPro_Job_Feeds_Cache::sanitize_static_path( $feeds[ $id ]['static_file'] );
		}
		self::$cache = $feeds;
		return $feeds;
	}

	/** @return array The feed managed by the settings screen. */
	public static function main() {
		$feeds = self::all();
		if ( isset( $feeds[ self::DEFAULT_ID ] ) ) {
			return $feeds[ self::DEFAULT_ID ];
		}
		return $feeds ? reset( $feeds ) : self::defaults();
	}

	/**
	 * @param string $id Feed id.
	 * @return array|null
	 */
	public static function get( $id ) {
		$feeds = self::all();
		return isset( $feeds[ $id ] ) ? $feeds[ $id ] : null;
	}

	/**
	 * Delete a feed and everything stored for it.
	 *
	 * @param string $id Feed id.
	 */
	public static function delete( $id ) {
		$feed = self::get( $id );
		if ( $feed ) {
			BizPro_Job_Feeds_Cache::remove_stale_static( $feed );
		}
		$feeds = get_option( self::OPTION, array() );
		if ( is_array( $feeds ) && isset( $feeds[ $id ] ) ) {
			unset( $feeds[ $id ] );
			update_option( self::OPTION, $feeds, true );
		}
		delete_option( 'bizpro_job_feeds_last_build_' . $id );
		delete_option( 'bizpro_job_feeds_fetch_log_' . $id );
		delete_transient( 'bizpro_job_feeds_selftest_' . $id );
		self::$cache = null;
	}

	/**
	 * A new, unused feed id based on a name.
	 *
	 * @param string $name Feed name.
	 * @return string
	 */
	public static function new_id( $name ) {
		$base = substr( sanitize_key( sanitize_title( $name ) ), 0, 40 );
		$base = '' !== $base ? $base : 'feed';
		$id   = $base;
		$n    = 2;
		while ( null !== self::get( $id ) ) {
			$id = $base . '-' . $n++;
		}
		return $id;
	}

	/**
	 * Make a slug unique among feeds.
	 *
	 * @param string $slug    Wanted slug.
	 * @param string $feed_id Feed that will own it.
	 * @return string
	 */
	public static function unique_slug( $slug, $feed_id ) {
		$candidate = $slug;
		$n         = 2;
		while ( true ) {
			$owner = self::find_by_slug( $candidate );
			if ( ! $owner || $owner['id'] === $feed_id ) {
				return $candidate;
			}
			$candidate = $slug . '-' . $n++;
		}
	}

	/**
	 * Make a static file name unique among feeds, so two feeds never write,
	 * or delete, the same file.
	 *
	 * @param string $name    Wanted file name (already sanitized).
	 * @param string $feed_id Feed that will own it.
	 * @return string
	 */
	public static function unique_static_file( $name, $feed_id ) {
		$name = BizPro_Job_Feeds_Cache::sanitize_static_path( $name );
		if ( '' === $name ) {
			return '';
		}
		$taken = array();
		foreach ( self::all() as $feed ) {
			if ( $feed['id'] !== $feed_id && '' !== $feed['static_file'] ) {
				$taken[ strtolower( $feed['static_file'] ) ] = true;
			}
		}
		$base      = substr( $name, 0, -4 );
		$candidate = $name;
		$n         = 2;
		while ( isset( $taken[ strtolower( $candidate ) ] ) ) {
			$candidate = $base . '-' . ( $n++ ) . '.xml';
		}
		return $candidate;
	}

	/** @return bool Whether a feed has been saved yet. */
	public static function exists() {
		$feeds = get_option( self::OPTION, array() );
		return ! empty( $feeds );
	}

	/**
	 * @param string $slug URL slug.
	 * @return array|null
	 */
	public static function find_by_slug( $slug ) {
		foreach ( self::all() as $feed ) {
			if ( $feed['slug'] === $slug ) {
				return $feed;
			}
		}
		return null;
	}

	/**
	 * Save one feed (already sanitized).
	 *
	 * @param array $feed Feed settings.
	 */
	public static function save( array $feed ) {
		$feeds                = get_option( self::OPTION, array() );
		$feeds                = is_array( $feeds ) ? $feeds : array();
		self::$cache          = null;
		$feed['slug']         = self::unique_slug( $feed['slug'], $feed['id'] );
		$feed['static_file']  = self::unique_static_file( $feed['static_file'], $feed['id'] );
		$feeds[ $feed['id'] ] = $feed;
		update_option( self::OPTION, $feeds, true );
		self::$cache = null;
	}

	/**
	 * Clean untrusted input (from the settings form or an imported JSON file).
	 *
	 * @param array $input Raw values (unslashed).
	 * @param array $base  Existing feed to fill gaps from.
	 * @return array
	 */
	public static function sanitize( array $input, array $base ) {
		$feed = $base;

		// Every setting except the two lists is a single value; ignore anything else.
		foreach ( $input as $name => $value ) {
			if ( ! is_scalar( $value ) && ! in_array( $name, array( 'filters', 'fields' ), true ) ) {
				unset( $input[ $name ] );
			}
		}

		if ( isset( $input['title'] ) ) {
			$feed['title'] = sanitize_text_field( $input['title'] );
		}
		if ( isset( $input['slug'] ) ) {
			$slug         = sanitize_title( $input['slug'] );
			$feed['slug'] = '' !== $slug ? $slug : $base['slug'];
		}
		if ( isset( $input['format'] ) && array_key_exists( $input['format'], BizPro_Job_Feeds_Formats::all() ) ) {
			$feed['format'] = $input['format'];
		}
		if ( isset( $input['post_type'] ) && is_string( $input['post_type'] ) && isset( self::post_types()[ $input['post_type'] ] ) ) {
			$feed['post_type'] = $input['post_type'];
		}
		if ( isset( $input['orderby'] ) ) {
			$feed['orderby'] = in_array( $input['orderby'], array( 'date', 'modified', 'title', 'menu_order', 'ID' ), true ) ? $input['orderby'] : 'date';
		}
		if ( isset( $input['order'] ) ) {
			$feed['order'] = 'ASC' === $input['order'] ? 'ASC' : 'DESC';
		}
		if ( isset( $input['limit'] ) ) {
			$feed['limit'] = max( 0, absint( $input['limit'] ) );
		}
		if ( isset( $input['cache_minutes'] ) ) {
			$feed['cache_minutes'] = min( 1440, absint( $input['cache_minutes'] ) );
		}
		if ( isset( $input['access_key'] ) ) {
			$feed['access_key'] = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['access_key'] );
		}
		foreach ( array( 'include_header', 'omit_empty' ) as $flag ) {
			if ( array_key_exists( $flag, $input ) ) {
				$feed[ $flag ] = ! empty( $input[ $flag ] );
			}
		}
		if ( isset( $input['static_file'] ) ) {
			$feed['static_file'] = BizPro_Job_Feeds_Cache::sanitize_static_path( $input['static_file'] );
		}
		if ( isset( $input['legacy_urls'] ) ) {
			$lines = preg_split( '/\R/', (string) $input['legacy_urls'] );
			$clean = array();
			foreach ( $lines as $line ) {
				$line = esc_url_raw( trim( $line ) );
				if ( '' !== $line && ! BizPro_Job_Feeds_Endpoint::is_protected_url( $line ) ) {
					$clean[] = $line;
				}
			}
			$feed['legacy_urls'] = implode( "\n", array_unique( $clean ) );
		}
		if ( isset( $input['filters'] ) && is_array( $input['filters'] ) ) {
			$feed['filters'] = BizPro_Job_Feeds_Filters::normalize( $input['filters'] );
		}
		if ( isset( $input['fields'] ) && is_array( $input['fields'] ) ) {
			$feed['fields'] = self::normalize_rows( $input['fields'] );
		}

		return $feed;
	}

	/**
	 * Clean a list of mapping rows.
	 *
	 * @param array $rows Raw rows.
	 * @return array[]
	 */
	public static function normalize_rows( $rows ) {
		$clean      = array();
		$sources    = array_keys( BizPro_Job_Feeds_Sources::source_types() );
		$transforms = array_keys( BizPro_Job_Feeds_Sources::transforms() );

		foreach ( (array) $rows as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$row = array_filter( $row, 'is_scalar' );
			if ( empty( $row['element'] ) ) {
				continue;
			}
			$element = trim( (string) $row['element'] );
			if ( ! preg_match( '/^[A-Za-z_][A-Za-z0-9._-]*$/', $element ) ) {
				continue;
			}
			$source    = isset( $row['source'] ) && in_array( $row['source'], $sources, true ) ? $row['source'] : 'static';
			$transform = isset( $row['transform'] ) && in_array( $row['transform'], $transforms, true ) ? $row['transform'] : 'none';
			$key       = isset( $row['key'] ) ? (string) $row['key'] : '';
			$key       = in_array( $source, array( 'static', 'template' ), true ) ? sanitize_textarea_field( $key ) : sanitize_text_field( $key );

			$clean[] = array(
				'element'   => $element,
				'source'    => $source,
				'key'       => $key,
				'transform' => $transform,
				'map'       => isset( $row['map'] ) ? sanitize_textarea_field( (string) $row['map'] ) : '',
			);
		}
		return $clean;
	}
}
