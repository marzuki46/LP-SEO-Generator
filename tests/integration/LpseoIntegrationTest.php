<?php

use PHPUnit\Framework\TestCase;

/** Integration tests against a real WordPress installation + database. */
final class LpseoIntegrationTest extends WP_UnitTestCase
{
    public function test_published_approved_lp_is_eligible(): void
    {
        $id = self::factory()->post->create([
            'post_type' => 'page', 'post_status' => 'publish',
            'post_title' => 'Jasa Website Solo', 'post_content' => '<p>Konten jasa website Solo.</p>',
        ]);
        update_post_meta($id, '_lpseo_brief', [
            'keyword' => 'jasa website solo', 'market' => 'Solo', 'brand' => 'Fixture', 'offer' => 'Jasa web',
        ]);
        $revision = lpseo_readiness($id);
        self::assertNotSame('', $revision);

        update_post_meta($id, '_lpseo_approval', ['revision' => $revision]);
        self::assertTrue(lpseo_can_generate_support($id));

        wp_update_post(['ID' => $id, 'post_content' => '<p>Edit.</p>']);
        self::assertFalse(lpseo_can_generate_support($id));
    }

    public function test_support_post_uses_lp_silo_permalink(): void
    {
        $jasa = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'jasa', 'post_title' => 'Jasa']);
        $website = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'website', 'post_title' => 'Website', 'post_parent' => $jasa]);
        $solo = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'solo', 'post_title' => 'Solo', 'post_parent' => $website]);

        $post_id = self::factory()->post->create(['post_type' => 'post', 'post_status' => 'draft', 'post_name' => 'cara-pilih-web', 'post_title' => 'Cara Pilih Web']);
        update_post_meta($post_id, '_lpseo_lp_post_id', $solo);

        $post = get_post($post_id);
        $linked = lpseo_support_post_link(get_permalink($post_id), $post);
        self::assertSame(home_url('/jasa/website/solo/cara-pilih-web/'), $linked);
    }

    public function test_cleanup_protects_real_lp(): void
    {
        $real = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Jasa Pembuatan Website Solo']);
        update_post_meta($real, '_lpseo_brief', ['keyword' => 'jasa website solo', 'brand' => 'Fixture', 'offer' => 'Web']);

        $dupe = self::factory()->post->create(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Jasa', 'post_name' => 'surakarta-691']);
        update_post_meta($dupe, '_lpseo_brief', ['keyword' => 'jasa website solo', 'brand' => 'Fixture', 'offer' => 'Web']);
        update_post_meta($dupe, '_lpseo_parent_page', 1);

        $deleted = lpseo_cleanup_orphan_parents(50);
        self::assertGreaterThanOrEqual(0, $deleted);
        self::assertNotNull(get_post($real));
    }
}
