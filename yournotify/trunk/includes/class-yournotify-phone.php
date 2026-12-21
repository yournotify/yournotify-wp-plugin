<?php
/** Country-aware telephone fields; validation runs locally, with no third-party requests. */
if (!defined('ABSPATH')) exit;
function yournotify_phone_countries() {
    static $countries;
    if ($countries === null) $countries = json_decode(file_get_contents(__DIR__.'/phone-countries.json'), true);
    return $countries;
}
function yournotify_phone_region($phone, $fallback = 'NG') {
    require_once dirname(__DIR__).'/vendor/autoload.php';
    try {
        $util = \YournotifyVendor\Phone\PhoneNumberUtil::getInstance();
        $country = $util->getRegionCodeForNumber($util->parse($phone, $fallback));
        return isset(yournotify_phone_countries()[$country]) ? $country : $fallback;
    } catch (\Throwable $e) { return $fallback; }
}
function yournotify_phone_normalize($value, $country) {
    $countries = yournotify_phone_countries();
    if (!isset($countries[$country])) return new WP_Error('telephone_country','Please select a country for your telephone number.');
    if (strlen($value)>50 || !preg_match('/^[+0-9()\s.\-]+$/',$value)) return new WP_Error('telephone','Please enter a valid telephone number.');
    require_once dirname(__DIR__).'/vendor/autoload.php';
    $util = \YournotifyVendor\Phone\PhoneNumberUtil::getInstance();
    try {
        $number = $util->parse($value, $country);
        if (!$util->isValidNumber($number)) return new WP_Error('telephone','Please check your telephone number and country code.');
        // An explicitly international number must agree with the selected calling code.
        if ($number->getCountryCode() !== (int)$countries[$country]['code']) return new WP_Error('telephone_country','The telephone number does not match the selected country code.');
        return $util->format($number, \YournotifyVendor\Phone\PhoneNumberFormat::E164);
    } catch (\YournotifyVendor\Phone\NumberParseException $e) {
        return new WP_Error('telephone','Please enter a valid telephone number.');
    }
}
function yournotify_phone_input($instance, $key, $field, $attributes) {
    $country=$field['country_default'] ?? 'NG';
    $html='<span class="yn-phone-control"><select id="'.esc_attr($instance.$key.'-country').'" name="'.esc_attr('yn_phone_country_'.$key).'" aria-label="'.esc_attr($field['label'].' country code').'" autocomplete="off">';
    foreach(yournotify_phone_countries() as $iso=>$data) $html.='<option value="'.esc_attr($iso).'"'.selected($iso,$country,false).'>'.esc_html($data['name'].' (+'.$data['code'].')').'</option>';
    $html.='</select><input type="tel"'.$attributes.' value="'.esc_attr($field['default']??'').'" inputmode="tel" autocomplete="tel-national" maxlength="50" placeholder="'.esc_attr($field['placeholder']?:'Telephone number').'"></span>';
    return $html;
}
