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
    // jQuery("#gscfff-save-code").prop("disabled");
    var $btn = jQuery("#gscfff-save-code");
    $btn.addClass("common-disable").prop("disabled", true);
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
  let $deleteLoader = null;

  const $popup = $("#gscfff-confirm-delete-popup-free");
  const $confirmBtn = $("#gscfff-delete-popup-confirm-free");
  const $cancelBtn = $("#gscfff-delete-popup-cancel-free");
  const $msg = $(".feed-success-message");
  let msgTimer = null;

  function showMsg(text, type) {
    clearTimeout(msgTimer);
    $msg
      .removeClass("d-none gsc-success gsc-error")
      .addClass(type === "error" ? "gsc-error" : "gsc-success")
      .text(text);

    // Auto-hide after 3 seconds
    msgTimer = setTimeout(function () {
      $msg.addClass("d-none").text("");
    }, 3000);
  }

  // Open popup
  $(document).on("click", ".delete-feed", function (e) {
    e.preventDefault();

    deleteFeedId = $(this).data("feed-id");
    $deleteLoader = $(this).siblings(".gscfff-delete");
    $popup.removeClass("d-none");
  });

  // Cancel delete
  $cancelBtn.on("click", function () {
    deleteFeedId = null;
    $deleteLoader = null;
    $popup.addClass("d-none");
  });

  // Confirm delete
  $confirmBtn.on("click", function () {
    if (!deleteFeedId) return;

    const feedId = deleteFeedId;
    const $loader = $deleteLoader;

    $confirmBtn.prop("disabled", true);
    $cancelBtn.prop("disabled", true);
    $popup.addClass("d-none");
    $msg.addClass("d-none").text("");
    $loader.addClass("loading");

    $.post(ajaxurl, {
      action: "gscfff_delete_feed",
      feed_id: feedId,
      security: $("#gscfff-ajax-nonce").val(),
    })
      .done(function (response) {
        if (response && response.success) {
          $("#feed-" + feedId).fadeOut(200, function () {
            $(this).remove();
          });
          showMsg("Feed deleted successfully.", "success");
        } else {
          const text =
            (response && response.data && response.data.message) ||
            "Could not delete feed.";
          showMsg(text, "error");
        }
      })
      .fail(function () {
        showMsg("Request failed. Please try again.", "error");
      })
      .always(function () {
        $loader.removeClass("loading");
        $confirmBtn.prop("disabled", false);
        $cancelBtn.prop("disabled", false);
        deleteFeedId = null;
        $deleteLoader = null;
      });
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
jQuery(document).on("click", "#gscfff-clear-logs-btn", function (e) {
  e.preventDefault();

  const $btn = jQuery(this);
  const $loader = jQuery(".gscfff-clear-loader");
  const $msg = jQuery(".gsc-copy-msg.clear-msg");

  function showMsg(text, type) {
    $msg.removeClass("d-none success error").addClass(type).text(text);
  }

  // $btn.prop("disabled", true);
  $loader.addClass("loading");
  $msg.addClass("d-none").text("Logs cleared successfully.");

  jQuery
    .ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gsff_clear_logs",
        security: jQuery("#gscfff-ajax-nonce").val(),
      },
    })
    .done(function (response) {
      if (response && response.success) {
        showMsg("Logs cleared successfully.", "success");
        setTimeout(function () {
          location.reload();
        }, 1200);
        return;
      }
      const text =
        (response && response.data && response.data.message) ||
        "Could not clear logs.";
      showMsg(text, "error");
      $btn.prop("disabled", false);
    })
    .fail(function () {
      showMsg("Request failed. Please try again.", "error");
      $btn.prop("disabled", false);
    })
    .always(function () {
      $loader.removeClass("loading");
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

/*
 * GDPR & Privacy Policy tab: notice editors, live form preview and save.
 */
jQuery(function ($) {
  "use strict";

  /**
   * Wires up one notice block (editor, live preview, enable toggle) so
   * Privacy Policy and GDPR behave identically.
   *
   * The live preview target is the actual notice markup rendered inside the
   * "Form Preview" CF7 embed by gscfff_append_frontend_privacy_notice()
   * (identified by cssClass). That embed's HTML can be swapped wholesale
   * when the previewed form changes, so the node is looked up fresh on
   * every edit (and created on the fly if the notice isn't enabled/saved
   * yet) instead of being cached once at init time.
   */
  function initNoticeBlock(prefix, editorId, cssClass) {
    var $editorTextarea = $("#" + editorId);
    var $enable = $("#" + prefix + "_enable");
    if (!$editorTextarea.length) {
      return null;
    }
    function getPreviewNode() {
      if (!cssClass) {
        return $();
      }
      var $wrap = $("#gscfff_form_preview");
      var $node = $wrap.find("." + cssClass);
      if (!$node.length && $wrap.length) {
        $node = $('<div class="' + cssClass + '"></div>').appendTo($wrap);
      }
      return $node;
    }

    // The Visual tab is TinyMCE; the Code tab edits the textarea directly.
    // Read from whichever is currently active.
    function getContent() {
      if (typeof tinymce !== "undefined") {
        var ed = tinymce.get(editorId);
        if (ed && !ed.isHidden()) {
          return ed.getContent();
        }
      }
      return $editorTextarea.val();
    }

    function applyText() {
      getPreviewNode().html(getContent());
    }
    function applyEnabled() {
      var isOn = !$enable.length || $enable.is(":checked");
      getPreviewNode().toggle(isOn);
    }

    // applyAll() runs on initial setup and after every preview reload (form
    // switch, save), when the preview node is either freshly server-rendered
    // with the correct saved text or not yet touched by the user at all.
    // Calling applyText() here too would immediately overwrite that correct
    // text with whatever getContent() reads back at that exact moment --
    // often stale or empty right after a TinyMCE (re)initialization -- so
    // only visibility is synced automatically. Text stays in sync purely
    // through the real input/change listeners below, which only fire once
    // the admin actually edits the notice.
    function applyAll() {
      applyEnabled();
    }

    $editorTextarea.on("input", applyText);
    $(document).on("tinymce-editor-init", function (e, editor) {
      if (editor.id === editorId) {
        editor.on("input change keyup SetContent Undo Redo", applyText);
      }
    });

    $enable.on("change", applyEnabled);

    applyAll();

    return {
      editorId: editorId,
      enable: $enable,
      applyAll: applyAll,
      getContent: getContent,
    };
  }

  // The GDPR/Privacy notice is rendered by wpcf7_form_elements, so it ends
  // up inside .wpcf7-form -- and therefore inside the .wpcf7 box that gets a
  // fixed max-height + overflow-y:auto to keep the form preview compact.
  // That drags the notice text into the scrollable area along with the form
  // fields. Pull it out so it always renders fully visible below the form
  // preview instead of being scrolled.
  function moveNoticesOutOfPreviewScroll() {
    var $wrap = $("#gscfff_form_preview");
    if (!$wrap.length) {
      return;
    }
    $wrap
      .find(".gscfff-frontend-gdpr-notice, .gscfff-frontend-privacy-notice")
      .appendTo($wrap);
  }

  function syncSectionVisibility() {
    var $gdprToggle = $("#gscfff_gdpr_enable");
    var $privacyToggle = $("#gscfff_privacy_enable");
    var $gdprSection = $(".gdpr-section");
    var $privacySection = $(".gdpr-privacy-section");
    var $brandingToggle = $("#gscfff_branding_enable");
    var brandingOn = $brandingToggle.length && $brandingToggle.is(":checked");
    $(".gsc-branding-section").toggleClass("d-none", !brandingOn);

    var gdprOn = $gdprToggle.length && $gdprToggle.is(":checked");
    var privacyOn = $privacyToggle.length && $privacyToggle.is(":checked");

    $gdprSection.toggleClass("d-none", !gdprOn);
    $privacySection.toggleClass("d-none", !privacyOn);
  }

  // A TinyMCE editor that initializes while its container is display:none
  // (the toggle for this notice was off on page load) never renders its
  // iframe correctly -- getContent() then keeps returning an empty string
  // even though the underlying textarea has the right value, so Save
  // silently stores empty text. Re-creating the editor once its section
  // becomes visible fixes that; this is the standard WordPress pattern for
  // an editor inside a tab/accordion that starts hidden.
  function refreshHiddenEditor(editorId) {
    if (typeof tinymce === "undefined" || !editorId) {
      return;
    }
    var editor = tinymce.get(editorId);
    if (!editor || !editor.initialized) {
      return;
    }
    tinymce.execCommand("mceRemoveEditor", false, editorId);
    tinymce.execCommand("mceAddEditor", false, editorId);
  }

  $("#gscfff_gdpr_enable").on("change", function () {
    if ($(this).is(":checked")) {
      syncSectionVisibility();
      refreshHiddenEditor("gscfffgdprtext");
    } else {
      syncSectionVisibility();
    }
  });

  $("#gscfff_privacy_enable").on("change", function () {
    if ($(this).is(":checked")) {
      syncSectionVisibility();
      refreshHiddenEditor("gscfffprivacytext");
    } else {
      syncSectionVisibility();
    }
  });
  $("#gscfff_branding_enable").on("change", syncSectionVisibility);

  syncSectionVisibility();

  // Privacy Policy notice is intentionally not live-previewed here: on the
  // real front end it only ever appears on the site's designated Privacy
  // Policy page, never on this generic form preview, so injecting it here
  // would be misleading.
  moveNoticesOutOfPreviewScroll();

  var privacyBlock = initNoticeBlock("gscfff_privacy", "gscfffprivacytext");
  var gdprBlock = initNoticeBlock(
    "gscfff_gdpr",
    "gscfffgdprtext",
    "gscfff-frontend-gdpr-notice",
  );

  $("#gscfff_privacy_save").on("click", function () {
    var $btn = $(this);
    var $loader = $(".gscfff_privacy_loder");
    var $msg = $("#gscfff-privacy-popup");

    // Show loader.
    $loader.addClass("loading");

    // Keep button visible but prevent double click.
    $btn.prop("disabled", true);

    var data = {
      action: "gscfff_free_save_privacy_setting",
      nonce: $("#gscfff-privacy-setting-ajax-nonce").val(),
    };
    if ($("#gscfff_branding_enable").length) {
      data.gscfff_branding_enable = $("#gscfff_branding_enable").is(":checked")
        ? 1
        : 0;
      data.gscfff_branding_display =
        $('input[name="gscfff_branding_display"]:checked').val() || "visible";
      data.gscfff_branding_nofollow = $(
        'input[name="gscfff_branding_nofollow"]',
      ).is(":checked")
        ? 1
        : 0;
    }
    if (privacyBlock) {
      data.gscfff_privacy_enable = privacyBlock.enable.is(":checked") ? 1 : 0;

      data.gscfff_privacy_text = privacyBlock.getContent();
    }

    if (gdprBlock) {
      data.gscfff_gdpr_enable = gdprBlock.enable.is(":checked") ? 1 : 0;

      data.gscfff_gdpr_text = gdprBlock.getContent();
    }

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: data,

      success: function (response) {
        var message = "Settings saved successfully.";

        if (response && response.data && response.data.message) {
          message = response.data.message;
        }

        $msg.removeClass("d-none");
      },

      error: function (xhr) {
        var message = "Failed to save settings. Please try again.";

        if (
          xhr &&
          xhr.responseJSON &&
          xhr.responseJSON.data &&
          xhr.responseJSON.data.message
        ) {
          message = xhr.responseJSON.data.message;
        }

        $msg.removeClass("d-none gsc-success");
      },

      complete: function () {
        // Hide loader.
        $loader.removeClass("loading");

        // Enable Save button again.
        $btn.prop("disabled", false);

        // Hide message after 2.5 seconds.
        setTimeout(function () {
          $msg.addClass("d-none");
          location.reload();
        }, 2500);
      },
    });
  });
  var previewXhr = null; // declare once, outside the handler

  $("#gscfff_preview_form").on("change", function () {
    var formId = $(this).val();
    var $preview = $("#gscfff_form_preview");

    if (previewXhr) {
      previewXhr.abort();
      previewXhr = null;
    }

    if (!formId) {
      $preview.html("");
      return;
    }

    $preview.addClass("loading").html("");

    previewXhr = $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_free_preview_form",
        form_id: formId,
        nonce: $("#gscfff-privacy-setting-ajax-nonce").val(),
      },
      success: function (response) {
        if (
          response &&
          response.success &&
          response.data &&
          response.data.html
        ) {
          $preview.html(response.data.html);
        } else {
          var msg =
            response && response.data && response.data.message
              ? response.data.message
              : "Unable to load form preview.";
          $preview.text(msg);
        }

        moveNoticesOutOfPreviewScroll();

        if (typeof privacyBlock !== "undefined" && privacyBlock) {
          privacyBlock.applyAll();
        }
        if (typeof gdprBlock !== "undefined" && gdprBlock) {
          gdprBlock.applyAll();
        }
      },
      error: function (xhr, status) {
        if (status === "abort") return; // ignore our own aborts
        $preview.text("Unable to load form preview.");
      },
      complete: function () {
        $preview.removeClass("loading");
        previewXhr = null;
      },
    });
  });

  // Load the first form's preview on page load
  $("#gscfff_preview_form").trigger("change");
});

/*
 * Settings > General: "Delete Plugin Data on Uninstall" toggle.
 * Turning it on asks for confirmation; Save is only enabled after a change.
 */
jQuery(document).ready(function ($) {
  var $toggle = $("#gscfff_fluentform_uninstall_settings_free");

  if (!$toggle.length) {
    return;
  }

  function disableButton() {
    $(".uninstall-settings-save-free")
      .prop("disabled", true)
      .addClass("common-disable");
  }

  function enableButton() {
    $(".uninstall-settings-save-free")
      .prop("disabled", false)
      .removeClass("common-disable");
  }

  disableButton();

  $(document).on(
    "change",
    "#gscfff_fluentform_uninstall_settings_free",
    function () {
      if ($(this).is(":checked")) {
        $("#gscff_uninstall-free").removeClass("d-none");
      }

      enableButton();
    },
  );

  $(document).on("click", ".uninstall-cancel, .gsc-pro-close", function () {
    $("#gscff_uninstall-free").addClass("d-none");
    $("#gscfff_fluentform_uninstall_settings_free").prop("checked", false);
    disableButton();
  });

  $(document).on("click", ".uninstall-confirm", function (e) {
    e.preventDefault();
    $("#gscff_uninstall-free").addClass("d-none");
  });

  $(document).on("click", ".uninstall-settings-save-free", function (e) {
    e.preventDefault();

    saveUninstallSetting(
      $("#gscfff_fluentform_uninstall_settings_free").is(":checked")
        ? "1"
        : "0",
    );
  });

  function saveUninstallSetting(settingValue) {
    var $loader = $(".loading-uninstall-free");
    var $msg = $("#gscfff-uninstall-msg-free");

    $loader.addClass("loading");

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_save_uninstall_settings_ajax_free",
        uninstall_setting: settingValue,
        security: $("#gscfff-fluentform-setting-ajax-nonce").val(),
      },
      success: function (response) {
        if (response && response.success) {
          $msg.stop(true, true).show().removeClass("d-none");

          setTimeout(function () {
            $msg.fadeOut();
          }, 2000);

          disableButton();
        }
      },
      complete: function () {
        $loader.removeClass("loading");
      },
    });
  }
});
