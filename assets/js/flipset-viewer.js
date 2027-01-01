/**
 * Flipset front-end viewer.
 *
 * Built from the ES modules in src/viewer by npm run build (bin/build-assets.js).
 * Edit those files, not this one.
 */
(() => {
  "use strict";
  // src/viewer/pdfjs.js
  var pdfjs = null;
  function loadPdfjs() {
    var flipset = window.Flipset;
    if (!flipset || typeof flipset.loadPdfjs !== "function") {
      var error = new Error("Flipset: the PDF.js loader is missing");
      error.name = "FlipsetUnsupportedBrowser";
      return Promise.reject(error);
    }
    return flipset.loadPdfjs().then(function(lib) {
      pdfjs = lib;
      return lib;
    });
  }

  // src/viewer/utils.js
  function $(sel, root) {
    return (root || document).querySelector(sel);
  }
  function isLowMemoryDevice() {
    var nav = window.navigator || {};
    var ua = nav.userAgent || "";
    return /Android|iPhone|iPad|iPod/i.test(ua) || /Macintosh/.test(ua) && nav.maxTouchPoints > 1;
  }
  function $$(sel, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(sel));
  }
  function clamp(n, min, max) {
    return Math.min(max, Math.max(min, n));
  }
  function passwordReasonIncorrect() {
    var responses = pdfjs.PasswordResponses;
    return responses && responses.INCORRECT_PASSWORD || 2;
  }
  function touchDistance(a, b) {
    var dx = a.clientX - b.clientX;
    var dy = a.clientY - b.clientY;
    return Math.sqrt(dx * dx + dy * dy);
  }
  function clearChildren(el) {
    if (!el) {
      return;
    }
    if (typeof el.replaceChildren === "function") {
      el.replaceChildren();
    } else {
      while (el.firstChild) {
        el.removeChild(el.firstChild);
      }
    }
  }
  function setChildren(el, child) {
    if (!el) {
      return;
    }
    clearChildren(el);
    if (child) {
      el.appendChild(child);
    }
  }

  // src/viewer/config.js
  var config = window.FlipsetConfig || {};
  var VIEW_MODES = ["page", "scroll", "spread", "flip"];

  // src/viewer/parts/core.js
  function setupCore(viewer) {
    var container = viewer.container;
    if (container.getAttribute("data-flipset-bound") === "1") {
      return false;
    }
    var fileUrl = container.getAttribute("data-file");
    viewer.fileUrl = fileUrl;
    if (!fileUrl) {
      return false;
    }
    viewer.activeTask = null;
    container.setAttribute("data-flipset-bound", "1");
    var i18n = config.i18n || {};
    viewer.i18n = i18n;
    var status = document.createElement("div");
    viewer.status = status;
    status.className = "flipset-status";
    status.setAttribute("role", "status");
    status.setAttribute("aria-live", "polite");
    status.textContent = i18n.loading || "Loading document…";
    container.appendChild(status);
  }

  // src/viewer/parts/loader.js
  function setupLoader(viewer) {
    var container = viewer.container;
    var i18n = viewer.i18n;
    var status = viewer.status;
    viewer.hideLoader = hideLoader;
    viewer.setProgress = setProgress;
    viewer.showLoader = showLoader;
    viewer.loader = null;
    function buildLoader() {
      var wrap = document.createElement("div");
      wrap.className = "flipset-loader";
      var sheet = document.createElement("div");
      sheet.className = "flipset-skeleton";
      sheet.setAttribute("aria-hidden", "true");
      ["is-title", "", "", "is-block", "", "is-short"].forEach(function(kind) {
        var line = document.createElement("span");
        line.className = "flipset-skeleton-line" + (kind ? " " + kind : "");
        sheet.appendChild(line);
      });
      var bar = document.createElement("div");
      bar.className = "flipset-progress";
      bar.setAttribute("role", "progressbar");
      bar.setAttribute("aria-label", i18n.loading || "Loading document…");
      bar.setAttribute("aria-valuemin", "0");
      bar.setAttribute("aria-valuemax", "100");
      var fill = document.createElement("span");
      fill.className = "flipset-progress-fill";
      bar.appendChild(fill);
      var text = document.createElement("div");
      text.className = "flipset-progress-text";
      text.setAttribute("aria-hidden", "true");
      wrap.appendChild(sheet);
      wrap.appendChild(bar);
      wrap.appendChild(text);
      return { wrap, bar, fill, text, percent: 0 };
    }
    function showLoader() {
      if (!viewer.loader) {
        viewer.loader = buildLoader();
      }
      viewer.loader.percent = 0;
      viewer.loader.bar.classList.add("is-indeterminate");
      viewer.loader.bar.removeAttribute("aria-valuenow");
      viewer.loader.fill.style.width = "";
      viewer.loader.text.textContent = i18n.loading || "Loading document…";
      viewer.loader.wrap.hidden = false;
      container.appendChild(viewer.loader.wrap);
      status.classList.add("is-quiet");
      status.hidden = false;
    }
    function hideLoader() {
      status.classList.remove("is-quiet");
      if (viewer.loader && viewer.loader.wrap.parentNode) {
        viewer.loader.wrap.parentNode.removeChild(viewer.loader.wrap);
      }
    }
    function formatBytes(bytes) {
      var mb = bytes >= 1048576;
      var value = bytes / (mb ? 1048576 : 1024);
      return value.toLocaleString(void 0, { maximumFractionDigits: mb ? 1 : 0 }) + (mb ? " MB" : " KB");
    }
    function setProgress(loaded, total) {
      if (!viewer.loader || !viewer.loader.wrap.parentNode || !(loaded > 0)) {
        return;
      }
      if (!(total > 0)) {
        viewer.loader.text.textContent = formatBytes(loaded);
        return;
      }
      viewer.loader.percent = Math.max(viewer.loader.percent, Math.min(99, Math.round(loaded / total * 100)));
      viewer.loader.bar.classList.remove("is-indeterminate");
      viewer.loader.bar.setAttribute("aria-valuenow", String(viewer.loader.percent));
      viewer.loader.fill.style.width = viewer.loader.percent + "%";
      var label = (i18n.loadingPct || "Loading %s…").replace("%s", viewer.loader.percent + "%");
      var amounts = (i18n.loadedOf || "%1$s of %2$s").replace("%1$s", formatBytes(Math.min(loaded, total))).replace("%2$s", formatBytes(total));
      viewer.loader.text.textContent = label + " · " + amounts;
    }
  }

  // src/viewer/parts/elements.js
  function setupElements(viewer) {
    var container = viewer.container;
    var toolbar = viewer.toolbar;
    var i18n = viewer.i18n;
    viewer.passwordForm = null;
    viewer.passwordInput = null;
    viewer.passwordError = null;
    viewer.passwordUpdate = null;
    var pagesEl = document.createElement("div");
    viewer.pagesEl = pagesEl;
    pagesEl.className = "flipset-pages is-page";
    pagesEl.addEventListener("click", function(e) {
      if (viewer.viewMode() !== "flip" || viewer.isNarrow() || viewer.flipBusy) {
        return;
      }
      if (e.target && e.target.closest && (e.target.closest("a") || e.target.closest("button") || e.target.closest(".flipset-text-layer"))) {
        var sel = window.getSelection();
        if (sel && sel.toString && sel.toString().trim().length > 0) {
          return;
        }
      }
      var rect = pagesEl.getBoundingClientRect();
      var clickX = e.clientX - rect.left;
      if (clickX >= rect.width * 0.45 && clickX <= rect.width * 0.55) {
        return;
      }
      var forward = clickX > rect.width / 2 !== state.rtl;
      if (forward && state.page < state.numPages) {
        viewer.nextPage();
      } else if (!forward && state.page > 1) {
        viewer.prevPage();
      }
    });
    container.appendChild(pagesEl);
    var backBtn = document.createElement("button");
    viewer.backBtn = backBtn;
    backBtn.type = "button";
    backBtn.className = "flipset-jump-back";
    backBtn.hidden = true;
    backBtn.setAttribute("aria-keyshortcuts", "Alt+ArrowLeft");
    backBtn.addEventListener("click", function() {
      viewer.goBackFromJump();
    });
    container.appendChild(backBtn);
    var textViewBtn = toolbar ? $(".flipset-textview", toolbar) : null;
    viewer.textViewBtn = textViewBtn;
    var textPanel = document.createElement("div");
    viewer.textPanel = textPanel;
    textPanel.className = "flipset-textview-panel";
    textPanel.hidden = true;
    textPanel.tabIndex = 0;
    textPanel.setAttribute("role", "region");
    textPanel.setAttribute("aria-label", i18n.textViewRegion || "Text view");
    container.appendChild(textPanel);
    pagesEl.addEventListener("pointerdown", function(e) {
      if (e.button === 0 && e.target && e.target.closest && e.target.closest(".flipset-text-layer")) {
        container.classList.add("is-selecting");
      }
    });
    var endSelecting = function() {
      container.classList.remove("is-selecting");
    };
    document.addEventListener("pointerup", endSelecting);
    document.addEventListener("pointercancel", endSelecting);
    var LIGATURES = { "ﬀ": "ff", "ﬁ": "fi", "ﬂ": "fl", "ﬃ": "ffi", "ﬄ": "ffl", "ﬅ": "st", "ﬆ": "st" };
    container.addEventListener("copy", function(e) {
      var sel = window.getSelection ? window.getSelection() : null;
      if (!sel || sel.isCollapsed || !e.clipboardData || !pagesEl.contains(sel.anchorNode)) {
        return;
      }
      var text = sel.toString().replace(/[\u0000\u00ad]/g, "").replace(/[\ufb00-\ufb06]/g, function(ch) {
        return LIGATURES[ch];
      }).replace(/[ \t]+\n/g, "\n").replace(/\n{3,}/g, "\n\n");
      if (!text) {
        return;
      }
      e.clipboardData.setData("text/plain", text);
      e.preventDefault();
    });
    var side = document.createElement("aside");
    viewer.side = side;
    side.className = "flipset-side";
    side.hidden = true;
    side.setAttribute("data-mode", "");
    var sideHead = document.createElement("div");
    sideHead.className = "flipset-side-head";
    var sideTitle = document.createElement("span");
    viewer.sideTitle = sideTitle;
    sideTitle.className = "flipset-side-title";
    var sideClose = document.createElement("button");
    viewer.sideClose = sideClose;
    sideClose.type = "button";
    sideClose.className = "flipset-side-close";
    sideClose.setAttribute("aria-label", i18n.closePanel || "Close panel");
    sideClose.textContent = "×";
    sideHead.appendChild(sideTitle);
    sideHead.appendChild(sideClose);
    var tocPanel = document.createElement("div");
    viewer.tocPanel = tocPanel;
    tocPanel.className = "flipset-toc-panel";
    tocPanel.setAttribute("role", "navigation");
    tocPanel.setAttribute("aria-label", i18n.outlineNav || "Document outline");
    tocPanel.hidden = true;
    var thumbsPanel = document.createElement("div");
    viewer.thumbsPanel = thumbsPanel;
    thumbsPanel.className = "flipset-thumbs-panel";
    thumbsPanel.setAttribute("role", "navigation");
    thumbsPanel.setAttribute("aria-label", i18n.thumbsNav || i18n.thumbs || "Page thumbnails");
    thumbsPanel.hidden = true;
    side.appendChild(sideHead);
    side.appendChild(tocPanel);
    side.appendChild(thumbsPanel);
    container.appendChild(side);
    var initialView = container.getAttribute("data-view") || "page";
    if (VIEW_MODES.indexOf(initialView) === -1) {
      initialView = "page";
    }
    var state = {
      pdf: null,
      page: 1,
      numPages: 1,
      zoom: 1,
      fitMode: "page",
      rotation: 0,
      textCache: {},
      query: "",
      findHits: [],
      findAt: 0,
      findQuery: "",
      thumbCache: {},
      thumbPromise: {},
      labels: null,
      // The PDF's own page labels (i, ii, 1, A-1), or null when it has none worth showing.
      rtl: false,
      // A right-to-left book: first page on the right, turns go from left to right.
      viewMode: initialView,
      tool: "select",
      presentation: false,
      autoflip: false,
      // The slideshow is playing.
      textView: false,
      // The page is shown as text (see setTextView).
      slotSize: null
    };
    viewer.state = state;
    viewer.slots = [];
    viewer.flipBusy = false;
    viewer.flipStage = null;
    viewer.flipRaf = 0;
    viewer.flipTimers = [];
    viewer.pageObserver = null;
    viewer.thumbObserver = null;
    viewer.thumbFollow = false;
    ["wheel", "pointerdown", "touchstart", "keydown"].forEach(function(type) {
      thumbsPanel.addEventListener(type, function() {
        viewer.thumbFollow = false;
      }, { passive: true });
    });
    viewer.persistTimer = null;
    var panelGroup = toolbar ? $(".flipset-panel-group", toolbar) : null;
    viewer.panelGroup = panelGroup;
    var tocBtn = toolbar ? $(".flipset-toc", toolbar) : null;
    viewer.tocBtn = tocBtn;
    var thumbsBtn = toolbar ? $(".flipset-thumbs", toolbar) : null;
    viewer.thumbsBtn = thumbsBtn;
    if (container.id) {
      tocPanel.id = container.id + "-toc";
      thumbsPanel.id = container.id + "-thumbs";
      if (tocBtn) {
        tocBtn.setAttribute("aria-controls", tocPanel.id);
      }
      if (thumbsBtn) {
        thumbsBtn.setAttribute("aria-controls", thumbsPanel.id);
      }
    }
    var themeToggleBtn = toolbar ? $(".flipset-theme-toggle", toolbar) : null;
    viewer.themeToggleBtn = themeToggleBtn;
    var shareBtn = toolbar ? $(".flipset-share-btn", toolbar) : null;
    viewer.shareBtn = shareBtn;
    var shortcutsBtn = toolbar ? $(".flipset-shortcuts-btn", toolbar) : null;
    viewer.shortcutsBtn = shortcutsBtn;
    var prevBtn = toolbar ? $(".flipset-prev", toolbar) : null;
    viewer.prevBtn = prevBtn;
    var nextBtn = toolbar ? $(".flipset-next", toolbar) : null;
    viewer.nextBtn = nextBtn;
    var pageInput = toolbar ? $(".flipset-page-input", toolbar) : null;
    viewer.pageInput = pageInput;
    var pageCount = toolbar ? $(".flipset-page-count", toolbar) : null;
    viewer.pageCount = pageCount;
    var zoomInBtn = toolbar ? $(".flipset-zoom-in", toolbar) : null;
    viewer.zoomInBtn = zoomInBtn;
    var zoomOutBtn = toolbar ? $(".flipset-zoom-out", toolbar) : null;
    viewer.zoomOutBtn = zoomOutBtn;
    var zoomLabel = toolbar ? $(".flipset-zoom-label", toolbar) : null;
    viewer.zoomLabel = zoomLabel;
    var fitBtn = toolbar ? $(".flipset-fit", toolbar) : null;
    viewer.fitBtn = fitBtn;
    var downloadBtn = toolbar ? $(".flipset-download", toolbar) : null;
    viewer.downloadBtn = downloadBtn;
    var rotateBtn = toolbar ? $(".flipset-rotate", toolbar) : null;
    viewer.rotateBtn = rotateBtn;
    var viewBtn = toolbar ? $(".flipset-view", toolbar) : null;
    viewer.viewBtn = viewBtn;
    var panBtn = toolbar ? $(".flipset-pan", toolbar) : null;
    viewer.panBtn = panBtn;
    var printBtn = toolbar ? $(".flipset-print", toolbar) : null;
    viewer.printBtn = printBtn;
    var presentBtn = toolbar ? $(".flipset-present", toolbar) : null;
    viewer.presentBtn = presentBtn;
    var autoflipBtn = toolbar ? $(".flipset-autoflip", toolbar) : null;
    viewer.autoflipBtn = autoflipBtn;
    var fsBtn = toolbar ? $(".flipset-fs", toolbar) : null;
    viewer.fsBtn = fsBtn;
    var moreBtn = toolbar ? $(".flipset-more", toolbar) : null;
    viewer.moreBtn = moreBtn;
    var findInput = toolbar ? $(".flipset-find-input", toolbar) : null;
    viewer.findInput = findInput;
    var findPrev = toolbar ? $(".flipset-find-prev", toolbar) : null;
    viewer.findPrev = findPrev;
    var findNext = toolbar ? $(".flipset-find-next", toolbar) : null;
    viewer.findNext = findNext;
    var findStatus = toolbar ? $(".flipset-find-status", toolbar) : null;
    viewer.findStatus = findStatus;
    var pageLive = toolbar ? $(".flipset-page-live", toolbar) : null;
    viewer.pageLive = pageLive;
    var shell = container.closest ? container.closest(".flipset-shell") : container.parentNode;
    viewer.shell = shell;
    var shortcutsModal = shell ? $(".flipset-shortcuts-modal", shell) : null;
    viewer.shortcutsModal = shortcutsModal;
    var shareModal = shell ? $(".flipset-share-modal", shell) : null;
    viewer.shareModal = shareModal;
    var shareInput = shareModal ? $(".flipset-share-input", shareModal) : null;
    viewer.shareInput = shareInput;
    var shareCopyBtn = shareModal ? $(".flipset-share-copy", shareModal) : null;
    viewer.shareCopyBtn = shareCopyBtn;
    var sharePageCheck = shareModal ? $(".flipset-share-page-check", shareModal) : null;
    viewer.sharePageCheck = sharePageCheck;
    var shareCurrPage = shareModal ? $(".flipset-share-curr-page", shareModal) : null;
    viewer.shareCurrPage = shareCurrPage;
  }

  // src/viewer/parts/theme.js
  function setupTheme(viewer) {
    var container = viewer.container;
    var shell = viewer.shell;
    viewer.applyTheme = applyTheme;
    viewer.cycleTheme = cycleTheme;
    var THEMES = ["light", "dark", "sepia", "contrast"];
    var SKINS = THEMES.concat("auto");
    var THEME_KEY = "flipset_theme_choice";
    var currentTheme = function() {
      try {
        var saved = window.localStorage.getItem(THEME_KEY);
        if (saved && THEMES.indexOf(saved) !== -1) {
          return saved;
        }
      } catch (e) {
      }
      return container.getAttribute("data-theme") || "light";
    }();
    function applyTheme(t) {
      if (!shell || SKINS.indexOf(t) === -1) {
        return;
      }
      SKINS.forEach(function(name) {
        shell.classList.remove("flipset-theme-" + name);
      });
      shell.classList.add("flipset-theme-" + t);
      currentTheme = t;
    }
    applyTheme(currentTheme);
    function cycleTheme() {
      var shown = currentTheme;
      if ("auto" === shown) {
        shown = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light";
      }
      applyTheme(THEMES[(THEMES.indexOf(shown) + 1) % THEMES.length]);
      try {
        window.localStorage.setItem(THEME_KEY, currentTheme);
      } catch (e) {
      }
    }
  }

  // src/viewer/parts/modals.js
  function setupModals(viewer) {
    var container = viewer.container;
    var moreBtn = viewer.moreBtn;
    var shareModal = viewer.shareModal;
    var shortcutsModal = viewer.shortcutsModal;
    viewer.closeModal = closeModal;
    viewer.openModal = openModal;
    viewer.trapModalTab = trapModalTab;
    var modalOpener = null;
    function openModal(modal) {
      if (!modal) {
        return;
      }
      modalOpener = document.activeElement;
      modal.hidden = false;
      var closeBtn = $(".flipset-modal-close", modal);
      if (closeBtn) {
        closeBtn.focus();
      }
    }
    function closeModal(modal) {
      if (!modal || modal.hidden) {
        return;
      }
      var hadFocus = modal.contains(document.activeElement);
      modal.hidden = true;
      if (!hadFocus) {
        return;
      }
      var back = modalOpener;
      if (!back || !document.contains(back) || back.offsetParent === null) {
        back = moreBtn && moreBtn.offsetParent !== null ? moreBtn : container;
      }
      if (back && typeof back.focus === "function") {
        back.focus();
      }
      modalOpener = null;
    }
    function trapModalTab(modal) {
      if (!modal) {
        return;
      }
      modal.addEventListener("keydown", function(e) {
        if (e.key === "Escape" || e.key === "?" && modal === shortcutsModal && e.target.tagName !== "INPUT") {
          e.preventDefault();
          e.stopPropagation();
          closeModal(modal);
          return;
        }
        if (e.key !== "Tab") {
          return;
        }
        var items = $$('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])', modal).filter(function(el) {
          return !el.disabled && el.offsetParent !== null;
        });
        if (!items.length) {
          return;
        }
        var first = items[0];
        var last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        } else if (!modal.contains(document.activeElement)) {
          e.preventDefault();
          first.focus();
        }
      });
    }
    function closeAllModals() {
      closeModal(shortcutsModal);
      closeModal(shareModal);
    }
  }

  // src/viewer/parts/share.js
  function setupShare(viewer) {
    var i18n = viewer.i18n;
    var shareCopyBtn = viewer.shareCopyBtn;
    var shareCurrPage = viewer.shareCurrPage;
    var shareInput = viewer.shareInput;
    var shareModal = viewer.shareModal;
    var sharePageCheck = viewer.sharePageCheck;
    var state = viewer.state;
    viewer.copyShareLink = copyShareLink;
    viewer.updateShareModal = updateShareModal;
    function getShareUrl() {
      var base = window.location.origin + window.location.pathname + window.location.search;
      var incPage = sharePageCheck ? sharePageCheck.checked : true;
      return incPage ? base + "#page=" + state.page : base;
    }
    function updateShareModal() {
      if (!shareModal) {
        return;
      }
      if (shareCurrPage) {
        shareCurrPage.textContent = String(state.page);
      }
      var url = getShareUrl();
      if (shareInput) {
        shareInput.value = url;
      }
      var encoded = encodeURIComponent(url);
      var docTitle = encodeURIComponent(document.title || "PDF Document");
      var xBtn = $(".flipset-share-x", shareModal);
      var fbBtn = $(".flipset-share-fb", shareModal);
      var liBtn = $(".flipset-share-linkedin", shareModal);
      var waBtn = $(".flipset-share-wa", shareModal);
      var emBtn = $(".flipset-share-email", shareModal);
      if (xBtn) {
        xBtn.href = "https://twitter.com/intent/tweet?url=" + encoded + "&text=" + docTitle;
      }
      if (fbBtn) {
        fbBtn.href = "https://www.facebook.com/sharer/sharer.php?u=" + encoded;
      }
      if (liBtn) {
        liBtn.href = "https://www.linkedin.com/sharing/share-offsite/?url=" + encoded;
      }
      if (waBtn) {
        waBtn.href = "https://api.whatsapp.com/send?text=" + docTitle + "%20" + encoded;
      }
      if (emBtn) {
        emBtn.href = "mailto:?subject=" + docTitle + "&body=" + encoded;
      }
    }
    function copyShareLink() {
      if (!shareInput) {
        return;
      }
      var text = shareInput.value;
      var btnText = shareCopyBtn ? $(".flipset-share-copy-text", shareCopyBtn) : null;
      var oldText = btnText ? btnText.textContent : "Copy";
      function showSuccess() {
        if (btnText) {
          btnText.textContent = i18n.copied || "Copied!";
          window.setTimeout(function() {
            btnText.textContent = oldText;
          }, 2e3);
        }
      }
      if (window.navigator && window.navigator.clipboard && window.isSecureContext) {
        window.navigator.clipboard.writeText(text).then(showSuccess).catch(function() {
          fallbackCopy(text, showSuccess);
        });
      } else {
        fallbackCopy(text, showSuccess);
      }
    }
    function fallbackCopy(text, cb) {
      try {
        shareInput.focus();
        shareInput.select();
        var ok = document.execCommand("copy");
        if (ok && cb) {
          cb();
        }
      } catch (e) {
      }
    }
  }

  // src/viewer/parts/view.js
  function setupView(viewer) {
    var container = viewer.container;
    var pagesEl = viewer.pagesEl;
    var shell = viewer.shell;
    var state = viewer.state;
    viewer.fitShellToBook = fitShellToBook;
    viewer.isNarrow = isNarrow;
    viewer.preferredView = preferredView;
    viewer.viewMode = viewMode;
    function preferredView() {
      return state.viewMode === "scroll" || state.viewMode === "spread" || state.viewMode === "flip" ? state.viewMode : "page";
    }
    function isNarrow() {
      var border = shell ? shell.offsetWidth - shell.clientWidth : 0;
      return container.clientWidth > 0 && container.clientWidth + border < 640;
    }
    var fitBook = !!(shell && shell.classList && shell.classList.contains("is-fit-book") && !(shell.closest && shell.closest(".flipset-lightbox")));
    viewer.fitBook = fitBook;
    var fitBookHeight = fitBook ? shell.style.height : "";
    viewer.firstPageSize = null;
    var canShrink = !!(shell && shell.classList && !fitBook && !shell.classList.contains("has-ratio") && !(shell.closest && shell.closest(".flipset-lightbox")));
    var phone = canShrink && window.matchMedia ? window.matchMedia("(max-width: 720px)") : null;
    viewer.wantsPhoneFit = function() {
      return !!(phone && phone.matches);
    };
    function fitPhone() {
      if (!canShrink || !viewer.firstPageSize || !pagesEl) {
        return;
      }
      var width = pagesEl.clientWidth;
      if (!viewer.wantsPhoneFit() || viewMode() !== "page" || width <= 0) {
        shell.style.removeProperty("--flipset-phone-height");
        return;
      }
      var cs = window.getComputedStyle(pagesEl);
      var padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
      var padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
      var turned = (state.rotation || 0) % 180 !== 0;
      var ratio = turned ? viewer.firstPageSize.w / viewer.firstPageSize.h : viewer.firstPageSize.h / viewer.firstPageSize.w;
      var bar = shell.querySelector(".flipset-chrome");
      var target = Math.max(420, Math.ceil((width - padX) * ratio + padY + (bar ? bar.offsetHeight : 0) + 2));
      shell.style.setProperty("--flipset-phone-height", target + "px");
    }
    function fitShellToBook() {
      if (!fitBook) {
        fitPhone();
        return;
      }
      if (!viewer.firstPageSize || !pagesEl) {
        return;
      }
      var mode = viewMode();
      if (mode === "scroll") {
        if (shell.style.height !== fitBookHeight) {
          shell.style.height = fitBookHeight;
        }
        return;
      }
      var cs = window.getComputedStyle(pagesEl);
      var padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
      var padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
      var across = mode === "spread" || mode === "flip" ? 2 : 1;
      var width = pagesEl.clientWidth - padX - (across === 2 ? 16 : 0);
      if (width <= 0) {
        return;
      }
      var turned = (state.rotation || 0) % 180 !== 0;
      var ratio = turned ? viewer.firstPageSize.w / viewer.firstPageSize.h : viewer.firstPageSize.h / viewer.firstPageSize.w;
      var chrome = shell.offsetHeight - container.offsetHeight;
      var target = Math.round(width / across * ratio + padY + chrome);
      if (target > 0 && Math.abs(target - shell.offsetHeight) > 1) {
        shell.style.height = target + "px";
      }
    }
    function viewMode() {
      var mode = preferredView();
      if ((mode === "spread" || mode === "flip") && isNarrow()) {
        return "page";
      }
      return mode;
    }
    var DOUBLE_TAP_ZOOM = 2;
    viewer.DOUBLE_TAP_ZOOM = DOUBLE_TAP_ZOOM;
  }

  // src/viewer/parts/persist.js
  function setupPersist(viewer) {
    var container = viewer.container;
    var fileUrl = viewer.fileUrl;
    var state = viewer.state;
    viewer.pageFromHash = pageFromHash;
    viewer.persistLocation = persistLocation;
    viewer.persistZoom = persistZoom;
    viewer.restoreZoom = restoreZoom;
    viewer.resumeKey = resumeKey;
    var storeKey = container.getAttribute("data-resume-key") || fileUrl;
    function resumeKey() {
      return "flipset:page:" + storeKey;
    }
    function zoomKey() {
      return "flipset:zoom:" + storeKey;
    }
    function persistZoom() {
      if (container.getAttribute("data-resume") === "0") {
        return;
      }
      try {
        window.localStorage.setItem(zoomKey(), state.fitMode + "|" + String(Math.round(state.zoom * 100) / 100));
      } catch (err) {
      }
    }
    function restoreZoom() {
      if (container.getAttribute("data-resume") === "0" || viewer.autoSecs > 0) {
        return;
      }
      try {
        var parts = String(window.localStorage.getItem(zoomKey()) || "").split("|");
        var zoom = parseFloat(parts[1]);
        if (parts[0] === "none" && isFinite(zoom) && zoom >= 0.4 && zoom <= 3) {
          state.fitMode = "none";
          state.zoom = zoom;
        } else if (parts[0] === "width") {
          state.fitMode = "width";
        }
      } catch (err) {
      }
    }
    function pageFromHash() {
      var hash = window.location.hash || "";
      var match = hash.match(/^#(?:flipset-)?page=(\d+)/i);
      if (match) {
        return parseInt(match[1], 10);
      }
      return 0;
    }
    function persistLocation() {
      window.clearTimeout(viewer.persistTimer);
      viewer.persistTimer = window.setTimeout(function() {
        if (container.getAttribute("data-hash") !== "0") {
          var cur = window.location.hash || "";
          var allowed = !cur || /^#(?:flipset-)?page=\d+/i.test(cur);
          if (allowed && window.history && window.history.replaceState) {
            var next = "#page=" + state.page;
            if (cur !== next) {
              window.history.replaceState(null, "", window.location.pathname + window.location.search + next);
            }
          }
        }
        if (container.getAttribute("data-resume") !== "0") {
          try {
            window.localStorage.setItem(resumeKey(), String(state.page));
          } catch (err) {
          }
        }
      }, 80);
    }
  }

  // src/viewer/parts/events.js
  function setupEvents(viewer) {
    var container = viewer.container;
    var fileUrl = viewer.fileUrl;
    var state = viewer.state;
    viewer.dispatchEvent = dispatchEvent;
    viewer.dispatchPage = dispatchPage;
    function dispatchEvent(name, detail) {
      var evDetail = { fileUrl };
      if (detail && typeof detail === "object") {
        for (var k in detail) {
          if (Object.prototype.hasOwnProperty.call(detail, k)) {
            evDetail[k] = detail[k];
          }
        }
      }
      container.dispatchEvent(
        new CustomEvent(name, {
          bubbles: true,
          detail: evDetail
        })
      );
    }
    function dispatchPage() {
      dispatchEvent("flipset:pagechange", { page: state.page, numPages: state.numPages });
    }
  }

  // src/viewer/parts/toolbar.js
  function setupToolbar(viewer) {
    var container = viewer.container;
    var findStatus = viewer.findStatus;
    var fitBtn = viewer.fitBtn;
    var i18n = viewer.i18n;
    var nextBtn = viewer.nextBtn;
    var pageCount = viewer.pageCount;
    var pageInput = viewer.pageInput;
    var pageLive = viewer.pageLive;
    var preferredView = viewer.preferredView;
    var prevBtn = viewer.prevBtn;
    var state = viewer.state;
    var thumbsPanel = viewer.thumbsPanel;
    var viewBtn = viewer.viewBtn;
    var zoomLabel = viewer.zoomLabel;
    viewer.highlightCurrentThumb = highlightCurrentThumb;
    viewer.holdFocus = holdFocus;
    viewer.labelFor = labelFor;
    viewer.pageFromInput = pageFromInput;
    viewer.setPageLabels = setPageLabels;
    viewer.showCurrentThumb = showCurrentThumb;
    viewer.updateFindStatus = updateFindStatus;
    viewer.updateToolbar = updateToolbar;
    viewer.updateViewButton = updateViewButton;
    function highlightCurrentThumb() {
      $$(".flipset-thumb", thumbsPanel).forEach(function(el) {
        var current = Number(el.getAttribute("data-page")) === state.page;
        el.classList.toggle("is-current", current);
        if (current) {
          el.setAttribute("aria-current", "page");
        } else {
          el.removeAttribute("aria-current");
        }
      });
    }
    function holdFocus(leaving) {
      if (leaving && leaving.contains(document.activeElement)) {
        container.focus({ preventScroll: true });
      }
    }
    function showCurrentThumb() {
      var current = $(".flipset-thumb.is-current", thumbsPanel);
      if (!current || thumbsPanel.hidden) {
        return;
      }
      viewer.thumbFollow = true;
      var box = thumbsPanel.getBoundingClientRect();
      var item = current.getBoundingClientRect();
      if (item.top < box.top) {
        thumbsPanel.scrollTop -= box.top - item.top + 8;
      } else if (item.bottom > box.bottom) {
        thumbsPanel.scrollTop += Math.min(item.bottom - box.bottom + 8, item.top - box.top);
      }
    }
    function viewLabel() {
      var mode = preferredView();
      if (mode === "scroll") {
        return i18n.viewScroll || "Continuous scroll";
      }
      if (mode === "spread") {
        return i18n.viewSpread || "Two-page spread";
      }
      if (mode === "flip") {
        return i18n.viewFlip || "3D FlipBook";
      }
      return i18n.viewPage || "Single page";
    }
    function updateViewButton() {
      if (!viewBtn) {
        return;
      }
      var label = viewLabel();
      viewBtn.setAttribute("title", label);
      var shown = viewBtn.querySelector("span");
      viewBtn.setAttribute("aria-label", shown && shown.textContent.trim() ? shown.textContent.trim() + ": " + label : label);
      viewBtn.classList.toggle("is-active", preferredView() !== "page");
    }
    function updateFindStatus() {
      if (!findStatus) {
        return;
      }
      if (!state.query) {
        findStatus.hidden = true;
        findStatus.textContent = "";
        return;
      }
      findStatus.hidden = false;
      if (!state.findHits.length) {
        findStatus.textContent = i18n.findNone || "No matches";
        return;
      }
      var tpl = i18n.findStatus || "%1$s of %2$s";
      findStatus.textContent = tpl.replace("%1$s", String(state.findAt + 1)).replace("%2$s", String(state.findHits.length));
    }
    function labelFor(n) {
      return state.labels && state.labels[n - 1] ? state.labels[n - 1] : String(n);
    }
    function pageFromInput(text) {
      var t = String(text).trim();
      var i;
      if (!t) {
        return state.page;
      }
      if (state.labels) {
        for (i = 0; i < state.labels.length; i++) {
          if (String(state.labels[i]).toLowerCase() === t.toLowerCase()) {
            return i + 1;
          }
        }
      }
      var n = parseInt(t, 10);
      return isNaN(n) ? state.page : n;
    }
    function setPageLabels(raw) {
      var useful = false;
      if (Array.isArray(raw) && raw.length === state.numPages) {
        useful = raw.some(function(l, i) {
          return l && String(l) !== String(i + 1);
        });
      }
      state.labels = useful ? raw.map(function(l, i) {
        return l ? String(l) : String(i + 1);
      }) : null;
      if (!state.labels) {
        return;
      }
      if (pageInput) {
        pageInput.type = "text";
        pageInput.removeAttribute("min");
        pageInput.removeAttribute("max");
        pageInput.setAttribute("autocomplete", "off");
        pageInput.setAttribute("spellcheck", "false");
      }
      $$(".flipset-thumb", thumbsPanel).forEach(function(btn) {
        var n = Number(btn.getAttribute("data-page"));
        var text = $(".flipset-thumb-label", btn);
        if (text) {
          text.textContent = labelFor(n);
        }
      });
      updateToolbar();
    }
    function updateToolbar() {
      if (pageInput) {
        pageInput.value = labelFor(state.page);
        if (!state.labels) {
          pageInput.max = String(state.numPages);
        }
      }
      viewer.updateScrubber();
      if (pageCount) {
        pageCount.textContent = String(state.numPages);
      }
      if (prevBtn) {
        prevBtn.disabled = state.page <= 1;
      }
      if (nextBtn) {
        nextBtn.disabled = state.page >= state.numPages;
      }
      if (zoomLabel) {
        if (state.fitMode === "page") {
          zoomLabel.textContent = i18n.fitPage || "Fit";
        } else if (state.fitMode === "width") {
          zoomLabel.textContent = i18n.fitWidth || "Width";
        } else {
          zoomLabel.textContent = Math.round(state.zoom * 100) + "%";
        }
      }
      if (fitBtn) {
        var widthMode = state.fitMode === "width";
        var nextIsWidth = state.fitMode === "page";
        fitBtn.classList.toggle("is-width", widthMode);
        fitBtn.setAttribute("title", nextIsWidth ? i18n.fitWidth || "Fit width" : i18n.fitPage || "Fit page");
        fitBtn.setAttribute("aria-label", fitBtn.getAttribute("title"));
      }
      if (pageLive) {
        var tpl = i18n.pageStatus || "Page %1$s of %2$s";
        var label = tpl.replace("%1$s", labelFor(state.page)).replace("%2$s", String(state.numPages));
        pageLive.textContent = label;
        container.setAttribute("aria-label", label);
      }
      viewer.slots.forEach(function(slot) {
        slot.canvas.setAttribute("aria-label", viewer.pageImageLabel(slot.pageNum));
      });
      updateViewButton();
      updateFindStatus();
      highlightCurrentThumb();
      viewer.renderTextView();
    }
  }

  // src/viewer/search-text.js
  var ACCENTS = /[\u0300-\u036f]/g;
  var HANGUL = /[\u1100-\u11ff\uac00-\ud7af]/;
  function foldChar(ch) {
    if (ch === "­" || ch === "​") {
      return "";
    }
    if (/\s/.test(ch)) {
      return " ";
    }
    if (ch === "‘" || ch === "’") {
      return "'";
    }
    if (ch === "“" || ch === "”") {
      return '"';
    }
    var plain = HANGUL.test(ch) ? ch : ch.normalize("NFKD").replace(ACCENTS, "");
    return plain.toLowerCase().replace(ACCENTS, "").replace(/\s+/g, " ");
  }
  function foldText(text) {
    var out = "";
    var map = [];
    var ends = [];
    var at = 0;
    Array.from(String(text || "")).forEach(function(ch) {
      var folded = foldChar(ch);
      var i;
      if (!folded && ch !== "­" && ch !== "​" && ends.length && ends[ends.length - 1] === at) {
        ends[ends.length - 1] = at + ch.length;
      }
      for (i = 0; i < folded.length; i++) {
        if (folded[i] === " " && (!out || out[out.length - 1] === " ")) {
          continue;
        }
        out += folded[i];
        map.push(at);
        ends.push(at + ch.length);
      }
      at += ch.length;
    });
    return { text: out, map, ends };
  }
  function foldQuery(query) {
    return foldText(query).text.trim();
  }
  function findAll(text, needle) {
    var found = [];
    var at = needle ? text.indexOf(needle) : -1;
    while (at !== -1) {
      found.push(at);
      at = text.indexOf(needle, at + needle.length);
    }
    return found;
  }

  // src/viewer/parts/highlight.js
  function setupHighlight(viewer) {
    var pagesEl = viewer.pagesEl;
    var state = viewer.state;
    viewer.highlightAll = highlightAll;
    viewer.highlightSlot = highlightSlot;
    viewer.pageText = pageText;
    viewer.findTarget = null;
    ["wheel", "touchstart", "pointerdown"].forEach(function(type) {
      pagesEl.addEventListener(type, function() {
        viewer.findTarget = null;
      }, { passive: true });
    });
    function pageText(n) {
      if (state.textCache[n] !== void 0) {
        return Promise.resolve(state.textCache[n]);
      }
      return state.pdf.getPage(n).then(function(page) {
        return page.getTextContent().then(function(tc) {
          var text = foldText((tc.items || []).map(function(item) {
            return (item.str || "") + (item.hasEOL ? "\n" : "");
          }).join("")).text;
          state.textCache[n] = text;
          return text;
        });
      });
    }
    function clearMarks(layerEl) {
      Array.prototype.forEach.call(layerEl.querySelectorAll("mark.flipset-hl"), function(mark) {
        var parent = mark.parentNode;
        while (mark.firstChild) {
          parent.insertBefore(mark.firstChild, mark);
        }
        parent.removeChild(mark);
        parent.normalize();
      });
    }
    function layerText(layerEl) {
      var nodes = [];
      var text = "";
      var walker = document.createTreeWalker(layerEl, window.NodeFilter.SHOW_TEXT | window.NodeFilter.SHOW_ELEMENT);
      var node;
      while (node = walker.nextNode()) {
        if (node.nodeType === 3) {
          nodes.push({ node, start: text.length, end: text.length + node.data.length });
          text += node.data;
        } else if (node.nodeName === "BR") {
          text += "\n";
        }
      }
      return { nodes, text };
    }
    function markRange(node, from, to, current) {
      var range = document.createRange();
      range.setStart(node, from);
      range.setEnd(node, to);
      var mark = document.createElement("mark");
      mark.className = "flipset-hl" + (current ? " is-current" : "");
      range.surroundContents(mark);
      return mark;
    }
    function markLayer(layerEl, needle, current) {
      clearMarks(layerEl);
      if (!needle) {
        return null;
      }
      var layer = layerText(layerEl);
      var folded = foldText(layer.text);
      var first = null;
      var pieces = [];
      var n = 0;
      findAll(folded.text, needle).forEach(function(at, index) {
        var start = folded.map[at];
        var end = folded.ends[at + needle.length - 1];
        while (n < layer.nodes.length && layer.nodes[n].end <= start) {
          n++;
        }
        var i;
        for (i = n; i < layer.nodes.length && layer.nodes[i].start < end; i++) {
          var item = layer.nodes[i];
          var from = Math.max(start, item.start) - item.start;
          var to = Math.min(end, item.end) - item.start;
          if (to > from) {
            pieces.push({ node: item.node, from, to, current: index === current });
          }
        }
      });
      pieces.reverse().forEach(function(piece) {
        var mark = markRange(piece.node, piece.from, piece.to, piece.current);
        if (piece.current) {
          first = mark;
        }
      });
      return first;
    }
    function showMark(mark) {
      var box = pagesEl.getBoundingClientRect();
      var r = mark.getBoundingClientRect();
      if (r.top < box.top + 8 || r.bottom > box.bottom - 8) {
        pagesEl.scrollTop += r.top + r.height / 2 - (box.top + box.height / 2);
      }
      if (r.left < box.left + 8 || r.right > box.right - 8) {
        pagesEl.scrollLeft += r.left + r.width / 2 - (box.left + box.width / 2);
      }
      mark.scrollIntoView({ block: "nearest", inline: "nearest" });
    }
    function highlightSlot(slot) {
      if (!slot || !slot.textLayer) {
        return;
      }
      var hit = state.findHits[state.findAt];
      var mark = markLayer(slot.textLayer, foldQuery(state.query), hit && hit.page === slot.pageNum ? hit.index : -1);
      if (mark && viewer.findTarget === hit) {
        viewer.findTarget = null;
        showMark(mark);
      }
    }
    function highlightAll() {
      viewer.slots.forEach(highlightSlot);
    }
  }

  // src/viewer/parts/sizing.js
  function setupSizing(viewer) {
    var container = viewer.container;
    var isNarrow = viewer.isNarrow;
    var pagesEl = viewer.pagesEl;
    var state = viewer.state;
    var viewMode = viewer.viewMode;
    viewer.rememberPageSize = rememberPageSize;
    viewer.scaleForPage = scaleForPage;
    viewer.scrollSlotSize = scrollSlotSize;
    function availableBox() {
      var cs = window.getComputedStyle(pagesEl);
      var padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
      var padY = (parseFloat(cs.paddingTop) || 0) + (parseFloat(cs.paddingBottom) || 0);
      var baseW = pagesEl && pagesEl.clientWidth ? pagesEl.clientWidth : container.clientWidth;
      var baseH = pagesEl && pagesEl.clientHeight ? pagesEl.clientHeight : container.clientHeight;
      var w = Math.max(40, baseW - padX);
      var h = Math.max(40, baseH - padY);
      var currentMode = viewMode();
      if ((currentMode === "spread" || currentMode === "flip") && !isNarrow()) {
        w = Math.max(40, (w - 16) / 2);
      }
      return { width: w, height: h };
    }
    var pageSizes = {};
    function rememberPageSize(pageNum, page) {
      var size = page.getViewport({ scale: 1 });
      pageSizes[pageNum] = { width: size.width, height: size.height };
    }
    function scrollSlotSize(pageNum) {
      var size = pageSizes[pageNum] || pageSizes[1];
      if (!size) {
        return null;
      }
      if (state.rotation % 180 !== 0) {
        size = { width: size.height, height: size.width };
      }
      var scale = scaleForSize(size);
      return { w: Math.floor(size.width * scale), h: Math.floor(size.height * scale) };
    }
    function scaleForPage(page) {
      return scaleForSize(page.getViewport({ scale: 1, rotation: state.rotation }));
    }
    function scaleForSize(base) {
      var box = availableBox();
      var scale;
      var mode = viewMode();
      if (mode === "scroll") {
        var fitW = box.width / base.width;
        scale = state.fitMode === "none" ? fitW * state.zoom : fitW;
      } else if (state.fitMode === "width") {
        scale = box.width / base.width;
      } else if (state.fitMode === "page") {
        scale = Math.min(box.width / base.width, box.height / base.height);
      } else {
        var fitScale = Math.min(box.width / base.width, box.height / base.height);
        if (!fitScale || fitScale <= 0) {
          fitScale = 1;
        }
        scale = fitScale * state.zoom;
      }
      if (!scale || scale <= 0) {
        scale = 1;
      }
      return scale;
    }
  }

  // src/viewer/parts/links.js
  function setupLinks(viewer) {
    var container = viewer.container;
    var backBtn = viewer.backBtn;
    var i18n = viewer.i18n;
    var labelFor = viewer.labelFor;
    var pagesEl = viewer.pagesEl;
    var state = viewer.state;
    viewer.followLink = followLink;
    viewer.goBackFromJump = goBackFromJump;
    viewer.goToDest = goToDest;
    viewer.nameLinks = nameLinks;
    viewer.scrollToSpot = scrollToSpot;
    function resolveDest(dest) {
      if (!dest || !state.pdf) {
        return Promise.resolve(null);
      }
      var ready = typeof dest === "string" ? state.pdf.getDestination(dest) : Promise.resolve(dest);
      return ready.then(function(destArray) {
        if (!Array.isArray(destArray) || destArray[0] === void 0 || destArray[0] === null) {
          return null;
        }
        var first = destArray[0];
        var index = typeof first === "number" ? Promise.resolve(first) : state.pdf.getPageIndex(first);
        return index.then(function(i) {
          var page = clamp(i + 1, 1, state.numPages);
          var kind = destArray[1] && destArray[1].name;
          var y = null;
          if (kind === "XYZ") {
            y = destArray[3];
          } else if (kind === "FitH" || kind === "FitBH") {
            y = destArray[2];
          } else if (kind === "FitR") {
            y = destArray[5];
          }
          if (typeof y !== "number") {
            return { page, top: null };
          }
          return state.pdf.getPage(page).then(function(pdfPage) {
            var v = pdfPage.view || [0, 0, 0, 0];
            var h = v[3] - v[1];
            return { page, top: h > 0 ? clamp((v[3] - y) / h, 0, 1) : null };
          });
        });
      }).catch(function() {
        return null;
      });
    }
    viewer.linkSpot = null;
    ["wheel", "touchstart", "pointerdown"].forEach(function(type) {
      pagesEl.addEventListener(type, function() {
        viewer.linkSpot = null;
      }, { passive: true });
    });
    function scrollToSpot(pageNum, top) {
      if (top === null || top === void 0 || state.rotation % 360 !== 0) {
        return false;
      }
      var slot = viewer.slots.filter(function(s) {
        return s.pageNum === pageNum;
      })[0];
      if (!slot || pagesEl.scrollHeight <= pagesEl.clientHeight + 2) {
        return false;
      }
      var slotTop = slot.wrap.getBoundingClientRect().top - pagesEl.getBoundingClientRect().top + pagesEl.scrollTop;
      pagesEl.scrollTop = Math.max(0, slotTop + top * slot.wrap.offsetHeight - 16);
      return true;
    }
    function goToDest(dest) {
      return resolveDest(dest).then(function(target) {
        if (!target) {
          return;
        }
        viewer.linkSpot = target.top === null ? null : target;
        return viewer.goTo(target.page).then(function() {
          scrollToSpot(target.page, target.top);
        });
      });
    }
    var jumpBack = [];
    viewer.jumpBack = jumpBack;
    function updateBackButton() {
      var last = jumpBack[jumpBack.length - 1];
      backBtn.hidden = !last;
      if (last) {
        var arrow = document.createElement("span");
        arrow.setAttribute("aria-hidden", "true");
        arrow.textContent = state.rtl ? "→" : "←";
        backBtn.replaceChildren(arrow, document.createTextNode(" " + (i18n.backToPage || "Back to page %s").replace("%s", labelFor(last))));
      }
    }
    function keepFocusAfterJump() {
      var active = document.activeElement;
      if (active && active !== container && container.contains(active) && active.closest && active.closest(".flipset-annotation-layer")) {
        container.focus({ preventScroll: true });
      }
    }
    function followLink(dest) {
      var from = state.page;
      return resolveDest(dest).then(function(target) {
        if (!target) {
          return;
        }
        if (target.page !== from) {
          jumpBack.push(from);
          if (jumpBack.length > 20) {
            jumpBack.shift();
          }
        }
        keepFocusAfterJump();
        viewer.linkSpot = target.top === null ? null : target;
        return viewer.goTo(target.page).then(function() {
          scrollToSpot(target.page, target.top);
          updateBackButton();
        });
      });
    }
    function goBackFromJump() {
      var page = jumpBack.pop();
      updateBackButton();
      if (page) {
        if (backBtn.hidden && document.activeElement === backBtn) {
          container.focus({ preventScroll: true });
        }
        viewer.goTo(page);
      }
    }
    function linkWords(annot, items) {
      var r = annot.rect;
      if (!r || r.length < 4) {
        return "";
      }
      var x1 = Math.min(r[0], r[2]);
      var x2 = Math.max(r[0], r[2]);
      var y1 = Math.min(r[1], r[3]);
      var y2 = Math.max(r[1], r[3]);
      var words = [];
      (items || []).forEach(function(it) {
        if (!it || !it.str || !it.transform) {
          return;
        }
        var x = it.transform[4];
        var y = it.transform[5] + (it.height || 0) / 3;
        var w = it.width || 0;
        if (y >= y1 - 1 && y <= y2 + 1 && x < x2 && x + w > x1) {
          words.push(it.str);
        }
      });
      return words.join(" ").replace(/\s+/g, " ").trim();
    }
    function hostOf(url) {
      try {
        return new URL(url, window.location.href).host || url;
      } catch (e) {
        return url;
      }
    }
    function nameLinks(page, annotations, layerEl) {
      var links = annotations.filter(function(a) {
        return a && a.subtype === "Link" && (a.url || a.dest);
      });
      if (!links.length) {
        return Promise.resolve();
      }
      return page.getTextContent().then(function(content) {
        var items = content && content.items;
        return Promise.all(links.map(function(a) {
          var id = String(a.id);
          var section = layerEl.querySelector('[data-annotation-id="' + (window.CSS && CSS.escape ? CSS.escape(id) : id) + '"]');
          var link = section ? section.querySelector("a") : null;
          if (!link) {
            return void 0;
          }
          var words = a.contentsObj && a.contentsObj.str || linkWords(a, items);
          if (a.url) {
            link.setAttribute("aria-label", (words || hostOf(a.url)) + " " + (i18n.newTab || "(opens in a new tab)"));
            link.setAttribute("title", a.url);
            return void 0;
          }
          return resolveDest(a.dest).then(function(target) {
            if (!target) {
              return;
            }
            var where = (i18n.goToPage || "Go to page %s").replace("%s", labelFor(target.page));
            link.setAttribute("aria-label", words || where);
            link.setAttribute("title", where);
          });
        }));
      }).catch(function() {
        return void 0;
      });
    }
  }

  // src/viewer/parts/textview.js
  function setupTextview(viewer) {
    var container = viewer.container;
    var dispatchEvent = viewer.dispatchEvent;
    var followLink = viewer.followLink;
    var i18n = viewer.i18n;
    var labelFor = viewer.labelFor;
    var state = viewer.state;
    var textPanel = viewer.textPanel;
    var textViewBtn = viewer.textViewBtn;
    var viewMode = viewer.viewMode;
    viewer.renderTextView = renderTextView;
    viewer.setTextView = setTextView;
    var TEXT_TAGS = {
      P: "p",
      H: "h3",
      H1: "h3",
      H2: "h4",
      H3: "h5",
      H4: "h6",
      H5: "h6",
      H6: "h6",
      L: "ul",
      LI: "li",
      TOC: "ul",
      TOCI: "li",
      Table: "table",
      THead: "thead",
      TBody: "tbody",
      TFoot: "tfoot",
      TR: "tr",
      TH: "th",
      TD: "td",
      BlockQuote: "blockquote",
      Quote: "q",
      Code: "code",
      Caption: "p",
      Note: "p",
      Em: "em",
      Strong: "strong",
      Span: "span",
      Link: "span",
      Lbl: "span",
      LBody: "span",
      Reference: "span",
      Formula: "span"
    };
    var textViewKey = "";
    var textViewSeq = 0;
    var docLang = null;
    function markedText(items) {
      var byId = {};
      var open = [];
      (items || []).forEach(function(it) {
        if (it.type === "beginMarkedContentProps" || it.type === "beginMarkedContent") {
          open.push(it.id || null);
          return;
        }
        if (it.type === "endMarkedContent") {
          open.pop();
          return;
        }
        if (typeof it.str !== "string") {
          return;
        }
        var id = null;
        for (var i = open.length - 1; i >= 0; i--) {
          if (open[i]) {
            id = open[i];
            break;
          }
        }
        if (id) {
          byId[id] = (byId[id] || "") + it.str + (it.hasEOL ? " " : "");
        }
      });
      return byId;
    }
    function fromStructTree(tree, items) {
      var byId = markedText(items);
      var out = document.createElement("div");
      var walk = function(node, parent) {
        (node.children || []).forEach(function(kid) {
          if (kid.type === "content") {
            if (byId[kid.id]) {
              parent.appendChild(document.createTextNode(" " + byId[kid.id]));
            }
            return;
          }
          if (kid.type) {
            return;
          }
          if (kid.role === "Figure" || kid.role === "Artifact") {
            if (kid.alt) {
              var fig = document.createElement("p");
              fig.className = "flipset-textview-figure";
              fig.textContent = (i18n.textViewImage || "Image: %s").replace("%s", kid.alt);
              parent.appendChild(fig);
            }
            return;
          }
          var el = document.createElement(TEXT_TAGS[kid.role] || "div");
          if (kid.lang) {
            el.lang = kid.lang;
          }
          walk(kid, el);
          if (el.textContent.trim()) {
            parent.appendChild(el);
          }
        });
      };
      walk(tree, out);
      return out;
    }
    function fromTextItems(items) {
      var out = document.createElement("div");
      var para = [];
      var line = "";
      var lastY = null;
      var lastH = 0;
      var endLine = function() {
        if (line.trim()) {
          para.push(line.trim());
        }
        line = "";
      };
      var endPara = function() {
        endLine();
        if (para.length) {
          var p = document.createElement("p");
          p.textContent = para.join(" ");
          out.appendChild(p);
        }
        para = [];
      };
      (items || []).forEach(function(it) {
        if (typeof it.str !== "string") {
          return;
        }
        var y = it.transform ? it.transform[5] : null;
        var h = it.height || (it.transform ? Math.abs(it.transform[3]) : 0);
        if (it.str.trim() && y !== null && lastY !== null) {
          var gap = Math.abs(lastY - y);
          var size = Math.max(h, lastH) || 10;
          if (gap > size * 1.8) {
            endPara();
          } else if (gap > size * 0.5) {
            endLine();
          }
        }
        line += it.str;
        if (it.hasEOL) {
          endLine();
        }
        if (it.str.trim() && y !== null) {
          lastY = y;
          lastH = h;
        }
      });
      endPara();
      return out;
    }
    function textViewNote(text, kind) {
      var p = document.createElement("p");
      p.className = "flipset-textview-note" + (kind ? " is-" + kind : "");
      p.textContent = text;
      return p;
    }
    function buildPageText(n) {
      var section = document.createElement("section");
      section.className = "flipset-textview-page";
      var head = document.createElement("h2");
      head.className = "flipset-textview-label";
      head.id = (container.id || "flipset") + "-text-" + n;
      head.textContent = (i18n.textViewPage || "Page %s").replace("%s", labelFor(n));
      section.setAttribute("aria-labelledby", head.id);
      section.appendChild(head);
      return state.pdf.getPage(n).then(function(page) {
        var tree = page.getStructTree ? page.getStructTree().catch(function() {
          return null;
        }) : null;
        return Promise.all([tree, page.getTextContent({ includeMarkedContent: true })]);
      }).then(function(res) {
        var items = res[1] && res[1].items;
        var body = res[0] && res[0].children && res[0].children.length ? fromStructTree(res[0], items) : null;
        var tagged = !!(body && body.textContent.trim());
        if (!tagged) {
          body = fromTextItems(items);
        }
        if (body.textContent.trim()) {
          while (body.firstChild) {
            section.appendChild(body.firstChild);
          }
        } else {
          section.appendChild(textViewNote(i18n.textViewEmpty || "There is no text on this page. It may be a scanned image."));
          tagged = true;
        }
        return { el: section, tagged };
      }).catch(function() {
        section.appendChild(textViewNote(i18n.textViewError || "The text of this page could not be read.", "error"));
        return { el: section, tagged: true };
      });
    }
    function textViewPages() {
      var mode = viewMode();
      if (mode === "spread" || mode === "flip") {
        return viewer.spreadPages(state.page);
      }
      return [state.page];
    }
    function renderTextView() {
      if (!state.textView || !state.pdf) {
        return Promise.resolve();
      }
      textPanel.style.fontSize = (state.fitMode === "none" ? Math.round(state.zoom * 100) : 100) + "%";
      var nums = textViewPages();
      var key = nums.join(",");
      if (key === textViewKey) {
        return Promise.resolve();
      }
      textViewKey = key;
      var seq = ++textViewSeq;
      textPanel.setAttribute("aria-busy", "true");
      var lang = docLang ? Promise.resolve(docLang) : state.pdf.getMetadata ? state.pdf.getMetadata().then(function(meta) {
        docLang = meta && meta.info && meta.info.Language || "";
        return docLang;
      }).catch(function() {
        return "";
      }) : Promise.resolve("");
      return Promise.all([lang, Promise.all(nums.map(buildPageText))]).then(function(res) {
        if (seq !== textViewSeq) {
          return;
        }
        if (res[0]) {
          textPanel.lang = res[0];
        }
        var parts = res[1].map(function(r) {
          return r.el;
        });
        var untagged = res[1].some(function(r) {
          return !r.tagged;
        });
        if (untagged) {
          parts.unshift(textViewNote(i18n.textViewUntagged || "This PDF has no tags, so the text is shown in the order it is stored in the file."));
        }
        textPanel.replaceChildren.apply(textPanel, parts);
        textPanel.scrollTop = 0;
        textPanel.setAttribute("aria-busy", "false");
      });
    }
    function setTextView(on, moveFocus) {
      on = !!on;
      if (on === state.textView) {
        return Promise.resolve();
      }
      state.textView = on;
      viewer.endFlip();
      container.classList.toggle("is-textview", on);
      textPanel.hidden = !on;
      if (textViewBtn) {
        textViewBtn.classList.toggle("is-active", on);
        textViewBtn.setAttribute("aria-checked", on ? "true" : "false");
      }
      dispatchEvent("flipset:textview", { on });
      if (on) {
        textViewKey = "";
        return renderTextView().then(function() {
          if (moveFocus) {
            textPanel.focus({ preventScroll: true });
          }
        });
      }
      if (textPanel.contains(document.activeElement)) {
        container.focus({ preventScroll: true });
      }
      clearChildren(textPanel);
      textViewKey = "";
      return viewer.renderCurrent();
    }
    var linkService = {
      externalLinkTarget: 2,
      externalLinkRel: "noopener noreferrer nofollow",
      externalLinkEnabled: true,
      isInPDF: true,
      addLinkAttributes: function(link, url) {
        if (!link || !url) {
          return;
        }
        link.href = url;
        link.target = "_blank";
        link.rel = "noopener noreferrer nofollow";
      },
      getDestinationHash: function() {
        return "#";
      },
      getAnchorUrl: function(hash) {
        return hash || "#";
      },
      goToDestination: function(dest) {
        return followLink(dest);
      },
      goToPage: function(pageNumber) {
        return followLink([Math.max(0, (parseInt(pageNumber, 10) || 1) - 1)]);
      },
      executeNamedAction: function(action) {
        var a = String(action || "").toLowerCase();
        if (a === "nextpage") {
          viewer.nextPage();
        } else if (a === "prevpage") {
          viewer.prevPage();
        } else if (a === "firstpage") {
          viewer.goTo(1);
        } else if (a === "lastpage") {
          viewer.goTo(state.numPages);
        }
      },
      executeSetOCGState: function() {
      }
    };
    viewer.linkService = linkService;
  }

  // src/viewer/text-layer.js
  function renderTextLayer(page, viewport, layerEl) {
    clearChildren(layerEl);
    layerEl.style.setProperty("--scale-factor", String(viewport.scale));
    layerEl.style.setProperty("--total-scale-factor", String(viewport.scale));
    layerEl.style.width = viewport.width + "px";
    layerEl.style.height = viewport.height + "px";
    var addEnd = function() {
      var end = document.createElement("div");
      end.className = "endOfContent";
      layerEl.appendChild(end);
    };
    if (!pdfjs || page.flipsetImage) {
      return Promise.resolve();
    }
    if (typeof pdfjs.TextLayer === "function" && page.streamTextContent) {
      var layer = new pdfjs.TextLayer({
        textContentSource: page.streamTextContent(),
        container: layerEl,
        viewport
      });
      return Promise.resolve(layer.render()).then(addEnd).catch(function() {
        return void 0;
      });
    }
    if (typeof pdfjs.renderTextLayer !== "function") {
      return Promise.resolve();
    }
    return page.getTextContent().then(function(textContent) {
      var task = pdfjs.renderTextLayer({
        textContent,
        textContentSource: textContent,
        container: layerEl,
        viewport
      });
      return Promise.resolve(task && task.promise ? task.promise : task).then(addEnd);
    }).catch(function() {
      return void 0;
    });
  }

  // src/viewer/parts/render.js
  function setupRender(viewer) {
    var highlightSlot = viewer.highlightSlot;
    var i18n = viewer.i18n;
    var labelFor = viewer.labelFor;
    var linkService = viewer.linkService;
    var nameLinks = viewer.nameLinks;
    var pagesEl = viewer.pagesEl;
    var rememberPageSize = viewer.rememberPageSize;
    var scaleForPage = viewer.scaleForPage;
    var scrollSlotSize = viewer.scrollSlotSize;
    var state = viewer.state;
    var viewMode = viewer.viewMode;
    viewer.cancelPrefetch = cancelPrefetch;
    viewer.disconnectPageObserver = disconnectPageObserver;
    viewer.makeSlot = makeSlot;
    viewer.pageImageLabel = pageImageLabel;
    viewer.prefetchNext = prefetchNext;
    viewer.releaseSlotCanvas = releaseSlotCanvas;
    viewer.renderSlot = renderSlot;
    viewer.sizeSlot = sizeSlot;
    viewer.retireSlots = retireSlots;
    viewer.spreadPages = spreadPages;
    viewer.visibleNums = visibleNums;
    function renderAnnotations(page, viewport, layerEl) {
      clearChildren(layerEl);
      layerEl.hidden = false;
      layerEl.style.setProperty("--scale-factor", String(viewport.scale));
      layerEl.style.width = viewport.width + "px";
      layerEl.style.height = viewport.height + "px";
      var AL = pdfjs && !page.flipsetImage ? pdfjs.AnnotationLayer : null;
      if (typeof AL !== "function") {
        return Promise.resolve();
      }
      return page.getAnnotations({ intent: "display" }).then(function(annotations) {
        if (!annotations || !annotations.length) {
          return;
        }
        var vp = viewport;
        if (viewport.clone) {
          try {
            vp = viewport.clone({ dontFlip: true });
          } catch (err) {
            vp = viewport;
          }
        }
        var layer = new AL({
          div: layerEl,
          page,
          viewport: vp,
          accessibilityManager: null,
          annotationCanvasMap: null,
          annotationEditorUIManager: null,
          structTreeLayer: null,
          commentManager: null,
          linkService,
          annotationStorage: state.pdf && state.pdf.annotationStorage
        });
        return Promise.resolve(layer.render({
          annotations,
          viewport: vp,
          div: layerEl,
          page,
          linkService,
          annotationStorage: state.pdf && state.pdf.annotationStorage,
          downloadManager: null,
          renderForms: false,
          enableScripting: false
        })).then(function() {
          return nameLinks(page, annotations, layerEl);
        });
      }).catch(function() {
        return void 0;
      });
    }
    function pageImageLabel(pageNum) {
      var tpl = i18n.pageStatus || "Page %1$s of %2$s";
      return tpl.replace("%1$s", labelFor(pageNum)).replace("%2$s", String(state.numPages || ""));
    }
    function makeSlot(pageNum) {
      var wrap = document.createElement("div");
      wrap.className = "flipset-page-wrap";
      wrap.setAttribute("data-page", String(pageNum));
      var canvas = document.createElement("canvas");
      canvas.className = "flipset-page";
      canvas.setAttribute("role", "img");
      canvas.setAttribute("aria-label", pageImageLabel(pageNum));
      var textLayer = document.createElement("div");
      textLayer.className = "flipset-text-layer";
      var annotLayer = document.createElement("div");
      annotLayer.className = "annotationLayer flipset-annotation-layer";
      wrap.appendChild(canvas);
      wrap.appendChild(textLayer);
      wrap.appendChild(annotLayer);
      var size = viewMode() === "scroll" ? scrollSlotSize(pageNum) : null;
      if (size) {
        wrap.style.width = size.w + "px";
        wrap.style.height = size.h + "px";
      } else if (state.slotSize) {
        wrap.style.width = state.slotSize.w + "px";
        wrap.style.height = state.slotSize.h + "px";
      }
      return {
        wrap,
        canvas,
        textLayer,
        annotLayer,
        pageNum,
        rendered: false,
        task: null
      };
    }
    function spreadPages(page) {
      if (page <= 1) {
        return [1];
      }
      var left = page % 2 === 0 ? page : page - 1;
      var pages = [left];
      if (left + 1 <= state.numPages) {
        pages.push(left + 1);
      }
      return pages;
    }
    function visibleNums() {
      var mode = viewMode();
      if (mode === "scroll") {
        var nums = [];
        var i;
        for (i = 1; i <= state.numPages; i++) {
          nums.push(i);
        }
        return nums;
      }
      if (mode === "spread" || mode === "flip") {
        return spreadPages(state.page);
      }
      return [state.page];
    }
    function sizeSlot(slot, width, height) {
      var before = slot.wrap.offsetHeight;
      var above = viewMode() === "scroll" && !slot.rendered && before > 0 && before !== height && slot.wrap.getBoundingClientRect().top < pagesEl.getBoundingClientRect().top;
      slot.wrap.style.width = width + "px";
      slot.wrap.style.height = height + "px";
      if (above) {
        pagesEl.scrollTop += height - before;
      }
    }
    function noop() {
    }
    var MAX_OUTPUT_SCALE = 2;
    var MAX_CANVAS_PIXELS = isLowMemoryDevice() ? 5242880 : 16777216;
    function outputScaleFor(viewport) {
      var scale = Math.min(window.devicePixelRatio || 1, MAX_OUTPUT_SCALE);
      var area = viewport.width * viewport.height;
      if (area > 0 && area * scale * scale > MAX_CANVAS_PIXELS) {
        scale = Math.sqrt(MAX_CANVAS_PIXELS / area);
      }
      return scale;
    }
    function renderSlot(slot) {
      if (!state.pdf || !slot || slot.retired) {
        return Promise.resolve();
      }
      var previous = slot.task;
      if (previous && previous.cancel) {
        try {
          previous.cancel();
        } catch (err) {
        }
      }
      slot.renderGen = (slot.renderGen || 0) + 1;
      var gen = slot.renderGen;
      var settled = previous && previous.promise ? previous.promise.then(noop, noop) : Promise.resolve();
      return settled.then(function() {
        return state.pdf.getPage(slot.pageNum);
      }).then(function(page) {
        if (gen !== slot.renderGen || slot.retired) {
          return void 0;
        }
        rememberPageSize(slot.pageNum, page);
        var scale = scaleForPage(page);
        var viewport = page.getViewport({ scale, rotation: state.rotation });
        var outputScale = outputScaleFor(viewport);
        slot.canvas.width = Math.floor(viewport.width * outputScale);
        slot.canvas.height = Math.floor(viewport.height * outputScale);
        slot.canvas.style.width = Math.floor(viewport.width) + "px";
        slot.canvas.style.height = Math.floor(viewport.height) + "px";
        sizeSlot(slot, Math.floor(viewport.width), Math.floor(viewport.height));
        state.slotSize = {
          w: Math.floor(viewport.width),
          h: Math.floor(viewport.height)
        };
        var transform = outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null;
        slot.task = page.render({
          canvas: slot.canvas,
          viewport,
          transform
        });
        return slot.task.promise.then(function() {
          slot.rendered = true;
          var layers = function() {
            if (slot.retired || gen !== slot.renderGen) {
              return;
            }
            Promise.resolve(renderTextLayer(page, viewport, slot.textLayer)).then(function() {
              return renderAnnotations(page, viewport, slot.annotLayer);
            }).then(function() {
              if (state.query) {
                highlightSlot(slot);
              }
            }).catch(function() {
              return void 0;
            });
          };
          if (viewer.whenFlipDone) {
            viewer.whenFlipDone(layers);
          } else {
            layers();
          }
        }).catch(function(err) {
          if (err && err.name === "RenderingCancelledException") {
            return;
          }
          throw err;
        });
      });
    }
    function releaseSlotCanvas(slot) {
      if (!slot) {
        return;
      }
      var task = slot.task;
      if (task && task.cancel) {
        try {
          task.cancel();
        } catch (err) {
        }
      }
      var wasRendered = slot.rendered;
      slot.rendered = false;
      var shrink = function() {
        if (slot.task !== task) {
          return;
        }
        slot.canvas.width = 1;
        slot.canvas.height = 1;
      };
      if (task && task.promise) {
        task.promise.then(shrink, shrink);
      } else if (wasRendered) {
        shrink();
      }
      if (wasRendered) {
        if (slot.textLayer) {
          slot.textLayer.replaceChildren();
        }
        if (slot.annotLayer) {
          slot.annotLayer.replaceChildren();
        }
      }
    }
    function retireSlots() {
      viewer.slots.forEach(function(slot) {
        slot.retired = true;
        slot.renderGen = (slot.renderGen || 0) + 1;
        releaseSlotCanvas(slot);
      });
      viewer.slots = [];
    }
    var prefetched = {};
    var prefetchHandle = 0;
    function cancelPrefetch() {
      if (!prefetchHandle) {
        return;
      }
      if (window.cancelIdleCallback) {
        window.cancelIdleCallback(prefetchHandle);
      } else {
        window.clearTimeout(prefetchHandle);
      }
      prefetchHandle = 0;
    }
    function prefetchNext() {
      cancelPrefetch();
      var mode = viewMode();
      if (!state.pdf || mode === "scroll" || !viewer.slots.length) {
        return;
      }
      var conn = window.navigator && window.navigator.connection;
      if (conn && (conn.saveData || /(^|-)2g$/.test(conn.effectiveType || ""))) {
        return;
      }
      var last = viewer.slots[viewer.slots.length - 1].pageNum;
      var count = mode === "spread" || mode === "flip" ? 2 : 1;
      var nums = [];
      var n;
      for (n = last + 1; n <= Math.min(state.numPages, last + count); n++) {
        if (!prefetched[n]) {
          nums.push(n);
        }
      }
      if (!nums.length) {
        return;
      }
      var run = function() {
        prefetchHandle = 0;
        if (viewer.flipBusy && viewer.whenFlipDone) {
          viewer.whenFlipDone(run);
          return;
        }
        nums.forEach(function(num) {
          if (prefetched[num] || !state.pdf) {
            return;
          }
          prefetched[num] = true;
          state.pdf.getPage(num).then(function(page) {
            return page.getOperatorList ? page.getOperatorList() : void 0;
          }).catch(function() {
            delete prefetched[num];
          });
        });
      };
      prefetchHandle = window.requestIdleCallback ? window.requestIdleCallback(run, { timeout: 3e3 }) : window.setTimeout(run, 500);
    }
    function disconnectPageObserver() {
      if (viewer.pageObserver && viewer.pageObserver.disconnect) {
        viewer.pageObserver.disconnect();
      }
      viewer.pageObserver = null;
    }
    function unloadSlot(slot) {
      if (!slot || !slot.rendered) {
        return;
      }
      if (slot.task && slot.task.cancel) {
        try {
          slot.task.cancel();
        } catch (err) {
        }
      }
      slot.task = null;
      slot.rendered = false;
      var ctx = slot.canvas.getContext("2d");
      if (ctx && slot.canvas.width && slot.canvas.height) {
        ctx.clearRect(0, 0, slot.canvas.width, slot.canvas.height);
      }
      slot.canvas.width = 1;
      slot.canvas.height = 1;
      clearChildren(slot.textLayer);
      clearChildren(slot.annotLayer);
    }
  }

  // src/viewer/flip-tier.js
  var FLIP_TIER_KEY = "flipset-flip-tier";
  var flipTierValue = null;
  function flipTier() {
    if (flipTierValue !== null) {
      return flipTierValue;
    }
    var stored = NaN;
    try {
      stored = parseInt(window.sessionStorage.getItem(FLIP_TIER_KEY), 10);
    } catch (err) {
    }
    if (stored >= 1 && stored <= 3) {
      flipTierValue = stored;
    } else {
      var nav = window.navigator || {};
      var weak = nav.deviceMemory && nav.deviceMemory <= 2 || isLowMemoryDevice() && nav.hardwareConcurrency && nav.hardwareConcurrency <= 4;
      flipTierValue = weak ? 2 : 3;
    }
    return flipTierValue;
  }
  function noteFlipFrames(frames) {
    if (flipTier() <= 1) {
      return;
    }
    var steady = frames.slice(2).sort(function(a, b) {
      return a - b;
    });
    if (steady.length < 4) {
      return;
    }
    if (steady[Math.floor(steady.length / 2)] > 150) {
      return;
    }
    var p75 = steady[Math.floor(steady.length * 0.75)];
    if (p75 <= 25) {
      return;
    }
    flipTierValue -= 1;
    try {
      window.sessionStorage.setItem(FLIP_TIER_KEY, String(flipTierValue));
    } catch (err) {
    }
  }

  // src/viewer/parts/flip.js
  function setupFlip(viewer) {
    var pagesEl = viewer.pagesEl;
    var state = viewer.state;
    var viewMode = viewer.viewMode;
    var visibleNums = viewer.visibleNums;
    viewer.applyFlipOffsets = applyFlipOffsets;
    viewer.beginFlip = beginFlip;
    viewer.endFlip = endFlip;
    viewer.reducedMotion = reducedMotion;
    viewer.runFlip = runFlip;
    viewer.whenFlipDone = whenFlipDone;
    viewer.afterFlip = [];
    function reducedMotion() {
      return !!(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
    }
    function slotRoles(list) {
      var out = { left: null, right: null };
      var first = state.rtl ? "right" : "left";
      var second = state.rtl ? "left" : "right";
      if (list.length >= 2) {
        out[first] = list[0];
        out[second] = list[1];
      } else if (list.length === 1) {
        if (list[0].pageNum === 1) {
          out[second] = list[0];
        } else {
          out[first] = list[0];
        }
      }
      return out;
    }
    function applyFlipOffsets() {
      viewer.slots.forEach(function(s) {
        s.wrap.style.marginLeft = "";
        s.wrap.style.marginRight = "";
      });
      if (viewMode() === "flip" && viewer.slots.length === 1 && state.slotSize) {
        var coverSide = viewer.slots[0].pageNum === 1 ? "marginLeft" : "marginRight";
        if (state.rtl) {
          coverSide = coverSide === "marginLeft" ? "marginRight" : "marginLeft";
        }
        viewer.slots[0].wrap.style[coverSide] = state.slotSize.w + "px";
      }
      decorateFlip();
    }
    var edgeEls = [];
    function clearEdges() {
      edgeEls.forEach(function(el) {
        if (el.parentNode) {
          el.parentNode.removeChild(el);
        }
      });
      edgeEls = [];
    }
    function addEdge(slot, side, thickness) {
      var el = document.createElement("div");
      el.className = "flipset-flip-edge is-" + side;
      el.setAttribute("aria-hidden", "true");
      var board = slot.wrap.classList.contains("is-hard-cover") ? 3 : 0;
      el.style.width = thickness + "px";
      el.style.top = slot.wrap.offsetTop + 3 + "px";
      el.style.height = Math.max(0, slot.wrap.offsetHeight - 3) + "px";
      el.style.left = (side === "left" ? slot.wrap.offsetLeft - thickness - board : slot.wrap.offsetLeft + slot.wrap.offsetWidth + board) + "px";
      pagesEl.appendChild(el);
      edgeEls.push(el);
    }
    function decorateFlip() {
      clearEdges();
      viewer.slots.forEach(function(s) {
        s.wrap.classList.remove("is-left-page", "is-right-page", "has-mate", "is-hard-cover");
      });
      if (viewMode() !== "flip" || !viewer.slots.length || !state.slotSize) {
        return;
      }
      var roles = slotRoles(viewer.slots);
      var n = state.numPages;
      viewer.slots.forEach(function(s) {
        s.wrap.classList.add(roles.left === s ? "is-left-page" : "is-right-page");
        if (viewer.slots.length === 2) {
          s.wrap.classList.add("has-mate");
        }
        if (s.pageNum === 1 || s.pageNum === n) {
          s.wrap.classList.add("is-hard-cover");
        }
      });
      if (n < 3) {
        return;
      }
      var nums = viewer.slots.map(function(s) {
        return s.pageNum;
      });
      var before = Math.min.apply(null, nums) - 1;
      var after = n - Math.max.apply(null, nums);
      var total = clamp(Math.round(n / 5) + 3, 4, 14);
      var rest = Math.max(1, n - nums.length);
      var behind = Math.round(total * before / rest);
      var ahead = Math.round(total * after / rest);
      var leftEdge = state.rtl ? ahead : behind;
      var rightEdge = state.rtl ? behind : ahead;
      if (roles.left && leftEdge > 0) {
        addEdge(roles.left, "left", leftEdge);
      }
      if (roles.right && rightEdge > 0) {
        addEdge(roles.right, "right", rightEdge);
      }
    }
    function snapCanvas(src) {
      var c = document.createElement("canvas");
      c.width = src.width;
      c.height = src.height;
      c.style.width = "100%";
      c.style.height = "100%";
      c.style.display = "block";
      var ctx = c.getContext("2d");
      if (ctx && src.width > 1) {
        ctx.drawImage(src, 0, 0);
      }
      return c;
    }
    function sliceCanvas(src, index, count) {
      if (count <= 1) {
        return snapCanvas(src);
      }
      var x0 = Math.floor(src.width * index / count);
      var x1 = Math.min(src.width, Math.ceil(src.width * (index + 1) / count) + 1);
      var c = document.createElement("canvas");
      c.width = Math.max(1, x1 - x0);
      c.height = src.height;
      c.style.width = "100%";
      c.style.height = "100%";
      c.style.display = "block";
      var ctx = c.getContext("2d");
      if (ctx && src.width > 1) {
        ctx.drawImage(src, x0, 0, c.width, src.height, 0, 0, c.width, src.height);
      }
      return c;
    }
    function whenFlipDone(fn) {
      if (viewer.flipBusy) {
        viewer.afterFlip.push(fn);
      } else {
        fn();
      }
    }
    function flushAfterFlip() {
      var queue = viewer.afterFlip;
      viewer.afterFlip = [];
      if (!queue.length) {
        return;
      }
      window.setTimeout(function() {
        queue.forEach(function(fn) {
          whenFlipDone(function() {
            try {
              fn();
            } catch (err) {
            }
          });
        });
      }, 30);
    }
    function endFlip() {
      if (viewer.flipRaf) {
        window.cancelAnimationFrame(viewer.flipRaf);
        viewer.flipRaf = 0;
      }
      viewer.flipTimers.forEach(function(id) {
        window.clearTimeout(id);
      });
      viewer.flipTimers = [];
      if (viewer.flipStage && viewer.flipStage.parentNode) {
        viewer.flipStage.parentNode.removeChild(viewer.flipStage);
      }
      viewer.flipStage = null;
      viewer.flipBusy = false;
      pagesEl.classList.remove("is-flip-busy");
      viewer.slots.forEach(function(s) {
        s.wrap.classList.remove("is-flip-hidden");
      });
      flushAfterFlip();
    }
    function beginFlip(dir) {
      endFlip();
      if (!viewer.slots.length || !state.slotSize) {
        return null;
      }
      var roles = slotRoles(viewer.slots);
      var leafSlot = dir > 0 ? roles.right : roles.left;
      var coverSlot = dir > 0 ? roles.left : roles.right;
      if (!leafSlot || !leafSlot.rendered) {
        return null;
      }
      var tier = flipTier();
      var landing = slotRoles(visibleNums().map(function(n) {
        return { pageNum: n };
      }));
      var backSlot = dir > 0 ? landing.left : landing.right;
      var hardFront = leafSlot.pageNum === 1 || leafSlot.pageNum === state.numPages;
      var hardBack = !!backSlot && (backSlot.pageNum === 1 || backSlot.pageNum === state.numPages);
      var rigid = hardFront || hardBack;
      var simple = tier <= 1;
      if (!leafSlot.canvas || leafSlot.canvas.width <= 1) {
        return null;
      }
      if (window.getComputedStyle(pagesEl).position === "static") {
        pagesEl.style.position = "relative";
      }
      var w = state.slotSize.w;
      var h = state.slotSize.h;
      var top = leafSlot.wrap.offsetTop;
      var spine = dir > 0 ? leafSlot.wrap.offsetLeft : leafSlot.wrap.offsetLeft + w;
      var N = rigid ? 1 : tier >= 3 ? 16 : tier === 2 ? 8 : 1;
      var sw = w / N;
      var stage = document.createElement("div");
      stage.className = "flipset-flip-stage";
      stage.style.perspective = Math.round(w * 7.5) + "px";
      stage.style.perspectiveOrigin = spine + "px " + (top + h / 2) + "px";
      var landLeft = dir > 0 ? spine - w : spine;
      var cast = document.createElement("div");
      cast.className = "flipset-flip-cast";
      cast.style.left = landLeft + "px";
      cast.style.top = top + "px";
      cast.style.width = w + "px";
      cast.style.height = h + "px";
      cast.style.background = "linear-gradient(to " + (dir > 0 ? "left" : "right") + ", rgba(0,0,0,0.55), rgba(0,0,0,0.02) 80%, rgba(0,0,0,0) 100%)";
      stage.appendChild(cast);
      var cover = null;
      if (coverSlot && coverSlot.rendered) {
        cover = document.createElement("div");
        cover.className = "flipset-flip-cover";
        cover.style.left = coverSlot.wrap.offsetLeft + "px";
        cover.style.top = coverSlot.wrap.offsetTop + "px";
        cover.style.width = w + "px";
        cover.style.height = h + "px";
        cover.appendChild(snapCanvas(coverSlot.canvas));
        stage.appendChild(cover);
      }
      var strips = [];
      var parent = null;
      var i;
      for (i = 0; i < N; i++) {
        var el = document.createElement("div");
        el.className = "flipset-flip-strip";
        el.style.width = sw + "px";
        el.style.height = h + "px";
        el.style.transformOrigin = dir > 0 ? "left center" : "right center";
        var front = document.createElement("div");
        front.className = "flipset-flip-face";
        var back = document.createElement("div");
        back.className = "flipset-flip-face is-back";
        if (hardFront) {
          front.classList.add("is-hard");
        }
        if (hardBack) {
          back.classList.add("is-hard");
        }
        var fShade = document.createElement("div");
        fShade.className = "flipset-flip-shade";
        var bShade = document.createElement("div");
        bShade.className = "flipset-flip-shade";
        var sliceF = dir > 0 ? i : N - 1 - i;
        var sliceB = dir > 0 ? N - 1 - i : i;
        front.appendChild(sliceCanvas(leafSlot.canvas, sliceF, N));
        front.appendChild(fShade);
        back.appendChild(bShade);
        el.appendChild(front);
        el.appendChild(back);
        if (parent) {
          el.style.left = dir > 0 ? sw + "px" : "";
          el.style.right = dir > 0 ? "" : sw + "px";
          el.style.top = "0";
          parent.appendChild(el);
        } else {
          el.style.top = top + "px";
          el.style.left = (dir > 0 ? spine : spine - sw) + "px";
          stage.appendChild(el);
        }
        strips.push({ el, back, fShade, bShade, sliceB, shade: -1 });
        parent = el;
      }
      pagesEl.appendChild(stage);
      pagesEl.classList.add("is-flip-busy");
      viewer.flipStage = stage;
      viewer.flipBusy = true;
      var ctx = { dir, stage, strips, cover, cast, N, simple, rigid, land: null, swapped: false };
      applyLeaf(ctx, 0);
      return ctx;
    }
    function applyLeaf(ctx, e) {
      var sgn = ctx.dir > 0 ? -1 : 1;
      var ang = 180 * e;
      var bendStrength = ctx.rigid ? 0 : 42 * Math.sin(Math.PI * e);
      var bend = bendStrength / ctx.N;
      var cum = 0;
      ctx.strips.forEach(function(s, i) {
        var weight = Math.sin((i + 1) / ctx.N * Math.PI * 0.5);
        var rel = i === 0 ? sgn * (ang - bendStrength * 0.35) : -sgn * (bend * (1 + weight * 0.5));
        cum += rel;
        s.el.style.transform = "rotateY(" + rel.toFixed(3) + "deg)";
        var shade = Math.round(45 * Math.abs(Math.sin(cum * Math.PI / 180))) / 100;
        if (shade !== s.shade) {
          s.shade = shade;
          s.fShade.style.opacity = shade;
          s.bShade.style.opacity = shade;
        }
      });
      ctx.cast.style.opacity = (0.65 * Math.sin(Math.PI * e)).toFixed(3);
    }
    function runFlip(ctx) {
      if (!viewer.flipBusy || viewer.flipStage !== ctx.stage) {
        return;
      }
      var nr = slotRoles(viewer.slots);
      var landSlot = ctx.dir > 0 ? nr.left : nr.right;
      var landReady = landSlot && landSlot.rendered;
      if (landReady && landSlot.canvas.width > 1) {
        ctx.strips.forEach(function(s) {
          s.back.insertBefore(sliceCanvas(landSlot.canvas, s.sliceB, ctx.N), s.back.firstChild);
        });
      }
      ctx.land = landSlot;
      if (landSlot) {
        landSlot.wrap.classList.add("is-flip-hidden");
      }
      pagesEl.classList.remove("is-flip-busy");
      if (ctx.simple) {
        runSimpleFlip(ctx);
        return;
      }
      var duration = 900;
      var start = null;
      var last = null;
      var frames = [];
      function step(now) {
        if (!viewer.flipBusy || viewer.flipStage !== ctx.stage) {
          return;
        }
        if (start === null) {
          start = now;
        }
        if (last !== null) {
          frames.push(now - last);
        }
        last = now;
        var t = Math.min(1, (now - start) / duration);
        var e = 0.5 - Math.cos(Math.PI * t) / 2;
        applyLeaf(ctx, e);
        if (e >= 0.5) {
          swapFlipPages(ctx);
        }
        if (t >= 1) {
          viewer.flipRaf = 0;
          if (!document.hidden) {
            noteFlipFrames(frames);
          }
          endFlip();
          return;
        }
        viewer.flipRaf = window.requestAnimationFrame(step);
      }
      viewer.flipRaf = window.requestAnimationFrame(step);
    }
    function swapFlipPages(ctx) {
      if (ctx.swapped) {
        return;
      }
      ctx.swapped = true;
      if (ctx.cover && ctx.cover.parentNode) {
        ctx.cover.parentNode.removeChild(ctx.cover);
      }
      if (ctx.land) {
        ctx.land.wrap.classList.remove("is-flip-hidden");
      }
    }
    function runSimpleFlip(ctx) {
      var leaf = ctx.strips[0];
      var duration = 700;
      var sgn = ctx.dir > 0 ? -1 : 1;
      var done = false;
      function finish() {
        if (done) {
          return;
        }
        done = true;
        swapFlipPages(ctx);
        if (viewer.flipBusy && viewer.flipStage === ctx.stage) {
          endFlip();
        }
      }
      if (!leaf.el.animate) {
        finish();
        return;
      }
      var timing = { duration, easing: "cubic-bezier(0.45, 0.05, 0.55, 0.95)", fill: "forwards" };
      var turn = leaf.el.animate(
        [{ transform: "rotateY(0deg)" }, { transform: "rotateY(" + sgn * 180 + "deg)" }],
        timing
      );
      var shade = [{ opacity: 0 }, { opacity: 0.35 }, { opacity: 0 }];
      leaf.fShade.animate(shade, timing);
      leaf.bShade.animate(shade, timing);
      ctx.cast.animate([{ opacity: 0 }, { opacity: 0.6 }, { opacity: 0 }], timing);
      viewer.flipTimers.push(window.setTimeout(function() {
        swapFlipPages(ctx);
      }, duration / 2));
      turn.onfinish = finish;
      viewer.flipTimers.push(window.setTimeout(finish, duration + 250));
    }
  }

  // src/viewer/sound.js
  var flipAudioCtx = null;
  function playPageTurnSound() {
    try {
      var AC = window.AudioContext || window.webkitAudioContext;
      if (!AC) {
        return;
      }
      if (!flipAudioCtx) {
        flipAudioCtx = new AC();
      }
      if (flipAudioCtx.state === "suspended") {
        flipAudioCtx.resume();
      }
      var bufferSize = Math.floor(flipAudioCtx.sampleRate * 0.15);
      var buffer = flipAudioCtx.createBuffer(1, bufferSize, flipAudioCtx.sampleRate);
      var data = buffer.getChannelData(0);
      for (var i = 0; i < bufferSize; i++) {
        data[i] = (Math.random() * 2 - 1) * Math.exp(-i / (bufferSize * 0.4));
      }
      var noise = flipAudioCtx.createBufferSource();
      noise.buffer = buffer;
      var filter = flipAudioCtx.createBiquadFilter();
      filter.type = "bandpass";
      filter.frequency.setValueAtTime(1200, flipAudioCtx.currentTime);
      filter.frequency.exponentialRampToValueAtTime(3200, flipAudioCtx.currentTime + 0.12);
      filter.Q.value = 2.2;
      var gain = flipAudioCtx.createGain();
      gain.gain.setValueAtTime(0.09, flipAudioCtx.currentTime);
      gain.gain.exponentialRampToValueAtTime(1e-3, flipAudioCtx.currentTime + 0.15);
      noise.connect(filter);
      filter.connect(gain);
      gain.connect(flipAudioCtx.destination);
      noise.start();
      noise.stop(flipAudioCtx.currentTime + 0.15);
    } catch (e) {
    }
  }

  // src/viewer/parts/navigate.js
  function setupNavigate(viewer) {
    var container = viewer.container;
    var applyFlipOffsets = viewer.applyFlipOffsets;
    var beginFlip = viewer.beginFlip;
    var disconnectPageObserver = viewer.disconnectPageObserver;
    var dispatchEvent = viewer.dispatchEvent;
    var dispatchPage = viewer.dispatchPage;
    var fileUrl = viewer.fileUrl;
    var fitShellToBook = viewer.fitShellToBook;
    var hideLoader = viewer.hideLoader;
    var holdFocus = viewer.holdFocus;
    var i18n = viewer.i18n;
    var isNarrow = viewer.isNarrow;
    var makeSlot = viewer.makeSlot;
    var pagesEl = viewer.pagesEl;
    var persistLocation = viewer.persistLocation;
    var prefetchNext = viewer.prefetchNext;
    var reducedMotion = viewer.reducedMotion;
    var releaseSlotCanvas = viewer.releaseSlotCanvas;
    var renderSlot = viewer.renderSlot;
    var retireSlots = viewer.retireSlots;
    var runFlip = viewer.runFlip;
    var scrollSlotSize = viewer.scrollSlotSize;
    var scrollToSpot = viewer.scrollToSpot;
    var showCurrentThumb = viewer.showCurrentThumb;
    var state = viewer.state;
    var status = viewer.status;
    var updateToolbar = viewer.updateToolbar;
    var viewMode = viewer.viewMode;
    var visibleNums = viewer.visibleNums;
    viewer.goTo = goTo;
    viewer.renderCurrent = renderCurrent;
    viewer.updateVisibleScrollPage = updateVisibleScrollPage;
    function rebuildSlots() {
      disconnectPageObserver();
      retireSlots();
      clearChildren(pagesEl);
      if (viewer.flipStage) {
        pagesEl.appendChild(viewer.flipStage);
      }
      var mode = viewMode();
      pagesEl.classList.toggle("is-scroll", mode === "scroll");
      pagesEl.classList.toggle("is-spread", mode === "spread");
      pagesEl.classList.toggle("is-page", mode === "page");
      pagesEl.classList.toggle("is-flip", mode === "flip");
      visibleNums().forEach(function(n) {
        var slot = makeSlot(n);
        viewer.slots.push(slot);
        pagesEl.appendChild(slot.wrap);
      });
      applyFlipOffsets();
      if (mode === "scroll" && typeof window.IntersectionObserver === "function") {
        viewer.pageObserver = new window.IntersectionObserver(
          function(entries) {
            entries.forEach(function(entry) {
              var n = Number(entry.target.getAttribute("data-page"));
              var slot = viewer.slots.filter(function(s) {
                return s.pageNum === n;
              })[0];
              if (!slot) {
                return;
              }
              if (entry.isIntersecting) {
                if (!slot.rendered) {
                  renderSlot(slot);
                }
              } else {
                if (slot.rendered && Math.abs(slot.pageNum - state.page) > 3) {
                  releaseSlotCanvas(slot);
                }
              }
            });
          },
          { root: pagesEl, rootMargin: "300px 0px", threshold: 0.01 }
        );
        viewer.slots.forEach(function(slot) {
          viewer.pageObserver.observe(slot.wrap);
        });
      }
    }
    function slotsMatch(expected) {
      if (viewer.slots.length !== expected.length) {
        return false;
      }
      return viewer.slots.every(function(slot, i) {
        return slot.pageNum === expected[i];
      });
    }
    function scrollSlotIntoView(pageNum) {
      if (viewer.linkSpot && viewer.linkSpot.page === pageNum && scrollToSpot(pageNum, viewer.linkSpot.top)) {
        return;
      }
      var slot = viewer.slots.filter(function(s) {
        return s.pageNum === pageNum;
      })[0];
      if (slot && slot.wrap.scrollIntoView) {
        slot.wrap.scrollIntoView({ block: "start", inline: "nearest" });
      }
    }
    function scrollAnchor() {
      var slot = slotOf(state.page);
      var box = pagesEl.getBoundingClientRect();
      var r = slot ? slot.wrap.getBoundingClientRect() : null;
      if (!r || !r.height || r.bottom <= box.top || r.top >= box.bottom) {
        return null;
      }
      return (box.top - r.top) / r.height;
    }
    function restoreScrollAnchor(share) {
      var slot = slotOf(state.page);
      var box = pagesEl.getBoundingClientRect();
      var r = slot.wrap.getBoundingClientRect();
      pagesEl.scrollTop += r.top + share * r.height - box.top;
    }
    function slotOf(pageNum) {
      return viewer.slots.filter(function(s) {
        return s.pageNum === pageNum;
      })[0];
    }
    function resizeScrollSlots() {
      viewer.slots.forEach(function(slot) {
        var size = scrollSlotSize(slot.pageNum);
        if (size) {
          slot.wrap.style.width = size.w + "px";
          slot.wrap.style.height = size.h + "px";
        }
      });
    }
    function redrawScrollSlots() {
      var box = pagesEl.getBoundingClientRect();
      viewer.slots.forEach(function(slot) {
        if (slot.rendered) {
          var r = slot.wrap.getBoundingClientRect();
          if (r.bottom < box.top - 300 || r.top > box.bottom + 300) {
            releaseSlotCanvas(slot);
          }
          slot.rendered = false;
        }
        if (viewer.pageObserver) {
          viewer.pageObserver.unobserve(slot.wrap);
          viewer.pageObserver.observe(slot.wrap);
        }
      });
    }
    function updateVisibleScrollPage() {
      if (viewMode() !== "scroll" || !viewer.slots.length) {
        return;
      }
      var box = pagesEl.getBoundingClientRect();
      var targetY = box.top + Math.min(box.height, 80);
      var best = state.page;
      var bestDist = Infinity;
      viewer.slots.forEach(function(slot) {
        var r = slot.wrap.getBoundingClientRect();
        var d = Math.abs(r.top - targetY);
        if (d < bestDist) {
          bestDist = d;
          best = slot.pageNum;
        }
      });
      if (best !== state.page) {
        state.page = best;
        updateToolbar();
        persistLocation();
        dispatchPage();
      }
    }
    function showRenderError(err) {
      if (err && err.name === "RenderingCancelledException") {
        return;
      }
      if (window.console && window.console.error) {
        window.console.error("Flipset: page render failed", err);
      }
      hideLoader();
      if (!status.parentNode) {
        container.appendChild(status);
      }
      status.hidden = false;
      status.classList.add("flipset-error");
      status.setAttribute("role", "alert");
      status.textContent = "";
      status.appendChild(viewer.errorCard({
        title: i18n.errRenderTitle || "This page could not be shown",
        desc: i18n.errRenderDesc || "The page did not draw. Try again, or open the PDF directly.",
        onRetry: retryRender,
        openUrl: fileUrl
      }));
      dispatchEvent("flipset:error", { stage: "render", kind: "render", error: err });
    }
    function retryRender() {
      holdFocus(status);
      status.classList.remove("flipset-error");
      status.setAttribute("role", "status");
      status.textContent = "";
      status.hidden = true;
      renderCurrent();
    }
    function renderCurrent() {
      if (!state.pdf) {
        return Promise.resolve();
      }
      if (state.textView) {
        updateToolbar();
        return Promise.resolve();
      }
      container.classList.toggle("is-narrow", isNarrow());
      fitShellToBook();
      var mode = viewMode();
      var expected = visibleNums();
      var share = null;
      if (!slotsMatch(expected)) {
        rebuildSlots();
      } else if (mode === "scroll" && !viewer.linkSpot) {
        share = scrollAnchor();
      }
      container.style.overflow = "hidden";
      pagesEl.style.overflow = mode === "scroll" || state.fitMode === "none" || state.tool === "pan" ? "auto" : "hidden";
      if (mode === "scroll") {
        resizeScrollSlots();
        if (share !== null) {
          restoreScrollAnchor(share);
        } else {
          scrollSlotIntoView(state.page);
        }
        redrawScrollSlots();
        var nearby = viewer.slots.filter(function(slot) {
          return Math.abs(slot.pageNum - state.page) <= 1;
        });
        var chain = Promise.resolve();
        nearby.forEach(function(slot) {
          chain = chain.then(function() {
            return renderSlot(slot);
          });
        });
        var target = state.page;
        return chain.then(function() {
          if (share === null && target === state.page) {
            scrollSlotIntoView(target);
          }
          updateToolbar();
        }).catch(showRenderError);
      }
      var all = Promise.resolve();
      viewer.slots.forEach(function(slot) {
        all = all.then(function() {
          return renderSlot(slot);
        });
      });
      return all.then(function() {
        applyFlipOffsets();
        updateToolbar();
        prefetchNext();
      }).catch(showRenderError);
    }
    function goTo(page, opts) {
      var silent = opts && opts.silent;
      page = clamp(parseInt(page, 10) || 1, 1, state.numPages);
      var changed = page !== state.page;
      var prevPage = state.page;
      if (viewer.linkSpot && viewer.linkSpot.page !== page) {
        viewer.linkSpot = null;
      }
      state.page = page;
      var mode = viewMode();
      var flipCtx = null;
      if (mode === "flip" && changed && !silent && !state.textView && state.fitMode !== "none" && !reducedMotion() && !slotsMatch(visibleNums())) {
        var turn = page > prevPage ? 1 : -1;
        flipCtx = beginFlip(state.rtl ? -turn : turn);
      }
      var after = function() {
        viewer.autoLastTurn = Date.now();
        persistLocation();
        if (changed) {
          showCurrentThumb();
        }
        if (changed && !silent) {
          if (mode === "flip") {
            playPageTurnSound();
          }
          dispatchPage();
        }
      };
      if (state.textView) {
        updateToolbar();
        after();
        return Promise.resolve();
      }
      if (mode === "scroll" && viewer.slots.length === state.numPages) {
        var slot = viewer.slots.filter(function(s) {
          return s.pageNum === page;
        })[0];
        return (slot ? renderSlot(slot) : Promise.resolve()).then(function() {
          scrollSlotIntoView(page);
          updateToolbar();
          after();
        }).catch(showRenderError);
      }
      return renderCurrent().then(function() {
        if (flipCtx) {
          runFlip(flipCtx);
        }
        after();
      });
    }
  }

  // src/viewer/parts/actions.js
  function setupActions(viewer) {
    var container = viewer.container;
    var dispatchEvent = viewer.dispatchEvent;
    var endFlip = viewer.endFlip;
    var goTo = viewer.goTo;
    var pagesEl = viewer.pagesEl;
    var panBtn = viewer.panBtn;
    var persistZoom = viewer.persistZoom;
    var preferredView = viewer.preferredView;
    var renderCurrent = viewer.renderCurrent;
    var retireSlots = viewer.retireSlots;
    var state = viewer.state;
    var updateViewButton = viewer.updateViewButton;
    var viewMode = viewer.viewMode;
    viewer.cycleFit = cycleFit;
    viewer.cycleView = cycleView;
    viewer.fitPage = fitPage;
    viewer.fitWidth = fitWidth;
    viewer.nextPage = nextPage;
    viewer.prevPage = prevPage;
    viewer.rotatePage = rotatePage;
    viewer.scrollPageByKey = scrollPageByKey;
    viewer.setTool = setTool;
    viewer.setZoom = setZoom;
    viewer.zoomBy = zoomBy;
    function nextPage() {
      if (viewMode() === "spread" || viewMode() === "flip") {
        if (state.page <= 1) {
          return goTo(2);
        }
        var left = state.page % 2 === 0 ? state.page : state.page - 1;
        return goTo(left + 2);
      }
      return goTo(state.page + 1);
    }
    function prevPage() {
      if (viewMode() === "spread" || viewMode() === "flip") {
        if (state.page <= 2) {
          return goTo(1);
        }
        var left = state.page % 2 === 0 ? state.page : state.page - 1;
        return goTo(Math.max(1, left - 2));
      }
      return goTo(state.page - 1);
    }
    function setZoom(next) {
      state.fitMode = "none";
      state.zoom = clamp(next, 0.4, 3);
      viewer.stopGlide();
      var done = renderCurrent();
      dispatchEvent("flipset:zoom", { zoom: state.zoom, fitMode: "none" });
      persistZoom();
      return done;
    }
    function zoomBy(delta) {
      setZoom((state.fitMode === "none" ? state.zoom : 1) + delta);
    }
    function fitPage() {
      state.fitMode = "page";
      state.zoom = 1;
      var done = renderCurrent();
      dispatchEvent("flipset:zoom", { zoom: 1, fitMode: "page" });
      persistZoom();
      return done;
    }
    function fitWidth() {
      state.fitMode = "width";
      state.zoom = 1;
      var done = renderCurrent();
      dispatchEvent("flipset:zoom", { zoom: 1, fitMode: "width" });
      persistZoom();
      return done;
    }
    function cycleFit() {
      if (state.fitMode === "page") {
        fitWidth();
      } else {
        fitPage();
      }
    }
    function rotatePage() {
      state.rotation = (state.rotation + 90) % 360;
      renderCurrent();
      dispatchEvent("flipset:rotate", { rotation: state.rotation, page: state.page });
    }
    function scrollPageByKey(key) {
      var step = 60;
      var dx = key === "ArrowRight" ? step : key === "ArrowLeft" ? -step : 0;
      var dy = key === "ArrowDown" ? step : key === "ArrowUp" ? -step : 0;
      if (!dx && !dy) {
        return false;
      }
      var before = dx ? pagesEl.scrollLeft : pagesEl.scrollTop;
      if (dx) {
        pagesEl.scrollLeft += dx;
        return pagesEl.scrollLeft !== before;
      }
      pagesEl.scrollTop += dy;
      return pagesEl.scrollTop !== before;
    }
    function cycleView() {
      endFlip();
      var i = VIEW_MODES.indexOf(preferredView());
      var next = VIEW_MODES[(i + 1) % VIEW_MODES.length];
      state.viewMode = next;
      container.setAttribute("data-view", next);
      retireSlots();
      updateViewButton();
      renderCurrent();
    }
    function setTool(tool) {
      state.tool = tool === "pan" ? "pan" : "select";
      container.classList.toggle("is-pan", state.tool === "pan");
      if (panBtn) {
        panBtn.classList.toggle("is-active", state.tool === "pan");
        panBtn.setAttribute("aria-checked", state.tool === "pan" ? "true" : "false");
      }
      pagesEl.style.overflow = viewMode() === "scroll" || state.fitMode === "none" || state.tool === "pan" ? "auto" : "hidden";
    }
  }

  // src/viewer/parts/present.js
  function setupPresent(viewer) {
    var container = viewer.container;
    var presentBtn = viewer.presentBtn;
    var shell = viewer.shell;
    var state = viewer.state;
    viewer.exitFs = exitFs;
    viewer.isFs = isFs;
    viewer.requestFs = requestFs;
    viewer.setPresentation = setPresentation;
    function isCoarsePointer() {
      return !!(window.matchMedia && window.matchMedia("(pointer: coarse)").matches);
    }
    function isFs() {
      return !!(document.fullscreenElement || document.webkitFullscreenElement);
    }
    function requestFs(node) {
      var fn = node.requestFullscreen || node.webkitRequestFullscreen || node.msRequestFullscreen;
      if (!fn) {
        return;
      }
      var req = fn.call(node);
      if (req && req.catch) {
        req.catch(function() {
          return void 0;
        });
      }
    }
    function exitFs() {
      var fn = document.exitFullscreen || document.webkitExitFullscreen || document.msExitFullscreen;
      if (fn) {
        fn.call(document);
      }
    }
    function setPresentation(on) {
      state.presentation = !!on;
      if (shell) {
        shell.classList.toggle("is-present", state.presentation);
        if (!state.presentation) {
          shell.classList.remove("is-present-show");
        } else if (isCoarsePointer()) {
          shell.classList.add("is-present-show");
        }
      }
      if (presentBtn) {
        presentBtn.classList.toggle("is-active", state.presentation);
        presentBtn.setAttribute("aria-checked", state.presentation ? "true" : "false");
      }
      var node = shell || container;
      if (state.presentation) {
        if (!isFs()) {
          requestFs(node);
        }
      } else if (isFs()) {
        exitFs();
      }
    }
  }

  // src/viewer/parts/autoflip.js
  function setupAutoflip(viewer) {
    var container = viewer.container;
    var autoflipBtn = viewer.autoflipBtn;
    var dispatchEvent = viewer.dispatchEvent;
    var exitFs = viewer.exitFs;
    var goTo = viewer.goTo;
    var i18n = viewer.i18n;
    var isFs = viewer.isFs;
    var nextPage = viewer.nextPage;
    var pageLive = viewer.pageLive;
    var requestFs = viewer.requestFs;
    var shareModal = viewer.shareModal;
    var shell = viewer.shell;
    var shortcutsModal = viewer.shortcutsModal;
    var state = viewer.state;
    var viewMode = viewer.viewMode;
    var visibleNums = viewer.visibleNums;
    viewer.setAutoflip = setAutoflip;
    viewer.toggleAutoflip = toggleAutoflip;
    viewer.toggleFullscreen = toggleFullscreen;
    var autoSecs = clamp(parseFloat(container.getAttribute("data-autoflip")) || 0, 0, 120);
    viewer.autoSecs = autoSecs;
    var autoLoop = container.getAttribute("data-autoflip-loop") === "1";
    var autoTimer = 0;
    viewer.autoLastTurn = 0;
    var autoHover = false;
    var autoSeen = typeof window.IntersectionObserver !== "function";
    function autoBlocked() {
      if (autoHover || !autoSeen || document.hidden || viewer.flipBusy || state.textView) {
        return true;
      }
      if (state.fitMode === "none") {
        return true;
      }
      return !!(shortcutsModal && !shortcutsModal.hidden || shareModal && !shareModal.hidden);
    }
    function autoAtEnd() {
      return viewMode() === "scroll" ? state.page >= state.numPages : visibleNums().indexOf(state.numPages) !== -1;
    }
    function autoTick() {
      if (!state.autoflip || !state.pdf) {
        return;
      }
      var now = Date.now();
      if (autoBlocked()) {
        viewer.autoLastTurn = now;
        return;
      }
      if (now - viewer.autoLastTurn < autoSecs * 1e3) {
        return;
      }
      viewer.autoLastTurn = now;
      if (autoAtEnd()) {
        if (autoLoop && state.numPages > 1) {
          goTo(1);
        } else {
          setAutoflip(false, i18n.autoflipDone || "Slideshow finished");
        }
        return;
      }
      nextPage();
    }
    function setAutoflip(on, message) {
      on = !!on && autoSecs > 0;
      var changed = on !== state.autoflip;
      state.autoflip = on;
      window.clearInterval(autoTimer);
      autoTimer = 0;
      if (on) {
        viewer.autoLastTurn = Date.now();
        autoTimer = window.setInterval(autoTick, 250);
      }
      if (autoflipBtn) {
        autoflipBtn.classList.toggle("is-active", on);
        autoflipBtn.setAttribute("aria-checked", on ? "true" : "false");
      }
      if (shell) {
        shell.classList.toggle("is-autoflip", on);
      }
      if (changed) {
        if (pageLive && message !== "") {
          pageLive.textContent = message || (on ? i18n.autoflipOn || "Slideshow playing" : i18n.autoflipPaused || "Slideshow paused");
        }
        dispatchEvent("flipset:autoflip", { playing: on, seconds: autoSecs });
      }
    }
    function toggleAutoflip() {
      if (autoSecs <= 0) {
        return;
      }
      if (!state.autoflip && autoAtEnd() && state.numPages > 1) {
        goTo(1);
      }
      setAutoflip(!state.autoflip);
    }
    if (autoSecs > 0) {
      var autoTarget = shell || container;
      autoTarget.addEventListener("pointerenter", function(e) {
        autoHover = e.pointerType === "mouse";
      });
      autoTarget.addEventListener("pointerleave", function() {
        autoHover = false;
      });
      if (typeof window.IntersectionObserver === "function") {
        new window.IntersectionObserver(function(entries) {
          autoSeen = entries.some(function(entry) {
            return entry.isIntersecting;
          });
        }, { threshold: 0.35 }).observe(autoTarget);
      }
    }
    function toggleFullscreen() {
      var node = shell || container;
      if (!isFs()) {
        requestFs(node);
      } else {
        exitFs();
      }
    }
    var MAX_PRINT_PAGES = 24;
    viewer.MAX_PRINT_PAGES = MAX_PRINT_PAGES;
    var PRINT_TARGET_WIDTH = 1654;
    viewer.PRINT_TARGET_WIDTH = PRINT_TARGET_WIDTH;
    var PRINT_MAX_PIXELS = 16e6;
    viewer.PRINT_MAX_PIXELS = PRINT_MAX_PIXELS;
  }

  // src/viewer/parts/print.js
  function setupPrint(viewer) {
    var dispatchEvent = viewer.dispatchEvent;
    var fileUrl = viewer.fileUrl;
    var i18n = viewer.i18n;
    var MAX_PRINT_PAGES = viewer.MAX_PRINT_PAGES;
    var pagesEl = viewer.pagesEl;
    var PRINT_MAX_PIXELS = viewer.PRINT_MAX_PIXELS;
    var PRINT_TARGET_WIDTH = viewer.PRINT_TARGET_WIDTH;
    var spreadPages = viewer.spreadPages;
    var state = viewer.state;
    var viewMode = viewer.viewMode;
    viewer.printCurrent = printCurrent;
    function printPageNums() {
      var mode = viewMode();
      if (mode === "spread" || mode === "flip") {
        return spreadPages(state.page);
      }
      if (mode === "scroll") {
        var box = pagesEl.getBoundingClientRect();
        var visible = viewer.slots.filter(function(s) {
          var r = s.wrap.getBoundingClientRect();
          return r.bottom > box.top + 1 && r.top < box.bottom - 1;
        }).map(function(s) {
          return s.pageNum;
        }).slice(0, MAX_PRINT_PAGES);
        return visible.length ? visible : [state.page];
      }
      return [state.page];
    }
    function renderPageForPrint(pageNum) {
      return state.pdf.getPage(pageNum).then(function(page) {
        var base = page.getViewport({ scale: 1, rotation: state.rotation });
        var scale = clamp(PRINT_TARGET_WIDTH / base.width, 0.5, 4);
        var vp = page.getViewport({ scale, rotation: state.rotation });
        if (vp.width * vp.height > PRINT_MAX_PIXELS) {
          scale *= Math.sqrt(PRINT_MAX_PIXELS / (vp.width * vp.height));
          vp = page.getViewport({ scale, rotation: state.rotation });
        }
        var canvas = document.createElement("canvas");
        canvas.width = Math.max(1, Math.floor(vp.width));
        canvas.height = Math.max(1, Math.floor(vp.height));
        return page.render({ canvas, viewport: vp }).promise.then(function() {
          return new Promise(function(resolve, reject) {
            canvas.toBlob(function(blob) {
              canvas.width = 1;
              canvas.height = 1;
              if (blob) {
                resolve(blob);
              } else {
                reject(new Error("toBlob failed"));
              }
            }, "image/png");
          });
        });
      });
    }
    function printCurrent() {
      if (!state.pdf) {
        return;
      }
      var nums = printPageNums();
      if (!nums.length) {
        return;
      }
      var frame = window.open("", "_blank");
      if (!frame) {
        return;
      }
      var urls = [];
      var revoke = function() {
        urls.forEach(function(u) {
          window.URL.revokeObjectURL(u);
        });
        urls = [];
      };
      try {
        frame.document.title = "Print";
        frame.document.body.textContent = i18n.loading || "Loading…";
      } catch (err) {
      }
      dispatchEvent("flipset:print", { page: state.page, pages: nums });
      var chain = Promise.resolve();
      nums.forEach(function(n) {
        chain = chain.then(function() {
          if (frame.closed) {
            throw new Error("print window closed");
          }
          return renderPageForPrint(n).then(function(blob) {
            urls.push(window.URL.createObjectURL(blob));
          });
        });
      });
      chain.then(function() {
        var doc = frame.document;
        doc.body.textContent = "";
        var style = doc.createElement("style");
        style.textContent = "html,body{margin:0;padding:0}img{display:block;max-width:100%;max-height:98vh;margin:0 auto}img+img{break-before:page;page-break-before:always}";
        doc.head.appendChild(style);
        var pending = urls.length;
        var done = function() {
          pending -= 1;
          if (pending <= 0 && !frame.closed) {
            frame.focus();
            frame.print();
          }
        };
        frame.addEventListener("afterprint", revoke);
        urls.forEach(function(u) {
          var img = doc.createElement("img");
          img.onload = done;
          img.onerror = done;
          img.src = u;
          doc.body.appendChild(img);
        });
      }).catch(function() {
        revoke();
        if (!frame.closed) {
          frame.location.href = fileUrl;
        }
      });
    }
  }

  // src/viewer/parts/find.js
  function setupFind(viewer) {
    var toolbar = viewer.toolbar;
    var dispatchEvent = viewer.dispatchEvent;
    var findInput = viewer.findInput;
    var goTo = viewer.goTo;
    var highlightAll = viewer.highlightAll;
    var moreBtn = viewer.moreBtn;
    var pageText = viewer.pageText;
    var state = viewer.state;
    var updateFindStatus = viewer.updateFindStatus;
    viewer.clearFind = clearFind;
    viewer.findInDocument = findInDocument;
    viewer.findText = findText;
    viewer.focusFind = focusFind;
    function collectHits(query) {
      var needle = foldQuery(query);
      var hits = [];
      var chain = Promise.resolve();
      var n;
      for (n = 1; n <= state.numPages; n++) {
        (function(pageNum) {
          chain = chain.then(function() {
            return state.query === query ? pageText(pageNum) : "";
          }).then(function(text) {
            findAll(text, needle).forEach(function(at, index) {
              hits.push({ page: pageNum, index });
            });
          });
        })(n);
      }
      return chain.then(function() {
        return hits;
      });
    }
    function findInDocument(dir) {
      return search(findInput ? findInput.value.trim() : "", dir, state.page);
    }
    function findText(text) {
      var query = String(text || "").trim();
      if (findInput) {
        findInput.value = query;
      }
      state.findQuery = "";
      return search(query, 0, 1).then(function() {
        return state.query === query ? state.findHits.length : 0;
      });
    }
    function search(query, dir, from) {
      state.query = query;
      if (!foldQuery(query) || !state.pdf) {
        state.query = "";
        state.findHits = [];
        state.findAt = 0;
        state.findQuery = "";
        highlightAll();
        updateFindStatus();
        return Promise.resolve();
      }
      function jump() {
        if (!state.findHits.length) {
          highlightAll();
          updateFindStatus();
          dispatchEvent("flipset:search", { query, hitsCount: 0 });
          return Promise.resolve();
        }
        if (dir) {
          state.findAt = (state.findAt + dir + state.findHits.length) % state.findHits.length;
        }
        var hit = state.findHits[state.findAt];
        viewer.findTarget = hit;
        return goTo(hit.page).then(function() {
          highlightAll();
          updateFindStatus();
          dispatchEvent("flipset:search", { query, hitsCount: state.findHits.length, currentHit: state.findAt + 1 });
        });
      }
      if (state.findQuery !== query) {
        return collectHits(query).then(function(hits) {
          if (state.query !== query) {
            return void 0;
          }
          state.findQuery = query;
          state.findHits = hits;
          var i = 0;
          while (i < hits.length && hits[i].page < from) {
            i++;
          }
          state.findAt = i < hits.length ? i : 0;
          dir = 0;
          return jump();
        });
      }
      return jump();
    }
    function clearFind() {
      if (findInput) {
        findInput.value = "";
      }
      state.query = "";
      state.findHits = [];
      state.findAt = 0;
      state.findQuery = "";
      viewer.findTarget = null;
      highlightAll();
      updateFindStatus();
    }
    function focusFind() {
      if (toolbar && toolbar.classList.contains && window.matchMedia && window.matchMedia("(max-width: 720px)").matches) {
        toolbar.classList.add("is-more-open");
        if (moreBtn) {
          moreBtn.setAttribute("aria-expanded", "true");
        }
      }
      if (findInput) {
        findInput.focus();
        if (findInput.select) {
          findInput.select();
        }
      }
    }
  }

  // src/viewer/parts/panels.js
  function setupPanels(viewer) {
    var container = viewer.container;
    var goToDest = viewer.goToDest;
    var i18n = viewer.i18n;
    var panelGroup = viewer.panelGroup;
    var renderCurrent = viewer.renderCurrent;
    var showCurrentThumb = viewer.showCurrentThumb;
    var side = viewer.side;
    var sideTitle = viewer.sideTitle;
    var state = viewer.state;
    var thumbsBtn = viewer.thumbsBtn;
    var thumbsPanel = viewer.thumbsPanel;
    var tocBtn = viewer.tocBtn;
    var tocPanel = viewer.tocPanel;
    viewer.closePanel = closePanel;
    viewer.fillOutline = fillOutline;
    viewer.revealPanelButton = revealPanelButton;
    viewer.togglePanel = togglePanel;
    function revealPanelButton(btn) {
      if (!btn) {
        return;
      }
      btn.hidden = false;
      if (panelGroup) {
        panelGroup.hidden = false;
      }
    }
    function closePanel() {
      if (side.contains(document.activeElement)) {
        var toggle = side.getAttribute("data-mode") === "toc" ? tocBtn : thumbsBtn;
        (toggle && toggle.offsetParent !== null ? toggle : container).focus({ preventScroll: true });
      }
      side.hidden = true;
      side.setAttribute("data-mode", "");
      container.classList.remove("has-side");
      tocPanel.hidden = true;
      thumbsPanel.hidden = true;
      if (tocBtn) {
        tocBtn.setAttribute("aria-expanded", "false");
      }
      if (thumbsBtn) {
        thumbsBtn.setAttribute("aria-expanded", "false");
      }
      if (state.pdf) {
        renderCurrent();
      }
    }
    function openPanel(mode) {
      side.hidden = false;
      side.setAttribute("data-mode", mode);
      container.classList.add("has-side");
      tocPanel.hidden = mode !== "toc";
      thumbsPanel.hidden = mode !== "thumbs";
      sideTitle.textContent = mode === "toc" ? i18n.toc || "Table of contents" : i18n.thumbs || "Page thumbnails";
      if (tocBtn) {
        tocBtn.setAttribute("aria-expanded", mode === "toc" ? "true" : "false");
      }
      if (thumbsBtn) {
        thumbsBtn.setAttribute("aria-expanded", mode === "thumbs" ? "true" : "false");
      }
      if (mode === "thumbs") {
        showCurrentThumb();
      }
      if (state.pdf) {
        renderCurrent();
      }
    }
    function togglePanel(mode) {
      if (!side.hidden && side.getAttribute("data-mode") === mode) {
        closePanel();
      } else {
        openPanel(mode);
      }
    }
    function addOutlineItem(item, depth) {
      var btn = document.createElement("button");
      btn.type = "button";
      btn.className = "flipset-toc-item";
      btn.setAttribute("data-depth", String(depth));
      btn.textContent = item.title || "";
      btn.addEventListener("click", function() {
        goToDest(item.dest);
      });
      tocPanel.appendChild(btn);
    }
    function fillOutline(items) {
      clearChildren(tocPanel);
      (items || []).forEach(function(item) {
        addOutlineItem(item, 0);
        if (item.items && item.items.length) {
          item.items.forEach(function(child) {
            addOutlineItem(child, 1);
          });
        }
      });
    }
  }

  // src/viewer/parts/thumbs.js
  function setupThumbs(viewer) {
    var goTo = viewer.goTo;
    var highlightCurrentThumb = viewer.highlightCurrentThumb;
    var i18n = viewer.i18n;
    var labelFor = viewer.labelFor;
    var shell = viewer.shell;
    var showCurrentThumb = viewer.showCurrentThumb;
    var state = viewer.state;
    var thumbsPanel = viewer.thumbsPanel;
    viewer.buildScrubber = buildScrubber;
    viewer.buildThumbs = buildThumbs;
    viewer.updateScrubber = updateScrubber;
    function thumbCanvasFor(pageNum) {
      if (state.thumbCache[pageNum]) {
        return Promise.resolve(state.thumbCache[pageNum]);
      }
      if (state.thumbPromise[pageNum]) {
        return state.thumbPromise[pageNum];
      }
      var promise = state.pdf.getPage(pageNum).then(function(page) {
        var targetW = 96;
        var base = page.getViewport({ scale: 1 });
        var scale = targetW / base.width;
        var viewport = page.getViewport({ scale });
        var thumbCanvas = document.createElement("canvas");
        thumbCanvas.width = Math.floor(viewport.width);
        thumbCanvas.height = Math.floor(viewport.height);
        thumbCanvas.setAttribute("aria-hidden", "true");
        return page.render({
          canvas: thumbCanvas,
          viewport
        }).promise.then(function() {
          state.thumbCache[pageNum] = thumbCanvas;
          return thumbCanvas;
        });
      });
      state.thumbPromise[pageNum] = promise;
      promise.catch(function() {
        delete state.thumbPromise[pageNum];
      });
      return promise;
    }
    viewer.scrub = null;
    function updateScrubber() {
      if (!viewer.scrub) {
        return;
      }
      viewer.scrub.input.max = String(state.numPages);
      viewer.scrub.input.value = String(state.page);
      var text = (i18n.pageStatus || "Page %1$s of %2$s").replace("%1$s", labelFor(state.page)).replace("%2$s", String(state.numPages));
      viewer.scrub.input.setAttribute("aria-valuetext", text);
      viewer.scrub.input.style.setProperty("--flipset-scrub-fill", (state.numPages > 1 ? (state.page - 1) / (state.numPages - 1) * 100 : 0) + "%");
    }
    function showScrubTip(n) {
      var tip = viewer.scrub.tip;
      var ratio = state.numPages > 1 ? (n - 1) / (state.numPages - 1) : 0;
      if (state.rtl) {
        ratio = 1 - ratio;
      }
      var track = viewer.scrub.input.getBoundingClientRect();
      var wrapBox = viewer.scrub.wrap.getBoundingClientRect();
      tip.hidden = false;
      viewer.scrub.label.textContent = labelFor(n);
      var x = track.left - wrapBox.left + 7 + ratio * Math.max(0, track.width - 14);
      var half = tip.offsetWidth / 2;
      x = Math.max(half, Math.min(wrapBox.width - half, x));
      tip.style.left = x + "px";
      viewer.scrub.shown = n;
      if (!state.pdf) {
        return;
      }
      thumbCanvasFor(n).then(function(source) {
        if (viewer.scrub.shown !== n || tip.hidden) {
          return;
        }
        var ctx = viewer.scrub.thumb.getContext("2d");
        viewer.scrub.thumb.width = source.width;
        viewer.scrub.thumb.height = source.height;
        ctx.drawImage(source, 0, 0);
        viewer.scrub.thumb.hidden = false;
        tip.style.left = Math.max(tip.offsetWidth / 2, Math.min(wrapBox.width - tip.offsetWidth / 2, x)) + "px";
      }).catch(function() {
        return void 0;
      });
    }
    function hideScrubTip() {
      if (viewer.scrub) {
        viewer.scrub.tip.hidden = true;
        viewer.scrub.shown = 0;
      }
    }
    function buildScrubber() {
      var chrome = shell ? $(".flipset-chrome", shell) : null;
      if (viewer.scrub || !chrome || state.numPages < 3 || String(config.scrubber) === "0") {
        return;
      }
      var wrap = document.createElement("div");
      wrap.className = "flipset-scrub";
      var input = document.createElement("input");
      input.type = "range";
      input.className = "flipset-scrub-input";
      input.min = "1";
      input.step = "1";
      input.setAttribute("aria-label", i18n.pageSlider || "Go to page");
      var tip = document.createElement("div");
      tip.className = "flipset-scrub-tip";
      tip.hidden = true;
      tip.setAttribute("aria-hidden", "true");
      var thumb = document.createElement("canvas");
      thumb.className = "flipset-scrub-thumb";
      thumb.hidden = true;
      var label = document.createElement("span");
      label.className = "flipset-scrub-label";
      tip.appendChild(thumb);
      tip.appendChild(label);
      wrap.appendChild(input);
      wrap.appendChild(tip);
      chrome.appendChild(wrap);
      chrome.classList.add("has-scrub");
      viewer.scrub = { wrap, input, tip, thumb, label, shown: 0, dragging: false };
      input.addEventListener("pointerdown", function() {
        viewer.scrub.dragging = true;
      });
      input.addEventListener("input", function() {
        var n = Number(input.value);
        if (viewer.scrub.dragging) {
          showScrubTip(n);
        } else {
          goTo(n);
        }
      });
      input.addEventListener("change", function() {
        viewer.scrub.dragging = false;
        hideScrubTip();
        goTo(Number(input.value));
      });
      ["pointerup", "pointercancel", "blur"].forEach(function(type) {
        input.addEventListener(type, function() {
          viewer.scrub.dragging = false;
          hideScrubTip();
        });
      });
      updateScrubber();
    }
    function renderThumbCanvas(btn) {
      var pageNum = Number(btn.getAttribute("data-page"));
      var slot = $(".flipset-thumb-slot", btn);
      if (!pageNum || !slot || !state.pdf) {
        return;
      }
      if (state.thumbCache[pageNum] && slot.contains(state.thumbCache[pageNum])) {
        return;
      }
      thumbCanvasFor(pageNum).then(function(thumbCanvas) {
        setChildren(slot, thumbCanvas);
        slot.style.minHeight = "";
        if (viewer.thumbFollow) {
          showCurrentThumb();
        }
      }).catch(function() {
        return void 0;
      });
    }
    function buildThumbs() {
      clearChildren(thumbsPanel);
      if (viewer.thumbObserver && viewer.thumbObserver.disconnect) {
        viewer.thumbObserver.disconnect();
      }
      viewer.thumbObserver = null;
      if (typeof window.IntersectionObserver === "function") {
        viewer.thumbObserver = new window.IntersectionObserver(
          function(entries) {
            entries.forEach(function(entry) {
              if (entry.isIntersecting) {
                renderThumbCanvas(entry.target);
              }
            });
          },
          { root: thumbsPanel, rootMargin: "80px 0px", threshold: 0.01 }
        );
      }
      var n;
      for (n = 1; n <= state.numPages; n++) {
        (function(pageNum) {
          var btn = document.createElement("button");
          btn.type = "button";
          btn.className = "flipset-thumb";
          btn.setAttribute("data-page", String(pageNum));
          btn.setAttribute("aria-label", (i18n.pageStatus || "Page %1$s of %2$s").replace("%1$s", String(pageNum)).replace("%2$s", String(state.numPages)));
          var slot = document.createElement("div");
          slot.className = "flipset-thumb-slot";
          var label = document.createElement("span");
          label.className = "flipset-thumb-label";
          label.textContent = String(pageNum);
          btn.appendChild(slot);
          btn.appendChild(label);
          btn.addEventListener("click", function() {
            goTo(pageNum);
          });
          thumbsPanel.appendChild(btn);
          if (viewer.thumbObserver) {
            viewer.thumbObserver.observe(btn);
          } else {
            renderThumbCanvas(btn);
          }
        })(n);
      }
      highlightCurrentThumb();
      reserveThumbSpace();
    }
    function reserveThumbSpace() {
      state.pdf.getPage(1).then(function(page) {
        var base = page.getViewport({ scale: 1 });
        var height = Math.floor(96 * base.height / base.width) + "px";
        $$(".flipset-thumb-slot", thumbsPanel).forEach(function(slot) {
          if (!slot.firstChild) {
            slot.style.minHeight = height;
          }
        });
        if (viewer.thumbFollow) {
          showCurrentThumb();
        }
      }).catch(function() {
        return void 0;
      });
    }
  }

  // src/viewer/parts/document.js
  function setupDocument(viewer) {
    var container = viewer.container;
    var autoSecs = viewer.autoSecs;
    var buildScrubber = viewer.buildScrubber;
    var buildThumbs = viewer.buildThumbs;
    var dispatchEvent = viewer.dispatchEvent;
    var fillOutline = viewer.fillOutline;
    var fitBook = viewer.fitBook;
    var fitShellToBook = viewer.fitShellToBook;
    var goTo = viewer.goTo;
    var hideLoader = viewer.hideLoader;
    var holdFocus = viewer.holdFocus;
    var i18n = viewer.i18n;
    var nextBtn = viewer.nextBtn;
    var pageFromHash = viewer.pageFromHash;
    var pagesEl = viewer.pagesEl;
    var prevBtn = viewer.prevBtn;
    var reducedMotion = viewer.reducedMotion;
    var rememberPageSize = viewer.rememberPageSize;
    var restoreZoom = viewer.restoreZoom;
    var resumeKey = viewer.resumeKey;
    var revealPanelButton = viewer.revealPanelButton;
    var setAutoflip = viewer.setAutoflip;
    var setPageLabels = viewer.setPageLabels;
    var shell = viewer.shell;
    var shortcutsModal = viewer.shortcutsModal;
    var state = viewer.state;
    var status = viewer.status;
    var thumbsBtn = viewer.thumbsBtn;
    var tocBtn = viewer.tocBtn;
    var updateToolbar = viewer.updateToolbar;
    var viewMode = viewer.viewMode;
    viewer.afterDocumentReady = afterDocumentReady;
    function resolveDirection(pdf) {
      var want = container.getAttribute("data-direction") || "auto";
      if (want === "rtl" || want === "ltr") {
        return Promise.resolve(want === "rtl");
      }
      if (!pdf || typeof pdf.getViewerPreferences !== "function") {
        return Promise.resolve(false);
      }
      return pdf.getViewerPreferences().then(function(prefs) {
        return !!prefs && prefs.Direction === "R2L";
      }).catch(function() {
        return false;
      });
    }
    function applyDirection(rtl) {
      state.rtl = !!rtl;
      if (!shell) {
        return;
      }
      shell.classList.toggle("is-rtl", state.rtl);
      if (state.rtl) {
        shell.setAttribute("dir", "rtl");
        [prevBtn, nextBtn].forEach(function(btn) {
          if (btn && btn.title) {
            btn.title = btn.title.replace("←", "\0").replace("→", "←").replace("\0", "→");
          }
        });
        if (shortcutsModal) {
          $$("kbd", shortcutsModal).forEach(function(key) {
            if (key.textContent === "→") {
              key.textContent = "←";
            } else if (key.textContent === "←") {
              key.textContent = "→";
            }
          });
        }
      }
    }
    function afterDocumentReady(pdf) {
      return resolveDirection(pdf).then(function(rtl) {
        applyDirection(rtl);
        return measureFirstPage(pdf);
      }).then(function() {
        return documentReady(pdf);
      });
    }
    function measureFirstPage(pdf) {
      return pdf.getPage(1).then(function(first) {
        var size = first.getViewport({ scale: 1 });
        viewer.firstPageSize = { w: size.width, h: size.height };
        rememberPageSize(1, first);
      }).catch(function() {
        return void 0;
      });
    }
    function documentReady(pdf) {
      state.pdf = pdf;
      state.numPages = pdf.numPages || 1;
      updateToolbar();
      if (viewer.passwordForm) {
        holdFocus(viewer.passwordForm);
        viewer.passwordForm.remove();
        viewer.passwordForm = null;
        viewer.passwordInput = null;
        viewer.passwordError = null;
        viewer.passwordUpdate = null;
      }
      status.classList.remove("is-quiet");
      holdFocus(status);
      status.remove();
      pagesEl.hidden = false;
      container.setAttribute("aria-busy", "false");
      buildThumbs();
      buildScrubber();
      revealPanelButton(thumbsBtn);
      if (pdf.getPageLabels) {
        pdf.getPageLabels().then(setPageLabels).catch(function() {
          return void 0;
        });
      }
      if (pdf.getOutline) {
        pdf.getOutline().then(function(outline) {
          if (outline && outline.length) {
            fillOutline(outline);
            revealPanelButton(tocBtn);
          }
        }).catch(function() {
          return void 0;
        });
      }
      dispatchEvent("flipset:ready", {
        numPages: state.numPages,
        viewMode: viewMode()
      });
      restoreZoom();
      if (fitBook || viewer.wantsPhoneFit()) {
        fitShellToBook();
      }
      if (viewer.loader) {
        viewer.loader.fill.style.width = "100%";
        viewer.loader.bar.classList.remove("is-indeterminate");
        viewer.loader.bar.setAttribute("aria-valuenow", "100");
        viewer.loader.text.textContent = (i18n.loadingPct || "Loading %s…").replace("%s", "100%");
      }
      return goTo(initialPage(), { silent: true }).then(function() {
        hideLoader();
        if (autoSecs > 0 && state.numPages > 1 && !reducedMotion()) {
          setAutoflip(true, "");
        }
      }, function(err) {
        hideLoader();
        throw err;
      });
    }
    function initialPage() {
      var fromAttr = parseInt(container.getAttribute("data-page"), 10) || 1;
      if (container.getAttribute("data-hash") !== "0") {
        var fromHash = pageFromHash();
        if (fromHash > 0) {
          return fromHash;
        }
      }
      if (fromAttr > 1) {
        return fromAttr;
      }
      if (container.getAttribute("data-resume") !== "0") {
        try {
          var saved = parseInt(window.localStorage.getItem(resumeKey()), 10);
          if (saved > 0) {
            return saved;
          }
        } catch (err) {
          return fromAttr;
        }
      }
      return fromAttr;
    }
    function onHashChange() {
      if (container.getAttribute("data-hash") === "0" || !state.pdf) {
        return;
      }
      var p = pageFromHash();
      if (p > 0 && p !== state.page) {
        goTo(p);
      }
    }
    window.addEventListener("hashchange", onHashChange);
  }

  // src/viewer/parts/password.js
  function setupPassword(viewer) {
    var container = viewer.container;
    var i18n = viewer.i18n;
    var pagesEl = viewer.pagesEl;
    var status = viewer.status;
    viewer.showPasswordForm = showPasswordForm;
    function showPasswordForm(updatePassword, reason) {
      if (viewer.loader) {
        viewer.loader.wrap.hidden = true;
      }
      viewer.passwordUpdate = updatePassword;
      status.hidden = true;
      pagesEl.hidden = true;
      if (!viewer.passwordForm) {
        viewer.passwordForm = document.createElement("form");
        viewer.passwordForm.className = "flipset-password";
        viewer.passwordForm.setAttribute("role", "form");
        var prompt = document.createElement("p");
        prompt.className = "flipset-password-prompt";
        prompt.textContent = i18n.passwordPrompt || "This document is password-protected.";
        var fieldId = (container.id || "flipset") + "-password";
        var label = document.createElement("label");
        label.className = "flipset-sr-only";
        label.setAttribute("for", fieldId);
        label.textContent = i18n.passwordLabel || "Password";
        viewer.passwordInput = document.createElement("input");
        viewer.passwordInput.type = "password";
        viewer.passwordInput.id = fieldId;
        viewer.passwordInput.className = "flipset-password-input";
        viewer.passwordInput.setAttribute("autocomplete", "off");
        viewer.passwordInput.setAttribute("aria-required", "true");
        var submit = document.createElement("button");
        submit.type = "submit";
        submit.className = "flipset-password-submit";
        submit.textContent = i18n.passwordUnlock || "Unlock";
        viewer.passwordError = document.createElement("p");
        viewer.passwordError.className = "flipset-password-error";
        viewer.passwordError.setAttribute("role", "alert");
        viewer.passwordError.hidden = true;
        viewer.passwordError.textContent = i18n.passwordWrong || "Incorrect password.";
        viewer.passwordForm.appendChild(prompt);
        viewer.passwordForm.appendChild(label);
        viewer.passwordForm.appendChild(viewer.passwordInput);
        viewer.passwordForm.appendChild(submit);
        viewer.passwordForm.appendChild(viewer.passwordError);
        container.appendChild(viewer.passwordForm);
        viewer.passwordForm.addEventListener("submit", function(e) {
          e.preventDefault();
          if (!viewer.passwordUpdate || !viewer.passwordInput) {
            return;
          }
          var value = viewer.passwordInput.value;
          if (!value) {
            return;
          }
          viewer.passwordUpdate(value);
        });
      }
      if (viewer.passwordError) {
        viewer.passwordError.hidden = reason !== passwordReasonIncorrect();
      }
      if (viewer.passwordInput) {
        viewer.passwordInput.value = "";
        viewer.passwordInput.focus();
      }
    }
  }

  // src/viewer/parts/controls.js
  function setupControls(viewer) {
    var container = viewer.container;
    var toolbar = viewer.toolbar;
    var autoflipBtn = viewer.autoflipBtn;
    var clearFind = viewer.clearFind;
    var closeModal = viewer.closeModal;
    var closePanel = viewer.closePanel;
    var copyShareLink = viewer.copyShareLink;
    var cycleFit = viewer.cycleFit;
    var cycleTheme = viewer.cycleTheme;
    var cycleView = viewer.cycleView;
    var dispatchEvent = viewer.dispatchEvent;
    var downloadBtn = viewer.downloadBtn;
    var fileUrl = viewer.fileUrl;
    var findInDocument = viewer.findInDocument;
    var findInput = viewer.findInput;
    var findNext = viewer.findNext;
    var findPrev = viewer.findPrev;
    var fitBtn = viewer.fitBtn;
    var fsBtn = viewer.fsBtn;
    var goTo = viewer.goTo;
    var moreBtn = viewer.moreBtn;
    var nextBtn = viewer.nextBtn;
    var nextPage = viewer.nextPage;
    var openModal = viewer.openModal;
    var pageFromInput = viewer.pageFromInput;
    var pageInput = viewer.pageInput;
    var panBtn = viewer.panBtn;
    var presentBtn = viewer.presentBtn;
    var prevBtn = viewer.prevBtn;
    var prevPage = viewer.prevPage;
    var printBtn = viewer.printBtn;
    var printCurrent = viewer.printCurrent;
    var rotateBtn = viewer.rotateBtn;
    var rotatePage = viewer.rotatePage;
    var setPresentation = viewer.setPresentation;
    var setTextView = viewer.setTextView;
    var setTool = viewer.setTool;
    var shareBtn = viewer.shareBtn;
    var shareCopyBtn = viewer.shareCopyBtn;
    var shareModal = viewer.shareModal;
    var sharePageCheck = viewer.sharePageCheck;
    var shell = viewer.shell;
    var shortcutsBtn = viewer.shortcutsBtn;
    var shortcutsModal = viewer.shortcutsModal;
    var sideClose = viewer.sideClose;
    var state = viewer.state;
    var textViewBtn = viewer.textViewBtn;
    var themeToggleBtn = viewer.themeToggleBtn;
    var thumbsBtn = viewer.thumbsBtn;
    var tocBtn = viewer.tocBtn;
    var toggleAutoflip = viewer.toggleAutoflip;
    var toggleFullscreen = viewer.toggleFullscreen;
    var togglePanel = viewer.togglePanel;
    var trapModalTab = viewer.trapModalTab;
    var updateShareModal = viewer.updateShareModal;
    var updateToolbar = viewer.updateToolbar;
    var viewBtn = viewer.viewBtn;
    var zoomBy = viewer.zoomBy;
    var zoomInBtn = viewer.zoomInBtn;
    var zoomOutBtn = viewer.zoomOutBtn;
    container.__flipsetGoToPage = function(page) {
      return goTo(page);
    };
    container.__flipsetGetPage = function() {
      return state.page;
    };
    container.__flipsetGetRotation = function() {
      return state.rotation;
    };
    if (downloadBtn) {
      downloadBtn.addEventListener("click", function() {
        dispatchEvent("flipset:download", { fileUrl });
      });
    }
    if (tocBtn) {
      tocBtn.addEventListener("click", function() {
        togglePanel("toc");
      });
    }
    if (thumbsBtn) {
      thumbsBtn.addEventListener("click", function() {
        togglePanel("thumbs");
      });
    }
    sideClose.addEventListener("click", closePanel);
    if (themeToggleBtn) {
      themeToggleBtn.addEventListener("click", cycleTheme);
    }
    if (shortcutsBtn) {
      shortcutsBtn.addEventListener("click", function() {
        openModal(shortcutsModal);
      });
    }
    if (shareBtn) {
      shareBtn.addEventListener("click", function() {
        updateShareModal();
        openModal(shareModal);
      });
    }
    if (shareCopyBtn) {
      shareCopyBtn.addEventListener("click", copyShareLink);
    }
    if (sharePageCheck) {
      sharePageCheck.addEventListener("change", updateShareModal);
    }
    trapModalTab(shortcutsModal);
    trapModalTab(shareModal);
    if (shortcutsModal) {
      var scClose = $(".flipset-modal-close", shortcutsModal);
      var scBackdrop = $(".flipset-modal-backdrop", shortcutsModal);
      if (scClose) {
        scClose.addEventListener("click", function() {
          closeModal(shortcutsModal);
        });
      }
      if (scBackdrop) {
        scBackdrop.addEventListener("click", function() {
          closeModal(shortcutsModal);
        });
      }
    }
    if (shareModal) {
      var shClose = $(".flipset-modal-close", shareModal);
      var shBackdrop = $(".flipset-modal-backdrop", shareModal);
      if (shClose) {
        shClose.addEventListener("click", function() {
          closeModal(shareModal);
        });
      }
      if (shBackdrop) {
        shBackdrop.addEventListener("click", function() {
          closeModal(shareModal);
        });
      }
    }
    if (prevBtn) {
      prevBtn.addEventListener("click", prevPage);
    }
    if (nextBtn) {
      nextBtn.addEventListener("click", nextPage);
    }
    if (pageInput) {
      pageInput.addEventListener("change", function() {
        goTo(pageFromInput(pageInput.value));
        updateToolbar();
      });
    }
    if (zoomInBtn) {
      zoomInBtn.addEventListener("click", function() {
        zoomBy(0.15);
      });
    }
    if (zoomOutBtn) {
      zoomOutBtn.addEventListener("click", function() {
        zoomBy(-0.15);
      });
    }
    if (fitBtn) {
      fitBtn.addEventListener("click", cycleFit);
    }
    if (rotateBtn) {
      rotateBtn.addEventListener("click", rotatePage);
    }
    if (viewBtn) {
      viewBtn.addEventListener("click", cycleView);
    }
    if (panBtn) {
      panBtn.addEventListener("click", function() {
        setTool(state.tool === "pan" ? "select" : "pan");
      });
    }
    if (textViewBtn) {
      textViewBtn.addEventListener("click", function() {
        setTextView(!state.textView, true);
      });
    }
    if (printBtn) {
      printBtn.addEventListener("click", printCurrent);
    }
    if (presentBtn) {
      presentBtn.addEventListener("click", function() {
        setPresentation(!state.presentation);
      });
    }
    if (autoflipBtn) {
      autoflipBtn.addEventListener("click", toggleAutoflip);
    }
    if (fsBtn) {
      fsBtn.addEventListener("click", toggleFullscreen);
    }
    var moreMenu = toolbar ? $(".flipset-more-menu", toolbar) : null;
    if (moreBtn && moreMenu) {
      var setMenu = function(open) {
        moreMenu.hidden = !open;
        moreBtn.setAttribute("aria-expanded", open ? "true" : "false");
        moreBtn.classList.toggle("is-active", open);
      };
      var menuItems = function() {
        return $$(".flipset-more-item", moreMenu).filter(function(item) {
          return !item.disabled && item.offsetParent !== null;
        });
      };
      var focusItem = function(index) {
        var items = menuItems();
        if (items.length) {
          items[(index + items.length) % items.length].focus();
        }
      };
      moreBtn.addEventListener("click", function(e) {
        e.stopPropagation();
        var open = moreMenu.hidden;
        setMenu(open);
        if (open && e.detail === 0) {
          focusItem(0);
        }
      });
      moreBtn.parentNode.addEventListener("keydown", function(e) {
        if ("Escape" === e.key && !moreMenu.hidden) {
          e.preventDefault();
          e.stopPropagation();
          setMenu(false);
          moreBtn.focus();
          return;
        }
        var arrow = "ArrowDown" === e.key || "ArrowUp" === e.key;
        if (!arrow && "Home" !== e.key && "End" !== e.key) {
          return;
        }
        if (moreMenu.hidden) {
          if (!arrow || e.target !== moreBtn) {
            return;
          }
          setMenu(true);
        }
        e.preventDefault();
        e.stopPropagation();
        var at = menuItems().indexOf(document.activeElement);
        if ("Home" === e.key) {
          focusItem(0);
        } else if ("End" === e.key) {
          focusItem(-1);
        } else if ("ArrowDown" === e.key) {
          focusItem(at + 1);
        } else {
          focusItem(at < 0 ? -1 : at - 1);
        }
      });
      moreBtn.parentNode.addEventListener("focusout", function(e) {
        if (!moreMenu.hidden && e.relatedTarget && !moreBtn.parentNode.contains(e.relatedTarget)) {
          setMenu(false);
        }
      });
      document.addEventListener("click", function(e) {
        if (!moreMenu.hidden && !e.target.closest(".flipset-more-wrap")) {
          setMenu(false);
        }
      });
      $$(".flipset-more-item", moreMenu).forEach(function(item) {
        item.addEventListener("click", function(e) {
          if (e.detail === 0 && moreMenu.contains(document.activeElement)) {
            moreBtn.focus();
          }
          setMenu(false);
        });
      });
    }
    var presentTap = null;
    if (shell) {
      shell.addEventListener("pointerdown", function(e) {
        if (!state.presentation) {
          return;
        }
        presentTap = { x: e.clientX, y: e.clientY };
      });
      shell.addEventListener("pointerup", function(e) {
        if (!state.presentation || !presentTap) {
          return;
        }
        var dx = Math.abs(e.clientX - presentTap.x);
        var dy = Math.abs(e.clientY - presentTap.y);
        presentTap = null;
        if (dx > 12 || dy > 12) {
          return;
        }
        if (e.target && e.target.closest && e.target.closest(".flipset-chrome, .flipset-side")) {
          return;
        }
        shell.classList.toggle("is-present-show");
      });
    }
    if (shell && shell.classList.contains("has-bottom-bar") && toolbar) {
      (function() {
        var chrome = shell.querySelector(".flipset-chrome");
        var hideTimer = null;
        var armed = false;
        var tap = null;
        var phone = window.matchMedia ? window.matchMedia("(max-width: 720px)") : null;
        function isPhone() {
          return !!(phone && phone.matches);
        }
        function barBusy() {
          if (!chrome) {
            return true;
          }
          if (chrome.contains(document.activeElement) && document.activeElement !== document.body) {
            return true;
          }
          if (toolbar.classList.contains("is-more-open") || moreMenu && !moreMenu.hidden) {
            return true;
          }
          return !!(findInput && findInput.value) || !!$(".flipset-side:not([hidden])", shell) || !!$('[aria-expanded="true"]:not(.flipset-more)', chrome);
        }
        function hideBar() {
          if (!isPhone() || state.presentation) {
            return;
          }
          if (barBusy()) {
            scheduleHide();
            return;
          }
          shell.classList.add("is-chrome-hidden");
        }
        function scheduleHide() {
          window.clearTimeout(hideTimer);
          if (armed && isPhone()) {
            hideTimer = window.setTimeout(hideBar, 3500);
          }
        }
        function showBar() {
          shell.classList.remove("is-chrome-hidden");
          scheduleHide();
        }
        shell.addEventListener("pointerdown", function(e) {
          if (!isPhone()) {
            return;
          }
          armed = true;
          if (e.target && e.target.closest && e.target.closest(".flipset-chrome")) {
            showBar();
            return;
          }
          tap = { x: e.clientX, y: e.clientY, id: e.pointerId };
          scheduleHide();
        });
        shell.addEventListener("pointerup", function(e) {
          var t = tap;
          tap = null;
          if (!t || t.id !== e.pointerId || !isPhone() || state.presentation) {
            return;
          }
          if (Math.abs(e.clientX - t.x) > 12 || Math.abs(e.clientY - t.y) > 12) {
            return;
          }
          if (e.target && e.target.closest && e.target.closest(".flipset-chrome, .flipset-side, a, button, input, .flipset-annotation-layer")) {
            return;
          }
          if (shell.classList.contains("is-chrome-hidden")) {
            showBar();
          } else {
            shell.classList.add("is-chrome-hidden");
            window.clearTimeout(hideTimer);
          }
        });
        shell.addEventListener("pointercancel", function() {
          tap = null;
        });
        shell.addEventListener("focusin", function(e) {
          if (e.target && e.target.closest && e.target.closest(".flipset-chrome")) {
            showBar();
          }
        });
        shell.addEventListener("keydown", function(e) {
          if (e.target && e.target.closest && e.target.closest(".flipset-chrome")) {
            showBar();
          }
        });
        var onWidth = function() {
          if (!isPhone()) {
            window.clearTimeout(hideTimer);
            shell.classList.remove("is-chrome-hidden");
          }
        };
        if (phone && phone.addEventListener) {
          phone.addEventListener("change", onWidth);
        } else if (phone && phone.addListener) {
          phone.addListener(onWidth);
        }
      })();
    }
    if (findInput) {
      findInput.addEventListener("keydown", function(e) {
        if (e.key === "Enter") {
          e.preventDefault();
          findInDocument(e.shiftKey ? -1 : 1);
        } else if (e.key === "Escape") {
          e.preventDefault();
          if (state.query) {
            clearFind();
          } else {
            container.focus({ preventScroll: true });
          }
        }
      });
    }
    if (findNext) {
      findNext.addEventListener("click", function() {
        findInDocument(1);
      });
    }
    if (findPrev) {
      findPrev.addEventListener("click", function() {
        findInDocument(-1);
      });
    }
  }

  // src/viewer/parts/gestures.js
  function setupGestures(viewer) {
    var container = viewer.container;
    var DOUBLE_TAP_ZOOM = viewer.DOUBLE_TAP_ZOOM;
    var fitPage = viewer.fitPage;
    var isNarrow = viewer.isNarrow;
    var nextPage = viewer.nextPage;
    var pagesEl = viewer.pagesEl;
    var prevPage = viewer.prevPage;
    var reducedMotion = viewer.reducedMotion;
    var setZoom = viewer.setZoom;
    var state = viewer.state;
    var updateVisibleScrollPage = viewer.updateVisibleScrollPage;
    var viewMode = viewer.viewMode;
    viewer.stopGlide = stopGlide;
    var swipeStart = null;
    var didPinch = false;
    var pinchStartDist = 0;
    var pinchStartZoom = 1;
    var pinchRatio = 1;
    var pinchCenter = { x: 0, y: 0 };
    var pan = { active: false, id: -1, x: 0, y: 0, sl: 0, st: 0, moved: 0, samples: [] };
    var panGlide = 0;
    var lastTap = { t: 0, x: 0, y: 0 };
    var tapStart = null;
    function canDragPage() {
      if (state.tool === "pan") {
        return true;
      }
      if (state.fitMode !== "none" || viewMode() === "scroll") {
        return false;
      }
      return pagesEl.scrollWidth > pagesEl.clientWidth + 1 || pagesEl.scrollHeight > pagesEl.clientHeight + 1;
    }
    function stopGlide() {
      if (panGlide) {
        window.cancelAnimationFrame(panGlide);
        panGlide = 0;
      }
    }
    function startGlide(vx, vy) {
      stopGlide();
      if (reducedMotion() || Math.abs(vx) + Math.abs(vy) < 0.05) {
        return;
      }
      var last = 0;
      function step(now) {
        var dt = last ? Math.min(48, now - last) : 16;
        last = now;
        var beforeL = pagesEl.scrollLeft;
        var beforeT = pagesEl.scrollTop;
        pagesEl.scrollLeft = beforeL - vx * dt;
        pagesEl.scrollTop = beforeT - vy * dt;
        if (pagesEl.scrollLeft === beforeL) {
          vx = 0;
        }
        if (pagesEl.scrollTop === beforeT) {
          vy = 0;
        }
        var slow = Math.exp(-dt / 325);
        vx *= slow;
        vy *= slow;
        if (Math.abs(vx) + Math.abs(vy) < 0.02) {
          panGlide = 0;
          return;
        }
        panGlide = window.requestAnimationFrame(step);
      }
      panGlide = window.requestAnimationFrame(step);
    }
    pagesEl.addEventListener("pointerdown", function(e) {
      stopGlide();
      if (pan.active) {
        endPan(e, true);
        return;
      }
      var byHand = state.tool === "pan" && e.button === 0;
      var byTouch = e.pointerType !== "mouse" && e.isPrimary && canDragPage();
      if (!byHand && !byTouch) {
        return;
      }
      pan.active = true;
      pan.id = e.pointerId;
      pan.x = e.clientX;
      pan.y = e.clientY;
      pan.sl = pagesEl.scrollLeft;
      pan.st = pagesEl.scrollTop;
      pan.moved = 0;
      pan.samples = [{ t: e.timeStamp, x: e.clientX, y: e.clientY }];
      container.classList.add("is-panning");
      if (pagesEl.setPointerCapture) {
        pagesEl.setPointerCapture(e.pointerId);
      }
      if (byHand) {
        e.preventDefault();
      }
    });
    pagesEl.addEventListener("pointermove", function(e) {
      if (!pan.active || e.pointerId !== pan.id) {
        return;
      }
      pan.moved = Math.max(pan.moved, Math.abs(e.clientX - pan.x) + Math.abs(e.clientY - pan.y));
      pagesEl.scrollLeft = pan.sl - (e.clientX - pan.x);
      pagesEl.scrollTop = pan.st - (e.clientY - pan.y);
      pan.samples.push({ t: e.timeStamp, x: e.clientX, y: e.clientY });
      if (pan.samples.length > 8) {
        pan.samples.shift();
      }
    });
    function endPan(e, cancelled2) {
      if (!pan.active) {
        return;
      }
      pan.active = false;
      container.classList.remove("is-panning");
      var s = pan.samples;
      pan.samples = [];
      if (cancelled2 || !e || s.length < 2) {
        return;
      }
      var end = s[s.length - 1];
      if (e.timeStamp - end.t > 80) {
        return;
      }
      var from = s[0];
      var i;
      for (i = s.length - 1; i >= 0; i--) {
        if (end.t - s[i].t > 100) {
          break;
        }
        from = s[i];
      }
      var dt = end.t - from.t;
      if (dt > 0) {
        startGlide((end.x - from.x) / dt, (end.y - from.y) / dt);
      }
    }
    pagesEl.addEventListener("pointerup", endPan);
    pagesEl.addEventListener("pointercancel", function(e) {
      endPan(e, true);
    });
    pagesEl.addEventListener("wheel", stopGlide, { passive: true });
    pagesEl.addEventListener("click", function(e) {
      if (pan.moved > 6) {
        pan.moved = 0;
        e.stopImmediatePropagation();
        e.preventDefault();
      }
    }, true);
    function slotAt(clientX, clientY) {
      var best = null;
      var bestGap = Infinity;
      viewer.slots.forEach(function(slot) {
        var r = slot.wrap.getBoundingClientRect();
        var gap = Math.max(r.left - clientX, clientX - r.right, 0) + Math.max(r.top - clientY, clientY - r.bottom, 0);
        if (gap < bestGap) {
          bestGap = gap;
          best = slot;
        }
      });
      return best;
    }
    function zoomAround(next, clientX, clientY) {
      var slot = slotAt(clientX, clientY);
      var before = slot ? slot.wrap.getBoundingClientRect() : null;
      var fx = before && before.width ? (clientX - before.left) / before.width : 0;
      var fy = before && before.height ? (clientY - before.top) / before.height : 0;
      var done = next === null ? fitPage() : setZoom(next);
      return Promise.resolve(done).then(function() {
        if (!slot || slot.retired) {
          return;
        }
        var after = slot.wrap.getBoundingClientRect();
        pagesEl.scrollLeft += after.left + fx * after.width - clientX;
        pagesEl.scrollTop += after.top + fy * after.height - clientY;
      });
    }
    function toggleZoomAt(clientX, clientY) {
      stopGlide();
      return zoomAround(state.fitMode === "none" ? null : DOUBLE_TAP_ZOOM, clientX, clientY);
    }
    pagesEl.addEventListener("dblclick", function(e) {
      if (state.tool === "pan") {
        e.preventDefault();
        toggleZoomAt(e.clientX, e.clientY);
      }
    });
    pagesEl.addEventListener("touchstart", function(e) {
      if (e.touches.length >= 2) {
        didPinch = true;
        swipeStart = null;
        pinchStartDist = touchDistance(e.touches[0], e.touches[1]);
        pinchStartZoom = state.fitMode === "none" ? state.zoom : 1;
        pinchRatio = 1;
        var rect = pagesEl.getBoundingClientRect();
        pinchCenter = {
          x: (e.touches[0].clientX + e.touches[1].clientX) / 2 - rect.left,
          y: (e.touches[0].clientY + e.touches[1].clientY) / 2 - rect.top
        };
        pagesEl.style.transformOrigin = pinchCenter.x + "px " + pinchCenter.y + "px";
        pagesEl.style.willChange = "transform";
      } else if (e.touches.length === 1 && !didPinch) {
        tapStart = { x: e.touches[0].clientX, y: e.touches[0].clientY, t: Date.now() };
        if (viewMode() !== "scroll" && state.tool !== "pan" && !canDragPage()) {
          swipeStart = { x: e.touches[0].clientX, y: e.touches[0].clientY };
        }
      }
    }, { passive: true });
    pagesEl.addEventListener("touchmove", function(e) {
      if (e.touches.length >= 2 && pinchStartDist > 0) {
        e.preventDefault();
        var dist = touchDistance(e.touches[0], e.touches[1]);
        pinchRatio = dist / pinchStartDist;
        if (pinchRatio && isFinite(pinchRatio)) {
          pagesEl.style.transform = "scale(" + pinchRatio + ")";
        }
      }
    }, { passive: false });
    pagesEl.addEventListener("touchend", function(e) {
      if (e.touches.length > 0) {
        return;
      }
      if (didPinch) {
        pagesEl.style.transform = "";
        pagesEl.style.transformOrigin = "";
        pagesEl.style.willChange = "";
        if (pinchRatio && isFinite(pinchRatio) && Math.abs(pinchRatio - 1) > 0.04) {
          var pane = pagesEl.getBoundingClientRect();
          zoomAround(pinchStartZoom * pinchRatio, pane.left + pinchCenter.x, pane.top + pinchCenter.y);
        }
        didPinch = false;
        pinchStartDist = 0;
        pinchRatio = 1;
        swipeStart = null;
        return;
      }
      var tapEnd = tapStart;
      tapStart = null;
      if (tapEnd && e.changedTouches[0]) {
        var tx = e.changedTouches[0].clientX;
        var ty = e.changedTouches[0].clientY;
        var now = Date.now();
        var isTap = now - tapEnd.t < 300 && Math.abs(tx - tapEnd.x) + Math.abs(ty - tapEnd.y) < 14;
        var tapTurns = viewMode() === "flip" && !isNarrow();
        var onControl = e.target && e.target.closest && e.target.closest("a, button");
        if (isTap && !tapTurns && !onControl) {
          if (now - lastTap.t < 320 && Math.abs(tx - lastTap.x) + Math.abs(ty - lastTap.y) < 40) {
            lastTap.t = 0;
            swipeStart = null;
            toggleZoomAt(tx, ty);
            return;
          }
          lastTap = { t: now, x: tx, y: ty };
        } else {
          lastTap.t = 0;
        }
      }
      if (swipeStart && viewMode() !== "scroll" && state.tool !== "pan" && !canDragPage()) {
        var endX = e.changedTouches[0] && e.changedTouches[0].clientX || swipeStart.x;
        var endY = e.changedTouches[0] && e.changedTouches[0].clientY || swipeStart.y;
        var dx = endX - swipeStart.x;
        var dy = endY - swipeStart.y;
        var absX = Math.abs(dx);
        var absY = Math.abs(dy);
        if (absX >= 35 && absX > absY * 1.15) {
          if (dx < 0 !== state.rtl) {
            nextPage();
          } else {
            prevPage();
          }
        }
      }
      swipeStart = null;
      didPinch = false;
      pinchStartDist = 0;
      pinchRatio = 1;
    }, { passive: true });
    pagesEl.addEventListener("scroll", function() {
      if (viewMode() === "scroll") {
        updateVisibleScrollPage();
      }
    }, { passive: true });
  }

  // src/viewer/parts/keyboard.js
  function setupKeyboard(viewer) {
    var container = viewer.container;
    var autoSecs = viewer.autoSecs;
    var clearFind = viewer.clearFind;
    var closeModal = viewer.closeModal;
    var closePanel = viewer.closePanel;
    var cycleFit = viewer.cycleFit;
    var cycleTheme = viewer.cycleTheme;
    var exitFs = viewer.exitFs;
    var focusFind = viewer.focusFind;
    var goBackFromJump = viewer.goBackFromJump;
    var goTo = viewer.goTo;
    var isFs = viewer.isFs;
    var jumpBack = viewer.jumpBack;
    var nextPage = viewer.nextPage;
    var openModal = viewer.openModal;
    var prevPage = viewer.prevPage;
    var rotatePage = viewer.rotatePage;
    var scrollPageByKey = viewer.scrollPageByKey;
    var setPresentation = viewer.setPresentation;
    var setTextView = viewer.setTextView;
    var setTool = viewer.setTool;
    var shareModal = viewer.shareModal;
    var shortcutsModal = viewer.shortcutsModal;
    var side = viewer.side;
    var state = viewer.state;
    var textPanel = viewer.textPanel;
    var toggleAutoflip = viewer.toggleAutoflip;
    var toggleFullscreen = viewer.toggleFullscreen;
    var viewMode = viewer.viewMode;
    var zoomBy = viewer.zoomBy;
    container.addEventListener("keydown", function(e) {
      if ((e.key === "f" || e.key === "F") && (e.ctrlKey || e.metaKey)) {
        e.preventDefault();
        focusFind();
        return;
      }
      var tag = e.target && e.target.tagName || "";
      if (tag === "INPUT" || tag === "TEXTAREA") {
        return;
      }
      var mode = viewMode();
      if (e.key === "Escape") {
        if (shortcutsModal && !shortcutsModal.hidden) {
          e.preventDefault();
          closeModal(shortcutsModal);
          return;
        }
        if (shareModal && !shareModal.hidden) {
          e.preventDefault();
          closeModal(shareModal);
          return;
        }
        if (state.query) {
          e.preventDefault();
          clearFind();
          return;
        }
        if (!side.hidden) {
          e.preventDefault();
          closePanel();
          return;
        }
        if (state.presentation) {
          e.preventDefault();
          setPresentation(false);
          return;
        }
        if (isFs()) {
          e.preventDefault();
          exitFs();
        }
        return;
      }
      if (e.ctrlKey || e.metaKey) {
        return;
      }
      if (state.textView && textPanel.contains(e.target) && ["ArrowUp", "ArrowDown", "PageUp", "PageDown", "Home", "End", " "].indexOf(e.key) !== -1 && !e.altKey) {
        return;
      }
      if ((e.key === "t" || e.key === "T") && !e.ctrlKey && !e.metaKey && !e.altKey) {
        e.preventDefault();
        setTextView(!state.textView, true);
        return;
      }
      if (e.altKey && e.key === "ArrowLeft" && jumpBack.length) {
        e.preventDefault();
        goBackFromJump();
        return;
      }
      if (e.altKey && 0 === e.key.indexOf("Arrow")) {
        return;
      }
      if (e.key === "?") {
        e.preventDefault();
        if (shortcutsModal) {
          if (shortcutsModal.hidden) {
            openModal(shortcutsModal);
          } else {
            closeModal(shortcutsModal);
          }
        }
        return;
      }
      if (e.key === "/" && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        focusFind();
        return;
      }
      if (e.key === "d" || e.key === "D") {
        e.preventDefault();
        cycleTheme();
        return;
      }
      if ((e.key === "f" || e.key === "F") && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        toggleFullscreen();
        return;
      }
      if ((e.key === "s" || e.key === "S") && !e.ctrlKey && !e.metaKey && !e.altKey && autoSecs > 0) {
        e.preventDefault();
        toggleAutoflip();
        return;
      }
      if ((e.key === "p" || e.key === "P") && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        setPresentation(!state.presentation);
        return;
      }
      if (state.presentation && e.key === " ") {
        e.preventDefault();
        if (e.shiftKey) {
          prevPage();
        } else {
          nextPage();
        }
        return;
      }
      if (mode !== "scroll" && !e.altKey && !e.ctrlKey && !e.metaKey && scrollPageByKey(e.key)) {
        e.preventDefault();
        return;
      }
      if (e.key === "PageDown" || e.key === "j" || e.key === "J") {
        e.preventDefault();
        nextPage();
      } else if (e.key === "PageUp" || e.key === "k" || e.key === "K") {
        e.preventDefault();
        prevPage();
      } else if (e.key === (state.rtl ? "ArrowRight" : "ArrowLeft") || mode !== "scroll" && e.key === "ArrowUp") {
        e.preventDefault();
        prevPage();
      } else if (e.key === (state.rtl ? "ArrowLeft" : "ArrowRight") || mode !== "scroll" && e.key === "ArrowDown") {
        e.preventDefault();
        nextPage();
      } else if (e.key === "+" || e.key === "=") {
        e.preventDefault();
        zoomBy(0.15);
      } else if (e.key === "-") {
        e.preventDefault();
        zoomBy(-0.15);
      } else if (e.key === "0") {
        e.preventDefault();
        cycleFit();
      } else if (e.key === "r" || e.key === "R") {
        e.preventDefault();
        rotatePage();
      } else if ((e.key === "h" || e.key === "H") && !e.ctrlKey && !e.metaKey) {
        e.preventDefault();
        setTool(state.tool === "pan" ? "select" : "pan");
      } else if (e.key === "Home") {
        e.preventDefault();
        goTo(1);
      } else if (e.key === "End") {
        e.preventDefault();
        goTo(state.numPages);
      }
    });
  }

  // src/viewer/image-document.js
  function cancelled() {
    var error = new Error("Rendering cancelled");
    error.name = "RenderingCancelledException";
    return error;
  }
  function viewportFor(width, height, scale, rotation) {
    var turn = ((rotation || 0) % 360 + 360) % 360;
    var sideways = turn === 90 || turn === 270;
    var vp = {
      width: (sideways ? height : width) * scale,
      height: (sideways ? width : height) * scale,
      scale,
      rotation: turn,
      transform: [scale, 0, 0, scale, 0, 0],
      viewBox: [0, 0, width, height],
      offsetX: 0,
      offsetY: 0
    };
    vp.clone = function(options) {
      var o = options || {};
      return viewportFor(width, height, o.scale || scale, "rotation" in o ? o.rotation : turn);
    };
    return vp;
  }
  function pickSource(image, pixels) {
    var best = image.src;
    var bestWidth = image.w;
    (image.sizes || []).forEach(function(size) {
      if (size && size.src && size.w >= pixels && size.w < bestWidth) {
        best = size.src;
        bestWidth = size.w;
      }
    });
    return best;
  }
  function createPage(image, number, loaded) {
    var width = Math.max(1, Number(image.w) || 1e3);
    var height = Math.max(1, Number(image.h) || 1400);
    function load(src) {
      if (!loaded[src]) {
        loaded[src] = new Promise(function(resolve, reject) {
          var img = new window.Image();
          img.decoding = "async";
          img.onload = function() {
            resolve(img);
          };
          img.onerror = function() {
            delete loaded[src];
            var error = new Error("Could not load the image " + src);
            error.name = "FlipsetImageError";
            reject(error);
          };
          img.src = src;
        });
      }
      return loaded[src];
    }
    return {
      pageNumber: number,
      flipsetImage: true,
      alt: image.alt || "",
      getViewport: function(options) {
        var o = options || {};
        return viewportFor(width, height, o.scale || 1, o.rotation || 0);
      },
      render: function(params) {
        var stopped = false;
        var canvas = params.canvas || params.canvasContext && params.canvasContext.canvas;
        var vp = params.viewport;
        var t = params.transform || [1, 0, 0, 1, 0, 0];
        var pixels = (vp.rotation === 90 || vp.rotation === 270 ? vp.height : vp.width) * (t[0] || 1);
        var promise = load(pickSource(image, pixels)).then(function(img) {
          if (stopped) {
            throw cancelled();
          }
          var ctx = canvas.getContext("2d");
          ctx.save();
          ctx.setTransform(t[0], t[1], t[2], t[3], t[4], t[5]);
          var w = width * vp.scale;
          var h = height * vp.scale;
          if (vp.rotation === 90) {
            ctx.translate(h, 0);
          } else if (vp.rotation === 180) {
            ctx.translate(w, h);
          } else if (vp.rotation === 270) {
            ctx.translate(0, w);
          }
          ctx.rotate(vp.rotation * Math.PI / 180);
          ctx.fillStyle = "#ffffff";
          ctx.fillRect(0, 0, w, h);
          ctx.imageSmoothingQuality = "high";
          ctx.drawImage(img, 0, 0, w, h);
          ctx.restore();
        });
        return {
          promise,
          cancel: function() {
            stopped = true;
          }
        };
      },
      getTextContent: function() {
        return Promise.resolve({ items: [], styles: {} });
      },
      getAnnotations: function() {
        return Promise.resolve([]);
      },
      cleanup: function() {
      }
    };
  }
  function createImageDocument(images) {
    var loaded = {};
    var pages = images.map(function(image, i) {
      return createPage(image, i + 1, loaded);
    });
    return {
      flipsetImages: true,
      numPages: pages.length,
      getPage: function(n) {
        var page = pages[n - 1];
        return page ? Promise.resolve(page) : Promise.reject(new Error("Invalid page " + n));
      },
      destroy: function() {
        loaded = {};
      }
    };
  }
  function readImages(container) {
    var raw = container.getAttribute("data-images");
    if (!raw) {
      return null;
    }
    try {
      var list = JSON.parse(raw);
      list = Array.isArray(list) ? list.filter(function(item) {
        return !!item && typeof item.src === "string" && /^(https?:\/\/|\/)/i.test(item.src);
      }) : [];
      return list.length ? list : null;
    } catch (err) {
      return null;
    }
  }

  // src/viewer/parts/load.js
  function setupLoad(viewer) {
    var container = viewer.container;
    var afterDocumentReady = viewer.afterDocumentReady;
    var applyTheme = viewer.applyTheme;
    var cancelPrefetch = viewer.cancelPrefetch;
    var disconnectPageObserver = viewer.disconnectPageObserver;
    var dispatchEvent = viewer.dispatchEvent;
    var fileUrl = viewer.fileUrl;
    var fitPage = viewer.fitPage;
    var fitWidth = viewer.fitWidth;
    var goTo = viewer.goTo;
    var hideLoader = viewer.hideLoader;
    var holdFocus = viewer.holdFocus;
    var i18n = viewer.i18n;
    var isFs = viewer.isFs;
    var nextPage = viewer.nextPage;
    var pagesEl = viewer.pagesEl;
    var presentBtn = viewer.presentBtn;
    var prevPage = viewer.prevPage;
    var renderCurrent = viewer.renderCurrent;
    var retireSlots = viewer.retireSlots;
    var setProgress = viewer.setProgress;
    var setTextView = viewer.setTextView;
    var setZoom = viewer.setZoom;
    var shell = viewer.shell;
    var showLoader = viewer.showLoader;
    var showPasswordForm = viewer.showPasswordForm;
    var state = viewer.state;
    var status = viewer.status;
    var updateViewButton = viewer.updateViewButton;
    viewer.errorCard = errorCard;
    if (typeof window.ResizeObserver === "function") {
      var resizeTimer = null;
      new window.ResizeObserver(function() {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(function() {
          if (state.pdf && !viewer.flipBusy) {
            renderCurrent();
          }
        }, 120);
      }).observe(container);
    }
    function onFsChange() {
      if (!isFs() && state.presentation) {
        state.presentation = false;
        if (shell) {
          shell.classList.remove("is-present");
          shell.classList.remove("is-present-show");
        }
        if (presentBtn) {
          presentBtn.classList.remove("is-active");
          presentBtn.setAttribute("aria-checked", "false");
        }
      }
      if (state.pdf) {
        renderCurrent();
      }
    }
    document.addEventListener("fullscreenchange", onFsChange);
    document.addEventListener("webkitfullscreenchange", onFsChange);
    function startLoadingDocument() {
      showLoader();
      var images = readImages(container);
      if (images) {
        var doc = createImageDocument(images);
        viewer.activeTask = doc;
        Promise.resolve(doc).then(afterDocumentReady).catch(showLoadError);
        return;
      }
      loadPdfjs().then(openDocument, function(err) {
        showLoadError(err);
      });
    }
    function openDocument() {
      var params = window.Flipset.pdfjsParams({ url: fileUrl, isEvalSupported: false });
      if (String(config.progressive) !== "0") {
        params.disableStream = true;
        params.disableAutoFetch = true;
      }
      var loadingTask = pdfjs.getDocument(params);
      viewer.activeTask = loadingTask;
      var stallTimer = null;
      function armStallTimer() {
        window.clearTimeout(stallTimer);
        stallTimer = window.setTimeout(function() {
          if (status && !state.pdf && !viewer.passwordForm) {
            status.hidden = false;
            status.textContent = i18n.slow || "Still loading… this file is large or the connection is slow.";
            if (viewer.loader) {
              viewer.loader.text.textContent = status.textContent;
            }
          }
        }, 2e4);
      }
      armStallTimer();
      loadingTask.promise.then(
        function() {
          window.clearTimeout(stallTimer);
        },
        function() {
          window.clearTimeout(stallTimer);
        }
      );
      loadingTask.onPassword = function(updatePassword, reason) {
        window.clearTimeout(stallTimer);
        showPasswordForm(updatePassword, reason);
      };
      if (loadingTask.onProgress !== void 0) {
        loadingTask.onProgress = function(ev) {
          armStallTimer();
          if (ev) {
            setProgress(ev.loaded, ev.total);
          }
        };
      }
      loadingTask.promise.then(afterDocumentReady).catch(function(err) {
        if (viewer.passwordForm) {
          viewer.passwordForm.remove();
          viewer.passwordForm = null;
        }
        try {
          loadingTask.destroy();
        } catch (e) {
        }
        showLoadError(err);
      });
    }
    function classifyLoadError(err, crossOrigin) {
      var name = err && err.name || "";
      var msg = err && err.message || "";
      var code = Number(err && err.status) || 0;
      if (name === "InvalidPDFException") {
        return "damaged";
      }
      if (name === "FlipsetUnsupportedBrowser") {
        return "browser";
      }
      if (name === "MissingPDFException" || name === "ResponseException" && err.missing) {
        return "notfound";
      }
      if (name === "UnexpectedResponseException" || name === "ResponseException") {
        if (code === 401 || code === 403) {
          return "denied";
        }
        if (code === 404 || code === 410) {
          return "notfound";
        }
        if (code >= 500) {
          return "server";
        }
        return code === 0 && crossOrigin ? "cors" : "other";
      }
      var netLike = name === "UnknownErrorException" || name === "TypeError" || /network|cors|fetch|cross-origin|failed to fetch/i.test(msg);
      if (netLike && crossOrigin && !(window.navigator && window.navigator.onLine === false)) {
        return "cors";
      }
      if (netLike || window.navigator && window.navigator.onLine === false) {
        return "network";
      }
      return "other";
    }
    function errorCard(o) {
      var card = document.createElement("div");
      card.className = "flipset-cors-card flipset-error-card";
      var icon = document.createElement("div");
      icon.className = "flipset-cors-icon";
      icon.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
      card.appendChild(icon);
      var title = document.createElement("h4");
      title.className = "flipset-cors-title";
      title.textContent = o.title;
      card.appendChild(title);
      var desc = document.createElement("p");
      desc.className = "flipset-cors-desc";
      desc.textContent = o.desc;
      card.appendChild(desc);
      var actions = document.createElement("div");
      actions.className = "flipset-error-actions";
      if (o.onRetry) {
        var retry = document.createElement("button");
        retry.type = "button";
        retry.className = "flipset-cors-btn flipset-retry";
        retry.textContent = i18n.retry || "Try again";
        retry.addEventListener("click", o.onRetry);
        actions.appendChild(retry);
      }
      if (o.openUrl) {
        var open = document.createElement("a");
        open.className = "flipset-cors-btn" + (o.onRetry ? " is-secondary" : "");
        open.href = o.openUrl;
        open.target = "_blank";
        open.rel = "noopener noreferrer";
        open.textContent = i18n.corsDownload || "Open / Download PDF directly";
        actions.appendChild(open);
      }
      if (actions.childNodes.length) {
        card.appendChild(actions);
      }
      if (o.hint) {
        var hint = document.createElement("div");
        hint.className = "flipset-cors-admin-hint";
        hint.textContent = o.hint;
        card.appendChild(hint);
      }
      return card;
    }
    function showLoadError(err) {
      hideLoader();
      status.hidden = false;
      pagesEl.hidden = false;
      var crossOrigin = false;
      var remoteDomain = "";
      try {
        var parsedUrl = new URL(fileUrl, window.location.href);
        crossOrigin = parsedUrl.origin !== window.location.origin;
        remoteDomain = parsedUrl.hostname;
      } catch (e) {
        crossOrigin = false;
      }
      var kind = classifyLoadError(err, crossOrigin);
      var words = {
        notfound: [i18n.errNotFoundTitle || "This PDF was not found", i18n.errNotFoundDesc || "The file may have been moved or deleted. Try again, or let the site owner know."],
        damaged: [i18n.errDamagedTitle || "This file is not a readable PDF", i18n.errDamagedDesc || "It may be damaged, or only part of it was uploaded."],
        denied: [i18n.errDeniedTitle || "You do not have access to this PDF", i18n.errDeniedDesc || "The server refused the request. You may need to sign in first."],
        server: [i18n.errServerTitle || "The server had a problem", i18n.errServerDesc || "This is usually short-lived. Try again in a moment."],
        network: [i18n.errNetworkTitle || "Could not reach the file", i18n.errNetworkDesc || "Check your connection and try again."],
        other: [i18n.error || "This document could not be loaded.", i18n.errOtherDesc || "Try again, or open the PDF directly."],
        browser: [i18n.errBrowserTitle || "This browser cannot show the PDF here", i18n.errBrowserDesc || "Open the PDF directly, or update your browser to read it on this page."]
      };
      status.textContent = "";
      status.setAttribute("role", "alert");
      status.classList.add("flipset-error");
      if (kind === "cors") {
        status.classList.add("flipset-cors-error");
        status.appendChild(errorCard({
          title: i18n.corsTitle || "Unable to load document (Cross-Origin Restriction)",
          desc: (i18n.corsDesc || "This PDF is hosted on an external domain (%s) which restricts cross-origin access.").replace("%s", remoteDomain || "remote host"),
          openUrl: fileUrl,
          hint: i18n.corsAdminHint || "Site Admin: To enable direct embedding, configure Access-Control-Allow-Origin headers on the host server or upload the PDF to your WordPress Media Library."
        }));
      } else {
        status.appendChild(errorCard({
          title: words[kind][0],
          desc: words[kind][1],
          onRetry: kind === "browser" ? null : retryLoad,
          openUrl: kind === "damaged" ? "" : fileUrl
        }));
      }
      dispatchEvent("flipset:error", { stage: "load", kind, error: err, isCors: crossOrigin, url: fileUrl });
      container.setAttribute("aria-busy", "false");
    }
    function retryLoad() {
      holdFocus(status);
      status.classList.remove("flipset-error", "flipset-cors-error");
      status.setAttribute("role", "status");
      status.textContent = i18n.loading || "Loading document…";
      container.setAttribute("aria-busy", "true");
      startLoadingDocument();
    }
    var ready = new Promise(function(resolve) {
      if (state.pdf) {
        resolve();
        return;
      }
      container.addEventListener("flipset:ready", function onReady(event) {
        if (event.target === container) {
          container.removeEventListener("flipset:ready", onReady);
          resolve();
        }
      });
    });
    function whenReady(action) {
      return ready.then(action).then(function() {
      });
    }
    var isLazy = container.getAttribute("data-loading") === "lazy";
    if (isLazy && typeof window.IntersectionObserver === "function") {
      var lazyPlaceholder = document.createElement("div");
      lazyPlaceholder.className = "flipset-lazy-placeholder";
      var lazyBtn = document.createElement("button");
      lazyBtn.type = "button";
      lazyBtn.className = "flipset-lazy-btn";
      lazyBtn.textContent = i18n.clickToLoad || "Click to load document";
      lazyPlaceholder.appendChild(lazyBtn);
      container.appendChild(lazyPlaceholder);
      status.hidden = true;
      var lazyObserver = new window.IntersectionObserver(function(entries) {
        if (entries[0] && entries[0].isIntersecting) {
          lazyObserver.disconnect();
          if (lazyPlaceholder.parentNode) {
            lazyPlaceholder.remove();
          }
          startLoadingDocument();
        }
      }, { rootMargin: "200px" });
      lazyObserver.observe(container);
      lazyBtn.addEventListener("click", function() {
        lazyObserver.disconnect();
        holdFocus(lazyPlaceholder);
        if (lazyPlaceholder.parentNode) {
          lazyPlaceholder.remove();
        }
        startLoadingDocument();
      });
    } else {
      startLoadingDocument();
    }
    container._flipsetInstance = {
      // Re-skin without remembering the choice (used by the Settings preview).
      setTheme: applyTheme,
      setViewMode: function(nextMode) {
        if (VIEW_MODES.indexOf(nextMode) !== -1) {
          state.viewMode = nextMode;
          container.setAttribute("data-view", nextMode);
          retireSlots();
          updateViewButton();
          renderCurrent();
        }
      },
      goTo,
      // The public API (see Flipset.get below).
      api: {
        goTo: function(page) {
          return whenReady(function() {
            return goTo(page);
          });
        },
        next: function() {
          return whenReady(nextPage);
        },
        prev: function() {
          return whenReady(prevPage);
        },
        zoom: function(value) {
          return whenReady(function() {
            if (value === "page") {
              return fitPage();
            }
            if (value === "width") {
              return fitWidth();
            }
            var next = parseFloat(value);
            return isFinite(next) ? setZoom(next) : null;
          });
        },
        find: function(text) {
          return ready.then(function() {
            return viewer.findText(text);
          });
        },
        getPage: function() {
          return state.page;
        },
        getNumPages: function() {
          return state.pdf ? state.numPages : 0;
        },
        getRotation: function() {
          return state.rotation;
        },
        setTextView: function(on) {
          return whenReady(function() {
            return setTextView(on, false);
          });
        },
        isTextView: function() {
          return state.textView;
        },
        ready: function() {
          return ready;
        }
      },
      destroy: function() {
        disconnectPageObserver();
        cancelPrefetch();
        retireSlots();
        if (viewer.activeTask) {
          try {
            viewer.activeTask.destroy();
          } catch (e) {
          }
          viewer.activeTask = null;
        }
        state.pdf = null;
        if (viewer.scrub && viewer.scrub.wrap.parentNode) {
          viewer.scrub.wrap.parentNode.removeChild(viewer.scrub.wrap);
        }
        viewer.scrub = null;
        clearChildren(container);
        container.removeAttribute("data-flipset-bound");
        delete container._flipsetInstance;
      }
    };
  }

  // src/viewer/bind-viewer.js
  function bindViewer(container, toolbar) {
    var viewer = { container, toolbar };
    if (setupCore(viewer) === false) {
      return;
    }
    setupLoader(viewer);
    setupElements(viewer);
    setupTheme(viewer);
    setupModals(viewer);
    setupShare(viewer);
    setupView(viewer);
    setupPersist(viewer);
    setupEvents(viewer);
    setupToolbar(viewer);
    setupHighlight(viewer);
    setupSizing(viewer);
    setupLinks(viewer);
    setupTextview(viewer);
    setupRender(viewer);
    setupFlip(viewer);
    setupNavigate(viewer);
    setupActions(viewer);
    setupPresent(viewer);
    setupAutoflip(viewer);
    setupPrint(viewer);
    setupFind(viewer);
    setupPanels(viewer);
    setupThumbs(viewer);
    setupDocument(viewer);
    setupPassword(viewer);
    setupControls(viewer);
    setupGestures(viewer);
    setupKeyboard(viewer);
    setupLoad(viewer);
  }

  // src/viewer/index.js
  var viewerObserver = null;
  function init() {
    var containers = Array.prototype.slice.call(
      document.querySelectorAll(".flipset-viewer[data-file]:not([data-flipset-defer]):not([data-flipset-bound])")
    );
    if (!containers.length) {
      return;
    }
    if (typeof window.IntersectionObserver === "function") {
      if (!viewerObserver) {
        viewerObserver = new window.IntersectionObserver(
          function(entries) {
            entries.forEach(function(entry) {
              if (entry.isIntersecting) {
                viewerObserver.unobserve(entry.target);
                var container = entry.target;
                var toolbar = container.id ? document.querySelector('.flipset-toolbar[data-target="' + container.id + '"]') : null;
                bindViewer(container, toolbar);
              }
            });
          },
          { rootMargin: "300px 0px", threshold: 0.01 }
        );
      }
      containers.forEach(function(container) {
        viewerObserver.observe(container);
      });
    } else {
      containers.forEach(function(container) {
        var toolbar = container.id ? document.querySelector('.flipset-toolbar[data-target="' + container.id + '"]') : null;
        bindViewer(container, toolbar);
      });
    }
  }
  window.FlipsetViewer = {
    bind: function(container) {
      if (!container) {
        return;
      }
      if (viewerObserver) {
        try {
          viewerObserver.unobserve(container);
        } catch (err) {
        }
      }
      var toolbar = container.id ? document.querySelector('.flipset-toolbar[data-target="' + container.id + '"]') : null;
      bindViewer(container, toolbar);
    },
    setViewMode: function(container, mode) {
      if (container && container._flipsetInstance && container._flipsetInstance.setViewMode) {
        container._flipsetInstance.setViewMode(mode);
      } else if (container) {
        container.setAttribute("data-view", mode);
        this.rebind(container);
      }
    },
    rebind: function(container) {
      if (container) {
        if (container._flipsetInstance && container._flipsetInstance.destroy) {
          container._flipsetInstance.destroy();
        } else {
          container.removeAttribute("data-flipset-bound");
          clearChildren(container);
        }
        this.bind(container);
      }
    }
  };
  function findViewer(target) {
    var el = target;
    if (typeof target === "string") {
      try {
        el = document.getElementById(target) || document.querySelector(target);
      } catch (err) {
        return null;
      }
    }
    if (!el || !el.querySelector) {
      return null;
    }
    if (el.classList.contains("flipset-viewer")) {
      return el;
    }
    return el.querySelector(".flipset-viewer[data-file]") || el.closest(".flipset-viewer");
  }
  window.Flipset = window.Flipset || {};
  window.Flipset.get = function(target) {
    var container = findViewer(target);
    if (!container || !container.getAttribute("data-file")) {
      return null;
    }
    if (!container._flipsetInstance && !container.hasAttribute("data-flipset-defer")) {
      window.FlipsetViewer.bind(container);
    }
    if (!container._flipsetInstance) {
      return null;
    }
    var lazyButton = container.querySelector(".flipset-lazy-btn");
    if (lazyButton) {
      lazyButton.click();
    }
    var api = container._flipsetInstance.api;
    var handle = { element: container };
    Object.keys(api).forEach(function(name) {
      handle[name] = api[name];
    });
    return handle;
  };
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
