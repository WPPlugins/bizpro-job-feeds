<?php
/**
 * LinkedIn job XML feed format.
 *
 * Element names and allowed values follow LinkedIn's XML job feed
 * specification. LinkedIn updates its spec from time to time, so values
 * outside the lists below are reported as warnings, never blocked.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Format_LinkedIn extends BizPro_Job_Feeds_Format {

	public function id() {
		return 'linkedin';
	}

	public function label() {
		return __( 'LinkedIn', 'bizpro-job-feeds' );
	}

	public function icon() {
		return BIZPRO_JOB_FEEDS_URL . 'assets/img/formats/linkedin.svg';
	}

	public function elements() {
		return array(
			'partnerJobId'    => array(
				'label'    => __( 'Your unique job ID', 'bizpro-job-feeds' ),
				'required' => true,
				'unique'   => 'error',
				'help'     => __( 'Must never change for a job. The post ID is ideal.', 'bizpro-job-feeds' ),
			),
			'company'         => array(
				'label'    => __( 'Company name', 'bizpro-job-feeds' ),
				'required' => true,
			),
			'companyId'       => array(
				'label' => __( 'LinkedIn company page ID', 'bizpro-job-feeds' ),
				'help'  => __( 'Optional. Links the job to your LinkedIn company page.', 'bizpro-job-feeds' ),
			),
			'title'           => array(
				'label'    => __( 'Job title', 'bizpro-job-feeds' ),
				'required' => true,
			),
			'description'     => array(
				'label'    => __( 'Job description (basic HTML allowed)', 'bizpro-job-feeds' ),
				'required' => true,
			),
			'location'        => array(
				'label'    => __( 'Location, e.g. "Miami, FL"', 'bizpro-job-feeds' ),
				'required' => true,
			),
			'city'            => array( 'label' => __( 'City', 'bizpro-job-feeds' ) ),
			'state'           => array( 'label' => __( 'State / region', 'bizpro-job-feeds' ) ),
			'country'         => array( 'label' => __( 'Country code, e.g. "US"', 'bizpro-job-feeds' ) ),
			'postalCode'      => array( 'label' => __( 'ZIP / postal code', 'bizpro-job-feeds' ) ),
			'applyUrl'        => array(
				'label'  => __( 'Apply URL', 'bizpro-job-feeds' ),
				'unique' => 'warning',
			),
			'jobtype'         => array(
				'label'   => __( 'Employment type', 'bizpro-job-feeds' ),
				'allowed' => array( 'FULL_TIME', 'PART_TIME', 'CONTRACT', 'TEMPORARY', 'VOLUNTEER', 'INTERNSHIP', 'OTHER' ),
			),
			'experienceLevel' => array(
				'label'   => __( 'Experience level', 'bizpro-job-feeds' ),
				'allowed' => array( 'INTERNSHIP', 'ENTRY_LEVEL', 'ASSOCIATE', 'MID_SENIOR_LEVEL', 'DIRECTOR', 'EXECUTIVE', 'NOT_APPLICABLE' ),
			),
			'workplaceTypes'  => array(
				'label'   => __( 'Workplace type', 'bizpro-job-feeds' ),
				'allowed' => array( 'On-site', 'Hybrid', 'Remote' ),
			),
			'expirationDate'  => array( 'label' => __( 'Expiration date', 'bizpro-job-feeds' ) ),
			'industryCodes'   => array( 'label' => __( 'LinkedIn industry codes', 'bizpro-job-feeds' ) ),
			'jobFunctions'    => array( 'label' => __( 'LinkedIn job function codes', 'bizpro-job-feeds' ) ),
		);
	}

	public function default_fields() {
		return array(
			array( 'element' => 'partnerJobId', 'source' => 'post', 'key' => 'ID' ),
			array( 'element' => 'company', 'source' => 'static', 'key' => BizPro_Job_Feeds_Options::company_name() ),
			array( 'element' => 'title', 'source' => 'post', 'key' => 'post_title', 'transform' => 'text' ),
			array( 'element' => 'description', 'source' => 'post', 'key' => 'post_content', 'transform' => 'clean_html' ),
			array( 'element' => 'location', 'source' => 'meta', 'key' => 'location', 'transform' => 'text' ),
			array( 'element' => 'applyUrl', 'source' => 'post', 'key' => 'permalink' ),
			array( 'element' => 'jobtype', 'source' => 'static', 'key' => 'FULL_TIME' ),
			array( 'element' => 'experienceLevel', 'source' => 'static', 'key' => 'ENTRY_LEVEL' ),
			array( 'element' => 'workplaceTypes', 'source' => 'static', 'key' => 'On-site' ),
		);
	}

	/**
	 * A complete mapping for Built-in Jobs, so a new LinkedIn feed on the
	 * built-in post type needs no manual mapping.
	 *
	 * @param string $post_type Post type.
	 * @return array[]|null
	 */
	public function default_fields_for( $post_type ) {
		if ( BizPro_Job_Feeds_Jobs::POST_TYPE !== $post_type ) {
			return null;
		}
		$m = function ( $name ) {
			return BizPro_Job_Feeds_Job_Fields::meta_key( $name );
		};
		return array(
			array( 'element' => 'partnerJobId', 'source' => 'post', 'key' => 'ID' ),
			array( 'element' => 'company', 'source' => 'template', 'key' => '{meta:' . $m( 'company_name' ) . '|site:company}', 'transform' => 'text' ),
			array( 'element' => 'title', 'source' => 'post', 'key' => 'post_title', 'transform' => 'text' ),
			array( 'element' => 'description', 'source' => 'post', 'key' => 'post_content', 'transform' => 'clean_html' ),
			array( 'element' => 'location', 'source' => 'template', 'key' => '{meta:' . $m( 'city' ) . '}, {meta:' . $m( 'region' ) . '}', 'transform' => 'text' ),
			array( 'element' => 'city', 'source' => 'meta', 'key' => $m( 'city' ), 'transform' => 'text' ),
			array( 'element' => 'state', 'source' => 'meta', 'key' => $m( 'region' ), 'transform' => 'text' ),
			array( 'element' => 'country', 'source' => 'meta', 'key' => $m( 'country' ) ),
			array( 'element' => 'postalCode', 'source' => 'meta', 'key' => $m( 'postal_code' ), 'transform' => 'text' ),
			array( 'element' => 'applyUrl', 'source' => 'template', 'key' => '{meta:' . $m( 'apply_url' ) . '|post:permalink}' ),
			array( 'element' => 'jobtype', 'source' => 'meta', 'key' => $m( 'job_type' ), 'transform' => 'enum' ),
			array( 'element' => 'experienceLevel', 'source' => 'meta', 'key' => $m( 'experience' ), 'transform' => 'enum' ),
			array(
				'element' => 'workplaceTypes',
				'source'  => 'meta',
				'key'     => $m( 'workplace' ),
				'map'     => "onsite => On-site\nhybrid => Hybrid\nremote => Remote",
			),
		);
	}

	public function header_elements( $feed ) {
		return array(
			'lastBuildDate' => gmdate( 'D, d M Y H:i:s' ) . ' GMT',
			'publisherUrl'  => BizPro_Job_Feeds_Options::company_url(),
			'publisher'     => BizPro_Job_Feeds_Options::company_name(),
		);
	}
}
