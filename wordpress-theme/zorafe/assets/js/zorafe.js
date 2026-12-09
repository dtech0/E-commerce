(function () {
  "use strict";

  const cfg = window.zorafeConfig || { ajaxUrl: "", nonce: "", checkoutUrl: "/checkout/" };

  // 1. Mobile Drawer Menu & Search Bar
  const mobileDrawer = document.getElementById("zorafe-mobile-drawer");
  const mobileOpen = document.getElementById("zorafe-mobile-menu-open");
  const mobileClose = document.getElementById("zorafe-mobile-menu-close");
  const mobileBackdrop = document.getElementById("zorafe-mobile-backdrop");

  if (mobileOpen && mobileDrawer) {
    mobileOpen.addEventListener("click", () => mobileDrawer.classList.remove("hidden"));
  }
  [mobileClose, mobileBackdrop].forEach((el) => {
    if (el && mobileDrawer) {
      el.addEventListener("click", () => mobileDrawer.classList.add("hidden"));
    }
  });

  const searchToggle = document.getElementById("zorafe-search-toggle");
  const searchBar = document.getElementById("zorafe-search-bar");
  if (searchToggle && searchBar) {
    searchToggle.addEventListener("click", () => searchBar.classList.toggle("hidden"));
  }

  // 2. Smooth 500ms Slide-Over Cart & SHOP THIS Drawers
  const cartDrawer = document.getElementById("zorafe-cart-drawer");
  const cartBackdrop = document.getElementById("zorafe-cart-backdrop");
  const cartPanel = document.getElementById("zorafe-cart-panel");

  const shopThisDrawer = document.getElementById("zorafe-shop-this-drawer");
  const shopThisBackdrop = document.getElementById("zorafe-shop-this-backdrop");
  const shopThisPanel = document.getElementById("zorafe-shop-this-panel");

  function setDrawerOpenState(drawer, backdrop, panel, isOpen) {
    if (!drawer || !backdrop || !panel) return;
    if (isOpen) {
      drawer.classList.remove("pointer-events-none", "invisible");
      drawer.classList.add("pointer-events-auto", "visible");
      backdrop.classList.remove("opacity-0");
      backdrop.classList.add("opacity-100");
      panel.classList.remove("translate-x-full");
      panel.classList.add("translate-x-0");
      drawer.setAttribute("aria-hidden", "false");
    } else {
      drawer.classList.add("pointer-events-none", "invisible");
      drawer.classList.remove("pointer-events-auto", "visible");
      backdrop.classList.add("opacity-0");
      backdrop.classList.remove("opacity-100");
      panel.classList.add("translate-x-full");
      panel.classList.remove("translate-x-0");
      drawer.setAttribute("aria-hidden", "true");
    }
  }

  function closeShopThisDrawer(keepLocked) {
    setDrawerOpenState(shopThisDrawer, shopThisBackdrop, shopThisPanel, false);
    if (!keepLocked) {
      document.body.style.overflow = "";
    }
  }

  function formatTkNumber(amount) {
    return (
      "Tk " +
      Number(amount || 0).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })
    );
  }

  function syncShopThisSummary() {
    if (!shopThisPanel) return;
    const activeSet = shopThisPanel.querySelector("[data-shop-this-set]:not(.hidden)");
    const totalEl = document.getElementById("zorafe-st-total");
    const addAllBtn = shopThisPanel.querySelector("[data-zorafe-shop-this-add-all]");

    let selectedCount = 0;
    let totalAmount = 0;
    if (activeSet) {
      activeSet.querySelectorAll("[data-zorafe-st-card]").forEach((card) => {
        const cb = card.querySelector("[data-zorafe-st-check]");
        if (cb && cb.checked && !cb.disabled) {
          selectedCount++;
          totalAmount += parseFloat(card.getAttribute("data-price-num") || "0") || 0;
        }
      });
    }
    if (totalEl) {
      totalEl.textContent = formatTkNumber(totalAmount);
    }
    if (addAllBtn) {
      addAllBtn.disabled = selectedCount === 0;
      addAllBtn.innerHTML = 'ADD SELECTED TO BAG (<span id="zorafe-st-sel-count">' + String(selectedCount) + "</span>)";
    }
  }

  function openShopThisDrawer(setIdx) {
    if (!shopThisDrawer || !shopThisBackdrop || !shopThisPanel) return;
    setDrawerOpenState(cartDrawer, cartBackdrop, cartPanel, false);
    const notice = document.getElementById("zorafe-shop-this-notice");
    if (notice) {
      notice.textContent = "";
      notice.classList.add("hidden");
    }
    const targetIdx = String(setIdx || "0");
    const headingEl = shopThisPanel.querySelector("[data-zorafe-st-heading]");
    shopThisPanel.querySelectorAll("[data-shop-this-set]").forEach((setEl) => {
      const match = setEl.getAttribute("data-shop-this-set") === targetIdx;
      setEl.classList.toggle("hidden", !match);
      if (match && headingEl) {
        headingEl.textContent = setEl.getAttribute("data-heading") || "COMPLETE THE LOOK";
      }
    });
    syncShopThisSummary();
    setDrawerOpenState(shopThisDrawer, shopThisBackdrop, shopThisPanel, true);
    document.body.style.overflow = "hidden";
  }

  function openCartDrawer() {
    if (!cartDrawer || !cartBackdrop || !cartPanel) return;
    closeShopThisDrawer(true);
    setDrawerOpenState(cartDrawer, cartBackdrop, cartPanel, true);
    document.body.style.overflow = "hidden";
    if (typeof window.zorafeCheckLiveStock === "function") {
      window.zorafeCheckLiveStock();
    }
  }

  function closeCartDrawer() {
    setDrawerOpenState(cartDrawer, cartBackdrop, cartPanel, false);
    document.body.style.overflow = "";
  }

  document.addEventListener("click", (e) => {
    const openShopThisBtn = e.target.closest("[data-zorafe-open-shop-this]");
    if (openShopThisBtn) {
      openShopThisDrawer(openShopThisBtn.getAttribute("data-zorafe-open-shop-this"));
      return;
    }
    const closeShopThisBtn = e.target.closest("[data-zorafe-close-shop-this]");
    if (closeShopThisBtn || e.target === shopThisBackdrop) {
      closeShopThisDrawer(false);
      return;
    }
    const openBtn = e.target.closest("[data-zorafe-open-cart]");
    if (openBtn) {
      openCartDrawer();
      return;
    }
    const closeBtn = e.target.closest("[data-zorafe-close-cart]");
    if (closeBtn || e.target === cartBackdrop) {
      closeCartDrawer();
      return;
    }
  });

  window.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      closeCartDrawer();
      closeShopThisDrawer(false);
      closeQuickAddModal();
    }
  });

  // Centered QUICK ADD (+) Modal State & Helpers
  const qaModal = document.getElementById("zorafe-quick-add-modal");
  let qaDataMap = null;
  const qaState = {
    productId: 0,
    variationId: 0,
    size: "",
    attrKey: "attribute_size",
    hasMultiSizes: false,
    sizeChosen: false,
  };

  function getQuickAddDataMap() {
    if (qaDataMap) return qaDataMap;
    const rawEl = document.getElementById("zorafe-qa-data");
    if (!rawEl) {
      qaDataMap = {};
      return qaDataMap;
    }
    try {
      qaDataMap = JSON.parse(rawEl.textContent || "{}") || {};
    } catch (e) {
      qaDataMap = {};
    }
    return qaDataMap;
  }

  function closeQuickAddModal() {
    if (!qaModal || qaModal.classList.contains("hidden")) return;
    qaModal.classList.add("hidden");
    qaModal.setAttribute("aria-hidden", "true");
    document.body.style.overflow = "";
  }

  function openQuickAddModal(productId) {
    const map = getQuickAddDataMap();
    const prod = map ? map[String(productId)] : null;
    if (!qaModal || !prod) return false;

    const mainImg = document.getElementById("zorafe-qa-main-img");
    const thumbsWrap = document.getElementById("zorafe-qa-thumbs");
    const titleEl = document.getElementById("zorafe-qa-title");
    const priceEl = document.getElementById("zorafe-qa-price");
    const regEl = document.getElementById("zorafe-qa-regular");
    const szLabel = document.getElementById("zorafe-qa-size-label");
    const pillsWrap = document.getElementById("zorafe-qa-pills");
    const hintEl = document.getElementById("zorafe-qa-hint");
    const noticeEl = document.getElementById("zorafe-qa-notice");
    const addBtn = document.getElementById("zorafe-qa-add-btn");
    const fullLink = document.getElementById("zorafe-qa-full-link");

    const imgs = Array.isArray(prod.images) && prod.images.length ? prod.images : [];
    if (mainImg && imgs[0]) {
      mainImg.src = imgs[0].full || imgs[0].thumb || "";
      mainImg.alt = prod.title || "";
    }
    if (thumbsWrap) {
      thumbsWrap.innerHTML = "";
      if (imgs.length > 1) {
        imgs.forEach((im, idx) => {
          const btn = document.createElement("button");
          btn.type = "button";
          btn.className = "zorafe-qa-thumb-btn" + (idx === 0 ? " is-active" : "");
          btn.setAttribute("data-zorafe-qa-thumb", im.full || im.thumb || "");
          const imgNode = document.createElement("img");
          imgNode.src = im.thumb || im.full || "";
          imgNode.alt = prod.title || "";
          btn.appendChild(imgNode);
          thumbsWrap.appendChild(btn);
        });
        thumbsWrap.classList.remove("hidden");
      } else {
        thumbsWrap.classList.add("hidden");
      }
    }

    if (titleEl) titleEl.textContent = prod.title || "";
    if (priceEl) priceEl.textContent = prod.price_fmt || "";
    if (regEl) {
      if (prod.regular_fmt) {
        regEl.textContent = prod.regular_fmt;
        regEl.classList.remove("hidden");
      } else {
        regEl.classList.add("hidden");
      }
    }
    if (fullLink) fullLink.href = prod.url || "#";
    if (noticeEl) {
      noticeEl.textContent = "";
      noticeEl.classList.add("hidden");
    }
    if (hintEl) {
      hintEl.classList.add("hidden");
      hintEl.classList.remove("is-error");
    }

    const sizes = Array.isArray(prod.sizes) ? prod.sizes : [];
    const hasMulti = sizes.length > 1;
    qaState.productId = prod.id;
    qaState.hasMultiSizes = hasMulti;

    if (pillsWrap) pillsWrap.innerHTML = "";

    if (hasMulti) {
      qaState.variationId = 0;
      qaState.size = "";
      qaState.attrKey = (sizes[0] && sizes[0].attr_key) || "attribute_size";
      qaState.sizeChosen = false;
      if (szLabel) {
        szLabel.textContent = prod.in_stock ? "SELECT" : "SOLD OUT";
        szLabel.classList.remove("is-chosen");
      }
      if (pillsWrap) {
        pillsWrap.classList.remove("hidden");
        sizes.forEach((opt) => {
          const b = document.createElement("button");
          b.type = "button";
          b.setAttribute("data-zorafe-qa-size", "1");
          b.setAttribute("data-variation-id", String(opt.variation_id || 0));
          b.setAttribute("data-size", String(opt.raw_value || ""));
          b.setAttribute("data-size-label", String(opt.label || opt.raw_value || ""));
          b.setAttribute("data-attr-key", String(opt.attr_key || "attribute_size"));
          b.setAttribute("data-price", String(opt.price_fmt || prod.price_fmt || ""));
          b.setAttribute("data-regular", String(opt.regular_fmt || ""));
          b.textContent = String(opt.label || opt.raw_value || "");
          b.className = "zorafe-st-pill" + (!opt.in_stock ? " is-oos" : "");
          if (!opt.in_stock) b.disabled = true;
          pillsWrap.appendChild(b);
        });
      }
    } else {
      const single = sizes[0] || { label: "One Size", raw_value: "One Size", attr_key: "attribute_size", variation_id: 0 };
      qaState.variationId = single.variation_id || 0;
      qaState.size = single.raw_value || "One Size";
      qaState.attrKey = single.attr_key || "attribute_size";
      qaState.sizeChosen = true;
      if (szLabel) {
        szLabel.textContent = single.label || "One Size";
        szLabel.classList.add("is-chosen");
      }
      if (pillsWrap) pillsWrap.classList.add("hidden");
    }

    if (addBtn) {
      addBtn.disabled = !prod.in_stock;
      addBtn.textContent = prod.in_stock ? "ADD TO BAG" : "SOLD OUT";
    }

    qaModal.classList.remove("hidden");
    qaModal.setAttribute("aria-hidden", "false");
    document.body.style.overflow = "hidden";
    return true;
  }

  function updateCartBadges(count) {
    ["zorafe-header-cart-badge", "zorafe-mobile-cart-badge"].forEach((id) => {
      const badge = document.getElementById(id);
      if (!badge) return;
      badge.textContent = String(count);
      if (count > 0) {
        badge.classList.remove("hidden");
        badge.classList.add("flex");
      } else {
        badge.classList.add("hidden");
        badge.classList.remove("flex");
      }
    });
  }

  async function postAjax(action, payload) {
    const body = new URLSearchParams({
      action,
      nonce: cfg.nonce,
      ...payload,
    });
    const res = await fetch(cfg.ajaxUrl, {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded; charset=UTF-8" },
      body: body.toString(),
    });
    return res.json();
  }

  function formatTkBdt(amount) {
    return (
      "Tk " +
      Number(amount || 0).toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      }) +
      " BDT"
    );
  }

  let persistSelectionTimer = null;

  function syncCartSelectionUI(shouldPersist) {
    if (!cartPanel) return;
    const rows = Array.from(cartPanel.querySelectorAll("[data-zorafe-cart-row]"));
    const selectAll = document.getElementById("zorafe-cart-select-all");
    const summaryEl = document.getElementById("zorafe-cart-selected-summary");
    const subtotalEl = document.getElementById("zorafe-drawer-subtotal");
    const checkoutBtn = document.getElementById("zorafe-drawer-checkout-btn");

    let selectedRows = 0;
    let selectedSubtotal = 0;
    const unselectedKeys = [];

    rows.forEach((row) => {
      const cb = row.querySelector("[data-zorafe-item-check]");
      const key = row.getAttribute("data-key") || "";
      const lineTotal = parseFloat(row.getAttribute("data-line-total") || "0") || 0;
      const isChecked = cb ? cb.checked : true;

      row.classList.toggle("is-unselected", !isChecked);
      if (isChecked) {
        selectedRows++;
        selectedSubtotal += lineTotal;
      } else if (key) {
        unselectedKeys.push(key);
      }
    });

    if (selectAll) {
      selectAll.checked = rows.length > 0 && selectedRows === rows.length;
      selectAll.indeterminate = selectedRows > 0 && selectedRows < rows.length;
    }
    if (summaryEl) {
      summaryEl.textContent = `${selectedRows} of ${rows.length} selected`;
    }
    if (subtotalEl) {
      subtotalEl.textContent = formatTkBdt(selectedSubtotal);
    }
    if (checkoutBtn) {
      checkoutBtn.disabled = selectedRows <= 0;
      checkoutBtn.textContent =
        selectedRows > 0 ? `CHECK OUT (${selectedRows})` : "SELECT ITEMS TO CHECK OUT";
    }

    if (shouldPersist) {
      clearTimeout(persistSelectionTimer);
      persistSelectionTimer = setTimeout(() => {
        postAjax("zorafe_sync_cart_selection", {
          unselected_keys: unselectedKeys.join(","),
        }).catch(() => {});
      }, 150);
    }
  }

  function applyDrawerResponse(json) {
    if (!json || !json.data) return;
    if (typeof json.data.cartCount === "number") {
      updateCartBadges(json.data.cartCount);
    }
    if (json.data.drawerHtml && cartPanel) {
      cartPanel.innerHTML = json.data.drawerHtml;
    }
    if (!json.success && json.data.message) {
      const notice = document.getElementById("zorafe-drawer-notice");
      if (notice) {
        notice.textContent = json.data.message;
        notice.classList.remove("hidden");
      }
    }
    syncCartSelectionUI(false);
    const pathClean = window.location.pathname.replace(/\/+$/, "");
    const onCheckout = Boolean(
      document.querySelector("form.woocommerce-checkout, .wc-block-checkout") ||
        pathClean.endsWith("/checkout")
    );
    if (onCheckout && window.jQuery) {
      window.jQuery(document.body).trigger("update_checkout");
    }
  }

  // Open Cart Drawer automatically when redirected from /cart/?open_cart=1 (standalone cart disabled)
  const initialParams = new URLSearchParams(window.location.search);
  if (initialParams.get("open_cart") === "1") {
    initialParams.delete("open_cart");
    const cleanSearch = initialParams.toString();
    const cleanUrl =
      window.location.pathname + (cleanSearch ? "?" + cleanSearch : "") + window.location.hash;
    window.history.replaceState({}, "", cleanUrl);
    setTimeout(openCartDrawer, 80);
  }
  syncCartSelectionUI(false);

  // Quick Add (+ on Features Video), SHOP THIS drawer controls, Qty +/- & Selected-Items Checkout
  document.addEventListener("change", (e) => {
    const stCheck = e.target.closest("[data-zorafe-st-check]");
    if (stCheck) {
      const card = stCheck.closest("[data-zorafe-st-card]");
      if (card && !stCheck.checked) {
        const hint = card.querySelector("[data-st-size-hint]");
        if (hint) hint.classList.remove("is-error");
      }
      syncShopThisSummary();
    }
  });

  document.addEventListener("click", async (e) => {
    const stSizeBtn = e.target.closest("[data-zorafe-st-size]");
    if (stSizeBtn && !stSizeBtn.disabled) {
      const card = stSizeBtn.closest("[data-zorafe-st-card]");
      if (!card) return;
      card.querySelectorAll("[data-zorafe-st-size]").forEach((btn) => {
        if (!btn.disabled) {
          btn.classList.toggle("is-selected", btn === stSizeBtn);
        }
      });
      card.setAttribute("data-variation-id", stSizeBtn.getAttribute("data-variation-id") || "0");
      card.setAttribute("data-size", stSizeBtn.getAttribute("data-size") || "");
      card.setAttribute("data-attr-key", stSizeBtn.getAttribute("data-attr-key") || "attribute_size");
      card.setAttribute("data-size-chosen", "1");

      const pNum = stSizeBtn.getAttribute("data-price-num");
      if (pNum) card.setAttribute("data-price-num", pNum);

      const szLabel = card.querySelector("[data-st-size-label]");
      if (szLabel) {
        szLabel.textContent = stSizeBtn.getAttribute("data-size-label") || stSizeBtn.getAttribute("data-size") || "";
        szLabel.classList.add("is-chosen");
      }

      const hint = card.querySelector("[data-st-size-hint]");
      if (hint) {
        hint.classList.add("hidden");
        hint.classList.remove("is-error");
      }

      const cb = card.querySelector("[data-zorafe-st-check]");
      if (cb && !cb.disabled) {
        cb.checked = true;
      }

      const priceEl = card.querySelector("[data-st-price]");
      const regEl = card.querySelector("[data-st-regular]");
      const pFmt = stSizeBtn.getAttribute("data-price");
      const rFmt = stSizeBtn.getAttribute("data-regular");
      if (priceEl && pFmt) priceEl.textContent = pFmt;
      if (regEl) {
        if (rFmt) {
          regEl.textContent = rFmt;
          regEl.classList.remove("hidden");
        } else {
          regEl.classList.add("hidden");
        }
      }

      const notice = document.getElementById("zorafe-shop-this-notice");
      if (notice) notice.classList.add("hidden");
      syncShopThisSummary();
      return;
    }

    const stAddAllBtn = e.target.closest("[data-zorafe-shop-this-add-all]");
    if (stAddAllBtn && !stAddAllBtn.disabled && shopThisPanel) {
      const activeSet = shopThisPanel.querySelector("[data-shop-this-set]:not(.hidden)");
      const notice = document.getElementById("zorafe-shop-this-notice");
      if (notice) notice.classList.add("hidden");
      if (!activeSet) return;

      const items = [];
      let missingCard = null;
      activeSet.querySelectorAll("[data-zorafe-st-card]").forEach((card) => {
        const cb = card.querySelector("[data-zorafe-st-check]");
        if (!cb || !cb.checked || cb.disabled) return;

        if (card.getAttribute("data-size-chosen") !== "1") {
          const hint = card.querySelector("[data-st-size-hint]");
          if (hint) {
            hint.classList.remove("hidden");
            hint.classList.add("is-error");
          }
          if (!missingCard) missingCard = card;
          return;
        }

        items.push({
          product_id: card.getAttribute("data-product-id") || "0",
          variation_id: card.getAttribute("data-variation-id") || "0",
          size: card.getAttribute("data-size") || "",
          attr_key: card.getAttribute("data-attr-key") || "attribute_size",
          quantity: 1,
        });
      });

      if (missingCard) {
        if (notice) {
          notice.textContent = "Please select a size for every checked item before adding to bag.";
          notice.classList.remove("hidden");
        }
        missingCard.scrollIntoView({ behavior: "smooth", block: "nearest" });
        return;
      }

      if (items.length === 0) return;

      const origHtml = stAddAllBtn.innerHTML;
      stAddAllBtn.disabled = true;
      stAddAllBtn.textContent = "ADDING TO BAG...";
      try {
        const json = await postAjax("zorafe_add_bundle_to_cart", {
          items: JSON.stringify(items),
        });
        applyDrawerResponse(json);
        if (json && json.success) {
          openCartDrawer();
        } else if (notice) {
          notice.textContent = (json && json.data && json.data.message) ? json.data.message : "Could not add selected items.";
          notice.classList.remove("hidden");
        }
      } catch (err) {
        if (notice) {
          notice.textContent = "Could not add items to bag. Please try again.";
          notice.classList.remove("hidden");
        }
      } finally {
        stAddAllBtn.disabled = false;
        stAddAllBtn.innerHTML = origHtml;
        syncShopThisSummary();
      }
      return;
    }

    const closeQaBtn = e.target.closest("[data-zorafe-close-quick-add]");
    if (closeQaBtn || (qaModal && e.target === qaModal)) {
      closeQuickAddModal();
      return;
    }

    const qaThumbBtn = e.target.closest("[data-zorafe-qa-thumb]");
    if (qaThumbBtn) {
      const mainImg = document.getElementById("zorafe-qa-main-img");
      const src = qaThumbBtn.getAttribute("data-zorafe-qa-thumb");
      if (mainImg && src) mainImg.src = src;
      const thumbsWrap = document.getElementById("zorafe-qa-thumbs");
      if (thumbsWrap) {
        thumbsWrap.querySelectorAll("[data-zorafe-qa-thumb]").forEach((btn) => {
          btn.classList.toggle("is-active", btn === qaThumbBtn);
        });
      }
      return;
    }

    const qaSizeBtn = e.target.closest("[data-zorafe-qa-size]");
    if (qaSizeBtn && !qaSizeBtn.disabled) {
      const pillsWrap = document.getElementById("zorafe-qa-pills");
      if (pillsWrap) {
        pillsWrap.querySelectorAll("[data-zorafe-qa-size]").forEach((btn) => {
          if (!btn.disabled) btn.classList.toggle("is-selected", btn === qaSizeBtn);
        });
      }
      qaState.variationId = parseInt(qaSizeBtn.getAttribute("data-variation-id") || "0", 10) || 0;
      qaState.size = qaSizeBtn.getAttribute("data-size") || "";
      qaState.attrKey = qaSizeBtn.getAttribute("data-attr-key") || "attribute_size";
      qaState.sizeChosen = true;

      const szLabel = document.getElementById("zorafe-qa-size-label");
      if (szLabel) {
        szLabel.textContent = qaSizeBtn.getAttribute("data-size-label") || qaState.size;
        szLabel.classList.add("is-chosen");
      }
      const hintEl = document.getElementById("zorafe-qa-hint");
      if (hintEl) {
        hintEl.classList.add("hidden");
        hintEl.classList.remove("is-error");
      }
      const priceEl = document.getElementById("zorafe-qa-price");
      const regEl = document.getElementById("zorafe-qa-regular");
      const pFmt = qaSizeBtn.getAttribute("data-price");
      const rFmt = qaSizeBtn.getAttribute("data-regular");
      if (priceEl && pFmt) priceEl.textContent = pFmt;
      if (regEl) {
        if (rFmt) {
          regEl.textContent = rFmt;
          regEl.classList.remove("hidden");
        } else {
          regEl.classList.add("hidden");
        }
      }
      return;
    }

    const qaAddBtn = e.target.closest("#zorafe-qa-add-btn");
    if (qaAddBtn && !qaAddBtn.disabled) {
      const hintEl = document.getElementById("zorafe-qa-hint");
      const noticeEl = document.getElementById("zorafe-qa-notice");
      if (noticeEl) noticeEl.classList.add("hidden");

      if (qaState.hasMultiSizes && !qaState.sizeChosen) {
        if (hintEl) {
          hintEl.classList.remove("hidden");
          hintEl.classList.add("is-error");
        }
        return;
      }

      const origText = qaAddBtn.textContent;
      qaAddBtn.disabled = true;
      qaAddBtn.textContent = "ADDING TO BAG...";
      try {
        const json = await postAjax("zorafe_add_to_cart", {
          product_id: String(qaState.productId || 0),
          variation_id: String(qaState.variationId || 0),
          size: qaState.size || "",
          attr_key: qaState.attrKey || "attribute_size",
          quantity: 1,
        });
        applyDrawerResponse(json);
        if (json && json.success) {
          closeQuickAddModal();
          openCartDrawer();
        } else if (noticeEl) {
          noticeEl.textContent = (json && json.data && json.data.message) ? json.data.message : "Could not add item to bag.";
          noticeEl.classList.remove("hidden");
        }
      } catch (err) {
        if (noticeEl) {
          noticeEl.textContent = "Could not add item to bag. Please try again.";
          noticeEl.classList.remove("hidden");
        }
      } finally {
        qaAddBtn.disabled = false;
        qaAddBtn.textContent = origText;
      }
      return;
    }

    const quickBtn = e.target.closest("[data-zorafe-quick-add]");
    if (quickBtn) {
      const productId = quickBtn.getAttribute("data-product-id");
      if (!productId) return;
      if (openQuickAddModal(productId)) {
        return;
      }
      const json = await postAjax("zorafe_add_to_cart", { product_id: productId, quantity: 1 });
      applyDrawerResponse(json);
      openCartDrawer();
      return;
    }

    const qtyBtn = e.target.closest("[data-zorafe-qty-btn]");
    if (qtyBtn) {
      const key = qtyBtn.getAttribute("data-key");
      const qty = qtyBtn.getAttribute("data-qty");
      if (!key) return;
      const json = await postAjax("zorafe_update_cart_qty", { cart_item_key: key, quantity: qty });
      applyDrawerResponse(json);
      return;
    }

    const drawerCheckoutBtn = e.target.closest("[data-zorafe-drawer-checkout]");
    if (drawerCheckoutBtn) {
      if (drawerCheckoutBtn.disabled || !cartPanel) return;
      const selectedKeys = [];
      cartPanel.querySelectorAll("[data-zorafe-item-check]:checked").forEach((cb) => {
        const key = cb.getAttribute("data-key");
        if (key) selectedKeys.push(key);
      });
      if (selectedKeys.length === 0) {
        syncCartSelectionUI(false);
        return;
      }

      const origText = drawerCheckoutBtn.textContent;
      drawerCheckoutBtn.disabled = true;
      drawerCheckoutBtn.textContent = "PREPARING CHECKOUT...";
      try {
        const json = await postAjax("zorafe_prepare_selected_checkout", {
          selected_keys: selectedKeys.join(","),
        });
        if (json && json.success && json.data && json.data.checkoutUrl) {
          window.location.href = json.data.checkoutUrl;
          return;
        }
        const notice = document.getElementById("zorafe-drawer-notice");
        if (notice && json && json.data && json.data.message) {
          notice.textContent = json.data.message;
          notice.classList.remove("hidden");
        }
      } catch (err) {
        const notice = document.getElementById("zorafe-drawer-notice");
        if (notice) {
          notice.textContent = "Could not start checkout. Please try again.";
          notice.classList.remove("hidden");
        }
      } finally {
        drawerCheckoutBtn.disabled = false;
        drawerCheckoutBtn.textContent = origText;
      }
    }
  });

  // Cart Sidebar Checkboxes (Select All & Individual Items)
  document.addEventListener("change", (e) => {
    const selectAllCb = e.target.closest("[data-zorafe-select-all]");
    if (selectAllCb && cartPanel) {
      const checked = selectAllCb.checked;
      cartPanel.querySelectorAll("[data-zorafe-item-check]").forEach((cb) => {
        cb.checked = checked;
      });
      syncCartSelectionUI(true);
      return;
    }

    const itemCb = e.target.closest("[data-zorafe-item-check]");
    if (itemCb) {
      syncCartSelectionUI(true);
    }
  });

  // 3. Hero Slider
  const heroSlides = document.querySelectorAll("[data-hero-slide]");
  if (heroSlides.length > 1) {
    let cur = 0;
    const showSlide = (nextIdx) => {
      cur = (nextIdx + heroSlides.length) % heroSlides.length;
      heroSlides.forEach((s, idx) => {
        if (idx === cur) {
          s.classList.remove("opacity-0", "z-0", "pointer-events-none");
          s.classList.add("opacity-100", "z-10");
        } else {
          s.classList.add("opacity-0", "z-0", "pointer-events-none");
          s.classList.remove("opacity-100", "z-10");
        }
      });
    };
    const prev = document.getElementById("zorafe-hero-prev");
    const next = document.getElementById("zorafe-hero-next");
    if (prev) prev.addEventListener("click", () => showSlide(cur - 1));
    if (next) next.addEventListener("click", () => showSlide(cur + 1));
    setInterval(() => showSlide(cur + 1), 5000);
  }

  // 4. Features Video (Watch & Shop) Switcher + Inline Video Player
  const videoSets = document.querySelectorAll("[data-video-set]");
  if (videoSets.length > 0) {
    let vCur = 0;
    const showVideoSet = (idx) => {
      vCur = (idx + videoSets.length) % videoSets.length;
      videoSets.forEach((el, i) => {
        el.classList.toggle("grid", i === vCur);
        el.classList.toggle("hidden", i !== vCur);
      });
    };
    document.querySelectorAll("[data-video-nav]").forEach((btn) => {
      btn.addEventListener("click", () => {
        const dir = btn.getAttribute("data-video-nav");
        showVideoSet(dir === "prev" ? vCur - 1 : vCur + 1);
      });
    });
  }

  function resolvePlayableVideo(rawUrl) {
    if (!rawUrl) return { type: "none", src: "" };
    const clean = rawUrl.trim();
    if (/\.(mp4|webm|ogg)(\?.*)?$/i.test(clean)) {
      return { type: "video", src: clean };
    }
    const ytMatch = clean.match(
      /(?:youtube\.com\/(?:watch\?.*v=|embed\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/
    );
    if (ytMatch && ytMatch[1]) {
      return {
        type: "iframe",
        src: `https://www.youtube.com/embed/${ytMatch[1]}?autoplay=1&rel=0`,
      };
    }
    return { type: "iframe", src: clean };
  }

  document.addEventListener("click", (e) => {
    const playBtn = e.target.closest("[data-zorafe-play-video]");
    if (!playBtn) return;
    const rawUrl = playBtn.getAttribute("data-zorafe-play-video");
    const box = playBtn.parentElement;
    if (!rawUrl || !box) return;
    const media = resolvePlayableVideo(rawUrl);
    box.innerHTML = "";
    if (media.type === "video") {
      const vid = document.createElement("video");
      vid.src = media.src;
      vid.controls = true;
      vid.autoplay = true;
      vid.playsInline = true;
      vid.className = "h-full w-full object-cover";
      box.appendChild(vid);
    } else if (media.type === "iframe") {
      const ifr = document.createElement("iframe");
      ifr.src = media.src;
      ifr.allow = "autoplay; encrypted-media";
      ifr.allowFullscreen = true;
      ifr.className = "h-full w-full";
      box.appendChild(ifr);
    }
  });

  // 5. Homepage New & Best Sellers 3-Tab Filter
  const homeTabs = document.querySelectorAll("[data-home-tab]");
  const productCards = document.querySelectorAll("[data-product-card]");
  homeTabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      const mode = tab.getAttribute("data-home-tab");
      homeTabs.forEach((t) => {
        const active = t === tab;
        t.classList.toggle("bg-black", active);
        t.classList.toggle("text-white", active);
        t.classList.toggle("border-black", active);
        t.classList.toggle("bg-white", !active);
        t.classList.toggle("text-neutral-800", !active);
        t.classList.toggle("border-neutral-400", !active);
      });
      productCards.forEach((card) => {
        const isNew = card.getAttribute("data-is-new") === "1";
        const isBest = card.getAttribute("data-is-best") === "1";
        const show = mode === "all" || (mode === "new" && isNew) || (mode === "best" && isBest);
        card.classList.toggle("hidden", !show);
      });
    });
  });

  // 6. Deal of the Day Countdown (Admin End Time or Midnight Auto-Reset)
  const cdBox = document.getElementById("zorafe-deal-countdown");
  if (cdBox) {
    const customEndTs = parseInt(cdBox.getAttribute("data-end-ts") || "0", 10);
    const getTargetTs = () => {
      if (customEndTs > 0) return customEndTs;
      const now = new Date();
      const midnight = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, 0, 0, 0);
      return Math.floor(midnight.getTime() / 1000);
    };
    const renderCd = () => {
      const targetTs = getTargetTs();
      const diff = Math.max(0, targetTs - Math.floor(Date.now() / 1000));
      const h = Math.floor(diff / 3600);
      const m = Math.floor((diff % 3600) / 60);
      const s = diff % 60;
      const hEl = cdBox.querySelector("[data-cd-h]");
      const mEl = cdBox.querySelector("[data-cd-m]");
      const sEl = cdBox.querySelector("[data-cd-s]");
      if (hEl) hEl.textContent = String(h).padStart(2, "0") + "H";
      if (mEl) mEl.textContent = String(m).padStart(2, "0") + "M";
      if (sEl) sEl.textContent = String(s).padStart(2, "0") + "S";
    };
    renderCd();
    setInterval(renderCd, 1000);
  }

  // 7. Single Product Page Gallery, Size, Qty, Add to Cart & Accordions
  const mainImg = document.getElementById("zorafe-main-product-img");
  const mainVid = document.getElementById("zorafe-main-product-video");
  const galleryBtns = document.querySelectorAll("[data-zorafe-gallery-thumb], [data-zorafe-gallery-video]");
  const setActiveGalleryBtn = (activeBtn) => {
    galleryBtns.forEach((b) => b.classList.remove("is-active"));
    if (activeBtn) activeBtn.classList.add("is-active");
  };
  document.querySelectorAll("[data-zorafe-gallery-thumb]").forEach((btn) => {
    btn.addEventListener("click", () => {
      setActiveGalleryBtn(btn);
      if (mainImg && mainVid) {
        mainImg.src = btn.getAttribute("data-zorafe-gallery-thumb");
        mainImg.classList.remove("hidden");
        mainVid.classList.add("hidden");
        mainVid.innerHTML = "";
      }
    });
  });
  document.querySelectorAll("[data-zorafe-gallery-video]").forEach((btn) => {
    btn.addEventListener("click", () => {
      setActiveGalleryBtn(btn);
      if (mainImg && mainVid) {
        const url = btn.getAttribute("data-zorafe-gallery-video");
        mainImg.classList.add("hidden");
        mainVid.classList.remove("hidden");
        mainVid.innerHTML = `<iframe src="${url}" allow="autoplay; encrypted-media" allowfullscreen class="h-full w-full"></iframe>`;
      }
    });
  });

  const pdpQtyVal = document.getElementById("zorafe-pdp-qty-val");
  const pdpMinus = document.getElementById("zorafe-pdp-qty-minus");
  const pdpPlus = document.getElementById("zorafe-pdp-qty-plus");
  const pdpAdd = document.getElementById("zorafe-pdp-add-to-cart");
  const pdpBuyNow = document.getElementById("zorafe-pdp-buy-now");
  const stockText = document.getElementById("zorafe-stock-text");
  const stockBar = document.getElementById("zorafe-stock-bar");
  const pdpPrice = document.getElementById("zorafe-pdp-price");
  const pdpRegPrice = document.getElementById("zorafe-pdp-regular-price");
  let pdpQty = 1;
  let pdpMaxQty = pdpPlus ? parseInt(pdpPlus.getAttribute("data-max") || "15", 10) : 15;

  document.querySelectorAll("[data-zorafe-size-btn]").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (btn.disabled) return;
      const val = btn.getAttribute("data-zorafe-size-btn") || "";
      const rawSize = btn.getAttribute("data-raw-size") || val;
      const attrKey = btn.getAttribute("data-attr-key") || "attribute_size";
      const varId = btn.getAttribute("data-variation-id") || "0";
      const stock = parseInt(btn.getAttribute("data-stock") || "0", 10);
      const inStock = btn.getAttribute("data-in-stock") === "1";
      const priceFmt = btn.getAttribute("data-price") || "";
      const regFmt = btn.getAttribute("data-regular-price") || "";

      const label = document.getElementById("zorafe-selected-size");
      if (label) label.textContent = val;

      document.querySelectorAll("[data-zorafe-size-btn]").forEach((b) => {
        if (b.disabled) return;
        const active = b === btn;
        b.classList.toggle("border-black", active);
        b.classList.toggle("bg-black", active);
        b.classList.toggle("text-white", active);
        b.classList.toggle("border-neutral-300", !active);
        b.classList.toggle("bg-white", !active);
        b.classList.toggle("text-neutral-700", !active);
      });

      // Update live stock bar & urgency text for this size
      pdpMaxQty = Math.max(1, stock);
      pdpQty = 1;
      if (pdpQtyVal) pdpQtyVal.textContent = "1";
      if (pdpPlus) pdpPlus.setAttribute("data-max", String(pdpMaxQty));

      if (stockText) {
        if (!inStock || stock <= 0) {
          stockText.textContent = "CURRENTLY OUT OF STOCK.";
        } else if (stock <= 5) {
          stockText.textContent = `HURRY! ONLY ${stock} LEFT IN STOCK.`;
        } else {
          stockText.textContent = `IN STOCK — ${stock} AVAILABLE TO ORDER.`;
        }
        const urgent = !inStock || stock <= 3;
        stockText.classList.toggle("text-[#e60000]", urgent);
        stockText.classList.toggle("text-neutral-800", !urgent);
      }

      if (stockBar) {
        const pct = !inStock || stock <= 0 ? 0 : Math.min(100, Math.max(12, Math.round((stock / 20) * 100)));
        stockBar.style.width = `${pct}%`;
        const urgent = !inStock || stock <= 3;
        stockBar.classList.toggle("bg-[#e60000]", urgent);
        stockBar.classList.toggle("bg-black", !urgent);
      }

      if (pdpPrice && priceFmt) pdpPrice.textContent = priceFmt;
      if (pdpRegPrice) {
        if (regFmt) {
          pdpRegPrice.textContent = regFmt;
          pdpRegPrice.classList.remove("hidden");
        } else {
          pdpRegPrice.classList.add("hidden");
        }
      }

      [pdpAdd, pdpBuyNow].forEach((b) => {
        if (!b) return;
        b.setAttribute("data-variation-id", varId);
        b.setAttribute("data-size", rawSize);
        b.setAttribute("data-attr-key", attrKey);
        b.disabled = !inStock;
      });
      if (pdpAdd) pdpAdd.textContent = inStock ? "ADD TO CART" : "OUT OF STOCK";
    });
  });

  if (pdpMinus && pdpPlus && pdpQtyVal) {
    pdpMinus.addEventListener("click", () => {
      pdpQty = Math.max(1, pdpQty - 1);
      pdpQtyVal.textContent = String(pdpQty);
    });
    pdpPlus.addEventListener("click", () => {
      pdpQty = Math.min(pdpMaxQty, pdpQty + 1);
      pdpQtyVal.textContent = String(pdpQty);
    });
  }

  if (pdpAdd) {
    pdpAdd.addEventListener("click", async () => {
      const pid = pdpAdd.getAttribute("data-product-id");
      const varId = pdpAdd.getAttribute("data-variation-id") || "0";
      const size = pdpAdd.getAttribute("data-size") || "";
      const attrKey = pdpAdd.getAttribute("data-attr-key") || "attribute_size";
      const json = await postAjax("zorafe_add_to_cart", {
        product_id: pid,
        variation_id: varId,
        size,
        attr_key: attrKey,
        quantity: pdpQty,
      });
      applyDrawerResponse(json);
      openCartDrawer();
    });
  }
  if (pdpBuyNow) {
    pdpBuyNow.addEventListener("click", async () => {
      const pid = pdpBuyNow.getAttribute("data-product-id");
      const varId = pdpBuyNow.getAttribute("data-variation-id") || "0";
      const size = pdpBuyNow.getAttribute("data-size") || "";
      const attrKey = pdpBuyNow.getAttribute("data-attr-key") || "attribute_size";
      const json = await postAjax("zorafe_add_to_cart", {
        product_id: pid,
        variation_id: varId,
        size,
        attr_key: attrKey,
        quantity: pdpQty,
        buy_now: "1",
      });
      if (json && json.success) {
        window.location.href = cfg.checkoutUrl;
      } else {
        applyDrawerResponse(json);
        openCartDrawer();
      }
    });
  }

  document.querySelectorAll("[data-zorafe-accordion]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const key = btn.getAttribute("data-zorafe-accordion");
      const body = document.getElementById(`zorafe-acc-${key}`);
      const icon = btn.querySelector("[data-acc-icon]");
      if (body) {
        const isHidden = body.classList.toggle("hidden");
        btn.setAttribute("aria-expanded", isHidden ? "false" : "true");
        if (icon) {
          icon.textContent = isHidden ? "+" : "−";
        }
      }
    });
  });

  // 8. Floating Chat Speed-Dial (Icon-Only), Newsletter & Back to Top
  const chatToggle = document.getElementById("zorafe-chat-toggle");
  const chatPopover = document.getElementById("zorafe-chat-popover");
  if (chatToggle && chatPopover) {
    chatToggle.addEventListener("click", (e) => {
      e.stopPropagation();
      const isHidden = chatPopover.classList.toggle("hidden");
      chatToggle.classList.toggle("is-open", !isHidden);
      chatToggle.setAttribute("aria-expanded", !isHidden ? "true" : "false");
    });
    document.addEventListener("click", (e) => {
      if (!chatPopover.classList.contains("hidden") && !e.target.closest(".zorafe-fab-wrap")) {
        chatPopover.classList.add("hidden");
        chatToggle.classList.remove("is-open");
        chatToggle.setAttribute("aria-expanded", "false");
      }
    });
  }

  const nlForm = document.getElementById("zorafe-newsletter-form");
  const nlMsg = document.getElementById("zorafe-newsletter-msg");
  if (nlForm && nlMsg) {
    nlForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const inp = nlForm.querySelector('input[type="email"]');
      const btn = nlForm.querySelector('button[type="submit"]');
      const email = inp ? inp.value.trim() : "";
      if (!email) return;
      if (btn) btn.disabled = true;
      try {
        const json = await postAjax("zorafe_subscribe_newsletter", { email });
        nlMsg.textContent = (json && json.data && json.data.message)
          ? json.data.message
          : "Thank you for subscribing to Zorafe drops.";
        nlMsg.classList.remove("hidden");
        if (json && json.success) nlForm.reset();
      } catch (err) {
        nlMsg.textContent = "Thank you for subscribing to Zorafe drops.";
        nlMsg.classList.remove("hidden");
        nlForm.reset();
      } finally {
        if (btn) btn.disabled = false;
      }
    });
  }

  const backToTop = document.getElementById("zorafe-back-to-top");
  if (backToTop) {
    window.addEventListener("scroll", () => {
      if (window.scrollY > 300) {
        backToTop.classList.remove("hidden");
        backToTop.classList.add("flex");
      } else {
        backToTop.classList.add("hidden");
        backToTop.classList.remove("flex");
      }
    }, { passive: true });
    backToTop.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
  }

  // 9. Wishlist Heart Toggle (Product Cards, Single Product & /wishlist/ page)
  document.addEventListener("click", async (e) => {
    const wishBtn = e.target.closest("[data-zorafe-wishlist-btn]");
    if (!wishBtn) return;
    e.preventDefault();
    e.stopPropagation();

    const pid = wishBtn.getAttribute("data-zorafe-wishlist-btn");
    if (!pid) return;

    const json = await postAjax("zorafe_toggle_wishlist", { product_id: pid });
    if (!json || !json.success || !json.data) return;

    const added = Boolean(json.data.inWishlist);
    const count = parseInt(json.data.count || "0", 10);

    const badge = document.getElementById("zorafe-header-wishlist-badge");
    if (badge) {
      badge.textContent = String(count);
      badge.classList.toggle("hidden", count <= 0);
      badge.classList.toggle("flex", count > 0);
    }

    document.querySelectorAll(`[data-zorafe-wishlist-btn="${pid}"]`).forEach((btn) => {
      btn.classList.toggle("is-wishlisted", added);
      const txt = btn.querySelector("[data-wish-text]");
      if (txt) txt.textContent = added ? "SAVED IN WISHLIST" : "ADD TO WISHLIST";
    });

    if (!added) {
      const card = document.querySelector(`[data-wishlist-card="${pid}"]`);
      if (card) {
        card.remove();
        const cntEl = document.getElementById("zorafe-wishlist-page-count");
        if (cntEl) cntEl.textContent = String(count);
        if (count === 0) {
          const grid = document.getElementById("zorafe-wishlist-grid");
          const empty = document.getElementById("zorafe-wishlist-empty");
          if (grid) grid.classList.add("hidden");
          if (empty) empty.classList.remove("hidden");
        }
      }
    }
  });

  // 10. Real-Time Live Stock Tracking (PDP, Cart Drawer, Cart & Checkout + OK-before-remove Modal)
  let stockModalOpen = false;
  let liveCheckBusy = false;
  let pendingDepletedKeys = [];

  function setCheckoutLocked(locked) {
    const placeOrder = document.getElementById("place_order");
    if (placeOrder) {
      placeOrder.disabled = locked;
    }
  }

  function openStockAlertModal(depletedItems) {
    const modal = document.getElementById("zorafe-stock-modal");
    const list = document.getElementById("zorafe-stock-modal-list");
    if (!modal || !list) return;
    pendingDepletedKeys = depletedItems.map((d) => d.key);
    list.innerHTML = depletedItems
      .map((d) => {
        const div = document.createElement("div");
        div.textContent = d.name + " — Out of Stock";
        return `<li>&bull; ${div.innerHTML}</li>`;
      })
      .join("");
    modal.classList.add("is-open");
    stockModalOpen = true;
    setCheckoutLocked(true);
  }

  function applyPdpLiveStock(pdpStock) {
    if (!pdpStock) return;
    if (pdpStock.type === "variable" && pdpStock.variations) {
      document.querySelectorAll("[data-zorafe-size-btn]").forEach((btn) => {
        const varId = btn.getAttribute("data-variation-id");
        if (!varId || !pdpStock.variations[varId]) return;
        const info = pdpStock.variations[varId];
        const qty = parseInt(info.qty || "0", 10);
        const inStock = Boolean(info.inStock) && qty > 0;

        btn.setAttribute("data-stock", String(qty));
        btn.setAttribute("data-in-stock", inStock ? "1" : "0");
        btn.disabled = !inStock;
        btn.title = inStock ? `${qty} left in stock` : "Out of stock";

        if (!inStock) {
          btn.classList.remove("border-black", "bg-black", "text-white", "border-neutral-300", "bg-white", "text-neutral-700", "hover:border-black");
          btn.classList.add("border-neutral-200", "bg-neutral-100", "text-neutral-400", "line-through", "cursor-not-allowed", "opacity-60");
        } else {
          btn.classList.remove("border-neutral-200", "bg-neutral-100", "text-neutral-400", "line-through", "cursor-not-allowed", "opacity-60");
          const isSelected = btn.getAttribute("data-raw-size") === (pdpAdd ? pdpAdd.getAttribute("data-size") : "");
          if (isSelected) {
            btn.classList.add("border-black", "bg-black", "text-white");
          } else {
            btn.classList.add("border-neutral-300", "bg-white", "text-neutral-700", "hover:border-black");
          }
        }
      });

      const activeVarId = pdpAdd ? pdpAdd.getAttribute("data-variation-id") : "";
      if (activeVarId && pdpStock.variations[activeVarId]) {
        const activeInfo = pdpStock.variations[activeVarId];
        updatePdpStockBar(Boolean(activeInfo.inStock), parseInt(activeInfo.qty || "0", 10));
      }
    } else if (pdpStock.type === "simple" && pdpStock.simple) {
      updatePdpStockBar(Boolean(pdpStock.simple.inStock), parseInt(pdpStock.simple.qty || "0", 10));
    }
  }

  function updatePdpStockBar(inStock, qty) {
    pdpMaxQty = Math.max(1, qty);
    if (pdpQty > pdpMaxQty) {
      pdpQty = pdpMaxQty;
      if (pdpQtyVal) pdpQtyVal.textContent = String(pdpQty);
    }
    if (pdpPlus) pdpPlus.setAttribute("data-max", String(pdpMaxQty));

    if (stockText) {
      if (!inStock || qty <= 0) stockText.textContent = "CURRENTLY OUT OF STOCK.";
      else if (qty <= 5) stockText.textContent = `HURRY! ONLY ${qty} LEFT IN STOCK.`;
      else stockText.textContent = `IN STOCK — ${qty} AVAILABLE TO ORDER.`;
      const urgent = !inStock || qty <= 3;
      stockText.classList.toggle("text-[#e60000]", urgent);
      stockText.classList.toggle("text-neutral-800", !urgent);
    }
    if (stockBar) {
      const pct = !inStock || qty <= 0 ? 0 : Math.min(100, Math.max(12, Math.round((qty / 20) * 100)));
      stockBar.style.width = `${pct}%`;
      const urgent = !inStock || qty <= 3;
      stockBar.classList.toggle("bg-[#e60000]", urgent);
      stockBar.classList.toggle("bg-black", !urgent);
    }
    [pdpAdd, pdpBuyNow].forEach((b) => {
      if (b) b.disabled = !inStock;
    });
    if (pdpAdd) pdpAdd.textContent = inStock ? "ADD TO CART" : "OUT OF STOCK";
  }

  async function checkLiveStock() {
    if (stockModalOpen || liveCheckBusy) return;

    const pdpId = pdpAdd ? pdpAdd.getAttribute("data-product-id") : "";
    const pathClean = window.location.pathname.replace(/\/+$/, "");
    const isOrderReceived = Boolean(pathClean.indexOf("/order-received") !== -1 || document.querySelector(".woocommerce-order-received"));
    const isCheckoutPage = Boolean(isOrderReceived || document.querySelector("form.woocommerce-checkout, .wc-block-checkout") || pathClean.endsWith("/checkout"));
    const isCartPage = Boolean(document.querySelector(".woocommerce-cart-form, .wc-block-cart") || pathClean.endsWith("/cart"));
    const headerBadge = document.getElementById("zorafe-header-cart-badge");
    const domCartCount = cartPanel ? cartPanel.querySelectorAll("[data-zorafe-cart-row]").length : (headerBadge ? parseInt(headerBadge.textContent || "0", 10) || 0 : 0);
    const hasCartItems = domCartCount > 0 || (headerBadge && parseInt(headerBadge.textContent || "0", 10) > 0);
    const isDrawerOpen = cartDrawer && cartDrawer.classList.contains("visible");

    if (!pdpId && !isCheckoutPage && !isCartPage && !hasCartItems && !isDrawerOpen) {
      return;
    }

    liveCheckBusy = true;
    try {
      const json = await postAjax("zorafe_check_live_stock", {
        pdp_product_id: pdpId || "0",
        is_checkout: isCheckoutPage ? "1" : "0",
        client_cart_count: String(domCartCount),
      });
      if (json && json.success && json.data) {
        if (json.data.pdpStock) {
          applyPdpLiveStock(json.data.pdpStock);
        }
        if (json.data.qtyAdjusted || json.data.cartChanged) {
          applyDrawerResponse(json);
          if (isCheckoutPage && !isOrderReceived && json.data.qtyAdjusted && window.jQuery) {
            window.jQuery(document.body).trigger("update_checkout");
          }
        }
        if (Array.isArray(json.data.depleted) && json.data.depleted.length > 0) {
          openStockAlertModal(json.data.depleted);
        }
      }
    } catch (err) {
      // Ignore transient network errors during background poll
    } finally {
      liveCheckBusy = false;
    }
  }

  window.zorafeCheckLiveStock = checkLiveStock;

  document.addEventListener("click", async (e) => {
    const okBtn = e.target.closest("#zorafe-stock-modal-ok");
    if (!okBtn) return;

    const origText = okBtn.textContent;
    okBtn.disabled = true;
    okBtn.textContent = "REMOVING...";
    try {
      const res = await postAjax("zorafe_confirm_remove_unavailable", {
        keys: pendingDepletedKeys.join(","),
      });
      if (res && res.success) {
        applyDrawerResponse(res);
        const modal = document.getElementById("zorafe-stock-modal");
        if (modal) modal.classList.remove("is-open");
        stockModalOpen = false;
        pendingDepletedKeys = [];

        const pathClean = window.location.pathname.replace(/\/+$/, "");
        const isCheckoutPage = Boolean(document.querySelector("form.woocommerce-checkout, .wc-block-checkout") || pathClean.endsWith("/checkout"));
        const isCartPage = Boolean(document.querySelector(".woocommerce-cart-form, .wc-block-cart") || pathClean.endsWith("/cart"));
        if (isCheckoutPage) {
          if (res.data && res.data.isEmpty && res.data.shopUrl) {
            window.location.href = res.data.shopUrl;
            return;
          }
          if (!document.querySelector("form.woocommerce-checkout")) {
            window.location.reload();
            return;
          }
          setCheckoutLocked(false);
          if (window.jQuery) {
            window.jQuery(document.body).trigger("update_checkout");
          }
        } else if (isCartPage) {
          window.location.reload();
        }
      }
    } finally {
      okBtn.disabled = false;
      okBtn.textContent = origText;
    }
  });

  // Open immediately at 0ms if cart already contains 0-stock items on page load
  if (Array.isArray(window.zorafeInitialDepleted) && window.zorafeInitialDepleted.length > 0) {
    openStockAlertModal(window.zorafeInitialDepleted);
  }

  // Run initial check + poll every 3s when tab is active + re-check on tab focus/visibility
  setTimeout(checkLiveStock, 400);
  setInterval(() => {
    if (!document.hidden) checkLiveStock();
  }, 3000);
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) checkLiveStock();
  });
  window.addEventListener("focus", () => checkLiveStock());

  // 11. Checkout "Apply Coupon" inside "YOUR ORDER" Box
  function renderCheckoutCouponPills(coupons) {
    const listEl = document.getElementById("zorafe-chk-applied-list");
    if (!listEl) return;
    listEl.innerHTML = "";
    if (!Array.isArray(coupons) || coupons.length === 0) {
      listEl.style.display = "none";
      return;
    }
    coupons.forEach((cp) => {
      const pill = document.createElement("span");
      pill.className = "zorafe-chk-applied-pill";

      const txt = document.createElement("span");
      const strong = document.createElement("strong");
      strong.textContent = cp.code || "";
      txt.appendChild(strong);
      txt.appendChild(document.createTextNode(` (-${cp.discount || "Tk 0.00"})`));

      const rmBtn = document.createElement("button");
      rmBtn.type = "button";
      rmBtn.className = "zorafe-chk-applied-rm";
      rmBtn.setAttribute("data-zorafe-remove-coupon", cp.raw_code || cp.code || "");
      rmBtn.setAttribute("aria-label", "Remove coupon");
      rmBtn.innerHTML = "&times;";

      pill.appendChild(txt);
      pill.appendChild(rmBtn);
      listEl.appendChild(pill);
    });
    listEl.style.display = "flex";
  }

  function setCheckoutCouponMsg(text, isError) {
    const msgEl = document.getElementById("zorafe-chk-coupon-msg");
    if (!msgEl) return;
    if (!text) {
      msgEl.style.display = "none";
      msgEl.textContent = "";
      msgEl.classList.remove("is-error", "is-success");
      return;
    }
    msgEl.textContent = text;
    msgEl.classList.toggle("is-error", Boolean(isError));
    msgEl.classList.toggle("is-success", !isError);
    msgEl.style.display = "block";
  }

  async function handleCheckoutCouponApply() {
    const inp = document.getElementById("zorafe-chk-coupon-input");
    const btn = document.getElementById("zorafe-chk-coupon-apply");
    if (!inp || !btn) return;

    const code = inp.value.trim();
    if (!code) {
      setCheckoutCouponMsg("Coupon is not available", true);
      inp.focus();
      return;
    }

    const origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = "...";
    setCheckoutCouponMsg("", false);

    try {
      const res = await postAjax("zorafe_apply_checkout_coupon", { coupon_code: code });
      if (res && res.success) {
        inp.value = "";
        setCheckoutCouponMsg((res.data && res.data.message) || "Coupon applied!", false);
        renderCheckoutCouponPills((res.data && res.data.coupons) || []);
        if (window.jQuery) {
          window.jQuery(document.body).trigger("update_checkout");
        }
      } else {
        const errMsg = (res && res.data && res.data.message) ? res.data.message : "Coupon is not available";
        setCheckoutCouponMsg(errMsg, true);
      }
    } catch (err) {
      setCheckoutCouponMsg("Coupon is not available", true);
    } finally {
      btn.disabled = false;
      btn.textContent = origText;
    }
  }

  document.addEventListener("click", async (e) => {
    const toggleBtn = e.target.closest("#zorafe-chk-coupon-toggle");
    if (toggleBtn) {
      const box = document.getElementById("zorafe-chk-coupon-box");
      const chev = document.getElementById("zorafe-chk-coupon-chev");
      const inp = document.getElementById("zorafe-chk-coupon-input");
      if (box) {
        const opening = box.style.display === "none" || !box.style.display;
        box.style.display = opening ? "block" : "none";
        toggleBtn.setAttribute("aria-expanded", opening ? "true" : "false");
        toggleBtn.classList.toggle("is-open", opening);
        if (chev) chev.textContent = opening ? "−" : "+";
        if (opening && inp) inp.focus();
      }
      return;
    }

    const applyBtn = e.target.closest("#zorafe-chk-coupon-apply");
    if (applyBtn) {
      handleCheckoutCouponApply();
      return;
    }

    const rmBtn = e.target.closest("[data-zorafe-remove-coupon]");
    if (rmBtn) {
      const code = rmBtn.getAttribute("data-zorafe-remove-coupon") || "";
      rmBtn.disabled = true;
      try {
        const res = await postAjax("zorafe_remove_checkout_coupon", { coupon_code: code });
        if (res && res.success) {
          renderCheckoutCouponPills((res.data && res.data.coupons) || []);
          setCheckoutCouponMsg("Coupon removed.", false);
          if (window.jQuery) {
            window.jQuery(document.body).trigger("update_checkout");
          }
        }
      } finally {
        rmBtn.disabled = false;
      }
    }
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && e.target && e.target.id === "zorafe-chk-coupon-input") {
      e.preventDefault();
      e.stopPropagation();
      handleCheckoutCouponApply();
    }
  });

  // 12. Checkout Payment Selected Row Highlight
  function syncPaymentSelectedState() {
    document.querySelectorAll("#payment ul.wc_payment_methods li.wc_payment_method").forEach((li) => {
      const radio = li.querySelector('input[type="radio"]');
      li.classList.toggle("is-selected", Boolean(radio && radio.checked));
    });
  }

  document.addEventListener("change", (e) => {
    if (e.target && e.target.closest("#payment ul.wc_payment_methods")) {
      syncPaymentSelectedState();
    }
  });

  document.addEventListener("click", (e) => {
    const li = e.target.closest("#payment ul.wc_payment_methods li.wc_payment_method");
    if (li && !e.target.matches('input[type="radio"], a, button')) {
      const radio = li.querySelector('input[type="radio"]');
      if (radio && !radio.checked) {
        radio.checked = true;
        if (window.jQuery) {
          window.jQuery(radio).trigger("click").trigger("change");
        } else {
          radio.dispatchEvent(new Event("change", { bubbles: true }));
        }
      }
      syncPaymentSelectedState();
    }
  });

  if (window.jQuery) {
    window.jQuery(document.body).on("updated_checkout", syncPaymentSelectedState);
  }
  syncPaymentSelectedState();

  // 13. Shopify/Splayd Checkout: Mobile Order Summary Toggle & Shipping Method Card Sync
  function syncShippingMethodCards() {
    document.querySelectorAll(".zorafe-sp-ship-card").forEach((card) => {
      const radio = card.querySelector('input[type="radio"]');
      card.classList.toggle("is-selected", Boolean(radio && radio.checked));
    });
  }

  document.addEventListener("click", (e) => {
    const mobileBtn = e.target.closest("#zorafe-sp-mobile-toggle");
    if (mobileBtn) {
      const body = document.getElementById("zorafe-sp-summary-body");
      if (body) {
        const opened = body.classList.toggle("is-open");
        mobileBtn.setAttribute("aria-expanded", opened ? "true" : "false");
        mobileBtn.classList.toggle("is-open", opened);
      }
      return;
    }

    const shipCard = e.target.closest(".zorafe-sp-ship-card");
    if (shipCard && !e.target.matches('input[type="radio"], label')) {
      const radio = shipCard.querySelector('input[type="radio"]');
      if (radio && !radio.checked) {
        radio.checked = true;
        if (window.jQuery) {
          window.jQuery(radio).trigger("change");
        } else {
          radio.dispatchEvent(new Event("change", { bubbles: true }));
        }
      }
      syncShippingMethodCards();
    }
  });

  document.addEventListener("change", (e) => {
    if (e.target && e.target.closest(".zorafe-sp-ship-methods")) {
      syncShippingMethodCards();
    }
  });

  if (window.jQuery) {
    window.jQuery(document.body).on("updated_checkout", syncShippingMethodCards);
  }
  syncShippingMethodCards();

  // Header Scrollable Category Nav (Logo & Actions stay fixed; only categories scroll on overflow)
  const navShell = document.getElementById("zorafe-header-nav-shell");
  const navTrack = document.getElementById("zorafe-desktop-nav");

  function syncHeaderNavOverflow() {
    if (!navShell || !navTrack) return;
    const overflows = navTrack.scrollWidth > navTrack.clientWidth + 4;
    navShell.classList.toggle("is-overflowing", overflows);
  }

  if (navShell && navTrack) {
    syncHeaderNavOverflow();
    window.addEventListener("resize", syncHeaderNavOverflow);
    setTimeout(syncHeaderNavOverflow, 150);

    navTrack.addEventListener("wheel", (e) => {
      if (navTrack.scrollWidth <= navTrack.clientWidth + 4) return;
      if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
        e.preventDefault();
        navTrack.scrollLeft += e.deltaY;
      }
    }, { passive: false });
  }

  document.addEventListener("click", (e) => {
    const scrollBtn = e.target.closest("[data-zorafe-nav-scroll]");
    if (scrollBtn && navTrack) {
      const dir = scrollBtn.getAttribute("data-zorafe-nav-scroll");
      navTrack.scrollBy({ left: dir === "prev" ? -240 : 240, behavior: "smooth" });
    }
  });

  // Fixed-position Hover Dropdowns inside Scrollable Header Nav (never clipped by overflow-x)
  let ddCloseTimer = null;
  let activeDdMenu = null;

  function closeAllNavDropdowns() {
    if (activeDdMenu) {
      activeDdMenu.classList.remove("is-open");
      activeDdMenu = null;
    }
  }

  document.querySelectorAll("[data-zorafe-dd-wrap]").forEach((wrap) => {
    const menu = wrap.querySelector("[data-zorafe-dd-menu]");
    if (!menu) return;

    const showMenu = () => {
      clearTimeout(ddCloseTimer);
      if (activeDdMenu && activeDdMenu !== menu) {
        activeDdMenu.classList.remove("is-open");
      }
      const rect = wrap.getBoundingClientRect();
      menu.style.top = String(Math.round(rect.bottom)) + "px";
      menu.style.left = String(Math.max(8, Math.round(rect.left))) + "px";
      menu.classList.add("is-open");
      activeDdMenu = menu;
    };

    const scheduleHide = () => {
      clearTimeout(ddCloseTimer);
      ddCloseTimer = setTimeout(closeAllNavDropdowns, 140);
    };

    wrap.addEventListener("mouseenter", showMenu);
    wrap.addEventListener("mouseleave", scheduleHide);
    menu.addEventListener("mouseenter", () => clearTimeout(ddCloseTimer));
    menu.addEventListener("mouseleave", scheduleHide);
  });

  if (navTrack) {
    navTrack.addEventListener("scroll", closeAllNavDropdowns);
  }
})();

