/**
 * App Javascript
 * Sistem HVAC RESINDA PARK XXI Karawang
 */

$(document).ready(function () {
  // Auto calculate Thermostat Average
  $("#thermostat_min, #thermostat_max").on("input", function () {
    calculateAverage("#thermostat_min", "#thermostat_max", "#thermostat_avg");
  });

  // Auto calculate Thermogun Average
  $("#thermogun_min, #thermogun_max").on("input", function () {
    calculateAverage("#thermogun_min", "#thermogun_max", "#thermogun_avg");
  });

  function calculateAverage(minSelector, maxSelector, avgSelector) {
    const minVal = parseFloat($(minSelector).val());
    const maxVal = parseFloat($(maxSelector).val());

    if (!isNaN(minVal) && !isNaN(maxVal)) {
      const avg = (minVal + maxVal) / 2;
      $(avgSelector).val(avg.toFixed(2));
    }
  }

  // Handle AJAX Form Submissions
  $(document).on("submit", ".ajax-form", function (e) {
    e.preventDefault();
    const form = $(this);
    const submitBtn = form.find('[type="submit"]');
    const originalBtnHtml = submitBtn.html();

    submitBtn
      .prop("disabled", true)
      .html('<i class="fas fa-spinner fa-spin"></i> Memproses...');

    // Clear previous alerts
    form.find(".alert-container").html("");

    $.ajax({
      url: form.attr("action"),
      method: form.attr("method"),
      data: form.serialize(),
      dataType: "json",
      success: function (response) {
        submitBtn.prop("disabled", false).html(originalBtnHtml);

        if (response.status === "success") {
          showFormAlert(form, "success", response.message);
          if (form.data("redirect")) {
            setTimeout(function () {
              window.location.href = form.data("redirect");
            }, 1000);
          } else if (form.data("reload")) {
            setTimeout(function () {
              window.location.reload();
            }, 1000);
          } else if (form.data("clear")) {
            form[0].reset();
          }
        } else {
          showFormAlert(form, "danger", response.message);
        }
      },
      error: function (xhr, status, error) {
        submitBtn.prop("disabled", false).html(originalBtnHtml);
        let message = "Terjadi kesalahan sistem. Hubungi administrator.";
        const responseText = xhr.responseText || "";
        if (
          responseText.indexOf("<title>Login") !== -1 ||
          responseText.indexOf(
            'form method="POST" action="http://localhost/hvac_resinda/auth/login"',
          ) !== -1
        ) {
          message =
            "Sesi Anda habis atau akses ditolak. Silakan login kembali.";
        }
        showFormAlert(form, "danger", message);
        console.error(xhr, status, error);
      },
    });
  });

  function showFormAlert(form, type, message) {
    const icon =
      type === "success" ? "fa-check-circle" : "fa-exclamation-circle";
    const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                <i class="fas ${icon}"></i> ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    let alertContainer = form.find(".alert-container");
    if (alertContainer.length === 0) {
      form.prepend('<div class="alert-container"></div>');
      alertContainer = form.find(".alert-container");
    }
    alertContainer.html(alertHtml);
  }

  // Confirm actions (e.g. Delete, Reset)
  $(document).on("click", ".confirm-action", function (e) {
    const message =
      $(this).data("message") ||
      "Apakah Anda yakin ingin melakukan tindakan ini?";
    if (!confirm(message)) {
      e.preventDefault();
      return false;
    }
  });

  // Handle Edit Data HVAC Modal/Form Setup
  $(document).on("click", ".edit-hvac-btn", function () {
    const btn = $(this);
    $("#edit_id").val(btn.data("id"));
    $("#edit_studio_name").val(btn.data("studio-name"));
    $("#edit_jam").val(btn.data("jam"));
    $("#edit_thermostat_min").val(btn.data("t-min"));
    $("#edit_thermostat_max").val(btn.data("t-max"));
    $("#edit_thermostat_avg").val(btn.data("t-avg"));
    $("#edit_thermogun_min").val(btn.data("g-min"));
    $("#edit_thermogun_max").val(btn.data("g-max"));
    $("#edit_thermogun_avg").val(btn.data("g-avg"));
    $("#edit_catatan").val(btn.data("catatan"));

    const myModal = new bootstrap.Modal(
      document.getElementById("editHvacModal"),
    );
    myModal.show();
  });

  // Update data hvac average inside modal
  $("#edit_thermostat_min, #edit_thermostat_max").on("input", function () {
    calculateAverage(
      "#edit_thermostat_min",
      "#edit_thermostat_max",
      "#edit_thermostat_avg",
    );
  });

  $("#edit_thermogun_min, #edit_thermogun_max").on("input", function () {
    calculateAverage(
      "#edit_thermogun_min",
      "#edit_thermogun_max",
      "#edit_thermogun_avg",
    );
  });

  // Delete HVAC record via AJAX
  $(document).on("click", ".delete-hvac-btn", function (e) {
    e.preventDefault();
    const btn = $(this);
    const id = btn.data("id");
    const url = btn.data("url");

    if (confirm("Apakah Anda yakin ingin menghapus data ini?")) {
      $.ajax({
        url: url,
        method: "POST",
        data: { id: id },
        dataType: "json",
        success: function (response) {
          if (response.status === "success") {
            btn.closest("tr").fadeOut(400, function () {
              $(this).remove();
              if ($("tbody tr").length === 0) {
                window.location.reload();
              }
            });
          } else {
            alert(response.message);
          }
        },
        error: function () {
          alert("Gagal menghapus data. Terjadi kesalahan sistem.");
        },
      });
    }
  });

  // Open Studio Edit section
  $(document).on("click", ".edit-studio-btn", function () {
    const btn = $(this);
    $("#edit_studio_id").val(btn.data("id"));
    $("#edit_studio_name").val(btn.data("name"));
    $("#studioEditSection").removeClass("d-none");
    $("#edit_studio_name").focus();
  });

  $("#cancelEditStudio").on("click", function () {
    $("#studioEditSection").addClass("d-none");
    $("#edit_studio_id").val("");
    $("#edit_studio_name").val("");
  });

  // Trigger PDF generation if on the print report page
  if ($("#pdf-print-container").length > 0) {
    generateReportPDF();
  }

  function generateReportPDF() {
    const element = document.getElementById("pdf-print-container");
    const filename = $("#pdf-filename").val() || "HVAC_Laporan.pdf";

    const opt = {
      margin: 10,
      filename: filename,
      image: { type: "jpeg", quality: 0.98 },
      html2canvas: { scale: 2, useCORS: true },
      jsPDF: { unit: "mm", format: "a4", orientation: "landscape" },
    };

    // Use html2pdf if loaded, otherwise fallback to window.print()
    if (typeof html2pdf !== "undefined") {
      html2pdf()
        .from(element)
        .set(opt)
        .save()
        .then(() => {
          setTimeout(function () {
            window.close();
          }, 1000);
        })
        .catch((err) => {
          console.error("PDF generation failed:", err);
          window.print();
        });
    } else {
      window.print();
    }
  }

  // Dynamic add/remove time rows for HVAC grid
  function buildTimeRowHtml(time) {
    const timeKey = time.replace(":", "_");
    let cols = "";
    const studios = window.HVAC_STUDIOS || [];
    studios.forEach(function (studioId) {
      cols +=
        "<td>" +
        '<input type="number" step="0.1" min="0" class="form-control form-control-sm" name="readings[' +
        timeKey +
        "][" +
        studioId +
        '][thermostat]" placeholder="0">' +
        "</td>" +
        "<td>" +
        '<input type="number" step="0.1" min="0" class="form-control form-control-sm" name="readings[' +
        timeKey +
        "][" +
        studioId +
        '][thermogun]" placeholder="0">' +
        "</td>";
    });

    return (
      "<tr>" +
      '<td class="fw-bold text-center">' +
      '<div class="d-flex align-items-center justify-content-center gap-2">' +
      '<span class="time-label">' +
      time +
      "</span>" +
      '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-time" title="Hapus jam">&times;</button>' +
      "</div>" +
      "</td>" +
      cols +
      "</tr>"
    );
  }

  $("#add_time_btn").on("click", function () {
    const time = $("#new_time").val().trim();
    if (!time) {
      alert("Masukkan jam yang valid (HH:MM)");
      return;
    }
    const re = /^(?:[01]\d|2[0-3]):[0-5]\d$/;
    if (!re.test(time)) {
      alert("Format jam tidak valid. Gunakan HH:MM (24-jam).");
      return;
    }

    // Prevent duplicate time rows
    let exists = false;
    $("#hvac_time_rows .time-label").each(function () {
      if ($(this).text().trim() === time) exists = true;
    });
    if (exists) {
      alert("Jam ini sudah ada di tabel.");
      return;
    }

    const rowHtml = buildTimeRowHtml(time);
    $("#hvac_time_rows").append(rowHtml);
    $("#new_time").val("");
  });

  // Delegate remove button
  $("#hvac_time_rows").on("click", ".btn-remove-time", function () {
    if (
      confirm(
        "Hapus baris jam ini dari tabel? (tidak akan menghapus data yang sudah tersimpan)",
      )
    ) {
      $(this).closest("tr").remove();
    }
  });
});
