<x-guest-layout>
    <x-auth-card>
        <x-slot name="logo">
            <a href="/">
                <x-application-logo class="w-20 h-20 fill-current text-gray-500 text-4xl" />
            </a>
        </x-slot>

        <h1 class="mb-2 text-lg font-semibold text-gray-800">两步验证</h1>
        <p class="mb-4 text-sm text-gray-600">输入身份验证器应用中的六位验证码，或使用一条一次性恢复码。</p>

        <x-auth-validation-errors class="mb-4" :errors="$errors" />

        <form method="POST" action="{{ url('/two-factor-challenge') }}">
            @csrf

            <div>
                <x-label for="code" value="验证码或恢复码" />
                <x-input id="code" class="block mt-1 w-full" type="text" name="code" value="{{ old('code') }}" required autofocus autocomplete="one-time-code" />
            </div>

            <div class="mt-4 flex items-center justify-between">
                <a class="underline text-sm text-gray-600 hover:text-gray-900" href="{{ route('login') }}">返回登录</a>
                <x-button>验证并登录</x-button>
            </div>
        </form>
    </x-auth-card>
</x-guest-layout>
