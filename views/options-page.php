<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( isset( $_GET['settings-updated'] ) && $_GET['settings-updated'] === 'true' ) {
	echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
}
if ( isset( $_GET['trigger'] ) ) {
	$type = sanitize_text_field( $_GET['trigger'] );
	$msg = isset( $_GET['message'] ) ? urldecode( sanitize_text_field( $_GET['message'] ) ) : '';
	$class = $type === 'success' ? 'notice-success' : 'notice-error';
	echo '<div class="notice ' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $msg ?: ( $type === 'success' ? 'Triggered successfully' : 'Trigger failed' ) ) . '</p></div>';
}
?>
<div class="wrap">
	<h1>WP2Static Concourse</h1>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="wp2static_concourse_save_options">
		<?php wp_nonce_field( 'wp2static-concourse-options' ); ?>
		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row"><label for="baseUrl">Concourse Base URL</label></th>
					<td>
						<input type="url" name="baseUrl" id="baseUrl" value="<?php echo esc_attr( $options['baseUrl'] ); ?>" class="regular-text" required />
						<p class="description">Example: https://concourse.example.com</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="team">Team</label></th>
					<td>
						<input type="text" name="team" id="team" value="<?php echo esc_attr( $options['team'] ); ?>" class="regular-text" required />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="pipeline">Pipeline</label></th>
					<td>
						<input type="text" name="pipeline" id="pipeline" value="<?php echo esc_attr( $options['pipeline'] ); ?>" class="regular-text" required />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="resource">Resource</label></th>
					<td>
						<input type="text" name="resource" id="resource" value="<?php echo esc_attr( $options['resource'] ); ?>" class="regular-text" required />
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="token">Webhook Token</label></th>
					<td>
						<input type="text" name="token" id="token" value="<?php echo esc_attr( $options['token'] ); ?>" class="regular-text" required />
						<p class="description">Token configured on the resource's webhook_token</p>
					</td>
				</tr>
			</tbody>
		</table>
		<?php submit_button( 'Save Settings' ); ?>
	</form>

	<h2>Manual Trigger</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
		<label for="reason" style="margin-right:8px;">Reason</label>
		<input type="text" name="reason" id="reason" value="" class="regular-text" style="margin-right:12px;" />
		<input type="hidden" name="action" value="wp2static_concourse_trigger">
		<?php wp_nonce_field( 'wp2static-concourse-trigger' ); ?>
		<?php submit_button( 'Trigger Concourse', 'primary', 'trigger', false ); ?>
	</form>
</div>
