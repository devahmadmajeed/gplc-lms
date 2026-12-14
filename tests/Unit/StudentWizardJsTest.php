<?php

test('student wizard imports helpers used when leaving the semester funds step', function () {
    $source = file_get_contents(dirname(__DIR__, 2).'/resources/js/alpine/register-heavy.js');

    expect($source)->toContain('formatPakistanCnic');
    expect($source)->toContain('plcRollSummary');
    expect($source)->toMatch('/import\s*\{[^}]*formatPakistanCnic/s');
    expect($source)->toMatch('/import\s*\{[^}]*plcRollSummary/s');
    expect($source)->toContain('validateFundStep()');
    expect($source)->toContain('saveCurrentStep()');
});
