@extends('layouts.base')

@section('body')
    @include('partials.header', ['app' => true])

    <main>
        {{-- app-shell: latar neumorphic (abu lembut / gelap) di belakang sidebar + konten --}}
        <div class="app-shell flex min-h-[70vh]">
            @include('partials.sidebar')

            <div class="min-w-0 flex-1">
                @if (session('status'))
                    <div class="mx-auto max-w-6xl px-4 pt-6">
                        <p class="card !p-3 text-sm">{{ session('status') }}</p>
                    </div>
                @endif

                @yield('content')
            </div>
        </div>
    </main>

    {{-- mt-0: footer menempel langsung ke bawah area aplikasi --}}
    @include('partials.footer', ['mt' => 'mt-0'])
@endsection