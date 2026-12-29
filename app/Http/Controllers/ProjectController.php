<?php

namespace App\Http\Controllers;

use App\Enums\ProjectStatus;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Models\Client;
use App\Models\Project;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Project::class);

        $filters = $request->only(['search', 'client_id', 'status', 'overdue', 'trashed']);

        if (! $request->user()->isAdmin()) {
            unset($filters['trashed']);
        }

        $projects = Project::query()
            ->with('client')
            ->filter($filters)
            ->orderBy('deadline')
            ->paginate(10)
            ->withQueryString();

        $clients = Client::query()->orderBy('name')->get(['id', 'name']);
        $statuses = ProjectStatus::cases();
        $trashedCount = $request->user()->isAdmin()
            ? Project::onlyTrashed()->count()
            : 0;

        return view('projects.index', compact('projects', 'clients', 'statuses', 'filters', 'trashedCount'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Project::class);

        $clients = Client::query()->orderBy('name')->get(['id', 'name']);
        $statuses = ProjectStatus::cases();
        $selectedClientId = $request->integer('client_id') ?: null;

        return view('projects.create', compact('clients', 'statuses', 'selectedClientId'));
    }

    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $project = Project::query()->create($request->validated());

        $message = "Project \"{$project->name}\" has been created.";

        if ($request->input('_redirect') === 'back') {
            return redirect()->back()->with('success', $message);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', $message);
    }

    public function show(Project $project): View
    {
        Gate::authorize('view', $project);

        $project->load('client');

        $clients = Client::query()->orderBy('name')->get(['id', 'name']);
        $statuses = ProjectStatus::cases();

        return view('projects.show', compact('project', 'clients', 'statuses'));
    }

    public function edit(Project $project): View
    {
        Gate::authorize('update', $project);

        $clients = Client::query()->orderBy('name')->get(['id', 'name']);
        $statuses = ProjectStatus::cases();

        return view('projects.edit', compact('project', 'clients', 'statuses'));
    }

    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $project->update($request->validated());

        $message = "Project \"{$project->name}\" has been updated.";

        if ($request->input('_redirect') === 'back') {
            return redirect()->back()->with('success', $message);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', $message);
    }

    public function destroy(Project $project): RedirectResponse
    {
        Gate::authorize('delete', $project);

        $name = $project->name;
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', "Project \"{$name}\" moved to trash.");
    }

    public function restore(Project $project): RedirectResponse
    {
        Gate::authorize('restore', $project);

        $project->restore();

        return redirect()
            ->route('projects.index', ['trashed' => 'only'])
            ->with('success', "Project \"{$project->name}\" has been restored.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('export', Project::class);

        $filters = $request->only(['search', 'client_id', 'status', 'overdue', 'trashed']);
        $filename = 'dot-track-projects-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Project Name',
                'Client',
                'Status',
                'Progress (%)',
                'Deadline',
                'Overdue',
                'Budget (IDR)',
            ], ',', '"', '');

            // Use lazy() instead of cursor() so Eloquent eager-loads clients per chunk without N+1 queries.
            $projects = Project::query()
                ->with('client')
                ->filter($filters)
                ->orderBy('deadline')
                ->orderBy('id')
                ->lazy(200);

            foreach ($projects as $project) {
                fputcsv($handle, [
                    $project->name,
                    $project->client?->name ?? '-',
                    $project->status->label(),
                    $project->progress,
                    $project->deadline?->format('Y-m-d') ?? '',
                    $project->is_overdue ? 'Yes' : 'No',
                    $project->budget !== null ? number_format((float) $project->budget, 2, '.', '') : '',
                ], ',', '"', '');
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request): Response
    {
        Gate::authorize('export', Project::class);

        $filters = $request->only(['search', 'client_id', 'status', 'overdue', 'trashed']);

        $projects = Project::query()
            ->with('client')
            ->filter($filters)
            ->orderBy('deadline')
            ->orderBy('id')
            ->get();

        $totalBudget = (float) $projects->sum('budget');
        $generatedAt = now();
        $activeFilters = $this->buildActiveFilterLabels($filters);

        $pdf = Pdf::loadView('projects.export-pdf', compact('projects', 'totalBudget', 'generatedAt', 'activeFilters'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('dot-track-projects-'.now()->format('Y-m-d').'.pdf');
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, string>
     */
    private function buildActiveFilterLabels(array $filters): array
    {
        $labels = [];

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $labels[] = "Search: {$search}";
        }

        if (! empty($filters['client_id'])) {
            $clientName = Client::withTrashed()->where('id', $filters['client_id'])->value('name');
            $labels[] = 'Client: '.($clientName ?? "#{$filters['client_id']}");
        }

        if (! empty($filters['status'])) {
            $status = ProjectStatus::tryFrom((string) $filters['status']);
            $labels[] = 'Status: '.($status?->label() ?? (string) $filters['status']);
        }

        if (filter_var($filters['overdue'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $labels[] = 'Overdue only';
        }

        $trashed = $filters['trashed'] ?? null;

        if ($trashed === 'only') {
            $labels[] = 'Trash: Only trashed';
        } elseif ($trashed === 'with') {
            $labels[] = 'Trash: Including trashed';
        }

        return $labels;
    }
}
