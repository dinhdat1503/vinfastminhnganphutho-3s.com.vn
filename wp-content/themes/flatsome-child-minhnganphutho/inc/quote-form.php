<?php
defined('ABSPATH') || exit;

require_once __DIR__ . '/lead-recipients.php';

const VFVP_QUOTE_FORM_TITLE = 'Nhận Báo Giá Xe VinFast Minh Ngân Phú Thọ';

function vfvp_is_quote_form($contact_form) {
    return $contact_form instanceof WPCF7_ContactForm
        && $contact_form->title() === VFVP_QUOTE_FORM_TITLE;
}

add_filter('wpcf7_contact_form_property_mail', static function ($mail, $contact_form) {
    if (is_admin() || !vfvp_is_quote_form($contact_form)) {
        return $mail;
    }

    $body = $mail['body'] ?? '';
    $fields = [
        '[your-tel]' => 'Số điện thoại',
        '[car-model]' => 'Dòng xe quan tâm',
    ];
    foreach ($fields as $tag => $label) {
        if (!str_contains($body, $tag)) {
            $line = $label . ': ' . $tag;
            $body .= empty($mail['use_html']) ? "\n" . $line : '<p>' . $line . '</p>';
        }
    }
    $mail['body'] = $body;
    return $mail;
}, 10, 2);

add_action('wpcf7_before_send_mail', function ($contact_form, &$abort, $submission) {
    if ($abort || !vfvp_is_quote_form($contact_form)) {
        return;
    }

    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    if (!$recipients || $contact_form->in_demo_mode() || $contact_form->is_true('skip_mail')) {
        $abort = true;
        $submission->set_response('Chưa gửi được yêu cầu báo giá. Vui lòng thử lại sau.');
    }
}, 10, 3);

add_filter('wpcf7_mail_components', function ($components, $contact_form) {
    if (!vfvp_is_quote_form($contact_form)) {
        return $components;
    }

    $recipients = function_exists('vfvp_get_lead_recipients')
        ? vfvp_get_lead_recipients()
        : vfvp_dual_recipient_list(defined('VFVP_CONTACT_EMAILS') ? VFVP_CONTACT_EMAILS : []);
    $components['recipient'] = implode(', ', $recipients);
    $headers = preg_replace('/^[ \t]*(?:Cc|Bcc)[ \t]*:.*$/mi', '', $components['additional_headers'] ?? '');
    $components['additional_headers'] = trim($headers . "\nX-VinFast-Form: quote-request");
    return $components;
}, 9999, 2);

add_filter('wpcf7_additional_mail', function ($templates, $contact_form) {
    return vfvp_is_quote_form($contact_form) ? [] : $templates;
}, 9999, 2);
