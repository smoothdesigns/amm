<?php

// Load Bootstrap tab content Working
add_action('wp_ajax_amm_load_tab_content', 'amm_load_tab_content_callback');
add_action('wp_ajax_nopriv_amm_load_tab_content', 'amm_load_tab_content_callback');
function amm_load_tab_content_callback() {

	check_ajax_referer('amm_nonce', 'nonce'); // Verify nonce

	$tab = $_POST['tab'];
	$post_id = $_POST['post_id'];

	switch ($tab) {
		case 'events':
			amm_load_events_tab_content($post_id);
			break;
		case 'schedule':
			amm_load_schedule_tab_content($post_id);
			break;
		case 'my-athletes':
			amm_load_my_athletes_tab_content($post_id);
			break;
		default:
			echo 'Invalid tab';
	}

	wp_die();
}

// Tab Content Functions: Working
function amm_load_events_tab_content($post_id) {

	$events = get_post_meta($post_id, 'meeting_events', true);

	if (is_serialized($events)) {
		$events = unserialize($events);
	}

	if (is_array($events) && !empty($events)) {
		echo "<div class='table-responsive shadow'>";
		echo "<table class='table table-striped table-hover table-sm' style='font-size: 1em;'>";
		echo "<thead><tr><th scope='col'>Event Name</th><th scope='col'>Class</th><th scope='col'>Gender</th></tr></thead>";
		echo "<tbody>";

		foreach ($events as $event) {
			echo "<tr>";
			echo "<td>" . esc_html($event['name']) . "</td>";
			echo "<td>" . esc_html($event['class']) . "</td>";
			echo "<td>" . esc_html($event['gender']) . "</td>";
			echo "</tr>";
		}

		echo "</tbody></table></div>";
	} else {

		echo "<p>No events found for this meeting.</p>";
	}
}

// Load Schedule Tab Content: Working
function amm_load_schedule_tab_content($post_id) {

	// Unserialize the schedule (if it was serialized)
	$schedule = get_post_meta($post_id, 'meeting_schedule', true);
	$schedule = maybe_unserialize($schedule);

	// Check if it's an array before proceeding
	if (is_array($schedule) && !empty($schedule)) {
		echo "<div class='table-responsive shadow'>";
		echo "<table class='table table-striped table-hover table-sm' style='font-size: 1em;'>";
		echo "<thead><tr><th scope='col'>Time</th><th scope='col'>Event</th><th scope='col'>Class</th><th scope='col'>Gender</th></tr></thead>";
		echo "<tbody>";

		foreach ($schedule as $schedule_item) {
			echo "<tr>";
			echo "<td>" . esc_html($schedule_item['time']) . "</td>";
			echo "<td>" . esc_html($schedule_item['event']) . "</td>";
			echo "<td>" . esc_html($schedule_item['class']) . "</td>";
			echo "<td>" . esc_html($schedule_item['gender']) . "</td>";
			echo "</tr>";
		}

		echo "</tbody></table></div>";
	} else {

		echo "<p>No schedule found for this meeting.</p>";
	}
}

// Load My Athletes Tab Content: Modified
function amm_load_my_athletes_tab_content($post_id) {

	global $wpdb;
	$athlete_table = $wpdb->prefix . 'amm_athletes';
	$relay_table = $wpdb->prefix . 'amm_relay_teams';
	$user_id = get_current_user_id();
	$meeting_id = $post_id;

	// Check if user is not logged in
	if ($user_id === 0) {
		echo '<p>You must be logged in to view athletes and relay teams. <a href="' . wp_login_url(get_permalink($post_id)) . '">Click here to log in</a>.</p>';
		return; // Stop the function if the user is not logged in.
	}

	// Load Athletes
	$athletes = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $athlete_table WHERE user_id = %d ORDER BY first_name ASC",
			$user_id
		),
		ARRAY_A
	);

	// Load Relay Teams
	$relay_teams = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $relay_table WHERE user_id = %d ORDER BY relay_name ASC",
			$user_id
		),
		ARRAY_A
	);

	// Display Athletes
	if ($athletes) {
		echo "<div class='alert alert-info' role='alert'>Click on an athlete to add an event.</div>";
		echo "<div class='table-responsive shadow'>";
		echo "<table class='table table-striped table-hover mb-0' id='my-athletes-table' style='font-size: 1em'>";
		echo "<thead><tr><th scope='col'>Athlete Name</th><th scope='col'>Events</th></tr></thead>";
		echo "<tbody>";

		foreach ($athletes as $athlete) {
			$dob_formatted = date_i18n('M j, Y', strtotime($athlete['date_of_birth']));
			$september_age = amm_calculate_september_age_from_dob($athlete['date_of_birth']);
			$class = amm_calculate_class($september_age, $athlete['gender']);
			$gender_prefix = ($athlete['gender'] == 'M') ? '<span class="gender-m">M</span>' : ($athlete['gender'] == 'F' ? '<span class="gender-f">F</span>' : '');

			$events = amm_get_athlete_events_for_table($athlete['id'], $meeting_id);

			echo "<tr>";
			echo "<td><a href='#' class='athlete-link text-reset d-flex flex-column lh-sm' data-athlete-id='" . esc_attr($athlete['id']) . "' data-meeting-id='" . esc_attr($meeting_id) . "' data-athlete-gender='" . esc_attr($athlete['gender']) . "' data-athlete-class='" . esc_attr($class) . "' data-bs-toggle='modal' data-bs-target='#athleteEventsModal'><span class='athlete-link-name' style='font-weight: 500'>" . esc_html($athlete['first_name'] . ' ' . $athlete['middle_name'] . ' ' . $athlete['last_name']) . "</span><span class='athlete-link-meta'>" . $gender_prefix . " &middot; " . esc_html($dob_formatted) . "</span></a></td>";
			echo "<td>" . wp_kses_post($events) . "</td>";
			echo "</tr>";
		}

		echo "</tbody></table></div>";
	} else {
		echo "<p>No athletes found</p>";
	}

	// Display Relay Teams
	if ($relay_teams) {
		echo "<hr class='bs-divider my-3 my-md-5'>";
		echo "<div class='alert alert-warning' role='alert'>Click on a relay team to add an event.</div>";
		echo "<div class='table-responsive shadow'>";
		echo "<table class='table table-striped table-hover mb-0' id='my-relay-teams-table' style='font-size: 1em'>";
		echo "<thead><tr><th scope='col'>Relay Team Name</th><th scope='col'>Events</th></tr></thead>";
		echo "<tbody>";

		foreach ($relay_teams as $relay_team) {
			$gender_prefix = ($relay_team['gender'] == 'M') ? '<span class="gender-m">M</span>' : ($relay_team['gender'] == 'F' ? '<span class="gender-f">F</span>' : ($relay_team['gender'] == 'X' ? '<span class="gender-x">X</span>' : ''));
			$relay_team_name = $gender_prefix . ' &middot; ' . esc_html($relay_team['relay_name']);

			// Fetch relay team's events for this meeting
			$events = amm_get_relay_team_events_for_table($relay_team['id'], $meeting_id); // New function

			echo "<tr>";
			echo "<td><a href='#' class='relay-team-link text-reset' data-relay-team-id='" . esc_attr($relay_team['id']) . "' data-meeting-id='" . esc_attr($meeting_id) . "' data-relay-team-gender='" . esc_attr($relay_team['gender']) . "' data-relay-team-country='" . esc_attr($relay_team['country']) . "'";

			if (array_key_exists('club_school', $relay_team)) {
				echo " data-relay-team-club='" . esc_attr($relay_team['club_school']) . "'";
			}

			echo " data-bs-toggle='modal' data-bs-target='#relayTeamEventsModal'><span class='relay-team-link-name' style='font-weight: 500'>" . $relay_team_name . "</span></a></td>";
			echo "<td>" . wp_kses_post($events) . "</td>";
			echo "</tr>";
		}

		echo "</tbody></table></div>";
	} else {
		echo "<p>No relay teams found</p>";
	}
}

// Helper function to get athlete events for table: (reference amm_load_my_athletes_tab_content($post_id))
function amm_get_athlete_events_for_table($athlete_id, $meeting_id) {

	global $wpdb;

	// Fetch saved entries for the athlete and meeting
	$saved_entries = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT event_name FROM {$wpdb->prefix}amm_meeting_entries WHERE athlete_id = %d AND meeting_id = %d AND status = 'OK'",
			$athlete_id,
			$meeting_id
		)
	);

	if ($saved_entries) {
		// Generate HTML with spans for each event
		$eventSpans = array_map(

			function ($entry) {
				return "<span class='event-name'>" . $entry->event_name . '</span>'; // No escaping here
			},
			$saved_entries
		);

		return implode('', $eventSpans); // Join with no delimiter
	} else {
		return '';
	}
}

// Helper Function to get relay team events for table: (Modified)
function amm_get_relay_team_events_for_table($team_id, $meeting_id) {

	global $wpdb;

	$events = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT event_name, event_class FROM {$wpdb->prefix}amm_relay_entries WHERE team_id = %d AND meeting_id = %d AND status = 'OK'",
			$team_id,
			$meeting_id
		),
		ARRAY_A
	);

	if ($events) {
		// Generate HTML with spans for each event
		$eventSpans = array_map(
			function ($entry) {
				return "<span class='event-name'>" . esc_html($entry['event_name']) . " (" . esc_html($entry['event_class']) . ")</span>";
			},
			$events
		);

		return implode('', $eventSpans); // Join with no delimiter
	} else {
		return '';
	}
}

// Get Club Options
add_action('wp_ajax_amm_get_club_options', 'amm_get_club_options_callback');
function amm_get_club_options_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	$file_path_clubs = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';

	$club_options = '<option value="">Select a club</option>';

	if (file_exists($file_path_clubs)) {
		$clubs = file($file_path_clubs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		foreach ($clubs as $club_line) {
			$parts = explode(',', $club_line);
			if (count($parts) === 2) {
				$club_long_name = trim($parts[0]);
				$club_short_name = trim($parts[1]);
				$club_options .= '<option value="' . esc_attr($club_short_name) . '">' . esc_html($club_long_name) . '</option>';
			}
		}
	} else {
		error_log("Error: clubs.txt file not found at " . $file_path_clubs);
		$club_options .= '<option value="">Error loading clubs</option>';
	}

	wp_send_json_success(array('club_options' => $club_options));
	wp_die();
}

// These functions handle exporting meeting entries to a CSV file.
add_action('wp_ajax_amm_export_entries', 'amm_export_entries_callback');
function amm_export_entries_callback() {

	if (!isset($_GET['meeting_id']) || !isset($_GET['nonce']) || !wp_verify_nonce($_GET['nonce'], 'amm_export_entries')) {
		wp_send_json_error('Invalid request.');
	}

	$meeting_post_id = intval($_GET['meeting_id']);

	global $wpdb;
	$meeting_entries_table = $wpdb->prefix . 'amm_meeting_entries';
	$relay_entries_table = $wpdb->prefix . 'amm_relay_entries';

	$meeting_name = get_the_title($meeting_post_id);

	// Fetch meeting entries
	$meeting_entries = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT
                id,
                event_name,
                CONCAT(first_name, ' ', last_name) AS team_long_name,
                '' AS team_short_name,
                gender AS event_gender,
                event_class,
                club,
                country
            FROM $meeting_entries_table
            WHERE meeting_post_id = %d AND status = 'OK'",
			$meeting_post_id
		),
		ARRAY_A
	);

	// Fetch relay entries
	$relay_entries = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT
                id,
                event_name,
                team_long_name,
                team_short_name,
                event_gender,
                event_class,
                club,
                country
            FROM $relay_entries_table
            WHERE meeting_post_id = %d AND status = 'OK'",
			$meeting_post_id
		),
		ARRAY_A
	);

	// Combine the entries
	$all_entries = array_merge($meeting_entries, $relay_entries);

	if ($all_entries) {
		// Convert event names to short names
		$all_entries = amm_convert_event_names($all_entries);

		header('Content-Type: text/csv; charset=utf-8');
		$filename = 'meeting_and_relay_entries_' . sanitize_title($meeting_name) . '.csv';
		header('Content-Disposition: attachment; filename="' . rawurlencode($filename) . '"');
		$output = fopen('php://output', 'w');

		// Define the header row
		$header = array(
			'id',
			'event_name',
			'team_long_name',
			'team_short_name',
			'event_gender',
			'event_class',
			'club',
			'country',
		);
		fputcsv($output, $header);

		// Output the data rows
		foreach ($all_entries as $row) {
			fputcsv($output, $row);
		}
		fclose($output);
		exit;
	} else {
		wp_send_json_error('No entries found for this meeting.');
	}

	wp_die();
}

/**
 * Converts event names to short names using data from events.txt.
 *
 * @param array $entries Array of meeting entries.
 * @return array Modified array with short event names.
 */
function amm_convert_event_names($entries) {

	$events_file = plugin_dir_path(__FILE__) . 'includes/txt/events.txt';
	if (file_exists($events_file)) {
		$events_data = file($events_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		$event_mapping = [];
		foreach ($events_data as $event_line) {
			list($long_name, $short_name) = explode(',', $event_line);
			$event_mapping[trim($long_name)] = trim($short_name);
		}

		foreach ($entries as &$entry) {
			if (isset($event_mapping[trim($entry['event_name'])])) {
				$entry['event_name'] = $event_mapping[trim($entry['event_name'])];
			}
		}
	}
	return $entries;
}

// Get athlete by id: May be redundant
function amm_get_athlete_by_id($athlete_id) {

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';
	$athlete = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $table_name WHERE id = %d",
			$athlete_id
		),
		ARRAY_A // Return the result as an associative array
	);

	return $athlete; // Returns null if athlete not found
}
