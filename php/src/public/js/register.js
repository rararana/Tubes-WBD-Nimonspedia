// ========================================
// Register Page Handler
// ========================================

let quillEditor = null;

document.addEventListener("DOMContentLoaded", function () {
  // Only initialize if on register page
  const registerForm = document.getElementById("register-form");
  if (!registerForm) return;

  // Initialize Quill editor
  initQuillEditor();

  // Initialize role toggle
  initRoleToggle();

  // Initialize password toggle
  initPasswordToggle();

  // Initialize file upload preview
  initFileUpload();

  // Initialize character counter
  initCharacterCounter();

  // Initialize form submission
  initRegisterForm();
});

/**
 * Initialize Quill rich text editor
 */
function initQuillEditor() {
  const editorElement = document.getElementById("quill-editor");
  if (!editorElement) return;

  quillEditor = new Quill("#quill-editor", {
    theme: "snow",
    placeholder: "Deskripsikan toko Anda dengan detail...",
    modules: {
      toolbar: [
        [{ header: [1, 2, 3, false] }],
        ["bold", "italic", "underline", "strike"],
        [{ list: "ordered" }, { list: "bullet" }],
        [{ color: [] }, { background: [] }],
        ["link"],
        ["clean"],
      ],
    },
  });

  // Sync Quill content with hidden input
  quillEditor.on("text-change", function () {
    const text = quillEditor.getText().trim();
    const hiddenInput = document.getElementById("store_description");
    if (hiddenInput) {
      hiddenInput.value = text;
    }
  });
}

/**
 * Initialize role toggle (show/hide seller fields)
 */
function initRoleToggle() {
  const roleInputs = document.querySelectorAll('input[name="role"]');
  const sellerFields = document.getElementById("seller-fields");

  function toggleSellerFields() {
    const selectedRole = document.querySelector(
      'input[name="role"]:checked'
    ).value;
    if (selectedRole === "SELLER") {
      sellerFields.style.display = "block";
      // Make seller fields required
      document.getElementById("store_name").required = true;
    } else {
      sellerFields.style.display = "none";
      // Make seller fields optional
      const storeNameInput = document.getElementById("store_name");
      const storeDescInput = document.getElementById("store_description");

      if (storeNameInput) {
        storeNameInput.required = false;
        storeNameInput.value = "";
      }

      if (quillEditor) {
        quillEditor.setText("");
      }

      if (storeDescInput) {
        storeDescInput.value = "";
      }

      // Clear file upload
      const fileInput = document.getElementById("store_logo");
      if (fileInput) {
        fileInput.value = "";
        const preview = document.getElementById("image-preview");
        if (preview) preview.innerHTML = "";
      }
    }
  }

  roleInputs.forEach((input) => {
    input.addEventListener("change", toggleSellerFields);
  });

  // Initialize on page load
  toggleSellerFields();
}

/**
 * Initialize password visibility toggle
 */
function initPasswordToggle() {
  document.querySelectorAll(".toggle-password").forEach((toggle) => {
    toggle.innerHTML = '<i class="fas fa-eye"></i>';
    toggle.addEventListener("click", () => {
      const input = toggle.previousElementSibling;
      const icon = toggle.querySelector("i");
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

  const passwordInput = document.getElementById("password");
  const confirmPasswordInput = document.getElementById("confirm_password");

  // Add password strength indicator
  if (passwordInput) {
    passwordInput.addEventListener("input", function () {
      const strength = validatePasswordStrength(this.value);
      const strengthDiv = document.getElementById("password-strength");
      if (strengthDiv && strength.length === 0) {
        strengthDiv.innerHTML =
          '<span style="color: green;">✓ Password kuat</span>';
      } else if (strengthDiv && this.value) {
        strengthDiv.innerHTML =
          '<span style="color: red;">Harus ada: ' +
          strength.join(", ") +
          "</span>";
      } else if (strengthDiv) {
        strengthDiv.innerHTML = "";
      }
    });
  }

  // Add password match checker
  if (confirmPasswordInput) {
    confirmPasswordInput.addEventListener("input", function () {
      const matchDiv = document.getElementById("password-match-message");
      if (matchDiv) {
        if (this.value === passwordInput.value && this.value !== "") {
          matchDiv.innerHTML =
            '<span style="color: green;">✓ Password cocok</span>';
        } else if (this.value !== "") {
          matchDiv.innerHTML =
            '<span style="color: red;">✗ Password tidak cocok</span>';
        } else {
          matchDiv.innerHTML = "";
        }
      }
    });
  }
}

// Add password match checker
if (confirmPasswordInput) {
  confirmPasswordInput.addEventListener("input", function () {
    const matchDiv = document.getElementById("password-match-message");
    if (matchDiv) {
      if (this.value === passwordInput.value && this.value !== "") {
        matchDiv.innerHTML =
          '<span style="color: green;">✓ Password cocok</span>';
      } else if (this.value !== "") {
        matchDiv.innerHTML =
          '<span style="color: red;">✗ Password tidak cocok</span>';
      } else {
        matchDiv.innerHTML = "";
      }
    }
  });
}

/**
 * Initialize file upload and preview
 */
function initFileUpload() {
  const fileInput = document.getElementById("store_logo");
  const preview = document.getElementById("image-preview");
  const fileLabel = document.querySelector(".file-label .file-text");

  if (!fileInput) return;

  fileInput.addEventListener("change", function (e) {
    const file = e.target.files[0];
    if (!file) return;

    // Validate file type
    const allowedTypes = [
      "image/jpeg",
      "image/jpg",
      "image/png",
      "image/gif",
      "image/webp",
    ];
    if (!allowedTypes.includes(file.type)) {
      showAlert("Format file harus gambar (JPEG, PNG, GIF, WEBP)", "error");
      fileInput.value = "";
      return;
    }

    // Validate file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
      showAlert("Ukuran file maksimal 5MB", "error");
      fileInput.value = "";
      return;
    }

    // Update label
    if (fileLabel) {
      fileLabel.textContent = file.name;
    }

    // Show preview
    const reader = new FileReader();
    reader.onload = function (e) {
      preview.innerHTML = `
        <div class="preview-container">
          <img src="${
            e.target.result
          }" alt="Logo Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
          <p><strong>${file.name}</strong> (${formatFileSize(file.size)})</p>
          <button type="button" class="btn-remove-preview" onclick="removeImagePreview()">✕ Hapus</button>
        </div>
      `;
    };
    reader.readAsDataURL(file);
  });
}

function removeImagePreview() {
  const fileInput = document.getElementById("store_logo");
  const preview = document.getElementById("image-preview");
  const fileLabel = document.querySelector(".file-label .file-text");

  if (fileInput) fileInput.value = "";
  if (preview) preview.innerHTML = "";
  if (fileLabel) fileLabel.textContent = "Pilih file gambar";
}

/**
 * Initialize character counter for store name
 */
function initCharacterCounter() {
  const storeNameInput = document.getElementById("store_name");
  if (!storeNameInput) return;

  storeNameInput.addEventListener("input", function () {
    // Optional: Add character counter display if needed
  });
}

/**
 * Validate password strength
 */
function validatePasswordStrength(password) {
  const errors = [];

  if (password.length < 8) {
    errors.push("minimal 8 karakter");
  }
  if (!/[A-Z]/.test(password)) {
    errors.push("huruf besar");
  }
  if (!/[a-z]/.test(password)) {
    errors.push("huruf kecil");
  }
  if (!/[0-9]/.test(password)) {
    errors.push("angka");
  }
  if (!/[^A-Za-z0-9]/.test(password)) {
    errors.push("simbol");
  }

  return errors;
}

/**
 * Initialize register form submission
 */
function initRegisterForm() {
  const form = document.getElementById("register-form");
  const registerBtn = document.getElementById("register-btn");
  const btnText = registerBtn.querySelector(".btn-text");
  const btnLoading = registerBtn.querySelector(".btn-loading");

  function resetButtonState() {
    registerBtn.disabled = false;
    btnLoading.style.display = "none";
    btnText.style.display = "inline";
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();
    hideAlert();

    // Get form values
    const name = document.getElementById("name").value.trim();
    const email = document.getElementById("email").value.trim();
    const password = document.getElementById("password").value;
    const confirmPassword = document.getElementById("confirm_password").value;
    const address = document.getElementById("address").value.trim();
    const role = document.querySelector('input[name="role"]:checked').value;

    // Client-side validation
    if (!name || !email || !password || !confirmPassword || !address) {
      showAlert("Semua field wajib harus diisi", "error");
      return;
    }

    if (name.length < 3) {
      showAlert("Nama harus minimal 3 karakter", "error");
      return;
    }

    if (!isValidEmail(email)) {
      showAlert("Format email tidak valid", "error");
      return;
    }

    // Validate password strength
    const passwordErrors = validatePasswordStrength(password);
    if (passwordErrors.length > 0) {
      showAlert(
        "Password harus mengandung: " + passwordErrors.join(", "),
        "error"
      );
      return;
    }

    if (password !== confirmPassword) {
      showAlert("Password dan konfirmasi password tidak cocok", "error");
      return;
    }

    if (address.length < 10) {
      showAlert("Alamat harus minimal 10 karakter", "error");
      return;
    }

    // Validate seller-specific fields
    if (role === "SELLER") {
      const storeName = document.getElementById("store_name").value.trim();

      if (!storeName) {
        showAlert("Nama toko harus diisi", "error");
        return;
      }

      if (storeName.length < 3) {
        showAlert("Nama toko minimal 3 karakter", "error");
        return;
      }

      if (storeName.length > 100) {
        showAlert("Nama toko maksimal 100 karakter", "error");
        return;
      }

      const storeDescPlainText = quillEditor
        ? quillEditor.getText().trim()
        : "";

      if (!storeDescPlainText || storeDescPlainText.length < 10) {
        showAlert(
          `Deskripsi toko minimal 10 karakter (saat ini: ${storeDescPlainText.length} karakter)`,
          "error"
        );
        return;
      }
    }

    try {
      registerBtn.disabled = true;
      btnText.style.display = "none";
      btnLoading.style.display = "inline";
      // Prepare form data
      const formData = new FormData();
      formData.append("name", name);
      formData.append("email", email);
      formData.append("password", password);
      formData.append("address", address);
      formData.append("role", role);

      if (role === "SELLER") {
        formData.append(
          "store_name",
          document.getElementById("store_name").value.trim()
        );

        // Get plain text content from Quill (without HTML tags)
        const storeDescriptionText = quillEditor
          ? quillEditor.getText().trim()
          : "";
        formData.append("store_description", storeDescriptionText);

        // Add logo file if selected
        const logoFile = document.getElementById("store_logo").files[0];
        if (logoFile) {
          formData.append("store_logo", logoFile);
        }
      }

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = function () {
        try {
          const result = JSON.parse(xhttp.responseText);
          if (
            (xhttp.status === 200 || xhttp.status === 201) &&
            result.success
          ) {
            showAlert("Registrasi berhasil! Mengalihkan...", "success");
            setTimeout(() => {
              // Redirect based on role
              if (result.role === "SELLER" || role === "SELLER") {
                window.location.href = "/seller-dashboard.php";
              } else {
                window.location.href = "/product-discovery.php";
              }
            }, 1500);
          } else {
            resetButtonState();
            showAlert(result.message || "Registrasi gagal", "error");
          }
        } catch (parseError) {
          resetButtonState();
          console.error("Parse error:", parseError);
          showAlert("Terjadi kesalahan. Response server tidak valid.", "error");
        }
      };

      // Handle errors
      xhttp.onerror = function () {
        resetButtonState();
        console.error("Registration error:", xhttp.statusText);
        showAlert("Terjadi kesalahan saat registrasi", "error");
      };

      // Send request
      xhttp.open("POST", "/api/auth/register.php");
      xhttp.send(formData);
    } catch (error) {
      resetButtonState();
      console.error("Registration error:", error);
      showAlert("Terjadi kesalahan saat registrasi", "error");
    }
  });
}
