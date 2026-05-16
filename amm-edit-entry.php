<?php

// amm-edit-entry.php

// Prevent direct access
if (! defined('ABSPATH')) {
	exit;
}

// Include WordPress admin bootstrap
if (! defined('WP_ADMIN')) {
	define('WP_ADMIN', true);
}
if (! function_exists('add_action')) {
	require_once ABSPATH . 'wp-admin/admin.php';
}

if (! current_user_can('activate_plugins')) {
	wp_die('Sorry, you do not have permission to access this page.');
}

global $wpdb;
$table_name = $wpdb->prefix . 'amm_meeting_entries';

// Get the entry ID from the URL
$entry_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Retrieve the entry data
$entry = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $entry_id), ARRAY_A);

if (! $entry) {
	wp_die('Entry not found.');
}

// Handle form submission
if (isset($_POST['amm_edit_entry_nonce']) && wp_verify_nonce($_POST['amm_edit_entry_nonce'], 'amm_edit_entry')) {
	$first_name = sanitize_text_field($_POST['first_name']);
	$last_name = sanitize_text_field($_POST['last_name']);
	$club = sanitize_text_field($_POST['club']);
	$country = sanitize_text_field($_POST['country']);
	$gender = sanitize_text_field($_POST['gender']);
	$date_of_birth = sanitize_text_field($_POST['date_of_birth']);
	$event_name = sanitize_text_field($_POST['event_name']);
	$class = sanitize_text_field($_POST['class']);
	$meeting_post_id = intval($_POST['meeting_post_id']);
	$athlete_id = intval($_POST['athlete_id']);
	$status = sanitize_text_field($_POST['status']); // Sanitize status field

	$result = $wpdb->update(
		$table_name,
		array(
			'first_name' => $first_name,
			'last_name' => $last_name,
			'club' => $club,
			'country' => $country,
			'gender' => $gender,
			'date_of_birth' => $date_of_birth,
			'event_name' => $event_name,
			'class' => $class,
			'meeting_post_id' => $meeting_post_id,
			'athlete_id' => $athlete_id,
			'status' => $status, // Add status to update array
		),
		array('id' => $entry_id),
		array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s'), // Add format specifier for status
		array('%d')
	);

	if ($result !== false) {
		function amm_edit_entry_success_notice() {

			$entries_list_url = admin_url('admin.php?page=amm-entries');
			echo '<div class="notice notice-success is-dismissible"><p>Entry updated successfully. <a href="' . esc_url($entries_list_url) . '">Back to Entries List</a></p></div>';
		}

		add_action('admin_notices', 'amm_edit_entry_success_notice');
		$entry = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $entry_id), ARRAY_A); // Refresh entry data
	} else {
		function amm_edit_entry_fail_notice() {

			echo '<div class="notice notice-error is-dismissible"><p>Entry update Failed.</p></div>';
		}

		add_action('admin_notices', 'amm_edit_entry_fail_notice');
	}
}

// Load WordPress admin header
get_admin_page_title();

require_once ABSPATH . 'wp-admin/admin-header.php'; // Include admin header

?>


<div class="wrap">
	<h2>Edit Entry</h2>
	<form method="post" action="">
		<?php wp_nonce_field('amm_edit_entry', 'amm_edit_entry_nonce'); ?>
		<table class="form-table">
			<tr>
				<td style="padding-top: 0;">
					<label for="first_name">First Name</label><br>
					<input type="text" id="first_name" name="first_name" value="<?php echo esc_attr($entry['first_name']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="last_name">Last Name</label><br>
					<input type="text" id="last_name" name="last_name" value="<?php echo esc_attr($entry['last_name']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="club">Club</label><br>
					<input type="text" id="club" name="club" value="<?php echo esc_attr($entry['club']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="country">Country</label><br>
					<input type="text" id="country" name="country" value="<?php echo esc_attr($entry['country']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="gender">Gender</label><br>
					<input type="text" id="gender" name="gender" value="<?php echo esc_attr($entry['gender']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="date_of_birth">Date of Birth</label><br>
					<input type="text" id="date_of_birth" name="date_of_birth" value="<?php echo esc_attr($entry['date_of_birth']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="event_name">Event Name</label><br>
					<input type="text" id="event_name" name="event_name" value="<?php echo esc_attr($entry['event_name']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="class">Class</label><br>
					<input type="text" id="class" name="class" value="<?php echo esc_attr($entry['class']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="meeting_post_id">Meeting Post ID</label><br>
					<input type="number" id="meeting_post_id" name="meeting_post_id" value="<?php echo esc_attr($entry['meeting_post_id']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="athlete_id">Athlete ID</label><br>
					<input type="number" id="athlete_id" name="athlete_id" value="<?php echo esc_attr($entry['athlete_id']); ?>" class="regular-text" disabled />
				</td>
			</tr>
			<tr>
				<td style="padding-top: 0;">
					<label for="status">Status</label><br>
					<select id="status" name="status">
						<option value="OK" <?php selected($entry['status'], 'OK'); ?>>OK</option>
						<option value="Withdrawn" <?php selected($entry['status'], 'Withdrawn'); ?>>Withdrawn</option>
					</select>
				</td>
			</tr>
		</table>
		<?php submit_button('Update Entry'); ?>
	</form>
</div>

<?php

// Load WordPress admin footer
require_once ABSPATH . 'wp-admin/admin-footer.php'; // Include admin footer
?>
