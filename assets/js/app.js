/* ==========================================================================
   pecelLele Inventaris — Client-side Validation & UI Interactions
   Vanilla JS, zero dependencies beyond Bootstrap 5 bundle (window.bootstrap).
   ========================================================================== */

(function () {
  'use strict';

  function escHtml(str) {
    return String(str).replace(/[&<>"']/g, function (c) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[c];
    });
  }

  function getModalInstance(modalEl) {
    if (!modalEl || !window.bootstrap || !window.bootstrap.Modal) {
      return null;
    }
    return window.bootstrap.Modal.getOrCreateInstance(modalEl);
  }

  /* ========================================================================
     1. Declarative Form Validation — form[data-validate="true"]
     ======================================================================== */
  function getFieldLabel(form, field) {
    if (field.dataset.label) {
      return field.dataset.label.trim();
    }
    if (field.id) {
      var label = form.querySelector('label[for="' + field.id + '"]') ||
        document.querySelector('label[for="' + field.id + '"]');
      if (label) {
        var clone = label.cloneNode(true);
        clone.querySelectorAll('.req, .optional-tag, .visually-hidden').forEach(function (n) {
          n.remove();
        });
        var text = clone.textContent.replace(/\*/g, '').replace(/\s+/g, ' ').trim();
        if (text) {
          return text;
        }
      }
    }
    return field.getAttribute('name') || 'Kolom ini';
  }

  function getErrorElement(form, field) {
    if (!field.id) {
      return null;
    }
    return form.querySelector('#' + field.id + '-error') ||
      document.getElementById(field.id + '-error');
  }

  function getValidatableFields(form) {
    var nodes = form.querySelectorAll(
      '[data-validate-field], input[required], select[required], textarea[required], ' +
      'input[minlength], textarea[minlength], input[type="number"]'
    );
    var fields = [];
    nodes.forEach(function (el) {
      if (el.disabled || el.type === 'hidden') {
        return;
      }
      if (fields.indexOf(el) === -1) {
        fields.push(el);
      }
    });
    return fields;
  }

  function validateFieldValue(form, field) {
    var label = getFieldLabel(form, field);
    var isSelect = field.tagName === 'SELECT';
    var raw = field.value;
    var trimmed = raw.trim();
    var isRequired = field.hasAttribute('required') || field.dataset.required === 'true';
    var isNumber = field.type === 'number' || field.dataset.validateType === 'number';
    var badNumber = isNumber && field.validity && field.validity.badInput;
    var stepAttr = field.getAttribute('step');
    var isInteger = stepAttr === '1' || field.dataset.integer === 'true';
    var minAttr = field.getAttribute('min');
    var minNum = (minAttr !== null && minAttr !== '') ? Number(minAttr) : 0;

    if (badNumber) {
      if (isInteger) {
        return label + ' harus berupa angka bulat ' + minNum + ' atau lebih.';
      }
      return label + ' harus berupa angka ' + minNum + ' atau lebih.';
    }

    if (isRequired && (isSelect ? raw === '' : trimmed === '')) {
      if (field.dataset.msgRequired) {
        return field.dataset.msgRequired;
      }
      if (isSelect) {
        return 'Pilih ' + label.toLowerCase() + '.';
      }
      return label + ' wajib diisi.';
    }

    if (!isSelect && trimmed !== '') {
      var minLenAttr = field.getAttribute('minlength');
      if (minLenAttr !== null && minLenAttr !== '') {
        var minLen = parseInt(minLenAttr, 10);
        if (!isNaN(minLen) && trimmed.length < minLen) {
          return label + ' minimal ' + minLen + ' karakter.';
        }
      }

      var maxLenAttr = field.getAttribute('maxlength');
      if (maxLenAttr !== null && maxLenAttr !== '') {
        var maxLen = parseInt(maxLenAttr, 10);
        if (!isNaN(maxLen) && trimmed.length > maxLen) {
          return label + ' maksimal ' + maxLen + ' karakter.';
        }
      }
    }

    if (isNumber && raw !== '') {
      var num = Number(raw);
      if (isInteger) {
        if (!Number.isFinite(num) || !Number.isInteger(num) || num < minNum) {
          return label + ' harus berupa angka bulat ' + minNum + ' atau lebih.';
        }
      } else if (!Number.isFinite(num) || num < minNum) {
        return label + ' harus berupa angka ' + minNum + ' atau lebih.';
      }
    }

    return '';
  }

  function applyFieldError(form, field, msg) {
    var errEl = getErrorElement(form, field);
    if (msg) {
      field.setAttribute('aria-invalid', 'true');
      if (errEl) {
        var span = errEl.querySelector('span');
        if (span) {
          span.textContent = msg;
        } else {
          errEl.textContent = msg;
        }
        errEl.hidden = false;
      }
      return msg;
    }

    field.removeAttribute('aria-invalid');
    if (errEl) {
      var clearSpan = errEl.querySelector('span');
      if (clearSpan) {
        clearSpan.textContent = '';
      } else {
        errEl.textContent = '';
      }
      errEl.hidden = true;
    }
    return '';
  }

  function validateSingleField(form, field) {
    var msg = validateFieldValue(form, field);
    return applyFieldError(form, field, msg);
  }

  function getSummaryParts(form) {
    var summary = form.querySelector('.error-summary[data-error-summary]') ||
      form.querySelector('.error-summary');
    var list = summary
      ? (summary.querySelector('[data-error-summary-list]') || summary.querySelector('ul'))
      : null;
    return { summary: summary, list: list };
  }

  function clearFormValidation(form) {
    if (!form) {
      return;
    }
    form.querySelectorAll('[aria-invalid="true"]').forEach(function (el) {
      el.removeAttribute('aria-invalid');
    });
    form.querySelectorAll('.field-error').forEach(function (errEl) {
      var span = errEl.querySelector('span');
      if (span) {
        span.textContent = '';
      } else {
        errEl.textContent = '';
      }
      errEl.hidden = true;
    });
    var parts = getSummaryParts(form);
    if (parts.summary) {
      parts.summary.hidden = true;
    }
    if (parts.list) {
      parts.list.innerHTML = '';
    }
  }

  function bindFormValidation(form) {
    var fields = getValidatableFields(form);
    var parts = getSummaryParts(form);

    fields.forEach(function (field) {
      field.addEventListener('blur', function () {
        validateSingleField(form, field);
      });

      var onEdit = function () {
        if (field.getAttribute('aria-invalid') === 'true') {
          validateSingleField(form, field);
        }
      };

      field.addEventListener('input', onEdit);
      field.addEventListener('change', onEdit);
    });

    if (parts.summary) {
      parts.summary.addEventListener('click', function (e) {
        var link = e.target.closest('a[data-field], a[href^="#"]');
        if (!link) {
          return;
        }
        var targetId = link.getAttribute('data-field') ||
          (link.getAttribute('href') || '').replace(/^#/, '');
        if (!targetId) {
          return;
        }
        var target = document.getElementById(targetId);
        if (target) {
          e.preventDefault();
          target.focus();
        }
      });
    }

    form.addEventListener('submit', function (e) {
      var currentFields = getValidatableFields(form);
      var errors = [];

      currentFields.forEach(function (field) {
        var msg = validateSingleField(form, field);
        if (msg) {
          errors.push({ id: field.id, el: field, msg: msg });
        }
      });

      if (errors.length > 0) {
        e.preventDefault();
        if (parts.summary && parts.list) {
          parts.list.innerHTML = errors.map(function (err) {
            if (err.id) {
              return '<li><a href="#' + escHtml(err.id) + '" data-field="' + escHtml(err.id) + '">' + escHtml(err.msg) + '</a></li>';
            }
            return '<li>' + escHtml(err.msg) + '</li>';
          }).join('');
          parts.summary.hidden = false;
        }
        if (errors[0].el) {
          errors[0].el.focus();
        }
        return;
      }

      if (parts.summary) {
        parts.summary.hidden = true;
      }
      if (parts.list) {
        parts.list.innerHTML = '';
      }
      // Valid: allow native POST submit to proceed.
    });
  }

  /* ========================================================================
     2. Create / Edit Modal Wiring
     ======================================================================== */
  function setSubmitButtonLabel(submitEl, labelText) {
    if (!submitEl || !labelText) {
      return;
    }
    var icon = submitEl.querySelector('i.bi');
    if (icon) {
      var iconClone = icon.cloneNode(true);
      submitEl.textContent = '';
      submitEl.appendChild(iconClone);
      submitEl.appendChild(document.createTextNode(' ' + labelText));
    } else {
      submitEl.textContent = labelText;
    }
  }

  function resetEditableFields(form) {
    form.reset();
    form.querySelectorAll('input, select, textarea').forEach(function (el) {
      if (el.type === 'hidden' || el.type === 'submit' || el.type === 'button' || el.type === 'reset') {
        return;
      }
      if (el.type === 'checkbox' || el.type === 'radio') {
        el.checked = false;
      } else {
        el.value = '';
      }
    });
  }

  function applyModalCopy(modalEl, title, desc, submitLabel) {
    if (title) {
      var titleEl = modalEl.querySelector('[data-modal-title]');
      if (titleEl) {
        titleEl.textContent = title;
      }
    }
    if (desc !== null && desc !== undefined && desc !== '') {
      var descEl = modalEl.querySelector('[data-modal-desc]');
      if (descEl) {
        descEl.textContent = desc;
      }
    }
    if (submitLabel) {
      var submitEl = modalEl.querySelector('[data-modal-submit]');
      setSubmitButtonLabel(submitEl, submitLabel);
    }
  }

  function handleCreateTrigger(btn) {
    var selector = btn.getAttribute('data-bs-target') || btn.getAttribute('href');
    if (!selector) {
      return;
    }
    var modalEl = document.querySelector(selector);
    if (!modalEl) {
      return;
    }
    var form = modalEl.querySelector('form');
    if (form) {
      resetEditableFields(form);
      clearFormValidation(form);

      var actionInput = form.querySelector('input[name="action"]');
      if (actionInput) {
        actionInput.value = 'create';
      }
      var idInput = form.querySelector('input[name="id"]');
      if (idInput) {
        idInput.value = '';
      }
    }

    applyModalCopy(
      modalEl,
      btn.getAttribute('data-create-title'),
      btn.getAttribute('data-create-desc'),
      btn.getAttribute('data-create-submit')
    );

    if (!btn.hasAttribute('data-bs-toggle')) {
      var modal = getModalInstance(modalEl);
      if (modal) {
        modal.show();
      }
    }
  }

  function handleEditTrigger(btn) {
    var selector = btn.getAttribute('data-bs-target') || btn.getAttribute('href');
    if (!selector) {
      return;
    }
    var modalEl = document.querySelector(selector);
    if (!modalEl) {
      return;
    }
    var form = modalEl.querySelector('form');
    var recordRaw = btn.getAttribute('data-record');
    var record = {};

    if (recordRaw) {
      try {
        record = JSON.parse(recordRaw);
      } catch (err) {
        record = {};
      }
    }

    if (form) {
      resetEditableFields(form);
      clearFormValidation(form);

      var actionInput = form.querySelector('input[name="action"]');
      if (actionInput) {
        actionInput.value = 'update';
      }

      Object.keys(record).forEach(function (key) {
        var val = record[key] === null || record[key] === undefined ? '' : String(record[key]);
        var matches = form.querySelectorAll('[name="' + key + '"]');
        matches.forEach(function (field) {
          if (field.type === 'checkbox') {
            field.checked = Boolean(record[key]);
          } else {
            field.value = val;
          }
        });
      });

      if (record.id === undefined && btn.dataset.id) {
        var idInput = form.querySelector('input[name="id"]');
        if (idInput) {
          idInput.value = btn.dataset.id;
        }
      }
    }

    applyModalCopy(
      modalEl,
      btn.getAttribute('data-edit-title'),
      btn.getAttribute('data-edit-desc'),
      btn.getAttribute('data-edit-submit')
    );

    if (!btn.hasAttribute('data-bs-toggle')) {
      var modal = getModalInstance(modalEl);
      if (modal) {
        modal.show();
      }
    }
  }

  /* ========================================================================
     3. Delete Confirmation Modal Wiring
     ======================================================================== */
  function handleDeleteTrigger(btn) {
    var selector = btn.getAttribute('data-delete-modal');
    if (!selector) {
      return;
    }
    var modalEl = document.querySelector(selector);
    if (!modalEl) {
      return;
    }

    var idVal = btn.getAttribute('data-delete-id') || '';
    var nameVal = btn.getAttribute('data-delete-name') || '';
    var noteVal = btn.getAttribute('data-delete-note') || '';

    var idInput = modalEl.querySelector('[data-delete-id-input]');
    if (idInput) {
      idInput.value = idVal;
    }

    var nameDisplay = modalEl.querySelector('[data-delete-name-display]');
    if (nameDisplay) {
      nameDisplay.textContent = nameVal;
    }

    var noteDisplay = modalEl.querySelector('[data-delete-note-display]');
    if (noteDisplay) {
      if (noteDisplay.dataset.defaultNote === undefined) {
        noteDisplay.dataset.defaultNote = noteDisplay.textContent.trim();
      }
      var finalNote = btn.hasAttribute('data-delete-note')
        ? (btn.getAttribute('data-delete-note') || '')
        : noteDisplay.dataset.defaultNote;
      noteDisplay.textContent = finalNote;
      noteDisplay.hidden = finalNote.trim() === '';
    }

    if (!btn.hasAttribute('data-bs-toggle')) {
      var modal = getModalInstance(modalEl);
      if (modal) {
        modal.show();
      }
    }
  }

  /* ========================================================================
     4. Password Visibility Toggle
     ======================================================================== */
  function handlePasswordToggle(btn) {
    var selector = btn.getAttribute('data-toggle-password');
    var input = selector ? document.querySelector(selector) : null;
    if (!input) {
      var wrap = btn.closest('.password-wrap');
      if (wrap) {
        input = wrap.querySelector('input');
      }
    }
    if (!input) {
      return;
    }

    var showPlain = input.type === 'password';
    input.type = showPlain ? 'text' : 'password';
    btn.setAttribute('aria-pressed', showPlain ? 'true' : 'false');
    btn.setAttribute('aria-label', showPlain ? 'Sembunyikan password' : 'Tampilkan password');

    var icon = btn.querySelector('i.bi');
    if (icon) {
      icon.classList.toggle('bi-eye', !showPlain);
      icon.classList.toggle('bi-eye-slash', showPlain);
    }
  }

  /* ========================================================================
     5. Search Clear Button
     ======================================================================== */
  function initSearchFields() {
    document.querySelectorAll('.search-field').forEach(function (fieldWrap) {
      var input = fieldWrap.querySelector('[data-search-input]');
      var clearBtn = fieldWrap.querySelector('[data-search-clear]');
      if (!input || !clearBtn) {
        return;
      }

      var syncVisibility = function () {
        clearBtn.hidden = input.value.length === 0;
      };

      syncVisibility();
      input.addEventListener('input', syncVisibility);

      clearBtn.addEventListener('click', function () {
        input.value = '';
        syncVisibility();
        var form = input.closest('form');
        if (form) {
          form.submit();
        } else {
          input.focus();
        }
      });
    });
  }

  /* ========================================================================
     6. Flash Toast Auto-hide
     ======================================================================== */
  function initToasts() {
    var reduceMotion = window.matchMedia &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    document.querySelectorAll('.app-toast[data-autohide]').forEach(function (toast) {
      if (toast.hidden) {
        return;
      }
      var parsed = parseInt(toast.getAttribute('data-autohide'), 10);
      var delay = (!isNaN(parsed) && parsed > 0) ? parsed : 4000;

      window.setTimeout(function () {
        if (reduceMotion) {
          toast.hidden = true;
          return;
        }
        toast.classList.add('is-hiding');
        window.setTimeout(function () {
          toast.hidden = true;
          toast.classList.remove('is-hiding');
        }, 220);
      }, delay);
    });
  }

  /* ========================================================================
     7. Auto-reopen Modal After Server-side Validation Error
     ======================================================================== */
  function initReopenModals() {
    document.querySelectorAll('.modal[data-reopen="true"]').forEach(function (modalEl) {
      var modal = getModalInstance(modalEl);
      if (!modal) {
        return;
      }

      modalEl.addEventListener('shown.bs.modal', function onShown() {
        modalEl.removeEventListener('shown.bs.modal', onShown);
        var summary = modalEl.querySelector('.error-summary:not([hidden])');
        var firstInvalid = modalEl.querySelector('[aria-invalid="true"]');
        if (summary) {
          summary.focus();
        } else if (firstInvalid) {
          firstInvalid.focus();
        }
      });

      modal.show();
    });
  }

  /* ========================================================================
     8. Global Delegated Listeners & Bootstrap Init
     ======================================================================== */
  document.addEventListener('click', function (e) {
    var createBtn = e.target.closest('[data-modal-mode="create"]');
    if (createBtn) {
      if (createBtn.tagName === 'A') {
        e.preventDefault();
      }
      handleCreateTrigger(createBtn);
      return;
    }

    var editBtn = e.target.closest('[data-modal-mode="edit"]');
    if (editBtn) {
      if (editBtn.tagName === 'A') {
        e.preventDefault();
      }
      handleEditTrigger(editBtn);
      return;
    }

    var deleteBtn = e.target.closest('[data-delete-modal]');
    if (deleteBtn) {
      if (deleteBtn.tagName === 'A') {
        e.preventDefault();
      }
      handleDeleteTrigger(deleteBtn);
      return;
    }

    var pwBtn = e.target.closest('[data-toggle-password]');
    if (pwBtn) {
      handlePasswordToggle(pwBtn);
    }
  });

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-validate="true"]').forEach(bindFormValidation);

    document.querySelectorAll('.modal').forEach(function (modalEl) {
      modalEl.addEventListener('hidden.bs.modal', function () {
        modalEl.removeAttribute('data-reopen');
        var form = modalEl.querySelector('form[data-validate="true"]');
        if (form) {
          clearFormValidation(form);
        }
      });
    });

    initSearchFields();
    initToasts();
    initReopenModals();
  });
})();
