const express = require('express');
const cors = require('cors');
const fs = require('fs');
const path = require('path');

const app = express();
const PORT = 3000;

app.use(cors());
app.use(express.static('public'));
app.use(express.json());

const dataDir = path.join(__dirname, 'dữ liệu');

// Ensure the data directory exists
if (!fs.existsSync(dataDir)) {
    fs.mkdirSync(dataDir);
}

app.post('/api/save', (req, res) => {
    const data = req.body;
    
    if (!data.name) {
        return res.status(400).json({ success: false, message: 'Vui lòng nhập tên của bạn.' });
    }
    
    // Sanitize user name to make it a safe filename
    const safeName = data.name.replace(/[^a-zA-Z0-9_\u00A0-\u024F\u1E00-\u1EFF ]/g, '').trim(); 
    
    if (!safeName) {
        return res.status(400).json({ success: false, message: 'Tên chứa ký tự không hợp lệ.' });
    }
    
    const filePath = path.join(dataDir, `${safeName}.json`);
    
    // Save as JSON
    fs.writeFile(filePath, JSON.stringify(data, null, 4), 'utf8', (err) => {
        if (err) {
            console.error('Lỗi khi ghi file:', err);
            return res.status(500).json({ success: false, message: 'Đã có lỗi xảy ra từ máy chủ.' });
        }
        
        console.log(`Đã lưu file: ${filePath}`);
        res.json({ success: true, message: `Dữ liệu đã được lưu trữ thành công trên Server (dữ liệu/${safeName}.json).` });
    });
});

app.listen(PORT, () => {
    console.log(`Server đang chạy: http://localhost:${PORT}`);
    console.log(`Hãy mở trình duyệt và truy cập: http://localhost:${PORT}`);
});
