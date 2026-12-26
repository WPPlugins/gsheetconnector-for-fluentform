document.addEventListener("DOMContentLoaded", function () {
  if (typeof gscfffFreeGlobal === "undefined") return;

  document
    .querySelectorAll(
      ".gscfff-global-notice .gscfff-activate-banner, .gscfff-global-notice .gscfff-upgrade-banner",
    )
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
            keepalive: true,
          });

          box.style.display = "none";
        });
      });
    });
});
