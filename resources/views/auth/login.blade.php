<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход в панель управления — Laptop Shop</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
<div class="bg-white w-full max-w-md rounded-2xl shadow-md p-8">
    <h1 class="text-2xl font-bold text-gray-900 mb-2">Панель продавца</h1>
    <p class="text-sm text-gray-500 mb-6">Введите данные учётной записи для входа</p>

    @if ($errors->any())
        <div class="mb-4 p-3 rounded-lg bg-red-50 text-red-600 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Пароль</label>
            <input type="password" name="password" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <button type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-lg transition cursor-pointer">
            Войти
        </button>
    </form>

    <div class="mt-6 text-center">
        <a href="/" class="text-sm text-gray-500 hover:text-gray-700">← Вернуться на витрину</a>
    </div>
</div>
</body>
</html>
