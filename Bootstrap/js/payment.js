// payment.js
// Init AOS Animations
if (typeof AOS !== 'undefined') {
    AOS.init({
        duration: 1000,
        once: true,
        offset: 50,
        easing: 'ease-out-cubic'
    });
}

function toggleCardForm(show) {
    const cardForm = document.getElementById('cardDetailsForm');
    const inputs = cardForm.querySelectorAll('input');
    if (show) {
        cardForm.style.display = 'block';
        inputs.forEach(input => input.setAttribute('required', 'true'));
    } else {
        cardForm.style.display = 'none';
        inputs.forEach(input => input.removeAttribute('required'));
    }
}

document.addEventListener('DOMContentLoaded', function() {
    renderBookingSummary();
});

function renderBookingSummary() {
    const booking = getBooking();

    // Elements
    const elName = document.getElementById('summaryProductName');
    const elDesc = document.getElementById('summaryProductDesc');
    const elDate = document.getElementById('summaryDate');
    const elTime = document.getElementById('summaryTime');
    const elQty = document.getElementById('summaryQty');
    const elSub = document.getElementById('summarySubtotal');
    const elTotal = document.getElementById('summaryTotal');

    if(!elName || !booking) {
        // Fallback for missing data
        var tomorrow = new Date();
        tomorrow.setDate(tomorrow.getDate() + 1);
        if(elDate) elDate.textContent = tomorrow.toLocaleDateString('vi-VN');
        return;
    }

    elName.textContent = booking.ticketName;
    if(booking.ticketName === "Vé Sự Kiện Đặc Biệt") {
        elDesc.textContent = "Triển lãm chuyên đề kèm quyển sách hướng dẫn độc quyền từ Curator.";
    }

    // Convert YYYY-MM-DD to DD/MM/YYYY
    const dates = booking.visitDate.split('-');
    if(dates.length === 3) {
        elDate.textContent = `${dates[2]}/${dates[1]}/${dates[0]}`;
    } else {
        elDate.textContent = booking.visitDate;
    }
    
    elTime.textContent = booking.visitTime;

    let qtyStr = [];
    if(booking.adultQty > 0) qtyStr.push(`${booking.adultQty}x Người Lớn`);
    if(booking.studentQty > 0) qtyStr.push(`${booking.studentQty}x Sinh Viên/HS`);
    elQty.textContent = qtyStr.join(", ");

    const formattedTotal = formatPrice(booking.subtotal);
    elSub.textContent = formattedTotal;
    elTotal.textContent = formattedTotal;
}

function handlePaymentSuccess() {
    // Clear booking memory
    clearBooking();

    const modal = document.getElementById('successModal');
    if(modal) {
        modal.classList.remove('d-none');
        modal.classList.add('d-flex');
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 50);
    }
}