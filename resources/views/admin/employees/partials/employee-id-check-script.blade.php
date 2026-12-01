(function () {
    const input = document.getElementById('employee_id_input');
    const errorEl = document.getElementById('employee-id-error');
    if (!input || !errorEl || input.dataset.employeeIdCheckReady) return;
    input.dataset.employeeIdCheckReady = '1';

    let generation = 0;
    let pending = null;
    const employeeUserEl = document.getElementById('employee_id_val');

    function clearServerErrors() {
        document.querySelectorAll('[data-validation-field="employee_id"]').forEach(el => el.remove());
        document.querySelectorAll('[data-validation-summary]').forEach(summary => {
            if (!summary.querySelector('[data-validation-field]')) summary.hidden = true;
        });
    }

    function clearFeedback() {
        input.classList.remove('is-invalid');
        errorEl.textContent = '';
        errorEl.classList.add('d-none');
        errorEl.classList.remove('d-block');
    }

    input.addEventListener('input', function () {
        generation++;
        if (pending) pending.abort();
        pending = null;
        clearFeedback();
        clearServerErrors();
    });

    async function checkEmployeeId() {
        if (input.readOnly) return true;
        const val = input.value.trim();
        if (!val) {
            clearFeedback();
            return true;
        }

        generation++;
        if (pending) pending.abort();
        const requestGeneration = generation;
        const controller = new AbortController();
        pending = controller;

        try {
            const response = await fetch('{{ route("employees.check-employee-id") }}', {
                method: 'POST',
                signal: controller.signal,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    employee_id: val,
                    user_id: employeeUserEl ? employeeUserEl.value : null
                })
            });
            const data = await response.json();
            if (requestGeneration !== generation || input.value.trim() !== val) return true;
            if (response.ok && data.exists === true) {
                input.classList.add('is-invalid');
                errorEl.textContent = `The Employee ID "${val}" is already in use. Please enter a unique Employee ID.`;
                errorEl.classList.remove('d-none');
                errorEl.classList.add('d-block');
                return false;
            }
            clearFeedback();
            clearServerErrors();
            return true;
        } catch (_) {
            return true;
        } finally {
            if (pending === controller) pending = null;
        }
    }

    input.addEventListener('blur', checkEmployeeId);
    window.checkUniqueEmployeeId = checkEmployeeId;
})();
