document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('dynamicForm');
    const submitBtn = document.getElementById('submitAction');
    const btnText = document.querySelector('.btn-text');
    const loader = document.querySelector('.loader');
    const statusMessage = document.getElementById('statusMessage');

    form.addEventListener('submit', (e) => {
        e.preventDefault();

        // Loading Animation
        btnText.classList.add('hidden');
        loader.classList.remove('hidden');
        submitBtn.disabled = true;
        statusMessage.classList.remove('show');

        // Extract values
        const fullname = document.getElementById('fullname').value.trim();
        const email = document.getElementById('email').value.trim();
        const phone = document.getElementById('phone').value.trim();

        const formData = {
            tenNguoiDien: fullname,
            email: email,
            soDienThoai: phone,
            ngayDien: new Date().toLocaleString('vi-VN')
        };

        // Simulate slight delay for effect
        setTimeout(() => {
            saveToJson(formData, fullname);
            
            // Success State
            loader.classList.add('hidden');
            btnText.classList.remove('hidden');
            btnText.textContent = "✓ Đã Lưu Thành Công";
            submitBtn.classList.add('success');

            statusMessage.textContent = `File ${fullname}.json đang được tải xuống!`;
            statusMessage.style.color = '#10b981'; // success green
            statusMessage.classList.add('show');

            // Reset form after 3.5 seconds
            setTimeout(() => {
                form.reset();
                submitBtn.disabled = false;
                submitBtn.classList.remove('success');
                btnText.textContent = "Thực hiện lưu dữ liệu";
                statusMessage.classList.remove('show');
            }, 3500);

        }, 1200);
    });

    function saveToJson(data, filename) {
        // Prepare JSON blob
        const jsonString = JSON.stringify(data, null, 4);
        const blob = new Blob([jsonString], { type: "application/json" });
        
        // Clean up filename (replace spaces and special chars)
        const safeFilename = (filename || "DuLieu").replace(/[^a-zA-Z0-9_\u00A0-\u024F\u1E00-\u1EFF]/g, '_').trim();

        // Create temporary download link
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        
        // Browser triggers a download. Note: It's impossible to force it into a specific folder like "dữ liệu"
        // without prompting the user. It will download to the browser's default downloads location.
        a.download = `${safeFilename}.json`;
        
        document.body.appendChild(a);
        a.click();
        
        // Clean up
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }
});
