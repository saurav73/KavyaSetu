@extends('layouts.app')

@section('title', 'Discover Poems')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex justify-between items-center mb-10">
            <h1 class="text-4xl font-serif font-bold text-gray-900">Latest Poems</h1>
            @auth
                <a href="{{ route('poems.create') }}"
                   class="inline-flex items-center px-5 py-2.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Write New
                </a>
            @endauth
        </div>

        <!-- Success Message -->
        @if (session('success'))
            <div role="status" class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
                {{ session('success') }}
            </div>
        @endif

        @if ($poems->isEmpty())
            {{-- "Be the first" was a dead end: guests cannot write until
                 they register, and signed-in poets got no link either
                 (unlike the My Poems empty state). Offer the next step. --}}
            <div class="text-center py-20">
                <p class="text-gray-500 text-xl">No published poems yet... be the first to share yours!</p>
                @auth
                    <a href="{{ route('poems.create') }}"
                       class="inline-block mt-4 px-5 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                        Write a Poem
                    </a>
                @else
                    <a href="{{ route('register') }}"
                       class="inline-block mt-4 px-5 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                        Join to Share Yours
                    </a>
                @endauth
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach ($poems as $poem)
                    @include('poems.poem-card')
                @endforeach
            </div>

            <div class="mt-12">
                {{ $poems->links() }}
            </div>
        @endif
    </div>
@endsection