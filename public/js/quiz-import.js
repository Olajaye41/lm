'use strict';

let quizImportQuestions = null;
let quizImportVersion = 0;
let quizImportRequest = null;

function resetQuizImport() {
    quizImportVersion++;
    quizImportRequest?.abort();
    quizImportRequest = null;
    quizImportQuestions = null;
    document.getElementById('quiz-import-preview').hidden = true;
    document.getElementById('quiz-import-preview-list').replaceChildren();
    document.getElementById('quiz-import-status').textContent = '';
    document.getElementById('quiz-import-preview-button').disabled = false;
    document.getElementById('quiz-import-file').value = '';
}

document.getElementById('quiz-import-file').addEventListener('change', () => {
    quizImportVersion++;
    quizImportRequest?.abort();
    quizImportQuestions = null;
    document.getElementById('quiz-import-preview').hidden = true;
    document.getElementById('quiz-import-status').textContent = '';
    document.getElementById('quiz-import-preview-button').disabled = false;
});
document.getElementById('modalActivity').addEventListener('hidden.bs.modal', resetQuizImport);
document.getElementById('quiz-import-cancel').addEventListener('click', resetQuizImport);
document.getElementById('quiz-add-question').addEventListener('click', () => addQuizQuestion());
document.getElementById('activity-editor-form').addEventListener('submit', saveActivity);
document.getElementById('activity-modname').addEventListener('change', () => onModtypeChange(true));
document.addEventListener('click', event => {
    if (event.target.closest('[data-open-activity]')) openActivityModal();
    const edit = event.target.closest('[data-edit-activity]');
    if (edit) editActivity(Number(edit.dataset.editActivity));
});
document.getElementById('quiz-questions-list').addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.dataset.quizRemove) removeQuizQuestion(Number(button.dataset.quizRemove));
    if (button.dataset.quizAddOption) addQuizOption(Number(button.dataset.quizAddOption));
    if (button.dataset.quizRemoveOption) removeQuizOption(...button.dataset.quizRemoveOption.split(',').map(Number));
});

document.getElementById('quiz-import-preview-button').addEventListener('click', async function () {
    const file = document.getElementById('quiz-import-file').files[0];
    const status = document.getElementById('quiz-import-status');
    quizImportQuestions = null;
    document.getElementById('quiz-import-preview').hidden = true;
    if (!file || !/\.(csv|json)$/i.test(file.name) || file.size > 1048576) {
        status.textContent = 'Choose a CSV or JSON file up to 1 MB.';
        return;
    }
    const version = ++quizImportVersion;
    const controller = new AbortController();
    quizImportRequest = controller;
    this.disabled = true;
    status.textContent = 'Validating questions…';
    try {
        const bytes = await file.arrayBuffer();
        const content = new TextDecoder('utf-8', {fatal: true}).decode(bytes);
        if (version !== quizImportVersion) return;
        const format = file.name.split('.').pop().toLowerCase();
        const response = await fetch(`/api/admin/quizzes/import-preview?format=${format}`, {
            method: 'POST', signal: controller.signal,
            headers: {'Content-Type': 'text/plain; charset=utf-8', 'X-CSRF-TOKEN': window.CSRF_TOKEN || ''},
            body: content
        });
        if (version !== quizImportVersion) return;
        const data = await response.json();
        if (version !== quizImportVersion) return;
        if (!response.ok) throw new Error(data.error || 'Import validation failed.');
        quizImportQuestions = data.questions;
        const list = document.getElementById('quiz-import-preview-list');
        list.replaceChildren();
        data.questions.forEach((question, index) => {
            const row = document.createElement('div');
            row.className = 'border-bottom py-2 small';
            const title = document.createElement('strong');
            title.textContent = `${index + 1}. ${question.q}`;
            const options = document.createElement('ol');
            question.opts.forEach((option, optionIndex) => {
                const item = document.createElement('li');
                item.textContent = option + (optionIndex === question.a ? ' (correct)' : '');
                options.appendChild(item);
            });
            row.append(title, options);
            list.appendChild(row);
        });
        status.textContent = `${data.count} questions validated. Review the questions and answers below.`;
        document.getElementById('quiz-import-preview').hidden = false;
    } catch (error) {
        if (version === quizImportVersion) status.textContent = error instanceof TypeError
            ? 'Could not read the file or contact the server. Use UTF-8 and try again.' : error.message;
    } finally {
        if (version === quizImportVersion) this.disabled = false;
    }
});

document.getElementById('quiz-import-apply').addEventListener('click', () => {
    if (!quizImportQuestions) return;
    const count = quizImportQuestions.length;
    const existing = document.getElementById('quiz-questions-list').children.length;
    if (existing + count > 500) {
        document.getElementById('quiz-import-status').textContent = 'The combined quiz exceeds 500 questions. Remove questions before adding this import.';
        return;
    }
    quizImportQuestions.forEach(question => addQuizQuestion(question));
    resetQuizImport();
    document.getElementById('quiz-import-status').textContent = `${count} questions added. Save the activity to keep your changes.`;
});
