<?php

namespace Tests\Feature;

use App\Mail\FaqContactMail;
use App\Models\Fasilitas;
use App\Models\Pengguna;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicFaqContactAndFacilityLogoTest extends TestCase
{
    use RefreshDatabase;

    public function test_fasilitas_table_has_logo_column_and_seeder_populates_logos(): void
    {
        $this->assertTrue(Schema::hasColumn('fasilitas', 'logo'));

        $this->seed(DatabaseSeeder::class);

        $facilities = Fasilitas::query()->get();
        $this->assertNotEmpty($facilities);

        foreach ($facilities as $fac) {
            $this->assertNotEmpty($fac->logo, "Fasilitas '{$fac->nama_fasilitas}' wajib memiliki nilai logo.");
            $this->assertStringStartsWith('lucide:', (string) $fac->logo);
        }
    }

    public function test_faq_contact_form_sends_real_email_with_reply_to_and_validation(): void
    {
        Mail::fake();
        RateLimiter::clear('faq-contact|127.0.0.1');

        $this->get(route('faq'))
            ->assertOk()
            ->assertSee(route('faq.contact.store'));

        // Validasi gagal pada input tidak lengkap
        $this->postJson(route('faq.contact.store'), [
            'name' => 'A',
            'email' => 'bukan-email',
            'subject' => 'Hi',
            'message' => 'abc',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'subject', 'message']);

        Mail::assertNothingSent();

        // Kirim pesan valid -> email FaqContactMail benar-benar terkirim
        $this->postJson(route('faq.contact.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@example.com',
            'subject' => 'Booking Event Komunitas',
            'message' => 'Halo Pangrango Space, kami ingin menanyakan ketersediaan ruangan untuk 20 orang.',
        ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        Mail::assertSent(FaqContactMail::class, function (FaqContactMail $mail): bool {
            return $mail->senderName === 'Budi Santoso'
                && $mail->senderEmail === 'budi.santoso@example.com'
                && $mail->subjectLine === 'Booking Event Komunitas'
                && $mail->hasReplyTo('budi.santoso@example.com', 'Budi Santoso');
        });
    }

    public function test_faq_contact_honeypot_silently_drops_spam_without_sending_email(): void
    {
        Mail::fake();
        RateLimiter::clear('faq-contact|127.0.0.1');

        $this->postJson(route('faq.contact.store'), [
            'name' => 'Spam Bot',
            'email' => 'bot@spam.example',
            'subject' => 'Promo Spam',
            'message' => 'Klik link spam ini sekarang juga!',
            'website' => 'https://spam.example',
        ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        Mail::assertNothingSent();
    }

    public function test_faq_contact_rate_limiting_blocks_spam_after_5_requests(): void
    {
        Mail::fake();
        RateLimiter::clear('faq-contact|127.0.0.1');

        $payload = [
            'name' => 'Pengunjung Valid',
            'email' => 'pengunjung@example.com',
            'subject' => 'Tanya Jam Buka',
            'message' => 'Apakah besok buka seperti biasa jam 08.00 WIB?',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('faq.contact.store'), $payload)->assertOk();
        }

        $this->postJson(route('faq.contact.store'), $payload)->assertStatus(429);
    }

    public function test_kasir_status_view_uses_boolean_loading_helper_for_serving_button(): void
    {
        $this->seed(DatabaseSeeder::class);
        $kasir = Pengguna::query()->where('email', 'kasir@pangrangoweb.id')->firstOrFail();

        $this->actingAs($kasir)
            ->get(route('kasir.status'))
            ->assertOk()
            ->assertSee('isMenuLoading(order.id)', false)
            ->assertDontSee(':disabled="loadingMap[`menu-${order.id}`]"', false);
    }
}
