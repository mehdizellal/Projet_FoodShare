<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$filters = [];
foreach (['q', 'location', 'category', 'sort', 'lat', 'lng'] as $key) {
    $filters[$key] = is_string($_GET[$key] ?? null) ? substr($_GET[$key], 0, 200) : '';
}
foreach (['availability', 'provider'] as $key) {
    $values = $_GET[$key] ?? [];
    $filters[$key] = array_values(array_filter(is_array($values) ? $values : [$values], 'is_string'));
}
$offers = fs_filter_offers(fs_offers(), $filters);
$total = count($offers);
$pages = max(1, (int) ceil($total / 6));
$page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));
fs_json(['offers' => array_slice($offers, ($page - 1) * 6, 6), 'total' => $total, 'page' => $page, 'pages' => $pages, 'demo' => !fs_is_database_available()]);
