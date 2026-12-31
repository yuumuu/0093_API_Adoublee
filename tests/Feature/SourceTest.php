<?php

use App\Models\Analysis;
use App\Models\Config;
use App\Models\Source;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
    Storage::fake('private');
});

function makeMinimalXlsx(array $rows): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_');
    $zip = new ZipArchive;
    $zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE);

    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/contenttypes"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');

    $sheetRows = '';
    foreach ($rows as $rIdx => $row) {
        $rowNum = $rIdx + 1;
        $cells = '';
        foreach ($row as $cIdx => $val) {
            $col = chr(65 + $cIdx);
            $escaped = htmlspecialchars((string) $val, ENT_XML1);
            $cells .= "<c r=\"{$col}{$rowNum}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
        }
        $sheetRows .= "<row r=\"{$rowNum}\">{$cells}</row>";
    }

    $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>');
    $zip->close();

    return $tmp;
}

it('uploads a valid CSV source and extracts columns and row_count', function () {
    $user = User::factory()->create();
    $csv = "email,name\nandi@example.com,Andi\nbudi@example.com,Budi\n";
    $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->post("{$this->baseUrl}/sources", ['file' => $file]);

    $response->assertStatus(201)
        ->assertJsonPath('type', 'file')
        ->assertJsonPath('row_count', 2)
        ->assertJsonPath('columns', ['email', 'name']);
});

it('uploads a valid XLSX source', function () {
    $user = User::factory()->create();
    $xlsxPath = makeMinimalXlsx([
        ['email', 'name'],
        ['a@example.com', 'A'],
        ['b@example.com', 'B'],
    ]);

    $file = new UploadedFile($xlsxPath, 'data.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->post("{$this->baseUrl}/sources", ['file' => $file]);

    @unlink($xlsxPath);

    $response->assertStatus(201)
        ->assertJsonPath('row_count', 2)
        ->assertJsonPath('columns', ['email', 'name']);
});

it('rejects invalid file extension, oversized file, too many rows, and too many columns', function () {
    $user = User::factory()->create();
    $token = jwtFor($user);

    // Invalid extension
    $txt = UploadedFile::fake()->createWithContent('bad.txt', 'hello');
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['file' => $txt])
        ->assertStatus(422);

    // >10MB
    $big = UploadedFile::fake()->create('big.csv', 11000, 'text/csv');
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['file' => $big])
        ->assertStatus(422);

    // >max_rows
    config(['adoublee.max_rows' => 2]);
    $manyRows = UploadedFile::fake()->createWithContent('rows.csv', "a\n1\n2\n3\n");
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['file' => $manyRows])
        ->assertStatus(422);

    // >max_columns
    config(['adoublee.max_rows' => 10000, 'adoublee.max_columns' => 2]);
    $manyCols = UploadedFile::fake()->createWithContent('cols.csv', "a,b,c\n1,2,3\n");
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['file' => $manyCols])
        ->assertStatus(422);
});

it('creates source from HTTPS URL using SSRF-guarded client', function () {
    $user = User::factory()->create();

    $mock = new MockHandler([
        new Response(200, ['Content-Type' => 'text/csv'], "email,name\nx@example.com,X\n"),
    ]);
    $client = new Client(['handler' => HandlerStack::create($mock)]);
    app()->instance(Client::class, $client);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/sources", [
            'source_url' => 'https://example.com/data.csv',
        ]);

    $response->assertStatus(201)
        ->assertJsonPath('type', 'link')
        ->assertJsonPath('row_count', 1);
});

it('returns 404 when accessing, renaming, or deleting another user source', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $source = Source::factory()->create(['user_id' => $owner->id]);

    $token = jwtFor($other);
    $this->withHeader('Authorization', 'Bearer '.$token)->getJson("{$this->baseUrl}/sources/{$source->id}")->assertStatus(404);
    $this->withHeader('Authorization', 'Bearer '.$token)->patchJson("{$this->baseUrl}/sources/{$source->id}", ['name' => 'Hack'])->assertStatus(404);
    $this->withHeader('Authorization', 'Bearer '.$token)->deleteJson("{$this->baseUrl}/sources/{$source->id}")->assertStatus(404);
});

it('renames and deletes a source, and returns 409 when analysis is queued or processing', function () {
    $user = User::factory()->create();
    $token = jwtFor($user);
    $source = Source::factory()->create(['user_id' => $user->id, 'name' => 'Old']);
    $config = Config::factory()->create(['user_id' => $user->id]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/sources/{$source->id}", ['name' => 'New'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'New');

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'queued',
    ]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/sources/{$source->id}")
        ->assertStatus(409)
        ->assertHeader('Content-Type', 'application/problem+json');

    $analysis->update(['status' => 'done']);
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/sources/{$source->id}")
        ->assertStatus(204);
});

it('decodes XML entities, aligns sparse columns in XLSX, and hides storage_path', function () {
    $user = User::factory()->create();
    $tmp = tempnam(sys_get_temp_dir(), 'test_xlsx_sparse_');
    $zip = new ZipArchive;
    $zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE);

    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/contenttypes"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
    $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>R&amp;D Team</t></si></sst>');
    $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1"><c r="A1" t="inlineStr"><is><t>name</t></is></c><c r="C1" t="inlineStr"><is><t>dept</t></is></c></row><row r="2"><c r="A2" t="inlineStr"><is><t>A &amp; B</t></is></c><c r="C2" t="s"><v>0</v></c></row></sheetData></worksheet>');
    $zip->close();

    $file = new UploadedFile($tmp, 'sparse.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->post("{$this->baseUrl}/sources", ['file' => $file]);

    @unlink($tmp);

    $response->assertStatus(201)
        ->assertJsonPath('columns', ['name', '', 'dept'])
        ->assertJsonPath('row_count', 1)
        ->assertJsonMissingPath('storage_path');

    $sourceId = $response->json('id');
    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->getJson("{$this->baseUrl}/sources/{$sourceId}")
        ->assertStatus(200)
        ->assertJsonMissingPath('data.storage_path');
});

it('rejects private Google login redirects, HTML responses, unsupported MIME, and header-only files', function () {
    $user = User::factory()->create();
    $token = jwtFor($user);

    // Redirect to accounts.google.com -> SOURCE_NOT_PUBLIC
    $mockRedirect = new MockHandler([
        new Response(302, ['Location' => 'https://accounts.google.com/ServiceLogin']),
    ]);
    app()->instance(Client::class, new Client(['handler' => HandlerStack::create($mockRedirect)]));
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['source_url' => 'https://example.com/private.csv'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'SOURCE_NOT_PUBLIC');

    // text/html -> SOURCE_NOT_PUBLIC
    $mockHtml = new MockHandler([
        new Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], '<!doctype html><html><body>Login</body></html>'),
    ]);
    app()->instance(Client::class, new Client(['handler' => HandlerStack::create($mockHtml)]));
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['source_url' => 'https://example.com/page.csv'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'SOURCE_NOT_PUBLIC');

    // Unsupported Content-Type -> SOURCE_UNSUPPORTED
    $mockMime = new MockHandler([
        new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4'),
    ]);
    app()->instance(Client::class, new Client(['handler' => HandlerStack::create($mockMime)]));
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['source_url' => 'https://example.com/file.pdf'])
        ->assertStatus(422)
        ->assertJsonPath('code', 'SOURCE_UNSUPPORTED');

    // Header only without data row -> VALIDATION_FAILED
    $headerOnly = UploadedFile::fake()->createWithContent('header.csv', "email,name\n");
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/sources", ['file' => $headerOnly])
        ->assertStatus(422)
        ->assertJsonPath('code', 'VALIDATION_FAILED');
});
