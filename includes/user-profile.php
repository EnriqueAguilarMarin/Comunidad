<?php
/**
 * User profile helpers.
 *
 * @package MHAForum
 */

namespace MHAForum\Includes;

defined( 'ABSPATH' ) || exit;

class User_Profile {
	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'show_user_profile', array( $this, 'profile_fields' ) );
		add_action( 'edit_user_profile', array( $this, 'profile_fields' ) );
		add_action( 'personal_options_update', array( $this, 'save_profile_fields' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_profile_fields' ) );
	}

	/**
	 * Render custom field.
	 *
	 * @param \WP_User $user User.
	 * @return void
	 */
	public function profile_fields( $user ) {
		?>
		<h2><?php esc_html_e( 'MHA Forum', 'mha-forum' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><label for="mha_forum_bio"><?php esc_html_e( 'Bio del foro', 'mha-forum' ); ?></label></th>
				<td>
					<textarea name="mha_forum_bio" id="mha_forum_bio" rows="4" class="regular-text"><?php echo esc_textarea( (string) get_user_meta( $user->ID, 'mha_forum_bio', true ) ); ?></textarea>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Save custom field.
	 *
	 * @param int $user_id User ID.
	 * @return void
	 */
	public function save_profile_fields( $user_id ) {
		if ( ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		}

		if ( isset( $_POST['mha_forum_bio'] ) ) {
			update_user_meta( $user_id, 'mha_forum_bio', sanitize_textarea_field( wp_unslash( $_POST['mha_forum_bio'] ) ) );
		}
	}

	/**
	 * Resolve a forum user.
	 *
	 * @param mixed $user User object, id or login.
	 * @return \WP_User|null
	 */
	public static function resolve( $user ) {
		if ( $user instanceof \WP_User ) {
			return $user;
		}

		if ( is_numeric( $user ) ) {
			$user = get_user_by( 'id', (int) $user );
		} else {
			$user = get_user_by( 'login', (string) $user );
		}

		return $user instanceof \WP_User ? $user : null;
	}
}
