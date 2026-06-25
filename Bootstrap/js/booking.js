// booking.js

// 1. Data cho các loại vé và sự kiện
const TICKET_PRICES = {
    main: {
        name: "Vé Tham Quan Chuyên Đề",
        adult: 150000,
        student: 75000
    },
    events: {
        "exhibition_light": {
            name: "Triển Lãm Kỹ Thuật Số: Bóng Tối & Ánh Sáng",
            adult: 250000,
            student: 125000
        },
        "concert_symphony": {
            name: "Concert Thính Phòng: Giao Hưởng Lõi",
            adult: 450000,
            student: 250000
        }
    }
};

// Theo dõi giá hiện tại
let currentAdultPrice = TICKET_PRICES.main.adult;
let currentStudentPrice = TICKET_PRICES.main.student;

// 2. Format số tiền
const formatVND = (num) => new Intl.NumberFormat('vi-VN').format(num);

document.addEventListener('DOMContentLoaded', function() {
    const radioMain = document.getElementById('ticketMain');
    const radioEvent = document.getElementById('ticketEvent');
    const eventSelector = document.getElementById('specialEventSelector');
    const eventSelect = document.getElementById('eventSelect');
    
    const adultPriceDisplay = document.getElementById('adultPriceDisplay');
    const studentPriceDisplay = document.getElementById('studentPriceDisplay');

    // Hàm cập nhật Ui giá tiền
    function updatePricingUI() {
        if (radioEvent.checked) {
            eventSelector.classList.remove('d-none');
            const selectedEventKey = eventSelect.value;
            const eventData = TICKET_PRICES.events[selectedEventKey];
            
            if (eventData) {
                currentAdultPrice = eventData.adult;
                currentStudentPrice = eventData.student;
            }
        } else {
            eventSelector.classList.add('d-none');
            currentAdultPrice = TICKET_PRICES.main.adult;
            currentStudentPrice = TICKET_PRICES.main.student;
        }

        // Đổ lại Text lên giao diện (Step 3)
        adultPriceDisplay.innerText = `18 - 64 tuổi (VND ${formatVND(currentAdultPrice)})`;
        studentPriceDisplay.innerText = `Cần thẻ HSSV (VND ${formatVND(currentStudentPrice)})`;
    }

    // Bắt sự kiện Click Radio và thay đổi Selector
    if(radioMain) radioMain.addEventListener('change', updatePricingUI);
    if(radioEvent) radioEvent.addEventListener('change', updatePricingUI);
    if(eventSelect) eventSelect.addEventListener('change', updatePricingUI);

    // Init lần đầu
    updatePricingUI();
});

// 3. Xử lý Form Submit
function handleBookingSubmit() {
    // Determine the ticket type name mapped to the exact selected tier
    const ticketTypeRadio = document.querySelector('input[name="ticketType"]:checked');
    let ticketName = TICKET_PRICES.main.name;

    if (ticketTypeRadio && ticketTypeRadio.value === 'event') {
        const eventSelect = document.getElementById('eventSelect');
        const selectedEventKey = eventSelect.value;
        const eventData = TICKET_PRICES.events[selectedEventKey];
        if (eventData) {
            ticketName = `Sự Kiện Đặc Biệt: ${eventData.name}`;
        }
    }

    // Schedule
    const visitDate = document.getElementById('visitDate').value;
    const timeSelect = document.getElementById('visitTime');
    const visitTime = timeSelect.options[timeSelect.selectedIndex].text;

    // Quantities
    const adultQty = parseInt(document.getElementById('adultQty').value) || 0;
    const studentQty = parseInt(document.getElementById('studentQty').value) || 0;

    if (adultQty === 0 && studentQty === 0) {
        alert("Vui lòng chọn ít nhất 1 vé để tiếp tục!");
        return;
    }

    // Personal Info
    const fullName = document.getElementById('fullName').value;
    const email = document.getElementById('email').value;
    const phone = document.getElementById('phone').value;

    // Calculate Dynamic Total (Sử dụng giá đã tracking)
    const subtotal = (adultQty * currentAdultPrice) + (studentQty * currentStudentPrice);

    const bookingData = {
        ticketName,
        visitDate,
        visitTime,
        adultQty,
        studentQty,
        fullName,
        email,
        phone,
        subtotal
    };

    if(typeof saveBooking === 'function') {
        saveBooking(bookingData);
    }
    
    // Redirect to payment
    window.location.href = 'payment.html';
}