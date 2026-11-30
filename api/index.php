<?php

// Đảm bảo thư mục biên dịch Blade view trong /tmp tồn tại trên Vercel Serverless
if (!is_dir('/tmp/views')) {
    @mkdir('/tmp/views', 0755, true);
}

require __DIR__ . '/../public/index.php';
