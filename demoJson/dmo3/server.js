const express = require('express');
const cors = require('cors');
const fs = require('fs');
const path = require('path');

const app = express();
const PORT = 3001; // Using 3001 to avoid conflict

app.use(cors());
app.use(express.static('public'));

app.get('/api/data', (req, res) => {
    // Read the static JSON file and serve it
    const jsonPath = path.join(__dirname, 'database.json');
    fs.readFile(jsonPath, 'utf8', (err, data) => {
        if (err) {
            return res.status(500).json({ error: "Lỗi đọc file JSON" });
        }
        res.setHeader('Content-Type', 'application/json');
        res.send(data);
    });
});

const server = app.listen(PORT, () => {
    console.log('====================================');
    console.log(`🚀 Server dmo3 đang chạy ổn định!`);
    console.log(`👉 Hãy truy cập: http://localhost:${PORT}`);
    console.log('Nhấn Ctrl + C để tắt máy chủ.');
    console.log('====================================');
});

server.on('error', (err) => {
    if (err.code === 'EADDRINUSE') {
        console.error(`🚨 Lỗi: Cổng ${PORT} đang bị chiếm dụng bởi một phần mềm khác!`);
    } else {
        console.error('🚨 Lỗi khởi động máy chủ:', err);
    }
});

// Giữ cho process node không bị thoát đột ngột (phòng trường hợp lỗi hệ điều hành)
process.on('uncaughtException', function (err) {
    console.error('Lỗi không xác định:', err);
});
