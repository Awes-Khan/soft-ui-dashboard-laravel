@extends('layouts.user_type.auth')

@section('content')
  @php
    $startInEdit = $errors->any();
    $meta = is_array($section->meta) ? $section->meta : [];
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
              <h6 class="mb-0 text-capitalize">{{ $name }} policy</h6>
              <p class="text-sm mb-0">View mode (click Edit to modify)</p>
            </div>
            <div class="ms-auto">
              <button type="button" id="policy-edit-btn" class="btn btn-sm bg-gradient-primary mb-0 {{ $startInEdit ? 'd-none' : '' }}">
                Edit
              </button>
            </div>
          </div>

          <div class="card-body">
            <form id="policy-form" action="{{ url('admins/policies/' . $name) }}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')

              <div class="row">
                <div class="col-md-12">
                  <div class="form-group">
                    <label for="title" class="form-control-label">Title</label>
                    <input
                      id="title"
                      name="title"
                      type="text"
                      class="form-control @error('title') is-invalid @enderror js-editable"
                      value="{{ old('title', $section->title) }}"
                      {{ $startInEdit ? '' : 'disabled' }}
                    />
                    @error('title')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                </div>

                <div class="col-12">
                  <div class="form-group">
                    <label for="content" class="form-control-label">Content</label>
                    <textarea
                      id="content"
                      name="content"
                      rows="10"
                      class="form-control @error('content') is-invalid @enderror js-editable"
                      {{ $startInEdit ? '' : 'disabled' }}
                    >{{ old('content', $section->content) }}</textarea>
                    @error('content')
                      <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                  </div>
                </div>
              </div>

              <div class="d-flex justify-content-end gap-2 {{ $startInEdit ? '' : 'd-none' }}" id="policy-actions">
                <button type="submit" class="btn bg-gradient-success mb-0">Save</button>
                <button type="button" id="policy-cancel-btn" class="btn btn-outline-secondary mb-0">Cancel</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.ckeditor.com/ckeditor5/39.0.1/classic/ckeditor.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      var form = document.getElementById('policy-form');
      if (!form) return;

      var editBtn = document.getElementById('policy-edit-btn');
      var cancelBtn = document.getElementById('policy-cancel-btn');
      var actions = document.getElementById('policy-actions');
      var editable = [].slice.call(form.querySelectorAll('.js-editable'));

      var original = {};
      editable.forEach(function (el) { original[el.name] = (el.type === 'file') ? null : el.value; });

      var editorInstance = null;
      var editorLoading = false;

        function initEditor(callback) {
            if (editorInstance || editorLoading) {
                if (callback) callback();
                return;
            }

            editorLoading = true;

            ClassicEditor.create(document.querySelector('#content'), {
                toolbar: [
                    'undo',
                    'redo',
                    '|',
                    'heading',
                    '|',
                    'bold',
                    'italic',
                    'underline',
                    'link',
                    '|',
                    'alignment',
                    '|',
                    'bulletedList',
                    'numberedList',
                    '|',
                    'insertTable'
                ],

                heading: {
                    options: [
                        {
                            model: 'paragraph',
                            title: 'Paragraph',
                            class: 'ck-heading_paragraph'
                        },
                        {
                            model: 'heading1',
                            view: 'h1',
                            title: 'Heading 1'
                        },
                        {
                            model: 'heading2',
                            view: 'h2',
                            title: 'Heading 2'
                        },
                        {
                            model: 'heading3',
                            view: 'h3',
                            title: 'Heading 3'
                        }
                    ]
                },

                table: {
                    contentToolbar: [
                        'tableColumn',
                        'tableRow',
                        'mergeTableCells',
                        'tableProperties',
                        'tableCellProperties'
                    ]
                }
            })
                .then(function (editor) {
                    editorInstance = editor;
                    editor.isReadOnly = true;
                    editorLoading = false;

                    if (callback) callback();
                })
                .catch(function (error) {
                    console.error(error);
                    editorLoading = false;

                    if (callback) callback();
                });
        }

      function destroyEditor() {
        if (!editorInstance) return;
        try { editorInstance.destroy(); } catch (e) { /* ignore */ }
        editorInstance = null;
      }

      function setEditMode(enabled) {
        editable.forEach(function (el) { el.disabled = !enabled; });
        if (editBtn) editBtn.classList.toggle('d-none', enabled);
        if (actions) actions.classList.toggle('d-none', !enabled);
        if (enabled) {
          initEditor(function () { if (editorInstance) editorInstance.isReadOnly = false; });
        } else {
          if (editorInstance) {
            document.querySelector('#content').value = editorInstance.getData();
            destroyEditor();
          }
        }
      }

      function resetForm() {
        editable.forEach(function (el) {
          if (el.type === 'file') { el.value = ''; return; }
          if (typeof original[el.name] !== 'undefined') el.value = original[el.name];
        });
        if (editorInstance) {
          editorInstance.setData(original['content'] || '');
          destroyEditor();
        }
      }

      form.addEventListener('submit', function () {
        if (editorInstance) {
          document.querySelector('#content').value = editorInstance.getData();
        }
      });

      if (editBtn) editBtn.addEventListener('click', function () { setEditMode(true); });
      if (cancelBtn) cancelBtn.addEventListener('click', function () { resetForm(); setEditMode(false); });
      setEditMode({{ $startInEdit ? 'true' : 'false' }});
    });
  </script>
@endsection


