@extends('layouts.base')

@section('body')
    @include('partials.header', ['app' => false])

    <main class="min-h-[60vh]">
        @yield('content')
    </main>

    @include('partials.footer')
@endsection