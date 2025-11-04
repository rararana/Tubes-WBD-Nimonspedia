// ========================================
// Login Page Handler
// ========================================

document.addEventListener("DOMContentLoaded", function () {
  // Only initialize if on login page
  const loginForm = document.getElementById("login-form");
  if (!loginForm) return;

  // Initialize login form
  initPasswordToggle();
  initLoginForm();
});

/**
 * Initialize password visibility toggle
 */
function initPasswordToggle() {
  document.querySelectorAll(".toggle-password").forEach((toggle) => {
    toggle.innerHTML = '<i class="fas fa-eye"></i>';
    toggle.addEventListener("click", () => {
      const input = toggle.parentElement.querySelector("input");
      const icon = toggle.querySelector("i");

      if (!input) return;

      const type =
        input.getAttribute("type") === "password" ? "text" : "password";

      input.setAttribute("type", type);
      if (type === "password") {
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
      } else {
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
      }
    });
  });
}

/**
 * Initialize login form submission
 */
function initLoginForm() {
  const form = document.getElementById("login-form");
  const loginBtn = document.getElementById("login-btn");
  const btnText = loginBtn.querySelector(".btn-text");
  const btnLoading = loginBtn.querySelector(".btn-loading");

  form.addEventListener("submit", function (e) {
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

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = function () {
        // Reset button state
        loginBtn.disabled = false;
        btnText.style.display = "inline";
        btnLoading.style.display = "none";

        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              showAlert(
                result.message || "Login berhasil! Mengalihkan...",
                "success"
              );

              // Redirect to dashboard after 1 second
              setTimeout(() => {
                window.location.href = result.redirect;
              }, 1000);
            } else {
              showAlert(result.message || "Login gagal", "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            showAlert("Terjadi kesalahan saat memproses response", "error");
          }
        } else {
          showAlert(
            "Email atau password Anda salah. Silahkan coba lagi.",
            "error"
          );
        }
      };

      // Handle errors
      xhttp.onerror = function () {
        console.error("Login error:", xhttp.statusText);
        showAlert("Terjadi kesalahan saat login. Silakan coba lagi.", "error");

        // Reset button state
        loginBtn.disabled = false;
        btnText.style.display = "inline";
        btnLoading.style.display = "none";
      };

      // Send request
      xhttp.open("POST", "/api/auth/login.php");
      xhttp.send(formData);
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
