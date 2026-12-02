@extends('layouts.app')

@section('title', 'Instalasi SISKEDO')

@section('content')
<div class="mx-auto flex max-w-3xl flex-col gap-6">

    <div class="siskedo-card p-6">
        <div class="flex items-start gap-4">
            <div class="flex h-12 w-12 items-center justify-center rounded-siskedo-lg bg-brand-50 text-brand-600">
                <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-semibold text-ink-900">Instalasi SISKEDO</h1>
                <p class="mt-1 text-sm text-ink-500">
                    Sistem Informasi SDN Kedungrejo. Periksa persyaratan server lalu buat akun Super Admin pertama.
                </p>
            </div>
        </div>
    </div>

    <div class="siskedo-card p-6">
        <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-500">Persyaratan Server</h2>
        <ul class="mt-4 divide-y divide-ink-100 text-sm">
            @foreach ($requirements as $key => $requirement)
                <li class="flex items-center justify-between gap-4 py-2">
                    <span class="text-ink-700">{{ $requirement['label'] }}</span>
                    <span class="flex items-center gap-2">
                        <span class="text-xs text-ink-500">{{ $requirement['detail'] }}</span>
                        @if ($requirement['ok'])
                            <x-ui.badge color="green">OK</x-ui.badge>
                        @else
                            <x-ui.badge color="red">Gagal</x-ui.badge>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </div>

    @php($allOk = collect($requirements)->every(fn ($r) => $r['ok']))

    @if ($allOk)
        <div class="siskedo-card p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wide text-ink-500">Buat Akun Super Admin</h2>

            @if ($errors->any())
                <div class="mt-4 rounded-siskedo-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('install.store') }}" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="name" class="mb-1 block text-sm font-medium text-ink-700">Nama Lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required
                        class="w-full rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100"
                        placeholder="Nama lengkap Super Admin" />
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-ink-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required
                        class="w-full rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100"
                        placeholder="admin@siskedo.id" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1 block text-sm font-medium text-ink-700">Kata Sandi</label>
                        <input id="password" name="password" type="password" required
                            class="w-full rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100"
                            placeholder="Minimal 8 karakter" />
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1 block text-sm font-medium text-ink-700">Ulangi Kata Sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required
                            class="w-full rounded-siskedo-md border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-100"
                            placeholder="Ulangi kata sandi" />
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit"
                        class="inline-flex items-center gap-2 rounded-siskedo-md bg-brand-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-300">
                        Selesaikan Instalasi
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
    @else
        <x-ui.alert type="error">
            Persyaratan server belum terpenuhi. Perbaiki item yang ditandai <strong>Gagal</strong> lalu muat ulang halaman ini.
        </x-ui.alert>
    @endif

</div>
@endsection
