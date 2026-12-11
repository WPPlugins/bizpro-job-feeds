<?php
/**
 * Built-in Jobs: an optional, ready-made job post type for sites that do not
 * already have one. Turned on from the Settings screen.
 *
 * Turning it off only stops registering the post type: jobs stay in the
 * database and come back when it is turned on again.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Jobs {

	const POST_TYPE = 'bizpro_job_feeds_job';

	/** Daily event that drops expired jobs from cached feeds and static copies. */
	const DAILY_HOOK = 'bizpro_job_feeds_jobs_daily';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'init', array( __CLASS__, 'schedule' ), 20 );
		add_action( self::DAILY_HOOK, array( __CLASS__, 'daily' ) );
		add_filter( 'bizpro_job_feeds_feed_query_args', array( 'BizPro_Job_Feeds_Job_Fields', 'exclude_expired' ), 10, 2 );
	}

	/** @return bool Whether Built-in Jobs is turned on. */
	public static function enabled() {
		return (bool) BizPro_Job_Feeds_Options::get( 'jobs_enabled' );
	}

	/** @return bool Whether jobs have public pages and an archive. */
	public static function is_public() {
		return (bool) BizPro_Job_Feeds_Options::get( 'jobs_public' );
	}

	/** @return string URL slug for job pages and the archive. */
	public static function slug() {
		$slug = (string) BizPro_Job_Feeds_Options::get( 'jobs_slug' );
		return '' !== $slug ? $slug : 'jobs';
	}

	/** Register the post type when Built-in Jobs is turned on. */
	public static function register() {
		if ( ! self::enabled() || post_type_exists( self::POST_TYPE ) ) {
			return;
		}
		$public = self::is_public();

		$args = array(
			'labels'                => self::labels(),
			'description'           => __( 'Job openings, published to job boards by BizPro Job Feeds.', 'bizpro-job-feeds' ),
			'public'                => $public,
			'publicly_queryable'    => $public,
			'exclude_from_search'   => ! $public,
			'show_in_nav_menus'     => $public,
			'show_ui'               => true,
			'show_in_menu'          => true,
			'show_in_admin_bar'     => true,
			'show_in_rest'          => true,
			'rest_base'             => 'bizpro-job-feeds-jobs',
			'rest_controller_class' => 'BizPro_Job_Feeds_Jobs_REST_Controller',
			'menu_position'         => 26,
			'menu_icon'             => 'dashicons-portfolio',
			'capability_type'       => 'post',
			'map_meta_cap'          => true,
			'hierarchical'          => false,
			'supports'              => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'custom-fields' ),
			'has_archive'           => $public ? self::slug() : false,
			'rewrite'               => $public ? array(
				'slug'                  => self::slug(),
				'with_front'            => false,
				'feeds'                 => false,
			) : false,
			'query_var'             => $public,
		);

		/**
		 * Filter the arguments used to register the Built-in Jobs post type.
		 *
		 * @param array $args register_post_type() arguments.
		 */
		register_post_type( self::POST_TYPE, apply_filters( 'bizpro_job_feeds_job_post_type_args', $args ) );
		BizPro_Job_Feeds_Job_Fields::register();
	}

	/**
	 * Keep the daily refresh scheduled only while Built-in Jobs is on. Feeds
	 * also refresh on their own when requested; this covers static copies
	 * that job boards read directly.
	 */
	public static function schedule() {
		$next = wp_next_scheduled( self::DAILY_HOOK );
		if ( self::enabled() && ! $next ) {
			$midnight = new DateTimeImmutable( 'tomorrow', wp_timezone() );
			wp_schedule_event( $midnight->getTimestamp() + 5 * MINUTE_IN_SECONDS, 'daily', self::DAILY_HOOK );
		} elseif ( ! self::enabled() && $next ) {
			wp_clear_scheduled_hook( self::DAILY_HOOK );
		}
	}

	/** Rebuild every feed that reads Built-in Jobs. */
	public static function daily() {
		foreach ( BizPro_Job_Feeds_Settings::all() as $feed ) {
			if ( self::POST_TYPE === $feed['post_type'] ) {
				BizPro_Job_Feeds_Cache::rebuild( $feed );
			}
		}
	}

	/** @return string[] Post type labels. */
	private static function labels() {
		return array(
			'name'                     => _x( 'Jobs', 'post type general name', 'bizpro-job-feeds' ),
			'singular_name'            => _x( 'Job', 'post type singular name', 'bizpro-job-feeds' ),
			'menu_name'                => _x( 'Jobs', 'admin menu', 'bizpro-job-feeds' ),
			'name_admin_bar'           => _x( 'Job', 'add new on admin bar', 'bizpro-job-feeds' ),
			'add_new'                  => __( 'Add New Job', 'bizpro-job-feeds' ),
			'add_new_item'             => __( 'Add New Job', 'bizpro-job-feeds' ),
			'new_item'                 => __( 'New Job', 'bizpro-job-feeds' ),
			'edit_item'                => __( 'Edit Job', 'bizpro-job-feeds' ),
			'view_item'                => __( 'View Job', 'bizpro-job-feeds' ),
			'view_items'               => __( 'View Jobs', 'bizpro-job-feeds' ),
			'all_items'                => __( 'All Jobs', 'bizpro-job-feeds' ),
			'search_items'             => __( 'Search Jobs', 'bizpro-job-feeds' ),
			'not_found'                => __( 'No jobs found.', 'bizpro-job-feeds' ),
			'not_found_in_trash'       => __( 'No jobs found in Trash.', 'bizpro-job-feeds' ),
			'archives'                 => __( 'Job Archives', 'bizpro-job-feeds' ),
			'attributes'               => __( 'Job Attributes', 'bizpro-job-feeds' ),
			'insert_into_item'         => __( 'Insert into job', 'bizpro-job-feeds' ),
			'uploaded_to_this_item'    => __( 'Uploaded to this job', 'bizpro-job-feeds' ),
			'featured_image'           => __( 'Job image', 'bizpro-job-feeds' ),
			'set_featured_image'       => __( 'Set job image', 'bizpro-job-feeds' ),
			'remove_featured_image'    => __( 'Remove job image', 'bizpro-job-feeds' ),
			'use_featured_image'       => __( 'Use as job image', 'bizpro-job-feeds' ),
			'filter_items_list'        => __( 'Filter jobs list', 'bizpro-job-feeds' ),
			'items_list_navigation'    => __( 'Jobs list navigation', 'bizpro-job-feeds' ),
			'items_list'               => __( 'Jobs list', 'bizpro-job-feeds' ),
			'item_published'           => __( 'Job published.', 'bizpro-job-feeds' ),
			'item_published_privately' => __( 'Job published privately.', 'bizpro-job-feeds' ),
			'item_reverted_to_draft'   => __( 'Job reverted to draft.', 'bizpro-job-feeds' ),
			'item_scheduled'           => __( 'Job scheduled.', 'bizpro-job-feeds' ),
			'item_updated'             => __( 'Job updated.', 'bizpro-job-feeds' ),
			'item_link'                => __( 'Job Link', 'bizpro-job-feeds' ),
			'item_link_description'    => __( 'A link to a job.', 'bizpro-job-feeds' ),
		);
	}

	/**
	 * Links shown on the Settings screen. Built from the saved options, not
	 * the registered post type, so they are right straight after a save.
	 *
	 * @return array
	 */
	public static function links() {
		if ( ! self::enabled() ) {
			return array();
		}
		return array(
			'manage'  => admin_url( 'edit.php?post_type=' . self::POST_TYPE ),
			'add'     => admin_url( 'post-new.php?post_type=' . self::POST_TYPE ),
			'archive' => self::is_public() ? home_url( user_trailingslashit( self::slug() ) ) : '',
		);
	}
}
