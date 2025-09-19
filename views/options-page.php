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
					<th scope="row"><label for="webhookUrl">Webhook URL</label></th>
					<td>
						<input type="url" name="webhookUrl" id="webhookUrl" value="<?php echo esc_attr( $options['webhookUrl'] ); ?>" class="regular-text" required />
						<p class="description">Concourse resource webhook endpoint</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="webhookMethod">HTTP Method</label></th>
					<td>
						<select name="webhookMethod" id="webhookMethod">
							<option value="POST" <?php selected( $options['webhookMethod'], 'POST' ); ?>>POST</option>
							<option value="GET" <?php selected( $options['webhookMethod'], 'GET' ); ?>>GET</option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row">Verbose Logging</th>
					<td>
						<label><input type="checkbox" name="verbose" value="1" <?php checked( $options['verbose'] ); ?> /> Enable detailed logging</label>
					</td>
				</tr>
			</tbody>
		</table>
		<?php submit_button( 'Save Settings' ); ?>
	</form>

	<h2>Manual Trigger</h2>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
		<label for="ticketName" style="margin-right:8px;">Ticket name</label>
		<input type="text" name="ticketName" id="ticketName" value="" class="regular-text" style="margin-right:12px;" />
		<input type="hidden" name="action" value="wp2static_concourse_trigger">
		<?php wp_nonce_field( 'wp2static-concourse-trigger' ); ?>
		<?php submit_button( 'Trigger Concourse', 'primary', 'trigger', false ); ?>
	</form>
</div>
