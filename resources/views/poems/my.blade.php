@extends('layouts.app')

@section('title', 'My Poems')

@section('content')
<div class="max-w-2xl mx-auto px-4 py-10">

    <!-- Header -->
    <div class="flex justify-between items-center mb-8">
        <h1 class="text-3xl font-serif font-bold text-gray-900">
            My Poems
        </h1>

        <a href="{{ route('poems.create') }}"
           class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
            <span aria-hidden="true">+</span> Write
        </a>
    </div>

    <!-- Success Message -->
    @if (session('success'))
        <div role="status" class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    <!-- Empty State -->
    @if ($poems->isEmpty())
        <div class="text-center py-20 bg-gray-50 rounded-xl">
            <p class="text-gray-600 text-lg">
                No poems yet. Start writing your first poem!
            </p>
            <a href="{{ route('poems.create') }}"
               class="inline-block mt-4 px-5 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                Write Your First Poem
            </a>
        </div>
    @else

        <div class="space-y-6">

            @foreach ($poems as $poem)
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 relative">

                <!-- Post Header -->
                <div class="flex items-center justify-between p-4">

                    <div class="flex items-center space-x-3">
                        {{-- Local initial instead of ui-avatars.com: the
                             external image sent the author's name to a
                             third party on every My Poems load (once per
                             poem) and could shift layout while loading.
                             Decorative: the full name sits beside it. --}}
                        <div aria-hidden="true"
                            class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-semibold shrink-0">
                            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </div>

                        <div>
                            <p class="font-semibold text-gray-900">
                                {{ auth()->user()->name }}
                            </p>
                            <p class="text-xs text-gray-500">
                                <time datetime="{{ $poem->created_at->toIso8601String() }}">{{ $poem->created_at->diffForHumans() }}</time>
                                • {{ $poem->reading_time }} min read
                            </p>
                        </div>
                    </div>



                    <!-- 3 Dot Menu -->
                    <div class="relative">
                        <button type="button" onclick="toggleMenu({{ $poem->id }})"
                            id="menu-button-{{ $poem->id }}"
                            aria-label="Actions for {{ $poem->title }}" aria-haspopup="true" aria-expanded="false"
                            aria-controls="menu-{{ $poem->id }}"
                            class="p-2 rounded-full hover:bg-gray-100">
                            <svg class="w-5 h-5 text-gray-600" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                <path d="M6 10a2 2 0 110-4 2 2 0 010 4zm4 0a2 2 0 110-4 2 2 0 010 4zm4 0a2 2 0 110-4 2 2 0 010 4z"/>
                            </svg>
                        </button>

                        <!-- Dropdown -->
                        <div id="menu-{{ $poem->id }}"
                            class="hidden absolute right-0 mt-2 w-32 bg-white border rounded-lg shadow-md z-10">

                            <a href="{{ route('poems.edit', $poem->slug) }}"
                                aria-label="Edit {{ $poem->title }}"
                                class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                Edit
                            </a>

                            <form method="POST" 
                                action="{{ route('poems.destroy', $poem->slug) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                    aria-label="Delete {{ $poem->title }}"
                                    data-title="{{ $poem->title }}"
                                    onclick="return confirm('Delete “' + this.dataset.title + '”?');"
                                    class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-gray-100">
                                    Delete
                                </button>
                            </form>

                        </div>
                    </div>
                </div>

                <!-- Post Content -->
                <div class="px-4 pb-5">
                    <a href="{{ route('poems.show', $poem->slug) }}">
                        <h2 class="text-xl font-bold text-gray-900 hover:text-indigo-600 transition">
                            {{ $poem->title }}
                        </h2>
                    </a>

                    <p class="text-gray-700 mt-3 leading-relaxed">
                        {{ $poem->excerpt }}
                    </p>

                    <div class="mt-4 text-xs">
                        <span class="px-3 py-1 rounded-full 
                            {{ $poem->is_published ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' }}">
                            {{ $poem->is_published ? 'Published' : 'Draft' }}
                        </span>
                    </div>
                </div>

            </div>
            @endforeach

        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $poems->links() }}
        </div>

    @endif

</div>

<!-- Dropdown Script -->
<script>
    function toggleMenu(id) {
        const menu = document.getElementById('menu-' + id);

        document.querySelectorAll('[id^="menu-"]:not([id^="menu-button-"])').forEach(el => {
            if (el !== menu) {
                el.classList.add('hidden');
                document.getElementById('menu-button-' + el.id.slice(5))
                    .setAttribute('aria-expanded', 'false');
            }
        });

        const expanded = menu.classList.toggle('hidden') === false;
        document.getElementById('menu-button-' + id).setAttribute('aria-expanded', expanded);
    }

    // Escape closes any open poem-actions menu, like clicking outside
    // does. If focus was inside the menu, hiding it would drop focus to
    // <body>, so hand it back to that menu's button.
    document.addEventListener('keydown', function(e) {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('[id^="menu-"]:not([id^="menu-button-"])').forEach(el => {
            const refocus = !el.classList.contains('hidden')
                && el.contains(document.activeElement);
            el.classList.add('hidden');
            const button = document.getElementById('menu-button-' + el.id.slice(5));
            button.setAttribute('aria-expanded', 'false');
            if (refocus) button.focus();
        });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.relative')) {
            document.querySelectorAll('[id^="menu-"]:not([id^="menu-button-"])').forEach(el => {
                el.classList.add('hidden');
                document.getElementById('menu-button-' + el.id.slice(5))
                    .setAttribute('aria-expanded', 'false');
            });
        }
    });
</script>

@endsection
