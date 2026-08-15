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
            //  SUCCESS MESSAGE SHOW
            jQuery(".feed-success-message").html(response.data).fadeIn(200);

            // Reset fields
            jQuery(".feedName").val("");
            jQuery(".gsc-fluentforms").val("");

            // Optional reload
            setTimeout(function () {
              location.reload();
            }, 1000);
          } else {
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

    const $gscfff_row = $("#feed-" + feedId);

    if (isChecked) {
      $gscfff_row.removeClass("gscfffrow-disabled");
    } else {
      $gscfff_row.addClass("gscfffrow-disabled");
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

document.addEventListener("DOMContentLoaded", function () {
  // ======================
  // ADD BADGE (only if value exists)
  // ======================
  var el = document.querySelector(".gsff-free .selected-method");

  if (el && el.dataset.value && el.dataset.value.trim() !== "") {
    var badgeText = el.dataset.value.trim();
    var getvalue = el.getAttribute("data-value");

    document
      .querySelectorAll(".gsff-free .nav-tab-wrapper .nav-tab")
      .forEach(function (tab) {
        var href = tab.getAttribute("href") || "";

        if (href.indexOf("tab=integration") !== -1) {
          tab.style.position = "relative";

          // prevent duplicate badge
          if (tab.querySelector(".gscfff-selected-badge")) return;

          if (getvalue == "Auth Required") {
            var badge = document.createElement("div");
            badge.className = "gsff-free-selected-authrequired-badge";
            badge.textContent = badgeText;
          } else {
            var badge = document.createElement("div");
            badge.className = "gscfff-selected-badge";
            badge.textContent = badgeText;
          }

          tab.appendChild(badge);
        }
      });
  }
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

      //  Proper details extraction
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
  /* =========================
     AUTO MOVE TO STEP 4
  ========================== */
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

    nextBtn?.addEventListener("click", function () {
      current = (current + 1) % slides.length;
      updateSlider();
    });

    prevBtn?.addEventListener("click", function () {
      current = (current - 1 + slides.length) % slides.length;
      updateSlider();
    });

    //  attach function
    wrapper.goToSlide = function (index) {
      current = index;
      updateSlider();
    };
  });
  setTimeout(function () {
    const errorBox = document.querySelector(".gscfff-free-permission-error");
    const sliderWrapper = document.querySelector(
      ".gscfff-free-connection-guide-slider",
    );

    if (!errorBox || !sliderWrapper) {
      return;
    }

    const slides = sliderWrapper.querySelectorAll(".gsc-slide");
    const totalSlides = slides.length;

    if (!totalSlides) {
      return;
    }

    // Hide all slides, show Step-4 (index 3)
    slides.forEach(function (slide, i) {
      slide.style.display = i === 3 ? "block" : "none";
    });

    // Scroll to slider
    sliderWrapper.scrollIntoView({
      behavior: "smooth",
      block: "center",
    });
  }, 800);
});
jQuery(document).ready(function ($) {
  var track = $(".notification-gsc-slider-track");
  var slides = track.find(".notification-gsc-slide");
  var totalSlides = slides.length;

  if (totalSlides === 0) return;

  slides.hide().first().show();

  if (totalSlides <= 1) {
    $(".notification-gsc-slider-arrows").hide();
  } else {
    $(".notification-gsc-slider-arrows").show();
  }

  // Next/Prev arrows
  $(document).on("click", ".notification-gsc-slider-btn.next", function () {
    var current = track.find(".notification-gsc-slide:visible");
    var idx = slides.index(current);
    var nextIdx = idx + 1 >= totalSlides ? 0 : idx + 1;
    current.hide();
    slides.eq(nextIdx).show();
  });

  $(document).on("click", ".notification-gsc-slider-btn.prev", function () {
    var current = track.find(".notification-gsc-slide:visible");
    var idx = slides.index(current);
    var prevIdx = idx - 1 < 0 ? totalSlides - 1 : idx - 1;
    current.hide();
    slides.eq(prevIdx).show();
  });

  function showNextSlide(currentSlide) {
    var remaining = track.find(".notification-gsc-slide");
    var currentIndex = remaining.index(currentSlide);

    currentSlide.remove();

    remaining = track.find(".notification-gsc-slide");
    totalSlides = remaining.length;

    if (totalSlides === 0) {
      $(".notification-gsc-notice-slider").hide();
      return;
    }

    if (totalSlides <= 1) {
      $(".notification-gsc-slider-arrows").hide();
    }

    var nextIndex = currentIndex >= totalSlides ? 0 : currentIndex;
    remaining.hide().eq(nextIndex).show();
  }

  // Dismiss
  $(document).on("click", ".gsc-upgrade-close, .gsc-dismiss-btn", function () {
    var key = $(this).data("key");
    var currentSlide = $(this).closest(".notification-gsc-slide");

    $.post(
      ajaxurl,
      {
        action: "gscfff_dismiss_notice",
        key: key,
        security: $("#gscff-ajax-nonce").val(),
      },
      function () {
        showNextSlide(currentSlide);
      },
    );
  });

  // Snooze
  $(document).on("click", ".gsc-btn-later", function () {
    var key = $(this).data("key");
    var currentSlide = $(this).closest(".notification-gsc-slide");

    $.post(
      ajaxurl,
      {
        action: "gscfff_snooze_notice",
        key: key,
        security: $("#gscff-ajax-nonce").val(),
      },
      function () {
        showNextSlide(currentSlide);
      },
    );
  });
});
jQuery(document).ready(function ($) {
  $(".gsff-free #pro-dismiss-header-notice").on("click", function () {
    $(".gsff-free #pro-notice-bar").slideUp(200);

    $.post(ajaxurl, {
      action: "gscfff_dismiss_header_notice",
      security: $("#gscff-ajax-nonce").val(),
    });
  });
});
jQuery(function ($) {
  function gscfffLoadFeedPage(page) {
    var data = {
      action: "gscfff_paginate_feed_list",
      paged: page,
      security: $("#gscfff-ajax-nonce-pagination").val(),
    };

    $("#gscfff-feed-table-body").css("opacity", "0.5");

    $.post(ajaxurl, data, function (res) {
      $("#gscfff-feed-table-body").css("opacity", "1");

      if (res.success) {
        $("#gscfff-feed-table-body").html(res.data.rows_html);
        $("#gscfff-pagination-wrap").html(res.data.pagination_html);
        $("#gscfff-feed-table").attr("data-page", page);
      } else {
        $("#gscfff-feed-table-body").html(
          "<tr><td colspan='3'>" +
            (res.data && res.data.error
              ? res.data.error
              : "Error loading feeds") +
            "</td></tr>",
        );
      }
    });
  }

  // Load first page on page load
  gscfffLoadFeedPage(1);
  $(document).on("click", ".gscfff-page-link", function () {
    var page = $(this).data("page");
    gscfffLoadFeedPage(page);
  });
});
jQuery(document).on("click", "#gscfff-clear-logs-btn", function (e) {
  e.preventDefault();

  jQuery
    .ajax({
      url: ajaxurl,
      type: "POST",
      data: {
        action: "gsff_clear_logs",
        security: jQuery("#gscfff-ajax-nonce").val(),
      },
    })
    .done(function (response) {
      if (response && response.success) {
        location.reload();
        return;
      }
    });
});
document.addEventListener("DOMContentLoaded", function () {
  // Check if URL has "code" parameter
  const code = new URLSearchParams(window.location.search).get("code");

  if (!code) return;

  //  possible targets
  const selectors = ["#gscfff-code"];

  let target = null;

  //  find which ID exists
  for (let sel of selectors) {
    if (document.querySelector(sel)) {
      target = sel;
      break;
    }
  }

  if (target) {
    //   set hash (URL update)
    window.location.hash = target.replace("#", "");

    //   scroll to element
    document.querySelector(target).scrollIntoView({
      behavior: "smooth",
      block: "start",
    });
  }
});
