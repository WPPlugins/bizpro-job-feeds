<?php
/**
 * Base class for a feed format (LinkedIn, Indeed, ...).
 *
 * A format describes the XML shape of a job board's feed: the root and item
 * element names, the elements the board knows about, which are required,
 * which values are allowed, and the default field mapping for a new feed.
 * Add-ons register more formats with the `bizpro_job_feeds_formats` filter.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

abstract class BizPro_Job_Feeds_Format {

	/** Unique id, e.g. "linkedin". */
	abstract public function id();

	/** Human label for the admin screen. */
	abstract public function label();

	/**
	 * URL of the job board's mark for the admin screen: a square image that is
	 * shown as-is at 40px. Empty for a lettered tile.
	 *
	 * @return string
	 */
	public function icon() {
		return '';
	}

	/** Root element name, e.g. "source". */
	public function root_element() {
		return 'source';
	}

	/** Repeating element name for one job, e.g. "job". */
	public function item_element() {
		return 'job';
	}

	/**
	 * Elements this job board understands.
	 *
	 * Each entry: element name => array(
	 *   'label'    => string,
	 *   'required' => bool,
	 *   'unique'   => 'error'|'warning'|false  Flag repeated values across jobs.
	 *   'allowed'  => string[]                  Allowed values (empty = anything).
	 *   'help'     => string,
	 * )
	 *
	 * @return array
	 */
	abstract public function elements();

	/**
	 * Default mapping rows for a new feed.
	 *
	 * @return array[] List of rows: element, source, key, transform, map.
	 */
	abstract public function default_fields();

	/**
	 * Default mapping rows for a new feed on a given post type. Formats can
	 * return a complete mapping for post types whose fields they know, such
	 * as Built-in Jobs.
	 *
	 * @param string $post_type Post type.
	 * @return array[]|null Rows, or null to use default_fields() plus matching.
	 */
	public function default_fields_for( $post_type ) {
		return null;
	}

	/**
	 * Optional header elements written once, before the jobs.
	 *
	 * @param array $feed Feed settings.
	 * @return array element => value.
	 */
	public function header_elements( $feed ) {
		return array();
	}

	/**
	 * Check built items against the board's rules.
	 *
	 * @param array[] $items Each item: array( 'post_id' => int, 'values' => array( element => value ) ).
	 * @return array[] Issues: array( 'level' => 'error'|'warning', 'post_id' => int|0, 'message' => string ).
	 */
	public function validate( array $items ) {
		$issues   = array();
		$elements = $this->elements();
		$seen     = array();

		foreach ( $items as $item ) {
			foreach ( $elements as $name => $def ) {
				$value = isset( $item['values'][ $name ] ) ? trim( (string) $item['values'][ $name ] ) : '';

				if ( ! empty( $def['required'] ) && '' === $value ) {
					$issues[] = array(
						'level'   => 'error',
						'post_id' => $item['post_id'],
						/* translators: %s: XML element name. */
						'message' => sprintf( __( 'Required element "%s" is empty.', 'bizpro-job-feeds' ), $name ),
					);
					continue;
				}

				if ( '' !== $value && ! empty( $def['allowed'] ) ) {
					$parts = array_map( 'trim', explode( ',', $value ) );
					foreach ( $parts as $part ) {
						if ( ! in_array( $part, $def['allowed'], true ) ) {
							$issues[] = array(
								'level'   => 'warning',
								'post_id' => $item['post_id'],
								'message' => sprintf(
									/* translators: 1: value, 2: element name, 3: list of allowed values. */
									__( '"%1$s" is not a standard value for "%2$s". Expected one of: %3$s', 'bizpro-job-feeds' ),
									$part,
									$name,
									implode( ', ', $def['allowed'] )
								),
							);
						}
					}
				}

				if ( '' !== $value && ! empty( $def['unique'] ) ) {
					$seen[ $name ][ $value ][] = $item['post_id'];
				}
			}
		}

		foreach ( $seen as $name => $values ) {
			foreach ( $values as $value => $post_ids ) {
				if ( count( $post_ids ) > 1 ) {
					$issues[] = array(
						'level'   => $elements[ $name ]['unique'],
						'post_id' => 0,
						'message' => sprintf(
							/* translators: 1: element name, 2: number of jobs, 3: comma separated post IDs. */
							__( '"%1$s" is the same on %2$d jobs (post IDs %3$s). Job boards may treat these as duplicates.', 'bizpro-job-feeds' ),
							$name,
							count( $post_ids ),
							implode( ', ', $post_ids )
						),
					);
				}
			}
		}

		return $issues;
	}
}
