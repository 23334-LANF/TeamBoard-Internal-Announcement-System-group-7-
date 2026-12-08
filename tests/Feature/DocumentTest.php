<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
    }

    private function documentWithFile(array $attributes = []): Document
    {
        $document = Document::factory()->create($attributes);
        Storage::put($document->stored_path, 'file contents');

        return $document;
    }

    public function test_guests_cannot_list_or_download(): void
    {
        $document = $this->documentWithFile();

        $this->get('/documents')->assertRedirect('/login');
        $this->get("/documents/{$document->id}/download")->assertRedirect('/login');
    }

    public function test_user_can_upload_a_pdf(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/documents', [
            'title' => 'Handbook',
            'file' => UploadedFile::fake()->create('handbook.pdf', 200, 'application/pdf'),
        ])->assertRedirect('/documents');

        $document = Document::firstWhere('title', 'Handbook');
        $this->assertSame($user->id, $document->user_id);
        $this->assertSame('handbook.pdf', $document->original_name);
        $this->assertNotSame('handbook.pdf', basename($document->stored_path)); // random name on disk
        $this->assertStringStartsWith('documents/', $document->stored_path);
        Storage::assertExists($document->stored_path);
    }

    public function test_php_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/documents', [
            'title' => 'Shell',
            'file' => UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]); ?>'),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_renamed_php_file_is_rejected(): void
    {
        // A PHP script renamed to .pdf. Uses a real temp file (fake files report their type from the name).
        $path = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path, '<?php echo "hacked"; ?>');

        $this->actingAs(User::factory()->create())->post('/documents', [
            'title' => 'Fake PDF',
            'file' => new UploadedFile($path, 'report.pdf', 'application/pdf', null, true),
        ])->assertSessionHasErrors('file');

        // A plain-text file renamed to .docx is caught as well
        $path2 = tempnam(sys_get_temp_dir(), 'upl');
        file_put_contents($path2, 'just some text');

        $this->actingAs(User::factory()->create())->post('/documents', [
            'title' => 'Fake Word',
            'file' => new UploadedFile($path2, 'letter.docx', null, null, true),
        ])->assertSessionHasErrors('file');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_files_over_10mb_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())->post('/documents', [
            'title' => 'Huge',
            'file' => UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
        ])->assertSessionHasErrors('file');
    }

    public function test_title_and_file_are_required(): void
    {
        $this->actingAs(User::factory()->create())->post('/documents', [])
            ->assertSessionHasErrors(['title', 'file']);
    }

    public function test_user_can_download_with_original_name(): void
    {
        $document = $this->documentWithFile(['original_name' => 'Q3 report.pdf']);

        $response = $this->actingAs(User::factory()->create())->get("/documents/{$document->id}/download");

        $response->assertOk();
        $this->assertStringContainsString('Q3 report.pdf', $response->headers->get('content-disposition'));
    }

    public function test_missing_file_returns_404(): void
    {
        $document = Document::factory()->create(); // no file on disk

        $this->actingAs(User::factory()->create())->get("/documents/{$document->id}/download")->assertNotFound();
    }

    public function test_owner_can_delete_and_the_file_is_removed(): void
    {
        $document = $this->documentWithFile();

        $this->actingAs($document->uploader)->delete("/documents/{$document->id}")->assertRedirect();

        $this->assertModelMissing($document);
        Storage::assertMissing($document->stored_path);
    }

    public function test_employee_cannot_delete_someone_elses_document(): void
    {
        $document = $this->documentWithFile();

        $this->actingAs(User::factory()->create())->delete("/documents/{$document->id}")->assertForbidden();

        $this->assertModelExists($document);
        Storage::assertExists($document->stored_path);
    }

    public function test_admin_can_delete_any_document(): void
    {
        $document = $this->documentWithFile();

        $this->actingAs(User::factory()->admin()->create())->delete("/documents/{$document->id}");

        $this->assertModelMissing($document);
    }

    public function test_delete_button_only_shows_to_allowed_users(): void
    {
        $document = $this->documentWithFile();

        $this->actingAs(User::factory()->create())->get('/documents')->assertDontSee('Delete<span', false);
        $this->actingAs($document->uploader)->get('/documents')->assertSee('Delete<span', false);
    }

    public function test_search_by_title_is_case_insensitive(): void
    {
        $user = User::factory()->create();
        Document::factory()->for($user, 'uploader')->create(['title' => 'Expense Policy']);
        Document::factory()->for($user, 'uploader')->create(['title' => 'Team photo']);

        $this->actingAs($user)->get('/documents?q=expense')
            ->assertSee('Expense Policy')
            ->assertDontSee('Team photo');
    }

    public function test_titles_are_escaped(): void
    {
        $user = User::factory()->create();
        Document::factory()->for($user, 'uploader')->create(['title' => '<script>alert(1)</script>']);

        $this->actingAs($user)->get('/documents')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_private_files_have_no_public_url(): void
    {
        $document = $this->documentWithFile();

        $this->actingAs(User::factory()->create())->get('/storage/'.$document->stored_path)->assertNotFound();
    }
}
