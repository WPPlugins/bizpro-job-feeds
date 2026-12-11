<?php
/**
 * Admin screen: registers the menu and mounts the React app (src/, built to build/).
 * All reads and writes go through BizPro_Job_Feeds_Rest.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Admin {

	const SLUG   = 'bizpro-job-feeds';
	const CAP    = 'manage_options';
	const HANDLE = 'bizpro-job-feeds-admin';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( BIZPRO_JOB_FEEDS_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'migration_notice' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
	}

	/** Suggested text for the site's privacy policy (Settings > Privacy). */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'BizPro Job Feeds', 'bizpro-job-feeds' ),
			'<p>' . esc_html__( 'When a job board or anyone else requests one of this site\'s job feeds, the time of the request and the name of the requesting software (its user agent) are recorded, for the last 20 requests per feed. This shows site administrators that job boards are reading the feeds. IP addresses are not stored, and nothing is sent to other servers.', 'bizpro-job-feeds' ) . '</p>'
		);
	}

	/**
	 * After moving data over from this plugin's previous version, point out
	 * that its (deactivated) files can be deleted. Shown until they are.
	 */
	private static function previous_version_notice() {
		$plugin = (string) get_option( 'bizpro_job_feeds_previous_plugin', '' );
		if ( '' === $plugin ) {
			return;
		}
		$file = WP_PLUGIN_DIR . '/' . $plugin;
		if ( 0 !== validate_file( $plugin ) || ! file_exists( $file ) ) {
			// Deleted: its "keep data" guard has done its job.
			delete_option( 'bizpro_job_feeds_previous_plugin' );
			delete_option( BizPro_Job_Feeds_Plugin::PREVIOUS_PREFIX . 'options' );
			return;
		}
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$data = get_plugin_data( $file, false, false );
		$name = ! empty( $data['Name'] ) ? $data['Name'] : $plugin;
		if ( '' !== BizPro_Job_Feeds_Plugin::previous_version_network_active() ) {
			echo '<div class="notice notice-warning"><p>';
			printf(
				/* translators: %s: name of the previous plugin version. */
				esc_html__( '"%1$s" is network-active, so it keeps serving this site\'s feeds for now and nothing has been moved yet. Once BizPro Job Feeds is active on every site that uses it, network-deactivate "%1$s": each site then moves its feeds, settings and jobs over on its next visit, and feed addresses do not change.', 'bizpro-job-feeds' ),
				esc_html( $name )
			);
			echo '</p></div>';
			return;
		}
		echo '<div class="notice notice-info"><p>';
		printf(
			/* translators: 1: name of the previous plugin version, 2: link to the Plugins screen. */
			esc_html__( 'BizPro Job Feeds has taken over from "%1$s": your feeds, settings and jobs were moved, and feed addresses have not changed. "%1$s" is deactivated and can now be deleted on the %2$s screen; deleting it keeps your data.', 'bizpro-job-feeds' ),
			esc_html( $name ),
			'<a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Plugins', 'bizpro-job-feeds' ) . '</a>'
		);
		echo '</p></div>';
	}

	/**
	 * After importing from "Job Board Feeds", remind admins to remove the old
	 * plugin. Only on the Dashboard and Plugins screens (where it is removed),
	 * and only while the old plugin is still active. The app shows its own banner.
	 */
	public static function migration_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		self::previous_version_notice();
		if ( ! class_exists( 'JBF_Plugin' ) ) {
			return;
		}
		$migrated = get_option( 'bizpro_job_feeds_migrated' );
		echo '<div class="notice notice-warning"><p>';
		if ( is_array( $migrated ) ) {
			printf(
				/* translators: %d: number of feeds. */
				esc_html( _n( 'BizPro Job Feeds imported %d feed from Job Board Feeds, its earlier name. Your feed addresses have not changed.', 'BizPro Job Feeds imported %d feeds from Job Board Feeds, its earlier name. Your feed addresses have not changed.', (int) $migrated['feeds'], 'bizpro-job-feeds' ) ),
				(int) $migrated['feeds']
			);
			echo ' ';
		}
		printf(
			/* translators: %s: link to the Plugins screen. */
			esc_html__( 'To finish, deactivate and delete the old "Job Board Feeds" plugin on the %s screen.', 'bizpro-job-feeds' ),
			'<a href="' . esc_url( admin_url( 'plugins.php' ) ) . '">' . esc_html__( 'Plugins', 'bizpro-job-feeds' ) . '</a>'
		);
		echo '</p></div>';
	}

	public static function menu() {
		add_menu_page(
			__( 'BizPro Job Feeds', 'bizpro-job-feeds' ),
			/* translators: Short dashboard menu label for the plugin. */
			__( 'Job Feeds', 'bizpro-job-feeds' ),
			self::CAP,
			self::SLUG,
			array( __CLASS__, 'render' ),
			self::menu_icon(),
			81
		);

		// Both entries open the same app; the Settings entry adds ?view=settings.
		add_submenu_page( self::SLUG, __( 'BizPro Job Feeds', 'bizpro-job-feeds' ), __( 'Feeds', 'bizpro-job-feeds' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
		add_submenu_page( self::SLUG, __( 'BizPro Job Feeds Settings', 'bizpro-job-feeds' ), __( 'Settings', 'bizpro-job-feeds' ), self::CAP, self::settings_menu_slug() );
		add_filter( 'submenu_file', array( __CLASS__, 'submenu_file' ) );
	}

	/**
	 * The "JF" mark as a menu icon. WordPress recolours data-URI SVG
	 * icons to match the admin colour scheme. Drawn from the brand mark
	 * (bizpro-jobfeeds-black.svg in the repository's assets folder).
	 *
	 * @return string
	 */
	private static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 136.38 177.44"><g fill="black">'
			. '<path d="M58.66,35.19h-29.33v87.46c0,14.04-11.42,25.46-25.46,25.46H0v29.33h3.87c30.21,0,54.79-24.58,54.79-54.79v-2.4h25.03c9.66,0,17.5-7.83,17.5-17.5v-11.83h-42.53v-5.87h42.53v-29.32h-42.53V35.19Z"/>'
			. '<path d="M58.66,0h-18.77c-5.83,0-10.56,4.73-10.56,10.56v15.84h29.33V0Z"/>'
			. '<path d="M109.98,55.73v29.32h8.9c9.67,0,17.5-7.83,17.5-17.49v-11.83H109.98Z"/>'
			. '</g></svg>';
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- add_menu_page() needs a base64 data URI for SVG icons.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/** @return string Menu slug of the Settings entry: a link into the app. */
	private static function settings_menu_slug() {
		return 'admin.php?page=' . self::SLUG . '&view=settings';
	}

	/**
	 * Highlight the Settings entry, not Feeds, when the app opens on Settings.
	 *
	 * @param string|null $submenu_file Current submenu entry.
	 * @return string|null
	 */
	public static function submenu_file( $submenu_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the highlighted menu entry.
		if ( self::is_screen() && isset( $_GET['view'] ) && 'settings' === sanitize_key( wp_unslash( $_GET['view'] ) ) ) {
			return self::settings_menu_slug();
		}
		return $submenu_file;
	}

	/** @param string[] $links Plugin row links. */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'bizpro-job-feeds' ) . '</a>' );
		return $links;
	}

	/**
	 * @param string $view Optional app view, e.g. "settings".
	 * @return string Admin URL of the app.
	 */
	public static function page_url( $view = '' ) {
		$args = array( 'page' => self::SLUG );
		if ( '' !== $view ) {
			$args['view'] = $view;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/** @return bool Whether the current screen is the app. */
	private static function is_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && 'toplevel_page_' . self::SLUG === $screen->id;
	}

	/** @param string $classes Body classes. */
	public static function body_class( $classes ) {
		return self::is_screen() ? $classes . ' bizpro-job-feeds-screen' : $classes;
	}

	/** @param string $hook Current admin page. */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
			return;
		}
		$asset_file = BIZPRO_JOB_FEEDS_DIR . 'build/index.asset.php';
		if ( ! file_exists( $asset_file ) ) {
			return; // render() explains that the app has not been built.
		}
		$asset = require $asset_file;

		wp_enqueue_script( self::HANDLE, BIZPRO_JOB_FEEDS_URL . 'build/index.js', $asset['dependencies'], $asset['version'], true );
		wp_enqueue_style( self::HANDLE, BIZPRO_JOB_FEEDS_URL . 'build/index.css', array(), $asset['version'] );
		wp_style_add_data( self::HANDLE, 'rtl', 'replace' );
		wp_set_script_translations( self::HANDLE, 'bizpro-job-feeds', BIZPRO_JOB_FEEDS_DIR . 'languages' );

		wp_add_inline_script(
			self::HANDLE,
			'window.bizproJobFeedsAdmin = ' . wp_json_encode(
				array(
					'pageUrl'    => self::page_url(),
					'vendorLogo' => BIZPRO_JOB_FEEDS_URL . 'assets/img/bizproweb-logo.svg',
					'bootstrap'  => BizPro_Job_Feeds_Rest::bootstrap_data(),
				),
				JSON_HEX_TAG | JSON_HEX_AMP
			) . ';',
			'before'
		);
	}

	/** App root. */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		if ( ! file_exists( BIZPRO_JOB_FEEDS_DIR . 'build/index.asset.php' ) ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'BizPro Job Feeds', 'bizpro-job-feeds' ) . '</h1><div class="notice notice-error"><p>';
			esc_html_e( 'The admin app is missing its build files. Reinstall the plugin, or run "npm run build" in the plugin folder if you are developing it.', 'bizpro-job-feeds' );
			echo '</p></div></div>';
			return;
		}
		echo '<div id="bizpro-job-feeds-app" class="jr-root"><noscript>' . esc_html__( 'BizPro Job Feeds needs JavaScript to show its settings.', 'bizpro-job-feeds' ) . '</noscript></div>';
	}
}
