// Shared admin section helpers
// This file provides a small SectionEditor class to be reused by blades.
// Usage (example):
// const editor = new SectionEditor({
//   formSelector: '#insights-form',
//   editBtnSelector: '#insights-edit-btn',
//   cancelBtnSelector: '#insights-cancel-btn',
//   actionsSelector: '#insights-actions',
//   addBtnSelector: '#add-card-btn',
//   containerSelector: '#cards-container',
//   wrapperClass: 'insight-card-wrapper',
//   removeButtonSelector: '.remove-card',
//   buildCard: function(idx, data) { return element; }
// });
// editor.init();

(function (window) {
  'use strict';

  // tiny DOM helpers used in the class below
  // $(selector, root) -> single element (root defaults to document)
  function $(sel, root) {
    root = root || document;
    return root.querySelector(sel);
  }

  // $all(selector, root) -> array of elements
  function $all(sel, root) {
    root = root || document;
    return Array.prototype.slice.call(root.querySelectorAll(sel));
  }

  /**
   * SectionEditor
   * cfg: {
   *   formSelector, editBtnSelector, cancelBtnSelector, actionsSelector,
   *   addBtnSelector, containerSelector, wrapperClass, removeButtonSelector,
   *   buildCard: function(idx, data) { return DOMElement }
   * }
   * The class encapsulates common behavior used by the admin section blades:
   * - toggling edit mode
   * - snapshot/restore for Cancel
   * - add/remove/reindex repeatable cards
   * - per-card image previews
   */
  function SectionEditor(cfg) {
    this.cfg = cfg || {};
    this.form = $(cfg.formSelector);
    this.editBtn = $(cfg.editBtnSelector);
    this.cancelBtn = $(cfg.cancelBtnSelector);
    this.actions = $(cfg.actionsSelector);
    this.addBtn = $(cfg.addBtnSelector);
    this.container = $(cfg.containerSelector);
    this.wrapperClass = cfg.wrapperClass || 'section-card-wrapper';
    this.removeButtonSelector = cfg.removeButtonSelector || '.remove-card';
    this.buildCard = cfg.buildCard || null; // optional callback that returns a wrapper element

    // internal snapshot state used by Cancel
    this.originalHtml = this.container ? this.container.innerHTML : '';
    this.originalValues = {};
  }

  SectionEditor.prototype.snapshot = function () {
    // save current primitive input values so Cancel can restore them later
    if (!this.form) return;
    var edits = $all('.js-editable', this.form);
    var self = this;
    edits.forEach(function (el) {
      // files are not snapshotted (we store null) — restoring files on cancel is not possible via DOM
      self.originalValues[el.name] = (el.type === 'file') ? null : el.value;
    });
  };

  SectionEditor.prototype.setEditMode = function (enabled) {
    // enable/disable all inputs marked with .js-editable
    if (!this.form) return;
    var edits = $all('.js-editable', this.form);
    edits.forEach(function (el) { el.disabled = !enabled; });

    // toggle the main Edit button and the Save/Cancel action area
    if (this.editBtn) this.editBtn.classList.toggle('d-none', enabled);
    if (this.actions) this.actions.classList.toggle('d-none', !enabled);
    if (this.addBtn) { this.addBtn.classList.toggle('d-none', !enabled); this.addBtn.disabled = !enabled; }

    // show/hide remove buttons inside the container
    var removes = this.container ? $all(this.removeButtonSelector, this.container) : [];
    removes.forEach(function (b) { b.classList.toggle('d-none', !enabled); b.disabled = !enabled; });
  };

  SectionEditor.prototype.reindex = function () {
    // keep server-side array indexes sequential and compact
    if (!this.container) return;
    var wrappers = $all('.' + this.wrapperClass, this.container);
    wrappers.forEach(function (w, idx) {
      // update the visible heading (Card 1, Card 2...) for nicer UX
      var h = w.querySelector('h6'); if (h) h.textContent = 'Card ' + (idx + 1);

      // find all named inputs inside the wrapper and rewrite their names
      var inputs = Array.prototype.slice.call(w.querySelectorAll('[name]'));
      inputs.forEach(function (input) {
        var nm = input.getAttribute('name');
        if (!nm) return;
        // if name follows meta[cards][<num>][field], extract 'field' and rewrite with new index
        if (nm.indexOf('meta[cards][') === 0) {
          var lastOpen = nm.lastIndexOf('[');
          var lastClose = nm.lastIndexOf(']');
          if (lastOpen !== -1 && lastClose !== -1 && lastClose > lastOpen) {
            var field = nm.substring(lastOpen + 1, lastClose);
            input.setAttribute('name', 'meta[cards][' + idx + '][' + field + ']');
          }
        }
      });
    });
  };

  SectionEditor.prototype.bindRemoves = function () {
    var self = this;
    if (!this.container) return;
    var removes = $all(this.removeButtonSelector, this.container);
    removes.forEach(function (btn) {
      // detach previous handler (if any) then attach fresh handler
      btn.removeEventListener('click', self._removeHandler);
      btn.addEventListener('click', self._removeHandler = function () {
        var wrapper = btn.closest('.' + self.wrapperClass);
        if (wrapper) { wrapper.parentNode.removeChild(wrapper); self.reindex(); }
      });
    });
  };

  SectionEditor.prototype.bindPreviews = function () {
    // generic file->img preview for elements with class resource-file-input and img.resource-bg-img
    if (!this.container) return;
    var wrappers = $all('.' + this.wrapperClass, this.container);
    wrappers.forEach(function (w) {
      var file = w.querySelector('.resource-file-input');
      var img = w.querySelector('.resource-bg-img');
      if (file && img) {
        file.onchange = function () {
          var f = file.files && file.files[0]; if (!f) return;
          // create a temporary blob URL for preview; the file will be sent to server on form submit
          img.src = URL.createObjectURL(f);
          img.classList.remove('d-none');
        };
      }
    });
  };

  SectionEditor.prototype.addCard = function (data) {
    if (!this.container) return;
    var count = $all('.' + this.wrapperClass, this.container).length;
    var wrapperEl = null;
    if (typeof this.buildCard === 'function') {
      wrapperEl = this.buildCard(count, data || {});
    }
    if (!wrapperEl) {
      // fallback simple wrapper
      wrapperEl = document.createElement('div'); wrapperEl.className = 'col-12 ' + this.wrapperClass;
      var card = document.createElement('div'); card.className = 'card card-body border p-3 mb-3';
      card.innerHTML = '<p>New card</p>';
      wrapperEl.appendChild(card);
    }
    this.container.appendChild(wrapperEl);
    // after inserting, make sure naming and handlers are correct
    this.reindex(); this.bindRemoves(); this.bindPreviews();
  };

  SectionEditor.prototype.restore = function () {
    if (!this.form) return;
    if (this.container) this.container.innerHTML = this.originalHtml;
    var self = this;
    Object.keys(this.originalValues).forEach(function (name) {
      var el = self.form.querySelector('[name="' + name + '"]');
      // restore primitive inputs (files are not restored)
      if (el && el.type !== 'file') el.value = self.originalValues[name];
    });
    this.bindRemoves(); this.reindex(); this.bindPreviews();
  };

  SectionEditor.prototype.init = function () {
    var self = this;
    if (!this.form) return;
    this.snapshot();
    // wire buttons
    if (this.editBtn) this.editBtn.addEventListener('click', function () { self.setEditMode(true); });
    if (this.cancelBtn) this.cancelBtn.addEventListener('click', function () { self.restore(); self.setEditMode(false); });
    if (this.addBtn) this.addBtn.addEventListener('click', function () { self.addCard(); });

    // initial bindings
    this.bindRemoves(); this.bindPreviews(); this.reindex();
    // apply initial edit state (if form has validation errors server-side)
    var startInEdit = !!this.cfg.startInEdit;
    this.setEditMode(startInEdit);
  };

  window.SectionEditor = SectionEditor;

})(window);




