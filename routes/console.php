<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('gamevault:staff {role : admin или manager}', function () {
    $role = $this->argument('role');
    if (! in_array($role, ['admin', 'manager'], true)) {
        $this->error('Укажите admin или manager.');

        return 1;
    }

    $name = trim((string) $this->ask('Имя сотрудника'));
    $email = Str::lower(trim((string) $this->ask('Email')));
    $password = (string) $this->secret('Пароль');
    $validator = Validator::make(compact('name', 'email', 'password'), [
        'name' => 'required|string|max:120', 'email' => 'required|email|max:191|unique:users',
        'password' => 'required|string|min:8',
    ]);

    if ($validator->fails() || strlen($password) > 72 || str_contains($password, "\0")) {
        $this->error($validator->errors()->first() ?: 'Пароль должен занимать не более 72 байт.');

        return 1;
    }

    $user = new User($validator->validated());
    $user->role = $role;
    $user->save();
    $this->info('Учётная запись сотрудника создана.');

    return 0;
})->purpose('Создать учётную запись администратора или менеджера');
