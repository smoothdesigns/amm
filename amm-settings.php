<?php

// Prevent direct access
if (! defined('ABSPATH')) {
	exit;
}
// Main AMM Settings Menu
function amm_settings_menu() {

	add_menu_page(
		'AMM Settings',
		'AMM Settings',
		'manage_options',
		'amm-settings',
		'amm_main_settings_page',
		'dashicons-calendar-alt',
		80
	);
	add_submenu_page(
		'amm-settings',
		'Entries',
		'Entries',
		'manage_options',
		'amm-entries',
		'amm_entries_page'
	);
	add_submenu_page(
		'amm-settings',
		'Export Entries',
		'Export Entries',
		'manage_options',
		'amm-export-entries',
		'amm_export_entries_settings_page'
	);
	add_submenu_page(
		'amm-settings',
		'Dashboard Widget Settings',
		'Dashboard Widget',
		'manage_options',
		'amm-dashboard-widget',
		'amm_dashboard_widget_settings_page'
	);
}

add_action('admin_menu', 'amm_settings_menu');
// Main AMM Settings Menu Page (Default)
function amm_main_settings_page() {

	if (! current_user_can('manage_options')) {
		return;
	}
	?>

		<div id="amm-onboarding">

			<div class="dashboard">

				<div class="overview">
					<h1 class="overview-header">AMM Overview</h1>

					<div class="overview-content">

						<div class="overview-content__left">
							<ul>
								<li>

									<div class="icon"></div>

									<div class="text">
										<h2>Name</h2>
										<p><?php echo AMM_PLUGIN_NAME; ?></p>
									</div>
								</li>
								<li>

									<div class="icon"></div>

									<div class="text">
										<h2>Description</h2>
										<p><?php echo AMM_PLUGIN_DESCRIPTION; ?></p>
									</div>
								</li>
								<li>

									<div class="icon"></div>

									<div class="text">
										<h2>Version</h2>
										<p><?php echo AMM_VERSION; ?></p>
									</div>
								</li>
								<li>

									<div class="icon"></div>

									<div class="text">
										<h2>Author</h2>
										<p>
										<p><?php echo AMM_PLUGIN_AUTHOR; ?></p>
										</p>
									</div>
								</li>
							</ul>
						</div>

						<div class="overview-content__right">
							<ul>
								<li>

									<div class="text">
										<h2>Actions</h2>
									</div>
								</li>
								<li>

									<div class="icon"></div>

									<div class="text">
										<h2 class="">Widgets</h2>
									</div>

									<div class="link">
										<a href="<?php echo esc_url(admin_url('admin.php?page=amm-dashboard-widget')); ?>">Dashboard Widget Settings</a>
									</div>
								</li>
								<li>

									<div class="icon"></div>

									<div class="text">
										<h2 class="">Entries</h2>
									</div>

									<div class="link">
										<a href="<?php echo esc_url(admin_url('admin.php?page=amm-export-entries')); ?>">Export Entries</a>
									</div>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</div>
			<style>
			#amm-onboarding,
			#amm-onboarding * {
				-webkit-font-smoothing: antialiased;
				-moz-osx-font-smoothing: grayscale;
			}

			#amm-onboarding {
				padding-right: 20px;
			}

			.dashboard {
				font-family: Open Sans, Helvetica, Roboto, Arial, sans-serif;
				margin: 60px auto;
				width: 1100px;
			}

			@media only screen and (max-width: 1400px) {
				.dashboard {
					width: 98%;
				}
			}

			.overview {
				background: #fff;
				border-radius: 3px;
				box-shadow: 0 12px 64px 0 rgba(103, 151, 255, .102), 0 4px 24px 0 rgba(103, 151, 255, .102);
				padding: 32px;
			}

			.overview-header {
				color: #32373c;
				font-size: 32px;
				font-weight: 700;
				margin: 0 0 10px;
			}

			.overview-content {
				display: flex;
				gap: 3%;
			}

			.overview-content__left {
				min-height: 195px;
				width: 47%;
			}

			.overview-content__right {
				width: 50%;
			}

			.overview-content__left ul {
				margin-bottom: 0;
			}

			.overview-content__right ul {
				margin-top: 20px;
			}

			.overview-content__left li {
				display: flex;
			}

			.overview-content__right li {
				align-items: center;
				border-bottom: 1px solid rgba(50, 55, 60, .2);
				display: flex;
				margin-bottom: 0;
			}

			.overview-content__right li .link {
				margin-left: auto;
			}

			.overview-content__right li .link a {
				color: #7e3bd0;
				font-size: 14px;
				font-weight: 600;
				text-decoration: none;
			}

			.overview-content__right li .text {
				padding-left: 20px;
			}

			.overview-content__left li .text {
				padding: 8px 8px 0 14px;
			}

			.overview-content__left li .text h2 {
				color: #32373c;
				font-size: 16px;
				font-weight: 700;
				margin-bottom: 0;
			}

			.overview-content__right li .text h2 {
				color: #32373c;
				font-size: 14px;
				font-weight: 600;
			}

			.overview-content__left li .text p {
				color: #4c5866;
				font-size: 13px;
				font-weight: 400;
				line-height: 22px;
				margin-bottom: 0;
			}

			.overview-content__right li .link a {
				color: #7e3bd0;
				font-size: 14px;
				font-weight: 600;
				text-decoration: none;
			}
			</style>
		</div> <?php

}

// Dashboard Widget Settings Page
function amm_dashboard_widget_settings_page() {

	if (! current_user_can('manage_options')) {
		return;
	}
	if (isset($_POST['amm_dashboard_nonce']) && wp_verify_nonce($_POST['amm_dashboard_nonce'], 'amm_dashboard_action')) {
		$upcoming_meets_widget = isset($_POST['upcoming_meets_widget']) ? sanitize_text_field($_POST['upcoming_meets_widget']) : 'disabled';
		update_option('amm_upcoming_meets_widget', $upcoming_meets_widget);
		// Directly add the widget if enabled. No removal logic.
		if ($upcoming_meets_widget === 'enabled') {
			add_action(
				'wp_dashboard_setup',

				function () {
					wp_add_dashboard_widget(
						'amm_upcoming_meets',
						'Upcoming Meets',
						'amm_upcoming_meets_widget_content'
					);
				}
			);
		}
		echo '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
	}
	$upcoming_meets_widget = get_option('amm_upcoming_meets_widget', 'disabled');
	?>

		<div class="wrap">
			<h2>Dashboard Widget Settings</h2>
			<p>Configure the settings for the Upcoming Meets dashboard widget.</p>
			<form method="post" action=""> <?php wp_nonce_field('amm_dashboard_action', 'amm_dashboard_nonce'); ?> <table class="form-table">
					<tr valign="top">
						<th scope="row">Upcoming Meets Widget</th>
						<td>
							<select name="upcoming_meets_widget">
								<option value="enabled" <?php selected($upcoming_meets_widget, 'enabled'); ?>>Enabled</option>
								<option value="disabled" <?php selected($upcoming_meets_widget, 'disabled'); ?>>Disabled</option>
							</select>
							<p class="description">Enable or disable the upcoming meets widget on the dashboard.</p>
						</td>
					</tr>
				</table> <?php submit_button(); ?> </form>
		</div> <?php

}

function amm_entries_page() {

	if (! current_user_can('manage_options')) {
		return;
	}

	// Handle screen options form submission
	if (isset($_REQUEST['screen-options-form']) && '1' == $_REQUEST['screen-options-form'] && wp_verify_nonce($_REQUEST['screen-options-nonce'], 'screen-options-nonce')) {
		if (isset($_REQUEST['wp_screen_options']) && is_array($_REQUEST['wp_screen_options'])) {
			$per_page = (int) $_REQUEST['wp_screen_options']['value'];
			$option = $_REQUEST['wp_screen_options']['option'];
			update_user_meta(get_current_user_id(), $option, $per_page);

			// Redirect immediately after update_user_meta
			wp_redirect(remove_query_arg(array('screen-options-form', 'screen-options-nonce'), $_SERVER['REQUEST_URI']));
			exit;
		}
	}
	?>

		<div class="wrap">
			<h2>Meeting Entries</h2> <?php amm_display_entries_filter(); ?>	 	<?php

					   // FORM TAGS REMOVED!
				   
					   require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
					   require_once plugin_dir_path(__FILE__) . 'includes/class-amm-entries-list-table.php';

					   $table = new AMM_Entries_List_Table();
					   $table->prepare_items();
					   $table->process_bulk_action();
					   $table->display();

					   ?>
		</div> <?php

}

// Add screen options via screen_settings hook
add_filter('screen_settings', 'amm_screen_settings', 10, 2);
function amm_screen_settings($settings, $screen) {

	if ($screen->id == 'amm-settings_page_amm-entries') {
		$per_page = get_user_meta(get_current_user_id(), 'amm_entries_per_page', true);

		if (empty($per_page)) {
			$per_page = 20; // Default value
		}

		$settings .= '<fieldset class="screen-options">
					  <legend>Pagination</legend>
                      <label for="amm_entries_per_page">Number of items per page:</label>
                      <input type="number" class="screen-per-page" name="wp_screen_options[value]" id="amm_entries_per_page" value="' . esc_attr($per_page) . '" stop="1" min="1" max="999" />
                      <input type="hidden" name="wp_screen_options[option]" value="amm_entries_per_page" />
                      <p class="submit"><input type="submit" name="screen-options-apply" id="screen-options-apply" class="button button-primary" value="Apply"></p>
                      </fieldset>';
	}

	return $settings;
}

// Function to set the per_page option
add_filter('set-screen-option', 'amm_set_entries_per_page', 10, 3);
function amm_set_entries_per_page($status, $option, $value) {

	if ('amm_entries_per_page' == $option) {

		return $value;
	}

	return $status;
}

// Add action to load screen options
add_action('load-amm-settings_page_amm-entries', 'amm_add_screen_options');
function amm_add_screen_options() {

	$screen = get_current_screen();

	if ($screen->id == 'amm-settings_page_amm-entries') {
		add_filter(
			'manage_' . $screen->id . '_columns',

			function ($columns) {
				return (new AMM_Entries_List_Table())->get_columns();
			}
		);
	}
}

// Filter entries by Meetings
function amm_display_entries_filter() {

	$meetings = get_posts(array('post_type' => 'meeting', 'posts_per_page' => -1));
	$selected_meeting = isset($_GET['meeting_filter']) ? sanitize_text_field($_GET['meeting_filter']) : ''; // Get selected meeting from URL
	?> <form method="get" action="">
			<input type="hidden" name="page" value="amm-entries">
			<select name="meeting_filter">
				<option value="" <?php selected($selected_meeting, ''); ?>>All Meetings</option> <?php foreach ($meetings as $meeting) : ?> <option value="<?php echo esc_attr($meeting->ID); ?>" <?php selected($selected_meeting, $meeting->ID); ?>><?php echo esc_html($meeting->post_title); ?></option> <?php endforeach; ?>
			</select>
			<input type="submit" class="button" value="Filter">
		</form> <?php

}

// Export Entries Settings Page
function amm_export_entries_settings_page() {

	if (! current_user_can('manage_options')) {

		return;
	}
	?>

		<div class="wrap">
			<h2>Export Entries</h2>
			<p>Select a meeting to export its entries as a CSV file.</p>
			<table class="form-table">
				<tr valign="top">
					<th scope="row">Select Meeting</th>
					<td>
						<select name="meeting_id"> <?php

						$args = array(
							'post_type' => 'meeting',
							'posts_per_page' => -1,
							'meta_key' => 'date_time',
							'orderby' => 'meta_value',
							'order' => 'ASC',
							'meta_type' => 'DATETIME',
							'meta_query' => array(
								array(
									'key' => 'date_time',
									'compare' => 'EXISTS', // Ensure 'date_time' meta exists
								),
							),
						);

						$meetings = get_posts($args);

						if ($meetings) {
							foreach ($meetings as $meeting) {
								echo '<option value="' . esc_attr($meeting->ID) . '">' . esc_html($meeting->post_title) . '</option>';
							}
						} else {
							echo '<option value="">No meetings found</option>';
						}
						?> </select>
						<button type="button" class="button button-primary" id="amm-export-entries">Export Entries (CSV)</button>
					</td>
				</tr>
			</table>
		</div> <?php

}

// Replace the admin footer on AMM settings pages
add_filter('admin_footer_text', 'amm_custom_admin_footer');
function amm_custom_admin_footer($footer_text) {

	$screen = get_current_screen();

	if ($screen && isset($screen->id) && strpos($screen->id, 'amm-settings') !== false) {

		return 'AMM Plugin v' . AMM_VERSION . ' by Thomas Mirmo';
	}

	return $footer_text;
}
