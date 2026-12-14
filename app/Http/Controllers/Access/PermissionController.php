<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Permission::class);

        $permissions = Permission::query()
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%'.$request->string('q').'%'))
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return view('admin.permissions.index', [
            'title' => 'Permissions',
            'breadcrumbs' => [['label' => 'Administration', 'href' => '/admin/roles'], ['label' => 'Permissions']],
            'permissions' => $permissions,
            'roles' => Role::orderBy('name')->get(),
            'q' => $request->string('q')->toString(),
        ]);
    }
}
