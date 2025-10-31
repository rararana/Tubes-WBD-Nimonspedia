document.addEventListener("DOMContentLoaded", () => {
  const cartForm = document.getElementById("add-to-cart-form");
  const messageEl = document.getElementById("cart-message");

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

  if (cartForm) {
    cartForm.addEventListener("submit", async (e) => {
      e.preventDefault();

      const formData = new FormData(cartForm);
      const data = {
        product_id: parseInt(formData.get("product_id"), 10),
        quantity: parseInt(formData.get("quantity"), 10),
      };

      if (isNaN(data.quantity) || data.quantity <= 0) {
        messageEl.textContent = "Jumlah harus minimal 1.";
        messageEl.className = "error";
        return;
      }

      if (data.quantity > maxStock) {
        messageEl.textContent = `Jumlah melebihi stok (Maks: ${maxStock}).`;
        messageEl.className = "error";
        return;
      }

      // messageEl.textContent = "Menambahkan ke keranjang...";
      // messageEl.className = "success";

      try {
        const response = await fetch("/api/cart/cart.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
          },
          body: JSON.stringify(data),
        });

        const result = await response.json();

        if (response.ok && result.success) {
          messageEl.textContent = "Produk berhasil ditambahkan!";
          messageEl.className = "success";

          if (window.updateCartBadge) {
            window.updateCartBadge();
          }
        } else {
          messageEl.textContent = result.message || "Gagal menambahkan produk.";
          messageEl.className = "error";
        }
      } catch (error) {
        messageEl.textContent = "Tidak dapat terhubung ke server.";
        messageEl.className = "error";
      }
    });
  }
});
