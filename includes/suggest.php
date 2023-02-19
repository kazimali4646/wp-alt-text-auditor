<?php
/**
 * Alt text suggestions from data already on the site.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Suggest alt text for an attachment.
 *
 * Order of preference:
 *   1. Image caption
 *   2. Image title, if someone edited it (not just the file name)
 *   3. Cleaned-up file name, plus the parent post's title for context
 */
function wpata_suggest( $attachment_id ) {
	$post = get_post( $attachment_id );
	if ( ! $post ) {
		return '';
	}

	if ( '' !== trim( $post->post_excerpt ) ) {
		return wpata_tidy( $post->post_excerpt );
	}

	$file      = pathinfo( (string) get_attached_file( $attachment_id ), PATHINFO_FILENAME );
	$from_file = wpata_from_filename( $file );

	if ( '' !== trim( $post->post_title ) && strtolower( $post->post_title ) !== strtolower( $file ) ) {
		return wpata_tidy( $post->post_title );
	}

	if ( $post->post_parent && $from_file ) {
		$parent = get_the_title( $post->post_parent );
		if ( $parent && false === stripos( $from_file, $parent ) ) {
			return wpata_tidy( $from_file . ' - ' . $parent );
		}
	}

	return $from_file;
}

/**
 * "IMG_2041-red-running-shoes-scaled-1024x768" → "Red running shoes".
 */
function wpata_from_filename( $name ) {
	$name = preg_replace( '/-(scaled|rotated|e\d{10,})$/i', '', $name );
	$name = preg_replace( '/-?\d+x\d+$/', '', $name );
	$name = preg_replace( '/^(img|dsc|dscn|pxl|photo|image|screenshot)[-_ ]?\d*[-_ ]?/i', '', $name );
	$name = preg_replace( '/[-_]+/', ' ', $name );
	$name = preg_replace( '/\b\d{6,}\b/', '', $name );   // long camera numbers
	$name = preg_replace( '/\s+/', ' ', $name );
	return wpata_tidy( $name );
}

function wpata_tidy( $text ) {
	$text = trim( wp_strip_all_tags( $text ), " \t\n\r\0\x0B.-" );
	if ( '' === $text ) {
		return '';
	}
	$text = function_exists( 'mb_strtoupper' )
		? mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 )
		: ucfirst( $text );
	return mb_substr( $text, 0, 125 ); // screen readers handle short alts best
}
