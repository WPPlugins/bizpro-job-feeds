<?php
/**
 * Feed caching and automatic refresh.
 *
 * The feed is cached for speed, and the cache is cleared the moment a job is
 * added, edited, unpublished, trashed or deleted. An optional static copy of
 * the feed is rewritten at the end of that same request. Nothing depends on
 * WP-Cron, so nothing can be "deleted" from a cron schedule.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Cache {

	/** @var bool[] Feed ids that changed during this request. */
	private static $dirty = array();

	/** Folder inside uploads that holds every static copy, and nothing else. */
	const STATIC_DIR = 'bizpro-job-feeds';

	/**
	 * Option naming the folder an upgraded site keeps using instead, so the
	 * static copy addresses a job board already reads keep working.
	 */
	const STATIC_DIR_OPTION = 'bizpro_job_feeds_static_dir';

	/** Meta keys WordPress updates constantly that never affect a feed. */
	const IGNORED_META = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_encloseme', '_pingme' );

	public static function init() {
		add_action( 'clean_post_cache', array( __CLASS__, 'on_post_changed' ), 10, 2 );
		add_action( 'added_post_meta', array( __CLASS__, 'on_meta_changed' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_meta_changed' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'on_meta_changed' ), 10, 3 );
		add_action( 'set_object_terms', array( __CLASS__, 'on_terms_changed' ), 10, 1 );
		add_action( 'shutdown', array( __CLASS__, 'flush_dirty' ) );
	}

	/**
	 * Cached XML for a feed, building it when needed.
	 *
	 * @param array $feed Feed settings.
	 * @return array array( 'xml' => string, 'built' => int, 'count' => int, 'cached' => bool )
	 */
	public static function get( array $feed ) {
		$key    = self::key( $feed );
		$cached = (int) $feed['cache_minutes'] > 0 ? get_transient( $key ) : false;

		if ( is_array( $cached ) && isset( $cached['xml'] ) ) {
			$cached['cached'] = true;
			return $cached;
		}

		// A public request: only write to the database and disk when the feed
		// actually changed, so requests to an uncached feed cannot be used to
		// make the server write on every hit.
		return self::rebuild( $feed, false );
	}

	/**
	 * Run a feed build as a logged-out visitor, even when an admin's action
	 * triggers it. The feed is public, so blocks and shortcodes that show more
	 * to logged-in users must not end up in it (or in the admin's preview).
	 *
	 * @param callable $build Builds and returns the result.
	 * @return mixed What $build returns.
	 */
	public static function as_visitor( callable $build ) {
		$user = get_current_user_id();
		if ( $user ) {
			wp_set_current_user( 0 );
		}
		try {
			return $build();
		} finally {
			if ( $user ) {
				wp_set_current_user( $user );
			}
		}
	}

	/**
	 * Build the feed now, store it, and refresh the static copy.
	 *
	 * @param array $feed  Feed settings.
	 * @param bool  $force Record the build and rewrite the static copy even
	 *                     when the XML is unchanged (admin actions, job edits).
	 * @return array
	 */
	public static function rebuild( array $feed, $force = true ) {
		$data = self::as_visitor(
			function () use ( $feed ) {
				$items = BizPro_Job_Feeds_Builder::items( $feed );
				return array(
					'xml'    => BizPro_Job_Feeds_Builder::build( $feed, $items ),
					'built'  => time(),
					'count'  => count( $items ),
					'cached' => false,
				);
			}
		);
		// The header's build date changes every second; it is not a change to the jobs.
		$hash = md5( (string) preg_replace( '#<lastBuildDate>[^<]*</lastBuildDate>#', '', $data['xml'] ) );

		if ( (int) $feed['cache_minutes'] > 0 ) {
			set_transient( self::key( $feed ), $data, (int) $feed['cache_minutes'] * MINUTE_IN_SECONDS );
		}

		$last      = get_option( 'bizpro_job_feeds_last_build_' . $feed['id'] );
		$unchanged = is_array( $last ) && isset( $last['hash'], $last['built'] ) && $hash === $last['hash'];
		if ( ! $force && $unchanged ) {
			$data['built'] = (int) $last['built']; // Last-Modified stays the time the content last changed.
			// A public request writes nothing to the database. It only puts back
			// a missing static copy, or removes one an access key now forbids.
			$static = self::static_path( $feed );
			if ( '' === $static ) {
				self::remove_stale_static( $feed, $feed );
			} elseif ( ! file_exists( $static ) ) {
				self::write_static( $feed, $data['xml'] );
			}
		} else {
			update_option(
				'bizpro_job_feeds_last_build_' . $feed['id'],
				array(
					'built' => $data['built'],
					'count' => $data['count'],
					'hash'  => $hash,
				),
				false
			);
			self::write_static( $feed, $data['xml'] );
		}
		unset( self::$dirty[ $feed['id'] ] );

		return $data;
	}

	/**
	 * Clear a feed's cache. Its static copy is rebuilt at the end of the request.
	 *
	 * @param array $feed Feed settings.
	 */
	public static function invalidate( array $feed ) {
		delete_transient( self::key( $feed ) );
		self::$dirty[ $feed['id'] ] = true;
	}

	/**
	 * Cache key; changes whenever the feed settings change. Feeds on BizPro Job Feeds
	 * Jobs also get a new key each day, so jobs drop out on their expiry date.
	 */
	private static function key( array $feed ) {
		$day = BizPro_Job_Feeds_Jobs::POST_TYPE === $feed['post_type'] ? current_time( 'Y-m-d' ) : '';
		return 'bizpro_job_feeds_xml_' . $feed['id'] . '_' . substr( md5( wp_json_encode( $feed ) . BIZPRO_JOB_FEEDS_VERSION . $day ), 0, 10 );
	}

	/**
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function on_post_changed( $post_id, $post = null ) {
		$type = $post instanceof WP_Post ? $post->post_type : get_post_type( $post_id );
		self::invalidate_for_type( $type );
	}

	/**
	 * @param int    $meta_id   Meta ID(s).
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 */
	public static function on_meta_changed( $meta_id, $object_id, $meta_key ) {
		if ( in_array( $meta_key, self::IGNORED_META, true ) ) {
			return;
		}
		self::invalidate_for_type( get_post_type( $object_id ) );
	}

	/** @param int $object_id Object ID. */
	public static function on_terms_changed( $object_id ) {
		self::invalidate_for_type( get_post_type( $object_id ) );
	}

	/** @param string|false $type Post type. */
	private static function invalidate_for_type( $type ) {
		if ( ! $type ) {
			return;
		}
		foreach ( BizPro_Job_Feeds_Settings::all() as $feed ) {
			if ( $feed['post_type'] === $type && empty( self::$dirty[ $feed['id'] ] ) ) {
				self::invalidate( $feed );
			}
		}
	}

	/** Rebuild static copies of feeds that changed during this request. */
	public static function flush_dirty() {
		if ( ! self::$dirty ) {
			return;
		}
		foreach ( BizPro_Job_Feeds_Settings::all() as $feed ) {
			if ( ! empty( self::$dirty[ $feed['id'] ] ) && '' !== self::file_path( $feed ) ) {
				self::rebuild( $feed );
			}
		}
		self::$dirty = array();
	}

	/**
	 * Clean a static file name. Static copies always live in the plugin's own
	 * folder in uploads (uploads/bizpro-job-feeds/), so only a file name ending in .xml
	 * is kept. Accepts a full file URL or a path as a convenience.
	 *
	 * @param string $path File name, path or URL.
	 * @return string
	 */
	public static function sanitize_static_path( $path ) {
		$path = trim( (string) $path );
		if ( '' === $path ) {
			return '';
		}
		$path = str_replace( '\\', '/', (string) strtok( $path, '?#' ) );
		$name = sanitize_file_name( wp_basename( $path ) );

		return preg_match( '/^[^.].*\.xml$/i', $name ) ? $name : '';
	}

	/** @return string Name of the folder in uploads that holds static copies. */
	public static function static_dir_name() {
		$name = sanitize_file_name( (string) get_option( self::STATIC_DIR_OPTION, '' ) );
		return '' !== $name ? $name : self::STATIC_DIR;
	}

	/** @return string Absolute path of the folder that holds static copies. */
	public static function static_dir() {
		$uploads = wp_get_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . self::static_dir_name() . '/';
	}

	/**
	 * Absolute path of a feed's static copy, or '' when it has none. A feed
	 * with an access key never has one: a plain file cannot check the key.
	 *
	 * @param array $feed Feed settings.
	 * @return string
	 */
	public static function static_path( array $feed ) {
		return '' === $feed['access_key'] ? self::file_path( $feed ) : '';
	}

	/** @return string Public URL of a feed's static copy, or ''. */
	public static function static_url( array $feed ) {
		$name = self::sanitize_static_path( $feed['static_file'] );
		if ( '' === $name || '' !== $feed['access_key'] ) {
			return '';
		}
		$uploads = wp_get_upload_dir();
		return trailingslashit( $uploads['baseurl'] ) . self::static_dir_name() . '/' . $name;
	}

	/**
	 * Delete the static copy at an old version of a feed's settings, unless
	 * the new settings still write to the same file. Use after a feed's static
	 * file name or access key changes, or with no $new when a feed is deleted.
	 * Only ever touches files in uploads/bizpro-job-feeds/.
	 *
	 * @param array      $old     Feed settings the copy was written for.
	 * @param array|null $current Current feed settings, or null.
	 */
	public static function remove_stale_static( array $old, $current = null ) {
		$path = self::file_path( $old );
		if ( '' === $path || ( is_array( $current ) && self::static_path( $current ) === $path ) || ! file_exists( $path ) ) {
			return;
		}
		wp_delete_file( $path );
	}

	/**
	 * Find a static copy an earlier version of the plugin wrote outside
	 * uploads/bizpro-job-feeds/ (those versions accepted any path in uploads). The
	 * plugin never changes or deletes such a file, because it may belong to
	 * someone else now (another plugin's export, say). It is only reported, so
	 * the site owner can update the job board and delete it.
	 *
	 * @param string $stored Path relative to the uploads folder, as stored.
	 * @return string The path relative to uploads if that file exists, or ''.
	 */
	public static function old_location_copy( $stored ) {
		$stored = ltrim( str_replace( '\\', '/', (string) $stored ), '/' );
		if ( '' === $stored || ! preg_match( '/\.xml$/i', $stored ) ) {
			return '';
		}
		$uploads = wp_get_upload_dir();
		$base    = realpath( $uploads['basedir'] );
		$old     = realpath( trailingslashit( $uploads['basedir'] ) . $stored );
		if ( ! $base || ! $old || ! is_file( $old ) || 0 !== strpos( $old, trailingslashit( $base ) ) ) {
			return ''; // Missing, or not inside uploads.
		}
		$ours = realpath( self::static_dir() );
		if ( $ours && 0 === strpos( $old, trailingslashit( $ours ) ) ) {
			return ''; // Already in the plugin's own folder.
		}
		return str_replace( '\\', '/', substr( $old, strlen( trailingslashit( $base ) ) ) );
	}

	/**
	 * Old-location copies recorded on upgrade that still exist.
	 *
	 * @return array[] Each with 'path' (relative to uploads) and 'url'.
	 */
	public static function old_copies() {
		$stored = get_option( 'bizpro_job_feeds_old_static_copies', array() );
		if ( ! is_array( $stored ) || ! $stored ) {
			return array();
		}
		$uploads = wp_get_upload_dir();
		$found   = array();
		foreach ( $stored as $path ) {
			$path = self::old_location_copy( $path );
			if ( '' !== $path ) {
				$found[ $path ] = array(
					'path' => $path,
					'url'  => trailingslashit( $uploads['baseurl'] ) . $path,
				);
			}
		}
		if ( ! $found ) {
			delete_option( 'bizpro_job_feeds_old_static_copies' ); // All deleted; nothing left to report.
		}
		return array_values( $found );
	}

	/** @return string Where the feed's static file name points, ignoring the access key. */
	private static function file_path( array $feed ) {
		$name = self::sanitize_static_path( $feed['static_file'] );
		return '' === $name ? '' : self::static_dir() . $name;
	}

	/**
	 * Write the static copy atomically (never a half-written file). A feed
	 * with an access key gets no copy, and any copy written before the key
	 * was set is deleted so the feed is no longer readable without it.
	 *
	 * @param array  $feed Feed settings.
	 * @param string $xml  XML.
	 * @return bool
	 */
	private static function write_static( array $feed, $xml ) {
		$path = self::static_path( $feed );
		if ( '' === $path ) {
			self::remove_stale_static( $feed, $feed );
			return false;
		}
		$dir = self::static_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		if ( ! file_exists( $dir . 'index.html' ) ) {
			// An empty index file stops the folder being listed.
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Inside the plugin's own uploads folder; WP_Filesystem may need credentials on a public request.
			file_put_contents( $dir . 'index.html', '' );
		}
		$tmp = $dir . '.' . wp_generate_password( 12, false ) . '.tmp';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Temporary file inside the plugin's own uploads folder, renamed into place below.
		if ( false === file_put_contents( $tmp, $xml, LOCK_EX ) ) {
			return false;
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic replace inside the plugin's own uploads folder, so a job board never reads a half-written file; WP_Filesystem has no atomic move.
		if ( ! rename( $tmp, $path ) ) {
			wp_delete_file( $tmp );
			return false;
		}
		return true;
	}
}
