jQuery(document).ready(function (jQuery) {
  /**
   * Hide empty addon sections and mark them with a CSS class on page load.
   */

  jQuery(".gsheetconnector-addons-list").each(function () {
    if (jQuery(this).html().trim().length === 0) {
      jQuery(this).addClass("blank_div");
      jQuery(this).prev("div").hide();
    }
  });

  /**
   * Handle plugin install button click via AJAX.
   *
   * - Shows loading spinner
   * - Sends plugin slug and download URL to server
   * - On success, hides install button and shows activate button
   * - On error or failure, resets button state
   */

  jQuery(".gscfff-install-plugin-btn").on("click", function () {
    var button = jQuery(this);
    var pluginSlug = button.data("plugin");
    var downloadUrl = button.data("download");
    var loaderSpan = button
      .closest(".button-bar")
      .find(".loading-sign-install");

    loaderSpan.addClass("loading");
    button.prop("disabled", true);

    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_install_plugin",
        plugin_slug: pluginSlug,
        download_url: downloadUrl,
        security: jQuery("#gscfff-ajax-nonce").val(),
      },

      success: function (response) {
        loaderSpan.removeClass("loading");

        if (response.success) {
          button.hide();

          button
            .closest(".button-bar")
            .find(".gscfff-activate-plugin-btn")
            .show();
        } else {
          // ❌ Permission or other error → open popup
          jQuery(".popup-actions-active-msg-free").text(
            response.data.message ||
              "You do not have permission to install this plugin.",
          );

          jQuery("#gscfff-confirm-active-popup-free").removeClass("d-none");

          button.prop("disabled", false);
        }
      },

      error: function () {
        loaderSpan.removeClass("loading");

        jQuery(".popup-actions-active-msg-free").text(
          "Something went wrong. Please try again.",
        );

        jQuery("#gscfff-confirm-active-popup-free").removeClass("d-none");

        button.prop("disabled", false);
      },
    });
  });

  /**
   * Handle plugin activation button click via AJAX.
   *
   * - Shows loading spinner
   * - Sends plugin slug to server for activation
   * - On success, updates button to "Activated" and reloads page
   * - On error or failure, resets button and removes loading state
   */

  jQuery(document).on("click", ".gscfff-activate-plugin-btn", function () {
    var button = jQuery(this);
    var pluginSlug = button.data("plugin");
    var loaderSpan = button.siblings(".loading-sign-active");

    loaderSpan.addClass("loading");
    button.prop("disabled", true);

    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_activate_plugin",
        plugin_slug: pluginSlug,
        security: jQuery("#gscfff-ajax-nonce").val(),
      },

      success: function (response) {
        loaderSpan.removeClass("loading");

        if (response.success) {
          // ✅ Success → reload only
          location.reload();
        } else {
          // ❌ Permission denied → open popup
          jQuery(".popup-actions-active-msg-free").text(
            response.data.message ||
              "You do not have permission to activate this plugin.",
          );

          jQuery("#gscfff-confirm-active-popup-free").removeClass("d-none");

          button.prop("disabled", false);
        }
      },

      error: function () {
        loaderSpan.removeClass("loading");

        jQuery(".popup-actions-active-msg-free").text(
          "Something went wrong. Please try again.",
        );

        jQuery("#gscfff-confirm-active-popup-free").removeClass("d-none");

        button.prop("disabled", false);
      },
    });
  });

  /**
   * Handle plugin deactivation button click via AJAX.
   *
   * - Sends plugin slug to server for deactivation
   * - On success, shows alert and reloads the page
   * - On error, shows AJAX error alert
   */

  let selectedPluginSlug = "";
  let $selectedDeactivateBtn = null;
  let deactivating = false;

  // Open popup on deactivate click
  jQuery(".gscfff-deactivate-plugin").on("click", function (e) {
    selectedPluginSlug = jQuery(this).data("plugin");
    $selectedDeactivateBtn = jQuery(this);
    jQuery("#gscfff-confirm-dective-popup-free").removeClass("d-none");
  });
  // Cancel button
  jQuery("#gscfff-dective-popup-cancel-free").on("click", function () {
    jQuery("#gscfff-confirm-dective-popup-free").addClass("d-none");
    selectedPluginSlug = "";
    $selectedDeactivateBtn = null;
  });
  // Confirm deactivate
  jQuery("#gscfff-deactive-popup-confirm-free").on("click", function () {
    jQuery("#gscfff-confirm-dective-popup-free").addClass("d-none");

    if (!selectedPluginSlug) return;

    // Prevent duplicate requests
    if (deactivating) return;
    deactivating = true;

    // Show the loader next to the clicked plugin and disable its button
    var $loader = $selectedDeactivateBtn
      ? $selectedDeactivateBtn.siblings(".loading-sign-deactive")
      : jQuery();
    $loader.addClass("loading");
    if ($selectedDeactivateBtn) {
      $selectedDeactivateBtn
        .addClass("common-disable")
        .css("pointer-events", "none");
    }

    jQuery.ajax({
      url: ajaxurl,
      type: "POST",
      dataType: "json",
      data: {
        action: "gscfff_deactivate_plugin",
        plugin_slug: selectedPluginSlug,
        security: jQuery("#gscfff-ajax-nonce").val(),
      },
      success: function (response) {
        if (response.success) {
          // Keep the loader visible while the page reloads
          location.reload();
        } else {
          // Failed: hide loader, re-enable button
          $loader.removeClass("loading");
          if ($selectedDeactivateBtn) {
            $selectedDeactivateBtn
              .removeClass("common-disable")
              .css("pointer-events", "");
          }
        }
      },
      error: function () {
        // Error: hide loader, re-enable button
        $loader.removeClass("loading");
        if ($selectedDeactivateBtn) {
          $selectedDeactivateBtn
            .removeClass("common-disable")
            .css("pointer-events", "");
        }
      },
      complete: function () {
        deactivating = false;
      },
    });
  });
  // filter
  document.querySelectorAll(".market-tab").forEach((tab) => {
    tab.addEventListener("click", function () {
      let filter = this.dataset.filter;

      document
        .querySelectorAll(".market-tab")
        .forEach((t) => t.classList.remove("active"));

      this.classList.add("active");

      document.querySelectorAll(".gsc-market-item").forEach((card) => {
        if (filter === "all") {
          card.style.display = "block";
        } else {
          card.style.display = card.classList.contains(filter)
            ? "block"
            : "none";
        }
      });
    });
  });
});
jQuery(document).ready(function ($) {
  $(".gscff-pro-counter").each(function () {
    let $this = $(this);
    let countTo = parseFloat($this.attr("data-count"));

    $({ countNum: 0 }).animate(
      {
        countNum: countTo,
      },
      {
        duration: 2500,
        easing: "swing",

        step: function () {
          if (countTo % 1 !== 0) {
            $this.text(this.countNum.toFixed(1));
          } else {
            $this.text(Math.floor(this.countNum));
          }
        },

        complete: function () {
          if (countTo % 1 !== 0) {
            $this.text(countTo.toFixed(1));
          } else {
            $this.text(countTo);
          }
        },
      },
    );
  });
});
