<?php
// Haalt speelgoed (met foto's en onderdelen) en nieuwsberichten op van de oude WordPress-site.
//
//   php bin/import-wordpress.php                     → van https://speelotheekmm.com
//   php bin/import-wordpress.php https://andere.site
//   php bin/import-wordpress.php --zonder-fotos      → sneller, zonder foto's
//
// Mag vaker gedraaid worden: bestaand speelgoed (zelfde code) en bestaande berichten worden
// niet dubbel toegevoegd. Bij bestaand speelgoed worden alleen lege velden en een ontbrekende foto aangevuld.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Alleen vanaf de commandline te gebruiken.\n");
}
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$withImages = !in_array('--zonder-fotos', $args, true);
$site = rtrim(current(array_filter($args, fn($a) => str_starts_with($a, 'http'))) ?: 'https://speelotheekmm.com', '/');

function fetch(string $url): string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 60,
            CURLOPT_USERAGENT => 'Speelotheek-import/1.0']);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($body === false || $status >= 400) {
            throw new RuntimeException("Ophalen mislukt ($status $error): $url");
        }
        return $body;
    }
    $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 60, 'user_agent' => 'Speelotheek-import/1.0']]));
    if ($body === false) {
        throw new RuntimeException("Ophalen mislukt: $url");
    }
    return $body;
}

function fetch_json(string $url): array
{
    $data = json_decode(fetch($url), true);
    if (!is_array($data)) {
        throw new RuntimeException("Geen geldige JSON: $url");
    }
    return $data;
}

/** HTML uit WordPress → platte tekst met alinea's. */
function html_to_text(string $html): string
{
    $html = preg_replace('~<(script|style)[^>]*>.*?</\1>~is', '', $html);
    $html = preg_replace('~<br\s*/?>~i', "\n", $html);
    $html = preg_replace('~</(p|h\d|li|div|figure|ul|ol)>~i', "\n\n", $html);
    $html = preg_replace('~<li[^>]*>~i', '- ', $html);
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace("/[ \t\x{a0}]+/u", ' ', $text);
    $text = preg_replace("/ *\n */", "\n", $text);
    $text = preg_replace("/\n{3,}/", "\n\n", $text);
    return trim(str_replace("\n\n- ", "\n- ", $text));
}

function plain(string $html): string
{
    return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
}

function download_image(string $url, string $dir, string $prefix): ?string
{
    try {
        return store_image(fetch($url), $dir, $prefix);
    } catch (RuntimeException $e) {
        echo "  ! foto overgeslagen ($prefix): {$e->getMessage()}\n";
        return null;
    }
}

/** Kies de 600px-versie van een WooCommerce-foto als die er is (scheelt ruimte), anders het origineel. */
function best_image_url(array $image): string
{
    if (preg_match('~(\S+)\s+600w~', $image['thumbnail_srcset'] ?? '', $m)) {
        return $m[1];
    }
    return $image['src'];
}

// ---------------------------------------------------------------- speelgoed
echo "Speelgoed ophalen van $site …\n";
$products = [];
for ($page = 1; ; $page++) {
    $batch = fetch_json("$site/wp-json/wc/store/v1/products?per_page=100&page=$page");
    $products = array_merge($products, $batch);
    if (count($batch) < 100) break;
}
echo count($products) . " gevonden.\n";

$added = $updated = $photos = 0;
foreach ($products as $p) {
    $attributes = [];
    foreach ($p['attributes'] ?? [] as $a) {
        $attributes[$a['name']] = array_map(fn($t) => plain($t['name']), $a['terms'] ?? []);
    }
    $code = strtoupper(plain($p['short_description'] ?? '')) ?: ($attributes['Code'][0] ?? '') ?: 'WP-' . $p['id'];
    $code = mb_substr(preg_replace('/\s+/', '', $code), 0, 20);
    $toy = [
        'code' => $code,
        'name' => plain($p['name']),
        'category' => isset($p['categories'][0]) ? plain($p['categories'][0]['name']) : null,
        'description' => html_to_text($p['description'] ?? '') ?: null,
        'parts' => isset($attributes['Onderdelen']) ? implode("\n", $attributes['Onderdelen']) : null,
    ];
    $existing = q_one('SELECT * FROM toys WHERE code = ?', [$code]);
    $imageUrl = $p['images'][0] ?? null;

    if ($existing === null) {
        $image = ($withImages && $imageUrl) ? download_image(best_image_url($imageUrl), 'speelgoed', $code) : null;
        q('INSERT INTO toys (code, name, category, description, parts, image) VALUES (?, ?, ?, ?, ?, ?)',
          [$toy['code'], $toy['name'], $toy['category'], $toy['description'], $toy['parts'], $image]);
        $added++;
        $photos += $image ? 1 : 0;
    } else {
        $changes = [];
        foreach (['category', 'description', 'parts'] as $field) {
            if (($existing[$field] ?? null) === null && $toy[$field] !== null) {
                $changes[$field] = $toy[$field];
            }
        }
        if ($withImages && !$existing['image'] && $imageUrl && ($image = download_image(best_image_url($imageUrl), 'speelgoed', $code))) {
            $changes['image'] = $image;
            $photos++;
        }
        if ($changes) {
            $set = implode(', ', array_map(fn($f) => "$f = ?", array_keys($changes)));
            q("UPDATE toys SET $set WHERE id = ?", [...array_values($changes), $existing['id']]);
            $updated++;
        }
    }
}
echo "Speelgoed: $added toegevoegd, $updated aangevuld, $photos foto's opgeslagen.\n";

// ---------------------------------------------------------------- nieuws
echo "Nieuwsberichten ophalen …\n";
$posts = fetch_json("$site/wp-json/wp/v2/posts?per_page=100&_embed=wp:featuredmedia");
$newsAdded = 0;
foreach ($posts as $post) {
    $title = plain($post['title']['rendered']);
    $date = substr($post['date'], 0, 10);
    if (q_one('SELECT id FROM news WHERE title = ? AND published_on = ?', [$title, $date])) {
        continue;
    }
    $html = $post['content']['rendered'];
    $imageUrl = $post['_embedded']['wp:featuredmedia'][0]['source_url'] ?? null;
    if (!$imageUrl && preg_match('~<img[^>]+src="([^"]+)"~i', $html, $m)) {
        $imageUrl = html_entity_decode($m[1]);
    }
    $body = html_to_text($html);
    $image = ($withImages && $imageUrl) ? download_image(preg_replace('/\?.*$/', '', $imageUrl), 'nieuws', $title) : null;
    q('INSERT INTO news (title, body, published_on, image) VALUES (?, ?, ?, ?)', [$title, $body ?: $title, $date, $image]);
    $newsAdded++;
}
echo "Nieuws: $newsAdded berichten toegevoegd.\nKlaar.\n";
