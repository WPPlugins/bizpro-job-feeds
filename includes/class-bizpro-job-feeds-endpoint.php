<?php
/**
 * Public feed URLs.
 *
 * - Pretty URL:   /feeds/{slug}.xml   (and /feeds/{slug}/)
 * - Always works: /?bizpro_job_feeds_feed={slug}
 * - Legacy URLs:  answer at an old feed address (e.g. a WP All Export
 *                 "File URL") so the job board's settings never need to change.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Endpoint {

	const QUERY_VAR = 'bizpro_job_feeds_feed';

	/**
	 * Query var of this plugin's earlier name, "Job Board Feeds" (same plugin,
	 * same author). Only registered on sites that moved over from it, so job
	 * boards still reading ?jbf_feed= links keep working; never on new sites.
	 */
	const LEGACY_QUERY_VAR = 'jbf_feed';
	const LOG_SIZE  = 20;

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite_rules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'parse_request', array( __CLASS__, 'maybe_serve' ), 0 );
		add_action( 'wp_loaded', array( __CLASS__, 'maybe_serve_legacy' ), 0 );
		add_filter( 'redirect_canonical', array( __CLASS__, 'no_canonical_redirect' ), 10, 2 );
	}

	/** URL prefix for pretty feed URLs. */
	public static function base() {
		return trim( (string) apply_filters( 'bizpro_job_feeds_url_base', 'feeds' ), '/' );
	}

	public static function add_rewrite_rules() {
		if ( BizPro_Job_Feeds_Plugin::waiting_for_previous_version() ) {
			return; // Same addresses as the previous version, which still serves them here.
		}
		$base = preg_quote( self::base(), '/' );
		add_rewrite_rule( '^' . $base . '/([a-z0-9-]+)\.xml$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
		add_rewrite_rule( '^' . $base . '/([a-z0-9-]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
	}

	/** @param string[] $vars Query vars. */
	public static function query_vars( $vars ) {
		return array_merge( $vars, self::own_query_vars() );
	}

	/**
	 * Query vars that request a feed on this site.
	 *
	 * @return string[]
	 */
	private static function own_query_vars() {
		$vars = array( self::QUERY_VAR );
		if ( false !== get_option( 'bizpro_job_feeds_migrated', false ) ) {
			$vars[] = self::LEGACY_QUERY_VAR;
		}
		// The previous version's ?jobrelay_feed= backup address, on sites that moved over from it.
		if ( false !== get_option( BizPro_Job_Feeds_Plugin::RENAMED_OPTION, false ) ) {
			$vars[] = BizPro_Job_Feeds_Plugin::PREVIOUS_QUERY_VAR;
		}
		return $vars;
	}

	/**
	 * Stop WordPress adding a trailing slash to /feeds/slug.xml.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $requested Requested URL.
	 */
	public static function no_canonical_redirect( $redirect, $requested ) {
		foreach ( self::own_query_vars() as $var ) {
			if ( get_query_var( $var ) ) {
				return false;
			}
		}
		return $redirect;
	}

	/** @return string Pretty URL ending in .xml. */
	public static function pretty_url( array $feed ) {
		return self::add_key( home_url( '/' . self::base() . '/' . $feed['slug'] . '.xml' ), $feed );
	}

	/** @return string Pretty URL without the .xml extension. */
	public static function slash_url( array $feed ) {
		return self::add_key( home_url( '/' . self::base() . '/' . $feed['slug'] . '/' ), $feed );
	}

	/** @return string URL that works even if rewrite rules are broken. */
	public static function plain_url( array $feed ) {
		return self::add_key( add_query_arg( self::QUERY_VAR, $feed['slug'], home_url( '/' ) ), $feed );
	}

	/**
	 * Old addresses the feed also answers at. None while the feed has an
	 * access key: a job board reading an old address cannot send the key, so
	 * answering there would make the key pointless.
	 *
	 * @param array $feed Feed settings.
	 * @return string[]
	 */
	public static function legacy_urls( array $feed ) {
		if ( '' !== $feed['access_key'] || '' === $feed['legacy_urls'] ) {
			return array();
		}
		return array_values( array_filter( preg_split( '/\R/', $feed['legacy_urls'] ) ) );
	}

	/** Append the access key when one is set. */
	private static function add_key( $url, array $feed ) {
		return '' !== $feed['access_key'] ? add_query_arg( 'key', $feed['access_key'], $url ) : $url;
	}

	/** @param WP $wp Current request. */
	public static function maybe_serve( $wp ) {
		$requested = '';
		foreach ( self::own_query_vars() as $var ) {
			if ( ! empty( $wp->query_vars[ $var ] ) && is_string( $wp->query_vars[ $var ] ) ) {
				$requested = $wp->query_vars[ $var ];
				break;
			}
		}
		if ( '' === $requested ) {
			return;
		}
		$feed = BizPro_Job_Feeds_Settings::find_by_slug( sanitize_title( $requested ) );
		if ( ! $feed ) {
			$wp->query_vars = array( 'error' => '404' ); // Show the theme's normal 404 page.
			return;
		}

		if ( '' !== $feed['access_key'] ) {
			$given = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! hash_equals( $feed['access_key'], $given ) ) {
				status_header( 403 );
				nocache_headers();
				header( 'Content-Type: text/plain; charset=UTF-8' );
				header( 'X-Content-Type-Options: nosniff' );
				echo esc_html__( 'Invalid or missing feed key.', 'bizpro-job-feeds' );
				exit;
			}
		}

		self::serve( $feed, 'url' );
	}

	/** Answer at old feed URLs the admin listed, e.g. WP All Export's export URL with ?export_id=6&action=get_data */
	public static function maybe_serve_legacy() {
		if ( empty( $_SERVER['REQUEST_URI'] ) || is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		$request_path = (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		foreach ( BizPro_Job_Feeds_Settings::all() as $feed ) {
			foreach ( self::legacy_urls( $feed ) as $legacy ) {
				if ( self::request_matches( $legacy, $request_path ) ) {
					self::serve( $feed, 'legacy' );
				}
			}
		}
	}

	/**
	 * Whether the current request is the legacy URL: same path, and every
	 * query parameter of the legacy URL present with the same value.
	 *
	 * @param string $legacy       Legacy URL.
	 * @param string $request_path Current request path.
	 * @return bool
	 */
	public static function request_matches( $legacy, $request_path ) {
		$parts = wp_parse_url( trim( $legacy ) );
		if ( empty( $parts['query'] ) ) {
			return false; // Without query parameters we could hijack a real page.
		}
		$legacy_path = isset( $parts['path'] ) ? $parts['path'] : '/';
		if ( self::is_protected_url( $legacy ) ) {
			return false;
		}
		if ( untrailingslashit( $legacy_path ) !== untrailingslashit( $request_path ) ) {
			return false;
		}
		wp_parse_str( $parts['query'], $wanted );
		foreach ( $wanted as $name => $value ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! isset( $_GET[ $name ] ) || ! is_string( $_GET[ $name ] ) || sanitize_text_field( (string) $value ) !== sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether an old feed address points at a WordPress entry point, by path
	 * or by the ?rest_route= query that reaches the REST API from any page.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public static function is_protected_url( $url ) {
		$parts = wp_parse_url( trim( (string) $url ) );
		if ( false === $parts ) {
			return true;
		}
		if ( self::is_protected_path( isset( $parts['path'] ) ? $parts['path'] : '/' ) ) {
			return true;
		}
		if ( ! empty( $parts['query'] ) ) {
			wp_parse_str( $parts['query'], $query );
			if ( isset( $query['rest_route'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Paths an old feed address may never take over: sign-in, the dashboard,
	 * the REST API and other WordPress entry points.
	 *
	 * @param string $path URL path.
	 * @return bool
	 */
	public static function is_protected_path( $path ) {
		$path = strtolower( rawurldecode( (string) $path ) );
		// Normalise the forms web servers treat as the same file: repeated
		// slashes, "/./" segments and a trailing slash ("/wp-login.php/").
		$path = preg_replace( '#/+#', '/', '/' . $path );
		$path = preg_replace( '#/(\./)+#', '/', $path . '/' );
		$path = '/' . trim( $path, '/' );

		// Compare from the site's own path, so subdirectory installs are covered too.
		$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home = '/' . trim( strtolower( $home ), '/' );
		if ( '/' !== $home && 0 === strpos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) );
		}

		// "/index.php/wp-json/..." reaches the REST API through PATH_INFO.
		if ( 0 === strpos( $path, '/index.php/' ) ) {
			$path = substr( $path, strlen( '/index.php' ) );
		}

		$rest = '/' . trim( strtolower( rest_get_url_prefix() ), '/' );
		if ( $path === $rest || 0 === strpos( $path, $rest . '/' ) || 0 === strpos( $path, '/wp-admin' ) ) {
			return true;
		}
		$files = array( 'wp-login.php', 'xmlrpc.php', 'wp-cron.php', 'wp-signup.php', 'wp-activate.php', 'wp-comments-post.php', 'wp-trackback.php', 'wp-mail.php' );
		return in_array( ltrim( $path, '/' ), $files, true );
	}

	/**
	 * Send the feed and stop.
	 *
	 * @param array  $feed Feed settings.
	 * @param string $via  How it was requested (for the fetch log).
	 */
	public static function serve( array $feed, $via ) {
		// Ask page-cache plugins (Hummingbird, WP Rocket, W3TC, LiteSpeed...) not to cache the feed.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard page-cache constant.
		}

		$data = BizPro_Job_Feeds_Cache::get( $feed );
		self::log_fetch( $feed, $via, $data['cached'] );

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, follow' );
		// A feed with an access key must not be kept by shared caches or proxies.
		header( '' !== $feed['access_key'] ? 'Cache-Control: private, no-store, max-age=0' : 'Cache-Control: no-cache, must-revalidate, max-age=0' );
		header( 'Last-Modified: ' . gmdate( 'D, d M Y H:i:s', $data['built'] ) . ' GMT' );
		header( 'X-BizPro-Job-Feeds-Count: ' . (int) $data['count'] );

		if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'HEAD' === $_SERVER['REQUEST_METHOD'] ) {
			exit;
		}
		echo $data['xml']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XML built with XMLWriter.
		exit;
	}

	/**
	 * Remember recent fetches so the admin screen can show that the job board
	 * is actually reading the feed. No IP addresses are stored.
	 *
	 * @param array  $feed   Feed settings.
	 * @param string $via    Request type.
	 * @param bool   $cached Served from cache.
	 */
	private static function log_fetch( array $feed, $via, $cached ) {
		$agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$agent = substr( $agent, 0, 200 );
		if ( 0 === strpos( $agent, 'BizPro-Job-Feeds-SelfTest/' ) ) {
			return;
		}
		$name  = 'bizpro_job_feeds_fetch_log_' . $feed['id'];
		$log   = get_option( $name, array() );
		$log   = is_array( $log ) ? $log : array();

		// Avoid a database write on every hit: once a minute per client, and at
		// most once every 10 seconds overall, so a flood of requests with made-up
		// user agents cannot turn the feed into a stream of database writes.
		$last = $log && isset( $log[0]['time'], $log[0]['agent'] ) ? $log[0] : null;
		if ( $last && ( time() - (int) $last['time'] < 10 || ( $last['agent'] === $agent && time() - (int) $last['time'] < 60 ) ) ) {
			return;
		}

		array_unshift(
			$log,
			array(
				'time'   => time(),
				'agent'  => $agent,
				'via'    => $via,
				'cached' => (bool) $cached,
			)
		);
		update_option( $name, array_slice( $log, 0, self::LOG_SIZE ), false );
	}

	/** @return array[] Recent fetches, newest first. */
	public static function fetch_log( array $feed ) {
		$log = get_option( 'bizpro_job_feeds_fetch_log_' . $feed['id'], array() );
		$log = is_array( $log ) ? $log : array();
		// Entries copied from an earlier version may not have every field.
		return array_values(
			array_filter(
				$log,
				function ( $entry ) {
					return is_array( $entry ) && isset( $entry['time'], $entry['agent'] );
				}
			)
		);
	}
}
