<?php
/**
 * Standard job fields for Built-in Jobs (company, location, how to apply,
 * salary, details, expiry), stored as post meta under the _bizpro_job_feeds_ prefix.
 *
 * One definition list drives everything: meta registration and REST schema,
 * the block editor panel, the classic editor meta box and sanitizing.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions, registration and sanitizing for Built-in Jobs.
 */
class BizPro_Job_Feeds_Job_Fields {

	const PREFIX = '_bizpro_job_feeds_';

	/**
	 * Field groups, in display order.
	 *
	 * @return array group id => label
	 */
	public static function groups() {
		return array(
			'company'  => __( 'Company', 'bizpro-job-feeds' ),
			'location' => __( 'Location', 'bizpro-job-feeds' ),
			'apply'    => __( 'How to apply', 'bizpro-job-feeds' ),
			'salary'   => __( 'Salary', 'bizpro-job-feeds' ),
			'details'  => __( 'Details', 'bizpro-job-feeds' ),
		);
	}

	/**
	 * Every field, keyed by its short name (the meta key without the prefix).
	 *
	 * Each field: label, group, type (text|url|email|number|select|date|country|currency),
	 * optional options (value => label, for selects), help, placeholder.
	 *
	 * @return array[]
	 */
	public static function all() {
		$fields = array(
			'company_name'    => array(
				'label'       => __( 'Company name', 'bizpro-job-feeds' ),
				'group'       => 'company',
				'type'        => 'text',
				'placeholder' => BizPro_Job_Feeds_Options::company_name(),
				'help'        => __( 'Leave empty to use the company name from BizPro Job Feeds Settings.', 'bizpro-job-feeds' ),
			),
			'company_url'     => array(
				'label'       => __( 'Company website', 'bizpro-job-feeds' ),
				'group'       => 'company',
				'type'        => 'url',
				'placeholder' => BizPro_Job_Feeds_Options::company_url(),
			),
			'city'            => array(
				'label' => __( 'City', 'bizpro-job-feeds' ),
				'group' => 'location',
				'type'  => 'text',
			),
			'region'          => array(
				'label' => __( 'State or region', 'bizpro-job-feeds' ),
				'group' => 'location',
				'type'  => 'text',
				'help'  => __( 'For example: FL or Ontario.', 'bizpro-job-feeds' ),
			),
			'country'         => array(
				'label'       => __( 'Country code', 'bizpro-job-feeds' ),
				'group'       => 'location',
				'type'        => 'country',
				'placeholder' => 'US',
				'help'        => __( 'Two letters, for example US, CA or GB.', 'bizpro-job-feeds' ),
			),
			'postal_code'     => array(
				'label' => __( 'ZIP or postal code', 'bizpro-job-feeds' ),
				'group' => 'location',
				'type'  => 'text',
			),
			'workplace'       => array(
				'label'   => __( 'Workplace', 'bizpro-job-feeds' ),
				'group'   => 'location',
				'type'    => 'select',
				'options' => array(
					'onsite' => __( 'On-site', 'bizpro-job-feeds' ),
					'hybrid' => __( 'Hybrid', 'bizpro-job-feeds' ),
					'remote' => __( 'Remote', 'bizpro-job-feeds' ),
				),
			),
			'apply_url'       => array(
				'label' => __( 'Apply URL', 'bizpro-job-feeds' ),
				'group' => 'apply',
				'type'  => 'url',
				'help'  => BizPro_Job_Feeds_Jobs::is_public()
					? __( 'Where applicants apply, such as your applicant tracking system. Leave empty to send them to the job page.', 'bizpro-job-feeds' )
					: __( 'Where applicants apply, such as your applicant tracking system. Job boards need this: jobs have no public page to fall back to.', 'bizpro-job-feeds' ),
			),
			'apply_email'     => array(
				'label' => __( 'Apply email', 'bizpro-job-feeds' ),
				'group' => 'apply',
				'type'  => 'email',
			),
			'salary_min'      => array(
				'label' => _x( 'Minimum', 'salary', 'bizpro-job-feeds' ),
				'group' => 'salary',
				'type'  => 'number',
			),
			'salary_max'      => array(
				'label' => _x( 'Maximum', 'salary', 'bizpro-job-feeds' ),
				'group' => 'salary',
				'type'  => 'number',
			),
			'salary_currency' => array(
				'label'       => __( 'Currency', 'bizpro-job-feeds' ),
				'group'       => 'salary',
				'type'        => 'currency',
				'placeholder' => 'USD',
				'help'        => __( 'Three letters, for example USD or EUR.', 'bizpro-job-feeds' ),
			),
			'salary_period'   => array(
				'label'   => _x( 'Per', 'salary period, e.g. per hour', 'bizpro-job-feeds' ),
				'group'   => 'salary',
				'type'    => 'select',
				'options' => array(
					'hour'  => _x( 'Hour', 'salary period', 'bizpro-job-feeds' ),
					'day'   => _x( 'Day', 'salary period', 'bizpro-job-feeds' ),
					'week'  => _x( 'Week', 'salary period', 'bizpro-job-feeds' ),
					'month' => _x( 'Month', 'salary period', 'bizpro-job-feeds' ),
					'year'  => _x( 'Year', 'salary period', 'bizpro-job-feeds' ),
				),
			),
			'job_type'        => array(
				'label'   => __( 'Employment type', 'bizpro-job-feeds' ),
				'group'   => 'details',
				'type'    => 'select',
				'options' => array(
					'full_time'  => __( 'Full time', 'bizpro-job-feeds' ),
					'part_time'  => __( 'Part time', 'bizpro-job-feeds' ),
					'contract'   => __( 'Contract', 'bizpro-job-feeds' ),
					'temporary'  => __( 'Temporary', 'bizpro-job-feeds' ),
					'internship' => _x( 'Internship', 'employment type', 'bizpro-job-feeds' ),
					'volunteer'  => __( 'Volunteer', 'bizpro-job-feeds' ),
					'other'      => _x( 'Other', 'employment type', 'bizpro-job-feeds' ),
				),
			),
			'experience'      => array(
				'label'   => __( 'Experience level', 'bizpro-job-feeds' ),
				'group'   => 'details',
				'type'    => 'select',
				'options' => array(
					'internship'       => _x( 'Internship', 'experience level', 'bizpro-job-feeds' ),
					'entry_level'      => __( 'Entry level', 'bizpro-job-feeds' ),
					'associate'        => __( 'Associate', 'bizpro-job-feeds' ),
					'mid_senior_level' => __( 'Mid-senior level', 'bizpro-job-feeds' ),
					'director'         => __( 'Director', 'bizpro-job-feeds' ),
					'executive'        => __( 'Executive', 'bizpro-job-feeds' ),
					'not_applicable'   => __( 'Not applicable', 'bizpro-job-feeds' ),
				),
			),
			'reference'       => array(
				'label' => __( 'Job ID or reference', 'bizpro-job-feeds' ),
				'group' => 'details',
				'type'  => 'text',
				'help'  => __( 'Your own reference, for example from your applicant tracking system.', 'bizpro-job-feeds' ),
			),
			'industry'        => array(
				'label' => __( 'Industry', 'bizpro-job-feeds' ),
				'group' => 'details',
				'type'  => 'text',
			),
			'expires'         => array(
				'label' => __( 'Expiry date', 'bizpro-job-feeds' ),
				'group' => 'details',
				'type'  => 'date',
				'help'  => __( 'After this day the job is left out of every feed. Leave empty to keep it in.', 'bizpro-job-feeds' ),
			),
		);

		/**
		 * Filter the Built-in Jobs fields.
		 *
		 * @param array[] $fields Fields keyed by short name.
		 */
		return apply_filters( 'bizpro_job_feeds_job_fields', $fields );
	}

	/**
	 * @param string $name Field short name.
	 * @return string Meta key for the field.
	 */
	public static function meta_key( $name ) {
		return self::PREFIX . $name;
	}

	/** Register every field as post meta on the Built-in Jobs post type. */
	public static function register() {
		foreach ( self::all() as $name => $field ) {
			register_post_meta(
				BizPro_Job_Feeds_Jobs::POST_TYPE,
				self::meta_key( $name ),
				array(
					'type'              => 'string',
					'description'       => $field['label'],
					'single'            => true,
					'default'           => '',
					'show_in_rest'      => array( 'schema' => self::schema( $field ) ),
					'sanitize_callback' => function ( $value ) use ( $field ) {
						return BizPro_Job_Feeds_Job_Fields::sanitize( $value, $field );
					},
					// The meta keys start with "_" (protected), so editing them
					// needs an explicit check: whoever may edit the job.
					'auth_callback'     => function ( $allowed, $meta_key, $post_id, $user_id ) {
						return user_can( $user_id, 'edit_post', $post_id );
					},
				)
			);
		}
	}

	/**
	 * REST schema for a field. Empty is always allowed.
	 *
	 * @param array $field Field definition.
	 * @return array
	 */
	private static function schema( array $field ) {
		$schema = array(
			'type'    => 'string',
			'default' => '',
		);
		switch ( $field['type'] ) {
			case 'select':
				$schema['enum'] = array_merge( array( '' ), array_map( 'strval', array_keys( $field['options'] ) ) );
				break;
			case 'country':
				$schema['pattern'] = '^([A-Za-z]{2})?$';
				break;
			case 'currency':
				$schema['pattern'] = '^([A-Za-z]{3})?$';
				break;
			case 'date':
				$schema['pattern'] = '^(\d{4}-\d{2}-\d{2})?$';
				break;
			case 'number':
				$schema['pattern'] = '^(\d+(\.\d+)?)?$';
				break;
		}
		return $schema;
	}

	/**
	 * Clean one value. Anything that does not fit the field type becomes ''.
	 *
	 * @param mixed $value Raw value.
	 * @param array $field Field definition.
	 * @return string
	 */
	public static function sanitize( $value, array $field ) {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return '';
		}

		switch ( $field['type'] ) {
			case 'url':
				return esc_url_raw( $value, array( 'http', 'https' ) );

			case 'email':
				return (string) sanitize_email( $value );

			case 'number':
				$value = str_replace( array( ',', ' ' ), '', $value );
				return preg_match( '/^\d+(\.\d+)?$/', $value ) ? $value : '';

			case 'select':
				return array_key_exists( $value, $field['options'] ) ? $value : '';

			case 'country':
				$value = strtoupper( $value );
				return preg_match( '/^[A-Z]{2}$/', $value ) ? $value : '';

			case 'currency':
				$value = strtoupper( $value );
				return preg_match( '/^[A-Z]{3}$/', $value ) ? $value : '';

			case 'date':
				if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
					return '';
				}
				return $value;
		}

		return sanitize_text_field( $value );
	}

	/**
	 * Field definitions for the editor panel and the classic meta box: plain
	 * data, already translated.
	 *
	 * @return array
	 */
	public static function editor_config() {
		$groups = array();
		foreach ( self::groups() as $id => $label ) {
			$groups[] = array(
				'id'    => $id,
				'label' => $label,
			);
		}
		$fields = array();
		foreach ( self::all() as $name => $field ) {
			$options = array();
			foreach ( isset( $field['options'] ) ? $field['options'] : array() as $value => $label ) {
				$options[] = array(
					'value' => (string) $value,
					'label' => $label,
				);
			}
			$fields[] = array(
				'name'        => $name,
				'metaKey'     => self::meta_key( $name ),
				'label'       => $field['label'],
				'group'       => $field['group'],
				'type'        => $field['type'],
				'options'     => $options,
				'help'        => isset( $field['help'] ) ? $field['help'] : '',
				'placeholder' => isset( $field['placeholder'] ) ? (string) $field['placeholder'] : '',
			);
		}
		return array(
			'postType' => BizPro_Job_Feeds_Jobs::POST_TYPE,
			'groups'   => $groups,
			'fields'   => $fields,
		);
	}

	/**
	 * Leave expired jobs out of feeds that read Built-in Jobs.
	 *
	 * @param array $args WP_Query arguments.
	 * @param array $feed Feed settings.
	 * @return array
	 */
	public static function exclude_expired( $args, $feed ) {
		if ( ! isset( $feed['post_type'] ) || BizPro_Job_Feeds_Jobs::POST_TYPE !== $feed['post_type'] ) {
			return $args;
		}
		$key    = self::meta_key( 'expires' );
		$clause = array(
			'relation' => 'OR',
			array(
				'key'     => $key,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => $key,
				'value' => '',
			),
			array(
				'key'     => $key,
				'value'   => current_time( 'Y-m-d' ),
				'compare' => '>=',
				'type'    => 'DATE',
			),
		);
		$existing           = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
		$args['meta_query'] = $existing ? array( 'relation' => 'AND', $existing, $clause ) : $clause; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		return $args;
	}
}
