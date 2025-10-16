// ========================================
// Login Page Handler
// ========================================

document.addEventListener("DOMContentLoaded", function () {
  // Only initialize if on login page
  const loginForm = document.getElementById("login-form");
  if (!loginForm) return;

  // Initialize login form
  initLoginForm();
});

/**
 * Initialize login form submission
 */
function initLoginForm() {
  const form = document.getElementById("login-form");
  const loginBtn = document.getElementById("login-btn");
  const btnText = loginBtn.querySelector(".btn-text");
  const btnLoading = loginBtn.querySelector(".btn-loading");

  form.addEventListener("submit", async function (e) {
    e.preventDefault();
    hideAlert();

    // Get form values
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;

    // Client-side validation
    if (!email) {
      showAlert("Email harus diisi", "error");
      return;
    }

    if (!isValidEmail(email)) {
      showAlert("Format email tidak valid", "error");
      return;
    }

    if (!password) {
      showAlert("Password harus diisi", "error");
      return;
    }

    // Show loading state
    loginBtn.disabled = true;
    btnText.style.display = "none";
    btnLoading.style.display = "inline";

    try {
      // Prepare form data
      const formData = new FormData();
      formData.append("email", email);
      formData.append("password", password);

      // Send request to API
      const response = await fetch("/php/src/api/auth/login.php", {
        method: "POST",
        body: formData,
      });

      const result = await response.json();

      if (result.success) {
        showAlert(result.message || "Login berhasil! Mengalihkan...", "success");

        // Redirect to dashboard after 1 second
        setTimeout(() => {
          window.location.href = result.redirect;
        }, 1000);
      } else {
        showAlert(result.message || "Login gagal", "error");

        // Reset button state
        loginBtn.disabled = false;
        btnText.style.display = "inline";
        btnLoading.style.display = "none";
      }
    } catch (error) {
      console.error("Login error:", error);
      showAlert("Terjadi kesalahan saat login. Silakan coba lagi.", "error");

      // Reset button state
      loginBtn.disabled = false;
      btnText.style.display = "inline";
      btnLoading.style.display = "none";
    }
  });
}
