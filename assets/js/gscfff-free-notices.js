document.addEventListener("DOMContentLoaded", function () {
  if (typeof gscfffFreeGlobal === "undefined") return;

  document
    .querySelectorAll(".gscfff-activate-banner, .gscfff-upgrade-banner")
    .forEach(function (box) {
      box.querySelectorAll("[data-do]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          var data = new FormData();
          data.append("action", "gscfff_free_global_notice_action");
          data.append("nonce", gscfffFreeGlobal.nonce);
          data.append("do", btn.getAttribute("data-do"));
          data.append("notice", btn.getAttribute("data-notice") || "auth");

          fetch(gscfffFreeGlobal.ajax_url, {
            method: "POST",
            body: data,
            credentials: "same-origin",
            keepalive: true, // lets the request finish when the review link opens a new tab
          });

          box.style.display = "none";
        });
      });
    });
});
