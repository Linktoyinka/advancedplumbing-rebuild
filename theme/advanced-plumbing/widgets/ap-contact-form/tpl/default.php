<?php
/**
 * Contact form. Posts to admin-post.php (see inc/contact-form.php).
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display-only query flags set by the handler's redirect.
$sent   = ! empty( $_GET['ap_sent'] );
$error  = isset( $_GET['ap_error'] ) ? sanitize_key( $_GET['ap_error'] ) : '';
// phpcs:enable
$errors = array(
	'missing' => __( 'Please fill in your first name, last name and email.', 'advanced-plumbing' ),
	'email'   => __( 'Please check your email address.', 'advanced-plumbing' ),
	'consent' => __( 'Please tick the opt-in notice to send the form.', 'advanced-plumbing' ),
	'expired' => __( 'The form expired. Please send it again.', 'advanced-plumbing' ),
	'busy'    => __( 'Too many messages from your connection. Please call us instead.', 'advanced-plumbing' ),
);
$uid = 'apf-' . wp_unique_id();
?>
<div class="contact-form<?php echo ! empty( $instance['light'] ) ? ' contact-form--light' : ''; ?>" id="ap-contact">
	<?php if ( ! empty( $instance['title'] ) ) : ?>
		<h3 class="widget-title"><?php echo esc_html( $instance['title'] ); ?></h3>
	<?php endif; ?>
	<?php if ( $sent ) : ?>
		<p class="form-notice form-notice--ok" role="status"><?php echo esc_html( $instance['thanks'] ?? '' ); ?></p>
	<?php else : ?>
		<?php if ( $error && isset( $errors[ $error ] ) ) : ?>
			<p class="form-notice form-notice--error" role="alert"><?php echo esc_html( $errors[ $error ] ); ?></p>
		<?php endif; ?>
		<form class="form js-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ap_contact">
			<input type="hidden" name="ap_t" value="<?php echo (int) time(); ?>">
			<?php wp_nonce_field( 'ap_contact', 'ap_nonce', false ); ?>
			<div class="form__hp" aria-hidden="true"><label for="<?php echo esc_attr( $uid ); ?>-web">Website</label><input type="text" id="<?php echo esc_attr( $uid ); ?>-web" name="ap_website" tabindex="-1" autocomplete="off"></div>
			<div class="form__grid">
				<?php
				foreach ( ap_form_fields() as $name => $f ) :
					list( $label, $type, $required, $auto ) = $f;
					$id   = $uid . '-' . $name;
					$wide = in_array( $name, array( 'source', 'message' ), true );
					?>
					<p class="form__field<?php echo $wide ? ' form__field--wide' : ''; ?>">
						<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?><?php echo $required ? ' <span class="form__req" aria-hidden="true">*</span>' : ''; ?></label>
						<?php if ( 'textarea' === $type ) : ?>
							<textarea id="<?php echo esc_attr( $id ); ?>" name="ap_<?php echo esc_attr( $name ); ?>" rows="5"></textarea>
						<?php else : ?>
							<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="ap_<?php echo esc_attr( $name ); ?>" autocomplete="<?php echo esc_attr( $auto ); ?>"<?php echo $required ? ' required' : ''; ?>>
						<?php endif; ?>
					</p>
				<?php endforeach; ?>
			</div>
			<p class="form__consent">
				<input type="checkbox" id="<?php echo esc_attr( $uid ); ?>-consent" name="ap_consent" value="1" required>
				<label for="<?php echo esc_attr( $uid ); ?>-consent"><?php echo wp_kses_post( $instance['consent'] ?? '' ); ?></label>
			</p>
			<p><button type="submit" class="btn"><?php echo esc_html( $instance['button'] ?? __( 'Submit', 'advanced-plumbing' ) ); ?></button></p>
		</form>
	<?php endif; ?>
</div>
