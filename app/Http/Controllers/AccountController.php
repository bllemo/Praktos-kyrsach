<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\Cart;
use App\Services\Checkout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function register(Request $request, Cart $cart)
    {
        $data = $this->contact($request) + $request->validate([
            'password' => $this->passwordRules(), 'consent' => 'accepted',
        ]);
        unset($data['consent']);

        try {
            $user = User::create([...$data, 'consented_at' => now()]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email или телефон уже используется.']);
        }

        Auth::login($user->refresh());

        return $this->signedIn($request, $cart);
    }

    public function login(Request $request, Cart $cart)
    {
        $data = $request->validate(['login' => 'required|string|max:191', 'password' => 'required|string|max:200']);
        $field = str_contains($data['login'], '@') ? 'email' : 'phone';
        $value = $field === 'email' ? Str::lower($data['login']) : $this->phone($data['login']);

        if (strlen($data['password']) > 72 || str_contains($data['password'], "\0")
            || ! Auth::attempt([$field => $value, 'password' => $data['password']])) {
            throw ValidationException::withMessages(['login' => 'Неверные данные для входа.']);
        }

        return $this->signedIn($request, $cart);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function profile(Request $request, Checkout $checkout)
    {
        $orders = Order::where('user_id', $request->user()->id)->with('items')->latest('id')->paginate(10);

        return view('profile', [
            'account' => $request->user(),
            'orders' => $orders,
            'balance' => $checkout->balance($request->user()),
            'orderLabels' => Order::STATES,
            'deliveryMethods' => Checkout::METHODS,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $this->contact($request, $user) + $request->validate([
            'city' => 'nullable|string|max:100', 'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        $old = $user->avatar;
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'local');
        }

        try {
            $user->update($data);
        } catch (UniqueConstraintViolationException) {
            if (isset($data['avatar'])) {
                Storage::disk('local')->delete($data['avatar']);
            }
            throw ValidationException::withMessages(['email' => 'Email или телефон уже используется.']);
        }

        if ($old && $old !== $user->avatar) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('status', 'Профиль обновлён.');
    }

    public function avatar(Request $request, User $user)
    {
        abort_unless($request->user()->is($user), 403);
        abort_unless($user->avatar && Storage::disk('local')->exists($user->avatar), 404);

        return Storage::disk('local')->response($user->avatar, headers: ['X-Content-Type-Options' => 'nosniff']);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|current_password', 'password' => $this->passwordRules(),
        ]);
        $request->user()->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        Password::getRepository()->delete($request->user());
        $request->session()->regenerate();

        return back()->with('status', 'Пароль изменён.');
    }

    public function sendReset(Request $request)
    {
        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower($request->email)]);
        }
        Password::sendResetLink($request->validate(['email' => 'required|email|max:191']));

        return back()->with('status', config('mail.default') === 'log'
            ? 'Локальный режим. Если адрес зарегистрирован, ссылка для сброса записана в журнал GameVault.'
            : 'Если адрес зарегистрирован, мы отправили ссылку для сброса пароля.');
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:191', 'token' => 'required|string|max:100',
            'password' => $this->passwordRules(),
        ]);
        $data['email'] = Str::lower($data['email']);
        $data['password_confirmation'] = $request->input('password_confirmation');
        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => 'Ссылка недействительна или истекла. Запросите новую.']);
        }

        return redirect()->route('login')->with('status', 'Пароль изменён. Войдите в аккаунт.');
    }

    private function signedIn(Request $request, Cart $cart)
    {
        $request->session()->regenerate();
        $cart->merge($request);

        return $request->user()->role === 'customer'
            ? redirect()->intended(route('profile'))
            : redirect()->route('staff.orders');
    }

    private function contact(Request $request, ?User $user = null): array
    {
        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower($request->email)]);
        }
        if (is_string($request->phone)) {
            $request->merge(['phone' => $this->phone($request->phone)]);
        }

        return $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['required', 'regex:/^\+[1-9][0-9]{9,14}$/', Rule::unique('users')->ignore($user?->id)],
        ]);
    }

    private function phone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($digits) === 11 && $digits[0] === '8') {
            $digits = '7'.substr($digits, 1);
        }

        return '+'.$digits;
    }

    private function passwordRules(): array
    {
        return ['required', 'string', 'min:8', 'confirmed', function ($attribute, $value, $fail) {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Пароль должен занимать не более 72 байт.');
            }
        }];
    }
}
