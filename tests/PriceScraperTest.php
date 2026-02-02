<?php

declare(strict_types=1);

use App\PriceScraper;
use PHPUnit\Framework\TestCase;

final class PriceScraperTest extends TestCase
{
    public function testParsesEuroPriceWithComma(): void
    {
        $html = '<div>Prezzo: € 59,99</div>';
        $price = PriceScraper::parsePriceFromHtml($html);

        $this->assertSame(59.99, $price);
    }

    public function testParsesEuroPriceWithDot(): void
    {
        $html = '<span>EUR 129.50</span>';
        $price = PriceScraper::parsePriceFromHtml($html);

        $this->assertSame(129.50, $price);
    }
}
