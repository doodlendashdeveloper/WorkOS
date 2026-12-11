<!-- Quick Create Task Modal -->
<div class="modal fade" id="quickTaskModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/tasks') }}" method="POST">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-semibold fs-6">Create New Task</h5>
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
            <select name="projectId" class="form-select">
              @foreach($allProjects as $p)
                <option value="{{ $p['id'] }}">{{ $p['code'] }} — {{ $p['name'] }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Assignee</label>
            <select name="assigneeId" class="form-select">
              @foreach($allEmployees as $e)
                <option value="{{ $e['id'] }}" {{ $e['id'] === ($currentUser['id'] ?? null) ? 'selected' : '' }}>{{ $e['name'] }}</option>
              @endforeach
            </select>
          </div>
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
            <input type="number" name="estimatedHours" class="form-control" value="8" min="1">
          </div>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label">Start Date</label>
            <input type="date" name="startDate" class="form-control" value="{{ now()->toDateString() }}">
          </div>
          <div class="col-md-6">
            <label class="form-label">Due Date</label>
            <input type="date" name="dueDate" class="form-control" value="{{ now()->addDays(9)->toDateString() }}">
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

<!-- Quick Create Project Modal -->
<div class="modal fade" id="quickProjectModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" action="{{ url('/projects') }}" method="POST">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-semibold fs-6">Create New Project</h5>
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
            <select name="department" class="form-select">
              <option value="Engineering">Engineering</option>
              <option value="Product &amp; Design">Product &amp; Design</option>
              <option value="Operations &amp; People">Operations &amp; People</option>
              <option value="Growth &amp; Success">Growth &amp; Success</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Project Manager</label>
            <select name="managerId" class="form-select">
              @foreach($allEmployees as $e)
                <option value="{{ $e['id'] }}">{{ $e['name'] }}</option>
              @endforeach
            </select>
          </div>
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
            <input type="date" name="startDate" class="form-control" value="{{ now()->toDateString() }}">
          </div>
          <div class="col-md-4">
            <label class="form-label">Due Date</label>
            <input type="date" name="dueDate" class="form-control" value="{{ now()->addMonths(2)->toDateString() }}">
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
