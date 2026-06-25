// checkout.js

document.addEventListener('DOMContentLoaded', () => {
    // Need AOS initialization inside here or globally
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 1000,
            once: true,
            offset: 50,
            easing: 'ease-out-cubic'
        });
    }

    renderCheckoutSummary();
});

function renderCheckoutSummary() {
    const cart = getCart();
    const container = document.getElementById('checkout-items-summary');
    const subtotalEl = document.getElementById('checkout-subtotal');
    const totalEl = document.getElementById('checkout-total');
    
    if(!container) return;
    container.innerHTML = '';
    
    let subtotal = 0;

    if(cart.length === 0) {
        container.innerHTML = '<p class="text-muted mb-0">Giỏ hàng trống.</p>';
        subtotalEl.innerText = "0 ₫";
        totalEl.innerText = "0 ₫";
        return;
    }

    cart.forEach((item, index) => {
        const productDef = mockProducts.find(p => p.id === item.id);
        if(!productDef) return;

        subtotal += productDef.price * item.quantity;
        
        // Don't add bottom border for the last item
        const borderClass = index === cart.length - 1 ? 'mb-2' : 'mb-3 pb-3 border-bottom';

        const html = `
            <div class="d-flex align-items-center ${borderClass}" style="${borderClass.includes('border-bottom') ? 'border-color: rgba(0,0,0,0.05) !important;' : ''}">
                <img src="${productDef.image}" class="rounded object-fit-cover" style="width: 60px; height: 60px;" alt="${productDef.name}">
                <div class="ms-3 flex-grow-1">
                    <h6 class="elegant-font text-dark fs-6 mb-1">${productDef.name}</h6>
                    <p class="body-font text-muted-luxury fs-8 mb-0">Qty: ${item.quantity}</p>
                </div>
                <span class="body-font fw-bold text-dark fs-6">${formatPrice(productDef.price * item.quantity)}</span>
            </div>
        `;
        container.insertAdjacentHTML('beforeend', html);
    });

    subtotalEl.innerText = formatPrice(subtotal);
    totalEl.innerText = formatPrice(subtotal);
}

function showSuccess() {
    // Clear cart upon successful checkout
    clearCart();
    
    const modal = document.getElementById('successModal');
    if(!modal) return;
    
    modal.classList.remove('d-none');
    modal.classList.add('d-flex');
    setTimeout(() => {
        modal.style.opacity = '1';
    }, 50);
}
