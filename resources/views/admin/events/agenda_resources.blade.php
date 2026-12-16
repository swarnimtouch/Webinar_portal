                            @php
                                $agendaItems = old('session_agenda', $event->session_agenda ?? []);
                                if (empty($agendaItems)) $agendaItems = [[]];
                            @endphp
                            <div class="row mb-6">
                                <label class="col-lg-4 col-form-label fw-bold fs-6">Session Agenda</label>
                                <div class="col-lg-8">
                                    <div id="session-agenda-list">
                                        @foreach($agendaItems as $agendaIndex => $agenda)
                                            <div class="agenda-input-row border rounded p-4 mb-4" data-index="{{ $agendaIndex }}">
                                                <div class="row g-3">
                                                    <div class="col-md-4">
                                                        <input type="text" name="session_agenda[{{ $agendaIndex }}][time]"
                                                               value="{{ $agenda['time'] ?? '' }}" class="form-control form-control-solid"
                                                               placeholder="Time, e.g. 2:00 PM">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <input type="text" name="session_agenda[{{ $agendaIndex }}][duration]"
                                                               value="{{ $agenda['duration'] ?? '' }}" class="form-control form-control-solid"
                                                               placeholder="Duration, e.g. 30 min">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <select name="session_agenda[{{ $agendaIndex }}][status]" class="form-select form-select-solid">
                                                            <option value="upcoming" @selected(($agenda['status'] ?? 'upcoming') === 'upcoming')>Upcoming</option>
                                                            <option value="live" @selected(($agenda['status'] ?? '') === 'live')>Live Now</option>
                                                            <option value="completed" @selected(($agenda['status'] ?? '') === 'completed')>Completed</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-12">
                                                        <input type="text" name="session_agenda[{{ $agendaIndex }}][title]"
                                                               value="{{ $agenda['title'] ?? '' }}" class="form-control form-control-solid"
                                                               maxlength="255" placeholder="Agenda title">
                                                    </div>
                                                    <div class="col-12 d-flex gap-3">
                                                        <input type="text" name="session_agenda[{{ $agendaIndex }}][description]"
                                                               value="{{ $agenda['description'] ?? '' }}" class="form-control form-control-solid"
                                                               maxlength="1000" placeholder="Agenda description">
                                                        <button type="button" class="btn btn-icon btn-light-danger remove-agenda-btn" title="Remove">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" id="add-agenda-btn" class="btn btn-light-primary btn-sm">
                                        <i class="bi bi-plus-lg"></i> Add Agenda Item
                                    </button>
                                </div>
                            </div>

                            <div class="row mb-6">
                                <label class="col-lg-4 col-form-label fw-bold fs-6">Event Resources</label>
                                <div class="col-lg-8">
                                    <div id="event-resources-list">
                                        @foreach($eventResources->isNotEmpty() ? $eventResources : collect([null]) as $index => $savedResource)
                                            <div class="resource-input-row border rounded p-5 mb-4">
                                                <input type="hidden" class="resource-id"
                                                       name="resource_id[{{ $index }}]"
                                                       value="{{ $savedResource?->id }}">
                                                <div class="d-flex align-items-start gap-3">
                                                    <div class="flex-grow-1">
                                                        <input type="text"
                                                               name="resource_title[{{ $index }}]"
                                                               class="form-control form-control-lg form-control-solid mb-3 resource-title"
                                                               maxlength="255"
                                                               value="{{ old('resource_title.'.$index, $savedResource?->title) }}"
                                                               placeholder="Resource title">
                                                        @php $resourceType = old('resource_type.'.$index, $savedResource?->resource_type ?? 'file'); @endphp
                                                        <select name="resource_type[{{ $index }}]"
                                                                class="form-select form-select-lg form-select-solid mb-3 resource-type">
                                                            <option value="file" @selected($resourceType === 'file')>Upload PDF</option>
                                                            <option value="url" @selected($resourceType === 'url')>External URL</option>
                                                        </select>
                                                        <div class="resource-file-fields {{ $resourceType === 'file' ? '' : 'd-none' }}">
                                                            <input type="file"
                                                                   name="resource_file[{{ $index }}]"
                                                                   class="form-control form-control-lg form-control-solid resource-file"
                                                                   accept=".pdf,application/pdf">
                                                            <div class="text-muted fs-7 mt-2 resource-file-note">PDF only, maximum 10 MB.</div>
                                                        </div>
                                                        <div class="resource-url-fields {{ $resourceType === 'url' ? '' : 'd-none' }}">
                                                            <input type="url" name="resource_url[{{ $index }}]"
                                                                   class="form-control form-control-lg form-control-solid resource-url"
                                                                   value="{{ old('resource_url.'.$index, $savedResource?->url) }}"
                                                                   placeholder="https://example.com/resource">
                                                            <div class="form-text">Enter a complete HTTP or HTTPS URL.</div>
                                                        </div>
                                                        <div class="resource-file-preview mt-3 {{ $savedResource?->file_path && $resourceType === 'file' ? '' : 'd-none' }}">
                                                            <div class="d-flex align-items-center justify-content-between border border-dashed rounded p-3 bg-light-primary">
                                                                <div class="d-flex align-items-center min-w-0">
                                                                    <i class="bi bi-file-earmark-pdf fs-2 text-danger me-3"></i>
                                                                    <div class="min-w-0">
                                                                        <div class="fw-bold text-gray-800 resource-preview-name text-truncate">
                                                                            {{ $savedResource?->original_name ?? '' }}
                                                                        </div>
                                                                        <div class="text-muted fs-8 resource-preview-status">
                                                                            {{ $savedResource ? 'Currently saved PDF' : 'Selected PDF' }}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <a class="btn btn-sm btn-light-primary resource-preview-link {{ $savedResource?->file_path ? '' : 'd-none' }}"
                                                                   href="{{ $savedResource?->file_path ? \App\Support\EventStorage::downloadUrl($savedResource->file_path) : '#' }}"
                                                                   target="_blank" rel="noopener">
                                                                    <i class="bi bi-eye me-1"></i> View PDF
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button"
                                                            class="btn btn-icon btn-light-danger remove-resource-btn"
                                                            @if($index === 0) style="display:none" @endif
                                                            title="Remove resource">
                                                        <i class="bi bi-trash fs-3"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" class="btn btn-light-primary" id="add-resource-btn">
                                        <i class="bi bi-plus-lg"></i> Add Resource
                                    </button>
                                </div>
                            </div>

                            <template id="resource-row-template">
                                <div class="resource-input-row border rounded p-5 mb-4">
                                    <input type="hidden" class="resource-id" name="resource_id[__INDEX__]" value="">
                                    <div class="d-flex align-items-start gap-3">
                                        <div class="flex-grow-1">
                                            <input type="text" name="resource_title[__INDEX__]"
                                                   class="form-control form-control-lg form-control-solid mb-3 resource-title"
                                                   maxlength="255" placeholder="Resource title">
                                            <select name="resource_type[__INDEX__]"
                                                    class="form-select form-select-lg form-select-solid mb-3 resource-type">
                                                <option value="file">Upload PDF</option>
                                                <option value="url">External URL</option>
                                            </select>
                                            <div class="resource-file-fields">
                                                <input type="file" name="resource_file[__INDEX__]"
                                                       class="form-control form-control-lg form-control-solid resource-file"
                                                       accept=".pdf,application/pdf">
                                                <div class="text-muted fs-7 mt-2 resource-file-note">PDF only, maximum 10 MB.</div>
                                            </div>
                                            <div class="resource-url-fields d-none">
                                                <input type="url" name="resource_url[__INDEX__]"
                                                       class="form-control form-control-lg form-control-solid resource-url"
                                                       placeholder="https://example.com/resource">
                                                <div class="form-text">Enter a complete HTTP or HTTPS URL.</div>
                                            </div>
                                            <div class="resource-file-preview mt-3 d-none">
                                                <div class="d-flex align-items-center justify-content-between border border-dashed rounded p-3 bg-light-primary">
                                                    <div class="d-flex align-items-center min-w-0">
                                                        <i class="bi bi-file-earmark-pdf fs-2 text-danger me-3"></i>
                                                        <div class="min-w-0">
                                                            <div class="fw-bold text-gray-800 resource-preview-name text-truncate"></div>
                                                            <div class="text-muted fs-8 resource-preview-status">Selected PDF</div>
                                                        </div>
                                                    </div>
                                                    <a class="btn btn-sm btn-light-primary resource-preview-link d-none"
                                                       href="#" target="_blank" rel="noopener">
                                                        <i class="bi bi-eye me-1"></i> View PDF
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-icon btn-light-danger remove-resource-btn"
                                                title="Remove resource">
                                            <i class="bi bi-trash fs-3"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
