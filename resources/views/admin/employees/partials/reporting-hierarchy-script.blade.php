(function () {
    const $designation = $('#designation_id');
    const $reporting = $('#reporting_to');
    if (!$designation.length || !$reporting.length) return;

    const $hint = $('#reporting_to_hierarchy_hint');
    const requireWhenEligible = $reporting.data('require-when-eligible') === 1 || $reporting.data('require-when-eligible') === '1';

    const allReportingOptions = $reporting.find('option').filter(function () {
        return $(this).attr('value') !== '';
    }).map(function () {
        const $opt = $(this);
        const rawLevel = $opt.attr('data-level');
        return {
            value: String($opt.attr('value')),
            text: $opt.text().trim(),
            level: (rawLevel !== undefined && rawLevel !== '' && !isNaN(Number(rawLevel))) ? parseInt(rawLevel, 10) : null,
            topAuthority: $opt.attr('data-top-authority') === '1',
            disabled: $opt.prop('disabled')
        };
    }).get();

    function resolveSelectedDesignationLevel() {
        const val = String($designation.val() || '');
        if (!val) return null;

        const $selectedOpt = $designation.find('option:selected');
        let rawLevel = $selectedOpt.attr('data-level');
        if ((rawLevel === undefined || rawLevel === '') && val === 'new') {
            rawLevel = $('#new_designation_level').val();
        }
        if (rawLevel === undefined || rawLevel === '' || isNaN(Number(rawLevel))) {
            return null;
        }
        return parseInt(rawLevel, 10);
    }

    function syncReportingToByDesignation() {
        const selectedLevel = resolveSelectedDesignationLevel();
        const previousVal = String($reporting.val() || '');
        let preserved = false;
        let eligibleCount = 0;

        $reporting.empty();
        $reporting.append($('<option>', { value: '', text: 'Select' }));

        allReportingOptions.forEach(function (opt) {
            if (opt.disabled) return;

            const isEligible = selectedLevel === null
                ? true
                : ((opt.level !== null && opt.level >= selectedLevel) || (opt.level === null && opt.topAuthority));

            if (!isEligible) return;

            eligibleCount++;
            const isSelected = previousVal !== '' && opt.value === previousVal;
            if (isSelected) preserved = true;

            const $newOpt = $('<option>', {
                value: opt.value,
                text: opt.text,
                selected: isSelected
            });
            if (opt.level !== null) $newOpt.attr('data-level', opt.level);
            $newOpt.attr('data-top-authority', opt.topAuthority ? '1' : '0');
            $reporting.append($newOpt);
        });

        if (!preserved) {
            $reporting.val('');
        }

        if (requireWhenEligible) {
            $reporting.prop('required', eligibleCount > 0);
        }

        if ($hint.length) {
            if (selectedLevel === null) {
                $hint.text('Showing all active employees with their designation and level. Select a designation to filter out lower levels.');
            } else if (eligibleCount === 0) {
                $hint.text('No employee at Level ' + selectedLevel + ' or above is currently available.');
            } else if (previousVal && !preserved) {
                $hint.text('Previous lower-level selection was discarded. Showing ' + eligibleCount + ' employee(s) at Level ' + selectedLevel + ' or higher.');
            } else {
                $hint.text('Showing ' + eligibleCount + ' employee(s) at Level ' + selectedLevel + ' or higher (lower levels excluded).');
            }
        }
    }

    window.syncReportingToByDesignation = syncReportingToByDesignation;
    $designation.on('change', syncReportingToByDesignation);
    syncReportingToByDesignation();
})();
