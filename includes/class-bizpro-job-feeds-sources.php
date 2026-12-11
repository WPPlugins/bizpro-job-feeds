<?php
/**
 * Where a feed value comes from (post field, custom field, taxonomy, fixed
 * text, template) and how it is cleaned up before it goes into the XML.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Sources {

	/** @return array source id => label */
	public static function source_types() {
		return apply_filters(
			'bizpro_job_feeds_source_types',
			array(
				'post'     => __( 'Post field', 'bizpro-job-feeds' ),
				'meta'     => __( 'Custom field', 'bizpro-job-feeds' ),
				'tax'      => __( 'Taxonomy terms', 'bizpro-job-feeds' ),
				'static'   => __( 'Fixed text', 'bizpro-job-feeds' ),
				'template' => __( 'Template', 'bizpro-job-feeds' ),
			)
		);
	}

	/** @return array post field key => label */
	public static function post_fields() {
		return array(
			'ID'                => __( 'Post ID', 'bizpro-job-feeds' ),
			'post_title'        => __( 'Title', 'bizpro-job-feeds' ),
			'post_content'      => __( 'Content (formatted, no page-builder output)', 'bizpro-job-feeds' ),
			'post_content_full' => __( 'Content (all "the_content" filters)', 'bizpro-job-feeds' ),
			'post_content_raw'  => __( 'Content (raw, as stored)', 'bizpro-job-feeds' ),
			'post_excerpt'      => __( 'Excerpt', 'bizpro-job-feeds' ),
			'permalink'         => __( 'Permalink (job page URL)', 'bizpro-job-feeds' ),
			'post_name'         => __( 'Slug', 'bizpro-job-feeds' ),
			'post_date'         => __( 'Published date (site time)', 'bizpro-job-feeds' ),
			'post_date_gmt'     => __( 'Published date (UTC)', 'bizpro-job-feeds' ),
			'post_modified'     => __( 'Modified date (site time)', 'bizpro-job-feeds' ),
			'post_modified_gmt' => __( 'Modified date (UTC)', 'bizpro-job-feeds' ),
			'author'            => __( 'Author display name', 'bizpro-job-feeds' ),
			'featured_image'    => __( 'Featured image URL', 'bizpro-job-feeds' ),
		);
	}

	/** @return array transform id => label */
	public static function transforms() {
		return apply_filters(
			'bizpro_job_feeds_transforms',
			array(
				'none'         => __( 'As is', 'bizpro-job-feeds' ),
				'text'         => __( 'Plain text (remove HTML, tidy spaces)', 'bizpro-job-feeds' ),
				'clean_html'   => __( 'Clean HTML (basic tags only)', 'bizpro-job-feeds' ),
				'enum'         => __( 'CODE_STYLE (e.g. "Full time" → FULL_TIME)', 'bizpro-job-feeds' ),
				'date_mysql'   => __( 'Date: 2026-01-31 14:05:00 (UTC)', 'bizpro-job-feeds' ),
				'date_iso8601' => __( 'Date: ISO 8601 (UTC)', 'bizpro-job-feeds' ),
				'date_rfc2822' => __( 'Date: RFC 2822 (UTC)', 'bizpro-job-feeds' ),
				'date_unix'    => __( 'Date: Unix timestamp', 'bizpro-job-feeds' ),
			)
		);
	}

	/**
	 * Final value of one mapping row for one post.
	 *
	 * @param array   $row  Mapping row.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public static function resolve( array $row, WP_Post $post ) {
		$map = isset( $row['map'] ) ? $row['map'] : '';
		$utc = ( 'post' === $row['source'] && '_gmt' === substr( $row['key'], -4 ) );

		if ( 'template' === $row['source'] ) {
			// In a template, replacement rules apply to each inserted field.
			$value = self::render_template( $row['key'], $post, $map );
		} else {
			$value = self::apply_map( self::raw_value( $row['source'], $row['key'], $post ), $map );
		}
		$value = self::apply_transform( $value, isset( $row['transform'] ) ? $row['transform'] : 'none', $utc );

		/**
		 * Filter one value before it is written to the feed.
		 *
		 * @param string  $value Value.
		 * @param array   $row   Mapping row.
		 * @param WP_Post $post  Post.
		 */
		return (string) apply_filters( 'bizpro_job_feeds_field_value', $value, $row, $post );
	}

	/**
	 * Value before mapping and transforms.
	 *
	 * @param string  $source Source type.
	 * @param string  $key    Field key / text.
	 * @param WP_Post $post   Post.
	 * @return string
	 */
	public static function raw_value( $source, $key, WP_Post $post ) {
		switch ( $source ) {
			case 'post':
				return self::post_value( $key, $post );

			case 'meta':
				return self::flatten( get_post_meta( $post->ID, $key, true ) );

			case 'tax':
				$terms = get_the_terms( $post, $key );
				if ( ! $terms || is_wp_error( $terms ) ) {
					return '';
				}
				return implode( ', ', wp_list_pluck( $terms, 'name' ) );

			case 'static':
				return (string) $key;

			case 'template':
				return self::render_template( $key, $post, '' );
		}

		return (string) apply_filters( 'bizpro_job_feeds_custom_source_value', '', $source, $key, $post );
	}

	/**
	 * Fill {post:...}, {meta:...}, {tax:...} and {site:...} tokens.
	 *
	 * A token can list fallbacks separated by "|": {meta:apply_url|post:permalink}
	 * uses the first one that has a value. When a token comes out empty, the
	 * comma or semicolon next to it is dropped, so "{meta:city}, {meta:state}"
	 * never ends up as ", FL". Text inside values is never touched.
	 *
	 * @param string  $template Template text.
	 * @param WP_Post $post     Post.
	 * @param string  $map      Replacement rules applied to each token's value.
	 * @return string
	 */
	public static function render_template( $template, WP_Post $post, $map ) {
		// Split the template into literal text and tokens; values are never
		// scanned again, so a value cannot inject a token.
		$parts = preg_split(
			'/(\{\s*(?:post|meta|tax|site)\s*:[^{}|]+(?:\|\s*(?:post|meta|tax|site)\s*:[^{}|]+)*\})/',
			(string) $template,
			-1,
			PREG_SPLIT_DELIM_CAPTURE
		);
		if ( ! is_array( $parts ) ) {
			return trim( (string) $template );
		}

		$out = '';
		foreach ( $parts as $i => $part ) {
			if ( 0 === $i % 2 ) {
				// Literal text. After an empty token at the start, drop its separator.
				$out .= '' === trim( $out ) ? ltrim( $part, " \t,;" ) : $part;
				continue;
			}
			$found = self::token_value( substr( $part, 1, -1 ), $post, $map );
			if ( '' === trim( $found ) ) {
				// An empty token takes the separator before it with it.
				$out = rtrim( rtrim( $out ), ',;' );
				continue;
			}
			$out .= $found;
		}
		return trim( $out );
	}

	/**
	 * First non-empty value of a token such as "meta:apply_url|post:permalink".
	 *
	 * @param string  $token Token without braces.
	 * @param WP_Post $post  Post.
	 * @param string  $map   Replacement rules.
	 * @return string
	 */
	private static function token_value( $token, WP_Post $post, $map ) {
		foreach ( explode( '|', $token ) as $choice ) {
			list( $source, $key ) = array_map( 'trim', explode( ':', $choice, 2 ) );
			$raw                  = 'site' === $source ? self::site_value( $key ) : self::raw_value( $source, $key, $post );
			$found                = (string) self::apply_map( $raw, $map );
			if ( '' !== trim( $found ) ) {
				return $found;
			}
		}
		return '';
	}

	/**
	 * Values for {site:...} template tokens.
	 *
	 * @param string $key company, company_url, name or url.
	 * @return string
	 */
	public static function site_value( $key ) {
		switch ( $key ) {
			case 'company':
				return BizPro_Job_Feeds_Options::company_name();
			case 'company_url':
				return BizPro_Job_Feeds_Options::company_url();
			case 'name':
				return BizPro_Job_Feeds_Options::site_name();
			case 'url':
				return home_url( '/' );
		}
		return '';
	}

	/**
	 * @param string  $key  Post field key.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	private static function post_value( $key, WP_Post $post ) {
		switch ( $key ) {
			case 'ID':
				return (string) $post->ID;
			case 'permalink':
				// Post types without public pages have no working link to give.
				return is_post_type_viewable( $post->post_type ) ? (string) get_permalink( $post ) : '';
			case 'post_content':
				$content = $post->post_content;
				$content = has_blocks( $content ) ? do_blocks( $content ) : wpautop( $content );
				return strip_shortcodes( $content );
			case 'post_content_full':
				// Some page builders echo content for the current global post only.
				$previous        = isset( $GLOBALS['post'] ) ? $GLOBALS['post'] : null;
				$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				setup_postdata( $post );
				$content = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.
				$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				if ( $previous ) {
					setup_postdata( $previous );
				}
				return (string) $content;
			case 'post_content_raw':
				return (string) $post->post_content;
			case 'post_excerpt':
				return '' !== $post->post_excerpt ? $post->post_excerpt : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 55 );
			case 'author':
				$user = get_userdata( $post->post_author );
				return $user ? $user->display_name : '';
			case 'featured_image':
				$url = get_the_post_thumbnail_url( $post, 'full' );
				return $url ? $url : '';
		}
		return isset( $post->$key ) && is_scalar( $post->$key ) ? (string) $post->$key : '';
	}

	/**
	 * Turn a stored custom field value (maybe an array) into text.
	 *
	 * Handles ACF/JetEngine style multi-value fields, including JetEngine's
	 * checkbox format array( 'Remote' => 'true', 'Hybrid' => 'false' ).
	 *
	 * @param mixed $value Stored value.
	 * @return string
	 */
	public static function flatten( $value ) {
		if ( is_array( $value ) ) {
			$is_checkbox = ! empty( $value ) && ! array_diff( array_map( 'strval', array_values( $value ) ), array( 'true', 'false' ) );
			if ( $is_checkbox ) {
				$value = array_keys( array_filter( $value, function ( $v ) { return 'true' === (string) $v; } ) );
			}
			$parts = array();
			foreach ( $value as $item ) {
				$item = self::flatten( $item );
				if ( '' !== $item ) {
					$parts[] = $item;
				}
			}
			return implode( ', ', $parts );
		}
		if ( is_object( $value ) ) {
			return '';
		}
		return is_bool( $value ) ? ( $value ? '1' : '' ) : (string) $value;
	}

	/**
	 * Replace values using "from => to" lines. "*" is the fallback.
	 *
	 * @param string $value Value.
	 * @param string $map   Map lines.
	 * @return string
	 */
	public static function apply_map( $value, $map ) {
		$map = trim( (string) $map );
		if ( '' === $map ) {
			return $value;
		}

		$pairs    = array();
		$fallback = null;
		foreach ( preg_split( '/\R/', $map ) as $line ) {
			if ( false === strpos( $line, '=>' ) ) {
				continue;
			}
			list( $from, $to ) = array_map( 'trim', explode( '=>', $line, 2 ) );
			if ( '*' === $from ) {
				$fallback = $to;
			} else {
				$pairs[ self::map_key( $from ) ] = $to;
			}
		}

		$key = self::map_key( $value );
		if ( isset( $pairs[ $key ] ) ) {
			return $pairs[ $key ];
		}

		// Multi-value field: map each comma separated part.
		if ( false !== strpos( $value, ',' ) ) {
			$parts  = array_map( 'trim', explode( ',', $value ) );
			$mapped = false;
			foreach ( $parts as $i => $part ) {
				if ( isset( $pairs[ self::map_key( $part ) ] ) ) {
					$parts[ $i ] = $pairs[ self::map_key( $part ) ];
					$mapped      = true;
				}
			}
			if ( $mapped ) {
				return implode( ', ', $parts );
			}
		}

		return null !== $fallback && '' !== trim( $value ) ? $fallback : $value;
	}

	/** Case and spacing insensitive key for the map. */
	private static function map_key( $value ) {
		return strtolower( preg_replace( '/\s+/', ' ', trim( (string) $value ) ) );
	}

	/**
	 * @param string $value     Value.
	 * @param string $transform Transform id.
	 * @param bool   $utc       Whether a date value is already in UTC.
	 * @return string
	 */
	public static function apply_transform( $value, $transform, $utc = false ) {
		switch ( $transform ) {
			case 'text':
				$value = wp_strip_all_tags( strip_shortcodes( $value ) );
				$value = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
				$value = preg_replace( '/[\s\x{00A0}]+/u', ' ', $value );
				$value = preg_replace( '/\s+([,.;:])/', '$1', $value );
				return trim( $value );

			case 'clean_html':
				return self::clean_html( $value );

			case 'enum':
				$value = strtoupper( trim( wp_strip_all_tags( $value ) ) );
				$value = preg_replace( '/[^A-Z0-9]+/', '_', $value );
				return trim( $value, '_' );

			case 'date_mysql':
			case 'date_iso8601':
			case 'date_rfc2822':
			case 'date_unix':
				$date = self::parse_date( $value, $utc );
				if ( ! $date ) {
					return '';
				}
				$date = $date->setTimezone( new DateTimeZone( 'UTC' ) );
				if ( 'date_unix' === $transform ) {
					return (string) $date->getTimestamp();
				}
				if ( 'date_iso8601' === $transform ) {
					return $date->format( 'Y-m-d\TH:i:s\Z' );
				}
				if ( 'date_rfc2822' === $transform ) {
					return $date->format( 'D, d M Y H:i:s +0000' );
				}
				return $date->format( 'Y-m-d H:i:s' );
		}

		return (string) apply_filters( 'bizpro_job_feeds_apply_transform', $value, $transform );
	}

	/**
	 * @param string $value Date text or Unix timestamp.
	 * @param bool   $utc   Interpret text as UTC instead of site time.
	 * @return DateTimeImmutable|null
	 */
	private static function parse_date( $value, $utc ) {
		$value = trim( (string) $value );
		if ( '' === $value || '0000-00-00 00:00:00' === $value ) {
			return null;
		}
		try {
			if ( ctype_digit( $value ) && strlen( $value ) >= 9 ) {
				return new DateTimeImmutable( '@' . $value );
			}
			if ( preg_match( '/^\d{8}$/', $value ) ) { // ACF date picker stores Ymd.
				$value = substr( $value, 0, 4 ) . '-' . substr( $value, 4, 2 ) . '-' . substr( $value, 6, 2 );
			}
			return new DateTimeImmutable( $value, $utc ? new DateTimeZone( 'UTC' ) : wp_timezone() );
		} catch ( Exception $e ) {
			return null;
		}
	}

	/**
	 * Reduce HTML to the basic formatting job boards accept, dropping the
	 * classes, ids, inline styles and wrapper divs that come from pasting
	 * out of Workday, Word, Google Docs and similar.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function clean_html( $html ) {
		$allowed = apply_filters(
			'bizpro_job_feeds_clean_html_tags',
			array(
				'p'      => array(),
				'br'     => array(),
				'strong' => array(),
				'b'      => array(),
				'em'     => array(),
				'i'      => array(),
				'u'      => array(),
				'ul'     => array(),
				'ol'     => array(),
				'li'     => array(),
				'h2'     => array(),
				'h3'     => array(),
				'h4'     => array(),
			)
		);

		$html = strip_shortcodes( (string) $html );
		$html = preg_replace( '#<(script|style)[^>]*>.*?</\1>#is', '', $html );
		$html = str_replace( array( '&nbsp;', "\xC2\xA0" ), ' ', $html );
		// Block wrappers (Workday, Word, Google Docs) become paragraph breaks.
		$html = preg_replace( '#</(div|section|article|header|footer|table|tr)>#i', "\n\n", $html );
		$html = preg_replace( '#<(div|section|article|header|footer|table|tbody|thead|tr)\b[^>]*>#i', "\n\n", $html );
		$html = preg_replace( '#</t[dh]>#i', ' ', $html );
		$html = preg_replace( '#<h1\b[^>]*>(.*?)</h1>#is', '<h2>$1</h2>', $html );
		$html = wp_kses( $html, $allowed );

		// Tidy whitespace, then wrap loose text in paragraphs.
		$html = preg_replace( '/[ \t]+/', ' ', $html );
		$html = preg_replace( '/ *\n */', "\n", $html );
		$html = self::remove_empty_tags( $html ); // wpautop() mangles empty <p></p>.
		$html = preg_replace( "/\n{3,}/", "\n\n", $html );
		$html = wpautop( trim( $html ), false );
		$html = self::remove_empty_tags( $html );
		$html = preg_replace( '#<p>\s*(<br\s*/?>\s*)+#i', '<p>', $html );
		$html = preg_replace( '#(\s*<br\s*/?>)+\s*</p>#i', '</p>', $html );
		$html = preg_replace( '/>\s+</', ">\n<", $html );
		return trim( $html );
	}

	/**
	 * Remove tags with nothing inside, including nested empties.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	private static function remove_empty_tags( $html ) {
		do {
			$before = $html;
			$html   = preg_replace( '#<(p|strong|b|em|i|u|li|h2|h3|h4)>(\s|<br\s*/?>)*</\1>#i', '', $html );
			$html   = preg_replace( '#<(ul|ol)>\s*</\1>#i', '', $html );
		} while ( $before !== $html );
		return $html;
	}

	/**
	 * Custom field keys used by a post type, with a sample value each.
	 *
	 * @param string $post_type Post type.
	 * @return array key => sample
	 */
	public static function discover_meta_keys( $post_type ) {
		global $wpdb;

		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'publish',
				'posts_per_page' => 25,
				'fields'         => 'ids',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$keys = array();
		if ( $ids ) {
			$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- one %d placeholder per ID.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($placeholders) ORDER BY meta_key", $ids ) );
			foreach ( $rows as $row ) {
				if ( self::is_internal_meta_key( $row->meta_key, $row->meta_value ) ) {
					continue;
				}
				$sample = self::flatten( maybe_unserialize( $row->meta_value ) );
				$sample = trim( wp_strip_all_tags( $sample ) );
				if ( ! isset( $keys[ $row->meta_key ] ) || ( '' === $keys[ $row->meta_key ] && '' !== $sample ) ) {
					$keys[ $row->meta_key ] = $sample;
				}
			}
		}

		foreach ( $keys as $key => $sample ) {
			$keys[ $key ] = function_exists( 'mb_strimwidth' ) ? mb_strimwidth( $sample, 0, 60, '…' ) : substr( $sample, 0, 60 );
		}
		// Plain names first, then "_" names (WP Job Manager and similar plugins).
		uksort(
			$keys,
			function ( $a, $b ) {
				$a = (string) $a;
				$b = (string) $b;
				return array( '_' === substr( $a, 0, 1 ), strtolower( ltrim( $a, '_' ) ) ) <=> array( '_' === substr( $b, 0, 1 ), strtolower( ltrim( $b, '_' ) ) );
			}
		);
		return $keys;
	}

	/**
	 * Whether a custom field is bookkeeping rather than job data, so the field
	 * picker can hide it. Names starting with "_" are still offered, because
	 * job plugins such as WP Job Manager store everything that way
	 * (_job_location, _company_name, _application). Hidden keys can always be
	 * typed in by hand.
	 *
	 * @param string $key   Meta key.
	 * @param string $value Stored value.
	 * @return bool
	 */
	public static function is_internal_meta_key( $key, $value ) {
		$key = (string) $key;
		if ( '_' !== substr( $key, 0, 1 ) ) {
			return false;
		}
		// ACF keeps a "_name" => "field_abc123" reference next to every field.
		if ( preg_match( '/^field_[a-z0-9]+$/i', (string) $value ) ) {
			return true;
		}
		$prefixes = apply_filters(
			'bizpro_job_feeds_internal_meta_prefixes',
			array(
				'_edit_', '_wp_', '_oembed', '_thumbnail_id', '_encloseme', '_pingme', '_menu_item_',
				'_elementor', '_yoast', '_aioseo', '_rank_math', '_seopress', '_genesis', '_et_', '_fl_builder',
				'_wpb_', '_vc_', '_jetpack', '_publicize', '_wpas', '_dp_', '_mc4wp', '_wpml', '_icl_',
				'_cmplz', '_astra', '_kad_', '_uag', '_spectra', '_gutenverse', '_tribe', '_monsterinsights',
			)
		);
		foreach ( $prefixes as $prefix ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				return true;
			}
		}
		return false;
	}
}
