@foreach([
    'banners' => [\App\Models\Banner::class, ['title' => 'Title', 'video_url' => 'Video URL']],
    'speakers' => [\App\Models\Speakers::class, ['name' => 'Name', 'line1' => 'Role', 'line2' => 'Organization', 'line3' => 'Additional details']],
    'brands' => [\App\Models\Brands::class, ['title' => 'Brand name']],
    'contents' => [\App\Models\Content::class, ['title' => 'Page title', 'slug' => 'Page URL name', 'content' => 'Page content']],
] as $group => [$model, $fields])
    @php
        $items = old("materials.$group", $event->exists ? $model::where('event_id', $event->id)->get()->toArray() : []);
    @endphp
    <details class="border rounded mb-4" @if($errors->has("materials.$group.*")) open @endif>
        <summary><i class="bi bi-collection" aria-hidden="true"></i>{{ ucfirst($group) }}</summary>
        <div class="material-list" data-group="{{ $group }}" data-next="{{ count($items) }}">
            @foreach($items as $index => $item)
                @include('admin.events.material_row')
            @endforeach
        </div>
        <template id="material-template-{{ $group }}">
            @include('admin.events.material_row', ['index' => '__INDEX__', 'item' => []])
        </template>
        <div class="p-3"><button type="button" class="btn btn-light-primary btn-sm" data-add-material="{{ $group }}">Add {{ $group === 'contents' ? 'page' : rtrim($group, 's') }}</button></div>
    </details>
@endforeach
<script>
document.addEventListener('click', function (event) {
    const add = event.target.closest('[data-add-material]');
    if (add) {
        const group = add.dataset.addMaterial;
        const list = document.querySelector('[data-group="' + group + '"]');
        const index = list.dataset.next++;
        list.insertAdjacentHTML('beforeend', document.getElementById('material-template-' + group).innerHTML.replaceAll('__INDEX__', index));
    }
});
</script>
