<?php

// Include the AMM_Entries_List_Table class
require_once plugin_dir_path(__FILE__) . 'includes/amm-entries-list-table.php';
function amm_display_meeting_entries_page() {

	$my_list_table = new AMM_Meeting_Entries_List_Table();
	$my_list_table->prepare_items();

	// Get all meetings for the dropdown
	$meetings = get_posts(array('post_type' => 'meeting', 'posts_per_page' => -1));
	$selected_meeting = isset($_GET['meeting_filter']) ? absint($_GET['meeting_filter']) : 0;
	?>

	<div class="wrap">
		<h2>Meeting Entries</h2>
		<form method="get">
			<input type="hidden" name="page" value="<?php echo $_REQUEST['page'] ?>" /> <?php

			   $my_list_table->search_box('Search Entries', 'search_id');
			   ?> <select name="meeting_filter">
				<option value="0">All Meetings</option> <?php foreach ($meetings as $meeting) : ?> <option value="<?php echo $meeting->ID; ?>" <?php selected($selected_meeting, $meeting->ID); ?>> <?php echo esc_html($meeting->post_title); ?> </option> <?php endforeach; ?>
			</select> <?php submit_button('Filter', 'secondary', 'filter_meeting', false); ?>
		</form>
		<form method="post">
			<input type="hidden" name="page" value="<?php echo $_REQUEST['page'] ?>" /> <?php

			   $my_list_table->display();
			   ?>
		</form>
	</div> <?php

}

add_action('load-amm-settings_page_amm-entries', 'amm_entries_list_table_screen_options');
function amm_entries_list_table_screen_options() {

	$screen = get_current_screen();

	// Check if we are on our custom admin page
	if ($screen->id == 'amm-settings_page_amm-entries') {
		// Add screen option for pagination
		add_screen_option('per_page', array('default' => 20, 'option' => 'meeting_entries_per_page'));

		// Instantiate the list table class
		$list_table = new AMM_Meeting_Entries_List_Table();

		// Add screen option for column visibility
		add_screen_option('columns', array(
			'default' => array_keys($list_table->get_columns()), // Use the instance
			'option' => 'manage' . get_current_screen()->id . 'columnshidden'
		));
	}
}
