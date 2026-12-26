<?php
/**
 * VinFast Product Catalogue Data & Pricing Registry
 * Source of Truth: docs/pricing/CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)
 * File: inc/car-product/car-catalogue-data.php
 */

defined('ABSPATH') || exit;
defined('OBJECT') || define('OBJECT', 'OBJECT');
require_once __DIR__ . '/vf7-shared-specs.php';

/**
 * Danh mục chuẩn 15 sản phẩm xe VinFast Minh Ngân Phú Thọ 3S
 * Đối chiếu 23 bản ghi giá từ chính sách bán hàng tháng 10/2026
 */
function vf_get_all_car_catalogue() {
    $theme_uri = get_stylesheet_directory_uri();
    $cars_uri  = $theme_uri . '/assets/images/vinfast-cars/';

    return [
        'vinfast-vf-7' => vf_with_vf7_shared_specs([
            'id'           => 'vinfast-vf-7',
            'legacy_key'   => 'vf7',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 7',
            'brochure_url' => 'https://static-cms-prod.vinfastauto.com/brochure/11112026/11112026-Brochure-VF-7.pdf',
            'headline'     => 'VinFast VF 7 — Tiên Phong Phong Cách C-SUV Thể Thao',
            'tagline'      => 'Bứt Phá Giới Hạn — Phong Cách Thời Thượng',
            'segment'      => 'C-SUV Thể Thao Cao Cấp',
            'badge'        => 'TIÊU ĐIỂM SHOWROOM',
            'badge_bg'     => '#2563EB',
            'image'        => $cars_uri . 'vf7/vf7-white-brahminy.jpg',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Thiết kế phi đối xứng đột phá lấy cảm hứng từ công nghệ vũ trụ do Torino Design chắp bút. Sở hữu công suất vượt trội lên đến 349 mã lực, dẫn động 2 cầu toàn thời gian AWD và hệ thống an toàn thông minh ADAS cấp độ 2 tiên tiến.',
            'specs_summary'=> [
                'acceleration' => '5.8 giây (0-100km/h)',
                'drive'        => 'AWD / FWD',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'eco',
                    'name'                   => 'VF 7 Eco',
                    'msrp'                   => 740000000,
                    'battery_included_price' => 840000000,
                    'price_with_battery'     => 840000000,
                    'npp_regular_internal'   => 673400000,
                    'npp_caqd_internal'      => 673400000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '5 Chỗ',
                        'dimensions'   => '4.545 x 1.890 x 1.635 mm',
                        'wheelbase'    => '2.840 mm',
                        'battery'      => '59.6 kWh',
                        'range'        => '450 km (WLTP)',
                        'power'        => '174 hp / 130 kW',
                        'torque'       => '250 Nm',
                        'drive'        => 'Cầu trước (FWD)',
                        'charging'     => '~24 phút (10-70% DC)',
                        'wheels'       => 'Hợp kim nhôm 19 inch',
                    ],
                ],
                [
                    'variant_id'             => 'eco_hud',
                    'name'                   => 'VF 7 Eco có HUD',
                    'msrp'                   => 750000000,
                    'battery_included_price' => 850000000,
                    'price_with_battery'     => 850000000,
                    'npp_regular_internal'   => 682500000,
                    'npp_caqd_internal'      => 682500000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '5 Chỗ',
                        'dimensions'   => '4.545 x 1.890 x 1.635 mm',
                        'wheelbase'    => '2.840 mm',
                        'battery'      => '59.6 kWh',
                        'range'        => '450 km (WLTP)',
                        'power'        => '174 hp / 130 kW',
                        'torque'       => '250 Nm',
                        'drive'        => 'Cầu trước (FWD)',
                        'charging'     => '~24 phút (10-70% DC)',
                        'wheels'       => 'Hợp kim nhôm 19 inch (kèm kính HUD)',
                    ],
                ],
                [
                    'variant_id'             => 'plus_1cau',
                    'name'                   => 'VF 7 Plus trần thép 1 cầu',
                    'msrp'                   => 830000000,
                    'battery_included_price' => 999000000,
                    'price_with_battery'     => 999000000,
                    'npp_regular_internal'   => 755300000,
                    'npp_caqd_internal'      => 755300000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '5 Chỗ',
                        'dimensions'   => '4.545 x 1.890 x 1.635 mm',
                        'wheelbase'    => '2.840 mm',
                        'battery'      => '75.3 kWh',
                        'range'        => '450 km (WLTP)',
                        'power'        => '201 hp / 150 kW',
                        'torque'       => '310 Nm',
                        'drive'        => 'Cầu trước (FWD)',
                        'charging'     => '~24 phút (10-70% DC)',
                        'wheels'       => 'Hợp kim nhôm 20 inch',
                    ],
                ],
                [
                    'variant_id'             => 'plus_2cau',
                    'name'                   => 'VF 7 Plus trần thép 2 cầu',
                    'msrp'                   => 920000000,
                    'battery_included_price' => 1199000000,
                    'price_with_battery'     => 1199000000,
                    'npp_regular_internal'   => 837200000,
                    'npp_caqd_internal'      => 837200000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '5 Chỗ',
                        'dimensions'   => '4.545 x 1.890 x 1.635 mm',
                        'wheelbase'    => '2.840 mm',
                        'battery'      => '75.3 kWh',
                        'range'        => '431 km (WLTP)',
                        'power'        => '349 hp / 260 kW',
                        'torque'       => '500 Nm',
                        'drive'        => 'Toàn thời gian (AWD 2 cầu)',
                        'charging'     => '~24 phút (10-70% DC)',
                        'wheels'       => 'Hợp kim thể thao 20 inch cao cấp',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng Brahminy White', 'hex' => '#FFFFFF', 'border' => '#CBD5E1', 'image' => $cars_uri . 'vf7/vf7_color_white.webp', 'available' => true],
                ['name' => 'Bạc DeSat Silver', 'hex' => '#94A3B8', 'border' => '#64748B', 'image' => $cars_uri . 'vf7/vf7_color_silver.webp', 'available' => true],
                ['name' => 'Đỏ Crimson Red', 'hex' => '#8B0000', 'border' => '#B91C1C', 'image' => $cars_uri . 'vf7/vf7_color_red.webp', 'available' => true],
                ['name' => 'Xanh Deep Ocean', 'hex' => '#1E3A8A', 'border' => '#1E40AF', 'image' => $cars_uri . 'vf7/vf7-blue-vinfast.jpg', 'available' => true],
                ['name' => 'Đen Jet Black', 'hex' => '#0F172A', 'border' => '#0F172A', 'image' => $cars_uri . 'vf7/vf7_color_black.webp', 'available' => true],
            ],
            'features'     => [
                'exterior' => [
                    'title' => 'Ngoại thất ấn tượng',
                    'items' => [
                        'Dải đèn LED cánh chim đặc trưng thương hiệu VinFast phía trước và sau',
                        'Đèn pha LED Matrix thông minh tự động bật/tắt và điều chỉnh góc chiếu',
                        'Mâm hợp kim thể thao khí động học (Bản Plus 20 inch, bản Eco 19 inch)',
                        'Tay nắm cửa ẩn hiện đại phong cách tương lai, tự động bật ra khi đến gần',
                        'Kính cách âm 2 lớp cao cấp hạn chế tiếng ồn từ môi trường',
                    ],
                ],
                'interior' => [
                    'title' => 'Khoang lái công nghệ',
                    'items' => [
                        'Màn hình cảm ứng giải trí trung tâm 12.9 inch sắc nét nghiêng về phía người lái',
                        'Màn hình hiển thị trên kính lái HUD (Trang bị trên bản Eco có HUD và các bản Plus)',
                        'Ghế ngồi bọc da cao cấp chỉnh điện 8 hướng tích hợp sưởi và thông gió',
                        'Hệ thống điều hòa tự động 2 vùng độc lập kèm màng lọc không khí tiêu chuẩn PM2.5',
                        'Cần số dạng phím bấm Piano tối giản tinh tế trên táp-lô',
                    ],
                ],
                'safety'   => [
                    'title' => 'An toàn & Trợ lái ADAS',
                    'items' => [
                        'Hệ thống trợ lái nâng cao ADAS cấp độ 2 tiên tiến (Trang bị trên các bản Plus)',
                        'Hỗ trợ di chuyển khi ùn tắc giao thông (Traffic Jam Assist)',
                        'Hỗ trợ lái trên đường cao tốc và kiểm soát hành trình thích ứng ACC',
                        'Cảnh báo chệch làn và hỗ trợ giữ làn đường khẩn cấp',
                        'Hệ thống phanh tự động khẩn cấp phía trước (AEB)',
                        'Hệ thống camera 360 độ độ nét cao toàn cảnh 3D',
                        '8 túi khí bảo vệ toàn diện hành khách trong mọi tình huống',
                    ],
                ],
                'tech'     => [
                    'title' => 'Công nghệ thông minh VF Connect',
                    'items' => [
                        'Trợ lý ảo tiếng Việt ViVi điều khiển giọng nói tự nhiên nhận diện đa vùng miền',
                        'Cập nhật phần mềm từ xa qua mạng không dây FOTA',
                        'Ứng dụng VinFast kết nối và điều khiển xe từ xa trên smartphone',
                        'Dịch vụ thông minh: định vị trạm sạc gần nhất, dẫn đường tối ưu dung lượng pin',
                    ],
                ],
                'battery'  => [
                    'title' => 'Pin & Mạng lưới trạm sạc',
                    'items' => [
                        'Công nghệ pin đạt chuẩn an toàn chống nước và bụi bẩn IP67',
                        'Khả năng sạc siêu nhanh DC từ 10% lên 70% chỉ trong khoảng 24 phút',
                        'Kết nối mạng lưới hơn 150.000 cổng sạc V-GREEN phủ rộng khắp 63 tỉnh thành',
                        'Bảo hành chính hãng 10 năm hoặc 200.000 km cho xe và pin',
                    ],
                ],
            ],
        ]),

        'vinfast-vf-3' => [
            'id'           => 'vinfast-vf-3',
            'legacy_key'   => 'vf3',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 3',
            'brochure_url' => 'https://static-cms-prod.vinfastauto.com/statics/shared/16062026-Brochure-VF-3.pdf',
            'headline'     => 'VinFast VF 3 — Mẫu Xe Điện Mini SUV Quốc Dân',
            'tagline'      => 'Nhỏ Gọn Cá Tính — Tự Do Di Chuyển',
            'segment'      => 'Mini SUV Đô Thị',
            'badge'        => 'BÁN CHẠY NHẤT',
            'badge_bg'     => '#DC2626',
            'image'        => $cars_uri . 'official_vf3.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Mẫu xe mini SUV thuần điện 4 chỗ ngồi tạo nên cơn sốt thị trường với thiết kế vuông vức cá tính, khoảng sáng gầm xe ấn tượng 191 mm và tầm vận hành linh hoạt 210 km.',
            'specs_summary'=> [
                'range'        => '210 km (NEDC)',
                'seats'        => '4 Chỗ',
                'power'        => '43 hp / 32 kW',
                'charging'     => '~36 phút (10-70%)',
                'acceleration' => '19.3s (0-100km/h)',
                'drive'        => 'Cầu sau (RWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'eco',
                    'name'                   => 'VF 3 Eco',
                    'msrp'                   => 285000000,
                    'npp_regular_internal'   => 276450000,
                    'npp_caqd_internal'      => 267900000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '4 Chỗ',
                        'dimensions'   => '3.190 x 1.679 x 1.622 mm',
                        'wheelbase'    => '2.075 mm',
                        'battery'      => '18.64 kWh',
                        'range'        => '210 km',
                        'power'        => '43 hp',
                        'torque'       => '110 Nm',
                        'drive'        => 'Cầu sau (RWD)',
                        'charging'     => '~36 phút (10-70% DC)',
                        'wheels'       => '16 inch',
                    ],
                ],
                [
                    'variant_id'             => 'plus',
                    'name'                   => 'VF 3 Plus',
                    'msrp'                   => 296000000,
                    'npp_regular_internal'   => 287120000,
                    'npp_caqd_internal'      => 278240000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '4 Chỗ',
                        'dimensions'   => '3.190 x 1.679 x 1.622 mm',
                        'wheelbase'    => '2.075 mm',
                        'battery'      => '18.64 kWh',
                        'range'        => '210 km',
                        'power'        => '43 hp',
                        'torque'       => '110 Nm',
                        'drive'        => 'Cầu sau (RWD)',
                        'charging'     => '~36 phút (10-70% DC)',
                        'wheels'       => 'Mâm thể thao 16 inch hoàn thiện bóng',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Vàng (Solar Yellow)', 'hex' => '#EAB308', 'border' => '#CA8A04'],
                ['name' => 'Trắng (Zenith White)', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Xanh (Aquamarine)', 'hex' => '#06B6D4', 'border' => '#0891B2'],
                ['name' => 'Đỏ (Crimson Red)', 'hex' => '#DC2626', 'border' => '#B91C1C'],
            ],
            'features'     => [
                'exterior' => [
                    'title' => 'Thiết kế SUV Mini',
                    'items' => [
                        'Khoảng sáng gầm xe cao 191 mm dễ dàng vượt chướng ngại vật đô thị',
                        'Đèn định vị cánh chim VinFast đặc trưng nhận diện từ xa',
                        'Kích thước nhỏ gọn luồn lách linh hoạt trên mọi cung đường hẹp',
                    ],
                ],
                'interior' => [
                    'title' => 'Không gian 4 chỗ',
                    'items' => [
                        'Khoang lái 4 chỗ ngồi rộng rãi bất ngờ trong kích thước 3.19m',
                        'Màn hình cảm ứng 10 inch giải trí đa phương tiện',
                        'Hàng ghế sau có thể gập phẳng mở rộng thể tích khoang chứa tới 550 lít',
                    ],
                ],
                'safety'   => [
                    'title' => 'An toàn chuẩn mực',
                    'items' => [
                        'Khung gầm chắc chắn tiêu chuẩn thép gia cường',
                        'Hệ thống phanh chống bó cứng ABS, phân bổ lực phanh điện tử EBD',
                        'Túi khí an toàn phía người lái và cảnh báo thắt dây an toàn',
                    ],
                ],
            ],
        ],

        'vinfast-vf-5' => [
            'id'           => 'vinfast-vf-5',
            'legacy_key'   => 'vf5',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 5 Plus',
            'headline'     => 'VinFast VF 5 Plus — A-SUV Năng Động Đa Dụng',
            'tagline'      => 'Lựa Chọn Lý Tưởng Cho Gia Đình Trẻ',
            'segment'      => 'A-SUV Đa Dụng',
            'badge'        => 'PHỔ THÔNG ĐA NĂNG',
            'badge_bg'     => '#059669',
            'image'        => $cars_uri . 'official_vf5.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Mẫu SUV hạng A bán chạy hàng đầu với thiết kế thời trang hiện đại, không gian 5 chỗ ngồi rộng rãi và chi phí vận hành siêu tiết kiệm chỉ bằng 1/3 xe xăng cùng phân khúc.',
            'specs_summary'=> [
                'range'        => '326 km (NEDC)',
                'seats'        => '5 Chỗ',
                'power'        => '134 hp / 100 kW',
                'charging'     => '~30 phút (10-70%)',
                'acceleration' => '10.9s (0-100km/h)',
                'drive'        => 'Cầu trước (FWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'plus',
                    'name'                   => 'VF 5 Plus',
                    'msrp'                   => 496000000,
                    'npp_regular_internal'   => 451360000,
                    'npp_caqd_internal'      => 451360000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'        => '5 Chỗ',
                        'dimensions'   => '3.967 x 1.723 x 1.578 mm',
                        'wheelbase'    => '2.514 mm',
                        'battery'      => '37.23 kWh',
                        'range'        => '326 km',
                        'power'        => '134 hp / 100 kW',
                        'torque'       => '135 Nm',
                        'drive'        => 'Cầu trước (FWD)',
                        'charging'     => '~30 phút (10-70% DC)',
                        'wheels'       => 'Hợp kim nhôm 17 inch',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng (Brahminy White)', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Đỏ (Crimson Red)', 'hex' => '#DC2626', 'border' => '#B91C1C'],
                ['name' => 'Xanh (VinFast Blue)', 'hex' => '#1D4ED8', 'border' => '#1D4ED8'],
                ['name' => 'Bạc (Desat Silver)', 'hex' => '#94A3B8', 'border' => '#94A3B8'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Ngoại thất', 'items' => ['Đèn chiếu sáng Halogen Projector', 'Dải đèn LED nhận diện thương hiệu', 'Mâm 17 inch thể thao']],
                'interior' => ['title' => 'Nội thất', 'items' => ['Màn hình giải trí 8 inch', 'Bảng đồng hồ kỹ thuật số 7 inch', '5 chỗ ngồi êm ái']],
                'safety'   => ['title' => 'An toàn', 'items' => ['Hệ thống 6 túi khí', 'Cảnh báo điểm mù', 'Cảnh báo phương tiện cắt ngang phía sau']],
            ],
        ],

        'vinfast-vf-6' => [
            'id'           => 'vinfast-vf-6',
            'legacy_key'   => 'vf6',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 6',
            'headline'     => 'VinFast VF 6 — Tuyệt Tác B-SUV Tinh Tế',
            'tagline'      => 'Đẳng Cấp Thẩm Mỹ Tinh Tế',
            'segment'      => 'B-SUV Thời Thượng',
            'badge'        => '',
            'badge_bg'     => '',
            'image'        => $cars_uri . 'official_vf6.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Được chấp bút bởi studio thiết kế danh tiếng thế giới Torino Design, VinFast VF 6 là sự kết hợp hoàn mỹ giữa những đường nét thanh lịch và công nghệ thông minh vượt cấp.',
            'specs_summary'=> [
                'range'        => '381 - 399 km',
                'seats'        => '5 Chỗ',
                'power'        => '201 hp / 150 kW',
                'charging'     => '~25 phút (10-70%)',
                'acceleration' => '8.9s (0-100km/h)',
                'drive'        => 'Cầu trước (FWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'eco',
                    'name'                   => 'VF 6 Eco',
                    'msrp'                   => 646000000,
                    'npp_regular_internal'   => 587860000,
                    'npp_caqd_internal'      => 587860000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '4.238 x 1.820 x 1.594 mm',
                        'wheelbase'  => '2.730 mm',
                        'battery'    => '59.6 kWh',
                        'range'      => '399 km',
                        'power'      => '174 hp',
                        'torque'     => '250 Nm',
                        'drive'      => 'Cầu trước (FWD)',
                        'charging'   => '~25 phút (10-70% DC)',
                        'wheels'     => '17 inch',
                    ],
                ],
                [
                    'variant_id'             => 'plus',
                    'name'                   => 'VF 6 Plus',
                    'msrp'                   => 699000000,
                    'npp_regular_internal'   => 636090000,
                    'npp_caqd_internal'      => 636090000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '4.238 x 1.820 x 1.594 mm',
                        'wheelbase'  => '2.730 mm',
                        'battery'    => '59.6 kWh',
                        'range'      => '381 km',
                        'power'      => '201 hp',
                        'torque'     => '310 Nm',
                        'drive'      => 'Cầu trước (FWD)',
                        'charging'   => '~25 phút (10-70% DC)',
                        'wheels'     => '19 inch hợp kim phay bóng',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng (Brahminy White)', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Đỏ (Crimson Red)', 'hex' => '#DC2626', 'border' => '#B91C1C'],
                ['name' => 'Xanh lá (Deep Ocean)', 'hex' => '#065F46', 'border' => '#047857'],
                ['name' => 'Xám (Neptune Grey)', 'hex' => '#4B5563', 'border' => '#4B5563'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Ngoại thất', 'items' => ['Đèn pha LED sắc sảo', 'Mâm 19 inch đa chấu', 'Đường viền mạ chrome tinh xảo']],
                'interior' => ['title' => 'Nội thất', 'items' => ['Màn hình trung tâm 12.9 inch', 'Ghế da công thái học', 'Cửa sổ trời toàn cảnh']],
                'safety'   => ['title' => 'An toàn & ADAS', 'items' => ['Trợ lái trên đường cao tốc', 'Hỗ trợ giữ làn đường', '8 túi khí']],
            ],
        ],

        'vinfast-vf-8' => [
            'id'           => 'vinfast-vf-8',
            'legacy_key'   => 'vf8',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 8',
            'headline'     => 'VinFast VF 8 — D-SUV Đẳng Cấp Toàn Cầu',
            'tagline'      => 'Tiên Phong Đẳng Cấp — Sang Trọng Quốc Tế',
            'segment'      => 'D-SUV Sang Trọng',
            'badge'        => 'QUỐC TẾ',
            'badge_bg'     => '#1E3A8A',
            'image'        => $cars_uri . 'official_vf8.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Mẫu SUV điện cỡ trung cao cấp đạt chứng nhận an toàn 5 sao NHTSA và Euro NCAP. Sở hữu công suất mạnh mẽ tới 402 mã lực, hệ thống dẫn động 2 cầu AWD và trợ lý ảo ViVi tiếng Việt thông minh.',
            'specs_summary'=> [
                'range'        => '457 - 471 km',
                'seats'        => '5 Chỗ',
                'power'        => '402 hp / 300 kW',
                'charging'     => '~24 phút (10-70%)',
                'acceleration' => '5.5s (0-100km/h)',
                'drive'        => 'Toàn thời gian (AWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'eco',
                    'name'                   => 'VF 8 Eco',
                    'msrp'                   => 898000000,
                    'npp_regular_internal'   => 817180000,
                    'npp_caqd_internal'      => 817180000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '4.750 x 1.934 x 1.667 mm',
                        'wheelbase'  => '2.950 mm',
                        'battery'    => '87.7 kWh',
                        'range'      => '471 km (WLTP)',
                        'power'      => '349 hp',
                        'torque'     => '500 Nm',
                        'drive'      => 'Toàn thời gian (AWD)',
                        'charging'   => '~24 phút (10-70% DC)',
                        'wheels'     => '19 inch',
                    ],
                ],
                [
                    'variant_id'             => 'plus',
                    'name'                   => 'VF 8 Plus',
                    'msrp'                   => 1079000000,
                    'npp_regular_internal'   => 981890000,
                    'npp_caqd_internal'      => 981890000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '4.750 x 1.934 x 1.667 mm',
                        'wheelbase'  => '2.950 mm',
                        'battery'    => '87.7 kWh',
                        'range'      => '457 km (WLTP)',
                        'power'      => '402 hp',
                        'torque'     => '620 Nm',
                        'drive'      => 'Toàn thời gian (AWD)',
                        'charging'   => '~24 phút (10-70% DC)',
                        'wheels'     => '20 inch hợp kim thể thao cao cấp',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng (Brahminy White)', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Đỏ (Crimson Red)', 'hex' => '#DC2626', 'border' => '#B91C1C'],
                ['name' => 'Xanh (VinFast Blue)', 'hex' => '#1D4ED8', 'border' => '#1D4ED8'],
                ['name' => 'Xám (Neptune Grey)', 'hex' => '#4B5563', 'border' => '#4B5563'],
                ['name' => 'Đen (Jet Black)', 'hex' => '#111827', 'border' => '#111827'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Ngoại thất', 'items' => ['Đèn pha LED tự động thông minh', 'Cửa sổ trời toàn cảnh panorama', 'Cốp sau đóng mở điện rảnh tay']],
                'interior' => ['title' => 'Nội thất', 'items' => ['Màn hình 15.6 inch độ nét cao', 'Ghế da chỉnh điện 12 hướng có sưởi và thông gió', 'Đèn nội thất đa sắc ambient light']],
                'safety'   => ['title' => 'An toàn chuẩn 5 sao', 'items' => ['Hệ thống ADAS cấp độ 2 toàn diện', 'Hỗ trợ chuyển làn tự động', '11 túi khí bảo vệ toàn thân']],
            ],
        ],

        'vinfast-vf-8-all-new' => [
            'id'           => 'vinfast-vf-8-all-new',
            'legacy_key'   => 'vf8_allnew',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 8 The All New',
            'headline'     => 'VinFast VF 8 The All New — Bước Chuyển Mình Vượt Bậc',
            'tagline'      => 'Nâng Tầm Đẳng Cấp Doanh Nhân',
            'segment'      => 'D-SUV Đẳng Cấp Toàn Cầu',
            'badge'        => 'PHIÊN BẢN MỚI NHẤT',
            'badge_bg'     => '#B45309',
            'image'        => $cars_uri . 'official_vf8_allnew.png',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Phiên bản cải tiến toàn diện của dòng D-SUV huyền thoại, tối ưu hiệu suất khí động học, nâng cấp hệ thống treo thích ứng và hoàn thiện nội thất thủ công cao cấp.',
            'specs_summary'=> [
                'range'        => '471 km',
                'seats'        => '5 Chỗ',
                'power'        => '349 hp',
                'charging'     => '~24 phút (10-70%)',
                'acceleration' => '5.9s (0-100km/h)',
                'drive'        => 'Toàn thời gian (AWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'all_new',
                    'name'                   => 'VF 8 The All New',
                    'msrp'                   => 899000000,
                    'npp_regular_internal'   => 854050000,
                    'npp_caqd_internal'      => 836070000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '4.750 x 1.934 x 1.667 mm',
                        'wheelbase'  => '2.950 mm',
                        'battery'    => '87.7 kWh',
                        'range'      => '471 km',
                        'power'      => '349 hp',
                        'torque'     => '500 Nm',
                        'drive'      => 'Toàn thời gian (AWD)',
                        'charging'   => '~24 phút (10-70% DC)',
                        'wheels'     => 'Hợp kim nhôm 20 inch The All New',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng ngọc trai', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Đen quyền lực', 'hex' => '#111827', 'border' => '#111827'],
                ['name' => 'Xám phi thuyền', 'hex' => '#4B5563', 'border' => '#4B5563'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Thiết kế mới', 'items' => ['Cản trước tái thiết kế tối ưu cản gió', 'Mâm đúc thể thao hoàn thiện 2 tông màu']],
                'interior' => ['title' => 'Nội thất sang trọng', 'items' => ['Chất liệu da Nappa sinh thái', 'Hệ thống âm thanh vòm 10 loa công suất lớn']],
                'safety'   => ['title' => 'Trợ lái tự động', 'items' => ['ADAS thế hệ mới nhất', 'Cảnh báo và phanh chủ động đa hướng']],
            ],
        ],

        'vinfast-vf-9' => [
            'id'           => 'vinfast-vf-9',
            'legacy_key'   => 'vf9',
            'fee_group'    => 'six_to_nine',
            'name'         => 'VinFast VF 9',
            'headline'     => 'VinFast VF 9 — Đỉnh Cao E-SUV Flagship',
            'tagline'      => 'Biểu Tượng Vị Thế — Xứng Tầm Thượng Lưu',
            'segment'      => 'E-SUV Flagship Đẳng Cấp',
            'badge'        => 'FLAGSHIP DẪN ĐẦU',
            'badge_bg'     => '#111827',
            'image'        => $cars_uri . 'official_vf9.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Chiếc SUV điện full-size cỡ lớn đẳng cấp dẫn đầu của VinFast. Trang bị tùy chọn hàng ghế cơ trưởng Captain Seat massage đa điểm, màn hình trung tâm 15.6 inch và tầm di chuyển ấn tượng trên 600 km.',
            'specs_summary'=> [
                'range'        => '602 - 626 km',
                'seats'        => '6 - 7 Chỗ',
                'power'        => '402 hp / 300 kW',
                'charging'     => '~26 phút (10-70%)',
                'acceleration' => '6.5s (0-100km/h)',
                'drive'        => 'Toàn thời gian (AWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'eco',
                    'name'                   => 'VF 9 Eco',
                    'msrp'                   => 1348000000,
                    'npp_regular_internal'   => 1280600000,
                    'npp_caqd_internal'      => 1253640000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '7 Chỗ',
                        'dimensions' => '5.118 x 2.254 x 1.696 mm',
                        'wheelbase'  => '3.150 mm',
                        'battery'    => '123 kWh',
                        'range'      => '626 km (WLTP)',
                        'power'      => '402 hp',
                        'torque'     => '620 Nm',
                        'drive'      => 'Toàn thời gian (AWD)',
                        'charging'   => '~26 phút (10-70% DC)',
                        'wheels'     => '20 inch',
                    ],
                ],
                [
                    'variant_id'             => 'plus',
                    'name'                   => 'VF 9 Plus',
                    'msrp'                   => 1529000000,
                    'npp_regular_internal'   => 1452550000,
                    'npp_caqd_internal'      => 1421970000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '6 Chỗ (Ghế Cơ Trưởng VIP)',
                        'dimensions' => '5.118 x 2.254 x 1.696 mm',
                        'wheelbase'  => '3.150 mm',
                        'battery'    => '123 kWh',
                        'range'      => '602 km (WLTP)',
                        'power'      => '402 hp',
                        'torque'     => '620 Nm',
                        'drive'      => 'Toàn thời gian (AWD)',
                        'charging'   => '~26 phút (10-70% DC)',
                        'wheels'     => '21 inch cao cấp hoàn thiện thể thao',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng (Brahminy White)', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Đen (Jet Black)', 'hex' => '#111827', 'border' => '#111827'],
                ['name' => 'Xanh (VinFast Blue)', 'hex' => '#1D4ED8', 'border' => '#1D4ED8'],
                ['name' => 'Xám (Neptune Grey)', 'hex' => '#4B5563', 'border' => '#4B5563'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Đẳng cấp Flagship', 'items' => ['Kích thước bề thế trên 5.1m', 'Đèn LED Matrix thế hệ mới', 'Cửa hít tự động 4 cánh']],
                'interior' => ['title' => 'Ghế cơ trưởng VIP', 'items' => ['Hàng ghế thứ 2 thương gia chỉnh điện 8 hướng có sưởi, làm mát và massage', 'Màn hình hiển thị riêng cho hàng ghế sau', 'Cửa sổ trời toàn cảnh 2 vùng']],
                'safety'   => ['title' => 'Bảo vệ toàn diện', 'items' => ['Hệ thống 11 túi khí quanh khoang xe', 'Hệ thống an toàn chủ động ADAS toàn diện', 'Giám sát áp suất lốp trực tiếp']],
            ],
        ],

        'vinfast-vf-2' => [
            'id'           => 'vinfast-vf-2',
            'legacy_key'   => 'vf2',
            'fee_group'    => 'under_six',
            'name'         => 'VinFast VF 2',
            'headline'     => 'VinFast VF 2 — Xe Điện Đô Thị Tiện Lợi',
            'tagline'      => 'Dễ Dàng Sở Hữu — Tiết Kiệm Tối Đa',
            'segment'      => 'Mini EV Đô Thị',
            'badge'        => 'KINH TẾ',
            'badge_bg'     => '#0284C7',
            'image'        => $cars_uri . 'official_vf2.png',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Giải pháp phương tiện di chuyển xanh nhỏ gọn hoàn hảo cho đô thị đông đúc, mức giá tiếp cận dễ dàng nhất trong dải sản phẩm ô tô điện VinFast.',
            'specs_summary'=> [
                'range'        => '180 - 200 km',
                'seats'        => '4 Chỗ',
                'power'        => '35 hp',
                'charging'     => '~30 phút',
                'acceleration' => 'Đô thị',
                'drive'        => 'Cầu sau (RWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'default',
                    'name'                   => 'VF 2 Mặc định',
                    'msrp'                   => 188000000,
                    'npp_regular_internal'   => 182360000,
                    'npp_caqd_internal'      => 176720000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '4 Chỗ',
                        'dimensions' => '3.110 x 1.500 x 1.580 mm',
                        'wheelbase'  => '2.000 mm',
                        'battery'    => '15 kWh',
                        'range'      => '180 km',
                        'power'      => '35 hp',
                        'torque'     => '85 Nm',
                        'drive'      => 'Cầu sau (RWD)',
                        'charging'   => '~30 phút (10-70% DC)',
                        'wheels'     => '14 inch',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Xanh Pastel', 'hex' => '#38BDF8', 'border' => '#0284C7'],
                ['name' => 'Vàng', 'hex' => '#FBBF24', 'border' => '#D97706'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Thiết kế', 'items' => ['Kích thước nhỏ gọn dễ quay đầu', 'Gầm xe thoáng']],
                'interior' => ['title' => 'Tiện ích', 'items' => ['Bảng đồng hồ hiển thị LCD', 'Điều hòa 2 chiều làm lạnh nhanh']],
                'safety'   => ['title' => 'An toàn', 'items' => ['Phanh đĩa trước, hệ thống chống bó cứng ABS']],
            ],
        ],

        'vinfast-vf-mpv-7' => [
            'id'           => 'vinfast-vf-mpv-7',
            'legacy_key'   => 'mpv7',
            'fee_group'    => 'six_to_nine',
            'name'         => 'VinFast VF MPV 7',
            'headline'     => 'VinFast VF MPV 7 — Xe Điện Gia Đình Đa Dụng 7 Chỗ',
            'tagline'      => 'Rộng Rãi Êm Ái — Trọn Vẹn Hành Trình Gia Đình',
            'segment'      => 'MPV Điện Đa Dụng',
            'badge'        => 'GIA ĐÌNH & DỊCH VỤ',
            'badge_bg'     => '#4F46E5',
            'image'        => $cars_uri . 'official_mpv7.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Mẫu MPV điện 7 chỗ đích thực đáp ứng hoàn hảo cả nhu cầu gia đình đông thành viên lẫn kinh doanh vận tải hành khách cao cấp với không gian rộng mở và chi phí tối ưu.',
            'specs_summary'=> [
                'range'        => '420 km',
                'seats'        => '7 Chỗ',
                'power'        => '201 hp / 150 kW',
                'charging'     => '~30 phút',
                'acceleration' => '9.5s',
                'drive'        => 'Cầu trước (FWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'default',
                    'name'                   => 'VF MPV 7 Mặc định',
                    'msrp'                   => 750000000,
                    'npp_regular_internal'   => 682500000,
                    'npp_caqd_internal'      => 682500000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '7 Chỗ rộng rãi',
                        'dimensions' => '4.720 x 1.880 x 1.700 mm',
                        'wheelbase'  => '2.890 mm',
                        'battery'    => '68 kWh',
                        'range'      => '420 km',
                        'power'      => '201 hp',
                        'torque'     => '310 Nm',
                        'drive'      => 'Cầu trước (FWD)',
                        'charging'   => '~30 phút (10-70% DC)',
                        'wheels'     => '18 inch',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Xám bạc', 'hex' => '#94A3B8', 'border' => '#64748B'],
                ['name' => 'Đen', 'hex' => '#111827', 'border' => '#111827'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Ngoại thất MPV', 'items' => ['Cửa lùi trượt điện tiện nghi', 'Kính xe tối màu bảo vệ riêng tư']],
                'interior' => ['title' => 'Không gian 7 chỗ', 'items' => ['Ghế ngồi gập phẳng linh hoạt', 'Cửa gió điều hòa cho cả 3 hàng ghế']],
                'safety'   => ['title' => 'An toàn chủ động', 'items' => ['Hỗ trợ khởi hành ngang dốc HSA', 'Cảm biến đỗ xe trước sau và camera lùi']],
            ],
        ],

        'vinfast-vf-wild' => [
            'id'           => 'vinfast-vf-wild',
            'legacy_key'   => 'vfwild',
            'fee_group'    => 'unassigned',
            'name'         => 'VinFast VF Wild',
            'headline'     => 'VinFast VF Wild — Bán Tải Điện Thông Minh Tiên Phong',
            'tagline'      => 'Uy Lực Cơ Bắp — Tự Do Chinh Phục',
            'segment'      => 'Bán Tải Điện Thông Minh',
            'badge'        => 'Ý TƯỞNG ĐỘT PHÁ',
            'badge_bg'     => '#D97706',
            'image'        => $cars_uri . 'official_vf7.webp', // fallback to premium asset if wild cutout not separate
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Khái niệm bán tải điện thông minh dẫn đầu xu hướng thế giới, thiết kế cơ bắp khí động học, thùng xe co giãn linh hoạt và công nghệ lái địa hình vượt trội.',
            'specs_summary'=> [
                'range'        => '450 km',
                'seats'        => '5 Chỗ',
                'power'        => '349 hp',
                'charging'     => '~25 phút',
                'acceleration' => '6.0s',
                'drive'        => 'Toàn thời gian (AWD 2 cầu)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'default',
                    'name'                   => 'VF Wild Mặc định',
                    'msrp'                   => 860000000,
                    'npp_regular_internal'   => 817000000,
                    'npp_caqd_internal'      => 799800000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '5.324 x 1.997 x 1.780 mm',
                        'wheelbase'  => '3.250 mm',
                        'battery'    => '80 kWh',
                        'range'      => '450 km',
                        'power'      => '349 hp',
                        'torque'     => '500 Nm',
                        'drive'      => 'Toàn thời gian (AWD 2 cầu)',
                        'charging'   => '~25 phút (10-70% DC)',
                        'wheels'     => '20 inch địa hình off-road',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Xám sa mạc', 'hex' => '#78716C', 'border' => '#57534E'],
                ['name' => 'Đen mờ', 'hex' => '#1C1917', 'border' => '#0C0A09'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Ngoại thất dũng mãnh', 'items' => ['Thùng chở hàng mở rộng thông minh với khoang hành khách', 'Hệ thống treo khí nén nâng hạ gầm']],
                'interior' => ['title' => 'Nội thất hiện đại', 'items' => ['Màn hình trung tâm cảm ứng kháng bụi bẩn', 'Vật liệu nội thất chống nước cao cấp']],
                'safety'   => ['title' => 'Hỗ trợ việt dã', 'items' => ['Khóa vi sai điện tử', 'Kiểm soát lực kéo địa hình đa chế độ (Mud, Sand, Rock)']],
            ],
        ],

        'minio-green' => [
            'id'           => 'minio-green',
            'legacy_key'   => 'minio',
            'fee_group'    => 'under_six',
            'collection_group' => 'commercial',
            'name'         => 'Minio Green',
            'headline'     => 'Minio Green — Vận Tải Đô Thị Thông Minh Green Series',
            'tagline'      => 'Linh Hoạt Bền Bỉ — Siêu Tiết Kiệm',
            'segment'      => 'Vận Tải Đô Thị Nhỏ Gọn',
            'badge'        => 'GREEN SERIES',
            'badge_bg'     => '#059669',
            'image'        => $cars_uri . 'official_minio.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Dòng xe thương mại điện siêu tiết kiệm thuộc bộ sưu tập Green Series, chuyên dụng cho giao vận chặng cuối và dịch vụ hành khách đô thị.',
            'specs_summary'=> [
                'range'        => '220 km',
                'seats'        => '2 - 4 Chỗ',
                'power'        => '43 hp',
                'charging'     => '~35 phút',
                'acceleration' => 'Tối ưu tải',
                'drive'        => 'Cầu sau (RWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'default',
                    'name'                   => 'Minio Green Mặc định',
                    'msrp'                   => 188000000,
                    'npp_regular_internal'   => 182360000,
                    'npp_caqd_internal'      => 176720000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '2 - 4 Chỗ',
                        'dimensions' => '3.200 x 1.680 x 1.620 mm',
                        'wheelbase'  => '2.075 mm',
                        'battery'    => '18.6 kWh',
                        'range'      => '220 km',
                        'power'      => '43 hp',
                        'torque'     => '110 Nm',
                        'drive'      => 'Cầu sau (RWD)',
                        'charging'   => '~35 phút (10-70% DC)',
                        'wheels'     => '16 inch thép chịu tải',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Xanh Lục Green', 'hex' => '#10B981', 'border' => '#059669'],
                ['name' => 'Trắng Vận Tải', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Tối ưu vận hành', 'items' => ['Thùng xe chịu lực tốt', 'Độ bền cơ học cao']],
                'interior' => ['title' => 'Thực dụng', 'items' => ['Khoang lái rộng thoáng', 'Hộc chứa đồ tối ưu cho tài xế']],
                'safety'   => ['title' => 'An toàn', 'items' => ['Hệ thống phanh ABS, trợ lực lái điện EPS']],
            ],
        ],

        'herio-green' => [
            'id'           => 'herio-green',
            'legacy_key'   => 'herio',
            'fee_group'    => 'under_six',
            'collection_group' => 'commercial',
            'name'         => 'Herio Green',
            'headline'     => 'Herio Green — Dịch Vụ Đón Tiễn Sang Trọng',
            'tagline'      => 'Chuyên Nghiệp Tin Cậy — Tối Ưu Chi Phí Doanh Nghiệp',
            'segment'      => 'Dịch Vụ Đón Tiễn Sang Trọng',
            'badge'        => 'GREEN SERIES',
            'badge_bg'     => '#059669',
            'image'        => $cars_uri . 'official_herio.png',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Thiết kế riêng cho các đơn vị vận tải taxi công nghệ, đưa đón khách sạn và chuyên gia. Độ bền bỉ vượt trội cùng chi phí bảo dưỡng gần như bằng không.',
            'specs_summary'=> [
                'range'        => '350 km',
                'seats'        => '5 Chỗ',
                'power'        => '134 hp',
                'charging'     => '~30 phút',
                'acceleration' => '10.5s',
                'drive'        => 'Cầu trước (FWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'default',
                    'name'                   => 'Herio Green Mặc định',
                    'msrp'                   => 450000000,
                    'npp_regular_internal'   => 409500000,
                    'npp_caqd_internal'      => 409500000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '5 Chỗ',
                        'dimensions' => '3.980 x 1.725 x 1.580 mm',
                        'wheelbase'  => '2.520 mm',
                        'battery'    => '38.5 kWh',
                        'range'      => '350 km',
                        'power'      => '134 hp',
                        'torque'     => '135 Nm',
                        'drive'      => 'Cầu trước (FWD)',
                        'charging'   => '~30 phút (10-70% DC)',
                        'wheels'     => '17 inch',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Xanh Lục Green', 'hex' => '#10B981', 'border' => '#059669'],
                ['name' => 'Trắng Ngọc Trai', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Thẩm mỹ', 'items' => ['Logo nhận diện đối tác xanh', 'Đèn LED chiếu sáng tiết kiệm']],
                'interior' => ['title' => 'Khoang khách', 'items' => ['Ghế da simili chống bám bẩn', 'Sạc điện thoại cho hành khách']],
                'safety'   => ['title' => 'An toàn', 'items' => ['Hệ thống phanh điện tử', 'Camera lùi và cảm biến sau']],
            ],
        ],

        'limo-green' => [
            'id'           => 'limo-green',
            'legacy_key'   => 'limo',
            'fee_group'    => 'six_to_nine',
            'collection_group' => 'commercial',
            'name'         => 'Limo Green',
            'headline'     => 'Limo Green — Chuyên Cơ Mặt Đất Đẳng Cấp 7 Chỗ VIP',
            'tagline'      => 'Trải Nghiệm Thương Gia — Đưa Đón Hoàn Hảo',
            'segment'      => 'Chuyên Cơ Mặt Đất 7 Chỗ VIP',
            'badge'        => 'GREEN VIP',
            'badge_bg'     => '#1E1B4B',
            'image'        => $cars_uri . 'official_limo.png',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Được mệnh danh là chuyên cơ mặt đất 7 chỗ VIP, Limo Green kiến tạo tiêu chuẩn mới cho dịch vụ đưa đón khách cao cấp, lãnh đạo và đối tác chiến lược.',
            'specs_summary'=> [
                'range'        => '450 km',
                'seats'        => '7 Chỗ VIP',
                'power'        => '201 hp',
                'charging'     => '~30 phút',
                'acceleration' => '9.2s',
                'drive'        => 'Cầu trước (FWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'default',
                    'name'                   => 'Limo Green Mặc định',
                    'msrp'                   => 699000000,
                    'npp_regular_internal'   => 636090000,
                    'npp_caqd_internal'      => 636090000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '7 Chỗ VIP',
                        'dimensions' => '4.730 x 1.890 x 1.710 mm',
                        'wheelbase'  => '2.900 mm',
                        'battery'    => '68.5 kWh',
                        'range'      => '450 km',
                        'power'      => '201 hp',
                        'torque'     => '310 Nm',
                        'drive'      => 'Cầu trước (FWD)',
                        'charging'   => '~30 phút (10-70% DC)',
                        'wheels'     => '18 inch hợp kim sang trọng',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Đen Huyền Bí', 'hex' => '#111827', 'border' => '#111827'],
                ['name' => 'Trắng Kim Cương', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Đẳng cấp', 'items' => ['Kính cách âm tối màu', 'Cửa trượt điện êm ái']],
                'interior' => ['title' => 'Tiện nghi VIP', 'items' => ['Ghế da cao cấp có bệ đỡ chân', 'Hệ thống ánh sáng trần sao']],
                'safety'   => ['title' => 'An tâm tuyệt đối', 'items' => ['Kiểm soát cân bằng điện tử ESC', 'Cảnh báo điểm mù']],
            ],
        ],

        'ec-van' => [
            'id'           => 'ec-van',
            'legacy_key'   => 'ecvan',
            'fee_group'    => 'light_van',
            'collection_group' => 'commercial',
            'name'         => 'EC Van',
            'headline'     => 'EC Van — Xe Tải Van Điện Đô Thị Vận Hành 24/7',
            'tagline'      => 'Giao Hàng Không Giới Hạn Giờ Cấm',
            'segment'      => 'Xe Tải Van Điện 24/7',
            'badge'        => 'VẬN TẢI THÔNG MINH',
            'badge_bg'     => '#0284C7',
            'image'        => $cars_uri . 'official_ecvan.webp',
            'status'       => 'ACTIVE',
            'source_doc'   => 'CSBH THÁNG 10.pdf (VinFast Minh Ngân, 01/10/2026)',
            'desc'         => 'Giải pháp xe tải van điện chuyên dụng vận chuyển hàng hóa nội đô 24/7 không lo giờ cấm xe tải. Tiết kiệm tối đa chi phí nhiên liệu và khấu hao cho doanh nghiệp logistics.',
            'specs_summary'=> [
                'range'        => '280 km',
                'seats'        => '2 Chỗ (Tải trọng 950 kg)',
                'power'        => '80 hp',
                'charging'     => '~35 phút',
                'acceleration' => 'Mô-men xoắn cao',
                'drive'        => 'Cầu sau (RWD)',
            ],
            'variants'     => [
                [
                    'variant_id'             => 'tc',
                    'name'                   => 'EC Van TC (Tiêu chuẩn)',
                    'msrp'                   => 248000000,
                    'npp_regular_internal'   => 235600000,
                    'npp_caqd_internal'      => 230640000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '2 Chỗ',
                        'payload'    => 'Tải trọng 950 kg',
                        'dimensions' => '4.450 x 1.680 x 1.980 mm',
                        'wheelbase'  => '2.700 mm',
                        'battery'    => '32 kWh',
                        'range'      => '280 km',
                        'power'      => '80 hp',
                        'torque'     => '180 Nm',
                        'drive'      => 'Cầu sau (RWD)',
                        'charging'   => '~35 phút (10-70% DC)',
                    ],
                ],
                [
                    'variant_id'             => 'nc',
                    'name'                   => 'EC Van NC (Nâng cao)',
                    'msrp'                   => 286000000,
                    'npp_regular_internal'   => 271700000,
                    'npp_caqd_internal'      => 265980000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '2 Chỗ',
                        'payload'    => 'Tải trọng 950 kg',
                        'dimensions' => '4.450 x 1.680 x 1.980 mm',
                        'wheelbase'  => '2.700 mm',
                        'battery'    => '38 kWh',
                        'range'      => '300 km',
                        'power'      => '85 hp',
                        'torque'     => '190 Nm',
                        'drive'      => 'Cầu sau (RWD)',
                        'charging'   => '~35 phút (10-70% DC)',
                    ],
                ],
                [
                    'variant_id'             => 'ncct',
                    'name'                   => 'EC Van NCCT (Nâng cao cao cấp)',
                    'msrp'                   => 306000000,
                    'npp_regular_internal'   => 290700000,
                    'npp_caqd_internal'      => 284580000,
                    'approval_status'        => 'PENDING_APPROVAL',
                    'public_display_enabled' => false,
                    'specs' => [
                        'seats'      => '2 Chỗ',
                        'payload'    => 'Tải trọng 950 kg',
                        'dimensions' => '4.450 x 1.680 x 1.980 mm',
                        'wheelbase'  => '2.700 mm',
                        'battery'    => '38 kWh',
                        'range'      => '300 km',
                        'power'      => '85 hp',
                        'torque'     => '190 Nm',
                        'drive'      => 'Cầu sau (RWD)',
                        'charging'   => '~35 phút (10-70% DC)',
                    ],
                ],
            ],
            'colors'       => [
                ['name' => 'Trắng Vận Tải', 'hex' => '#FFFFFF', 'border' => '#CBD5E1'],
                ['name' => 'Bạc Ánh Kim', 'hex' => '#94A3B8', 'border' => '#64748B'],
            ],
            'features'     => [
                'exterior' => ['title' => 'Thùng xe rộng rãi', 'items' => ['Thể tích chứa hàng lên tới 4.8 m3', 'Cửa sau mở 2 cánh góc 180 độ']],
                'interior' => ['title' => 'Cabin thoải mái', 'items' => ['Vách ngăn kín cách nhiệt giữa cabin và thùng hàng', 'Hệ thống trợ lực lái nhẹ nhàng']],
                'safety'   => ['title' => 'An toàn chịu tải', 'items' => ['Hệ thống phân phối lực phanh theo tải trọng', 'Cảm biến lùi tích hợp']],
            ],
        ],

        'nerio-green' => [
            'id'           => 'nerio-green',
            'legacy_key'   => 'nerio',
            'fee_group'    => 'under_six',
            'collection_group' => 'commercial',
            'name'         => 'Nerio Green',
            'headline'     => 'Nerio Green — Xe Điện Vận Tải Hành Khách Tiêu Chuẩn',
            'tagline'      => 'Đang Cập Nhật Chính Sách Đại Lý',
            'segment'      => 'Vận Tải Tiêu Chuẩn',
            'badge'        => 'CHỜ PHÊ DUYỆT',
            'badge_bg'     => '#64748B',
            'image'        => $cars_uri . 'official_nerio.webp',
            'status'       => 'BLOCKED',
            'source_doc'   => 'Chưa có bản ghi giá trong CSBH THÁNG 10.pdf (VinFast Minh Ngân)',
            'desc'         => 'Thông tin mẫu xe và biểu giá đang được cập nhật chính thức từ VinFast Minh Ngân Phú Thọ.',
            'specs_summary'=> [
                'range'        => 'Chờ cập nhật',
                'seats'        => '5 - 7 Chỗ',
                'power'        => 'Chờ cập nhật',
                'charging'     => 'Chờ cập nhật',
                'acceleration' => 'Chờ cập nhật',
                'drive'        => 'Chờ cập nhật',
            ],
            'variants'     => [],
            'colors'       => [],
            'features'     => [],
        ],
    ];
}

/**
 * Lấy dữ liệu xe hoàn chỉnh theo slug hoặc ID bài viết
 * Ưu tiên Post Meta từ WordPress Admin / ACF nếu đã được quản trị viên chỉnh sửa
 */
function vf_get_car_data($post_id_or_slug) {
    if (!is_numeric($post_id_or_slug)) {
        return VF_Vehicle_Repository::get_car_by_slug($post_id_or_slug);
    }

    $catalogue = vf_get_all_car_catalogue();
    $post = (int) $post_id_or_slug > 0 ? get_post((int) $post_id_or_slug) : null;
    if (!$post || !vf_is_catalogue_post($post, $catalogue)) {
        return null;
    }

    return vf_build_catalogue_car($post, $catalogue[$post->post_name] ?? null);
}

/** Existing products with canonical seed slugs predate the VinFast marker. */
function vf_is_catalogue_post($post, array $seed) {
    return $post->post_type === 'car_model' || (
        $post->post_type === 'product' && (
            get_post_meta($post->ID, '_vf_is_vinfast', true) === 'yes' || isset($seed[$post->post_name])
        )
    );
}

function vf_is_vf2_product($post) {
    return $post->post_type === 'product' && $post->post_name === 'vinfast-vf-2';
}

function vf_catalogue_seat_count($value): ?int {
    if (!is_int($value) && !is_string($value)) {
        return null;
    }
    return preg_match('/\A[1-9]\z/', trim((string) $value)) ? (int) $value : null;
}

function vf_catalogue_range_km($value): ?float {
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null;
    }

    $value = trim((string) $value);
    if (!preg_match('/\A[0-9]{1,4}(?:[.,][0-9])?\z/', $value)) {
        return null;
    }

    $range = (float) str_replace(',', '.', $value);
    return $range > 0 && $range <= 2000 ? $range : null;
}

function vf_catalogue_group_choices() {
    return [
        'collection_group' => [
            'personal'   => 'Xe điện cá nhân',
            'commercial' => 'Xe dịch vụ và thương mại',
        ],
        'fee_group' => [
            'under_six'   => 'Ô tô chở người dưới 6 chỗ',
            'six_to_nine' => 'Ô tô chở người từ 6 đến 9 chỗ',
            'light_van'   => 'Xe tải nhẹ theo nhóm phí EC Van',
            'unassigned'  => 'Chưa áp dụng nhóm phí',
        ],
    ];
}

function vf_catalogue_deposit_amount($value) {
    if ((!is_int($value) && !is_string($value)) || !preg_match('/\A[1-9][0-9]*\z/', (string) $value)) {
        return null;
    }
    $amount = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $amount === false ? null : $amount;
}

/** Share the same field mapping between the editor and public catalogue. */
function vf_build_catalogue_car($post, $seed_car) {
    $post_id = $post->ID;
    $car = $seed_car ?? [
        'id'            => $post->post_name,
        'name'          => $post->post_title,
        'headline'      => $post->post_title,
        'tagline'       => $post->post_excerpt,
        'segment'       => '',
        'badge'         => '',
        'image'         => '',
        'status'        => 'ACTIVE',
        'specs_summary' => [],
        'variants'      => [],
        'colors'        => [],
        'features'      => [],
        'source_doc'    => 'WordPress',
    ];
    $car['post_id'] = $post_id;
    if ($post->post_type === 'product' && $post->post_title !== '') {
        $car['name'] = $post->post_title;
    }

    // Nếu bài viết có custom meta trong WP Admin, nạp ghi đè
    if ($post_id > 0) {
        $meta_tagline = get_post_meta($post_id, '_vf_car_tagline', true);
        if (!empty($meta_tagline)) $car['tagline'] = $meta_tagline;

        $meta_segment = get_post_meta($post_id, '_vf_car_segment', true);
        if (!empty($meta_segment)) $car['segment'] = $meta_segment;

        $meta_badge = get_post_meta($post_id, '_vf_car_badge', true);
        if ($meta_badge !== '') $car['badge'] = $meta_badge;

        $meta_status = get_post_meta($post_id, '_vf_car_status', true);
        if (!empty($meta_status)) $car['status'] = $meta_status;

        if (vf_is_vf2_product($post)) {
            $seat_count = vf_catalogue_seat_count(get_post_meta($post_id, '_vf_car_seats', true));
            if ($seat_count !== null) {
                $car['specs_summary']['seats'] = $seat_count . ' chỗ';
            }
            $range = vf_catalogue_range_km(get_post_meta($post_id, '_vf_car_range_km', true));
            if ($range !== null) {
                $decimals = $range === floor($range) ? 0 : 1;
                $car['specs_summary']['range'] = number_format($range, $decimals, ',', '') . ' km';
            }
        }

        $car['deposit_amount'] = vf_catalogue_deposit_amount(get_post_meta($post_id, '_vf_car_deposit_amount', true));

        foreach (vf_catalogue_group_choices() as $field => $choices) {
            $value = get_post_meta($post_id, '_vf_car_' . $field, true);
            if (is_string($value) && isset($choices[$value])) {
                $car[$field] = $value;
            }
        }

        $meta_variants = get_post_meta($post_id, '_vf_car_variants', true);
        if (!empty($meta_variants) && is_array($meta_variants)) {
            $car['variants'] = $meta_variants;
        }

        $meta_colors = get_post_meta($post_id, '_vf_car_colors', true);
        if (!empty($meta_colors) && is_array($meta_colors)) {
            foreach ($meta_colors as $m_idx => &$m_col) {
                if (empty($m_col['image'])) {
                    // Kế thừa image và available từ cấu hình catalogue chuẩn
                    foreach ($car['colors'] as $cat_col) {
                        if (($cat_col['name'] ?? '') === ($m_col['name'] ?? '')) {
                            $m_col['image'] = $cat_col['image'] ?? '';
                            $m_col['available'] ??= $cat_col['available'] ?? true;
                            break;
                        }
                    }
                    if (empty($m_col['image']) && isset($car['colors'][$m_idx]['image'])) {
                        $m_col['image'] = $car['colors'][$m_idx]['image'];
                    $m_col['available'] ??= $car['colors'][$m_idx]['available'] ?? true;
                    }
                }
            }
            unset($m_col);
            $car['colors'] = $meta_colors;
        }

        $meta_brochure = get_post_meta($post_id, '_vf_car_brochure_url', true);
        if (!empty($meta_brochure)) $car['brochure_url'] = $meta_brochure;

        $thumb_id = (int) get_post_thumbnail_id($post_id);
        $thumb_file = $thumb_id > 0 ? get_attached_file($thumb_id) : false;
        if ($thumb_id > 0 && is_string($thumb_file) && file_exists($thumb_file)) {
            $thumb_url = get_the_post_thumbnail_url($post_id, 'full');
            if ($thumb_url) {
                $car['image'] = $thumb_url;
            }
        }
    }

    return $post->post_name === 'vinfast-vf-7' ? vf_with_vf7_shared_specs($car, $post_id) : $car;
}

/**
 * Lọc dữ liệu an toàn cho frontend (BẢO VỆ TUYỆT ĐỐI GIÁ NỘI BỘ)
 * Loại bỏ toàn bộ các trường npp_regular_internal và npp_caqd_internal
 */
function vf_get_sanitized_car_for_frontend($car) {
    if (empty($car['variants']) || !is_array($car['variants'])) return $car;

    $active_variants = [];
    foreach ($car['variants'] as $variant) {
        if (!is_array($variant)) {
            continue;
        }
        if (class_exists('VF_Vehicle_Repository') && !VF_Vehicle_Repository::is_variant_active($variant)) {
            continue;
        }

        // Xóa hoàn toàn các trường nội bộ khỏi bộ nhớ frontend
        unset($variant['npp_regular_internal']);
        unset($variant['npp_caqd_internal']);

        // Kiểm tra quyền hiển thị giá công khai
        $is_approved = (!empty($variant['approval_status']) && $variant['approval_status'] === 'APPROVED');
        $display_on  = (!empty($variant['public_display_enabled']) && $variant['public_display_enabled'] == true);

        if (!$is_approved || !$display_on) {
            $variant['msrp_display'] = 'Liên hệ nhận báo giá';
            $variant['is_price_public'] = false;
        } else {
            $variant['msrp_display'] = vf_format_currency($variant['msrp']);
            $variant['is_price_public'] = true;
        }
        $active_variants[] = $variant;
    }

    $car['variants'] = $active_variants;
    return $car;
}

/**
 * Format số tiền VNĐ chuẩn quốc gia
 */
function vf_format_currency($amount) {
    if (empty($amount) || !is_numeric($amount)) {
        return 'Liên hệ';
    }
    return number_format(intval($amount), 0, ',', '.') . ' VNĐ';
}

/**
 * Lấy các dòng xe liên quan trong catalogue (loại trừ xe đang xem)
 */
function vf_get_related_cars($current_slug, $limit = 3) {
    $all = vf_get_all_car_catalogue();
    $related = [];

    foreach ($all as $slug => $car) {
        if ($slug === $current_slug || $car['status'] === 'BLOCKED') continue;
        $related[] = $car;
        if (count($related) >= $limit) break;
    }

    return $related;
}

