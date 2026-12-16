            const resourcesList = document.getElementById('event-resources-list');
            const resourceTemplate = document.getElementById('resource-row-template');

            const reindexResources = () => {
                resourcesList.querySelectorAll('.resource-input-row').forEach((row, index) => {
                    row.querySelector('.resource-id').name = `resource_id[${index}]`;
                    row.querySelector('.resource-title').name = `resource_title[${index}]`;
                    row.querySelector('.resource-type').name = `resource_type[${index}]`;
                    row.querySelector('.resource-url').name = `resource_url[${index}]`;
                    row.querySelector('.resource-file').name = `resource_file[${index}]`;
                    row.querySelector('.remove-resource-btn').style.display = index === 0 ? 'none' : '';
                });
            };

            document.getElementById('add-resource-btn').addEventListener('click', () => {
                const index = resourcesList.querySelectorAll('.resource-input-row').length;
                resourcesList.insertAdjacentHTML(
                    'beforeend',
                    resourceTemplate.innerHTML.replaceAll('__INDEX__', index)
                );
                reindexResources();
                resourcesList.lastElementChild.querySelector('.resource-type')
                    .dispatchEvent(new Event('change', {bubbles: true}));
            });

            resourcesList.addEventListener('click', event => {
                const removeButton = event.target.closest('.remove-resource-btn');
                if (!removeButton) return;

                const row = removeButton.closest('.resource-input-row');
                const rows = resourcesList.querySelectorAll('.resource-input-row');

                if (rows.length === 1) {
                    row.querySelector('.resource-id').value = '';
                    row.querySelector('.resource-title').value = '';
                    row.querySelector('.resource-type').value = 'file';
                    row.querySelector('.resource-url').value = '';
                    row.querySelector('.resource-file').value = '';
                    row.querySelector('.resource-file-fields').classList.remove('d-none');
                    row.querySelector('.resource-url-fields').classList.add('d-none');
                    row.querySelector('.resource-file-note').textContent = 'PDF only, maximum 10 MB.';
                    row.querySelector('.resource-file-preview').classList.add('d-none');
                } else {
                    row.remove();
                    reindexResources();
                }
            });

            resourcesList.addEventListener('change', event => {
                if (event.target.classList.contains('resource-type')) {
                    const row = event.target.closest('.resource-input-row');
                    const isUrl = event.target.value === 'url';
                    row.querySelector('.resource-file-fields').classList.toggle('d-none', isUrl);
                    row.querySelector('.resource-url-fields').classList.toggle('d-none', !isUrl);
                    row.querySelector('.resource-file').disabled = isUrl;
                    row.querySelector('.resource-url').disabled = !isUrl;
                    return;
                }

                if (!event.target.classList.contains('resource-file')) return;

                const row = event.target.closest('.resource-input-row');
                const preview = row.querySelector('.resource-file-preview');
                const previewName = row.querySelector('.resource-preview-name');
                const previewStatus = row.querySelector('.resource-preview-status');
                const previewLink = row.querySelector('.resource-preview-link');
                const file = event.target.files[0];

                if (previewLink.dataset.objectUrl) {
                    URL.revokeObjectURL(previewLink.dataset.objectUrl);
                    delete previewLink.dataset.objectUrl;
                }

                if (!file) return;

                const objectUrl = URL.createObjectURL(file);
                previewName.textContent = file.name;
                previewStatus.textContent = row.querySelector('.resource-id').value
                    ? 'Replacement PDF selected'
                    : 'New PDF selected';
                previewLink.href = objectUrl;
                previewLink.dataset.objectUrl = objectUrl;
                previewLink.classList.remove('d-none');
                preview.classList.remove('d-none');
            });

            reindexResources();
            resourcesList.querySelectorAll('.resource-type').forEach(input => {
                input.dispatchEvent(new Event('change', {bubbles: true}));
            });

        let agendaIndex = document.querySelectorAll('.agenda-input-row').length;

        $('#add-agenda-btn').on('click', function () {
            const index = agendaIndex++;
            $('#session-agenda-list').append(`
                <div class="agenda-input-row border rounded p-4 mb-4" data-index="${index}">
                    <div class="row g-3">
                        <div class="col-md-4"><input type="text" name="session_agenda[${index}][time]" class="form-control form-control-solid" placeholder="Time, e.g. 2:00 PM"></div>
                        <div class="col-md-4"><input type="text" name="session_agenda[${index}][duration]" class="form-control form-control-solid" placeholder="Duration, e.g. 30 min"></div>
                        <div class="col-md-4"><select name="session_agenda[${index}][status]" class="form-select form-select-solid"><option value="upcoming">Upcoming</option><option value="live">Live Now</option><option value="completed">Completed</option></select></div>
                        <div class="col-12"><input type="text" name="session_agenda[${index}][title]" class="form-control form-control-solid" maxlength="255" placeholder="Agenda title"></div>
                        <div class="col-12 d-flex gap-3"><input type="text" name="session_agenda[${index}][description]" class="form-control form-control-solid" maxlength="1000" placeholder="Agenda description"><button type="button" class="btn btn-icon btn-light-danger remove-agenda-btn" title="Remove"><i class="bi bi-trash"></i></button></div>
                    </div>
                </div>`);
        });

        $(document).on('click', '.remove-agenda-btn', function () {
            $(this).closest('.agenda-input-row').remove();
        });

