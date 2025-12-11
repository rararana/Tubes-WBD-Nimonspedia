import React from "react";
import "./Product.css";

const ProductMessage = ({ product, role }) => {
  const handleClick = () => {
    if (role === "SELLER") {
      window.location.href = `/seller-product-management.php`;
    } else {
      window.location.href = `/product-detail.php?id=${product.product_id}`;
    }
  };

  return (
    <div className="product-message-card" onClick={handleClick}>
      <img
        src={product.main_image_path || "https://placehold.co/80x80"}
        alt={product.product_name}
      />
      <div className="product-message-info">
        <h4>{product.product_name}</h4>
        <p className="product-price">
          Rp {Number(product.price).toLocaleString("id-ID")}
        </p>
      </div>
    </div>
  );
};

export default ProductMessage;
