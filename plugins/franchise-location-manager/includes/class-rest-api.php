<?php
/**
 * REST API endpoint for franchise locations.
 *
 * @package Franchise_Location_Manager
 */

namespace FLM;

defined( 'ABSPATH' ) || exit;

/**
 * Custom REST API endpoint: /wp-json/franchise/v1/locations
 *
 * Supports optional zip-code radius filtering using the Haversine formula
 * with a secure $wpdb->prepare() query.
 */
class REST_API {

	const NAMESPACE = 'franchise/v1';

	/**
	 * Fields excluded from the public API response (internal/SEO-only).
	 */
	const HIDDEN_FIELDS = [ 'seo_title', 'meta_description' ];

	/**
	 * Hook into WordPress.
	 *
	 * @return void
	 */
	public static function register(): void {
		add_action( 'rest_api_init', [ __CLASS__, 'register_routes' ] );
	}

	/**
	 * Register the /locations REST route.
	 *
	 * @return void
	 */
	public static function register_routes(): void {
		register_rest_route(
			self::NAMESPACE,
			'/locations',
			[
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => [ __CLASS__, 'get_locations' ],
				'permission_callback' => '__return_true', // Public read endpoint.
				'args'                => [
					'zip'      => [
						'type'              => 'string',
						'sanitize_callback' => function ( $val ) {
							return preg_replace( '/[^\d]/', '', $val );
						},
						'validate_callback' => function ( $val ) {
							return empty( $val ) || preg_match( '/^\d{5}$/', $val );
						},
					],
					'radius'   => [
						'type'              => 'number',
						'default'           => 25,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $val ) {
							return is_numeric( $val ) && $val > 0 && $val <= 500;
						},
					],
					'per_page' => [
						'type'              => 'integer',
						'default'           => 20,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $val ) {
							return is_numeric( $val ) && $val > 0 && $val <= 100;
						},
					],
					'page'     => [
						'type'              => 'integer',
						'default'           => 1,
						'sanitize_callback' => 'absint',
						'validate_callback' => function ( $val ) {
							return is_numeric( $val ) && $val > 0;
						},
					],
				],
			]
		);
	}

	/**
	 * Handle GET /franchise/v1/locations.
	 *
	 * @param \WP_REST_Request $request The incoming request.
	 * @return \WP_REST_Response
	 */
	public static function get_locations( \WP_REST_Request $request ): \WP_REST_Response {
		$zip    = $request->get_param( 'zip' );
		$radius = (int) $request->get_param( 'radius' );

		// If zip code filtering is requested, geocode the zip first.
		if ( $zip ) {
			$origin = self::geocode_zip( $zip );
			if ( ! $origin ) {
				return new \WP_REST_Response(
					[ 'message' => 'Could not geocode the provided zip code.' ],
					400
				);
			}
			return self::query_by_radius( $origin['lat'], $origin['lng'], $radius, $request );
		}

		// Default: return all published locations.
		return self::query_all( $request );
	}

	/**
	 * Return all locations (paginated).
	 *
	 * @param \WP_REST_Request $request The incoming request.
	 * @return \WP_REST_Response
	 */
	private static function query_all( \WP_REST_Request $request ): \WP_REST_Response {
		$args = [
			'post_type'      => 'franchise_location',
			'post_status'    => 'publish',
			'posts_per_page' => min( (int) $request->get_param( 'per_page' ), 100 ),
			'paged'          => (int) $request->get_param( 'page' ),
		];

		$query     = new \WP_Query( $args );
		$locations = array_map( [ __CLASS__, 'format_location' ], $query->posts );

		return new \WP_REST_Response(
			[
				'locations'   => $locations,
				'total'       => (int) $query->found_posts,
				'total_pages' => (int) $query->max_num_pages,
			]
		);
	}

	/**
	 * Query locations within a radius using the Haversine formula.
	 *
	 * Uses $wpdb->prepare() for full SQL injection protection.
	 *
	 * @param float            $lat     Origin latitude.
	 * @param float            $lng     Origin longitude.
	 * @param int              $radius  Search radius in miles.
	 * @param \WP_REST_Request $request The incoming request.
	 * @return \WP_REST_Response
	 */
	private static function query_by_radius(
		float $lat,
		float $lng,
		int $radius,
		\WP_REST_Request $request
	): \WP_REST_Response {
		global $wpdb;

		$per_page = min( (int) $request->get_param( 'per_page' ), 100 );
		$page     = max( 1, (int) $request->get_param( 'page' ) );
		$offset   = ( $page - 1 ) * $per_page;

		// Haversine formula: distance in miles.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare(
			"SELECT p.ID,
					lat_meta.meta_value AS latitude,
					lng_meta.meta_value AS longitude,
					(
						3959 * ACOS(
							COS( RADIANS( %f ) )
							* COS( RADIANS( CAST( lat_meta.meta_value AS DECIMAL(10,7) ) ) )
							* COS( RADIANS( CAST( lng_meta.meta_value AS DECIMAL(10,7) ) ) - RADIANS( %f ) )
							+ SIN( RADIANS( %f ) )
							* SIN( RADIANS( CAST( lat_meta.meta_value AS DECIMAL(10,7) ) ) )
						)
					) AS distance
			 FROM {$wpdb->posts} p
			 INNER JOIN {$wpdb->postmeta} lat_meta
				 ON p.ID = lat_meta.post_id AND lat_meta.meta_key = '_flm_latitude'
			 INNER JOIN {$wpdb->postmeta} lng_meta
				 ON p.ID = lng_meta.post_id AND lng_meta.meta_key = '_flm_longitude'
			 WHERE p.post_type   = 'franchise_location'
			   AND p.post_status = 'publish'
			   AND lat_meta.meta_value != ''
			   AND lng_meta.meta_value != ''
			 HAVING distance <= %d
			 ORDER BY distance ASC
			 LIMIT %d OFFSET %d",
			$lat,
			$lng,
			$lat,
			$radius,
			$per_page,
			$offset
		);
		// phpcs:enable

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results   = $wpdb->get_results( $sql );
		$locations = [];

		if ( $results ) {
			foreach ( $results as $row ) {
				$location             = self::format_location( get_post( $row->ID ) );
				$location['distance'] = round( (float) $row->distance, 2 );
				$locations[]          = $location;
			}
		}

		return new \WP_REST_Response(
			[
				'locations' => $locations,
				'origin'    => [
					'lat' => $lat,
					'lng' => $lng,
				],
				'radius'    => $radius,
				'total'     => count( $locations ),
			]
		);
	}

	/**
	 * Format a single location post into an API response array.
	 *
	 * @param \WP_Post $post The location post object.
	 * @return array
	 */
	public static function format_location( \WP_Post $post ): array {
		$meta = Schema::get_location_meta( $post->ID );

		$data = [
			'id'        => $post->ID,
			'title'     => $post->post_title,
			'permalink' => get_permalink( $post->ID ),
			'latitude'  => $meta['latitude'] ? (float) $meta['latitude'] : null,
			'longitude' => $meta['longitude'] ? (float) $meta['longitude'] : null,
			'thumbnail' => get_the_post_thumbnail_url( $post->ID, 'medium' ) ? get_the_post_thumbnail_url( $post->ID, 'medium' ) : null,
		];

		foreach ( $meta as $key => $value ) {
			if ( in_array( $key, self::HIDDEN_FIELDS, true ) || isset( $data[ $key ] ) ) {
				continue;
			}
			$data[ $key ] = $value;
		}

		return $data;
	}

	/**
	 * Geocode a US zip code to lat/lng.
	 *
	 * Uses the free Zippopotam.us API (no key required).
	 * In production you'd swap this for Google Geocoding or a local zip table.
	 *
	 * @param string $zip The 5-digit US zip code.
	 * @return array|null Array with 'lat' and 'lng' keys, or null on failure.
	 */
	private static function geocode_zip( string $zip ): ?array {
		$transient_key = 'flm_zip_' . $zip;
		$cached        = get_transient( $transient_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$url      = 'https://api.zippopotam.us/us/' . $zip;
		$response = wp_remote_get( $url, [ 'timeout' => 5 ] );

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['places'][0] ) ) {
			return null;
		}

		$place = $body['places'][0];
		$data  = [
			'lat' => (float) $place['latitude'],
			'lng' => (float) $place['longitude'],
		];

		// Cache for 30 days — zip coordinates don't change.
		set_transient( $transient_key, $data, 30 * DAY_IN_SECONDS );

		return $data;
	}
}
