import "./Image.css";

export default function ImageAttachment({ imageUrl, imageFile, onClose }) {
  const displayUrl =
    imageUrl || (imageFile ? URL.createObjectURL(imageFile) : null);

  return (
    <div className="image-attachment-preview">
      <div className="image-preview-container">
        <img src={displayUrl} alt="Preview" />
        <button className="btn-remove-image" onClick={onClose} type="button">
          <svg
            width="16"
            height="16"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
          >
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
          </svg>
        </button>
      </div>
    </div>
  );
}
