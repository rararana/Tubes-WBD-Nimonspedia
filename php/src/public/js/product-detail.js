document.addEventListener("DOMContentLoaded", () => {
  const cartForm = document.getElementById("add-to-cart-form");
  const btnAddToCart = document.getElementById("add-to-cart-btn");

  const quantityControl = document.querySelector(".quantity-control-detail");
  const quantityInput = document.getElementById("quantity-form-input");
  const quantityValue = document.getElementById("quantity-value");
  const btnDecrement = document.getElementById("quantity-decrement");
  const btnIncrement = document.getElementById("quantity-increment");

  let maxStock = 1;
  if (quantityControl) {
    maxStock = parseInt(quantityControl.dataset.maxStock, 10);
  }

  const updateQuantity = (newValue) => {
    newValue = parseInt(newValue, 10);

    if (isNaN(newValue)) newValue = 1;
    if (newValue < 1) newValue = 1;
    if (newValue > maxStock) newValue = maxStock;

    if (quantityInput) quantityInput.value = newValue;
    if (quantityValue) quantityValue.textContent = newValue;

    if (btnDecrement) btnDecrement.disabled = newValue === 1;
    if (btnIncrement) btnIncrement.disabled = newValue === maxStock;
  };

  if (btnDecrement) {
    btnDecrement.addEventListener("click", () => {
      let currentVal = parseInt(quantityInput.value, 10);
      updateQuantity(currentVal - 1);
    });
  }

  if (btnIncrement) {
    btnIncrement.addEventListener("click", () => {
      let currentVal = parseInt(quantityInput.value, 10);
      updateQuantity(currentVal + 1);
    });
  }

  function showToast(message, type = "success") {
    const container = document.getElementById("toast-container");

    const toast = document.createElement("div");
    toast.classList.add("toast", type);
    toast.textContent = message;

    container.appendChild(toast);

    setTimeout(() => {
      toast.remove();
    }, 4000);
  }

  if (cartForm) {
    cartForm.addEventListener("submit", function (e) {
      e.preventDefault();

      const formData = new FormData(cartForm);
      const data = {
        product_id: parseInt(formData.get("product_id"), 10),
        quantity: parseInt(formData.get("quantity"), 10),
      };

      if (isNaN(data.quantity) || data.quantity <= 0) {
        // messageEl.textContent = "Jumlah harus minimal 1.";
        // messageEl.className = "error";
        showToast("Jumlah harus minimal 1.", "error");
        return;
      }

      if (data.quantity > maxStock) {
        // messageEl.textContent = `Jumlah melebihi stok (Maks: ${maxStock}).`;
        // messageEl.className = "error";
        showToast(`Jumlah melebihi stok (Maks: ${maxStock}).`, "error");
        return;
      }

      // messageEl.textContent = "Menambahkan ke keranjang...";
      // messageEl.className = "success";

      try {
        btnAddToCart.disabled = true;
        btnAddToCart.classList.add("loading");
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function () {
          btnAddToCart.disabled = false;
          btnAddToCart.classList.remove("loading");
          if (xhttp.status >= 200 && xhttp.status < 300) {
            try {
              const result = JSON.parse(xhttp.responseText);

              if (result.success) {
                // messageEl.textContent = "Produk berhasil ditambahkan!";
                // messageEl.className = "success";
                showToast("Produk berhasil ditambahkan!", "success");

                if (window.updateCartBadge) {
                  window.updateCartBadge();
                }
              } else {
                // messageEl.textContent =
                //   result.message || "Gagal menambahkan produk.";
                // messageEl.className = "error";
                showToast(
                  result.message || "Gagal menambahkan produk.",
                  "error"
                );
              }
            } catch (parseError) {
              //   console.error("Parse error:", parseError);
              //   messageEl.textContent =
              //     "Terjadi kesalahan saat memproses response.";
              //   messageEl.className = "error";
              showToast("Terjadi kesalahan saat memproses response.", "error");
            }
          } else {
            // messageEl.textContent = "Gagal menambahkan produk.";
            // messageEl.className = "error";
            showToast("Gagal menambahkan produk.", "error");
          }
        };

        // Handle errors
        xhttp.onerror = function () {
          // messageEl.textContent = "Tidak dapat terhubung ke server.";
          // messageEl.className = "error";
          btnAddToCart.disabled = false;
          btnAddToCart.classList.remove("loading");
          showToast("Tidak dapat terhubung ke server.", "error");
        };

        // Send request
        xhttp.open("POST", "/api/cart/cart.php");
        xhttp.setRequestHeader("Content-Type", "application/json");
        xhttp.setRequestHeader("Accept", "application/json");
        xhttp.send(JSON.stringify(data));
      } catch (error) {
        // messageEl.textContent = "Tidak dapat terhubung ke server.";
        // messageEl.className = "error";
        btnAddToCart.disabled = false;
        btnAddToCart.classList.remove("loading");
        showToast("Tidak dapat terhubung ke server.", "error");
      }
    });
  }
});
