@extends('layouts.user_type.auth')

@section('content')
  {{--
    Playbook admin view
    - This Blade renders the form used by admins to view and edit a Playbook page.
    - The page contains nested structures: sections -> columns -> boxes/indicators/list items.
    - The UI supports view mode (fields disabled) and edit mode (fields enabled).
    - JS in this file handles cloning, reindexing and name updates so the backend receives
      a properly indexed `meta[sections][..]` array structure on submit.
  --}}
  @php
    $startInEdit = $errors->any();
    $meta = is_array($playbook->meta) ? $playbook->meta : (is_object($playbook->meta) ? (array)$playbook->meta : []);
    $oldMeta = old('meta', []);
    $sections = $oldMeta['sections'] ?? ($meta['sections'] ?? []);
    if (is_array($sections)) {
      foreach ($sections as $idx => $s) {
        if (isset($s['columns']) && is_string($s['columns'])) {
          $sections[$idx]['columns'] = json_decode($s['columns'], true) ?: [];
        }
      }
    }
    $pageIsActive = old('is_active', $playbook->is_active ?? 1);
  @endphp

  <div class="container-fluid py-4">
    @if (session('success'))
      <div class="alert alert-success text-white" role="alert">
        {{ session('success') }}
      </div>
    @endif

    <div class="row">
      <div class="col-12">
        <div class="card">
          <div class="card-header pb-0 d-flex align-items-center">
            <div>
              <h6 class="mb-0 text-capitalize">Playbook page</h6>
              <p class="text-sm mb-0">View mode (click Edit to modify)</p>
            </div>
            <div class="ms-auto">
              <button type="button" id="playbook-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">Edit</button>
            </div>
          </div>

          <div class="card-body">
            <form id="playbook-form" action="{{ url('admins/playbooks') }}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')
              <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                  <h6 class="mb-0">Sections</h6>
                  <p class="text-sm mb-0">Each section maps to a block on the Playbook page.</p>
                </div>
                <button type="button" id="add-playbook-section" class="btn bg-gradient-dark mb-0 js-playbook-control {{ $startInEdit ? '' : 'd-none' }}">Add Section</button>
              </div>

              <div id="playbook-sections" class="row">
                @if (is_array($sections) && count($sections))
                  @foreach ($sections as $sIdx => $sectionRow)
                    @php
                      $sectionId = old("meta.sections.$sIdx.id", $sectionRow['section_key'] ?? $sectionRow['id'] ?? '');
                      $sectionTitle = old("meta.sections.$sIdx.title", $sectionRow['section_title'] ?? $sectionRow['title'] ?? '');
                      $sectionSubTitle = old("meta.sections.$sIdx.subTitle", $sectionRow['section_subtitle'] ?? $sectionRow['subTitle'] ?? '');
                      $sectionOrder = old("meta.sections.$sIdx.sort_order", $sectionRow['section_sort_order'] ?? $sectionRow['sort_order'] ?? '');
                      $sectionImage = old("meta.sections.$sIdx.mainImage", $sectionRow['mainImage'] ?? $sectionRow['mainImage'] ?? '');
                      $columns = old("meta.sections.$sIdx.columns", $sectionRow['columns'] ?? $sectionRow['columns'] ?? []);
                    @endphp

                    <div class="col-12 playbook-section-wrapper" data-section-index="{{ $sIdx }}">
                      <div class="card card-body border p-3 mb-4 playbook-section">
                         <!-- Toggle icon row -->
                         <div class="d-flex justify-content-end align-items-start mb-1 playbook-section-toggle-row">
                           <!-- Toggle button will be injected here by JS -->
                         </div>
                         <!-- Section title & remove button row -->
                         <div class="d-flex justify-content-between align-items-center mb-2 playbook-section-header-row">
                           <h6 class="mb-0 playbook-section-title">Section - {{ $sectionTitle }}</h6>
                           <button type="button" class="btn bg-gradient-danger js-playbook-control js-remove-section mt-2 {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove Section</button>
                         </div>

                        <div class="row g-3">
                          <div class="col-md-4">
                            <label class="form-control-label">ID / Key</label>
                            <input
                              type="text"
                              class="form-control js-editable @error('meta.sections.' . $sIdx . '.id') is-invalid @enderror"
                              data-section-field="id"
                              name="meta[sections][{{ $sIdx }}][id]"
                              value="{{ $sectionId }}"
                              {{ $startInEdit ? '' : 'disabled' }}
                            />
                            @error('meta.sections.' . $sIdx . '.id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-muted d-block mt-1">Unique key used by the frontend.</small>
                          </div>

                          <div class="col-md-4">
                            <label class="form-control-label">Title</label>
                            <input
                              type="text"
                              class="form-control js-editable @error('meta.sections.' . $sIdx . '.title') is-invalid @enderror"
                              data-section-field="title"
                              name="meta[sections][{{ $sIdx }}][title]"
                              value="{{ $sectionTitle }}"
                              {{ $startInEdit ? '' : 'disabled' }}
                            />
                            @error('meta.sections.' . $sIdx . '.title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                          </div>

                          <div class="col-md-4">
                            <label class="form-control-label">Subtitle</label>
                            <input
                              type="text"
                              class="form-control js-editable @error('meta.sections.' . $sIdx . '.subTitle') is-invalid @enderror"
                              data-section-field="subTitle"
                              name="meta[sections][{{ $sIdx }}][subTitle]"
                              value="{{ $sectionSubTitle }}"
                              {{ $startInEdit ? '' : 'disabled' }}
                            />
                            @error('meta.sections.' . $sIdx . '.subTitle')<div class="invalid-feedback">{{ $message }}</div>@enderror
                          </div>

                          <div class="col-md-3">
                            <label class="form-control-label">Sort Order</label>
                            <input
                              type="number"
                              class="form-control js-editable @error('meta.sections.' . $sIdx . '.sort_order') is-invalid @enderror"
                              data-section-field="sort_order"
                              name="meta[sections][{{ $sIdx }}][sort_order]"
                              value="{{ $sectionOrder }}"
                              {{ $startInEdit ? '' : 'disabled' }}
                            />
                            @error('meta.sections.' . $sIdx . '.sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
                          </div>

                          <div class="col-md-9">
                            <label class="form-control-label">Main Image</label>
                            <input
                              type="file"
                              class="form-control js-editable js-playbook-file @error('meta.sections.' . $sIdx . '.main_image_file') is-invalid @enderror"
                              data-section-field="main_image_file"
                              name="meta[sections][{{ $sIdx }}][main_image_file]"
                              accept="image/*"
                              {{ $startInEdit ? '' : 'disabled' }}
                            />
                            @error('meta.sections.' . $sIdx . '.main_image_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @if (!empty($sectionImage))
                              <div class="mt-2">
                                <a href="{{ media_url($sectionImage) }}" target="_blank">Current main image</a>
                              </div>
                            @endif
                            <img class="img-fluid border-radius-lg mt-2 d-none playbook-file-preview" style="max-height:120px;" alt="Main image preview" />
                          </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-4 playbook-columns-container">
                          <h6 class="mb-0">Columns</h6>
                          <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-column {{ $startInEdit ? '' : 'd-none' }}">Add Column</button>
                        </div>

                        <div class="row mt-2 playbook-columns">
                          @if (is_array($columns) && count($columns))
                            @foreach ($columns as $cIdx => $column)
                              @php
                                $colHeading = old("meta.sections.$sIdx.columns.$cIdx.heading", $column['heading'] ?? '');
                                $colSource = old("meta.sections.$sIdx.columns.$cIdx.source", $column['source'] ?? '');
                                $colOrder = old("meta.sections.$sIdx.columns.$cIdx.sort_order", $column['sort_order'] ?? '');
                                $boxes = old("meta.sections.$sIdx.columns.$cIdx.boxes", $column['boxes'] ?? []);
                                $indicators = old("meta.sections.$sIdx.columns.$cIdx.indicators", $column['indicators'] ?? []);
                                $listItems = old("meta.sections.$sIdx.columns.$cIdx.list", $column['list'] ?? []);
                                if (!is_array($listItems)) { $listItems = []; }
                                $listItems = array_values(array_filter($listItems, function($it){ return !(
                                  (is_array($it) && (empty($it['title']) && empty($it['text']))) || (!is_array($it) && empty($it))
                                ); }));
                              @endphp

                              <div class="col-6 playbook-column-wrapper" data-column-index="{{ $cIdx }}">
                                <div class="card card-body border p-3 mb-3 playbook-column">
                                  <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="mb-0 playbook-column-title">Column {{ $loop->iteration }}</h6>
                                    <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-column {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove</button>
                                  </div>

                                  <div class="row g-3">
                                    <div class="col-md-4">
                                      <label class="form-control-label">Heading</label>
                                      <input
                                        type="text"
                                        class="form-control js-editable"
                                        data-column-field="heading"
                                        name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][heading]"
                                        value="{{ $colHeading }}"
                                        {{ $startInEdit ? '' : 'disabled' }}
                                      />
                                    </div>

                                    <div class="col-md-4">
                                      <label class="form-control-label">Source</label>
                                      <input
                                        type="text"
                                        class="form-control js-editable"
                                        data-column-field="source"
                                        name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][source]"
                                        value="{{ $colSource }}"
                                        {{ $startInEdit ? '' : 'disabled' }}
                                      />
                                    </div>

                                    <div class="col-md-4">
                                      <label class="form-control-label">Sort Order</label>
                                      <input
                                        type="number"
                                        class="form-control js-editable"
                                        data-column-field="sort_order"
                                        name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][sort_order]"
                                        value="{{ $colOrder }}"
                                        {{ $startInEdit ? '' : 'disabled' }}
                                      />
                                    </div>
                                  </div>

                                  <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                      <div>
                                        <h6 class="mb-0">Boxes</h6>
                                        <small class="text-muted">Content cards inside the column.</small>
                                      </div>
                                      <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-box {{ $startInEdit ? '' : 'd-none' }}">Add Box</button>
                                    </div>

                                    <div class="row mt-2 playbook-boxes">
                                      @if (is_array($boxes) && count($boxes))
                                        @foreach ($boxes as $bIdx => $box)
                                          @php
                                            $boxHeading = old("meta.sections.$sIdx.columns.$cIdx.boxes.$bIdx.heading", $box['heading'] ?? '');
                                            $boxContent = old("meta.sections.$sIdx.columns.$cIdx.boxes.$bIdx.content", $box['content'] ?? '');
                                            $boxFooter = old("meta.sections.$sIdx.columns.$cIdx.boxes.$bIdx.footerText", $box['footerText'] ?? '');
                                            $boxHasIcon = old("meta.sections.$sIdx.columns.$cIdx.boxes.$bIdx.hasIcon", $box['hasIcon'] ?? false);
                                            $boxIcon = $box['icon'] ?? null;
                                          @endphp

                                          <div class="col-12 playbook-box-wrapper" data-box-index="{{ $bIdx }}">
                                            <div class="card card-body border p-3 mb-2">
                                              <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-0 playbook-box-title">Box {{ $loop->iteration }}</h6>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-box {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove</button>
                                              </div>

                                              <div class="row g-3">
                                                <div class="col-md-4">
                                                  <label class="form-control-label">Heading</label>
                                                  <input
                                                    type="text"
                                                    class="form-control js-editable"
                                                    data-box-field="heading"
                                                    name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][boxes][{{ $bIdx }}][heading]"
                                                    value="{{ $boxHeading }}"
                                                    {{ $startInEdit ? '' : 'disabled' }}
                                                  />
                                                </div>

                                                <div class="col-md-4">
                                                  <label class="form-control-label">Footer Text</label>
                                                  <input
                                                    type="text"
                                                    class="form-control js-editable"
                                                    data-box-field="footerText"
                                                    name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][boxes][{{ $bIdx }}][footerText]"
                                                    value="{{ $boxFooter }}"
                                                    {{ $startInEdit ? '' : 'disabled' }}
                                                  />
                                                </div>

                                                <div class="col-md-4">
                                                  <label class="form-control-label d-block">Has Icon</label>
                                                  <div class="input-group">
                                                    <div class="input-group-text">
                                                      <input type="hidden" data-box-field="hasIcon" name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][boxes][{{ $bIdx }}][hasIcon]" value="0" />
                                                      <input type="checkbox" class="form-check-input js-editable" data-box-field="hasIcon" name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][boxes][{{ $bIdx }}][hasIcon]" value="1" {{ $boxHasIcon ? 'checked' : '' }} {{ $startInEdit ? '' : 'disabled' }} />
                                                    </div>
                                                    <input type="text" class="form-control js-editable" data-box-field="icon" name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][boxes][{{ $bIdx }}][icon]" value="{{ $boxIcon }}" {{ $startInEdit ? '' : 'disabled' }} placeholder="icon name or class" />
                                                  </div>
                                                </div>

                                                <div class="col-md-12">
                                                  <label class="form-control-label">Content</label>
                                                  <textarea rows="1" class="form-control form-control-sm js-editable" data-box-field="content" name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][boxes][{{ $bIdx }}][content]" {{ $startInEdit ? '' : 'disabled' }}>{{ $boxContent }}</textarea>
                                                </div>


                                              </div>
                                            </div>
                                          </div>
                                        @endforeach
                                      @endif
                                    </div>
                                  </div>

                                  <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                      <div>
                                        <h6 class="mb-0">Indicators</h6>
                                        <small class="text-muted">Numeric callouts for the column.</small>
                                      </div>
                                      <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-indicator {{ $startInEdit ? '' : 'd-none' }}">Add Indicator</button>
                                    </div>

                                    <div class="row mt-2 playbook-indicators">
                                      @if (is_array($indicators) && count($indicators))
                                        @foreach ($indicators as $iIdx => $indicator)
                                          @php
                                            $indicatorProgress = old("meta.sections.$sIdx.columns.$cIdx.indicators.$iIdx.progress", $indicator['progress'] ?? '');
                                            $indicatorText = old("meta.sections.$sIdx.columns.$cIdx.indicators.$iIdx.text", $indicator['text'] ?? '');
                                          @endphp

                                          <div class="col-12 col-md-6 playbook-indicator-wrapper" data-indicator-index="{{ $iIdx }}">
                                            <div class="card card-body border p-3 mb-2">
                                              <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-0 playbook-indicator-title">Indicator {{ $loop->iteration }}</h6>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-indicator {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove</button>
                                              </div>

                                              <div class="row g-3">
                                                <div class="col-md-4">
                                                  <label class="form-control-label">Progress</label>
                                                  <input
                                                    type="text"
                                                    class="form-control js-editable"
                                                    data-indicator-field="progress"
                                                    name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][indicators][{{ $iIdx }}][progress]"
                                                    value="{{ $indicatorProgress }}"
                                                    {{ $startInEdit ? '' : 'disabled' }}
                                                  />
                                                </div>
                                                <div class="col-md-8">
                                                  <label class="form-control-label">Text</label>
                                                  <input
                                                    type="text"
                                                    class="form-control js-editable"
                                                    data-indicator-field="text"
                                                    name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][indicators][{{ $iIdx }}][text]"
                                                    value="{{ $indicatorText }}"
                                                    {{ $startInEdit ? '' : 'disabled' }}
                                                  />
                                                </div>
                                              </div>
                                            </div>
                                          </div>
                                        @endforeach
                                      @endif
                                    </div>
                                  </div>

                                  <div class="mt-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                      <div>
                                        <h6 class="mb-0">List Items</h6>
                                        <small class="text-muted">Short bullets to summarize the section.</small>
                                      </div>
                                      <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-list {{ $startInEdit ? '' : 'd-none' }}">Add List Item</button>
                                    </div>

                                    <div class="row mt-2 playbook-list">
                                      @if (is_array($listItems) && count($listItems))
                                        @foreach ($listItems as $lIdx => $listItem)
                                          @php
                                            $listTitle = old("meta.sections.$sIdx.columns.$cIdx.list.$lIdx.title", $listItem['title'] ?? '');
                                            $listText = old("meta.sections.$sIdx.columns.$cIdx.list.$lIdx.text", $listItem['text'] ?? '');
                                          @endphp

                                          <div class="col-12 col-md-6 playbook-list-wrapper" data-list-index="{{ $lIdx }}">
                                            <div class="card card-body border p-3 mb-2">
                                              <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="mb-0 playbook-list-title">Item {{ $loop->iteration }}</h6>
                                                <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-list {{ $startInEdit ? '' : 'd-none' }}" {{ $startInEdit ? '' : 'disabled' }}>Remove</button>
                                              </div>

                                              <div class="row g-3">
                                                <div class="col-md-4">
                                                  <label class="form-control-label">Title</label>
                                                  <input type="text" class="form-control js-editable" data-list-field="title" name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][list][{{ $lIdx }}][title]" value="{{ $listTitle }}" {{ $startInEdit ? '' : 'disabled' }} />
                                                </div>
                                                <div class="col-md-8">
                                                  <label class="form-control-label">Text</label>
                                                  <input type="text" class="form-control js-editable" data-list-field="text" name="meta[sections][{{ $sIdx }}][columns][{{ $cIdx }}][list][{{ $lIdx }}][text]" value="{{ $listText }}" {{ $startInEdit ? '' : 'disabled' }} />
                                                </div>
                                              </div>
                                            </div>
                                          </div>
                                        @endforeach
                                      @endif
                                    </div>
                                  </div>
                                </div>
                              </div>
                            @endforeach
                          @endif
                        </div>
                      </div>
                    </div>
                  @endforeach
                @else
                  <div class="col-12 playbook-section-wrapper">
                    <div class="card card-body border p-3 mb-4 playbook-section">
                      <div class="d-flex justify-content-between align-items-start mb-2">
                        <h6 class="mb-0 playbook-section-title">Section 1</h6>
                        <button type="button" class="btn bg-gradient-danger js-playbook-control js-remove-section d-none" disabled>Remove Section</button>
                      </div>

                      <div class="row g-3">
                        <div class="col-md-4">
                          <label class="form-control-label">ID / Key</label>
                          <input type="text" class="form-control js-editable" data-section-field="id" name="meta[sections][0][id]" value="" {{ $startInEdit ? '' : 'disabled' }} />
                          <small class="text-muted d-block mt-1">Unique key used by the frontend.</small>
                        </div>
                        <div class="col-md-4">
                          <label class="form-control-label">Title</label>
                          <input type="text" class="form-control js-editable" data-section-field="title" name="meta[sections][0][title]" value="" {{ $startInEdit ? '' : 'disabled' }} />
                        </div>
                        <div class="col-md-4">
                          <label class="form-control-label">Subtitle</label>
                          <input type="text" class="form-control js-editable" data-section-field="subTitle" name="meta[sections][0][subTitle]" value="" {{ $startInEdit ? '' : 'disabled' }} />
                        </div>
                        <div class="col-md-3">
                          <label class="form-control-label">Sort Order</label>
                          <input type="number" class="form-control js-editable" data-section-field="sort_order" name="meta[sections][0][sort_order]" value="" {{ $startInEdit ? '' : 'disabled' }} />
                        </div>
                        <div class="col-md-9">
                          <label class="form-control-label">Main Image</label>
                          <input type="file" class="form-control js-editable js-playbook-file" data-section-field="main_image_file" name="meta[sections][0][main_image_file]" accept="image/*" {{ $startInEdit ? '' : 'disabled' }} />
                          <img class="img-fluid border-radius-lg mt-2 d-none playbook-file-preview" style="max-height:120px;" alt="Main image preview" />
                        </div>
                      </div>

                      <div class="d-flex justify-content-between align-items-center mt-4 playbook-column-container">
                        <h6 class="mb-0">Columns</h6>
                        <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-column d-none" disabled>Add Column</button>
                      </div>

                      <div class="row mt-2 playbook-columns"></div>
                    </div>
                  </div>
                @endif
              </div>

              <div class="d-flex justify-content-end gap-2 mt-3 {{ $startInEdit ? '' : 'd-none' }}" id="playbook-actions">
                <button type="submit" class="btn bg-gradient-success mb-0">Save</button>
                <button type="button" id="playbook-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="{{ asset('js/admin-sections.js') }}"></script>
      <script>
        /*
          Client-side editor for the Playbook form
          - Responsible for toggling between view and edit modes
          - Adding/removing/reindexing nested elements (sections, columns, boxes, indicators, list items)
          - Preparing file previews for image inputs
          - Ensuring input "name" attributes are kept in sync with indexes so the backend receives
            a correct nested array structure like meta[sections][0][columns][1][boxes][2][heading]
          Notes for juniors:
          - Elements marked with classes like js-editable and js-playbook-control are used by JS.
          - Reindexing runs after structural changes to update data-* attributes and name attributes.
        */
        document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('playbook-form');
      if (!form) return;

      var editBtn = document.getElementById('playbook-edit-btn');
      var cancelBtn = document.getElementById('playbook-cancel-btn');
      var actions = document.getElementById('playbook-actions');
      var sectionsContainer = document.getElementById('playbook-sections');

      // cache helper to get all fields that are editable by JS
      var editable = function () { return [].slice.call(form.querySelectorAll('.js-editable')); };
      // store the initial HTML for sections and the initial primitive values
      // so we can fully restore to this state when the user cancels edits
      var originalHtml = sectionsContainer ? sectionsContainer.innerHTML : '';
      var originalValues = {};
      editable().forEach(function (el) {
        if (el.type === 'checkbox') {
          originalValues[el.name] = el.checked;
        } else {
          // file inputs are not restorable via value for security reasons
          originalValues[el.name] = (el.type === 'file') ? null : el.value;
        }
      });

      // Toggle form fields and control buttons between view and edit mode.
      // When enabled=true: inputs are editable and add/remove controls become visible.
      // When enabled=false: inputs are disabled to prevent accidental edits.
      function setEditMode(enabled) {
        editable().forEach(function (el) { el.disabled = !enabled; });
        if (editBtn) editBtn.classList.toggle('d-none', enabled);
        if (actions) actions.classList.toggle('d-none', !enabled);

        var controls = form.querySelectorAll('.js-playbook-control');
        controls.forEach(function (btn) {
          btn.classList.toggle('d-none', !enabled);
          btn.disabled = !enabled;
        });
      }

      // Restore original form HTML and values captured at page load.
      // Used when the user clicks Cancel to undo all unsaved changes.
      function restoreValues() {
        if (!sectionsContainer) return;
        // restore the saved inner HTML for sections
        sectionsContainer.innerHTML = originalHtml;
        // restore primitive input values (skip file inputs)
        Object.keys(originalValues).forEach(function (name) {
          var el = form.querySelector('[name="' + name + '"]');
          if (!el) return;
          if (el.type === 'file') return;
          if (el.type === 'checkbox') {
            el.checked = !!originalValues[name];
          } else {
            el.value = originalValues[name];
          }
        });
        // reattach UI behaviors and ensure indexes are correct
        attachSectionToggles();
        reindexAll();
        setEditMode(false);
      }

      // Walk the whole nested structure and update data-index attributes
      // and the `name` attributes so that the POST payload will contain
      // properly indexed arrays (no gaps, consistent ordering).
      // This function must be called after any add/remove/clone operation.
      function reindexAll() {
        if (!sectionsContainer) return;
        var sections = sectionsContainer.querySelectorAll('.playbook-section-wrapper');
        sections.forEach(function (sectionEl, sIdx) {
          // section-level index and visible title
          sectionEl.setAttribute('data-section-index', sIdx);
          // var sectionTitle = sectionEl.querySelector('.playbook-section-title');
          // if (sectionTitle) sectionTitle.textContent = 'Section ' + (sIdx + 1);

          // rewrite names for section-scoped fields
          var sectionFields = sectionEl.querySelectorAll('[data-section-field]');
          sectionFields.forEach(function (fieldEl) {
            var field = fieldEl.getAttribute('data-section-field');
            fieldEl.setAttribute('name', 'meta[sections][' + sIdx + '][' + field + ']');
          });

          // columns -> boxes/indicators/list
          var columns = sectionEl.querySelectorAll('.playbook-column-wrapper');
          columns.forEach(function (columnEl, cIdx) {
            columnEl.setAttribute('data-column-index', cIdx);
            var columnTitle = columnEl.querySelector('.playbook-column-title');
            if (columnTitle) columnTitle.textContent = 'Column ' + (cIdx + 1);

            var columnFields = columnEl.querySelectorAll('[data-column-field]');
            columnFields.forEach(function (fieldEl) {
              var field = fieldEl.getAttribute('data-column-field');
              fieldEl.setAttribute('name', 'meta[sections][' + sIdx + '][columns][' + cIdx + '][' + field + ']');
            });

            var boxes = columnEl.querySelectorAll('.playbook-box-wrapper');
            boxes.forEach(function (boxEl, bIdx) {
              boxEl.setAttribute('data-box-index', bIdx);
              var boxTitle = boxEl.querySelector('.playbook-box-title');
              if (boxTitle) boxTitle.textContent = 'Box ' + (bIdx + 1);

              var boxFields = boxEl.querySelectorAll('[data-box-field]');
              boxFields.forEach(function (fieldEl) {
                var field = fieldEl.getAttribute('data-box-field');
                fieldEl.setAttribute('name', 'meta[sections][' + sIdx + '][columns][' + cIdx + '][boxes][' + bIdx + '][' + field + ']');
              });
            });

            var indicators = columnEl.querySelectorAll('.playbook-indicator-wrapper');
            indicators.forEach(function (indicatorEl, iIdx) {
              indicatorEl.setAttribute('data-indicator-index', iIdx);
              var indicatorTitle = indicatorEl.querySelector('.playbook-indicator-title');
              if (indicatorTitle) indicatorTitle.textContent = 'Indicator ' + (iIdx + 1);

              var indicatorFields = indicatorEl.querySelectorAll('[data-indicator-field]');
              indicatorFields.forEach(function (fieldEl) {
                var field = fieldEl.getAttribute('data-indicator-field');
                fieldEl.setAttribute('name', 'meta[sections][' + sIdx + '][columns][' + cIdx + '][indicators][' + iIdx + '][' + field + ']');
              });
            });

            var listItems = columnEl.querySelectorAll('.playbook-list-wrapper');
            listItems.forEach(function (listEl, lIdx) {
              listEl.setAttribute('data-list-index', lIdx);
              var listTitle = listEl.querySelector('.playbook-list-title');
              if (listTitle) listTitle.textContent = 'Item ' + (lIdx + 1);

              var listFields = listEl.querySelectorAll('[data-list-field]');
              listFields.forEach(function (fieldEl) {
                var field = fieldEl.getAttribute('data-list-field');
                fieldEl.setAttribute('name', 'meta[sections][' + sIdx + '][columns][' + cIdx + '][list][' + lIdx + '][' + field + ']');
              });
            });
          });
        });
      }

      // Helper: create a minimal section DOM node when cloning isn't available.
      // Returned node has the minimal expected structure and data-* attributes so
      // reindexAll() can wire up `name` attributes afterwards.
      function makeSectionElement() {
        var wrapper = document.createElement('div');
        wrapper.className = 'col-12 playbook-section-wrapper';
        wrapper.innerHTML = `
          <div class="card card-body border p-3 mb-4 playbook-section">
            <div class="d-flex justify-content-between align-items-start mb-2">
              <h6 class="mb-0 playbook-section-title">Section</h6>
              <div></div>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-control-label">ID / Key</label>
                <label class="form-control-label">ID / Key</label>
                <input type="text" class="form-control js-editable" data-section-field="id" name="" value="" />
              </div>
              <div class="col-md-4">
                <label class="form-control-label">Title</label>
                <input type="text" class="form-control js-editable" data-section-field="title" name="" value="" />
              </div>
              <div class="col-md-4">
                <label class="form-control-label">Subtitle</label>
                <input type="text" class="form-control js-editable" data-section-field="subTitle" name="" value="" />
              </div>
              <div class="col-md-3">
                <label class="form-control-label">Sort Order</label>
                <input type="number" class="form-control js-editable" data-section-field="sort_order" name="" value="" />
              </div>
              <div class="col-md-9">
                <label class="form-control-label">Main Image</label>
                <input type="file" class="form-control js-editable js-playbook-file" data-section-field="main_image_file" name="" accept="image/*" />
                <img class="img-fluid border-radius-lg mt-2 d-none playbook-file-preview" style="max-height:120px;" alt="Main image preview" />
              </div>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-4 playbook-column-container">
              <h6 class="mb-0">Columns</h6>
              <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-column">Add Column</button>
            </div>
            <div class="row mt-2 playbook-columns"></div>
          </div>`;
        return wrapper;
      }

      // Helper: create a minimal column node with nested placeholders for
      // boxes/indicators/list so it can be appended to a section.
      function makeColumnElement() {
        var wrapper = document.createElement('div');
        wrapper.className = 'col-12 playbook-column-wrapper';
        wrapper.innerHTML = '\
          <div class="card card-body border p-3 mb-3 playbook-column">\
            <div class="d-flex justify-content-between align-items-start mb-2">\
              <h6 class="mb-0 playbook-column-title">Column</h6>\
              <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-column">Remove</button>\
            </div>\
            <div class="row g-3">\
              <div class="col-md-4">\
                <label class="form-control-label">Heading</label>\
                <input type="text" class="form-control js-editable" data-column-field="heading" name="" value="" />\
              </div>\
              <div class="col-md-4">\
                <label class="form-control-label">Source</label>\
                <input type="text" class="form-control js-editable" data-column-field="source" name="" value="" />\
              </div>\
              <div class="col-md-4">\
                <label class="form-control-label">Sort Order</label>\
                <input type="number" class="form-control js-editable" data-column-field="sort_order" name="" value="" />\
              </div>\
            </div>\
            <div class="mt-3">\
              <div class="d-flex justify-content-between align-items-center">\
                <div>\
                  <h6 class="mb-0">Boxes</h6>\
                </div>\
                <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-box">Add Box</button>\
              </div>\
              <div class="row mt-2 playbook-boxes"></div>\
            </div>\
            <div class="mt-3">\
              <div class="d-flex justify-content-between align-items-center">\
                <div>\
                  <h6 class="mb-0">Indicators</h6>\
                </div>\
                <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-indicator">Add Indicator</button>\
              </div>\
              <div class="row mt-2 playbook-indicators"></div>\
            </div>\
            <div class="mt-3">\
              <div class="d-flex justify-content-between align-items-center">\
                <div>\
                  <h6 class="mb-0">List Items</h6>\
                </div>\
                <button type="button" class="btn btn-sm btn-outline-primary js-playbook-control js-add-list">Add List Item</button>\
              </div>\
              <div class="row mt-2 playbook-list"></div>\
            </div>\
          </div>';
        return wrapper;
      }

      // Helper: create a minimal box card used inside a column.
      function makeBoxElement() {
        var wrapper = document.createElement('div');
        wrapper.className = 'col-12 playbook-box-wrapper';
        wrapper.innerHTML = '\
          <div class="card card-body border p-3 mb-2">\
            <div class="d-flex justify-content-between align-items-start mb-2">\
              <h6 class="mb-0 playbook-box-title">Box</h6>\
              <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-box">Remove</button>\
            </div>\
            <div class="row g-3">\
              <div class="col-md-4">\
                <label class="form-control-label">Heading</label>\
                <input type="text" class="form-control js-editable" data-box-field="heading" name="" value="" />\
              </div>\
              <div class="col-md-4">\
                <label class="form-control-label">Footer Text</label>\
                <input type="text" class="form-control js-editable" data-box-field="footerText" name="" value="" />\
              </div>\
              <div class="col-md-4">\
                <label class="form-control-label d-block">Has Icon + Icon</label>\
                <div class="input-group">\
                  <div class="input-group-text"><input type="hidden" data-box-field="hasIcon" name="" value="0" /><input type="checkbox" class="form-check-input js-editable" data-box-field="hasIcon" name="" value="1" /></div>\
                  <input type="text" class="form-control js-editable" data-box-field="icon" name="" placeholder="icon name or class" />\
                </div>\
              </div>\
              <div class="col-md-12">\
                <label class="form-control-label">Content</label>\
                <textarea rows="1" class="form-control form-control-sm js-editable" data-box-field="content" name=""></textarea>\
              </div>\
            </div>\
          </div>';
        return wrapper;
      }

      // Helper: create a minimal indicator element for numeric callouts.
      function makeIndicatorElement() {
        var wrapper = document.createElement('div');
        wrapper.className = 'col-12 col-md-6 playbook-indicator-wrapper';
        wrapper.innerHTML = '\
          <div class="card card-body border p-3 mb-2">\
            <div class="d-flex justify-content-between align-items-start mb-2">\
              <h6 class="mb-0 playbook-indicator-title">Indicator</h6>\
              <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-indicator">Remove</button>\
            </div>\
            <div class="row g-3">\
              <div class="col-md-4">\
                <label class="form-control-label">Progress</label>\
                <input type="text" class="form-control js-editable" data-indicator-field="progress" name="" value="" />\
              </div>\
              <div class="col-md-8">\
                <label class="form-control-label">Text</label>\
                <input type="text" class="form-control js-editable" data-indicator-field="text" name="" value="" />\
              </div>\
            </div>\
          </div>';
        return wrapper;
      }

      // Helper: create a minimal list item element (title + text).
      function makeListElement() {
        var wrapper = document.createElement('div');
        wrapper.className = 'col-12 col-md-6 playbook-list-wrapper';
        wrapper.innerHTML = '\
          <div class="card card-body border p-3 mb-2">\
            <div class="d-flex justify-content-between align-items-start mb-2">\
              <h6 class="mb-0 playbook-list-title">Item</h6>\
              <button type="button" class="btn btn-sm btn-outline-danger js-playbook-control js-remove-list">Remove</button>\
            </div>\
            <div class="row g-3">\
              <div class="col-md-4">\
                <label class="form-control-label">Title</label>\
                <input type="text" class="form-control js-editable" data-list-field="title" name="" value="" />\
              </div>\
              <div class="col-md-8">\
                <label class="form-control-label">Text</label>\
                <input type="text" class="form-control js-editable" data-list-field="text" name="" value="" />\
              </div>\
            </div>\
          </div>';
        return wrapper;
      }

      // Attach collapse toggles to each section for easier viewing
      // The toggle hides the section body leaving only the title visible.
      function attachSectionToggles() {
        if (!sectionsContainer) return;
        sectionsContainer.querySelectorAll('.playbook-section-wrapper').forEach(function (sectionEl) {
          // Find the new toggle row
          var header = sectionEl.querySelector('.playbook-section-toggle-row');
          if (!header) return;
          if (header.querySelector('.js-toggle-section')) return;
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'btn btn-sm btn-outline-secondary ms-2 js-toggle-section px-2 py-1';
          btn.innerHTML = '<span class="toggle-icon" style="font-size: 1.5rem;">−</span>';
          header.appendChild(btn);
          btn.addEventListener('click', function () {
            var card = sectionEl.querySelector('.playbook-section'); if (!card) return;
            var children = [].slice.call(card.children);
            var collapsed = btn.querySelector('.toggle-icon').textContent === '−';
            // toggle body
            children.forEach(function (ch, idx) { if (idx === 0) return; ch.style.display = collapsed ? 'none' : ''; });
            // in header keep only title visible when collapsed
            // Now, also hide the section title & remove button row
            var titleRow = sectionEl.querySelector('.playbook-section-header-row');
            if (titleRow) titleRow.style.display = collapsed ? 'none' : '';
            // highlight title when collapsed
            var title = sectionEl.querySelector('.playbook-section-title');
            if (title) {
              if (collapsed) { title.classList.add('bg-primary','text-white','px-2','rounded'); btn.querySelector('.toggle-icon').textContent = '+'; btn.querySelector('.toggle-icon').style.display = '' }
              else { title.classList.remove('bg-primary','text-white','px-2','rounded'); btn.querySelector('.toggle-icon').textContent = '−'; }
            }
            //select div next child to .playbook-column  div
            var columnDiv = card.querySelector('.playbook-columns-container');
            if(collapsed) {
              columnDiv.classList.remove('d-flex');
              columnDiv.classList.add('d-none');
            } else {
              columnDiv.classList.remove('d-none');
              columnDiv.classList.add('d-flex');
            }
          });
        });
      }

      // File preview handler: when a file input changes, show an image preview
      // next to the input so editors can see what they selected.
      form.addEventListener('change', function (e) {
        var t = e.target;
        if (!t.classList || !t.classList.contains('js-playbook-file')) return;
        var file = t.files && t.files[0];
        var wrapper = t.closest('.playbook-section-wrapper, .playbook-box-wrapper');
        var img = wrapper ? wrapper.querySelector('.playbook-file-preview') : null;
        if (!img) {
          // try sibling
          img = t.parentNode.querySelector('.playbook-file-preview');
        }
        if (file && img) {
          img.src = URL.createObjectURL(file);
          img.classList.remove('d-none');
        } else if (img) {
          img.src = '';
          img.classList.add('d-none');
        }
      });

      // Delegated click handlers for add/remove actions
      // We use event delegation on the form to support dynamically added elements.
      form.addEventListener('click', function (e) {
        var btn = e.target.closest('button');
        if (!btn) return;

        if (btn.id === 'add-playbook-section') {
          e.preventDefault();
          var last = sectionsContainer.querySelector('.playbook-section-wrapper:last-child');
          var newSection = last ? last.cloneNode(true) : makeSectionElement();
          // clear inputs
          newSection.querySelectorAll('input, textarea').forEach(function (el) {
            if (el.type === 'checkbox') el.checked = false;
            else if (el.type === 'file') { /* leave blank */ }
            else el.value = '';
          });
          // hide previews
          newSection.querySelectorAll('.playbook-file-preview').forEach(function (i) { i.classList.add('d-none'); i.src = ''; });
          sectionsContainer.appendChild(newSection);
          attachSectionToggles();
          reindexAll();
          setEditMode(true);
          return;
        }

        if (btn.classList.contains('js-add-column')) {
          e.preventDefault();
          var section = btn.closest('.playbook-section-wrapper');
          if (!section) return;
          var columnsContainer = section.querySelector('.playbook-columns');
          var last = columnsContainer.querySelector('.playbook-column-wrapper:last-child');
          var newCol = last ? last.cloneNode(true) : makeColumnElement();
          newCol.querySelectorAll('input, textarea').forEach(function (el) {
            if (el.type === 'checkbox') el.checked = false;
            else if (el.type === 'file') { /* leave */ }
            else el.value = '';
          });
          newCol.querySelectorAll('.playbook-file-preview').forEach(function (i) { i.classList.add('d-none'); i.src = ''; });
          columnsContainer.appendChild(newCol);
          reindexAll();
          setEditMode(true);
          return;
        }

        if (btn.classList.contains('js-add-box')) {
          e.preventDefault();
          var column = btn.closest('.playbook-column-wrapper');
          if (!column) return;
          var boxesContainer = column.querySelector('.playbook-boxes');
          var last = boxesContainer.querySelector('.playbook-box-wrapper:last-child');
          var newBox = last ? last.cloneNode(true) : makeBoxElement();
          newBox.querySelectorAll('input, textarea').forEach(function (el) {
            if (el.type === 'checkbox') el.checked = false;
            else if (el.type === 'file') { /* leave */ }
            else el.value = '';
          });
          newBox.querySelectorAll('.playbook-file-preview').forEach(function (i) { i.classList.add('d-none'); i.src = ''; });
          boxesContainer.appendChild(newBox);
          reindexAll();
          setEditMode(true);
          return;
        }

        if (btn.classList.contains('js-add-indicator')) {
          e.preventDefault();
          var column = btn.closest('.playbook-column-wrapper');
          if (!column) return;
          var container = column.querySelector('.playbook-indicators');
          var last = container.querySelector('.playbook-indicator-wrapper:last-child');
          var newEl = last ? last.cloneNode(true) : makeIndicatorElement();
          newEl.querySelectorAll('input').forEach(function (el) { if (el.type !== 'checkbox') el.value = ''; else el.checked = false; });
          container.appendChild(newEl);
          reindexAll();
          setEditMode(true);
          return;
        }

        if (btn.classList.contains('js-add-list')) {
          e.preventDefault();
          var column = btn.closest('.playbook-column-wrapper');
          if (!column) return;
          var container = column.querySelector('.playbook-list');
          var last = container.querySelector('.playbook-list-wrapper:last-child');
          var newEl = last ? last.cloneNode(true) : makeListElement();
          newEl.querySelectorAll('input').forEach(function (el) { el.value = ''; });
          container.appendChild(newEl);
          reindexAll();
          setEditMode(true);
          return;
        }

        // Remove handlers
        if (btn.classList.contains('js-remove-section')) {
          e.preventDefault();
          var wrapper = btn.closest('.playbook-section-wrapper');
          if (!wrapper) return;
          wrapper.remove();
          reindexAll();
          return;
        }

        if (btn.classList.contains('js-remove-column')) {
          e.preventDefault();
          var wrapper = btn.closest('.playbook-column-wrapper');
          if (!wrapper) return;
          wrapper.remove();
          reindexAll();
          return;
        }

        if (btn.classList.contains('js-remove-box')) {
          e.preventDefault();
          var wrapper = btn.closest('.playbook-box-wrapper');
          if (!wrapper) return;
          wrapper.remove();
          reindexAll();
          return;
        }

        if (btn.classList.contains('js-remove-indicator')) {
          e.preventDefault();
          var wrapper = btn.closest('.playbook-indicator-wrapper');
          if (!wrapper) return;
          wrapper.remove();
          reindexAll();
          return;
        }

        if (btn.classList.contains('js-remove-list')) {
          e.preventDefault();
          var wrapper = btn.closest('.playbook-list-wrapper');
          if (!wrapper) return;
          wrapper.remove();
          reindexAll();
          return;
        }
      });

      // initial setup: attach toggles and ensure names/indexes are correct
      attachSectionToggles();
      reindexAll();

      // Delegate edit click to ensure handler fires even if DOM is re-rendered
      // (the edit button may be recreated when restoring HTML)
      document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('#playbook-edit-btn')) {
          e.preventDefault();
          setEditMode(true);
        }
      });

      if (cancelBtn) {
        cancelBtn.addEventListener('click', function () {
          restoreValues();
        });
      }
    });
  </script>
@endsection




