<?php

function amm_export_entries_page_content() {

	?>

				<div class="wrap">
					<h1>Export Meeting Entries</h1>
					<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
						<input type="hidden" name="action" value="amm_export_entries" /> <?php wp_nonce_field('amm_export_entries'); ?>
						<p>
							<label for="meeting_filter">Filter by Meeting:</label>
							<select name="meeting_filter" id="meeting_filter">
								<option value="">All Meetings</option> <?php

								global $wpdb;
								$meetings = $wpdb->get_results("SELECT ID, post_title FROM {$wpdb->prefix}posts WHERE post_type = 'meeting'");
								foreach ($meetings as $meeting) : ?> <option value="<?php echo $meeting->ID; ?>">
													<?php echo esc_html($meeting->post_title); ?></option> <?php endforeach; ?>
							</select>
						</p>
						<p>
							<label for="export_format">Export Format:</label>
							<select name="export_format" id="export_format">
								<option value="csv">CSV</option>
								<option value="xml">XML</option>
								<option value="json">JSON</option>
							</select>
						</p>
						<p><input type="submit" class="button button-primary" value="Export Entries" /></p>
					</form>
					<!-- <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
			<input type="hidden" name="action" value="amm_export_entries_pdf" /> <?php wp_nonce_field('amm_export_entries'); ?> <p>
				<label for="meeting_filter_pdf">Filter by Meeting (PDF):</label>
				<select name="meeting_filter" id="meeting_filter_pdf">
					<option value="">All Meetings</option> <?php

					global $wpdb;
					$meetings = $wpdb->get_results("SELECT ID, post_title FROM {$wpdb->prefix}posts WHERE post_type = 'meeting'");
					foreach ($meetings as $meeting) : ?> <option value="<?php echo $meeting->ID; ?>"><?php echo esc_html($meeting->post_title); ?></option> <?php endforeach; ?>
				</select>
			</p>
			<p><input type="submit" class="button" value="Export PDF by Club" /></p>
		</form> -->
				</div> <?php

}

add_action('admin_post_amm_export_entries', 'amm_export_entries_process');
function amm_export_entries_process() {

	// Check nonce for security
	check_admin_referer('amm_export_entries');

	global $wpdb;

	// Get meeting filter
	$meeting_filter = isset($_POST['meeting_filter']) ? intval($_POST['meeting_filter']) : '';

	// Fetch meeting entries
	$meeting_sql = "SELECT
                        a.first_name,
                        a.last_name,
                        a.gender,
                        a.date_of_birth,
                        a.club,
                        a.country,
                        me.event_name,
                        me.event_class AS class,
                        me.id AS entry_id,
                        me.meeting_post_id AS meeting_id,
                        me.athlete_id
                    FROM {$wpdb->prefix}amm_meeting_entries AS me
                    LEFT JOIN {$wpdb->prefix}amm_athletes AS a ON me.athlete_id = a.id
                    WHERE me.status = 'OK'";

	// Fetch relay entries
	$relay_sql = "SELECT
                        re.team_long_name AS first_name,
                        re.club AS last_name,
                        re.event_gender AS gender,
                        '' AS date_of_birth,
                        re.team_short_name AS club,
                        re.country,
                        re.event_name,
                        re.event_class AS class,
                        re.id AS entry_id,
                        re.meeting_id,
                        '' AS athlete_id
                    FROM {$wpdb->prefix}amm_relay_entries AS re
                    WHERE re.status = 'OK'";

	if (!empty($meeting_filter)) {
		$meeting_sql .= $wpdb->prepare(" AND me.meeting_post_id = %d", $meeting_filter);
		$relay_sql .= $wpdb->prepare(" AND re.meeting_id = %d", $meeting_filter);
	}

	$meeting_entries = $wpdb->get_results($meeting_sql, ARRAY_A);
	$relay_entries = $wpdb->get_results($relay_sql, ARRAY_A);

	// Combine the entries
	$all_entries = array_merge($meeting_entries, $relay_entries);

	// Get event short names
	$event_short_names = amm_get_event_short_names(); // Assuming you have this function available

	$format = isset($_POST['export_format']) ? sanitize_text_field($_POST['export_format']) : 'csv';

	switch ($format) {
		case 'csv':
			amm_export_to_csv($all_entries);
			break;
		case 'xml':
			amm_export_to_xml($all_entries);
			break;
		case 'json':
			amm_export_to_json($all_entries);
			break;
		default:
			amm_export_to_csv($all_entries); // Default to CSV
			break;
	}

	exit;
}

function amm_export_to_csv($entries) {

	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename=meeting-entries.csv');

	$output = fopen('php://output', 'w');
	fputcsv($output, array('First Name', 'Last Name', 'Gender', 'Date of Birth', 'Club', 'Country', 'Event', 'Class', 'Entry ID', 'Meeting ID', 'Athlete ID'));

	foreach ($entries as $entry) {
		// Use short event name if available
		$event_name = isset(amm_get_event_short_names()[$entry['event_name']]) ? amm_get_event_short_names()[$entry['event_name']] : $entry['event_name'];
		$entry['event'] = $event_name; // Update the array key to 'Event'

		fputcsv($output, array(
			$entry['first_name'],
			$entry['last_name'],
			$entry['gender'],
			$entry['date_of_birth'],
			$entry['club'],
			$entry['country'],
			$entry['event'],
			$entry['class'],
			$entry['entry_id'],
			$entry['meeting_id'],
			$entry['athlete_id'],
		));
	}

	fclose($output);
}

function amm_export_to_xml($entries) {

	header('Content-Type: application/xml; charset=utf-8');
	header('Content-Disposition: attachment; filename=meeting-entries.xml');

	$xml = new SimpleXMLElement('<entries/>');
	foreach ($entries as $entry) {
		// Use short event name if available
		$event_name = isset(amm_get_event_short_names()[$entry['event_name']]) ? amm_get_event_short_names()[$entry['event_name']] : $entry['event_name'];
		$entry['event_name'] = $event_name; // Update the array with the short name
		$entry_xml = $xml->addChild('entry');
		$entry_xml->addChild('first_name', $entry['first_name']);
		$entry_xml->addChild('last_name', $entry['last_name']);
		$entry_xml->addChild('gender', $entry['gender']);
		$entry_xml->addChild('date_of_birth', $entry['date_of_birth']);
		$entry_xml->addChild('club', $entry['club']);
		$entry_xml->addChild('country', $entry['country']);
		$entry_xml->addChild('event', $entry['event_name']);
		$entry_xml->addChild('class', $entry['class']);
		$entry_xml->addChild('entry_id', $entry['entry_id']);
		$entry_xml->addChild('meeting_id', $entry['meeting_id']);
		$entry_xml->addChild('athlete_id', $entry['athlete_id']);
	}

	echo $xml->asXML();
}

function amm_export_to_json($entries) {

	header('Content-Type: application/json; charset=utf-8');
	header('Content-Disposition: attachment; filename=meeting-entries.json');

	$export_data = array_map(function ($entry) {
		$event_name = isset(amm_get_event_short_names()[$entry['event_name']]) ? amm_get_event_short_names()[$entry['event_name']] : $entry['event_name'];
		return array(
			'First Name' => $entry['first_name'],
			'Last Name' => $entry['last_name'],
			'Gender' => $entry['gender'],
			'Date of Birth' => $entry['date_of_birth'],
			'Club' => $entry['club'],
			'Country' => $entry['country'],
			'Event' => $event_name,
			'Class' => $entry['class'],
			'Entry ID' => $entry['entry_id'],
			'Meeting ID' => $entry['meeting_id'],
			'Athlete ID' => $entry['athlete_id'],
		);
	}, $entries);

	echo json_encode($export_data);
}

// Function to get event short names from events.txt
function amm_get_event_short_names() {

	$events_file = plugin_dir_path(__FILE__) . 'includes/txt/events.txt';
	if (file_exists($events_file)) {
		$events_data = file($events_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		$event_mapping = array();
		foreach ($events_data as $event_line) {
			list($long_name, $short_name) = explode(',', $event_line);
			$event_mapping[trim($long_name)] = trim($short_name);
		}
		return $event_mapping;
	}
	return array();
}

function amm_export_entries_pdf_process() {

	$api_key = '636faf26-4b65-4d85-b174-582273086926';
	$value = '<title>Test PDF conversion</title>This is the body';
	$result = file_get_contents("https://api.html2pdfrocket.com/pdf?apikey=" . urlencode($api_key) . "&value=" . urlencode($value));
	if ($result !== false) {
		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="test.pdf"');
		echo $result;
	} else {
		wp_die('Error generating PDF. API request failed.');
	}
	exit;
}

?>
