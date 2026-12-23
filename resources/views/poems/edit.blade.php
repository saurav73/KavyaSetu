@extends('layouts.app')

{{-- Name the poem in the tab title like the poem page does, so several
     open edit tabs (and browser history) can be told apart. e() because
     inline @section content is yielded raw into <title>. --}}
@section('title', 'Edit: ' . e($poem->title))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="mb-8">
        <h1 class="text-3xl font-serif font-bold text-gray-900">Edit Your Poem</h1>
    </div>

    @if ($errors->any())
        <div role="alert" class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-6">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('poems.update', $poem->slug) }}" class="bg-white rounded-lg shadow-md p-8">
        @csrf
        @method('PUT')

        <div class="mb-6">
            <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Poem Title</label>
            <input 
                type="text" 
                id="title" 
                name="title" 
                value="{{ old('title', $poem->title) }}"
                placeholder="Give your poem a beautiful title"
                maxlength="255"
                @error('title') aria-invalid="true" aria-describedby="title-error" @enderror
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                required>
            @error('title')
                <p id="title-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-8">
            <label for="body" class="block text-sm font-medium text-gray-700 mb-2">Your Poem</label>
            <textarea 
                id="body" 
                name="body" 
                rows="15"
                placeholder="Pour your soul into your poem..."
                minlength="10"
                maxlength="100000"
                @error('body') aria-invalid="true" aria-describedby="body-error" @enderror
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent font-serif text-base"
                required>{{ old('body', $poem->body) }}</textarea>
            @error('body')
                <p id="body-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="mb-6">
            <label class="flex items-center">
                <input 
                    type="checkbox" 
                    name="is_published" 
                    value="1"
                    @checked(session()->hasOldInput() ? old('is_published') : $poem->is_published)
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <span class="ml-2 text-sm text-gray-700">Publish this poem</span>
            </label>
        </div>

        <div class="flex gap-4">
            <button 
                type="submit" 
                class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition font-medium">
                Update Poem
            </button>
            <a 
                href="{{ route('poems.show', $poem->slug) }}" 
                class="px-6 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition font-medium">
                Cancel
            </a>
        </div>
    </form>
</div>
@endsection
