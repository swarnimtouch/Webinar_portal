<?php

namespace App\Http\Controllers\Admin;

use App\Models\Events;
use App\Models\EventResource;
use App\Support\EventStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

trait ManagesEventMaterials
{
    private function prepareEventMaterials(Request $request, Events $event): void
    {
        $request->validate([
            'session_agenda' => ['nullable', 'array'],
            'session_agenda.*.time' => ['nullable', 'string', 'max:50'],
            'session_agenda.*.duration' => ['nullable', 'string', 'max:50'],
            'session_agenda.*.title' => ['nullable', 'string', 'max:255'],
            'session_agenda.*.description' => ['nullable', 'string', 'max:1000'],
            'session_agenda.*.status' => ['nullable', 'in:upcoming,live,completed'],
            'resource_id' => ['nullable', 'array'],
            'resource_id.*' => ['nullable', 'integer'],
            'resource_title' => ['nullable', 'array'],
            'resource_title.*' => ['nullable', 'string', 'max:255'],
            'resource_type' => ['nullable', 'array'],
            'resource_type.*' => ['nullable', 'in:file,url'],
            'resource_url' => ['nullable', 'array'],
            'resource_url.*' => ['nullable', 'url:http,https', 'max:2048'],
            'resource_file' => ['nullable', 'array'],
            'resource_file.*' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        foreach ($request->input('resource_type', []) as $index => $resourceType) {
            if ($resourceType === 'url') {
                $request->validate([
                    "resource_url.{$index}" => ['required', 'url:http,https', 'max:2048'],
                ]);
            }
        }

        $event->session_agenda = collect($request->input('session_agenda', []))
            ->filter(fn($item) => filled($item['title'] ?? null))
            ->map(fn($item) => [
                'time' => $item['time'] ?? '',
                'duration' => $item['duration'] ?? '',
                'title' => $item['title'],
                'description' => $item['description'] ?? '',
                'status' => $item['status'] ?? 'upcoming',
            ])->values()->all();
    }

    private function saveResources(Request $request, Events $event): void
    {
        $submittedIds = collect($request->input('resource_id', []))
            ->filter()
            ->map(fn($id) => (int) $id)
            ->values();

        $event->resources()
            ->whereNotIn('id', $submittedIds)
            ->get()
            ->each(function (EventResource $resource) {
                if ($resource->file_path) EventStorage::delete($resource->file_path);
                $resource->delete();
            });

        $titles = $request->input('resource_title', []);
        $types = $request->input('resource_type', []);
        $urls = $request->input('resource_url', []);
        $ids = $request->input('resource_id', []);
        $files = $request->file('resource_file', []);
        $indexes = collect(array_keys($titles))
            ->merge(array_keys($types))
            ->merge(array_keys($urls))
            ->merge(array_keys($ids))
            ->merge(array_keys($files))
            ->unique();
        $nextSlot = (int) $event->resources()->max('slot') + 1;

        foreach ($indexes as $index) {
            $resourceId = $ids[$index] ?? null;
            $resource = $resourceId
                ? $event->resources()->whereKey($resourceId)->first()
                : null;
            $title = trim((string) ($titles[$index] ?? ''));
            $type = ($types[$index] ?? 'file') === 'url' ? 'url' : 'file';
            $url = trim((string) ($urls[$index] ?? ''));
            $file = $files[$index] ?? null;

            if (!$resource && (($type === 'file' && !$file) || ($type === 'url' && !$url))) {
                continue;
            }

            if ($type === 'url' && $url) {
                $slot = $resource?->slot ?? $nextSlot++;
                if ($resource?->file_path) EventStorage::delete($resource->file_path);

                ($resource ?: new EventResource([
                    'event_id' => $event->id,
                    'slot' => $slot,
                ]))->fill([
                    'title' => $title ?: "Resource {$slot}",
                    'resource_type' => 'url',
                    'url' => $url,
                    'file_path' => null,
                    'original_name' => null,
                ])->save();
            } elseif ($type === 'file' && $file) {
                $slot = $resource?->slot ?? $nextSlot++;
                $storedPath = EventStorage::store($file, $event, 'resource', "resource-{$slot}-" . Str::uuid() . '.pdf');

                if ($resource?->file_path) {
                    EventStorage::delete($resource->file_path);
                }

                ($resource ?: new EventResource([
                    'event_id' => $event->id,
                    'slot' => $slot,
                ]))->fill([
                    'title' => $title ?: "Resource {$slot}",
                    'resource_type' => 'file',
                    'url' => null,
                    'file_path' => $storedPath,
                    'original_name' => $file->getClientOriginalName(),
                ])->save();
            } elseif ($resource && $type === 'file' && $resource->file_path) {
                $resource->update(['title' => $title ?: "Resource {$resource->slot}"]);
            }
        }
    }

}
