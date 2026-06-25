// Init AOS
        AOS.init({
            duration: 1200,
            once: true,
            offset: 80,
            easing: 'ease-out-cubic'
        });

        const chatBtn = document.getElementById('floatingChatBtn');
        const chatMenu = document.getElementById('floatingChatMenu');
        const chatWindow = document.getElementById('simulatedChatWindow');
        const chatHeader = document.getElementById('chatHeader');
        const chatTitle = document.getElementById('chatTitle');
        const chatAvatar = document.getElementById('chatAvatar');
        const chatAvatarSmall = document.getElementById('chatAvatarSmall');
        const welcomeMsg = document.getElementById('welcomeMsg');
        const sendBtnIcon = document.getElementById('sendBtnIcon');
        const chatBody = document.getElementById('chatBody');
        
        let currentPlatform = '';

        // Update Time
        document.getElementById('chatTime').innerText = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});

        if(chatBtn && chatMenu) {
            chatBtn.addEventListener('click', () => {
                chatMenu.classList.toggle('active');
                if (chatMenu.classList.contains('active')) {
                    chatBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
                    chatWindow.classList.remove('active'); // Close chat if menu opens
                } else {
                    chatBtn.innerHTML = '<i class="bi bi-chat-dots-fill"></i>';
                }
            });
        }

        // Auto Open Chat UI Function
        function openChat(platform) {
            // Close radial menu
            chatMenu.classList.remove('active');
            chatBtn.innerHTML = '<i class="bi bi-x-lg"></i>';
            currentPlatform = platform;
            
            let pColor = '';
            
            // Set Platform Styles
            if(platform === 'zalo') {
                pColor = '#0068FF';
                chatHeader.style.background = pColor;
                chatTitle.innerText = 'Chăm Sóc Khách Hàng - Zalo';
                chatAvatar.innerHTML = '<span class="fw-bold fs-5" style="color: #0068FF; font-family: Arial;">Z</span>';
                chatAvatarSmall.innerHTML = '<span class="fw-bold" style="color: #0068FF; font-family: Arial; font-size:10px;">Z</span>';
                welcomeMsg.innerText = 'Chào bạn! Đội ngũ Zalo OA của Elysian Gallery đã sẵn sàng tư vấn và hướng dẫn lộ trình tham quan cho bạn.';
                sendBtnIcon.style.color = pColor;
            } else if(platform === 'messenger') {
                pColor = '#006AFF'; // Solid fallback for text
                chatHeader.style.background = 'linear-gradient(45deg, #00B2FF, #006AFF)';
                chatTitle.innerText = 'Messenger - Elysian';
                chatAvatar.innerHTML = '<i class="bi bi-messenger fs-4" style="color: #006AFF;"></i>';
                chatAvatarSmall.innerHTML = '<i class="bi bi-messenger" style="color: #006AFF; font-size:12px;"></i>';
                welcomeMsg.innerText = 'Xin chào! Bạn cần hỗ trợ mua vé, hay đăng ký làm thẻ Hội viên vĩnh viễn?';
                sendBtnIcon.style.color = pColor;
            } else if(platform === 'telegram') {
                pColor = '#0088cc';
                chatHeader.style.background = pColor;
                chatTitle.innerText = 'Elysian Secure (Telegram)';
                chatAvatar.innerHTML = '<i class="bi bi-telegram fs-4" style="color: #0088cc;"></i>';
                chatAvatarSmall.innerHTML = '<i class="bi bi-telegram" style="color: #0088cc; font-size:12px;"></i>';
                welcomeMsg.innerText = 'Kênh mã hóa đầu cuối E2EE. Vui lòng để lại mức định giá hiện vật của bạn để Chuyên gia Thẩm định tiếp nhận.';
                sendBtnIcon.style.color = pColor;
            }
            
            // Re-show Quick Replies
            document.getElementById('quickReplyButtons').style.display = 'flex';
            
            // Clean dynamic messages
            const userChats = document.querySelectorAll('.dynamic-msg');
            userChats.forEach(el => el.remove());
            
            // Open window
            chatWindow.classList.add('active');
            
            // Scroll to bottom
            setTimeout(() => { chatBody.scrollTop = chatBody.scrollHeight; }, 100);
        }

        // Close Chat Window
        document.getElementById('closeChatBtn').addEventListener('click', () => {
            chatWindow.classList.remove('active');
            chatBtn.innerHTML = '<i class="bi bi-chat-dots-fill"></i>';
        });

        // Send User Message Simulation
        function sendMsg() {
            const input = document.getElementById('chatInput');
            if(input.value.trim() !== '') {
                // Remove quick replies
                if(document.getElementById('quickReplyButtons').style.display !== 'none') {
                    document.getElementById('quickReplyButtons').style.display = 'none';
                }
            
                // Insert User Message
                const msgHTML = `
                <div class="chat-message sent mb-3 d-flex justify-content-end dynamic-msg">
                    <div class="chat-bubble border p-2 px-3 rounded-3 shadow-sm text-white fs-7" style="background: ${sendBtnIcon.style.color}; max-width: 80%;">
                        ${input.value}
                    </div>
                </div>`;
                chatBody.insertAdjacentHTML('beforeend', msgHTML);
                input.value = '';
                chatBody.scrollTop = chatBody.scrollHeight;
                
                // Show Typing Indicator
                const typingHTML = `
                <div class="chat-message received mb-3 d-flex dynamic-msg" id="typingIndicator">
                    <div style="width: 25px;" class="me-2 text-center align-self-end text-muted"><i class="bi bi-three-dots"></i></div>
                    <div class="chat-bubble bg-light border p-2 px-3 rounded-pill text-muted fs-7">
                        Đang soạn tin...
                    </div>
                </div>`;
                chatBody.insertAdjacentHTML('beforeend', typingHTML);
                chatBody.scrollTop = chatBody.scrollHeight;
                
                // Simulate Bot Reply
                setTimeout(() => {
                    document.getElementById('typingIndicator').remove();
                    const replyHTML = `
                    <div class="chat-message received mb-3 d-flex dynamic-msg">
                        <div class="chat-avatar me-2 bg-white rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center shadow-sm" style="width: 25px; height: 25px;">
                            ${chatAvatarSmall.innerHTML}
                        </div>
                        <div class="chat-bubble bg-white border p-2 px-3 rounded-3 shadow-sm text-dark fs-7" style="max-width: 80%; line-height: 1.5;">
                            Tuyệt vời! Chúng tôi đã ghi nhận tin nhắn của bạn. Một giám tuyển viên sẽ kết nối và xử lý yêu cầu riêng trong chưa tới 3 phút tới. <br><br> Bạn có thể để lại số điện thoại nếu cần giải quyết ngay nhé 📞!
                        </div>
                    </div>`;
                    chatBody.insertAdjacentHTML('beforeend', replyHTML);
                    chatBody.scrollTop = chatBody.scrollHeight;
                }, 1500);
            }
        }