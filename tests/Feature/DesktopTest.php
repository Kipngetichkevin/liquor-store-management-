<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

$form = ['shop_name' => 'Corner Shop', 'till' => '123456', 'name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1'];

it('creates the administrator on the first run of the Windows app, once', function () use ($form) {
    config(['app.desktop' => true]);

    $this->get('/login')->assertRedirect('/setup');
    $this->get('/setup')->assertOk();
    $this->post('/setup', $form)->assertRedirect('/products/create');
    expect(User::sole()->role)->toBe('admin')->and(auth()->id())->toBe(User::sole()->id);

    auth()->logout();
    $this->get('/setup')->assertNotFound();
    $this->post('/setup', $form)->assertNotFound();
    $this->get('/login')->assertOk();
});

it('has no first-run page on a website', function () use ($form) {
    $this->get('/login')->assertOk();
    $this->get('/setup')->assertNotFound();
    $this->post('/setup', $form)->assertNotFound();
});

it('uses nothing from the internet on its pages', function () {
    $this->get('/login')->assertDontSee('https://', false);
    $admin = User::factory()->create(['role' => 'admin']);
    foreach (['/dashboard', '/pos', '/settings', '/sales/weekly', '/sales/monthly', '/reports/profit?group=week', '/reports/profit?group=month'] as $page) {
        $this->actingAs($admin)->get($page)->assertOk()->assertDontSee('src="https://', false)->assertDontSee('href="https://', false);
    }
});

it('does not let a deactivated user sign in', function () {
    $user = User::factory()->create(['password' => 'long-enough-1', 'is_active' => false]);
    $this->post('/login', ['email' => $user->email, 'password' => 'long-enough-1'])->assertSessionHasErrors();
    $this->assertGuest();
});
