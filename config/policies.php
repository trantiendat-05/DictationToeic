<?php
/**
 * Centralized Legal, Policy & Contact Metadata Configuration
 * Cập nhật thông tin đơn vị vận hành và phiên bản chính sách tại đây để áp dụng toàn website.
 */

return [
    'site_name' => 'TOEIC Dictation',
    'policy_version' => '2026-11-29',
    'updated_date_display' => '29/11/2026',

    // Placeholder thông tin liên hệ — hãy thay bằng thông tin chính thức của bạn
    'operator_name' => '[Tên cá nhân / Đơn vị vận hành website TOEIC Dictation]',
    'contact_email' => '[email-lien-he@ten-mien-cua-ban.com]',
    'operator_address' => '[Địa chỉ liên hệ chính thức (tùy chọn bổ sung)]',

    // URL chính sách chuẩn trong hệ thống
    'urls' => [
        'terms' => '/dieu-khoan-su-dung',
        'privacy' => '/chinh-sach-quyen-rieng-tu',
        'rewards' => '/chinh-sach-diem-thuong',
        'contact' => '/lien-he',
    ],
];
