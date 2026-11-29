<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesData;
use Tests\TestCase;

class CommentAttachmentTest extends TestCase
{
    use RefreshDatabase, MakesData;

    private function send($user, $post, array $data)
    {
        return $this->withHeaders(['Accept' => 'application/json'])
            ->actingAs($user, 'sanctum')
            ->post("/api/posts/{$post->id}/comments", $data);
    }

    public function test_html_and_exe_files_are_rejected(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $post = $this->makePost($this->makeUser(), $this->makeCategory());

        foreach ([['evil.html', 'text/html'], ['run.exe', 'application/x-msdownload']] as [$name, $mime]) {
            $this->send($user, $post, ['attachments' => [UploadedFile::fake()->create($name, 10, $mime)]])->assertStatus(422);
        }

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_more_than_three_attachments_are_rejected(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $post = $this->makePost($this->makeUser(), $this->makeCategory());

        $files = [];
        for ($i = 0; $i < 4; $i++) {
            $files[] = UploadedFile::fake()->create("doc{$i}.pdf", 10, 'application/pdf');
        }

        $this->send($user, $post, ['body' => 'Too many', 'attachments' => $files])->assertStatus(422);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_pdf_is_served_as_a_forced_download(): void
    {
        Storage::fake('local');
        $user = $this->makeUser();
        $post = $this->makePost($this->makeUser(), $this->makeCategory());

        $created = $this->send($user, $post, [
            'body' => 'See the file',
            'attachments' => [UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')],
        ])->assertCreated();

        $id = $created->json('data.attachments.0.id');

        $download = $this->actingAs($user, 'sanctum')->get("/api/attachments/{$id}");
        $download->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('attachment', (string) $download->headers->get('Content-Disposition'));
    }
}