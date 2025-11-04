document.addEventListener("DOMContentLoaded", () => {
  const minRange = document.getElementById("minRange");
  const maxRange = document.getElementById("maxRange");
  const minInput = document.getElementById("minInput");
  const maxInput = document.getElementById("maxInput");
  const track = document.getElementById("track");
  const resetButton = document.querySelector(".price-header .reset");
  const categoryResetButton = document.getElementById("category-reset-btn");
  const searchInput = document.getElementById("search");

  const paginationContainer = document.getElementById("pagination-container");
  const paginationInfo = document.getElementById("pagination-info");
  const paginationLinks = document.getElementById("pagination-links");
  const limitSelect = document.getElementById("limit-select");

  const productContainer = document.getElementById("product-grid-container");
  const categoryContainer = document.getElementById("category-filter-container");

  const noProductsMessage = document.createElement("p");
  noProductsMessage.id = "no-products-message";
  noProductsMessage.textContent = "Tidak ada produk yang memenuhi kriteria.";

  if (!productContainer) {
    console.error("Elemen kontainer '#product-grid-container' tidak ditemukan.");
    return;
  }

  productContainer.appendChild(noProductsMessage);

  // state & config
  const minGap = 10000;
  const sliderMaxValue = window.MAX_PRODUCT_PRICE || parseInt(minRange.max, 10);
  const sliderStep = parseInt(minRange.step, 10);
  let currentPage = 1;
  let currentCategories = [];
  let debounceTimer;

  function fetchAndRenderProducts() {
    showSkeleton();

    const minPrice = minInput.value;
    const maxPrice = maxInput.value;
    const searchTerm = searchInput.value;
    const limit = limitSelect.value;

    const params = new URLSearchParams();
    params.append("search", searchTerm);
    params.append("min", minPrice);
    params.append("max", maxPrice);
    params.append("page", currentPage);
    params.append("limit", limit);

    if (currentCategories.length > 0) {
      currentCategories.forEach((category) => {
        params.append("category[]", category);
      });
    }

    const newUrl = `${window.location.pathname}?${params.toString()}`;
    window.history.pushState({ path: newUrl }, "", newUrl);

    try {
      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = async function () {
        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              await renderProducts(result.products.products);
              renderPagination(result.products.pagination);
              // Show search info badge if using Meilisearch
              if (result.products.search_info && result.products.search_info.using_meilisearch) {
                showSearchInfo(result.products.search_info);
              } else {
                hideSearchInfo();
              }
            } else {
              showEmptyState("Gagal memuat produk.");
              hideSearchInfo();
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            showEmptyState("Gagal memproses data produk.");
            hideSearchInfo();
          }
        } else {
          console.error("HTTP error! status:", xhttp.status);
          showEmptyState("Gagal memuat produk.");
          hideSearchInfo();
        }
      };

      // Handle errors
      xhttp.onerror = function () {
        console.error("Fetch error:", xhttp.statusText);
        showEmptyState("Gagal terhubung ke server. Coba lagi nanti.");
        hideSearchInfo();
      };

      // Send request
      xhttp.open("GET", `/api/products/filters.php?${params.toString()}`);
      xhttp.send();
    } catch (error) {
      console.error("Fetch error:", error);
      showEmptyState("Gagal terhubung ke server. Coba lagi nanti.");
      hideSearchInfo();
    }
  }

  async function renderProducts(products) {
    if (!Array.isArray(products) || products.length === 0) {
      showEmptyState("Tidak ada produk yang memenuhi kriteria.");
      return;
    }

    const imageLoadPromises = [];
    let allCardsHTML = "";

    products.forEach((product) => {
      const stockClass = product.stock <= 0 ? "no-stock" : "";
      const formattedPrice = new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        maximumFractionDigits: 0,
      }).format(product.price);

      // Normalize store logo path - remove /public prefix if present
      let storeLogo = `<div class="store-logo-placeholder"></div>`;
      if (product.store_logo_path) {
        let logoPath = product.store_logo_path;
        if (logoPath.startsWith("/public/")) {
          logoPath = logoPath.substring(7); // Remove '/public'
        }
        if (!logoPath.startsWith("/") && !logoPath.startsWith("http")) {
          logoPath = "/" + logoPath;
        }
        storeLogo = `<img 
            src="${logoPath}" 
            alt="${product.store_name} logo" 
            class="store-logo"
            onerror="this.outerHTML = '<div class=\\'store-logo-placeholder\\'></div>';"
          >`;
      }

      // Normalize product image path - use direct path instead of thumbnail API
      let imageUrl = "https://placehold.co/600x400/e0e0e0/777?text=Gambar";
      if (product.main_image_path) {
        let imagePath = product.main_image_path;
        if (imagePath.startsWith("/public/")) {
          imagePath = imagePath.substring(7); // Remove '/public'
        }
        if (!imagePath.startsWith("/") && !imagePath.startsWith("http")) {
          imagePath = "/" + imagePath;
        }
        imageUrl = imagePath;
      }

      imageLoadPromises.push(
        new Promise((resolve) => {
          const img = new Image();
          img.src = imageUrl;
          img.onload = () => resolve();
          img.onerror = () => resolve();
        })
      );

      allCardsHTML += `
        <a 
          href="/product-detail.php?id=${product.product_id}" 
          class="card ${stockClass}" 
          data-price="${product.price}" 
          data-name="${product.product_name}"
        >
        <img 
          src="${imageUrl}" 
          onerror="this.src='https://placehold.co/600x400/e0e0e0/777?text=Error';" 
          loading="lazy" 
          alt="${product.product_name}"
        />
          <p>${product.product_name}</p>
          <h4>${formattedPrice}</h4>
          
          <div 
            class="store-info link" 
            data-store-id="${product.store_id}"
          >
            ${storeLogo}
            <p>${product.store_name}</p>
          </div>
        </a>
      `;
    });

    await Promise.all(imageLoadPromises);

    clearProductGrid();
    noProductsMessage.classList.add("hidden");
    productContainer.insertAdjacentHTML("beforeend", allCardsHTML);
  }

  function renderPagination(pagination) {
    if (!pagination) {
      paginationContainer.classList.add("hidden");
      return;
    }

    const { total_products, total_pages, current_page, limit } = pagination;

    if (isNaN(total_pages) || total_pages <= 0) {
      paginationContainer.classList.add("hidden");
      return;
    }

    paginationContainer.classList.remove("hidden");

    const start = (current_page - 1) * limit + 1;
    const end = Math.min(start + limit - 1, total_products);

    if (isNaN(start) || isNaN(end) || isNaN(total_products)) {
      paginationInfo.textContent = "Memuat data...";
    } else {
      paginationInfo.textContent = `Menampilkan ${start} sampai ${end} dari ${total_products} Produk`;
    }

    paginationLinks.innerHTML = "";

    const prevLink =
      current_page > 1
        ? `<a href="#" data-page="${current_page - 1}">&laquo;</a>`
        : `<span class="disabled">&laquo;</span>`;
    paginationLinks.insertAdjacentHTML("beforeend", prevLink);

    const range = 2;
    for (let i = Math.max(1, current_page - range); i <= Math.min(total_pages, current_page + range); i++) {
      if (i === current_page) {
        paginationLinks.insertAdjacentHTML("beforeend", `<span class="active">${i}</span>`);
      } else {
        paginationLinks.insertAdjacentHTML("beforeend", `<a href="#" data-page="${i}">${i}</a>`);
      }
    }

    const nextLink =
      current_page < total_pages
        ? `<a href="#" data-page="${current_page + 1}">&raquo;</a>`
        : `<span class="disabled">&raquo;</span>`;
    paginationLinks.insertAdjacentHTML("beforeend", nextLink);
  }

  function showSkeleton() {
    clearProductGrid();
    noProductsMessage.classList.add("hidden");

    let skeletonHTML = "";
    const itemsToLoad = parseInt(limitSelect.value, 10) || 12;

    for (let i = 0; i < itemsToLoad; i++) {
      skeletonHTML += `
        <div class="card skeleton">
          <img src="data:image/gif;base64,R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=" />
          <p>&nbsp;</p>
          <h4>&nbsp;</h4>
          <p>&nbsp;</p>
        </div>
      `;
    }
    productContainer.insertAdjacentHTML("beforeend", skeletonHTML);
  }

  function showEmptyState(message) {
    clearProductGrid();
    noProductsMessage.textContent = message;
    noProductsMessage.classList.remove("hidden");
    paginationContainer.classList.add("hidden");
  }

  function clearProductGrid() {
    Array.from(productContainer.children).forEach((child) => {
      if (child.tagName !== "H3" && child.id !== "no-products-message" && child.id !== "search-info-badge") {
        productContainer.removeChild(child);
      }
    });
  }

  function showSearchInfo(searchInfo) {
    let badge = document.getElementById("search-info-badge");

    if (!badge) {
      badge = document.createElement("div");
      badge.id = "search-info-badge";
      badge.className = "search-info-badge";

      // Insert after the h3 or at the beginning
      const h3 = productContainer.querySelector("h3");
      if (h3) {
        h3.insertAdjacentElement("afterend", badge);
      } else {
        productContainer.insertBefore(badge, productContainer.firstChild);
      }
    }

    const timeText = searchInfo.processing_time_ms ? ` (${searchInfo.processing_time_ms}ms)` : "";

    badge.innerHTML = `
      <span class="badge-icon">⚡</span>
      <span class="badge-text">Smart Search Active${timeText}</span>
      <span class="badge-tooltip">
        Using Meilisearch for fuzzy search with typo tolerance
      </span>
    `;
    badge.style.display = "flex";
  }

  function hideSearchInfo() {
    const badge = document.getElementById("search-info-badge");
    if (badge) {
      badge.style.display = "none";
    }
  }

  function debounce(func, delay = 500) {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
      currentPage = 1; // reset to page 1
      func();
    }, delay);
  }

  function updateTrack() {
    const min = parseInt(minInput.value, 10);
    const max = parseInt(maxInput.value, 10);
    const percent1 = (min / sliderMaxValue) * 100;
    const percent2 = (max / sliderMaxValue) * 100;
    track.style.setProperty("--percent1", `${percent1}%`);
    track.style.setProperty("--percent2", `${percent2}%`);
  }

  function syncRangeToInput(event) {
    let minVal = parseInt(minRange.value, 10);
    let maxVal = parseInt(maxRange.value, 10);

    if (maxVal - minVal < minGap) {
      if (event.target.id === "minRange") minVal = maxVal - minGap;
      else maxVal = minVal + minGap;
    }
    if (parseInt(minRange.value, 10) > parseInt(maxRange.value, 10) - minGap) {
      if (event.target.id === "minRange") minRange.value = parseInt(maxRange.value, 10) - minGap;
      else maxRange.value = parseInt(minRange.value, 10) + minGap;
    }

    minInput.value = minVal;
    maxInput.value = maxVal;
    updateTrack();
    debounce(fetchAndRenderProducts);
  }

  function syncInputToRange() {
    let minVal = parseInt(minInput.value, 10);
    let maxVal = parseInt(maxInput.value, 10);

    if (isNaN(minVal)) minVal = 0;
    if (isNaN(maxVal)) maxVal = sliderMaxValue;
    if (minVal < 0) minVal = 0;
    if (maxVal > sliderMaxValue) maxVal = sliderMaxValue;

    minVal = Math.round(minVal / sliderStep) * sliderStep;
    maxVal = Math.round(maxVal / sliderStep) * sliderStep;

    if (maxVal - minVal < minGap) {
      maxVal = minVal + minGap;
      if (maxVal > sliderMaxValue) {
        maxVal = sliderMaxValue;
        minVal = maxVal - minGap;
      }
    }
    if (minVal > maxVal - minGap) {
      minVal = maxVal - minGap;
    }

    minRange.value = minVal;
    maxRange.value = maxVal;
    minInput.value = minVal;
    maxInput.value = maxVal;
    updateTrack();
    debounce(fetchAndRenderProducts);
  }

  function resetRange() {
    minRange.value = 0;
    maxRange.value = sliderMaxValue;
    minInput.value = 0;
    maxInput.value = sliderMaxValue;
    currentPage = 1;
    updateTrack();
    fetchAndRenderProducts();
  }

  function resetCategory() {
    currentCategories = [];
    currentPage = 1;
    updateActiveCategoryButton();
    fetchAndRenderProducts();
  }

  function updateActiveCategoryButton() {
    const allCategoryBtns = categoryContainer.querySelectorAll(".category-btn");
    allCategoryBtns.forEach((btn) => {
      const category = btn.dataset.category;
      if (category === "") {
        if (currentCategories.length === 0) {
          btn.classList.add("active");
        } else {
          btn.classList.remove("active");
        }
      } else {
        if (currentCategories.includes(category)) {
          btn.classList.add("active");
        } else {
          btn.classList.remove("active");
        }
      }
    });
  }

  function readUrlParamsOnLoad() {
    const params = new URLSearchParams(window.location.search);

    minInput.value = params.get("min") || 0;
    maxInput.value = params.get("max") || sliderMaxValue;
    searchInput.value = params.get("search") || "";
    currentPage = parseInt(params.get("page") || 1, 10);
    currentCategories = params.getAll("category[]") || [];

    const validLimits = ["4", "8", "12", "20"];
    const urlLimit = params.get("limit");
    if (validLimits.includes(urlLimit)) {
      limitSelect.value = urlLimit;
    } else {
      limitSelect.value = "12";
    }

    minRange.value = minInput.value;
    maxRange.value = maxInput.value;
    updateTrack();
    updateActiveCategoryButton();
  }

  minRange.addEventListener("input", syncRangeToInput);
  maxRange.addEventListener("input", syncRangeToInput);
  minInput.addEventListener("input", syncInputToRange);
  maxInput.addEventListener("input", syncInputToRange);
  minInput.addEventListener("blur", syncInputToRange);
  maxInput.addEventListener("blur", syncInputToRange);

  if (resetButton) {
    resetButton.addEventListener("click", resetRange);
  }

  if (categoryResetButton) {
    categoryResetButton.addEventListener("click", resetCategory);
  }

  if (searchInput) {
    searchInput.addEventListener("input", () => {
      debounce(fetchAndRenderProducts);
    });
  }

  if (limitSelect) {
    limitSelect.addEventListener("change", () => {
      currentPage = 1;
      fetchAndRenderProducts();
    });
  }

  if (paginationLinks) {
    paginationLinks.addEventListener("click", (e) => {
      e.preventDefault();
      const target = e.target;

      if (target.tagName === "A" && target.dataset.page) {
        currentPage = parseInt(target.dataset.page, 10);
        fetchAndRenderProducts();
      }
    });
  }

  if (categoryContainer) {
    categoryContainer.addEventListener("click", (e) => {
      const target = e.target;
      if (target.classList.contains("category-btn")) {
        const category = target.dataset.category;

        if (category === "") {
          currentCategories = [];
        } else {
          const index = currentCategories.indexOf(category);
          if (index > -1) {
            // category found
            currentCategories.splice(index, 1);
          } else {
            currentCategories.push(category);
          }
        }

        currentPage = 1;
        updateActiveCategoryButton();
        debounce(fetchAndRenderProducts);
      }
    });
  }

  if (productContainer) {
    productContainer.addEventListener("click", (e) => {
      const storeInfoLink = e.target.closest(".store-info");
      if (storeInfoLink && storeInfoLink.dataset.storeId) {
        e.preventDefault();
        e.stopPropagation();
        const storeId = storeInfoLink.dataset.storeId;
        window.location.href = `/store.php?id=${storeId}`;
      }
    });
  }

  readUrlParamsOnLoad();
  fetchAndRenderProducts();
});
