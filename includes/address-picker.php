<?php

/**
 * Hiển thị ô chọn địa chỉ có tìm kiếm và danh sách cuộn.
 */
function address_picker(string $type, string $name, string $id, string $value, string $label, bool $required = false): string
{
    $isWard = $type === 'ward';
    $placeholder = $isWard ? 'Tìm xã / phường…' : 'Tìm tỉnh / thành phố…';
    $searchPlaceholder = $isWard ? 'Tìm nhanh xã/phường…' : 'Tìm nhanh tỉnh/thành…';
    $endpoint = BASE_URL . '/api/address.php';
    $requiredAttr = $required ? ' required' : '';
    $requiredMark = $required ? ' <span class="required">*</span>' : '';
    $caret = icon('chevron-down');
    $searchIcon = icon('search');

    $id = e($id);
    $name = e($name);
    $value = e($value);
    $label = e($label);
    $type = e($type);
    $endpoint = e($endpoint);
    $placeholder = e($placeholder);
    $searchPlaceholder = e($searchPlaceholder);

    return <<<HTML
    <div class="form-group">
        <label for="{$id}">{$label}{$requiredMark}</label>
        <div class="address-picker" data-address-picker data-type="{$type}" data-endpoint="{$endpoint}">
            <div class="address-input-wrap">
                <input class="form-control" id="{$id}" type="text" name="{$name}" value="{$value}"
                       placeholder="{$placeholder}" autocomplete="off"{$requiredAttr} data-address-input>
                <span class="address-caret">{$caret}</span>
            </div>
            <div class="address-dropdown" data-address-dropdown>
                <div class="address-search">
                    {$searchIcon}
                    <input type="text" placeholder="{$searchPlaceholder}" data-address-search autocomplete="off">
                </div>
                <ul class="address-list" data-address-list role="listbox"></ul>
            </div>
        </div>
    </div>
    HTML;
}
