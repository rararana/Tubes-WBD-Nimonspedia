// ========================================
// Register Page Handler - Basic Form (No AJAX)
// ========================================

let quillEditor = null;

document.addEventListener("DOMContentLoaded", function () {
  // Only initialize if on register page
  const registerForm = document.querySelector(".auth-form");
  if (!registerForm) return;

  // Initialize Quill editor
  initQuillEditor();

  // Initialize role toggle
  initRoleToggle();

  // Initialize password validation indicators
  initPasswordValidation();

  // Initialize file upload preview
  initFileUpload();
});

/**
 * Initialize Quill rich text editor
 */
function initQuillEditor() {
  const editorElement = document.getElementById("quill-editor");
  if (!editorElement || typeof Quill === "undefined") return;

  quillEditor = new Quill("#quill-editor", {
    theme: "snow",
    placeholder: "Deskripsikan toko Anda dengan detail...",
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ["bold", "italic", "underline"],
        [{ list: "ordered" }, { list: "bullet" }],
        ["link"],
        ["clean"],
      ],
    },
  });

  // Load existing content if available
  const hiddenInput = document.getElementById("store_description");
  if (hiddenInput && hiddenInput.value) {
    quillEditor.root.innerHTML = hiddenInput.value;
  }

  // Sync Quill content with hidden input
  quillEditor.on("text-change", function () {
    const html = quillEditor.root.innerHTML;
    if (hiddenInput) {
      hiddenInput.value = html;
    }
  });

  // Sync hidden input before form submission
  const form = document.querySelector(".auth-form");
  if (form) {
    form.addEventListener("submit", function () {
      if (hiddenInput && quillEditor) {
        hiddenInput.value = quillEditor.root.innerHTML;
      }
    });
  }
}

/**
 * Initialize role toggle (show/hide seller fields)
 */
function initRoleToggle() {
  const roleInputs = document.querySelectorAll('input[name="role_display"]');
  const sellerFields = document.getElementById("seller-fields");
  const hiddenRoleInput = document.getElementById("role");

  function toggleSellerFields() {
    const selectedRole = document.querySelector('input[name="role_display"]:checked').value;

    // Update hidden input
    if (hiddenRoleInput) {
      hiddenRoleInput.value = selectedRole;
    }

    if (selectedRole === "SELLER") {
      sellerFields.style.display = "block";
      // Make seller fields required
      const storeNameInput = document.getElementById("store_name");
      const storeDescInput = document.getElementById("store_description");
      if (storeNameInput) storeNameInput.required = true;
      if (storeDescInput) storeDescInput.required = true;
    } else {
      sellerFields.style.display = "none";
      // Make seller fields optional
      const storeNameInput = document.getElementById("store_name");
      const storeDescInput = document.getElementById("store_description");
      if (storeNameInput) {
        storeNameInput.required = false;
        storeNameInput.value = "";
      }
      if (storeDescInput) {
        storeDescInput.required = false;
        storeDescInput.value = "";
      }
      // Clear Quill editor
      if (quillEditor) {
        quillEditor.setText("");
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
 * Initialize password validation indicators
 */
function initPasswordValidation() {
  const passwordInput = document.getElementById("password");
  const confirmPasswordInput = document.getElementById("confirm_password");

  // Add password strength indicator
  if (passwordInput) {
    passwordInput.addEventListener("input", function () {
      const strength = validatePasswordStrength(this.value);
      const strengthDiv = document.getElementById("password-strength");
      if (strengthDiv && strength.length === 0 && this.value) {
        strengthDiv.innerHTML = '<span style="color: green;">✓ Password kuat</span>';
      } else if (strengthDiv && this.value) {
        strengthDiv.innerHTML = '<span style="color: red;">Harus ada: ' + strength.join(", ") + "</span>";
      } else if (strengthDiv) {
        strengthDiv.innerHTML = "";
      }
    });
  }

  // Add password match checker
  if (confirmPasswordInput && passwordInput) {
    confirmPasswordInput.addEventListener("input", function () {
      const matchDiv = document.getElementById("password-match-message");
      if (matchDiv) {
        if (this.value === passwordInput.value && this.value !== "") {
          matchDiv.innerHTML = '<span style="color: green;">✓ Password cocok</span>';
        } else if (this.value !== "") {
          matchDiv.innerHTML = '<span style="color: red;">✗ Password tidak cocok</span>';
        } else {
          matchDiv.innerHTML = "";
        }
      }
    });
  }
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
    const allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/gif", "image/webp"];
    if (!allowedTypes.includes(file.type)) {
      alert("Format file harus gambar (JPEG, PNG, GIF, WEBP)");
      fileInput.value = "";
      return;
    }

    // Validate file size (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
      alert("Ukuran file maksimal 5MB");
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

function formatFileSize(bytes) {
  if (bytes === 0) return "0 Bytes";
  const k = 1024;
  const sizes = ["Bytes", "KB", "MB"];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return Math.round((bytes / Math.pow(k, i)) * 100) / 100 + " " + sizes[i];
}
