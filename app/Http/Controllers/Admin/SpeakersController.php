<?php

namespace App\Http\Controllers\Admin;

use App\Models\Banner;
use App\Models\Events;
use App\Models\Speakers;
use App\Support\EventStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SpeakersController extends Controller
{
    /**
     * Display listing of speakers.
     */
    public function index()
    {
        $speaker = $this->eventRecords(Speakers::class)->with('event')->get()->unique('event_id')->values();
        return view('admin.speakers.index', ['speaker' => $speaker, 'title' => __('Speakers'), 'breadcrumb' => breadcrumb([__('Speakers') => route('admin.speakers')])]);
    }

    /**
     * Add / Edit speaker (same breadcrumb)
     */
    public function addEditForm($id = null)
    {
        $speaker = $id ? $this->eventRecords(Speakers::class)->findOrFail($id) : null;
        $events = $this->eventRecords(Events::class)->get();
        $response = [
            'speaker' => $speaker,
            'events' => $events,
            'title' => __('Speakers'),
            'breadcrumb' => breadcrumb([__('Speakers') => route('admin.speakers'), ($id ? 'Edit' : 'Add' . ' Speakers') => '']),
        ];
        return view('admin.speakers.add_edit', $response);
    }


    /**
     * Store/Update speaker.
     * Single method handles both create and update.
     */
    public function save(Request $request, $id = null)
    {
        $speaker = $id ? $this->eventRecords(Speakers::class)->findOrFail($id) : new Speakers();
        $validated = $request->validate([
            'event_id' => 'required|exists:events,id',
            'name' => 'required|string|max:255',
            'line1' => 'required|string|max:255',
            'filename' => $id
                ? 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120'
                : 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'status' => 'required|in:active,inactive'
        ]);
        $speaker->event_id = $request->event_id;
        $event = $this->eventRecords(Events::class)->findOrFail($request->integer('event_id'));
        $speaker->name = $request->name;
        $speaker->line1 = $request->line1;
        $speaker->line2 = $request->line2;
        $speaker->line3 = $request->line3;
        $speaker->status = $request->status ?? 'active';
        if ($request->hasFile('filename')) {
            EventStorage::delete($speaker->filename, 'speakers/' . $speaker->filename);
            $file = $request->file('filename');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $speaker->filename = EventStorage::store($file, $event, 'speakers', $filename);
        } elseif ($request->input('image_removed') == '1' && $speaker->exists) {
            EventStorage::delete($speaker->filename, 'speakers/' . $speaker->filename);
            $speaker->filename = null;
        }
        $speaker->save();

        return redirect()->to(auth()->user()->type === 'sub_admin' ? route('admin.event_setting') : route('admin.events.add_edit_form', $speaker->event_id))->with('success', 'Speaker Saved successfully');
    }

    /**
     * Remove the specified speaker.
     */
    public function delete($id)
    {
        try {
            $speaker = $this->eventRecords(Speakers::class)->findOrFail($id);
            EventStorage::delete($speaker->filename, 'speakers/' . $speaker->filename);
            $speaker->delete();

            return response()->json(['success' => true, 'message' => 'Speaker deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error deleting speaker'], 500);
        }
    }

    /**
     * Delete multiple speakers.
     */
    public function deleteMultiple(Request $request)
    {
        $ids = $request->input('ids', []);

        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'No speakers selected']);
        }

        $speakers = $this->eventRecords(Speakers::class)->whereIn('id', $ids)->get();

        foreach ($speakers as $speaker) {
            EventStorage::delete($speaker->filename, 'speakers/' . $speaker->filename);
        }
        $this->eventRecords(Speakers::class)->whereIn('id', $ids)->delete();
        return response()->json(['success' => true, 'message' => 'Speakers deleted successfully!']);
    }

    /**
     * Toggle speaker status.
     */
    public function toggleStatus($id)
    {
        $speaker = $this->eventRecords(Speakers::class)->findOrFail($id);
        $speaker->status = $speaker->status === 'active' ? 'inactive' : 'active';
        $speaker->save();

        return response()->json([
            'success' => true,
            'status' => $speaker->status,
            'message' => 'Status updated successfully'
        ]);
    }

    public function datatable(Request $request)
    {
        $user = auth()->user();

        $query = $this->eventRecords(Speakers::class)->with('event');

        if ($user->type === 'sub_admin') {
            $query->where('event_id', $user->event_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('event')) {
            $query->where('event_id', $request->event);
        }
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('line1', 'like', "%{$search}%")
                    ->orWhere('line2', 'like', "%{$search}%")
                    ->orWhere('line3', 'like', "%{$search}%")
                    ->orWhereHas('event', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $total = $query->count();

        if ($request->has('order')) {
            $columns = $request->columns;

            foreach ($request->order as $order) {
                $columnIndex = $order['column'];
                $columnName = $columns[$columnIndex]['data'];
                $direction = $order['dir'];

                $dbColumn = match ($columnName) {
                    'name' => 'name',
                    default => 'id'
                };

                $query->orderBy($dbColumn, $direction);
            }
        } else {
            $query->orderBy('id', 'desc');
        }

        $length = $request->input('length', 10);
        $start = $request->input('start', 0);

        $speakers = $query->skip($start)->take($length)->get();

        $data = $speakers->map(function ($speaker) {
            return [
                'id' => $speaker->id,
                'event' => $speaker->event->name ?? 'N/A',
                'name' => $speaker->name,
                'media_url' => $speaker->media_url,
                'line1' => $speaker->line1,
                'line2' => $speaker->line2 ?? 'N/A',
                'line3' => $speaker->line3 ?? 'N/A',
                'created_at' => $speaker->created_at->format('d M Y'),
                'status' => $speaker->status,
                'actions' => '',
            ];
        });

        return response()->json([
            'draw' => $request->input('draw', 1),
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $data
        ]);
    }
}
