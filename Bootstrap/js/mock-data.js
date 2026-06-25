// mock-data.js
const mockProducts = [
    {
        id: 1,
        name: "Elysian Đương Đại Tote",
        categoryLabel: "Túi Canvas Sinh Thái",
        filter: "Túi Canvas",
        price: 450000,
        image: "https://images.unsplash.com/photo-1597520601550-6a0d2f0d922a?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 2,
        name: "Thần Vệ Nữ Thức Giấc",
        categoryLabel: "Tượng Thu Nhỏ 1:10",
        filter: "Tượng Thu Nhỏ",
        price: 1850000,
        image: "https://images.unsplash.com/photo-1618022325802-7e5e732d97a1?auto=format&fit=crop&q=80&w=600",
        badge: "Best Seller"
    },
    {
        id: 3,
        name: "Hardcover: The Art of Elysian",
        categoryLabel: "Ấn Phẩm Nghệ Thuật",
        filter: "Sách Nghệ Thuật",
        price: 950000,
        image: "https://images.unsplash.com/photo-1589829085413-56de8ae18c73?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 4,
        name: "Cốc Gốm Họa Tiết Phục Hưng",
        categoryLabel: "Gốm Sứ Thủ Công",
        filter: "Đồ Gốm Sứ",
        price: 350000,
        image: "https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 5,
        name: "Sổ Da Ký Họa Curator",
        categoryLabel: "Văn Phòng Phẩm Cổ Điển",
        filter: "Tất Cả", 
        price: 550000,
        image: "https://images.unsplash.com/photo-1544816155-12df9643f363?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 6,
        name: "Bộ 3 Postcard Ấn Tượng",
        categoryLabel: "Bản In KTS Độc Quyền",
        filter: "Tất Cả",
        price: 250000,
        image: "https://images.unsplash.com/photo-1582560416964-b81628d09e53?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 7,
        name: "Tượng David Đầu Bờ Vai",
        categoryLabel: "Tượng Thu Nhỏ Thạch Cao",
        filter: "Tượng Thu Nhỏ",
        price: 1100000,
        image: "https://images.unsplash.com/photo-1601633513364-df81fd69c0d3?auto=format&fit=crop&q=80&w=600",
        badge: "Limited"
    },
    {
        id: 8,
        name: "Đài Gốm Men Ngọc",
        categoryLabel: "Sưu Tầm Gốm Sứ",
        filter: "Đồ Gốm Sứ",
        price: 720000,
        image: "https://images.unsplash.com/photo-1610701596007-11502861dcfa?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 9,
        name: "Sách Bìa Mềm: Baroque Architecture",
        categoryLabel: "Kiến Trúc & Nghệ Thuật",
        filter: "Sách Nghệ Thuật",
        price: 450000,
        image: "https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 10,
        name: "Túi Tote Phiên Bản Kỷ Niệm 20 Năm",
        categoryLabel: "Túi Vải Hữu Cơ",
        filter: "Túi Canvas",
        price: 650000,
        image: "https://images.unsplash.com/photo-1597520601550-6a0d2f0d922a?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 11,
        name: "Chuông Gió Đồng Nguyên Khối",
        categoryLabel: "Đồ Trang Trí",
        filter: "Tất Cả",
        price: 890000,
        image: "https://images.unsplash.com/photo-1533090161767-e6ffed986c88?auto=format&fit=crop&q=80&w=600",
        badge: null
    },
    {
        id: 12,
        name: "Gạt Tàn Bằng Đá Hoa Cương",
        categoryLabel: "Đồ Điêu Khắc Đá",
        filter: "Tượng Thu Nhỏ",
        price: 1400000,
        image: "https://images.unsplash.com/photo-1606042466035-773a469733ee?auto=format&fit=crop&q=80&w=600",
        badge: "Mới"
    }
];

const mockArtworks = [
    {
        id: 1,
        title: "Quý Bà Bóng Tối",
        eraStr: "Phục Hưng Đại Thụ • TK 16",
        artist: "Leonardo da Vinci (Vô danh họa phái)",
        filter: "Phục Hưng",
        image: "assets/art_oil_portrait.png",
        shortDesc: "Tác phẩm sơn dầu sử dụng kỹ thuật Chiaroscuro kinh điển, họa lại ánh nhìn ám ảnh của một nữ quý tộc Florence ẩn mình trong chiếc áo choàng nhung đen.",
        longDesc: `
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Bức <strong>"Quý Bà Bóng Tối"</strong> là một trong những đại diện xuất sắc nhất của thời kỳ Phục Hưng muộn. Tác phẩm không chỉ phô diễn kỹ năng vờn sáng tối (Chiaroscuro) đỉnh cao mà còn ẩn chứa một câu chuyện lịch sử đầy bí ẩn về gia tộc quyền lực Medici.</p>
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Người trong tranh được cho là Phu nhân Isabella, người đã đột ngột biến mất sau một đêm vũ hội mùa đông năm 1512. Bức tranh được phục chế vào năm 1998, để lộ ra họa tiết hoa ly - biểu tượng của Vương quốc Pháp - được vẽ lẩn khuất dưới tà áo đen.</p>
            <h5 class="elegant-font text-dark mb-3 mt-5">Kỹ Thuật Sơn Dầu & Bảo Quản</h5>
            <p class="body-font text-muted-luxury mb-0" style="line-height: 2;">Màu đen trong tranh được pha chế từ tro cốt của những loại kỳ nam quý hiếm mang từ phương Đông, giúp sắc độ không bị ngả vàng qua hàng thế kỷ. Hiện tác phẩm đang được bảo quản và chiếu sáng bởi hệ thống đèn sợi quang không sinh nhiệt tại Phòng Triển Lãm Số 3, Viện Bảo Tàng Elysian.</p>
        `
    },
    {
        id: 2,
        title: "Hồ Ly & Ráng Chiều",
        eraStr: "Trường Phái Ấn Tượng • Cuối TK 19",
        artist: "Claude Monet (Giai đoạn hậu kỳ)",
        filter: "Ấn Tượng",
        image: "assets/art_landscape.png",
        shortDesc: "Bức họa rực rỡ ghi lại khoảnh khắc mặt trời tan rã xuống làn nước xanh biếc. Những vệt màu son đỏ và vàng đồng hòa quện đắp nổi táo bạo trên toan.",
        longDesc: `
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;"><strong>"Hồ Ly & Ráng Chiều"</strong> đánh dấu sự chuyển mình mạnh mẽ trong cách cảm nhận ánh sáng của Claude Monet khi thị lực ông bắt đầu suy giảm. Bức tranh gạt bỏ hoàn toàn luật xa gần truyền thống để nhường chỗ cho sự bùng nổ của thị giác thuần túy.</p>
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Khởi họa vào mùa thu 1898 trên một hòn đảo hoang sơ thuộc Normandy, tác phẩm khắc họa thứ ánh sáng chiều tà xuyên cắt qua lớp sương mù đặc quánh mặt nước. Dấu ấn nổi bật là vệt màu cam rực rỡ (tượng trưng cho loài Hồ Ly trong thần thoại châu u) nhảy múa trên nền xanh tím của dòng sông Seine.</p>
            <blockquote class="border-start border-4 ps-4 my-5" style="border-color: var(--gold-primary) !important;">
                <p class="fst-italic text-dark fs-5 elegant-font">"Tôi không vẽ phong cảnh. Tôi vẽ thứ không khí phập phồng nằm giữa tôi và phong cảnh ấy."</p>
            </blockquote>
        `
    },
    {
        id: 3,
        title: "Apollo & Tiếng Nhạc Tĩnh Lặng",
        eraStr: "Điêu Khắc Cổ Đại • 200 TCN",
        artist: "Hy Lạp Cổ Đại (Khai quật 1920)",
        filter: "Điêu Khắc",
        image: "assets/art_sculpture.png",
        shortDesc: "Tuyệt tác đá cẩm thạch trắng Carrara. Hình dáng nam thần ánh sáng tỏa ra quyền uy vô ngôn. Dấu tích thời gian bào mòn đi nhiều chi tiết nhưng lại tôn lên khí chất trầm hùng.",
        longDesc: `
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Được nhóm khảo cổ người Đức dẫn đầu bởi Heinrich Schliemann khai quật vào đầu thế kỷ 20 tại tàn tích thành phố Cổ đại Olynthus, <strong>"Apollo & Tiếng Nhạc Tĩnh Lặng"</strong> là minh chứng sống động nhất cho Tỷ lệ Vàng trong giải phẫu học Hy Lạp.</p>
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Phần cây đàn Lyre trên tay bức tượng đã bị vỡ nát hoàn toàn do trận động đất năm 348 TCN, khiến thần Apollo trong tư thế đang khảy đàn bỗng chốc gảy vào khoảng không hư vô. Từ một tai nạn của lịch sử, sự im lặng của phiến đá lại tạo nên một trường phái cảm thụ nghệ thuật mới ở kỷ nguyên Hiện Đại: Thưởng thức nhịp điệu của sự tĩnh lặng.</p>
            <div class="row g-4 mt-4">
                <div class="col-sm-6">
                    <div class="p-3 bg-secondary-light rounded text-center">
                        <h6 class="elegant-font text-dark mb-1">Chất liệu</h6>
                        <span class="fs-8 text-muted">Đá cẩm thạch trắng (Parian)</span>
                    </div>
                </div>
                <div class="col-sm-6">
                    <div class="p-3 bg-secondary-light rounded text-center">
                        <h6 class="elegant-font text-dark mb-1">Kích cỡ gốc</h6>
                        <span class="fs-8 text-muted">Cao 245 cm, Nặng 1.2 Tấn</span>
                    </div>
                </div>
            </div>
        `
    },
    {
        id: 4,
        title: "Chấn Động Nguyên Tư",
        eraStr: "Đương Đại Hiện Năng • TK 21",
        artist: "Jackson Pollock & Kế nhiệm",
        filter: "Đương Đại",
        image: "assets/art_abstract.png",
        shortDesc: "Ánh vàng nhũ vỡ oà trên một tấm màn nhung đen tuyền khổng lồ, đi kèm những vạch đỏ thẫm uốn lượn dữ dội, đánh thức tiềm thức hỗn nguyên sâu kín.",
        longDesc: `
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Theo chân trường phái Biểu hiện Trừu tượng (Abstract Expressionism), <strong>"Chấn Động Nguyên Tư"</strong> (Quake of the Core) không trải qua bất kỳ bản phác thảo nào. Toàn bộ lượng sơn được vẩy, điêu khắc, và ném trực tiếp lên toan nằm trên sàn nhà bằng sức lực nguyên thủy nhất.</p>
            <p class="body-font text-muted-luxury mb-4" style="line-height: 2;">Tác phẩm là một lát cắt tâm lý học, đại diện cho những luồng thông tin hỗn loạn của loài người trong kỷ nguyên kỹ thuật số. Người ta dùng các hệ thống cảm biến hồng ngoại trên tấm bạt và xác định được hơn 40 lớp sơn xếp chồng lên nhau, cất giữ sự vận động cơ bắp của họa sĩ trong suốt mười hai ngày lao động liên tục không ngừng nghỉ.</p>
        `
    }
];
