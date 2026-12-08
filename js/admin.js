(() => {
  const sidebarToggle = document.querySelector(".admin-sidebar-toggle");
  if (sidebarToggle) {
    sidebarToggle.addEventListener("click", () => {
      const isExpanded = sidebarToggle.getAttribute("aria-expanded") === "true";
      document.body.classList.toggle("admin-sidebar-collapsed", isExpanded);
      sidebarToggle.setAttribute("aria-expanded", String(!isExpanded));
      sidebarToggle.setAttribute("aria-label", isExpanded ? "Show sidebar" : "Hide sidebar");
    });
  }

  const passwordToggle = document.querySelector(".password-toggle");
  const passwordField = document.getElementById("admin-password");
  if (passwordToggle && passwordField) {
    passwordToggle.addEventListener("click", () => {
      const isVisible = passwordField.type === "text";
      passwordField.type = isVisible ? "password" : "text";
      passwordToggle.setAttribute("aria-pressed", String(!isVisible));
      passwordToggle.setAttribute("aria-label", isVisible ? "Show password" : "Hide password");
    });
  }

  const form = document.getElementById("blog-post-form");
  if (!form) return;

  const title = document.getElementById("blog-title-input");
  const slug = document.getElementById("blog-slug-input");
  const excerpt = document.getElementById("blog-excerpt-input");
  const body = document.getElementById("blog-body-input");
  const editor = document.getElementById("blog-body-editor");
  const status = document.getElementById("blog-status-input");
  const category = document.getElementById("category-input");
  const seoTitle = document.getElementById("seo-title-input");
  const seoDescription = document.getElementById("seo-description-input");
  const keyword = document.getElementById("focus-keyword-input");
  const thumbnail = document.getElementById("blog-thumbnail-input");
  const thumbnailAlt = form.querySelector('[name="post_thumbnail_alt"]');
  const slugPreview = document.getElementById("serp-url");
  let previewUrl = "";
  let savedRange = null;

  function cleanEditorHtml(html) {
    const template = document.createElement("template");
    template.innerHTML = html;
    template.content.querySelectorAll("script,style,iframe,object,embed,meta,link").forEach((node) => node.remove());
    const allowed = new Set(["P", "BR", "H1", "H2", "H3", "BLOCKQUOTE", "UL", "OL", "LI", "STRONG", "B", "EM", "I", "U", "S", "SUB", "SUP", "SPAN", "DIV", "HR", "FONT", "IMG", "FIGURE", "FIGCAPTION", "A", "IFRAME", "TABLE", "THEAD", "TBODY", "TR", "TH", "TD", "DETAILS", "SUMMARY"]);
    template.content.querySelectorAll("*").forEach((node) => {
      if (!allowed.has(node.tagName)) { node.replaceWith(...node.childNodes); return; }
      [...node.attributes].forEach((attribute) => {
        const allowedAttribute = attribute.name === "style"
          || (node.tagName === "FONT" && ["face", "size", "color"].includes(attribute.name))
          || (node.tagName === "IMG" && ["src", "alt"].includes(attribute.name))
          || (node.tagName === "A" && attribute.name === "href")
          || (node.tagName === "IFRAME" && attribute.name === "src");
        if (!allowedAttribute) node.removeAttribute(attribute.name);
      });
      if (node.tagName === "IMG") {
        const src = node.getAttribute("src") || "";
        if (!/^data:image\/(?:jpeg|png|webp);base64,[a-z\d+/=]+$/i.test(src) && !/^\/assets\/images\/blog\/[a-f\d]{32}\.(?:jpg|png|webp)$/i.test(src)) node.remove();
      }
      if (node.tagName === "A") {
        const href = node.getAttribute("href") || "";
        if (!/^(?:https:\/\/|mailto:)/i.test(href)) node.removeAttribute("href");
        else { node.setAttribute("target", "_blank"); node.setAttribute("rel", "noopener noreferrer"); }
      }
      if (node.tagName === "IFRAME") {
        const src = node.getAttribute("src") || "";
        if (!/^https:\/\/www\.youtube-nocookie\.com\/embed\/[\w-]{11}$/.test(src)) node.remove();
        else { node.setAttribute("title", "Embedded video"); node.setAttribute("loading", "lazy"); node.setAttribute("allowfullscreen", ""); }
      }
      if (node.tagName === "FONT") {
        const span = document.createElement("span");
        const face = node.getAttribute("face");
        const size = Number(node.getAttribute("size"));
        const colors = node.getAttribute("color");
        if (face) span.style.fontFamily = face;
        if (size) span.style.fontSize = `${[0, 10, 13, 16, 18, 24, 32, 48][size] || 16}px`;
        if (colors && /^#[\da-f]{3,8}$/i.test(colors)) span.style.color = colors;
        span.innerHTML = node.innerHTML;
        node.replaceWith(span);
      }
      if (node.hasAttribute("style")) {
        const safe = [];
        node.getAttribute("style").split(";").forEach((rule) => {
          const [property, ...parts] = rule.split(":");
          const value = parts.join(":").trim();
          if (!value) return;
          const key = (property || "").trim().toLowerCase();
          if (key === "text-align" && ["left", "center", "right", "justify"].includes(value)) safe.push(`${key}:${value}`);
          if (key === "font-family" && /^[a-zA-Z ,"'-]{1,80}$/.test(value)) safe.push(`${key}:${value}`);
          if (key === "font-size" && /^(?:[1-9]|[1-5][0-9])(?:px|pt)$/.test(value)) safe.push(`${key}:${value}`);
          if (key === "line-height" && /^(?:[1-3](?:\.\d{1,2})?|[1-3]00%)$/.test(value)) safe.push(`${key}:${value}`);
          if (["margin-top", "margin-bottom"].includes(key) && /^(?:0|[0-9]{1,2}(?:\.\d{1,2})?(?:px|rem))$/.test(value)) safe.push(`${key}:${value}`);
          if (key === "letter-spacing" && /^(?:0|[0-9](?:\.\d{1,2})?px)$/.test(value)) safe.push(`${key}:${value}`);
          if (key === "padding" && /^[0-9]{1,2}(?:px|rem)$/.test(value)) safe.push(`${key}:${value}`);
          if (key === "border" && /^1px solid #[\da-f]{6}$/i.test(value)) safe.push(`${key}:${value}`);
          if (key === "border-collapse" && value === "collapse") safe.push(`${key}:${value}`);
          if (key === "width" && /^(?:100%|[1-9][0-9]?%)$/.test(value)) safe.push(`${key}:${value}`);
          if (["color", "background-color"].includes(key) && /^#[\da-f]{3,8}$/i.test(value)) safe.push(`${key}:${value}`);
        });
        if (safe.length) node.setAttribute("style", safe.join(";")); else node.removeAttribute("style");
      }
    });
    return template.innerHTML;
  }

  function plainText(html) {
    const temporary = document.createElement("div");
    temporary.innerHTML = html.replace(/<\/(p|div|h[1-6]|li|blockquote)>/gi, "\n").replace(/<br\s*\/?\s*>/gi, "\n");
    return temporary.textContent || "";
  }
  function plainTextHtml(value) {
    return value.split(/\r\n?|\n/).map((line) => `<p>${escapeHtml(line) || "<br>"}</p>`).join("");
  }

  editor.innerHTML = cleanEditorHtml(body.value);
  if (!editor.textContent.trim() && body.value.trim() && !/<[a-z][\s\S]*>/i.test(body.value)) {
    editor.textContent = body.value;
    editor.innerHTML = editor.innerHTML.split(/\n{2,}/).map((part) => `<p>${part.replace(/\n/g, "<br>")}</p>`).join("");
  }

  const makeSlug = (value) => value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "")
    .replace(/[^a-z0-9]+/g, "-").replace(/^-+|-+$/g, "");
  const text = (node, value) => { if (node) node.textContent = value; };
  const wordsIn = (value) => (value.trim().match(/\b[\p{L}\p{N}]+(?:['’-][\p{L}\p{N}]+)*/gu) || []).length;

  function updateCounts() {
    const titleValue = title.value.trim();
    const excerptValue = excerpt.value.trim();
    const bodyValue = editor.innerText || editor.textContent || "";
    const words = wordsIn(bodyValue);
    text(document.getElementById("essential-char-count"), String(titleValue.length + excerptValue.length));
    text(document.getElementById("excerpt-count"), String(excerpt.value.length));
    text(document.getElementById("body-char-count"), String(bodyValue.length));
    text(document.getElementById("char-count"), String(bodyValue.length));
    text(document.getElementById("word-count"), String(words));
    text(document.getElementById("reading-time"), String(Math.max(1, Math.ceil(words / 200))));
    text(document.getElementById("seo-title-count"), `${(seoTitle.value.trim() || titleValue).length} / 70`);
    text(document.getElementById("seo-description-count"), `${(seoDescription.value.trim() || excerptValue).length} / 160`);
  }

  function updatePreview() {
    const titleValue = (seoTitle.value.trim() || title.value.trim()).slice(0, 60);
    const description = (seoDescription.value.trim() || excerpt.value.trim()).slice(0, 160);
    text(document.getElementById("serp-title"), titleValue || "Your article title will appear here");
    text(document.getElementById("serp-description"), description || "Add an excerpt to preview your article description in search results.");
    text(slugPreview, `example.com/blog.php?post=${slug.value.trim() || makeSlug(title.value) || "your-article"}`);
    text(document.getElementById("status-summary"), status.value === "published" ? "Published" : "Draft");
    text(document.getElementById("category-summary"), `📁 ${category.value.trim() || "General"}`);
    text(document.getElementById("word-title-display"), title.value.trim() || "Untitled Document");
    updateCounts();
    updateSeo();
  }

  function updateSeo() {
    const titleValue = title.value.trim();
    const bodyValue = editor.innerText || editor.textContent || "";
    const keywordValue = keyword.value.trim().toLowerCase();
    const words = wordsIn(bodyValue);
    const removeCurrent = Boolean(form.querySelector('[name="post_remove_thumbnail"]')?.checked);
    const hasThumbnail = Boolean((thumbnail.files && thumbnail.files.length) || (!removeCurrent && document.getElementById("thumbnail-preview").getAttribute("src")));
    const hasAlt = Boolean(thumbnailAlt.value.trim());
    const checks = {
      title: titleValue.length >= 20 && titleValue.length <= 70,
      keyword: Boolean(keywordValue && `${titleValue} ${bodyValue}`.toLowerCase().includes(keywordValue)),
      body: words >= 300,
      thumbnail: hasThumbnail && hasAlt,
      slug: Boolean(slug.value.trim() || makeSlug(titleValue)),
    };
    const weights = { title: 20, keyword: 15, body: 20, thumbnail: 15, slug: 10 };
    const earned = Object.keys(checks).reduce((sum, key) => sum + (checks[key] ? weights[key] : 0), 0);
    const maximum = Object.values(weights).reduce((sum, weight) => sum + weight, 0);
    const score = Math.round((earned / maximum) * 100);
    text(document.getElementById("seo-score"), String(score));
    text(document.getElementById("seo-summary"), score >= 80 ? "Good optimization" : score >= 50 ? "Almost there" : "Needs Optimization");
    text(document.getElementById("seo-audit-label"), score >= 80 ? "SEO looks good" : "Add article details to improve score");
    document.querySelectorAll("#seo-checklist [data-check]").forEach((item) => {
      item.classList.toggle("is-good", Boolean(checks[item.dataset.check]));
    });
  }

  title.addEventListener("input", updatePreview);
  slug.addEventListener("input", updatePreview);
  [excerpt, status, category, seoTitle, seoDescription, keyword, thumbnailAlt].forEach((field) => {
    field.addEventListener("input", updatePreview);
    field.addEventListener("change", updatePreview);
  });
  const removeThumbnail = form.querySelector('[name="post_remove_thumbnail"]');
  if (removeThumbnail) removeThumbnail.addEventListener("change", () => {
    if (!thumbnail.files.length) text(document.getElementById("thumbnail-summary"), removeThumbnail.checked ? "No Cover" : "Cover added");
    updatePreview();
  });

  document.querySelectorAll("[data-category]").forEach((button) => {
    button.addEventListener("click", () => { category.value = button.dataset.category || ""; updatePreview(); });
  });

  document.getElementById("copy-slug").addEventListener("click", async (event) => {
    const button = event.currentTarget;
    const value = slug.value.trim() || makeSlug(title.value);
    if (!value) return;
    try {
      await navigator.clipboard.writeText(value);
      button.textContent = "Copied!";
    } catch (_) {
      slug.focus(); slug.select(); document.execCommand("copy");
      button.textContent = "Copied!";
    }
    window.setTimeout(() => { button.textContent = "▣ Copy Slug"; }, 1400);
  });

  function rememberSelection() {
    const selection = window.getSelection();
    if (selection && selection.rangeCount && editor.contains(selection.anchorNode)) savedRange = selection.getRangeAt(0).cloneRange();
  }
  function restoreSelection() {
    editor.focus();
    if (savedRange) {
      const selection = window.getSelection();
      selection.removeAllRanges();
      selection.addRange(savedRange);
    }
  }
  function syncEditor() {
    body.value = editor.innerHTML;
    rememberSelection();
    updatePreview();
  }
  function insertHtml(html) {
    restoreSelection();
    document.execCommand("insertHTML", false, html);
    syncEditor();
  }
  function escapeHtml(value) {
    return value.replace(/[&<>"']/g, (character) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[character]);
  }
  function setFocusMode(enabled) {
    document.body.classList.toggle("word-focus-mode", enabled);
    const toggle = document.getElementById("word-focus-toggle");
    if (toggle) {
      toggle.setAttribute("aria-pressed", String(enabled));
      toggle.textContent = enabled ? "✣ Exit Focus" : "✣ Focus Mode";
    }
  }
  editor.addEventListener("keyup", rememberSelection);
  editor.addEventListener("mouseup", rememberSelection);
  editor.addEventListener("input", () => {
    const selection = window.getSelection();
    const anchor = selection?.anchorNode;
    const block = anchor ? (anchor.nodeType === 1 ? anchor : anchor.parentElement)?.closest("p,h1,h2,h3,blockquote,li,td,th,summary") : null;
    if (block && editor.contains(block)) {
      if (!block.style.fontFamily) block.style.fontFamily = fontThemes[activeTheme].family;
      if (activeTheme === "accessible" && !block.style.fontSize) block.style.fontSize = fontThemes[activeTheme].size;
      if (!block.style.lineHeight) block.style.lineHeight = activeLineHeight;
      if (!block.style.marginBottom) block.style.marginBottom = activeParagraphGap;
      if (activeLetterSpacing !== "0" && !block.style.letterSpacing) block.style.letterSpacing = activeLetterSpacing;
    }
    body.value = editor.innerHTML;
    updatePreview();
  });
  editor.addEventListener("paste", (event) => {
    event.preventDefault();
    rememberSelection();
    const clipboard = event.clipboardData;
    if (!clipboard) return;
    const pastedHtml = clipboard.getData("text/html");
    const cleanedHtml = pastedHtml ? cleanEditorHtml(pastedHtml) : "";
    const pastedText = clipboard.getData("text/plain") || (pastedHtml ? plainText(pastedHtml) : "");
    if (cleanedHtml || pastedText) insertHtml(cleanedHtml || plainTextHtml(pastedText));
  });
  document.querySelectorAll("[data-word-command]").forEach((button) => {
    button.addEventListener("mousedown", (event) => event.preventDefault());
    button.addEventListener("click", async () => {
      const command = button.dataset.wordCommand;
      if (command === "wide") { document.body.classList.toggle("word-wide-mode"); return; }
      if (command === "focus") { setFocusMode(!document.body.classList.contains("word-focus-mode")); return; }
      if (command === "paste") {
        try { restoreSelection(); document.execCommand("insertText", false, await navigator.clipboard.readText()); }
        catch (_) {
          const pasted = window.prompt("Paste plain text here");
          if (pasted !== null) { restoreSelection(); document.execCommand("insertText", false, pasted); }
        }
        updatePreview(); return;
      }
      if (command === "clean") { editor.innerHTML = cleanEditorHtml(editor.innerHTML); }
      else if (command === "clear") document.execCommand("removeFormat", false, null);
      else if (command === "paint") {
        restoreSelection();
        if (savedRange && !savedRange.collapsed) {
          const selected = savedRange.cloneContents();
          const wrapper = document.createElement("span");
          wrapper.style.fontFamily = getComputedStyle(editor.querySelector("*" ) || editor).fontFamily;
          wrapper.style.fontSize = getComputedStyle(editor.querySelector("*" ) || editor).fontSize;
          wrapper.append(selected);
          savedRange.deleteContents(); savedRange.insertNode(wrapper);
        }
      } else { restoreSelection(); document.execCommand(command, false, null); }
      body.value = editor.innerHTML; updatePreview();
    });
  });
  document.querySelectorAll("[data-word-select]").forEach((select) => {
    select.addEventListener("change", () => {
      restoreSelection();
      if (select.dataset.wordSelect === "font") document.execCommand("fontName", false, select.value);
      if (select.dataset.wordSelect === "size") document.execCommand("fontSize", false, select.value);
      if (select.dataset.wordSelect === "spacing") {
        const selection = window.getSelection();
        const block = selection && selection.anchorNode ? (selection.anchorNode.nodeType === 1 ? selection.anchorNode : selection.anchorNode.parentElement)?.closest("p,h1,h2,h3,blockquote,li") : null;
        if (block && editor.contains(block)) block.style.lineHeight = select.value;
      }
      if (select.dataset.wordSelect === "style") document.execCommand("formatBlock", false, select.value);
      body.value = editor.innerHTML; updatePreview();
    });
  });
  document.querySelectorAll("[data-word-style]").forEach((button) => {
    button.addEventListener("mousedown", (event) => event.preventDefault());
    button.addEventListener("click", () => { restoreSelection(); document.execCommand("formatBlock", false, button.dataset.wordStyle); body.value = editor.innerHTML; updatePreview(); });
  });
  document.querySelectorAll("[data-word-color]").forEach((input) => {
    input.addEventListener("input", () => { restoreSelection(); document.execCommand(input.dataset.wordColor, false, input.value); body.value = editor.innerHTML; updatePreview(); });
  });
  const wordToolbars = {
    home: document.querySelector(".word-home-toolbar"),
    insert: document.querySelector(".word-insert-toolbar"),
    layout: document.querySelector(".word-layout-toolbar"),
    tools: document.querySelector(".word-more-toolbar"),
    styles: document.querySelector(".word-formatting-toolbar"),
    structure: document.querySelector(".word-structure-toolbar"),
  };
  function selectWordTab(selectedTab) {
    const activeToolbar = wordToolbars[selectedTab];
    if (!activeToolbar) return;
    document.querySelectorAll("[data-word-tab]").forEach((item) => {
      const active = item.dataset.wordTab === selectedTab;
      item.classList.toggle("is-active", active);
      item.setAttribute("aria-selected", String(active));
    });
    Object.entries(wordToolbars).forEach(([name, toolbar]) => {
      toolbar.hidden = name !== selectedTab;
    });
  }
  document.querySelectorAll("[data-word-tab]").forEach((tab) => {
    tab.addEventListener("click", () => {
      const selectedTab = tab.dataset.wordTab;
      if (!wordToolbars[selectedTab]) return;
      selectWordTab(selectedTab);
    });
  });
  selectWordTab("home");
  const fontThemes = {
    office: { family: '"Calibri", Arial, sans-serif', size: "16px" },
    classic: { family: '"Georgia", "Times New Roman", serif', size: "17px" },
    modern: { family: 'Arial, Helvetica, sans-serif', size: "16px" },
    accessible: { family: 'Arial, Helvetica, sans-serif', size: "18px" },
  };
  let activeTheme = "office";
  let activeLineHeight = "1.85";
  let activeParagraphGap = "1rem";
  let activeLetterSpacing = "0";
  function contentBlocks() {
    return [...editor.querySelectorAll("p,h1,h2,h3,blockquote,li,td,th,summary")];
  }
  function applyLineHeight(value) {
    const blocks = contentBlocks();
    (blocks.length ? blocks : [editor]).forEach((block) => { block.style.lineHeight = value; });
  }
  function applyParagraphGap(value) {
    const blocks = [...editor.querySelectorAll("p,li,blockquote,td,th")];
    (blocks.length ? blocks : [editor]).forEach((block) => { block.style.marginBottom = value; });
  }
  function applyTheme(value) {
    activeTheme = fontThemes[value] ? value : "office";
    const theme = fontThemes[activeTheme];
    editor.style.fontFamily = theme.family;
    editor.style.fontSize = theme.size;
    editor.querySelectorAll("*").forEach((node) => {
      node.style.fontFamily = theme.family;
      node.style.fontSize = theme.size;
    });
  }
  function fixTables() {
    editor.querySelectorAll("table").forEach((table) => {
      table.style.width = "100%";
      table.style.borderCollapse = "collapse";
      table.querySelectorAll("th,td").forEach((cell) => {
        cell.style.border = "1px solid #cbd5e1";
        cell.style.padding = "8px";
      });
    });
  }
  function removeExtraGaps() {
    editor.querySelectorAll("p,div").forEach((block) => {
      const hasContent = block.textContent.trim() || block.querySelector("img,iframe,table,hr,details,ul,ol");
      if (!hasContent && editor.contains(block)) block.remove();
    });
    editor.querySelectorAll("br + br").forEach((breakNode) => breakNode.remove());
  }
  document.querySelectorAll("[data-layout-select]").forEach((select) => {
    select.addEventListener("change", () => {
      if (select.dataset.layoutSelect === "theme") applyTheme(select.value);
      if (select.dataset.layoutSelect === "letter") {
        activeLetterSpacing = select.value;
        editor.style.letterSpacing = select.value;
        const blocks = contentBlocks();
        (blocks.length ? blocks : [editor]).forEach((block) => { block.style.letterSpacing = select.value; });
      }
      if (select.dataset.layoutSelect === "line") { activeLineHeight = select.value; applyLineHeight(select.value); }
      if (select.dataset.layoutSelect === "gap") { activeParagraphGap = select.value; applyParagraphGap(select.value); }
      syncEditor();
    });
  });
  document.querySelectorAll("[data-layout-action]").forEach((button) => {
    button.addEventListener("mousedown", (event) => event.preventDefault());
    button.addEventListener("click", () => {
      const action = button.dataset.layoutAction;
      if (action === "line-all") applyLineHeight(document.querySelector('[data-layout-select="line"]').value);
      if (action === "gap-all") applyParagraphGap(document.querySelector('[data-layout-select="gap"]').value);
      if (action === "tables") fixTables();
      if (action === "gaps") removeExtraGaps();
      if (action === "standardize") {
        editor.innerHTML = cleanEditorHtml(editor.innerHTML);
        removeExtraGaps();
        applyTheme(document.querySelector('[data-layout-select="theme"]').value);
        activeLineHeight = "1.5";
        activeParagraphGap = "1rem";
        applyLineHeight(activeLineHeight);
        applyParagraphGap(activeParagraphGap);
        fixTables();
        document.querySelector('[data-layout-select="line"]').value = "1.5";
        document.querySelector('[data-layout-select="gap"]').value = "1rem";
      }
      syncEditor();
    });
  });
  const inlineImage = document.getElementById("inline-image-upload");
  document.querySelectorAll("[data-insert]").forEach((button) => {
    button.addEventListener("mousedown", (event) => event.preventDefault());
    button.addEventListener("click", () => {
      const action = button.dataset.insert;
      if (action === "image") { inlineImage.click(); return; }
      if (action === "divider") { insertHtml("<hr><p><br></p>"); return; }
      if (action === "quote") { insertHtml("<blockquote><p>Write your quotation here.</p></blockquote><p><br></p>"); return; }
      if (action === "callout") { insertHtml("<blockquote><p><strong>Note:</strong> Add an important note for your readers.</p></blockquote><p><br></p>"); return; }
      if (action === "faq") { insertHtml("<details><summary>Frequently asked question</summary><p>Write the answer here.</p></details><p><br></p>"); return; }
      if (action === "table") {
        const rows = Number(window.prompt("Number of rows (1–10)", "3"));
        if (!Number.isInteger(rows) || rows < 1 || rows > 10) return;
        const columns = Number(window.prompt("Number of columns (1–6)", "3"));
        if (!Number.isInteger(columns) || columns < 1 || columns > 6) return;
        let html = "<table><thead><tr>";
        for (let column = 1; column <= columns; column += 1) html += `<th>Heading ${column}</th>`;
        html += "</tr></thead><tbody>";
        for (let row = 1; row < rows; row += 1) {
          html += "<tr>";
          for (let column = 1; column <= columns; column += 1) html += "<td>Type here</td>";
          html += "</tr>";
        }
        insertHtml(`${html}</tbody></table><p><br></p>`);
        return;
      }
      if (action === "link") {
        const selectedText = window.getSelection()?.toString() || "";
        const url = window.prompt("Enter a secure web link (https://) or email link (mailto:)", "https://");
        if (!url || !/^(https:\/\/|mailto:)/i.test(url.trim())) return;
        const label = selectedText || window.prompt("Link text", url.trim());
        if (!label) return;
        insertHtml(`<a href="${escapeHtml(url.trim())}">${escapeHtml(label)}</a>`);
        return;
      }
      if (action === "video") {
        const url = window.prompt("Paste a YouTube video URL");
        if (!url) return;
        const id = url.match(/(?:youtu\.be\/|youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/))([A-Za-z0-9_-]{11})/i)?.[1];
        if (!id) { window.alert("Please enter a valid YouTube link."); return; }
        insertHtml(`<figure class="blog-video"><iframe src="https://www.youtube-nocookie.com/embed/${id}" title="Embedded video" loading="lazy" allowfullscreen></iframe></figure><p><br></p>`);
      }
    });
  });
  inlineImage.addEventListener("change", () => {
    const file = inlineImage.files && inlineImage.files[0];
    inlineImage.value = "";
    if (!file) return;
    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type) || file.size > 5 * 1024 * 1024) {
      window.alert("Choose a JPG, PNG or WebP image smaller than 5 MB.");
      return;
    }
    const reader = new FileReader();
    reader.onload = () => insertHtml(`<figure><img src="${reader.result}" alt="Article image"><figcaption>Image caption</figcaption></figure><p><br></p>`);
    reader.readAsDataURL(file);
  });
  form.addEventListener("submit", () => {
    body.value = cleanEditorHtml(editor.innerHTML);
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && document.body.classList.contains("word-focus-mode")) setFocusMode(false);
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "s") {
      event.preventDefault();
      form.requestSubmit();
    }
  });

  thumbnail.addEventListener("change", () => {
    const file = thumbnail.files && thumbnail.files[0];
    const image = document.getElementById("thumbnail-preview");
    const placeholder = document.getElementById("thumbnail-placeholder");
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    if (file) {
      previewUrl = URL.createObjectURL(file);
      image.src = previewUrl;
      image.hidden = false;
      placeholder.hidden = true;
      text(document.getElementById("thumbnail-summary"), file.name);
    } else {
      image.hidden = true;
      placeholder.hidden = false;
      text(document.getElementById("thumbnail-summary"), "No Cover");
    }
    updatePreview();
  });

  updatePreview();
})();
