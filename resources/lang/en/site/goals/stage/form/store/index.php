<?php

// Goals → Learn → Learning curve (site.goals.stage.form.store).
return [
    'added' => 'Stage added to the learning curve.',
    'updated' => 'Stage saved.',
    'deleted' => 'Stage removed. Its months and tasks are kept.',
    'errors' => [
        'lang_id' => 'Unknown learning item.',
        'name' => 'Give the stage a name (up to 60 characters).',
        'from_m' => 'Choose the month it starts.',
        'to_m' => 'Choose the month it ends.',
        'goal' => 'Keep the goal to 500 characters.',
        'target' => 'Enter a target of 0 or more.',
        'exam' => 'Keep it to 60 characters.',
        'id' => 'Not found.',
        'past_end' => 'This timeline has :months months. Choose months from 1 to :months.',
        'order' => 'A stage has to end in the same month it starts, or later.',
    ],
];
