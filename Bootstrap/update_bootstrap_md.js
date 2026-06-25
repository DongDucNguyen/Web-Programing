const fs = require('fs');

function getSpecificFunction(cls) {
    cls = cls.replace(/`/g, '');
    if (cls.match(/^col-(\d+)$/)) return `Chiếm ${RegExp.$1}/12 chiều rộng của dòng.`;
    if (cls.match(/^col-([a-z]+)-(\d+)$/)) return `Chiếm ${RegExp.$2}/12 chiều rộng trên màn hình ${RegExp.$1}.`;
    if (cls.match(/^col-([a-z]+)$/)) return `Cột chia đều hoặc tự động vừa nội dung trên màn hình ${RegExp.$1}.`;
    if (cls === 'col') return `Cột tự chia đều chiều rộng.`;
    if (cls === 'row') return `Hàng chứa các cột lưới (flexbox).`;
    if (cls.match(/^container(-fluid)?$/)) return cls === 'container-fluid' ? `Khung chứa tràn viền 100% màn hình.` : `Khung chứa căn giữa với độ rộng cố định theo breakpoint.`;
    if (cls.match(/^p([xytrbl])?-(\d+|auto)$/)) {
        const p = RegExp.$1, v = RegExp.$2;
        let pos = p === 'x' ? 'trái phải' : p === 'y' ? 'trên dưới' : p === 't' ? 'trên' : p === 'b' ? 'dưới' : p === 's' ? 'trái' : p === 'e' ? 'phải' : '4 phía';
        return `Padding (đệm trong) ${pos} mức ${v}.`;
    }
    if (cls.match(/^m([xytrbl])?-(\d+|auto)$/)) {
        const m = RegExp.$1, v = RegExp.$2;
        let pos = m === 'x' ? 'trái phải' : m === 'y' ? 'trên dưới' : m === 't' ? 'trên' : m === 'b' ? 'dưới' : m === 's' ? 'trái' : m === 'e' ? 'phải' : '4 phía';
        return `Margin (lề ngoài) ${pos} mức ${v}.`;
    }
    if (cls.match(/^bg-opacity-(\d+)$/)) return `Độ mờ của nền mức ${RegExp.$1}%.`;
    if (cls.match(/^bg-(.*)$/)) {
        const color = RegExp.$1;
        if (color === 'transparent') return 'Màu nền trong suốt.';
        return `Đổ nền màu ${color}.`;
    }
    if (cls.match(/^text-bg-(.*)$/)) return `Tự động thiết lập màu nền và chữ tương phản cho ${RegExp.$1}.`;
    if (cls.match(/^text-(.*)$/)) {
        const modifier = RegExp.$1;
        const colors = ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark', 'white', 'black', 'muted', 'gold', 'inherit', 'muted-luxury'];
        if (colors.includes(modifier)) return `Chữ màu ${modifier}.`;
        if (modifier === 'center') return 'Căn giữa văn bản.';
        if (modifier === 'start') return 'Căn trái văn bản.';
        if (modifier === 'end') return 'Căn phải văn bản.';
        if (modifier === 'justify') return 'Căn đều hai bên văn bản.';
        if (modifier === 'uppercase') return 'Viết hoa toàn bộ văn bản.';
        if (modifier === 'decoration-none') return 'Bỏ gạch chân/hiệu ứng trang trí chữ.';
        if (modifier === 'truncate') return 'Cắt bớt chữ (thêm ...) nếu văn bản quá dài.';
        if (modifier === 'nowrap') return 'Không tự động xuống dòng.';
        if (modifier === 'shadow' || modifier === 'shadow-sm') return 'Tạo bóng đổ cho văn bản.';
        return `Định dạng chữ ${modifier}.`;
    }
    if (cls === 'd-none') return 'Ẩn phần tử (display: none).';
    if (cls.match(/^d-(.*)$/)) return `Thuộc tính hiển thị (display): ${RegExp.$1}.`;
    if (cls.match(/^align-items-(.*)$/)) return `Căn chỉnh các phần tử con theo trục chéo (cross-axis): ${RegExp.$1}.`;
    if (cls.match(/^align-self-(.*)$/)) return `Căn chỉnh vị trí của chính phần tử rẽ nhánh: ${RegExp.$1}.`;
    if (cls.match(/^justify-content-(.*)$/)) return `Căn chỉnh các phần tử con theo trục chính (main-axis): ${RegExp.$1}.`;
    if (cls.match(/^flex-(column|row)(-reverse)?$/)) return `Tạo bố cục flex hướng ${RegExp.$1}${RegExp.$2 ? ' ngược' : ''}.`;
    if (cls.match(/^flex-(grow|shrink)-(\d+)$/)) return `Cho phép flex giãn (grow) / co (shrink) với tỉ lệ ${RegExp.$2}.`;
    if (cls.match(/^flex-wrap$/)) return `Cho phép phần tử flex tự động xuống dòng khi thiếu chỗ.`;
    if (cls.match(/^fw-(.*)$/)) return `Độ đậm viền chữ (font-weight): ${RegExp.$1}.`;
    if (cls.match(/^fs-(\d)$/)) return `Kích thước chữ (font-size) chuẩn bootstrap mức ${RegExp.$1}.`;
    if (cls.match(/^fst-(.*)$/)) return `Kiểu chữ (font-style): ${RegExp.$1} (vd: in nghiêng).`;
    if (cls.match(/^lh-(.*)$/)) return `Chiều cao giãn dòng (line-height): ${RegExp.$1}.`;
    if (cls.match(/^display-(\d)$/)) return `Kiểu tiêu đề siêu to, nổi bật mức ${RegExp.$1}.`;
    if (cls === 'border') return `Kẻ viền cả 4 phía của phần tử.`;
    if (cls.match(/^border-(top|bottom|start|end)$/)) return `Kẻ viền ở cạnh ${RegExp.$1}.`;
    if (cls === 'border-0') return `Xóa toàn bộ viền xung quanh.`;
    if (cls.match(/^border-(.*)$/)) return `Định dạng màu/độ dày viền cho ${RegExp.$1}.`;
    if (cls.match(/^rounded(-circle|-pill|-0|-1|-2|-3|-4)?$/)) {
        if (RegExp.$1 === '-circle') return 'Bo viền tối đa thành hình tròn/oval đều.';
        if (RegExp.$1 === '-pill') return 'Bo viền dài dạng viên thuốc.';
        if (RegExp.$1 === '-0') return 'Không bo góc vuông nếp cứng.';
        return `Bo viền góc (border-radius) mức ${RegExp.$1 ? RegExp.$1.replace('-','') : 'mặc định'}.`;
    }
    if (cls.match(/^shadow(-sm|-lg|-none)?$/)) return RegExp.$1 === '-none' ? 'Không đổ bóng tĩnh.' : `Đổ bóng khối (box-shadow) với độ lan ${RegExp.$1 ? RegExp.$1.replace('-','') : 'tiêu chuẩn'}.`;
    if (cls.match(/^w-(\d+|auto)$/)) return `Độ rộng (width): ${RegExp.$1}%.`;
    if (cls.match(/^h-(\d+|auto)$/)) return `Độ cao (height): ${RegExp.$1}%.`;
    if (cls.match(/^vh-(\d+|auto)$/)) return `Độ cao bằng ${RegExp.$1}% khung nhìn màn hình (Viewport height).`;
    if (cls.match(/^vw-(\d+|auto)$/)) return `Độ rộng bằng ${RegExp.$1}% khung nhìn màn hình (Viewport width).`;
    if (cls.match(/^gap(-[a-z]+)?-(\d+)$/)) return `Tạo khoảng trống (gap) giữa các ô trong flex lưới: cỡ ${RegExp.$2}.`;
    if (cls.match(/^position-(relative|absolute|fixed|sticky)$/)) return `Thuộc tính đè vị trí: ${RegExp.$1}.`;
    if (cls.match(/^top-(\d+|50)$/)) return `Neo đỉnh phần tử cách ${RegExp.$1}% so với phần tử cha.`;
    if (cls.match(/^bottom-(\d+|50)$/)) return `Neo đáy phần tử cách ${RegExp.$1}% so với phần tử cha.`;
    if (cls.match(/^start-(\d+|50|100)$/)) return `Neo mạn trái phần tử ở tỉ lệ ${RegExp.$1}%.`;
    if (cls.match(/^end-(\d+|50|100)$/)) return `Neo mạn phải phần tử ở tỉ lệ ${RegExp.$1}%.`;
    if (cls.match(/^translate-middle(-[xy])?$/)) return `Dịch chuyển lại 50% bản thân phần tử để ghim center hoàn hảo trên trục ${RegExp.$1 ? RegExp.$1.replace('-','') : 'XY'}.`;
    if (cls === 'btn') return 'Cấu trúc khối cơ bản dành tạo hình cho Nút (Button).';
    if (cls.match(/^btn(-outline)?-(.*)$/)) return `Nút với tông màu ${RegExp.$2}${RegExp.$1 ? ' (chỉ viền, không đổ nền full)' : ''}.`;
    if (cls.match(/^alert(-.*)?$/)) return `Khối thông báo (Alert) ${RegExp.$1 ? `màu ${RegExp.$1.replace('-','')}` : ''}.`;
    if (cls === 'badge') return 'Nhãn dán (Badge) biểu thị tag nổi bật/thông báo nhỏ.';
    if (cls.match(/^modal(.*)$/)) return `Cấu trúc thuộc về Modal (cửa sổ Popup Dialog).`;
    if (cls.match(/^navbar(.*)$/)) return `Cấu hình thanh Menu Điều hướng (Navbar).`;
    if (cls.match(/^nav-(item|link)$/)) return RegExp.$1 === 'item' ? 'Phần tử list chứa liên kết Navbar.' : 'Liên kết dẫn text của thanh Navbar.';
    if (cls.match(/^dropdown(.*)$/)) return `Thành phần thuộc về danh sách thả xuống (Dropdown).`;
    if (cls.match(/^form-(control|label|select|text)$/)) return RegExp.$1 === 'control' ? 'Ô nhập liệu Text (Input, textarea).' : RegExp.$1 === 'select' ? 'Khung thả xuống danh sách tùy chọn.' : RegExp.$1 === 'label' ? 'Nhãn tiêu đề của ô nhập liệu.' : 'Chữ chú thích phụ bên dưới form.';
    if (cls === 'input-group') return 'Gom nhiều ô Nhập liệu dính liền vào nhau thành một khối.';
    if (cls.match(/^accordion(.*)$/)) return `Thành phần thanh xếp có thể mở ra/đóng lại (Accordion).`;
    if (cls.match(/^card(.*)$/)) return `Tạo khung khối thẻ thông tin (Card layout).`;
    if (cls.match(/^toast(.*)$/)) return `Pop-up thông báo nhanh thoắt ẩn thoắt hiện (Toast).`;
    if (cls === 'collapse') return 'Hiệu ứng nhét ẩn và bung mở nội dung (Collapse).';
    if (cls.match(/^page-(item|link)|pagination$/)) return `Định dạng các trang số thứ tự (Phân trang Pagination).`;
    if (cls === 'list-unstyled') return 'Khử bỏ dấu tròn liệt kê của thẻ <ul>/<li>.';
    if (cls === 'img-fluid') return 'Ảnh linh hoạt 100% độ rộng không tràn khung bố cục thiết bị.';
    if (cls === 'figure') return 'Biểu diễn cụm hình ảnh / minh họa.';
    if (cls === 'blockquote') return 'Khối trích dẫn châm ngôn.';
    if (cls.match(/^overflow-(auto|hidden)$/)) return RegExp.$1 === 'auto' ? 'Tự tạo thanh cuộn nếu nội dung tràn.' : 'Cắt bỏ và ẩn nội dung tràn khung.';
    if (cls === 'font-system') return 'Font chữ hệ thống tuỳ chỉnh cục bộ.';
    if (cls === 'small') return 'Tạo cỡ chữ nhỏ hơn tiêu chuẩn.';
    if (cls === 'float-start') return 'Đẩy nổi ép trượt về bên trái.';
    if (cls === 'order-summary-box') return 'Class custom hộp summary (không phải gốc Bootstrap).';
    
    return `Định dạng ${cls} từ cấu trúc Framework.`;
}

const content = fs.readFileSync('bootstrap.md', 'utf-8');
const lines = content.split('\n');

let newLines = [];
let i = 0;

while (i < lines.length) {
    const line = lines[i];
    
    // Find lines that contains class instances (e.g. `   `alert`, `alert-warning`, ...`)
    if (line.match(/^  (`[^`]+`.*)/)) {
        const classNamesStr = line.trim();
        const matches = [...classNamesStr.matchAll(/`([^`]+)`/g)];
        
        matches.forEach(m => {
            const clsName = m[1];
            const funcDesc = getSpecificFunction(clsName);
            newLines.push(`  - \`${clsName}\`: ${funcDesc}`);
        });
    } else {
        newLines.push(line);
    }
    i++;
}

fs.writeFileSync('bootstrap.md', newLines.join('\n'), 'utf-8');
console.log('Successfully updated bootstrap.md with specific functions per class.');
