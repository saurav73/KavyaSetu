@extends('layouts.app')

@section('title', e($poem->title))
@section('meta_description', e(\Illuminate\Support\Str::squash($poem->excerpt)))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Success Message -->
    @if (session('success'))
        <div role="status" class="mb-6 bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg">
            {{ session('success') }}
        </div>
    @endif

    <!-- Poem Header -->
    <div class="mb-8 border-b border-gray-200 pb-8">
        <h1 class="text-4xl font-serif font-bold text-gray-900 mb-4">{{ $poem->title }}</h1>

        {{-- Only the author can reach a draft's page, but nothing on it
             said so — it looked identical to a published poem, unlike
             My Poems which badges Draft/Published. --}}
        @unless ($poem->is_published)
            <p class="mb-4">
                <span class="px-3 py-1 rounded-full text-xs bg-yellow-100 text-yellow-700">Draft</span>
                <span class="ml-2 text-sm text-gray-500">Only you can see this poem. Publish it from Edit to share it.</span>
            </p>
        @endunless

        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-4">
                <div>
                    <p class="font-medium text-gray-900">{{ $poem->user->name }}</p>
                    <p class="text-sm text-gray-500">
                        <time datetime="{{ $poem->created_at->toIso8601String() }}">{{ $poem->created_at->format('F j, Y') }}</time>
                        @if ($poem->created_at->ne($poem->updated_at))
                            <span class="ml-2">(edited <time datetime="{{ $poem->updated_at->toIso8601String() }}">{{ $poem->updated_at->format('F j, Y') }}</time>)</span>
                        @endif
                    </p>
                </div>
            </div>

            @if ($poem->isOwnedByCurrentUser())
                <div class="flex gap-2">
                    <a 
                        href="{{ route('poems.edit', $poem->slug) }}"
                        aria-label="Edit {{ $poem->title }}"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                        Edit
                    </a>
                    <form
                        method="POST"
                        action="{{ route('poems.destroy', $poem->slug) }}"
                        data-title="{{ $poem->title }}"
                        onsubmit="return confirm('Are you sure you want to delete “' + this.dataset.title + '”?');"
                        class="inline">
                        @csrf
                        @method('DELETE')
                        <button 
                            type="submit"
                            aria-label="Delete {{ $poem->title }}"
                            class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                            Delete
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    <!-- Poem Content -->
    <div class="prose prose-lg max-w-none mb-12">
        <div class="font-serif text-xl leading-relaxed text-gray-800 whitespace-pre-line">
            {{ $poem->body }}
        </div>
    </div>

    <!-- Poem Stats -->
    <div class="bg-gray-50 rounded-lg p-6 flex gap-8">
        <div>
            <p class="text-sm text-gray-600">Reading Time</p>
            <p class="text-2xl font-bold text-gray-900">{{ $poem->reading_time }} min</p>
        </div>
        <div>
            <p class="text-sm text-gray-600">Word Count</p>
            <p class="text-2xl font-bold text-gray-900">{{ $poem->word_count }}</p>
        </div>
    </div>

    <!-- Back Link -->
    <div class="mt-8">
        <a 
            href="{{ route('poems.index') }}"
            class="text-indigo-600 hover:text-indigo-700 transition font-medium">
            <span aria-hidden="true">←</span> Back to All Poems
        </a>
    </div>
</div>
@endsection