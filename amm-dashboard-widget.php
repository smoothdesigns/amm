<?php

function amm_dashboard_widget() {

	wp_add_dashboard_widget(
		'amm_dashboard_widget', // Widget slug
		'AMM Entries Overview', // Widget title
		'amm_dashboard_widget_content' // Callback function
	);
}

add_action('wp_dashboard_setup', 'amm_dashboard_widget');
function amm_dashboard_widget_content() {

	global $wpdb;

	// Get the number of entries
	$total_entries = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}amm_meeting_entries");

	// Get the latest 5 entries
	$recent_entries = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}amm_meeting_entries ORDER BY timestamp DESC LIMIT 5");

	?> <p>Total Entries: <?php echo esc_html($total_entries); ?></p>
	<h3>Recent Entries:</h3>
	<ul> <?php foreach($recent_entries as $entry): ?> <li> <?php

		   $athlete = $wpdb->get_row($wpdb->prepare("SELECT first_name, last_name FROM {$wpdb->prefix}amm_athletes WHERE id = %d", $entry->athlete_id));
		   $meeting_title = get_the_title($entry->meeting_post_id);
		   echo esc_html($athlete->first_name.' '.$athlete->last_name.' - '.$meeting_title);
		   ?> </li> <?php endforeach; ?> </ul>
	<p><a href="<?php echo admin_url('admin.php?page=amm-entries'); ?>">View All Entries</a></p> <?php

}

?>
