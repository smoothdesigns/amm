<?php

if (!class_exists('WP_List_Table')) {
	require_once(ABSPATH . 'wp-admin/includes/class-wp-list-table.php');
}
class AMM_Meeting_Entries_List_Table extends WP_List_Table {

	// Initializes the list table with singular/plural labels and AJAX support (if enabled).
	function __construct() {

		parent::__construct(array(
			'singular' => 'meeting_entry',
			'plural' => 'meeting_entries',
			'ajax' => false,
		));
	}

	// Defines the columns to be displayed in the list table.
	function get_columns() {

		$columns = array(
			'cb' => '<input type="checkbox" />',
			'id' => 'ID',
			'status' => 'Status',
			'meeting_title' => 'Meeting',
			'athlete_name' => 'Athlete',
			'gender' => 'Gender',
			'date_of_birth' => 'DoB',
			'class' => 'Class',
			'event_name' => 'Event',
			'club' => 'Club',
			'country' => 'Country',
			'timestamp' => 'Timestamp',
			'user_id' => 'User',
		);

		return $columns;
	}

	// Determines which columns should be hidden by default or based on user preferences.
	function get_hidden_columns() {

		$screen = get_current_screen();
		$columns = $this->get_columns();
		$default_columns = $this->get_default_columns();

		$option_name = 'manage' . $screen->id . 'columnshidden';
		$hidden = get_user_option($option_name);

		if (false === $hidden) {
			$hidden = array_diff(array_keys($columns), $default_columns);
		}

		return $hidden;
	}

	// Defines the default columns that are displayed when the user hasn't set any preferences.
	function get_default_columns() {

		return array(
			'cb',
			'id',
			'status',
			'meeting_title',
			'athlete_name',
			'gender',
			'date_of_birth',
			'class',
			'event_name',
			'club',
			'timestamp',
			'user_id',
		);
	}

	// Defines which columns are sortable and how they should be sorted.
	function get_sortable_columns() {

		$sortable_columns = array(
			'id' => array('id', false),
			'status' => array('status', true),
			'meeting_title' => array('meeting_title', true),
			'athlete_name' => array('athlete_name', true),
			'gender' => array('gender', true),
			'date_of_birth' => array('date_of_birth', true),
			'class' => array('class', true),
			'event_name' => array('event_name', true),
			'club' => array('club', true),
			'timestamp' => array('timestamp', true),
			'user_id' => array('user_id', true),
		);
		return $sortable_columns;
	}

	// Generates the content for the checkbox column.
	function column_cb($item) {

		return sprintf(
			'<input type="checkbox" name="id[]" value="%s" />',
			$item['id']
		);
	}

	// Generates the content for columns that don't have a specific column_{column_name} method.
	function column_default($item, $column_name) {

		switch ($column_name) {
			case 'gender':
				return ($item['gender'] == 'M') ? 'Male' : 'Female';
			default:
				return $item[$column_name];
		}
	}

	// Generates the content for the 'meeting_title' column.
	function column_meeting_title($item) {

		$meeting_post_id = $item['meeting_post_id'];
		$meeting_title = $item['meeting_title'];
		$meeting_link = get_permalink($meeting_post_id);
		return '<a href="' . esc_url($meeting_link) . '">' . esc_html($meeting_title) . '</a>';
	}

	// Generates the content for the 'athlete_name' column.
	function column_athlete_name($item) {

		return $item['first_name'] . ' ' . $item['last_name'];
	}

	function column_date_of_birth($item) {

		if (!empty($item['date_of_birth']) && $item['date_of_birth'] != '0000-00-00') {
			$date_of_birth = strtotime($item['date_of_birth']);
			$formatted_date = date_i18n('F j, Y', $date_of_birth);
			return $formatted_date;
		} else {
			return 'N/A'; // Or any other placeholder for empty dates
		}
	}

	function column_timestamp($item) {

		$timestamp = strtotime($item['timestamp']);
		$formatted_date = date_i18n('F j, Y, g:i A', $timestamp);
		return $formatted_date;
	}

	function column_user_id($item) {

		$user_id = $item['user_id'];
		$user = get_user_by('id', $user_id);
		if ($user) {
			return esc_html($user->display_name);
		} else {
			return 'N/A'; // Or any other placeholder for invalid user IDs
		}
	}

	function column_status($item) {

		$statuses = $this->get_status_labels();
		$tooltips = $this->get_status_tooltips();
		$status = $item['status'];

		if (isset($statuses[$status])) {
			$label = $statuses[$status];
		} else {
			$label = $status;
		}

		$icon_class = '';
		if ($status === 'OK') {
			$icon_class = 'dashicons-yes';
		} elseif ($status === 'Withdrawn') {
			$icon_class = 'dashicons-no-alt';
		}

		$tooltip = isset($tooltips[$status]) ? esc_attr($tooltips[$status]) : '';

		$output = '<span class="meeting-entry-status meeting-entry-status-' . sanitize_html_class($status) . '" data-tooltip="' . $tooltip . '">'; // Use data-tooltip
		if (!empty($icon_class)) {
			$output .= '<span class="dashicons ' . $icon_class . ' meeting-entry-status-icon"></span> ';
		}
		$output .= esc_html($label);
		$output .= '</span>';

		return $output;
	}

	// Handles bulk actions (e.g., deleting entries).
	function process_bulk_action() {

		global $wpdb;
		$table_name = $wpdb->prefix . 'amm_meeting_entries';
		if ('delete' === $this->current_action()) {
			$ids = isset($_REQUEST['id']) ? $_REQUEST['id'] : array();
			if (is_array($ids)) {
				$ids = implode(',', array_map('absint', $ids));
				$wpdb->query("DELETE FROM $table_name WHERE id IN ($ids)");
			}
		}
	}

	// Overrides the parent class's display() method to add search functionality and wrap the table in forms.
	function display() {

		$this->screen = get_current_screen();
		parent::display();

	}

	// Displays admin notices (e.g., success messages after deleting entries).
	function display_admin_notices() {

		if (isset($_GET['message']) && $_GET['message'] === 'deleted') {
			echo '<div class="notice notice-success is-dismissible"><p>Entries deleted.</p></div>';
		}
	}

	// Defines the available bulk actions.
	function get_bulk_actions() {

		$actions = array(
			'delete' => 'Delete',
		);
		return $actions;
	}

	// Fetches and prepares the data to be displayed in the list table.
	function prepare_items() {

		global $wpdb;
		$table_name = $wpdb->prefix . 'amm_meeting_entries';
		$columns = $this->get_columns();
		$hidden = $this->get_hidden_columns();
		$sortable = $this->get_sortable_columns();
		$this->_column_headers = array($columns, $hidden, $sortable);

		// Add the filter here
		add_filter('list_table_row_class', array($this, 'amm_meeting_entries_row_class'), 10, 2);

		$this->process_bulk_action();
		$per_page = $this->get_items_per_page('meeting_entries_per_page', 20);
		$current_page = $this->get_pagenum();
		$offset = ($current_page - 1) * $per_page;

		$query = "SELECT e.*, p.post_title AS meeting_title, a.first_name, a.last_name
              FROM {$table_name} e
              LEFT JOIN {$wpdb->prefix}posts p ON e.meeting_post_id = p.ID
              LEFT JOIN {$wpdb->prefix}amm_athletes a ON e.athlete_id = a.id";

		$where_clause = ' WHERE 1=1 '; // Start with a basic WHERE clause

		// Search functionality (on basic fields)
		$search_term = isset($_REQUEST['s']) ? sanitize_text_field($_REQUEST['s']) : '';
		if (!empty($search_term)) {
			$search_term = '%' . $wpdb->esc_like($search_term) . '%';
			$where_clause .= $wpdb->prepare(" AND (e.first_name LIKE %s OR e.last_name LIKE %s OR e.club LIKE %s OR e.event_name LIKE %s OR e.class LIKE %s)",
				$search_term, $search_term, $search_term, $search_term, $search_term
			);
		}

		// Filtering by Meeting
		$meeting_filter = isset($_GET['meeting_filter']) ? absint($_GET['meeting_filter']) : 0;
		if ($meeting_filter > 0) {
			$where_clause .= $wpdb->prepare(" AND e.meeting_post_id = %d", $meeting_filter);
		}

		if ($where_clause != ' WHERE 1=1 ') {
			$query .= $where_clause;
		}

		$orderby = (isset($_GET['orderby']) && in_array($_GET['orderby'], array_keys($this->get_sortable_columns()))) ? $_GET['orderby'] : 'id';
		$order = (isset($_GET['order']) && in_array($_GET['order'], array('asc', 'desc'))) ? $_GET['order'] : 'asc';

		// Add this section to handle sorting by meeting_title and athlete_name
		$orderby_clause = '';
		switch ($orderby) {
			case 'meeting_title':
				$orderby_clause = 'p.post_title';
				break;
			case 'athlete_name':
				$orderby_clause = 'a.first_name, a.last_name'; // Sort by first name, then last name
				break;
			default:
				$orderby_clause = 'e.' . $orderby; // Default to 'e.'
				break;
		}

		$query .= " ORDER BY " . $orderby_clause . " " . $order . " LIMIT $per_page OFFSET $offset";

		$this->items = $wpdb->get_results($query, ARRAY_A);

		$total_items_query = "SELECT COUNT(*) FROM {$table_name} e";

		if (!empty($search_term)) {
			$total_items_query .= $wpdb->prepare(" WHERE e.first_name LIKE %s OR e.last_name LIKE %s OR e.club LIKE %s OR e.event_name LIKE %s OR e.class LIKE %s",
				$search_term, $search_term, $search_term, $search_term, $search_term
			);
		}

		$total_items = $wpdb->get_var($total_items_query);

		$this->set_pagination_args(array(
			'total_items' => $total_items,
			'per_page' => $per_page,
			'total_pages' => ceil($total_items / $per_page),
		));

	}

	// Renders the search box.
	function search_box($text, $input_id) {

		if (empty($_REQUEST['s']) && !$this->has_items()) {
			return;
		}
		?> <p class="search-box">
																											<label class="screen-reader-text" for="<?php echo esc_attr($input_id); ?>"><?php echo esc_attr($text); ?>:</label>
																											<input type="search" id="<?php echo esc_attr($input_id); ?>" name="s" value="<?php _admin_search_query(); ?>" /> <?php submit_button($text, 'button', false, false, array('id' => 'search-submit')); ?>
																										</p> <?php

	}

	// Defines the available views (e.g., "All," "Published," etc.).
	function get_views() {

		$views = array(
			'all' => '<a href="' . admin_url('admin.php?page=amm-entries') . '">All</a>',
			'ok' => '<a href="' . add_query_arg('status', 'OK', admin_url('admin.php?page=amm-entries')) . '">OK</a>',
		);
		return $views;
	}

	function amm_meeting_entries_row_class($classes, $item) {

		if ($item['status'] == 'Withdrawn') {
			$classes .= ' withdrawn-row';
		}

		return $classes;
	}

	private function get_status_labels() {

		return array(
			'OK' => 'Confirmed',
			'Withdrawn' => 'Entry Withdrawn',
			// Add more statuses and their labels here
		);
	}

	private function get_status_tooltips() {

		return array(
			'OK' => 'This entry has been confirmed and is active.',
			'Withdrawn' => 'This entry has been withdrawn by the user.',
			// Add more statuses and their tooltips here
		);
	}

}
add_filter('set-screen-option', 'meeting_entries_per_page', 10, 3);
function meeting_entries_per_page($status, $option, $value) {

	return $value;
}

?>
