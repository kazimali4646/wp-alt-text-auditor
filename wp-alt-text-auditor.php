<?php
/**
 * Plugin Name:       WP Alt Text Auditor
 * Description:       Finds images with missing alt text and lets you fix them in bulk, with suggestions from file names and attached posts.
 * Version:           1.0.8
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Kazim Ali
 * License:           GPL-2.0-or-later
 * Text Domain:       wp-alt-text-auditor
 */

defined( 'ABSPATH' ) || exit;

define( 'WPATA_VERSION', '1.0.8' );

require_once __DIR__ . '/includes/suggest.php';

if ( is_admin() ) {
	require_once __DIR__ . '/includes/admin-page.php';
}

/**
 * Count images that still need alt text (cached for 10 minutes).
 */
function wpata_missing_count() {
	$count = get_transient( 'wpata_missing_count' );
	if ( false === $count ) {
		$count = count( wpata_missing_ids( -1 ) );
		set_transient( 'wpata_missing_count', $count, 10 * MINUTE_IN_SECONDS );
	}
	return (int) $count;
}

/**
 * IDs of image attachments with empty or missing alt text.
 */
function wpata_missing_ids( $limit = 50, $offset = 0 ) {
	return get_posts( array(
		'post_type'      => 'attachment',
		'post_mime_type' => 'image',
		'post_status'    => 'inherit',
		'posts_per_page' => $limit,
		'offset'         => $offset,
		'fields'         => 'ids',
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => array(
			'relation' => 'OR',
			array( 'key' => '_wp_attachment_image_alt', 'compare' => 'NOT EXISTS' ),
			array( 'key' => '_wp_attachment_image_alt', 'value' => '' ),
		),
	) );
}

// Keep the count fresh when alt text changes.
add_action( 'updated_post_meta', function ( $meta_id, $post_id, $key ) {
	if ( '_wp_attachment_image_alt' === $key ) {
		delete_transient( 'wpata_missing_count' );
	}
}, 10, 3 );
add_action( 'add_attachment', function () {
	delete_transient( 'wpata_missing_count' );
} );
