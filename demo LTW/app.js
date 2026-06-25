document.addEventListener('DOMContentLoaded', () => {
    
    // --- 1. SPA ROUTING (CHUYỂN TRANG) ---
    const menuItems = document.querySelectorAll('.menu-item');
    const viewSections = document.querySelectorAll('.view-section');

    menuItems.forEach(item => {
        item.addEventListener('click', (e) => {
            e.preventDefault();
            menuItems.forEach(nav => nav.classList.remove('active'));
            item.classList.add('active');
            viewSections.forEach(section => section.classList.remove('active'));
            const targetId = item.getAttribute('data-target');
            document.getElementById(targetId).classList.add('active');
        });
    });

    // --- 2. RENDER LỊCH TUẦN TRÊN DASHBOARD (CÓ CA LÀM) ---
    const weeklyCalendar = document.getElementById('weekly-calendar');
    const today = new Date();
    
    // Lấy ngày đầu tuần (Thứ 2)
    const dayOfWeek = today.getDay() === 0 ? 7 : today.getDay(); 
    const startOfWeek = new Date(today);
    startOfWeek.setDate(today.getDate() - dayOfWeek + 1);

    const dayNames = ['T2', 'T3', 'T4', 'T5', 'T6', 'T7', 'CN'];
    
    // Mock Data: Danh sách ca làm đã được phân công trong tuần của user
    const assignedShifts = {
        '0': [{ name: 'Ca Sáng', type: 'morning' }], // Thứ 2
        '1': [{ name: 'Ca Chiều', type: 'afternoon' }], // Thứ 3
        '2': [], // Thứ 4 (Nghỉ)
        '3': [{ name: 'Ca Sáng', type: 'morning' }, { name: 'Ca Chiều', type: 'afternoon' }], // Thứ 5 (Làm full)
        '4': [{ name: 'Ca Gãy', type: 'split' }], // Thứ 6
        '5': [{ name: 'Ca Chiều', type: 'afternoon' }], // Thứ 7 (Hôm nay)
        '6': [] // Chủ nhật (Nghỉ)
    };
    
    weeklyCalendar.innerHTML = ''; // Xóa content cũ
    
    for (let i = 0; i < 7; i++) {
        const currentDate = new Date(startOfWeek);
        currentDate.setDate(startOfWeek.getDate() + i);
        
        const dateNum = currentDate.getDate();
        const isToday = currentDate.toDateString() === today.toDateString();

        // Xử lý render các ca làm (Chips)
        const dayShifts = assignedShifts[i];
        let shiftsHtml = '';
        
        if (dayShifts.length === 0) {
            shiftsHtml = `<span class="shift-chip chip-off">Nghỉ</span>`;
        } else {
            dayShifts.forEach(shift => {
                let chipClass = '';
                if (shift.type === 'morning') chipClass = 'chip-morning';
                else if (shift.type === 'afternoon') chipClass = 'chip-afternoon';
                else if (shift.type === 'split') chipClass = 'chip-split';
                
                shiftsHtml += `<span class="shift-chip ${chipClass}">${shift.name}</span>`;
            });
        }

        const dayCard = document.createElement('div');
        dayCard.className = `day-card ${isToday ? 'active' : ''}`;
        dayCard.innerHTML = `
            <div class="day-header">
                <span class="day-name">${dayNames[i]}</span>
                <span class="day-num">${dateNum}</span>
            </div>
            <div class="shift-list">
                ${shiftsHtml}
            </div>
        `;
        weeklyCalendar.appendChild(dayCard);
    }

    // --- 3. RENDER BẢNG ĐĂNG KÝ CA (7 Cột x 2 Ô) ---
    const regHeader = document.getElementById('reg-table-header');
    const regBody = document.getElementById('reg-table-body');
    const shifts = [{ id: 'ca1', name: 'Ca Sáng (08:00 - 16:00)' }, { id: 'ca2', name: 'Ca Chiều (16:00 - 24:00)' }];

    // Tạo Header
    regHeader.innerHTML = '<th></th>'; // Ô trống đầu tiên
    dayNames.forEach(day => {
        regHeader.innerHTML += `<th>${day}</th>`;
    });

    // Tạo Body (2 hàng)
    shifts.forEach(shift => {
        const tr = document.createElement('tr');
        // Cột tên ca
        tr.innerHTML = `<td style="font-weight: 600; text-align: left;">${shift.name}</td>`;
        
        // 7 cột checkbox
        for (let i = 0; i < 7; i++) {
            const inputId = `reg-${shift.id}-day${i}`;
            tr.innerHTML += `
                <td>
                    <input type="checkbox" id="${inputId}" class="shift-checkbox">
                </td>
            `;
        }
        regBody.appendChild(tr);
    });

    // Nút Lưu đăng ký (Mock action)
    document.getElementById('btn-submit-reg').addEventListener('click', () => {
        alert("Đã lưu nguyện vọng đăng ký ca thành công!");
    });

    // --- 4. RENDER LỊCH SỬ CHẤM CÔNG ---
    const historyData = [
        { date: '25/04/2026', shift: 'Ca Chiều', in: '13:55', out: '22:05', status: 'Hợp lệ' },
        { date: '24/04/2026', shift: 'Ca Sáng', in: '06:15', out: '14:00', status: 'Đi muộn' }
    ];
    const historyList = document.getElementById('history-list');
    historyData.forEach(record => {
        const statusClass = record.status === 'Hợp lệ' ? 'text-success' : 'text-danger';
        historyList.innerHTML += `
            <tr>
                <td>${record.date}</td>
                <td>${record.shift}</td>
                <td><strong>${record.in}</strong></td>
                <td><strong>${record.out}</strong></td>
                <td class="${statusClass}"><strong>${record.status}</strong></td>
            </tr>
        `;
    });

    // --- 5. LOGIC MODAL CHẤM CÔNG ---
    const modal = document.getElementById('auth-modal');
    const btnOpenCheckin = document.getElementById('btn-open-checkin');
    const btnCancelCheckin = document.getElementById('btn-cancel-checkin');
    const btnConfirmCheckin = document.getElementById('btn-confirm-checkin');
    const authInput = document.getElementById('auth-code');
    const authError = document.getElementById('auth-error');

    // Mở Modal
    if (btnOpenCheckin) {
        btnOpenCheckin.addEventListener('click', () => {
            modal.classList.add('show');
            authInput.value = '';
            authError.style.display = 'none';
            authInput.focus();
        });
    }

    // Đóng Modal
    btnCancelCheckin.addEventListener('click', () => {
        modal.classList.remove('show');
    });

    // Xác nhận chấm công
    btnConfirmCheckin.addEventListener('click', () => {
        const code = authInput.value.trim();
        if (code === '') {
            authError.style.display = 'block';
            return;
        }

        // Thành công: Đóng modal và đổi trạng thái nút
        modal.classList.remove('show');
        btnOpenCheckin.innerHTML = '<i class="fa-solid fa-check-double"></i> Đã chấm công lúc ' + new Date().toLocaleTimeString('vi-VN').substring(0,5);
        btnOpenCheckin.classList.remove('btn-primary');
        btnOpenCheckin.classList.add('btn-success');
        btnOpenCheckin.style.pointerEvents = 'none'; // Không cho bấm nữa
        
        // Cập nhật text trên card
        document.querySelector('.shift-card .badge').textContent = 'Đang làm việc';
        document.querySelector('.shift-card .badge').className = 'badge badge-success';
    });
});