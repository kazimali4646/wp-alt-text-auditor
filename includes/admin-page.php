<?php
/**
 * Media → Alt Text Audit.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	$count = wpata_missing_count();
	$badge = $count ? ' <span class="awaiting-mod">' . number_format_i18n( $count ) . '</span>' : '';
	add_media_page(
		__( 'Alt Text Audit', 'wp-alt-text-auditor' ),
		__( 'Alt Text Audit', 'wp-alt-text-auditor' ) . $badge,
		'upload_files',
		'wp-alt-text-audit',
		'wpata_render_page'
	);
} );

add_action( 'admin_post_wpata_save', function () {
	if ( ! current_user_can( 'upload_files' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'wp-alt-text-auditor' ) );
	}
	check_admin_referer( 'wpata_save' );

	$saved = 0;
	$alts  = isset( $_POST['alt'] ) ? (array) wp_unslash( $_POST['alt'] ) : array();
	$use   = isset( $_POST['use'] ) ? array_map( 'absint', (array) $_POST['use'] ) : array();

	foreach ( $alts as $id => $alt ) {
		$id  = absint( $id );
		$alt = sanitize_text_field( $alt );
		if ( $id && '' !== $alt && in_array( $id, $use, true ) && current_user_can( 'edit_post', $id ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', $alt );
			$saved++;
		}
	}
	delete_transient( 'wpata_missing_count' );
	wp_safe_redirect( add_query_arg( array( 'page' => 'wp-alt-text-audit', 'saved' => $saved ), admin_url( 'upload.php' ) ) );
	exit;
} );

function wpata_render_page() {
	$ids   = wpata_missing_ids( 50 );
	$total = wpata_missing_count();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Alt Text Audit', 'wp-alt-text-auditor' ); ?></h1>

		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>
				<?php
				/* translators: %d: number of images */
				printf( esc_html__( 'Saved alt text for %d images.', 'wp-alt-text-auditor' ), absint( $_GET['saved'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
				?>
			</p></div>
		<?php endif; ?>

		<p>
			<?php
			/* translators: %d: number of images */
			printf( esc_html__( '%d images have no alt text. Review the suggestions, edit any that are wrong, and save. Decorative images can be left empty.', 'wp-alt-text-auditor' ), (int) $total );
			?>
		</p>

		<?php if ( ! $ids ) : ?>
			<p><strong><?php esc_html_e( 'Every image has alt text. Nice work!', 'wp-alt-text-auditor' ); ?></strong></p>
		<?php else : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="wpata_save">
			<?php wp_nonce_field( 'wpata_save' ); ?>
			<table class="widefat striped">
				<thead><tr>
					<td class="check-column"><input type="checkbox" id="wpata-all" checked></td>
					<th style="width:90px"><?php esc_html_e( 'Image', 'wp-alt-text-auditor' ); ?></th>
					<th><?php esc_html_e( 'File / used in', 'wp-alt-text-auditor' ); ?></th>
					<th><?php esc_html_e( 'Alt text', 'wp-alt-text-auditor' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $ids as $id ) : ?>
					<tr>
						<th class="check-column"><input type="checkbox" name="use[]" value="<?php echo (int) $id; ?>" checked></th>
						<td><?php echo wp_get_attachment_image( $id, array( 80, 80 ) ); ?></td>
						<td>
							<code><?php echo esc_html( wp_basename( (string) get_attached_file( $id ) ) ); ?></code>
							<?php $parent = wp_get_post_parent_id( $id ); ?>
							<?php if ( $parent ) : ?>
								<br><a href="<?php echo esc_url( get_edit_post_link( $parent ) ); ?>"><?php echo esc_html( get_the_title( $parent ) ); ?></a>
							<?php endif; ?>
						</td>
						<td><input type="text" class="large-text" maxlength="125" name="alt[<?php echo (int) $id; ?>]" value="<?php echo esc_attr( wpata_suggest( $id ) ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( __( 'Save selected', 'wp-alt-text-auditor' ) ); ?>
		</form>
		<script>
		document.getElementById('wpata-all').addEventListener('change', function (e) {
			document.querySelectorAll('input[name="use[]"]').forEach(function (cb) { cb.checked = e.target.checked; });
		});
		</script>
		<?php endif; ?>
	</div>
	<?php
}
