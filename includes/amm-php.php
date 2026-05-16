<?php

add_action( 'wp_ajax_amm_get_athletes_basic', 'amm_get_athletes_basic_callback' );
add_action( 'wp_ajax_nopriv_amm_get_athletes_basic', 'amm_get_athletes_basic_callback' );
function amm_get_athletes_basic_callback() {

	check_ajax_referer( 'amm_nonce', 'nonce' );

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';
	$user_id    = get_current_user_id();

	$athletes = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $table_name WHERE user_id = %d ORDER BY date_of_birth DESC",
			$user_id
		),
		ARRAY_A
	);
	if ( $athletes ) {
		$html = "<table class='table table-hover table-bordered test-table'>";
		$html .= "<tr><th>ID</th><th>First Name</th><th>Last Name</th><th>Date of Birth</th></tr>";
		foreach ( $athletes as $athlete ) {
			$html .= "<tr>";
			$html .= "<td>" . $athlete['id'] . "</td>";
			$html .= "<td>" . $athlete['first_name'] . "</td>";
			$html .= "<td>" . $athlete['last_name'] . "</td>";
			$html .= "<td>" . $athlete['date_of_birth'] . "</td>";
			$html .= "</tr>";
		}
		$html .= "</table>";

		$response      = array( 'data' => $html ); // Create the array
		$json_response = json_encode( $response ); // Manually encode the JSON
		header( 'Content-Type: application/json' ); // Set the content type header
		echo $json_response; // Echo the JSON string

	} else {
		$response      = array( 'message' => 'No athletes found or database error.' );
		$json_response = json_encode( $response );
		header( 'Content-Type: application/json' );
		echo $json_response;
	}

	wp_die(); // Important: Always call wp_die() after echoing the JSON
}

?>
