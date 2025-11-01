document.addEventListener("DOMContentLoaded", () => {
  const passwordForm = document.getElementById("password-form");
  const savePasswordBtn = document.getElementById("save-password-btn");
  const modal = document.getElementById("confirmation-modal");
  const modalMessage = document.getElementById("modal-message");
  const confirmYesBtn = document.getElementById("confirm-yes-btn");
  const confirmNoBtn = document.getElementById("confirm-no-btn");

  const oldPasswordInput = document.getElementById("old-password");
  const newPasswordInput = document.getElementById("new-password");
  const confirmPasswordInput = document.getElementById("confirm-password");
  const rulesList = {
    length: document.getElementById("rule-length"),
    lower: document.getElementById("rule-lower"),
    upper: document.getElementById("rule-upper"),
    number: document.getElementById("rule-number"),
    symbol: document.getElementById("rule-symbol"),
  };
  const passwordMatchError = document.getElementById("password-match-error");

  let formToSubmit = null;

  document.querySelectorAll(".toggle-password").forEach((toggle) => {
    toggle.addEventListener("click", () => {
      const input = toggle.previousElementSibling;
      const type =
        input.getAttribute("type") === "password" ? "text" : "password";
      input.setAttribute("type", type);
      toggle.textContent = type === "password" ? "👁️" : "🙈";
    });
  });

  // Password validation
  const validationRules = {
    length: (val) => val.length >= 8,
    lower: (val) => /[a-z]/.test(val),
    upper: (val) => /[A-Z]/.test(val),
    number: (val) => /[0-9]/.test(val),
    symbol: (val) => /[\W_]/.test(val),
  };

  newPasswordInput.addEventListener("input", () => {
    const value = newPasswordInput.value;
    for (const rule in rulesList) {
      if (validationRules[rule](value)) {
        rulesList[rule].classList.add("valid");
      } else {
        rulesList[rule].classList.remove("valid");
      }
    }
    validatePasswordMatch();
  });

  const validatePasswordMatch = () => {
    if (
      confirmPasswordInput.value &&
      newPasswordInput.value !== confirmPasswordInput.value
    ) {
      passwordMatchError.textContent = "Password tidak cocok.";
      return false;
    } else {
      passwordMatchError.textContent = "";
      return true;
    }
  };
  confirmPasswordInput.addEventListener("input", validatePasswordMatch);

  const showModal = (message) => {
    modalMessage.textContent = message;
    modal.classList.add("active");
  };

  const hideModal = () => {
    modal.classList.remove("active");
    formToSubmit = null;
  };

  passwordForm.addEventListener("submit", (e) => {
    e.preventDefault();

    const isPasswordValid = Object.values(rulesList).every((li) =>
      li.classList.contains("valid")
    );
    const isPasswordMatch = validatePasswordMatch();

    if (!oldPasswordInput.value) {
      alert("Silakan masukkan password lama Anda.");
      return;
    }
    if (oldPasswordInput.value === newPasswordInput.value) {
      alert("Password baru tidak boleh sama dengan password lama.");
      return;
    }
    if (!isPasswordValid) {
      alert("Password baru Anda belum memenuhi semua kriteria.");
      return;
    }
    if (!isPasswordMatch) {
      alert("Konfirmasi password tidak cocok.");
      return;
    }

    formToSubmit = passwordForm;
    showModal("Anda yakin ingin mengubah password?");
  });

  confirmNoBtn.addEventListener("click", hideModal);

  confirmYesBtn.addEventListener("click", () => {
    if (formToSubmit) {
      const url = "/api/user/update-password.php";
      sendAjaxRequest(formToSubmit, savePasswordBtn, url);
      hideModal();
    }
  });

  function sendAjaxRequest(form, button, url) {
    const formData = new FormData(form);
    const xhr = new XMLHttpRequest();

    button.disabled = true;
    button.classList.add("loading");

    xhr.open("POST", url, true);
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

    xhr.onload = function () {
      button.disabled = false;
      button.classList.remove("loading");

      if (xhr.status >= 200 && xhr.status < 300) {
        try {
          const response = JSON.parse(xhr.responseText);
          if (response.success) {
            alert(response.message || "Password berhasil diubah!"); // TODO: change into toast notif
            form.reset();
            Object.values(rulesList).forEach((li) =>
              li.classList.remove("valid")
            );
            window.location.href = "/profile.php";
          } else {
            alert("Gagal: " + (response.message || "Terjadi kesalahan."));
          }
        } catch (err) {
          alert("Terjadi kesalahan respon dari server.");
        }
      } else {
        alert("Error: Terjadi kesalahan server. Status: " + xhr.status);
      }
    };

    xhr.onerror = function () {
      button.disabled = false;
      button.classList.remove("loading");
      alert("Terjadi kesalahan jaringan.");
    };

    xhr.send(formData);
  }
});
