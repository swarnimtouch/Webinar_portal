<?php

namespace App\Http\Controllers\Admin;

abstract class Controller
{
    protected function eventRecords(string $model, ?string $relation = null)
    {
        $query = $model::query();
        $user = auth('admin')->user();
        if ($user->type === 'sub_admin') {
            if ($relation) {
                $query->whereHas($relation, fn ($related) => $related->where('event_id', $user->event_id));
            } else {
                $query->where($model === \App\Models\Events::class ? 'id' : 'event_id', $user->event_id);
            }
        }

        return $query;
    }
}
