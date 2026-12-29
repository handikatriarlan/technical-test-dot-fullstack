@php
    $project->loadMissing('client');
    $projectUrl = \Illuminate\Support\Facades\Route::has('projects.show')
        ? route('projects.show', $project)
        : url('/projects/'.$project->id);
    $isCompleted = $eventType === 'completed';
    $heading = $isCompleted ? 'Project completed' : 'New project created';
    $summary = $isCompleted
        ? 'This project has been marked as completed. Review the final summary below.'
        : 'A new project has been added to DOT-Track. Review the details below.';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}: {{ $project->name }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F6F5F1; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #141413;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #F6F5F1; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 560px; background-color: #FFFFFF; border: 1px solid #E5E4DF; border-radius: 8px; overflow: hidden;">
                    <tr>
                        <td style="background-color: #141413; padding: 18px 28px;">
                            <span style="font-size: 16px; font-weight: 700; letter-spacing: 0.02em; color: #FFFFFF;">DOT-Track</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 28px;">
                            <h1 style="margin: 0 0 10px 0; font-size: 20px; font-weight: 600; color: #141413;">{{ $heading }}</h1>
                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 1.5; color: #52524E;">{{ $summary }}</p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-top: 1px solid #E5E4DF; border-bottom: 1px solid #E5E4DF; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 10px 0; font-size: 13px; color: #6B6B66; width: 130px; border-bottom: 1px solid #F0EFEA;">Client</td>
                                    <td style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #141413; border-bottom: 1px solid #F0EFEA;">{{ $project->client?->name ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; font-size: 13px; color: #6B6B66; border-bottom: 1px solid #F0EFEA;">Project</td>
                                    <td style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #141413; border-bottom: 1px solid #F0EFEA;">{{ $project->name }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; font-size: 13px; color: #6B6B66; border-bottom: 1px solid #F0EFEA;">Status</td>
                                    <td style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #141413; border-bottom: 1px solid #F0EFEA;">{{ $project->status->label() }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; font-size: 13px; color: #6B6B66; border-bottom: 1px solid #F0EFEA;">Progress</td>
                                    <td style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #141413; border-bottom: 1px solid #F0EFEA;">{{ $project->progress }}%</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; font-size: 13px; color: #6B6B66; border-bottom: 1px solid #F0EFEA;">Deadline</td>
                                    <td style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #141413; border-bottom: 1px solid #F0EFEA;">{{ $project->deadline?->format('d M Y') ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; font-size: 13px; color: #6B6B66;">Budget</td>
                                    <td style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #141413;">{{ $project->formatted_budget }}</td>
                                </tr>
                            </table>

                            <table role="presentation" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="background-color: #141413; border-radius: 6px;">
                                        <a href="{{ $projectUrl }}" style="display: inline-block; padding: 11px 20px; font-size: 13px; font-weight: 600; color: #FFFFFF; text-decoration: none;">View project</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 16px 28px; background-color: #FAF9F5; border-top: 1px solid #E5E4DF; font-size: 12px; color: #6B6B66;">
                            Sent by DOT-Track project monitoring.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
