<div class="modal fade" id="newEventModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" id="eventForm" action="{{ url('/calendar') }}" method="POST">
      @csrf
      <input type="hidden" name="_method" value="POST">
      <input type="hidden" name="view" value="{{ $view }}">
      <div class="modal-header"><h5 class="modal-title fw-semibold fs-6" id="eventFormTitle">Schedule Event</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        @if($errors->any())
          <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
        @endif
        <div class="mb-3"><label class="form-label">Event Title</label><input type="text" name="title" class="form-control" required value="{{ old('title') }}"></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="2">{{ old('description') }}</textarea></div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Type</label>
            <select name="type" class="form-select">
              @foreach(['meeting' => 'Meeting', 'deadline' => 'Deadline', 'milestone' => 'Milestone', 'leave' => 'Leave', 'reminder' => 'Reminder', 'other' => 'Other'] as $val => $label)
                <option value="{{ $val }}" @selected(old('type', 'meeting') === $val)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-6"><label class="form-label">Visibility</label>
            <select name="visibility" class="form-select">
              @foreach(['private' => 'Private', 'team' => 'My Team', 'department' => 'Department', 'company' => 'Company-wide'] as $val => $label)
                <option value="{{ $val }}" @selected(old('visibility', 'private') === $val)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Start Date</label><input type="date" name="start_date" class="form-control" value="{{ old('start_date', now()->addDays(4)->toDateString()) }}"></div>
          <div class="col-6"><label class="form-label">End Date</label><input type="date" name="end_date" class="form-control" value="{{ old('end_date', now()->addDays(4)->toDateString()) }}"></div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control" value="{{ old('start_time', '10:00') }}"></div>
          <div class="col-6"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control" value="{{ old('end_time', '11:00') }}"></div>
        </div>
        <div class="form-check mb-3">
          <input type="checkbox" name="all_day" value="1" class="form-check-input" id="eventAllDay" @checked(old('all_day'))>
          <label class="form-check-label" for="eventAllDay">All-day event</label>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Location</label><input type="text" name="location" class="form-control" value="{{ old('location') }}" placeholder="Room / address"></div>
          <div class="col-6"><label class="form-label">Meeting Link</label><input type="url" name="meeting_link" class="form-control" value="{{ old('meeting_link') }}" placeholder="https://…"></div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Link to Project</label>
            <select name="project_id" class="form-select">
              <option value="">— None —</option>
              @foreach($allProjects as $p)<option value="{{ $p->id }}" @selected((string) old('project_id') === (string) $p->id)>{{ $p->name }}</option>@endforeach
            </select>
          </div>
          <div class="col-6"><label class="form-label">Reminder</label>
            <select name="reminder_minutes" class="form-select">
              <option value="">No reminder</option>
              @foreach([5 => '5 minutes before', 15 => '15 minutes before', 30 => '30 minutes before', 60 => '1 hour before', 1440 => '1 day before'] as $m => $label)
                <option value="{{ $m }}" @selected((string) old('reminder_minutes') === (string) $m)>{{ $label }}</option>
              @endforeach
            </select>
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-6"><label class="form-label">Recurrence</label>
            <select name="recurrence_rule" class="form-select">
              <option value="">Does not repeat</option>
              <option value="daily" @selected(old('recurrence_rule') === 'daily')>Daily</option>
              <option value="weekly" @selected(old('recurrence_rule') === 'weekly')>Weekly</option>
            </select>
          </div>
          <div class="col-6"><label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              <option value="">— None —</option>
              @foreach($allDepartments as $d)<option value="{{ $d->id }}" @selected((string) old('department_id') === (string) $d->id)>{{ $d->name }}</option>@endforeach
            </select>
          </div>
        </div>
        <div class="mb-1"><label class="form-label">Participants</label></div>
        <div class="border rounded p-2 mb-3" style="max-height: 140px; overflow-y: auto;">
          <div class="row g-1">
            @foreach($allEmployees as $emp)
              <div class="col-6 col-md-4">
                <div class="form-check">
                  <input type="checkbox" name="participant_ids[]" value="{{ $emp->id }}" class="form-check-input" id="ep{{ $emp->id }}" @checked(in_array((string) $emp->id, (array) old('participant_ids', [])))>
                  <label class="form-check-label small" for="ep{{ $emp->id }}">{{ $emp->name ?? $emp->employee_code }}</label>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" id="eventSubmitLabel">Create Event</button>
      </div>
    </form>
  </div>
</div>
