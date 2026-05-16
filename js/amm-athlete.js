/** @format */

jQuery(document).ready(function($) {
    // Define variables
    const $addAthleteForm = $("#add-athlete-form");
    const $athleteList = $("#athlete-list");
    const $editAthleteModal = $("#editAthleteModal");
    const $editAthleteForm = $("#edit-athlete-form");

    // Function to load athletes
    function loadAthletes () {
        $.ajax({
            url: amm_ajax_params.ajax_url,
            type: "POST",
            data: {
                action: "amm_get_athletes",
                nonce: amm_ajax_params.nonce,
            },
            dataType: "json",
            success: function(response) {

                if(response.success && response.data) {
                    // If successful response, display athletes
                    $athleteList.html(response.data);
                    updateClubDropdown();
                    loadRelayTeams();
                } else if(response.success === false && response.data.message) {
                    // If error message, display it as HTML, to allow for the link.
                    $athleteList.html("<p>" + response.data.message + "</p>");
                } else {
                    // If unknown error, display generic error
                    console.error("loadAthletes(), Response NOT successful:", response);
                    $athleteList.html("<p>Error loading athletes.</p>");
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                // If AJAX error, display network error
                console.error("AJAX Error:", textStatus, errorThrown, jqXHR);
                $athleteList.html("<p>A network error occurred.</p>");
            }
        });
    }

    // Function to load and display relay teams
    function loadRelayTeams () {
        $.ajax({
            url: amm_ajax_params.ajax_url,
            type: "POST",
            data: {
                action: "amm_get_relay_teams",
                nonce: amm_ajax_params.nonce,
            },
            dataType: "json",
            success: function(response) {
                if(response.success && response.data && response.data.relay_teams) {
                    // Clear existing relay team rows
                    $("#table-of-athletes tbody tr.relay-team-row").remove();

                    // Generate HTML for relay teams table rows
                    let relayTeamsHtml = "";
                    let relayCounter = 1; // Start a new counter for relays
                    response.data.relay_teams.forEach((relayTeam) => {
                        // Gender Prefix
                        let genderPrefix = "";
                        if(relayTeam.gender === "M") {
                            genderPrefix = '<span class="gender-m">M</span>';
                        } else if(relayTeam.gender === "F") {
                            genderPrefix = '<span class="gender-f">F</span>';
                        } else if(relayTeam.gender === "X") {
                            genderPrefix = '<span class="gender-x">X</span>';
                        }

                        relayTeamsHtml += `
                        <tr class="relay-team-row">
                            <td>${ relayCounter }</td>
                            <td class='gender-name'>${ genderPrefix } &middot; <a href='#' class='edit-relay-team-link' data-relay-id='${ relayTeam.id }'><strong>${ relayTeam.relay_name }</strong></a></td>
                            <td></td>
                            <td></td>
                            <td>${ relayTeam.club_school }</td>
                            <td>${ relayTeam.country }</td>
                            <td class='actions d-flex justify-content-evenly'>
                                <a href='#' class='edit-relay-team btn btn-warning' style='--bs-btn-padding-y: .25rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem;' data-bs-target='#editRelayTeamModal' data-relay-id='${ relayTeam.id }' title='Edit Relay Team'><i class='fas fa-user-edit fa-sm'></i></a>
                                <a href='#' class='delete-relay-team btn btn-danger' style='--bs-btn-padding-y: .25rem; --bs-btn-padding-x: .5rem; --bs-btn-font-size: .75rem;' data-relay-id='${ relayTeam.id }' title='Delete Relay Team'><i class='fas fa-user-times fa-sm'></i></a>
                            </td>
                        </tr>
                    `;
                        relayCounter++;
                    });
                    // Append relay teams to the athlete table
                    $("#table-of-athletes tbody").append(relayTeamsHtml);
                } else {
                    console.error("Error loading relay teams:", response);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error("AJAX Error loading relay teams:", textStatus, errorThrown, jqXHR);
            },
        });
    }

    // Load Athletes
    loadAthletes();

    // Add Athlete Form Submission
    $addAthleteForm.on("submit", function(e) {
        e.preventDefault();
        const formData = $(this).serialize();
        $.ajax({
            url: amm_ajax_params.ajax_url,
            type: "POST",
            data: formData + "&action=amm_add_athlete&nonce=" + amm_ajax_params.nonce, // Include nonce and action
            dataType: "json",
            success: function(response) {
                if(response.success) {
                    Swal.fire({
                        icon: "success",
                        title: "Success!",
                        text: response.data.message,
                    }).then(() => {
                        $addAthleteForm[0].reset();
                        loadAthletes();
                        $("#addAthleteModal").modal("hide");
                    });
                } else {
                    let errorMessage = "An error occurred while adding the athlete.";
                    if(response.data && response.data.message) {
                        errorMessage = response.data.message;
                    }
                    Swal.fire({
                        icon: "error",
                        title: "Error!",
                        text: errorMessage,
                    });
                    console.error("Add Athlete Error:", response);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error("AJAX Error:", textStatus, errorThrown);
                Swal.fire({
                    icon: "error",
                    title: "Error!",
                    text: "A network error occurred. Please try again later.",
                });
            },
        });
    });

    // Delete Athlete
    $athleteList.on("click", ".delete-athlete", function() {
        const athleteRow = $(this).closest("tr");
        const athleteId = $(this).data("id"); // Get athlete ID
        Swal.fire({
            title: "Are you sure?",
            text: "You won't be able to revert this!",
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#d33",
            cancelButtonColor: "#3085d6",
            confirmButtonText: "Yes, delete it!",
        }).then((result) => {
            if(result.isConfirmed) {
                // Construct data array
                const data = [
                    { name: "action", value: "amm_delete_athlete" },
                    { name: "athlete_id", value: athleteId },
                    { name: "nonce", value: amm_ajax_params.nonce },
                ];
                $.ajax({
                    url: amm_ajax_params.ajax_url,
                    type: "POST",
                    data: data, // Send the data array
                    dataType: "json",
                    success: function(response) {
                        if(response.success) {
                            Swal.fire("Deleted!", response.data.message, "success").then(() => {
                                loadAthletes(); // Reload the athlete list
                            });
                        } else {
                            // Correct error handling
                            let errorMessage = "An error occurred during deletion.";
                            if(response && response.data && response.data.message) {
                                errorMessage = response.data.message;
                            } else if(response && response.data && typeof response.data === "object") {
                                // Check if response.data is an object and try to get a message property.
                                if(response.data.message) {
                                    errorMessage = response.data.message;
                                } else {
                                    // If no message property, try to stringify the data.
                                    try {
                                        errorMessage = JSON.stringify(response.data);
                                    } catch(e) {
                                        // If stringify fails, keep the default message.
                                    }
                                }
                            } else if(response && response.message) {
                                errorMessage = response.message;
                            }
                            Swal.fire("Error!", errorMessage, "error");
                            console.error("Delete Athlete Error:", response);
                        }
                    },
                    error: function(jqXHR, textStatus, errorThrown) {
                        console.error("AJAX Error:", textStatus, errorThrown);
                        Swal.fire("Error!", "A network error occurred. Please try again later.", "error");
                    },
                });
            }
        });
    });

    // Edit Athlete (Open Modal)
    $athleteList.on("click", ".edit-athlete, a.edit-athlete-link", function(e) {
        e.preventDefault();
        const athleteId = $(this).data("id");

        $.ajax({
            url: amm_ajax_params.ajax_url,
            type: "POST",
            data: {
                action: "amm_get_athlete",
                athlete_id: athleteId,
                nonce: amm_ajax_params.nonce,
            },
            dataType: "json",
            success: function(response) {
                if(response.success && response.data && response.data.data) {
                    const athlete = response.data.data;

                    // Populate form fields
                    $("#edit_first_name").val(athlete.first_name);
                    $("#edit_middle_name").val(athlete.middle_name);
                    $("#edit_last_name").val(athlete.last_name);
                    $("#edit_gender").val(athlete.gender);
                    $("#edit_date_of_birth").val(athlete.date_of_birth);
                    $("#edit_year_of_birth").val(athlete.year_of_birth);

                    // Update club dropdown
                    $("#edit_club").html(response.club_options);

                    // Set selected club option
                    $("#edit_club").val(athlete.club);

                    // Set selected country option
                    $("#edit_country").val(athlete.country);

                    // Hidden fields
                    $("#edit_age").val(athlete.age);
                    $("#edit_september_age").val(athlete.september_age);

                    // Set data-id
                    $editAthleteForm.attr("data-id", athlete.id);

                    // Bootstrap Modal
                    $editAthleteModal.modal("show");
                } else {
                    Swal.fire("Error!", response.message || "Error fetching athlete data.", "error");
                }
            },
            error: function() {
                Swal.fire("Error!", "A network error occurred.", "error");
            },
        });
    });

    // Edit Athlete Form Submission
    $editAthleteForm.off("submit").on("submit", function(e) {
        e.preventDefault();

        const form = $(this);
        const athleteId = form.data("id");

        if(!athleteId) {
            Swal.fire("Error!", "Athlete ID is missing.", "error");
            return;
        }

        $.ajax({
            url: amm_ajax_params.ajax_url,
            type: "POST",
            data: form.serialize() + "&action=amm_update_athlete&athlete_id=" + athleteId + "&nonce=" + amm_ajax_params.nonce,
            dataType: "json",
            success: function(response) {
                if(response.success) {
                    Swal.fire("Updated!", response.data.message, "success").then(() => {
                        location.reload(); // Refresh the page
                    });
                } else {
                    Swal.fire("Error!", response.data.message || "Update failed.", "error");
                }
            },
            error: function() {
                Swal.fire("Error!", "A network error occurred.", "error");
            },
        });
    });

    // Handle click on athlete name (to open modal)
    $(document).on("click", ".athlete-link", function(e) {
        e.preventDefault();

        // Get data attributes
        const $athleteLink = $(this);
        const athlete_id = parseInt($athleteLink.data("athlete-id"), 10);
        const meeting_id = parseInt($athleteLink.data("meeting-id"), 10);

        const athlete_name = $athleteLink.find(".athlete-link-name").text();
        const gender = $athleteLink.data("athlete-gender");
        const athleteClass = $athleteLink.data("athlete-class");
        const athleteId = $athleteLink.data("athlete-id");

        // Setting modal title
        $("#athleteEventsModalLabel").html(athlete_name); // Set only the name
        //Create a new span for the details
        $("#athleteEventsModalLabel").append(
            `<span class="text-muted text-uppercase fw-normal lh-1" style="font-size: 0.82rem;"> ${ gender } &middot; ${ athleteClass } &middot; ID: ${ athleteId } </span><span class="mt-1 text-muted fw-normal" style="font-size: 0.7rem">If you would like to change this athlete's information, return to the <strong><a href="../../my-athletes/">My Athletes</a></strong> page and edit their details. The athlete's Class is automatically generated from their Date of Birth and Gender.</span>`
        );

        // Before AJAX
        console.log("Sending to amm_get_athlete_events:", { athlete_id: athlete_id, meeting_id: meeting_id });

        // AJAX Call (Get Athlete Events)
        $.ajax({
            url: ajax_object.ajax_url,
            type: "POST",
            data: {
                action: "amm_get_athlete_events",
                athlete_id: athlete_id,
                meeting_id: meeting_id,
            },
            dataType: "json",
            success: function(response) {
                if(response.success) {
                    const events = response.data;

                    // Modal Content Generation:
                    let modalContent = "<table class='table table-striped table-hover table-sm mb-0' id='athlete-event-table' style='font-size: 0.82rem;'>";
                    modalContent += "<thead><tr><th scope='col'>Select</th><th scope='col'>Name</th><th scope='col'>Class</th><th scope='col'>Gender</th></tr></thead>";
                    modalContent += "<tbody>";
                    if(events.length > 0) {
                        events.forEach((event) => {
                            const isDisabled = event.status && event.status === "Withdrawn" ? "disabled" : "";
                            const status = event.status || "";

                            // Get status or empty string
                            modalContent += `<tr><td><input type='checkbox' class='event-checkbox' id='${ event.name }' name='${ event.name }' data-event-name='${ event.name }' data-event-class='${ event.class }' data-event-gender='${ event.gender }' ${ isDisabled } data-status='${ status }'></td><td>${ event.name }</td><td>${ event.class }</td><td>${ event.gender }</td></tr>`;
                        });
                    } else {
                        modalContent += "<tr><td colspan='4'>No events found for this athlete.</td></tr>";
                    }
                    modalContent += "</tbody></table>";

                    // Add hidden inputs for athlete_id and meeting_id
                    modalContent += `<input type='hidden' id='modal-athlete-id' value='${ athlete_id }'>`;
                    modalContent += `<input type='hidden' id='modal-meeting-id' value='${ meeting_id }'>`;
                    $("#athleteEventsModalBody").html(modalContent);
                    $("#athleteEventsModalBody").append("<button class='btn btn-primary mt-2' id='save-entries'>Save Entries</button>");

                    // AJAX Call (Get Saved Entries):
                    $.ajax({
                        url: ajax_object.ajax_url,
                        type: "POST",
                        data: {
                            action: "amm_get_saved_entries",
                            athlete_id: athlete_id,
                            meeting_id: meeting_id,
                        },
                        dataType: "json",
                        success: function(entriesResponse) {
                            if(entriesResponse.success) {
                                // Setting Initial Checkbox States:
                                const savedEntries = entriesResponse.data;
                                let initialCheckboxesState = {};

                                // Add tooltip for withdrawn events
                                $(".event-checkbox[disabled]").each(function() {
                                    if($(this).data("status") === "Withdrawn") {
                                        $(this).attr("data-bs-toggle", "tooltip");
                                        $(this).attr("data-bs-placement", "top");
                                        $(this).attr("title", "Withdrawn");

                                        new bootstrap.Tooltip(this);
                                    }
                                });

                                // Saved Checkbox State
                                savedEntries.forEach((entry) => {
                                    const $checkbox = $(`.event-checkbox[data-event-name='${ entry.event_name }'][data-event-class='${ entry.event_class }'][data-event-gender='${ entry.event_gender }']`);
                                    const checkboxId = `${ entry.event_name }-${ entry.event_class }-${ entry.event_gender }`;
                                    initialCheckboxesState[checkboxId] = true;
                                    if(entry.status === "Withdrawn") {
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
                                    .on("click", "#save-entries", function(event) {
                                        // Collecting Checkbox Data:
                                        const checkedEvents = [];
                                        const uncheckedEvents = [];
                                        let changed = false;

                                        $(".event-checkbox").each(function() {
                                            const $checkbox = $(this);
                                            const eventData = {
                                                name: $checkbox.data("event-name"),
                                                class: $checkbox.data("event-class"),
                                                gender: $checkbox.data("event-gender"),
                                            };

                                            // Check if a checkbox is checked or unchecked
                                            const checkboxId = `${ eventData.name }-${ eventData.class }-${ eventData.gender }`;
                                            const isChecked = $checkbox.is(":checked");
                                            if(isChecked) {
                                                checkedEvents.push(eventData);
                                                if(!initialCheckboxesState[checkboxId]) {
                                                    changed = true;
                                                }
                                            } else {
                                                uncheckedEvents.push(eventData);
                                                if(initialCheckboxesState[checkboxId]) {
                                                    changed = true;
                                                }
                                            }
                                        });

                                        // Getting athlete_id and meeting_id from hidden inputs
                                        const athlete_id = parseInt($("#modal-athlete-id").val(), 10);
                                        const meeting_id = parseInt($("#modal-meeting-id").val(), 10);

                                        // Categorize Changes:
                                        const addedEvents = checkedEvents.filter((event) => !initialCheckboxesState[`${ event.name }-${ event.class }-${ event.gender }`]);
                                        const removedEvents = uncheckedEvents.filter((event) => initialCheckboxesState[`${ event.name }-${ event.class }-${ event.gender }`]);

                                        if(addedEvents.length === 0 && removedEvents.length === 0) {
                                            // If no changes:
                                            Swal.fire({
                                                title: "No Change",
                                                text: "No changes were made.",
                                                icon: "info",
                                                draggable: true,
                                            });
                                        } else if(removedEvents.length > 0) {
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
                                                if(result.isConfirmed) {
                                                    if(addedEvents.length > 0) {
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
                                                            if(innerResult.isConfirmed) {
                                                                handleSaveAndDeletion(checkedEvents, uncheckedEvents, athlete_id, meeting_id);
                                                            }
                                                        });
                                                    } else {
                                                        // Only withdrawals
                                                        handleSaveAndDeletion(checkedEvents, uncheckedEvents, athlete_id, meeting_id);
                                                    }
                                                }
                                            });
                                        } else if(addedEvents.length > 0) {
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
                                                if(result.isConfirmed) {
                                                    handleSaveAndDeletion(checkedEvents, uncheckedEvents, athlete_id, meeting_id);
                                                }
                                            });
                                        }

                                        // handleSaveAndDeletion Function:
                                        function handleSaveAndDeletion (checkedEvents, uncheckedEvents, athlete_id, meeting_id) {
                                            $.ajax({
                                                url: ajax_object.ajax_url,
                                                type: "POST",
                                                data: {
                                                    action: "amm_save_meeting_entries",
                                                    athlete_id: athlete_id,
                                                    meeting_id: meeting_id,
                                                    events: JSON.stringify(checkedEvents),
                                                    unchecked_events: uncheckedEvents,
                                                    nonce: ajax_object.nonce,
                                                },
                                                dataType: "json",
                                                success: function(response) {
                                                    if(response.success) {
                                                        Swal.fire({
                                                            title: "Success",
                                                            text: "Athlete events updated successfully!",
                                                            icon: "success",
                                                            draggable: true,
                                                        }).then(() => {
                                                            $("#athleteEventsModal").modal("hide");
                                                            updateAthleteEventsColumn(athlete_id, meeting_id);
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
                                                error: function(jqXHR, textStatus, errorThrown) {
                                                    console.error("AJAX Error:", textStatus, errorThrown);
                                                    Swal.fire("Error", "AJAX Error. Please try again.", "error");
                                                },
                                            });
                                        }

                                        // Function to update the events column for a specific athlete
                                        function updateAthleteEventsColumn (athlete_id, meeting_id) {
                                            $.ajax({
                                                url: ajax_object.ajax_url,
                                                type: "POST",
                                                data: {
                                                    action: "amm_get_saved_entries",
                                                    athlete_id: athlete_id,
                                                    meeting_id: meeting_id,
                                                },
                                                dataType: "json",
                                                success: function(entriesResponse) {
                                                    if(entriesResponse.success) {
                                                        const savedEntries = entriesResponse.data;

                                                        // Generate span tags
                                                        const eventSpans = savedEntries.filter((entry) => entry.status === "OK").map((entry) => `<span class='event-name'>${ entry.event_name }</span>`);

                                                        // Find the column
                                                        $(`.athlete-link[data-athlete-id='${ athlete_id }']`).closest("tr").find("td:nth-child(2)").html(eventSpans.join(""));
                                                    } else {
                                                        console.error("Error getting saved entries:", entriesResponse.data);
                                                    }
                                                },
                                                error: function(jqXHR, textStatus, errorThrown) {
                                                    console.error("Error updating events column:", textStatus, errorThrown);
                                                },

                                                error: function(jqXHR, textStatus, errorThrown) {
                                                    console.error("Error updating events column:", textStatus, errorThrown);
                                                },
                                            });
                                        }
                                    });
                            }
                        },
                        error: function(jqXHR, textStatus, errorThrown) {
                            console.error("Error getting saved entries:", textStatus, errorThrown);
                            Swal.fire({
                                title: "Error",
                                text: "AJAX Error. Please try again.",
                                icon: "error",
                                draggable: true,
                            });
                        },
                    });
                } else {
                    console.error(response.data);
                    $("#athleteEventsModalBody").html("<p>Error loading events.</p>");
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error("AJAX Error (amm_get_relay_team_events):", textStatus, errorThrown, jqXHR.responseText);
                $("#athleteEventsModalBody").html("<p>Error loading events.</p>");
                Swal.fire({
                    title: "Error",
                    text: "AJAX Error. Please try again.",
                    icon: "error",
                    draggable: true,
                });
            },
        });
    });

    // Add Athlete Form - Date of Birth Change Event
    $("#date_of_birth").change(function() {
        const dobString = $(this).val();
        const year = updateYearOfBirth(dobString);
        $("#year_of_birth").val(year);
    });

    // Edit Athlete Form - Date of Birth Change Event
    $("#edit_date_of_birth").change(function() {
        const dobString = $(this).val();
        const year = updateYearOfBirth(dobString);
        $("#edit_year_of_birth").val(year);
    });

    // Function to update club dropdown in edit modal
    function updateClubDropdown () {
        $.ajax({
            url: amm_ajax_params.ajax_url,
            type: "POST",
            data: {
                action: "amm_get_club_options", // Use the new action
                nonce: amm_ajax_params.nonce,
            },
            dataType: "json",
            success: function(response) {
                if(response.success && response.data && response.data.club_options) {
                    $("#edit_club").html(response.data.club_options);
                } else {
                    console.error("Error updating club dropdown:", response);
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error("AJAX Error updating club dropdown:", textStatus, errorThrown, jqXHR);
            },
        });
    }

    // Function to calculate and update Year of Birth
    function updateYearOfBirth (dateString) {
        if(dateString) {
            const dob = new Date(dateString);
            const year = dob.getFullYear();
            return year;
        }
        return ""; // Return empty string if date is invalid
    }

    // Clear data-id and reset form when modal is closed
    $editAthleteModal.on("hidden.bs.modal", function() {
        $editAthleteForm.removeAttr("data-id").trigger("reset");
    });
});
