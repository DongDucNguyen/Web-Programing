// tiktok.js

document.addEventListener('DOMContentLoaded', () => {

    // Khởi tạo Swiper ở chế độ dọc
    const swiper = new Swiper('.tiktok-swiper', {
        direction: 'vertical',
        slidesPerView: 1,
        spaceBetween: 0,
        mousewheel: true,
        keyboard: {
            enabled: true,
            onlyInViewport: false,
        },
        // Mượt mà hơn với scroll dọc
        speed: 400,
        resistanceRatio: 0.5
    });

    // Handle Play/Pause logic on slide change
    function handleVideoPlayback(activeIndex) {
        document.querySelectorAll('.swiper-slide').forEach((slide, index) => {
            const video = slide.querySelector('.tiktok-video');
            if (!video) return;

            if (index === activeIndex) {
                // Đảm bảo autoplay video trong view
                video.currentTime = 0;
                video.play().catch(e => console.log('Autoplay blocked by browser. User interaction required.', e));
            } else {
                // Pause video ra ngoài view
                video.pause();
            }
            
            // Ẩn nút Play indicator nếu video đang chạy
            const indicator = slide.querySelector('.play-indicator');
            if (indicator) indicator.classList.add('d-none');
        });
    }

    // Swiper listener
    swiper.on('slideChange', function () {
        handleVideoPlayback(swiper.activeIndex);
    });

    // Lần đầu vào trang autplay slide 0
    handleVideoPlayback(0);

    // Bật tắt video khi click thẳng vào thân màn hình (Tap to Pause/Play)
    document.querySelectorAll('.swiper-slide').forEach(slide => {
        slide.addEventListener('click', (e) => {
            // Không target vào các nút action
            if (e.target.closest('.video-actions') || e.target.closest('#mainNav')) return;
            
            const video = slide.querySelector('.tiktok-video');
            if (!video) return;

            const indicator = slide.querySelector('.play-indicator');

            if (video.paused) {
                video.play();
                if(indicator) indicator.classList.add('d-none');
            } else {
                video.pause();
                if(indicator) indicator.classList.remove('d-none');
            }
        });
    });

    // Event Nút Like (thay đổi trạng thái tim)
    document.querySelectorAll('.like-icon').forEach(icon => {
        icon.addEventListener('click', (e) => {
            e.preventDefault(); // Tránh slide
            icon.classList.toggle('liked');
            if(icon.classList.contains('liked')) {
                icon.classList.replace('bi-heart', 'bi-heart-fill');
            } else {
                icon.classList.replace('bi-heart-fill', 'bi-heart');
            }
        });
    });
});
