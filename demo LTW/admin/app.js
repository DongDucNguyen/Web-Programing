document.addEventListener('DOMContentLoaded', () => {
    // --- 1. SPA ROUTING ---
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

    // --- 2. DỮ LIỆU MOCK (DB) ---
    const employees = [
        { id: 'NV01', name: 'Nguyễn Văn A', phone: '0901234567', email: 'nva@restausync.com', status: 'Đang làm' },
        { id: 'NV02', name: 'Trần Thị B', phone: '0912345678', email: 'ttb@restausync.com', status: 'Đang làm' },
        { id: 'NV03', name: 'Lê Hoàng C', phone: '0923456789', email: 'lhc@restausync.com', status: 'Đang làm' }
    ];

    const shiftTypes = {
        'morning': { label: 'Ca Sáng', class: 'chip-morning' },
        'afternoon': { label: 'Ca Chiều', class: 'chip-afternoon' },
        'split': { label: 'Ca Gãy', class: 'chip-split' }
    };

    // Dữ liệu ma trận xếp ca: schedule[employeeId][dayIndex] = shiftType
    let schedule = {
        'NV01': ['morning', null, 'morning', 'afternoon', null, 'morning', null],
        'NV02': [null, 'afternoon', 'afternoon', null, 'split', 'split', 'morning'],
        'NV03': ['afternoon', 'morning', null, 'morning', 'afternoon', null, 'afternoon']
    };

    // --- 3. RENDER NHÂN SỰ ---
    const empList = document.getElementById('employee-list');
    employees.forEach(emp => {
        empList.innerHTML += `
            <tr>
                <td><strong>${emp.id}</strong></td>
                <td>${emp.name}</td>
                <td>${emp.phone}</td>
                <td>${emp.email}</td>
                <td><span class="badge badge-active">${emp.status}</span></td>
                <td>
                    <button class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></button>
                    <button class="btn btn-outline btn-sm text-danger"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>
        `;
    });

    // --- 4. RENDER MA TRẬN XẾP CA (SCHEDULER) ---
    const matrixHeader = document.getElementById('matrix-header');
    const matrixBody = document.getElementById('matrix-body');
    const dayNames = ['T2 (20/04)', 'T3 (21/04)', 'T4 (22/04)', 'T5 (23/04)', 'T6 (24/04)', 'T7 (25/04)', 'CN (26/04)'];

    // Header Ngày
    dayNames.forEach(day => { matrixHeader.innerHTML += `<th>${day}</th>`; });

    // Body Ma trận
    function renderMatrix() {
        matrixBody.innerHTML = '';
        employees.forEach(emp => {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td class="sticky-col">${emp.name} <br><small class="text-muted">${emp.id}</small></td>`;
            
            for (let i = 0; i < 7; i++) {
                const shiftKey = schedule[emp.id][i];
                const td = document.createElement('td');
                const cellDiv = document.createElement('div');
                cellDiv.className = 'matrix-cell';
                
                // Lưu data attribute để xử lý click Modal
                cellDiv.dataset.empId = emp.id;
                cellDiv.dataset.empName = emp.name;
                cellDiv.dataset.dayIndex = i;
                cellDiv.dataset.dayName = dayNames[i];
                cellDiv.dataset.currentShift = shiftKey || 'none';

                if (shiftKey && shiftTypes[shiftKey]) {
                    cellDiv.innerHTML = `<span class="shift-chip ${shiftTypes[shiftKey].class}">${shiftTypes[shiftKey].label}</span>`;
                } else {
                    cellDiv.innerHTML = `<i class="fa-solid fa-plus add-btn"></i>`;
                }

                // Click mở Modal gán ca
                cellDiv.addEventListener('click', function() {
                    openAssignModal(this.dataset);
                });

                td.appendChild(cellDiv);
                tr.appendChild(td);
            }
            matrixBody.appendChild(tr);
        });
    }
    renderMatrix();

    // --- 5. LOGIC MODAL GÁN CA LÀM ---
    const modal = document.getElementById('assign-modal');
    let currentEditingCell = null; // Lưu lại ô đang sửa

    function openAssignModal(dataset) {
        currentEditingCell = dataset;
        document.getElementById('modal-emp-name').textContent = dataset.empName;
        document.getElementById('modal-date').textContent = dataset.dayName;
        document.getElementById('modal-shift-select').value = dataset.currentShift;
        modal.classList.add('show');
    }

    document.getElementById('btn-cancel-assign').addEventListener('click', () => {
        modal.classList.remove('show');
    });

    document.getElementById('btn-save-assign').addEventListener('click', () => {
        const selectedShift = document.getElementById('modal-shift-select').value;
        const empId = currentEditingCell.empId;
        const dayIndex = currentEditingCell.dayIndex;
        
        // Cập nhật Database ảo
        schedule[empId][dayIndex] = selectedShift === 'none' ? null : selectedShift;
        
        // Đóng modal và render lại bảng
        modal.classList.remove('show');
        renderMatrix();
    });

    // --- 6. RENDER TÍNH LƯƠNG ---
    const payrollData = [
        { name: 'Nguyễn Văn A', hours: 160, base: 4500000, fine: 0, net: 4500000 },
        { name: 'Trần Thị B', hours: 145, base: 4000000, fine: 200000, net: 3800000 },
        { name: 'Lê Hoàng C', hours: 120, base: 3500000, fine: 50000, net: 3450000 }
    ];
    
    document.getElementById('btn-calc-payroll').addEventListener('click', function() {
        this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang tính toán...';
        setTimeout(() => {
            const list = document.getElementById('payroll-list');
            list.innerHTML = '';
            payrollData.forEach(p => {
                list.innerHTML += `
                    <tr>
                        <td><strong>${p.name}</strong></td>
                        <td>${p.hours}h</td>
                        <td>${p.base.toLocaleString()} đ</td>
                        <td class="text-danger">-${p.fine.toLocaleString()} đ</td>
                        <td><strong class="text-success">${p.net.toLocaleString()} đ</strong></td>
                        <td><button class="btn btn-outline btn-sm">Xem Phiếu</button></td>
                    </tr>
                `;
            });
            this.innerHTML = '<i class="fa-solid fa-check"></i> Đã tính xong';
            this.classList.replace('btn-primary', 'btn-success');
        }, 800);
    });
});