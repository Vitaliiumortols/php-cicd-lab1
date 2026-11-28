@extends('layouts.app')
@section('title', 'Реєстрація')
@section('content')
<div class="card mx-auto shadow-sm" style="max-width: 520px;">
    <div class="card-header bg-white"><h1 class="h3 mb-0">Створення облікового запису</h1></div>
    <div class="card-body">
        <form action="{{ route('register') }}" method="POST">
            @csrf
            <x-form.input name="name" label="Ім'я" required autocomplete="name" />
            <x-form.input name="email" label="Електронна пошта" type="email" required autocomplete="email" />
            <x-form.input name="password" label="Пароль" type="password" required autocomplete="new-password" help="Щонайменше 8 символів" />
            <x-form.input name="password_confirmation" label="Підтвердження пароля" type="password" required autocomplete="new-password" />
            <button type="submit" class="btn btn-primary w-100">Зареєструватися</button>
        </form>
        <p class="text-center mt-3 mb-0">Вже маєте акаунт? <a href="{{ route('login') }}">Увійти</a></p>
    </div>
</div>
@endsection
