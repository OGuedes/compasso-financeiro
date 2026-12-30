<?php

use App\Models\AccessLog;
use App\Models\Attachment;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function attachmentActor(string $email = 'ana@example.com'): array
{
    $user = User::factory()->create(['email' => $email]);
    $profile = Profile::create(['user_id' => $user->id, 'type' => 'pf', 'name' => 'Pessoal', 'cpf' => '111.222.333-44']);
    $headers = ['Authorization' => 'Bearer ' . $user->createToken('api')->plainTextToken, 'X-Active-Profile' => $profile->id];

    return [$user, $profile, $headers];
}

function pdfFile(string $name = 'recibo.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
}

it('envia PDF valido, guarda criptografado e nao expoe o caminho', function () {
    [, $profile, $headers] = attachmentActor();

    $json = $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->post('/api/v1/attachments', ['file' => pdfFile(), 'attachable_type' => 'ir_asset', 'attachable_id' => 7], ['Accept' => 'application/json'])
        ->assertStatus(201)
        ->assertJsonPath('attachment.mime_type', 'application/pdf')
        ->assertJsonMissingPath('attachment.file_path')
        ->json('attachment');

    $stored = Attachment::withoutGlobalScopes()->find($json['id']);
    expect($stored->profile_id)->toBe($profile->id);
    $raw = Storage::disk('local')->get($stored->file_path);
    expect($raw)->not->toContain('%PDF');
});

it('recusa executavel disfarcado de pdf com 415', function () {
    [, , $headers] = attachmentActor();
    $exe = UploadedFile::fake()->createWithContent('nota.pdf', "MZ\x90\x00\x03\x00\x00\x00" . str_repeat("\x00", 200));

    $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->post('/api/v1/attachments', ['file' => $exe], ['Accept' => 'application/json'])
        ->assertStatus(415);
});

it('recusa arquivo acima de 10 MB com 413', function () {
    [, , $headers] = attachmentActor();
    $big = UploadedFile::fake()->create('grande.pdf', 10 * 1024 + 1, 'application/pdf');

    $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->post('/api/v1/attachments', ['file' => $big], ['Accept' => 'application/json'])
        ->assertStatus(413);
});

it('gera link assinado de 15 min que devolve o arquivo original e registra o download', function () {
    [$user, , $headers] = attachmentActor();
    $id = $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->post('/api/v1/attachments', ['file' => pdfFile()], ['Accept' => 'application/json'])->json('attachment.id');

    $link = $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->getJson("/api/v1/attachments/{$id}/download")->assertOk()->json();

    expect($link['url'])->toContain('signature=')->toContain('expires=');

    $response = $this->get($link['url'])->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');
    expect(AccessLog::where('resource_type', 'attachment')->where('resource_id', $id)->where('user_id', $user->id)->exists())->toBeTrue();
});

it('link adulterado ou vencido retorna 403', function () {
    [, , $headers] = attachmentActor();
    $id = $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->post('/api/v1/attachments', ['file' => pdfFile()], ['Accept' => 'application/json'])->json('attachment.id');
    $url = $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->getJson("/api/v1/attachments/{$id}/download")->json('url');

    $this->get(str_replace("attachments/{$id}/", 'attachments/' . ($id + 1) . '/', $url))->assertStatus(403);
    $this->get("/api/v1/attachments/{$id}/file")->assertStatus(403);

    $this->travel(16)->minutes();
    $this->get($url)->assertStatus(403);
});

it('usuario nao gera link de comprovante de outro perfil', function () {
    [, , $headersAna] = attachmentActor('ana@example.com');
    [, , $headersBia] = attachmentActor('bia@example.com');

    $id = $this->withSession(['two_factor_verified' => true])->withHeaders($headersAna)
        ->post('/api/v1/attachments', ['file' => pdfFile()], ['Accept' => 'application/json'])->json('attachment.id');

    $this->withSession(['two_factor_verified' => true])->withHeaders($headersBia)
        ->getJson("/api/v1/attachments/{$id}/download")->assertStatus(404);
});

it('sem perfil ativo nao aceita upload', function () {
    [, , $headers] = attachmentActor();
    unset($headers['X-Active-Profile']);

    $this->withSession(['two_factor_verified' => true])->withHeaders($headers)
        ->post('/api/v1/attachments', ['file' => pdfFile()], ['Accept' => 'application/json'])
        ->assertStatus(403);
});
