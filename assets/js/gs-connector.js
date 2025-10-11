jQuery(document).ready(function () {
  /**
   * Handle access code submission and verify integration via AJAX.
   *
   * - Shows loading indicator
   * - Sends access code and nonce to server
   * - Displays success or error message based on response
   * - Redirects on successful authorization
   */

  jQuery(document).on("click", "#gscfff-save-code", function () {
    jQuery(".loading-sign").addClass("loading");

    var data = {
      action: "gscfff_verify_integration",
      code: jQuery("#gscfff-code").val(),
      security: jQuery("#gscfff-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (!response.success) {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<span class='error-message'>Access code Can't be blank</span>"
        ).appendTo("#gsc-validation-message");
      } else {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<span class='ffrm-valid-message'>Your Google Access Code is Authorized and Saved.</span>"
        ).appendTo("#gsc-validation-message");
        setTimeout(function () {
          window.location.href = jQuery("#redirect_auth_fluentform").val();
        }, 1000);
      }
    });
  });

  /**
   * Handle deactivation of Google Sheet integration via AJAX.
   *
   * - Asks for user confirmation
   * - Sends deactivation request to server
   * - Displays message and reloads page on success
   * - Handles loading indicator and nonce validation
   */

  jQuery(document).on("click", "#deactivate-log", function () {
    jQuery(".loading-sign-deactive").addClass("loading");
    var txt;
    var r = confirm(
      "Are you sure you want to deactivate Google Sheet Integration ?"
    );
    if (r == true) {
      var data = {
        action: "gscfff_deactivate_integration",
        security: jQuery("#gscfff-ajax-nonce").val(),
      };
      jQuery.post(ajaxurl, data, function (response) {
        if (response == -1) {
          return false; // Invalid nonce
        }

        if (!response.success) {
          jQuery(".loading-sign-deactive").removeClass("loading");
          jQuery("#gsc-validation-deactivate-message").empty();
        } else {
          jQuery(".loading-sign-deactive").removeClass("loading");
          jQuery("#gsc-validation-deactivate-message").empty();
          jQuery(
            "<span class='ffrm-valid-message'>Your account is removed. Reauthenticate again to integrate Fluent Form with Google Sheet.</span>"
          ).appendTo("#gsc-validation-deactivate-message");
          setTimeout(function () {
            location.reload();
          }, 1000);
        }
      });
    } else {
      jQuery(".loading-sign-deactive").removeClass("loading");
    }
  });

  /**
   * Save FluentForm feed via AJAX on submit button click.
   *
   * - Validates input fields
   * - Sends feed name and form ID to server
   * - Displays success or error messages
   * - Optionally reloads page after successful creation
   */

  jQuery(document).on("click", ".gsc-fluentform-sub-btn", function () {
    var feed_name = jQuery(".feedName").val();
    var gscfff_fluentforms = jQuery(".gsc-fluentforms").val();
    if (feed_name != "" && gscfff_fluentforms != "") {
      // Show loading indicator
      jQuery(".gscfff-fetch-load").addClass("loading");

      var data = {
        action: "gscfff_save_feed",
        security: jQuery("#gscfff-ajax-nonce").val(),
        feed_name: feed_name,
        gscfff_fluentforms: gscfff_fluentforms,
      };

      jQuery.post(
        ajaxurl,
        data,
        function (response) {
          if (response.success) {
            jQuery(".gscfff-fetch-load").removeClass("loading");

            if (
              response.data ===
              "Feed name already exists in the list, Please enter unique name of feed."
            ) {
              jQuery(".feed-error-message").html(response.data);
              jQuery(".feed-error-message").show();
              jQuery(".feed-success-message").hide();
            } else if (
              response.data === "Feed has been successfully created."
            ) {
              jQuery(".feed-success-message").html(response.data);
              jQuery(".feed-error-message").hide();
              jQuery(".feed-success-message").show();

              // Update UI without page refresh
              // You can optionally update the table or form here

              // Example: Clear input fields
              jQuery(".feedName").val("");
              jQuery(".gsc-fluentforms").val("");

              setTimeout(function () {
                location.reload();
              }, 1000);
            }
          }
        },
        "json"
      );
    } else {
      alert("Please Enter Feed Name and Select Form.");
    }
  });

  /**
   * Delete a FluentForm feed via AJAX on delete button click.
   *
   * - Asks for confirmation before deletion
   * - Sends feed ID to server
   * - Shows success message and reloads page on success
   */

  jQuery(".delete-feed").click(function () {
    var feedId = jQuery(this).data("feed-id");
    var confirmDelete = confirm("Are you sure you want to delete this feed?");
    if (confirmDelete) {
      jQuery(".loading-sign-delete-feed-" + feedId).addClass("loading");

      // Submit a POST request to delete the feed
      jQuery.post(
        ajaxurl,
        {
          action: "gscfff_delete_feed",
          feed_id: feedId, // Send the correct feed_id
          security: jQuery("#gscfff-ajax-nonce").val(),
        },
        function (response) {
          jQuery(".loading-sign-delete-feed-" + feedId).removeClass("loading");

          if (response === "success") {
            alert("Feed deleted successfully!");
            // Reload the page after successful deletion (optional)
            location.reload();
          } else {
            // Handle error here
            console.log("Error deleting feed");
          }
        }
      );
    }
  });
});

/**
 * Toggle visibility of the add-feed form and buttons on click.
 *
 * @since 1.0.0
 */

jQuery(document).ready(function ($) {
  // Ensure $ alias is used within this function scope

  // Hide the close-feed button initially
  $("#close-feed").hide();
  $(".gsc-fluent-feed").hide();

  // Show the add-feed form and toggle buttons
  $(document).on("click", "#add-new-feed", function () {
    $(".gsc-fluent-feed").show();
    $("#add-new-feed").hide();
    $("#close-feed").show();
  });

  // Hide the add-feed form and toggle buttons
  $(document).on("click", "#close-feed", function (event) {
    event.preventDefault(); // Prevent default link behavior
    $("#add-new-feed").show();
    $("#close-feed").hide();
    $(".gsc-fluent-feed").hide();
  });

  /**
   * Display Error logs
   */

  jQuery(document).on("click", ".closefluentformgscView", function () {
    jQuery("button.closefluentformgscView").addClass("gscfff-logs");
    jQuery(".gscfff-logs").text("View").removeClass("closefluentformgscView");
    jQuery(".gscfff-system-error-logs").toggle(); // Close the div
  });

  jQuery(document).on("click", ".gscfff-logs", function () {
    jQuery(".gscfff-logs").text("Close").addClass("closefluentformgscView");
    jQuery("button.gscfff-logs").removeClass("gscfff-logs");
    jQuery(".gscfff-system-error-logs").toggle(); // Open the div
  });

  /**
   * Clear debug
   */

  jQuery(document).on("click", ".debug-clear", function () {
    jQuery(".clear-loading-sign").addClass("loading");
    var data = {
      action: "gscfff_clear_logs",
      security: jQuery("#gscfff-ajax-nonce").val(),
    };
    jQuery.post(ajaxurl, data, function (response) {
      if (response.success) {
        jQuery(".clear-loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<span class='ffrm-valid-message'>Logs are cleared.</span>"
        ).appendTo("#gsc-validation-message");
        setTimeout(function () {
          location.reload();
        }, 1000);
      }
    });
  });

  document.querySelector(".system-debug-logs").classList.add("disabled");
});
