<?php
defined('ABSPATH') || exit;

function vfvp_lead_vehicle_options() {
    static $options;
    if ($options !== null) {
        return $options;
    }

    $options = [];
    foreach (VF_Vehicle_Repository::get_all_cars() as $slug => $car) {
        if (($car['status'] ?? '') === 'BLOCKED') {
            continue;
        }

        $key = empty($car['post_id']) ? $slug : 'product-' . $car['post_id'];
        $options[$key] = [
            'slug'  => $slug,
            'name'  => sanitize_text_field(wp_specialchars_decode($car['name'], ENT_QUOTES)),
            'image' => esc_url_raw($car['image'] ?? '', ['http', 'https']),
        ];
    }
    return $options;
}

function vfvp_uses_lead_vehicles($contact_form) {
    return vfvp_is_quote_form($contact_form) || vfvp_is_test_drive_form($contact_form);
}

function vfvp_lead_submitted_vehicle($submission) {
    $key = vfvp_test_drive_value($submission, 'car-model');
    return vfvp_lead_vehicle_options()[$key] ?? null;
}

add_filter('wpcf7_contact_form_property_form', static function ($markup, $contact_form) {
    if (is_admin() || !vfvp_uses_lead_vehicles($contact_form)) {
        return $markup;
    }

    return preg_replace('/\[select\*?\s+car-model(?=\s|\])/', '[select* car-model vf-catalogue-vehicle', $markup);
}, 20, 2);

// Feed the native select renderer and CF7 submission schema from the same catalogue.
add_filter('wpcf7_form_tag', static function ($tag) {
    if ($tag['name'] !== 'car-model' || !in_array('vf-catalogue-vehicle', $tag['options'], true)) {
        return $tag;
    }

    $cars = vfvp_lead_vehicle_options();
    $tag['raw_values'] = $tag['values'] = array_merge([''], array_keys($cars));
    $tag['labels'] = array_merge(['Chọn dòng xe'], array_column($cars, 'name'));
    $tag['pipes'] = new WPCF7_Pipes($tag['values']);
    $tag['options'] = array_merge(
        preg_grep('/\A(?:multiple|include_blank|first_as_label|data(?=:)|default(?=:))/i', $tag['options'], PREG_GREP_INVERT),
        ['first_as_label', 'class:vf-lead-car-model']
    );
    return $tag;
});

add_filter('wpcf7_validate', static function ($result) {
    $submission = WPCF7_Submission::get_instance();
    if ($submission && vfvp_uses_lead_vehicles($submission->get_contact_form()) && !vfvp_lead_submitted_vehicle($submission)) {
        $result->invalidate('car-model', 'Vui lòng chọn một dòng xe đang có trong danh mục.');
    }
    return $result;
}, 20);

add_filter('wpcf7_mail_tag_replaced', static function ($replaced, $submitted, $html, $tag) {
    if ($tag->field_name() !== 'car-model') {
        return $replaced;
    }

    $submission = WPCF7_Submission::get_instance();
    if (!$submission || !vfvp_uses_lead_vehicles($submission->get_contact_form())) {
        return $replaced;
    }

    $name = vfvp_lead_submitted_vehicle($submission)['name'] ?? '';
    return $html ? esc_html($name) : $name;
}, 10, 4);
