<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final class PriceScraper
{
    public function getPrice(string $factory, string $collection, string $article): float
    {
        $url = sprintf(
            'https://tile.expert/it/tile/%s/%s/a/%s',
            rawurlencode($factory),
            rawurlencode($collection),
            rawurlencode($article)
        );

        $html = $this->fetch($url);
        $price = self::parsePriceFromHtml($html);

        if ($price === null) {
            throw new RuntimeException('Price not found');
        }

        return $price;
    }

    public static function parsePriceFromHtml(string $html): ?float
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);

        if (preg_match('/€\s*([0-9]+(?:[.,][0-9]{1,2})?)/u', $text, $matches)) {
            return self::normalizeNumber($matches[1]);
        }

        if (preg_match('/([0-9]+(?:[.,][0-9]{1,2})?)\s*EUR/i', $text, $matches)) {
            return self::normalizeNumber($matches[1]);
        }

        return null;
    }

    private static function normalizeNumber(string $value): float
    {
        return (float) str_replace(',', '.', $value);
    }

    private function fetch(string $url): string
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Failed to init curl');
        }

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_USERAGENT => 'VacancyApp/1.0',
        ]);

        $response = curl_exec($handle);
        if ($response === false) {
            $error = curl_error($handle);
            curl_close($handle);
            throw new RuntimeException($error ?: 'Request failed');
        }

        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        curl_close($handle);

        if ($status >= 400) {
            throw new RuntimeException('Remote status ' . $status);
        }

        return (string) $response;
    }
}
