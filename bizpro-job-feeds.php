<?php
/**
 * Plugin Name: BizPro Job Feeds
 * Plugin URI:  https://slistudios.com/apps/bizpro-job-feeds/
 * Description: Always-fresh XML job feeds for LinkedIn, built live from your jobs. No cron jobs or scheduled exports. Works with any job post type.
 * Version:     3.0.0
 * Author:      BIZPROWEB
 * Author URI:  https://bizproweb.net
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bizpro-job-feeds
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 6.6
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

define( 'BIZPRO_JOB_FEEDS_VERSION', '3.0.0' );
define( 'BIZPRO_JOB_FEEDS_FILE', __FILE__ );
define( 'BIZPRO_JOB_FEEDS_DIR', plugin_dir_path( __FILE__ ) );
define( 'BIZPRO_JOB_FEEDS_URL', plugin_dir_url( __FILE__ ) );

require_once BIZPRO_JOB_FEEDS_DIR . 'includes/formats/class-bizpro-job-feeds-format.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/formats/class-bizpro-job-feeds-format-linkedin.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-formats.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-options.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-settings.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-jobs.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-job-fields.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-jobs-rest-controller.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-sources.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-filters.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-builder.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-cache.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-endpoint.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-rest.php';
require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-plugin.php';

if ( is_admin() ) {
	require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-admin.php';
	require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-job-editor.php';
	require_once BIZPRO_JOB_FEEDS_DIR . 'includes/class-bizpro-job-feeds-job-metabox.php';
}

register_activation_hook( __FILE__, array( 'BizPro_Job_Feeds_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'BizPro_Job_Feeds_Plugin', 'deactivate' ) );

BizPro_Job_Feeds_Plugin::instance();
