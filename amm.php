<?php

/**
 * Plugin Name: Advanced Meeting Manager (AMM)
 * Plugin URI: #
 * Description: Manages track & field meetings & athlete registrations.
 * Version: 1.9.2
 * Author: Thomas Mirmo & Gemini
 * Author URI: #
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: amm
 * Domain Path: /languages
 */

// Prevent direct access to the file. This ensures the code is only executed within the WordPress environment.
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

// Reads the plugin version from a file, providing a centralized place to manage the version.
$version_file = plugin_dir_path(__FILE__) . 'version.txt';
if (file_exists($version_file) && is_readable($version_file)) {
	$plugin_version = trim(file_get_contents($version_file));
	define('AMM_VERSION', $plugin_version);
} else {
	define('AMM_VERSION', '1.9.2'); // Fallback version if file is missing or unreadable.
}

// Define constants for plugin directories and URLs for easier access and maintenance.
define('AMM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AMM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AMM_PLUGIN_NAME', 'Athlete Meeting Manager (AMM)');
define('AMM_PLUGIN_DESCRIPTION', 'Manages track & field meetings & athlete registrations.');
define('AMM_PLUGIN_AUTHOR', 'Thomas Mirmo');

// Include all PHP files within the 'includes' directory.
foreach (glob(AMM_PLUGIN_DIR . 'includes/*.php') as $file) {
	require_once $file;
}

// Include the settings page file.
require_once AMM_PLUGIN_DIR . 'amm-admin-settings.php';
// Function to add the settings link to the plugin list
function amm_add_settings_link($links) {

	$settings_link = '<a href="' . admin_url('admin.php?page=amm-settings') . '">' . __('Settings', 'amm') . '</a>';
	array_unshift($links, $settings_link);

	return $links;
}

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'amm_add_settings_link');
// Include the edit and view entry files.
function amm_load_edit_view_files() {

	if (isset($_GET['page']) && $_GET['page'] === 'amm-edit-entry') {
		require_once plugin_dir_path(__FILE__) . 'amm-edit-entry.php';
		exit; // Important: Stop further execution
	} elseif (isset($_GET['page']) && $_GET['page'] === 'amm-view-entry') {
		require_once plugin_dir_path(__FILE__) . 'amm-view-entry.php';
		exit; // Important: Stop further execution
	}
}

// add_action('admin_menu', 'amm_load_edit_view_files');

// --- Activation and Deactivation Hooks ---
register_activation_hook(__FILE__, 'amm_activate');
register_deactivation_hook(__FILE__, 'amm_deactivate');
function amm_activate() {

	amm_create_athletes_table();
	amm_create_relay_teams_table(); // Added this line
	amm_create_meeting_entries_table();

	update_option('amm_version', AMM_VERSION);

	$installed_version = get_option('amm_version');
	if ($installed_version != AMM_VERSION) {
		update_option('amm_version', AMM_VERSION);
	}
}

function amm_deactivate() {

	// Perform cleanup tasks if necessary.
	// Note: Do not drop database tables here.
}

// This hook is triggered when the plugin is uninstalled (deleted).
register_uninstall_hook(__FILE__, 'amm_uninstall');
function amm_uninstall() {

	global $wpdb;

	// Drop the athletes table.
	// $athletes_table = $wpdb->prefix . 'amm_athletes';
	// $wpdb->query("DROP TABLE IF EXISTS $athletes_table;");

	// Drop the meeting entries table.
	// $meeting_entries_table = $wpdb->prefix . 'amm_meeting_entries';
	// $wpdb->query("DROP TABLE IF EXISTS $meeting_entries_table;");

	// Delete plugin options.
	delete_option('amm_settings');
}

// These functions create the necessary database tables for the plugin.
function amm_create_athletes_table() {

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        first_name varchar(255) NOT NULL,
        middle_name varchar(255),
        last_name varchar(255) NOT NULL,
        gender varchar(10) NOT NULL,
        date_of_birth date NOT NULL,
        year_of_birth int(4),
        age int(3),
        september_age int(3),
        club varchar(255),
        country varchar(255),
        user_id bigint(20) unsigned, -- Link to WordPress user (if needed)
        PRIMARY KEY (id)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta($sql);
}

// New function to create the relay teams table
function amm_create_relay_teams_table() {

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_relay_teams';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        relay_name varchar(255) NOT NULL,
        club_school varchar(255) NOT NULL,
        country varchar(255) NOT NULL,
        gender varchar(10) NOT NULL,
        user_id bigint(20) unsigned, -- Link to WordPress user
        PRIMARY KEY (id)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta($sql);
}

// These functions create the necessary database tables for the plugin.
function amm_create_meeting_entries_table() {

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_meeting_entries';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        meeting_id BIGINT(20) UNSIGNED NOT NULL,
        meeting_post_id BIGINT(20) UNSIGNED NOT NULL,
        athlete_id MEDIUMINT(9) NOT NULL,
        first_name VARCHAR(255) NOT NULL,
        last_name VARCHAR(255) NOT NULL,
        gender VARCHAR(10) NOT NULL,
        date_of_birth DATE NOT NULL,
        club VARCHAR(255) DEFAULT NULL,
        country VARCHAR(255) DEFAULT NULL,
        class VARCHAR(255) DEFAULT NULL,
        event_name VARCHAR(255) NOT NULL,
        event_class VARCHAR(255) DEFAULT NULL,
        event_gender VARCHAR(10) DEFAULT NULL,
        user_id BIGINT(20) UNSIGNED NOT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'OK',
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY meeting_post_id (meeting_post_id),
        KEY athlete_id (athlete_id),
        KEY user_id (user_id),
        CONSTRAINT {$table_name}_ibfk_1 FOREIGN KEY (meeting_post_id) REFERENCES {$wpdb->posts}(ID),
        CONSTRAINT {$table_name}_ibfk_2 FOREIGN KEY (athlete_id) REFERENCES {$wpdb->prefix}amm_athletes(id),
        CONSTRAINT {$table_name}_ibfk_3 FOREIGN KEY (user_id) REFERENCES {$wpdb->users}(ID)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta($sql);
}

add_action('admin_enqueue_scripts', 'amm_admin_enqueue_scripts');
function amm_admin_enqueue_scripts($hook) {

	// Modify this condition to target your specific AMM plugin pages
	if (strpos($hook, 'amm') !== false) {
		// Enqueue combined plugin script.
		wp_enqueue_script('amm-combined', AMM_PLUGIN_URL . 'js/amm-combined.js', array('jquery'), AMM_VERSION, true);

		// Localize AJAX parameters.
		wp_localize_script('amm-combined', 'amm_ajax_params', array('ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('amm_nonce'), 'amm_post_id' => null, ));

		// Localize AJAX parameters.
		wp_localize_script('amm-combined', 'ajax_object', array('ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('amm_nonce'), ));

		// Localize AJAX object for export functionality.
		wp_localize_script('amm-combined', 'ajax_export_object', array('ajax_url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('amm_export_entries'), ));
	}
	wp_enqueue_style('amm-admin-styles', AMM_PLUGIN_URL . 'css/amm-admin-styles.css', array(), AMM_VERSION);
}

// These functions enqueue the necessary scripts and styles for the plugin.
add_action('wp_enqueue_scripts', 'amm_enqueue_scripts_styles');
function amm_enqueue_scripts_styles() {

	// Define handles and version for consistency
	$css_handle = 'bootstrap';
	$js_handle = 'bootstrap-js-bundle'; // Use specific handle for JS bundle
	$version = '5.3.8';

	if (!is_admin()) {
		// Check if Bootstrap CSS is enqueued or registered.
		if (!wp_style_is($css_handle, 'enqueued') && !wp_style_is($css_handle, 'registered')) {
			// Load Bootstrap CSS (5.3.8) with integrity requirements
			wp_enqueue_style(
				$css_handle,
				'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css',
				array(),
				$version
			);
		}

		// Check if jQuery is already enqueued or registered.
		// NOTE: This logic to manually load jQuery is generally discouraged if WP_SCRIPT_DEBUG is active,
		// but kept to match the original intent if the user is not loading the built-in jQuery.
		if (!wp_script_is('jquery', 'enqueued') && !wp_script_is('jquery', 'registered')) {
			wp_enqueue_script('jquery', get_site_url() . '/wp-includes/js/jquery/jquery.min.js', array(), null, true);
		}

		// Check if Bootstrap JS is enqueued or registered.
		if (!wp_script_is($js_handle, 'enqueued') && !wp_script_is($js_handle, 'registered')) {
			// Load Bootstrap JS (5.3.8) with integrity requirements, ensuring jQuery dependency.
			wp_enqueue_script(
				$js_handle,
				'https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js',
				array('jquery'),
				$version,
				true
			);
		}

		// Apply integrity and crossorigin attributes immediately after enqueuing
		add_filter('style_loader_tag', 'amm_add_bootstrap_integrity_attributes', 10, 2);
		add_filter('script_loader_tag', 'amm_add_bootstrap_integrity_attributes', 10, 2);


		// Enqueue SweetAlert2. (Unchanged)
		wp_enqueue_script('sweetalert2', 'https://cdn.jsdelivr.net/npm/sweetalert2@11.17.2/dist/sweetalert2.all.min.js', array(), '11.17.2', true);

		// Font Awesome (Unchanged)
		wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css', array());


		// Enqueue Local Scripts (Dependencies updated to use the new JS handle).
		wp_enqueue_style('amm-styles', AMM_PLUGIN_URL . 'css/amm-styles.css', array(), AMM_VERSION);
		wp_enqueue_script('amm-combined', AMM_PLUGIN_URL . 'js/amm-combined.js', array('jquery', $js_handle, 'sweetalert2'), AMM_VERSION, true);
		wp_enqueue_script('amm-athlete', AMM_PLUGIN_URL . 'js/amm-athlete.js', array('jquery', $js_handle, 'sweetalert2'), AMM_VERSION, true);
		wp_enqueue_script('amm-relay', AMM_PLUGIN_URL . 'js/amm-relay.js', array('jquery', $js_handle, 'sweetalert2'), AMM_VERSION, true);

		// Localize script data.
		amm_localize_script_data();
	}
}

/**
 * Helper function to add the integrity and crossorigin attributes for AMM.
 */
function amm_add_bootstrap_integrity_attributes($tag, $handle) {

	$integrity_css = 'sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB';
	$integrity_js = 'sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI';

	// CSS Attributes
	if ('bootstrap' === $handle) {
		// Ensure the style tag is modified with integrity and crossorigin
		$tag = str_replace('rel=\'stylesheet\'', 'rel=\'stylesheet\' integrity=\'' . $integrity_css . '\' crossorigin=\'anonymous\'', $tag);
	}

	// JS Attributes
	elseif ('bootstrap-js-bundle' === $handle) {
		$attributes_to_add = ' integrity=\'' . $integrity_js . '\' crossorigin=\'anonymous\'';

		// Use regex to reliably insert attributes into the script tag
		$tag = preg_replace(
			'/(id=[\'"]bootstrap-js-bundle-js[\'"])([^>]*>)/i',
			'id=\'bootstrap-js-bundle-js\'' . $attributes_to_add . '$2',
			$tag,
			1
		);
	}

	return $tag;
}

// This function localizes data for the amm-combined.js script.
function amm_localize_script_data() {

	// Check if the current page is the 'My Athletes' page template or a single 'meeting' post.
	if (is_page_template('page-my-athletes.php') || is_singular('meeting')) {
		// Initialize an empty array to store athlete registration data.
		$registration_data = array();
		// Call the function to retrieve registered athletes.
		$athletes = get_amm_registered_athletes();
		// Check if athletes were successfully retrieved and there are no errors.
		if ($athletes && !is_wp_error($athletes)) {
			// Loop through each retrieved athlete.
			foreach ($athletes as $athlete) {
				// Add the athlete's information to the registration data array.
				$registration_data['athletes'][] = array(
					'id'            => $athlete->id,
					'post_title'    => $athlete->first_name . ' ' . $athlete->middle_name . ' ' . $athlete->last_name,
					'gender'        => $athlete->gender,
					'date_of_birth' => $athlete->date_of_birth,
					'year_of_birth' => $athlete->year_of_birth,
					'club'          => $athlete->club,
					'country'       => $athlete->country,
				);
			}
		}
		// Make the athlete registration data available to the 'amm-combined' JavaScript file.
		wp_localize_script('amm-combined', 'amm_registration_data', $registration_data);
	}

	// Localize AJAX parameters for general AJAX requests.
	wp_localize_script('amm-combined', 'amm_ajax_params', array(
		'ajax_url'    => admin_url('admin-ajax.php'),
		'nonce'       => wp_create_nonce('amm_nonce'),
		'amm_post_id' => get_the_ID(),
	));

	// Localize a general AJAX object for making AJAX requests.
	wp_localize_script('amm-combined', 'ajax_object', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce'    => wp_create_nonce('amm_nonce'),
	));

	// Localize an AJAX object specifically for export functionality.
	wp_localize_script('amm-combined', 'ajax_export_object', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce'    => wp_create_nonce('amm_export_entries'),
	));

}

// This function retrieves the registered athletes for the currently logged-in user.
function get_amm_registered_athletes() {

	global $wpdb;
	$table_name = $wpdb->prefix . 'amm_athletes';

	// Get the ID of the currently logged-in user.
	$user_id = get_current_user_id();
	// Check if the user is not logged in.
	if (!$user_id) {
		// Return a WordPress error indicating the user is not logged in.
		return new WP_Error('not_logged_in', 'User not logged in');
	}

	// Prepare a SQL query to select all athlete data for the current user.
	$sql = $wpdb->prepare("SELECT * FROM $table_name WHERE user_id = %d", $user_id);
	// Execute the SQL query and retrieve the results as objects.
	$athletes = $wpdb->get_results($sql, OBJECT);

	// Check if there was any error during the database query.
	if ($wpdb->last_error) {
		return new WP_Error('database_error', $wpdb->last_error);
	}

	return $athletes;
}
