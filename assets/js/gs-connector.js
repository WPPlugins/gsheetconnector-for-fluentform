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
    jQuery(".feed-success-message").hide().html("");
    jQuery(".feed-error-message").hide().html("");

    if (feed_name !== "" && gscfff_fluentforms !== "") {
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
          jQuery(".gscfff-fetch-load").removeClass("loading");

          if (response.success) {
            jQuery(".feed-success-message").html(response.data).fadeIn(200);
            jQuery(".feedName").val("");
            jQuery(".gsc-fluentforms").val("");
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

    msgTimer = setTimeout(function () {
      $msg.addClass("d-none").text("");
    }, 3000);
  }

  $(document).on("click", ".delete-feed", function (e) {
    e.preventDefault();

    deleteFeedId = $(this).data("feed-id");
    $deleteLoader = $(this).siblings(".gscfff-delete");
    $popup.removeClass("d-none");
  });

  $cancelBtn.on("click", function () {
    deleteFeedId = null;
    $deleteLoader = null;
    $popup.addClass("d-none");
  });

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
  $("#close-feed").hide();
  $(".gsc-fluent-feed").hide();

  $(document).on("click", "#add-new-feed", function () {
    $(".gsc-fluent-feed").show();
    $("#add-new-feed").hide();
    $("#close-feed").show();
  });

  $(document).on("click", "#close-feed", function (event) {
    event.preventDefault();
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
    jQuery(".gscfff-system-error-logs").toggle();
  });

  jQuery(document).on("click", ".gscfff-logs", function () {
    jQuery(".gscfff-logs").text("Close").addClass("closefluentformgscView");
    jQuery("button.gscfff-logs").removeClass("gscfff-logs");
    jQuery(".gscfff-system-error-logs").toggle();
  });
});

jQuery(document).ready(function ($) {
  $(".gsc-fluentform-sub-btn").on("click", function () {
    let isValid = true;

    let feedName = $("#feed_name").val().trim();
    if (feedName === "") {
      $("#feed_name").next(".input-msg").removeClass("d-none");
      isValid = false;
    } else {
      $("#feed_name").next(".input-msg").addClass("d-none");
    }

    let selectedForm = $("#gsc-fluentform_form_select").val();
    if (selectedForm === "") {
      $("#gsc-fluentform_form_select").next(".input-msg").removeClass("d-none");
      isValid = false;
    } else {
      $("#gsc-fluentform_form_select").next(".input-msg").addClass("d-none");
    }

    if (!isValid) {
      return false;
    }
  });
});

jQuery(document).ready(function ($) {
  const $popup = $("#gscfff-feed-not-connected-popup");

  $(document).on("change", ".gscfff-feed-status", function () {
    const $toggle = $(this);
    const isChecked = this.checked;

    if (isChecked && $toggle.attr("data-sheet-connected") !== "1") {
      $toggle.prop("checked", false);
      $("#gscfff-connect-feed-link").attr(
        "href",
        $toggle.attr("data-feed-url"),
      );
      $popup.removeClass("d-none");
      return;
    }

    function revert(message) {
      $toggle.prop("checked", !isChecked);
      window.alert(message || "Unable to update feed status.");
    }

    $toggle.prop("disabled", true);

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_toggle_feed_status",
        feed_id: $toggle.data("feed-id"),
        status: isChecked ? 1 : 0,
        security: $("#gscfff-ajax-nonce").val(),
      },
    })
      .done(function (response) {
        if (!response || !response.success) {
          revert(response && response.data);
        }
      })
      .fail(function () {
        revert();
      })
      .always(function () {
        $toggle.prop("disabled", false);
      });
  });

  $(document).on("click", ".gscfff-feed-not-connected-close", function () {
    $popup.addClass("d-none");
  });
  $popup.on("click", function (e) {
    if (e.target === this) {
      $popup.addClass("d-none");
    }
  });
  $(document).on("keydown", function (e) {
    if (e.key === "Escape") {
      $popup.addClass("d-none");
    }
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

  toggleSaveButton();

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

  $(document).on("click", ".gscfff-popup-close-pro", function () {
    $("#gscfff-confirm-manual-popup-pro").addClass("d-none");
    $("#gscfff_fluentform_auth_method").val("0").trigger("change");
  });

  $(document).on("click", "#gscfff-confirm-manual-popup-pro", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
      $("#gscfff_fluentform_auth_method").val("0").trigger("change");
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

  $(document).on("click", ".gscfff-popup-service-close-pro", function () {
    $("#gscfff-confirm-service-popup-pro").addClass("d-none");
    $("#gscfff_fluentform_auth_method").val("0").trigger("change");
  });

  $(document).on("click", "#gscfff-confirm-service-popup-pro", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
      $("#gscfff_fluentform_auth_method").val("0").trigger("change");
    }
  });
});

jQuery(document).ready(function ($) {
  $(document).on("click", "#deactivate-log", function (e) {
    e.preventDefault();

    $("#gscfff-confirm-deactive-popup-free").removeClass("d-none");
  });

  $(document).on("click", "#gscfff-deactive-popup-free-cancel", function () {
    $("#gscfff-confirm-deactive-popup-free").addClass("d-none");
  });

  $(document).on("click", "#gscfff-confirm-deactive-popup-free", function (e) {
    if ($(e.target).is(this)) {
      $(this).addClass("d-none");
    }
  });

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
        return false;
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

    slides.forEach(function (slide, i) {
      slide.style.display = i === 3 ? "block" : "none";
    });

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
  const code = new URLSearchParams(window.location.search).get("code");

  if (!code) return;
  const selectors = ["#gscfff-code"];
  let target = null;
  for (let sel of selectors) {
    if (document.querySelector(sel)) {
      target = sel;
      break;
    }
  }

  if (target) {
    window.location.hash = target.replace("#", "");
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
    $loader.addClass("loading");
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
        $loader.removeClass("loading");
        $btn.prop("disabled", false);
        setTimeout(function () {
          $msg.addClass("d-none");
          location.reload();
        }, 2500);
      },
    });
  });
  var previewXhr = null;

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
        if (status === "abort") return;
        $preview.text("Unable to load form preview.");
      },
      complete: function () {
        $preview.removeClass("loading");
        previewXhr = null;
      },
    });
  });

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

/**
 * Feed Import / Export.
 *
 * @since 1.1.5
 */

jQuery(document).ready(function ($) {
  const $popup = $("#gscfff-import-popup");
  const $form = $("#gscfff-import-form");
  const $error = $("#gscfff-import-error");
  const $submit = $("#gscfff-import-submit");
  const $filename = $("#gscfff-import-filename");
  let messageTimer = null;

  function showListMessage(type, text) {
    const $msg = $(
      type === "error" ? ".feed-error-message" : ".feed-success-message",
    ).first();

    clearTimeout(messageTimer);
    $(".feed-error-message, .feed-success-message").addClass("d-none").text("");
    $msg.removeClass("d-none").text(text);

    messageTimer = setTimeout(function () {
      $msg.addClass("d-none").text("");
    }, 6000);
  }

  function closePopup() {
    if ($form.length) {
      $form[0].reset();
    }
    $filename.text($filename.data("default"));
    $error.addClass("d-none").text("");
    $popup.addClass("d-none");
  }

  $(document).on("click", "#gscfff-open-import", function () {
    $popup.removeClass("d-none");
  });

  $(document).on("click", "#gscfff-import-cancel", closePopup);
  $popup.on("click", function (e) {
    if (e.target === this) {
      closePopup();
    }
  });
  $(document).on("keydown", function (e) {
    if (e.key === "Escape" && $popup.length && !$popup.hasClass("d-none")) {
      closePopup();
    }
  });

  $("#gscfff_import_file").on("change", function () {
    $filename.text(
      this.files.length ? this.files[0].name : $filename.data("default"),
    );
  });

  $form.on("submit", function (e) {
    e.preventDefault();

    const failure = $form.data("error");

    if (
      !$form.find("[name='gscfff_target_form']").val() ||
      !$("#gscfff_import_file")[0].files.length
    ) {
      $error.removeClass("d-none").text($form.data("missing"));
      return;
    }

    $error.addClass("d-none").text("");
    $submit.prop("disabled", true);

    $.ajax({
      url: ajaxurl,
      type: "POST",
      data: new FormData($form[0]),
      processData: false,
      contentType: false,
      dataType: "json",
    })
      .done(function (response) {
        const message =
          response && typeof response.data === "string"
            ? response.data
            : failure;

        closePopup();

        if (response && response.success) {
          showListMessage("success", message);
          setTimeout(function () {
            window.location.reload();
          }, 2500);
          return;
        }
        showListMessage("error", message);
      })
      .fail(function (xhr) {
        const response = xhr.responseJSON;
        closePopup();
        showListMessage(
          "error",
          response && typeof response.data === "string"
            ? response.data
            : failure,
        );
      })
      .always(function () {
        $submit.prop("disabled", false);
      });
  });

  $(document).on("click", ".gscfff-export-feed", function (e) {
    e.preventDefault();

    const failure = $(this).data("error");

    fetch(this.href, { credentials: "same-origin" })
      .then(function (response) {
        const type = response.headers.get("Content-Type") || "";

        if (!response.ok || !/application\/json/i.test(type)) {
          throw new Error(failure);
        }

        const disposition = response.headers.get("Content-Disposition") || "";
        const match = disposition.match(/filename="?([^";]+)"?/i);

        return response.blob().then(function (file) {
          const url = window.URL.createObjectURL(file);
          const link = document.createElement("a");
          link.href = url;
          link.download = match ? match[1] : "feed-export.json";
          document.body.appendChild(link);
          link.click();
          link.remove();
          setTimeout(function () {
            window.URL.revokeObjectURL(url);
          }, 1000);
        });
      })
      .catch(function () {
        showListMessage("error", failure);
      });
  });
});

/**
 * Toggle visibility of the add-feed form and buttons on click.
 *
 * @since 1.0.0
 */

jQuery(document).ready(function () {
  jQuery("#close-webhook-feed").hide();
  jQuery(".gscfff-webhook-create").hide();
  jQuery(document).on("click", "#add-new-webhook", function () {
    if (String(jQuery(this).attr("data-limit-reached")) === "1") {
      jQuery(".gsc-webhook-list__limit-popup").removeClass("d-none");
      return;
    }
    jQuery(".gscfff-webhook-create").show();
    jQuery("#add-new-webhook").hide();
    jQuery("#close-webhook-feed").show();
  });

  jQuery(document).on("click", ".gsc-webhook-list__limit-close", function () {
    jQuery(".gsc-webhook-list__limit-popup").addClass("d-none");
  });

  jQuery(document).on(
    "click",
    ".gsc-webhook-list__limit-popup",
    function (event) {
      if (event.target === this) {
        jQuery(this).addClass("d-none");
      }
    },
  );

  jQuery(document).on("keydown", function (event) {
    if ("Escape" === event.key) {
      jQuery(".gsc-webhook-list__limit-popup").addClass("d-none");
    }
  });

  jQuery(document).on("click", "#close-webhook-feed", function (event) {
    event.preventDefault();
    jQuery("#add-new-webhook").show();
    jQuery("#close-webhook-feed").hide();
    jQuery(".gscfff-webhook-create").hide();
  });
});

jQuery(document).on("click", ".gscfff-webhook-btn", function (e) {
  e.preventDefault();
  var $name = jQuery(".webhookname");
  var $form = jQuery(".gsc_webhook_form_ids");
  var webhook_name = $name.val().trim();
  var form_id = $form.val();

  jQuery(".webhook-success-message").hide().html("");
  jQuery(".webhook-error-message").hide().html("");

  $name.siblings(".input-msg").toggleClass("d-none", webhook_name !== "");
  $form.siblings(".input-msg").toggleClass("d-none", form_id !== "");

  if (webhook_name !== "" && form_id !== "") {
    jQuery(".gscfff-webhook-create-load").addClass("loading");

    jQuery.post(
      ajaxurl,
      {
        action: "gscfff_save_webhook",
        security: jQuery("#gscfff-webhook-nonce").val(),
        webhook_name: webhook_name,
        form_id: form_id,
      },
      function (response) {
        jQuery(".gscfff-webhook-create-load").removeClass("loading");

        if (response.success) {
          jQuery(".webhook-success-message")
            .text(response.data.message)
            .fadeIn(200);

          jQuery(".webhookname").val("");
          jQuery(".gsc_webhook_form_ids").val("");

          setTimeout(function () {
            location.reload();
          }, 1000);
        } else {
          jQuery(".webhook-error-message").html(response.data).fadeIn(200);

          setTimeout(function () {
            jQuery(".webhook-error-message").fadeOut(300);
          }, 2000);
        }
      },
      "json",
    );
  }
});

// Clear a field's error as soon as it has a value.
jQuery(document).on(
  "input change",
  ".webhookname, .gsc_webhook_form_ids",
  function () {
    if (jQuery(this).val().trim() !== "") {
      jQuery(this).siblings(".input-msg").addClass("d-none");
    }
  },
);

/* Webhook editor: field mapping rows, test data and save. */
jQuery(function ($) {
  $(document).on("change", "#gsc-webhook-form", function () {
    var data = ($(this).data("forms") || {})[$(this).val()];
    var $form = $(this).closest("form");
    var $rows = $form.find(".gsc-webhook-editor__mapping-rows");
    var template = document.getElementById("gsc-webhook-editor__row-template");

    if (!data || !template) {
      return;
    }

    var fieldSelect = template.content.querySelector(
      ".gsc-webhook-editor__field-select",
    );
    $(fieldSelect).children().not(":first").remove();
    var container = fieldSelect;
    var openGroup = "";
    data.fields.forEach(function (field) {
      var group = field.group || "";

      if (group !== openGroup) {
        container = fieldSelect;
        if (group) {
          container = document.createElement("optgroup");
          container.label = group;
          fieldSelect.appendChild(container);
        }
        openGroup = group;
      }
      container.appendChild(new Option(field.label, field.id));
    });

    $rows.empty();
    $.each(data.mapping, function (index, row) {
      var $row = $(template.innerHTML.trim().replace(/__index__/g, index));

      $row.find(".gsc-webhook-editor__field-select").val(row.field_id);
      $row.find('input[name$="[field_id]"]').val(row.field_id);
      $row.find('input[name$="[key]"]').val(row.key);
      $rows.append($row);
    });
    $rows.attr("data-next-index", data.mapping.length);

    $form
      .find(".gsc-webhook-editor__ajax-message")
      .removeClass("gsc-success gsc-error")
      .empty();
  });

  $(document).on("submit", ".gsc-webhook-editor__card", function (e) {
    e.preventDefault();
  });

  function syncWebhookEnableState($form) {
    var $toggle = $form.find('input[name="enabled"]');
    var $label = $toggle.closest(".gsc-webhook-editor__enable");
    var ready =
      $.trim($form.find('[name="feed_name"]').val()) !== "" &&
      $.trim($form.find('[name="webhook_url"]').val()) !== "";

    if (!ready) {
      $toggle.prop("checked", false);
    }

    $toggle.prop("disabled", !ready);
    $label.toggleClass("is-locked", !ready);
    $label.attr("title", ready ? "" : $label.data("locked-title") || "");
    syncWebhookTestButton($form);
  }

  function syncWebhookTestButton($form) {
    var isOn = $form.find('input[name="enabled"]').is(":checked");

    $form.find(".gsc-webhook-editor__test").prop("disabled", !isOn);
  }

  $(document).on(
    "change",
    '.gsc-webhook-editor__card input[name="enabled"]',
    function () {
      syncWebhookTestButton($(this).closest("form"));
    },
  );

  $(document).on(
    "input change",
    '.gsc-webhook-editor__card [name="feed_name"], .gsc-webhook-editor__card [name="webhook_url"]',
    function () {
      if ($.trim($(this).val()) !== "") {
        $(this).siblings(".input-msg").addClass("d-none");
      }
      syncWebhookEnableState($(this).closest("form"));
    },
  );

  $(".gsc-webhook-editor__card").each(function () {
    syncWebhookEnableState($(this));
  });

  function sendWebhookForm($button, action) {
    var $form = $button.closest("form");
    var $message = $form.find(".gsc-webhook-editor__ajax-message");
    var $buttons = $form.find("button.gsc-webhook-editor__button");
    var originalLabel = $button.text();
    var data = $form.serializeArray();
    var $empty = $();

    $form.find('[name="feed_name"], [name="webhook_url"]').each(function () {
      var isEmpty = $.trim($(this).val()) === "";
      $(this).siblings(".input-msg").toggleClass("d-none", !isEmpty);
      if (isEmpty) {
        $empty = $empty.add(this);
      }
    });

    if ($empty.length) {
      clearTimeout($message.data("hideTimer"));
      $message.removeClass("gsc-success gsc-error").empty();
      $empty[0].focus({ preventScroll: true });
      $("html, body")
        .stop()
        .animate(
          {
            scrollTop: Math.max(
              0,
              $empty.first().closest(".gsc-webhook-editor__field").offset()
                .top - 80,
            ),
          },
          400,
        );
      return;
    }

    jQuery(".gscfff-webhook-editor-load").addClass("loading");

    data.push({ name: "action", value: action });
    data.push({
      name: "security",
      value: $form.find('[name="gsc_webhook_nonce"]').val(),
    });

    function showMessage(isSuccess, response) {
      var message =
        response && response.data && response.data.message
          ? response.data.message
          : $form.data("error");

      $message.addClass(isSuccess ? "gsc-success" : "gsc-error").text(message);

      jQuery(".gscfff-webhook-editor-load").removeClass("loading");
      if (isSuccess) {
        $message.data(
          "hideTimer",
          setTimeout(function () {
            $message.removeClass("gsc-success gsc-error").empty();
          }, 3000),
        );
      }
    }

    clearTimeout($message.data("hideTimer"));
    $message.removeClass("gsc-success gsc-error").empty();
    $buttons.prop("disabled", true);
    $button.text($button.data("busy-label"));

    $.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: data,
    })
      .done(function (response) {
        showMessage(!!(response && response.success), response);
      })
      .fail(function (xhr) {
        showMessage(false, xhr.responseJSON);
      })
      .always(function () {
        $buttons.prop("disabled", false);
        $button.text(originalLabel);
        syncWebhookTestButton($form);
      });
  }

  $(document).on("click", ".gs-edit-webhook", function () {
    sendWebhookForm($(this), "gscfff_update_webhook");
  });

  $(document).on("click", ".gsc-webhook-editor__test", function () {
    sendWebhookForm($(this), "gscfff_test_webhook");
  });
});

/* Webhook listing: full URL tooltip. Appended to <body> so the scrolling table wrapper cannot clip it. */
jQuery(function ($) {
  var $tip = null;

  function hideTip() {
    if ($tip) {
      $tip.remove();
      $tip = null;
    }
  }

  $(document)
    .on("mouseenter", ".gsc-webhook-list__url[data-full-url]", function () {
      var $cell = $(this);
      hideTip();
      $tip = $('<div class="gsc-webhook-list__tooltip" role="tooltip"></div>')
        .text($cell.attr("data-full-url"))
        .appendTo("body");

      var rect = this.getBoundingClientRect();
      var tipWidth = $tip.outerWidth();
      var tipHeight = $tip.outerHeight();
      var left = Math.max(
        8,
        Math.min(rect.left, $(window).width() - tipWidth - 8),
      );

      var style = window.getComputedStyle(this);
      var textTop = rect.top + (parseFloat(style.paddingTop) || 0);
      var textBottom = rect.bottom - (parseFloat(style.paddingBottom) || 0);
      var top = textTop - tipHeight - 4;
      if (top < 8) {
        top = textBottom + 4;
      }
      $tip.css({ left: left, top: top });
    })
    .on("mouseleave", ".gsc-webhook-list__url[data-full-url]", hideTip);

  $(window).on("scroll resize", hideTip);
  $(document).on("scroll", ".gsc-webhook-list__table-wrap", hideTip);
  $(".gsc-webhook-list__table-wrap").on("scroll", hideTip);
});

/* Webhook listing: enable/disable and delete. */
jQuery(function ($) {
  function showWebhookError($list, response) {
    var message =
      response && response.data && response.data.message
        ? response.data.message
        : $list.data("error");

    $list
      .find(".gsc-webhook-list__message")
      .addClass("notice notice-error")
      .text(message);
  }

  function setWebhookStatus($toggle, isEnabled) {
    $toggle.prop("checked", isEnabled);
  }

  $(document).on("change", ".gsc-webhook-list__toggle", function () {
    var $toggle = $(this);
    var $list = $toggle.closest(".gsc-webhook-list");
    var isEnabled = $toggle.is(":checked");

    $list
      .find(".gsc-webhook-list__message")
      .removeClass("notice notice-error")
      .empty();
    $toggle.prop("disabled", true);

    $.post(
      ajaxurl,
      {
        action: "gscfff_toggle_webhook",
        security: $list.data("nonce"),
        webhook_id: $toggle.data("webhook-id"),
        enabled: isEnabled ? 1 : 0,
      },
      null,
      "json",
    )
      .done(function (response) {
        if (response && response.success) {
          setWebhookStatus($toggle, isEnabled);
        } else {
          setWebhookStatus($toggle, !isEnabled);
          showWebhookError($list, response);
        }
      })
      .fail(function (xhr) {
        setWebhookStatus($toggle, !isEnabled);
        showWebhookError($list, xhr.responseJSON);
      })
      .always(function () {
        $toggle.prop("disabled", false);
      });
  });

  function closeDeletePopup($list) {
    $list.find(".gsc-webhook-list__popup").addClass("d-none");
    $list.find(".gsc-webhook-list__popup-confirm").prop("disabled", false);
  }

  /* Open the confirmation popup for the clicked webhook. */
  $(document).on("click", ".gsc-webhook-list__button--delete", function () {
    var $button = $(this);
    var $popup = $button
      .closest(".gsc-webhook-list")
      .find(".gsc-webhook-list__popup");

    $popup.data("webhook-id", $button.data("webhook-id")).removeClass("d-none");
    $popup.find(".gsc-webhook-list__popup-cancel").trigger("focus");
  });

  $(document).on("click", ".gsc-webhook-list__popup-cancel", function () {
    closeDeletePopup($(this).closest(".gsc-webhook-list"));
  });

  $(document).on("keydown", function (e) {
    if ("Escape" === e.key) {
      closeDeletePopup($(".gsc-webhook-list"));
    }
  });

  $(document).on("click", ".gsc-webhook-list__popup-confirm", function () {
    var $confirm = $(this);
    var $list = $confirm.closest(".gsc-webhook-list");
    var webhookId = $list.find(".gsc-webhook-list__popup").data("webhook-id");

    /* Show the loader only on the row of the webhook being deleted. */
    var $loader = $list
      .find(".gsc-webhook-list__button--delete")
      .filter(function () {
        return String($(this).data("webhook-id")) === String(webhookId);
      })
      .closest(".gsc-webhook-list__actions")
      .find(".gscfff-loading-webhook");

    /* Close the popup right away; the id is already captured above. */
    closeDeletePopup($list);
    $loader.addClass("loading");

    $.post(
      ajaxurl,
      {
        action: "gscfff_delete_webhook",
        security: $list.data("nonce"),
        webhook_id: webhookId,
      },
      null,
      "json",
    )
      .done(function (response) {
        if (response && response.success) {
          $loader.removeClass("loading");
          /* .webhook-success-message lives in the hidden create form, so use the list's own message area. */
          $list
            .find(".gsc-webhook-list__message")
            .removeClass("notice notice-error")
            .addClass("gsc-msg gsc-success fw-400 text-dark text-center")
            .text(
              $list.data("deleted") || "Webhook Feed deleted successfully.",
            );
          /* Give the user time to read the message before reloading. */
          setTimeout(function () {
            window.location.reload();
          }, 1500);
          return;
        }
        $loader.removeClass("loading");
        showWebhookError($list, response);
      })
      .fail(function (xhr) {
        $loader.removeClass("loading");
        showWebhookError($list, xhr.responseJSON);
      });
  });
});

/** Styled dropdown for "Choose Google API Setting" on the Integration tab. */
jQuery(document).ready(function ($) {
  const $select = $("#gscfff_fluentform_auth_method");
  if (!$select.length) {
    return;
  }

  const $wrapper = $('<div class="auto-select"></div>');
  const $display = $('<div class="auto-select-display"></div>');
  const $options = $('<div class="auto-select-options"></div>');

  $select.find("option").each(function (index) {
    $('<div class="auto-select-option"></div>')
      .text($.trim($(this).text()))
      .on("click", function () {
        $options.hide();
        $select.prop("selectedIndex", index).trigger("change");
      })
      .appendTo($options);
  });

  $select.before($wrapper).hide();
  $wrapper.append($display, $options, $select);

  // Keep the visible text in step with the real select.
  function sync() {
    $display.text($.trim($select.find("option:selected").text()));
  }
  $select.on("change", sync);
  sync();

  $display.on("click", function () {
    $options.toggle();
  });
  $(document).on("click", function (e) {
    if (!$wrapper[0].contains(e.target)) {
      $options.hide();
    }
  });
});
