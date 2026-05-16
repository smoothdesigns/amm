<?php

// Register Meeting CPT.
function amm_register_meeting_cpt() {

	$labels = array(
		'name' => _x( 'Meetings', 'Post Type General Name', 'amm' ),
		'singular_name' => _x( 'Meeting', 'Post Type Singular Name', 'amm' ),
		'menu_name' => __( 'Meetings', 'amm' ),
		'name_admin_bar' => __( 'Meeting', 'amm' ),
		'archives' => __( 'Meeting Archives', 'amm' ),
		'attributes' => __( 'Meeting Attributes', 'amm' ),
		'parent_item_colon' => __( 'Parent Meeting:', 'amm' ),
		'all_items' => __( 'All Meetings', 'amm' ),
		'add_new_item' => __( 'Add New Meeting', 'amm' ),
		'add_new' => __( 'Add New', 'amm' ),
		'new_item' => __( 'New Meeting', 'amm' ),
		'edit_item' => __( 'Edit Meeting', 'amm' ),
		'update_item' => __( 'Update Meeting', 'amm' ),
		'view_item' => __( 'View Meeting', 'amm' ),
		'view_items' => __( 'View Meetings', 'amm' ),
		'search_items' => __( 'Search Meeting', 'amm' ),
		'not_found' => __( 'Not found', 'amm' ),
		'not_found_in_trash' => __( 'Not found in Trash', 'amm' ),
		'featured_image' => __( 'Meeting Splash Image', 'amm' ), // Featured image label
		'set_featured_image' => __( 'Set splash image', 'amm' ),
		'remove_featured_image' => __( 'Remove splash image', 'amm' ),
		'use_featured_image' => __( 'Use as splash image', 'amm' ),
		'insert_into_item' => __( 'Insert into meeting', 'amm' ),
		'uploaded_to_this_item' => __( 'Uploaded to this meeting', 'amm' ),
		'items_list' => __( 'Meetings list', 'amm' ),
		'items_list_navigation' => __( 'Meetings list navigation', 'amm' ),
		'filter_items_list' => __( 'Filter meetings list', 'amm' ),
	);
	$args = array(
		'label' => __( 'Meeting', 'amm' ),
		'description' => __( 'Track & Field Meeting Information', 'amm' ),
		'labels' => $labels,
		'supports' => array( 'title', 'editor', 'thumbnail' ), // Add 'thumbnail' for featured image
		'taxonomies' => array(),
		'hierarchical' => false,
		'public' => true,
		'show_ui' => true,
		'show_in_menu' => true,
		'menu_position' => 5,
		'show_in_admin_bar' => true,
		'show_in_nav_menus' => true,
		'can_export' => true,
		'has_archive' => true,
		'exclude_from_search' => false,
		'publicly_queryable' => true,
		'capability_type' => 'post',
		'show_in_rest' => true, // Important for Gutenberg editor
		'rewrite' => array( 'slug' => 'meeting' ), // Custom slug
	);
	register_post_type( 'meeting', $args );
}

add_action( 'init', 'amm_register_meeting_cpt', 0 );

?>