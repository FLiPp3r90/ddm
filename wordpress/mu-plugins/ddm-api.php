<?php
/**
 * Plugin Name: DDM API Test
 * Description: Shortcodes zum Testen der DDM-JSON-API aus WordPress.
 * Version: 0.1.0
 */

if (!defined('ABSPATH')) {
    exit;
}

function ddm_api_base_url(): string
{
    $url = getenv('DDM_API_URL');
    if (is_string($url) && $url !== '') {
        return rtrim($url, '/');
    }

    return 'http://ddm/api/v1';
}

function ddm_api_fetch(string $endpoint): array
{
    $url = ddm_api_base_url() . '/' . ltrim($endpoint, '/');
    $response = wp_remote_get($url, [
        'timeout' => 15,
        'headers' => ['Accept' => 'application/json'],
    ]);

    if (is_wp_error($response)) {
        return ['error' => $response->get_error_message(), 'url' => $url];
    }

    $code = (int)wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if ($code >= 400 || !is_array($data)) {
        return [
            'error' => 'Ungültige API-Antwort (HTTP ' . $code . ')',
            'url' => $url,
            'body' => $body,
        ];
    }

    return $data;
}

function ddm_api_render_json_block(array $data): string
{
    $json = wp_json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return '<pre class="ddm-api-json" style="background:#111;color:#eee;padding:1rem;overflow:auto;border-radius:8px;">'
        . esc_html((string)$json)
        . '</pre>';
}

add_shortcode('ddm_renntermine', function (array $atts): string {
    $atts = shortcode_atts(['jahr' => (string)gmdate('Y')], $atts, 'ddm_renntermine');
    $endpoint = 'renntermine.php?jahr=' . rawurlencode($atts['jahr']);
    $data = ddm_api_fetch($endpoint);

    if (isset($data['error'])) {
        return '<div class="ddm-api-error" style="color:#b00020;">'
            . esc_html((string)$data['error'])
            . '<br><small>' . esc_html((string)($data['url'] ?? '')) . '</small></div>';
    }

    $html = '<div class="ddm-api-renntermine">';
    if (!empty($data['saison_abgeschlossen'])) {
        $html .= '<p><strong>Saison abgeschlossen</strong></p>';
    } elseif (!empty($data['naechstes_rennen'])) {
        $n = $data['naechstes_rennen'];
        $html .= '<p><strong>Nächstes Rennen:</strong> '
            . esc_html((string)($n['datum_formatiert'] ?? ''))
            . ' – ' . esc_html((string)($n['ort'] ?? ''))
            . ' (' . esc_html((string)($n['tage_label'] ?? '')) . ')</p>';
    } elseif (!empty($data['message'])) {
        $html .= '<p>' . esc_html((string)$data['message']) . '</p>';
    }

    $html .= ddm_api_render_json_block($data);
    $html .= '</div>';

    return $html;
});

add_shortcode('ddm_gesamtwertung', function (array $atts): string {
    $atts = shortcode_atts(['jahr' => (string)gmdate('Y')], $atts, 'ddm_gesamtwertung');
    $data = ddm_api_fetch('gesamtwertung.php?jahr=' . rawurlencode($atts['jahr']));

    if (isset($data['error'])) {
        return '<div class="ddm-api-error" style="color:#b00020;">' . esc_html((string)$data['error']) . '</div>';
    }

    return ddm_api_render_json_block($data);
});

add_shortcode('ddm_ewige_wertung', function (): string {
    $data = ddm_api_fetch('ewige_wertung.php');

    if (isset($data['error'])) {
        return '<div class="ddm-api-error" style="color:#b00020;">' . esc_html((string)$data['error']) . '</div>';
    }

    return ddm_api_render_json_block($data);
});
