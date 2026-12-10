<?php

namespace Tests\Feature;

use App\Models\DocumentBundle;
use App\Models\Simage;
use App\Models\Socmed;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SocmedImageUploadTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsStaff(): User
    {
        $user = User::factory()->create([
            'username' => 'staff_test_' . uniqid(),
            'role' => 'staff',
        ]);
        $this->actingAs($user);

        return $user;
    }

    public function test_store_saves_uploaded_image_and_generates_pdf_with_image(): void
    {
        Storage::fake('public');
        $this->actingAsStaff();

        $file = UploadedFile::fake()->image('bukti-medsos.png', 200, 200);

        $response = $this->postJson(route('documents.social-media.store'), [
            '_action' => 'print',
            'rows' => [
                [
                    'socmed_account' => '@diskominfo_karawang',
                    'images' => [$file],
                    'news' => 'Laporan aspirasi warga terkait jalan.',
                    'instations' => ['Dinas PUPR'],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure(['uuid', 'edit_url', 'download_url', 'bundle_uuid']);

        $socmed = Socmed::where('uuid', $response->json('uuid'))->firstOrFail();
        $this->assertCount(1, $socmed->s_images);

        $storedImage = $socmed->s_images->first()->image;
        Storage::disk('public')->assertExists('assets/socmed-images/' . $storedImage);

        $editResponse = $this->get(route('documents.social-media.edit', $socmed->uuid));
        $editResponse->assertOk();
        $editResponse->assertSee($storedImage, false);

        $pdfResponse = $this->get(route('documents.social-media.download-pdf', $socmed->uuid));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');

        $renderedHtml = view('dashboard.document.generate.pdf-medsos', [
            'socmed' => $socmed,
            'rows' => [
                [
                    'socmed_account' => $socmed->socmed_account,
                    'news' => $socmed->news,
                    'image_paths' => [Storage::disk('public')->path('assets/socmed-images/' . $storedImage)],
                    'instations' => ['Dinas PUPR'],
                ],
            ],
        ])->render();
        $this->assertStringContainsString($storedImage, $renderedHtml);
        $this->assertStringContainsString('<img src=', $renderedHtml);
    }

    public function test_update_preserves_existing_images_and_adds_new_images(): void
    {
        Storage::fake('public');
        $this->actingAsStaff();

        $initialFile = UploadedFile::fake()->image('awal.jpg', 200, 200);
        $this->postJson(route('documents.social-media.store'), [
            '_action' => 'save',
            'rows' => [
                [
                    'socmed_account' => '@akun_awal',
                    'images' => [$initialFile],
                    'news' => 'Berita awal',
                    'instations' => ['Diskominfo'],
                ],
            ],
        ])->assertOk();

        $socmed = Socmed::firstOrFail();
        $existingImageName = $socmed->s_images->first()->image;
        $bundle = DocumentBundle::where('socmed_id', $socmed->id)->firstOrFail();

        Storage::disk('public')->assertExists('assets/socmed-images/' . $existingImageName);

        $additionalFile = UploadedFile::fake()->image('tambahan.png', 200, 200);

        $updateResponse = $this->postJson(route('documents.social-media.update', $socmed->uuid), [
            '_method' => 'PUT',
            '_action' => 'print',
            'rows' => [
                [
                    'socmed_account' => '@akun_diubah',
                    'existing_images' => [$existingImageName],
                    'images' => [$additionalFile],
                    'news' => 'Berita diperbarui',
                    'instations' => ['Diskominfo', 'Dishub'],
                ],
            ],
        ]);

        $updateResponse->assertOk()
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure(['uuid', 'edit_url', 'download_url']);

        $updatedSocmed = Socmed::where('uuid', $updateResponse->json('uuid'))->firstOrFail();
        $this->assertCount(2, $updatedSocmed->s_images);

        $savedNames = $updatedSocmed->s_images->pluck('image')->all();
        $this->assertContains($existingImageName, $savedNames);

        foreach ($savedNames as $name) {
            Storage::disk('public')->assertExists('assets/socmed-images/' . $name);
        }

        $bundle->refresh();
        $this->assertSame($updatedSocmed->id, $bundle->socmed_id);
    }

    public function test_update_deletes_removed_existing_image_and_rejects_foreign_image(): void
    {
        Storage::fake('public');
        $this->actingAsStaff();

        $foreignSocmed = Socmed::create([
            'group_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'socmed_account' => '@akun_lain',
            'news' => 'Berita lain',
        ]);
        Storage::disk('public')->put('assets/socmed-images/foreign-secret.png', 'fake-image');
        Simage::create(['socmed_id' => $foreignSocmed->id, 'image' => 'foreign-secret.png']);

        $ownFile1 = UploadedFile::fake()->image('keep.jpg', 150, 150);
        $ownFile2 = UploadedFile::fake()->image('remove.jpg', 150, 150);

        $storeRes = $this->postJson(route('documents.social-media.store'), [
            '_action' => 'save',
            'rows' => [
                [
                    'socmed_account' => '@akun_saya',
                    'images' => [$ownFile1, $ownFile2],
                    'news' => 'Isi berita',
                    'instations' => ['Dinkes'],
                ],
            ],
        ])->assertOk();

        $socmed = Socmed::where('uuid', $storeRes->json('uuid'))->firstOrFail();
        [$keepName, $removeName] = $socmed->s_images->pluck('image')->all();

        $updateRes = $this->postJson(route('documents.social-media.update', $socmed->uuid), [
            '_method' => 'PUT',
            '_action' => 'save',
            'rows' => [
                [
                    'socmed_account' => '@akun_saya',
                    'existing_images' => [$keepName, 'foreign-secret.png', '../' . $keepName],
                    'news' => 'Isi berita',
                    'instations' => ['Dinkes'],
                ],
            ],
        ])->assertOk();

        $updated = Socmed::where('uuid', $updateRes->json('uuid'))->firstOrFail();
        $this->assertSame([$keepName], $updated->s_images->pluck('image')->all());

        Storage::disk('public')->assertExists('assets/socmed-images/' . $keepName);
        Storage::disk('public')->assertMissing('assets/socmed-images/' . $removeName);
        Storage::disk('public')->assertExists('assets/socmed-images/foreign-secret.png');
    }
}
