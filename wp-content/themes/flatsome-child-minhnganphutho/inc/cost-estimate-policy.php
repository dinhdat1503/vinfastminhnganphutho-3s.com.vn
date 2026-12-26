<?php
defined('ABSPATH') || exit;

$today = gmdate('Y-m-d', time() + 7 * 3600);

// Xe mới đăng ký lần đầu, biểu phí đối chiếu ngày 23/11/2026.
return [
    'version' => '2026.01',
    // Nghị định 51/2025/NĐ-CP và 202/2026/NĐ-CP, áp dụng cho ô tô điện chạy pin.
    // Thông tư 155/2025/TT-BTC áp dụng bảng biển số này từ 01/01/2026.
    'registrationTax' => $today >= '2026-01-01' && $today <= '2030-12-31' ? 0 : null,
    'passenger' => [
        'plateMetro' => 14000000,
        'plateOther' => 140000,
        // 46.000 đồng lập hồ sơ miễn kiểm định lần đầu / TT 11/2024 + 90.000 đồng cấp giấy chứng nhận.
        'inspection' => 136000,
        // Phụ lục I Nghị định 90/2023/NĐ-CP, kỳ 12 tháng.
        'roadIndividual' => 1560000,
        'roadOrganization' => 2160000,
        // Phụ lục I Nghị định 67/2023/NĐ-CP. Phí TNDS cả năm, không kinh doanh vận tải, gồm VAT 10%.
        'insuranceUnderSix' => 480700,
        'insuranceSixToNine' => 873400,
    ],
    // EC Van, xe tải thùng kín hạng nhẹ. Phí theo cùng các văn bản trên.
    'lightVan' => [
        'plateMetro' => 350000,
        'plateOther' => 100000,
        'inspection' => 86000,
        'road' => 2160000,
        'insurance' => 938300,
    ],
];
