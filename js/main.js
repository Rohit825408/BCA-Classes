/* =========================================================
   BCA Classes in Ranchi — main.js  (vanilla JS, no libraries)
   ========================================================= */

/* =========================================================
   1. CONFIGURATION
   ---------------------------------------------------------
   Primary backend path uses PHP/PDO (api/enquiry.php + api/csrf.php).
   When hosted statically without PHP, it gracefully falls back to
   FormSubmit / EmailJS (if enabled) or mailto: + WhatsApp.
   ========================================================= */
const CONFIG = {
  INSTITUTE_NAME: "BCA Classes in Ranchi",
  EMAIL:          "teamemancipation@gmail.com",
  PHONE:          "+919931444383",
  WHATSAPP_NUMBER:"919931444383",
  ADDRESS:        "1st Floor, Abhinandan Complex, Ranchi, Jharkhand 834001",
  LANDMARK:       "Tharpakhna, Plaza Chowk",
  OPENING_HOURS:  "Mon–Sat, 9:00 AM – 7:00 PM",
  GOOGLE_MAPS_URL:"https://share.google/l2eDeqHTaP2cYrNRu",
  WEBSITE_URL:    "https://www.example.com/",
  AREAS_SERVED:   "Lalpur, Plaza Chowk, Tharpakhna, Kutchery Road and Doranda",

  USE_PHP_BACKEND: true,
  PHP_ENDPOINTS: {
    csrf:    "api/csrf.php",
    enquiry: "api/enquiry.php"
  },

  /* ---- OPTIONAL external form service fallback ---- */
  USE_FORM_SERVICE: false,
  FORM_SERVICE: {
    type: "formsubmit",
    formsubmitEndpoint: "https://formsubmit.co/ajax/teamemancipation@gmail.com",
    emailjs: { serviceId: "", templateId: "", publicKey: "" }
  }
};

/* =========================================================
   2. HELPERS
   ========================================================= */
const $  = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

function telHref(num)   { return "tel:" + String(num).replace(/[^\d+]/g, ""); }
function mailHref(addr) { return "mailto:" + addr; }
function waHref(num, text) {
  const n = String(num).replace(/[^\d]/g, "");
  return "https://wa.me/" + n + (text ? "?text=" + encodeURIComponent(text) : "");
}

/* =========================================================
   3. APPLY CONFIG TO THE DOM
   ========================================================= */
function applyConfig() {
  $$(".js-institute-name").forEach(el => { el.textContent = CONFIG.INSTITUTE_NAME; });

  $$(".js-phone-text").forEach(el => {
    el.textContent = CONFIG.PHONE;
    if (el.tagName === "A") el.setAttribute("href", telHref(CONFIG.PHONE));
  });
  $$(".js-call-link").forEach(el => { el.setAttribute("href", telHref(CONFIG.PHONE)); });

  $$(".js-email-text").forEach(el => {
    el.textContent = CONFIG.EMAIL;
    if (el.tagName === "A") el.setAttribute("href", mailHref(CONFIG.EMAIL));
  });
  $$(".js-email-link").forEach(el => { el.setAttribute("href", mailHref(CONFIG.EMAIL)); });

  $$(".js-address-text").forEach(el => { el.textContent = CONFIG.ADDRESS; });
  $$(".js-area-served").forEach(el => { el.textContent = CONFIG.AREAS_SERVED; });
  $$(".js-maps-link").forEach(el => { el.setAttribute("href", CONFIG.GOOGLE_MAPS_URL); });

  const waDefault =
    "Hello, I want to enquire about BCA classes in Ranchi.\n\n" +
    "Name:\nCollege:\nSemester:\nInterested Course:";
  $$(".js-whatsapp-link").forEach(el => { el.setAttribute("href", waHref(CONFIG.WHATSAPP_NUMBER, waDefault)); });

  $$("[data-config='landmark']").forEach(el => { el.textContent = CONFIG.LANDMARK; });
  $$("[data-config='hours']").forEach(el => { el.textContent = CONFIG.OPENING_HOURS; });
}

/* =========================================================
   4. STICKY HEADER ELEVATION & MOBILE NAVIGATION
   ========================================================= */
function initHeaderScroll() {
  const header = $(".site-header");
  if (!header) return;
  const update = () => header.classList.toggle("is-scrolled", window.pageYOffset > 12);
  window.addEventListener("scroll", update, { passive: true });
  update();
}

function initNav() {
  const toggle = $(".nav-toggle");
  const list = $("#nav-list");
  if (!toggle || !list) return;

  const close = () => { toggle.setAttribute("aria-expanded", "false"); list.classList.remove("open"); };
  const open  = () => { toggle.setAttribute("aria-expanded", "true");  list.classList.add("open"); };

  toggle.addEventListener("click", () => {
    toggle.getAttribute("aria-expanded") === "true" ? close() : open();
  });

  list.addEventListener("click", e => {
    if (e.target.closest("a")) close();
  });

  document.addEventListener("keydown", e => { if (e.key === "Escape") close(); });

  window.addEventListener("resize", () => { if (window.innerWidth >= 980) close(); });
}

/* =========================================================
   5. SMOOTH SCROLL (respects reduced motion; accounts for sticky header)
   ========================================================= */
function initSmoothScroll() {
  const header = $(".site-header");
  $$('a[href^="#"]').forEach(link => {
    link.addEventListener("click", e => {
      const id = link.getAttribute("href");
      if (!id || id.length < 2) return;
      const target = document.getElementById(id.slice(1));
      if (!target) return;
      e.preventDefault();
      const offset = (header ? header.offsetHeight : 0) + 12;
      const y = target.getBoundingClientRect().top + window.pageYOffset - offset;
      const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      window.scrollTo({ top: y, behavior: reduce ? "auto" : "smooth" });
      target.setAttribute("tabindex", "-1");
      target.focus({ preventScroll: true });
    });
  });
}

/* =========================================================
   6. CURRICULUM TABS & INTERACTIVE SEMESTER SELECTOR
   ========================================================= */
function initTabs() {
  $$("[data-tabs]").forEach(root => {
    const tabs = $$("[role='tab']", root);
    const panels = $$("[role='tabpanel']", root);
    const semPills = $$(".sem-pill[data-select-year]", root);
    const semCards = $$(".curriculum-card", root);
    if (!tabs.length || !panels.length) return;

    function activate(tab, moveFocus = false) {
      const targetId = tab.getAttribute("aria-controls");
      tabs.forEach(t => {
        const active = t === tab;
        t.setAttribute("aria-selected", String(active));
        t.setAttribute("tabindex", active ? "0" : "-1");
        t.classList.toggle("is-active", active);
      });
      panels.forEach(p => {
        const show = p.id === targetId;
        p.hidden = !show;
        p.classList.toggle("is-active", show);
      });
      if (moveFocus) tab.focus();
    }

    tabs.forEach((tab, idx) => {
      tab.addEventListener("click", () => {
        activate(tab, false);
        const activePanel = document.getElementById(tab.getAttribute("aria-controls"));
        const firstCard = activePanel ? $(".curriculum-card", activePanel) : null;
        if (firstCard) {
          semCards.forEach(c => c.classList.toggle("is-highlighted", c === firstCard));
          semPills.forEach(p => p.classList.toggle("is-active", p.getAttribute("data-select-sem") === firstCard.id));
        }
      });
      tab.addEventListener("keydown", e => {
        let next = null;
        if (e.key === "ArrowRight") next = tabs[(idx + 1) % tabs.length];
        else if (e.key === "ArrowLeft") next = tabs[(idx - 1 + tabs.length) % tabs.length];
        else if (e.key === "Home") next = tabs[0];
        else if (e.key === "End") next = tabs[tabs.length - 1];
        if (next) {
          e.preventDefault();
          activate(next, true);
        }
      });
    });

    semPills.forEach(pill => {
      pill.addEventListener("click", () => {
        const yearTab = document.getElementById(pill.getAttribute("data-select-year"));
        const semCard = document.getElementById(pill.getAttribute("data-select-sem"));
        if (yearTab) activate(yearTab, false);
        semPills.forEach(p => p.classList.toggle("is-active", p === pill));
        semCards.forEach(c => c.classList.toggle("is-highlighted", c === semCard));
      });
    });
  });
}

/* =========================================================
   7. ACCORDIONS (subjects, FAQ) — accessible
   ========================================================= */
function initAccordions() {
  $$("[data-accordion]").forEach(group => {
    const triggers = $$(".accordion-trigger", group);
    triggers.forEach(trigger => {
      const panel = trigger.parentElement.nextElementSibling;
      trigger.addEventListener("click", () => {
        const isOpen = trigger.getAttribute("aria-expanded") === "true";
        trigger.setAttribute("aria-expanded", String(!isOpen));
        panel.hidden = isOpen;
      });
    });
  });
}

/* =========================================================
   8. SUBTLE VERIFIED COUNTERS
   ========================================================= */
function initCounters() {
  const els = $$("[data-counter]");
  if (!els.length) return;
  const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  if (reduce || !("IntersectionObserver" in window)) {
    els.forEach(el => { el.textContent = el.getAttribute("data-counter"); });
    return;
  }

  const animate = el => {
    const target = parseInt(el.getAttribute("data-counter"), 10);
    if (!Number.isFinite(target) || target <= 0) return;
    const duration = 650;
    const start = performance.now();
    const tick = now => {
      const progress = Math.min((now - start) / duration, 1);
      const eased = 1 - Math.pow(1 - progress, 3);
      el.textContent = String(Math.max(1, Math.round(eased * target)));
      if (progress < 1) requestAnimationFrame(tick);
      else el.textContent = String(target);
    };
    requestAnimationFrame(tick);
  };

  const io = new IntersectionObserver((entries, obs) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        animate(entry.target);
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: 0.35 });

  els.forEach(el => io.observe(el));
}

/* =========================================================
   9. PREFILL ENQUIRY FROM COURSE / SEMESTER CTAs
   ========================================================= */
function initEnquiryPrefill() {
  const applyToSelects = (semSelect, subjSelect, sem, subj) => {
    if (sem && semSelect) semSelect.value = sem;
    if (subj && subjSelect) {
      const directMatch = Array.from(subjSelect.options).find(opt => opt.value === subj || opt.text === subj);
      if (directMatch) {
        subjSelect.value = directMatch.value;
      } else if (/project/i.test(subj)) {
        subjSelect.value = "BCA Project Mentoring";
      } else if (/full/i.test(subj)) {
        subjSelect.value = "Full Semester BCA Tuition";
      } else {
        subjSelect.value = "Single Subject / Other";
      }
    }
  };

  const applyPrefill = (sem, subj) => {
    applyToSelects($("#f-semester"), $("#f-subject"), sem, subj);
    const heroForm = $("#hero-counselling-form");
    if (heroForm) {
      applyToSelects(
        heroForm.querySelector('[name="current_semester"]'),
        heroForm.querySelector('[name="interested_course"]'),
        sem,
        subj
      );
    }
  };

  const params = new URLSearchParams(window.location.search);
  applyPrefill(params.get("semester"), params.get("subject"));

  $$("[data-prefill-subject], [data-prefill-semester]").forEach(el => {
    el.addEventListener("click", () => {
      const sem = el.getAttribute("data-prefill-semester");
      const subj = el.getAttribute("data-prefill-subject");
      if ($("#f-semester") || $("#f-subject")) {
        applyPrefill(sem, subj);
        return;
      }
      const destination = new URL(el.href, window.location.href);
      if (sem) destination.searchParams.set("semester", sem);
      if (subj) destination.searchParams.set("subject", subj);
      el.href = destination.href;
    });
  });
}

function initHeroApplication() {
  const form = $("#hero-application-form");
  const enquiryForm = $("#enquiry-form");
  if (!form || !enquiryForm) return;

  const submitButton = $(".btn-apply", form);
  const inputs = $$("input[required]", form);
  const updateSubmitState = () => {
    submitButton.disabled = !inputs.every(input => input.value.trim() && input.checkValidity());
  };

  form.addEventListener("input", updateSubmitState);
  form.addEventListener("change", updateSubmitState);
  updateSubmitState();

  form.addEventListener("submit", event => {
    event.preventDefault();
    if (!form.checkValidity()) return;

    $("#f-name").value = $("#hero-student-name").value.trim();
    $("#f-email").value = $("#hero-student-email").value.trim();
    $("#f-phone").value = $("#hero-student-phone").value.trim();

    const contact = $("#contact");
    const focusTarget = $("#f-college");
    const header = $(".site-header");
    const offset = (header ? header.offsetHeight : 0) + 12;
    const top = contact.getBoundingClientRect().top + window.pageYOffset - offset;
    const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    focusTarget.focus({ preventScroll: true });
    window.scrollTo({ top, behavior: reduceMotion ? "auto" : "smooth" });
  });
}

/* =========================================================
   10. ENQUIRY FORM (7 fields + CSRF + AJAX PHP + fallback)
   ========================================================= */
function initForm() {
  const form = $("#enquiry-form");
  if (!form || form.hidden) return;
  const statusEl = $("#form-status");
  const submitBtn = $("#f-submit");
  const csrfInput = $("#f-csrf");
  const tsInput = $("#f-ts");

  if (tsInput) tsInput.value = String(Math.floor(Date.now() / 1000));

  async function refreshCsrf() {
    if (!CONFIG.USE_PHP_BACKEND || window.location.protocol === "file:" || !csrfInput) return;
    try {
      const res = await fetch(CONFIG.PHP_ENDPOINTS.csrf, {
        method: "GET",
        credentials: "same-origin",
        headers: { "Accept": "application/json" }
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && data.csrf_token) csrfInput.value = data.csrf_token;
    } catch (_) {
      // Static server / offline: fallback path handles submission cleanly.
    }
  }
  refreshCsrf();

  const fieldMap = {
    student_name:     $("#f-name"),
    whatsapp_number:  $("#f-phone"),
    email:            $("#f-email"),
    college_name:     $("#f-college"),
    current_semester: $("#f-semester"),
    interested_course:$("#f-subject"),
    message:          $("#f-message")
  };

  const setError = (input, msg) => {
    if (!input) return;
    const errEl = form.querySelector('[data-error-for="' + input.id + '"]');
    if (msg) {
      input.setAttribute("aria-invalid", "true");
      if (errEl) { errEl.textContent = msg; errEl.hidden = false; }
    } else {
      input.removeAttribute("aria-invalid");
      if (errEl) { errEl.textContent = ""; errEl.hidden = true; }
    }
  };

  const validIndianPhone = raw => {
    const d = String(raw).replace(/[^\d]/g, "").replace(/^0+/, "").replace(/^91(?=\d{10}$)/, "");
    return /^[6-9]\d{9}$/.test(d) ? d : null;
  };
  const validEmail = raw => raw === "" || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(raw);

  function readFields() {
    return {
      student_name:     $("#f-name").value.trim(),
      whatsapp_number:  $("#f-phone").value.trim(),
      email:            $("#f-email").value.trim(),
      college_name:     $("#f-college").value.trim(),
      current_semester: $("#f-semester").value,
      interested_course:$("#f-subject").value,
      message:          $("#f-message").value.trim(),
      website:          $("#f-website") ? $("#f-website").value : "",
      csrf_token:       csrfInput ? csrfInput.value : "",
      form_ts:          tsInput ? tsInput.value : ""
    };
  }

  function validate(f) {
    let ok = true;
    if (f.student_name.length < 2) { setError(fieldMap.student_name, "Please enter your full name."); ok = false; }
    else setError(fieldMap.student_name, "");

    const phone = validIndianPhone(f.whatsapp_number);
    if (!phone) { setError(fieldMap.whatsapp_number, "Enter a valid 10-digit Indian WhatsApp number."); ok = false; }
    else setError(fieldMap.whatsapp_number, "");

    if (!validEmail(f.email)) { setError(fieldMap.email, "Enter a valid email address or leave it blank."); ok = false; }
    else setError(fieldMap.email, "");

    if (f.college_name.length < 2) { setError(fieldMap.college_name, "Please enter your college or university name."); ok = false; }
    else setError(fieldMap.college_name, "");

    if (!f.current_semester) { setError(fieldMap.current_semester, "Please select your current BCA semester."); ok = false; }
    else setError(fieldMap.current_semester, "");

    if (!f.interested_course) { setError(fieldMap.interested_course, "Please select an interested course or subject area."); ok = false; }
    else setError(fieldMap.interested_course, "");

    if (f.message.length > 1500) { setError(fieldMap.message, "Message should be under 1500 characters."); ok = false; }
    else setError(fieldMap.message, "");

    return ok ? { ...f, whatsapp_number: phone } : null;
  }

  function buildSubject(f) {
    return "BCA Class Enquiry — " + f.student_name + " (" + f.current_semester + ")";
  }
  function buildBody(f) {
    return [
      "BCA class enquiry from the website:",
      "",
      "Student Name: " + f.student_name,
      "WhatsApp Number: +91" + f.whatsapp_number,
      "Email: " + (f.email || "-"),
      "College Name: " + f.college_name,
      "Current Semester: " + f.current_semester,
      "Interested Course: " + f.interested_course,
      "Message: " + (f.message || "-"),
      "",
      "Sent from: " + CONFIG.WEBSITE_URL
    ].join("\n");
  }
  function buildWhatsApp(f) {
    return [
      "Hello, I want to enquire about BCA classes in Ranchi.",
      "",
      "Student Name: " + f.student_name,
      "College: " + f.college_name,
      "Semester: " + f.current_semester,
      "Interested Course: " + f.interested_course,
      "WhatsApp: +91" + f.whatsapp_number,
      "Message: " + (f.message || "-")
    ].join("\n");
  }

  function showStatus(msg, kind) {
    if (!statusEl) return;
    statusEl.textContent = msg;
    statusEl.className = "form-status " + (kind || "");
  }

  function offerWhatsApp(f) {
    let link = form.querySelector(".js-wa-followup");
    if (!link) {
      link = document.createElement("a");
      link.className = "btn btn-whatsapp btn-block js-wa-followup";
      link.target = "_blank";
      link.rel = "noopener";
      link.style.marginTop = "12px";
      statusEl.insertAdjacentElement("afterend", link);
    }
    link.textContent = "Send / Follow Up on WhatsApp";
    link.href = waHref(CONFIG.WHATSAPP_NUMBER, buildWhatsApp(f));
  }

  async function sendViaPhp(f) {
    const body = new URLSearchParams();
    Object.entries(f).forEach(([k, v]) => body.append(k, String(v)));

    const res = await fetch(CONFIG.PHP_ENDPOINTS.enquiry, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
        "Accept": "application/json",
        "X-Requested-With": "XMLHttpRequest"
      },
      body: body.toString()
    });

    const contentType = res.headers.get("content-type") || "";
    if (!contentType.includes("application/json")) {
      throw new Error("NO_PHP_BACKEND");
    }

    const data = await res.json();
    if (res.status === 422 && data && data.errors) {
      Object.entries(data.errors).forEach(([key, msg]) => {
        if (fieldMap[key]) setError(fieldMap[key], msg);
      });
      return { handled: true, ok: false, message: data.message || "Please fix the highlighted fields." };
    }
    if (!res.ok || !data || !data.success) {
      if (res.status >= 500) throw new Error("SERVER_UNAVAILABLE");
      return { handled: true, ok: false, message: (data && data.message) || "Unable to submit enquiry." };
    }
    return { handled: true, ok: true, message: data.message || "Thank you! Your enquiry has been received." };
  }

  async function sendViaExternalService(f) {
    const svc = CONFIG.FORM_SERVICE;
    if (svc.type === "formsubmit") {
      const res = await fetch(svc.formsubmitEndpoint, {
        method: "POST",
        headers: { "Content-Type": "application/json", "Accept": "application/json" },
        body: JSON.stringify({
          student_name: f.student_name,
          whatsapp_number: "+91" + f.whatsapp_number,
          email: f.email,
          college_name: f.college_name,
          current_semester: f.current_semester,
          interested_course: f.interested_course,
          message: f.message,
          _subject: buildSubject(f)
        })
      });
      if (!res.ok) throw new Error("Form service error");
      return true;
    }
    if (svc.type === "emailjs" && window.emailjs) {
      await window.emailjs.send(svc.emailjs.serviceId, svc.emailjs.templateId, f, svc.emailjs.publicKey);
      return true;
    }
    throw new Error("Form service not configured");
  }

  form.addEventListener("submit", async e => {
    e.preventDefault();
    const raw = readFields();
    const f = validate(raw);
    if (!f) { showStatus("Please fix the highlighted fields.", "err"); return; }

    if (submitBtn) submitBtn.disabled = true;
    showStatus("Submitting your enquiry…", "");

    try {
      if (CONFIG.USE_PHP_BACKEND && window.location.protocol !== "file:") {
        try {
          const result = await sendViaPhp(f);
          if (result.handled) {
            if (result.ok) {
              showStatus(result.message, "ok");
              form.reset();
              if (tsInput) tsInput.value = String(Math.floor(Date.now() / 1000));
              await refreshCsrf();
              offerWhatsApp(f);
            } else {
              showStatus(result.message, "err");
            }
            return;
          }
        } catch (_) {
          // Fall through gracefully if PHP/DB backend is unreachable on static host
        }
      }

      if (CONFIG.USE_FORM_SERVICE) {
        try {
          await sendViaExternalService(f);
          showStatus("Thank you! Your enquiry has been sent. We will contact you soon.", "ok");
          form.reset();
          offerWhatsApp(f);
          return;
        } catch (_) {
          // Fall through to mailto + WhatsApp
        }
      }

      const mailto = mailHref(CONFIG.EMAIL) +
        "?subject=" + encodeURIComponent(buildSubject(f)) +
        "&body=" + encodeURIComponent(buildBody(f));
      window.location.href = mailto;
      showStatus("Your email app should open with your enquiry ready to send. You can also send it on WhatsApp below.", "ok");
      offerWhatsApp(f);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  });
}

/* =========================================================
   11. TESTIMONIALS — keep placeholder if none added
   ========================================================= */
function initTestimonials() {
  const section = $("[data-testimonials]");
  if (!section) return;
  const real = $$(".testimonial", section);
  const placeholder = $(".testimonial-placeholder", section);
  if (real.length && placeholder) placeholder.hidden = true;
}

/* =========================================================
   12. SCROLL-TO-TOP BUTTON
   ========================================================= */
function initScrollTop() {
  const btn = $("#scroll-top");
  if (!btn) return;
  const onScroll = () => { btn.hidden = window.pageYOffset < 600; };
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();
  btn.addEventListener("click", () => {
    const reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    window.scrollTo({ top: 0, behavior: reduce ? "auto" : "smooth" });
  });
}

/* =========================================================
   13. SUBTLE REVEAL ANIMATIONS
   ========================================================= */
function initReveal() {
  if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
  if (!("IntersectionObserver" in window)) return;
  const items = $$(".section-head, .highlight-card, .course-card, .why-card, .skill-card, .process-step");
  items.forEach(el => el.classList.add("reveal"));
  const io = new IntersectionObserver((entries, obs) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add("in");
        obs.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: "0px 0px -24px 0px" });
  items.forEach(el => io.observe(el));
}

/* =========================================================
   14. FOOTER YEAR
   ========================================================= */
function initYear() {
  const y = $("#footer-year");
  if (y) y.textContent = String(new Date().getFullYear());
}

/* =========================================================
   INIT
   ========================================================= */
document.addEventListener("DOMContentLoaded", () => {
  applyConfig();
  initHeaderScroll();
  initNav();
  initSmoothScroll();
  initTabs();
  initAccordions();
  initCounters();
  initEnquiryPrefill();
  initHeroApplication();
  initForm();
  initTestimonials();
  initScrollTop();
  initReveal();
  initYear();
});
