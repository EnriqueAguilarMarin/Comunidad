<?php defined( 'ABSPATH' ) || exit; ?>
<section class="mha-forum__communities">
	<?php foreach ( $terms as $term ) : ?>
		<?php $meta = get_term_meta( $term->term_id, 'mha_community_meta', true ); $meta = is_array( $meta ) ? $meta : array(); ?>
		<a class="mha-forum__community-card" href="<?php echo esc_url( get_term_link( $term ) ); ?>">
			<?php if ( ! empty( $meta['icon'] ) ) : ?>
				<img class="mha-forum__community-icon" src="<?php echo esc_url( $meta['icon'] ); ?>" alt="<?php echo esc_attr( $term->name ); ?>">
			<?php endif; ?>
			<strong><?php echo esc_html( $term->name ); ?></strong>
			<span><?php echo esc_html( $term->description ?: __( 'Sin descripción.', 'mha-forum' ) ); ?></span>
			<small><?php echo esc_html( sprintf( _n( '%d discusión', '%d discusiones', (int) $term->count, 'mha-forum' ), (int) $term->count ) ); ?></small>
		</a>
	<?php endforeach; ?>
</section>
