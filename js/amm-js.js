/** @format */

jQuery(document).ready(function ($) {
	function populateDiv() {
		$("#populate").html("<p>Loading...</p>"); // Loading message

		$.ajax({
			url: amm_ajax_params.ajax_url, // Make sure amm_ajax_params is correctly localized
			type: "POST",
			data: {
				action: "amm_get_athletes_basic", // New action name
				nonce: amm_ajax_params.nonce,
			},
			dataType: "json",
			success: function (response) {
				// console.log("Full Response:", response); // Log the entire response object
				// console.log("Response Data (HTML):", response.data); // Log the HTML (or undefined/null)

				if (response.data) {
					// Check ONLY for response.data (not response.success)
					$("#populate").html(response.data);
				} else {
					// console.error("Error Response:", response); // Log the entire response for debugging
					$("#populate").html("<p>Error loading data: " + (response.message || "Unknown error") + "</p>"); // Display error message
				}
			},
			error: function (jqXHR, textStatus, errorThrown) {
				console.error("AJAX Error:", textStatus, errorThrown, jqXHR);
				$("#populate").html("<p>A network error occurred.</p>");
			},
		});
	}

	populateDiv(); // Call the function to populate the div

	// Example of how to refresh the data (e.g., on a button click):
	$("#refresh-button").click(function () {
		// Assuming you have a refresh button with id="refresh-button"
		populateDiv();
	});
});
