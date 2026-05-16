jQuery(document).ready(function($) {

	// Populate Events Tab (if you still use it)
	$('#events-tab').on('shown.bs.tab', function(e) {
		if(typeof amm_meeting_events_data !== 'undefined' && amm_meeting_events_data.events && Array.isArray(amm_meeting_events_data.events)) {
			let eventsHTML = "<h3>Meeting Events</h3><ul>";
			amm_meeting_events_data.events.forEach(event => {
				eventsHTML += `<li>${ event.name } (${ event.class } - ${ event.gender })</li>`;
			});
			eventsHTML += "</ul>";
			$('#meeting-events-content').html(eventsHTML);
		} else {
			$('#meeting-events-content').html("<p>No meeting events found or data not available.</p>"); // More informative message
			console.error("amm_meeting_events_data is not defined or has incorrect format. Check localization.");
		}
	});

	// Populate Registration Tab (if you still use it)
	$('#registration-tab').on('shown.bs.tab', function(e) {
		if(typeof amm_registration_data !== 'undefined' && amm_registration_data.athletes && Array.isArray(amm_registration_data.athletes) && amm_registration_data.athletes.length > 0) {
			let athletesHTML = "<table class='table'><thead><tr><th>Name</th><th>Gender</th><th>Class</th><th>Year of Birth</th></tr></thead><tbody>";
			amm_registration_data.athletes.forEach(athlete => {
				const gender = athlete.gender ? athlete.gender : "N/A";
				const year_of_birth = athlete.year_of_birth ? athlete.year_of_birth : "N/A";
				const athlete_class = athlete.athlete_class ? athlete.athlete_class : "N/A";
				athletesHTML += `<tr><td>${ athlete.post_title }</td><td>${ gender }</td><td>${ athlete_class }</td><td>${ year_of_birth }</td></tr>`;
			});
			athletesHTML += "</tbody></table>";
			$('#registration-content').html(athletesHTML);
		} else {
			$('#registration-content').html("<p>No athletes found or data not available.</p>"); // More informative message
			console.error("amm_registration_data is not defined or has incorrect format. Check localization.");
		}
	});


	// Event Repeater JS
	if(typeof amm_events_counter !== 'undefined') { // Crucial check!
		$('.add-event-item').click(function() {
			let newItem = `
                <div class="event-item">
                    <input type="text" name="meeting_events[${ amm_events_counter }][name]" placeholder="<?php _e('Event Name', 'amm'); ?>">
                    <input type="text" name="meeting_events[${ amm_events_counter }][class]" placeholder="<?php _e('Class', 'amm'); ?>">
                    <input type="text" name="meeting_events[${ amm_events_counter }][gender]" placeholder="<?php _e('Gender', 'amm'); ?>">
                    <button class="button remove-event-item">Remove</button>
                </div>
            `;
			$('#meeting_events_repeater').append(newItem);
			amm_events_counter++;
			$('#amm_repeater_interacting').val('true');
		});

		$('#meeting_events_repeater').on('click', '.remove-event-item', function() {
			$(this).parent().remove();
			$('#amm_repeater_interacting').val('true');
		});

	} else {
		console.error("amm_events_counter is not defined. Check localization.");
	}

	// Schedule Repeater JS (if in this file)
	if(typeof amm_schedule_counter !== 'undefined') { // Crucial check!
		$('.add-schedule-item').click(function() {
			let newScheduleItem = `
                <div class="schedule-item">
                    <input type="text" name="meeting_schedule[${ amm_schedule_counter }][time]" placeholder="<?php _e('Time', 'amm'); ?>">
                    <input type="text" name="meeting_schedule[${ amm_schedule_counter }][event]" placeholder="<?php _e('Event', 'amm'); ?>">
                    <input type="text" name="meeting_schedule[${ amm_schedule_counter }][class]" placeholder="<?php _e('Class', 'amm'); ?>">
                    <button class="button remove-schedule-item">Remove</button>
                </div>
            `;
			$('#meeting_schedule_repeater').append(newScheduleItem);
			amm_schedule_counter++;
			$('#amm_repeater_interacting').val('true');
		});

		$('#meeting_schedule_repeater').on('click', '.remove-schedule-item', function() {
			$(this).parent().remove();
			$('#amm_repeater_interacting').val('true');
		});
	} else {
		console.error("amm_schedule_counter is not defined. Check localization.");
	}
	$('form#post').submit(function() {
		$('#amm_repeater_interacting').val('false'); // Reset flag on submit
	});
	$('#register-button').click(function() {
		const $modalBody = $('#registration-modal-body');
		$modalBody.empty(); // Clear previous content

		$.ajax({
			url: amm_ajax_params.ajax_url,
			type: 'POST',
			data: {
				action: 'amm_get_athletes_for_registration', // New AJAX action
				nonce: amm_ajax_params.nonce
			},
			success: function(response) {
				$modalBody.html(response); // Populate modal with athlete list HTML
			},
			error: function(error) {
				console.error("AJAX Error:", error);
				$modalBody.html("<p>Error loading athletes.</p>");
			}
		});
	});

	$('#register-submit').click(function() {
		const selectedAthleteIds = [];
		$('#registration-modal-body input[type="checkbox"]:checked').each(function() {
			selectedAthleteIds.push($(this).val());
		});

		if(selectedAthleteIds.length > 0) {
			// ... (rest of your registration submission AJAX code - no changes needed)
		} else {
			// ... (no changes needed)
		}
	});
});