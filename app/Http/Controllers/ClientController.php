<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Client::class);

        $filters = $request->only(['search', 'trashed']);

        if (! $request->user()->isAdmin()) {
            unset($filters['trashed']);
        }

        $clients = Client::query()
            ->withCount('projects')
            ->filter($filters)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $trashedCount = $request->user()->isAdmin()
            ? Client::onlyTrashed()->count()
            : 0;

        return view('clients.index', compact('clients', 'filters', 'trashedCount'));
    }

    public function create(): View
    {
        Gate::authorize('create', Client::class);

        return view('clients.create');
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = Client::query()->create($request->validated());

        return redirect()
            ->route('clients.index')
            ->with('success', "Client \"{$client->name}\" has been created.");
    }

    public function show(Client $client): View
    {
        Gate::authorize('view', $client);

        $client->loadCount('projects');

        $projects = $client->projects()
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderBy('deadline')
            ->paginate(10)
            ->withQueryString();

        $projectTotals = $client->projects()
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as active_projects, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_projects, COALESCE(SUM(budget), 0) as total_budget',
                [ProjectStatus::InProgress->value, ProjectStatus::Completed->value],
            )
            ->first();

        $clientStats = [
            'total_projects' => $client->projects_count,
            'active_projects' => (int) ($projectTotals->active_projects ?? 0),
            'completed_projects' => (int) ($projectTotals->completed_projects ?? 0),
            'total_budget' => (float) ($projectTotals->total_budget ?? 0),
        ];

        $statuses = ProjectStatus::cases();
        $clients = Client::query()->orderBy('name')->get(['id', 'name']);

        return view('clients.show', compact('client', 'projects', 'clientStats', 'statuses', 'clients'));
    }

    public function edit(Client $client): View
    {
        Gate::authorize('update', $client);

        return view('clients.edit', compact('client'));
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        $message = "Client \"{$client->name}\" has been updated.";

        if ($request->input('_redirect') === 'back') {
            return redirect()->back()->with('success', $message);
        }

        return redirect()
            ->route('clients.index')
            ->with('success', $message);
    }

    public function destroy(Client $client): RedirectResponse
    {
        Gate::authorize('delete', $client);

        $name = $client->name;
        $client->delete();

        return redirect()
            ->route('clients.index')
            ->with('success', "Client \"{$name}\" moved to trash.");
    }

    public function restore(Client $client): RedirectResponse
    {
        Gate::authorize('restore', $client);

        $client->restore();

        return redirect()
            ->route('clients.index', ['trashed' => 'only'])
            ->with('success', "Client \"{$client->name}\" has been restored.");
    }
}
