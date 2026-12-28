<?php

// Student name: __________ | University ID: __________

namespace App\Support;

class Register
{
    public readonly array $definition;

    public function __construct(public readonly string $name)
    {
        $this->definition = config("registers.$name") ?? abort(404);
    }

    public function query()
    {
        return $this->definition['model']::query();
    }

    public function allowed(string $ability): bool
    {
        return auth()->user()->allows($this->definition['module'], $ability);
    }

    public function fields(): array
    {
        $fields = $this->definition['fields'];
        if (auth()->user()->role->level !== 'admin') {
            unset($fields['user_id']);
        }

        return $fields;
    }

    public function options(string $field, string $spec): array
    {
        $spec = ltrim($spec, '?');
        if (str_starts_with($spec, 'in:')) {
            $values = explode(',', substr($spec, 3));

            return array_combine($values, $values);
        }
        if ($field === 'status') {
            $values = $this->name === 'students' ? ['active', 'suspended', 'graduated'] : ['active', 'inactive'];

            return array_combine($values, $values);
        }
        if (! str_starts_with($spec, '@')) {
            return [];
        }
        $target = new self(substr($spec, 1));
        $query = $target->query();
        if ($field === 'department_id' && $this->name === 'users') {
            $query->whereNotNull('module');
        }
        if ($field === 'user_id') {
            $query->whereHas('role', fn ($q) => $q->where('level', 'student'));
        }
        if ($field === 'instructor_id') {
            $query->whereHas('department', fn ($q) => $q->where('module', 'lectures'))->where('status', 'active');
        }
        if ($field === 'role_id' && auth()->user()->role->level !== 'admin') {
            $levels = auth()->user()->role->level === 'manager' ? ['manager', 'clerk', 'student'] : ['clerk', 'student'];
            $query->whereIn('level', $levels);
        }
        $label = $target->definition['label'];

        return $query->orderBy($label)->pluck($label, 'id')->all();
    }

    public function editable($record): bool
    {
        $actor = auth()->user();
        if ($actor->role->level === 'admin') {
            return true;
        }
        if ($this->name === 'users') {
            return $record->role->level !== 'admin' && ($actor->role->level === 'manager' || in_array($record->role->level, ['clerk', 'student']));
        }
        if ($this->name === 'roles') {
            return $record->level !== 'admin';
        }
        if ($this->name === 'permissions') {
            return $record->role->level !== 'admin';
        }

        return true;
    }
}
