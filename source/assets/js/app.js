// ============================================================
// app.js — Simple Blog (plain JavaScript, no libraries)
//
// 1. One modal serves both Write and Edit. The button that opens
//    it carries data-mode="add" or "edit"; for edit, the post's
//    values travel on data-* attributes.
// 2. The delete modal is filled with the post's id + title.
// 3. If a save failed server-side validation, PHP sets
//    window.FORM_STATE and this script re-opens the same modal
//    (the errors are already printed into it by index.php).
//    The same happens when Edit is opened from view.php
//    (index.php?edit=<id>).
// 4. A live character + word counter under the content box.
// ============================================================

(function () {
  'use strict';

  var postModal = document.getElementById('postModal');
  var postForm = document.getElementById('postForm');
  var modalTitle = document.getElementById('postModalLabel');
  var submitBtn = document.getElementById('postSubmitBtn');
  var deleteModal = document.getElementById('deleteModal');
  var bodyInput = document.getElementById('fieldBody');
  var charCount = document.getElementById('bodyCharCount');
  var wordCount = document.getElementById('bodyWordCount');

  // Field ids, in the same order as the data-* attributes.
  var FIELDS = [
    ['fieldId', 'id'],
    ['fieldTitle', 'title'],
    ['fieldAuthor', 'author'],
    ['fieldCategory', 'category'],
    ['fieldBody', 'body']
  ];

  // --- Open the modal for WRITE: empty form, posts to add.php ---
  // Note: reset() alone is not enough — after a failed save the
  // HTML default values are the typed values, so clear each
  // field by hand to get a truly empty form. Author defaults
  // to "Mirza Zubair" for a fresh post.
  function setupAddMode() {
    postForm.action = 'add.php';
    modalTitle.textContent = 'Write a Post';
    submitBtn.textContent = 'Publish Post';
    postForm.reset();
    FIELDS.forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      if (input) {
        input.value = '';
      }
    });
    document.getElementById('fieldAuthor').value = 'Mirza Zubair';
    clearValidation();
    updateCounter();
  }

  // --- Open the modal for EDIT: fill from the button, posts to edit.php ---
  function setupEditMode(button) {
    postForm.action = 'edit.php';
    modalTitle.textContent = 'Edit Post';
    submitBtn.textContent = 'Save Changes';
    clearValidation();
    FIELDS.forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      var value = button.getAttribute('data-' + pair[1].replace(/[A-Z]/g, function (c) {
        return '-' + c.toLowerCase();
      }));
      if (input && value !== null) {
        input.value = value;
      }
    });
    updateCounter();
  }

  // Remove red borders / error text (the server prints fresh
  // ones when a save fails, so this only clears stale state).
  function clearValidation() {
    postForm.querySelectorAll('.is-invalid').forEach(function (el) {
      el.classList.remove('is-invalid');
    });
    postForm.querySelectorAll('.invalid-feedback').forEach(function (el) {
      el.remove();
    });
  }

  // --- Live character + word counter for the content box ---
  function updateCounter() {
    if (!bodyInput) {
      return;
    }
    var text = bodyInput.value;
    if (charCount) {
      charCount.textContent = text.length.toLocaleString('en-US');
    }
    if (wordCount) {
      var words = text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
      wordCount.textContent = words.toLocaleString('en-US');
    }
  }

  if (bodyInput) {
    bodyInput.addEventListener('input', updateCounter);
  }

  // --- Add / Edit modal: configure it from the clicked button ---
  if (postModal) {
    postModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return; // opened by script (failed validation / ?edit=) — keep server values
      }
      if (button.getAttribute('data-mode') === 'edit') {
        setupEditMode(button);
      } else {
        setupAddMode();
      }
    });

    // After a failed save, the next open must be a clean Write form.
    postModal.addEventListener('hidden.bs.modal', function () {
      if (window.FORM_STATE) {
        window.FORM_STATE = null;
        setupAddMode();
      }
    });
  }

  // --- Delete modal: fill in which post is being deleted ---
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return;
      }
      document.getElementById('deleteId').value = button.getAttribute('data-id') || '';
      document.getElementById('deleteTitle').textContent = button.getAttribute('data-title') || '';
    });
  }

  // --- Re-open the modal when a save failed validation,
  //     or when Edit was opened from view.php (?edit=<id>) ---
  if (window.FORM_STATE && window.bootstrap && postModal) {
    var modal = new window.bootstrap.Modal(postModal);
    modal.show();
    updateCounter();
  } else {
    updateCounter();
  }
})();
