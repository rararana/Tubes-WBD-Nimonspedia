class StoreManager {
  constructor() {
    this.apiBase = "/api/stores/stores.php";
    this.isEditing = false;
    this.quill = null;
    this.init();
  }

  init() {
    this.bindEvents();
    this.waitForQuill();
  }

  waitForQuill() {
    if (typeof Quill !== 'undefined') {
      this.initQuillEditor();
    } else {
      setTimeout(() => this.waitForQuill(), 100);
    }
  }

  bindEvents() {
    // Edit store button
    document.getElementById("editStoreBtn").addEventListener("click", () => {
      this.toggleEditMode();
    });

    // Cancel edit button
    document.getElementById("cancelEditBtn").addEventListener("click", () => {
      this.cancelEdit();
    });

    // Form submit
    document.getElementById("editStoreForm").addEventListener("submit", (e) => {
      e.preventDefault();
      this.handleFormSubmit();
    });

    // File upload handling
    this.setupFileUpload();
  }

  initQuillEditor() {
    try {      
      const editorElement = document.getElementById("storeDescriptionEditor");
      if (!editorElement) {
        return;
      }

      this.quill = new Quill("#storeDescriptionEditor", {
        theme: "snow",
        placeholder: "Masukkan deskripsi toko yang menarik...",
        modules: {
          toolbar: [
            ["bold", "italic", "underline"],
            [{ list: "ordered" }, { list: "bullet" }],
            ["link"],
            ["clean"],
          ],
        },
      });

      this.quill.on("selection-change", (range) => {
        const editor = document.querySelector(".quill-editor");
        if (editor) {
          if (range) {
            editor.classList.add("focused");
          } else {
            editor.classList.remove("focused");
          }
        }
      });
    } catch (error) {
      console.error('Error initializing Quill editor:', error);
    }
  }

  toggleEditMode() {
    const storeInfo = document.getElementById("storeInfo");
    const storeForm = document.getElementById("storeForm");
    const editBtn = document.getElementById("editStoreBtn");

    if (!this.isEditing) {
      storeInfo.style.display = "none";
      storeForm.style.display = "block";
      editBtn.textContent = "Batal Edit";
      this.isEditing = true;

      // Populate Quill editor with existing description
      this.populateQuillEditor();
    } else {
      this.cancelEdit();
    }
  }

  cancelEdit() {
    const storeInfo = document.getElementById("storeInfo");
    const storeForm = document.getElementById("storeForm");
    const editBtn = document.getElementById("editStoreBtn");

    storeInfo.style.display = "block";
    storeForm.style.display = "none";
    editBtn.textContent = "Edit Toko";
    this.isEditing = false;

    // Reset form
    this.resetForm();
  }

  resetForm() {
    // Reset Quill editor
    if (this.quill) {
      this.quill.setContents([]);
    }

    // Reset file upload
    const fileInput = document.getElementById("store_logo");
    const preview = document.getElementById("logoPreview");
    const previewImg = document.getElementById("previewLogoImg");

    fileInput.value = "";
    preview.style.display = "none";
    previewImg.src = "";

    // Clear errors
    this.clearAllErrors();
  }

  populateQuillEditor() {
    // Get current store description from the display element
    const displayElement = document.querySelector(".store-description-display");
    if (displayElement && this.quill) {
      const currentContent = displayElement.innerHTML.trim();
      if (currentContent) {
        // Set content as HTML
        this.quill.root.innerHTML = currentContent;
      } else {
        this.quill.setContents([]);
      }
    } else if (!this.quill) {
      console.warn('Quill editor not available for population');
    }
  }

  setupFileUpload() {
    const fileInput = document.getElementById("store_logo");
    const preview = document.getElementById("logoPreview");
    const previewImg = document.getElementById("previewLogoImg");
    const removeBtn = document.getElementById("removeLogo");

    fileInput.addEventListener("change", (e) => {
      const file = e.target.files[0];
      if (file) {
        this.handleFileUpload(file, preview, previewImg);
      }
    });

    removeBtn.addEventListener("click", () => {
      this.removeFileUpload(fileInput, preview, previewImg);
    });
  }

  handleFileUpload(file, preview, img) {
    // Validate file
    const validation = this.validateFile(file);
    if (!validation.valid) {
      this.showError("store_logo_error", validation.message);
      return;
    }

    this.clearError("store_logo_error");

    // Create preview
    const reader = new FileReader();
    reader.onload = (e) => {
      img.src = e.target.result;
      preview.style.display = "block";
    };
    reader.readAsDataURL(file);
  }

  removeFileUpload(input, preview, img) {
    input.value = "";
    preview.style.display = "none";
    img.src = "";
    this.clearError("store_logo_error");
  }

  validateFile(file) {
    const maxSize = 2 * 1024 * 1024; // 2MB
    const allowedTypes = ["image/jpeg", "image/jpg", "image/png", "image/webp"];

    if (!allowedTypes.includes(file.type)) {
      return {
        valid: false,
        message: "Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WebP.",
      };
    }

    if (file.size > maxSize) {
      return {
        valid: false,
        message: "Ukuran file terlalu besar. Maksimal 2MB.",
      };
    }

    return { valid: true };
  }

  handleFormSubmit() {
    if (!this.validateForm()) {
      this.showMessage("Mohon perbaiki kesalahan pada form", "error");
      return;
    }

    const saveBtn = document.getElementById("saveStoreBtn");
    const saveText = document.getElementById("save-text");
    const saveSpinner = document.getElementById("save-spinner");

    // Disable button and show loading
    saveBtn.disabled = true;
    saveText.style.display = "none";
    saveSpinner.style.display = "inline-block";

    try {
      const formData = new FormData();
      formData.append("_method", "PUT"); // Add method override
      formData.append("store_name", document.getElementById("store_name").value.trim());
      
      // Get content from Quill editor or fallback
      let storeDescription = '';
      if (this.quill) {
        storeDescription = this.quill.root.innerHTML.trim();
      } else {
        // Fallback
        const displayElement = document.querySelector(".store-description-display");
        storeDescription = displayElement ? displayElement.innerHTML : '';
        console.warn('Using fallback for store description');
      }
      formData.append("store_description", storeDescription);

      const logoFile = document.getElementById("store_logo").files[0];
      if (logoFile) {
        formData.append("store_logo", logoFile);
      }

      // Create an XMLHttpRequest object
      const xhttp = new XMLHttpRequest();

      // Define a callback function
      xhttp.onload = () => {
        // Restore button
        saveBtn.disabled = false;
        saveText.style.display = "inline";
        saveSpinner.style.display = "none";

        if (xhttp.status === 200) {
          try {
            const result = JSON.parse(xhttp.responseText);

            if (result.success) {
              this.showMessage(result.message, "success");
              // Reload page to show updated store info
              setTimeout(() => {
                window.location.reload();
              }, 1500);
            } else {
              this.showMessage(result.message, "error");
            }
          } catch (parseError) {
            console.error("Parse error:", parseError);
            this.showMessage("Terjadi kesalahan saat memproses response", "error");
          }
        } else {
          this.showMessage("Terjadi kesalahan saat menyimpan", "error");
        }
      };

      // Handle errors
      xhttp.onerror = () => {
        console.error("Error updating store:", xhttp.statusText);
        this.showMessage("Terjadi kesalahan saat menyimpan", "error");

        // Restore button
        saveBtn.disabled = false;
        saveText.style.display = "inline";
        saveSpinner.style.display = "none";
      };

      // Send request
      xhttp.open("POST", this.apiBase);
      xhttp.send(formData);
    } catch (error) {
      console.error("Error updating store:", error);
      this.showMessage("Terjadi kesalahan saat menyimpan", "error");

      // Restore button
      saveBtn.disabled = false;
      saveText.style.display = "inline";
      saveSpinner.style.display = "none";
    }
  }

  validateForm() {
    let isValid = true;
    this.clearAllErrors();

    // Validate store name
    const storeName = document.getElementById("store_name").value.trim();
    if (storeName.length < 3) {
      this.showError("store_name_error", "Nama toko minimal 3 karakter");
      isValid = false;
    } else if (storeName.length > 100) {
      this.showError("store_name_error", "Nama toko maksimal 100 karakter");
      isValid = false;
    }

    // Validate store description
    let storeDescriptionText = '';
    let storeDescriptionHtml = '';
    
    if (this.quill) {
      storeDescriptionText = this.quill.getText().trim();
      storeDescriptionHtml = this.quill.root.innerHTML.trim();
    } else {
      // Fallback for when Quill is not loaded
      console.warn('Quill not available, using fallback validation');
      storeDescriptionText = 'Valid description'; // Allow validation to pass
      storeDescriptionHtml = '<p>Default description</p>';
    }
    
    if (storeDescriptionText.length < 10) {
      this.showError("store_description_error", "Deskripsi toko minimal 10 karakter");
      isValid = false;
    } else if (storeDescriptionText.length > 1000) {
      this.showError("store_description_error", "Deskripsi toko maksimal 1000 karakter");
      isValid = false;
    }

    return isValid;
  }

  showError(elementId, message) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
      errorElement.textContent = message;
      errorElement.classList.add("show");
    }
  }

  clearError(elementId) {
    const errorElement = document.getElementById(elementId);
    if (errorElement) {
      errorElement.classList.remove("show");
      errorElement.textContent = "";
    }
  }

  clearAllErrors() {
    const errorElements = document.querySelectorAll(".error-message");
    errorElements.forEach((element) => {
      element.classList.remove("show");
      element.textContent = "";
    });
  }

  showMessage(message, type) {
    const messageContainer = document.getElementById("messageContainer");
    const messageDiv = document.createElement("div");
    messageDiv.className = `message ${type}`;
    messageDiv.textContent = message;

    messageContainer.appendChild(messageDiv);

    setTimeout(() => {
      messageDiv.remove();
    }, 5000);
  }
}

// Initialize when DOM is ready
document.addEventListener("DOMContentLoaded", () => {
  new StoreManager();
});
