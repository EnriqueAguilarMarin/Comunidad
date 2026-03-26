<?php defined( 'ABSPATH' ) || exit; ?>
<form class="mha-forum__search" data-mha-search>
	<input type="search" name="search" placeholder="<?php echo esc_attr( $args['placeholder'] ?? __( 'Buscar discusiones', 'mha-forum' ) ); ?>">
	<button type="submit"><?php esc_html_e( 'Buscar', 'mha-forum' ); ?></button>
</form>
