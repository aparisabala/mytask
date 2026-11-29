<?php

// Debts → records (site.debts.record.form.store).
return [
    'payment_added' => 'Payment recorded.',
    'charge_added' => 'Added to the loan balance.',
    'deleted' => 'Record deleted.',
    'already_deleted' => 'Already deleted.',
    'sheet_saved' => '{1} :count record saved.|[2,*] :count records saved.',
    'what' => [
        'payment' => 'the payment',
        'interest' => 'the interest',
        'added' => 'the amount added',
    ],
    'errors' => [
        'loan_id' => 'Unknown loan.',
        'kind' => 'Choose a payment or an addition.',
        'd' => 'Enter a valid date.',
        'amount' => 'Enter an amount of at least 0.01.',
        'interest' => 'Enter the interest part as a number of 0 or more.',
        'interest_over' => 'The interest part cannot be more than the payment.',
        'note' => 'Keep the note to 200 characters.',
        'account_id' => 'Choose one of your accounts.',
        'id' => 'That record was not found. Reload the page and try again.',
        'row_number' => ':lender: :what must be a number of 0 or more.',
        'row_before' => ':lender: this debt starts on :date, after the date you chose.',
        'row_interest' => ':lender: the interest part cannot be more than the payment.',
        'row_no_payment' => ':lender: enter the payment as well as its interest part.',
        'nothing' => 'Nothing to save. Enter at least one amount.',
        'auto' => 'Unpaid interest is added automatically. To remove it, record the interest payment for that month, or untick “Unpaid interest is added” on the loan.',
    ],
];
