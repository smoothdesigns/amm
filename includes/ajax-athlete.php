<?php

// Get Athletes:
add_action('wp_ajax_amm_get_athletes', 'amm_get_athletes_callback');
add_action('wp_ajax_nopriv_amm_get_athletes', 'amm_get_athletes_callback');
// Added this line
function amm_get_athletes_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	// Verify the nonce for security
	if (!check_ajax_referer('amm_nonce', 'nonce')) {
		wp_send_json_error('Invalid nonce.');
		return; // Important: Exit the function after sending the error.
	}

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';
	$user_id = get_current_user_id();

	// Check if user is not logged in
	if ($user_id === 0) {
		wp_send_json_error(array(
			'success' => false,
			'message' => 'You must be logged in to view athletes. <a href="' . wp_login_url($_SERVER['HTTP_REFERER']) . '">Click here to log in</a>.', // Modified line
			'redirect' => wp_login_url($_SERVER['HTTP_REFERER']) // Included for javascript to use if needed. modified line
		));
		return; // Important: Exit the function after sending the error.
	}

	// Retrieve athletes from database
	$athletes = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $table_name WHERE user_id = %d ORDER BY date_of_birth DESC",
			$user_id
		),
		ARRAY_A
	);

	// Retrieve country names from cache or file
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
		}
		wp_cache_set('amm_country_names', $country_names);
	}

	// Retrieve club names from cache or file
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
		}
		wp_cache_set('amm_club_names', $club_names);
	}

	$athletes_html = "";

	// Generate HTML for athletes table
	if ($athletes) {
		$athletes_html .= "<div class='table-responsive shadow'>";
		$athletes_html .= "<table class='table table-striped table-hover mb-0' id='table-of-athletes' style='font-size: 1em;'>";
		$athletes_html .= "<thead><tr><th scope='col'>#</th><th scope='col'>Name</th><th scope='col'>DoB</th><th scope='col'>Class</th><th scope='col'>Club</th><th scope='col'>Country</th><th scope='col' class='text-center'>Actions</th></tr></thead>";
		$athletes_html .= "<tbody>";
		$counter = 1;
		foreach ($athletes as $athlete) {
			// Calculate Class
			$september_age = amm_calculate_september_age_from_dob($athlete['date_of_birth']);
			$class = amm_calculate_class($september_age, $athlete['gender']);

			// Format date of birth
			$dob_formatted = date_i18n('M j, Y', strtotime($athlete['date_of_birth']));

			// Add gender prefix
			$gender_prefix = ($athlete['gender'] == 'M') ? '<span class="gender-m">M</span>' : ($athlete['gender'] == 'F' ? '<span class="gender-f">F</span>' : '');

			// Construct full name
			$full_name = esc_html($athlete['first_name']) . ' ' . esc_html($athlete['middle_name']) . ' ' . esc_html($athlete['last_name']);

			// Create linked name
			$linked_name = '<a href="#" class="edit-athlete-link" data-id="' . esc_attr($athlete['id']) . '"><strong>' . $full_name . '</strong></a>';

			// Map country code to name
			$country_code = $athlete['country'];
			$country_name = isset($country_names[$country_code]) ? $country_names[$country_code] : $athlete['country'];

			// Map club short name to long name
			$club_short_name = $athlete['club'];
			$club_name = isset($club_names[$club_short_name]) ? $club_names[$club_short_name] : $athlete['club'];

			// Append athlete row to HTML
			$athletes_html .= "<tr scope='row' class='athlete-id-" . esc_attr($athlete['id']) . "' id='" . esc_attr($athlete['first_name']) . "'>";
			$athletes_html .= "<td>" . $counter . "</td>";
			$athletes_html .= "<td class='gender-name'>" . $gender_prefix . ' &middot; ' . $linked_name . "</td>";
			$athletes_html .= "<td class='dob-formatted'>" . $dob_formatted . "</td>";
			$athletes_html .= "<td class='class'>" . esc_html($class) . "</td>";
			$athletes_html .= "<td class='club'>" . esc_html($club_name) . "</td>";
			$athletes_html .= "<td class='country'>" . esc_html($country_name) . "</td>";
			$athletes_html .= "<td class='actions d-flex justify-content-evenly'>";
			$athletes_html .= "<a href='#' class='edit-athlete btn btn-warning' style='--bs-btn-padding-y: .25rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem;' data-id='" . esc_attr($athlete['id']) . "' title='Edit Athlete'><i class='fas fa-user-edit fa-sm'></i></a>";
			$athletes_html .= "<a href='#' class='delete-athlete btn btn-danger' style='--bs-btn-padding-y: .25rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem;' data-id='" . esc_attr($athlete['id']) . "' title='Delete Athlete'><i class='fas fa-user-times fa-sm'></i></a>";
			$athletes_html .= "</td>";
			$athletes_html .= "</tr>";
			$counter++;
		}
		$athletes_html .= "</tbody></table></div>";
	} else {
		$athletes_html .= "<p>No athletes found.</p>";
	}

	// Clean and send the HTML response
	$athletes_html = trim($athletes_html);
	$athletes_html = preg_replace('/[\x00-\x1F\x7F-\xFF]/', '', $athletes_html);
	$response = array('success' => true, 'data' => $athletes_html);
	$json_response = json_encode($response);
	header('Content-Type: application/json');
	echo $json_response;
	wp_die();
}

// Add Athlete:
add_action('wp_ajax_amm_add_athlete', 'amm_add_athlete_callback');
function amm_add_athlete_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';

	// Sanitized Fields
	$first_name = sanitize_text_field($_POST['first_name']);
	$middle_name = sanitize_text_field($_POST['middle_name']);
	$last_name = sanitize_text_field($_POST['last_name']);
	$gender = sanitize_text_field($_POST['gender']);
	$date_of_birth = sanitize_text_field($_POST['date_of_birth']);

	// Sanitize year of birth
	$year_of_birth = sanitize_text_field(date('Y', strtotime($date_of_birth)));
	$club = sanitize_text_field($_POST['club']);
	$country = sanitize_text_field($_POST['country']);

	// Handle new club addition
	if ($club === 'add_new_club') {
		$new_club = sanitize_text_field($_POST['new_club']);
		if (!empty($new_club)) {
			$file_path = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';
			$clubs = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			if ($clubs === false) {
				error_log("Error reading clubs.txt file.");
				wp_send_json_error(array('message' => 'Error reading clubs.txt file.'));
				wp_die();
			}
			$clubs[] = $new_club . ',' . $new_club;

			// Sort clubs alphabetically
			sort($clubs);

			$result = file_put_contents($file_path, implode(PHP_EOL, $clubs));
			if ($result === false) {
				error_log("Error writing to clubs.txt file.");
				wp_send_json_error(array('message' => 'Error writing to clubs.txt file.'));
				wp_die();
			}
			$club = $new_club; // Use new club for athlete record

			// Clear the cache after adding the new club
			wp_cache_delete('amm_club_names');
		} else {
			wp_send_json_error(array('message' => 'New club name is required.'));
			wp_die();
		}
	}

	// Use helper functions for age calculation:
	$age = amm_calculate_age_from_dob($date_of_birth);
	$september_age = amm_calculate_september_age_from_dob($date_of_birth);

	// Sanitize calculated values:
	$age = intval($age);
	$september_age = intval($september_age);
	$user_id = get_current_user_id();

	// Database insert
	$result = $wpdb->insert($table_name, array(
		'first_name' => $first_name,
		'middle_name' => $middle_name,
		'last_name' => $last_name,
		'gender' => $gender,
		'date_of_birth' => $date_of_birth,
		'year_of_birth' => $year_of_birth,
		'age' => $age,
		'september_age' => $september_age,
		'club' => $club,
		'country' => $country,
		'user_id' => $user_id,
	));

	if ($result) {
		wp_send_json_success(array('message' => 'Athlete added successfully.'));
	} else {
		$error_message = $wpdb->last_error ? $wpdb->last_error : 'Error adding athlete.';
		wp_send_json_error(array('message' => $error_message));
	}

	wp_die();
}

// Edit Athlete:
add_action('wp_ajax_amm_update_athlete', 'amm_update_athlete_callback');
function amm_update_athlete_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';

	$athlete_id = intval($_POST['athlete_id']);
	$first_name = sanitize_text_field($_POST['first_name']);
	$middle_name = sanitize_text_field($_POST['middle_name']);
	$last_name = sanitize_text_field($_POST['last_name']);
	$gender = sanitize_text_field($_POST['gender']);
	$date_of_birth = sanitize_text_field($_POST['date_of_birth']);
	$club = sanitize_text_field($_POST['club']);
	$country = sanitize_text_field($_POST['country']);

	$year_of_birth = date('Y', strtotime($date_of_birth));
	$year_of_birth = sanitize_text_field($year_of_birth);

	$age = amm_calculate_age_from_dob($date_of_birth);
	$september_age = amm_calculate_september_age_from_dob($date_of_birth);

	$data = array(
		'first_name' => $first_name,
		'middle_name' => $middle_name,
		'last_name' => $last_name,
		'gender' => $gender,
		'date_of_birth' => $date_of_birth,
		'year_of_birth' => $year_of_birth,
		'age' => intval($age),
		'september_age' => intval($september_age),
		'club' => $club,
		'country' => $country,
	);

	$where = array(
		'id' => $athlete_id,
		'user_id' => get_current_user_id(),
	);

	$result = $wpdb->update($table_name, $data, $where);

	if ($result !== false) {
		wp_send_json_success(array('message' => 'Athlete updated successfully.'));
	} else {
		wp_send_json_error(array('message' => 'Error updating athlete: ' . $wpdb->last_error));
	}

	wp_die();
}

// Delete Athlete:
add_action('wp_ajax_amm_delete_athlete', 'amm_delete_athlete_callback');
function amm_delete_athlete_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$athletes_table = $wpdb->prefix . 'amm_athletes';
	$entries_table = $wpdb->prefix . 'amm_meeting_entries';
	$athlete_id = intval($_POST['athlete_id']);
	$user_id = get_current_user_id();


	// 1. Delete related entries from amm_meeting_entries
	$wpdb->delete($entries_table, array('athlete_id' => $athlete_id));

	// 2. Delete the athlete from amm_athletes
	$result = $wpdb->delete($athletes_table, array(
		'id' => $athlete_id,
		'user_id' => $user_id,
	));

	if ($result !== false && $result > 0) {
		wp_send_json_success(array('message' => 'Athlete deleted successfully.'));
	} else {
		wp_send_json_error(array('message' => 'Error deleting athlete.', 'db_error' => $wpdb->last_error));
	}

	wp_die();
}

// Get Athlete for Editing:
add_action('wp_ajax_amm_get_athlete', 'amm_get_athlete_callback');
function amm_get_athlete_callback() {

	check_ajax_referer('amm_nonce', 'nonce');

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';
	$athlete_id = intval($_POST['athlete_id']);
	$user_id = get_current_user_id();

	$athlete = $wpdb->get_row(
		$wpdb->prepare("SELECT * FROM $table_name WHERE id = %d AND user_id = %d", $athlete_id, $user_id),
		ARRAY_A
	);

	if ($athlete) {
		// Fetch club options
		$file_path_clubs = AMM_PLUGIN_DIR . 'includes/txt/clubs.txt';
		$club_options = '<option value="">Select a club</option>';

		if (file_exists($file_path_clubs)) {
			$clubs = file($file_path_clubs, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			foreach ($clubs as $club_line) {
				$parts = explode(',', $club_line);
				if (count($parts) === 2) {
					$club_long_name = trim($parts[0]); // Long name is now first
					$club_short_name = trim($parts[1]); // Short name is now second
					$selected = selected($athlete['club'], $club_short_name, false); // Corrected order
					$club_options .= '<option value="' . esc_attr($club_short_name) . '"' . $selected . '>' . esc_html($club_long_name) . '</option>';
				}
			}
		} else {
			error_log("Error: clubs.txt file not found at " . $file_path_clubs);
			$club_options .= '<option value="">Error loading clubs</option>';
		}

		wp_send_json_success(array(
			'data' => $athlete,
			'club_options' => $club_options,
		));
	} else {
		wp_send_json_error(array('message' => 'Athlete not found.'));
	}

	wp_die();
}

// Get Events for a Specific Athlete:
add_action('wp_ajax_amm_get_athlete_events', 'amm_get_athlete_events_callback');
function amm_get_athlete_events_callback() {

	$athlete_id = isset($_POST['athlete_id']) ? intval($_POST['athlete_id']) : null;
	$meeting_id = isset($_POST['meeting_id']) ? intval($_POST['meeting_id']) : null;

	if (!$athlete_id || !$meeting_id) {
		wp_send_json_error(array('message' => 'Missing or invalid athlete_id or meeting_id'));
		wp_die();
	}

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';

	$athlete = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $table_name WHERE id = %d",
			$athlete_id
		),
		ARRAY_A
	);

	if (!$athlete) {
		wp_send_json_error(array('message' => 'Athlete not found.'));
		wp_die();
	}

	$athlete_name = $athlete['first_name'] . ' ' . $athlete['middle_name'] . ' ' . $athlete['last_name'];
	$dob = $athlete['date_of_birth'];
	$gender = $athlete['gender'];

	// 2. Calculate Athlete's Class
	$september_age = amm_calculate_september_age_from_dob($dob);
	$class = amm_calculate_class($september_age, $gender);

	// 3. Get All Events for the Meeting
	$events = get_post_meta($meeting_id, 'meeting_events', true);

	// 4. Filter Events and Add Status
	$filtered_events = [];
	if ($events && is_array($events)) {
		foreach ($events as $event) {
			if ($event['gender'] === $gender && $event['class'] === $class) {
				// Query to get the status
				global $wpdb;
				$entry_table = $wpdb->prefix . 'amm_meeting_entries';
				$entry = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT status
                        FROM $entry_table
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

				$event['status'] = $entry && isset($entry['status']) ? $entry['status'] : null;

				$filtered_events[] = $event;
			}
		}
	}

	// 5. Send JSON Response
	if (!empty($filtered_events)) {
		wp_send_json_success($filtered_events);
	} else {
		wp_send_json_error('No matching events found for ' . $athlete_name);
	}

	wp_die();
}
