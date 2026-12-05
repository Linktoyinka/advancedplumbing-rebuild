<?php
/**
 * Visit block: map card and company details.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;

$map  = $instance['map_embed'] ?? '';
$tel  = 'tel:' . preg_replace( '/[^0-9+]/', '', ap_opt( 'ap_phone' ) );
$rows = array();
if ( ! empty( $instance['details'] ) ) {
	if ( ap_opt( 'ap_address' ) ) {
		$rows[] = array( 'pin', __( 'Address', 'advanced-plumbing' ), esc_html( ap_opt( 'ap_address' ) ) );
	}
	if ( ap_opt( 'ap_phone_display' ) ) {
		$rows[] = array( 'phone', __( 'Phone', 'advanced-plumbing' ), '<a href="' . esc_url( $tel, array( 'tel' ) ) . '">' . esc_html( ap_opt( 'ap_phone_display' ) ) . '</a>' );
	}
	if ( ap_opt( 'ap_hours' ) ) {
		$rows[] = array( 'clock', __( 'Hours', 'advanced-plumbing' ), esc_html( ap_opt( 'ap_hours' ) ) );
	}
	if ( ap_opt( 'ap_license' ) ) {
		/* translators: %s: license number */
		$rows[] = array( 'shield', __( 'License', 'advanced-plumbing' ), esc_html( sprintf( __( 'CA #%s', 'advanced-plumbing' ), ap_opt( 'ap_license' ) ) ) );
	}
}
?>
<div class="visit<?php echo $map ? '' : ' visit--no-map'; ?>">
	<?php if ( $map ) : ?>
		<div class="visit__map">
			<iframe src="<?php echo esc_url( $map ); ?>" title="<?php echo esc_attr( sprintf( /* translators: %s: business name */ __( 'Map: %s location', 'advanced-plumbing' ), $instance['title'] ?? get_bloginfo( 'name' ) ) ); ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
		</div>
	<?php endif; ?>
	<div class="visit__body">
		<?php if ( ! empty( $instance['eyebrow'] ) ) : ?>
			<p class="visit__eyebrow"><?php echo esc_html( $instance['eyebrow'] ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $instance['title'] ) ) : ?>
			<h2 class="visit__title"><?php echo esc_html( $instance['title'] ); ?></h2>
		<?php endif; ?>
		<?php if ( ! empty( $instance['text'] ) ) : ?>
			<p class="visit__text"><?php echo esc_html( $instance['text'] ); ?></p>
		<?php endif; ?>
		<?php if ( $rows ) : ?>
			<ul class="visit__list">
				<?php foreach ( $rows as $r ) : ?>
					<li>
						<span class="visit__icon"><?php echo ap_icon( $r[0] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span><small><?php echo esc_html( $r[1] ); ?></small><?php echo $r[2]; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<?php if ( ! empty( $instance['directions'] ) && ap_opt( 'ap_map_url' ) ) : ?>
			<a class="visit__directions" href="<?php echo esc_url( ap_opt( 'ap_map_url' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get directions', 'advanced-plumbing' ); ?><?php echo ap_icon( 'arrow' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
		<?php endif; ?>
	</div>
</div>
