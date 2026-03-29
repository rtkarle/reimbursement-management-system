<?php
/**
 * Currency & Country API helpers
 *
 * - getCountriesWithCurrencies(): fetches from restcountries.com, cached 24h in DB
 * - getExchangeRates(base): fetches from exchangerate-api.com, cached 1h in DB
 * - convertAmount(amount, from, to): converts using cached rates
 */
require_once __DIR__ . '/../config/db.php';

/**
 * Fetch countries + currencies from restcountries.com.
 * Returns array of ['country' => ..., 'currency_code' => ..., 'currency_name' => ...]
 * Cached in DB for 24 hours.
 */
function getCountriesWithCurrencies(): array {
    $db = getDB();

    // Check DB cache (reuse currency_cache table with base='countries')
    $row = $db->prepare("SELECT rates_json, fetched_at FROM currency_cache WHERE base = 'countries'");
    $row->execute();
    $cached = $row->fetch();

    if ($cached && (time() - strtotime($cached['fetched_at'])) < 86400) {
        return json_decode($cached['rates_json'], true) ?? [];
    }

    // Fetch from API
    $url  = 'https://restcountries.com/v3.1/all?fields=name,currencies';
    $json = @file_get_contents($url);
    if (!$json) return [];

    $raw     = json_decode($json, true) ?? [];
    $results = [];

    foreach ($raw as $country) {
        $countryName = $country['name']['common'] ?? '';
        $currencies  = $country['currencies'] ?? [];
        foreach ($currencies as $code => $info) {
            $results[] = [
                'country'       => $countryName,
                'currency_code' => $code,
                'currency_name' => $info['name'] ?? $code,
                'currency_symbol' => $info['symbol'] ?? $code,
            ];
        }
    }

    // Sort by country name
    usort($results, fn($a, $b) => strcmp($a['country'], $b['country']));

    // Cache in DB
    $json = json_encode($results);
    $db->prepare("INSERT INTO currency_cache (base, rates_json) VALUES ('countries', ?)
                  ON DUPLICATE KEY UPDATE rates_json = ?, fetched_at = NOW()")
       ->execute([$json, $json]);

    return $results;
}

/**
 * Get unique currency codes + names for a <select> dropdown.
 */
function getCurrencyOptions(): array {
    $all  = getCountriesWithCurrencies();
    $seen = [];
    $opts = [];
    foreach ($all as $row) {
        $code = $row['currency_code'];
        if (!isset($seen[$code])) {
            $seen[$code] = true;
            $opts[$code] = $row['currency_name'] . ' (' . $code . ')';
        }
    }
    ksort($opts);
    return $opts;
}

/**
 * Fetch exchange rates for a base currency.
 * Cached in DB for 1 hour.
 *
 * @return array{base: string, rates: array<string,float>}|null
 */
function getExchangeRates(string $base = 'USD'): ?array {
    $base = strtoupper($base);
    $db   = getDB();

    $row = $db->prepare("SELECT rates_json, fetched_at FROM currency_cache WHERE base = ?");
    $row->execute([$base]);
    $cached = $row->fetch();

    if ($cached && (time() - strtotime($cached['fetched_at'])) < 3600) {
        return json_decode($cached['rates_json'], true);
    }

    $url  = "https://api.exchangerate-api.com/v4/latest/{$base}";
    $json = @file_get_contents($url);
    if (!$json) return null;

    $data = json_decode($json, true);
    if (empty($data['rates'])) return null;

    $db->prepare("INSERT INTO currency_cache (base, rates_json) VALUES (?, ?)
                  ON DUPLICATE KEY UPDATE rates_json = ?, fetched_at = NOW()")
       ->execute([$base, $json, $json]);

    return $data;
}

/**
 * Convert an amount from one currency to another.
 * Returns null if rates unavailable.
 */
function convertAmount(float $amount, string $from, string $to): ?float {
    if ($from === $to) return $amount;

    $data = getExchangeRates($from);
    if (!$data) return null;

    $rate = $data['rates'][$to] ?? null;
    if ($rate === null) return null;

    return round($amount * $rate, 2);
}
