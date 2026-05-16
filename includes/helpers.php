<?php

// Calculates Age from [date_of_birth]
function amm_calculate_age_from_dob( $date_of_birth ) {

	try {
		if ( empty( $date_of_birth ) ) {
			return null;
		}

		$birth_date = new DateTime( $date_of_birth );
		$current_date = new DateTime();
		$age = $current_date->diff( $birth_date )->y;

		return $age;

	} catch (Exception $e) {
		error_log( "Error calculating age: " . $e->getMessage() );
		return null;
	}
}

// Calculates September Age from [date_of_birth]
function amm_calculate_september_age_from_dob( $date_of_birth ) {

	try {
		if ( empty( $date_of_birth ) ) {
			return null;
		}

		$birth_date = new DateTime( $date_of_birth );
		$current_year = 2025; // For testing. In production, use date('Y')
		$august_31st = new DateTime( "$current_year-08-31" );

		$age = $birth_date->diff( $august_31st )->y;

		return $age;

	} catch (Exception $e) {
		error_log( "Error calculating September age: " . $e->getMessage() );
		return null;
	}
}

// Calculates Athlete's Class based on $september_age & $gender
function amm_calculate_class( $september_age, $gender ) {

	if ( $september_age === null || empty( $gender ) ) {
		return 'N/A';
	}

	$september_age = (int) $september_age;

	$gender = strtoupper( $gender ); // Make case-insensitive

	if ( $gender == 'F' ) {
		if ( $september_age <= 13 ) {
			return 'Class 4';
		} elseif ( $september_age == 14 || $september_age == 15 ) {
			return 'Class 3';
		} elseif ( $september_age == 16 || $september_age == 17 ) {
			return 'Class 2';
		} elseif ( $september_age == 18 || $september_age == 19 ) {
			return 'Class 1';
		} else {
			return 'Senior';
		}
	} elseif ( $gender == 'M' ) {
		if ( $september_age <= 14 ) {
			return 'Class 3';
		} elseif ( $september_age == 15 || $september_age == 16 ) {
			return 'Class 2';
		} elseif ( $september_age == 17 || $september_age == 18 || $september_age == 19 ) {
			return 'Class 1';
		} else {
			return 'Senior';
		}
	}
	return 'N/A';
}
