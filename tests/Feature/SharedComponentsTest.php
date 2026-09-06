<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SharedComponentsTest extends TestCase
{
    public function test_shared_form_controls_render_accessible_states(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.label for="contact" required>Kontak</x-ui.label>
            <x-ui.input id="contact" type="tel" value="0812" :invalid="true" aria-describedby="contact-help contact-error" readonly />
            <x-ui.hint id="contact-help">Gunakan nomor aktif.</x-ui.hint>
            <x-ui.validation-error id="contact-error" :messages="$messages" />
            <x-ui.textarea id="notes" :value="$notes" disabled />
            <x-ui.select id="district"><option value="Tambak" selected>Tambak</option></x-ui.select>
            <x-ui.checkbox id="consent" :checked="true" />
            <x-ui.radio id="pickup" name="delivery" value="pickup" :checked="true" />
        BLADE, [
            'messages' => ['Nomor tidak valid.'],
            'notes' => 'Catatan aman',
        ]);

        $this->assertStringContainsString('for="contact"', $html);
        $this->assertStringContainsString('(wajib)', $html);
        $this->assertStringContainsString('type="tel"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('readonly', $html);
        $this->assertStringContainsString('Nomor tidak valid.', $html);
        $this->assertStringContainsString('<textarea', $html);
        $this->assertStringContainsString('disabled', $html);
        $this->assertStringContainsString('<select', $html);
        $this->assertStringContainsString('type="checkbox"', $html);
        $this->assertStringContainsString('type="radio"', $html);
        $this->assertSame(2, substr_count($html, 'checked'));
    }

    public function test_feedback_variants_include_text_icons_and_semantic_roles(): void
    {
        foreach ([
            'success' => 'status',
            'info' => 'status',
            'warning' => 'alert',
            'error' => 'alert',
        ] as $variant => $role) {
            $html = Blade::render(
                '<x-ui.alert :variant="$variant" title="Informasi">Pesan yang dapat ditindaklanjuti.</x-ui.alert>',
                compact('variant'),
            );

            $this->assertStringContainsString('role="'.$role.'"', $html);
            $this->assertStringContainsString('<svg', $html);
            $this->assertStringContainsString('Informasi', $html);
            $this->assertStringContainsString('Pesan yang dapat ditindaklanjuti.', $html);
        }
    }

    public function test_product_card_and_seller_trust_components_render_only_supplied_data(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-product-grid>
                <x-product-card name="Kerupuk ikan tenggiri" price="Rp25.000" location="Tambak" condition="Baru">
                    <x-slot:seller>
                        <x-seller-identity name="UMKM Contoh Bawean" location="Sangkapura" :verified="true" rating="4.8" :rating-count="12" />
                    </x-slot:seller>
                </x-product-card>
                <x-product-card name="Tas anyaman contoh" price="Rp80.000" location="Sangkapura" />
            </x-product-grid>
        BLADE);

        foreach (['Kerupuk ikan tenggiri', 'Rp25.000', 'Tambak', 'Baru', 'UMKM Contoh Bawean', 'Sangkapura', 'Merchant terverifikasi', '4.8', '(12)', 'Tas anyaman contoh', 'Foto belum tersedia'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringContainsString('grid-cols-2', $html);
        $this->assertStringContainsString('md:grid-cols-3', $html);
        $this->assertStringContainsString('lg:grid-cols-4', $html);
        $this->assertSame(1, substr_count($html, 'Merchant terverifikasi'));
        $this->assertSame(2, substr_count($html, 'Foto belum tersedia'));
    }

    public function test_unverified_seller_does_not_receive_a_verification_claim(): void
    {
        $html = Blade::render('<x-seller-identity name="Penjual Pribadi Contoh" location="Tambak" :verified="false" />');

        $this->assertStringContainsString('Penjual Pribadi Contoh', $html);
        $this->assertStringContainsString('Tambak', $html);
        $this->assertStringNotContainsString('Merchant terverifikasi', $html);
    }

    public function test_loading_and_skeleton_states_are_accessible_and_respect_reduced_motion(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.loading-indicator label="Memuat contoh…" />
            <x-product-card-skeleton label="Memuat kartu produk contoh…" />
        BLADE);

        $this->assertStringContainsString('role="status"', $html);
        $this->assertStringContainsString('aria-live="polite"', $html);
        $this->assertStringContainsString('Memuat contoh…', $html);
        $this->assertStringContainsString('aria-label="Memuat kartu produk contoh…"', $html);
        $this->assertStringContainsString('motion-reduce:animate-none', $html);
        $this->assertStringNotContainsString('shimmer', $html);
    }

    public function test_empty_error_no_results_and_forbidden_states_are_presentational(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ui.state type="empty" title="Belum ada produk" description="Produk akan tampil di sini." />
            <x-ui.state type="error" />
            <x-ui.state type="no-results" :context="$context">
                <x-slot:action><x-ui.button variant="secondary">Hapus filter</x-ui.button></x-slot:action>
            </x-ui.state>
            <x-ui.state type="forbidden" />
        BLADE, ['context' => '<script>contoh</script>']);

        foreach (['Belum ada produk', 'Produk akan tampil di sini.', 'Konten belum dapat ditampilkan', 'Hasil tidak ditemukan', 'Akses tidak tersedia', 'Hapus filter'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $this->assertStringContainsString('&lt;script&gt;contoh&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>contoh</script>', $html);
        $this->assertSame(1, substr_count($html, 'role="alert"'));
        $this->assertSame(3, substr_count($html, 'role="status"'));
    }
}
