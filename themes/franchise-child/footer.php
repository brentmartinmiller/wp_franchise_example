<footer class="site-footer mt-5">
	<div class="container">
		<div class="row g-4">
			<div class="col-md-4">
				<div class="d-flex align-items-center gap-2 mb-3">
					<i class="bi bi-geo-alt-fill text-primary fs-4"></i>
					<h5 class="mb-0"><?php bloginfo( 'name' ); ?></h5>
				</div>
				<p class="text-muted"><?php bloginfo( 'description' ); ?></p>
			</div>

			<div class="col-md-4">
				<h5 class="mb-3"><?php esc_html_e( 'Quick Links', 'franchise-child' ); ?></h5>
				<?php
				wp_nav_menu( [
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'list-unstyled',
					'fallback_cb'    => false,
					'depth'          => 1,
				] );
				?>
			</div>

			<div class="col-md-4">
				<h5 class="mb-3"><?php esc_html_e( 'Contact', 'franchise-child' ); ?></h5>
				<?php if ( is_active_sidebar( 'footer-contact' ) ) : ?>
					<?php dynamic_sidebar( 'footer-contact' ); ?>
				<?php endif; ?>
			</div>
		</div>

		<hr class="border-secondary my-4">

		<div class="text-center text-muted small pb-3">
			<p>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'All rights reserved.', 'franchise-child' ); ?></p>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
