<?php
/**
* Template Name: CLIENT Forms Default
*/

//This theme file handles those CLIENT Forms pages that don't require much if any customization.
is_client_forms_page( true );
$fields = get_fields();
$member = '';
if( isset( $_GET['member'] ) ) $member = wp_strip_all_tags( $_GET['member'] );
$data = client_get_data( $fields['endpoint'], $member );
$data['Data']['member'] = $member;
get_header();
?>

<?php get_template_part('includes/form-top', null, 
	[
		'fields' => $fields,
	]
); ?>		

<?php  	
	client_form( $fields["client_form"]->ID, $data['Data'], $data['Metadata'], $fields['update_endpoint_url'], $fields['update_method'] );
?>

<?php include('page-container-bottom.php'); ?>

<?php
get_sidebar();
get_footer();
