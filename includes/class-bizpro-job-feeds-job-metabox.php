<?php
/**
 * Classic editor fallback for Built-in Jobs: a "Job details" meta box with the
 * standard job fields (see BizPro_Job_Feeds_Job_Fields), shown only when a job is
 * edited without the block editor, for example with the Classic Editor
 * plugin. The block editor uses its own sidebar (BizPro_Job_Feeds_Job_Editor).
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

/**
 * "Job details" meta box for the classic editor.
 */
class BizPro_Job_Feeds_Job_Metabox {

	const NONCE_ACTION = 'bizpro_job_feeds_job_metabox_save';
	const NONCE_NAME   = 'bizpro_job_feeds_job_metabox_nonce';

	/** Prefix for the form input names, followed by the field's short name. */
	const INPUT_PREFIX = 'bizpro_job_feeds_job_';

	/** Hook the meta box into the classic editor and the job save. */
	public static function init() {
		add_action( 'add_meta_boxes_' . BizPro_Job_Feeds_Jobs::POST_TYPE, array( __CLASS__, 'add' ) );
		add_action( 'save_post_' . BizPro_Job_Feeds_Jobs::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'styles' ) );
	}

	/**
	 * Layout for the meta box, added as an inline style on the job edit screens.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function styles( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || BizPro_Job_Feeds_Jobs::POST_TYPE !== $screen->post_type || $screen->is_block_editor() ) {
			return;
		}
		wp_register_style( 'bizpro-job-feeds-job-metabox', false, array(), BIZPRO_JOB_FEEDS_VERSION );
		wp_enqueue_style( 'bizpro-job-feeds-job-metabox' );
		wp_add_inline_style( 'bizpro-job-feeds-job-metabox', self::css() );
	}

	/** @return string Meta box CSS. */
	private static function css() {
		return '.bizpro-job-feeds-job-fields fieldset { margin: 0 0 16px; padding: 0; border: 0; min-width: 0; }'
			. '.bizpro-job-feeds-job-fields fieldset:last-child { margin-bottom: 0; }'
			. '.bizpro-job-feeds-job-fields legend { padding: 0; margin: 0 0 8px; font-size: 14px; font-weight: 600; }'
			. '.bizpro-job-feeds-job-fields__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 20px; }'
			. '.bizpro-job-feeds-job-fields__field label { display: block; margin-bottom: 4px; font-weight: 500; }'
			. '.bizpro-job-feeds-job-fields__field input, .bizpro-job-feeds-job-fields__field select { width: 100%; max-width: 100%; }'
			. '.bizpro-job-feeds-job-fields__field .description { margin: 4px 0 0; }'
			. '.bizpro-job-feeds-job-fields__code { text-transform: uppercase; }'
			. '#side-sortables .bizpro-job-feeds-job-fields__grid { grid-template-columns: minmax(0, 1fr); }'
			. '@media (max-width: 782px) { .bizpro-job-feeds-job-fields__grid { grid-template-columns: minmax(0, 1fr); } }';
	}

	/**
	 * Add the meta box, unless the job is being edited in the block editor.
	 *
	 * @param WP_Post $post Job being edited.
	 */
	public static function add( $post ) {
		if ( use_block_editor_for_post( $post ) ) {
			return;
		}
		add_meta_box(
			'bizpro-job-feeds-job-details',
			__( 'Job details', 'bizpro-job-feeds' ),
			array( __CLASS__, 'render' ),
			BizPro_Job_Feeds_Jobs::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Print the meta box: one fieldset per field group.
	 *
	 * @param WP_Post $post Job being edited.
	 */
	public static function render( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$groups = BizPro_Job_Feeds_Job_Fields::groups();
		$fields = array_fill_keys( array_keys( $groups ), array() );
		$other  = array();
		foreach ( BizPro_Job_Feeds_Job_Fields::all() as $name => $field ) {
			if ( isset( $field['group'] ) && isset( $fields[ $field['group'] ] ) ) {
				$fields[ $field['group'] ][ $name ] = $field;
			} else {
				$other[ $name ] = $field;
			}
		}
		if ( $other ) {
			$groups['other'] = _x( 'Other', 'group of job fields', 'bizpro-job-feeds' );
			$fields['other'] = $other;
		}
		?>
		<div class="bizpro-job-feeds-job-fields">
			<?php foreach ( $groups as $group_id => $group_label ) : ?>
				<?php
				if ( empty( $fields[ $group_id ] ) ) {
					continue;
				}
				?>
				<fieldset>
					<legend><?php echo esc_html( $group_label ); ?></legend>
					<div class="bizpro-job-feeds-job-fields__grid">
						<?php
						foreach ( $fields[ $group_id ] as $name => $field ) {
							$value = get_post_meta( $post->ID, BizPro_Job_Feeds_Job_Fields::meta_key( $name ), true );
							self::render_field( $name, $field, is_scalar( $value ) ? (string) $value : '' );
						}
						?>
					</div>
				</fieldset>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Print one labelled input, select or text field, with its help text.
	 *
	 * @param string $name  Field short name.
	 * @param array  $field Field definition.
	 * @param string $value Current value.
	 */
	private static function render_field( $name, array $field, $value ) {
		$id          = 'bizpro-job-feeds-job-' . str_replace( '_', '-', $name );
		$input_name  = self::INPUT_PREFIX . $name;
		$type        = isset( $field['type'] ) ? $field['type'] : 'text';
		$label       = isset( $field['label'] ) ? $field['label'] : $name;
		$help        = isset( $field['help'] ) ? (string) $field['help'] : '';
		$placeholder = isset( $field['placeholder'] ) ? (string) $field['placeholder'] : '';
		$help_id     = $id . '-help';
		?>
		<div class="bizpro-job-feeds-job-fields__field">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
			<?php if ( 'select' === $type ) : ?>
				<select
					id="<?php echo esc_attr( $id ); ?>"
					name="<?php echo esc_attr( $input_name ); ?>"
					<?php if ( '' !== $help ) : ?>
						aria-describedby="<?php echo esc_attr( $help_id ); ?>"
					<?php endif; ?>
				>
					<option value="">&mdash;</option>
					<?php foreach ( isset( $field['options'] ) ? (array) $field['options'] : array() as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, (string) $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
					<?php endforeach; ?>
				</select>
			<?php else : ?>
				<?php
				$attrs = array(
					'type' => 'text',
				);
				switch ( $type ) {
					case 'url':
					case 'email':
					case 'date':
						$attrs['type'] = $type;
						break;
					case 'number':
						$attrs['type']      = 'number';
						$attrs['step']      = 'any';
						$attrs['min']       = '0';
						$attrs['inputmode'] = 'decimal';
						break;
					case 'country':
					case 'currency':
						$attrs['maxlength']      = 'country' === $type ? '2' : '3';
						$attrs['class']          = 'bizpro-job-feeds-job-fields__code';
						$attrs['autocapitalize'] = 'characters';
						$attrs['spellcheck']     = 'false';
						break;
				}
				if ( '' !== $placeholder ) {
					$attrs['placeholder'] = $placeholder;
				}
				if ( '' !== $help ) {
					$attrs['aria-describedby'] = $help_id;
				}
				?>
				<input
					id="<?php echo esc_attr( $id ); ?>"
					name="<?php echo esc_attr( $input_name ); ?>"
					value="<?php echo esc_attr( $value ); ?>"
					<?php foreach ( $attrs as $attr => $attr_value ) : ?>
						<?php echo esc_attr( $attr ); ?>="<?php echo esc_attr( $attr_value ); ?>"
					<?php endforeach; ?>
				/>
			<?php endif; ?>
			<?php if ( '' !== $help ) : ?>
				<p class="description" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $help ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Save the submitted fields. Fields missing from the request are left as
	 * they are; a field cleaned to '' is deleted.
	 *
	 * @param int $post_id Job ID.
	 */
	public static function save( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE_NAME ] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( BizPro_Job_Feeds_Job_Fields::all() as $name => $field ) {
			$input = self::INPUT_PREFIX . $name;
			if ( ! isset( $_POST[ $input ] ) ) {
				continue;
			}
			// Cleaned for its field type by BizPro_Job_Feeds_Job_Fields::sanitize().
			$value = BizPro_Job_Feeds_Job_Fields::sanitize( wp_unslash( $_POST[ $input ] ), $field ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$key   = BizPro_Job_Feeds_Job_Fields::meta_key( $name );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				// update_post_meta() unslashes its value, so slash it first.
				update_post_meta( $post_id, $key, wp_slash( $value ) );
			}
		}
	}
}
