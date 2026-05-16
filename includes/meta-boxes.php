<?php

// Add Meta Boxes. Correct hook
add_action('add_meta_boxes_meeting', 'amm_add_meeting_meta_boxes');
function amm_add_meeting_meta_boxes() {

	add_meta_box(
		'amm_meeting_details',
		__('Meeting Details', 'amm'),
		'amm_render_meeting_meta_box',
		'meeting', // Your CPT slug
		'normal',
		'high'
	);
}

// Render Meta Box Content.
function amm_render_meeting_meta_box($post) {

	wp_nonce_field('amm_meeting_nonce', 'amm_meeting_nonce_field');
	$meta_values = get_post_meta($post->ID); // Get ALL meta data
	$meet_organiser = isset($meta_values['meet_organiser'][0]) ? $meta_values['meet_organiser'][0] : '';
	$registration_deadline = isset($meta_values['registration_deadline'][0]) ? $meta_values['registration_deadline'][0] : '';
	$date_time = isset($meta_values['date_time'][0]) ? $meta_values['date_time'][0] : '';
	$organiser_email = isset($meta_values['organiser_email'][0]) ? $meta_values['organiser_email'][0] : '';
	$organiser_tel = isset($meta_values['organiser_tel'][0]) ? $meta_values['organiser_tel'][0] : '';
	$meeting_venue = isset($meta_values['meeting_venue'][0]) ? $meta_values['meeting_venue'][0] : '';
	$meeting_city = isset($meta_values['meeting_city'][0]) ? $meta_values['meeting_city'][0] : '';
	$meeting_country = isset($meta_values['meeting_country'][0]) ? $meta_values['meeting_country'][0] : '';
	$events = get_post_meta($post->ID, 'meeting_events', true);
	$schedule = get_post_meta($post->ID, 'meeting_schedule', true);
	?> <form id="amm-meeting-meta-box-form">
		<input type="hidden" id="amm_meeting_id" name="meeting_id" value="<?php echo esc_attr($post->ID); ?>" />

		<div class="amm-meta-box-columns">

			<div class="amm-meta-box-column">
				<label for="meet_organiser"><?php _e('Meet Organiser:', 'amm'); ?></label>
				<input type="text" id="meet_organiser" name="meet_organiser" value="<?php echo esc_attr($meet_organiser); ?>" class="widefat" /><br><br>
				<label for="registration_deadline"><?php _e('Registration Deadline:', 'amm'); ?></label>
				<input type="date" id="registration_deadline" name="registration_deadline" value="<?php echo esc_attr($registration_deadline); ?>" class="widefat" /><br><br>
				<label for="meeting_venue"><?php _e('Meeting Venue:', 'amm'); ?></label>
				<input type="text" id="meeting_venue" name="meeting_venue" value="<?php echo esc_attr($meeting_venue); ?>" class="widefat" /><br><br>
				<label for="meeting_city"><?php _e('City:', 'amm'); ?></label>
				<input type="text" id="meeting_city" name="meeting_city" value="<?php echo esc_attr($meeting_city); ?>" class="widefat" /><br><br>
			</div>

			<div class="amm-meta-box-column">
				<label for="date_time"><?php _e('Date & Time:', 'amm'); ?></label>
				<input type="datetime-local" id="date_time" name="date_time" value="<?php echo esc_attr($date_time); ?>" class="widefat" /><br><br>
				<label for="organiser_email"><?php _e('Organiser Email:', 'amm'); ?></label>
				<input type="email" id="organiser_email" name="organiser_email" value="<?php echo esc_attr($organiser_email); ?>" class="widefat" /><br><br>
				<label for="meeting_country"><?php _e('Country:', 'amm'); ?></label>
				<select id="meeting_country" name="meeting_country" class="widefat">
					<option value="">Select a Country</option> <?php

					$file_path = AMM_PLUGIN_DIR . 'includes/txt/countries.txt';
					if (file_exists($file_path)) {
						$countries = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
						foreach ($countries as $country_line) {
							$parts = explode(',', $country_line);
							if (count($parts) === 2) {
								$country_code = trim($parts[0]);
								$country_name = trim($parts[1]);
								$selected = selected($meeting_country, $country_code, false); // Compare with country code
								echo '<option value="' . esc_attr($country_code) . '"' . $selected . '>' . esc_html($country_name) . '</option>';
							}
						}
					} else {
						error_log("Error: countries.txt file not found at " . $file_path);
						echo '<option value="">Error loading countries</option>';
					}
					?>
				</select><br><br>
				<label for="organiser_tel"><?php _e('Organiser #:', 'amm'); ?></label>
				<input type="tel" id="organiser_tel" name="organiser_tel" value="<?php echo esc_attr($organiser_tel); ?>" class="widefat" /><br><br>
			</div>
		</div>

		<div class="amm-events-schedule-wrapper">
			<input type="hidden" name="removed_meeting_events" id="removed_meeting_events" value="">
			<input type="hidden" name="removed_meeting_schedule" id="removed_meeting_schedule" value="">

			<div id="meeting_events_repeater">
				<label><?php _e('Meeting Events:', 'amm'); ?></label> <?php

				   $meeting_events = get_post_meta($post->ID, 'meeting_events', true);
				   $event_mappings = amm_load_event_mappings(); // Load mappings (from previous example)
			   	if (is_array($meeting_events) && ! empty($meeting_events)) {
					   $event_counter = 0;
					   foreach ($meeting_events as $event) {
						   ?>

						<div class="event-item">
							<select name="meeting_events[<?php echo $event_counter; ?>][name]" class="event-name-select" data-original-value="<?php echo esc_attr(isset($event['name']) ? $event['name'] : ''); ?>">
								<option value="">Select Event</option> <?php foreach ($event_mappings as $long_name => $short_name) : ?> <option value="<?php echo esc_attr($long_name); ?>" <?php selected($long_name, isset($event['name']) ? $event['name'] : ''); ?>><?php echo esc_html($long_name); ?></option> <?php endforeach; ?>
							</select>
							<select name="meeting_events[<?php echo $event_counter; ?>][class]" class="event-class-select" data-original-value="<?php echo esc_attr(isset($event['class']) ? $event['class'] : ''); ?>">
								<option value="">Select Class</option>
								<option value="Class 4" <?php selected("Class 4", isset($event['class']) ? $event['class'] : ''); ?>>Class 4</option>
								<option value="Class 3" <?php selected("Class 3", isset($event['class']) ? $event['class'] : ''); ?>>Class 3</option>
								<option value="Class 2" <?php selected("Class 2", isset($event['class']) ? $event['class'] : ''); ?>>Class 2</option>
								<option value="Class 1" <?php selected("Class 1", isset($event['class']) ? $event['class'] : ''); ?>>Class 1</option>
								<option value="Senior" <?php selected("Senior", isset($event['class']) ? $event['class'] : ''); ?>>Senior</option>
								<option value="Open" <?php selected("Open", isset($event['class']) ? $event['class'] : ''); ?>>Open</option>
							</select>
							<select name="meeting_events[<?php echo $event_counter; ?>][gender]" class="event-gender-select" data-original-value="<?php echo esc_attr(isset($event['gender']) ? $event['gender'] : ''); ?>">
								<option value="">Select Gender</option>
								<option value="M" <?php selected("M", isset($event['gender']) ? $event['gender'] : ''); ?>>Male</option>
								<option value="F" <?php selected("F", isset($event['gender']) ? $event['gender'] : ''); ?>>Female</option>
							</select>
							<button class="button remove-event-item">Remove</button>
						</div> <?php

						$event_counter++;
					   }
				   } else {
					   $event_counter = 0;
				   }
				   ?> <button class="button add-event-item">Add Event</button>
			</div>

			<div id="meeting_schedule_repeater">
				<label><?php _e('Meeting Schedule:', 'amm'); ?></label> <?php

				   $meeting_schedule = get_post_meta($post->ID, 'meeting_schedule', true); // Get schedule data
			   	$schedule_counter = 0;
				   if (is_array($meeting_schedule) && ! empty($meeting_schedule)) { // Check if it's an array and not empty
			   		foreach ($meeting_schedule as $schedule_item) {
						   ?>

						<div class="schedule-item">
							<input type="text" name="meeting_schedule[<?php echo $schedule_counter; ?>][time]" value="<?php echo esc_attr(isset($schedule_item['time']) ? $schedule_item['time'] : ''); ?>" placeholder="<?php _e('Time', 'amm'); ?>">
							<select name="meeting_schedule[<?php echo $schedule_counter; ?>][event]" class="schedule-event-select" data-original-value="<?php echo esc_attr(isset($schedule_item['event']) ? $schedule_item['event'] : ''); ?>">
								<option value="">Select Event</option> <?php foreach ($event_mappings as $long_name => $short_name) : ?> <option value="<?php echo esc_attr($long_name); ?>" <?php selected($long_name, isset($schedule_item['event']) ? $schedule_item['event'] : ''); ?>><?php echo esc_html($long_name); ?></option> <?php endforeach; ?>
							</select>
							<select name="meeting_schedule[<?php echo $schedule_counter; ?>][class]" class="schedule-class-select" data-original-value="<?php echo esc_attr(isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>">
								<option value="">Select Class</option>
								<option value="Class 4" <?php selected("Class 4", isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>>Class 4</option>
								<option value="Class 3" <?php selected("Class 3", isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>>Class 3</option>
								<option value="Class 2" <?php selected("Class 2", isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>>Class 2</option>
								<option value="Class 1" <?php selected("Class 1", isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>>Class 1</option>
								<option value="Senior" <?php selected("Senior", isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>>Senior</option>
								<option value="Open" <?php selected("Open", isset($schedule_item['class']) ? $schedule_item['class'] : ''); ?>>Open</option>
							</select>
							<select name="meeting_schedule[<?php echo $schedule_counter; ?>][gender]" class="schedule-gender-select" data-original-value="<?php echo esc_attr(isset($schedule_item['gender']) ? $schedule_item['gender'] : ''); ?>">
								<option value="">Select Gender</option>
								<option value="M" <?php selected("M", isset($schedule_item['gender']) ? $schedule_item['gender'] : ''); ?>>Male</option>
								<option value="F" <?php selected("F", isset($schedule_item['gender']) ? $schedule_item['gender'] : ''); ?>>Female</option>
							</select>
							<button class="button remove-schedule-item">Remove</button>
						</div> <?php

						$schedule_counter++;
					   }
				   } else {
					   $schedule_counter = 0; // Initialize counter for new items
			   	}
				   ?> <button class="button add-schedule-item">Add Schedule Item</button>
			</div>
		</div>
	</form>
	<style>
	.event-item,
	.schedule-item {
		display: flex;
		margin-bottom: 5px;
		justify-content: space-between;
	}

	.event-item select,
	.event-item input,
	.schedule-item select,
	.schedule-item input {
		margin-right: 5px;
		width: 100%;
	}

	.amm-meta-box-columns,
	.amm-events-schedule-wrapper {
		display: flex;
		gap: 20px;
		flex-direction: column;
	}

	.amm-meta-box-columns {
		flex-direction: row;
	}

	.amm-meta-box-column,
	#meeting_events_repeater,
	#meeting_schedule_repeater {
		flex: 1;
	}

	.amm-events-schedule-wrapper {
		width: 100%;
		margin-top: 20px;
	}

	#wpfooter {
		position: relative;
	}
	</style>
	<script>
	var amm_events_counter = <?php echo $event_counter; ?>;
	var amm_schedule_counter = <?php echo $schedule_counter; ?>;
	jQuery(document).ready(function($) {
		const eventMappings = <?php echo json_encode($event_mappings); ?>;

		function populateDropdown(selectElement) {
			selectElement.empty();
			$('<option value="">Select Event</option>').appendTo(selectElement);
			for (const longName in eventMappings) {
				$(`<option value="${longName}">${longName}</option>`).appendTo(selectElement);
			}
		}
		// ***KEY CHANGE: Use delegated event handling***
		$(document).on('load', function() {
			setTimeout(function() {
				// Populate existing dropdowns
				$('.event-item').each(function() {
					const selectElement = $(this).find('.event-name-select'); // Find within the item
					populateDropdown(selectElement);
					const selectedValue = selectElement.attr('data-original-value');
					if (selectedValue) {
						selectElement.val(selectedValue);
					}
				});
				$('.schedule-item').each(function() {
					const selectElement = $(this).find('.schedule-event-select'); // Find within the item
					populateDropdown(selectElement);
					const selectedValue = selectElement.attr('data-original-value');
					if (selectedValue) {
						selectElement.val(selectedValue);
					}
				});
				$('.event-item').each(function(index) {
					$(this).data('original-index', index);
				});
				$('.schedule-item').each(function(index) {
					$(this).data('original-index', index);
				});
			}, 10);
		});
		let removedEvents = [];
		let removedSchedule = [];
		// ***KEY CHANGE: Use delegated event handling***
		$(document).on('click', '.add-event-item', function(e) {
			e.preventDefault();
			let newItem = `
			<div class="event-item">
				<select name="meeting_events[${amm_events_counter}][name]" class="event-name-select"> </select>
				<select name="meeting_events[${amm_events_counter}][class]" class="event-class-select">
					<option value="">Select Class</option>
					<option value="Class 4">Class 4</option>
					<option value="Class 3">Class 3</option>
					<option value="Class 2">Class 2</option>
					<option value="Class 1">Class 1</option>
					<option value="Senior">Senior</option>
					<option value="Open">Open</option>
				</select>
				<select name="meeting_events[${amm_events_counter}][gender]" class="event-gender-select">
					<option value="">Select Gender</option>
					<option value="M">Male</option>
					<option value="F">Female</option>
				</select>
				<button class="button remove-event-item">Remove</button>
			</div>`;
			$('#meeting_events_repeater').append(newItem);
			const newEventItem = $('#meeting_events_repeater .event-item:last-child');
			populateDropdown(newEventItem.find('.event-name-select')); // Populate the dropdown
			newEventItem.data('original-index', amm_events_counter);
			amm_events_counter++;
		});
		// ***KEY CHANGE: Use delegated event handling***
		$(document).on('click', '.remove-event-item', function(e) {
			e.preventDefault();
			const itemToRemove = $(this).parent();
			const originalIndex = itemToRemove.data('original-index');
			removedEvents.push(originalIndex);
			itemToRemove.remove();
			$('#removed_meeting_events').val(JSON.stringify(removedEvents));
		});
		$('.add-schedule-item').click(function(e) {
			e.preventDefault();
			// Declare the variable *outside* the if block.
			let newScheduleItem = `
	   <div class="schedule-item">
			<input type="text" name="meeting_schedule[${amm_schedule_counter}][time]" placeholder="<?php _e('Time', 'amm'); ?>">
			<select name="meeting_schedule[${amm_schedule_counter}][event]" class="schedule-event-select">
			</select>
			<select name="meeting_schedule[${amm_schedule_counter}][class]" class="schedule-class-select">
				<option value="">Select Class</option>
				<option value="Class 4">Class 4</option>
				<option value="Class 3">Class 3</option>
				<option value="Class 2">Class 2</option>
				<option value="Class 1">Class 1</option>
				<option value="Senior">Senior</option>
				<option value="Open">Open</option>
			</select>
			<select name="meeting_schedule[${amm_schedule_counter}][gender]" class="schedule-gender-select">
				<option value="">Select Gender</option>
				<option value="M">Male</option>
				<option value="F">Female</option>
			</select>
			<button class="button remove-schedule-item">Remove</button>
		</div>`;
			$('#meeting_schedule_repeater').append(newScheduleItem);
			const newScheduleItemElement = $('#meeting_schedule_repeater .schedule-item:last-child'); // Get the new item
			populateDropdown(newScheduleItemElement.find('.schedule-event-select')); // Populate its dropdown
			newScheduleItemElement.data('original-index', amm_schedule_counter); // Set its original index
			amm_schedule_counter++;
		});
		$('#meeting_schedule_repeater').on('click', '.remove-schedule-item', function(e) {
			e.preventDefault();
			const itemToRemove = $(this).parent();
			const originalIndex = itemToRemove.data('original-index');
			removedSchedule.push(originalIndex);
			itemToRemove.remove();
			$('#removed_meeting_schedule').val(JSON.stringify(removedSchedule));
		});
		$('form#post').submit(function(e) {
			// No action needed here if using standard WordPress save_post
		});
	});
	</script>
	</div> <?php

}

// Save Meta Box Data.
add_action('save_post', 'amm_save_meeting_meta_box_data');
function amm_save_meeting_meta_box_data($post_id) {

	// Verify nonce.
	if (! isset($_POST['amm_meeting_nonce_field']) || ! wp_verify_nonce($_POST['amm_meeting_nonce_field'], 'amm_meeting_nonce')) {
		return;
	}
	// If autosave, don't save.
	if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
		return;
	}
	// Check user permissions.
	if (isset($_POST['post_type']) && 'page' == $_POST['post_type']) {
		if (! current_user_can('edit_page', $post_id)) {
			return;
		}
	} else {
		if (! current_user_can('edit_post', $post_id)) {
			return;
		}
	}
	// Update meta field (meet_organiser)
	if (isset($_POST['meet_organiser'])) {
		update_post_meta($post_id, 'meet_organiser', sanitize_text_field($_POST['meet_organiser']));
	}
	// Update meta field (registration_deadline)
	if (isset($_POST['registration_deadline'])) {
		$date = sanitize_text_field($_POST['registration_deadline']);
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { // Basic date format check
			update_post_meta($post_id, 'registration_deadline', $date);
		}
	}
	// Update meta field (date_time)
	if (isset($_POST['date_time'])) {
		$datetime = sanitize_text_field($_POST['date_time']);
		if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $datetime)) { // Basic datetime-local format check
			update_post_meta($post_id, 'date_time', $datetime);
		}
	}
	// Update meta field (organiser_email)
	if (isset($_POST['organiser_email'])) {
		update_post_meta($post_id, 'organiser_email', sanitize_email($_POST['organiser_email']));
	}
	// Update meta field (organiser_tel)
	if (isset($_POST['organiser_tel'])) {
		update_post_meta($post_id, 'organiser_tel', sanitize_text_field($_POST['organiser_tel']));
	}
	// Update meta field (meeting_venue)
	if (isset($_POST['meeting_venue'])) {
		update_post_meta($post_id, 'meeting_venue', sanitize_text_field($_POST['meeting_venue']));
	}
	// Update meta field (meeting_city)
	if (isset($_POST['meeting_city'])) {
		update_post_meta($post_id, 'meeting_city', sanitize_text_field($_POST['meeting_city']));
	}
	// Update meta field (meeting_country)
	if (isset($_POST['meeting_country'])) {
		update_post_meta($post_id, 'meeting_country', sanitize_text_field($_POST['meeting_country']));
	}
	// Meeting Events (Corrected and Tested)
	if (isset($_POST['meeting_events'])) {
		$meeting_events = array();
		$event_mappings = amm_load_event_mappings();
		foreach ($_POST['meeting_events'] as $event_data) {
			$long_event_name = isset($event_data['name']) ? sanitize_text_field($event_data['name']) : '';
			$class = isset($event_data['class']) ? sanitize_text_field($event_data['class']) : '';
			$gender = isset($event_data['gender']) ? sanitize_text_field($event_data['gender']) : '';
			// ***KEY CHANGE: Check if ANY of the required fields are empty. If they are skip.
			if (empty($long_event_name) || empty($class) || empty($gender)) {
				continue; // Skip to the next event if any field is empty
			}
			// Validate (optional, but highly recommended):
			if (! in_array($class, ["Class 4", "Class 3", "Class 2", "Class 1", "Senior", "Open"])) {
				$class = ""; // Or a default value
			}
			if (! in_array($gender, ["M", "F"])) {
				$gender = ""; // Or a default value
			}
			$meeting_event = array(
				'name' => $long_event_name,
				'class' => $class,
				'gender' => $gender,
			);
			$meeting_events[] = $meeting_event;
		}
		// ***KEY CHANGE: Use update_post_meta() correctly (third parameter is crucial)
		update_post_meta($post_id, 'meeting_events', $meeting_events);
	} else {
		error_log($_POST['meeting_events'] . " is not set");
	}
	// Meeting Schedule (Corrected and Consistent - Important!)
	if (isset($_POST['meeting_schedule'])) {
		$meeting_schedule = array();
		foreach ($_POST['meeting_schedule'] as $schedule_item) {
			$meeting_schedule_item = array(
				'time' => isset($schedule_item['time']) ? sanitize_text_field($schedule_item['time']) : '',
				'event' => isset($schedule_item['event']) ? sanitize_text_field($schedule_item['event']) : '',
				'class' => isset($schedule_item['class']) ? sanitize_text_field($schedule_item['class']) : '',
				// Capture gender
				'gender' => isset($schedule_item['gender']) ? sanitize_text_field($schedule_item['gender']) : '',
			);
			$meeting_schedule[] = $meeting_schedule_item;
		}
		update_post_meta($post_id, 'meeting_schedule', $meeting_schedule);
	}
	// Handle removed meeting events
	if (isset($_POST['removed_meeting_events'])) {
		$removed_events = json_decode(stripslashes($_POST['removed_meeting_events']), true);
		if (is_array($removed_events)) {
			$meeting_events = get_post_meta($post_id, 'meeting_events', true);
			if (is_array($meeting_events)) {
				foreach ($removed_events as $index) {
					if (isset($meeting_events[$index])) {
						unset($meeting_events[$index]);
					}
				}
				// Re-index the array after removing items
				$meeting_events = array_values($meeting_events);
				update_post_meta($post_id, 'meeting_events', $meeting_events);
			}
		}
	}
	// Handle removed meeting schedule items (similar to events)
	if (isset($_POST['removed_meeting_schedule'])) {
		$removed_schedule = json_decode(stripslashes($_POST['removed_meeting_schedule']), true);
		if (is_array($removed_schedule)) {
			$meeting_schedule = get_post_meta($post_id, 'meeting_schedule', true);
			if (is_array($meeting_schedule)) {
				foreach ($removed_schedule as $index) {
					if (isset($meeting_schedule[$index])) {
						unset($meeting_schedule[$index]);
					}
				}
				// Re-index the array
				$meeting_schedule = array_values($meeting_schedule);
				update_post_meta($post_id, 'meeting_schedule', $meeting_schedule);
			}
		}
	}
}

// Functions to handle event mappings:
function amm_load_event_mappings() {

	$file_path = AMM_PLUGIN_DIR . 'includes/txt/events.txt';
	$mappings = array();
	if (file_exists($file_path)) {
		$lines = file($file_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
		foreach ($lines as $line) {
			$parts = explode(',', $line);
			if (count($parts) === 2) {
				$long_name = trim($parts[0]);
				$short_name = trim($parts[1]);
				$mappings[$long_name] = $short_name;
			}
		}
	} else {
		error_log("events.txt file not found!");
	}

	return $mappings;
}

function amm_get_short_event_name($long_name, $mappings) {

	return isset($mappings[$long_name]) ? $mappings[$long_name] : false;
}

?>
