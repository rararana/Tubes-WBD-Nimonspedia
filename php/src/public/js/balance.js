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
    topupForm.addEventListener("submit", function(e) {
      e.preventDefault();
      const amount = topupAmountInput.value;
      clearMessage();

      if (!amount || parseInt(amount) < 10000) {
        showMessage("Masukkan jumlah minimal Rp 10.000.", "error");
        return;
      }

      showMessage("Memproses top-up...", "success");

      try {
        // Create an XMLHttpRequest object
        const xhttp = new XMLHttpRequest();

        // Define a callback function
        xhttp.onload = function() {
          if (xhttp.status === 200) {
            try {
              const result = JSON.parse(xhttp.responseText);

              if (result.success) {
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
            } catch (parseError) {
              console.error("Parse error:", parseError);
              showMessage("Terjadi kesalahan saat memproses response.", "error");
            }
          } else {
            showMessage("Terjadi kesalahan.", "error");
          }
        };

        // Handle errors
        xhttp.onerror = function() {
          console.error("Error:", xhttp.statusText);
          showMessage("Tidak dapat terhubung ke server.", "error");
        };

        // Prepare request data
        const requestData = JSON.stringify({ 
          amount: parseInt(amount), 
          action: "topup" 
        });

        // Send request
        xhttp.open("POST", "/api/balance/balance.php");
        xhttp.setRequestHeader("Content-Type", "application/json");
        xhttp.setRequestHeader("Accept", "application/json");
        xhttp.send(requestData);
      } catch (error) {
        console.error("Error:", error);
        showMessage("Tidak dapat terhubung ke server.", "error");
      }
    });
  }
});
