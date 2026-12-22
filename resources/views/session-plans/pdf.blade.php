<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Session Plan - {{ $sessionPlan->topic }}</title>

    <style>
        @page {
            margin: 35px 40px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #263329;
            font-size: 12px;
            line-height: 1.5;
        }

        .header {
            border-bottom: 3px solid #277B2D;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }

        .header-brand {
            width: 100%;
            margin-bottom: 18px;
        }

        .header-brand td {
            vertical-align: middle;
        }

        .logo {
            width: 65px;
            height: auto;
        }

        .brand {
            color: #277B2D;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .brand-subtitle {
            color: #708B72;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
        }

        .document-label {
            color: #708B72;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 18px;
        }

        .topic {
            font-size: 23px;
            font-weight: bold;
            margin: 5px 0;
            color: #263329;
        }

        .category {
            display: inline-block;
            background: #EAF4EA;
            color: #277B2D;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 9px;
            font-weight: bold;
        }

        .section {
            margin-top: 23px;
            page-break-inside: avoid;
        }

        .section-title {
            color: #277B2D;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #DCE6DC;
            padding-bottom: 7px;
            margin-bottom: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .details td {
            width: 50%;
            padding: 8px 10px;
            border: 1px solid #E5EAE5;
            vertical-align: top;
        }

        .label {
            display: block;
            color: #708B72;
            font-size: 9px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .value {
            font-weight: bold;
            color: #263329;
        }

        .objective {
            background: #F4F8F4;
            border-left: 3px solid #277B2D;
            padding: 12px 14px;
        }

        .equipment th,
        .equipment td {
            padding: 9px 11px;
            border-bottom: 1px solid #E5EAE5;
            text-align: left;
        }

        .equipment th {
            background: #F4F8F4;
            color: #708B72;
            font-size: 9px;
            text-transform: uppercase;
        }

        .equipment td:last-child,
        .equipment th:last-child {
            text-align: right;
            width: 25%;
        }

        .activity {
            border: 1px solid #E1E9E1;
            border-radius: 6px;
            margin-bottom: 13px;
            page-break-inside: avoid;
        }

        .activity-header {
            background: #F4F8F4;
            padding: 10px 12px;
            border-bottom: 1px solid #E1E9E1;
        }

        .activity-number {
            color: #277B2D;
            font-weight: bold;
            margin-right: 7px;
        }

        .activity-name {
            font-weight: bold;
            font-size: 11px;
        }

        .activity-duration {
            float: right;
            color: #277B2D;
            font-size: 9px;
            font-weight: bold;
        }

        .activity-body {
            padding: 10px 13px;
        }

        .task {
            margin-bottom: 5px;
            padding-left: 12px;
        }

        .task-bullet {
            color: #277B2D;
            font-weight: bold;
        }

        .muted {
            color: #849187;
            font-style: italic;
        }

        .footer {
            border-top: 1px solid #DCE6DC;
            margin-top: 30px;
            padding-top: 10px;
            color: #849187;
            font-size: 9px;
            text-align: center;
        }
    </style>
</head>

<body>

    @php
        $logoPath = public_path('logo.png');

        $coachName = $sessionPlan->coach
            ? trim($sessionPlan->coach->firstname . ' ' . $sessionPlan->coach->lastname)
            : '—';

        $group = $sessionPlan->group;
        $schoolName = $group?->school?->name ?? '—';

        $duration = $sessionPlan->duration_minutes;
        $durationLabel = '—';

        if ($duration) {
            $hours = intdiv($duration, 60);
            $minutes = $duration % 60;

            $durationLabel =
                $hours && $minutes
                    ? "{$hours}h {$minutes}m"
                    : ($hours
                        ? $hours . ($hours === 1 ? ' hour' : ' hours')
                        : "{$minutes} min");
        }

        $equipment = $sessionPlan->equipment ?? [];
        $activities = $sessionPlan->activities ?? [];

        $formatTime = function ($value) {
            return $value ? \Carbon\Carbon::parse($value)->format('g:i A') : '—';
        };
    @endphp

    <div class="header">
        <table class="header-brand">
            <tr>
                <td style="width: 75px;">
                    @if (file_exists($logoPath))
                        <img src="{{ $logoPath }}" alt="Thrive Sports Kenya" class="logo">
                    @endif
                </td>

                <td>
                    <div class="brand">THRIVE SPORTS KENYA</div>
                    <div class="brand-subtitle">
                        Building Skills. Inspiring Excellence.
                    </div>
                </td>
            </tr>
        </table>

        <div class="document-label">Coaching Session Plan</div>

        <div class="topic">{{ $sessionPlan->topic }}</div>

        <span class="category">
            {{ $sessionPlan->category }}
        </span>
    </div>

    {{-- Session details --}}
    <div class="section">
        <div class="section-title">Session Details</div>

        <table class="details">
            <tr>
                <td>
                    <span class="label">Coach</span>
                    <span class="value">{{ $coachName }}</span>
                </td>
                <td>
                    <span class="label">Group</span>
                    <span class="value">{{ $group?->name ?? '—' }}</span>
                </td>
            </tr>

            <tr>
                <td>
                    <span class="label">School</span>
                    <span class="value">{{ $schoolName }}</span>
                </td>
                <td>
                    <span class="label">Date</span>
                    <span class="value">
                        {{ $sessionPlan->session_date?->format('d M Y') ?? '—' }}
                    </span>
                </td>
            </tr>

            <tr>
                <td>
                    <span class="label">Start Time</span>
                    <span class="value">
                        {{ $formatTime($sessionPlan->start_time) }}
                    </span>
                </td>
                <td>
                    <span class="label">End Time</span>
                    <span class="value">
                        {{ $formatTime($sessionPlan->end_time) }}
                    </span>
                </td>
            </tr>

            <tr>
                <td>
                    <span class="label">Duration</span>
                    <span class="value">{{ $durationLabel }}</span>
                </td>
                <td>
                    <span class="label">Location</span>
                    <span class="value">
                        {{ $sessionPlan->location ?: '—' }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    {{-- Objective --}}
    @if ($sessionPlan->objective)
        <div class="section">
            <div class="section-title">Session Objective</div>

            <div class="objective">
                {{ $sessionPlan->objective }}
            </div>
        </div>
    @endif

    {{-- Equipment --}}
    <div class="section">
        <div class="section-title">Required Equipment</div>

        @if (count($equipment))
            <table class="equipment">
                <thead>
                    <tr>
                        <th>Equipment</th>
                        <th>Quantity</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($equipment as $name => $quantity)
                        <tr>
                            <td>{{ $name }}</td>
                            <td>{{ $quantity }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="muted">No equipment specified.</p>
        @endif
    </div>

    {{-- Activities --}}
    <div class="section">
        <div class="section-title">Session Activities</div>

        @forelse ($activities as $index => $activity)
            <div class="activity">
                <div class="activity-header">
                    <span class="activity-number">{{ $index + 1 }}.</span>

                    <span class="activity-name">
                        {{ $activity['name'] ?? 'Activity' }}
                    </span>

                    <span class="activity-duration">
                        {{ $activity['duration'] ?? '—' }}
                    </span>
                </div>

                <div class="activity-body">
                    @forelse (($activity['tasks'] ?? []) as $task)
                        <div class="task">
                            <span class="task-bullet">•</span>
                            {{ $task }}
                        </div>
                    @empty
                        <p class="muted">No tasks specified.</p>
                    @endforelse
                </div>
            </div>
        @empty
            <p class="muted">No activities added.</p>
        @endforelse
    </div>

    <div class="footer">
        THRIVE SPORTS KENYA
        <br>
        Made with ♡ by DPZ Technologies.
    </div>

</body>

</html>
