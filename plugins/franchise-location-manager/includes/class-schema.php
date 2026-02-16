<?php
/**
 * JSON-LD and SEO meta output for franchise locations.
 *
 * @package Franchise_Location_Manager
 */

namespace FLM;

defined( 'ABSPATH' ) || exit;

/**
 * Outputs LocalBusiness JSON-LD structured data on single location pages.
 */
class Schema {

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'wp_head', [ __CLASS__, 'output_jsonld' ] );
		add_action( 'wp_head', [ __CLASS__, 'output_meta_description' ], 1 );
		add_filter( 'document_title_parts', [ __CLASS__, 'override_document_title' ] );
	}

	/**
	 * Output <meta name="description"> on single location pages.
	 *
	 * @return void
	 */
	public static function output_meta_description(): void {
		if ( ! is_singular( 'franchise_location' ) ) {
			return;
		}

		$description = get_post_meta( get_the_ID(), '_flm_meta_description', true );
		if ( $description ) {
			printf(
				'<meta name="description" content="%s" />' . "\n",
				esc_attr( $description )
			);
		}
	}

	/**
	 * Override the document title with the SEO title if set.
	 *
	 * @param array $title_parts The document title parts.
	 * @return array
	 */
	public static function override_document_title( array $title_parts ): array {
		if ( is_singular( 'franchise_location' ) ) {
			$seo_title = get_post_meta( get_the_ID(), '_flm_seo_title', true );
			if ( $seo_title ) {
				$title_parts['title'] = $seo_title;
			}
		}
		return $title_parts;
	}

	/**
	 * Print JSON-LD script tag on single franchise_location pages.
	 *
	 * @return void
	 */
	public static function output_jsonld(): void {
		if ( ! is_singular( 'franchise_location' ) ) {
			return;
		}

		$post_id = get_the_ID();
		$meta    = self::get_location_meta( $post_id );

		$schema = [
			'@context' => 'https://schema.org',
			'@type'    => 'LocalBusiness',
			'name'     => get_the_title( $post_id ),
			'url'      => get_permalink( $post_id ),
		];

		// Address.
		if ( $meta['address'] || $meta['city'] || $meta['state'] || $meta['zip'] ) {
			$schema['address'] = [
				'@type'           => 'PostalAddress',
				'streetAddress'   => $meta['address'],
				'addressLocality' => $meta['city'],
				'addressRegion'   => $meta['state'],
				'postalCode'      => $meta['zip'],
				'addressCountry'  => 'US',
			];
		}

		if ( $meta['phone'] ) {
			$schema['telephone'] = $meta['phone'];
		}

		if ( $meta['hours'] ) {
			$schema['openingHours'] = $meta['hours'];
		}

		// Geo-coordinates.
		if ( $meta['latitude'] && $meta['longitude'] ) {
			$schema['geo'] = [
				'@type'     => 'GeoCoordinates',
				'latitude'  => (float) $meta['latitude'],
				'longitude' => (float) $meta['longitude'],
			];
		}

		// Description: prefer the meta description, fall back to excerpt.
		$description = ! empty( $meta['meta_description'] )
			? $meta['meta_description']
			: wp_strip_all_tags( get_the_excerpt( $post_id ) );
		if ( $description ) {
			$schema['description'] = $description;
		}

		// Featured image.
		$thumb = get_the_post_thumbnail_url( $post_id, 'full' );
		if ( $thumb ) {
			$schema['image'] = $thumb;
		}

		printf(
			'<script type="application/ld+json">%s</script>' . "\n",
			wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG )
		);
	}

	/**
	 * Retrieve all location meta for a post.
	 *
	 * @param int $post_id The post ID.
	 * @return array
	 */
	public static function get_location_meta( int $post_id ): array {
		$meta = [];
		foreach ( array_keys( Meta_Boxes::FIELDS ) as $key ) {
			$meta[ $key ] = get_post_meta( $post_id, '_flm_' . $key, true );
		}
		return $meta;
	}
}
