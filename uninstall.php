<?php
/**
 * Remove all plugin data when the plugin is deleted from the Plugins screen,
 * including the static feed copies in the plugin's own uploads/bizpro-job-feeds/
 * folder. Nothing outside that folder is touched, and nothing is removed when
 * "Delete data when BizPro Job Feeds is deleted" is turned off on the Settings screen.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

// The Settings screen can keep everything for a later reinstall.
$bizpro_job_feeds_options = get_option( 'bizpro_job_feeds_options', array() );
if ( is_array( $bizpro_job_feeds_options ) && isset( $bizpro_job_feeds_options['delete_data'] ) && ! $bizpro_job_feeds_options['delete_data'] ) {
	return;
}

// Read before the options go: on sites upgraded from the previous version the
// static copies live in that version's folder.
$bizpro_job_feeds_folder = sanitize_file_name( (string) get_option( 'bizpro_job_feeds_static_dir', '' ) );

$bizpro_job_feeds_feeds = get_option( 'bizpro_job_feeds_feeds', array() );
if ( is_array( $bizpro_job_feeds_feeds ) ) {
	foreach ( array_keys( $bizpro_job_feeds_feeds ) as $bizpro_job_feeds_id ) {
		delete_option( 'bizpro_job_feeds_last_build_' . $bizpro_job_feeds_id );
		delete_option( 'bizpro_job_feeds_fetch_log_' . $bizpro_job_feeds_id );
		delete_transient( 'bizpro_job_feeds_selftest_' . $bizpro_job_feeds_id );
	}
}
wp_clear_scheduled_hook( 'bizpro_job_feeds_jobs_daily' );
delete_option( 'bizpro_job_feeds_feeds' );
delete_option( 'bizpro_job_feeds_options' );
delete_option( 'bizpro_job_feeds_flush_rewrites' );
delete_option( 'bizpro_job_feeds_db_version' );
delete_option( 'bizpro_job_feeds_migrated' );
delete_option( 'bizpro_job_feeds_old_static_copies' );
delete_option( 'bizpro_job_feeds_static_dir' );
delete_option( 'bizpro_job_feeds_previous_plugin' );
delete_option( 'bizpro_job_feeds_renamed' );

// Cached feed XML.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_bizpro\\_job\\_feeds\\_xml\\_%' OR option_name LIKE '\\_transient\\_timeout\\_bizpro\\_job\\_feeds\\_xml\\_%'" );

// Static feed copies: only the plugin's own folder, and only the files it writes there.
$bizpro_job_feeds_uploads = wp_upload_dir( null, false );
$bizpro_job_feeds_dir     = trailingslashit( $bizpro_job_feeds_uploads['basedir'] ) . ( '' !== $bizpro_job_feeds_folder ? $bizpro_job_feeds_folder : 'bizpro-job-feeds' );
if ( is_dir( $bizpro_job_feeds_dir ) ) {
	foreach ( (array) scandir( $bizpro_job_feeds_dir ) as $bizpro_job_feeds_file ) {
		if ( preg_match( '/\.(xml|tmp)$/i', (string) $bizpro_job_feeds_file ) || 'index.html' === $bizpro_job_feeds_file ) {
			wp_delete_file( $bizpro_job_feeds_dir . '/' . $bizpro_job_feeds_file );
		}
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( 'direct' === get_filesystem_method() && WP_Filesystem() ) {
		global $wp_filesystem;
		$wp_filesystem->rmdir( $bizpro_job_feeds_dir ); // Only removed when empty.
	}
}
