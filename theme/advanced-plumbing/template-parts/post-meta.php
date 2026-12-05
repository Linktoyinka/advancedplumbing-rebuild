<?php
/**
 * Date, author and categories line for posts.
 *
 * @package advanced-plumbing
 */

defined( 'ABSPATH' ) || exit;
?>
<p class="post-meta">
	<span class="post-meta__item"><?php echo ap_icon( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></span>
	<span class="post-meta__item"><?php echo ap_icon( 'user' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php the_author(); ?></span>
	<?php if ( has_category() ) : ?>
		<span class="post-meta__item"><?php echo ap_icon( 'folder' ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php the_category( ', ' ); ?></span>
	<?php endif; ?>
</p>
