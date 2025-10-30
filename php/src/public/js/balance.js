document.addEventListener("DOMContentLoaded", () => {
  // Select modal elements
  const openModalBtn = document.getElementById("openTopupModal");
  const closeModalBtn = document.getElementById("closeTopupModal");
  const overlay = document.getElementById("topupOverlay");
  const modal = document.getElementById("topupModal");
  const topupForm = document.getElementById("topupForm");
  const topupAmountInput = document.getElementById("topupAmount");
  const topupMessage = document.getElementById("topupMessage");
  const navBalanceEl = document.querySelector(".nav-balance strong");

  const clearMessage = () => {
    topupMessage.textContent = "";
    topupMessage.className = "modal-message";
  };

  const showMessage = (message, type = "error") => {
    topupMessage.textContent = message;
    topupMessage.className = `modal-message ${type}`;
  };

  const openModal = () => {
    if (overlay) overlay.classList.add("active");
    if (modal) modal.classList.add("active");
  };

  const closeModal = () => {
    if (overlay) overlay.classList.remove("active");
    if (modal) modal.classList.remove("active");
    if (topupForm) topupForm.reset();
    clearMessage();
  };

  if (openModalBtn && closeModalBtn && overlay && modal && topupForm) {
    openModalBtn.addEventListener("click", openModal);
    closeModalBtn.addEventListener("click", closeModal);
    overlay.addEventListener("click", closeModal);

    // Handle Form Submission
    topupForm.addEventListener("submit", async (e) => {
      e.preventDefault();
      const amount = topupAmountInput.value;
      clearMessage();

      if (!amount || parseInt(amount) < 10000) {
        showMessage("Masukkan jumlah minimal Rp 10.000.", "error");
        return;
      }

      showMessage("Memproses top-up...", "success");

      try {
        const response = await fetch("/api/balance/balance.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
          },
          body: JSON.stringify({ amount: parseInt(amount), action: "topup" }),
        });

        const result = await response.json();

        if (response.ok && result.success) {
          showMessage(
            "Top-up berhasil! Saldo Anda telah diperbarui.",
            "success"
          );

          if (navBalanceEl && result.newBalanceFormatted) {
            navBalanceEl.textContent = result.newBalanceFormatted;
          }

          setTimeout(closeModal, 2000);
        } else {
          showMessage(result.message || "Terjadi kesalahan.", "error");
        }
      } catch (error) {
        console.error("Error:", error);
        showMessage("Tidak dapat terhubung ke server.", "error");
      }
    });
  }
});
