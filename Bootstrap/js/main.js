/*!
* Custom Script for The Luminous Art Museum
*/

window.addEventListener('DOMContentLoaded', event => {

    // Force scroll to top on reload
    if ('scrollRestoration' in history) {
        history.scrollRestoration = 'manual';
    }
    window.scrollTo(0, 0);

    // Navbar shrink function
    var navbarShrink = function () {
        const navbarCollapsible = document.body.querySelector('#mainNav');
        if (!navbarCollapsible) {
            return;
        }
        if (window.scrollY === 0) {
            navbarCollapsible.classList.remove('navbar-scrolled');
        } else {
            navbarCollapsible.classList.add('navbar-scrolled');
        }
    };

    // Shrink the navbar 
    navbarShrink();

    // Shrink the navbar when page is scrolled
    document.addEventListener('scroll', navbarShrink);

    // Smooth scrolling for links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            // Only local hash links
            if (this.getAttribute('href').startsWith('#')) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if(targetId === '#') return;
                const target = document.querySelector(targetId);
                if(target){
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            }
        });
    });

    // Update Cart Badge on load
    updateCartBadge();

    // Initialize AOS globally if loaded
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 1000,
            once: true,
            offset: 50,
            easing: 'ease-out-cubic'
        });
    }
});

// === GLOBAL HELPERS FOR LOCALSTORAGE ===

// 1. Formatting
function formatPrice(price) {
    if (!price) return "0 ₫";
    return parseInt(price).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",") + " ₫";
}

// 2. Shopping Cart Management
function getCart() {
    const saved = localStorage.getItem('elysian_cart');
    return saved ? JSON.parse(saved) : [];
}

function saveCart(cartArray) {
    localStorage.setItem('elysian_cart', JSON.stringify(cartArray));
    updateCartBadge();
}

function clearCart() {
    localStorage.removeItem('elysian_cart');
    updateCartBadge();
}

function updateCartBadge() {
    const cart = getCart();
    let totalQty = cart.reduce((sum, item) => sum + item.quantity, 0);
    
    // Find all badges inside the Nav link with href="cart.html"
    const badges = document.querySelectorAll('.nav-link[href="cart.html"] .badge');
    badges.forEach(badge => {
        badge.innerText = totalQty;
        // Only show badge if > 0
        if(totalQty > 0) {
            badge.style.display = 'inline-block';
            badge.classList.remove('animate-bounce');
            void badge.offsetWidth; // trigger reflow
            badge.classList.add('animate-bounce');
        } else {
            badge.style.display = 'none';
        }
    });

    // Ensure CSS animation is present
    if(!document.getElementById('bounceStyle')) {
        const style = document.createElement('style');
        style.id = 'bounceStyle';
        style.innerHTML = `
            @keyframes bounce-subtle {
                0%, 100% { transform: translate(-30%, 30%) scale(1); }
                50% { transform: translate(-30%, 30%) scale(1.2); }
            }
            .animate-bounce {
                animation: bounce-subtle 0.4s ease;
            }
        `;
        document.head.appendChild(style);
    }
}

// 3. Booking Management
function getBooking() {
    const saved = localStorage.getItem('elysian_booking');
    return saved ? JSON.parse(saved) : null;
}

function saveBooking(bookingObj) {
    localStorage.setItem('elysian_booking', JSON.stringify(bookingObj));
}

function clearBooking() {
    localStorage.removeItem('elysian_booking');
}
