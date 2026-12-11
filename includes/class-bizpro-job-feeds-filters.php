<?php
/**
 * Feed filters: include only the jobs that match every rule.
 *
 * Rules are turned into a normal WP_Query (tax_query, meta_query,
 * post__in / post__not_in), so filtering stays fast on large sites.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Filters {

	/** @return array rule type => label */
	public static function types() {
		return array(
			'meta' => __( 'Custom field', 'bizpro-job-feeds' ),
			'tax'  => __( 'Taxonomy', 'bizpro-job-feeds' ),
			'ids'  => __( 'Specific jobs (post IDs)', 'bizpro-job-feeds' ),
		);
	}

	/** @return array rule type => array( compare => label ) */
	public static function compares() {
		return array(
			'meta' => array(
				'equals'       => __( 'is', 'bizpro-job-feeds' ),
				'not_equals'   => __( 'is not', 'bizpro-job-feeds' ),
				'contains'     => __( 'contains', 'bizpro-job-feeds' ),
				'not_contains' => __( 'does not contain', 'bizpro-job-feeds' ),
				'in'           => __( 'is one of (comma separated)', 'bizpro-job-feeds' ),
				'not_in'       => __( 'is none of (comma separated)', 'bizpro-job-feeds' ),
				'not_empty'    => __( 'has a value', 'bizpro-job-feeds' ),
				'empty'        => __( 'is empty', 'bizpro-job-feeds' ),
			),
			'tax'  => array(
				'in'         => __( 'has any of these terms', 'bizpro-job-feeds' ),
				'not_in'     => __( 'has none of these terms', 'bizpro-job-feeds' ),
				'exists'     => __( 'has any term', 'bizpro-job-feeds' ),
				'not_exists' => __( 'has no terms', 'bizpro-job-feeds' ),
			),
			'ids'  => array(
				'include' => __( 'only these IDs', 'bizpro-job-feeds' ),
				'exclude' => __( 'all except these IDs', 'bizpro-job-feeds' ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- a label, not a query argument.
			),
		);
	}

	/**
	 * Clean a list of filter rules.
	 *
	 * @param array $rules Raw rules.
	 * @return array[]
	 */
	public static function normalize( $rules ) {
		$clean    = array();
		$compares = self::compares();

		foreach ( (array) $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$rule = array_filter( $rule, 'is_scalar' );
			if ( empty( $rule['type'] ) || ! isset( $compares[ $rule['type'] ] ) ) {
				continue;
			}
			$type    = $rule['type'];
			$compare = isset( $rule['compare'] ) && isset( $compares[ $type ][ $rule['compare'] ] ) ? $rule['compare'] : key( $compares[ $type ] );
			$key     = isset( $rule['key'] ) ? sanitize_text_field( (string) $rule['key'] ) : '';
			$value   = isset( $rule['value'] ) ? sanitize_text_field( (string) $rule['value'] ) : '';

			if ( 'ids' === $type ) {
				$key   = '';
				$value = implode( ', ', array_filter( array_map( 'absint', preg_split( '/[\s,]+/', $value ) ) ) );
				if ( '' === $value ) {
					continue;
				}
			} elseif ( '' === $key ) {
				continue;
			}

			$clean[] = array(
				'type'    => $type,
				'key'     => $key,
				'compare' => $compare,
				'value'   => $value,
			);
		}
		return $clean;
	}

	/**
	 * Add a feed's filter rules to WP_Query arguments.
	 *
	 * @param array $args WP_Query arguments.
	 * @param array $feed Feed settings.
	 * @return array
	 */
	public static function apply( array $args, array $feed ) {
		if ( empty( $feed['filters'] ) ) {
			return $args;
		}

		$meta_query = array( 'relation' => 'AND' );
		$tax_query  = array( 'relation' => 'AND' );
		$include    = null;
		$exclude    = array();

		foreach ( $feed['filters'] as $rule ) {
			switch ( $rule['type'] ) {
				case 'meta':
					$meta_query[] = self::meta_clause( $rule );
					break;

				case 'tax':
					$tax_query[] = self::tax_clause( $rule );
					break;

				case 'ids':
					$ids = array_filter( array_map( 'absint', explode( ',', $rule['value'] ) ) );
					if ( 'include' === $rule['compare'] ) {
						$include = null === $include ? $ids : array_intersect( $include, $ids );
					} else {
						$exclude = array_merge( $exclude, $ids );
					}
					break;
			}
		}

		if ( count( $meta_query ) > 1 ) {
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		if ( count( $tax_query ) > 1 ) {
			$args['tax_query'] = $tax_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}
		if ( null !== $include ) {
			$include          = array_values( array_diff( $include, $exclude ) );
			$args['post__in'] = $include ? $include : array( 0 ); // array( 0 ) = no jobs.
		} elseif ( $exclude ) {
			$args['post__not_in'] = array_values( array_unique( $exclude ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}

		return $args;
	}

	/** @return string[] Comma separated list as trimmed values. */
	private static function values( $value ) {
		return array_values( array_filter( array_map( 'trim', explode( ',', (string) $value ) ), 'strlen' ) );
	}

	/**
	 * Negative rules also match jobs that do not have the field at all.
	 *
	 * @param array $rule Rule.
	 * @return array meta_query clause.
	 */
	private static function meta_clause( array $rule ) {
		$key   = $rule['key'];
		$value = $rule['value'];

		switch ( $rule['compare'] ) {
			case 'equals':
				return array( 'key' => $key, 'value' => $value, 'compare' => '=' );
			case 'contains':
				return array( 'key' => $key, 'value' => $value, 'compare' => 'LIKE' );
			case 'in':
				return array( 'key' => $key, 'value' => self::values( $value ), 'compare' => 'IN' );
			case 'not_empty':
				return array( 'key' => $key, 'value' => '', 'compare' => '!=' );
			case 'empty':
				return array(
					'relation' => 'OR',
					array( 'key' => $key, 'compare' => 'NOT EXISTS' ),
					array( 'key' => $key, 'value' => '', 'compare' => '=' ),
				);
		}

		$negative = array(
			'not_equals'   => array( 'value' => $value, 'compare' => '!=' ),
			'not_contains' => array( 'value' => $value, 'compare' => 'NOT LIKE' ),
			'not_in'       => array( 'value' => self::values( $value ), 'compare' => 'NOT IN' ),
		);
		$clause   = isset( $negative[ $rule['compare'] ] ) ? $negative[ $rule['compare'] ] : $negative['not_equals'];

		return array(
			'relation' => 'OR',
			array( 'key' => $key, 'compare' => 'NOT EXISTS' ),
			array_merge( array( 'key' => $key ), $clause ),
		);
	}

	/**
	 * Terms may be typed as names or slugs.
	 *
	 * @param array $rule Rule.
	 * @return array tax_query clause.
	 */
	private static function tax_clause( array $rule ) {
		$taxonomy = $rule['key'];

		if ( in_array( $rule['compare'], array( 'exists', 'not_exists' ), true ) ) {
			return array(
				'taxonomy' => $taxonomy,
				'operator' => 'exists' === $rule['compare'] ? 'EXISTS' : 'NOT EXISTS',
			);
		}

		$term_ids = array();
		foreach ( self::values( $rule['value'] ) as $wanted ) {
			$term = get_term_by( 'slug', sanitize_title( $wanted ), $taxonomy );
			if ( ! $term ) {
				$term = get_term_by( 'name', $wanted, $taxonomy );
			}
			$term_ids[] = $term ? (int) $term->term_id : 0; // 0 never matches, so a typo shows no jobs instead of all jobs.
		}

		return array(
			'taxonomy'         => $taxonomy,
			'field'            => 'term_id',
			'terms'            => $term_ids ? $term_ids : array( 0 ),
			'operator'         => 'not_in' === $rule['compare'] ? 'NOT IN' : 'IN',
			'include_children' => true,
		);
	}
}
