<?php defined( 'ABSPATH' ) || exit; ?>
<?php $can_vote = \MHAForum\Includes\Permission_Service::can_vote( get_current_user_id(), $object_type, (int) $object_id ); ?>
<div class="mha-forum__votes <?php echo $can_vote ? 'mha-forum__votes--interactive' : 'mha-forum__votes--readonly'; ?> <?php echo 0 === (int) $score ? 'mha-forum__votes--neutral' : ''; ?>" data-mha-votes data-object-type="<?php echo esc_attr( $object_type ); ?>" data-object-id="<?php echo esc_attr( $object_id ); ?>">
	<?php if ( $can_vote ) : ?>
		<button type="button" class="mha-forum__vote-button <?php echo 1 === (int) $user_vote ? 'is-active' : ''; ?>" data-vote="1" aria-label="<?php esc_attr_e( 'Upvote', 'mha-forum' ); ?>">▲</button>
	<?php endif; ?>
	<span class="mha-forum__vote-score" data-score><?php echo esc_html( (string) $score ); ?></span>
	<span class="mha-forum__vote-label"><?php esc_html_e( 'Puntos', 'mha-forum' ); ?></span>
	<?php if ( $can_vote ) : ?>
		<button type="button" class="mha-forum__vote-button <?php echo -1 === (int) $user_vote ? 'is-active is-negative' : 'is-negative'; ?>" data-vote="-1" aria-label="<?php esc_attr_e( 'Downvote', 'mha-forum' ); ?>">▼</button>
	<?php endif; ?>
</div>
