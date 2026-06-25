// souvenir-item.js

document.addEventListener('DOMContentLoaded', function() {
    // Parse URL parameter ?id=
    const params = new URLSearchParams(window.location.search);
    let productId = parseInt(params.get('id'));

    // Default to 1 if no id is provided
    if(isNaN(productId) || typeof mockProducts === 'undefined') {
        productId = 1; 
    }

    const product = mockProducts.find(p => p.id === productId);

    if(product) {
        document.title = product.name + " | Elysian Boutique";
        document.getElementById('page-title').textContent = product.name + " | Elysian Boutique";
        
        document.getElementById('bread-category').textContent = product.categoryLabel;
        document.getElementById('bread-title').textContent = product.name;

        document.getElementById('item-image').src = product.image;
        document.getElementById('item-image').alt = product.name;

        document.getElementById('item-category').textContent = product.categoryLabel;
        document.getElementById('item-title').textContent = product.name;
        document.getElementById('item-price').textContent = formatPrice(product.price);

        // Bind Add to Cart action
        const btnAdd = document.getElementById('btn-add-to-cart');
        if(btnAdd) {
            btnAdd.addEventListener('click', function() {
                const qtyInput = document.getElementById('quantity');
                const qty = parseInt(qtyInput.value) || 1;
                // addToCart is globally defined in souvenir.js
                addToCart(product.id, qty);
            });
        }
    }
});
