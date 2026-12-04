<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialApiTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'author_name' => 'Budi Santoso',
            'author_email' => 'budi@example.com',
            'role_company' => 'Tech Lead di PT Maju Jaya',
            'rating' => 5,
            'message' => 'Kerja sama pengembangan sistem sangat rapi, komunikatif, dan tepat waktu.',
        ], $overrides);
    }

    /**
     * AC-3: Pengunjung dapat mengirim ulasan valid (201) dan status default selalu is_approved = false,
     * meskipun payload mencoba mengirim is_approved = true.
     */
    public function test_guest_can_submit_testimonial_and_default_is_approved_is_false(): void
    {
        $payload = $this->validPayload(['is_approved' => true]);

        $response = $this->postJson('/api/testimonials', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.author_name', 'Budi Santoso')
            ->assertJsonPath('data.is_approved', false);

        $this->assertDatabaseHas('testimonials', [
            'author_email' => 'budi@example.com',
            'is_approved' => false,
        ]);
    }

    /**
     * AC-3: GET /api/testimonials hanya mengembalikan ulasan dengan is_approved = true (terbaru di atas).
     */
    public function test_public_index_only_returns_approved_testimonials(): void
    {
        $olderApproved = Testimonial::create($this->validPayload([
            'author_name' => 'Andi Lama',
            'author_email' => 'andi@example.com',
            'is_approved' => true,
        ]));
        $olderApproved->forceFill(['created_at' => now()->subDay()])->save();

        $newerApproved = Testimonial::create($this->validPayload([
            'author_name' => 'Siti Baru',
            'author_email' => 'siti@example.com',
            'is_approved' => true,
        ]));

        Testimonial::create($this->validPayload([
            'author_name' => 'Belum Disetujui',
            'author_email' => 'pending@example.com',
            'is_approved' => false,
        ]));

        $response = $this->getJson('/api/testimonials');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.author_name', 'Siti Baru')
            ->assertJsonPath('data.1.author_name', 'Andi Lama');
    }

    /**
     * AC-1: Satu alamat email maksimal boleh mengirim 2 ulasan; ulasan ke-3 wajib ditolak (422).
     */
    public function test_email_quota_rejects_third_testimonial_from_same_email(): void
    {
        $this->postJson('/api/testimonials', $this->validPayload([
            'author_email' => 'kuota@example.com',
            'message' => 'Ulasan pertama yang sangat memuaskan dan profesional sekali.',
        ]))->assertStatus(201);

        $this->postJson('/api/testimonials', $this->validPayload([
            'author_email' => 'kuota@example.com',
            'message' => 'Ulasan kedua yang juga sangat memuaskan dan tepat waktu.',
        ]))->assertStatus(201);

        $thirdResponse = $this->postJson('/api/testimonials', $this->validPayload([
            'author_email' => 'kuota@example.com',
            'message' => 'Ulasan ketiga dari email yang sama harusnya ditolak oleh sistem.',
        ]));

        $thirdResponse->assertStatus(422)
            ->assertJsonValidationErrors(['author_email']);
    }

    /**
     * AC-2: Pesan yang mengandung URL (http://, https://, www. case-insensitive) ditolak (422).
     */
    public function test_message_containing_url_is_rejected(): void
    {
        $spamMessages = [
            'Kunjungi situs promo kami di http://spam-promo.test untuk diskon.',
            'Cek portofolio palsu ini di HTTPS://EXAMPLE.COM sekarang juga!',
            'Silakan buka Www.iklan-murah.id untuk informasi lebih lanjut.',
        ];

        foreach ($spamMessages as $index => $message) {
            $response = $this->postJson('/api/testimonials', $this->validPayload([
                'author_email' => "spam{$index}@example.com",
                'message' => $message,
            ]));

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['message']);
        }
    }

    /**
     * AC-2: Pesan kurang dari 20 karakter wajib ditolak (422).
     */
    public function test_message_shorter_than_20_characters_is_rejected(): void
    {
        $response = $this->postJson('/api/testimonials', $this->validPayload([
            'message' => 'Terlalu singkat.',
        ]));

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }

    /**
     * AC-4: Endpoint PATCH /api/testimonials/{id}/approve wajib menolak pengguna tanpa token (401).
     */
    public function test_unauthenticated_user_cannot_approve_testimonial(): void
    {
        $testimonial = Testimonial::create($this->validPayload([
            'is_approved' => false,
        ]));

        $response = $this->patchJson("/api/testimonials/{$testimonial->id}/approve");

        $response->assertStatus(401);
        $this->assertDatabaseHas('testimonials', [
            'id' => $testimonial->id,
            'is_approved' => false,
        ]);
    }

    /**
     * AC-4: Admin terotentikasi Sanctum dapat menyetujui ulasan (200) sehingga tampil ke publik.
     */
    public function test_authenticated_admin_can_approve_testimonial(): void
    {
        $admin = User::factory()->create();
        $testimonial = Testimonial::create($this->validPayload([
            'is_approved' => false,
        ]));

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/testimonials/{$testimonial->id}/approve");

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.is_approved', true);

        $this->assertDatabaseHas('testimonials', [
            'id' => $testimonial->id,
            'is_approved' => true,
        ]);

        $this->getJson('/api/testimonials')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $testimonial->id);
    }

    /**
     * AC-4: Menyetujui ID ulasan yang tidak ada mengembalikan 404.
     */
    public function test_approving_nonexistent_testimonial_returns_404(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/testimonials/99999/approve')
            ->assertStatus(404);
    }
}
