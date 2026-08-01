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
          "<span class='gsc-msg gsc-error fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Access code Can't be blank</span>",
        ).appendTo("#gsc-validation-message");
      } else {
        jQuery(".loading-sign").removeClass("loading");
        jQuery("#gsc-validation-message").empty();
        jQuery(
          "<div class='gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Your Google Access Code is Authorized and Saved.</div>",
        ).appendTo("#gsc-validation-message");
        setTimeout(function () {
          window.location.href = jQuery("#redirect_auth_fluentform").val();
        }, 1000);
      }
    });
  });
  /**
   * Save FluentForm feed via AJAX on submit button click.
   *
   * - Validates input fields
   * - Sends feed name and form ID to server
   * - Displays success or error messages
   * - Optionally reloads page after successful creation
   */
  jQuery(document).on("input", "#feed_name", function () {
    jQuery(this).next(".input-msg").addClass("d-none");
  });

  jQuery(document).on("change", "#gsc-fluentform_form_select", function () {
    jQuery(this).next(".input-msg").addClass("d-none");
  });

  jQuery(document).on("click", ".gsc-fluentform-sub-btn", function (e) {
    e.preventDefault();

    var feed_name = jQuery(".feedName").val().trim();
    var gscfff_fluentforms = jQuery(".gsc-fluentforms").val();

    // Hide old messages
    jQuery(".feed-success-message").hide().html("");
    jQuery(".feed-error-message").hide().html("");

    if (feed_name !== "" && gscfff_fluentforms !== "") {
      // Show loader
      jQuery(".gscfff-fetch-load").addClass("loading");

      jQuery.post(
        ajaxurl,
        {
          action: "gscfff_save_feed",
          security: jQuery("#gscfff-ajax-nonce").val(),
          feed_name: feed_name,
          gscfff_fluentforms: gscfff_fluentforms,
        },
        function (response) {
          // Hide loader
          jQuery(".gscfff-fetch-load").removeClass("loading");

          if (response.success) {
            // ✅ SUCCESS MESSAGE SHOW
            jQuery(".feed-success-message").html(response.data).fadeIn(200);

            // Reset fields
            jQuery(".feedName").val("");
            jQuery(".gsc-fluentforms").val("");

            // Optional reload
            setTimeout(function () {
              location.reload();
            }, 1000);
          } else {
            // ❌ ERROR MESSAGE SHOW
            jQuery(".feed-error-message").html(response.data).fadeIn(200);

            setTimeout(function () {
              jQuery(".feed-error-message").fadeOut(300);
            }, 2000);
          }
        },
        "json",
      );
    } else {
      jQuery(".feed-error-message")
        .html("Please enter Feed Name and select Form.")
        .fadeIn(200);
    }
  });
});
/**
 * Delete a FluentForm feed via AJAX on delete button click.
 *
 * - Asks for confirmation before deletion
 * - Sends feed ID to server
 * - Shows success message and reloads page on success
 */
jQuery(document).ready(function ($) {
  let deleteFeedId = null;

  // Open popup
  $(document).on("click", ".delete-feed", function (e) {
    e.preventDefault();

    deleteFeedId = $(this).data("feed-id");
    $("#gscfff-confirm-delete-popup-free").removeClass("d-none");
  });

  // Cancel delete
  $("#gscfff-delete-popup-cancel-free").on("click", function () {
    deleteFeedId = null;
    $("#gscfff-confirm-delete-popup-free").addClass("d-none");
  });

  // Confirm delete
  $("#gscfff-delete-popup-confirm-free").on("click", function () {
    if (!deleteFeedId) return;

    $.post(
      ajaxurl,
      {
        action: "gscfff_delete_feed",
        feed_id: deleteFeedId,
        security: $("#gscfff-ajax-nonce").val(),
      },
      function (response) {
        if (response.success) {
          // Remove row from table
          $("#feed-" + deleteFeedId).fadeOut(200, function () {
            $(this).remove();
          });
        }

        $("#gscfff-confirm-delete-popup-free").addClass("d-none");
        deleteFeedId = null;
      },
    );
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
});
jQuery(document).ready(function ($) {
  $(".gsc-fluentform-sub-btn").on("click", function () {
    let isValid = true;

    // Feed name validation
    let feedName = $("#feed_name").val().trim();
    if (feedName === "") {
      $("#feed_name").next(".input-msg").removeClass("d-none");
      isValid = false;
    } else {
      $("#feed_name").next(".input-msg").addClass("d-none");
    }

    // Form select validation
    let selectedForm = $("#gsc-fluentform_form_select").val();
    if (selectedForm === "") {
      $("#gsc-fluentform_form_select").next(".input-msg").removeClass("d-none");
      isValid = false;
    } else {
      $("#gsc-fluentform_form_select").next(".input-msg").addClass("d-none");
    }

    // Stop submit if invalid
    if (!isValid) {
      return false;
    }
  });
});
jQuery(document).ready(function ($) {
  $(document).on("change", ".check-toggle", function () {
    const feedId = this.id.replace("gscfff_fluentform_status_", "");
    const isChecked = this.checked;

    const $row = $("#feed-" + feedId);

    // 🔥 Correct class toggle
    if (isChecked) {
      $row.removeClass("gscfffrow-disabled");
    } else {
      $row.addClass("gscfffrow-disabled");
    }

    // AJAX Save
    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "gscfff_toggle_feed_status",
        feed_id: feedId,
        status: isChecked ? 1 : 0,
        security: $("#gscfff-ajax-nonce").val(),
      },
    });
  });
});
jQuery(document).ready(function ($) {
  const $saveBtn = $("#execute-save");

  const $inputs = [
    $('input[name="gscf-ff[sheet-name-custom]"]'),
    $('input[name="gscf-ff[sheet-id-custom]"]'),
    $('input[name="gscf-ff[sheet-tab-name-custom]"]'),
    $('input[name="gscf-ff[tab-id-custom]"]'),
  ];

  function toggleSaveButton() {
    let allFilled = true;

    $inputs.forEach(function ($input) {
      // ✅ Skip if input does not exist
      if (!$input.length) {
        return;
      }

      const value = $input.val();

      if (!value || value.trim() === "") {
        allFilled = false;
      }
    });

    $saveBtn.prop("disabled", !allFilled);
  }

  // Initial check
  toggleSaveButton();

  // Attach listeners safely
  $inputs.forEach(function ($input) {
    if ($input.length) {
      $input.on("keyup change paste", toggleSaveButton);
    }
  });
});
jQuery(document).ready(function ($) {
  $("#gscfff_fluentform_auth_method").on("change", function () {
    const value = $(this).val();

    if (value === "1") {
      $("#gscfff-confirm-manual-popup-pro").removeClass("d-none");
    }
  });

  // Close popup (Cancel button)
  $(document).on("click", ".gscfff-popup-close-pro", function () {
    $("#gscfff-confirm-manual-popup-pro").addClass("d-none");
    $("#gscfff_fluentform_auth_method").val("0");
  });

  // Close popup on overlay click
  $(document).on("click", "#gscfff-confirm-manual-popup-pro", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
      $("#gscfff_fluentform_auth_method").val("0");
    }
  });
});
jQuery(document).ready(function ($) {
  $("#gscfff_fluentform_auth_method").on("change", function () {
    const value = $(this).val();

    if (value === "2") {
      $("#gscfff-confirm-service-popup-pro").removeClass("d-none");
    }
  });

  // Close popup (Cancel button)
  $(document).on("click", ".gscfff-popup-service-close-pro", function () {
    $("#gscfff-confirm-service-popup-pro").addClass("d-none");
    $("#gscfff_fluentform_auth_method").val("0");
  });

  // Close popup on overlay click
  $(document).on("click", "#gscfff-confirm-service-popup-pro", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
      $("#gscfff_fluentform_auth_method").val("0");
    }
  });
});
jQuery(document).ready(function ($) {
  // Open popup instead of alert
  $(document).on("click", "#deactivate-log", function (e) {
    e.preventDefault();
    $("#gscfff-confirm-deactive-popup-free").removeClass("d-none");
  });

  // Cancel button
  $(document).on("click", "#gscfff-deactive-popup-free-cancel", function () {
    $("#gscfff-confirm-deactive-popup-free").addClass("d-none");
  });

  // Click outside popup to close
  $(document).on("click", "#gscfff-confirm-deactive-popup-free", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
    }
  });

  // Confirm Deactivate
  $(document).on("click", "#gscfff-deactive-popup-free-confirm", function () {
    $("#gscfff-confirm-deactive-popup-free").addClass("d-none");
    $(".loading-sign-deactive").addClass("loading");

    var data = {
      action: "gscfff_deactivate_integration",
      security: $("#gscfff-ajax-nonce").val(),
    };

    $.post(ajaxurl, data, function (response) {
      $(".loading-sign-deactive").removeClass("loading");
      $("#gsc-validation-deactivate-message").empty();

      if (response === -1) {
        return false; // Invalid nonce
      }

      if (!response.success) {
        return;
      }

      $(
        "<div class='gsc-msg gsc-success fw-400 text-dark text-center pt-10 pb-10 manual-margin'>Your account is removed. Reauthenticate again to integrate Fluent Form with Google Sheet.</div>",
      ).appendTo("#gsc-validation-deactivate-message");

      setTimeout(function () {
        location.reload();
      }, 1000);
    });
  });
});
jQuery(document).ready(function ($) {
  const noticeKey = "gscfff_notice_hidden_until";
  const oneDay = 24 * 60 * 60 * 1000;
  //  const oneDay = 2 * 60 * 1000;

  // ❌ Close click ONLY
  $("#pro-dismiss-header-notice").on("click", function () {
    const now = new Date().getTime();

    // Hide notice
    $("#pro-notice-bar").slideUp(200);

    // Save hide time for 1 day
    localStorage.setItem(noticeKey, now + oneDay);
  });

  // ⏳ On page load: check if 1 day passed
  const hideUntil = localStorage.getItem(noticeKey);
  const now = new Date().getTime();

  if (hideUntil && now < hideUntil) {
    $("#pro-notice-bar").hide();
  }

  function gscfffHandleResetResponse(response) {
    var $success = jQuery(".feed-success-message");
    var $error = jQuery(".feed-error-message");

    // Hide both first
    $success.addClass("d-none").text("");
    $error.addClass("d-none").text("");

    if (!response || !response.success) {
      $error.removeClass("d-none").text("Reset failed");

      return;
    }

    $success.removeClass("d-none").text("Feed reset successfully");

    setTimeout(function () {
      location.reload();
    }, 2000);
  }
  jQuery(document).on("click", "#execute-reset-free", function (e) {
    e.preventDefault();

    var $loader = jQuery(".loading-sign-reset");
    var $success = jQuery(".gsc-success");
    var $error = jQuery(".gsc-error");

    // Hide old messages
    $success.addClass("d-none");
    $error.addClass("d-none");

    // 👉 Add loading class
    $loader.addClass("loading");

    let data = {
      action: "gscfff_reset_feed",
      security: jQuery("#gscfff-ajax-nonce").val(),
      feed_id: jQuery("#feed-id").val(),
      form_id: jQuery("#form-id").val(),
    };

    jQuery.post(ajaxurl, data, function (response) {
      gscfffHandleResetResponse(response);
    });
  });
  // jQuery(document).on("click", "#execute-reset-free", function (e) {
  //   e.preventDefault();

  //   let data = {
  //     action: "gscfff_reset_feed",
  //     security: jQuery("#gscfff-ajax-nonce").val(), // ✅ nonce
  //     feed_id: jQuery("#feed-id").val(),
  //     form_id: jQuery("#form-id").val(),
  //   };

  //   jQuery.post(ajaxurl, data, function (response) {
  //     gscfffHandleResetResponse(response);
  //   });
  // });
});
document.addEventListener("DOMContentLoaded", function () {
  // ======================
  // ADD BADGE (only if value exists)
  // ======================
  var el = document.querySelector(".selected-method");

  if (el && el.dataset.value && el.dataset.value.trim() !== "") {
    var badgeText = el.dataset.value.trim();

    document
      .querySelectorAll(".nav-tab-wrapper .nav-tab")
      .forEach(function (tab) {
        var href = tab.getAttribute("href") || "";

        if (href.indexOf("tab=integration") !== -1) {
          tab.style.position = "relative";

          // prevent duplicate badge
          if (tab.querySelector(".gscfff-selected-badge")) return;

          var badge = document.createElement("div");
          badge.className = "gscfff-selected-badge"; // ✅ IMPORTANT
          badge.textContent = badgeText;

          tab.appendChild(badge);
        }
      });
  }
});
jQuery(document).ready(function ($) {
  const $checkbox = $("#gscfff_fluentform_uninstall_settings_free");
  const $saveBtn = $(".uninstall-settings-save-free");
  const $msg = $("#gscfff-uninstall-msg-free");
  const $loader = $(".loading-uninstall-free");

  // Page load → disable button
  $saveBtn.prop("disabled", true).addClass("common-disable");

  // Enable button when toggle changes
  $checkbox.on("change", function () {
    $saveBtn.prop("disabled", false).removeClass("common-disable");
  });

  // Save click
  $saveBtn.on("click", function (e) {
    e.preventDefault();

    var isChecked = $checkbox.is(":checked");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_save_uninstall_settings_ajax_free",
        uninstall_setting: isChecked ? 1 : 0,
        security: $("#gscfff-fluentform-setting-ajax-nonce").val(),
      },

      beforeSend: function () {
        // 🔥 Loader ON
        $loader.addClass("loading");

        $saveBtn.prop("disabled", true).addClass("common-disable");
      },

      success: function (response) {
        if (!response.success) return;

        $msg.removeClass("gsc-success gsc-error d-none");

        $msg
          .addClass("gsc-success")
          .text("Plugin preferences updated successfully");

        setTimeout(function () {
          $msg.addClass("d-none").text("");
        }, 2000);
      },

      error: function () {
        $msg
          .removeClass("d-none")
          .addClass("gsc-error")
          .text("Something went wrong");

        $saveBtn.prop("disabled", false).removeClass("common-disable");
      },

      complete: function () {
        // 🔥 Loader OFF (always run)
        $loader.removeClass("loading");
      },
    });
  });
});
document.addEventListener("DOMContentLoaded", function () {
  const copyBtn = document.getElementById("gsc-copy-logs");
  const msgDiv = document.querySelector(".gsc-copy-msg");

  if (!copyBtn || !msgDiv) return;

  copyBtn.addEventListener("click", function (e) {
    e.preventDefault();

    const tbody = document.querySelector(".error-log-table tbody");
    if (!tbody) return;

    const rows = tbody.querySelectorAll("tr");
    if (!rows.length) {
      showMessage("No logs found to copy.", "error");
      return;
    }

    let output = "";

    rows.forEach((tr) => {
      const cols = tr.querySelectorAll("td");
      if (cols.length < 5) return;

      const date = (cols[0].innerText || "").trim();
      const errorId = (cols[1].innerText || "").trim();
      const code = (cols[2].innerText || "").trim();
      const message = (cols[3].innerText || "").trim();

      // 🔥 Proper details extraction
      const detailsCell = cols[4];
      const details = detailsCell.querySelector("pre")
        ? detailsCell.querySelector("pre").innerText.trim()
        : (detailsCell.innerText || "").trim();

      output += `Date: ${date}\n`;
      output += `Error ID: ${errorId}\n`;
      output += `Code: ${code}\n`;
      output += `Message: ${message}\n`;
      output += `Details: ${details}\n`;
      output += `\n==========================\n\n`;
    });

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard
        .writeText(output)
        .then(function () {
          showMessage("Copied successfully", "success");
        })
        .catch(function () {
          fallbackCopy(output);
        });
    } else {
      fallbackCopy(output);
    }

    function fallbackCopy(text) {
      const ta = document.createElement("textarea");
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand("copy");
        showMessage("Copied successfully", "success");
      } catch (err) {
        showMessage("Copy failed. Please copy manually.", "error");
      }
      document.body.removeChild(ta);
    }

    function showMessage(text, type) {
      msgDiv.innerText = text;

      msgDiv.classList.remove("d-none");
      setTimeout(function () {
        msgDiv.classList.add("d-none");
      }, 2000);
    }
  });
});

/* Select box JS Mitesh */
document.addEventListener("DOMContentLoaded", function () {
  // ONLY select with class "gsc-select"
  document.querySelectorAll("select.gsc-select").forEach((select) => {
    // skip already processed
    if (select.classList.contains("auto-processed")) return;
    select.classList.add("auto-processed");

    // hide original select
    select.style.display = "none";

    const wrapper = document.createElement("div");
    wrapper.className = "auto-select";

    const display = document.createElement("div");
    display.className = "auto-select-display";
    display.innerText = select.options[select.selectedIndex]?.text || "Select";

    const optionsBox = document.createElement("div");
    optionsBox.className = "auto-select-options";

    [...select.options].forEach((opt, index) => {
      const item = document.createElement("div");
      item.className = "auto-select-option";
      item.innerText = opt.text;

      item.addEventListener("click", () => {
        select.selectedIndex = index;
        display.innerText = opt.text;
        optionsBox.style.display = "none";

        // trigger change event (WordPress + plugins compatible)
        select.dispatchEvent(new Event("change", { bubbles: true }));
      });

      optionsBox.appendChild(item);
    });

    display.addEventListener("click", (e) => {
      e.stopPropagation();
      optionsBox.style.display =
        optionsBox.style.display === "block" ? "none" : "block";
    });

    wrapper.appendChild(display);
    wrapper.appendChild(optionsBox);

    // insert before select & move select inside
    select.parentNode.insertBefore(wrapper, select);
    wrapper.appendChild(select);
  });

  // close dropdown on outside click
  document.addEventListener("click", function (e) {
    document.querySelectorAll(".auto-select-options").forEach((box) => {
      if (!box.parentElement.contains(e.target)) {
        box.style.display = "none";
      }
    });
  });
});
document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".gsc-slider-wrapper").forEach(function (wrapper) {
    const slider = wrapper.querySelector(".gsc-slider");
    const slides = wrapper.querySelectorAll(".gsc-slide");
    const prevBtn = wrapper.querySelector(".gsc-nav.prev");
    const nextBtn = wrapper.querySelector(".gsc-nav.next");

    let current = 0;

    function updateSlider() {
      slider.style.transform = "translateX(" + -current * 100 + "%)";
    }

    nextBtn.addEventListener("click", function () {
      current = (current + 1) % slides.length;
      updateSlider();
    });

    prevBtn.addEventListener("click", function () {
      current = (current - 1 + slides.length) % slides.length;
      updateSlider();
    });
  });
});
jQuery(document).ready(function ($) {
  function checkTableEmpty() {
    var rowCount = $("#gsc-fluentformformtable tbody tr").length;
    if (rowCount === 0) {
      $(".gscfff-fluentform-feeds-list").removeClass("mt-30");
    }
  }
  checkTableEmpty();
});
