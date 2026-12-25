/**
 * Flipset Viewer block, editor side.
 *
 * Built from the ES modules in src/blocks/viewer by npm run build (bin/build-assets.js).
 * Edit those files, not this one.
 */
(() => {
  "use strict";
  var __defProp = Object.defineProperty;
  var __defProps = Object.defineProperties;
  var __getOwnPropDescs = Object.getOwnPropertyDescriptors;
  var __getOwnPropSymbols = Object.getOwnPropertySymbols;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __propIsEnum = Object.prototype.propertyIsEnumerable;
  var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
  var __spreadValues = (a, b) => {
    for (var prop in b || (b = {}))
      if (__hasOwnProp.call(b, prop))
        __defNormalProp(a, prop, b[prop]);
    if (__getOwnPropSymbols)
      for (var prop of __getOwnPropSymbols(b)) {
        if (__propIsEnum.call(b, prop))
          __defNormalProp(a, prop, b[prop]);
      }
    return a;
  };
  var __spreadProps = (a, b) => __defProps(a, __getOwnPropDescs(b));

  // src/blocks/viewer/wp.js
  var wp = window.wp;
  var { createElement, Fragment, useEffect, useRef, useState, useCallback, useMemo } = wp.element;
  var { __, sprintf } = wp.i18n;
  var { registerBlockType, createBlock, parse, cloneBlock } = wp.blocks;
  var { useSelect } = wp.data;
  var blockEditor = wp.blockEditor;
  var components = wp.components;
  function pick(source, name) {
    return source[name] || source["__experimental" + name] || null;
  }
  var config = window.FlipsetBlock || {};

  // src/blocks/viewer/icons.js
  var CORAL = "#f43f5e";
  function brandIcon(paths) {
    return {
      foreground: "#6d28d9",
      src: /* @__PURE__ */ createElement("svg", { viewBox: "0 0 24 24", width: 24, height: 24, xmlns: "http://www.w3.org/2000/svg" }, paths.map((path, index) => /* @__PURE__ */ createElement("path", { key: index, d: path[0], fill: path[1] })))
    };
  }
  var viewerIcon = brandIcon([
    ["M6 2h8l6 6v12a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zm7 1.8V9h5.2z"],
    ["M7 14h10v4H7z", CORAL]
  ]);
  var flipbookIcon = brandIcon([
    ["M2 5c3.5-1.4 6.6-1.1 9 .8v14.4c-2.4-1.600-5.500-1.800-9-.600z"],
    ["M22 5c-3.500-1.400-6.600-1.100-9 .800v14.400c2.400-1.600 5.500-1.800 9-.600z"],
    ["M16 4.300h3v7.2l-1.500-1.300-1.500 1.300z", CORAL]
  ]);
  var lightboxIcon = brandIcon([
    ["M4 4h8v2.500H5.500v12h12V12H20v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z"],
    ["M14 3h7v7h-2.500V7.300l-6 6-1.800-1.800 6-6H14z", CORAL]
  ]);
  var ART = {
    page: ["M17 4h14v24H17z"],
    scroll: ["M16 2h16v12H16z", "M16 17h16v13H16z"],
    spread: ["M9 5h14v22H9z", "M25 5h14v22H25z"],
    flip: ["M9 6h14v21H9z", "M25 6c4-1 9-1 14 0v21c-5-1-10-1-14 0z"],
    inline: ["M6 6h36v20H6z"],
    button: ["M12 12h24v8H12z"],
    cover: ["M17 4h14v24H17z", "M20 20h8v4h-8z"],
    link: ["M10 15h28v2H10z"]
  };
  function art(name) {
    return /* @__PURE__ */ createElement("svg", { className: "flipset-choice__art", viewBox: "0 0 48 32", width: 48, height: 32, "aria-hidden": "true", focusable: "false" }, (ART[name] || []).map((d, index) => /* @__PURE__ */ createElement("path", { key: index, d })));
  }

  // src/blocks/viewer/utils.js
  function heightToPx(value) {
    const n = parseInt(value, 10);
    return isNaN(n) ? 600 : n;
  }
  function isPdfFile(attributes) {
    return !!attributes && /.pdf(?:$|[?#])/i.test(String(attributes.href || ""));
  }
  function plainText(html) {
    const holder = document.createElement("div");
    holder.innerHTML = html || "";
    return (holder.textContent || "").trim();
  }
  function fileName(url) {
    try {
      return decodeURIComponent(String(url || "").split(/[?#]/)[0].split("/").pop() || "");
    } catch (e) {
      return String(url || "").split(/[?#]/)[0].split("/").pop() || "";
    }
  }
  function captionFrom(attributes) {
    const text = plainText(attributes.fileName);
    const base = fileName(attributes.href).replace(/.pdf$/i, "");
    return text.replace(/.pdf$/i, "").toLowerCase() === base.toLowerCase() ? "" : text;
  }
  function parseLimit(value) {
    const text = String(value || "").trim();
    const n = parseFloat(text);
    if (!n || n <= 0) {
      return 0;
    }
    if (/vh$/i.test(text)) {
      return window.innerHeight * n / 100;
    }
    return /px$|^[\d.]+$/i.test(text) ? n : 0;
  }
  function cssWidth(value) {
    const text = String(value || "").trim();
    if (/^\d+(\.\d+)?$/.test(text)) {
      return text + "px";
    }
    return /^\d+(\.\d+)?(px|%|em|rem|vw)$/i.test(text) ? text : "100%";
  }
  function textOn(hex) {
    const match = String(hex).match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i);
    if (!match) {
      return "#fff";
    }
    const digits = 3 === match[1].length ? match[1].replace(/./g, "$&$&") : match[1];
    const light = [0, 2, 4].reduce((sum, at, index) => sum + parseInt(digits.substr(at, 2), 16) / 255 * [0.299, 0.587, 0.114][index], 0);
    return light > 0.62 ? "#1d2327" : "#fff";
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

  // src/blocks/viewer/preview.js
  var TOOLBAR_HEIGHT = 50;
  var STAGE_PADDING = 16;
  var COVER_HEIGHT = 240;
  var defaults = config.defaults || {};
  function Icon({ name }) {
    return /* @__PURE__ */ createElement("span", { className: "dashicons dashicons-" + name, "aria-hidden": "true" });
  }
  function ViewerPreview({ attributes, images, onLoad, titleSlot, labelSlot }) {
    const file = attributes.file;
    const imageKey = images ? images.map((image) => image.src).join("|") : "";
    const view = attributes.view || "page";
    const mode = attributes.lightbox || "";
    const rootRef = useRef(null);
    const stageRef = useRef(null);
    const canvasRef = useRef(null);
    const secondRef = useRef(null);
    const [pdf, setPdf] = useState(null);
    const total = pdf ? pdf.numPages : 0;
    let first = Math.max(1, parseInt(attributes.page, 10) || 1);
    if (total) {
      first = Math.min(first, total);
    }
    useEffect(() => {
      if (onLoad) {
        onLoad(total);
      }
    }, [total]);
    useEffect(() => {
      const flipset = window.Flipset;
      setPdf(null);
      if (images && images.length) {
        const doc = createImageDocument(images);
        setPdf(doc);
        return () => doc.destroy();
      }
      if (!file || !flipset || typeof flipset.loadPdfjs !== "function" || !rootRef.current) {
        return void 0;
      }
      let cancelled2 = false;
      let loading = null;
      const ownerDocument = rootRef.current.ownerDocument;
      flipset.loadPdfjs().then((pdfjs) => {
        if (cancelled2) {
          return void 0;
        }
        loading = pdfjs.getDocument(flipset.pdfjsParams({ url: file, isEvalSupported: false, ownerDocument }));
        return loading.promise.then((doc) => {
          if (!cancelled2) {
            setPdf(doc);
          }
        });
      }).catch(() => void 0);
      return () => {
        cancelled2 = true;
        if (loading) {
          loading.destroy();
        }
      };
    }, [file, imageKey]);
    useEffect(() => {
      const stage2 = stageRef.current;
      const canvas = canvasRef.current;
      const second = secondRef.current;
      if (!pdf || !stage2 || !canvas || !second) {
        return void 0;
      }
      let cancelled2 = false;
      let page = null;
      let nextPage = null;
      let tasks = [];
      let observer = null;
      let lastWidth = 0;
      const cover = "cover" === mode;
      const across = !cover && ("spread" === view || "flip" === view) ? 2 : 1;
      function paint(source, target, scale) {
        const ratio = window.devicePixelRatio || 1;
        const viewport = source.getViewport({ scale: scale * ratio });
        target.width = Math.floor(viewport.width);
        target.height = Math.floor(viewport.height);
        target.style.width = Math.floor(viewport.width / ratio) + "px";
        target.style.height = Math.floor(viewport.height / ratio) + "px";
        const task = source.render({ canvas: target, viewport });
        task.promise.catch(() => void 0);
        tasks.push(task);
      }
      function stopPainting() {
        tasks.forEach((task) => task.cancel());
        tasks = [];
      }
      function draw() {
        const width = stage2.clientWidth;
        if (cancelled2 || !page || !width) {
          return;
        }
        lastWidth = width;
        const base = page.getViewport({ scale: 1 });
        const scrolling = !cover && "scroll" === view;
        const gap = 2 === across ? 16 : 0;
        const shape = String(attributes.ratio || "").match(/^\s*([\d.]+)\s*[:/]\s*([\d.]+)\s*$/);
        let stageHeight;
        if (cover) {
          stageHeight = COVER_HEIGHT;
        } else if ("auto" === attributes.ratio) {
          stageHeight = (width - 2 * STAGE_PADDING - gap) / across * (base.height / base.width) + 2 * STAGE_PADDING;
        } else if (shape) {
          stageHeight = width * parseFloat(shape[2]) / parseFloat(shape[1]) - TOOLBAR_HEIGHT;
        } else {
          stageHeight = heightToPx(attributes.height) - TOOLBAR_HEIGHT;
        }
        const limit = cover ? 0 : parseLimit(attributes.max_height);
        if (limit) {
          stageHeight = Math.min(stageHeight, limit - TOOLBAR_HEIGHT);
        }
        stageHeight = Math.max(160, Math.round(stageHeight));
        stage2.style.height = stageHeight + "px";
        stage2.style.alignItems = scrolling ? "flex-start" : "center";
        const boxW = width - 2 * STAGE_PADDING;
        const boxH = stageHeight - 2 * STAGE_PADDING;
        const scale = scrolling ? boxW / base.width : Math.min((boxW - gap) / across / base.width, boxH / base.height);
        stopPainting();
        paint(page, canvas, scale);
        second.style.display = nextPage ? "block" : "none";
        if (nextPage) {
          paint(nextPage, second, scale);
        }
      }
      const pair = 2 === across && first < pdf.numPages && !("flip" === view && 1 === first);
      Promise.all([pdf.getPage(first), pair ? pdf.getPage(first + 1) : null]).then((pages) => {
        page = pages[0];
        nextPage = pages[1];
        draw();
        if (typeof window.ResizeObserver === "function") {
          observer = new window.ResizeObserver(() => {
            if (stage2.clientWidth !== lastWidth) {
              draw();
            }
          });
          observer.observe(stage2);
        }
      }).catch(() => void 0);
      return () => {
        cancelled2 = true;
        if (observer) {
          observer.disconnect();
        }
        stopPainting();
      };
    }, [pdf, first, view, mode, attributes.ratio, attributes.height, attributes.max_height]);
    const theme = attributes.theme || defaults.theme || "light";
    const bar = attributes.toolbar || defaults.toolbar || "dark";
    const accent = "contrast" === theme ? "#ffe500" : attributes.accent || defaults.accent || "#2271b1";
    const poster = "true" === attributes.poster || "false" !== attributes.poster && !!defaults.poster;
    const name = attributes.title || fileName(file);
    const button = labelSlot || /* @__PURE__ */ createElement("span", { className: "flipset-bp-button" }, attributes.label || __("Open document", "flipset"));
    const stage = /* @__PURE__ */ createElement("div", { ref: stageRef, className: "flipset-block-preview-stage" + ("rtl" === attributes.direction ? " is-rtl" : ""), "aria-hidden": "true" }, /* @__PURE__ */ createElement("canvas", { ref: canvasRef, className: "flipset-block-preview-canvas" }), /* @__PURE__ */ createElement("canvas", { ref: secondRef, className: "flipset-block-preview-canvas", style: { display: "none" } }));
    let body;
    if ("button" === mode) {
      body = /* @__PURE__ */ createElement("div", { className: "flipset-bp-popup" }, button);
    } else if ("link" === mode) {
      body = /* @__PURE__ */ createElement("div", { className: "flipset-bp-popup" }, labelSlot || /* @__PURE__ */ createElement("span", { className: "flipset-bp-link" }, attributes.label || name));
    } else if ("cover" === mode) {
      body = /* @__PURE__ */ createElement("div", { className: "flipset-bp-frame" }, stage, /* @__PURE__ */ createElement("div", { className: "flipset-bp-covertext" }, /* @__PURE__ */ createElement("span", null, name), button));
    } else {
      body = /* @__PURE__ */ createElement("div", { className: "flipset-bp-frame" }, /* @__PURE__ */ createElement("div", { className: "flipset-bp-bar", "aria-hidden": "true" }, /* @__PURE__ */ createElement(Icon, { name: "arrow-left-alt2" }), /* @__PURE__ */ createElement("span", { className: "flipset-bp-count" }, total ? first + " / " + total : "…"), /* @__PURE__ */ createElement(Icon, { name: "arrow-right-alt2" }), /* @__PURE__ */ createElement(Icon, { name: "minus" }), /* @__PURE__ */ createElement(Icon, { name: "plus-alt2" }), /* @__PURE__ */ createElement("span", { className: "flipset-bp-space" }), attributes.autoflip > 0 ? /* @__PURE__ */ createElement(Icon, { name: "controls-play" }) : null, false !== attributes.print ? /* @__PURE__ */ createElement(Icon, { name: "printer" }) : null, false !== attributes.download ? /* @__PURE__ */ createElement(Icon, { name: "download" }) : null, /* @__PURE__ */ createElement(Icon, { name: "fullscreen-alt" })), /* @__PURE__ */ createElement("div", { className: "flipset-bp-track", "aria-hidden": "true" }, /* @__PURE__ */ createElement("i", { style: { left: "calc(12px + (100% - 24px) * " + (total > 1 ? (first - 1) / (total - 1) : 0) + ")" } })), /* @__PURE__ */ createElement("div", { className: "flipset-bp-view" }, stage, poster ? /* @__PURE__ */ createElement("div", { className: "flipset-bp-poster" }, button) : null));
    }
    return /* @__PURE__ */ createElement(
      "div",
      {
        ref: rootRef,
        className: "flipset-bp is-theme-" + theme + " is-bar-" + bar,
        style: { width: cssWidth(attributes.width), "--flipset-bp-accent": accent, "--flipset-bp-on-accent": textOn(accent) }
      },
      "link" !== mode && "cover" !== mode ? titleSlot : null,
      body
    );
  }

  // src/blocks/viewer/controls.js
  var { BaseControl, SelectControl, TextControl, PanelBody } = components;
  var ToggleGroupControl = pick(components, "ToggleGroupControl");
  var ToggleGroupControlOption = pick(components, "ToggleGroupControlOption");
  var UnitControlBase = pick(components, "UnitControl");
  var ToolsPanel = pick(components, "ToolsPanel");
  var ToolsPanelItem = pick(components, "ToolsPanelItem");
  var CustomSelectControl = components.CustomSelectControl || null;
  var uid = 0;
  function ChoiceCards({ label, help, value, options, onChange }) {
    const id = "flipset-choice-" + ++uid;
    return /* @__PURE__ */ createElement(BaseControl, { id, label, help, className: "flipset-choice" }, /* @__PURE__ */ createElement("div", { className: "flipset-choice__grid", role: "group", "aria-labelledby": id }, options.map((option) => /* @__PURE__ */ createElement(
      "button",
      {
        key: option.value,
        type: "button",
        className: "flipset-choice__card" + (option.value === value ? " is-selected" : ""),
        "aria-pressed": option.value === value,
        onClick: () => onChange(option.value)
      },
      art(option.art || option.value),
      /* @__PURE__ */ createElement("span", { className: "flipset-choice__label" }, option.label)
    ))));
  }
  function Swatches({ label, help, value, options, onChange }) {
    const id = "flipset-swatch-" + ++uid;
    return /* @__PURE__ */ createElement(BaseControl, { id, label, help, className: "flipset-swatches" }, /* @__PURE__ */ createElement("div", { className: "flipset-swatches__row", role: "group", "aria-labelledby": id }, options.map((option) => /* @__PURE__ */ createElement(
      "button",
      {
        key: option.value || "default",
        type: "button",
        className: "flipset-swatches__item" + (option.value === value ? " is-selected" : ""),
        "aria-pressed": option.value === value,
        onClick: () => onChange(option.value)
      },
      /* @__PURE__ */ createElement("span", { className: "flipset-swatches__dot", style: { background: option.color }, "aria-hidden": "true" }),
      /* @__PURE__ */ createElement("span", { className: "flipset-swatches__label" }, option.label)
    ))));
  }
  function Segmented({ label, help, value, options, onChange }) {
    if (ToggleGroupControl && ToggleGroupControlOption) {
      return /* @__PURE__ */ createElement(ToggleGroupControl, { label, help, value, onChange, isBlock: true, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }, options.map((option) => /* @__PURE__ */ createElement(ToggleGroupControlOption, { key: option.value, value: option.value, label: option.label })));
    }
    return /* @__PURE__ */ createElement(SelectControl, { label, help, value, options, onChange });
  }
  function Dropdown({ label, help, value, options, onChange }) {
    if (!CustomSelectControl) {
      return /* @__PURE__ */ createElement(SelectControl, { label, help, value, options, onChange });
    }
    const keyOf = (v) => "" === v ? "__default" : v;
    const items = options.map((option) => ({ key: keyOf(option.value), name: option.label, value: option.value }));
    const current = items.find((item) => item.key === keyOf(value)) || items[0];
    return /* @__PURE__ */ createElement("div", { className: "flipset-dropdown" }, /* @__PURE__ */ createElement(
      CustomSelectControl,
      {
        label,
        options: items,
        value: current,
        onChange: ({ selectedItem }) => onChange(selectedItem ? selectedItem.value : ""),
        describedBy: help || void 0,
        __next40pxDefaultSize: true,
        __nextUnconstrainedWidth: true
      }
    ), help ? /* @__PURE__ */ createElement("p", { className: "components-base-control__help flipset-dropdown__help", "aria-hidden": "true" }, help) : null);
  }
  function Length({ label, help, value, units, onChange }) {
    if (UnitControlBase) {
      return /* @__PURE__ */ createElement(
        UnitControlBase,
        {
          label,
          help,
          value,
          units: units.map((unit) => ({ value: unit, label: unit })),
          onChange: (next) => onChange(next || ""),
          __next40pxDefaultSize: true
        }
      );
    }
    return /* @__PURE__ */ createElement(TextControl, { label, help, value, onChange });
  }
  function ResettablePanel({ title, items, initialOpen }) {
    if (ToolsPanel && ToolsPanelItem) {
      return /* @__PURE__ */ createElement(
        ToolsPanel,
        {
          label: title,
          resetAll: () => items.forEach((item) => item.hasValue() && item.reset())
        },
        items.map((item) => /* @__PURE__ */ createElement(
          ToolsPanelItem,
          {
            key: item.label,
            label: item.label,
            hasValue: item.hasValue,
            onDeselect: item.reset,
            isShownByDefault: !!item.shownByDefault
          },
          item.control
        ))
      );
    }
    return /* @__PURE__ */ createElement(PanelBody, { title, initialOpen: !!initialOpen }, items.map((item) => /* @__PURE__ */ createElement("div", { key: item.label }, item.control)));
  }
  var SITE_DEFAULT = __("Site default", "flipset");

  // src/blocks/viewer/inspector.js
  var { InspectorControls } = blockEditor;
  var { PanelBody: PanelBody2, TextControl: TextControl2, RangeControl, ToggleControl, BaseControl: BaseControl2, ColorPalette } = components;
  var SHAPES = ["auto", "16:9", "4:3", "1:1", "3:4", "210:297"];
  var VIEW_OPTIONS = [
    { value: "page", label: __("One page", "flipset") },
    { value: "scroll", label: __("Scroll", "flipset") },
    { value: "spread", label: __("Two pages", "flipset") },
    { value: "flip", label: __("3D book", "flipset") }
  ];
  var PLACE_OPTIONS = [
    { value: "", art: "inline", label: __("In the page", "flipset") },
    { value: "button", label: __("Pop-up button", "flipset") },
    { value: "cover", label: __("Pop-up cover", "flipset") },
    { value: "link", label: __("Pop-up link", "flipset") }
  ];
  var THEMES = [
    { value: "", label: SITE_DEFAULT, color: "conic-gradient(#fff 0 25%, #1d2327 0 50%, #f4ecd8 0 75%, #000 0)" },
    { value: "light", label: __("Light", "flipset"), color: "#ffffff" },
    { value: "dark", label: __("Dark", "flipset"), color: "#1d2327" },
    { value: "sepia", label: __("Sepia", "flipset"), color: "#f4ecd8" },
    { value: "contrast", label: __("Contrast", "flipset"), color: "linear-gradient(135deg, #000 50%, #ffe500 50%)" },
    { value: "auto", label: __("Auto", "flipset"), color: "linear-gradient(135deg, #fff 50%, #1d2327 50%)" }
  ];
  var BARS = [
    { value: "", label: SITE_DEFAULT, color: "linear-gradient(135deg, #1d2327 50%, #f0f0f1 50%)" },
    { value: "dark", label: __("Dark", "flipset"), color: "#1d2327" },
    { value: "light", label: __("Light", "flipset"), color: "#f0f0f1" },
    { value: "glass", label: __("Glass", "flipset"), color: "linear-gradient(135deg, rgba(255,255,255,.9), rgba(148,163,184,.6))" }
  ];
  function Inspector({ attributes, setAttributes, total }) {
    const set = (key) => (value) => setAttributes({ [key]: value });
    const embedId = parseInt(attributes.id, 10) || 0;
    const lightbox = attributes.lightbox || "";
    const poster = "true" === attributes.poster || "false" === attributes.poster ? attributes.poster : "";
    const ratio = attributes.ratio || "";
    const shapes = [
      { label: __("Fixed height", "flipset"), value: "" },
      { label: __("Fit to the book", "flipset"), value: "auto" },
      { label: __("Widescreen 16:9", "flipset"), value: "16:9" },
      { label: __("Landscape 4:3", "flipset"), value: "4:3" },
      { label: __("Square 1:1", "flipset"), value: "1:1" },
      { label: __("Portrait 3:4", "flipset"), value: "3:4" },
      { label: __("A4 page", "flipset"), value: "210:297" }
    ].concat(ratio && SHAPES.indexOf(ratio) < 0 ? [{ label: ratio, value: ratio }] : []);
    const settings = /* @__PURE__ */ createElement(Fragment, null, /* @__PURE__ */ createElement(PanelBody2, { title: __("Document", "flipset"), initialOpen: true }, embedId > 0 ? /* @__PURE__ */ createElement("p", { className: "flipset-inspector-note" }, sprintf(
      /* translators: %d: saved embed ID number. */
      __("Using saved embed #%d. Anything you change here replaces that saved setting.", "flipset"),
      embedId
    )) : null, /* @__PURE__ */ createElement(TextControl2, { label: __("Title", "flipset"), help: __("Shown above the PDF. You can also type it in the page.", "flipset"), value: attributes.title || "", onChange: set("title") }), /* @__PURE__ */ createElement(
      RangeControl,
      {
        label: __("Open on page", "flipset"),
        value: attributes.page || 1,
        min: 1,
        max: total || 999,
        onChange: (value) => setAttributes({ page: value || 1 })
      }
    ), /* @__PURE__ */ createElement(
      Segmented,
      {
        label: __("Reading direction", "flipset"),
        help: __("LTR: left to right. RTL: right to left, for Arabic, Hebrew, Persian and Urdu books.", "flipset"),
        value: "rtl" === attributes.direction || "ltr" === attributes.direction ? attributes.direction : "auto",
        options: [
          { value: "auto", label: __("Auto", "flipset") },
          { value: "ltr", label: __("LTR", "flipset") },
          { value: "rtl", label: __("RTL", "flipset") }
        ],
        onChange: set("direction")
      }
    )), /* @__PURE__ */ createElement(PanelBody2, { title: __("Reading", "flipset"), initialOpen: true }, /* @__PURE__ */ createElement(ChoiceCards, { label: __("How it opens", "flipset"), value: attributes.view || "page", options: VIEW_OPTIONS, onChange: set("view") }), /* @__PURE__ */ createElement(
      RangeControl,
      {
        label: __("Turn pages by itself (seconds)", "flipset"),
        help: __("0 keeps it off.", "flipset"),
        value: attributes.autoflip || 0,
        min: 0,
        max: 60,
        onChange: (value) => setAttributes({ autoflip: value || 0 })
      }
    ), attributes.autoflip > 0 ? /* @__PURE__ */ createElement(ToggleControl, { label: __("Start over after the last page", "flipset"), checked: !!attributes.autoflip_loop, onChange: set("autoflip_loop") }) : null, /* @__PURE__ */ createElement(ToggleControl, { label: __("Remember where the visitor stopped", "flipset"), checked: false !== attributes.resume, onChange: set("resume") })), /* @__PURE__ */ createElement(PanelBody2, { title: __("Where it shows", "flipset"), initialOpen: !!lightbox }, /* @__PURE__ */ createElement(ChoiceCards, { label: __("Show the PDF", "flipset"), value: lightbox, options: PLACE_OPTIONS, onChange: set("lightbox") }), lightbox ? /* @__PURE__ */ createElement(
      TextControl2,
      {
        label: __("Button or link text", "flipset"),
        help: __('You can also type it in the page. Empty: "Open document".', "flipset"),
        value: attributes.label || "",
        onChange: set("label")
      }
    ) : null, /* @__PURE__ */ createElement(
      Segmented,
      {
        label: __("Show a cover first", "flipset"),
        help: __("The PDF loads only when a visitor clicks the cover.", "flipset"),
        value: poster || "default",
        options: [
          { value: "default", label: SITE_DEFAULT },
          { value: "true", label: __("On", "flipset") },
          { value: "false", label: __("Off", "flipset") }
        ],
        onChange: (value) => setAttributes({ poster: "default" === value ? "" : value })
      }
    ), /* @__PURE__ */ createElement(ToggleControl, { label: __("Download button", "flipset"), checked: false !== attributes.download, onChange: set("download") }), /* @__PURE__ */ createElement(ToggleControl, { label: __("Print button", "flipset"), checked: false !== attributes.print, onChange: set("print") })));
    const styles = /* @__PURE__ */ createElement(Fragment, null, /* @__PURE__ */ createElement(
      ResettablePanel,
      {
        title: __("Size", "flipset"),
        items: [
          {
            label: __("Width", "flipset"),
            shownByDefault: true,
            hasValue: () => !!attributes.width && "100%" !== attributes.width,
            reset: () => setAttributes({ width: "100%" }),
            control: /* @__PURE__ */ createElement(Length, { label: __("Width", "flipset"), value: attributes.width || "100%", units: ["%", "px", "vw"], onChange: set("width") })
          },
          {
            label: __("Shape", "flipset"),
            shownByDefault: true,
            hasValue: () => !!ratio,
            reset: () => setAttributes({ ratio: "" }),
            control: /* @__PURE__ */ createElement(
              Dropdown,
              {
                label: __("Shape", "flipset"),
                help: __('"Fit to the book" makes the viewer as tall as the open pages.', "flipset"),
                value: ratio,
                options: shapes,
                onChange: set("ratio")
              }
            )
          },
          {
            label: __("Height", "flipset"),
            shownByDefault: true,
            hasValue: () => !!attributes.height && "600px" !== attributes.height,
            reset: () => setAttributes({ height: "600px" }),
            control: ratio ? /* @__PURE__ */ createElement("p", { className: "flipset-inspector-note" }, __("The shape sets the height.", "flipset")) : /* @__PURE__ */ createElement(
              RangeControl,
              {
                label: __("Height", "flipset"),
                value: heightToPx(attributes.height),
                min: 280,
                max: 1200,
                step: 20,
                onChange: (value) => setAttributes({ height: String(value || 600) + "px" })
              }
            )
          },
          {
            label: __("Maximum height", "flipset"),
            hasValue: () => !!attributes.max_height,
            reset: () => setAttributes({ max_height: "" }),
            control: /* @__PURE__ */ createElement(
              Length,
              {
                label: __("Maximum height", "flipset"),
                help: __("For example 80vh: 80% of the screen height.", "flipset"),
                value: attributes.max_height || "",
                units: ["px", "vh"],
                onChange: set("max_height")
              }
            )
          },
          {
            label: __("Keep the buttons in view", "flipset"),
            hasValue: () => !!attributes.sticky,
            reset: () => setAttributes({ sticky: false }),
            control: /* @__PURE__ */ createElement(
              ToggleControl,
              {
                label: __("Keep the buttons in view", "flipset"),
                help: __("The buttons stay on screen while visitors scroll past a tall PDF.", "flipset"),
                checked: !!attributes.sticky,
                onChange: set("sticky")
              }
            )
          }
        ]
      }
    ), /* @__PURE__ */ createElement(
      ResettablePanel,
      {
        title: __("Reader look", "flipset"),
        items: [
          {
            label: __("Reader colors", "flipset"),
            shownByDefault: true,
            hasValue: () => !!attributes.theme,
            reset: () => setAttributes({ theme: "" }),
            control: /* @__PURE__ */ createElement(Swatches, { label: __("Reader colors", "flipset"), help: __("Auto follows the visitor's light or dark setting.", "flipset"), value: attributes.theme || "", options: THEMES, onChange: set("theme") })
          },
          {
            label: __("Accent color", "flipset"),
            shownByDefault: true,
            hasValue: () => !!attributes.accent,
            reset: () => setAttributes({ accent: "" }),
            control: /* @__PURE__ */ createElement(BaseControl2, { id: "flipset-accent", label: __("Accent color", "flipset"), help: __("For this PDF only. Clear it to use the site color.", "flipset") }, /* @__PURE__ */ createElement(
              ColorPalette,
              {
                colors: [
                  { name: __("Blue", "flipset"), color: "#2271b1" },
                  { name: __("Green", "flipset"), color: "#0a7d5c" },
                  { name: __("Red", "flipset"), color: "#b32d2e" },
                  { name: __("Purple", "flipset"), color: "#6d28d9" }
                ],
                value: attributes.accent || void 0,
                onChange: (value) => setAttributes({ accent: value || "" })
              }
            ))
          },
          {
            label: __("Button bar", "flipset"),
            shownByDefault: true,
            hasValue: () => !!attributes.toolbar,
            reset: () => setAttributes({ toolbar: "" }),
            control: /* @__PURE__ */ createElement(Swatches, { label: __("Button bar", "flipset"), value: attributes.toolbar || "", options: BARS, onChange: set("toolbar") })
          }
        ]
      }
    ));
    return /* @__PURE__ */ createElement(Fragment, null, /* @__PURE__ */ createElement(InspectorControls, null, settings), config.stylesTab ? /* @__PURE__ */ createElement(InspectorControls, { group: "styles" }, styles) : /* @__PURE__ */ createElement(InspectorControls, null, styles));
  }

  // src/blocks/viewer/images.js
  var { MediaUpload, MediaUploadCheck } = blockEditor;
  var { ToolbarGroup, ToolbarButton } = components;
  function imageIds(value) {
    return String(value || "").split(",").map((id) => parseInt(id, 10)).filter((id) => id > 0);
  }
  function useImagePages(value) {
    const ids = imageIds(value);
    const json = useSelect(
      (select) => {
        if (!ids.length) {
          return "";
        }
        const core = select("core");
        const read = (id) => core.getEntityRecord("postType", "attachment", id, { context: "view" });
        const pages = [];
        for (const id of ids) {
          const media = read(id);
          if (void 0 === media) {
            return "";
          }
          if (!media || !media.source_url) {
            continue;
          }
          const details = media.media_details || {};
          const sizes = Object.keys(details.sizes || {}).map((key) => details.sizes[key]).filter((size) => size && size.source_url && size.width < (details.width || Infinity)).map((size) => ({ src: size.source_url, w: size.width })).sort((a, b) => a.w - b.w);
          pages.push({ src: media.source_url, w: details.width || 1e3, h: details.height || 1400, alt: media.alt_text || "", sizes });
        }
        return JSON.stringify(pages);
      },
      [value]
    );
    return useMemo(() => json ? JSON.parse(json) : null, [json]);
  }
  function pick2(setAttributes) {
    return (media) => {
      const list = Array.isArray(media) ? media : [media];
      const ids = list.map((item) => item && item.id).filter(Boolean);
      if (ids.length) {
        setAttributes({ images: ids.join(","), file: "", page: 1 });
      }
    };
  }
  function ImagesButton({ setAttributes }) {
    if (!MediaUpload) {
      return null;
    }
    return /* @__PURE__ */ createElement(MediaUploadCheck, null, /* @__PURE__ */ createElement(
      MediaUpload,
      {
        title: __("Pictures for the flipbook", "flipset"),
        allowedTypes: ["image"],
        multiple: true,
        gallery: true,
        onSelect: pick2(setAttributes),
        render: ({ open }) => /* @__PURE__ */ createElement("button", { type: "button", className: "flipset-placeholder__option is-violet flipset-images__open", onClick: open }, /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-icon" }, /* @__PURE__ */ createElement("svg", { viewBox: "0 0 24 24", width: "18", height: "18", fill: "none", stroke: "currentColor", strokeWidth: "2", "aria-hidden": "true", focusable: "false" }, /* @__PURE__ */ createElement("rect", { x: "3", y: "3", width: "18", height: "18", rx: "2" }), /* @__PURE__ */ createElement("circle", { cx: "9", cy: "9", r: "2" }), /* @__PURE__ */ createElement("path", { d: "M21 15l-5-5L5 21" }))), /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-text" }, /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-title" }, __("Use images instead", "flipset")), /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-sub" }, __("Turn pictures into a flip book", "flipset"))))
      }
    ));
  }
  function ImagesToolbar({ attributes, setAttributes }) {
    if (!MediaUpload || !attributes.images) {
      return null;
    }
    return /* @__PURE__ */ createElement(MediaUploadCheck, null, /* @__PURE__ */ createElement(ToolbarGroup, null, /* @__PURE__ */ createElement(
      MediaUpload,
      {
        title: __("Pictures for the flipbook", "flipset"),
        allowedTypes: ["image"],
        multiple: true,
        gallery: true,
        value: imageIds(attributes.images),
        onSelect: pick2(setAttributes),
        render: ({ open }) => /* @__PURE__ */ createElement(ToolbarButton, { icon: "format-gallery", label: __("Edit images", "flipset"), onClick: open }, __("Edit images", "flipset"))
      }
    )));
  }

  // src/blocks/viewer/toolbar.js
  var { BlockControls, MediaReplaceFlow } = blockEditor;
  var { ToolbarGroup: ToolbarGroup2, ToolbarButton: ToolbarButton2, ToolbarDropdownMenu } = components;
  function Toolbar({ attributes, setAttributes, total }) {
    const view = attributes.view || "page";
    const page = Math.max(1, parseInt(attributes.page, 10) || 1);
    const inPage = !attributes.lightbox && !!(attributes.file || attributes.images);
    const current = VIEW_OPTIONS.find((option) => option.value === view) || VIEW_OPTIONS[0];
    return /* @__PURE__ */ createElement(BlockControls, { group: "block" }, ToolbarDropdownMenu ? /* @__PURE__ */ createElement(
      ToolbarDropdownMenu,
      {
        icon: art(view),
        label: __("How it opens", "flipset") + ": " + current.label,
        controls: VIEW_OPTIONS.map((option) => ({
          title: option.label,
          icon: art(option.value),
          isActive: option.value === view,
          onClick: () => setAttributes({ view: option.value })
        }))
      }
    ) : null, inPage && ToolbarButton2 ? /* @__PURE__ */ createElement(ToolbarGroup2, null, /* @__PURE__ */ createElement(
      ToolbarButton2,
      {
        icon: "arrow-left-alt2",
        label: __("Open on the page before", "flipset"),
        disabled: page <= 1,
        onClick: () => setAttributes({ page: page - 1 })
      }
    ), /* @__PURE__ */ createElement(
      ToolbarButton2,
      {
        icon: "arrow-right-alt2",
        label: __("Open on the next page", "flipset"),
        disabled: !!total && page >= total,
        onClick: () => setAttributes({ page: page + 1 })
      }
    )) : null, attributes.file && MediaReplaceFlow ? /* @__PURE__ */ createElement(
      MediaReplaceFlow,
      {
        mediaURL: attributes.file,
        allowedTypes: ["application/pdf"],
        accept: "application/pdf",
        name: __("Replace PDF", "flipset"),
        onSelect: (media) => media && media.url && setAttributes({ file: media.url, page: 1 }),
        onSelectURL: (url) => setAttributes({ file: url, page: 1 })
      }
    ) : null, /* @__PURE__ */ createElement(ImagesToolbar, { attributes, setAttributes }));
  }

  // src/blocks/viewer/templates.js
  var { BlockPreview, BlockControls: BlockControls2 } = blockEditor;
  var { Modal, Button, Spinner, ToolbarGroup: ToolbarGroup3, ToolbarButton: ToolbarButton3 } = components;
  var CATEGORY = "flipset";
  var NONE = [];
  var GROUPS = [
    { key: "business", label: __("Business", "flipset"), words: ["landing", "products", "services", "catalogue", "catalog", "annual", "figures", "brochure", "hero"] },
    { key: "publishing", label: __("Publishing", "flipset"), words: ["magazine", "newsletter", "ebook", "whitepaper", "issues", "issue"] },
    { key: "food-events", label: __("Food & events", "flipset"), words: ["restaurant", "menu", "food", "cafe", "event", "conference", "programme"] },
    { key: "education", label: __("Education", "flipset"), words: ["research", "paper", "academic", "study"] }
  ];
  function inGroup(pattern, group) {
    return (pattern.keywords || []).some((word) => group.words.indexOf(String(word).toLowerCase()) !== -1);
  }
  function matches(pattern, query) {
    if (!query) {
      return true;
    }
    const text = [pattern.title, pattern.description].concat(pattern.keywords || []).join(" ").toLowerCase();
    return query.toLowerCase().split(/\s+/).filter(Boolean).every((word) => text.indexOf(word) !== -1);
  }
  function useTemplates() {
    const found = useSelect((select) => {
      const core = select("core");
      let list2 = core && core.getBlockPatterns ? core.getBlockPatterns() : null;
      const loading = !!(core && core.getBlockPatterns && core.hasFinishedResolution && !core.hasFinishedResolution("getBlockPatterns"));
      if (!list2 || !list2.length) {
        const settings = select("core/block-editor").getSettings() || {};
        list2 = settings.__experimentalBlockPatterns || NONE;
      }
      return { loading: loading && !list2.length, all: list2 };
    }, []);
    const list = useMemo(() => found.all.filter((pattern) => (pattern.categories || []).indexOf(CATEGORY) !== -1), [found.all]);
    return { loading: found.loading, list };
  }
  function withSource(blocks, source) {
    return blocks.map((block) => {
      const inner = withSource(block.innerBlocks || [], source);
      const empty = "flipset/viewer" === block.name && !block.attributes.file && !block.attributes.images;
      return cloneBlock(block, empty ? source : {}, inner);
    });
  }
  function repaired(blocks) {
    return blocks.map((block) => {
      const inner = repaired(block.innerBlocks || []);
      if (false === block.isValid && "core/missing" !== block.name) {
        return createBlock(block.name, block.attributes, inner);
      }
      return __spreadProps(__spreadValues({}, block), { innerBlocks: inner });
    });
  }
  var parseTemplate = (content) => repaired(parse(content));
  var layoutIcon = /* @__PURE__ */ createElement("svg", { viewBox: "0 0 24 24", width: "18", height: "18", fill: "none", stroke: "currentColor", strokeWidth: "2", "aria-hidden": "true", focusable: "false" }, /* @__PURE__ */ createElement("rect", { x: "3", y: "3", width: "7", height: "9", rx: "1.5" }), /* @__PURE__ */ createElement("rect", { x: "14", y: "3", width: "7", height: "5", rx: "1.5" }), /* @__PURE__ */ createElement("rect", { x: "14", y: "12", width: "7", height: "9", rx: "1.5" }), /* @__PURE__ */ createElement("rect", { x: "3", y: "16", width: "7", height: "5", rx: "1.5" }));
  var TINTS = {
    "hero-flipbook": ["#eef2ff", "#4f46e5"],
    brochure: ["#f5f3ff", "#7c3aed"],
    menu: ["#fff7ed", "#c2410c"],
    "magazine-issue": ["#fdf2f8", "#be185d"],
    "lead-magnet": ["#f0f9ff", "#0369a1"],
    "catalog-grid": ["#ecfdf5", "#047857"],
    "annual-report": ["#eef2ff", "#3730a3"],
    "research-paper": ["#f8fafc", "#334155"],
    "event-programme": ["#fefce8", "#a16207"],
    "newsletter-archive": ["#f5f3ff", "#6d28d9"]
  };
  var SPARE_TINTS = [
    ["#eef2ff", "#4f46e5"],
    ["#f5f3ff", "#7c3aed"],
    ["#f0f9ff", "#0369a1"],
    ["#ecfdf5", "#047857"],
    ["#fdf2f8", "#be185d"],
    ["#fff7ed", "#c2410c"]
  ];
  function tintOf(name) {
    const slug = String(name).split("/").pop();
    if (TINTS[slug]) {
      return TINTS[slug];
    }
    let sum = 0;
    for (let i = 0; i < slug.length; i++) {
      sum += slug.charCodeAt(i);
    }
    return SPARE_TINTS[sum % SPARE_TINTS.length];
  }
  function TemplateSketch({ name }) {
    const [tint, ink] = tintOf(name);
    return /* @__PURE__ */ createElement("div", { className: "flipset-templates__preview", "aria-hidden": "true", style: { background: tint, "--flipset-ink": ink } }, /* @__PURE__ */ createElement("span", { className: "flipset-templates__line is-ink", style: { width: "60%" } }), /* @__PURE__ */ createElement("span", { className: "flipset-templates__line", style: { width: "40%" } }), /* @__PURE__ */ createElement("span", { className: "flipset-templates__book" }, /* @__PURE__ */ createElement("span", { className: "flipset-templates__page" }), /* @__PURE__ */ createElement("span", { className: "flipset-templates__page is-ink" })), /* @__PURE__ */ createElement("span", { className: "flipset-templates__line", style: { width: "80%" } }));
  }
  function TemplateCard({ pattern, onChoose, onPreview }) {
    const describedBy = "flipset-tpl-" + pattern.name.replace(/\W/g, "-");
    const isPro = (pattern.keywords || []).indexOf("pro") !== -1;
    const group = GROUPS.find((item) => inGroup(pattern, item));
    return /* @__PURE__ */ createElement("li", { className: "flipset-templates__item" }, /* @__PURE__ */ createElement(TemplateSketch, { name: pattern.name }), /* @__PURE__ */ createElement("div", { className: "flipset-templates__actions" }, /* @__PURE__ */ createElement(
      Button,
      {
        className: "flipset-templates__insert",
        onClick: () => onChoose(parseTemplate(pattern.content)),
        "aria-describedby": describedBy,
        "aria-label": sprintf(__("Insert %s", "flipset"), pattern.title)
      },
      __("Insert", "flipset")
    ), /* @__PURE__ */ createElement(
      Button,
      {
        className: "flipset-templates__peek",
        onClick: () => onPreview(pattern),
        "aria-label": sprintf(__("Preview %s", "flipset"), pattern.title)
      },
      __("Preview", "flipset")
    )), /* @__PURE__ */ createElement("div", { className: "flipset-templates__meta" }, /* @__PURE__ */ createElement("span", { className: "flipset-templates__title" }, pattern.title, isPro ? /* @__PURE__ */ createElement("span", { className: "flipset-templates__badge" }, "Pro") : null), /* @__PURE__ */ createElement("span", { className: "flipset-templates__text" }, group ? group.label : __("Flipset", "flipset")), pattern.description ? /* @__PURE__ */ createElement("span", { className: "screen-reader-text", id: describedBy }, pattern.description) : null));
  }
  function TemplatePreview({ pattern, onBack, onChoose }) {
    const blocks = useMemo(() => parseTemplate(pattern.content), [pattern.content]);
    return /* @__PURE__ */ createElement("div", { className: "flipset-templates__detail" }, /* @__PURE__ */ createElement("div", { className: "flipset-templates__detail-bar" }, /* @__PURE__ */ createElement(Button, { className: "flipset-templates__back", icon: "arrow-left-alt2", onClick: onBack }, __("All templates", "flipset")), /* @__PURE__ */ createElement("strong", { className: "flipset-templates__detail-title" }, pattern.title), /* @__PURE__ */ createElement(Button, { className: "flipset-templates__insert is-inline", onClick: () => onChoose(blocks) }, __("Insert this template", "flipset"))), /* @__PURE__ */ createElement("div", { className: "flipset-templates__detail-view" }, /* @__PURE__ */ createElement(BlockPreview, { blocks, viewportWidth: pattern.viewportWidth || 1280 })));
  }
  function TemplateModal({ onClose, onChoose }) {
    const { list: templates, loading } = useTemplates();
    const [group, setGroup] = useState("");
    const [query, setQuery] = useState("");
    const [peek, setPeek] = useState(null);
    const groups = GROUPS.map((item) => __spreadProps(__spreadValues({}, item), { count: templates.filter((pattern) => inGroup(pattern, item)).length })).filter((item) => item.count > 0);
    const active = groups.find((item) => item.key === group);
    const shown = templates.filter((pattern) => (!active || inGroup(pattern, active)) && matches(pattern, query));
    const chip = (key, label, count) => /* @__PURE__ */ createElement("button", { key: key || "all", type: "button", className: "flipset-templates__chip" + (key === group ? " is-active" : ""), "aria-pressed": key === group, onClick: () => setGroup(key) }, label, /* @__PURE__ */ createElement("span", { className: "flipset-templates__count" }, count));
    return /* @__PURE__ */ createElement(
      Modal,
      {
        title: __("Flipset template library", "flipset"),
        contentLabel: __("Flipset template library", "flipset"),
        onRequestClose: onClose,
        className: "flipset-templates",
        overlayClassName: "flipset-templates-overlay",
        __experimentalHideHeader: true
      },
      /* @__PURE__ */ createElement("div", { className: "flipset-templates__head" }, /* @__PURE__ */ createElement("span", { className: "flipset-templates__mark" }, layoutIcon), /* @__PURE__ */ createElement("div", { className: "flipset-templates__heading" }, /* @__PURE__ */ createElement("h2", { className: "flipset-templates__name" }, __("Flipset Library", "flipset")), /* @__PURE__ */ createElement("p", { className: "flipset-templates__lede" }, __("Ready-made pages with a flip book. Everything can be changed after you insert it.", "flipset"))), /* @__PURE__ */ createElement("span", { className: "flipset-templates__total" }, sprintf(
        /* translators: %d: number of templates. */
        __("%d templates", "flipset"),
        templates.length
      )), /* @__PURE__ */ createElement(Button, { className: "flipset-templates__close", icon: "no-alt", label: __("Close", "flipset"), onClick: onClose })),
      peek ? /* @__PURE__ */ createElement(TemplatePreview, { pattern: peek, onBack: () => setPeek(null), onChoose }) : /* @__PURE__ */ createElement("div", { className: "flipset-templates__browse" }, /* @__PURE__ */ createElement("div", { className: "flipset-templates__filters" }, /* @__PURE__ */ createElement("div", { className: "flipset-templates__chips", role: "group", "aria-label": __("Filter templates", "flipset") }, chip("", __("All", "flipset"), templates.length), groups.map((item) => chip(item.key, item.label, item.count))), /* @__PURE__ */ createElement("label", { className: "flipset-templates__search" }, /* @__PURE__ */ createElement("span", { className: "screen-reader-text" }, __("Search templates", "flipset")), /* @__PURE__ */ createElement("svg", { viewBox: "0 0 24 24", width: "16", height: "16", fill: "none", stroke: "currentColor", strokeWidth: "2", "aria-hidden": "true", focusable: "false" }, /* @__PURE__ */ createElement("circle", { cx: "11", cy: "11", r: "7" }), /* @__PURE__ */ createElement("path", { d: "M20 20l-3.5-3.5" })), /* @__PURE__ */ createElement("input", { type: "search", value: query, placeholder: __("Search templates", "flipset"), onChange: (event) => setQuery(event.target.value) }))), /* @__PURE__ */ createElement("div", { className: "flipset-templates__body" }, shown.length ? /* @__PURE__ */ createElement("ul", { className: "flipset-templates__grid" }, shown.map((pattern) => /* @__PURE__ */ createElement(TemplateCard, { key: pattern.name, pattern, onChoose, onPreview: setPeek }))) : null, !shown.length && loading ? /* @__PURE__ */ createElement("p", { className: "flipset-templates__empty" }, /* @__PURE__ */ createElement(Spinner, null), __("Loading templates…", "flipset")) : null, !shown.length && !loading ? /* @__PURE__ */ createElement("p", { className: "flipset-templates__empty" }, templates.length ? __("No templates match.", "flipset") : __("No templates found.", "flipset")) : null), /* @__PURE__ */ createElement("p", { className: "flipset-templates__foot" }, /* @__PURE__ */ createElement("svg", { viewBox: "0 0 24 24", width: "14", height: "14", fill: "none", stroke: "currentColor", strokeWidth: "2", "aria-hidden": "true", focusable: "false" }, /* @__PURE__ */ createElement("circle", { cx: "12", cy: "12", r: "9" }), /* @__PURE__ */ createElement("path", { d: "M12 8v5M12 16h.01" })), __("The PDF of the selected Viewer block goes into the template you insert.", "flipset")))
    );
  }
  function useTemplatePicker({ clientId, attributes }) {
    const [open, setOpen] = useState(false);
    const choose = (blocks) => {
      const ready = attributes.file || attributes.images ? withSource(blocks, { file: attributes.file || "", images: attributes.images || "" }) : blocks;
      window.wp.data.dispatch("core/block-editor").replaceBlocks(clientId, ready);
      setOpen(false);
    };
    const label = __("Templates", "flipset");
    return {
      button: /* @__PURE__ */ createElement("button", { type: "button", className: "flipset-placeholder__option flipset-templates__open", onClick: () => setOpen(true) }, /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-icon" }, layoutIcon), /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-text" }, /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-title" }, __("Start from a template", "flipset")), /* @__PURE__ */ createElement("span", { className: "flipset-placeholder__option-sub" }, __("Ready-made page layouts", "flipset")))),
      toolbar: /* @__PURE__ */ createElement(BlockControls2, { group: "other" }, /* @__PURE__ */ createElement(ToolbarGroup3, null, /* @__PURE__ */ createElement(ToolbarButton3, { icon: "layout", label, onClick: () => setOpen(true) }, label))),
      modal: open ? /* @__PURE__ */ createElement(TemplateModal, { onClose: () => setOpen(false), onChoose: choose }) : null
    };
  }

  // src/blocks/viewer/topbar.js
  var wp2 = window.wp;
  var BODY_CLASS = "flipset-block-selected";
  var MOUNT_CLASS = "flipset-topbar";
  var TOOLBARS = [".editor-header__toolbar", ".edit-post-header__toolbar"];
  var TOOLS = ".editor-document-tools, .edit-post-header-toolbar";
  function placeTemplate(blocks) {
    const select = wp2.data.select("core/block-editor");
    const dispatch = wp2.data.dispatch("core/block-editor");
    const selected = select.getSelectedBlock();
    if (selected && "flipset/viewer" === selected.name) {
      const { file, images } = selected.attributes;
      dispatch.replaceBlocks(selected.clientId, file || images ? withSource(blocks, { file: file || "", images: images || "" }) : blocks);
      return;
    }
    const all = select.getBlocks();
    const empty = !all.length || 1 === all.length && wp2.blocks.isUnmodifiedDefaultBlock && wp2.blocks.isUnmodifiedDefaultBlock(all[0]);
    if (empty) {
      if (all.length) {
        dispatch.replaceBlocks(all[0].clientId, blocks);
      } else {
        dispatch.insertBlocks(blocks);
      }
      return;
    }
    let index;
    if (selected) {
      const top = select.getBlockHierarchyRootClientId ? select.getBlockHierarchyRootClientId(selected.clientId) : selected.clientId;
      index = select.getBlockIndex(top) + 1;
    }
    dispatch.insertBlocks(blocks, index);
  }
  function TopbarButton() {
    const [open, setOpen] = useState(false);
    return /* @__PURE__ */ createElement("span", { className: "flipset-topbar__wrap" }, /* @__PURE__ */ createElement("button", { type: "button", className: "flipset-topbar__button", onClick: () => setOpen(true), "aria-haspopup": "dialog" }, /* @__PURE__ */ createElement("span", { className: "flipset-topbar__icon" }, layoutIcon), /* @__PURE__ */ createElement("span", { className: "flipset-topbar__label" }, __("Flipset Templates", "flipset"))), open ? /* @__PURE__ */ createElement(
      TemplateModal,
      {
        onClose: () => setOpen(false),
        onChoose: (blocks) => {
          placeTemplate(blocks);
          setOpen(false);
        }
      }
    ) : null);
  }
  function findToolbar() {
    for (let i = 0; i < TOOLBARS.length; i++) {
      const found = document.querySelector(TOOLBARS[i]);
      if (found) {
        return found;
      }
    }
    return null;
  }
  var host = null;
  function toolsIn(toolbar) {
    for (let i = 0; i < toolbar.children.length; i++) {
      const child = toolbar.children[i];
      if (child !== host && child.matches(TOOLS)) {
        return child;
      }
    }
    return null;
  }
  function inPlace(toolbar) {
    if (!host || host.parentNode !== toolbar) {
      return false;
    }
    const tools = toolsIn(toolbar);
    return !tools || !!(tools.compareDocumentPosition(host) & window.Node.DOCUMENT_POSITION_FOLLOWING);
  }
  function place(toolbar) {
    const tools = toolsIn(toolbar);
    if (tools) {
      tools.after(host);
    } else {
      toolbar.appendChild(host);
    }
  }
  function mount() {
    const toolbar = findToolbar();
    if (!toolbar || inPlace(toolbar)) {
      return;
    }
    if (host && host.isConnected && host.firstChild) {
      place(toolbar);
      return;
    }
    if (host) {
      host.remove();
    }
    host = document.createElement("div");
    host.className = MOUNT_CLASS;
    place(toolbar);
    const element = /* @__PURE__ */ createElement(TopbarButton, null);
    if (wp2.element.createRoot) {
      wp2.element.createRoot(host).render(element);
    } else {
      wp2.element.render(element, host);
    }
  }
  function watchSelection() {
    let last = null;
    wp2.data.subscribe(() => {
      const editor = wp2.data.select("core/block-editor");
      const id = editor.getSelectedBlockClientId();
      const name = id ? editor.getBlockName(id) : "";
      const ours = !!name && 0 === name.indexOf("flipset/");
      if (ours !== last) {
        last = ours;
        document.body.classList.toggle(BODY_CLASS, ours);
      }
    });
  }
  function start() {
    if (!wp2 || !wp2.data || !wp2.data.select("core/block-editor")) {
      return;
    }
    watchSelection();
    if (!wp2.data.select("core/editor")) {
      return;
    }
    let queued = false;
    const check = () => {
      queued = false;
      mount();
    };
    new window.MutationObserver(() => {
      if (!queued) {
        queued = true;
        window.requestAnimationFrame(check);
      }
    }).observe(document.body, { childList: true, subtree: true });
    mount();
  }
  if ("loading" === document.readyState) {
    document.addEventListener("DOMContentLoaded", start);
  } else {
    start();
  }

  // src/blocks/viewer/index.js
  var { useBlockProps, MediaPlaceholder, BlockIcon, PlainText } = blockEditor;
  function PreviewPicture({ attributes }) {
    if (attributes.lightbox) {
      return /* @__PURE__ */ createElement("div", { className: "flipset-inserter-picture is-lightbox", "aria-hidden": "true" }, /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__button" }, lightboxIcon.src || lightboxIcon, __("Read the PDF", "flipset")), /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__badge" }, "PDF"));
    }
    if ("flip" === attributes.view) {
      return /* @__PURE__ */ createElement("div", { className: "flipset-inserter-picture", "aria-hidden": "true" }, /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__page" }), /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__page is-tinted" }), /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__badge" }, "PDF"));
    }
    return /* @__PURE__ */ createElement("div", { className: "flipset-inserter-picture is-viewer", "aria-hidden": "true" }, /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__frame" }, /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__bar" }, /* @__PURE__ */ createElement("i", null), /* @__PURE__ */ createElement("i", null), /* @__PURE__ */ createElement("i", null)), /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__stage" }, /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__page is-single" }))), /* @__PURE__ */ createElement("span", { className: "flipset-inserter-picture__badge" }, "PDF"));
  }
  function notifyError(message) {
    const notices = window.wp.data.dispatch("core/notices");
    if (notices && notices.createErrorNotice) {
      notices.createErrorNotice(message, { type: "snackbar" });
    }
  }
  function placeholderTitle(attributes) {
    if (attributes.lightbox) {
      return __("Flipset Lightbox Button", "flipset");
    }
    return "flip" === attributes.view ? __("Flipset Flipbook", "flipset") : __("Flipset Viewer", "flipset");
  }
  function placeholderIcon(attributes) {
    if (attributes.lightbox) {
      return lightboxIcon;
    }
    return "flip" === attributes.view ? flipbookIcon : viewerIcon;
  }
  function Edit(props) {
    const { attributes, setAttributes, isSelected } = props;
    const blockProps = useBlockProps();
    const [total, setTotal] = useState(0);
    const previewMode = useSelect((select) => {
      const settings = select("core/block-editor").getSettings();
      return !!(settings && settings.__unstableIsPreviewMode);
    }, []);
    const embedId = parseInt(attributes.id, 10) || 0;
    const templates = useTemplatePicker({ clientId: props.clientId, attributes });
    const images = useImagePages(attributes.images);
    const hasImages = !!attributes.images;
    if (props.isPreview || previewMode) {
      return /* @__PURE__ */ createElement("div", __spreadValues({}, blockProps), /* @__PURE__ */ createElement(PreviewPicture, { attributes }));
    }
    const onPick = (media) => {
      if (media && media.url) {
        setAttributes({ file: media.url, page: 1 });
      }
    };
    let canvas;
    if (embedId > 0 && !attributes.file && !hasImages) {
      canvas = /* @__PURE__ */ createElement("div", { className: "flipset-block-saved" }, /* @__PURE__ */ createElement("span", { className: "dashicons dashicons-media-document", "aria-hidden": "true" }), /* @__PURE__ */ createElement("p", { className: "flipset-block-saved__title" }, sprintf(
        /* translators: %d: saved embed ID number. */
        __("Saved embed #%d", "flipset"),
        embedId
      )), /* @__PURE__ */ createElement("p", { className: "flipset-block-saved__text" }, __("Set up in Flipset → Embed a PDF. Visitors will see the full viewer.", "flipset")));
    } else if (!attributes.file && !hasImages) {
      canvas = /* @__PURE__ */ createElement(
        MediaPlaceholder,
        {
          className: "flipset-placeholder",
          icon: /* @__PURE__ */ createElement(BlockIcon, { icon: placeholderIcon(attributes) }),
          labels: {
            title: placeholderTitle(attributes),
            instructions: __("Drop a PDF here, upload one, pick one from the Media Library, or paste its link.", "flipset")
          },
          accept: "application/pdf",
          allowedTypes: ["application/pdf"],
          onSelect: onPick,
          onSelectURL: (url) => setAttributes({ file: url, page: 1 }),
          onError: notifyError
        },
        /* @__PURE__ */ createElement("div", { className: "flipset-placeholder__more" }, /* @__PURE__ */ createElement("p", { className: "flipset-placeholder__or", "aria-hidden": "true" }, __("or", "flipset")), /* @__PURE__ */ createElement("div", { className: "flipset-placeholder__options" }, /* @__PURE__ */ createElement(ImagesButton, { setAttributes }), templates.button))
      );
    } else {
      const showTitle = !!attributes.title || isSelected;
      const titleSlot = showTitle ? /* @__PURE__ */ createElement(
        PlainText,
        {
          className: "flipset-bp-title flipset-bp-editable",
          value: attributes.title || "",
          onChange: (value) => setAttributes({ title: value }),
          placeholder: __("Add a title (optional)", "flipset"),
          "aria-label": __("Title above the PDF", "flipset"),
          rows: 1
        }
      ) : null;
      let labelSlot = null;
      if (attributes.lightbox) {
        labelSlot = /* @__PURE__ */ createElement("span", { className: "link" === attributes.lightbox ? "flipset-bp-link" : "flipset-bp-button" }, /* @__PURE__ */ createElement(
          PlainText,
          {
            className: "flipset-bp-editable",
            value: attributes.label || "",
            onChange: (value) => setAttributes({ label: value }),
            placeholder: "link" === attributes.lightbox ? attributes.title || __("Link text", "flipset") : __("Open document", "flipset"),
            "aria-label": __("Button or link text", "flipset"),
            rows: 1
          }
        ));
      }
      canvas = /* @__PURE__ */ createElement(ViewerPreview, { attributes, images, onLoad: setTotal, titleSlot, labelSlot });
    }
    return /* @__PURE__ */ createElement("div", __spreadValues({}, blockProps), /* @__PURE__ */ createElement(Inspector, { attributes, setAttributes, total }), /* @__PURE__ */ createElement(Toolbar, { attributes, setAttributes, total }), templates.toolbar, canvas, templates.modal);
  }
  registerBlockType("flipset/viewer", {
    icon: viewerIcon,
    edit: Edit,
    // One click from the core File block: the PDF it points at becomes a Flipset viewer.
    transforms: {
      from: [
        {
          type: "block",
          blocks: ["core/file"],
          isMatch: isPdfFile,
          transform: (attributes) => createBlock("flipset/viewer", {
            file: attributes.href,
            title: captionFrom(attributes),
            download: false !== attributes.showDownloadButton
          })
        }
      ]
    },
    // Three starting points in the inserter and the block switcher.
    // Their icons are plain elements: the sidebar of WordPress 6.0 passes a variation's
    // icon straight to a button, and an icon with colours ({ src, foreground }) breaks
    // the whole editor there. The drawings bring their own colours.
    variations: [
      {
        name: "viewer",
        title: __("Flipset Viewer", "flipset"),
        description: __("A PDF in the page, one page at a time.", "flipset"),
        icon: viewerIcon.src,
        isDefault: true,
        attributes: {},
        example: { attributes: {}, viewportWidth: 600 },
        scope: ["inserter", "block", "transform"],
        isActive: (blockAttributes) => !blockAttributes.lightbox && "flip" !== blockAttributes.view
      },
      {
        name: "flipbook",
        title: __("Flipset Flipbook", "flipset"),
        description: __("A PDF as a 3D book that turns its pages.", "flipset"),
        icon: flipbookIcon.src,
        keywords: ["book", "3d", "flip"],
        attributes: { view: "flip" },
        example: { attributes: { view: "flip" }, viewportWidth: 600 },
        scope: ["inserter", "block", "transform"],
        isActive: (blockAttributes) => !blockAttributes.lightbox && "flip" === blockAttributes.view
      },
      {
        name: "lightbox-button",
        title: __("Flipset Lightbox Button", "flipset"),
        description: __("A button that opens the PDF in a pop-up.", "flipset"),
        icon: lightboxIcon.src,
        keywords: ["popup", "modal", "button"],
        attributes: { lightbox: "button" },
        example: { attributes: { lightbox: "button" }, viewportWidth: 600 },
        scope: ["inserter", "block", "transform"],
        isActive: (blockAttributes) => "button" === blockAttributes.lightbox
      }
    ],
    save: () => null
  });
})();
