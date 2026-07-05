<?php

function ddmLogoPath(): string
{
    return __DIR__ . '/../assets/ddm-logo.png';
}

function ddmLogoUrl(string $baseHref = '../'): string
{
    return rtrim($baseHref, '/') . '/assets/ddm-logo.png';
}

function ddmLogoHtml(string $baseHref = '../', string $class = 'ddm-logo'): string
{
    if (!is_file(ddmLogoPath())) {
        return '';
    }

    $url = htmlspecialchars(ddmLogoUrl($baseHref), ENT_QUOTES, 'UTF-8');
    $classAttr = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');

    return '<img src="' . $url . '" alt="Deutsche Dumper Meisterschaft" class="' . $classAttr . '" width="320" height="80" decoding="async">';
}

function ddmLogoDataUri(): string
{
    $path = ddmLogoPath();
    if (!is_file($path)) {
        return '';
    }

    $data = file_get_contents($path);
    if ($data === false) {
        return '';
    }

    return 'data:image/png;base64,' . base64_encode($data);
}
