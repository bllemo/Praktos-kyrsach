<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Checkout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class GameVaultTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_cart_is_preserved_and_account_signs_in_with_phone(): void
    {
        $product = Product::firstOrFail();
        $this->get(route('home'))->assertOk()->assertSee($product->name);
        $this->get(route('item', $product))->assertOk();
        $this->from(route('item', $product))->post(route('cart.change', $product), ['action' => 'add'])->assertRedirect();
        $this->get(route('cart'))->assertOk()->assertSee($product->name);
        $this->get(route('item', $product))->assertOk()->assertSee('Убрать из корзины');
        $this->get(route('checkout.start'))->assertRedirect(route('login'));

        $this->post(route('register'), [
            'name' => 'Игрок', 'email' => 'PLAYER@example.test', 'phone' => '8 (999) 123-45-67',
            'password' => 'GameVault123', 'password_confirmation' => 'GameVault123', 'consent' => '1', 'role' => 'admin',
        ])->assertRedirect(route('checkout.start'));
        $account = User::where('email', 'player@example.test')->firstOrFail();
        $this->assertSame('customer', $account->role);
        $this->assertDatabaseHas('cart_items', ['user_id' => $account->id, 'product_id' => $product->id, 'quantity' => 1]);
        $this->get(route('cart', ['checkout' => 1]))->assertOk()->assertSee('Оформление заказа');
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login'), ['login' => '+7 999 123 45 67', 'password' => 'GameVault123'])->assertRedirect(route('profile'));
        $this->assertAuthenticatedAs($account);
    }

    public function test_quote_order_and_bonus_have_server_side_validation_and_idempotency(): void
    {
        Mail::fake();
        $buyer = User::factory()->create();
        $product = Product::firstOrFail();
        $product->update(['price' => 100000]);
        $this->actingAs($buyer)->post(route('cart.change', $product), ['action' => 'add'])->assertSessionHasNoErrors();
        $options = ['promo' => 'game10', 'points' => 0, 'delivery_method' => 'pickup'];
        $quote = $this->postJson(route('checkout.quote'), $options)
            ->assertOk()->assertJson(['quantity' => 1, 'promo_discount' => 10000, 'points_earned' => 45, 'total' => 90000])->json();

        $payload = $options + ['fingerprint' => str_repeat('0', 64), 'checkout_key' => (string) Str::uuid(), 'consent' => '1'];
        $this->post(route('checkout.place'), $payload)->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $payload['fingerprint'] = $quote['fingerprint'];
        $this->post(route('checkout.place'), $payload)->assertRedirect(route('profile').'#orders')->assertSessionHasNoErrors();
        $this->post(route('checkout.place'), $payload)->assertRedirect(route('profile').'#orders');
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(11, $product->refresh()->stock);
        $this->assertSame(45, app(Checkout::class)->balance($buyer));
        Mail::assertNothingSent();
        $this->get(route('profile'))->assertOk()->assertSee('История заказов')->assertSee($product->name);

        $this->post(route('cart.change', $product), ['action' => 'add'])->assertSessionHasNoErrors();
        $this->postJson(route('checkout.quote'), [...$options, 'points' => 46])->assertUnprocessable();
        $spend = [...$options, 'points' => 40, 'delivery_method' => 'courier'];
        $withPoints = $this->postJson(route('checkout.quote'), $spend)->assertOk()
            ->assertJson(['points_used' => 40, 'points_earned' => 0, 'delivery_cost' => 30000, 'total' => 116000])->json();
        $this->post(route('checkout.place'), $spend + [
            'fingerprint' => $withPoints['fingerprint'], 'checkout_key' => (string) Str::uuid(),
            'consent' => '1', 'delivery_address' => 'Томск, ул. Тестовая, 1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(5, app(Checkout::class)->balance($buyer));

        $order = Order::latest('id')->firstOrFail();
        $this->post(route('staff.orders.status', $order), ['status' => 'cancelled'])->assertForbidden();
        $manager = User::factory()->create(['role' => 'manager']);
        $this->actingAs($manager)->get(route('staff.catalog'))->assertForbidden();
        $this->get(route('staff.orders'))->assertOk()->assertSee('Причина отмены')->assertDontSee('Отправить email');
        $this->post(route('staff.orders.contact', $order), ['body' => 'Старый способ отправки'])->assertNotFound();
        $this->post(route('staff.orders.status', $order), ['status' => 'cancelled'])->assertSessionHasErrors('cancellation_reason');
        $this->assertSame('placed', $order->refresh()->status);
        $cancel = ['status' => 'cancelled', 'cancellation_reason' => 'Игра недоступна на складе.'];
        $this->post(route('staff.orders.status', $order), $cancel)->assertSessionHasNoErrors();
        $this->post(route('staff.orders.status', $order), $cancel)->assertSessionHasErrors('status');
        $this->assertSame(45, app(Checkout::class)->balance($buyer));
        $this->assertSame(11, $product->refresh()->stock);
        $this->actingAs($buyer)->get(route('profile'))->assertOk()->assertSee($cancel['cancellation_reason']);
        $this->actingAs(User::factory()->create())->get(route('profile'))->assertOk()->assertDontSee($cancel['cancellation_reason']);
        Mail::assertNothingSent();
    }

    public function test_visible_catalog_favorites_reviews_and_admin_moderation(): void
    {
        $game = Product::firstOrFail();
        $other = Product::where('id', '!=', $game->id)->firstOrFail();
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->get(route('catalog', ['sort' => 'rating']))->assertOk()->assertSee($game->name);
        $this->get(route('catalog', ['players' => 90]))->assertOk()->assertDontSee($game->name);
        $this->get(route('catalog', ['q' => 'Activity']))->assertOk()->assertSee('Activity Original');

        $this->actingAs($customer)->post(route('favorites.change', $game), ['selected' => 1])->assertSessionHasNoErrors();
        $this->get(route('favorites'))->assertOk()->assertSee($game->name)->assertDontSee($other->name);
        $this->post(route('reviews.save', $game), ['rating' => 5, 'body' => '<b>Хорошая игра</b>'])
            ->assertRedirect(route('item', $game).'#reviews')->assertSessionHasNoErrors();
        $this->get(route('item', $game))->assertOk()->assertSee('&lt;b&gt;Хорошая игра&lt;/b&gt;', false);
        $review = DB::table('reviews')->where('product_id', $game->id)->value('id');
        $this->actingAs($admin)->get(route('staff.controls'))->assertOk()->assertSee('Промокоды');
        $this->post(route('staff.review', $review), ['is_visible' => 0])->assertSessionHasNoErrors();
        $this->get(route('item', $game))->assertDontSee('Хорошая игра');
        $game->update(['is_active' => false]);
        $this->get(route('item', $game))->assertNotFound();
    }

    public function test_password_reset_link_is_sent_and_token_is_single_use(): void
    {
        app()->setLocale('ru');
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasNoErrors();
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $message = $messages->first()->getOriginalMessage();
        $this->assertSame($user->email, $message->getTo()[0]->getAddress());
        $this->assertSame('Сброс пароля GameVault', $message->getSubject());
        $this->assertSame(1, preg_match('~/password/reset/([a-f0-9]+)\?email=~', $message->getTextBody(), $matches));

        $data = ['email' => $user->email, 'token' => $matches[1], 'password' => 'Changed1234', 'password_confirmation' => 'Changed1234'];
        $this->post(route('password.update'), $data)->assertRedirect(route('login'));
        $this->post(route('password.update'), $data)->assertSessionHasErrors('email');
        $this->post(route('login'), ['login' => $user->email, 'password' => 'Changed1234'])->assertRedirect(route('profile'));
    }

    public function test_deleting_a_card_keeps_existing_orders_and_allows_cart_removal(): void
    {
        Mail::fake();
        $customer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $game = Product::firstOrFail();
        $options = ['delivery_method' => 'pickup'];
        $this->actingAs($customer)->post(route('cart.change', $game), ['action' => 'add'])->assertSessionHasNoErrors();
        $quote = $this->postJson(route('checkout.quote'), $options)->assertOk()->json();
        $this->post(route('checkout.place'), $options + [
            'fingerprint' => $quote['fingerprint'], 'checkout_key' => (string) Str::uuid(), 'consent' => '1',
        ])->assertSessionHasNoErrors();
        $this->post(route('cart.change', $game), ['action' => 'add'])->assertSessionHasNoErrors();
        $this->delete(route('staff.product.delete', $game))->assertForbidden();
        $this->actingAs($admin)->delete(route('staff.product.delete', $game))->assertRedirect(route('staff.catalog'));
        $this->assertSoftDeleted($game);
        $this->get(route('item', $game))->assertNotFound()->assertSee('404');
        $order = Order::firstOrFail();
        $this->post(route('staff.orders.status', $order), ['status' => 'cancelled', 'cancellation_reason' => 'Игра снята с продажи.'])->assertSessionHasNoErrors();
        $this->assertSame(12, Product::withTrashed()->findOrFail($game->id)->stock);
        $this->actingAs($customer)->get(route('profile'))->assertOk()->assertSee($game->name);
        $this->get(route('cart'))->assertOk()->assertSee('Позиция недоступна');
        $this->post(route('cart.change', $game), ['action' => 'remove'])->assertSessionHasNoErrors();
        $this->get(route('cart'))->assertOk()->assertSee('Корзина пуста');
    }
}
