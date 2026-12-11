<?php
/**
 * Block editor sidebar for Built-in Jobs: a "Job details" panel per field
 * group (src/editor.js, built to build/editor.*). The fields are saved as
 * post meta through the post's REST "meta" field (see BizPro_Job_Feeds_Job_Fields).
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the "Job details" sidebar into the block editor for Built-in Jobs.
 */
class BizPro_Job_Feeds_Job_Editor {

	const HANDLE = 'bizpro-job-feeds-job-editor';

	/** Hook into the block editor. */
	public static function init() {
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Whether the current screen is the block editor for a built-in job.
	 *
	 * @return bool
	 */
	private static function is_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen
			&& 'post' === $screen->base
			&& BizPro_Job_Feeds_Jobs::POST_TYPE === $screen->post_type
			&& method_exists( $screen, 'is_block_editor' )
			&& $screen->is_block_editor();
	}

	/** Enqueue the sidebar script, its styles and the field definitions. */
	public static function assets() {
		if ( ! BizPro_Job_Feeds_Jobs::enabled() || ! self::is_screen() ) {
			return;
		}
		$asset_file = BIZPRO_JOB_FEEDS_DIR . 'build/editor.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return; // Not built: the job still saves, just without the panels.
		}
		$asset = require $asset_file;

		wp_enqueue_script( self::HANDLE, BIZPRO_JOB_FEEDS_URL . 'build/editor.js', $asset['dependencies'], $asset['version'], true );
		wp_set_script_translations( self::HANDLE, 'bizpro-job-feeds', BIZPRO_JOB_FEEDS_DIR . 'languages' );
		wp_add_inline_script(
			self::HANDLE,
			'window.bizproJobFeedsJobEditor = ' . wp_json_encode( BizPro_Job_Feeds_Job_Fields::editor_config(), JSON_HEX_TAG | JSON_HEX_AMP ) . ';',
			'before'
		);

		if ( file_exists( BIZPRO_JOB_FEEDS_DIR . 'build/editor.css' ) ) {
			wp_enqueue_style( self::HANDLE, BIZPRO_JOB_FEEDS_URL . 'build/editor.css', array( 'wp-components' ), $asset['version'] );
			if ( file_exists( BIZPRO_JOB_FEEDS_DIR . 'build/editor-rtl.css' ) ) {
				wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
			}
		}
	}
}
