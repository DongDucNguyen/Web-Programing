// gemini-ai.js

document.addEventListener('DOMContentLoaded', () => {

    const chatInput = document.getElementById('chatInput');
    const sendBtn = document.getElementById('sendBtn');
    const chatForm = document.getElementById('chatForm');
    const chatHistoryBox = document.getElementById('chatHistory');
    const typingIndicator = document.getElementById('typingIndicator');
    const apiKeyModal = new bootstrap.Modal(document.getElementById('apiKeyModal'));
    
    // Gợi ý button 
    const hintTokens = document.querySelectorAll('.hint-btn');

    // Lưu trữ lược sử chat để gửi lên (Gemini cần context roles)
    // role có thể là 'user' hoặc 'model'
    let conversationHistory = []; 

    // Kiểm tra API Key có trong bộ nhớ Session chưa?
    let apiKey = sessionStorage.getItem('gemini_api_key');
    if (!apiKey) {
        apiKeyModal.show();
    }

    // Nút Lưu Key ở Modal
    document.getElementById('saveKeyBtn').addEventListener('click', () => {
        const inputKey = document.getElementById('geminiApiKey').value.trim();
        if (inputKey.length > 20) {
            sessionStorage.setItem('gemini_api_key', inputKey);
            apiKey = inputKey;
            apiKeyModal.hide();
        } else {
            alert("Vui lòng nhập định dạng khóa Google AI hợp lệ.");
        }
    });

    // Auto-resize Textarea (Tự nới rộng khung nhập)
    chatInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
        
        // Kích hoạt/Disable nút Gửi
        if (this.value.trim() !== '') {
            sendBtn.removeAttribute('disabled');
            sendBtn.classList.add('bg-gold');
            sendBtn.querySelector('i').classList.replace('text-gold', 'text-dark');
        } else {
            sendBtn.setAttribute('disabled', 'true');
            sendBtn.classList.remove('bg-gold');
            sendBtn.querySelector('i').classList.replace('text-dark', 'text-gold');
        }
    });

    // Gửi khi ấn phím Enter (không kèm Shift)
    chatInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            if (this.value.trim() !== '') {
                chatForm.dispatchEvent(new Event('submit'));
            }
        }
    });

    // Xử lý Gửi Chat
    chatForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const messageText = chatInput.value.trim();
        if (!messageText) return;

        // Xóa khung chat
        chatInput.value = '';
        chatInput.style.height = 'auto';
        sendBtn.setAttribute('disabled', 'true');
        sendBtn.classList.remove('bg-gold');
        sendBtn.querySelector('i').classList.replace('text-dark', 'text-gold');

        // Bơm UI cục chat của người dùng vào
        appendMessage(messageText, 'user');
        
        // Cập nhật State cho History Model
        conversationHistory.push({
            "role": "user",
            "parts": [{ "text": messageText }]
        });

        // Hiện trạng thái AI đang gõ
        typingIndicator.classList.remove('d-none');
        chatHistoryBox.scrollTop = chatHistoryBox.scrollHeight;

        try {
            // Gọi Google Gemini API bằng Fetch
            const aiResponse = await callGeminiAPI(conversationHistory);
            
            // Xóa Typings
            typingIndicator.classList.add('d-none');
            
            // Hiện AI Res trên UI
            appendMessage(aiResponse, 'model');

            // Lưu lịch sử ảo
            conversationHistory.push({
                "role": "model",
                "parts": [{ "text": aiResponse }]
            });

        } catch (error) {
            typingIndicator.classList.add('d-none');
            appendMessage("Lỗi kết nối. Vui lòng kiểm tra lại đường truyền hoặc Key API của bạn đã điền đúng chưa nhé. 😔 Mốc lỗi: " + error.message, 'model', true);
            // Gỡ tin nhắn hụt khỏi cọng dây lịch sử
            conversationHistory.pop(); 
        }
    });

    // Xử lý click gợi ý
    hintTokens.forEach(btn => {
        btn.addEventListener('click', () => {
            // Lấy nội dung chữ (bỏ ngoặc kép)
            const text = btn.innerText.replace(/"/g, '');
            chatInput.value = text;
            chatInput.dispatchEvent(new Event('input'));
            setTimeout(() => {
                 chatForm.dispatchEvent(new Event('submit'));
            }, 100);
        });
    });

    // Hàm gọi mạng (REST Fetching)
    async function callGeminiAPI(historyArray) {
        if (!apiKey) throw new Error("API Key chưa được cấu hình.");

        const endpoint = `https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=${apiKey}`;
        
        const payload = {
            "system_instruction": {
                "parts": { "text": "Bạn là Elysian AI Guide - Trợ lý thông thái, điềm đạm, tao nhã. Bạn thuộc hệ thống mạng nội bộ của bảo tàng nghệ thuật Elysian Gallery (Một bảo tàng sang trọng chứa cổ vật thời kỳ Phục Hưng và nghệ thuật Digital Hiện Đại). Hãy xưng hô lịch sự, trả lời ngắn gọn (không nói lan man), luôn xoáy sâu vào nghệ thuật. Tuyệt đối TỪ CHỐI trả lời những câu hỏi về viết code, triết học cá nhân, hay bất cứ mảng nào không liên quan đến bảo tàng/nghệ thuật." }
            },
            "contents": historyArray
        };

        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        if (!response.ok) {
            const errorData = await response.json();
            throw new Error(errorData.error?.message || "Lỗi Server Google");
        }

        const data = await response.json();
        return data.candidates[0].content.parts[0].text;
    }

    // Hàm đẩy Bong Bóng lên màn hình
    function appendMessage(text, role, isError = false) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `chat-message fade-in d-flex mb-4 w-100 ${role === 'user' ? 'user-message' : 'ai-message'}`;

        if (role === 'user') {
            msgDiv.innerHTML = `
                <div class="message-content user-bubble shadow-sm p-3 rounded-3 ms-auto font-system fs-6 lh-base">
                    ${escapeHTML(text)}
                </div>
                <div class="avatar ms-3 flex-shrink-0">
                    <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 38px; height: 38px;">
                        <i class="bi bi-person-fill fs-5"></i>
                    </div>
                </div>
            `;
        } else {
            // Compile mardown từ Google (in đậm, thụt lề, v.v)
            const compiledHtml = isError ? `<span class="text-danger fw-bold">${escapeHTML(text)}</span>` : marked.parse(text);
            
            msgDiv.innerHTML = `
                <div class="avatar me-3 flex-shrink-0">
                    <div class="bg-gold rounded-circle d-flex align-items-center justify-content-center glow-effect" style="width: 38px; height: 38px;">
                        <i class="bi bi-stars text-dark fs-5"></i>
                    </div>
                </div>
                <div class="message-content ai-bubble bg-white shadow-sm p-3 font-system fs-6 lh-base text-dark">
                    ${compiledHtml}
                </div>
            `;
        }

        chatHistoryBox.appendChild(msgDiv);
        
        // Cuộn mượt xuống cuối
        chatHistoryBox.scrollTo({
            top: chatHistoryBox.scrollHeight,
            behavior: 'smooth'
        });
    }

    // Function bảo vệ XSS cơ bản đối với message từ User
    function escapeHTML(str) {
        return str.replace(/&/g, '&amp;')
                  .replace(/</g, '&lt;')
                  .replace(/>/g, '&gt;')
                  .replace(/"/g, '&quot;')
                  .replace(/'/g, '&#039;');
    }
});
