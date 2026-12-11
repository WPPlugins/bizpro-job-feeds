<?php
/**
 * REST controller for Built-in Jobs (/wp/v2/bizpro-job-feeds-jobs).
 *
 * The block editor needs the post type in the REST API, but the job fields
 * (salary, apply email, internal reference...) are for editors: the public
 * gets only what an admin chooses to put in a feed. So:
 *
 * - Job fields (meta) are only returned in the "edit" context, which already
 *   requires permission to edit the job.
 * - When jobs have no public pages, only people who can edit posts may read
 *   jobs through the API at all.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

/**
 * Posts controller with private job fields.
 */
class BizPro_Job_Feeds_Jobs_REST_Controller extends WP_REST_Posts_Controller {

	/**
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		$check = parent::get_items_permissions_check( $request );
		return true === $check ? $this->check_private_jobs() : $check;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @return bool|WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		$check = parent::get_item_permissions_check( $request );
		return true === $check ? $this->check_private_jobs() : $check;
	}

	/**
	 * Feed-only jobs (no public pages) are not readable by visitors.
	 *
	 * @return true|WP_Error
	 */
	private function check_private_jobs() {
		$type = get_post_type_object( BizPro_Job_Feeds_Jobs::POST_TYPE );
		if ( BizPro_Job_Feeds_Jobs::is_public() || ( $type && current_user_can( $type->cap->edit_posts ) ) ) {
			return true;
		}
		return new WP_Error(
			'rest_forbidden',
			__( 'Sorry, you are not allowed to view jobs.', 'bizpro-job-feeds' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Leave the job fields out unless the job is being edited.
	 *
	 * @param WP_Post         $item    Post.
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function prepare_item_for_response( $item, $request ) {
		$response = parent::prepare_item_for_response( $item, $request );
		if ( 'edit' === $request['context'] && current_user_can( 'edit_post', $item->ID ) ) {
			return $response;
		}
		$data = $response->get_data();
		if ( isset( $data['meta'] ) && is_array( $data['meta'] ) ) {
			foreach ( array_keys( $data['meta'] ) as $key ) {
				if ( 0 === strpos( $key, BizPro_Job_Feeds_Job_Fields::PREFIX ) ) {
					unset( $data['meta'][ $key ] );
				}
			}
			$response->set_data( $data );
		}
		return $response;
	}
}
