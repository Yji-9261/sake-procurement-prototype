<?php

namespace Tests\Feature;

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class LoginViewTest extends TestCase
{
    public function test_login_form_uses_fortify_and_shows_validation_errors(): void
    {
        $this->get('/login')->assertOk()->assertViewIs('login.view')
            ->assertSee('name="_token"', false)
            ->assertSee(route('login.store'));

        $response = $this->from('/login')->post('/login', [])
            ->assertRedirect('/login')->assertSessionHasErrors(['email', 'password']);

        $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue())
            ->get('/login')->assertOk()
            ->assertSee('id="email-error"', false)
            ->assertSee('id="password-error"', false);
    }

    public function test_only_email_is_repopulated_and_errors_are_escaped(): void
    {
        $this->withSession([
            '_old_input' => ['email' => 'demo@example.com', 'password' => 'never-render-this'],
            'errors' => (new ViewErrorBag)->put('default', new MessageBag([
                'email' => ['メールアドレスを確認してください。'],
                'password' => ['パスワードが必要です。'],
                'login' => ['<strong>認証エラー</strong>'],
            ])),
        ]);
        $id = session()->getId();
        session()->save();

        $this->withCookie(config('session.cookie'), $id)->get('/login')->assertOk()
            ->assertSee('demo@example.com')->assertDontSee('never-render-this')
            ->assertSee('メールアドレスを確認してください。')->assertSee('パスワードが必要です。')
            ->assertSee('<strong>認証エラー</strong>');
    }
}
