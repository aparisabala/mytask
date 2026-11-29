<?php

// Settings → Income & cost types (site.settings.category.form.store).
return [
    'added' => '“:name” is now in your :kind types.',
    'removed' => '“:name” removed. Entries that use it keep it.',
    'errors' => [
        'kind' => 'Choose income or cost.',
        'name' => 'Give the new type a name (up to 60 characters).',
        'bar' => 'A type name can’t contain “|”.',
        'not_own' => 'Only types you added yourself can be removed.',
    ],
];
