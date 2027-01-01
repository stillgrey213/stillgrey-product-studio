(() => {
  "use strict";

  const config = window.SGPS_FRONTEND;
  if (!config) return;

  const panel = document.querySelector("[data-sgps-fe-panel]");
  const overlay = document.querySelector("[data-sgps-fe-overlay]");
  const body = document.querySelector("[data-sgps-fe-body]");
  const status = document.querySelector("[data-sgps-fe-status]");
  const saveButton = document.querySelector("[data-sgps-fe-save]");
  const state = {
    product: null,
    categories: [],
    tags: [],
    shippingClasses: [],
    loaded: false,
  };
  let lastFocus = null;

  const escapeHtml = (value) =>
    String(value ?? "")
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#039;");

  const plainText = (value) => {
    const parsed = new DOMParser().parseFromString(
      String(value ?? "")
        .replace(/<\s*br\s*\/?\s*>/gi, "\n")
        .replace(/<\/\s*(p|div|h[1-6])\s*>/gi, "\n\n")
        .replace(/<\/\s*li\s*>/gi, "\n"),
      "text/html",
    );
    return (parsed.body.textContent || "")
      .replace(/[ \t]+\n/g, "\n")
      .replace(/\n{3,}/g, "\n\n")
      .trim();
  };

  const cleanRichText = (value) => {
    const parsed = new DOMParser().parseFromString(
      String(value ?? ""),
      "text/html",
    );
    const allowed = new Set([
      "P",
      "BR",
      "STRONG",
      "B",
      "EM",
      "I",
      "UL",
      "OL",
      "LI",
      "H2",
      "H3",
      "H4",
    ]);
    Array.from(parsed.body.querySelectorAll("*"))
      .reverse()
      .forEach((element) => {
        if (!allowed.has(element.tagName)) {
          element.replaceWith(...element.childNodes);
          return;
        }
        Array.from(element.attributes).forEach((attribute) =>
          element.removeAttribute(attribute.name),
        );
      });
    return parsed.body.innerHTML;
  };

  const field = (label, name, value = "", type = "text", attrs = "") => `
    <label class="sgps-fe-field">
      <span>${escapeHtml(label)}</span>
      <input type="${type}" name="${escapeHtml(name)}" value="${escapeHtml(value)}" ${attrs}>
    </label>`;

  const select = (label, name, value, options) => `
    <label class="sgps-fe-field">
      <span>${escapeHtml(label)}</span>
      <select name="${escapeHtml(name)}">
        ${options.map(([key, text]) => `<option value="${escapeHtml(key)}" ${String(key) === String(value) ? "selected" : ""}>${escapeHtml(text)}</option>`).join("")}
      </select>
    </label>`;

  const checkbox = (label, name, checked) => `
    <label class="sgps-fe-check">
      <input type="checkbox" name="${escapeHtml(name)}" ${checked ? "checked" : ""}>
      <span>${escapeHtml(label)}</span>
    </label>`;

  async function api(action, payload) {
    const request = new URLSearchParams({
      action: `sgps_${action}`,
      nonce: config.nonce,
      payload: JSON.stringify(payload || {}),
    });
    const response = await fetch(config.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8",
      },
      body: request.toString(),
    });
    const json = await response.json();
    if (!response.ok || !json.success) {
      throw new Error(json?.data?.message || config.strings.error);
    }
    return json.data;
  }

  function openEditor(event) {
    event?.preventDefault();
    lastFocus = document.activeElement;
    panel.hidden = false;
    overlay.hidden = false;
    document.documentElement.classList.add("sgps-fe-open");
    if (!state.loaded) loadEditor();
    setTimeout(
      () => panel.querySelector("button, input, textarea, select")?.focus(),
      0,
    );
  }

  function closeEditor() {
    panel.hidden = true;
    overlay.hidden = true;
    document.documentElement.classList.remove("sgps-fe-open");
    lastFocus?.focus?.();
  }

  async function loadEditor() {
    body.innerHTML = `<div class="sgps-fe-loading"><span class="sgps-fe-spinner"></span>${escapeHtml(config.strings.loading)}</div>`;
    try {
      const result = await api("frontend_bootstrap", { id: config.productId });
      state.product = normaliseProduct(result.product);
      state.categories = result.categories || [];
      state.tags = result.tags || [];
      state.shippingClasses = result.shipping_classes || [];
      state.loaded = true;
      render();
    } catch (error) {
      body.innerHTML = `<div class="sgps-fe-notice sgps-fe-notice--error">${escapeHtml(error.message)}</div>`;
    }
  }

  function normaliseProduct(product) {
    return {
      ...product,
      category_ids: (product.category_ids || []).map(Number),
      tag_ids: (product.tag_ids || []).map(Number),
      new_tag_names: (product.new_tag_names || []).map(String),
      gallery: product.gallery || [],
      gallery_image_ids:
        product.gallery_image_ids ||
        (product.gallery || []).map((image) => image.id),
      attributes: product.attributes || [],
      variations: (product.variations || []).map((variation) => ({
        ...variation,
        delete: false,
        image_id: Number(variation.image_id || 0),
      })),
    };
  }

  function render() {
    const product = state.product;
    const waterInputs = Object.entries(
      config.waterFields || {
        _ab_ph_min: { label: "pH min", max: 14 },
        _ab_ph_max: { label: "pH max", max: 14 },
        _ab_temp_min: { label: "Temperature min (°C)", max: 40 },
        _ab_temp_max: { label: "Temperature max (°C)", max: 40 },
        _ab_size_max: { label: "Max adult size (cm)", max: 200 },
      },
    )
      .filter(([key]) => Object.prototype.hasOwnProperty.call(product, key))
      .map(([key, definition]) =>
        field(
          definition.label,
          key,
          product[key],
          "number",
          `step="any" min="0" max="${Number(definition.max)}"`,
        ),
      );
    const isVariable = product.type === "variable";
    body.innerHTML = `
      <form class="sgps-fe-form" data-sgps-fe-form>
        <section class="sgps-fe-section">
          <div class="sgps-fe-section__heading"><div><span class="sgps-fe-pill">${escapeHtml(product.type)}</span><h3>Product details</h3></div></div>
          <div class="sgps-fe-grid sgps-fe-grid--2">
            ${field("Product name", "name", product.name)}
            ${field("SKU", "sku", product.sku)}
          </div>
          <label class="sgps-fe-field"><span>Short description</span><textarea name="short_description" rows="3">${escapeHtml(plainText(product.short_description))}</textarea></label>
          <label class="sgps-fe-field">
            <span>Description</span>
            <div class="sgps-fe-rich-text" contenteditable="true" role="textbox" aria-multiline="true" data-description-editor>${cleanRichText(product.description)}</div>
          </label>
          <div class="sgps-fe-featured-row">${checkbox("Featured product", "featured", product.featured)}</div>
        </section>

        ${mediaSection()}
        ${organisationSection()}
        ${isVariable ? variationSection() : simpleSection()}

        ${
          waterInputs.length
            ? `<section class="sgps-fe-section">
          <div class="sgps-fe-section__heading"><h3>${escapeHtml(config.strings.waterParameters || "Water parameters & size")}</h3></div>
          <p>${escapeHtml(config.strings.waterHelp || "Leave empty to hide. Uses the existing pH and temperature custom meta fields.")}</p>
          <div class="sgps-fe-grid sgps-fe-grid--2">
            ${waterInputs.join("")}
          </div>
        </section>`
            : ""
        }

        <section class="sgps-fe-section">
          <div class="sgps-fe-section__heading"><h3>Shipping</h3></div>
          ${select(
            config.strings.shippingClass,
            "shipping_class_id",
            product.shipping_class_id || 0,
            [
              [0, config.strings.noShippingClass],
              ...state.shippingClasses.map((shippingClass) => [
                shippingClass.id,
                shippingClass.name,
              ]),
            ],
          )}
          ${Object.entries(config.productOptions || {})
            .map(([key, option]) =>
              checkbox(
                option.label,
                `product_option_${key}`,
                product.product_options?.[key],
              ),
            )
            .join("")}
          <div class="sgps-fe-grid sgps-fe-grid--4">
            ${field(`Weight (${config.weightUnit})`, "weight", product.weight, "number", 'step="any" min="0"')}
            ${field(`Length (${config.dimensionUnit})`, "length", product.length, "number", 'step="any" min="0"')}
            ${field(`Width (${config.dimensionUnit})`, "width", product.width, "number", 'step="any" min="0"')}
            ${field(`Height (${config.dimensionUnit})`, "height", product.height, "number", 'step="any" min="0"')}
          </div>
        </section>
      </form>`;
    bindRenderedActions();
  }

  function mediaSection() {
    const product = state.product;
    const galleryItems = (product.gallery || [])
      .map(
        (image, index) => `
          <div class="sgps-fe-gallery__item">
            <img src="${escapeHtml(image.url)}" alt="">
            <button type="button" data-action="remove-gallery-image" data-index="${index}" aria-label="Remove gallery image">
              <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
            </button>
          </div>`,
      )
      .join("");
    const mainImage = product.image
      ? `<img src="${escapeHtml(product.image)}" alt="">`
      : `<span class="dashicons dashicons-format-image" aria-hidden="true"></span>`;
    return `
      <section class="sgps-fe-section">
        <div class="sgps-fe-section__heading"><div><h3>Media</h3><p>Main product photo and gallery.</p></div></div>
        <div class="sgps-fe-media-layout">
          <div class="sgps-fe-main-media">
            <button type="button" class="sgps-fe-media-tile" data-action="choose-main-image">${mainImage}<span>Choose main image</span></button>
            ${product.image ? '<button type="button" class="sgps-fe-link-danger" data-action="remove-main-image">Remove main image</button>' : ""}
          </div>
          <div class="sgps-fe-gallery">
            ${galleryItems}
            <button type="button" class="sgps-fe-gallery__add" data-action="choose-gallery">
              <span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>
              <span>Add gallery photos</span>
            </button>
          </div>
        </div>
      </section>`;
  }

  function organisationSection() {
    const categoryIds = state.product.category_ids || [];
    const tagIds = state.product.tag_ids || [];
    const categoryLabel = (category) => category.path || category.name;
    const categoryOptions = state.categories
      .map(
        (category) =>
          `<option value="${Number(category.id)}">${escapeHtml(categoryLabel(category))}</option>`,
      )
      .join("");
    const categories = state.categories
      .map(
        (category) => `
          <label class="sgps-fe-choice">
            <input type="checkbox" name="category_ids" value="${Number(category.id)}" ${categoryIds.includes(Number(category.id)) ? "checked" : ""}>
            <span>${escapeHtml(categoryLabel(category))}</span>
          </label>`,
      )
      .join("");
    const tags = state.tags
      .map(
        (tag) => `
          <label class="sgps-fe-choice" data-tag-name="${escapeHtml(tag.name.toLowerCase())}">
            <input type="checkbox" name="tag_ids" value="${Number(tag.id)}" ${tagIds.includes(Number(tag.id)) ? "checked" : ""}>
            <span>${escapeHtml(tag.name)}</span>
          </label>`,
      )
      .join("");
    const categoryCreator = config.canManageTerms
      ? `<div class="sgps-fe-inline-create">
          <input type="text" data-new-category placeholder="New category name">
          <select data-new-category-parent aria-label="Parent category">
            <option value="">No parent</option>
            ${categoryOptions}
          </select>
          <button type="button" class="sgps-fe-button sgps-fe-button--small" data-action="create-category">Add category</button>
        </div>`
      : "";
    const newTags = config.canManageTerms
      ? `<input type="text" name="new_tag_names" value="${escapeHtml((state.product.new_tag_names || []).join(", "))}" placeholder="New tags separated by commas">`
      : "";
    return `
      <section class="sgps-fe-section">
        <div class="sgps-fe-section__heading"><div><h3>Categories & tags</h3><p>Help customers find this product.</p></div></div>
        <div class="sgps-fe-field">
          <span>Categories</span>
          <div class="sgps-fe-choice-grid" data-category-list>
            ${categories}
          </div>
          ${categoryCreator}
        </div>
        <div class="sgps-fe-field">
          <span>Product tags</span>
          <input type="search" data-tag-search placeholder="Search existing tags…" aria-label="Search product tags">
          <div class="sgps-fe-choice-grid" data-tag-list>
            ${tags}
          </div>
          ${newTags}
        </div>
      </section>`;
  }

  function simpleSection() {
    const product = state.product;
    return `
      <section class="sgps-fe-section">
        <div class="sgps-fe-section__heading"><h3>Price & inventory</h3></div>
        <div class="sgps-fe-grid sgps-fe-grid--2">
          ${field(`Regular price (${config.currency})`, "regular_price", product.regular_price, "number", 'step="0.01" min="0"')}
          ${field(`Sale price (${config.currency})`, "sale_price", product.sale_price, "number", 'step="0.01" min="0"')}
        </div>
        <div class="sgps-fe-grid sgps-fe-grid--3">
          <div class="sgps-fe-field sgps-fe-field--check">${checkbox("Manage stock", "manage_stock", product.manage_stock)}</div>
          ${field("Stock quantity", "stock_quantity", product.stock_quantity ?? "", "number", 'step="1" min="0"')}
          ${select("Stock status", "stock_status", product.stock_status, [
            ["instock", "In stock"],
            ["outofstock", "Out of stock"],
          ])}
        </div>
      </section>`;
  }

  function variationSection() {
    const variations = state.product.variations || [];
    const variationCount = `${variations.length} variation${variations.length === 1 ? "" : "s"}`;
    return `
      <section class="sgps-fe-section">
        <div class="sgps-fe-section__heading">
          <div><h3>Variations</h3><p>${variationCount}</p></div>
          <button type="button" class="sgps-fe-button sgps-fe-button--small" data-action="add-variation">+ Add variation</button>
        </div>
        <div class="sgps-fe-variations">
          ${variations.map((variation, index) => variationCard(variation, index)).join("")}
        </div>
      </section>`;
  }

  function variationAttributeValue(variation, attribute) {
    return (
      variation.attributes?.[attribute.name] ??
      variation.attributes?.[attribute.slug] ??
      variation.attributes?.[`pa_${attribute.slug}`] ??
      ""
    );
  }

  function variationCard(variation, index) {
    const image = variation.image
      ? `<img src="${escapeHtml(variation.image)}" alt="">`
      : `<span class="dashicons dashicons-format-image" aria-hidden="true"></span>`;
    const attributeFields = state.product.attributes
      .map((attribute) =>
        select(
          attribute.name,
          `attribute_${index}_${attribute.slug}`,
          variationAttributeValue(variation, attribute),
          [
            ["", "Any option"],
            ...(attribute.values || []).map((option) => [option, option]),
          ],
        ),
      )
      .join("");
    return `
      <article class="sgps-fe-variation ${variation.delete ? "is-deleted" : ""}" data-variation data-index="${index}" data-deleted="${variation.delete ? "1" : "0"}">
        <header class="sgps-fe-variation__header">
          <button type="button" class="sgps-fe-variation__image" data-action="choose-variation-image" data-index="${index}" aria-label="Choose variation image">${image}</button>
          <strong>${variation.id ? `#${Number(variation.id)}` : "New variation"}</strong>
          <button type="button" class="sgps-fe-link-danger" data-action="toggle-delete-variation" data-index="${index}">${variation.delete ? "Undo" : "Delete"}</button>
        </header>
        <div class="sgps-fe-grid sgps-fe-grid--attributes">
          ${attributeFields}
        </div>
        <div class="sgps-fe-grid sgps-fe-grid--3">
          ${field("SKU", `variation_sku_${index}`, variation.sku)}
          ${field(`Regular (${config.currency})`, `variation_regular_${index}`, variation.regular_price, "number", 'step="0.01" min="0"')}
          ${field(`Sale (${config.currency})`, `variation_sale_${index}`, variation.sale_price, "number", 'step="0.01" min="0"')}
        </div>
        <div class="sgps-fe-grid sgps-fe-grid--3">
          <div class="sgps-fe-field sgps-fe-field--check">${checkbox("Manage stock", `variation_manage_stock_${index}`, variation.manage_stock)}</div>
          ${field("Quantity", `variation_quantity_${index}`, variation.stock_quantity ?? "", "number", 'step="1" min="0"')}
          ${select(
            "Stock status",
            `variation_stock_${index}`,
            variation.stock_status,
            [
              ["instock", "In stock"],
              ["outofstock", "Out of stock"],
            ],
          )}
        </div>
      </article>`;
  }

  function bindRenderedActions() {
    body.querySelectorAll("[data-action]").forEach((button) => {
      button.addEventListener("click", handleAction);
    });
    body
      .querySelector("[data-tag-search]")
      ?.addEventListener("input", (event) => {
        const query = event.target.value.trim().toLowerCase();
        body.querySelectorAll("[data-tag-name]").forEach((tag) => {
          tag.hidden = query && !tag.dataset.tagName.includes(query);
        });
      });
  }

  function syncDraft() {
    if (!state.product || !body.querySelector("[data-sgps-fe-form]")) return;
    state.product = collectProduct(true);
  }

  async function handleAction(event) {
    const button = event.currentTarget;
    const action = button.dataset.action;
    if (action === "choose-main-image") chooseMedia("main");
    if (action === "choose-gallery") chooseMedia("gallery");
    if (action === "remove-main-image") {
      syncDraft();
      state.product.image_id = 0;
      state.product.image = "";
      render();
    }
    if (action === "remove-gallery-image") {
      syncDraft();
      state.product.gallery.splice(Number(button.dataset.index), 1);
      state.product.gallery_image_ids = state.product.gallery.map(
        (image) => image.id,
      );
      render();
    }
    if (action === "create-category") await createCategory();
    if (action === "add-variation") addVariation();
    if (action === "toggle-delete-variation") {
      syncDraft();
      const variation = state.product.variations[Number(button.dataset.index)];
      variation.delete = !variation.delete;
      render();
    }
    if (action === "choose-variation-image") {
      chooseMedia("variation", Number(button.dataset.index));
    }
  }

  function chooseMedia(mode, variationIndex = null) {
    if (!window.wp?.media) {
      setStatus("The WordPress media library could not be opened.", "error");
      return;
    }
    syncDraft();
    const gallery = mode === "gallery";
    const frame = window.wp.media({
      title:
        mode === "variation"
          ? config.strings.variationMediaTitle
          : gallery
            ? config.strings.galleryTitle
            : config.strings.mediaTitle,
      button: {
        text: gallery
          ? config.strings.galleryButton
          : config.strings.mediaButton,
      },
      library: { type: "image" },
      multiple: gallery,
    });
    frame.on("select", () => {
      const selected = frame.state().get("selection").toJSON();
      if (gallery) {
        const existing = new Set(
          state.product.gallery.map((image) => Number(image.id)),
        );
        selected.forEach((attachment) => {
          if (existing.has(Number(attachment.id))) return;
          state.product.gallery.push({
            id: Number(attachment.id),
            url: attachment.sizes?.thumbnail?.url || attachment.url,
          });
        });
        state.product.gallery_image_ids = state.product.gallery.map(
          (image) => image.id,
        );
      } else if (selected[0]) {
        const attachment = selected[0];
        const url = attachment.sizes?.thumbnail?.url || attachment.url;
        if (mode === "variation") {
          const variation = state.product.variations[variationIndex];
          if (variation) {
            variation.image_id = Number(attachment.id);
            variation.image = url;
          }
        } else {
          state.product.image_id = Number(attachment.id);
          state.product.image = attachment.sizes?.large?.url || attachment.url;
        }
      }
      render();
    });
    frame.open();
  }

  async function createCategory() {
    const input = body.querySelector("[data-new-category]");
    const parentSelect = body.querySelector("[data-new-category-parent]");
    const name = input?.value.trim();
    const parent = Number(parentSelect?.value || 0);
    if (!name) return;
    try {
      const result = await api("create_category", { name, parent });
      syncDraft();
      if (
        !state.categories.some(
          (category) => Number(category.id) === Number(result.category.id),
        )
      ) {
        state.categories.push(result.category);
        state.categories.sort((a, b) => a.name.localeCompare(b.name));
      }
      state.product.category_ids = Array.from(
        new Set([...state.product.category_ids, Number(result.category.id)]),
      );
      render();
      setStatus(result.message || "Category added.", "success");
    } catch (error) {
      setStatus(error.message, "error");
    }
  }

  function addVariation() {
    syncDraft();
    state.product.variations.push({
      id: 0,
      attributes: {},
      image_id: 0,
      image: "",
      sku: "",
      regular_price: "",
      sale_price: "",
      manage_stock: true,
      stock_quantity: 0,
      stock_status: "instock",
      tier_prices: [],
      tier_pricing_type: "fixed",
      delete: false,
    });
    render();
    body.querySelector("[data-variation]:last-child")?.scrollIntoView({
      behavior: "smooth",
      block: "center",
    });
  }

  const value = (form, name) => form.elements[name]?.value?.trim() || "";
  const checked = (form, name) => Boolean(form.elements[name]?.checked);

  function collectProduct(includeDeleted = false) {
    const form = body.querySelector("[data-sgps-fe-form]");
    const newTags = value(form, "new_tag_names")
      .split(",")
      .map((tag) => tag.trim())
      .filter(Boolean);
    const product = {
      ...state.product,
      id: Number(state.product.id),
      name: value(form, "name"),
      sku: value(form, "sku"),
      description: cleanRichText(
        body.querySelector("[data-description-editor]")?.innerHTML || "",
      ),
      short_description: value(form, "short_description"),
      featured: checked(form, "featured"),
      regular_price: value(form, "regular_price"),
      sale_price: value(form, "sale_price"),
      manage_stock: checked(form, "manage_stock"),
      stock_quantity: Number(value(form, "stock_quantity") || 0),
      stock_status:
        value(form, "stock_status") || state.product.stock_status || "instock",
      weight: value(form, "weight"),
      length: value(form, "length"),
      width: value(form, "width"),
      height: value(form, "height"),
      shipping_class_id: Number(value(form, "shipping_class_id") || 0),
      product_options: Object.fromEntries(
        Object.keys(config.productOptions || {}).map((key) => [
          key,
          checked(form, `product_option_${key}`),
        ]),
      ),
      ...Object.fromEntries(
        [
          "_ab_ph_min",
          "_ab_ph_max",
          "_ab_temp_min",
          "_ab_temp_max",
          "_ab_size_max",
        ]
          .filter((key) => form.elements.namedItem(key))
          .map((key) => [key, value(form, key)]),
      ),
      category_ids: Array.from(
        form.querySelectorAll('[name="category_ids"]:checked'),
      ).map((input) => Number(input.value)),
      tag_ids: Array.from(
        form.querySelectorAll('[name="tag_ids"]:checked'),
      ).map((input) => Number(input.value)),
      new_tag_names: newTags,
      gallery_image_ids: (state.product.gallery || []).map((image) =>
        Number(image.id),
      ),
      variations: [],
    };
    body.querySelectorAll("[data-variation]").forEach((card, index) => {
      const existing = state.product.variations[index] || {};
      const attributes = {};
      state.product.attributes.forEach((attribute) => {
        attributes[attribute.name] = value(
          form,
          `attribute_${index}_${attribute.slug}`,
        );
      });
      const variation = {
        ...existing,
        attributes,
        sku: value(form, `variation_sku_${index}`),
        regular_price: value(form, `variation_regular_${index}`),
        sale_price: value(form, `variation_sale_${index}`),
        manage_stock: checked(form, `variation_manage_stock_${index}`),
        stock_quantity: Number(value(form, `variation_quantity_${index}`) || 0),
        stock_status: value(form, `variation_stock_${index}`) || "instock",
        delete: card.dataset.deleted === "1",
      };
      if (includeDeleted || !variation.delete)
        product.variations.push(variation);
    });
    return product;
  }

  function setStatus(message, type = "") {
    status.textContent = message || "";
    status.className = `sgps-fe-status${type ? ` is-${type}` : ""}`;
  }

  async function save() {
    const draft = collectProduct(true);
    const deletions = draft.variations.filter(
      (variation) => variation.delete,
    ).length;
    if (deletions && !window.confirm(config.strings.confirmDelete)) return;
    const payload = {
      ...draft,
      variations: draft.variations.filter((variation) => !variation.delete),
    };
    saveButton.disabled = true;
    saveButton.textContent = config.strings.saving;
    setStatus("");
    try {
      const result = await api("save_product", payload);
      state.product = normaliseProduct(result.product);
      state.tags = result.tags || state.tags;
      render();
      setStatus(result.message || config.strings.saved, "success");
    } catch (error) {
      setStatus(error.message, "error");
    } finally {
      saveButton.disabled = false;
      saveButton.textContent = config.strings.save;
    }
  }

  document
    .querySelector("#wp-admin-bar-sgps-frontend-trigger a")
    ?.addEventListener("click", openEditor);
  document
    .querySelector("[data-sgps-fe-open]")
    ?.addEventListener("click", openEditor);
  document
    .querySelectorAll("[data-sgps-fe-close]")
    .forEach((button) => button.addEventListener("click", closeEditor));
  overlay?.addEventListener("click", closeEditor);
  saveButton?.addEventListener("click", save);
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !panel.hidden) closeEditor();
  });
})();
