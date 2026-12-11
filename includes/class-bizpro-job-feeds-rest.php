<?php
/**
 * REST API for the admin app (namespace bizpro-job-feeds/v1).
 *
 * Every route requires the manage_options capability. Feed generation itself
 * does not use this API: job boards read the public feed URLs.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Rest {

	const NS  = 'bizpro-job-feeds/v1';
	const CAP = 'manage_options';

	/** Number of jobs whose values are returned by the preview. */
	const PREVIEW_SAMPLES = 5;

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function routes() {
		$id   = '(?P<id>[a-z0-9_-]+)';
		$auth = array( __CLASS__, 'can_manage' );

		register_rest_route(
			self::NS,
			'/bootstrap',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_bootstrap' ),
				'permission_callback' => $auth,
			)
		);
		register_rest_route(
			self::NS,
			'/feeds',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'list_feeds' ),
					'permission_callback' => $auth,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_feed' ),
					'permission_callback' => $auth,
					'args'                => array(
						'feed' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/feeds/' . $id,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_feed' ),
					'permission_callback' => $auth,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'update_feed' ),
					'permission_callback' => $auth,
					'args'                => array(
						'feed' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'delete_feed' ),
					'permission_callback' => $auth,
				),
			)
		);
		foreach ( array( 'duplicate', 'rebuild' ) as $action ) {
			register_rest_route(
				self::NS,
				'/feeds/' . $id . '/' . $action,
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, $action . '_feed' ),
					'permission_callback' => $auth,
				)
			);
		}
		register_rest_route(
			self::NS,
			'/feeds/' . $id . '/selftest',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_selftest' ),
					'permission_callback' => $auth,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'run_selftest' ),
					'permission_callback' => $auth,
				),
			)
		);
		register_rest_route(
			self::NS,
			'/feeds/' . $id . '/export',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'export_feed' ),
				'permission_callback' => $auth,
			)
		);
		register_rest_route(
			self::NS,
			'/import',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'import_feed' ),
				'permission_callback' => $auth,
				'args'                => array(
					'data'    => array(
						'type'     => array( 'object', 'string' ),
						'required' => true,
					),
					'feed_id' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'preview' ),
				'permission_callback' => $auth,
				'args'                => array(
					'feed'    => array(
						'type'     => 'object',
						'required' => true,
					),
					'feed_id' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/sources',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'get_sources' ),
				'permission_callback' => $auth,
				'args'                => array(
					'post_type' => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
					),
					'format'    => array(
						'type'              => 'string',
						'default'           => 'linkedin',
						'sanitize_callback' => 'sanitize_key',
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_settings' ),
					'permission_callback' => $auth,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( __CLASS__, 'update_settings' ),
					'permission_callback' => $auth,
					'args'                => array(
						'settings' => array(
							'type'     => 'object',
							'required' => true,
						),
					),
				),
			)
		);
		register_rest_route(
			self::NS,
			'/old-copies',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => array( __CLASS__, 'dismiss_old_copies' ),
				'permission_callback' => $auth,
			)
		);
	}

	/**
	 * Stop listing old-location copies. Only forgets the list; the files are
	 * not touched.
	 */
	public static function dismiss_old_copies() {
		delete_option( 'bizpro_job_feeds_old_static_copies' );
		return rest_ensure_response( array( 'dismissed' => true ) );
	}

	/** @return bool */
	public static function can_manage() {
		return current_user_can( self::CAP );
	}

	/* ------------------------------------------------------------------ */
	/* Settings (global options)                                           */
	/* ------------------------------------------------------------------ */

	/** @return array Settings, the values used when a field is left empty, and which features exist yet. */
	private static function settings_response() {
		return array(
			'settings'  => BizPro_Job_Feeds_Options::all(),
			'fallbacks' => array(
				'company_name' => BizPro_Job_Feeds_Options::site_name(),
				'company_url'  => home_url( '/' ),
			),
			'available' => array(
				'jobs' => BizPro_Job_Feeds_Options::jobs_available(),
			),
			'jobs'      => BizPro_Job_Feeds_Jobs::links(),
			'home'      => home_url( '/' ),
		);
	}

	public static function get_settings() {
		return rest_ensure_response( self::settings_response() );
	}

	/** @param WP_REST_Request $request Request with a settings object. */
	public static function update_settings( WP_REST_Request $request ) {
		$input = $request->get_param( 'settings' );
		if ( ! is_array( $input ) ) {
			return new WP_Error( 'bizpro_job_feeds_bad_settings', __( 'No settings were sent.', 'bizpro-job-feeds' ), array( 'status' => 400 ) );
		}
		$old = BizPro_Job_Feeds_Options::all();
		$new = BizPro_Job_Feeds_Options::sanitize( $input );
		BizPro_Job_Feeds_Options::save( $new );

		foreach ( BizPro_Job_Feeds_Options::url_keys() as $key ) {
			if ( $new[ $key ] !== $old[ $key ] ) {
				update_option( 'bizpro_job_feeds_flush_rewrites', 1 );
				break;
			}
		}

		// Company details appear in feed headers, so rebuild every feed when they change.
		if ( $new['company_name'] !== $old['company_name'] || $new['company_url'] !== $old['company_url'] ) {
			foreach ( BizPro_Job_Feeds_Settings::all() as $feed ) {
				BizPro_Job_Feeds_Cache::invalidate( $feed );
			}
		}

		return rest_ensure_response( self::settings_response() );
	}

	/* ------------------------------------------------------------------ */
	/* Bootstrap                                                           */
	/* ------------------------------------------------------------------ */

	/** Everything the app needs that does not change while it runs. */
	public static function get_bootstrap() {
		return rest_ensure_response( self::bootstrap_data() );
	}

	/** @return array */
	public static function bootstrap_data() {
		$formats = array();
		foreach ( BizPro_Job_Feeds_Formats::all() as $id => $format ) {
			$elements = array();
			foreach ( $format->elements() as $name => $def ) {
				$elements[] = array(
					'name'     => $name,
					'label'    => isset( $def['label'] ) ? $def['label'] : $name,
					'required' => ! empty( $def['required'] ),
					'allowed'  => ! empty( $def['allowed'] ) ? array_values( $def['allowed'] ) : array(),
					'help'     => isset( $def['help'] ) ? $def['help'] : '',
				);
			}
			$formats[] = array(
				'id'       => $id,
				'label'    => $format->label(),
				'icon'     => esc_url_raw( $format->icon() ),
				'root'     => $format->root_element(),
				'item'     => $format->item_element(),
				'elements' => $elements,
				'defaults' => BizPro_Job_Feeds_Settings::defaults( $id, 'new' ),
			);
		}

		$post_types = array();
		foreach ( BizPro_Job_Feeds_Settings::post_types() as $type ) {
			$post_types[] = array(
				'name'  => $type->name,
				'label' => $type->labels->name,
			);
		}

		$compares = array();
		foreach ( BizPro_Job_Feeds_Filters::compares() as $type => $list ) {
			$compares[ $type ] = self::options( $list );
		}

		$migrated = get_option( 'bizpro_job_feeds_migrated' );

		return array(
			'version'     => BIZPRO_JOB_FEEDS_VERSION,
			'home'        => home_url( '/' ),
			'feedBase'    => home_url( '/' . BizPro_Job_Feeds_Endpoint::base() . '/' ),
			'staticUrl'   => trailingslashit( wp_get_upload_dir()['baseurl'] ) . BizPro_Job_Feeds_Cache::static_dir_name() . '/',
			'formats'     => $formats,
			'postTypes'   => $post_types,
			'sourceTypes' => self::options( BizPro_Job_Feeds_Sources::source_types() ),
			'transforms'  => self::options( BizPro_Job_Feeds_Sources::transforms() ),
			'postFields'  => self::options( BizPro_Job_Feeds_Sources::post_fields() ),
			'filterTypes' => self::options( BizPro_Job_Feeds_Filters::types() ),
			'compares'    => $compares,
			'orderby'     => self::options(
				array(
					'date'       => __( 'Published date', 'bizpro-job-feeds' ),
					'modified'   => __( 'Modified date', 'bizpro-job-feeds' ),
					'title'      => __( 'Title', 'bizpro-job-feeds' ),
					'menu_order' => __( 'Menu order', 'bizpro-job-feeds' ),
					'ID'         => __( 'Post ID', 'bizpro-job-feeds' ),
				)
			),
			'environment' => array(
				'wpAllExport'     => class_exists( 'PMXE_Plugin' ),
				'oldPluginActive' => class_exists( 'JBF_Plugin' ),
				'migratedFeeds'   => is_array( $migrated ) ? (int) $migrated['feeds'] : 0,
				'pluginsUrl'      => admin_url( 'plugins.php' ),
				'oldCopies'       => BizPro_Job_Feeds_Cache::old_copies(),
			),
		);
	}

	/**
	 * id => label map as an ordered list (JSON objects lose key order for numeric-like keys).
	 *
	 * @param array $map id => label.
	 * @return array[]
	 */
	private static function options( array $map ) {
		$out = array();
		foreach ( $map as $value => $label ) {
			$out[] = array(
				'value' => (string) $value,
				'label' => (string) $label,
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Feeds                                                               */
	/* ------------------------------------------------------------------ */

	public static function list_feeds() {
		$out = array();
		foreach ( BizPro_Job_Feeds_Settings::all() as $feed ) {
			$log   = BizPro_Job_Feeds_Endpoint::fetch_log( $feed );
			$type  = get_post_type_object( $feed['post_type'] );
			$out[] = array(
				'id'          => $feed['id'],
				'title'       => $feed['title'],
				'slug'        => $feed['slug'],
				'format'      => $feed['format'],
				'formatLabel' => BizPro_Job_Feeds_Formats::get( $feed['format'] )->label(),
				'postType'    => $feed['post_type'],
				'postTypeLabel' => $type ? $type->labels->name : $feed['post_type'],
				'filters'     => count( $feed['filters'] ),
				'url'         => BizPro_Job_Feeds_Endpoint::pretty_url( $feed ),
				'build'       => self::build_info( $feed ),
				'lastRequest' => $log ? $log[0] : null,
				'hasLegacy'   => array() !== BizPro_Job_Feeds_Endpoint::legacy_urls( $feed ),
			);
		}
		return rest_ensure_response( $out );
	}

	/** @param WP_REST_Request $request Request. */
	public static function get_feed( WP_REST_Request $request ) {
		$feed = self::find( $request );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		return rest_ensure_response( self::feed_response( $feed ) );
	}

	/** @param WP_REST_Request $request Request with { feed: {...} }. */
	public static function create_feed( WP_REST_Request $request ) {
		$input  = self::input_feed( $request );
		$format = isset( $input['format'] ) && is_string( $input['format'] ) && array_key_exists( $input['format'], BizPro_Job_Feeds_Formats::all() ) ? $input['format'] : 'linkedin';
		$id     = BizPro_Job_Feeds_Settings::exists() ? BizPro_Job_Feeds_Settings::new_id( isset( $input['title'] ) ? (string) $input['title'] : 'feed' ) : BizPro_Job_Feeds_Settings::DEFAULT_ID;
		$feed   = BizPro_Job_Feeds_Settings::sanitize( $input, BizPro_Job_Feeds_Settings::defaults( $format, $id ) );

		BizPro_Job_Feeds_Settings::save( $feed );
		$feed = BizPro_Job_Feeds_Settings::get( $feed['id'] );
		BizPro_Job_Feeds_Cache::rebuild( $feed );
		update_option( 'bizpro_job_feeds_flush_rewrites', 1 );

		$response = rest_ensure_response( self::feed_response( $feed ) );
		$response->set_status( 201 );
		return $response;
	}

	/**
	 * Save a feed. Partial bodies are allowed: missing keys keep their value.
	 *
	 * @param WP_REST_Request $request Request with { feed: {...} }.
	 */
	public static function update_feed( WP_REST_Request $request ) {
		$old = self::find( $request );
		if ( is_wp_error( $old ) ) {
			return $old;
		}
		$input = self::input_feed( $request );
		$feed  = BizPro_Job_Feeds_Settings::sanitize( $input, $old );

		// A new format starts from that format's default mapping unless rows were sent.
		if ( $feed['format'] !== $old['format'] && ! isset( $input['fields'] ) ) {
			$format         = BizPro_Job_Feeds_Formats::get( $feed['format'] );
			$ready          = $format->default_fields_for( $feed['post_type'] );
			$feed['fields'] = BizPro_Job_Feeds_Settings::normalize_rows( null !== $ready ? $ready : $format->default_fields() );
		}

		BizPro_Job_Feeds_Settings::save( $feed );
		$feed = BizPro_Job_Feeds_Settings::get( $feed['id'] );
		BizPro_Job_Feeds_Cache::invalidate( $old );
		BizPro_Job_Feeds_Cache::remove_stale_static( $old, $feed );
		BizPro_Job_Feeds_Cache::rebuild( $feed );

		foreach ( array( 'slug', 'access_key', 'legacy_urls', 'static_file' ) as $key ) {
			if ( $feed[ $key ] !== $old[ $key ] ) {
				delete_transient( 'bizpro_job_feeds_selftest_' . $feed['id'] );
				break;
			}
		}
		if ( $feed['slug'] !== $old['slug'] ) {
			update_option( 'bizpro_job_feeds_flush_rewrites', 1 );
		}

		return rest_ensure_response( self::feed_response( $feed ) );
	}

	/** @param WP_REST_Request $request Request. */
	public static function delete_feed( WP_REST_Request $request ) {
		$feed = self::find( $request );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		BizPro_Job_Feeds_Cache::invalidate( $feed );
		BizPro_Job_Feeds_Settings::delete( $feed['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	/** @param WP_REST_Request $request Request. */
	public static function duplicate_feed( WP_REST_Request $request ) {
		$copy = self::find( $request );
		if ( is_wp_error( $copy ) ) {
			return $copy;
		}
		/* translators: %s: feed name. */
		$copy['title'] = sprintf( __( '%s (copy)', 'bizpro-job-feeds' ), $copy['title'] );
		$copy['id']    = BizPro_Job_Feeds_Settings::new_id( $copy['title'] );
		$copy['slug']  = BizPro_Job_Feeds_Settings::unique_slug( $copy['slug'] . '-copy', $copy['id'] );
		// These belong to exactly one feed.
		$copy['legacy_urls'] = '';
		$copy['static_file'] = '';
		BizPro_Job_Feeds_Settings::save( $copy );
		$copy = BizPro_Job_Feeds_Settings::get( $copy['id'] );
		BizPro_Job_Feeds_Cache::rebuild( $copy );
		update_option( 'bizpro_job_feeds_flush_rewrites', 1 );

		$response = rest_ensure_response( self::feed_response( $copy ) );
		$response->set_status( 201 );
		return $response;
	}

	/** @param WP_REST_Request $request Request. */
	public static function rebuild_feed( WP_REST_Request $request ) {
		$feed = self::find( $request );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		BizPro_Job_Feeds_Cache::rebuild( $feed );
		return rest_ensure_response( self::feed_response( $feed ) );
	}

	/** @param WP_REST_Request $request Request. */
	public static function export_feed( WP_REST_Request $request ) {
		$feed = self::find( $request );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		// The access key stays on this site: a shared settings file must not open a protected feed.
		unset( $feed['id'], $feed['access_key'] );
		return rest_ensure_response(
			array(
				'filename' => 'job-feed-' . sanitize_file_name( $feed['slug'] ) . '.json',
				'data'     => array(
					'plugin'  => 'bizpro-job-feeds',
					'version' => BIZPRO_JOB_FEEDS_VERSION,
					'feed'    => $feed,
				),
			)
		);
	}

	/**
	 * Import a settings file into a new feed, or into feed_id when given.
	 *
	 * @param WP_REST_Request $request Request with { data: object|string, feed_id?: string }.
	 */
	public static function import_feed( WP_REST_Request $request ) {
		$data = $request->get_param( 'data' );
		if ( is_string( $data ) ) {
			$data = json_decode( $data, true );
		}
		if ( is_array( $data ) && isset( $data['feed'] ) && is_array( $data['feed'] ) ) {
			$data = $data['feed'];
		}
		if ( ! is_array( $data ) || empty( $data['fields'] ) || ! is_array( $data['fields'] ) ) {
			return new WP_Error( 'bizpro_job_feeds_bad_import', __( 'That did not look like a BizPro Job Feeds settings file. Nothing was changed.', 'bizpro-job-feeds' ), array( 'status' => 400 ) );
		}
		// The imported feed keeps the target feed's own access key (none for a new feed).
		unset( $data['id'], $data['access_key'] );

		$target = sanitize_key( (string) $request->get_param( 'feed_id' ) );
		$old    = '' !== $target ? BizPro_Job_Feeds_Settings::get( $target ) : null;
		if ( ! $old ) {
			$format = isset( $data['format'] ) && is_string( $data['format'] ) && array_key_exists( $data['format'], BizPro_Job_Feeds_Formats::all() ) ? $data['format'] : 'linkedin';
			$id     = BizPro_Job_Feeds_Settings::exists() ? BizPro_Job_Feeds_Settings::new_id( isset( $data['title'] ) ? (string) $data['title'] : 'feed' ) : BizPro_Job_Feeds_Settings::DEFAULT_ID;
			$old    = BizPro_Job_Feeds_Settings::defaults( $format, $id );
		}
		$feed = BizPro_Job_Feeds_Settings::sanitize( $data, $old );
		BizPro_Job_Feeds_Settings::save( $feed );
		$feed = BizPro_Job_Feeds_Settings::get( $feed['id'] );
		BizPro_Job_Feeds_Cache::invalidate( $old );
		BizPro_Job_Feeds_Cache::remove_stale_static( $old, $feed );
		BizPro_Job_Feeds_Cache::rebuild( $feed );
		delete_transient( 'bizpro_job_feeds_selftest_' . $feed['id'] );
		update_option( 'bizpro_job_feeds_flush_rewrites', 1 );

		return rest_ensure_response( self::feed_response( $feed ) );
	}

	/* ------------------------------------------------------------------ */
	/* Preview and sources                                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Build an unsaved draft and report what the feed would contain.
	 *
	 * @param WP_REST_Request $request Request with { feed: {...}, feed_id?: string }.
	 */
	public static function preview( WP_REST_Request $request ) {
		$input  = self::input_feed( $request );
		$base   = BizPro_Job_Feeds_Settings::get( sanitize_key( (string) $request->get_param( 'feed_id' ) ) );
		$format = isset( $input['format'] ) && is_string( $input['format'] ) && array_key_exists( $input['format'], BizPro_Job_Feeds_Formats::all() ) ? $input['format'] : ( $base ? $base['format'] : 'linkedin' );
		$base   = $base ? $base : BizPro_Job_Feeds_Settings::defaults( $format, 'preview' );
		$feed   = BizPro_Job_Feeds_Settings::sanitize( $input, $base );

		// A preview must not touch the static copy or the cache, so it only uses
		// the builder. Like the real feed, it is built as a logged-out visitor.
		$items  = BizPro_Job_Feeds_Cache::as_visitor(
			function () use ( $feed ) {
				return BizPro_Job_Feeds_Builder::items( $feed );
			}
		);
		$issues = BizPro_Job_Feeds_Formats::get( $feed['format'] )->validate( $items );

		$samples = array();
		foreach ( array_slice( $items, 0, self::PREVIEW_SAMPLES ) as $item ) {
			$samples[] = array(
				'postId'  => $item['post_id'],
				'title'   => get_the_title( $item['post_id'] ),
				'editUrl' => (string) get_edit_post_link( $item['post_id'], 'raw' ),
				'values'  => (object) $item['values'],
			);
		}

		return rest_ensure_response(
			array(
				'count'   => count( $items ),
				'samples' => $samples,
				'issues'  => self::issues_response( $issues ),
				'xml'     => BizPro_Job_Feeds_Builder::build( $feed, array_slice( $items, 0, 2 ) ),
			)
		);
	}

	/** @param WP_REST_Request $request Request with post_type and format. */
	public static function get_sources( WP_REST_Request $request ) {
		$post_type = (string) $request->get_param( 'post_type' );
		if ( ! isset( BizPro_Job_Feeds_Settings::post_types()[ $post_type ] ) ) {
			return new WP_Error( 'bizpro_job_feeds_bad_post_type', __( 'Unknown post type.', 'bizpro-job-feeds' ), array( 'status' => 400 ) );
		}
		$meta  = BizPro_Job_Feeds_Sources::discover_meta_keys( $post_type );
		$taxes = array();
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $tax ) {
			if ( ! $tax->public && ! $tax->show_ui ) {
				continue;
			}
			$taxes[] = array(
				'value' => $tax->name,
				'label' => $tax->labels->name,
			);
		}
		$fields = array();
		foreach ( $meta as $key => $sample ) {
			$fields[] = array(
				'value'  => (string) $key,
				'sample' => (string) $sample,
			);
		}

		$counts = wp_count_posts( $post_type );

		return rest_ensure_response(
			array(
				'meta'       => $fields,
				'taxonomies' => $taxes,
				'published'  => isset( $counts->publish ) ? (int) $counts->publish : 0,
				'suggested'  => self::suggest_fields( $request->get_param( 'format' ), $meta, wp_list_pluck( $taxes, 'value' ), $post_type ),
			)
		);
	}

	/**
	 * A starting mapping for a new feed: the format's defaults, with custom
	 * fields whose names match an element (e.g. "emp_location" for location).
	 *
	 * @param string   $format_id  Format id.
	 * @param array    $meta       Discovered meta key => sample.
	 * @param string[] $taxonomies Taxonomy names of the post type.
	 * @param string   $post_type  Post type, for formats with a ready-made mapping for it.
	 * @return array[]
	 */
	public static function suggest_fields( $format_id, array $meta, array $taxonomies = array(), $post_type = '' ) {
		$format = BizPro_Job_Feeds_Formats::get( $format_id );
		$ready  = '' !== $post_type ? $format->default_fields_for( $post_type ) : null;
		if ( null !== $ready ) {
			return BizPro_Job_Feeds_Settings::normalize_rows( $ready );
		}
		$rows    = BizPro_Job_Feeds_Settings::normalize_rows( $format->default_fields() );
		$aliases = array(
			'company'         => array( 'company', 'employer', 'organization', 'organisation' ),
			'location'        => array( 'location', 'job_location', 'city_state' ),
			'applyUrl'        => array( 'apply_url', 'applyurl', 'apply_link', 'application_url', 'apply', 'application', 'workday' ),
			'jobtype'         => array( 'job_type', 'jobtype', 'employment_type', 'emp_type', 'type' ),
			'experienceLevel' => array( 'experience_level', 'experience', 'seniority', 'level' ),
			'workplaceTypes'  => array( 'workplace_type', 'workplace', 'remote', 'work_type' ),
		);
		// Taxonomies used by job plugins (WP Job Manager: job_listing_type, job_listing_region).
		$tax_aliases = array(
			'jobtype'         => array( 'job_listing_type', 'job_type', 'job-type', 'jobtype', 'employment_type', 'employment-type' ),
			'location'        => array( 'job_location', 'job-location', 'job_listing_region', 'location', 'region' ),
			'experienceLevel' => array( 'experience_level', 'experience-level', 'job_level', 'seniority' ),
		);
		$enum = array( 'jobtype', 'experienceLevel' );

		foreach ( $rows as $i => $row ) {
			$element   = $row['element'];
			$transform = in_array( $element, $enum, true ) ? 'enum' : ( 'applyUrl' === $element ? 'none' : 'text' );

			$match = isset( $aliases[ $element ] ) ? self::match_meta_key( $aliases[ $element ], $meta ) : null;
			if ( null !== $match ) {
				$rows[ $i ]['source']    = 'meta';
				$rows[ $i ]['key']       = $match;
				$rows[ $i ]['transform'] = $transform;
				continue;
			}
			foreach ( isset( $tax_aliases[ $element ] ) ? $tax_aliases[ $element ] : array() as $taxonomy ) {
				if ( in_array( $taxonomy, $taxonomies, true ) ) {
					$rows[ $i ]['source']    = 'tax';
					$rows[ $i ]['key']       = $taxonomy;
					$rows[ $i ]['transform'] = $transform;
					break;
				}
			}
		}
		return $rows;
	}

	/**
	 * First meta key matching an alias: exact name, then a name ending in
	 * "_alias", then a name containing the alias. Keys with no sample value lose.
	 *
	 * @param string[] $aliases Aliases in order of preference.
	 * @param array    $meta    key => sample.
	 * @return string|null
	 */
	private static function match_meta_key( array $aliases, array $meta ) {
		$keys = array_keys( $meta );
		usort(
			$keys,
			function ( $a, $b ) use ( $meta ) {
				return (int) ( '' === $meta[ $a ] ) - (int) ( '' === $meta[ $b ] );
			}
		);
		foreach ( array( 'exact', 'suffix', 'contains' ) as $mode ) {
			foreach ( $aliases as $alias ) {
				foreach ( $keys as $key ) {
					$lower = strtolower( (string) $key );
					if (
						( 'exact' === $mode && $lower === $alias ) ||
						( 'suffix' === $mode && substr( $lower, -strlen( '_' . $alias ) ) === '_' . $alias ) ||
						( 'contains' === $mode && strlen( $alias ) > 4 && false !== strpos( $lower, $alias ) )
					) {
						return (string) $key;
					}
				}
			}
		}
		return null;
	}

	/* ------------------------------------------------------------------ */
	/* Self-test                                                           */
	/* ------------------------------------------------------------------ */

	/** @param WP_REST_Request $request Request. */
	public static function get_selftest( WP_REST_Request $request ) {
		$feed = self::find( $request );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		$cached = get_transient( 'bizpro_job_feeds_selftest_' . $feed['id'] );
		return rest_ensure_response( is_array( $cached ) ? self::selftest_response( $cached ) : null );
	}

	/** @param WP_REST_Request $request Request. */
	public static function run_selftest( WP_REST_Request $request ) {
		$feed = self::find( $request );
		if ( is_wp_error( $feed ) ) {
			return $feed;
		}
		delete_transient( 'bizpro_job_feeds_selftest_' . $feed['id'] );
		return rest_ensure_response( self::selftest_response( self::selftest( $feed ) ) );
	}

	/**
	 * Request the feed's public URLs from the server itself to confirm they
	 * reach WordPress (some nginx setups serve every *.xml as a static file).
	 *
	 * @param array $feed Feed settings.
	 * @return array url => array( 'ok' => bool|null, 'message' => string )
	 */
	public static function selftest( array $feed ) {
		$key    = 'bizpro_job_feeds_selftest_' . $feed['id'];
		$result = get_transient( $key );
		if ( is_array( $result ) ) {
			return $result;
		}

		$result = array();
		$urls   = array_merge(
			array( BizPro_Job_Feeds_Endpoint::pretty_url( $feed ), BizPro_Job_Feeds_Endpoint::slash_url( $feed ) ),
			BizPro_Job_Feeds_Endpoint::legacy_urls( $feed )
		);

		$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		foreach ( $urls as $url ) {
			if ( strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== $home_host ) {
				$result[ $url ] = array(
					'ok'      => null,
					/* translators: %s: this site's host name. */
					'message' => sprintf( __( 'Not tested: this address is not on %s. Old URLs are matched by path and query, so it works once it points at this site.', 'bizpro-job-feeds' ), $home_host ),
				);
				continue;
			}
			// Only this site's own host is requested (checked above), and
			// wp_safe_remote_get() also refuses other ports and private
			// addresses that are not this site.
			$response = wp_safe_remote_get(
				$url,
				array(
					'timeout'     => 10,
					'redirection' => 0,
					// A request to this site itself, as in core's loopback checks.
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
					'user-agent'  => 'BizPro-Job-Feeds-SelfTest/' . BIZPRO_JOB_FEEDS_VERSION,
				)
			);
			if ( is_wp_error( $response ) ) {
				$result[ $url ] = array(
					'ok'      => null,
					/* translators: %s: error message. */
					'message' => sprintf( __( 'Could not test from the server (%s). Open the link in your browser to check.', 'bizpro-job-feeds' ), $response->get_error_message() ),
				);
				continue;
			}
			$code  = wp_remote_retrieve_response_code( $response );
			$count = wp_remote_retrieve_header( $response, 'x-bizpro-job-feeds-count' );
			if ( 200 === $code && '' !== $count ) {
				$result[ $url ] = array(
					'ok'      => true,
					/* translators: %d: number of jobs. */
					'message' => sprintf( _n( 'Working: %d job.', 'Working: %d jobs.', (int) $count, 'bizpro-job-feeds' ), (int) $count ),
				);
			} elseif ( in_array( $code, array( 301, 302, 303, 307, 308 ), true ) ) {
				$result[ $url ] = array(
					'ok'      => false,
					/* translators: %s: redirect target. */
					'message' => sprintf( __( 'Redirects to %s — another plugin (e.g. WP All Export) is still answering this URL.', 'bizpro-job-feeds' ), wp_remote_retrieve_header( $response, 'location' ) ),
				);
			} else {
				$result[ $url ] = array(
					'ok'      => false,
					/* translators: %d: HTTP status code. */
					'message' => sprintf( __( 'Not working (HTTP %d). The web server may be handling this URL before WordPress sees it.', 'bizpro-job-feeds' ), $code ),
				);
			}
		}

		set_transient( $key, $result, 6 * HOUR_IN_SECONDS );
		return $result;
	}

	/** @param array $result url => result. */
	private static function selftest_response( array $result ) {
		$out = array();
		foreach ( $result as $url => $test ) {
			$out[] = array(
				'url'     => (string) $url,
				'ok'      => $test['ok'],
				'message' => $test['message'],
			);
		}
		return $out;
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	/**
	 * @param WP_REST_Request $request Request with an id route param.
	 * @return array|WP_Error
	 */
	private static function find( WP_REST_Request $request ) {
		$feed = BizPro_Job_Feeds_Settings::get( sanitize_key( (string) $request['id'] ) );
		if ( ! $feed ) {
			return new WP_Error( 'bizpro_job_feeds_not_found', __( 'That feed no longer exists.', 'bizpro-job-feeds' ), array( 'status' => 404 ) );
		}
		return $feed;
	}

	/**
	 * Raw feed values from the request body. Sanitized by BizPro_Job_Feeds_Settings::sanitize().
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array
	 */
	private static function input_feed( WP_REST_Request $request ) {
		$feed = $request->get_param( 'feed' );
		if ( ! is_array( $feed ) ) {
			return array();
		}
		unset( $feed['id'] );
		foreach ( array( 'fields', 'filters' ) as $list ) {
			if ( isset( $feed[ $list ] ) ) {
				$feed[ $list ] = is_array( $feed[ $list ] ) ? array_values( $feed[ $list ] ) : array();
			}
		}
		return $feed;
	}

	/** @param array $feed Feed. @return array|null */
	private static function build_info( array $feed ) {
		$build = get_option( 'bizpro_job_feeds_last_build_' . $feed['id'], array() );
		return $build ? array(
			'count' => (int) $build['count'],
			'built' => (int) $build['built'],
		) : null;
	}

	/**
	 * Feed settings plus everything the editor shows about it.
	 *
	 * @param array $feed Feed.
	 * @return array
	 */
	private static function feed_response( array $feed ) {
		$static = null;
		$path   = BizPro_Job_Feeds_Cache::static_path( $feed );
		if ( '' !== $path ) {
			$static = array(
				'url'     => BizPro_Job_Feeds_Cache::static_url( $feed ),
				'written' => file_exists( $path ) ? (int) filemtime( $path ) : null,
			);
		}

		return array(
			'feed'   => $feed,
			'status' => array(
				'url'      => BizPro_Job_Feeds_Endpoint::pretty_url( $feed ),
				'slashUrl' => BizPro_Job_Feeds_Endpoint::slash_url( $feed ),
				'plainUrl' => BizPro_Job_Feeds_Endpoint::plain_url( $feed ),
				'build'    => self::build_info( $feed ),
				'log'      => array_slice( BizPro_Job_Feeds_Endpoint::fetch_log( $feed ), 0, 10 ),
				'static'   => $static,
			),
		);
	}

	/** @param array[] $issues Format validation issues. */
	private static function issues_response( array $issues ) {
		$out = array();
		foreach ( array_slice( $issues, 0, 100 ) as $issue ) {
			$out[] = array(
				'level'   => $issue['level'],
				'message' => $issue['message'],
				'postId'  => (int) $issue['post_id'],
				'title'   => $issue['post_id'] ? get_the_title( $issue['post_id'] ) : '',
				'editUrl' => $issue['post_id'] ? (string) get_edit_post_link( $issue['post_id'], 'raw' ) : '',
			);
		}
		return $out;
	}
}
