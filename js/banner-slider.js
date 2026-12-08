(() => {
  const root = document.querySelector("[data-banner-slider]");
  if (!root) return;
  const track = root.querySelector(".banner-track");
  const dots = root.querySelector(".banner-dots");
  const previous = root.querySelector("[data-banner-prev]");
  const next = root.querySelector("[data-banner-next]");
  let index = 0;
  let physicalIndex = 0;
  let timer;
  let slides = [];

  function move(direction) {
    index = (index + direction + slides.length) % slides.length;
    physicalIndex = index + 1;
    if (direction > 0 && index === 0) physicalIndex = slides.length + 1;
    if (direction < 0 && index === slides.length - 1) physicalIndex = 0;
    track.style.transform = `translateX(-${physicalIndex * 100}%)`;
    dots.querySelectorAll("button").forEach((dot, i) => {
      dot.setAttribute("aria-current", i === index ? "true" : "false");
    });
  }
  function goTo(position) {
    index = position;
    physicalIndex = index + 1;
    track.style.transform = `translateX(-${physicalIndex * 100}%)`;
    dots.querySelectorAll("button").forEach((dot, i) => {
      dot.setAttribute("aria-current", i === index ? "true" : "false");
    });
  }
  function start(initialDelay = false) {
    clearTimeout(timer);
    clearInterval(timer);
    if (slides.length > 1 && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
      timer = setTimeout(() => {
        move(-1);
        timer = setInterval(() => move(-1), 7000);
      }, initialDelay ? 3000 : 5000);
    }
  }

  fetch("api/banners.php", { headers: { Accept: "application/json" } })
    .then((response) => response.ok ? response.json() : [])
    .then((uploaded) => {
      slides = Array.isArray(uploaded) ? uploaded : [];
      if (!slides.length) slides = [{ src: "assets/images/hero-bca-students.jpg", alt: "BCA students learning together" }];
      track.replaceChildren();
      slides.forEach((slide, i) => {
        const item = document.createElement("div");
        item.className = "banner-slide";
        const img = document.createElement("img");
        img.src = slide.src;
        img.alt = slide.alt || "BCA Classes in Ranchi";
        img.fetchPriority = i === 0 ? "high" : "auto";
        item.append(img);
        track.append(item);
        if (slides.length > 1) {
          const dot = document.createElement("button");
          dot.type = "button";
          dot.setAttribute("aria-label", `Show banner ${i + 1}`);
          dot.setAttribute("aria-current", i === 0 ? "true" : "false");
          dot.addEventListener("click", () => { goTo(i); start(); });
          dots.append(dot);
        }
      });
      if (slides.length > 1) {
        const firstClone = track.firstElementChild.cloneNode(true);
        const lastClone = track.lastElementChild.cloneNode(true);
        firstClone.setAttribute("aria-hidden", "true");
        lastClone.setAttribute("aria-hidden", "true");
        track.prepend(lastClone);
        track.append(firstClone);
        index = 0;
        physicalIndex = 1;
        track.style.transition = "none";
        track.style.transform = "translateX(-100%)";
        track.offsetHeight;
        track.style.transition = "";
        track.addEventListener("transitionend", () => {
          if (physicalIndex === slides.length + 1) {
            track.style.transition = "none";
            physicalIndex = 1;
            track.style.transform = "translateX(-100%)";
            track.offsetHeight;
            track.style.transition = "";
          } else if (physicalIndex === 0) {
            track.style.transition = "none";
            physicalIndex = slides.length;
            track.style.transform = `translateX(-${physicalIndex * 100}%)`;
            track.offsetHeight;
            track.style.transition = "";
          }
        });
        previous.hidden = next.hidden = false;
        previous.addEventListener("click", () => { move(-1); start(); });
        next.addEventListener("click", () => { move(1); start(); });
        start(true);
      }
    })
    .catch(() => {});
})();
