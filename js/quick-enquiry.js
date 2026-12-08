(() => {
  const forms = document.querySelectorAll(".ajax-enquiry-form");
  if (!forms.length) return;

  function waFallbackUrl(formData) {
    const lines = [
      "Hello, I want to enquire about BCA classes in Ranchi.",
      "",
      "Name: " + (formData.get("student_name") || "-"),
      "WhatsApp: +91" + (formData.get("whatsapp_number") || "-"),
      "Email: " + (formData.get("email") || "-"),
      "College: " + (formData.get("college_name") || "-"),
      "Semester: " + (formData.get("current_semester") || "-"),
      "Course: " + (formData.get("interested_course") || "-")
    ];
    return "https://wa.me/919931444383?text=" + encodeURIComponent(lines.join("\n"));
  }

  forms.forEach((form) => {
    const status = form.querySelector(".quick-enquiry-status");
    const submit = form.querySelector('button[type="submit"]');
    const csrf = form.querySelector('[name="csrf_token"]');
    const timestamp = form.querySelector('[name="form_ts"]');
    if (!status || !submit || !csrf || !timestamp) return;

    let phpAvailable = false;
    timestamp.value = String(Math.floor(Date.now() / 1000));
    submit.disabled = false;

    async function refreshToken() {
      if (window.location.protocol === "file:") return;
      try {
        const response = await fetch("api/csrf.php", {
          credentials: "same-origin",
          headers: { Accept: "application/json" },
        });
        const type = response.headers.get("content-type") || "";
        if (!response.ok || !type.includes("application/json")) return;
        const data = await response.json();
        if (data && data.csrf_token) {
          csrf.value = data.csrf_token;
          phpAvailable = true;
          status.textContent = "";
          status.classList.remove("is-error");
        }
      } catch (_) {
        phpAvailable = false;
      }
    }

    refreshToken();

    form.addEventListener("submit", async (event) => {
      event.preventDefault();
      if (!form.reportValidity()) return;

      submit.disabled = true;
      status.classList.remove("is-error", "is-success");
      status.textContent = "Sending your enquiry…";

      try {
        if (phpAvailable && csrf.value) {
          const response = await fetch(form.action, {
            method: "POST",
            body: new FormData(form),
            credentials: "same-origin",
            headers: { Accept: "application/json" },
          });
          const type = response.headers.get("content-type") || "";
          if (type.includes("application/json")) {
            const result = await response.json();
            if (response.status === 422 && result && result.errors) {
              const firstErr = Object.values(result.errors)[0];
              throw new Error(firstErr || result.message || "Please check your details.");
            }
            if (response.ok && result && result.success) {
              status.textContent = result.message || "Thank you! We will contact you soon.";
              status.classList.add("is-success");
              form.reset();
              timestamp.value = String(Math.floor(Date.now() / 1000));
              await refreshToken();
              return;
            }
            if (response.status < 500) {
              throw new Error((result && result.message) || "Unable to send your enquiry.");
            }
          }
        }

        // Static host or unconfigured DB fallback: open pre-filled WhatsApp enquiry
        const fd = new FormData(form);
        window.open(waFallbackUrl(fd), "_blank", "noopener");
        status.textContent = "Opening WhatsApp with your enquiry details…";
        status.classList.add("is-success");
      } catch (error) {
        status.textContent = error.message || "Unable to send your enquiry. Please try WhatsApp or call us.";
        status.classList.add("is-error");
      } finally {
        submit.disabled = false;
      }
    });
  });
})();
