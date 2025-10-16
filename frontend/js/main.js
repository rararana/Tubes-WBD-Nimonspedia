// ========================================
// Utility Functions (Keep these!)
// ========================================

/**
 * Show alert message
 */
function showAlert(message, type = "info") {
  const alertEl = document.getElementById("alert-message");
  if (!alertEl) return;

  alertEl.className = `alert alert-${type}`;
  alertEl.textContent = message;
  alertEl.style.display = "block";

  // Auto-hide after 5 seconds
  setTimeout(hideAlert, 5000);
}

/**
 * Hide alert message
 */
function hideAlert() {
  const alertEl = document.getElementById("alert-message");
  if (alertEl) {
    alertEl.style.display = "none";
  }
}

/**
 * Validate email format
 */
function isValidEmail(email) {
  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailRegex.test(email);
}

/**
 * Validate password strength
 */
function validatePasswordStrength(password) {
  const checks = {
    length: password.length >= 8,
    uppercase: /[A-Z]/.test(password),
    lowercase: /[a-z]/.test(password),
    number: /[0-9]/.test(password),
    symbol: /[^A-Za-z0-9]/.test(password),
  };

  const passed = Object.values(checks).filter(Boolean).length;

  return {
    checks,
    passed,
    total: 5,
    strength: passed === 5 ? "strong" : passed >= 3 ? "medium" : "weak",
  };
}

/**
 * Format file size
 */
function formatFileSize(bytes) {
  if (bytes === 0) return "0 Bytes";
  const k = 1024;
  const sizes = ["Bytes", "KB", "MB", "GB"];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + " " + sizes[i];
}

// ========================================
// Smooth Scrolling (Keep for UX)
// ========================================

function initSmoothScroll() {
  const links = document.querySelectorAll('a[href^="#"]');

  links.forEach((link) => {
    link.addEventListener("click", function (e) {
      const href = this.getAttribute("href");
      if (href === "#") return;

      const target = document.querySelector(href);
      if (target) {
        e.preventDefault();
        target.scrollIntoView({
          behavior: "smooth",
          block: "start",
        });
      }
    });
  });
}

// ========================================
// Initialize on Page Load
// ========================================

document.addEventListener("DOMContentLoaded", function () {
  initSmoothScroll();

  // Show any success/error messages from URL params
  const urlParams = new URLSearchParams(window.location.search);
  const successMsg = urlParams.get("success");
  const errorMsg = urlParams.get("error");

  if (successMsg) {
    showAlert(decodeURIComponent(successMsg), "success");
  }
  if (errorMsg) {
    showAlert(decodeURIComponent(errorMsg), "error");
  }
});
