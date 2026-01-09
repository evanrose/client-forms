
<?php
$args = $args['args'];
$fields = $args['fields'] ?? null;

$md = 4;
$lg = 4;
$mdc = 4;
$lgc = 4;
if( isset( $fields['layout'] ) && $fields['layout'] == 'Medium' ) {
	$md = 3;
	$lg = 3;
	$mdc = 6;
	$ldc = 6;
}
if( isset( $fields['layout'] ) && $fields['layout'] == 'Wide' ) {
	$md = 2;
	$lg = 2;
	$mdc = 8;
	$ldc = 8;
}
if( isset( $fields['layout'] ) && $fields['layout'] == 'Extra Wide') {
	$md = 1;
	$lg = 1;
	$mdc = 10;
	$lcd = 10;
}
?>

<div class="row client-form-container">
    <div class="col d-none d-md-block col-md-<?php echo $md; ?> col-lg-<?php echo $lg; ?>">
        <?php 
			if( isset( $fields['display_sidebar_menu'] ) && $fields['display_sidebar_menu'] == true ) {

				echo '<h3 class="menu-header">Account</h3>';

				wp_nav_menu( array( 
					'menu' => 'CLIENT Forms Menu',
					'theme_location'  => 'account-menu',
				) );
			} 
		?>
    </div>

    <div class="col col-sm-12 col-md-<?php echo $mdc; ?> col-lg-<?php echo $mdc; ?>">
		<div class="container content-container">
			<div class="row">
				<?php the_content(); ?>
			</div>
		</div>
		<div class="container">
			<div class="row">
				<h2><?php the_title(); ?></h2>
			</div>
		</div>