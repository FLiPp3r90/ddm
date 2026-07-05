<?php
/**
 * Plugin Name: DDM API
 * Description: Shortcodes für DDM-Daten aus der JSON-API (Tabellen-Ansicht).
 * Version: 0.4.9
 */

if (!defined('ABSPATH')) {
    exit;
}

add_filter('query_vars', static function (array $vars): array {
    $vars[] = 'ddm_ew_q';
    $vars[] = 'ddm_gw_jahr';
    $vars[] = 'ddm_rg_jahr';
    $vars[] = 'ddm_rg_rennen';

    return $vars;
});

/** Produktion Lehndorf — wird genutzt, wenn wp-config/Env nicht greifen. Docker: DDM_API_URL=http://ddm/api/v1 setzen. */
if (!defined('DDM_API_URL')) {
    $apiUrlFromEnv = getenv('DDM_API_URL');
    if (!is_string($apiUrlFromEnv) || $apiUrlFromEnv === '') {
        $apiUrlFromEnv = $_ENV['DDM_API_URL'] ?? $_SERVER['DDM_API_URL'] ?? '';
    }
    if (is_string($apiUrlFromEnv) && $apiUrlFromEnv !== '') {
        define('DDM_API_URL', $apiUrlFromEnv);
    }
}

function ddm_api_default_base_url(): string
{
    return 'https://www.lehndorf-dumperclub.de/ddm-tool/api/v1';
}

function ddm_api_query_param(string $name, string $default = ''): string
{
    $value = get_query_var($name, $default);
    if (is_string($value) && $value !== '') {
        return trim($value);
    }

    if (isset($_GET[$name]) && (is_string($_GET[$name]) || is_numeric($_GET[$name]))) {
        return trim((string)$_GET[$name]);
    }

    if (!empty($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING'])) {
        parse_str($_SERVER['QUERY_STRING'], $params);
        if (isset($params[$name]) && (is_string($params[$name]) || is_numeric($params[$name]))) {
            return trim((string)$params[$name]);
        }
    }

    return $default;
}

function ddm_api_enqueue_assets(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $cssPath = WPMU_PLUGIN_DIR . '/ddm-api.css';
    if (!file_exists($cssPath)) {
        return;
    }

    wp_enqueue_style(
        'ddm-api',
        content_url('mu-plugins/ddm-api.css'),
        [],
        (string)filemtime($cssPath)
    );

    wp_add_inline_style('ddm-api', '
        .ddm-api-wrap.ddm-api-wide {
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            box-sizing: border-box !important;
        }
        .ddm-api-wrap .ddm-api-card {
            width: 100% !important;
            max-width: 100% !important;
            margin-left: auto !important;
            margin-right: auto !important;
        }
        .ddm-api-table-wrap {
            overflow: auto !important;
            max-height: min(75vh, 900px) !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
        }
        .ddm-api-renntermine .ddm-api-wrap table.ddm-api-table,
        .ddm-api-rennergebnisse .ddm-api-wrap table.ddm-api-table {
            width: 100% !important;
            min-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .ddm-api-gesamtwertung .ddm-api-wrap table.ddm-api-table {
            width: max-content !important;
            min-width: 100% !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .ddm-api-ewige-wertung .ddm-api-wrap table.ddm-api-table,
        .ddm-api-ewige-wertung table.ddm-api-table {
            width: max-content !important;
            min-width: 100% !important;
            max-width: none !important;
            table-layout: auto !important;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
    ');
}

add_action('wp_enqueue_scripts', static function (): void {
    if (is_singular()) {
        ddm_api_enqueue_assets();
    }
}, 999);

function ddm_api_pos_html(int $rang): string
{
    if ($rang >= 1 && $rang <= 3) {
        return '<span class="ddm-pos ddm-pos-' . $rang . '">' . esc_html((string)$rang) . '</span>';
    }

    return esc_html((string)$rang);
}

function ddm_api_titel_html(array $row): string
{
    $meister = (int)($row['meistertitel'] ?? 0);
    $vize = (int)($row['vizetitel'] ?? 0);
    $dritte = (int)($row['dritte_titel'] ?? 0);

    return '<span class="ddm-titel-col">'
        . '<span class="ddm-titel-badge ddm-titel-meister" title="Meistertitel">🏆 ' . esc_html((string)$meister) . '</span>'
        . '<span class="ddm-titel-badge ddm-titel-vize" title="Vizetitel">🥈 ' . esc_html((string)$vize) . '</span>'
        . '<span class="ddm-titel-badge ddm-titel-dritte" title="Dritte Plätze">🥉 ' . esc_html((string)$dritte) . '</span>'
        . '</span>';
}

function ddm_api_logo_data_uri(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    foreach (['assets/ddm-logo.png', 'ddm-logo.png'] as $relativePath) {
        $path = WPMU_PLUGIN_DIR . '/' . $relativePath;
        if (!is_readable($path)) {
            continue;
        }

        $data = file_get_contents($path);
        if ($data === false) {
            continue;
        }

        $cached = 'data:image/png;base64,' . base64_encode($data);
        return $cached;
    }

    $cached = '';

    return $cached;
}

function ddm_api_logo_html(string $class = 'ddm-api-logo'): string
{
    $src = ddm_api_logo_data_uri();
    if ($src === '') {
        return '';
    }

    return '<img src="' . esc_attr($src) . '" alt="Deutsche Dumper Meisterschaft" class="' . esc_attr($class) . '" width="320" height="80" decoding="async">';
}

function ddm_api_card_start(string $title): string
{
    $logo = ddm_api_logo_html('ddm-api-logo ddm-api-logo-card');

    return '<div class="ddm-api-card">'
        . '<div class="ddm-api-card-header">'
        . ($logo !== '' ? '<div class="ddm-api-card-brand">' . $logo . '</div>' : '')
        . '<h3 class="ddm-api-card-title">' . esc_html($title) . '</h3>'
        . '<div class="ddm-api-racing-stripe" aria-hidden="true"></div>'
        . '</div>';
}

function ddm_api_card_end(): string
{
    return '</div>';
}

function ddm_api_enqueue_filter_script(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    add_action('wp_footer', static function (): void {
        if (is_admin()) {
            return;
        }
        echo '<script>(function(){document.querySelectorAll(".ddm-api-filter select[data-ddm-param]").forEach(function(sel){sel.addEventListener("change",function(){var url=new URL(window.location.href);url.searchParams.set(this.dataset.ddmParam,this.value);if(this.dataset.ddmClearRennen==="1"){url.searchParams.delete("ddm_rg_rennen");}window.location.href=url.toString();});});document.querySelectorAll(".ddm-api-search-form").forEach(function(form){form.addEventListener("submit",function(e){e.preventDefault();var input=form.querySelector("input[type=search]");if(!input){return;}var url=new URL(window.location.href);var val=input.value.trim();if(val){url.searchParams.set(input.name,val);}else{url.searchParams.delete(input.name);}window.location.href=url.toString();});});document.querySelectorAll(".ddm-api-table-wrap").forEach(function(w){w.scrollLeft=0;});})();</script>';
    }, 20);
}

function ddm_api_current_page_url(): string
{
    if (is_singular()) {
        $permalink = get_permalink(get_queried_object_id());
        if (is_string($permalink) && $permalink !== '') {
            return $permalink;
        }
    }

    global $wp;
    if (isset($wp) && $wp instanceof WP) {
        return home_url(add_query_arg([], $wp->request));
    }

    return home_url('/');
}

function ddm_api_enqueue_ewige_sort_script(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    add_action('wp_footer', static function (): void {
        if (is_admin()) {
            return;
        }
        echo <<<'JS'
<script>(function(){function sortByHeader(th,table,colIndex){var tbody=table.querySelector("tbody");if(!tbody){return;}var type=th.getAttribute("data-ddm-sort-type")||"text";var ascending=th.getAttribute("aria-sort")!=="ascending";table.querySelectorAll("thead th[data-ddm-sort-type]").forEach(function(header){header.setAttribute("aria-sort","none");});th.setAttribute("aria-sort",ascending?"ascending":"descending");var rows=Array.from(tbody.querySelectorAll("tr"));rows.sort(function(a,b){var aCell=a.cells[colIndex];var bCell=b.cells[colIndex];if(!aCell||!bCell){return 0;}var aRaw=aCell.getAttribute("data-sort-value");var bRaw=bCell.getAttribute("data-sort-value");if(aRaw===null){aRaw=aCell.textContent.trim();}if(bRaw===null){bRaw=bCell.textContent.trim();}var cmp=0;if(type==="number"){cmp=(parseFloat(aRaw)||0)-(parseFloat(bRaw)||0);}else{cmp=String(aRaw).localeCompare(String(bRaw),"de",{sensitivity:"base"});}return ascending?cmp:-cmp;});rows.forEach(function(row){tbody.appendChild(row);});}document.querySelectorAll(".ddm-api-table-ewig.ddm-api-table-sortable").forEach(function(table){table.querySelectorAll("thead th[data-ddm-sort-type]").forEach(function(th,colIndex){th.addEventListener("click",function(){sortByHeader(th,table,colIndex);});th.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();sortByHeader(th,table,colIndex);}});});});})();</script>
JS;
    }, 21);
}

function ddm_api_sort_value_string(string $value): string
{
    return mb_strtolower(trim($value));
}

function ddm_api_year_filter_html(string $paramName, array $jahre, int $selected, bool $clearRennen = false): string
{
    ddm_api_enqueue_filter_script();

    $html = '<div class="ddm-api-filter">';
    $html .= '<label for="' . esc_attr($paramName) . '">Jahr</label>';
    $html .= '<select id="' . esc_attr($paramName) . '" class="ddm-api-select" data-ddm-param="' . esc_attr($paramName) . '"';
    if ($clearRennen) {
        $html .= ' data-ddm-clear-rennen="1"';
    }
    $html .= '>';

    if ($jahre === []) {
        $html .= '<option value="' . (int)$selected . '" selected>' . (int)$selected . '</option>';
    } else {
        foreach ($jahre as $j) {
            $j = (int)$j;
            $html .= '<option value="' . $j . '"' . selected($selected, $j, false) . '>' . $j . '</option>';
        }
    }

    $html .= '</select></div>';

    return $html;
}

function ddm_api_rennen_filter_html(string $paramName, array $rennen, int $selectedRennenId): string
{
    ddm_api_enqueue_filter_script();

    $html = '<div class="ddm-api-filter ddm-api-filter-rennen">';
    $html .= '<label for="' . esc_attr($paramName) . '">Rennen</label>';
    $html .= '<select id="' . esc_attr($paramName) . '" class="ddm-api-select" data-ddm-param="' . esc_attr($paramName) . '"';
    if ($rennen === []) {
        $html .= ' disabled';
    }
    $html .= '>';

    if ($rennen === []) {
        $html .= '<option>Keine abgeschlossenen Rennen</option>';
    } else {
        foreach ($rennen as $r) {
            $id = (int)($r['id'] ?? 0);
            $datum = isset($r['datum']) ? gmdate('d.m.Y', strtotime((string)$r['datum'])) : '';
            $ort = (string)($r['ort'] ?? '');
            $label = trim($datum . ' – ' . $ort, ' –');
            $html .= '<option value="' . $id . '"' . selected($selectedRennenId, $id, false) . '>'
                . esc_html($label) . '</option>';
        }
    }

    $html .= '</select></div>';

    return $html;
}

function ddm_api_filters_html(string $html): string
{
    return '<div class="ddm-api-filters">' . $html . '</div>';
}

function ddm_api_pdf_download_html(string $endpoint, string $search, string $label = 'Als PDF herunterladen'): string
{
    $url = ddm_api_public_base_url() . '/' . ltrim($endpoint, '/');
    if ($search !== '') {
        $url .= '?q=' . rawurlencode($search);
    }

    return '<div class="ddm-api-filter ddm-api-filter-pdf">'
        . '<a href="' . esc_url($url) . '" class="ddm-api-pdf-btn" target="_blank" rel="noopener">'
        . esc_html($label)
        . '</a></div>';
}

function ddm_api_search_filter_html(string $paramName, string $value, string $placeholder): string
{
    ddm_api_enqueue_filter_script();

    $actionUrl = ddm_api_current_page_url();
    $resetUrl = remove_query_arg($paramName, $actionUrl);

    $html = '<form method="get" action="' . esc_url($actionUrl) . '" class="ddm-api-search-form">';
    $html .= '<div class="ddm-api-filter ddm-api-filter-search">';
    $html .= '<label for="' . esc_attr($paramName) . '">Suchen</label>';
    $html .= '<div class="ddm-api-search-row">';
    $html .= '<input type="search" id="' . esc_attr($paramName) . '" name="' . esc_attr($paramName) . '"'
        . ' class="ddm-api-search-input" value="' . esc_attr($value) . '"'
        . ' placeholder="' . esc_attr($placeholder) . '">';
    $html .= '<button type="submit" class="ddm-api-search-btn">Suchen</button>';
    if ($value !== '') {
        $html .= '<a href="' . esc_url($resetUrl) . '" class="ddm-api-search-reset">Zurücksetzen</a>';
    }
    $html .= '</div></div></form>';

    return $html;
}

function ddm_api_base_url(): string
{
    if (defined('DDM_API_URL') && is_string(DDM_API_URL) && DDM_API_URL !== '') {
        return rtrim(DDM_API_URL, '/');
    }

    foreach (['DDM_API_URL'] as $key) {
        $env = getenv($key);
        if (is_string($env) && $env !== '') {
            return rtrim($env, '/');
        }
        if (!empty($_ENV[$key]) && is_string($_ENV[$key])) {
            return rtrim($_ENV[$key], '/');
        }
        if (!empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
            return rtrim($_SERVER[$key], '/');
        }
    }

    $configPath = WPMU_PLUGIN_DIR . '/ddm-config/config.php';
    if (is_readable($configPath)) {
        $fromFile = include $configPath;
        if (is_string($fromFile) && $fromFile !== '') {
            return rtrim($fromFile, '/');
        }
        if (is_array($fromFile) && !empty($fromFile['api_url']) && is_string($fromFile['api_url'])) {
            return rtrim($fromFile['api_url'], '/');
        }
    }

    return ddm_api_default_base_url();
}

function ddm_api_public_base_url(): string
{
    if (defined('DDM_API_PUBLIC_URL') && is_string(DDM_API_PUBLIC_URL) && DDM_API_PUBLIC_URL !== '') {
        return rtrim(DDM_API_PUBLIC_URL, '/');
    }

    foreach (['DDM_API_PUBLIC_URL'] as $key) {
        $env = getenv($key);
        if (is_string($env) && $env !== '') {
            return rtrim($env, '/');
        }
        if (!empty($_ENV[$key]) && is_string($_ENV[$key])) {
            return rtrim($_ENV[$key], '/');
        }
        if (!empty($_SERVER[$key]) && is_string($_SERVER[$key])) {
            return rtrim($_SERVER[$key], '/');
        }
    }

    return ddm_api_base_url();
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

function ddm_api_error_html(array $data): string
{
    ddm_api_enqueue_assets();

    return '<div class="ddm-api-error">'
        . esc_html((string)$data['error'])
        . (isset($data['url']) ? '<br><small>' . esc_html((string)$data['url']) . '</small>' : '')
        . '</div>';
}

function ddm_api_table_start(array $headers, string $caption = '', string $tableClass = '', bool $sortable = false): string
{
    $class = 'ddm-api-table' . ($tableClass !== '' ? ' ' . esc_attr($tableClass) : '');
    if ($sortable) {
        $class .= ' ddm-api-table-sortable';
    }
    $html = '<div class="ddm-api-table-wrap"><table class="' . $class . '" data-ddm-table="1">';
    if ($caption !== '') {
        $html .= '<caption class="screen-reader-text">' . esc_html($caption) . '</caption>';
    }
    $html .= '<thead><tr>';
    foreach ($headers as $header) {
        $thClass = '';
        $label = '';
        $sortType = '';
        if (is_array($header)) {
            $thClass = isset($header['class']) ? ' class="' . esc_attr($header['class']) . '"' : '';
            $label = (string)($header['label'] ?? '');
            $sortType = (string)($header['sort'] ?? '');
        } else {
            $label = (string)$header;
        }

        if ($sortable && $sortType !== '') {
            $html .= '<th' . $thClass . ' data-ddm-sort-type="' . esc_attr($sortType) . '" aria-sort="none" scope="col" tabindex="0" role="columnheader">';
            $html .= esc_html($label);
            $html .= '<span class="ddm-api-sort-indicator" aria-hidden="true"></span>';
            $html .= '</th>';
        } else {
            $html .= '<th' . $thClass . '>' . esc_html($label) . '</th>';
        }
    }
    $html .= '</tr></thead><tbody>';

    return $html;
}

function ddm_api_table_end(bool $scrollHint = false): string
{
    $html = '</tbody></table>';
    if ($scrollHint) {
        $html .= '<p class="ddm-api-scroll-hint">← Tabelle horizontal scrollen →</p>';
    }

    return $html . '</div>';
}

function ddm_api_status_badge(string $status): string
{
    $labels = [
        'beendet' => 'Beendet',
        'heute' => 'Heute',
        'bevorstehend' => 'Bevorstehend',
        'vergangen' => 'Vergangen',
    ];
    $label = $labels[$status] ?? ucfirst($status);

    return '<span class="ddm-api-badge ddm-api-badge-' . esc_attr($status) . '">'
        . esc_html($label) . '</span>';
}

function ddm_api_render_renntermine(array $data): string
{
    ddm_api_enqueue_assets();
    $html = '<div class="ddm-api-wrap ddm-api-wide ddm-api-renntermine">';
    $html .= ddm_api_card_start('Renntermine ' . (int)($data['jahr'] ?? gmdate('Y')));

    if (!empty($data['saison_abgeschlossen'])) {
        $html .= '<p class="ddm-api-lead"><span class="ddm-api-badge ddm-api-badge-abgeschlossen">Saison abgeschlossen</span></p>';
    } elseif (!empty($data['naechstes_rennen'])) {
        $n = $data['naechstes_rennen'];
        $html .= '<p class="ddm-api-lead"><strong>Nächstes Rennen:</strong> '
            . esc_html((string)($n['datum_formatiert'] ?? ''))
            . ' ' . esc_html((string)($n['zeit'] ?? ''))
            . ' – ' . esc_html((string)($n['ort'] ?? ''))
            . ' (' . esc_html((string)($n['tage_label'] ?? '')) . ')</p>';
    } elseif (!empty($data['message'])) {
        $html .= '<p class="ddm-api-lead">' . esc_html((string)$data['message']) . '</p>';
    }

    $termine = $data['termine'] ?? [];
    if ($termine === []) {
        $html .= '<p class="ddm-api-lead">Keine Termine vorhanden.</p>' . ddm_api_card_end() . '</div>';
        return $html;
    }

    $html .= ddm_api_table_start(
        ['Datum', 'Zeit', 'Ort', ['label' => 'Status', 'class' => 'center'], ['label' => 'Tage bis', 'class' => 'center']],
        'Renntermine ' . (int)($data['jahr'] ?? gmdate('Y'))
    );

    foreach ($termine as $row) {
        $rowClass = !empty($row['ist_naechstes']) ? ' class="ddm-row-next"' : '';
        $status = (string)($row['status'] ?? '');
        $tageLabel = $row['tage_label'] ?? '–';

        $html .= '<tr' . $rowClass . '>';
        $html .= '<td>' . esc_html((string)($row['datum_formatiert'] ?? '')) . '</td>';
        $html .= '<td>' . esc_html((string)($row['zeit'] ?? '')) . '</td>';
        $html .= '<td>' . esc_html((string)($row['ort'] ?? '')) . '</td>';
        $html .= '<td class="center">' . ddm_api_status_badge($status) . '</td>';
        $html .= '<td class="center">' . esc_html((string)$tageLabel) . '</td>';
        $html .= '</tr>';
    }

    $html .= ddm_api_table_end() . ddm_api_card_end() . '</div>';

    return $html;
}

function ddm_api_gesamtwertung_apply_ranks(array $standings): array
{
    usort($standings, static function (array $a, array $b): int {
        $punkteA = (int)($a['punkte_gesamt'] ?? 0);
        $punkteB = (int)($b['punkte_gesamt'] ?? 0);
        if ($punkteA !== $punkteB) {
            return $punkteB <=> $punkteA;
        }

        return ((int)($a['platz_sum'] ?? 0)) <=> ((int)($b['platz_sum'] ?? 0));
    });

    $platz = 1;
    $letztePunkte = null;
    $letztePlatzSum = null;
    $offset = 0;

    foreach ($standings as &$row) {
        $punkte = (int)($row['punkte_gesamt'] ?? 0);
        $platzSum = (int)($row['platz_sum'] ?? 0);

        if ($letztePunkte !== null && (
            $punkte < $letztePunkte
            || ($punkte === $letztePunkte && $platzSum > $letztePlatzSum)
        )) {
            $platz += 1 + $offset;
            $offset = 0;
        } elseif ($letztePunkte !== null
            && $punkte === $letztePunkte
            && $platzSum === $letztePlatzSum
        ) {
            $offset++;
        }

        $row['rang'] = $platz;
        $letztePunkte = $punkte;
        $letztePlatzSum = $platzSum;
    }
    unset($row);

    return $standings;
}

function ddm_api_render_gesamtwertung(array $data): string
{
    ddm_api_enqueue_assets();

    $orte = $data['orte'] ?? [];
    $standings = $data['standings'] ?? [];
    $jahr = (int)($data['jahr'] ?? gmdate('Y'));
    $jahre = $data['jahre'] ?? [];

    $html = '<div class="ddm-api-wrap ddm-api-wide ddm-api-gesamtwertung">';
    $html .= ddm_api_card_start('Gesamtwertung ' . $jahr);
    $html .= ddm_api_filters_html(ddm_api_year_filter_html('ddm_gw_jahr', $jahre, $jahr));

    if ($standings === []) {
        $html .= '<p class="ddm-api-lead">Für ' . esc_html((string)$jahr) . ' liegen noch keine Wertungsdaten vor.</p>';
        $html .= ddm_api_card_end() . '</div>';
        return $html;
    }

    $standings = ddm_api_gesamtwertung_apply_ranks($standings);

    $headers = [
        ['label' => 'Pos', 'class' => 'center ddm-sticky-col ddm-col-compact'],
        ['label' => 'Fahrer', 'class' => 'ddm-col-text ddm-sticky-col-2'],
    ];
    foreach ($orte as $ort) {
        $headers[] = ['label' => (string)($ort['name'] ?? ''), 'class' => 'center ddm-col-compact'];
    }
    $headers[] = ['label' => 'Punkte', 'class' => 'num ddm-col-compact ddm-punkte-col'];

    $html .= ddm_api_table_start($headers, 'Gesamtwertung ' . $jahr, 'ddm-api-table-gesamt');

    foreach ($standings as $row) {
        $rang = (int)($row['rang'] ?? 0);
        $rowClass = match ($rang) {
            1 => ' class="ddm-row-top1"',
            2 => ' class="ddm-row-top2"',
            3 => ' class="ddm-row-top3"',
            default => '',
        };

        $rennenByOrt = [];
        foreach ($row['rennen'] ?? [] as $rennen) {
            $rennenByOrt[(int)($rennen['ort_id'] ?? 0)] = $rennen;
        }

        $html .= '<tr' . $rowClass . '>';
        $html .= '<td class="center ddm-sticky-col ddm-col-compact">' . ddm_api_pos_html($rang) . '</td>';
        $html .= '<td class="ddm-col-text ddm-sticky-col-2">' . esc_html((string)($row['name'] ?? '')) . '</td>';

        foreach ($orte as $ort) {
            $ortId = (int)($ort['id'] ?? 0);
            $cell = $rennenByOrt[$ortId] ?? null;
            if ($cell !== null && $cell['pos'] !== null) {
                $cellHtml = '[' . (int)$cell['pos'] . '] ' . (int)$cell['punkte'];
            } else {
                $cellHtml = '–';
            }
            $html .= '<td class="center ddm-col-compact">' . esc_html($cellHtml) . '</td>';
        }

        $html .= '<td class="num ddm-punkte-col"><strong>' . esc_html((string)(int)($row['punkte_gesamt'] ?? 0)) . '</strong></td>';
        $html .= '</tr>';
    }

    $html .= ddm_api_table_end(true) . ddm_api_card_end() . '</div>';

    return $html;
}

function ddm_api_render_ewige_wertung(array $data): string
{
    ddm_api_enqueue_assets();
    ddm_api_enqueue_ewige_sort_script();

    $search = trim((string)($data['q'] ?? ''));
    $total = (int)($data['total'] ?? 0);
    $count = (int)($data['count'] ?? 0);

    $html = '<div class="ddm-api-wrap ddm-api-wide ddm-api-ewige-wertung">';
    $html .= ddm_api_card_start('Ewige Wertung');

    $standings = $data['standings'] ?? [];
    $filterHtml = ddm_api_search_filter_html('ddm_ew_q', $search, 'Vorname, Nachname oder Team');
    if ($standings !== []) {
        $filterHtml .= ddm_api_pdf_download_html('ewige_wertung_pdf.php', $search);
    }
    $html .= ddm_api_filters_html($filterHtml);

    if ($search !== '') {
        $html .= '<p class="ddm-api-lead ddm-api-search-meta">'
            . esc_html((string)$count) . ' Treffer für „'
            . esc_html($search) . '“'
            . ($total > 0 ? ' (von ' . esc_html((string)$total) . ' Fahrern)' : '')
            . '</p>';
    }

    if ($standings === []) {
        $html .= '<p class="ddm-api-lead">'
            . ($search !== '' ? 'Keine Fahrer gefunden.' : 'Noch keine Ergebnisse vorhanden.')
            . '</p>';
        $html .= ddm_api_card_end() . '</div>';
        return $html;
    }

    $html .= ddm_api_table_start([
        ['label' => 'Pos', 'class' => 'center ddm-sticky-col ddm-col-compact', 'sort' => 'number'],
        ['label' => 'Fahrer', 'class' => 'ddm-col-text ddm-sticky-col-2', 'sort' => 'text'],
        ['label' => 'Team', 'class' => 'ddm-col-text ddm-hide-mobile', 'sort' => 'text'],
        ['label' => 'Saisons', 'class' => 'num ddm-col-compact ddm-hide-mobile', 'sort' => 'number'],
        ['label' => 'Erste', 'class' => 'center ddm-col-compact ddm-hide-mobile ddm-hide-wide', 'sort' => 'number'],
        ['label' => 'Letzte', 'class' => 'center ddm-col-compact ddm-hide-mobile ddm-hide-wide', 'sort' => 'number'],
        ['label' => 'Rennen', 'class' => 'num ddm-col-compact', 'sort' => 'number'],
        ['label' => '1.', 'class' => 'num ddm-col-compact ddm-col-group-stats', 'sort' => 'number'],
        ['label' => '2.', 'class' => 'num ddm-col-compact', 'sort' => 'number'],
        ['label' => '3.', 'class' => 'num ddm-col-compact', 'sort' => 'number'],
        ['label' => 'Punkte', 'class' => 'num ddm-col-compact ddm-punkte-col', 'sort' => 'number'],
        ['label' => 'Ø/Rennen', 'class' => 'num ddm-col-compact ddm-hide-mobile', 'sort' => 'number'],
        ['label' => 'Titel', 'class' => 'ddm-col-titel', 'sort' => 'number'],
    ], 'Ewige Wertung', 'ddm-api-table-ewig', true);

    foreach ($standings as $row) {
        $rang = (int)($row['rang'] ?? 0);
        $rowClass = match ($rang) {
            1 => ' class="ddm-row-top1"',
            2 => ' class="ddm-row-top2"',
            3 => ' class="ddm-row-top3"',
            default => '',
        };
        $titelSort = (int)($row['meistertitel'] ?? 0) * 10000
            + (int)($row['vizetitel'] ?? 0) * 100
            + (int)($row['dritte_titel'] ?? 0);

        $html .= '<tr' . $rowClass . '>';
        $html .= '<td class="center ddm-sticky-col ddm-col-compact" data-sort-value="' . esc_attr((string)$rang) . '">'
            . ddm_api_pos_html($rang) . '</td>';
        $html .= '<td class="ddm-col-text ddm-sticky-col-2" data-sort-value="' . esc_attr(ddm_api_sort_value_string((string)($row['name'] ?? ''))) . '">'
            . esc_html((string)($row['name'] ?? '')) . '</td>';
        $html .= '<td class="ddm-col-text ddm-hide-mobile" data-sort-value="' . esc_attr(ddm_api_sort_value_string((string)($row['team'] ?? ''))) . '">'
            . esc_html((string)($row['team'] ?? '–')) . '</td>';
        $html .= '<td class="num ddm-col-compact ddm-hide-mobile" data-sort-value="' . esc_attr((string)(int)($row['saisons'] ?? 0)) . '">'
            . esc_html((string)(int)($row['saisons'] ?? 0)) . '</td>';
        $html .= '<td class="center ddm-col-compact ddm-hide-mobile ddm-hide-wide" data-sort-value="' . esc_attr((string)(int)($row['erste_saison'] ?? 0)) . '">'
            . esc_html((string)(int)($row['erste_saison'] ?? 0)) . '</td>';
        $html .= '<td class="center ddm-col-compact ddm-hide-mobile ddm-hide-wide" data-sort-value="' . esc_attr((string)(int)($row['letzte_saison'] ?? 0)) . '">'
            . esc_html((string)(int)($row['letzte_saison'] ?? 0)) . '</td>';
        $html .= '<td class="num ddm-col-compact" data-sort-value="' . esc_attr((string)(int)($row['rennen'] ?? 0)) . '">'
            . esc_html((string)(int)($row['rennen'] ?? 0)) . '</td>';
        $html .= '<td class="num ddm-col-compact ddm-col-group-stats" data-sort-value="' . esc_attr((string)(int)($row['siege'] ?? 0)) . '">'
            . esc_html((string)(int)($row['siege'] ?? 0)) . '</td>';
        $html .= '<td class="num ddm-col-compact" data-sort-value="' . esc_attr((string)(int)($row['zweite'] ?? 0)) . '">'
            . esc_html((string)(int)($row['zweite'] ?? 0)) . '</td>';
        $html .= '<td class="num ddm-col-compact" data-sort-value="' . esc_attr((string)(int)($row['dritte'] ?? 0)) . '">'
            . esc_html((string)(int)($row['dritte'] ?? 0)) . '</td>';
        $html .= '<td class="num ddm-col-compact ddm-punkte-col" data-sort-value="' . esc_attr((string)(int)($row['punkte'] ?? 0)) . '"><strong>'
            . esc_html((string)(int)($row['punkte'] ?? 0)) . '</strong></td>';
        $html .= '<td class="num ddm-col-compact ddm-hide-mobile" data-sort-value="' . esc_attr((string)(float)($row['punkte_pro_rennen'] ?? 0)) . '">'
            . esc_html(number_format((float)($row['punkte_pro_rennen'] ?? 0), 2, ',', '.')) . '</td>';
        $html .= '<td class="ddm-col-titel" data-sort-value="' . esc_attr((string)$titelSort) . '">'
            . ddm_api_titel_html($row) . '</td>';
        $html .= '</tr>';
    }

    $html .= ddm_api_table_end(true) . ddm_api_card_end() . '</div>';

    return $html;
}

function ddm_api_render_rennergebnisse(array $data): string
{
    ddm_api_enqueue_assets();

    $jahr = (int)($data['jahr'] ?? gmdate('Y'));
    $jahre = $data['jahre'] ?? [];
    $rennen = $data['rennen'] ?? [];
    $rennenId = (int)($data['rennen_id'] ?? 0);

    $html = '<div class="ddm-api-wrap ddm-api-wide ddm-api-rennergebnisse">';
    $html .= ddm_api_card_start('Rennergebnisse');
    $html .= ddm_api_filters_html(
        ddm_api_year_filter_html('ddm_rg_jahr', $jahre, $jahr, true)
        . ddm_api_rennen_filter_html('ddm_rg_rennen', $rennen, $rennenId)
    );

    $info = $data['rennen_info'] ?? null;
    if (is_array($info)) {
        $html .= '<p class="ddm-api-lead"><strong>'
            . esc_html((string)($info['RoName'] ?? '')) . '</strong> – '
            . esc_html(isset($info['RennDatum']) ? gmdate('d.m.Y', strtotime((string)$info['RennDatum'])) : '')
            . ' (Starter: ' . esc_html((string)(int)($info['Starter'] ?? 0)) . ')</p>';
    }

    $ergebnisse = $data['ergebnisse'] ?? [];
    if ($ergebnisse === []) {
        if ($rennen === []) {
            $html .= '<p class="ddm-api-lead">Für ' . esc_html((string)$jahr) . ' sind noch keine abgeschlossenen Rennen vorhanden.</p>';
        } else {
            $html .= '<p class="ddm-api-lead">Keine Ergebnisse vorhanden.</p>';
        }
        $html .= ddm_api_card_end() . '</div>';
        return $html;
    }

    $html .= ddm_api_table_start([
        ['label' => 'Pos', 'class' => 'center ddm-sticky-col ddm-col-compact'],
        ['label' => 'Fahrer', 'class' => 'ddm-col-text ddm-sticky-col-2'],
        ['label' => 'Team', 'class' => 'ddm-col-text ddm-hide-mobile'],
        ['label' => 'Punkte', 'class' => 'num ddm-punkte-col'],
        ['label' => 'Nettozeit', 'class' => 'ddm-col-zeit'],
        ['label' => 'Reifen', 'class' => 'num ddm-hide-mobile'],
        ['label' => 'Endzeit', 'class' => 'ddm-col-zeit'],
    ], 'Rennergebnisse', 'ddm-api-table-results');

    foreach ($ergebnisse as $row) {
        $pos = (int)($row['pos'] ?? 0);
        $rowClass = match ($pos) {
            1 => ' class="ddm-row-top1"',
            2 => ' class="ddm-row-top2"',
            3 => ' class="ddm-row-top3"',
            default => '',
        };
        $ausfall = !empty($row['ausfall']);

        $html .= '<tr' . $rowClass . '>';
        $html .= '<td class="center ddm-sticky-col ddm-col-compact">' . ddm_api_pos_html($pos) . '</td>';
        $html .= '<td class="ddm-col-text ddm-sticky-col-2">' . esc_html((string)($row['name'] ?? '')) . '</td>';
        $html .= '<td class="ddm-col-text ddm-hide-mobile">' . esc_html((string)($row['team'] ?? '–')) . '</td>';
        $html .= '<td class="num ddm-punkte-col"><strong>' . esc_html((string)(int)($row['punkte'] ?? 0)) . '</strong></td>';
        $html .= '<td class="ddm-col-zeit">' . esc_html((string)($row['zeit'] ?? '–')) . '</td>';
        $html .= '<td class="num ddm-hide-mobile">' . ($ausfall ? '–' : esc_html((string)(int)($row['reifen'] ?? 0))) . '</td>';
        $html .= '<td class="ddm-col-zeit">' . esc_html((string)($row['gzeit'] ?? '–')) . '</td>';
        $html .= '</tr>';
    }

    $html .= ddm_api_table_end(true) . ddm_api_card_end() . '</div>';

    return $html;
}

add_shortcode('ddm_renntermine', function (): string {
    $jahr = (int)gmdate('Y');
    $data = ddm_api_fetch('renntermine.php?jahr=' . rawurlencode((string)$jahr));

    if (isset($data['error'])) {
        return ddm_api_error_html($data);
    }

    return ddm_api_render_renntermine($data);
});

add_shortcode('ddm_gesamtwertung', function (array $atts): string {
    $aktuellesJahr = (string)gmdate('Y');
    $atts = shortcode_atts(['jahr' => $aktuellesJahr], $atts, 'ddm_gesamtwertung');

    $gwJahr = ddm_api_query_param('ddm_gw_jahr');
    $jahr = $gwJahr !== '' ? (int)$gwJahr : (int)$atts['jahr'];

    $data = ddm_api_fetch('gesamtwertung.php?jahr=' . rawurlencode((string)$jahr));

    if (isset($data['error'])) {
        return ddm_api_error_html($data);
    }

    return ddm_api_render_gesamtwertung($data);
});

add_shortcode('ddm_ewige_wertung', function (): string {
    $search = ddm_api_query_param('ddm_ew_q');

    $endpoint = 'ewige_wertung.php';
    if ($search !== '') {
        $endpoint .= '?q=' . rawurlencode($search);
    }

    $data = ddm_api_fetch($endpoint);

    if (isset($data['error'])) {
        return ddm_api_error_html($data);
    }

    return ddm_api_render_ewige_wertung($data);
});

add_shortcode('ddm_rennergebnisse', function (array $atts): string {
    $aktuellesJahr = (string)gmdate('Y');
    $atts = shortcode_atts([
        'jahr' => $aktuellesJahr,
        'rennen' => '',
    ], $atts, 'ddm_rennergebnisse');

    $rgJahr = ddm_api_query_param('ddm_rg_jahr');
    $jahr = $rgJahr !== '' ? (int)$rgJahr : (int)$atts['jahr'];

    $endpoint = 'rennergebnisse.php?jahr=' . rawurlencode((string)$jahr);

    $rgRennen = ddm_api_query_param('ddm_rg_rennen');
    if ($rgRennen !== '') {
        $endpoint .= '&rennen=' . rawurlencode((string)(int)$rgRennen);
    } elseif ($atts['rennen'] !== '') {
        $endpoint .= '&rennen=' . rawurlencode($atts['rennen']);
    }

    $data = ddm_api_fetch($endpoint);

    if (isset($data['error'])) {
        return ddm_api_error_html($data);
    }

    return ddm_api_render_rennergebnisse($data);
});
