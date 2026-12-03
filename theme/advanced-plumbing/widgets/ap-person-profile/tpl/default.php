<?php
/**
 * Person profile card.
 *
 * @var array $instance
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="person">
	<?php
	if ( ! empty( $instance['image'] ) ) {
		echo wp_get_attachment_image(
			(int) $instance['image'],
			'large',
			false,
			array(
				'class' => 'person__image',
				'alt'   => $instance['name'] ?? '',
				'sizes' => '(min-width: 1200px) 555px, (min-width: 780px) 50vw, 100vw',
			)
		);
	}
	?>
	<div class="person__body">
		<h4 class="person__name"><?php echo esc_html( $instance['name'] ?? '' ); ?></h4>
		<?php if ( ! empty( $instance['label'] ) ) : ?>
			<span class="person__tag"><?php echo esc_html( $instance['label'] ); ?></span>
		<?php endif; ?>
		<div class="person__text"><?php echo wp_kses_post( wpautop( $instance['description'] ?? '' ) ); ?></div>
	</div>
</div>
