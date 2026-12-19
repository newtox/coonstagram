<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_error_code_gets_the_site_design(): void
    {
        Route::get('/fails/{code}', fn (int $code) => abort($code));

        $texts = [400 => '4xx', 401 => '4xx', 402 => '4xx', 403 => '403', 404 => '404', 405 => '4xx', 413 => '413', 419 => '419', 422 => '4xx', 429 => '429', 500 => '500', 502 => '500', 503 => '503'];
        foreach ($texts as $code => $key) {
            $this->get('/fails/'.$code)->assertStatus($code)
                ->assertSee('<title>'.$code.' – Coonstagram</title>', false)
                ->assertSee(__('errors.error_'.$key.'_title'), false);
        }
    }

    public function test_unknown_urls_show_the_404_in_the_chosen_language(): void
    {
        $this->withSession(['locale' => 'en'])->get('/does-not-exist')->assertNotFound()
            ->assertSee(__('errors.error_404_title', [], 'en'));
    }
}
