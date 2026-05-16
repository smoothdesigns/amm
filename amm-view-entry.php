<?php

// amm-view-entry.php

// Prevent direct access
if(!defined('ABSPATH')) {
	exit;
}

// In amm-view-entry.php:
if(!current_user_can('activate_plugins')) {
	wp_die('Sorry, you do not have permission to access this page.');
}

global $wpdb;
$table_name = $wpdb->prefix . 'amm_meeting_entries';

// Get the entry ID from the URL
$entry_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Retrieve the entry data
$entry = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d", $entry_id), ARRAY_A);

if(!$entry) {
	wp_die('Entry not found.');
}

// Output the admin header:
get_admin_page_title();
wp_head(); // Use wp_head() in the admin context
?>

<div class="wrap">
	<h2>View Entry</h2>
	<table class="form-table">
		<tr>
			<td style="padding-top: 0;">
				<label>First Name</label><br>
				<?php echo esc_html($entry['first_name']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Last Name</label><br>
				<?php echo esc_html($entry['last_name']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Club</label><br>
				<?php echo esc_html($entry['club']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Country</label><br>
				<?php echo esc_html($entry['country']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Gender</label><br>
				<?php echo esc_html($entry['gender']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Date of Birth</label><br>
				<?php echo esc_html($entry['date_of_birth']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Event Name</label><br>
				<?php echo esc_html($entry['event_name']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Class</label><br>
				<?php echo esc_html($entry['class']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Meeting Post ID</label><br>
				<?php echo esc_html($entry['meeting_post_id']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Athlete ID</label><br>
				<?php echo esc_html($entry['athlete_id']); ?>
			</td>
		</tr>
		<tr>
			<td style="padding-top: 0;">
				<label>Timestamp</label><br>
				<?php echo esc_html($entry['timestamp']); ?>
			</td>
		</tr>
	</table>
</div>
<?php

// Output the admin footer:
wp_footer(); // Use wp_footer() in the admin context
?>
