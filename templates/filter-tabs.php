<?php
defined( 'ABSPATH' ) || exit;
$current = isset( $_GET['mha_order'] ) ? sanitize_key( wp_unslash( $_GET['mha_order'] ) ) : 'recent';
$terms   = get_terms( array( 'taxonomy' => 'mha_community', 'hide_empty' => false ) );
?>
<div class="mha-forum__filters" data-mha-filters>
	<div class="mha-forum__tabs">
		<?php foreach ( array( 'recent' => 'Recientes', 'popular' => 'Populares', 'commented' => 'Comentados', 'trending' => 'Trending', 'featured' => 'Destacados' ) as $key => $label ) : ?>
			<button type="button" class="mha-forum__tab <?php echo $current === $key ? 'is-active' : ''; ?>" data-order="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
		<?php endforeach; ?>
	</div>
	<?php if ( empty( $args['show_communities'] ) || 'yes' === $args['show_communities'] ) : ?>
		<select class="mha-forum__community-select" data-community-filter>
			<option value=""><?php esc_html_e( 'Todas las comunidades', 'mha-forum' ); ?></option>
			<?php foreach ( $terms as $term ) : ?>
				<option value="<?php echo esc_attr( $term->slug ); ?>"><?php echo esc_html( $term->name ); ?></option>
			<?php endforeach; ?>
		</select>
	<?php endif; ?>
</div>
