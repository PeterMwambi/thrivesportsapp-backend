<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Attendance Session - {{ $attendanceStudent->date->format('Y-m-d') }}</title>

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
            font-size: 11px;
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

        .document-title {
            font-size: 23px;
            font-weight: bold;
            margin: 5px 0;
            color: #263329;
        }

        .document-date {
            color: #708B72;
            font-size: 11px;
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

        .details {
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

        .summary {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin: 0 -8px;
        }

        .summary td {
            width: 33.33%;
            padding: 12px;
            border: 1px solid #E5EAE5;
            border-radius: 6px;
            vertical-align: top;
        }

        .summary-label {
            display: block;
            color: #708B72;
            font-size: 9px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .summary-value {
            font-size: 21px;
            font-weight: bold;
            color: #263329;
        }

        .present-value {
            color: #277B2D;
        }

        .absent-value {
            color: #CF3114;
        }

        .students {
            width: 100%;
            border-collapse: collapse;
        }

        .students th,
        .students td {
            padding: 9px 11px;
            border-bottom: 1px solid #E5EAE5;
            text-align: left;
        }

        .students th {
            background: #F4F8F4;
            color: #708B72;
            font-size: 9px;
            text-transform: uppercase;
        }

        .students th:first-child,
        .students td:first-child {
            width: 45px;
            text-align: center;
        }

        .empty {
            padding: 14px;
            border: 1px dashed #DCE6DC;
            color: #849187;
            text-align: center;
            font-style: italic;
        }

        .session-plan {
            background: #F4F8F4;
            border-left: 3px solid #277B2D;
            padding: 12px 14px;
        }

        .session-plan-title {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .session-plan-detail {
            color: #708B72;
            font-size: 10px;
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

        $attendanceList = $attendanceStudent->attendanceList;
        $group = $attendanceList?->group;
        $school = $group?->school;
        $term = $attendanceList?->term;
        $recorder = $attendanceStudent->recordedBy;
        $recorderName = $recorder?->name ?? '—';

        $presentStudents = $attendanceStudent->students['present'] ?? [];
        $absentStudents = $attendanceStudent->students['absent'] ?? [];

        $presentCount = count($presentStudents);
        $absentCount = count($absentStudents);
        $totalCount = $presentCount + $absentCount;

        $sessionPlan = $attendanceStudent->sessionPlan;

        $formatTime = function ($value) {
            return $value ? \Carbon\Carbon::parse($value)->format('g:i A') : '—';
        };
    @endphp

    {{-- Header --}}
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

        <div class="document-label">Attendance Report</div>

        <div class="document-title">
            {{ $attendanceList?->name ?? 'Attendance Session' }}
        </div>

        <div class="document-date">
            {{ $attendanceStudent->date->format('l, d F Y') }}
        </div>
    </div>

    {{-- Summary --}}
    <div class="section">
        <div class="section-title">Attendance Summary</div>

        <table class="summary">
            <tr>
                <td>
                    <span class="summary-label">Present</span>
                    <span class="summary-value present-value">
                        {{ $presentCount }}
                    </span>
                </td>

                <td>
                    <span class="summary-label">Absent</span>
                    <span class="summary-value absent-value">
                        {{ $absentCount }}
                    </span>
                </td>

                <td>
                    <span class="summary-label">Total Students</span>
                    <span class="summary-value">
                        {{ $totalCount }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    {{-- Session information --}}
    <div class="section">
        <div class="section-title">Session Information</div>

        <table class="details">
            <tr>
                <td>
                    <span class="label">Attendance List</span>
                    <span class="value">
                        {{ $attendanceList?->name ?? '—' }}
                    </span>
                </td>

                <td>
                    <span class="label">Recorded By</span>
                    <span class="value">
                        {{ $recorderName }}
                    </span>
                </td>
            </tr>

            <tr>
                <td>
                    <span class="label">Term</span>
                    <span class="value">
                        {{ $term ? $term->name . ' ' . $term->year : '—' }}
                    </span>
                </td>

                <td>
                    <span class="label">Group</span>
                    <span class="value">
                        {{ $group?->name ?? '—' }}
                    </span>
                </td>
            </tr>

            <tr>
                <td>
                    <span class="label">School</span>
                    <span class="value">
                        {{ $school?->name ?? '—' }}
                    </span>
                </td>

                <td>
                    <span class="label">Attendance Date</span>
                    <span class="value">
                        {{ $attendanceStudent->date->format('d M Y') }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    {{-- Present students --}}
    <div class="section">
        <div class="section-title">
            Present Students ({{ $presentCount }})
        </div>

        @if ($presentCount > 0)
            <table class="students">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($presentStudents as $index => $student)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $student['name'] ?? '—' }}</td>
                            <td style="color: #277B2D; font-weight: bold;">
                                Present
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty">
                No students were marked present.
            </div>
        @endif
    </div>

    {{-- Absent students --}}
    <div class="section">
        <div class="section-title">
            Absent Students ({{ $absentCount }})
        </div>

        @if ($absentCount > 0)
            <table class="students">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($absentStudents as $index => $student)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $student['name'] ?? '—' }}</td>
                            <td style="color: #CF3114; font-weight: bold;">
                                Absent
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <div class="empty">
                No students were marked absent.
            </div>
        @endif
    </div>

    {{-- Matching session plan --}}
    @if ($sessionPlan)
        <div class="section">
            <div class="section-title">Related Session Plan</div>

            <div class="session-plan">
                <div class="session-plan-title">
                    {{ $sessionPlan->topic }}
                </div>

                @if ($sessionPlan->category)
                    <div class="session-plan-detail">
                        Category: {{ $sessionPlan->category }}
                    </div>
                @endif

                @if ($sessionPlan->objective)
                    <p>{{ $sessionPlan->objective }}</p>
                @endif

                <div class="session-plan-detail">
                    Time:
                    {{ $formatTime($sessionPlan->start_time) }}
                    –
                    {{ $formatTime($sessionPlan->end_time) }}

                    @if ($sessionPlan->location)
                        &nbsp; | &nbsp;
                        Location: {{ $sessionPlan->location }}
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Footer --}}
    <div class="footer">
        THRIVE SPORTS KENYA
        <br>
        Made with ♡ by DPZ Technologies.
    </div>

</body>

</html>
