import React from "react";
import "./Product.css";

const ProductAttachment = ({ product, onClose }) => {
  if (!product) return null;

  const formatPrice = (price) => {
    return Number(price).toLocaleString("id-ID");
  };

  return (
    <div className="product-attachment-preview">
      <div className="attachment-header">
        <span>Produk Dilampirkan</span>
        <button onClick={onClose} className="btn-close-attachment">
          ×
        </button>
      </div>
      <div className="attachment-content">
        <div className="product-image-wrapper">
          <img
            src={product.main_image_path || "https://placehold.co/60x60"}
            alt={product.product_name}
            onError={(e) => {
              e.target.src = "https://placehold.co/60x60";
            }}
          />
        </div>
        <div className="attachment-info">
          <h4 className="product-title">{product.product_name}</h4>
          <div className="price-section">
            <p className="current-price">Rp{formatPrice(product.price)}</p>
          </div>
        </div>
      </div>
    </div>
  );
};

export default ProductAttachment;
