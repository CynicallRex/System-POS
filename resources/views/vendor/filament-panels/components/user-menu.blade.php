{{-- resources/views/vendor/filament-panels/components/user-menu.blade.php --}}
@php
    $user = filament()->auth()->user();
@endphp

<div
    x-data="{ open: false }"
    x-on:click.outside="open = false"
    class="relative fi-user-menu"
>
    {{-- Trigger: avatar + nombre --}}
    <button
        type="button"
        x-on:click="open = !open"
        class="flex items-center gap-2 rounded-lg px-2 py-1.5 transition hover:bg-gray-100 dark:hover:bg-gray-800 focus:outline-none"
    >
        <x-filament-panels::avatar.user :user="$user" />
        <span class="hidden text-sm font-medium text-gray-700 dark:text-gray-200 lg:block">
            {{ filament()->getUserName($user) }}
        </span>
        <svg x-bind:class="open ? 'rotate-180' : ''" class="h-4 w-4 text-gray-400 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    {{-- Dropdown --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute right-0 mt-2 w-56 origin-top-right rounded-xl bg-white shadow-lg ring-1 ring-black/5 dark:bg-gray-900 dark:ring-white/10 z-50"
        style="display: none;"
    >
        {{-- Header: info del usuario --}}
        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800">
            <p class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">
                Sesión activa
            </p>
            <p class="mt-1 text-sm font-medium text-gray-800 dark:text-gray-100 truncate">
                {{ filament()->getUserName($user) }}
            </p>
            <p class="text-xs text-gray-400 dark:text-gray-500 truncate">
                {{ $user->email }}
            </p>
        </div>

        <div class="p-1">
            {{-- Perfil (para cuando lo implementemos en punto 5) --}}
            {{-- <a
                href="#"
                class="flex items-center gap-2 rounded-lg px-3 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800 transition"
            >
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
                Mi perfil
            </a> --}}

            {{-- Logout — formulario POST directo, sin Livewire --}}
            <form method="POST" action="{{ filament()->getLogoutUrl() }}">
                @csrf
                <button
                    type="submit"
                    class="flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950 transition"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</div>