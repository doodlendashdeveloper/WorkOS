<!-- Quick Create Task Modal -->
@can('create', \App\Models\Tasks\Task::class)
<div class="modal fade" id="quickTaskModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="quickTaskForm" action="{{ url('/tasks') }}" method="POST">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-semibold">Create New Task</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Task Title</label>
          <input type="text" name="title" class="form-control" placeholder="e.g., Audit Q4 employee onboarding records" required>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Project</label>
            <select name="project_id" class="form-select">
              <option value="">No project</option>
              @foreach($allProjects as $p)
                <option value="{{ $p->id }}" @selected(request()->routeIs('projects.show') && (string) request()->route('project')?->id === (string) $p->id)>{{ $p->code }} — {{ $p->name }}</option>
              @endforeach
            </select>
          </div>
          @if($authUser?->can('tasks.assign'))
            <div class="col-md-6">
              <label class="form-label">Assignees</label>
              <input type="hidden" name="assignee_ids[]" value="">
              <select name="assignee_ids[]" class="form-select task-assignee-select" multiple aria-label="Task assignees" data-placeholder="Select assignees">
                @foreach($allEmployees as $e)
                  <option value="{{ $e->id }}" @selected($e->id === $authUser?->employeeProfile?->id)>{{ $e->user?->name ?? $e->employee_code }}</option>
                @endforeach
              </select>
            </div>
          @endif
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-select">
              <option value="Low">Low</option>
              <option value="Medium" selected>Medium</option>
              <option value="High">High</option>
              <option value="Critical">Critical</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="Backlog">Backlog</option>
              <option value="To Do" selected>To Do</option>
              <option value="In Progress">In Progress</option>
              <option value="In Review">In Review</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Est. Hours</label>
            <input type="number" name="estimated_hours" class="form-control" value="8" min="1" step="0.5">
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-control" value="{{ now()->toDateString() }}">
          </div>
          <div class="col-md-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(9)->toDateString() }}">
          </div>
        </div>
        <div>
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2" placeholder="Describe acceptance criteria..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Task</button>
      </div>
    </form>
  </div>
</div>
@endcan

<!-- Quick Create Project Modal -->
@can('create', \App\Models\Projects\Project::class)
<div class="modal fade" id="quickProjectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" action="{{ url('/projects') }}" method="POST">
      @csrf
      <input type="hidden" name="status" id="quickProjectStatus" value="Planning">
      <div class="modal-header">
        <h5 class="modal-title fw-semibold">Create New Project</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-3">
          <div class="col-md-8">
            <label class="form-label">Project Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g., Q1 Workforce Automation" required>
          </div>
          <div class="col-md-4">
            <label class="form-label">Code</label>
            <input type="text" name="code" class="form-control" placeholder="WOS-310">
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Department</label>
            <select name="department_id" class="form-select">
              @foreach($allDepartments ?? [] as $d)
                <option value="{{ $d->id }}">{{ $d->name }}</option>
              @endforeach
            </select>
          </div>
          @if($authUser?->can('projects.assign-members') || $authUser?->can('projects.manage-members'))
            <div class="col-md-6">
              <label class="form-label">Project Manager</label>
              <select name="manager_id" class="form-select">
                <option value="">Not assigned</option>
                @foreach($allEmployees as $e)
                  <option value="{{ $e->id }}">{{ $e->user?->name ?? $e->employee_code }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">Team members</label>
              <input type="hidden" name="member_ids[]" value="">
              <div class="d-flex gap-2 mb-2">
                <button type="button" class="btn btn-wo-outline btn-sm" id="quickProjectMembersSelectAll">Select all</button>
                <button type="button" class="btn btn-wo-outline btn-sm" id="quickProjectMembersClearAll">Clear all</button>
              </div>
              <select id="quickProjectMembers" name="member_ids[]" class="form-select" multiple aria-describedby="quickProjectMembersHelp">
                @foreach($allEmployees as $e)
                  <option value="{{ $e->id }}">{{ $e->user?->name ?? $e->employee_code }}</option>
                @endforeach
              </select>
              <div id="quickProjectMembersHelp" class="form-text">Search and select team members. The project manager is always included in the team.</div>
            </div>
          @endif
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-4">
            <label class="form-label">Priority</label>
            <select name="priority" class="form-select">
              <option value="Low">Low</option>
              <option value="Medium" selected>Medium</option>
              <option value="High">High</option>
              <option value="Critical">Critical</option>
            </select>
          </div>
          <div class="col-md-4">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" class="form-control" value="{{ now()->toDateString() }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-control" value="{{ now()->addMonths(2)->toDateString() }}">
          </div>
        </div>
        <div>
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2" placeholder="Project scope and objectives..."></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-wo-outline" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Project</button>
      </div>
    </form>
  </div>
</div>
@push('scripts')
<script>
$(function () {
  var $teamMembers = $('#quickProjectMembers');
  if (!$teamMembers.length) return;

  $teamMembers.select2({
    closeOnSelect: false,
    dropdownParent: $('#quickProjectModal'),
    placeholder: 'Select team members',
    width: '100%'
  });

  $('#quickProjectMembersSelectAll').on('click', function () {
    var employeeIds = $teamMembers.find('option').map(function () {
      return this.value;
    }).get();
    $teamMembers.val(employeeIds).trigger('change');
  });

  $('#quickProjectMembersClearAll').on('click', function () {
    $teamMembers.val(null).trigger('change');
  });
});
</script>
@endpush
@endcan
