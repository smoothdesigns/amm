/** @format */
jQuery(document).ready(function ($) {
	// Check is header is fullwith and add container-fluid to menu container
	if ($("body").hasClass("et_fullwidth_nav")) {
		$(".container.clearfix.et_menu_container").each(function () {
			$(this).removeClass("container").addClass("container-fluid");
		});
	}

	// Load Bootstrap TabContent
	function loadTabContent(tab) {
		$.ajax({
			url: amm_ajax_params.ajax_url,
			type: "POST",
			data: {
				action: "amm_load_tab_content",
				tab: tab,
				post_id: amm_post_id,
				nonce: amm_ajax_params.nonce,
			},
			success: function (response) {
				$("#" + tab).html(response); // Use ID directly
			},
			error: function (error) {
				console.error("AJAX Error:", error);
				// Handle errors (e.g., display an error message)
				$("#" + tab).html("<p>Error loading content.</p>"); // Display error message in tab
			},
		});
	}

	// Populate Events Tab
	$("#events-tab").on("shown.bs.tab", function (e) {
		const eventsData = amm_meeting_events_data.events;
		let eventsHTML = "";
		if (eventsData && Array.isArray(eventsData) && eventsData.length > 0) {
			// Check for empty array
			eventsHTML = "<div class='table-responsive shadow'><table class='table table-striped table-hover table-sm mb-0' style='font-size: 0.82rem;'><thead><tr><th scope='col'>Event</th><th scope='col'>Class</th><th scope='col'>Gender</th></tr></thead><tbody>";
			eventsData.forEach((event) => {
				eventsHTML += `<tr><td>${event.name}</td><td>${event.class}</td><td>${event.gender}</td></tr>`;
			});
			eventsHTML += "</tbody></table></div>";
		} else {
			eventsHTML = "<p>No meeting events found.</p>";
			console.error("amm_meeting_events_data is not defined or has incorrect format. Check localization or post meta.");
		}
		$("#meeting-events-content").html(eventsHTML);
	});

	// Populate Schedule Tab
	$("#schedule-tab").on("shown.bs.tab", function (e) {
		const $scheduleContent = $("#meeting-schedule-content"); // Correct ID
		if ($scheduleContent.children().length === 0) {
			$scheduleContent.html("<p>Loading schedule...</p>");
			const scheduleData = amm_meeting_schedule_data.schedule; // Correct variable name
			if (scheduleData && Array.isArray(scheduleData) && scheduleData.length > 0) {
				let scheduleHTML = "<div class='table-responsive shadow'><table class='table table-striped table-hover table-sm mb-0' style='font-size: 0.82rem;'><thead><tr><th scope='col'>Time</th><th scope='col'>Event</th><th scope='col'>Class</th><th scope='col'>Gender</th></tr></thead><tbody>";
				scheduleData.forEach((scheduleItem) => {
					// More descriptive variable name
					scheduleHTML += `<tr><td>${scheduleItem.time}</td><td>${scheduleItem.event}</td><td>${scheduleItem.class}</td><td>${scheduleItem.gender}</td></tr>`;
				});
				scheduleHTML += "</tbody></table></div>";
				$scheduleContent.html(scheduleHTML);
			} else {
				console.error("amm_meeting_schedule_data is not defined or has incorrect format. Check localization or post meta.");
				$scheduleContent.html("<p>No meeting schedule found.</p>");
			}
		}
	});

	// Populate My Athletes Tab
	$("#my-athletes-tab").on("shown.bs.tab", function (e) {
		loadTabContent("my-athletes");
	});

	// Modal show/hide events (using a common class)
	$(".amm-modal")
		.on("show.bs.modal", function () {
			$("body").addClass("modal-open-adjust-z-index");
		})
		.on("hidden.bs.modal", function () {
			$("body").removeClass("modal-open-adjust-z-index");
		});

	// Handle Swal enter key
	$(document).on("keydown", (e) => {
		if (e.key === "Enter" && Swal.isVisible()) {
			e.preventDefault();
			Swal.close();
			$editAthleteModal.modal("hide");
			loadAthletes();
			$editAthleteForm[0].reset();
		}
	});

	// Export Entries
	$("#amm-export-entries").click(function () {
		var meetingId = $('select[name="meeting_id"]').val();
		if (meetingId) {
			// AJAX-based approach
			$.ajax({
				url: ajax_export_object.ajax_url,
				type: "GET", // Or POST if you prefer
				data: {
					action: "amm_export_entries",
					meeting_id: meetingId,
					nonce: ajax_export_object.nonce,
				},
				xhrFields: {
					responseType: "blob", // Important: Receive as a blob
				},
				success: function (data, status, xhr) {
					if (xhr.getResponseHeader("Content-Type") === "text/csv; charset=utf-8") {
						// Create a download link
						var a = document.createElement("a");
						var url = window.URL.createObjectURL(data);
						a.href = url;
						a.download = xhr.getResponseHeader("Content-Disposition").split("filename=")[1].replace(/['"]/g, ""); // Extract filename
						document.body.append(a);
						a.click();
						a.remove();
						window.URL.revokeObjectURL(url);
					} else {
						// Handle error response (JSON)
						var reader = new FileReader();
						reader.onload = function () {
							try {
								var response = JSON.parse(reader.result);
								alert(response.data);
							} catch (e) {
								alert("An unexpected error occurred.");
							}
						};
						reader.readAsText(data);
					}
				},
				error: function () {
					alert("Export failed. Please try again.");
				},
			});
		} else {
			alert("Please select a meeting.");
		}
	});
});
