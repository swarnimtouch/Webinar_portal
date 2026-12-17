<div class="border rounded p-4 mb-4">
    <input type="hidden" name="materials[{{ $group }}][{{ $index }}][id]" value="{{ $item['id'] ?? '' }}">
    <div class="row g-3">
        @foreach($fields as $field => $label)
            <div class="{{ $field === 'content' ? 'col-12' : 'col-md-6' }}">
                <label class="form-label" for="{{ $group }}-{{ $index }}-{{ $field }}">{{ $label }}</label>
                @if($field === 'content')
                    <textarea class="form-control" rows="5" id="{{ $group }}-{{ $index }}-{{ $field }}" name="materials[{{ $group }}][{{ $index }}][{{ $field }}]">{{ $item[$field] ?? '' }}</textarea>
                @else
                    <input class="form-control" id="{{ $group }}-{{ $index }}-{{ $field }}" name="materials[{{ $group }}][{{ $index }}][{{ $field }}]" value="{{ $item[$field] ?? '' }}" type="{{ $field === 'video_url' ? 'url' : 'text' }}">
                @endif
            </div>
        @endforeach
        @if($group !== 'contents')
            <div class="col-md-6">
                <label class="form-label" for="{{ $group }}-{{ $index }}-file">Image{{ $group === 'speakers' ? '' : ' or video' }}</label>
                <input class="form-control" id="{{ $group }}-{{ $index }}-file" type="file" name="materials[{{ $group }}][{{ $index }}][file]" accept="{{ $group === 'speakers' ? 'image/*' : 'image/*,video/*' }}">
                @if(!empty($item['filename']))
                    <span class="form-text">A file is already saved. Upload to replace it.</span>
                @endif
            </div>
            <div class="col-md-6">
                <label class="form-label" for="{{ $group }}-{{ $index }}-status">Visibility</label>
                <select class="form-select" id="{{ $group }}-{{ $index }}-status" name="materials[{{ $group }}][{{ $index }}][status]">
                    <option value="active" @selected(($item['status'] ?? 'active') === 'active')>Visible</option>
                    <option value="inactive" @selected(($item['status'] ?? '') === 'inactive')>Hidden</option>
                </select>
            </div>
        @endif
        <div class="col-12"><label class="form-check"><input class="form-check-input" type="checkbox" name="materials[{{ $group }}][{{ $index }}][remove]" value="1" @checked(!empty($item['remove']))><span class="form-check-label">Remove when saving</span></label></div>
    </div>
</div>
