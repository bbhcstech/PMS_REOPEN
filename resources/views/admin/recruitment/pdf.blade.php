@php
    $pdfHeaderImage = method_exists($requirement, 'pdfImageDataUri') ? $requirement->pdfImageDataUri('pdf_header_image') : null;
    $pdfFooterImage = method_exists($requirement, 'pdfImageDataUri') ? $requirement->pdfImageDataUri('pdf_footer_image') : null;
    $pageWidthMm = 210;
    $pageHeightMm = 297;
    $headerHeightMm = round($pageWidthMm * \App\Services\LetterheadImage::HEADER[1] / \App\Services\LetterheadImage::HEADER[0], 2);
    $footerHeightMm = round($pageWidthMm * \App\Services\LetterheadImage::FOOTER[1] / \App\Services\LetterheadImage::FOOTER[0], 2);
    $marginTopMm = $pdfHeaderImage ? round($headerHeightMm + 7, 2) : 15;
    $marginBottomMm = $pdfFooterImage ? round($footerHeightMm + 9, 2) : 18;
@endphp
<!doctype html>
<html lang="en">
<head>
    @include('documents.pdf-styles')
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Job Requirement - {{ $requirement->title }}</title>
    <style>
        * {
            box-sizing: border-box;
        }
        @page {
            size: {{ $pageWidthMm }}mm {{ $pageHeightMm }}mm;
            margin: {{ $marginTopMm }}mm 0 {{ $marginBottomMm }}mm 0;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5pt;
            color: #1e293b;
            background: #ffffff;
            margin: 0;
            padding: 0;
            line-height: 1.45;
        }

        /* Header / footer live in the @page margin boxes and repeat on every page, matching Letterhead PDF. */
        .pdf-brand-header {
            position: fixed;
            top: -{{ $marginTopMm }}mm;
            left: 0;
            right: 0;
            height: {{ $headerHeightMm }}mm;
        }
        .pdf-brand-footer {
            position: fixed;
            bottom: -{{ $marginBottomMm }}mm;
            left: 0;
            right: 0;
            height: {{ $footerHeightMm }}mm;
        }
        .pdf-brand-header img {
            display: block;
            width: {{ $pageWidthMm }}mm;
            height: {{ $headerHeightMm }}mm;
        }
        .pdf-brand-footer img {
            display: block;
            width: {{ $pageWidthMm }}mm;
            height: {{ $footerHeightMm }}mm;
        }

        .content-wrap {
            padding: 0 15mm;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #7C3AED;
            margin-bottom: 4.5mm;
            page-break-inside: avoid;
        }
        .header-table td {
            padding: 0 0 3mm 0;
            vertical-align: bottom;
        }
        .company-title {
            font-size: 14.5pt;
            font-weight: bold;
            color: #6D28D9;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.2;
        }
        .doc-type {
            font-size: 8.5pt;
            color: #64748b;
            font-weight: bold;
            margin-top: 1mm;
        }
        .doc-meta-cell {
            text-align: right;
            font-size: 8pt;
            color: #475569;
            line-height: 1.5;
            white-space: nowrap;
        }

        .title-box {
            background: #f5f3ff;
            border-left: 4px solid #7C3AED;
            padding: 3.5mm 4.5mm;
            margin-bottom: 4.5mm;
            border-radius: 4px;
            page-break-inside: avoid;
        }
        .job-title {
            font-size: 13.5pt;
            font-weight: bold;
            color: #4c1d95;
            margin-bottom: 1mm;
        }
        .job-subtitle {
            font-size: 8.5pt;
            color: #6d28d9;
            font-weight: bold;
        }

        .params-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4.5mm;
            page-break-inside: avoid;
        }
        .params-table td {
            width: 50%;
            padding: 2.5mm 3.5mm;
            border: 1px solid #e2e8f0;
            vertical-align: top;
            background: #f8fafc;
        }
        .param-label {
            font-size: 7pt;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #64748b;
            font-weight: bold;
            display: block;
            margin-bottom: 0.8mm;
        }
        .param-value {
            font-size: 9pt;
            font-weight: bold;
            color: #0f172a;
        }

        .section-box {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 3.2mm 4mm;
            margin-bottom: 4mm;
            background: #ffffff;
        }
        .section-header {
            font-size: 8.5pt;
            font-weight: bold;
            color: #6D28D9;
            margin-bottom: 2mm;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid #f3e8ff;
            padding-bottom: 1.2mm;
            page-break-after: avoid;
        }
        .section-text {
            font-size: 8.8pt;
            color: #334155;
            white-space: pre-line;
            line-height: 1.48;
            overflow-wrap: break-word;
            word-wrap: break-word;
        }

        .policy-card-pdf {
            background: #faf5ff;
            border: 1px solid #d8b4fe;
            border-radius: 5px;
            padding: 3.2mm 4mm;
            margin-bottom: 4mm;
            page-break-inside: avoid;
        }
        .policy-title {
            font-size: 8.8pt;
            font-weight: bold;
            color: #6D28D9;
            margin-bottom: 1.8mm;
        }
        .policy-list {
            font-size: 8.2pt;
            color: #4c1d95;
            line-height: 1.45;
        }
        .policy-list div {
            margin-bottom: 0.8mm;
        }

        .footer {
            margin-top: 3mm;
            padding-top: 2.5mm;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 7.5pt;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    @if($pdfHeaderImage)
        <div class="pdf-brand-header"><img src="{{ $pdfHeaderImage }}" alt="Company header"></div>
    @endif
    @if($pdfFooterImage)
        <div class="pdf-brand-footer"><img src="{{ $pdfFooterImage }}" alt="Company footer"></div>
    @endif

    <div class="content-wrap">
        <table class="header-table">
            <tr>
                <td>
                    <div class="company-title">RECRUITMENT SPECIFICATION SHEET</div>
                    <div class="doc-type">Official Job Requirement Posting for Personal &amp; Professional Sharing</div>
                </td>
                <td class="doc-meta-cell">
                    <div>Document Ref: <strong>REQ-{{ $requirement->id }}-{{ date('Y') }}</strong></div>
                    <div>Date Issued: <strong>{{ optional($requirement->created_at)->format('M d, Y') ?: date('M d, Y') }}</strong></div>
                </td>
            </tr>
        </table>

        <div class="title-box">
            <div class="job-title">{{ $requirement->title }}</div>
            <div class="job-subtitle">Department: {{ $requirement->department_name ?? 'General' }} &nbsp;|&nbsp; Employment Type: {{ $requirement->employment_type }}</div>
        </div>

        <table class="params-table">
            <tr>
                <td>
                    <span class="param-label">Vacancies / Positions</span>
                    <span class="param-value">{{ $requirement->positions }} Position(s)</span>
                </td>
                <td>
                    <span class="param-label">Experience Required</span>
                    <span class="param-value">{{ \App\Support\RecruitmentFormat::experience($requirement->experience_required) }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="param-label">Salary Range (CTC)</span>
                    <span class="param-value">{{ \App\Support\RecruitmentFormat::ctc($requirement->salary_range) }}</span>
                </td>
                <td>
                    <span class="param-label">Work Location</span>
                    <span class="param-value">{{ $requirement->location ?? 'Headquarters' }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="param-label">Status</span>
                    <span class="param-value">{{ strtoupper((string) $requirement->status) }}</span>
                </td>
                <td>
                    <span class="param-label">Posted By</span>
                    <span class="param-value">{{ $requirement->creator?->name ?? 'HR Department' }}</span>
                </td>
            </tr>
        </table>

        @if($requirement->description)
        <div class="section-box">
            <div class="section-header">Job Description &amp; Responsibilities</div>
            <div class="section-text">{{ $requirement->description }}</div>
        </div>
        @endif

        @if($requirement->requirements_summary)
        <div class="section-box">
            <div class="section-header">Candidate Qualifications &amp; Skills</div>
            <div class="section-text">{{ $requirement->requirements_summary }}</div>
        </div>
        @endif

        <div class="policy-card-pdf">
            <div class="policy-title">Company Recruitment Policy Guidelines (POL-REC-{{ date('Y') }})</div>
            <div class="policy-list">
                <div>&bull; <strong>Probation Period:</strong> {{ $policyCard['probation_period'] }}</div>
                <div>&bull; <strong>Hiring SLA Target:</strong> {{ $policyCard['hiring_sla'] }}</div>
                <div>&bull; <strong>Pipeline Stages:</strong> {{ implode(' -> ', $policyCard['pipeline_stages']) }}</div>
                <div>&bull; <strong>Allowed Resume Formats:</strong> {{ $policyCard['allowed_file_types'] }} (Max {{ $policyCard['max_resume_size'] }})</div>
                <div>&bull; <strong>Equal Opportunity:</strong> {{ $policyCard['equal_opportunity'] }}</div>
            </div>
        </div>

        <div class="footer">
            Confidential &mdash; Corporate Recruitment Document | Generated on {{ date('Y-m-d H:i:s') }} | Authorized for Employee, Manager &amp; HR Sharing
        </div>
    </div>

</body>
</html>
