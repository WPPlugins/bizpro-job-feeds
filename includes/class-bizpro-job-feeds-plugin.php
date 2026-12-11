<?php
/**
 * Plugin bootstrap.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

final class BizPro_Job_Feeds_Plugin {

	/** @var BizPro_Job_Feeds_Plugin|null */
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/** Bump when stored data needs a one-time upgrade step. */
	const DB_VERSION = 3;

	/**
	 * Option prefix, post type and meta prefix of this plugin's previous
	 * version, published under another name. Read only by
	 * import_previous_version().
	 */
	const PREVIOUS_PREFIX    = 'jobrelay_';
	const PREVIOUS_POST_TYPE = 'jobrelay_job';
	const PREVIOUS_META      = '_jobrelay_';
	const PREVIOUS_FILE      = 'jobrelay-xml-feeds.php';
	const PREVIOUS_DIR       = 'jobrelay';
	const PREVIOUS_QUERY_VAR = 'jobrelay_feed';

	/** Set once data has moved over from the previous version. */
	const RENAMED_OPTION = 'bizpro_job_feeds_renamed';

	private function __construct() {
		// After post types are registered: migrated feeds are checked against them.
		add_action( 'init', array( __CLASS__, 'maybe_migrate' ), 20 );

		BizPro_Job_Feeds_Jobs::init();
		BizPro_Job_Feeds_Endpoint::init();
		BizPro_Job_Feeds_Cache::init();
		BizPro_Job_Feeds_Rest::init();

		if ( is_admin() ) {
			BizPro_Job_Feeds_Admin::init();
			BizPro_Job_Feeds_Job_Editor::init();
			BizPro_Job_Feeds_Job_Metabox::init();
		}

		add_action( 'init', array( __CLASS__, 'maybe_flush_rewrites' ), 99 );
	}

	public static function activate() {
		self::maybe_migrate();
		BizPro_Job_Feeds_Jobs::register();
		BizPro_Job_Feeds_Endpoint::add_rewrite_rules();
		flush_rewrite_rules( false );
	}

	/**
	 * One-time upgrade steps for stored data.
	 *
	 * 1. Import feeds from this plugin's earlier name, "Job Board Feeds"
	 *    (options prefixed jbf_). The old options are left in place; the old
	 *    plugin removes them itself when it is deleted.
	 * 2. Static copies now live only in the plugin's uploads folder; stored paths are
	 *    reduced to a file name there and the next rebuild writes the copy in
	 *    its new place. Copies earlier versions wrote elsewhere in uploads are
	 *    never changed or deleted (the file may not be the plugin's own). They
	 *    are recorded and listed on the plugin's screen so the site owner can
	 *    point the job board at the new address and delete them.
	 */
	public static function maybe_migrate() {
		$version = (int) get_option( 'bizpro_job_feeds_db_version', 0 );
		if ( $version >= self::DB_VERSION ) {
			return;
		}
		if ( 0 === $version ) {
			// Carries on from the previous version's own upgrade steps.
			$version = self::import_previous_version();
			if ( false === $version ) {
				return; // Waiting for the previous version to be network-deactivated.
			}
		}

		$old_copies = array();
		$imported   = false;
		$old        = get_option( 'jbf_feeds' );
		if ( $version < 1 && is_array( $old ) && $old && ! get_option( 'bizpro_job_feeds_feeds' ) ) {
			$imported = true;
			// Stored by another plugin version: clean it like any other input.
			$clean = array();
			foreach ( $old as $id => $feed ) {
				$id = sanitize_key( (string) $id );
				if ( '' === $id || ! is_array( $feed ) ) {
					continue;
				}
				if ( isset( $feed['static_file'] ) && is_string( $feed['static_file'] ) ) {
					$old_copies[] = BizPro_Job_Feeds_Cache::old_location_copy( $feed['static_file'] );
				}
				$format       = isset( $feed['format'] ) && is_string( $feed['format'] ) ? $feed['format'] : 'linkedin';
				$clean[ $id ] = BizPro_Job_Feeds_Settings::sanitize( $feed, BizPro_Job_Feeds_Settings::defaults( $format, $id ) );
			}
			$old = $clean;
			update_option( 'bizpro_job_feeds_feeds', $old, true );
			foreach ( array_keys( $old ) as $id ) {
				foreach ( array( 'last_build_', 'fetch_log_' ) as $name ) {
					$value = get_option( 'jbf_' . $name . $id );
					if ( false !== $value ) {
						update_option( 'bizpro_job_feeds_' . $name . $id, $value, false );
					}
				}
			}
			update_option(
				'bizpro_job_feeds_migrated',
				array(
					'from'  => 'Job Board Feeds',
					'feeds' => count( $old ),
					'time'  => time(),
				),
				false
			);
			update_option( 'bizpro_job_feeds_flush_rewrites', 1 );
		}

		// Feeds just imported above are already cleaned, and their original
		// paths already recorded; reading their bare names as paths again
		// would report the wrong files.
		if ( $version < 2 && ! $imported ) {
			$feeds = get_option( BizPro_Job_Feeds_Settings::OPTION, array() );
			if ( is_array( $feeds ) ) {
				foreach ( $feeds as $id => $feed ) {
					if ( is_array( $feed ) && isset( $feed['static_file'] ) && is_string( $feed['static_file'] ) ) {
						$old_copies[]                = BizPro_Job_Feeds_Cache::old_location_copy( $feed['static_file'] );
						$feeds[ $id ]['static_file'] = BizPro_Job_Feeds_Cache::sanitize_static_path( $feed['static_file'] );
					}
				}
				update_option( BizPro_Job_Feeds_Settings::OPTION, $feeds, true );
			}
		}

		$old_copies = array_values( array_unique( array_filter( $old_copies ) ) );
		if ( $old_copies ) {
			update_option( 'bizpro_job_feeds_old_static_copies', $old_copies, false );
		}

		update_option( 'bizpro_job_feeds_db_version', self::DB_VERSION, true );
	}

	/**
	 * Move the data of this plugin's previous version (same code, earlier
	 * name and option prefix) to the current names, once:
	 *
	 * - Options: feeds, settings and each feed's build record and fetch log.
	 *   Meta keys and the post type inside feed settings are renamed too.
	 * - Built-in jobs: posts and their job fields move to the new post type
	 *   and meta keys, and menu items linking to them follow.
	 * - Static copies stay in the previous version's uploads folder, so the
	 *   addresses a job board already reads keep working and keep updating.
	 * - The previous version is deactivated, and its options are reduced to
	 *   "keep data on delete", so deleting it later removes nothing.
	 *
	 * On multisite, while the previous version is network-active nothing is
	 * moved: other sites still rely on it, and its feed addresses would keep
	 * winning on this site anyway. Each site moves over on its first request
	 * after the previous version is network-deactivated.
	 *
	 * @return int|false The previous version's data version (0 when there was
	 *                   none), so the remaining upgrade steps continue from
	 *                   there; false while waiting, as above.
	 */
	private static function import_previous_version() {
		global $wpdb;

		$old = self::PREVIOUS_PREFIX;
		$db  = get_option( $old . 'db_version' );
		if ( false === $db ) {
			return 0;
		}

		$network = self::previous_version_network_active();
		if ( '' !== $network ) {
			update_option( 'bizpro_job_feeds_previous_plugin', $network, false );
			return false;
		}

		self::deactivate_previous_version();

		$feeds = get_option( $old . 'feeds', array() );
		$feeds = is_array( $feeds ) ? self::rename_in_settings( $feeds ) : array();
		update_option( BizPro_Job_Feeds_Settings::OPTION, $feeds, true );
		BizPro_Job_Feeds_Settings::forget();

		foreach ( array_keys( $feeds ) as $id ) {
			foreach ( array( 'last_build_', 'fetch_log_' ) as $name ) {
				$value = get_option( $old . $name . $id );
				if ( false !== $value ) {
					update_option( 'bizpro_job_feeds_' . $name . $id, $value, false );
				}
				delete_option( $old . $name . $id );
			}
			delete_transient( $old . 'selftest_' . $id );
		}
		foreach ( array( 'options', 'migrated', 'old_static_copies' ) as $name ) {
			$value = get_option( $old . $name );
			if ( 'options' === $name && is_array( $value ) ) {
				BizPro_Job_Feeds_Options::save( $value ); // Also drops this request's cached options.
			} elseif ( false !== $value ) {
				update_option( 'bizpro_job_feeds_' . $name, $value, false );
			}
		}
		// The settings just arrived, so the built-in post type missed its turn
		// on init: register it now, or feeds rebuilt at the end of this request
		// (the moves below mark them changed) would come out empty.
		BizPro_Job_Feeds_Jobs::register();

		// Built-in jobs and their fields.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One-time rename of this plugin's own rows; caches are cleaned below.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", self::PREVIOUS_POST_TYPE ) );
		if ( $ids ) {
			$wpdb->update( $wpdb->posts, array( 'post_type' => BizPro_Job_Feeds_Jobs::POST_TYPE ), array( 'post_type' => self::PREVIOUS_POST_TYPE ) );
		}
		$renamed = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_key = CONCAT( %s, SUBSTRING( meta_key, %d ) ) WHERE meta_key LIKE %s",
				BizPro_Job_Feeds_Job_Fields::PREFIX,
				strlen( self::PREVIOUS_META ) + 1,
				$wpdb->esc_like( self::PREVIOUS_META ) . '%'
			)
		);
		if ( $renamed ) {
			$meta_ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( BizPro_Job_Feeds_Job_Fields::PREFIX ) . '%' ) );
			$ids      = array_merge( $ids, $meta_ids );
		}
		// Menu items linking to a built-in job or the jobs archive name the
		// post type in _menu_item_object; without this they show as invalid.
		$menu_ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_menu_item_object' AND meta_value = %s", self::PREVIOUS_POST_TYPE ) );
		if ( $menu_ids ) {
			$wpdb->update(
				$wpdb->postmeta,
				array( 'meta_value' => BizPro_Job_Feeds_Jobs::POST_TYPE ), // phpcs:ignore WordPress.DB.SlowDBQuery -- One-time upgrade.
				array(
					'meta_key'   => '_menu_item_object', // phpcs:ignore WordPress.DB.SlowDBQuery -- One-time upgrade.
					'meta_value' => self::PREVIOUS_POST_TYPE, // phpcs:ignore WordPress.DB.SlowDBQuery -- One-time upgrade.
				)
			);
			$ids = array_merge( $ids, $menu_ids );
		}
		foreach ( array_unique( array_map( 'intval', $ids ) ) as $post_id ) {
			clean_post_cache( $post_id );
		}

		// The previous version's cached feeds; feeds are rebuilt on request.
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . $old . 'xml_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . $old . 'xml_' ) . '%'
			)
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
		wp_clear_scheduled_hook( $old . 'jobs_daily' );

		// Keep writing static copies where job boards already read them.
		$uploads = wp_get_upload_dir();
		if ( is_dir( trailingslashit( $uploads['basedir'] ) . self::PREVIOUS_DIR ) ) {
			update_option( BizPro_Job_Feeds_Cache::STATIC_DIR_OPTION, self::PREVIOUS_DIR, true );
		}

		foreach ( array( 'feeds', 'migrated', 'old_static_copies', 'flush_rewrites', 'db_version' ) as $name ) {
			delete_option( $old . $name );
		}
		// The previous version's uninstaller keeps everything when this is off.
		update_option( $old . 'options', array( 'delete_data' => false ), false );

		update_option( 'bizpro_job_feeds_flush_rewrites', 1 );
		// Keeps answering the previous version's ?jobrelay_feed= addresses.
		update_option( self::RENAMED_OPTION, time(), true );

		return (int) $db;
	}

	/**
	 * Rename the previous version's meta keys and post type inside stored feed
	 * settings (field mappings, templates and filters).
	 *
	 * @param mixed $value Settings, or one value in them.
	 * @return mixed
	 */
	private static function rename_in_settings( $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				if ( 'post_type' === $key && self::PREVIOUS_POST_TYPE === $item ) {
					$value[ $key ] = BizPro_Job_Feeds_Jobs::POST_TYPE;
				} else {
					$value[ $key ] = self::rename_in_settings( $item );
				}
			}
			return $value;
		}
		return is_string( $value ) ? str_replace( self::PREVIOUS_META, BizPro_Job_Feeds_Job_Fields::PREFIX, $value ) : $value;
	}

	/**
	 * Whether this site is still waiting to move over from a network-active
	 * previous version (see import_previous_version()). Until then the
	 * previous version keeps serving the feed addresses on its own.
	 *
	 * @return bool
	 */
	public static function waiting_for_previous_version() {
		return 0 === (int) get_option( 'bizpro_job_feeds_db_version', 0 )
			&& false !== get_option( self::PREVIOUS_PREFIX . 'db_version' )
			&& '' !== self::previous_version_network_active();
	}

	/**
	 * The previous version's plugin file when it is network-active, or ''.
	 *
	 * @return string
	 */
	public static function previous_version_network_active() {
		if ( ! is_multisite() ) {
			return '';
		}
		foreach ( array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) as $plugin ) {
			if ( is_string( $plugin ) && self::PREVIOUS_FILE === wp_basename( $plugin ) ) {
				return $plugin;
			}
		}
		return '';
	}

	/**
	 * Deactivate the previous version on this site when it is still active
	 * here, so two copies do not answer at the same feed addresses. Its files
	 * are left in place for the site owner to delete. A network-active copy is
	 * never touched (see import_previous_version()).
	 */
	private static function deactivate_previous_version() {
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( (array) get_option( 'active_plugins', array() ) as $plugin ) {
			if ( is_string( $plugin ) && self::PREVIOUS_FILE === wp_basename( $plugin ) ) {
				deactivate_plugins( $plugin, true );
				update_option( 'bizpro_job_feeds_previous_plugin', $plugin, false );
			}
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( BizPro_Job_Feeds_Jobs::DAILY_HOOK );
		flush_rewrite_rules( false );
	}

	/** Flush rewrite rules once after settings that change URLs are saved. */
	public static function maybe_flush_rewrites() {
		if ( get_option( 'bizpro_job_feeds_flush_rewrites' ) ) {
			delete_option( 'bizpro_job_feeds_flush_rewrites' );
			flush_rewrite_rules( false );
		}
	}
}
