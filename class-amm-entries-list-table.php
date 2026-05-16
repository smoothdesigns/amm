<?php

if (!class_exists('WP_List_Table')) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class AMM_Entries_List_Table extends WP_List_Table {

	function __construct() {

		parent::__construct(array(
			'singular' => 'entry',
			'plural' => 'entries',
			'ajax' => false
		));
	}

	function get_columns() {

		$columns = array(
			'cb' => '<input type="checkbox" />',
			'id' => 'ID',
			'meeting_post_id' => 'Meeting',
			'athlete_id' => 'Athlete',
			'gender' => 'Gender',
			'date_of_birth' => 'DoB',
			'class' => 'Class',
			'event_name' => 'Event',
			'club' => 'Club',
			'country' => 'Country',
			'timestamp' => 'Timestamp',
			'status' => 'Status',
		);

		return $columns;
	}

	function get_default_columns() {

		return array(
			'cb',
			'id',
			'meeting_post_id',
			'athlete_id',
			'gender',
			'date_of_birth',
			'class',
			'event_name',
			'timestamp',
			'status',
		);
	}

	function get_sortable_columns() {

		$sortable_columns = array(
			'id' => array('id', false),
			'meeting_post_id' => array('meeting_post_id', true),
			'gender' => array('gender', true),
			'date_of_birth' => array('date_of_birth', true),
			'club' => array('club', true),
			'class' => array('class', true),
			'event_name' => array('event_name', true),
			'timestamp' => array('timestamp', true),
			'status' => array('status', true),
		);
		return $sortable_columns;
	}

	function column_cb($item) {

		return sprintf(
			'<input type="checkbox" name="id[]" value="%s" />',
			$item['id']
		);
	}

	function column_default($item, $column_name) {

		switch ($column_name) {
			case 'id':
				$edit_link = admin_url('admin.php?page=amm-edit-entry&id=' . $item['id']);
				// Generate a nonce for row action
				$delete_nonce = wp_create_nonce('delete_entry_' . $item['id']);
				$delete_link = admin_url('admin.php?page=amm-entries&action=delete&entry_id=' . $item['id'] . '&_wpnonce=' . $delete_nonce); // Use entry_id
				return sprintf(
					'<strong>%1$d</strong><br><div class="row-actions"><span class="edit"><a href="%2$s">Edit</a> | </span><span class="delete"><a href="%3$s" onclick="return confirm(\'Are you sure you want to delete this entry?\');">Delete</a></span></div><button type="button" class="toggle-row"><span class="screen-reader-text">Show more details</span></button>',
					$item['id'],
					esc_url($edit_link),
					esc_url($delete_link)
				);
			case 'first_name':
			case 'last_name':
			case 'gender':
			case 'date_of_birth':
			case 'club':
			case 'country':
			case 'class':
			case 'event_name':
				$events_map = $this->get_event_short_names();
				return isset($events_map[$item[$column_name]]) ? $events_map[$item[$column_name]] : $item[$column_name];
			case 'timestamp':
				return $item[$column_name];
			case 'meeting_post_id':
				return get_the_title($item[$column_name]);
			case 'athlete_id':
				global $wpdb;
				$athlete = $wpdb->get_row($wpdb->prepare("SELECT first_name, last_name FROM {$wpdb->prefix}amm_athletes WHERE id = %d", $item[$column_name]));
				return $athlete ? $athlete->first_name . ' ' . $athlete->last_name : 'N/A';
			case 'status': // Added status case
				return $item['status'];
			default:
				return print_r($item, true);
		}
	}

	function get_event_short_names() {

		$events_file = plugin_dir_path(__FILE__) . '../includes/events.txt';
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

	function process_bulk_action() {

		if ('delete' === $this->current_action()) {
			// Check if we're deleting a single entry (row action)
			if (isset($_GET['entry_id'])) {
				$id = intval($_GET['entry_id']);
				$nonce = isset($_REQUEST['_wpnonce']) ? $_REQUEST['_wpnonce'] : '';

				// Verify nonce for row action
				if (!wp_verify_nonce($nonce, 'delete_entry_' . $id)) {
					wp_die('Security check failed');
				}

				// Capability check
				if (!current_user_can('delete_posts')) {
					wp_die('You do not have permission to delete entries');
				}

				global $wpdb;
				$table_name = $wpdb->prefix . 'amm_meeting_entries';

				$wpdb->query($wpdb->prepare("DELETE FROM $table_name WHERE id = %d", $id));

				// Redirect with success message
				wp_redirect(admin_url('admin.php?page=amm-entries&message=deleted')); // REDIRECT IMMEDIATELY AFTER DELETE
				exit;

			} elseif (isset($_REQUEST['id'])) { // Bulk action delete
				$ids = $_REQUEST['id'];

				if (!is_array($ids)) {
					$ids = array($ids);
				}

				$nonce = isset($_REQUEST['_wpnonce']) ? $_REQUEST['_wpnonce'] : '';

				// Verify nonce for bulk action
				if (!wp_verify_nonce($nonce, 'bulk-entries')) {
					wp_die('Security check failed');
				}

				// Capability check
				if (!current_user_can('delete_posts')) {
					wp_die('You do not have permission to delete entries');
				}

				global $wpdb;
				$table_name = $wpdb->prefix . 'amm_meeting_entries';
				$ids = array_map('intval', $ids);
				$ids_placeholders = implode(',', array_fill(0, count($ids), '%d'));

				$wpdb->query($wpdb->prepare("DELETE FROM $table_name WHERE id IN ($ids_placeholders)", $ids));

				// Redirect with success message
				wp_redirect(admin_url('admin.php?page=amm-entries&message=bulk_deleted')); // REDIRECT IMMEDIATELY AFTER BULK DELETE
				exit;
			}
		}
	}

	function display() {

		$this->prepare_items();
		echo '<div id="list-table-container">';
		?> <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=amm-entries')); ?>">
					<p class="search-box">
						<label class="screen-reader-text" for="search_id-search-input">Search Entries:</label>
						<input type="search" id="search_id-search-input" name="s" value="<?php echo isset($_REQUEST['s']) ? esc_attr($_REQUEST['s']) : ''; ?>"> <?php

							   submit_button('Search Entries', 'button', 'search-submit', false, array('id' => 'search-submit'));
							   ?>
					</p> <?php

					wp_nonce_field('bulk-entries'); // Nonce field inside the FORM
					parent::display();
					?>
				</form> <?php

				echo '</div>';
	}

	function display_admin_notices() {

		if (isset($_GET['message']) && $_GET['message'] === 'deleted') {
			echo '<div class="notice notice-success is-dismissible"><p>Entries deleted.</p></div>';
		}
	}

	function get_bulk_actions() {

		$actions = array(
			'delete' => 'Delete'
		);

		return $actions;
	}

	function prepare_items() {

		global $wpdb;
		$table_name = $wpdb->prefix . 'amm_meeting_entries';
		$columns = $this->get_columns();
		$hidden = $this->get_hidden_columns();
		$sortable = $this->get_sortable_columns();
		$this->_column_headers = array($columns, $hidden, $sortable);

		// Get per_page option from screen options
		$per_page = $this->get_items_per_page('amm_entries_per_page', 20); // Default 20
		$current_page = $this->get_pagenum();
		$offset = ($current_page - 1) * $per_page;
		$meeting_filter = isset($_GET['meeting_filter']) ? sanitize_text_field($_GET['meeting_filter']) : '';
		$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
		$search_term = isset($_REQUEST['s']) ? sanitize_text_field($_REQUEST['s']) : '';

		// Start with a basic WHERE clause
		$where = 'WHERE 1=1';

		if (!empty($meeting_filter)) {
			$where .= $wpdb->prepare(' AND meeting_post_id = %d', $meeting_filter);
		}

		if (!empty($status_filter)) {
			$where .= $wpdb->prepare(' AND status = %s', $status_filter);
		}

		if (!empty($search_term)) {
			$search_term = '%' . $wpdb->esc_like($search_term) . '%';
			$where .= $wpdb->prepare(' AND (first_name LIKE %s OR last_name LIKE %s OR club LIKE %s OR event_name LIKE %s)', $search_term, $search_term, $search_term, $search_term);
		}

		$orderby = isset($_GET['orderby']) && in_array($_GET['orderby'], array_keys($this->get_sortable_columns())) ? sanitize_sql_orderby($_GET['orderby']) : 'timestamp';
		$order = isset($_GET['order']) && in_array($_GET['order'], array('asc', 'desc')) ? sanitize_sql_orderby($_GET['order']) : 'desc';
		$total_items = $wpdb->get_var("SELECT COUNT(*) FROM $table_name $where");

		$this->items = $wpdb->get_results("SELECT * FROM $table_name $where ORDER BY $orderby $order LIMIT $per_page OFFSET $offset", ARRAY_A);

		$this->set_pagination_args(array(
			'total_items' => $total_items,
			'per_page' => $per_page,
			'total_pages' => ceil($total_items / $per_page)
		));
	}

	function get_hidden_columns() {

		$screen = get_current_screen();
		$hidden = get_hidden_columns($screen);

		if (empty($hidden)) {
			$hidden = array_diff(array_keys($this->get_columns()), $this->get_default_columns());
		}

		// Check for screen options and use them if set
		$screen_columns = get_user_option('manage' . $screen->id . 'columnshidden');

		if (!empty($screen_columns)) {
			$hidden = $screen_columns;
		}

		return $hidden;
	}

	function get_views() {

		$views = array(
			'all' => '<a href="' . admin_url('admin.php?page=amm-entries') . '">All</a>',
			'ok' => '<a href="' . add_query_arg('status', 'OK', admin_url('admin.php?page=amm-entries')) . '">OK</a>',
		);
		return $views;
	}

}
?>
