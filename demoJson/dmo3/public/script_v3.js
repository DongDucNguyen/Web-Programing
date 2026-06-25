document.addEventListener('DOMContentLoaded', () => {
    const jsonViewer = document.getElementById('jsonViewer');
    const storeName = document.getElementById('storeName');
    const storeStatus = document.getElementById('storeStatus');
    const versionText = document.getElementById('versionText');
    const productGrid = document.getElementById('productGrid');
    const searchInput = document.getElementById('searchInput');
    const filterContainer = document.getElementById('filterContainer');

    let globalData = null;
    let currentCategory = 'All';

    async function loadData() {
        try {
            // Add a timestamp to bypass server/client json cache
            const response = await fetch('/api/data?t=' + new Date().getTime());
            const data = await response.json();
            globalData = data;
            
            displayJSON(data);
            renderHeaderInfo(data.storeData);
            generateCategoryChips(data.categories);
            renderProducts(data.products);
        } catch (error) {
            console.error("Lỗi:", error);
            jsonViewer.innerHTML = `<span style="color:#ef4444">ERR_CONNECTION_REFUSED: Máy chủ NodeJS không phản hồi.</span>`;
            productGrid.innerHTML = `<div class="matrix-loader" style="color:#ef4444">Lỗi Hệ Thống! Hãy chạy 'node server.js'</div>`;
        }
    }

    function displayJSON(data) {
        let jsonString = JSON.stringify(data, null, 3);
        jsonString = jsonString.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const highlighted = jsonString.replace(/("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"(\s*:)?|\b(true|false|null)\b|-?\d+(?:\.\d*)?(?:[eE][+\-]?\d+)?)/g, function (match) {
            let cls = 'json-number';
            if (/^"/.test(match)) {
                if (/:$/.test(match)) { cls = 'json-key'; } 
                else { cls = 'json-string'; }
            } else if (/true|false/.test(match)) {
                cls = 'json-boolean';
            }
            return `<span class="${cls}">${match}</span>`;
        });
        jsonViewer.innerHTML = highlighted;
    }

    function renderHeaderInfo(info) {
        if(!info) return;
        storeName.textContent = info.name || "STORE";
        versionText.textContent = `sys_${info.version || '1.0'}`;
        storeStatus.textContent = info.serverStatus || "Online";
    }

    function generateCategoryChips(categories) {
        if(!categories) return;
        filterContainer.innerHTML = '';
        categories.forEach(cat => {
            const btn = document.createElement('button');
            btn.className = `chip ${cat === currentCategory ? 'active' : ''}`;
            btn.textContent = cat;
            
            btn.addEventListener('click', () => {
                document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
                btn.classList.add('active');
                currentCategory = cat;
                applyFilters();
            });
            filterContainer.appendChild(btn);
        });
    }

    function renderProducts(productsList) {
        productGrid.innerHTML = '';
        if (productsList.length === 0) {
            productGrid.innerHTML = '<div class="matrix-loader" style="color:#94a3b8">Không tìm thấy dữ liệu.</div>';
            return;
        }

        productsList.forEach((product, index) => {
            const delay = index * 0.05;

            const specsHTML = product.specs ? Object.entries(product.specs)
                .map(([key, value]) => {
                    return `<div class="spec-item">
                                <span>${key.toUpperCase()}</span>
                                <span style="font-weight:600; text-align:right;">${value}</span>
                            </div>`;
                }).join('') : '';

            let badgesHTML = '';
            if (product.badges && product.badges.length > 0) {
                badgesHTML = product.badges.map(badge => {
                    const isVip = badge.includes('Premium') || badge.includes('Pro');
                    return `<span class="badge ${isVip ? 'vip' : ''}">${badge}</span>`;
                }).join('');
            }

            const card = document.createElement('article');
            card.className = 'product-card';
            card.style.animationDelay = `${delay}s`;
            
            // Absolutely ensure valid HTML format
            card.innerHTML = `
                <div class="img-container">
                    <div class="badges">${badgesHTML}</div>
                    <img src="${product.imageUrl}" alt="${product.name}" onerror="this.src='data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAiIGhlaWdodD0iMTAwIj48cmVjdCB3aWR0aD0iMTAwJSIgaGVpZ2h0PSIxMDAlIiBmaWxsPSIjMzMzIi8+PHRleHQgeD0iNTAiIHk9IjUwIiBmaWxsPSIjZmZmIiBmb250LXNpemU9IjE0IiB0ZXh0LWFuY2hvcj0ibWlkZGxlIiBkeT0iLjMiPk5vIEltYWdlPC90ZXh0Pjwvc3ZnPg=='">
                </div>
                <div class="card-info">
                    <span class="category-text">${product.category}</span>
                    <h3 class="name">${product.name}</h3>
                    
                    <div class="price-row">
                        <span class="price">$${product.price.toFixed(2)}</span>
                        <div class="rating">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                            <span>${product.rating} (${product.reviews})</span>
                        </div>
                    </div>

                    <div class="specs">
                        ${specsHTML}
                    </div>

                    <div class="bottom-row">
                        <span class="status ${product.inStock ? 'in-stock' : 'out-stock'}">
                            <span class="dot"></span>
                            ${product.inStock ? 'Sẵn sàng' : 'Kho trống'}
                        </span>
                        
                        <div style="width:30px;height:30px;background:rgba(255,255,255,0.1);border-radius:8px;display:flex;align-items:center;justify-content:center;cursor:pointer;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M9 20a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm7 0a1 1 0 1 0 0 2 1 1 0 0 0 0-2zm-9.8-2h11.6L21 6H6l-1.8-4H1v2h2.2l3 9.4L4.8 17A2 2 0 0 0 6.6 20h12v-2H6.6l.8-1.6z"/></svg>
                        </div>
                    </div>
                </div>
            `;
            productGrid.appendChild(card);
        });
    }

    function applyFilters() {
        if(!globalData) return;
        const searchTerm = searchInput.value.toLowerCase();
        
        const filtered = globalData.products.filter(product => {
            const matchCategory = currentCategory === 'All' || product.category === currentCategory;
            const matchText = product.name.toLowerCase().includes(searchTerm) || 
                              (product.specs && Object.values(product.specs).some(val => String(val).toLowerCase().includes(searchTerm)));
            return matchCategory && matchText;
        });
        
        renderProducts(filtered);
    }

    searchInput.addEventListener('input', applyFilters);
    loadData();
});
