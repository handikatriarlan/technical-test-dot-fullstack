<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DOT-Track Projects Report</title>
    <style>
        @page {
            margin: 22px 26px 38px 26px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9px;
            color: #141413;
            background-color: #FFFFFF;
        }

        .header-band {
            background-color: #141413;
            color: #FFFFFF;
            padding: 16px 20px;
            margin-bottom: 14px;
            border-radius: 4px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #FFFFFF;
            margin: 0 0 2px 0;
        }

        .subtitle {
            font-size: 9px;
            color: #D6D3CB;
            margin: 0;
        }

        .meta-right {
            text-align: right;
            font-size: 8px;
            color: #D6D3CB;
            line-height: 1.5;
        }

        .meta-strong {
            color: #FFFFFF;
            font-weight: bold;
        }

        .filters-bar {
            background-color: #F6F5F1;
            border: 1px solid #E5E4DF;
            border-radius: 3px;
            padding: 7px 10px;
            margin-bottom: 12px;
            font-size: 8px;
            color: #52524E;
        }

        .filters-label {
            font-weight: bold;
            color: #141413;
            margin-right: 6px;
        }

        .filter-badge {
            display: inline-block;
            background-color: #FFFFFF;
            border: 1px solid #D6D3CB;
            color: #141413;
            padding: 2px 7px;
            border-radius: 3px;
            margin-right: 4px;
            font-size: 7.5px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #E5E4DF;
        }

        table.data-table thead th {
            background-color: #ECEAE3;
            color: #141413;
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            padding: 8px 8px;
            border-bottom: 1px solid #D6D3CB;
            text-align: left;
        }

        table.data-table thead th.right,
        table.data-table tbody td.right,
        table.data-table tfoot td.right {
            text-align: right;
        }

        table.data-table thead th.center,
        table.data-table tbody td.center {
            text-align: center;
        }

        table.data-table tbody td {
            padding: 7px 8px;
            border-bottom: 1px solid #E5E4DF;
            vertical-align: middle;
            font-size: 8.5px;
            color: #141413;
        }

        table.data-table tbody tr.zebra td {
            background-color: #FAF9F5;
        }

        .project-name {
            font-weight: bold;
            color: #141413;
        }

        .archived-tag {
            font-size: 7px;
            color: #6B6B66;
            font-weight: normal;
            margin-left: 4px;
        }

        .client-name {
            color: #52524E;
        }

        .mono {
            font-family: "DejaVu Sans Mono", monospace;
            font-size: 8px;
        }

        .status-pill {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
            border: 1px solid transparent;
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
            border-color: #FDE68A;
        }

        .status-in_progress {
            background-color: #E0F2FE;
            color: #075985;
            border-color: #BAE6FD;
        }

        .status-completed {
            background-color: #DCFCE7;
            color: #166534;
            border-color: #BBF7D0;
        }

        .overdue-badge {
            display: inline-block;
            background-color: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
        }

        .on-track {
            color: #6B6B66;
            font-size: 8px;
        }

        table.data-table tfoot td {
            background-color: #F6F5F1;
            border-top: 1.5px solid #141413;
            padding: 9px 8px;
            font-weight: bold;
            font-size: 8.5px;
            color: #141413;
        }

        .empty-row {
            text-align: center;
            color: #6B6B66;
            padding: 24px 8px;
            font-style: italic;
        }

        .footer {
            position: fixed;
            bottom: -24px;
            left: 0;
            right: 0;
            font-size: 7.5px;
            color: #6B6B66;
            border-top: 1px solid #E5E4DF;
            padding-top: 5px;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .page-number:after {
            content: "Page " counter(page) " of " counter(pages);
        }
    </style>
</head>
<body>
    <div class="header-band">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">DOT-Track</p>
                    <p class="subtitle">Project Monitoring Report</p>
                </td>
                <td class="meta-right">
                    <div><span class="meta-strong">Exported:</span> {{ $generatedAt->format('d M Y, H:i') }} WIB</div>
                    <div><span class="meta-strong">Records:</span> {{ $projects->count() }} {{ $projects->count() === 1 ? 'project' : 'projects' }}</div>
                </td>
            </tr>
        </table>
    </div>

    @if (! empty($activeFilters))
        <div class="filters-bar">
            <span class="filters-label">Active filters:</span>
            @foreach ($activeFilters as $filterLabel)
                <span class="filter-badge">{{ $filterLabel }}</span>
            @endforeach
        </div>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;" class="center">#</th>
                <th style="width: 28%;">Project Name</th>
                <th style="width: 20%;">Client</th>
                <th style="width: 11%;" class="center">Status</th>
                <th style="width: 8%;" class="right">Progress</th>
                <th style="width: 10%;" class="center">Deadline</th>
                <th style="width: 8%;" class="center">Overdue</th>
                <th style="width: 11%;" class="right">Budget (IDR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($projects as $index => $project)
                <tr class="{{ $index % 2 === 1 ? 'zebra' : '' }}">
                    <td class="center mono">{{ $index + 1 }}</td>
                    <td>
                        <span class="project-name">{{ $project->name }}</span>
                        @if ($project->trashed())
                            <span class="archived-tag">(Trashed)</span>
                        @endif
                    </td>
                    <td class="client-name">{{ $project->client?->name ?? '-' }}</td>
                    <td class="center">
                        <span class="status-pill status-{{ $project->status->value }}">{{ $project->status->label() }}</span>
                    </td>
                    <td class="right mono">{{ $project->progress }}%</td>
                    <td class="center mono">{{ $project->deadline?->format('d M Y') ?? '-' }}</td>
                    <td class="center">
                        @if ($project->is_overdue)
                            <span class="overdue-badge">Overdue</span>
                        @else
                            <span class="on-track">No</span>
                        @endif
                    </td>
                    <td class="right mono">{{ $project->formatted_budget }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-row">No projects match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($projects->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="7" class="right">Total Budget ({{ $projects->count() }} {{ $projects->count() === 1 ? 'project' : 'projects' }})</td>
                    <td class="right mono">Rp {{ number_format($totalBudget, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td>DOT-Track internal report. Generated on {{ $generatedAt->format('d M Y, H:i') }}.</td>
                <td style="text-align: right;"><span class="page-number"></span></td>
            </tr>
        </table>
    </div>
</body>
</html>
