/**
 * Copies formatted system information text from the .info-container element to clipboard.
 * It extracts all <h3> headings and <td> values inside .info-content, formats them,
 * and shows a temporary success message upon successful copy.
 */
jQuery(document).ready(function ($) {
  function copySystemInfo() {
    const systemInfoContainer = document.querySelector(".system-statuswc");
    if (!systemInfoContainer) return;

    let systemInfoText = "";

    // દરેક section (button + table) loop karo
    const sections = systemInfoContainer.querySelectorAll(".info-button");

    sections.forEach(function (btn) {
      // Section heading (button text, arrow icon વગર)
      const heading = btn.cloneNode(true);
      const arrow = heading.querySelector(".dashicons");
      if (arrow) arrow.remove();
      systemInfoText += "\n### " + heading.innerText.trim() + " ###\n";

      // Next sibling div (info-content)
      const contentDiv = btn.closest("div").nextElementSibling;
      if (!contentDiv) return;

      const rows = contentDiv.querySelectorAll("tr");
      rows.forEach(function (row) {
        const cells = row.querySelectorAll("td");
        if (cells.length >= 2) {
          const label = cells[0].innerText.trim();
          const value = cells[1].innerText.trim();
          systemInfoText += label + ": " + value + "\n";
        }
      });
    });

    systemInfoText = systemInfoText.trim();

    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(systemInfoText).then(showSuccessMsg);
    } else {
      const textarea = document.createElement("textarea");
      textarea.value = systemInfoText;
      textarea.style.position = "fixed";
      textarea.style.opacity = "0";
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand("copy");
      document.body.removeChild(textarea);
      showSuccessMsg();
    }
  }

  function showSuccessMsg() {
    $(".gsc-copy-msg").remove();

    const msgDiv = document.createElement("div");
    msgDiv.className = "gsc-copy-msg";
    msgDiv.innerText = "Copied successfully!";
    $("#copy-system-info-free").after(msgDiv);

    setTimeout(function () {
      $(msgDiv).fadeOut(300, function () {
        $(this).remove();
      });
    }, 3000);
  }

  $(document).on("click", "#copy-system-info-free", function () {
    copySystemInfo();
  });
  //  Ensure first section open on page load
  $("#info-container").show();

  function accordionToggle(button, container) {
    $(button).on("click", function () {
      if ($(container).is(":visible")) {
        // second click → close same section
        $(container).slideUp();
      } else {
        // open clicked, close others
        $(".info-content").slideUp();
        $(container).slideDown();
      }
    });
  }

  accordionToggle("#show-info-button", "#info-container");
  accordionToggle("#show-wordpress-info-button", "#wordpress-info-container");
  accordionToggle("#show-Drop-info-button", "#Drop-info-container");
  accordionToggle("#show-active-info-button", "#active-info-container");
  accordionToggle("#show-netplug-info-button", "#netplug-info-container");
  accordionToggle("#show-acplug-info-button", "#acplug-info-container");
  accordionToggle("#show-server-info-button", "#server-info-container");
  accordionToggle("#show-database-info-button", "#database-info-container");
  accordionToggle("#show-wrcons-info-button", "#wrcons-info-container");
  accordionToggle("#show-ftps-info-button", "#ftps-info-container");
});
/**
 * Adds event listener to the copy button to trigger error log copying
 * once the DOM content is fully loaded.
 */

document.addEventListener("DOMContentLoaded", function () {
  /**
   * Copies the content of the error log textarea to the clipboard
   * and shows a temporary "Copied" confirmation message.
   */

  function copyErrorLog() {
    // Select the textarea containing the error log
    var textarea = document.querySelector(".errorlog");

    // Select the message div (button na niche no div)
    var copyMessage = document.querySelector(".gsc-copy-msg");

    if (textarea && copyMessage) {
      textarea.select();

      try {
        // Copy text
        document.execCommand("copy");

        // Show message
        copyMessage.classList.remove("d-none");

        // Hide message after 3 seconds
        setTimeout(function () {
          copyMessage.classList.add("d-none");
        }, 3000);
      } catch (err) {
        console.error("Unable to copy error log:", err);
      }

      textarea.blur();
    }
  }

  var copyButton = document.querySelector(".copy");

  if (copyButton) {
    copyButton.addEventListener("click", function (event) {
      event.preventDefault();
      copyErrorLog();
    });
  }
});
jQuery(document).ready(function ($) {
  $("#gscfff-copy-logs-info").on("click", function (e) {
    e.preventDefault();

    var rows = $("table tbody tr");
    var copyText = "";

    if (!rows.length) {
      alert("No error logs found.");
      return;
    }

    rows.each(function () {
      var cols = $(this).find("td");

      if (cols.length >= 4) {
        copyText += $(cols[0]).text().trim() + "\n"; // Date
        copyText += $(cols[1]).text().trim() + "\n"; // Type
        copyText += $(cols[2]).text().trim() + "\n"; // Message
        copyText += $(cols[3]).text().trim() + "\n"; // File
        copyText += "----------------------------------------\n\n";
      }
    });

    // Temporary textarea copy
    var tempTextarea = $("<textarea>");
    $("body").append(tempTextarea);
    tempTextarea.val(copyText).select();
    document.execCommand("copy");
    tempTextarea.remove();

    // Show success message
    var $msg = $(".gsc-copy-msg");

    $msg.text("Copied successfully").removeClass("d-none");

    setTimeout(function () {
      $msg.addClass("d-none");
    }, 3000);
  });
});
jQuery(document).ready(function ($) {
  $("#gscfff-csv-info").on("click", function (e) {
    e.preventDefault();

    var rows = $("table.widefat tr");
    var csvContent = "";

    if (rows.length === 0) {
      alert("No error logs found.");
      return;
    }

    rows.each(function () {
      var cols = $(this).find("th, td");
      var rowData = [];

      cols.each(function () {
        var text = $(this).text().trim();

        // Escape quotes
        text = text.replace(/"/g, '""');

        rowData.push('"' + text + '"');
      });

      csvContent += rowData.join(",") + "\n";
    });

    // Create Blob
    var blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });

    var link = document.createElement("a");
    var url = URL.createObjectURL(blob);

    link.setAttribute("href", url);
    link.setAttribute("download", "error-log.csv");
    link.style.visibility = "hidden";

    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  });
  $(document).on(
    "click",
    ".gscfff-clear-content-logs, #gsc-clear-logs",
    function () {
      var $btn = $(this);
      var ajaxUrl = window.gsc_vars ? gsc_vars.ajaxurl : ajaxurl;
      $.post(
        ajaxUrl,
        {
          action: "gscfff_clear_logs",
          security: $("#gscfff-ajax-nonce").val(),
        },
        function (response) {
          location.reload();
        },
      ).fail(function () {
        location.reload();
      });
    },
  );
});
