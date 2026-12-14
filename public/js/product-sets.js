document.querySelectorAll('form').forEach(form => {
    const categorySelect = form.querySelector('[data-product-category]');
    const editor = form.querySelector('[data-product-set-editor]');

    if (categorySelect && editor) {
        const enabledCheckbox = editor.querySelector('[data-set-enabled]');
        const setFields = editor.querySelector('[data-set-fields]');
        const updateEditorVisibility = () => {
            const setsEnabled = Boolean(enabledCheckbox?.checked);

            editor.hidden = false;
            if (enabledCheckbox) enabledCheckbox.disabled = false;
            if (setFields) {
                setFields.hidden = !setsEnabled;
                setFields.querySelectorAll('input, select, textarea, button').forEach(control => {
                    control.disabled = !setsEnabled;
                });
            }
        };

        enabledCheckbox?.addEventListener('change', updateEditorVisibility);
        categorySelect.addEventListener('change', updateEditorVisibility);
        updateEditorVisibility();
    }

    const setList = editor?.querySelector('[data-set-list]');
    const setTemplate = editor?.querySelector('[data-set-template]');
    const emptyState = editor?.querySelector('[data-set-empty]');

    if (!editor || !setList || !setTemplate) return;

    editor.addEventListener('click', event => {
        const addSetButton = event.target.closest('[data-add-set]');
        if (addSetButton) {
            const setIndex = Number(editor.dataset.nextSetIndex || 0);
            editor.dataset.nextSetIndex = String(setIndex + 1);
            const html = setTemplate.innerHTML.replaceAll('__SET_INDEX__', String(setIndex));
            setList.insertAdjacentHTML('beforeend', html);
            emptyState?.remove();
            return;
        }

        const removeSetButton = event.target.closest('[data-remove-set]');
        if (removeSetButton) {
            removeSetButton.closest('[data-set-option]').remove();
            if (setList.children.length === 0) {
                const enabledCheckbox = editor.querySelector('[data-set-enabled]');
                if (enabledCheckbox) {
                    enabledCheckbox.checked = false;
                    enabledCheckbox.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        }
    });
});
