/** @format */

jQuery(document).ready(function ($) {
	// Define variables
	const $athleteList = $("#athlete-list");

	// Edit Relay Team
	$athleteList.on("click", ".edit-relay-team, a.edit-relay-team-link", function (e) {
		e.preventDefault();
		const relayId = $(this).data("relay-id");

		$.ajax({
			url: amm_ajax_params.ajax_url,
			type: "POST",
			data: {
				action: "amm_get_relay_team",
				relay_id: relayId,
				nonce: amm_ajax_params.nonce,
			},
			dataType: "json",
			success: function (response) {
				if (response.success && response.data) {
					const relayTeam = response.data;

					// Populate form fields
					$("#edit-relay-team-form").attr("data-id", relayTeam.id);
					$("#edit_relay_name").val(relayTeam.relay_name);
					$("#edit_relay_club").val(relayTeam.club_school);
					$("#edit_relay_country").val(relayTeam.country);
					$("#edit_relay_gender").val(relayTeam.gender);
					$("#editRelayTeamModal").modal("show");
				} else {
					Swal.fire("Error!", response.message || "Error fetching athlete data.", "error");
					console.error("Error getting relay team:", response);
				}
			},
			error: function (jqXHR, textStatus, errorThrown) {
				Swal.fire("Error!", "A network error occurred.", "error");
				console.error("AJAX Error:", textStatus, errorThrown, jqXHR);
			},
		});
	});

	// Delete Relay Team: Modified
	$(document).on("click", ".delete-relay-team", function (e) {
		e.preventDefault();
		const relayId = $(this).data("relay-id");
		Swal.fire({
			title: "Are you sure?",
			text: "You won't be able to revert this!",
			icon: "warning",
			showCancelButton: true,
			confirmButtonColor: "#3085d6",
			cancelButtonColor: "#d33",
			confirmButtonText: "Yes, delete it!",
		}).then((result) => {
			if (result.isConfirmed) {
				$.ajax({
					url: amm_ajax_params.ajax_url,
					type: "POST",
					data: {
						action: "amm_delete_relay_team",
						relay_id: relayId,
						nonce: amm_ajax_params.nonce, // Ensure this matches your PHP nonce
					},
					dataType: "json",
					success: function (response) {
						if (response.success) {
							Swal.fire("Deleted!", response.data.message, "success").then(() => {
								loadRelayTeams();
							});
						} else {
							Swal.fire("Error!", response.data.message, "error");
						}
					},
					error: function (jqXHR, textStatus, errorThrown) {
						console.error("AJAX Error:", textStatus, errorThrown, jqXHR);
					},
				});
			}
		});
	});

	// Handle click on relay team name (to open modal)
	$(document).on("click", ".relay-team-link", function (e) {
		e.preventDefault();

		// Get data attributes
		const $relayTeamLink = $(this);
		const team_id = parseInt($relayTeamLink.data("relay-team-id"), 10);
		const meeting_id = parseInt($relayTeamLink.data("meeting-id"), 10);

		const team_name = $relayTeamLink.find(".relay-team-link-name").text();
		const team_gender = $relayTeamLink.data("relay-team-gender");
		const team_country = $relayTeamLink.data("relay-team-country");
		const team_club = $relayTeamLink.data("relay-team-club");

		// Setting modal title
		$("#relayTeamEventsModalLabel").html(team_name);
		$("#relayTeamEventsModalLabel").append(`<span class="text-muted text-uppercase fw-normal lh-1" style="font-size: 0.82rem;"> ${team_gender} &middot; ${team_country} &middot; ${team_club} &middot; ID: ${team_id} </span><span class="mt-1 text-muted fw-normal" style="font-size: 0.7rem">If you would like to change this Team's information, return to the <strong><a href="../../my-athletes/">My Athletes</a></strong> page and edit their details.</span>`);

		// AJAX Call (Get Relay Team Events)
		$.ajax({
			url: ajax_object.ajax_url,
			type: "POST",
			data: {
				action: "amm_get_relay_team_events",
				team_id: team_id,
				meeting_id: meeting_id,
			},
			dataType: "json",
			success: function (response) {
				if (response.success) {
					const events = response.data.events;

					// Modal Content Generation:
					let modalContent = "<table class='table table-striped table-hover table-sm mb-0' id='relay-event-table' style='font-size: 0.82rem;'>";
					modalContent += "<thead><tr><th scope='col'>Select</th><th scope='col'>Name</th><th scope='col'>Class</th><th scope='col'>Gender</th></tr></thead>";
					modalContent += "<tbody>";
					if (events.length > 0) {
						events.forEach((event) => {
							const isDisabled = event.status && event.status === "Withdrawn" ? "disabled" : "";
							const status = event.status || "";

							// Get status or empty string
							modalContent += `<tr><td><input type='checkbox' class='event-checkbox' id='${event.name}' name='${event.name}' data-event-name='${event.name}' data-event-class='${event.class}' data-event-gender='${event.gender}' ${isDisabled} data-status='${status}'></td><td>${event.name}</td><td>${event.class}</td><td>${event.gender}</td></tr>`;
						});
					} else {
						modalContent += "<tr><td colspan='4'>No events found for this relay team.</td></tr>";
					}
					modalContent += "</tbody></table>";

					// Add hidden inputs for team_id and meeting_id
					modalContent += `<input type='hidden' id='modal-relay-team-id' value='${team_id}'>`;
					modalContent += `<input type='hidden' id='modal-meeting-id' value='${meeting_id}'>`;
					$("#relayTeamEventsModalBody").html(modalContent);
					$("#relayTeamEventsModalBody").append("<button class='btn btn-primary mt-2' id='save-entries'>Save Entries</button>");

					// AJAX Call (Get Saved Entries):
					$.ajax({
						url: ajax_object.ajax_url,
						type: "POST",
						data: {
							action: "amm_get_saved_relay_team_entries",
							team_id: team_id,
							meeting_id: meeting_id,
						},
						dataType: "json",
						success: function (entriesResponse) {
							if (entriesResponse.success) {
								// Setting Initial Checkbox States:
								const savedEntries = entriesResponse.data;
								let initialCheckboxesState = {};

								// Add tooltip for withdrawn events
								$(".event-checkbox[disabled]").each(function () {
									if ($(this).data("status") === "Withdrawn") {
										$(this).attr("data-bs-toggle", "tooltip");
										$(this).attr("data-bs-placement", "top");
										$(this).attr("title", "Withdrawn");

										new bootstrap.Tooltip(this);
									}
								});

								// Saved Checkbox State
								savedEntries.forEach((entry) => {
									const $checkbox = $(`.event-checkbox[data-event-name='${entry.event_name}'][data-event-class='${entry.event_class}'][data-event-gender='${entry.event_gender}']`);
									const checkboxId = `${entry.event_name}-${entry.event_class}-${entry.event_gender}`;
									initialCheckboxesState[checkboxId] = true;
									if (entry.status === "Withdrawn") {
										$checkbox.prop("checked", false);
										$checkbox.prop("disabled", true);
										$checkbox.attr("data-status", "Withdrawn");
									} else {
										$checkbox.prop("checked", true);
									}
								});

								// Save Entries Button Click Handler:
								$(document)
									.off("click", "#save-entries")
									.on("click", "#save-entries", function (event) {
										// Collecting Checkbox Data:
										const checkedEvents = [];
										const uncheckedEvents = [];
										let changed = false;

										$(".event-checkbox").each(function () {
											const $checkbox = $(this);
											const eventData = {
												name: $checkbox.data("event-name"),
												class: $checkbox.data("event-class"),
												gender: $checkbox.data("event-gender"),
											};

											// Check if a checkbox is checked or unchecked
											const checkboxId = `${eventData.name}-${eventData.class}-${eventData.gender}`;
											const isChecked = $checkbox.is(":checked");
											if (isChecked) {
												checkedEvents.push(eventData);
												if (!initialCheckboxesState[checkboxId]) {
													changed = true;
												}
											} else {
												uncheckedEvents.push(eventData);
												if (initialCheckboxesState[checkboxId]) {
													changed = true;
												}
											}
										});

										// Getting team_id and meeting_id from hidden inputs
										const team_id = parseInt($("#modal-relay-team-id").val(), 10);
										const meeting_id = parseInt($("#modal-meeting-id").val(), 10);

										// Categorize Changes:
										const addedEvents = checkedEvents.filter((event) => !initialCheckboxesState[`${event.name}-${event.class}-${event.gender}`]);
										const removedEvents = uncheckedEvents.filter((event) => initialCheckboxesState[`${event.name}-${event.class}-${event.gender}`]);

										if (addedEvents.length === 0 && removedEvents.length === 0) {
											// If no changes:
											Swal.fire({
												title: "No Change",
												text: "No changes were made.",
												icon: "info",
												draggable: true,
											});
										} else if (removedEvents.length > 0) {
											// If any withdrawals:
											Swal.fire({
												title: "Confirm Withdrawals",
												text: "Are you sure you want to withdraw from these events?",
												icon: "warning",
												showCancelButton: true,
												confirmButtonColor: "#d33",
												cancelButtonColor: "#3085d6",
												confirmButtonText: "Yes, Withdraw!",
												draggable: true,
											}).then((result) => {
												if (result.isConfirmed) {
													if (addedEvents.length > 0) {
														Swal.fire({
															title: "Confirm New Entries",
															text: "Are you sure you want to add these new events?",
															icon: "question",
															showCancelButton: true,
															confirmButtonColor: "#3085d6",
															cancelButtonColor: "#d33",
															confirmButtonText: "Yes, Add!",
															draggable: true,
														}).then((innerResult) => {
															if (innerResult.isConfirmed) {
																handleSaveAndDeletion(checkedEvents, uncheckedEvents, team_id, meeting_id);
															}
														});
													} else {
														// Only withdrawals
														handleSaveAndDeletion(checkedEvents, uncheckedEvents, team_id, meeting_id);
													}
												}
											});
										} else if (addedEvents.length > 0) {
											// Only new entries - Confirm with Swal
											Swal.fire({
												title: "Confirm New Entries",
												text: "Are you sure you want to add these new events?",
												icon: "question",
												showCancelButton: true,
												confirmButtonColor: "#3085d6",
												cancelButtonColor: "#d33",
												confirmButtonText: "Yes, Add!",
												draggable: true,
											}).then((result) => {
												if (result.isConfirmed) {
													handleSaveAndDeletion(checkedEvents, uncheckedEvents, team_id, meeting_id);
												}
											});
										}

										// handleSaveAndDeletion Function:
										function handleSaveAndDeletion(checkedEvents, uncheckedEvents, team_id, meeting_id) {
											$.ajax({
												url: ajax_object.ajax_url,
												type: "POST",
												data: {
													action: "amm_save_relay_team_entries",
													team_id: team_id,
													meeting_id: meeting_id,
													events: JSON.stringify(checkedEvents),
													unchecked_events: uncheckedEvents,
													nonce: ajax_object.nonce,
												},
												dataType: "json",
												success: function (response) {
													if (response.success) {
														Swal.fire({
															title: "Success",
															text: "Relay team events updated successfully!",
															icon: "success",
															draggable: true,
														}).then(() => {
															$("#relayTeamEventsModal").modal("hide");
															updateRelayTeamEventsColumn(team_id, meeting_id);
														});
													} else {
														console.error("PHP Error:", response.data);
														Swal.fire({
															title: "Error",
															text: "Error updating entries: " + response.data,
															icon: "error",
															draggable: true,
														});
													}
												},
												error: function (jqXHR, textStatus, errorThrown) {
													console.error("AJAX Error:", textStatus, errorThrown);
													Swal.fire({
														title: "Error",
														text: "AJAX Error. Please try again.",
														icon: "error",
														draggable: true,
													});
												},
											});
										}

										// Function to update the events column for a specific relay team
										function updateRelayTeamEventsColumn(team_id, meeting_id) {
											$.ajax({
												url: ajax_object.ajax_url,
												type: "POST",
												data: {
													action: "amm_get_saved_relay_team_entries",
													team_id: team_id,
													meeting_id: meeting_id,
												},
												dataType: "json",
												success: function (entriesResponse) {
													if (entriesResponse.success) {
														const savedEntries = entriesResponse.data;

														// Generate span tags
														const eventSpans = savedEntries.filter((entry) => entry.status === "OK").map((entry) => `<span class='event-name'>${entry.event_name} (${entry.event_class})</span>`);

														// Find the column
														$(`.relay-team-link[data-relay-team-id='${team_id}']`).closest("tr").find("td:nth-child(2)").html(eventSpans.join(""));
													} else {
														console.error("Error getting saved entries:", entriesResponse.data);
													}
												},
												error: function (jqXHR, textStatus, errorThrown) {
													console.error("Error updating events column:", textStatus, errorThrown);
												},

												error: function (jqXHR, textStatus, errorThrown) {
													console.error("Error updating events column:", textStatus, errorThrown);
												},
											});
										}
									});
							}
						},
						error: function (jqXHR, textStatus, errorThrown) {
							console.error("Error getting saved entries:", textStatus, errorThrown);
							Swal.fire({
								title: "Error",
								text: "Error loading saved entries.",
								icon: "error",
								draggable: true,
							});
						},
					});
				} else {
					console.error(response.data);
					$("#relayTeamEventsModalBody").html("<p>Error loading events.</p>");
				}
			},
			error: function (jqXHR, textStatus, errorThrown) {
				$("#relayTeamEventsModalBody").html("<p>Error loading events.</p>");
				Swal.fire({
					title: "Error",
					text: "AJAX Error. Please try again.",
					icon: "error",
					draggable: true,
				});
			},
		});
	});

	// Add Relay Team Form Submission
	$("#add-relay-team-form").on("submit", function (e) {
		e.preventDefault();
		const formData = $(this).serialize();
		$.ajax({
			url: amm_ajax_params.ajax_url,
			type: "POST",
			data: formData + "&action=amm_add_relay_team&nonce=" + amm_ajax_params.nonce,
			dataType: "json",
			success: function (response) {
				if (response.success) {
					Swal.fire({
						icon: "success",
						title: "Success!",
						text: response.data.message,
					}).then(() => {
						$("#add-relay-team-form")[0].reset();
						$("#addRelayTeamModal").modal("hide");
						loadRelayTeams(); // Call function to load relay teams
					});
				} else {
					let errorMessage = "An error occurred while adding the relay team.";
					if (response.data && response.data.message) {
						errorMessage = response.data.message;
					}
					Swal.fire({
						icon: "error",
						title: "Error!",
						text: errorMessage,
					});
					console.error("Add Relay Team Error:", response);
				}
			},
			error: function (jqXHR, textStatus, errorThrown) {
				console.error("AJAX Error:", textStatus, errorThrown);
				Swal.fire({
					icon: "error",
					title: "Error!",
					text: "A network error occurred. Please try again later.",
				});
			},
		});
	});

	// Submit Edit Relay Team Form
	$("#edit-relay-team-form").on("submit", function (e) {
		e.preventDefault();
		const relayId = $(this).attr("data-id");
		const formData = $(this).serialize();
		$.ajax({
			url: amm_ajax_params.ajax_url,
			type: "POST",
			data: formData + "&action=amm_update_relay_team&relay_id=" + relayId + "&nonce=" + amm_ajax_params.nonce,
			dataType: "json",
			success: function (response) {
				if (response.success) {
					Swal.fire({
						icon: "success",
						title: "Success!",
						text: response.data.message,
					}).then(() => {
						$("#editRelayTeamModal").modal("hide");
						loadRelayTeams();
					});
				} else {
					console.error("Error updating relay team:", response);
				}
			},
			error: function (jqXHR, textStatus, errorThrown) {
				console.error("AJAX Error:", textStatus, errorThrown, jqXHR);
			},
		});
	});

	// Add Relay Team Modal, When the modal is shown:
	$("#addRelayTeamModal").on("shown.bs.modal", function () {
		$("#new_relay_club_input").hide(); // Hide the new club input initially
	});

	// Add Relay Team Modal, When the modal is hidden:
	$("#addRelayTeamModal").on("hidden.bs.modal", function () {
		$("#add-relay-team-form")[0].reset(); // Reset form on modal close
	});
});
