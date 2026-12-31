<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VercelBlobTest extends TestCase
{
    use RefreshDatabase;

    private array $files = [];

    protected function setUp(): void
    {
        putenv('UPLOAD_DRIVER=vercel-blob');
        putenv('BLOB_READ_WRITE_TOKEN=vercel_blob_rw_STORE1_rahasia');
        parent::setUp();

        Http::preventStrayRequests();
        Http::fake(function (Request $r) {
            $this->assertSame('Bearer vercel_blob_rw_STORE1_rahasia', $r->header('Authorization')[0]);
            parse_str(parse_url($r->url(), PHP_URL_QUERY) ?? '', $q);

            if (str_contains(strtolower($r->url()), 'store1.private.blob.vercel-storage.com/')) {
                $path = rawurldecode(ltrim(parse_url($r->url(), PHP_URL_PATH), '/'));

                return isset($this->files[$path]) ? Http::response($this->files[$path]) : Http::response('', 404);
            }
            if ($r->method() === 'PUT') {
                $this->assertSame('private', $r->header('x-vercel-blob-access')[0]);
                $this->files[$q['pathname']] = $r->body();

                return Http::response(['pathname' => $q['pathname']]);
            }
            if (str_ends_with($r->url(), '/delete')) {
                foreach ($r['urls'] as $u) {
                    unset($this->files[$u]);
                }

                return Http::response();
            }

            return isset($this->files[$q['url']])
                ? Http::response(['size' => strlen($this->files[$q['url']]), 'contentType' => 'image/png', 'uploadedAt' => '2026-12-25T00:00:00Z'])
                : Http::response(['error' => ['code' => 'not_found']], 404);
        });
    }

    protected function tearDown(): void
    {
        putenv('UPLOAD_DRIVER');
        putenv('BLOB_READ_WRITE_TOKEN');
        parent::tearDown();
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('bukti.png', file_get_contents(database_path('seeders/images/products/americano.png')));
    }

    public function test_seeder_mengunggah_foto_dan_halaman_bisa_menampilkannya(): void
    {
        $this->seed();

        $this->assertCount(15, $this->files);
        $url = Product::whereNotNull('image')->first()->image_url;
        $this->get('/')->assertOk()->assertSee($url);
        $foto = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertNull($foto->headers->get('Set-Cookie'));
        $this->get('/storage/products/tidak-ada.png')->assertNotFound();
    }

    public function test_bukti_bayar_tersimpan_diganti_dan_tetap_privat(): void
    {
        $this->seed();
        $pelanggan = User::where('email', 'pelanggan@devcoffee.test')->first();
        $order = Order::create(['order_no' => 'DEV-1', 'user_id' => $pelanggan->id, 'order_type' => 'pickup',
            'status' => Order::STATUS_MENUNGGU, 'total' => 1000, 'ordered_at' => now()]);
        $payment = $order->payment()->create(['method' => 'qris', 'amount' => 1000, 'status' => Payment::STATUS_MENUNGGU]);

        $this->actingAs($pelanggan)->post("/pesanan/{$order->id}/bukti", ['proof_image' => $this->png()])->assertSessionHas('success');
        $lama = $payment->fresh()->proof_image;
        $this->assertArrayHasKey($lama, $this->files);

        $this->post("/pesanan/{$order->id}/bukti", ['proof_image' => $this->png()])->assertSessionHas('success');
        $this->assertArrayNotHasKey($lama, $this->files);

        $bukti = $this->get("/pembayaran/{$payment->id}/bukti")->assertOk();
        $this->assertSame($this->files[$payment->fresh()->proof_image], $bukti->streamedContent());

        $this->get('/storage/' . $payment->fresh()->proof_image)->assertNotFound();
        auth()->logout();
        $this->get("/pembayaran/{$payment->id}/bukti")->assertRedirect('/login');
    }

    public function test_memakai_token_oidc_dari_vercel(): void
    {
        putenv('BLOB_READ_WRITE_TOKEN');
        $this->assertNotNull(Storage::disk('public'));
        $adapter = new \App\Services\VercelBlobAdapter(null, 'store_ABC');
        request()->headers->set('x-vercel-oidc-token', 'vercel_blob_rw_STORE1_rahasia');

        $this->assertFalse($adapter->fileExists('products/x.png'));
        Http::assertSent(fn (Request $r) => $r->header('x-vercel-blob-store-id')[0] === 'ABC');
    }
}
