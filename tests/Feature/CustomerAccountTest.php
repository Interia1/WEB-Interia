<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_name_without_losing_verification(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('customer.account.update'), [
            'name' => 'Upravene Meno',
            'email' => $user->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Upravene Meno', $user->fresh()->name);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_email_change_requires_new_verification(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('customer.account.update'), [
            'name' => $user->name,
            'email' => 'novy-email@example.com',
        ])->assertRedirect(route('verification.notice'));

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_gallery_window_is_validated_and_saved_only_for_the_current_account(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $rect = ['left' => 120, 'top' => 30, 'width' => 840, 'height' => 600];
        $url = route('customer.gallery-window.update');
        $this->putJson($url, $rect)->assertUnauthorized();
        $this->actingAs($user)->putJson($url, $rect + ['user_id' => $other->id])->assertNoContent();
        $this->putJson($url, ['width' => -1] + $rect)->assertJsonValidationErrors('width');
        $this->assertEquals($rect, $user->fresh()->gallery_window);
        $this->get(route('eshop.catalog.index'))->assertSee('data-saved="'.e(json_encode($rect)).'"', false);
        $this->assertNull($other->fresh()->gallery_window);
        $this->deleteJson(route('customer.gallery-window.reset'))->assertNoContent();
        $this->assertNull($user->fresh()->gallery_window);
        $this->delete(route('customer.gallery-window.reset'))->assertRedirect();
    }
}
