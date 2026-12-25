<?php

namespace App\Http\Controllers;

use App\Http\Requests\PoemStoreRequest;
use App\Http\Requests\PoemUpdateRequest;
use App\Models\Poem;

/**
 * Handles the poem lifecycle: the public poem feed, detail pages,
 * and author-scoped create, edit, and delete actions.
 */
class PoemController extends Controller
{
    /**
     * Show the public feed of published poems, newest first.
     */
    public function index()
    {
        // Secondary id ordering: poems created in the same second tie on
        // created_at, and without a tiebreaker their order can differ
        // between page queries, duplicating or skipping poems in the feed.
        $poems = Poem::latest()
            ->orderByDesc('id')
            ->with('user:id,name')
            ->where('is_published', true)
            ->simplePaginate(12);

        return view('poems.index', compact('poems'));
    }

    /**
     * Show one poem. Drafts are hidden from everyone except the author.
     */
    public function show(Poem $poem)
    {
        if (!$poem->is_published && $poem->user_id !== auth()->id()) {
            abort(404);
        }

        $poem->load('user:id,name');
        return view('poems.show', compact('poem'));
    }

    /**
     * Show the form for writing a new poem.
     */
    public function create()
    {
        return view('poems.create');
    }

    /**
     * Store a newly written poem for the logged-in user.
     */
    public function store(PoemStoreRequest $request)
    {
        $poem = auth()->user()->poems()->create($request->validated());

        return redirect()
            ->route('poems.show', $poem->slug)
            ->with('success', 'Your poem has been saved as a draft.');
    }

    /**
     * Show the edit form. Only the poem's author may open it.
     */
    public function edit(Poem $poem)
    {
        $this->authorize('update', $poem);
        return view('poems.edit', compact('poem'));
    }

    /**
     * Update a poem. Only the poem's author may change it.
     */
    public function update(PoemUpdateRequest $request, Poem $poem)
    {
        $this->authorize('update', $poem);
        $poem->update($request->validated());

        // Name the resulting visibility: this form is also where a poem
        // is published/unpublished, and a bare "Poem updated." left the
        // author unsure whether the Publish toggle took effect.
        return redirect()
            ->route('poems.show', $poem->slug)
            ->with('success', $poem->is_published
                ? 'Poem updated and published.'
                : 'Poem updated and saved as a private draft.');
    }

    /**
     * Delete a poem. Only the poem's author may delete it.
     */
    public function destroy(Poem $poem)
    {
        $this->authorize('delete', $poem);
        $poem->delete();

        return redirect()->route('poems.my')->with('success', 'Poem deleted.');
    }

    /**
     * Show the logged-in user's own poems, including drafts.
     */
    public function myPoems()
    {
        // orderByDesc('id') breaks created_at ties (same-second poems)
        // so pagination order stays stable between page queries.
        $poems = auth()->user()->poems()->latest()->orderByDesc('id')->simplePaginate(10);
        return view('poems.my', compact('poems'));
    }
}