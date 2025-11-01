document.addEventListener("DOMContentLoaded", () => {
  const profileForm = document.getElementById("profile-form");
  const saveProfileBtn = document.getElementById("save-profile-btn");
  const modal = document.getElementById("confirmation-modal");
  const modalMessage = document.getElementById("modal-message");
  const confirmYesBtn = document.getElementById("confirm-yes-btn");
  const confirmNoBtn = document.getElementById("confirm-no-btn");

  let formToSubmit = null;

  const showModal = (message) => {
    modalMessage.textContent = message;
    modal.classList.add("active");
  };

  const hideModal = () => {
    modal.classList.remove("active");
    formToSubmit = null;
  };

  profileForm.addEventListener("submit", (e) => {
    e.preventDefault();
    formToSubmit = profileForm;
    showModal("Anda yakin ingin menyimpan perubahan?");
  });

  confirmNoBtn.addEventListener("click", hideModal);

  confirmYesBtn.addEventListener("click", () => {
    if (formToSubmit) {
      const url = "/api/user/update-profile.php";
      sendAjaxRequest(formToSubmit, saveProfileBtn, url);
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
            alert(response.message || "Data berhasil diperbarui!"); // TODO: change into toast notif
            location.reload();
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
