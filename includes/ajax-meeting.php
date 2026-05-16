<?php

// Save Meeting Entries:
add_action('wp_ajax_amm_save_meeting_entries', 'amm_save_meeting_entries_callback');
function amm_save_meeting_entries_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	// Parameter validation
	if (!isset($_POST['athlete_id']) || !isset($_POST['meeting_id'])) {
		wp_send_json_error('Missing athlete or meeting ID.');
		wp_die();
	}

	$athlete_id = intval($_POST['athlete_id']);
	$meeting_id = intval($_POST['meeting_id']);
	$events = isset($_POST['events']) ? json_decode(stripslashes($_POST['events']), true) : [];
	$unchecked_events = isset($_POST['unchecked_events']) ? $_POST['unchecked_events'] : [];

	global $wpdb;
	$athletes_table = $wpdb->prefix . 'amm_athletes';
	$entries_table = $wpdb->prefix . 'amm_meeting_entries';

	// Fetch athlete details if there are events to save
	if (!empty($events)) {
		$athlete = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT first_name, last_name, gender, date_of_birth, club, country FROM $athletes_table
                WHERE id = %d",
				$athlete_id
			),
			ARRAY_A
		);

		if (!$athlete) {
			wp_send_json_error('Athlete not found.');
			wp_die();
		}

		$september_age = amm_calculate_september_age_from_dob($athlete['date_of_birth']);
		$class = amm_calculate_class($september_age, $athlete['gender']);
	}

	// 2. Save/Update Entries
	foreach ($events as $event) {
		$existing_entry = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id
                FROM $entries_table
                WHERE athlete_id = %d
                AND meeting_id = %d
                AND event_name = %s
                AND event_class = %s
                AND event_gender = %s",
				$athlete_id,
				$meeting_id,
				$event['name'],
				$event['class'],
				$event['gender']
			),
			ARRAY_A
		);

		if (!$existing_entry) {
			$insert_data = array(
				'meeting_id' => $meeting_id,
				'meeting_post_id' => $meeting_id,
				'athlete_id' => $athlete_id,
				'first_name' => isset($athlete['first_name']) ? $athlete['first_name'] : '',
				'last_name' => isset($athlete['last_name']) ? $athlete['last_name'] : '',
				'gender' => isset($athlete['gender']) ? $athlete['gender'] : '',
				'date_of_birth' => isset($athlete['date_of_birth']) ? $athlete['date_of_birth'] : '0000-00-00',
				'club' => isset($athlete['club']) ? $athlete['club'] : '',
				'country' => isset($athlete['country']) ? $athlete['country'] : '',
				'class' => isset($class) ? $class : '',
				'event_name' => $event['name'],
				'event_class' => $event['class'],
				'event_gender' => $event['gender'],
				'user_id' => get_current_user_id(),
				'status' => 'OK'
			);

			$insert_result = $wpdb->insert($entries_table, $insert_data);

			if ($insert_result === false) {
				error_log("amm_save_meeting_entries_callback: Insert failed - " . $wpdb->last_error);
			}
		} else {
			error_log("amm_save_meeting_entries_callback: Entry already exists - " . print_r($event, true));
		}
	}

	// Withdraw Unchecked Entries
	foreach ($unchecked_events as $event) {
		$update_result = $wpdb->update(
			$entries_table,
			array('status' => 'Withdrawn'),
			array(
				'athlete_id' => $athlete_id,
				'meeting_id' => $meeting_id,
				'event_name' => $event['name'],
				'event_class' => $event['class'],
				'event_gender' => $event['gender']
			)
		);

		if ($update_result === false) {
			error_log("amm_save_meeting_entries_callback: Update failed - " . $wpdb->last_error);
		} else {
			error_log("amm_save_meeting_entries_callback: Updated event to withdrawn - " . print_r($event, true));
		}
	}

	wp_send_json_success();
	wp_die();
}

// Get Saved Entries
add_action('wp_ajax_amm_get_saved_entries', 'amm_get_saved_entries_callback');
function amm_get_saved_entries_callback() {

	global $wpdb;

	$athlete_id = isset($_POST['athlete_id']) ? intval($_POST['athlete_id']) : 0;
	$meeting_id = isset($_POST['meeting_id']) ? intval($_POST['meeting_id']) : 0;

	if (!$athlete_id || !$meeting_id) {
		wp_send_json_error('Invalid athlete or meeting ID.');
		wp_die();
	}

	$entries_table = $wpdb->prefix . 'amm_meeting_entries';
	$saved_entries = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT event_name, event_class, event_gender, status
            FROM $entries_table
            WHERE meeting_id = %d
            AND athlete_id = %d",
			$meeting_id,
			$athlete_id
		),
		ARRAY_A
	);

	if ($saved_entries === false) {
		wp_send_json_error('Database query failed.');
		wp_die();
	}

	wp_send_json_success($saved_entries);
	wp_die();
}

// Check for Deselected Entries
add_action('wp_ajax_amm_check_deselected_entries', 'amm_check_deselected_entries_callback');
function amm_check_deselected_entries_callback() {

	$athlete_id = intval($_POST['athlete_id']);
	$meeting_id = intval($_POST['meeting_id']);

	$events = $_POST['events'];

	global $wpdb;
	$entries_table = $wpdb->prefix . 'amm_meeting_entries';
	$saved_entries = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT event_name, event_class, event_gender
            FROM $entries_table
            WHERE meeting_id = %d
            AND athlete_id = %d",
			$meeting_id,
			$athlete_id
		),
		ARRAY_A
	);

	$deselected_events = [];

	foreach ($saved_entries as $saved_entry) {
		$found = false;
		foreach ($events as $event) {
			if (
				$saved_entry['event_name'] === $event['name'] &&
				$saved_entry['event_class'] === $event['class'] &&
				$saved_entry['event_gender'] === $event['gender']
			) {
				$found = true;
				break;
			}
		}

		if (!$found) {

			$deselected_events[] = $saved_entry['event_name'];
		}
	}

	wp_send_json_success($deselected_events);
	wp_die();
}

// Get Events for the Current Meeting:
add_action('wp_ajax_amm_get_meeting_events', 'amm_get_meeting_events_callback');
function amm_get_meeting_events_callback() {

	ob_start();
	check_ajax_referer('amm_nonce', 'nonce');

	// Define Variables
	$athlete_id = intval($_POST['athlete_id']);
	$meeting_id = intval($_POST['meeting_id']);
	$post_id = intval($_POST['amm_post_id']);

	// Define Gender and Date of Birth
	$athlete_gender = sanitize_text_field($_POST['athlete_gender']);
	$athlete_dob = sanitize_text_field($_POST['athlete_dob']);

	// Calculate September Age and Class
	$september_age = amm_calculate_september_age_from_dob($athlete_dob);
	$class = amm_calculate_class($september_age, $athlete_gender);

	// Serialize Events
	$events = get_post_meta($post_id, 'meeting_events', true);
	$events = maybe_unserialize($events);

	// Check if events are not empty
	$filtered_events = array();
	if (is_array($events) && !empty($events)) {

		foreach ($events as $event) {
			if (
				$event['class'] == $class &&
				strtolower($event['gender']) == strtolower($athlete_gender) &&
				$event['athlete_id'] == $athlete_id &&
				$event['meeting_id'] == $meeting_id
			) {
				$filtered_events[] = $event;
			}
		}
	}

	// Filter Events
	if (!empty($filtered_events)) {
		$events_html = "<div class='table-responsive'><form id='register-athlete-events-form'><table class='table table-striped table-hover table-sm mb-0' style='font-size: 1em;'>";
		$events_html .= "<thead><tr><th scope='col'>Event</th><th scope='col'>Class</th><th scope='col'>Gender</th><th scope='col'>Register</th></tr></thead><tbody>";

		foreach ($filtered_events as $event) {
			$events_html .= "<tr>";
			$events_html .= "<td>" . esc_html($event['name']) . "</td>";
			$events_html .= "<td>" . esc_html($event['class']) . "</td>";
			$events_html .= "<td>" . esc_html($event['gender']) . "</td>";
			$events_html .= "<td><input type='checkbox' name='event_ids[]' value='" . esc_attr($event['id']) . "' data-event-id='" . esc_attr($event['id']) . "'></td>";
			$events_html .= "</tr>";
		}

		$events_html .= "</tbody></table><div class='col-12 mt-3 d-flex justify-content-end'><button type='submit' class='btn btn-primary'>Register for Events</button></div></form></div>";
		wp_send_json_success(array('data' => $events_html));
	} else {
		wp_send_json_error(array('data' => array('message' => "No events found.")));
	}

	ob_end_flush();
	wp_die();
}
