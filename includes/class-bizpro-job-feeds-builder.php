<?php
/**
 * Builds the XML for a feed.
 *
 * @package BizPro_Job_Feeds
 */

defined( 'ABSPATH' ) || exit;

class BizPro_Job_Feeds_Builder {

	/**
	 * Posts included in a feed.
	 *
	 * @param array $feed Feed settings.
	 * @return WP_Post[]
	 */
	public static function query_posts( array $feed ) {
		if ( ! isset( BizPro_Job_Feeds_Settings::post_types()[ $feed['post_type'] ] ) ) {
			return array(); // Saved before the type was made private, or before this check existed.
		}
		$args = array(
			'post_type'              => $feed['post_type'],
			'post_status'            => 'publish',
			'posts_per_page'         => $feed['limit'] > 0 ? (int) $feed['limit'] : -1,
			'orderby'                => $feed['orderby'],
			'order'                  => $feed['order'],
			'has_password'           => false,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'suppress_filters'       => false,
			'update_post_meta_cache' => true,
			'update_post_term_cache' => true,
		);

		$args = BizPro_Job_Feeds_Filters::apply( $args, $feed );

		/**
		 * Filter the WP_Query arguments for a feed, e.g. to leave out expired jobs.
		 *
		 * @param array $args Query arguments.
		 * @param array $feed Feed settings.
		 */
		$args = apply_filters( 'bizpro_job_feeds_feed_query_args', $args, $feed );

		$query = new WP_Query( $args );
		return $query->posts;
	}

	/**
	 * Values for every job in a feed.
	 *
	 * @param array $feed Feed settings.
	 * @return array[] Items: array( 'post_id' => int, 'values' => array( element => value ) ).
	 */
	public static function items( array $feed ) {
		$items = array();
		foreach ( self::query_posts( $feed ) as $post ) {
			$values = array();
			foreach ( $feed['fields'] as $row ) {
				$values[ $row['element'] ] = BizPro_Job_Feeds_Sources::resolve( $row, $post );
			}

			/**
			 * Filter all values of one job, e.g. to add or drop elements.
			 *
			 * @param array   $values element => value.
			 * @param WP_Post $post   Post.
			 * @param array   $feed   Feed settings.
			 */
			$values = apply_filters( 'bizpro_job_feeds_item_values', $values, $post, $feed );

			$items[] = array(
				'post_id' => $post->ID,
				'values'  => $values,
			);
		}
		return $items;
	}

	/**
	 * Full XML document for a feed.
	 *
	 * @param array      $feed  Feed settings.
	 * @param array|null $items Pre-built items (optional).
	 * @return string
	 */
	public static function build( array $feed, $items = null ) {
		$format = BizPro_Job_Feeds_Formats::get( $feed['format'] );
		$items  = null === $items ? self::items( $feed ) : $items;

		$xml = new XMLWriter();
		$xml->openMemory();
		$xml->setIndent( true );
		$xml->setIndentString( "\t" );
		$xml->startDocument( '1.0', 'UTF-8' );
		$xml->startElement( $format->root_element() );

		if ( ! empty( $feed['include_header'] ) ) {
			foreach ( $format->header_elements( $feed ) as $name => $value ) {
				self::write_element( $xml, $name, $value );
			}
		}

		foreach ( $items as $item ) {
			$xml->startElement( $format->item_element() );
			foreach ( $item['values'] as $name => $value ) {
				if ( '' === trim( (string) $value ) && ! empty( $feed['omit_empty'] ) ) {
					continue;
				}
				self::write_element( $xml, $name, $value );
			}
			$xml->endElement();
		}

		$xml->endElement();
		$xml->endDocument();

		return $xml->outputMemory();
	}

	/**
	 * Write <name><![CDATA[value]]></name>.
	 *
	 * @param XMLWriter $xml   Writer.
	 * @param string    $name  Element name.
	 * @param string    $value Value.
	 */
	private static function write_element( XMLWriter $xml, $name, $value ) {
		$xml->startElement( $name );
		$value = self::xml_safe( (string) $value );
		// "]]>" cannot appear inside CDATA; split it across two sections.
		$xml->writeRaw( '<![CDATA[' . str_replace( ']]>', ']]]]><![CDATA[>', $value ) . ']]>' );
		$xml->endElement();
	}

	/**
	 * Remove bytes that are not valid in XML 1.0.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function xml_safe( $value ) {
		$value = wp_check_invalid_utf8( $value, true );
		return (string) preg_replace( '/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value );
	}
}
