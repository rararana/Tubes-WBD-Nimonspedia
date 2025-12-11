import { useState } from "react";
import "./Image.css";

export default function ImageMessage({ imagePath, isOwn }) {
  const [isModalOpen, setIsModalOpen] = useState(false);
  const [imageLoaded, setImageLoaded] = useState(false);

  const fullImageUrl = imagePath.startsWith("http")
    ? imagePath
    : `http://localhost${imagePath}`;

  return (
    <>
      <div className={`image-message ${isOwn ? "own" : ""}`}>
        <div className="image-container" onClick={() => setIsModalOpen(true)}>
          {!imageLoaded && (
            <div className="image-skeleton">
              <div className="loading-spinner"></div>
            </div>
          )}
          <img
            src={fullImageUrl}
            alt="Chat attachment"
            onLoad={() => setImageLoaded(true)}
            style={{ display: imageLoaded ? "block" : "none" }}
          />
        </div>
      </div>

      {isModalOpen && (
        <div className="image-modal" onClick={() => setIsModalOpen(false)}>
          <div className="modal-content">
            <button
              className="modal-close"
              onClick={() => setIsModalOpen(false)}
            >
              ×
            </button>
            <img src={fullImageUrl} alt="Chat attachment full" />
          </div>
        </div>
      )}
    </>
  );
}
