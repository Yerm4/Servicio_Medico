<?php 
function e(?string $value, bool $doubleEncode = true): string {
    if ($value === null) {
        return '';
    }
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', $doubleEncode);
}

function code($num) {
    if ($num === null) {
        return "";
    }
    return http_response_code($num);
}

function cleanString($value): ?string {
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null; 
    }

    $trimmed = trim((string)$value);
    return $trimmed !== '' ? $trimmed : null;
}


function cleanValue(?array $data, string $key): ?string {
    return cleanString($data[$key] ?? null);
}