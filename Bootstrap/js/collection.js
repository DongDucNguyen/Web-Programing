// collection.js

// Function to render artwork cards into the grid
function renderArtworks(artworksToRender) {
    const grid = document.getElementById('artworksGrid');
    if (!grid) return;
    
    grid.innerHTML = '';

    if(artworksToRender.length === 0) {
        grid.innerHTML = '<div class="col-12 py-5 text-center"><p class="text-muted fs-5">Không tìm thấy tác phẩm nào trong bộ sưu tập này.</p></div>';
        return;
    }

    artworksToRender.forEach((art, index) => {
        const delay = (index % 4) * 100;
        
        const cardHTML = `
            <div class="col-lg-6 mb-5" data-aos="fade-up" data-aos-delay="${delay}">
                <div class="art-card h-100 p-3 p-md-4" onclick="openArtworkModal(${art.id})">
                    <div class="art-img-wrapper mb-4 rounded-1">
                        <img src="${art.image}" class="img-fluid w-100 art-img object-fit-cover" style="height: 500px;" alt="${art.title}" loading="lazy">
                    </div>
                    <div class="text-center px-lg-4 pb-3">
                        <p class="text-gold tracking-widest text-uppercase fs-8 mb-2 fw-semibold">${art.eraStr}</p>
                        <h3 class="elegant-font text-dark mb-2 fs-3">${art.title}</h3>
                        <p class="body-font text-muted-luxury mb-4 fst-italic fs-7">${art.artist}</p>
                        <p class="body-font fw-regular text-muted-luxury mb-4 fs-7" style="line-height: 1.8;">${art.shortDesc}</p>
                        <span class="text-dark hover-gold text-decoration-none border-bottom border-dark pb-1 text-uppercase tracking-wider fs-8 fw-semibold" style="transition: color 0.3s; border-color: var(--gold-primary) !important;">Xem Trọn Vẹn <i class="bi bi-arrow-right ms-1"></i></span>
                    </div>
                </div>
            </div>
        `;
        grid.insertAdjacentHTML('beforeend', cardHTML);
    });

    if (typeof AOS !== 'undefined') {
        setTimeout(() => AOS.refresh(), 100);
    }
}

// Function to open and populate the Artwork Modal
function openArtworkModal(id) {
    if(typeof mockArtworks === 'undefined') return;
    
    const art = mockArtworks.find(a => a.id === id);
    if(!art) return;

    // Populate Modal data
    document.getElementById('modalImg').src = art.image;
    document.getElementById('modalImg').alt = art.title;
    document.getElementById('modalEra').innerText = art.eraStr;
    document.getElementById('modalTitle').innerText = art.title;
    document.getElementById('modalArtist').innerText = art.artist;
    document.getElementById('modalContent').innerHTML = art.longDesc;

    // Show Modal using Bootstrap API safely
    const modalEl = document.getElementById('artworkModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

// DOMContentLoaded Event Listener
document.addEventListener('DOMContentLoaded', function() {
    // Initial Render
    if(typeof mockArtworks !== 'undefined') {
        renderArtworks(mockArtworks);
    } else {
        console.error("mockArtworks data not found. Ensure mock-data.js is loaded.");
    }

    // Filter Logic
    const filterBtns = document.querySelectorAll('.filter-btn');
    
    filterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            // Update active state
            filterBtns.forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            
            // Apply filtering logic
            const filterValue = this.textContent.trim();
            const grid = document.getElementById('artworksGrid');
            
            if (filterValue.toUpperCase() === 'TẤT CẢ HIỆN VẬT' || filterValue.toUpperCase() === 'TẤT CẢ') {
                if(grid) {
                    grid.innerHTML = '';
                    setTimeout(() => renderArtworks(mockArtworks), 50);
                }
            } else {
                const filtered = mockArtworks.filter(art => art.filter.toUpperCase() === filterValue.toUpperCase());
                if(grid) {
                    grid.innerHTML = '';
                    setTimeout(() => renderArtworks(filtered), 50);
                }
            }
        });
    });
});