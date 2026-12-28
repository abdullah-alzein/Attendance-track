<?php

// Student name: __________ | University ID: __________

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ModuleAccess
{
    public function handle(Request $request, Closure $next)
    {
        $register = $request->route('register');
        $definition = config("registers.$register");
        abort_unless($definition, 404);
        $module = $definition['module'];
        $ability = in_array($register, ['departments', 'semesters', 'roles', 'permissions', 'exam_types']) ? 'manage' : 'view';
        abort_unless($request->user()->allows($module, $ability), 403);

        return $next($request);
    }
}
