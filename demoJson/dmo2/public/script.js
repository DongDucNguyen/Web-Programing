document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('magicForm');
    const submitBtn = document.getElementById('submitBtn');
    const btnText = submitBtn.querySelector('.text');
    const btnIcon = submitBtn.querySelector('.icon');
    const loader = submitBtn.querySelector('.circular-loader');
    const alertBox = document.getElementById('alertBox');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        // 1. Initial Loading UI
        submitBtn.disabled = true;
        submitBtn.style.pointerEvents = 'none';
        btnText.classList.add('hidden');
        loader.classList.remove('hidden');
        alertBox.classList.remove('show');
        alertBox.className = 'alert-box';

        // 2. Format Payload
        const payload = {
            name: document.getElementById('name').value.trim(),
            email: document.getElementById('email').value.trim(),
            city: document.getElementById('city').value.trim(),
            feedback: document.getElementById('feedback').value.trim(),
            timestamp: new Date().toISOString()
        };

        try {
            // 3. Send POST request to Node.js backend
            const response = await fetch('/api/save', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            // Small delay for smooth UX animation
            await new Promise(r => setTimeout(r, 1000));

            if (result.success) {
                // 4. Success Animation
                loader.classList.add('hidden');
                btnIcon.classList.remove('hidden');
                submitBtn.classList.add('success');
                
                showAlert(result.message || 'Lưu dữ liệu về server thành công!', 'alert-success');

                // 5. Reset after 3 seconds
                setTimeout(() => {
                    resetForm();
                }, 3500);
            } else {
                throw new Error(result.message);
            }

        } catch (err) {
            // Error handling
            loader.classList.add('hidden');
            btnText.classList.remove('hidden');
            submitBtn.disabled = false;
            submitBtn.style.pointerEvents = 'auto';
            showAlert(err.message || 'Lỗi kết nối máy chủ, vui lòng thử lại.', 'alert-error');
        }
    });

    function showAlert(msg, typeClass) {
        alertBox.textContent = msg;
        alertBox.className = `alert-box show ${typeClass}`;
    }

    function resetForm() {
        form.reset();
        submitBtn.disabled = false;
        submitBtn.style.pointerEvents = 'auto';
        submitBtn.classList.remove('success');
        btnIcon.classList.add('hidden');
        btnText.classList.remove('hidden');
        alertBox.classList.remove('show');
    }
});
