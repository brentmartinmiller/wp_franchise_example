<?php
/**
 * Template: Single Franchise Location.
 *
 * Overrides the plugin's default template with Bootstrap-styled layout.
 * Uses plugin data via FLM\Schema::get_location_meta().
 *
 * @package Franchise_Child
 */

// phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- Must match CPT slug for WP template hierarchy.

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();

	$flm_post_id = get_the_ID();
	$meta        = FLM\Schema::get_location_meta( $flm_post_id );

	// Build full address for display and directions link.
	$address_parts = array_filter( [
		$meta['city'],
		$meta['state'],
	] );
	$city_state_zip = trim( implode( ', ', $address_parts ) . ' ' . $meta['zip'] );
	$full_address   = trim( $meta['address'] . ', ' . $city_state_zip, ', ' );
	$directions_url = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode( $full_address );
	$has_coords     = $meta['latitude'] && $meta['longitude'];
	?>

	<main class="location-page py-4 bg-light">
		<div class="container">

			<!-- Breadcrumb -->
			<nav aria-label="breadcrumb" class="mb-4">
				<ol class="breadcrumb">
					<li class="breadcrumb-item">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'franchise-child' ); ?></a>
					</li>
					<li class="breadcrumb-item">
						<a href="<?php echo esc_url( get_post_type_archive_link( 'franchise_location' ) ); ?>"><?php esc_html_e( 'Locations', 'franchise-child' ); ?></a>
					</li>
					<li class="breadcrumb-item active" aria-current="page">
						<?php the_title(); ?>
					</li>
				</ol>
			</nav>

			<div class="row g-4 mb-4">

				<!-- Map Section -->
				<div class="col-lg-8">
					<div class="card location-card">
						<div class="card-body p-0">
							<?php if ( $has_coords ) : ?>
								<div
									id="flm-single-location-map"
									class="flm-single-map-container"
									data-lat="<?php echo esc_attr( $meta['latitude'] ); ?>"
									data-lng="<?php echo esc_attr( $meta['longitude'] ); ?>"
									data-title="<?php echo esc_attr( get_the_title() ); ?>"
								></div>
							<?php else : ?>
								<div class="ratio ratio-16x9 bg-light d-flex align-items-center justify-content-center">
									<p class="text-muted mb-0"><?php esc_html_e( 'Map not available', 'franchise-child' ); ?></p>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<!-- Location Details Sidebar -->
				<div class="col-lg-4">
					<div class="card location-card">
						<div class="card-body">
							<h1 class="h3 mb-3"><?php the_title(); ?></h1>

							<div class="mt-4">
								<?php if ( $meta['address'] || $city_state_zip ) : ?>
									<div class="d-flex gap-3 mb-3">
										<i class="bi bi-geo-alt text-muted flex-shrink-0"></i>
										<div>
											<?php if ( $meta['address'] ) : ?>
												<p class="mb-0"><?php echo esc_html( $meta['address'] ); ?></p>
											<?php endif; ?>
											<?php if ( $city_state_zip ) : ?>
												<p class="text-muted mb-0"><?php echo esc_html( $city_state_zip ); ?></p>
											<?php endif; ?>
										</div>
									</div>
								<?php endif; ?>

								<?php if ( $meta['phone'] ) : ?>
									<div class="d-flex gap-3 mb-3">
										<i class="bi bi-telephone text-muted flex-shrink-0"></i>
										<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $meta['phone'] ) ); ?>"
											class="text-primary text-decoration-none">
											<?php echo esc_html( $meta['phone'] ); ?>
										</a>
									</div>
								<?php endif; ?>

								<?php if ( $meta['hours'] ) : ?>
									<div class="d-flex gap-3 mb-3">
										<i class="bi bi-clock text-muted flex-shrink-0"></i>
										<div>
											<p class="fw-semibold mb-1"><?php esc_html_e( 'Hours', 'franchise-child' ); ?></p>
											<div class="text-muted small">
												<?php echo wp_kses_post( $meta['hours'] ); ?>
											</div>
										</div>
									</div>
								<?php endif; ?>

								<?php if ( $meta['services'] ) : ?>
									<div class="d-flex gap-3 mb-3">
										<i class="bi bi-tags text-muted flex-shrink-0"></i>
										<div>
											<p class="fw-semibold mb-1"><?php esc_html_e( 'Services', 'franchise-child' ); ?></p>
											<div class="text-muted small">
												<?php echo wp_kses_post( $meta['services'] ); ?>
											</div>
										</div>
									</div>
								<?php endif; ?>
							</div>

							<hr>

							<?php if ( $has_coords ) : ?>
								<a href="<?php echo esc_url( $directions_url ); ?>"
									class="btn btn-primary w-100"
									target="_blank"
									rel="noopener noreferrer">
									<i class="bi bi-geo-alt me-2"></i><?php esc_html_e( 'Get Directions', 'franchise-child' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>

			<?php
			$content = get_the_content();
			if ( trim( $content ) || has_post_thumbnail() ) :
				?>
				<!-- About This Location -->
				<div class="row">
					<div class="col-12">
						<div class="card location-card">
							<div class="card-body">
								<h3 class="h4 mb-4"><?php esc_html_e( 'About This Location', 'franchise-child' ); ?></h3>

								<?php if ( has_post_thumbnail() ) : ?>
									<div class="mb-4">
										<?php
										the_post_thumbnail( 'large', [
											'class' => 'img-fluid rounded',
											'alt'   => esc_attr( get_the_title() ),
										] );
										?>
									</div>
								<?php endif; ?>

								<?php if ( trim( $content ) ) : ?>
									<div class="text-muted">
										<?php the_content(); ?>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>

		</div>
	</main>

	<?php
	// Enqueue Leaflet assets for the single location map.
	if ( $has_coords && defined( 'FLM_VERSION' ) ) :
		wp_enqueue_style( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css', [], '1.9.4' );
		wp_enqueue_script( 'leaflet', 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', [], '1.9.4', true );
		wp_enqueue_script(
			'flm-single-map',
			FLM_PLUGIN_URL . 'assets/js/single-map.js',
			[ 'leaflet' ],
			FLM_VERSION,
			true
		);
	endif;
	?>

<?php endwhile; ?>

<?php get_footer(); ?>
