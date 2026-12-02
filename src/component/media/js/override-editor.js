/**
 * "Generate from content" button for the manual Markdown field of the article editor.
 * It asks the component for the automatic conversion and drops it in the field, to be
 * corrected by hand.
 */
(function () {
  'use strict';

  var field = document.getElementById('jform_aifriendly_override_md');
  if (!field || !field.form) return;

  var idInput = document.getElementById('jform_id');
  var id = idInput ? idInput.value : '';
  // A new article has nothing to convert yet.
  if (!id || id === '0') return;

  var langInput = document.getElementById('jform_language');
  var language = langInput && langInput.value ? langInput.value : '*';
  // The form token is a hidden input named by 32 hex digits. Other hidden inputs can
  // have the value "1" too (the editor's limited options), so the name decides.
  var token = '';
  field.form.querySelectorAll('input[type="hidden"][value="1"]').forEach(function (input) {
    if (!token && /^[a-f0-9]{32}$/.test(input.name)) token = input.name;
  });
  var T = function (key) { return Joomla.Text._(key, key); };

  var status = document.createElement('div');
  status.className = 'form-text';
  status.setAttribute('role', 'status');

  var button = document.createElement('button');
  button.type = 'button';
  button.className = 'btn btn-secondary mt-2';
  button.textContent = T('PLG_CONTENT_AIFRIENDLY_OVERRIDE_GENERATE');

  button.addEventListener('click', function () {
    if (field.value.trim() !== '' && !window.confirm(T('PLG_CONTENT_AIFRIENDLY_OVERRIDE_GENERATE_CONFIRM'))) return;

    var data = new FormData();
    data.append('key', 'joomla:article:' + id + ':' + language);
    if (token) data.append(token, '1');

    button.disabled = true;
    status.textContent = '';
    fetch('index.php?option=com_aifriendly&format=json&task=api.contentMarkdown', { method: 'POST', credentials: 'same-origin', body: data })
      .then(function (response) { return response.json(); })
      .then(function (json) {
        if (!json || json.success === false || !json.data) throw new Error((json && json.message) || '');
        field.value = json.data.markdown || '';
        field.dispatchEvent(new Event('change', { bubbles: true }));
      })
      .catch(function (error) {
        status.textContent = T('PLG_CONTENT_AIFRIENDLY_OVERRIDE_GENERATE_ERROR') + (error.message ? ' ' + error.message : '');
      })
      .then(function () { button.disabled = false; });
  });

  field.insertAdjacentElement('afterend', status);
  field.insertAdjacentElement('afterend', button);
})();
