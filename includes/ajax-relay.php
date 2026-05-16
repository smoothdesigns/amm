<?php

// Get Relay Teams:
add_action('wp_ajax_amm_get_relay_teams', 'amm_get_relay_teams_callback');
function amm_get_relay_teams_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_relay_teams';
	$user_id = get_current_user_id();

	$relay_teams = $wpdb->get_results(
		$wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d", $user_id),
		ARRAY_A
	);

	// Country Names Caching:
	$country_names = wp_cache_get('amm_country_names');
	if (false === $country_names) {
		$file_path_countries = AMM_PLUGIN_DIR . 'includes/txt/countries.txt';
		$country_names = array();

		if (file_exists($file_path_countries)) {
			$countries = file($file_path_countries, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			foreach ($countries as $country_line) {
				$parts = explode(',', $country_line);
				if (count($parts) === 2) {
					$country_code = trim($parts[0]);
					$country_name = trim($parts[1]);
					$country_names[$country_code] = $country_name;
				}
			}
		} else {
			error_log("Error: countries.txt file not found at " . $file_path_countries);
		}
		wp_cache_set('amm_country_names', $country_names);
	}

	// Club Names Caching:
	$club_names = wp_cache_get('amm_club_names');
	if (false === $club_names) {
		$file_path_clubs = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';
		$club_names = array();

		if (file_exists($file_path_clubs)) {
			$clubs = file($file_path_clubs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			foreach ($clubs as $club_line) {
				$parts = explode(',', $club_line);
				if (count($parts) === 2) {
					$club_long_name = trim($parts[0]);
					$club_short_name = trim($parts[1]);
					$club_names[$club_short_name] = $club_long_name;
				}
			}
		} else {
			error_log("Error: clubs.txt file not found at " . $file_path_clubs);
		}
		wp_cache_set('amm_club_names', $club_names);
	}

	$relay_teams_data = array();
	if ($relay_teams) {
		foreach ($relay_teams as $relay_team) {
			$country_name = isset($country_names[$relay_team['country']]) ? $country_names[$relay_team['country']] : $relay_team['country'];
			$club_name = isset($club_names[$relay_team['club_school']]) ? $club_names[$relay_team['club_school']] : $relay_team['club_school'];

			// Fetch Relay Team Events: (unchanged)
			$relay_entries = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT event_name
                    FROM {$wpdb->prefix}amm_relay_entries
                    WHERE team_id = %d",
					$relay_team['id']
				),
				ARRAY_A
			);

			$event_names = array_column($relay_entries, 'event');

			$relay_teams_data[] = array(
				'id' => $relay_team['id'],
				'relay_name' => $relay_team['relay_name'],
				'club_school' => $club_name,
				'country' => $country_name,
				'gender' => $relay_team['gender'],
				'events' => $event_names, // Add event names to the data
				'teamLongName' => $relay_team['teamLongName'], // Add long name
				'teamShortName' => $relay_team['teamShortName'], // Add short name
			);
		}
		wp_send_json_success(array('relay_teams' => $relay_teams_data));
	} else {
		wp_send_json_error(array('message' => 'No relay teams found.'));
	}

	wp_die();
}

// Add Relay Team:
add_action('wp_ajax_amm_add_relay_team', 'amm_add_relay_team_callback');
function amm_add_relay_team_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_relay_teams';

	// Sanitized Fields
	$relay_name = sanitize_text_field($_POST['relay_name']);
	$club_school = sanitize_text_field($_POST['club']); // Corrected column name
	$country = sanitize_text_field($_POST['country']);
	$gender = sanitize_text_field($_POST['gender']);

	// Handle new club addition
	if ($club_school === 'add_new_club') {
		$new_club = sanitize_text_field($_POST['new_club']);
		if (!empty($new_club)) {
			$file_path = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';
			$clubs = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			if ($clubs === false) {
				error_log("Error reading clubs.txt file.");
				wp_send_json_error(array('message' => 'Error reading clubs.txt file.'));
				wp_die();
			}
			$clubs[] = $new_club . ',' . $new_club; // Add new club to array with short and long name

			// Sort clubs alphabetically
			sort($clubs);

			$result = file_put_contents($file_path, implode(PHP_EOL, $clubs));
			if ($result === false) {
				$error = error_get_last();
				error_log("Error writing to clubs.txt file: " . print_r($error, true)); // Log detailed error
				wp_send_json_error(array('message' => 'Error writing to clubs.txt file.'));
				wp_die();
			}
			$club_school = $new_club; // Use new club for athlete record
			wp_cache_delete('amm_club_names');
		} else {
			wp_send_json_error(array('message' => 'New club name is required.'));
			wp_die();
		}
	}

	$user_id = get_current_user_id();

	// Get club names from cache
	$club_names = wp_cache_get('amm_club_names');
	if (false === $club_names) {
		$file_path_clubs = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';
		$club_names = array();

		if (file_exists($file_path_clubs)) {
			$clubs = file($file_path_clubs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			foreach ($clubs as $club_line) {
				$parts = explode(',', $club_line);
				if (count($parts) === 2) {
					$club_long_name = trim($parts[0]);
					$club_short_name = trim($parts[1]);
					$club_names[$club_short_name] = $club_long_name;
				}
			}
		} else {
			error_log("Error: clubs.txt file not found at " . $file_path_clubs);
		}
		wp_cache_set('amm_club_names', $club_names);
	}

	// Retrieve long and short names
	$team_long_name = isset($club_names[$club_school]) ? $club_names[$club_school] : $club_school;
	$team_short_name = $club_school;

	// Database insert
	$result = $wpdb->insert($table_name, array(
		'relay_name' => $relay_name,
		'club_school' => $club_school, // Corrected column name
		'country' => $country,
		'gender' => $gender,
		'user_id' => $user_id,
		'teamLongName' => $team_long_name, // Add long name
		'teamShortName' => $team_short_name, // Add short name
	));

	if ($result) {
		wp_send_json_success(array('message' => 'Relay team added successfully.'));
	} else {
		$error_message = $wpdb->last_error ? $wpdb->last_error : 'Error adding relay team.';
		wp_send_json_error(array('message' => $error_message));
	}

	wp_die();
}

// Get Relay Team for Editing:
add_action('wp_ajax_amm_get_relay_team', 'amm_get_relay_team_callback');
function amm_get_relay_team_callback() {

	global $wpdb;
	check_ajax_referer('amm_nonce', 'nonce');

	$relay_id = isset($_POST['relay_id']) ? intval($_POST['relay_id']) : 0;
	$relay_teams_table = $wpdb->prefix . 'amm_relay_teams';

	$relay_team = $wpdb->get_row(
		$wpdb->prepare("SELECT * FROM $relay_teams_table WHERE id = %d", $relay_id),
		ARRAY_A
	);

	if ($relay_team) {
		wp_send_json_success($relay_team);
	} else {
		wp_send_json_error(array('message' => 'Relay team not found.'));
	}
}

// Edit Relay Team:
add_action('wp_ajax_amm_update_relay_team', 'amm_update_relay_team_callback');
function amm_update_relay_team_callback() {

	global $wpdb;
	check_ajax_referer('amm_nonce', 'nonce');

	$relay_id = isset($_POST['relay_id']) ? intval($_POST['relay_id']) : 0;
	$relay_name = sanitize_text_field($_POST['relay_name']);
	$club_school = sanitize_text_field($_POST['club_school']);
	$country = sanitize_text_field($_POST['country']);
	$gender = sanitize_text_field($_POST['gender']);

	$relay_teams_table = $wpdb->prefix . 'amm_relay_teams';

	// Get club names from cache
	$club_names = wp_cache_get('amm_club_names');
	if (false === $club_names) {
		$file_path_clubs = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';
		$club_names = array();

		if (file_exists($file_path_clubs)) {
			$clubs = file($file_path_clubs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			foreach ($clubs as $club_line) {
				$parts = explode(',', $club_line);
				if (count($parts) === 2) {
					$club_long_name = trim($parts[0]);
					$club_short_name = trim($parts[1]);
					$club_names[$club_short_name] = $club_long_name;
				}
			}
		} else {
			error_log("Error: clubs.txt file not found at " . $file_path_clubs);
		}
		wp_cache_set('amm_club_names', $club_names);
	}

	// Retrieve long and short names
	$team_long_name = isset($club_names[$club_school]) ? $club_names[$club_school] : $club_school;
	$team_short_name = $club_school;

	$updated = $wpdb->update(
		$relay_teams_table,
		array(
			'relay_name' => $relay_name,
			'club_school' => $club_school,
			'country' => $country,
			'gender' => $gender,
			'teamLongName' => $team_long_name, // Add long name
			'teamShortName' => $team_short_name, // Add short name
		),
		array('id' => $relay_id),
		array('%s', '%s', '%s', '%s', '%s', '%s'),
		array('%d')
	);

	if ($updated !== false) {
		wp_send_json_success(array('message' => 'Relay team updated successfully.'));
	} else {
		wp_send_json_error(array('message' => 'Failed to update relay team.'));
	}
}

// Delete Relay Team:
add_action('wp_ajax_amm_delete_relay_team', 'amm_delete_relay_team_callback');
function amm_delete_relay_team_callback() {

	global $wpdb;
	check_ajax_referer('amm_nonce', 'nonce');

	$relay_id = isset($_POST['relay_id']) ? intval($_POST['relay_id']) : 0;
	$relay_teams_table = $wpdb->prefix . 'amm_relay_teams';

	$deleted = $wpdb->delete(
		$relay_teams_table,
		array('id' => $relay_id),
		array('%d')
	);

	if ($deleted !== false) {
		wp_send_json_success(array('message' => 'Relay team deleted successfully.'));
	} else {
		wp_send_json_error(array('message' => 'Failed to delete relay team.'));
	}
}

// Get Relay Team Events:
add_action('wp_ajax_amm_get_relay_team_events', 'amm_get_relay_team_events_callback');
function amm_get_relay_team_events_callback() {

	// 1. Sanitize and Validate Input Data
	$team_id = isset($_POST['team_id']) ? intval($_POST['team_id']) : null;
	$meeting_id = isset($_POST['meeting_id']) ? intval($_POST['meeting_id']) : null;

	if (!$team_id || !$meeting_id) {
		wp_send_json_error(array('message' => 'Missing or invalid team_id or meeting_id'));
		wp_die();
	}

	global $wpdb;
	$relay_teams_table = $wpdb->prefix . 'amm_relay_teams';

	$relay_team_data = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $relay_teams_table WHERE id = %d",
			$team_id
		),
		ARRAY_A
	);

	if (!$relay_team_data) {
		wp_send_json_error(array('message' => 'Relay team not found.'));
		wp_die();
	}

	$gender = $relay_team_data['gender'];

	// 3. Get Events for the Meeting
	$events = get_post_meta($meeting_id, 'meeting_events', true);

	// 4. Filter Events and Add Status
	$filtered_events = []; // Initialize as an empty array!
	if ($events && is_array($events)) {
		foreach ($events as $event) {
			if ($event['gender'] === $gender && strpos($event['name'], 'Relay') !== false) {
				// 4.2. Get relay entry status from the database
				global $wpdb;
				$entry_table = $wpdb->prefix . 'amm_relay_entries';
				$entry = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT status FROM $entry_table
                        WHERE team_id = %d AND meeting_id = %d AND event_name = %s AND event_class = %s AND event_gender = %s",
						$team_id,
						$meeting_id,
						$event['name'],
						$event['class'],
						$event['gender']
					),
					ARRAY_A
				);

				// 4.3. Add 'status' to the event data
				$event['status'] = $entry && isset($entry['status']) ? $entry['status'] : null;

				$filtered_events[] = $event;
			}
		}
	}

	// 5. Send the Response
	if (!empty($filtered_events)) {
		wp_send_json_success(array('message' => 'Relay events found.', 'events' => $filtered_events));
	} else {
		wp_send_json_error(array('message' => 'No matching relay events found.'));
	}

	wp_die();
}

// Save relay team entries:
add_action('wp_ajax_amm_save_relay_team_entries', 'amm_save_relay_team_entries_callback');
function amm_save_relay_team_entries_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$relay_entries_table = $wpdb->prefix . 'amm_relay_entries';
	$relay_teams_table = $wpdb->prefix . 'amm_relay_teams';

	$team_id = isset($_POST['team_id']) ? intval($_POST['team_id']) : 0;
	$meeting_id = isset($_POST['meeting_id']) ? intval($_POST['meeting_id']) : 0;

	$events = isset($_POST['events']) ? json_decode(stripslashes($_POST['events']), true) : [];
	$unchecked_events = isset($_POST['unchecked_events']) ? $_POST['unchecked_events'] : [];

	// Delete unchecked events
	if (!empty($unchecked_events)) {
		foreach ($unchecked_events as $event) {

			$deleted = $wpdb->delete(
				$relay_entries_table,
				array(
					'team_id' => $team_id,
					'meeting_id' => $meeting_id,
					'event_name' => $event['name'],
					'event_class' => $event['class'],
					'event_gender' => $event['gender'],

				)
			);
			if ($deleted === false) {
				error_log("Database delete error: " . $wpdb->last_error);
				wp_send_json_error(array('message' => 'Database error during delete.'));
				wp_die();
			}
		}
	}

	// Add/update checked events
	if (!empty($events)) {
		foreach ($events as $event) {

			// Check if the event already exists
			$existing_event = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT * FROM $relay_entries_table
                    WHERE team_id = %d
                    AND meeting_id = %d
                    AND event_name = %s
                    AND event_class = %s
                    AND event_gender = %s",
					$team_id,
					$meeting_id,
					$event['name'],
					$event['class'],
					$event['gender']
				)
			);

			// Fetch team details (assuming you need these)
			$team_details = $wpdb->get_row(
				$wpdb->prepare(
					"SELECT relay_name, country, teamLongName, teamShortName FROM $relay_teams_table WHERE id = %d",
					$team_id
				)
			);

			$team_long_name = $team_details ? sanitize_text_field($team_details->teamLongName) : '';
			$team_short_name = $team_details ? sanitize_text_field($team_details->teamShortName) : '';
			$team_name = $team_details ? sanitize_text_field($team_details->relay_name) : '';
			$team_country = $team_details ? sanitize_text_field($team_details->country) : '';

			if ($existing_event) {
				// Update existing event
				$updated = $wpdb->update(
					$relay_entries_table,
					array(
						'status' => 'OK',
						'team_long_name' => $team_long_name,
						'team_short_name' => $team_short_name,
					),
					array(
						'team_id' => $team_id,
						'meeting_id' => $meeting_id,
						'event_name' => $event['name'],
						'event_class' => $event['class'],
						'event_gender' => $event['gender'],
						'club' => $team_name,
						'country' => $team_country,
						'meeting_post_id' => $meeting_id,
						'user_id' => get_current_user_id(),
					)
				);
				if ($updated === false) {
					error_log("Database update error: " . $wpdb->last_error);
					wp_send_json_error(array('message' => 'Database error during update.'));
					wp_die();
				}
			} else {
				// Insert new event
				$inserted = $wpdb->insert(
					$relay_entries_table,
					array(
						'team_id' => $team_id,
						'meeting_id' => $meeting_id,
						'event_name' => $event['name'],
						'event_class' => $event['class'],
						'event_gender' => $event['gender'],
						'club' => $team_name,
						'country' => $team_country,
						'team_long_name' => $team_long_name,
						'team_short_name' => $team_short_name,
						'meeting_post_id' => $meeting_id,
						'user_id' => get_current_user_id(),
					)
				);
				if ($inserted === false) {
					error_log("Database insert error: " . $wpdb->last_error);
					wp_send_json_error(array('message' => 'Database error during insert.'));
					wp_die();
				}
			}
		}
	}

	wp_send_json_success();
}

// Get saved relay team entries:
add_action('wp_ajax_amm_get_saved_relay_team_entries', 'amm_get_saved_relay_team_entries_callback');
function amm_get_saved_relay_team_entries_callback() {

	global $wpdb;
	$relay_entries_table = $wpdb->prefix . 'amm_relay_entries';

	$team_id = isset($_POST['team_id']) ? intval($_POST['team_id']) : 0;
	$meeting_id = isset($_POST['meeting_id']) ? intval($_POST['meeting_id']) : 0;

	if (!$team_id || !$meeting_id) {
		wp_send_json_error('Invalid relay team or meeting ID.');
		wp_die();
	}

	$saved_events = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT event_name, event_class, event_gender, status
             FROM $relay_entries_table
             WHERE meeting_id = %d AND team_id = %d",
			$meeting_id,
			$team_id
		),
		ARRAY_A
	);

	if ($saved_events === false) {
		wp_send_json_error('Database query failed.');
		wp_die();
	}

	wp_send_json_success($saved_events);
	wp_die();
}
