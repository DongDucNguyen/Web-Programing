// souvenir.js

// productsToRender parameter will point to mockProducts provided by js/mock-data.js

function renderProducts(productsToRender) {
    const grid = document.getElementById('productGrid');
    if (!grid) return; 
    
    grid.innerHTML = ''; 

    if(productsToRender.length === 0) {
        grid.innerHTML = '<div class="col-12 py-5 text-center"><p class="text-muted fs-5">Không tìm thấy sản phẩm nào phù hợp.</p></div>';
        return;
    }

    productsToRender.forEach((product, index) => {
        const delay = (index % 4) * 100;
        
        let badgeHTML = '';
        if (product.badge) {
            badgeHTML = `<span class="badge bg-dark position-absolute top-0 start-0 m-3 z-2 px-3 py-2 fs-8 text-uppercase tracking-widest font-weight-normal border border-gold text-gold">${product.badge}</span>`;
        }

        const productHTML = `
            <div class="col-sm-6 col-lg-3 mb-4" data-aos="fade-up" data-aos-delay="${delay}">
                <div class="product-card h-100 border-0 bg-transparent">
                    <div class="product-img-wrap position-relative mb-3 overflow-hidden rounded-1 border" style="border-color: rgba(0,0,0,0.05) !important; aspect-ratio: 3/4;">
                        ${badgeHTML}
                        <img src="${product.image}" class="img-fluid w-100 h-100 object-fit-cover product-img transition-all" alt="${product.name}" loading="lazy">
                        <div class="product-overlay position-absolute w-100 h-100 top-0 start-0 d-flex flex-column justify-content-end p-3 transition-all">
                            <a href="souvenir-item.html?id=${product.id}" class="btn btn-light w-100 mb-2 py-2 fs-8 fw-bold text-uppercase tracking-widest text-dark rounded-1 shadow-sm">Xem Chi Tiết</a>
                            <button class="btn btn-gold w-100 py-2 fs-8 fw-bold text-uppercase tracking-widest text-white rounded-1 border-0 shadow-sm" onclick="addToCart(${product.id})">Thêm Vào Giỏ</button>
                        </div>
                    </div>
                    <div class="text-center px-2">
                        <p class="text-muted-luxury tracking-widest text-uppercase fs-8 mb-1">${product.categoryLabel}</p>
                        <h5 class="elegant-font text-dark fs-6 mb-2 hover-text-gold" style="height: 48px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis; line-height: 1.4;"><a href="souvenir-item.html?id=${product.id}" class="text-decoration-none text-inherit">${product.name}</a></h5>
                        <p class="body-font fw-semibold text-dark fs-6 mt-2">${formatPrice(product.price)}</p>
                    </div>
                </div>
            </div>
        `;
        grid.insertAdjacentHTML('beforeend', productHTML);
    });

    if (typeof AOS !== 'undefined') {
        setTimeout(() => AOS.refresh(), 100);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    // Initial render
    if(typeof mockProducts !== 'undefined') {
        renderProducts(mockProducts);
    } else {
        console.error("mockProducts data not found. Make sure mock-data.js is loaded.");
    }

    // Filter logic
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Get text, trim it, exactly matching the filter property in mockProducts
            const filterValue = this.textContent.trim();
            
            if (filterValue.toUpperCase() === 'TẤT CẢ') {
                renderProducts(mockProducts);
            } else {
                const filtered = mockProducts.filter(p => p.filter.toUpperCase() === filterValue.toUpperCase());
                const grid = document.getElementById('productGrid');
                if(grid) {
                    grid.innerHTML = ''; 
                    setTimeout(() => renderProducts(filtered), 50);
                }
            }
        });
    });
});

function addToCart(productId, qty = 1) {
    if(typeof mockProducts === 'undefined') return;
    
    const productDef = mockProducts.find(p => p.id === productId);
    if(!productDef) return;

    // Get current cart from localStorage via main.js helper
    let cart = getCart();
    
    // Check if item already in cart
    const existingIndex = cart.findIndex(item => item.id === productId);
    if(existingIndex > -1) {
        cart[existingIndex].quantity += qty;
    } else {
        cart.push({
            id: productDef.id,
            quantity: qty
        });
    }

    saveCart(cart);

    // Show toast
    const toastEl = document.getElementById('cartToast');
    if(toastEl) {
        // Find strong tag to update text if needed, else just show
        const toast = new bootstrap.Toast(toastEl, {delay: 3000});
        toast.show();
    }
}
