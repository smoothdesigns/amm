<?php

// Function to display meeting details.
function amm_display_meeting_details($post_id) {

	$meta_values = get_post_meta($post_id); // Get ALL meta data for the post
	$meet_organiser = isset($meta_values['meet_organiser'][0]) ? $meta_values['meet_organiser'][0] : '';
	$registration_deadline = isset($meta_values['registration_deadline'][0]) ? $meta_values['registration_deadline'][0] : '';
	$date_time = isset($meta_values['date_time'][0]) ? $meta_values['date_time'][0] : '';
	$organiser_email = isset($meta_values['organiser_email'][0]) ? $meta_values['organiser_email'][0] : '';
	$organiser_tel = isset($meta_values['organiser_tel'][0]) ? $meta_values['organiser_tel'][0] : '';
	$meeting_venue = isset($meta_values['meeting_venue'][0]) ? $meta_values['meeting_venue'][0] : '';
	$meeting_city = isset($meta_values['meeting_city'][0]) ? $meta_values['meeting_city'][0] : '';
	$meeting_country = isset($meta_values['meeting_country'][0]) ? $meta_values['meeting_country'][0] : '';
	$splash_image_url = get_the_post_thumbnail_url($post_id, 'full');

	$meeting_events_data = get_post_meta(get_the_ID(), 'meeting_events', true);
	$meeting_schedile_data = get_post_meta(get_the_ID(), 'meeting_schedule', true);

	if (!is_array($meeting_events_data)) {
		$meeting_events_data = array();
	}
	if (!is_array($meeting_schedile_data)) {
		$meeting_schedile_data = array();
	}

	wp_localize_script('amm-combined', 'amm_meeting_events_data', array('events' => $meeting_events_data));
	wp_localize_script('amm-combined', 'amm_meeting_schedule_data', array('schedule' => $meeting_schedile_data));

	// Localize counters.
	wp_localize_script('amm-combined', 'amm_events_counter', array('counter' => 0));
	wp_localize_script('amm-combined', 'amm_schedule_counter', array('counter' => 0));

	?>

		<div class="amm-meeting-details"> <?php if ($splash_image_url) : ?> <img src="<?php echo esc_url($splash_image_url); ?>" alt="<?php the_title(); ?>" class="amm-splash-image"> <?php endif; ?> <h2 class="display-5"><?php the_title(); ?></h2>

			<div class="amm-meeting-meta">

				<div class="meta-info">
					<!-- Meet Meta Start --> <?php

					$meta_output = '';
					if ($date_time) {
						$meta_output .= "<p class='full-on-small'><span class='meta-title'>Date & Time:</span> <span class='meta-data'>" . date_i18n('F j, Y @ g:i a', strtotime($date_time)) . "</span></p>";
					}
					if ($organiser_email) {
						$meta_output .= "<p class='full-on-small'><span class='meta-title'>Contact Email:</span> <span class='meta-data'>" . esc_html($organiser_email) . "</span></p>";
					}
					if ($registration_deadline) {
						$meta_output .= "<p class='registration-deadline'><span class='meta-title'>Entry Deadline:</span> <span class='meta-data'>" . date_i18n('F j, Y', strtotime($registration_deadline)) . "</span></p>";
					}
					if ($organiser_tel) {
						$meta_output .= "<p><span class='meta-title'>Contact #:</span> <span class='meta-data'>" . esc_html($organiser_tel) . "</span></p>";
					}
					if ($meeting_venue) {
						$meta_output .= "<p><span class='meta-title'>Venue:</span> <span class='meta-data'>" . esc_html($meeting_venue) . "</span></p>";
					}
					if ($meeting_city) {
						$meta_output .= "<p><span class='meta-title'>City:</span> <span class='meta-data'>" . esc_html($meeting_city) . "</span></p>";
					}
					if ($meeting_country) {
						$meta_output .= "<p><span class='meta-title'>Country:</span> <span class='meta-data'>" . esc_html($meeting_country) . "</span></p>";
					}
					if ($meet_organiser) {
						$meta_output .= "<p><span class='meta-title'>Organiser:</span> <span class='meta-data'>" . esc_html($meet_organiser) . "</span></p>";
					}
					echo $meta_output; ?>
				</div><!-- Meet Meta End -->
			</div>
			<hr class="bs-divider my-3 my-md-5">
			<!-- Tabs Start -->

			<div class="amm-tabs pb-5">
				<ul class="nav nav-tabs pb-0" id="ammTab" role="tablist">
					<li class="nav-item">
						<a class="nav-link active" id="about-tab" data-bs-toggle="tab" href="#about" role="tab" aria-controls="about" aria-selected="true">About</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="events-tab" data-bs-toggle="tab" href="#events" role="tab" aria-controls="events" aria-selected="false">Events</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="schedule-tab" data-bs-toggle="tab" href="#schedule" role="tab" aria-controls="schedule" aria-selected="false">Schedule</a>
					</li>
					<li class="nav-item">
						<a class="nav-link" id="my-athletes-tab" data-bs-toggle="tab" href="#my-athletes" role="tab" aria-controls="my-athletes" aria-selected="false">My Athletes</a>
					</li>
				</ul>

				<div class="tab-content" id="ammTabContent">

					<div class="tab-pane fade pt-3 show active" id="about" role="tabpanel" aria-labelledby="about-tab"> <?php the_content(); ?> </div>

					<div class="tab-pane fade pt-3" id="events" role="tabpanel" aria-labelledby="events-tab">

						<div id="meeting-events-content">Loading...</div>
					</div>

					<div class="tab-pane fade pt-3" id="schedule" role="tabpanel" aria-labelledby="schedule-tab">

						<div id="meeting-schedule-content">Loading...</div>
					</div>

					<div class="tab-pane fade pt-3" id="my-athletes" role="tabpanel" aria-labelledby="my-athletes-tab">
						<p>Loading...</p>
					</div>
					<style>
					.tab-pane {
						background-color: white;
						padding-left: 1rem;
						padding-right: 1rem;
						padding-bottom: 1rem;
						border-width: 0 1px 1px 1px;
						border-color: #dee2e6;
						border-style: solid;
						border-radius: 0 0 .375rem .375rem;
					}
					</style>
				</div>
			</div><!-- Tabs End -->
			<!-- Athlete Events Modal Start -->

			<div class="modal fade amm-modal" id="athleteEventsModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="athleteEventsModalLabel" aria-hidden="true">

				<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

					<div class="modal-content">

						<div class="modal-header">
							<h5 class="modal-title d-flex flex-column" id="athleteEventsModalLabel"></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" aria-hidden="true"></button>
						</div>

						<div class="modal-body" id="athleteEventsModalBody"> Loading... </div>

						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
						</div>
					</div>
				</div>
			</div><!-- Athlete Events Modal End -->
			<!-- Relay Events Modal Start -->

			<div class="modal fade amm-modal" id="relayTeamEventsModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="relayTeamEventsModalLabel" aria-hidden="true">

				<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

					<div class="modal-content">

						<div class="modal-header">
							<h5 class="modal-title d-flex flex-column" id="relayTeamEventsModalLabel">Relay Team Events</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>

						<div class="modal-body" id="relayTeamEventsModalBody"> Loading... </div>

						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
						</div>
					</div>
				</div>
			</div><!-- Relay Events Modal End -->
			<!-- Relay Members Modal Start -->

			<div class="modal fade" id="relayTeamMemberModal" tabindex="-1" aria-labelledby="relayTeamMemberModalLabel" aria-hidden="true">

				<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

					<div class="modal-content">

						<div class="modal-header">
							<h5 class="modal-title" id="relayTeamMemberModalLabel">Add Relay Team Members</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
						</div>

						<div class="modal-body" id="relayTeamMemberModalBody">
						</div>

						<div class="modal-footer">
							<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
						</div>
					</div>
				</div>
			</div><!-- Relay Members Modal End -->
		</div> <?php

}

?>
