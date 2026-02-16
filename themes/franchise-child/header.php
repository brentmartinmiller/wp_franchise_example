<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<header class="site-header">
	<div class="container">
		<div class="d-flex justify-content-between align-items-center">
			<div class="d-flex align-items-center gap-2">
				<i class="bi bi-geo-alt-fill text-primary fs-2"></i>
				<div>
					<h1 class="h4 mb-0 fw-bold">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a>
					</h1>
					<p class="text-muted small mb-0"><?php bloginfo( 'description' ); ?></p>
				</div>
			</div>

			<nav class="navbar navbar-expand-lg d-none d-md-block">
				<?php
				wp_nav_menu( [
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'navbar-nav gap-3',
					'fallback_cb'    => false,
					'depth'          => 1,
				] );
				?>
			</nav>

			<button class="btn d-md-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
				<i class="bi bi-list fs-4"></i>
			</button>
		</div>

		<div class="collapse d-md-none mt-3" id="navbarNav">
			<?php
			wp_nav_menu( [
				'theme_location' => 'primary',
				'container'      => 'nav',
				'menu_class'     => 'navbar-nav',
				'fallback_cb'    => false,
				'depth'          => 1,
			] );
			?>
		</div>
	</div>
</header>
