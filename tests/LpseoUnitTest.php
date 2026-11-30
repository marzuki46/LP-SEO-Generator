<?php

use PHPUnit\Framework\TestCase;

/** Fast unit tests: no WordPress, no provider, no database. */
final class LpseoUnitTest extends TestCase
{
    public function testWhatsappCtaFromBrief(): void
    {
        $cta = lpseo_resolve_cta([
            'cta_source' => 'whatsapp',
            'whatsapp_number' => '+62 812-3456-7890',
            'whatsapp_message' => 'Halo',
        ]);
        self::assertSame('https://wa.me/6281234567890?text=Halo', $cta);
    }

    public function testAmazonCtaUsesAffiliateTag(): void
    {
        $cta = lpseo_resolve_cta([
            'type' => 'amazon',
            'amazon_affiliate_tag' => 'marzuki-21',
            'keyword' => 'website solo',
            'category_facts' => ['catalog' => 'Item | https://www.amazon.com/dp/B000000001 | fakta'],
        ]);
        self::assertStringContainsString('tag=marzuki-21', $cta);
    }

    public function testWhatsappLeadingZeroIsNormalized(): void
    {
        self::assertSame(
            'https://wa.me/628123456789',
            lpseo_resolve_cta(['cta_source' => 'whatsapp', 'whatsapp_number' => '08123456789'])
        );
    }

    public function testManualUrlCtaIsPreserved(): void
    {
        self::assertSame(
            'https://example.test/kontak',
            lpseo_resolve_cta(['cta_source' => 'url', 'cta' => 'https://example.test/kontak'])
        );
    }

    public function testBrandFallsBackToMainSettings(): void
    {
        self::assertSame('Marzuki Studio', lpseo_brand(['brand' => ''], ['brand' => 'Marzuki Studio']));
        self::assertSame('Lokal', lpseo_brand(['brand' => 'Lokal'], ['brand' => 'Marzuki Studio']));
    }

    public function testPriceCardsRespectCount(): void
    {
        $brief = [
            'type' => 'service', 'pricing_count' => '2',
            'price_1_title' => 'Dasar', 'price_1_price' => 'Rp 500rb',
            'price_2_title' => 'Bisnis', 'price_2_price' => 'Rp 1jt',
            'price_3_title' => 'Premium', 'price_3_price' => 'Rp 2jt',
        ];
        self::assertCount(2, lpseo_price_cards_data($brief));
        $html = lpseo_price_cards_html($brief);
        self::assertStringContainsString('Dasar', $html);
        self::assertStringNotContainsString('Premium', $html);
    }

    public function testTopicsRejectPrimaryAndDuplicates(): void
    {
        $topics = lpseo_topics_validate([
            'topics' => [
                ['funnel' => 'tofu', 'keyword' => 'jasa website solo', 'title' => 'A'],
                ['funnel' => 'mofu', 'keyword' => 'jasa website solo', 'title' => 'B'],
                ['funnel' => 'bofu', 'keyword' => 'cara pilih jasa website', 'title' => 'C'],
            ],
        ], 'jasa website solo');
        self::assertIsArray($topics);
        self::assertCount(1, $topics);
        self::assertSame('cara pilih jasa website', $topics[0]['keyword']);
        self::assertSame('idea', $topics[0]['status']);
    }

    public function testImageBytesAreValidated(): void
    {
        self::assertSame('image/png', lpseo_image_mime("\x89PNG\r\n\x1a\n" . str_repeat('x', 20)));
        self::assertSame('', lpseo_image_mime('not an image'));
    }

    public function testRouterSseResponseIsParsed(): void
    {
        $GLOBALS['lpseo_fake_response'] = [
            'status' => 200,
            'body' => "data: {\"choices\":[{\"delta\":{\"content\":\"Hel\"}}]}\n\ndata: {\"choices\":[{\"delta\":{\"content\":\"lo\"}}]}\n\ndata: [DONE]",
        ];
        $result = lpseo_ai_request(['provider' => 'router', 'url' => 'https://example.test/v1/chat/completions'], 'prompt');
        unset($GLOBALS['lpseo_fake_response']);
        self::assertSame('Hello', $result);
    }

    public function testLocalDraftHasContentWithoutProvider(): void
    {
        $html = lpseo_generate_page([
            'type' => 'service', 'framework' => 'aida', 'language' => 'id-ID', 'provider' => 'gemini',
            'keyword' => 'Jasa Website Solo', 'market' => 'Surakarta',
            'offer' => 'Buat website usaha lokal', 'brand' => 'Marzuki Studio',
        ], []);
        self::assertIsString($html);
        self::assertStringContainsString('id="lpseo-service"', $html);
        self::assertStringNotContainsString('id="lpseo-hero"', $html);
        self::assertStringContainsString('Buat website usaha lokal', $html);
        self::assertSame('local', $GLOBALS['lpseo_last_generation_source']);
    }
}
