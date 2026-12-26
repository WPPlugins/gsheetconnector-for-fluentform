/**
 * Copies formatted system information text from the .info-container element to clipboard.
 * It extracts all <h3> headings and <td> values inside .info-content, formats them,
 * and shows a temporary success message upon successful copy.
 */

jQuery(document).ready(function ($) {
  function copySystemInfo() {
    const systemInfoContainer = document.querySelector("#gscfff-info");

    if (!systemInfoContainer) return;

    let systemInfoText = "";

    function clean(el) {
      return el.textContent.replace(/\s+/g, " ").trim();
    }

    const sections = systemInfoContainer.querySelectorAll(".info-button");

    sections.forEach(function (btn) {
      const contentDiv = btn.closest("div").nextElementSibling;
      if (!contentDiv) return;
      let sectionText = "";

      contentDiv.querySelectorAll("tr").forEach(function (row) {
        const cells = row.querySelectorAll("td");

        if (cells.length >= 2) {
          const label = clean(cells[0]);

          const values = [];
          for (let i = 1; i < cells.length; i++) {
            const cellText = clean(cells[i]);
            if (cellText !== "") {
              values.push(cellText);
            }
          }

          sectionText += label + ": " + values.join(" - ") + "\n";
        } else if (cells.length === 1) {
          const single = clean(cells[0]);
          if (single !== "") {
            sectionText += single + "\n";
          }
        }
      });

      if (sectionText === "") {
        const items = contentDiv.querySelectorAll("li");

        if (items.length) {
          items.forEach(function (item) {
            const line = clean(item);
            if (line !== "") {
              sectionText += "- " + line + "\n";
            }
          });
        } else {
          contentDiv.querySelectorAll("p, div").forEach(function (block) {
            if (block.querySelector("p, div")) return;

            const line = clean(block);
            if (line !== "") {
              sectionText += line + "\n";
            }
          });
        }
      }

      if (sectionText === "") return;
      const heading = btn.cloneNode(true);
      const arrow = heading.querySelector(".dashicons");
      if (arrow) arrow.remove();

      systemInfoText += "\n### " + clean(heading) + " ###\n";
      systemInfoText += sectionText;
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
    $("#gscfff-copy-system-info-free").after(msgDiv);

    setTimeout(function () {
      $(msgDiv).fadeOut(300, function () {
        $(this).remove();
      });
    }, 3000);
  }

  $(document).on("click", "#gscfff-copy-system-info-free", function () {
    copySystemInfo();
  });

  $("#gscfff-info-container").show();

  function accordionToggle(button, container) {
    $(button).on("click", function () {
      if ($(container).is(":visible")) {
        $(container).slideUp();
      } else {
        $(".info-content").slideUp();
        $(container).slideDown();
      }
    });
  }

  accordionToggle("#gscfff-show-info-button", "#gscfff-info-container");
  accordionToggle(
    "#gscfff-show-wordpress-info-button",
    "#gscfff-wordpress-info-container",
  );
  accordionToggle("#show-Drop-info-button", "#gscfff-Drop-info-container");
  accordionToggle(
    "#gscfff-show-active-info-button",
    "#gscfff-active-info-container",
  );
  accordionToggle(
    "#gscfff-show-netplug-info-button",
    "#netplug-info-container",
  );
  accordionToggle(
    "#gscfff-show-acplug-info-button",
    "#gscfff-acplug-info-container",
  );
  accordionToggle(
    "#gscfff-show-inplug-info-button",
    "#gscfff-inplug-info-container",
  );
  accordionToggle(
    "#gscfff-show-server-info-button",
    "#gscfff-server-info-container",
  );
  accordionToggle(
    "#gscfff-show-database-info-button",
    "#database-info-container",
  );
  accordionToggle(
    "#gscfff-show-wrcons-info-button",
    "#gscfff-wrcons-info-container",
  );
  accordionToggle(
    "#gscfff-show-ftps-info-button",
    "#gscfff-ftps-info-container",
  );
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
    var textarea = document.querySelector(".errorlog");
    var copyMessage = document.querySelector(".gsc-copy-msg");

    if (textarea && copyMessage) {
      textarea.select();

      try {
        document.execCommand("copy");
        copyMessage.classList.remove("d-none");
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
        copyText += $(cols[0]).text().trim() + "\n";
        copyText += $(cols[1]).text().trim() + "\n";
        copyText += $(cols[2]).text().trim() + "\n";
        copyText += $(cols[3]).text().trim() + "\n";
        copyText += "----------------------------------------\n\n";
      }
    });

    var tempTextarea = $("<textarea>");
    $("body").append(tempTextarea);
    tempTextarea.val(copyText).select();
    document.execCommand("copy");
    tempTextarea.remove();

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
        text = text.replace(/"/g, '""');
        rowData.push('"' + text + '"');
      });

      csvContent += rowData.join(",") + "\n";
    });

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

  /**
   * Clear debug logs via AJAX: shows the loader, then a success / error
   * message (reloads on success so the emptied table is shown).
   */

  $(document).on(
    "click",
    ".gscfff-clear-content-logs, #gsc-clear-logs",
    function (e) {
      e.preventDefault();

      var $btn = $(this);
      var $loader = $(".errorlog-loading");
      var $msg = $(".gsdf-gsc-copy-msg");
      var ajaxUrl = window.gsc_vars ? gsc_vars.ajaxurl : ajaxurl;

      $msg.addClass("d-none").removeClass("error");
      $loader.addClass("loading");
      $btn.prop("disabled", true);

      $.ajax({
        url: ajaxUrl,
        type: "POST",
        dataType: "json",
        data: {
          action: "gscfff_clear_logs",
          security: $("#gscfff-ajax-nonce").val(),
        },
        success: function (response) {
          $loader.removeClass("loading");

          if (response && response.success) {
            $msg.text("Logs cleared successfully.").removeClass("d-none error");

            setTimeout(function () {
              location.reload();
            }, 1000);
          } else {
            var errMsg =
              (response && response.data && response.data.message) ||
              (response &&
                typeof response.data === "string" &&
                response.data) ||
              "Something went wrong. Please try again.";

            $msg.text(errMsg).addClass("error").removeClass("d-none");
            $btn.prop("disabled", false);
          }
        },
        error: function () {
          $loader.removeClass("loading");
          $msg
            .text("Request failed. Please try again.")
            .addClass("error")
            .removeClass("d-none");
          $btn.prop("disabled", false);
        },
      });
    },
  );
});
