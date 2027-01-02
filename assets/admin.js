(function () {
  "use strict";

  const config = window.SGPS || {};
  const app = document.querySelector("#sgps-app");
  if (!app) return;
  const __ = window.wp?.i18n?.__ || ((text) => text);
  const _n =
    window.wp?.i18n?._n ||
    ((single, plural, number) => (Number(number) === 1 ? single : plural));
  const sprintf =
    window.wp?.i18n?.sprintf ||
    ((format, ...values) => {
      let nextValue = 0;
      return format.replace(/%(?:(\d+)\$)?[sd]/g, (match, position) =>
        String(values[position ? Number(position) - 1 : nextValue++] ?? ""),
      );
    });
  const normaliseBrowserLocale = (value) => {
    const parts = String(value || "")
      .replace(/_/g, "-")
      .split("-")
      .filter(Boolean);
    while (parts.length) {
      const candidate = parts.join("-");
      try {
        new Intl.NumberFormat(candidate);
        return candidate;
      } catch (error) {
        parts.pop();
      }
    }
    return undefined;
  };
  const browserLocale = normaliseBrowserLocale(config.locale);

  const $ = (selector, root = app) => root.querySelector(selector);
  const $$ = (selector, root = app) =>
    Array.from(root.querySelectorAll(selector));
  const escapeHtml = (value) =>
    String(value ?? "").replace(
      /[&<>"]/g,
      (char) =>
        ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;" })[char],
    );
  const stripHtml = (value) => {
    const node = document.createElement("div");
    node.innerHTML = String(value ?? "");
    return (node.textContent || "").trim();
  };
  const cleanEditorHtml = (value) => {
    let source = String(value ?? "");
    if (
      /&lt;\/?(?:p|div|span|strong|b|em|i|ul|ol|li|h[2-4]|br)\b/i.test(source)
    ) {
      const decoder = document.createElement("textarea");
      decoder.innerHTML = source;
      source = decoder.value;
    }

    const template = document.createElement("template");
    template.innerHTML = source;
    template.content
      .querySelectorAll(
        "script, style, iframe, object, embed, form, input, button",
      )
      .forEach((element) => element.remove());
    const allowedTags = new Set([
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
      "A",
      "SPAN",
      "DIV",
      "BLOCKQUOTE",
      "TABLE",
      "THEAD",
      "TBODY",
      "TR",
      "TH",
      "TD",
      "IMG",
    ]);
    template.content.querySelectorAll("*").forEach((element) => {
      if (!allowedTags.has(element.tagName)) {
        element.replaceWith(...element.childNodes);
        return;
      }

      Array.from(element.attributes).forEach((attribute) => {
        const name = attribute.name.toLowerCase();
        const allowedForLink =
          element.tagName === "A" && ["href", "target", "rel"].includes(name);
        const allowedForImage =
          element.tagName === "IMG" &&
          ["src", "alt", "width", "height"].includes(name);
        if (!allowedForLink && !allowedForImage)
          element.removeAttribute(attribute.name);
      });

      if (
        element.tagName === "A" &&
        element.hasAttribute("href") &&
        !/^(https?:|mailto:|tel:|#|\/)/i.test(element.getAttribute("href"))
      )
        element.removeAttribute("href");
      if (
        element.tagName === "IMG" &&
        element.hasAttribute("src") &&
        !/^(https?:|\/)/i.test(element.getAttribute("src"))
      )
        element.removeAttribute("src");
      if (
        element.tagName === "A" &&
        element.getAttribute("target") === "_blank"
      )
        element.setAttribute("rel", "noopener noreferrer");
    });
    return template.innerHTML;
  };
  const slug = (value) =>
    String(value ?? "")
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-|-$/g, "");
  const money = (value) =>
    `${config.currency || "£"}${Number(value || 0).toFixed(2)}`;
  const debounce = (callback, delay = 260) => {
    let timer;
    return (...args) => {
      clearTimeout(timer);
      timer = setTimeout(() => callback(...args), delay);
    };
  };

  const state = {
    view: "products",
    products: [],
    categories: [],
    tags: [],
    shippingClasses: [],
    templates: [],
    counts: {},
    page: 1,
    pages: 1,
    status: "all",
    category: "",
    search: "",
    current: null,
    dirty: false,
    saving: false,
  };

  const previewData = {
    tags: [
      { id: 301, name: "New arrival", slug: "new-arrival" },
      { id: 302, name: "Seasonal", slug: "seasonal" },
    ],
    shipping_classes: [
      { id: 201, name: "Standard", slug: "standard" },
      { id: 202, name: "Bulky", slug: "bulky" },
    ],
    categories: [
      { id: 1, name: "Clothing", parent: 0, count: 1, path: "Clothing" },
      { id: 2, name: "Accessories", parent: 0, count: 1, path: "Accessories" },
      {
        id: 3,
        name: "Home & Garden",
        parent: 0,
        count: 1,
        path: "Home & Garden",
      },
      { id: 4, name: "Featured", parent: 0, count: 1, path: "Featured" },
    ],
    templates: [
      {
        id: "simple-product",
        name: "Simple product",
        description: "Start with one price and one stock value.",
        type: "simple",
        attributes: [],
      },
      {
        id: "size-options",
        name: "Size options",
        description: "A variable product ready for size options.",
        type: "variable",
        attributes: [{ name: "Size", values: ["Small", "Medium", "Large"] }],
      },
      {
        id: "pack-options",
        name: "Pack options",
        description: "A variable product ready for package options.",
        type: "variable",
        attributes: [
          { name: "Pack size", values: ["Small", "Medium", "Large"] },
        ],
      },
      {
        id: "two-options",
        name: "Two option groups",
        description: "Combine any two attributes such as style and size.",
        type: "variable",
        attributes: [
          { name: "Style", values: ["Option 1", "Option 2"] },
          { name: "Size", values: ["Small", "Large"] },
        ],
      },
    ],
    products: [
      {
        id: 101,
        name: "Classic T-Shirt",
        sku: "TS-CLASSIC",
        type: "variable",
        status: "publish",
        featured: true,
        price_html: "£18.00 – £22.00",
        stock_status: "instock",
        stock_quantity: null,
        categories: ["Clothing", "Featured"],
        image: "",
        modified: "2 Aug 2026, 09:42",
        can_delete: true,
      },
      {
        id: 102,
        name: "Canvas Tote Bag",
        sku: "BAG-CANVAS",
        type: "simple",
        status: "publish",
        featured: false,
        price_html: "£14.00",
        stock_status: "instock",
        stock_quantity: 12,
        categories: ["Accessories"],
        image: "",
        modified: "1 Aug 2026, 18:10",
        can_delete: true,
      },
      {
        id: 103,
        name: "Ceramic Planter",
        sku: "HOME-PLANTER",
        type: "simple",
        status: "draft",
        featured: false,
        price_html: "£24.00",
        stock_status: "outofstock",
        stock_quantity: 0,
        categories: ["Home & Garden"],
        image: "",
        modified: "31 Jul 2026, 14:22",
        can_delete: true,
      },
    ],
  };

  function blankProduct() {
    return {
      id: 0,
      name: "",
      sku: "",
      type: "simple",
      status: "draft",
      featured: false,
      description: "",
      short_description: "",
      regular_price: "",
      sale_price: "",
      manage_stock: true,
      stock_quantity: 0,
      stock_status: "instock",
      weight: "",
      virtual: false,
      shipping_class_id: 0,
      length: "",
      width: "",
      height: "",
      category_ids: [],
      tag_ids: [],
      new_tag_names: [],
      image_id: 0,
      image: "",
      gallery_image_ids: [],
      gallery: [],
      attributes: [],
      variations: [],
      tier_prices: [],
      tier_pricing_type: "fixed",
      edit_url: "",
    };
  }

  function fullMockProduct(summary) {
    const product = {
      ...blankProduct(),
      ...summary,
      image_id: summary.image ? summary.id : 0,
    };
    product.edit_url =
      summary.edit_url ||
      `${config.siteUrl || "https://example.com/"}wp-admin/post.php?post=${Number(summary.id)}&action=edit`;
    product.short_description =
      "A carefully prepared product ready for your online store.";
    product.description = `<p><strong>${product.short_description}</strong></p><p>Add the details customers need to make a confident choice.</p>`;
    if (summary.type === "variable") {
      product.attributes = [
        {
          name: "Size",
          slug: "size",
          values: ["Small", "Medium", "Large"],
          visible: true,
          variation: true,
        },
      ];
      product.variations = Array.isArray(summary.variations)
        ? summary.variations
        : ["Small", "Medium", "Large"].map((size, index) => ({
            id: summary.id * 10 + index,
            attributes: { Size: size },
            image_id: 0,
            image: "",
            sku: `${summary.sku || "SKU"}-${index + 1}`,
            regular_price: String(12 + index * 7),
            sale_price: "",
            manage_stock: true,
            stock_quantity: Math.max(0, 3 - index),
            stock_status: "instock",
          }));
    } else {
      product.regular_price =
        stripHtml(summary.price_html).replace(/[^0-9.]/g, "") || "18";
    }
    product.category_ids = state.categories
      .filter((category) => summary.categories.includes(category.name))
      .map((category) => category.id);
    return product;
  }

  function matchesStatusFilter(product, status) {
    if (status === "all") return true;
    if (status === "outofstock") return product.stock_status === "outofstock";
    return product.status === status;
  }

  function mockProductCounts() {
    const countStatus = (status) =>
      previewData.products.filter((product) => product.status === status)
        .length;
    return {
      all: previewData.products.length,
      published: countStatus("publish"),
      draft: countStatus("draft"),
      out_of_stock: previewData.products.filter(
        (product) => product.stock_status === "outofstock",
      ).length,
    };
  }

  async function mockApi(action, payload) {
    await new Promise((resolve) =>
      setTimeout(resolve, action === "save_product" ? 650 : 220),
    );
    if (action === "bootstrap") {
      return {
        products: previewData.products,
        categories: previewData.categories,
        tags: previewData.tags,
        shipping_classes: previewData.shipping_classes,
        templates: previewData.templates,
        counts: mockProductCounts(),
        page: 1,
        pages: 1,
        total: 3,
      };
    }
    if (action === "list_products") {
      let products = previewData.products.slice();
      if (payload.status && payload.status !== "all")
        products = products.filter((product) =>
          matchesStatusFilter(product, payload.status),
        );
      if (payload.category) {
        const category = previewData.categories.find(
          (item) => String(item.id) === String(payload.category),
        );
        products = products.filter(
          (product) => category && product.categories.includes(category.name),
        );
      }
      if (payload.search)
        products = products.filter((product) =>
          `${product.name} ${product.sku}`
            .toLowerCase()
            .includes(payload.search.toLowerCase()),
        );
      return {
        products,
        page: 1,
        pages: 1,
        total: products.length,
        ...(payload.include_counts ? { counts: mockProductCounts() } : {}),
      };
    }
    if (action === "get_product") {
      const summary = previewData.products.find(
        (product) => Number(product.id) === Number(payload.id),
      );
      if (!summary) throw new Error("Product not found.");
      return { product: fullMockProduct(summary) };
    }
    if (action === "create_category") {
      const name = String(payload.name || "").trim();
      const parent = Number(payload.parent || 0);
      if (!name) throw new Error("Category name is required.");
      let category = previewData.categories.find(
        (item) =>
          item.name.toLowerCase() === name.toLowerCase() &&
          Number(item.parent) === parent,
      );
      if (!category) {
        category = {
          id:
            Math.max(
              0,
              ...previewData.categories.map((item) => Number(item.id)),
            ) + 1,
          name,
          parent,
          count: 0,
          path: parent
            ? `${previewData.categories.find((item) => Number(item.id) === parent)?.path || ""} → ${name}`
            : name,
        };
        previewData.categories.push(category);
      }
      return { message: "Category added.", category };
    }
    if (action === "save_product") {
      const saved = {
        ...payload,
        id: payload.id || Date.now(),
        status: payload.status || "draft",
      };
      const createdTagIds = (saved.new_tag_names || []).map((name) => {
        let tag = previewData.tags.find(
          (item) => item.name.toLowerCase() === String(name).toLowerCase(),
        );
        if (!tag) {
          tag = {
            id:
              Math.max(
                300,
                ...previewData.tags.map((item) => Number(item.id)),
              ) + 1,
            name: String(name),
            slug: slug(name),
          };
          previewData.tags.push(tag);
        }
        return Number(tag.id);
      });
      saved.tag_ids = Array.from(
        new Set([...(saved.tag_ids || []).map(Number), ...createdTagIds]),
      );
      saved.new_tag_names = [];
      saved.price_html =
        saved.type === "variable"
          ? variationPrice(saved.variations)
          : money(saved.sale_price || saved.regular_price);
      saved.stock_status =
        saved.type === "variable"
          ? saved.variations.some((variation) =>
              variation.manage_stock
                ? Number(variation.stock_quantity) > 0
                : variation.stock_status !== "outofstock",
            )
            ? "instock"
            : "outofstock"
          : saved.manage_stock
            ? Number(saved.stock_quantity) > 0
              ? "instock"
              : "outofstock"
            : saved.stock_status || "instock";
      saved.categories = state.categories
        .filter((category) => saved.category_ids.includes(category.id))
        .map((category) => category.name);
      saved.modified = "just now";
      const index = previewData.products.findIndex(
        (product) => Number(product.id) === Number(saved.id),
      );
      if (index >= 0) previewData.products[index] = saved;
      else previewData.products.unshift(saved);
      return {
        message: "Product saved successfully.",
        product: saved,
        summary: saved,
        tags: previewData.tags,
        ...(payload.include_counts ? { counts: mockProductCounts() } : {}),
      };
    }
    if (action === "delete_product") {
      const index = previewData.products.findIndex(
        (product) => Number(product.id) === Number(payload.id),
      );
      if (index < 0) throw new Error("Product not found.");
      previewData.products.splice(index, 1);
      return {
        message: "Product moved to Trash.",
        counts: mockProductCounts(),
      };
    }
    return {};
  }

  async function api(action, payload = {}) {
    if (config.preview) return mockApi(action, payload);
    const body = new FormData();
    body.append("action", `sgps_${action}`);
    body.append("nonce", config.nonce || "");
    body.append("payload", JSON.stringify(payload));
    const response = await fetch(config.ajaxUrl, {
      method: "POST",
      credentials: "same-origin",
      body,
    });
    const json = await response.json();
    if (!json.success)
      throw new Error(
        json.data?.message ||
          __(
            "Something went wrong. Please try again.",
            "stillgrey-product-studio",
          ),
      );
    return json.data;
  }

  function notify(message, type = "success") {
    const region = $(".sgps-live-region");
    const notice = document.createElement("div");
    notice.className = `sgps-notice${type === "error" ? " is-error" : ""}`;
    notice.innerHTML = `<svg><use href="#sgps-icon-${type === "error" ? "close" : "check"}"></use></svg><span>${escapeHtml(message)}</span>`;
    region.appendChild(notice);
    setTimeout(() => notice.remove(), 4200);
  }

  function setView(view) {
    state.view = view;
    $$("[data-view-panel]").forEach((panel) =>
      panel.classList.toggle("is-active", panel.dataset.viewPanel === view),
    );
    $$("[data-view]").forEach((item) =>
      item.classList.toggle("is-active", item.dataset.view === view),
    );
    $("[data-page-title]").textContent =
      view === "editor"
        ? state.current?.id
          ? __("Edit product", "stillgrey-product-studio")
          : __("Add product", "stillgrey-product-studio")
        : __("Products", "stillgrey-product-studio");
    $("[data-global-search]").hidden = view !== "products";
    window.scrollTo({ top: 0, behavior: "smooth" });
  }

  function returnToProducts() {
    if (
      state.dirty &&
      !window.confirm(
        __(
          "You have unsaved changes. Leave this product anyway?",
          "stillgrey-product-studio",
        ),
      )
    )
      return;
    setView("products");
  }

  function categoryLabel(category) {
    return category.path || category.name;
  }

  function populateCategories() {
    const select = $("[data-filter-category]");
    const categoryOptions = state.categories
      .map(
        (category) =>
          `<option value="${category.id}">${escapeHtml(categoryLabel(category))}</option>`,
      )
      .join("");
    select.innerHTML = `
      <option value="">${escapeHtml(__("All categories", "stillgrey-product-studio"))}</option>
      ${categoryOptions}
    `;
    select.value = state.category;
    const parentSelect = $("[data-new-category-parent]");
    const selectedParent = parentSelect.value;
    parentSelect.innerHTML = `
      <option value="">${escapeHtml(__("No parent", "stillgrey-product-studio"))}</option>
      ${categoryOptions}
    `;
    if (
      state.categories.some(
        (category) => String(category.id) === String(selectedParent),
      )
    )
      parentSelect.value = selectedParent;
    const picker = $("[data-category-picker]");
    picker.innerHTML = state.categories
      .map(
        (category) =>
          `<label class="sgps-category-pill"><input type="checkbox" name="category_ids" value="${category.id}"><span>${escapeHtml(categoryLabel(category))}</span></label>`,
      )
      .join("");
  }

  async function addCategoryFromInput() {
    if (!state.current) return;
    const input = $("[data-new-category-input]");
    const parentSelect = $("[data-new-category-parent]");
    const button = $('[data-action="add-category"]');
    const name = input.value.trim();
    const parent = Number(parentSelect.value || 0);
    if (!name) return;

    state.current.category_ids = $$(
      '[name="category_ids"]:checked',
      $("[data-product-form]"),
    ).map((checkbox) => Number(checkbox.value));

    button.disabled = true;
    try {
      const result = await api("create_category", { name, parent });
      const category = result.category;
      if (!category)
        throw new Error(
          __("The category could not be added.", "stillgrey-product-studio"),
        );

      if (
        !state.categories.some(
          (item) => Number(item.id) === Number(category.id),
        )
      ) {
        state.categories.push(category);
        state.categories.sort((left, right) =>
          categoryLabel(left).localeCompare(categoryLabel(right)),
        );
      }
      state.current.category_ids = Array.from(
        new Set([...(state.current.category_ids || []), Number(category.id)]),
      );
      input.value = "";
      parentSelect.value = "";
      populateCategories();
      $$('[name="category_ids"]', $("[data-product-form]")).forEach(
        (checkbox) => {
          checkbox.checked = state.current.category_ids.includes(
            Number(checkbox.value),
          );
        },
      );
      updatePreview();
      markDirty();
      notify(
        result.message || __("Category added.", "stillgrey-product-studio"),
      );
    } catch (error) {
      notify(error.message, "error");
    } finally {
      button.disabled = false;
    }
  }

  function renderTagPicker() {
    const picker = $("[data-tag-picker]");
    const existing = state.tags
      .map(
        (tag) =>
          `<label class="sgps-tag-pill"><input type="checkbox" name="tag_ids" value="${Number(tag.id)}"><span>${escapeHtml(tag.name)}</span></label>`,
      )
      .join("");
    const pending = (state.current?.new_tag_names || [])
      .map(
        (name) =>
          `<label class="sgps-tag-pill"><input type="checkbox" data-new-tag-name="${escapeHtml(name)}" checked><span>${escapeHtml(name)}</span></label>`,
      )
      .join("");
    picker.innerHTML = existing + pending;
    filterTags();
  }

  function filterTags() {
    const query = $("[data-tag-search]").value.trim().toLowerCase();
    $$(".sgps-tag-pill", $("[data-tag-picker]")).forEach((pill) => {
      pill.hidden =
        query !== "" && !pill.textContent.toLowerCase().includes(query);
    });
  }

  function addTagFromInput() {
    if (!state.current) return;
    const input = $("[data-new-tag-input]");
    const name = input.value.trim();
    if (!name) return;
    state.current.tag_ids = $$(
      '[name="tag_ids"]:checked',
      $("[data-product-form]"),
    ).map((checkbox) => Number(checkbox.value));
    state.current.new_tag_names = $$(
      "[data-new-tag-name]:checked",
      $("[data-product-form]"),
    ).map((checkbox) => checkbox.dataset.newTagName);
    const existing = state.tags.find(
      (tag) => tag.name.toLowerCase() === name.toLowerCase(),
    );
    if (existing) {
      state.current.tag_ids = Array.from(
        new Set([...(state.current.tag_ids || []), Number(existing.id)]),
      );
    } else if (
      !(state.current.new_tag_names || []).some(
        (tagName) => tagName.toLowerCase() === name.toLowerCase(),
      )
    ) {
      state.current.new_tag_names.push(name);
    }
    input.value = "";
    $("[data-tag-search]").value = "";
    renderTagPicker();
    $$('[name="tag_ids"]', $("[data-product-form]")).forEach((checkbox) => {
      checkbox.checked = state.current.tag_ids.includes(Number(checkbox.value));
    });
    markDirty();
  }

  function populateShippingClasses() {
    const select = $("[data-shipping-class-select]");
    const shippingOptions = state.shippingClasses
      .map(
        (shippingClass) => `
          <option value="${Number(shippingClass.id)}">
            ${escapeHtml(shippingClass.name)}
          </option>
        `,
      )
      .join("");
    select.innerHTML = `
      <option value="0">${escapeHtml(__("No shipping class", "stillgrey-product-studio"))}</option>
      ${shippingOptions}
    `;
  }

  function renderCounts() {
    Object.entries(state.counts).forEach(([key, value]) => {
      const element = $(`[data-count="${key}"]`);
      if (element)
        element.textContent = Number(value).toLocaleString(browserLocale);
    });
    $$("[data-product-count]").forEach((element) => {
      element.textContent = state.counts.all ?? state.products.length;
    });
  }

  function stockLabel(product) {
    if (product.stock_status === "outofstock")
      return {
        text: __("Out of stock", "stillgrey-product-studio"),
        className: "is-out",
      };
    if (
      product.manage_stock !== false &&
      product.stock_quantity !== null &&
      product.stock_quantity !== undefined &&
      product.stock_quantity !== ""
    ) {
      const quantity = Number(product.stock_quantity);
      /* translators: %d: product stock quantity. */
      const text = sprintf(
        _n("%d in stock", "%d in stock", quantity, "stillgrey-product-studio"),
        quantity,
      );
      return { text, className: quantity <= 2 ? "is-low" : "" };
    }
    return { text: __("In stock", "stillgrey-product-studio"), className: "" };
  }

  function renderProducts() {
    const list = $("[data-product-list]");
    if (!state.products.length) {
      list.innerHTML = `
        <div class="sgps-empty">
          <span class="sgps-empty__icon">
            <svg><use href="#sgps-icon-search"></use></svg>
          </span>
          <h3>${escapeHtml(__("No products found", "stillgrey-product-studio"))}</h3>
          <p>${escapeHtml(__("Try a different search or category, or add a new product to the catalogue.", "stillgrey-product-studio"))}</p>
          <button class="sgps-button sgps-button--primary" type="button" data-action="new-product">
            <svg><use href="#sgps-icon-plus"></use></svg>
            ${escapeHtml(__("Add product", "stillgrey-product-studio"))}
          </button>
        </div>
      `;
      renderPagination();
      return;
    }

    list.innerHTML = state.products
      .map((product) => {
        const stock = stockLabel(product);
        const thumb = product.image
          ? `<img src="${escapeHtml(product.image)}" alt="">`
          : `<svg><use href="#sgps-icon-image"></use></svg>`;
        /* translators: %s: product name. */
        const nativeEditorLabel = sprintf(
          __("Open %s in WooCommerce", "stillgrey-product-studio"),
          product.name,
        );
        /* translators: %s: product name. */
        const editProductLabel = sprintf(
          __("Edit %s", "stillgrey-product-studio"),
          product.name,
        );
        const editControl =
          product.supported === false
            ? `<a class="sgps-row-action" href="${escapeHtml(product.edit_url || "#")}" aria-label="${escapeHtml(nativeEditorLabel)}"><svg><use href="#sgps-icon-external"></use></svg></a>`
            : `
              <button class="sgps-row-action" type="button" data-action="edit-product"
                data-id="${Number(product.id)}" aria-label="${escapeHtml(editProductLabel)}">
                <svg><use href="#sgps-icon-chevron"></use></svg>
              </button>
            `;
        /* translators: %s: product name. */
        const deleteProductLabel = sprintf(
          __("Delete %s", "stillgrey-product-studio"),
          product.name,
        );
        const deleteControl =
          product.can_delete === false
            ? ""
            : `<button class="sgps-row-action sgps-row-action--delete" type="button" data-action="delete-product"
                data-id="${Number(product.id)}" data-name="${escapeHtml(product.name)}" aria-label="${escapeHtml(deleteProductLabel)}">
                <svg><use href="#sgps-icon-trash"></use></svg>
              </button>`;
        const productName = escapeHtml(
          product.name || __("Untitled product", "stillgrey-product-studio"),
        );
        const productType =
          product.type === "variable"
            ? __("Variable product", "stillgrey-product-studio")
            : __("Simple product", "stillgrey-product-studio");
        const productMeta = escapeHtml(
          `${product.sku || productType} · ${product.modified || ""}`,
        );
        const categoryNames = (product.categories || []).join(", ");
        const categoryLabelText = escapeHtml(
          categoryNames || __("Uncategorised", "stillgrey-product-studio"),
        );
        const statusClass = product.status !== "publish" ? "is-draft" : "";
        const statusText = escapeHtml(
          product.status === "publish"
            ? __("Published", "stillgrey-product-studio")
            : __("Draft", "stillgrey-product-studio"),
        );
        return `<article class="sgps-product-row" data-product-id="${Number(product.id)}">
          <div class="sgps-product-primary">
            <button class="sgps-product-thumb" type="button" data-action="edit-product"
              data-id="${Number(product.id)}" aria-label="${escapeHtml(editProductLabel)}">
              ${thumb}
            </button>
            <div class="sgps-product-name">
              <strong title="${escapeHtml(product.name)}">${productName}</strong>
              <span>${productMeta}</span>
            </div>
          </div>
          <span class="sgps-product-category" title="${escapeHtml(categoryNames)}">
            ${categoryLabelText}
          </span>
          <span class="sgps-stock ${stock.className}">${escapeHtml(stock.text)}</span>
          <span class="sgps-price">${product.price_html || "—"}</span>
          <span class="sgps-status ${statusClass}">${statusText}</span>
          <span class="sgps-row-actions">${deleteControl}${editControl}</span>
        </article>`;
      })
      .join("");
    renderPagination();
  }

  function renderPagination() {
    const pagination = $("[data-pagination]");
    pagination.hidden = state.pages <= 1;
    if (state.pages <= 1) return;
    /* translators: 1: current page number, 2: total number of pages. */
    $("[data-page-label]", pagination).textContent = sprintf(
      __("Page %1$d of %2$d", "stillgrey-product-studio"),
      state.page,
      state.pages,
    );
    $("[data-page-direction=prev]", pagination).disabled = state.page <= 1;
    $("[data-page-direction=next]", pagination).disabled =
      state.page >= state.pages;
  }

  function renderTemplates() {
    const grid = $("[data-template-grid]");
    grid.innerHTML = state.templates
      .map((template) => {
        const icon = template.type === "variable" ? "template" : "products";
        return `
          <button class="sgps-template" type="button" data-template-id="${escapeHtml(template.id)}">
            <span class="sgps-template__icon">
              <svg><use href="#sgps-icon-${icon}"></use></svg>
            </span>
            <strong>${escapeHtml(template.name)}</strong>
            <small>${escapeHtml(template.description)}</small>
          </button>
        `;
      })
      .join("");
  }

  function showTemplates() {
    $("[data-template-modal]").hidden = false;
    $("[data-template-id]")?.focus();
  }

  function closeTemplates() {
    $("[data-template-modal]").hidden = true;
  }

  function applyTemplate(templateId) {
    const template = state.templates.find((item) => item.id === templateId);
    const product = blankProduct();
    if (template) {
      product.type = template.type;
      product.attributes = (template.attributes || []).map((attribute) => ({
        ...attribute,
        slug: slug(attribute.name),
        visible: true,
        variation: true,
      }));
    }
    closeTemplates();
    fillProductForm(product);
    if (product.type === "variable" && product.attributes.length)
      generateVariations();
    setView("editor");
    markDirty();
  }

  function normaliseProduct(product) {
    const data = { ...blankProduct(), ...product };
    if (!product.id) {
      Object.entries(config.newProductMeta || {}).forEach(([key, value]) => {
        if (!Object.prototype.hasOwnProperty.call(data, key)) data[key] = value;
      });
    }
    data.category_ids = (data.category_ids || []).map(Number);
    data.tag_ids = (data.tag_ids || []).map(Number);
    data.new_tag_names = (data.new_tag_names || []).map(String);
    data.shipping_class_id = Number(data.shipping_class_id || 0);
    data.virtual = Boolean(data.virtual);
    data.gallery = data.gallery || [];
    data.gallery_image_ids =
      data.gallery_image_ids || data.gallery.map((image) => image.id);
    data.attributes = (data.attributes || []).map((attribute) => ({
      ...attribute,
      slug: attribute.slug || slug(attribute.name),
      values: attribute.values || [],
    }));
    data.tier_prices = Array.isArray(data.tier_prices) ? data.tier_prices : [];
    data.tier_pricing_type =
      data.tier_pricing_type === "percentage" ? "percentage" : "fixed";
    data.variations = (data.variations || []).map((variation) => {
      const attributes = {};
      data.attributes.forEach((attribute) => {
        attributes[attribute.name] =
          variation.attributes?.[attribute.name] ??
          variation.attributes?.[attribute.slug] ??
          variation.attributes?.[`pa_${attribute.slug}`] ??
          "";
      });
      return {
        id: 0,
        image_id: 0,
        image: "",
        sku: "",
        regular_price: "",
        sale_price: "",
        manage_stock: true,
        stock_quantity: 0,
        stock_status: "instock",
        ...variation,
        attributes,
        tier_prices: Array.isArray(variation.tier_prices)
          ? variation.tier_prices
          : [],
        tier_pricing_type:
          variation.tier_pricing_type === "percentage" ? "percentage" : "fixed",
      };
    });
    return data;
  }

  function setField(name, value) {
    const field = $(`[name="${name}"]`, $("[data-product-form]"));
    if (!field) return;
    if (field.type === "checkbox") field.checked = Boolean(value);
    else field.value = value ?? "";
  }

  function descriptionEditorElements() {
    return {
      surface: $("[data-description-editor]"),
      field: $('[name="description"]', $("[data-product-form]")),
    };
  }

  function setDescriptionEditor(value) {
    const { surface, field } = descriptionEditorElements();
    const html = cleanEditorHtml(value);
    surface.innerHTML = html;
    field.value = html;
  }

  function syncDescriptionEditor() {
    const { surface, field } = descriptionEditorElements();
    const currentHtml = surface.innerHTML;
    const cleanedHtml = cleanEditorHtml(currentHtml);
    if (
      /&lt;\/?(?:p|div|span|strong|b|em|i|ul|ol|li|h[2-4]|br)\b/i.test(
        currentHtml,
      )
    )
      surface.innerHTML = cleanedHtml;
    field.value = cleanedHtml;
  }

  function fillProductForm(product) {
    state.current = normaliseProduct(product);
    const form = $("[data-product-form]");
    form.reset();
    [
      "id",
      "name",
      "sku",
      "short_description",
      "regular_price",
      "sale_price",
      "stock_quantity",
      "weight",
      "shipping_class_id",
      "_ab_ph_min",
      "_ab_ph_max",
      "_ab_temp_min",
      "_ab_temp_max",
      "_ab_size_max",
      "length",
      "width",
      "height",
    ].forEach((field) => setField(field, state.current[field]));
    const waterFields = $$("[data-water-field]", form);
    waterFields.forEach((field) => {
      const present = Object.prototype.hasOwnProperty.call(
        state.current,
        field.dataset.waterField,
      );
      field.hidden = !present;
      field.querySelector("input").disabled = !present;
    });
    $("[data-water-heading]", form).closest("section").hidden =
      !waterFields.some((field) => !field.hidden);
    setDescriptionEditor(state.current.description);
    setField("manage_stock", state.current.manage_stock);
    setField("virtual", state.current.virtual);
    $$("[data-product-option]", form).forEach((input) => {
      input.checked = Boolean(
        state.current.product_options?.[input.dataset.productOption],
      );
    });
    const typeField = $(`[name="type"][value="${state.current.type}"]`, form);
    if (typeField) typeField.checked = true;
    $$('[name="category_ids"]', form).forEach((checkbox) => {
      checkbox.checked = state.current.category_ids.includes(
        Number(checkbox.value),
      );
    });
    $("[data-tag-search]").value = "";
    renderTagPicker();
    $$('[name="tag_ids"]', form).forEach((checkbox) => {
      checkbox.checked = state.current.tag_ids.includes(Number(checkbox.value));
    });
    $("[data-new-tag-input]").value = "";
    const featured = $('[name="featured"]', $(".sgps-editor-rail"));
    featured.checked = Boolean(state.current.featured);
    renderMedia();
    renderAttributes();
    renderVariations();
    renderProductTiers();
    toggleProductType();
    updatePreview();
    setDirty(false);
    $("[data-publish-label]").textContent =
      state.current.status === "publish"
        ? __("Update product", "stillgrey-product-studio")
        : __("Publish product", "stillgrey-product-studio");
    $$('[data-action="publish-product"]', $(".sgps-publish-card")).forEach(
      (button) => {
        button.textContent =
          state.current.status === "publish"
            ? __("Update product", "stillgrey-product-studio")
            : __("Publish product", "stillgrey-product-studio");
      },
    );
    $$('[data-action="publish-product"]').forEach((button) => {
      button.hidden =
        config.canPublish === false && state.current.status !== "publish";
    });
  }

  function renderMedia() {
    const preview = $("[data-main-image-preview]");
    preview.innerHTML = state.current.image
      ? `<img src="${escapeHtml(state.current.image)}" alt="">`
      : `<svg><use href="#sgps-icon-image"></use></svg>`;
    const gallery = $("[data-gallery]");
    gallery.innerHTML = (state.current.gallery || [])
      .map(
        (image, index) => `
          <div class="sgps-gallery-item">
            <img src="${escapeHtml(image.url)}" alt="">
            <button type="button" data-action="remove-gallery-image" data-index="${index}"
              aria-label="${escapeHtml(__("Remove image", "stillgrey-product-studio"))}">
              <svg><use href="#sgps-icon-close"></use></svg>
            </button>
          </div>
        `,
      )
      .join("");
  }

  function renderAttributes() {
    const container = $("[data-attributes]");
    if (!state.current.attributes.length) {
      container.innerHTML = `
        <div class="sgps-empty" style="padding:22px 14px">
          <p style="margin-top:0">
            ${escapeHtml(__("No attributes yet. Add one such as Size, Style or Pack.", "stillgrey-product-studio"))}
          </p>
        </div>
      `;
      return;
    }
    container.innerHTML = state.current.attributes
      .map(
        (attribute, index) => `
          <div class="sgps-attribute-row" data-attribute-index="${index}"
            data-taxonomy="${escapeHtml(attribute.taxonomy || "")}">
            <input type="text" value="${escapeHtml(attribute.name)}"
              placeholder="${escapeHtml(__("Attribute name", "stillgrey-product-studio"))}"${
                attribute.taxonomy
                  ? ` readonly title="${escapeHtml(__("Global attribute: the name is shared by all products. You can change its options.", "stillgrey-product-studio"))}"`
                  : ""
              }>
            <input type="text" value="${escapeHtml(attribute.values.join(", "))}"
              placeholder="${escapeHtml(__("Options separated by commas", "stillgrey-product-studio"))}">
            <button class="sgps-icon-button" type="button" data-action="remove-attribute"
              data-index="${index}" aria-label="${escapeHtml(__("Remove attribute", "stillgrey-product-studio"))}">
              <svg><use href="#sgps-icon-close"></use></svg>
            </button>
          </div>
        `,
      )
      .join("");
  }

  function variationTitle(variation) {
    return (
      Object.entries(variation.attributes || {})
        .map(([name, value]) => `${name}: ${value}`)
        .join(" · ") || __("Variation", "stillgrey-product-studio")
    );
  }

  function tierSummary(quantity) {
    const minimum = Number(quantity);
    /* translators: %d: minimum quantity for the pricing tier. */
    return Number.isInteger(minimum) && minimum >= 2
      ? sprintf(__("%d+ items", "stillgrey-product-studio"), minimum)
      : __("New tier", "stillgrey-product-studio");
  }

  function tierRowsHtml(tiers, scope, variationIndex = null) {
    if (!tiers.length)
      return `<div class="sgps-tier-empty">${escapeHtml(__("No quantity prices yet. Customers pay the normal product price.", "stillgrey-product-studio"))}</div>`;

    return tiers
      .map((tier, tierIndex) => {
        const variationOwner =
          variationIndex === null
            ? ""
            : ` data-variation-owner-index="${variationIndex}"`;
        return `
          <div class="sgps-tier-row" data-tier-index="${tierIndex}">
            <strong class="sgps-tier-summary">
              ${escapeHtml(tierSummary(tier.min_quantity))}
            </strong>
            <label>
              <span>${escapeHtml(__("Minimum quantity", "stillgrey-product-studio"))}</span>
              <input type="number" min="2" step="1" inputmode="numeric"
                data-tier-field="min_quantity" value="${escapeHtml(tier.min_quantity ?? "")}" placeholder="5">
            </label>
            <label>
              <span>${escapeHtml(__("Price per item", "stillgrey-product-studio"))}</span>
              <div class="sgps-money">
                <span>${escapeHtml(config.currency || "£")}</span>
                <input inputmode="decimal" data-tier-field="unit_price"
                  value="${escapeHtml(tier.unit_price ?? "")}" placeholder="0.00">
              </div>
            </label>
            <button class="sgps-icon-button" type="button" data-action="remove-${scope}-tier"
              data-remove-tier-index="${tierIndex}"${variationOwner}
              aria-label="${escapeHtml(__("Remove price tier", "stillgrey-product-studio"))}">
              <svg><use href="#sgps-icon-close"></use></svg>
            </button>
          </div>
        `;
      })
      .join("");
  }

  function readTierRows(container) {
    if (!container) return [];
    return $$("[data-tier-index]", container).map((row) => ({
      min_quantity:
        $('[data-tier-field="min_quantity"]', row)?.value.trim() || "",
      unit_price: $('[data-tier-field="unit_price"]', row)?.value.trim() || "",
    }));
  }

  function renderProductTiers() {
    const builder = $("[data-product-tier-pricing]");
    builder.hidden = !config.tierPricingAvailable;
    if (!config.tierPricingAvailable) {
      $("[data-product-tiers]").innerHTML = "";
      return;
    }

    const locked = state.current.tier_pricing_type === "percentage";
    $('[data-action="add-product-tier"]').disabled = locked;
    const nativeEditorPrompt = `${nativeProductEditorLink()} ${escapeHtml(__("and use its Tiered Pricing section.", "stillgrey-product-studio"))}`;
    $("[data-product-tiers]").innerHTML = locked
      ? `<div class="sgps-tier-empty"><strong>${escapeHtml(__("Percentage tiers are preserved.", "stillgrey-product-studio"))}</strong><br>${nativeEditorPrompt}</div>`
      : tierRowsHtml(state.current.tier_prices || [], "product");
  }

  function syncProductTiersFromDom() {
    if (!config.tierPricingAvailable) return;
    state.current.tier_prices = readTierRows($("[data-product-tiers]"));
  }

  function nativeProductEditorLink() {
    return state.current.edit_url
      ? `<a href="${escapeHtml(state.current.edit_url)}" target="_blank" rel="noopener noreferrer">${escapeHtml(__("Open the native product editor", "stillgrey-product-studio"))}</a>`
      : escapeHtml(
          __(
            "Open the native WooCommerce product editor",
            "stillgrey-product-studio",
          ),
        );
  }

  function renderVariations() {
    const container = $("[data-variations]");
    if (!state.current.variations.length) {
      container.innerHTML = "";
      return;
    }
    /* translators: %d: number of generated product variations. */
    const variationCount = sprintf(
      _n(
        "%d combination",
        "%d combinations",
        state.current.variations.length,
        "stillgrey-product-studio",
      ),
      state.current.variations.length,
    );
    /* translators: %s: store currency symbol. */
    const regularPriceLabel = sprintf(
      __("Regular %s", "stillgrey-product-studio"),
      config.currency || "£",
    );
    /* translators: %s: store currency symbol. */
    const salePriceLabel = sprintf(
      __("Sale %s", "stillgrey-product-studio"),
      config.currency || "£",
    );
    const lockedVariationTierPrompt = `${nativeProductEditorLink()} ${escapeHtml(__("and use this variation's Tiered Pricing section.", "stillgrey-product-studio"))}`;
    const variationRows = state.current.variations
      .map((variation, index) => {
        const title = variationTitle(variation);
        /* translators: %s: variation name. */
        const chooseImageLabel = sprintf(
          __("Choose image for %s", "stillgrey-product-studio"),
          title,
        );
        /* translators: %s: variation name. */
        const variationSkuLabel = sprintf(
          __("SKU for %s", "stillgrey-product-studio"),
          title,
        );
        const variationImage = variation.image
          ? `<img src="${escapeHtml(variation.image)}" alt="">`
          : `<svg><use href="#sgps-icon-image"></use></svg>`;
        const percentageTiers = variation.tier_pricing_type === "percentage";
        const tierDescription = percentageTiers
          ? __(
              "Percentage tiers are preserved in the native product editor.",
              "stillgrey-product-studio",
            )
          : __(
              "Overrides the default tiers for this variation.",
              "stillgrey-product-studio",
            );
        const tierRows = percentageTiers
          ? `<div class="sgps-tier-empty">${lockedVariationTierPrompt}</div>`
          : tierRowsHtml(variation.tier_prices || [], "variation", index);
        const tierPricing = config.tierPricingAvailable
          ? `
            <div class="sgps-variation-tier-pricing">
              <div class="sgps-variation-tier-pricing__head">
                <div>
                  <strong>${escapeHtml(__("Tier pricing", "stillgrey-product-studio"))}</strong>
                  <span>${escapeHtml(tierDescription)}</span>
                </div>
                <button class="sgps-button sgps-button--quiet" type="button"
                  data-action="add-variation-tier" data-variation-owner-index="${index}"
                  ${percentageTiers ? "disabled" : ""}>
                  ${escapeHtml(__("Add tier", "stillgrey-product-studio"))}
                </button>
              </div>
              <div class="sgps-tier-rows" data-variation-tiers>${tierRows}</div>
            </div>
          `
          : "";

        return `
          <div class="sgps-variation-row" data-variation-index="${index}">
            <input type="hidden" data-field="id" value="${Number(variation.id || 0)}">
            <div class="sgps-variation-identity">
              <button class="sgps-variation-image" type="button" data-variation-image
                data-action="choose-variation-image" data-index="${index}"
                aria-label="${escapeHtml(chooseImageLabel)}">
                ${variationImage}
              </button>
              <div class="sgps-variation-title">${escapeHtml(title)}</div>
            </div>
            <div class="sgps-variation-field">
              <label>${escapeHtml(regularPriceLabel)}</label>
              <input data-field="regular_price" inputmode="decimal"
                value="${escapeHtml(variation.regular_price)}" placeholder="0.00">
            </div>
            <div class="sgps-variation-field">
              <label>${escapeHtml(salePriceLabel)}</label>
              <input data-field="sale_price" inputmode="decimal"
                value="${escapeHtml(variation.sale_price)}" placeholder="—">
            </div>
            <div class="sgps-variation-field">
              <label>${escapeHtml(__("Stock", "stillgrey-product-studio"))}</label>
              <input data-field="stock_quantity" type="number" min="0" step="1"
                value="${Number(variation.stock_quantity || 0)}">
            </div>
            <div class="sgps-variation-field">
              <label>${escapeHtml(__("Variation SKU", "stillgrey-product-studio"))}</label>
              <input data-field="sku" value="${escapeHtml(variation.sku)}"
                aria-label="${escapeHtml(variationSkuLabel)}"
                placeholder="${escapeHtml(__("Optional unique SKU", "stillgrey-product-studio"))}">
            </div>
            <button class="sgps-icon-button" type="button" data-action="remove-variation"
              data-index="${index}" aria-label="${escapeHtml(__("Remove variation", "stillgrey-product-studio"))}">
              <svg><use href="#sgps-icon-close"></use></svg>
            </button>
            ${tierPricing}
          </div>
        `;
      })
      .join("");

    container.innerHTML = `
      <div class="sgps-variations__head">
        <h3>${escapeHtml(__("Generated variations", "stillgrey-product-studio"))}</h3>
        <span>${escapeHtml(variationCount)}</span>
      </div>
      ${variationRows}
    `;
  }

  function syncAttributesFromDom() {
    state.current.attributes = $$("[data-attribute-index]")
      .map((row) => {
        const inputs = $$("input", row);
        const previous =
          state.current.attributes[Number(row.dataset.attributeIndex)] || {};
        const taxonomy = row.dataset.taxonomy || "";
        const name = taxonomy ? previous.name || "" : inputs[0].value.trim();
        return {
          name,
          slug: taxonomy || slug(name),
          taxonomy,
          values: inputs[1].value
            .split(",")
            .map((value) => value.trim())
            .filter(Boolean),
          visible: previous.visible ?? true,
          variation: previous.variation ?? true,
        };
      })
      .filter((attribute) => attribute.name);
  }

  function syncVariationsFromDom() {
    $$("[data-variation-index]").forEach((row) => {
      const index = Number(row.dataset.variationIndex);
      const variation = state.current.variations[index];
      if (!variation) return;
      $$("[data-field]", row).forEach((field) => {
        variation[field.dataset.field] =
          field.dataset.field === "stock_quantity" ||
          field.dataset.field === "id"
            ? Number(field.value || 0)
            : field.value.trim();
      });
      if (variation.manage_stock) {
        variation.stock_status =
          Number(variation.stock_quantity) > 0 ? "instock" : "outofstock";
      }
      if (config.tierPricingAvailable)
        variation.tier_prices = readTierRows($("[data-variation-tiers]", row));
    });
  }

  function combinations(attributes) {
    return attributes.reduce(
      (sets, attribute) => {
        if (!attribute.name || !attribute.values.length) return sets;
        return sets.flatMap((set) =>
          attribute.values.map((value) => ({
            ...set,
            [attribute.name]: value,
          })),
        );
      },
      [{}],
    );
  }

  function combinationKey(attributes) {
    return Object.entries(attributes)
      .map(([key, value]) => `${slug(key)}:${String(value).toLowerCase()}`)
      .sort()
      .join("|");
  }

  function generateVariations() {
    syncAttributesFromDom();
    syncVariationsFromDom();
    if (
      !state.current.attributes.length ||
      state.current.attributes.some((attribute) => !attribute.values.length)
    ) {
      notify(
        __(
          "Add at least one attribute with options separated by commas.",
          "stillgrey-product-studio",
        ),
        "error",
      );
      return;
    }
    const attributeNames = state.current.attributes.map((attribute) =>
      slug(attribute.name),
    );
    if (new Set(attributeNames).size !== attributeNames.length) {
      notify(
        __(
          "Attribute names must be unique. Add new values as options in the existing attribute.",
          "stillgrey-product-studio",
        ),
        "error",
      );
      return;
    }
    for (const attribute of state.current.attributes) {
      const optionKeys = attribute.values.map((value) =>
        String(value).trim().toLocaleLowerCase(),
      );
      if (new Set(optionKeys).size !== optionKeys.length) {
        /* translators: %s: product attribute name. */
        notify(
          sprintf(
            __("Options in %s must be unique.", "stillgrey-product-studio"),
            attribute.name,
          ),
          "error",
        );
        return;
      }
    }
    const existing = new Map(
      state.current.variations.map((variation) => [
        combinationKey(variation.attributes),
        variation,
      ]),
    );
    const allCombinations = combinations(state.current.attributes);
    const newCount = allCombinations.filter(
      (attributes) => !existing.has(combinationKey(attributes)),
    ).length;
    if (
      newCount > 20 &&
      state.current.variations.length &&
      !window.confirm(
        sprintf(
          /* translators: %d: number of variations that will be added. */
          __(
            "This adds %d new variations for every combination of options. Continue?",
            "stillgrey-product-studio",
          ),
          newCount,
        ),
      )
    )
      return;
    state.current.variations = allCombinations.map(
      (attributes) =>
        existing.get(combinationKey(attributes)) || {
          id: 0,
          attributes,
          sku: "",
          regular_price: "",
          sale_price: "",
          manage_stock: true,
          stock_quantity: 0,
          stock_status: "outofstock",
          image_id: 0,
          image: "",
          tier_prices: [],
          tier_pricing_type: "fixed",
        },
    );
    renderAttributes();
    renderVariations();
    markDirty();
    /* translators: %d: number of generated product variation combinations. */
    notify(
      sprintf(
        _n(
          "%d combination generated.",
          "%d combinations generated.",
          state.current.variations.length,
          "stillgrey-product-studio",
        ),
        state.current.variations.length,
      ),
    );
  }

  function variationPrice(variations) {
    const prices = (variations || [])
      .map((variation) =>
        Number(variation.sale_price || variation.regular_price),
      )
      .filter((value) => Number.isFinite(value) && value > 0);
    if (!prices.length) return `${config.currency || "£"}0.00`;
    const min = Math.min(...prices);
    const max = Math.max(...prices);
    return min === max ? money(min) : `${money(min)} – ${money(max)}`;
  }

  function toggleProductType() {
    const type =
      $('[name="type"]:checked', $("[data-product-form]"))?.value || "simple";
    state.current.type = type;
    $("[data-simple-fields]").hidden = type !== "simple";
    $("[data-variable-fields]").hidden = type !== "variable";
    $("[data-simple-shipping]").hidden = type !== "simple";
    $(".sgps-tier-note").hidden = type !== "variable";
    updatePreview();
  }

  function readProductForm() {
    const form = $("[data-product-form]");
    syncDescriptionEditor();
    syncAttributesFromDom();
    syncVariationsFromDom();
    syncProductTiersFromDom();
    const value = (name) => $(`[name="${name}"]`, form)?.value.trim() || "";
    const checked = (name) => Boolean($(`[name="${name}"]`, form)?.checked);
    const manageStock = checked("manage_stock");
    const type = $('[name="type"]:checked', form)?.value || "simple";
    return {
      ...state.current,
      id: Number(value("id") || 0),
      name: value("name"),
      sku: value("sku"),
      type,
      description: value("description"),
      short_description: value("short_description"),
      regular_price: value("regular_price"),
      sale_price: value("sale_price"),
      manage_stock: manageStock,
      stock_quantity: Number(value("stock_quantity") || 0),
      stock_status: manageStock
        ? Number(value("stock_quantity") || 0) > 0
          ? "instock"
          : "outofstock"
        : state.current.stock_status || "instock",
      weight: value("weight"),
      virtual: type === "simple" && checked("virtual"),
      shipping_class_id: Number(value("shipping_class_id") || 0),
      product_options: Object.fromEntries(
        $$("[data-product-option]", form).map((input) => [
          input.dataset.productOption,
          input.checked,
        ]),
      ),
      ...Object.fromEntries(
        $$("[data-water-field] input:not(:disabled)", form).map((input) => [
          input.name,
          input.value.trim(),
        ]),
      ),
      length: value("length"),
      width: value("width"),
      height: value("height"),
      category_ids: $$('[name="category_ids"]:checked', form).map((input) =>
        Number(input.value),
      ),
      tag_ids: $$('[name="tag_ids"]:checked', form).map((input) =>
        Number(input.value),
      ),
      new_tag_names: $$("[data-new-tag-name]:checked", form).map(
        (input) => input.dataset.newTagName,
      ),
      featured: $('[name="featured"]', $(".sgps-editor-rail")).checked,
    };
  }

  function updatePreview() {
    if (!state.current) return;
    const form = $("[data-product-form]");
    const name = $('[name="name"]', form).value.trim();
    const shortDescription = $('[name="short_description"]', form).value.trim();
    const type = $('[name="type"]:checked', form)?.value || "simple";
    const regularPrice = $('[name="regular_price"]', form).value;
    const salePrice = $('[name="sale_price"]', form).value;
    const category = $$('[name="category_ids"]:checked', form)
      .map(
        (input) =>
          state.categories.find((item) => item.id === Number(input.value))
            ?.name,
      )
      .filter(Boolean)[0];
    $("[data-preview-name]").textContent =
      name || __("Your product name", "stillgrey-product-studio");
    $("[data-preview-copy]").textContent =
      shortDescription ||
      __(
        "A short product description will appear here.",
        "stillgrey-product-studio",
      );
    $("[data-preview-category]").textContent =
      category || __("Uncategorised", "stillgrey-product-studio");
    $("[data-preview-price]").textContent =
      type === "variable"
        ? stripHtml(variationPrice(state.current.variations))
        : money(salePrice || regularPrice);
    const previewImage = $("[data-preview-image]");
    previewImage.innerHTML = state.current.image
      ? `<img src="${escapeHtml(state.current.image)}" alt="">`
      : `<svg><use href="#sgps-icon-image"></use></svg>`;
    $("[data-count-for=short_description]").textContent =
      `${shortDescription.length} / 220`;
    const completeness = {
      name: Boolean(name),
      price:
        type === "variable"
          ? state.current.variations.some(
              (variation) => Number(variation.regular_price) > 0,
            )
          : Number(regularPrice) > 0,
      image: Boolean(state.current.image),
      category: Boolean(category),
    };
    Object.entries(completeness).forEach(([key, complete]) =>
      $(`[data-check="${key}"]`).classList.toggle("is-complete", complete),
    );
  }

  function setDirty(dirty) {
    state.dirty = dirty;
    const status = $(".sgps-editor-bar__status");
    status.classList.toggle("is-saved", !dirty);
    $("[data-save-state]").textContent = dirty
      ? __("Unsaved changes", "stillgrey-product-studio")
      : __("All changes saved", "stillgrey-product-studio");
  }

  function markDirty() {
    if (!state.current) return;
    setDirty(true);
    updatePreview();
  }

  function validate(product) {
    const errors = {};
    if (!product.name)
      errors.name = __("Enter a product name.", "stillgrey-product-studio");
    const nameField = $('[name="name"]', $("[data-product-form]"));
    nameField.setAttribute("aria-invalid", errors.name ? "true" : "false");
    $("[data-error-for=name]").textContent = errors.name || "";
    if (errors.name) nameField.focus();

    const skuOwners = [
      ...(product.sku
        ? [
            {
              sku: product.sku,
              label: __("Product SKU", "stillgrey-product-studio"),
            },
          ]
        : []),
      ...(product.variations || [])
        .filter((variation) => variation.sku)
        .map((variation) => ({
          sku: variation.sku,
          label: variationTitle(variation),
        })),
    ];
    const seenSkus = new Map();
    for (const owner of skuOwners) {
      const key = owner.sku.toLocaleLowerCase();
      if (seenSkus.has(key)) {
        /* translators: 1: SKU value, 2: first product or variation, 3: second product or variation. */
        notify(
          sprintf(
            __(
              'SKU "%1$s" is used by both %2$s and %3$s. Every SKU must be unique.',
              "stillgrey-product-studio",
            ),
            owner.sku,
            seenSkus.get(key),
            owner.label,
          ),
          "error",
        );
        return false;
      }
      seenSkus.set(key, owner.label);
    }

    if (config.tierPricingAvailable) {
      const tierGroups = [
        {
          name: __("product", "stillgrey-product-studio"),
          tiers:
            product.tier_pricing_type === "percentage"
              ? []
              : product.tier_prices || [],
        },
      ].concat(
        (product.variations || []).map((variation) => ({
          name: variationTitle(variation),
          tiers:
            variation.tier_pricing_type === "percentage"
              ? []
              : variation.tier_prices || [],
        })),
      );
      for (const group of tierGroups) {
        const quantities = new Set();
        for (const tier of group.tiers) {
          const minimum = Number(tier.min_quantity);
          const rawPrice = String(tier.unit_price).replace(",", ".");
          const price = Number(rawPrice);
          if (
            !Number.isInteger(minimum) ||
            minimum < 2 ||
            !/^\d+(?:\.\d+)?$/.test(rawPrice) ||
            !Number.isFinite(price) ||
            price <= 0
          ) {
            /* translators: %s: product or variation name. */
            notify(
              sprintf(
                __(
                  "Complete every tier for %s: minimum quantity must be 2 or more and price must be above zero.",
                  "stillgrey-product-studio",
                ),
                group.name,
              ),
              "error",
            );
            return false;
          }
          if (quantities.has(minimum)) {
            /* translators: 1: repeated minimum quantity, 2: product or variation name. */
            notify(
              sprintf(
                __(
                  "Quantity %1$d is repeated in tier pricing for %2$s.",
                  "stillgrey-product-studio",
                ),
                minimum,
                group.name,
              ),
              "error",
            );
            return false;
          }
          quantities.add(minimum);
        }
      }
    }
    return Object.keys(errors).length === 0;
  }

  async function saveProduct(status) {
    if (state.saving) return;
    const product = readProductForm();
    product.status = status;
    if (!validate(product)) return;
    state.saving = true;
    $$('[data-action="save-draft"], [data-action="publish-product"]').forEach(
      (button) => {
        button.disabled = true;
      },
    );
    $("[data-save-state]").textContent = __(
      "Saving…",
      "stillgrey-product-studio",
    );
    try {
      const result = await api("save_product", {
        ...product,
        include_counts: true,
      });
      state.tags = result.tags || state.tags;
      state.current = normaliseProduct(result.product);
      const existing = state.products.findIndex(
        (item) => Number(item.id) === Number(result.summary.id),
      );
      const matchesStatus = matchesStatusFilter(result.summary, state.status);
      if (existing >= 0 && matchesStatus)
        state.products[existing] = result.summary;
      else if (existing >= 0) state.products.splice(existing, 1);
      else if (matchesStatus) state.products.unshift(result.summary);
      if (result.counts) {
        state.counts = result.counts;
        renderCounts();
      }
      fillProductForm(state.current);
      renderProducts();
      /* translators: %s: store name. */
      notify(
        status === "publish"
          ? sprintf(
              __("Product is live on %s.", "stillgrey-product-studio"),
              config.siteName || __("your store", "stillgrey-product-studio"),
            )
          : __("Draft saved.", "stillgrey-product-studio"),
      );
    } catch (error) {
      notify(error.message, "error");
      setDirty(true);
    } finally {
      state.saving = false;
      $$('[data-action="save-draft"], [data-action="publish-product"]').forEach(
        (button) => {
          button.disabled = false;
        },
      );
    }
  }

  async function openProduct(id) {
    $("[data-page-title]").textContent = __(
      "Loading product…",
      "stillgrey-product-studio",
    );
    try {
      const result = await api("get_product", { id });
      fillProductForm(result.product);
      setView("editor");
      $("[data-page-title]").textContent = __(
        "Edit product",
        "stillgrey-product-studio",
      );
    } catch (error) {
      notify(error.message, "error");
      setView("products");
    }
  }

  async function deleteProduct(id, name, button) {
    /* translators: %s: product name. */
    const confirmation = sprintf(
      __("Delete %s? It will be moved to Trash.", "stillgrey-product-studio"),
      name || __("this product", "stillgrey-product-studio"),
    );
    if (!window.confirm(confirmation)) return;

    button.disabled = true;
    try {
      const result = await api("delete_product", { id });
      if (result.counts) {
        state.counts = result.counts;
        renderCounts();
      }
      state.products = state.products.filter(
        (product) => Number(product.id) !== Number(id),
      );
      if (!state.products.length && state.page > 1) state.page -= 1;
      renderProducts();
      await loadProducts(false);
      notify(
        result.message ||
          __("Product moved to Trash.", "stillgrey-product-studio"),
      );
    } catch (error) {
      button.disabled = false;
      notify(error.message, "error");
    }
  }

  let latestListRequest = 0;

  async function loadProducts(includeCounts = true) {
    const request = ++latestListRequest;
    const list = $("[data-product-list]");
    list.innerHTML = `<div class="sgps-skeleton-row"></div><div class="sgps-skeleton-row"></div><div class="sgps-skeleton-row"></div>`;
    try {
      const result = await api("list_products", {
        page: state.page,
        per_page: 30,
        status: state.status,
        category: state.category,
        search: state.search,
        include_counts: includeCounts,
      });
      if (request !== latestListRequest) return;
      state.products = result.products || [];
      state.page = Number(result.page || 1);
      state.pages = Number(result.pages || 1);
      if (result.counts) {
        state.counts = result.counts;
        renderCounts();
      }
      renderProducts();
    } catch (error) {
      if (request !== latestListRequest) return;
      notify(error.message, "error");
      list.innerHTML = `
        <div class="sgps-empty">
          <h3>${escapeHtml(__("Could not load products", "stillgrey-product-studio"))}</h3>
          <p>${escapeHtml(error.message)}</p>
          <button class="sgps-button sgps-button--quiet" type="button" data-action="refresh-products">
            ${escapeHtml(__("Try again", "stillgrey-product-studio"))}
          </button>
        </div>
      `;
    }
  }

  function chooseMedia(multiple) {
    if (window.wp?.media) {
      const frame = window.wp.media({
        title: multiple
          ? __("Choose gallery photos", "stillgrey-product-studio")
          : __("Choose main product image", "stillgrey-product-studio"),
        button: {
          text: multiple
            ? __("Add photos", "stillgrey-product-studio")
            : __("Use this photo", "stillgrey-product-studio"),
        },
        multiple,
      });
      frame.on("select", () => {
        const selected = frame.state().get("selection").toJSON();
        if (multiple) {
          selected.forEach((attachment) =>
            state.current.gallery.push({
              id: attachment.id,
              url: attachment.sizes?.thumbnail?.url || attachment.url,
            }),
          );
          state.current.gallery_image_ids = state.current.gallery.map(
            (image) => image.id,
          );
        } else if (selected[0]) {
          state.current.image_id = selected[0].id;
          state.current.image =
            selected[0].sizes?.large?.url ||
            selected[0].sizes?.full?.url ||
            selected[0].url;
        }
        renderMedia();
        markDirty();
      });
      frame.open();
      return;
    }
    const input = document.createElement("input");
    input.type = "file";
    input.accept = "image/*";
    input.multiple = multiple;
    input.addEventListener("change", () => {
      Array.from(input.files || []).forEach((file, index) => {
        const image = { id: 0, url: URL.createObjectURL(file) };
        if (multiple) state.current.gallery.push(image);
        else if (index === 0) {
          state.current.image_id = 0;
          state.current.image = image.url;
        }
      });
      renderMedia();
      markDirty();
    });
    input.click();
  }

  function chooseVariationImage(index) {
    syncVariationsFromDom();
    const variation = state.current.variations[index];
    if (!variation) return;

    const applyImage = (id, url) => {
      variation.image_id = Number(id || 0);
      variation.image = url || "";
      renderVariations();
      markDirty();
    };

    if (window.wp?.media) {
      const frame = window.wp.media({
        title: __("Choose variation image", "stillgrey-product-studio"),
        button: { text: __("Use this photo", "stillgrey-product-studio") },
        library: { type: "image" },
        multiple: false,
      });
      frame.on("select", () => {
        const attachment = frame.state().get("selection").first()?.toJSON();
        if (!attachment) return;
        applyImage(
          attachment.id,
          attachment.sizes?.thumbnail?.url || attachment.url,
        );
      });
      frame.open();
      return;
    }

    const input = document.createElement("input");
    input.type = "file";
    input.accept = "image/*";
    input.addEventListener("change", () => {
      const file = input.files?.[0];
      if (file) applyImage(0, URL.createObjectURL(file));
    });
    input.click();
  }

  async function init() {
    try {
      const data = await api("bootstrap");
      state.products = data.products || [];
      state.categories = data.categories || [];
      state.tags = data.tags || [];
      state.shippingClasses = data.shipping_classes || [];
      state.templates = data.templates || [];
      state.counts = data.counts || {};
      state.page = Number(data.page || 1);
      state.pages = Number(data.pages || 1);
      populateCategories();
      renderTagPicker();
      populateShippingClasses();
      renderCounts();
      renderProducts();
      renderTemplates();
    } catch (error) {
      notify(error.message, "error");
      $("[data-product-list]").innerHTML =
        `<div class="sgps-empty"><h3>${escapeHtml(__("WooCommerce connection unavailable", "stillgrey-product-studio"))}</h3><p>${escapeHtml(error.message)}</p></div>`;
    }
  }

  const searchProducts = debounce(() => {
    state.search = $("[data-global-search] input").value.trim();
    state.page = 1;
    loadProducts(false);
  }, 320);

  app.addEventListener("click", (event) => {
    const actionTarget = event.target.closest("[data-action]");
    if (actionTarget) {
      const action = actionTarget.dataset.action;
      if (action === "new-product") {
        fillProductForm(blankProduct());
        setView("editor");
      }
      if (action === "show-templates") showTemplates();
      if (action === "close-templates") closeTemplates();
      if (action === "back-to-products") returnToProducts();
      if (action === "edit-product") openProduct(actionTarget.dataset.id);
      if (action === "delete-product") {
        deleteProduct(
          actionTarget.dataset.id,
          actionTarget.dataset.name,
          actionTarget,
        );
      }
      if (action === "refresh-products") loadProducts(true);
      if (action === "save-draft") saveProduct("draft");
      if (action === "publish-product") saveProduct("publish");
      if (action === "add-category") addCategoryFromInput();
      if (action === "add-tag") addTagFromInput();
      if (action === "add-attribute") {
        syncAttributesFromDom();
        state.current.attributes.push({
          name: "",
          slug: "",
          values: [],
          visible: true,
          variation: true,
        });
        renderAttributes();
        $$("[data-attribute-index] input")[
          state.current.attributes.length * 2 - 2
        ]?.focus();
        markDirty();
      }
      if (action === "remove-attribute") {
        syncAttributesFromDom();
        state.current.attributes.splice(Number(actionTarget.dataset.index), 1);
        renderAttributes();
        markDirty();
      }
      if (action === "generate-variations") generateVariations();
      if (action === "remove-variation") {
        syncVariationsFromDom();
        state.current.variations.splice(Number(actionTarget.dataset.index), 1);
        renderVariations();
        markDirty();
      }
      if (action === "add-product-tier") {
        syncProductTiersFromDom();
        state.current.tier_prices.push({ min_quantity: "", unit_price: "" });
        renderProductTiers();
        $(
          '[data-product-tiers] [data-tier-index]:last-child [data-tier-field="min_quantity"]',
        )?.focus();
        markDirty();
      }
      if (action === "remove-product-tier") {
        syncProductTiersFromDom();
        state.current.tier_prices.splice(
          Number(actionTarget.dataset.removeTierIndex),
          1,
        );
        renderProductTiers();
        markDirty();
      }
      if (action === "add-variation-tier") {
        syncVariationsFromDom();
        const variationIndex = Number(actionTarget.dataset.variationOwnerIndex);
        state.current.variations[variationIndex].tier_prices.push({
          min_quantity: "",
          unit_price: "",
        });
        renderVariations();
        $(
          `[data-variation-index="${variationIndex}"] [data-tier-index]:last-child [data-tier-field="min_quantity"]`,
        )?.focus();
        markDirty();
      }
      if (action === "remove-variation-tier") {
        syncVariationsFromDom();
        const variationIndex = Number(actionTarget.dataset.variationOwnerIndex);
        state.current.variations[variationIndex].tier_prices.splice(
          Number(actionTarget.dataset.removeTierIndex),
          1,
        );
        renderVariations();
        markDirty();
      }
      if (action === "choose-main-image") chooseMedia(false);
      if (action === "choose-gallery") chooseMedia(true);
      if (action === "choose-variation-image") {
        chooseVariationImage(Number(actionTarget.dataset.index));
      }
      if (action === "remove-gallery-image") {
        state.current.gallery.splice(Number(actionTarget.dataset.index), 1);
        state.current.gallery_image_ids = state.current.gallery.map(
          (image) => image.id,
        );
        renderMedia();
        markDirty();
      }
      if (action === "format-description") {
        const surface = $("[data-description-editor]");
        surface.focus();
        document.execCommand(
          actionTarget.dataset.command,
          false,
          actionTarget.dataset.commandValue || null,
        );
        syncDescriptionEditor();
        markDirty();
      }
    }
    const viewTarget = event.target.closest("[data-view]");
    if (viewTarget?.dataset.view === "products") returnToProducts();
    const templateTarget = event.target.closest("[data-template-id]");
    if (templateTarget) applyTemplate(templateTarget.dataset.templateId);
    const statusTarget = event.target.closest("[data-status]");
    if (statusTarget) {
      state.status = statusTarget.dataset.status;
      $$("[data-status]").forEach((button) => {
        const isActive = button.dataset.status === state.status;
        button.classList.toggle("is-active", isActive);
        button.setAttribute("aria-pressed", String(isActive));
      });
      state.page = 1;
      loadProducts();
    }
    const pageTarget = event.target.closest("[data-page-direction]");
    if (pageTarget) {
      state.page += pageTarget.dataset.pageDirection === "next" ? 1 : -1;
      loadProducts();
    }
  });

  $("[data-product-form]").addEventListener("input", (event) => {
    if (event.target.name === "type") toggleProductType();
    if (event.target.closest?.("[data-description-editor]"))
      syncDescriptionEditor();
    if (event.target.matches?.('[data-tier-field="min_quantity"]')) {
      const row = event.target.closest("[data-tier-index]");
      $(".sgps-tier-summary", row).textContent = tierSummary(
        event.target.value,
      );
    }
    markDirty();
  });
  $("[data-product-form]").addEventListener("change", markDirty);
  $("[data-new-tag-input]").addEventListener("keydown", (event) => {
    if (event.key !== "Enter") return;
    event.preventDefault();
    addTagFromInput();
  });
  $("[data-tag-search]").addEventListener("input", filterTags);
  $('[name="featured"]', $(".sgps-editor-rail")).addEventListener(
    "change",
    markDirty,
  );
  $("[data-global-search] input").addEventListener("input", searchProducts);
  $("[data-filter-category]").addEventListener("change", (event) => {
    state.category = event.target.value;
    state.page = 1;
    loadProducts();
  });
  document.addEventListener("keydown", (event) => {
    if (
      event.key === "/" &&
      state.view === "products" &&
      !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)
    ) {
      event.preventDefault();
      $("[data-global-search] input").focus();
    }
    if (event.key === "Escape" && !$("[data-template-modal]").hidden)
      closeTemplates();
    if (
      (event.ctrlKey || event.metaKey) &&
      event.key.toLowerCase() === "s" &&
      state.view === "editor"
    ) {
      event.preventDefault();
      saveProduct(state.current?.status === "publish" ? "publish" : "draft");
    }
  });
  window.addEventListener("beforeunload", (event) => {
    if (!state.dirty) return;
    event.preventDefault();
    event.returnValue = "";
  });

  init();
})();
