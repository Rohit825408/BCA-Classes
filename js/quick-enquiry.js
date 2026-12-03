(() => {
  const forms = document.querySelectorAll(".ajax-enquiry-form");
  if (!forms.length) return;

  forms.forEach((form) => {
    const status = form.querySelector(".quick-enquiry-status");
    const submit = form.querySelector('button[type="submit"]');
    const csrf = form.querySelector('[name="csrf_token"]');
    const timestamp = form.querySelector('[name="form_ts"]');
    if (!status || !submit || !csrf || !timestamp) return;

    timestamp.value = String(Math.floor(Date.now() / 1000));
    submit.disabled = true;
    status.textContent = "Preparing secure form…";

    async function refreshToken() {
      try {
        const response = await fetch("api/csrf.php", {
          credentials: "same-origin",
          headers: { Accept: "application/json" },
        });
        if (!response.ok) throw new Error("Could not load form security token.");
        const data = await response.json();
        if (!data.csrf_token) throw new Error("Could not load form security token.");
        csrf.value = data.csrf_token;
        submit.disabled = false;
        status.textContent = "";
        status.classList.remove("is-error");
      } catch (_) {
        csrf.value = "";
        submit.disabled = true;
        status.textContent = "The form is temporarily unavailable. Please call or WhatsApp us.";
        status.classList.add("is-error");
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
        const response = await fetch(form.action, {
          method: "POST",
          body: new FormData(form),
          credentials: "same-origin",
          headers: { Accept: "application/json" },
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || "Unable to send your enquiry.");
        status.textContent = result.message || "Thank you! We will contact you soon.";
        status.classList.add("is-success");
        form.reset();
        timestamp.value = String(Math.floor(Date.now() / 1000));
        await refreshToken();
      } catch (error) {
        status.textContent = error.message || "Unable to send your enquiry. Please try again.";
        status.classList.add("is-error");
      } finally {
        submit.disabled = !csrf.value;
      }
    });
  });
})();
