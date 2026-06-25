// cart.js

function renderCart() {
    const cart = getCart();
    const container = document.getElementById('cart-items-container');
    const subtotalEl = document.getElementById('summary-subtotal');
    const totalEl = document.getElementById('summary-total');
    
    if(!container) return;
    
    container.innerHTML = '';
    let subtotal = 0;

    if(cart.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5">
                <i class="bi bi-cart-x fs-1 text-muted"></i>
                <h5 class="elegant-font mt-3">Giỏ hàng rỗng</h5>
                <p class="text-muted fs-7">Bạn chưa chọn tác phẩm nghệ thuật nào.</p>
            </div>
        `;
        subtotalEl.innerText = "0 ₫";
        totalEl.innerText = "0 ₫";
        return;
    }

    cart.forEach(item => {
        // Match with mock data
        const productDef = mockProducts.find(p => p.id === item.id);
        if(!productDef) return;

        subtotal += productDef.price * item.quantity;

        const html = `
            <!-- Item -->
            <div class="d-flex flex-column flex-sm-row align-items-sm-center border-bottom pb-4 mb-4" style="border-color: rgba(0,0,0,0.05) !important;">
                <div class="border rounded-1 overflow-hidden flex-shrink-0 mb-3 mb-sm-0 shadow-sm" style="width: 120px; height: 120px; border-color: rgba(0,0,0,0.05) !important;">
                    <img src="${productDef.image}" class="img-fluid w-100 h-100 object-fit-cover" alt="${productDef.name}">
                </div>
                
                <div class="ms-sm-4 flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h5 class="elegant-font text-dark mb-1 fs-5"><a href="souvenir-item.html?id=${item.id}" class="text-decoration-none text-dark hover-gold">${productDef.name}</a></h5>
                            <p class="body-font text-muted-luxury fs-8 mb-0 tracking-widest text-uppercase">${productDef.categoryLabel}</p>
                        </div>
                        <button class="btn btn-link text-muted-luxury text-decoration-none p-0 hover-gold" onclick="removeItem(${item.id})"><i class="bi bi-x-circle fs-5"></i></button>
                    </div>
                    
                    <div class="d-flex justify-content-between align-items-end mt-4">
                        <div class="d-flex align-items-center">
                            <button class="cart-qty-btn" onclick="updateQty(${item.id}, -1)"><i class="bi bi-dash"></i></button>
                            <span class="mx-3 body-font fw-bold text-dark fs-6 w-auto text-center" style="min-width: 20px;">${item.quantity}</span>
                            <button class="cart-qty-btn" onclick="updateQty(${item.id}, 1)"><i class="bi bi-plus"></i></button>
                        </div>
                        <div class="elegant-font fw-bold fs-5 text-dark">
                            ${formatPrice(productDef.price * item.quantity)}
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        container.insertAdjacentHTML('beforeend', html);
    });

    subtotalEl.innerText = formatPrice(subtotal);
    totalEl.innerText = formatPrice(subtotal); // Free shipping assumption kept
}

function updateQty(id, change) {
    let cart = getCart();
    const itemIndex = cart.findIndex(i => i.id === id);
    
    if(itemIndex > -1) {
        cart[itemIndex].quantity += change;
        
        if(cart[itemIndex].quantity <= 0) {
            cart.splice(itemIndex, 1);
        }
    }
    
    saveCart(cart);
    renderCart();
}

function removeItem(id) {
    let cart = getCart();
    cart = cart.filter(i => i.id !== id);
    saveCart(cart);
    renderCart();
}

document.addEventListener('DOMContentLoaded', () => {
    if(typeof mockProducts !== 'undefined') {
        renderCart();
    }
});
