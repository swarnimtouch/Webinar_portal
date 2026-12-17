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
        $this->validateInlineMaterials($request, $event);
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

    private function materialModels(): array
    {
        return ['banners' => \App\Models\Banner::class, 'speakers' => \App\Models\Speakers::class,
            'brands' => \App\Models\Brands::class, 'contents' => \App\Models\Content::class];
    }

    private function validateInlineMaterials(Request $request, Events $event): void
    {
        $request->validate(['materials' => 'nullable|array:banners,speakers,brands,contents']);
        foreach ($this->materialModels() as $group => $model) {
            $request->validate(["materials.$group" => 'nullable|array', "materials.$group.*" => 'array']);
            foreach ($request->input("materials.$group", []) as $index => $row) {
                $prefix = "materials.$group.$index";
                $request->validate(["$prefix.id" => 'nullable|integer', "$prefix.remove" => 'nullable|boolean']);
                if (!empty($row['id'])) {
                    $model::where('event_id', $event->id ?? 0)->findOrFail($row['id']);
                }
                if (!empty($row['remove'])) continue;
                $request->validate([
                    "$prefix.name" => 'nullable|string|max:255',
                    "$prefix.title" => 'nullable|string|max:255',
                    "$prefix.line1" => 'nullable|string|max:255',
                    "$prefix.line2" => 'nullable|string|max:255',
                    "$prefix.line3" => 'nullable|string|max:255',
                    "$prefix.video_url" => 'nullable|url:http,https|max:2048',
                    "$prefix.content" => 'nullable|string|max:100000',
                    "$prefix.status" => 'nullable|in:active,inactive',
                    "$prefix.file" => 'nullable|file|mimes:'.($group === 'speakers' ? 'jpg,jpeg,png,webp' : 'jpg,jpeg,png,webp,mp4,mov,webm').'|max:20480',
                ]);
                if ($group !== 'contents' && empty($row['id']) && empty($row['video_url']) && !$request->hasFile("$prefix.file")) {
                    throw \Illuminate\Validation\ValidationException::withMessages(["$prefix.file" => 'Choose a file or mark this item for removal.']);
                }
                if ($group === 'contents') {
                    $request->validate([
                        "$prefix.title" => 'required|string|max:255',
                        "$prefix.slug" => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                            \Illuminate\Validation\Rule::unique('contents', 'slug')->where('event_id', $event->id ?? 0)->ignore($row['id'] ?? null)],
                    ]);
                }
            }
        }
        $slugs = collect($request->input('materials.contents', []))->reject(fn ($row) => !empty($row['remove']))->pluck('slug');
        if ($slugs->count() !== $slugs->unique()->count()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['materials.contents' => 'Each page needs a different URL name.']);
        }
    }

    private function saveInlineMaterials(Request $request, Events $event): void
    {
        foreach ($this->materialModels() as $group => $model) {
            foreach ($request->input("materials.$group", []) as $index => $row) {
                $item = !empty($row['id']) ? $model::where('event_id', $event->id)->findOrFail($row['id']) : new $model();
                if (!empty($row['remove'])) {
                    if ($item->exists) $item->delete();
                    continue;
                }
                $item->event_id = $event->id;
                $fields = match ($group) {
                    'speakers' => ['name', 'line1', 'line2', 'line3', 'status'],
                    'contents' => ['title', 'slug', 'content'],
                    'banners' => ['title', 'video_url', 'status'],
                    default => ['title', 'status'],
                };
                foreach ($fields as $field) $item->$field = $row[$field] ?? ($field === 'status' ? 'active' : null);
                if ($file = $request->file("materials.$group.$index.file")) {
                    $item->filename = EventStorage::store($file, $event, $group, Str::uuid().'.'.$file->extension());
                    if ($group !== 'speakers') $item->type = str_starts_with($file->getMimeType(), 'video/') ? 'video' : 'image';
                }
                if ($group === 'banners' && !empty($row['video_url'])) $item->type = 'video';
                if ($group !== 'contents' && !$item->filename && empty($row['video_url'])) continue;
                $item->save();
            }
        }
    }

}
