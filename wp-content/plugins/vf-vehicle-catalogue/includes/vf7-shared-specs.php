<?php
defined('ABSPATH') || exit;

const VF_VF7_SHARED_SPECS_META = '_vf_vf7_shared_specs';

function vf_parse_vf7_spec($field, $value) {
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null;
    }

    $value = trim((string) $value);
    if ($field === 'seats') {
        return preg_match('/\A[1-9]\z/', $value) ? (int) $value : null;
    }

    if (!preg_match('/\A[0-9]{1,4}(?:[.,][0-9])?\z/', $value)) {
        return null;
    }

    $number = (float) str_replace(',', '.', $value);
    return $number > 0 && $number <= 2000 ? $number : null;
}

function vf_get_vf7_shared_specs($post_id = 0) {
    $specs = [
        'seats' => 5,
        'eco_range_km' => 440.0,
        'plus_range_km' => 500.5,
        'plus_awd_range_km' => 469.0,
        'eco_power_kw' => 130.0,
        'plus_power_kw' => 150.0,
        'plus_awd_power_kw' => 260.0,
        'eco_usable_battery_kwh' => 59.6,
        'plus_usable_battery_kwh' => 70.0,
        'plus_awd_usable_battery_kwh' => 70.0,
        'eco_ac_charge_kw' => 7.2,
        'plus_ac_charge_kw' => 7.2,
        'plus_awd_ac_charge_kw' => 7.2,
        'eco_dc_charge_kw' => 100.0,
        'plus_dc_charge_kw' => 110.0,
        'plus_awd_dc_charge_kw' => 110.0,
        'eco_fast_charge_minutes' => 25.0,
        'plus_fast_charge_minutes' => 31.0,
        'plus_awd_fast_charge_minutes' => 37.0,
    ];
    $stored = $post_id ? get_post_meta($post_id, VF_VF7_SHARED_SPECS_META, true) : [];
    if (is_array($stored)) {
        foreach ($specs as $field => $default) {
            $specs[$field] = vf_parse_vf7_spec($field, $stored[$field] ?? null) ?? $default;
        }
    }
    return $specs;
}

function vf_format_vf7_number($number) {
    $decimals = $number == floor($number) ? 0 : 1;
    return number_format($number, $decimals, ',', '.');
}

function vf_format_vf7_bounds(array $values) {
    $min = min($values);
    $max = max($values);
    $bounds = vf_format_vf7_number($min);
    return $max === $min ? $bounds : $bounds . '–' . vf_format_vf7_number($max);
}

function vf_vf7_power_hp($kw) {
    return (int) round($kw * 1.34102209);
}

function vf_vf7_spec_by_version(array $specs, $field) {
    return [
        'Eco' => $specs['eco_' . $field],
        'Plus' => $specs['plus_' . $field],
        'Plus AWD' => $specs['plus_awd_' . $field],
    ];
}

function vf_format_vf7_spec_by_version(array $values, $unit) {
    $versions_by_value = [];
    foreach ($values as $version => $value) {
        $versions_by_value[vf_format_vf7_number($value)][] = $version;
    }
    if (count($versions_by_value) === 1) {
        return array_key_first($versions_by_value) . ' ' . $unit;
    }

    $parts = [];
    foreach ($versions_by_value as $value => $versions) {
        $parts[] = $value . ' ' . $unit . ' (' . implode(', ', $versions) . ')';
    }
    return implode(' / ', $parts);
}

function vf_with_vf7_shared_specs(array $car, $post_id = 0) {
    $specs = vf_get_vf7_shared_specs($post_id);
    $ranges = [$specs['eco_range_km'], $specs['plus_range_km'], $specs['plus_awd_range_km']];
    $powers = [$specs['eco_power_kw'], $specs['plus_power_kw'], $specs['plus_awd_power_kw']];
    $batteries = [$specs['eco_usable_battery_kwh'], $specs['plus_usable_battery_kwh'], $specs['plus_awd_usable_battery_kwh']];

    $car['vf7_shared_specs'] = $specs;
    $car['specs_summary']['range'] = vf_format_vf7_bounds($ranges) . ' km (NEDC)';
    $car['specs_summary']['seats'] = $specs['seats'] . ' chỗ';
    $car['specs_summary']['power'] = vf_format_vf7_bounds($powers) . ' kW (khoảng '
        . vf_format_vf7_bounds(array_map('vf_vf7_power_hp', $powers)) . ' hp)';
    $car['specs_summary']['usable_battery'] = vf_format_vf7_bounds($batteries) . ' kWh';
    $car['specs_summary']['ac_charging'] = vf_format_vf7_bounds(vf_vf7_spec_by_version($specs, 'ac_charge_kw')) . ' kW';
    $car['specs_summary']['dc_charging'] = vf_format_vf7_bounds(vf_vf7_spec_by_version($specs, 'dc_charge_kw')) . ' kW';
    $car['specs_summary']['charging'] = vf_format_vf7_bounds(vf_vf7_spec_by_version($specs, 'fast_charge_minutes')) . ' phút (10–70%)';
    return $car;
}
