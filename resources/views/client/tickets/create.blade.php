@extends('client.layout')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1 text-dark">Raise Support Ticket</h3>
        <p class="text-muted mb-0">Select a project, describe the issue, or request reopening for a completed project.</p>
    </div>
    <a href="{{ route('client.tickets.index') }}" class="btn btn-outline-secondary rounded-pill px-4">Back to Tickets</a>
</div>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body p-4">
        @if($projects->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bx bx-folder-open fs-1 d-block mb-2 opacity-50"></i>
                No projects are currently linked to your client account.
            </div>
        @else
            <form method="POST" action="{{ route('client.tickets.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="ticketProject">Project <span class="text-danger">*</span></label>
                        <select id="ticketProject" name="project_id" class="form-select" required>
                            <option value="">-- Choose Your Project --</option>
                            @foreach($projects as $proj)
                                <option value="{{ $proj->id }}"
                                    data-status="{{ strtolower((string) $proj->status) }}"
                                    @selected((int) old('project_id', $selectedProjectId) === $proj->id)>
                                    {{ $proj->name }} ({{ ucfirst((string) $proj->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="ticketCategory">Issue Category <span class="text-danger">*</span></label>
                        <select id="ticketCategory" name="category" class="form-select" required>
                            @foreach(['Bug / Defect', 'Change Request', 'Performance Issue', 'Access / Login', 'General Support'] as $cat)
                                <option value="{{ $cat }}" @selected(old('category') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label fw-semibold" for="ticketPriority">Priority <span class="text-danger">*</span></label>
                        <select id="ticketPriority" name="priority" class="form-select" required>
                            @foreach(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'] as $val => $lbl)
                                <option value="{{ $val }}" @selected(old('priority', 'medium') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label fw-semibold" for="ticketSubject">Subject <span class="text-danger">*</span></label>
                        <input id="ticketSubject" type="text" name="subject" class="form-control" value="{{ old('subject') }}" required maxlength="255" placeholder="Brief summary of the issue">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label fw-semibold" for="ticketUrl">Affected URL <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="ticketUrl" type="url" name="affected_url" class="form-control" value="{{ old('affected_url') }}" placeholder="https://...">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold" for="ticketDesc">Detailed Description <span class="text-danger">*</span></label>
                        <textarea id="ticketDesc" name="description" class="form-control" rows="5" required placeholder="Describe steps to reproduce, expected outcome, and actual behavior...">{{ old('description') }}</textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="ticketAttachment">Screenshot or Attachment <span class="text-muted fw-normal">(optional, max 10MB)</span></label>
                        <input id="ticketAttachment" type="file" name="attachment" class="form-control">
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                        <div class="p-3 bg-light rounded-3 border w-100 mt-md-3" id="reopenToggleBox">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="reopeningRequested" name="reopening_requested" @checked(old('reopening_requested'))>
                                <label class="form-check-label fw-bold text-dark" for="reopeningRequested">
                                    Request Project Reopening
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1" id="reopenHelpText">
                                Available for completed or closed projects when work must resume.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="mt-4 d-flex justify-content-end gap-2">
                    <a href="{{ route('client.tickets.index') }}" class="btn btn-light rounded-pill px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary rounded-pill px-5 fw-semibold">
                        <i class="bx bx-send me-1"></i> Submit Support Ticket
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const projectSelect = document.getElementById('ticketProject');
    const reopenCheckbox = document.getElementById('reopeningRequested');
    const reopenHelp = document.getElementById('reopenHelpText');
    if (!projectSelect || !reopenCheckbox) return;

    function syncReopenEligibility() {
        const option = projectSelect.options[projectSelect.selectedIndex];
        const status = option ? (option.getAttribute('data-status') || '') : '';
        const eligible = ['completed', 'closed', 'reopened'].includes(status);
        reopenCheckbox.disabled = !eligible && status !== '';
        if (!eligible && status !== '') {
            reopenCheckbox.checked = false;
            reopenHelp.textContent = 'This project is currently "' + status + '". Reopening requests apply to completed or closed projects.';
        } else {
            reopenHelp.textContent = 'Check if you need this completed project formally reopened for resolution.';
        }
    }

    projectSelect.addEventListener('change', syncReopenEligibility);
    syncReopenEligibility();
});
</script>
@endpush
@endsection
