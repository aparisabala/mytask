<?php

namespace Tests\Feature\Site;

use App\Services\Site\Categories;
use Tests\SiteTestCase;

/** Your own income and cost types: added from the entry form, the income plan or Settings; private to you. */
class CategoriesTest extends SiteTestCase
{
    public function test_new_type_from_the_entry_form(): void
    {
        $this->signIn();
        $this->get(route('site.home'))->assertSee('+ New income type…')->assertSee('+ New cost type…')->assertSee('name="new_cat"', false);

        $this->assertSame('Income added.', $this->act('money.entry.store', ['d' => '2027-01-05', 'cat' => 'income|__new', 'new_cat' => '  Rent   received ', 'amount' => '8000'])[0]);
        $this->assertSame('Rent received', $this->val("SELECT category FROM entries WHERE amount = 8000"), 'saved with the new type');
        $this->assertSame(['Rent received'], Categories::custom('income'));
        $this->get(route('site.money'))->assertSee('value="income|Rent received"', false);

        $this->act('money.entry.store', ['d' => '2027-01-06', 'cat' => 'income|Rent received', 'amount' => '8000']);
        $this->act('money.entry.store', ['d' => '2027-01-07', 'cat' => 'income|__new', 'new_cat' => 'rent RECEIVED', 'amount' => '1']);
        $this->assertSame(['Rent received'], Categories::custom('income'), 'the same name again is not added twice');
        $this->assertSame(3, (int) $this->val("SELECT COUNT(*) FROM entries WHERE category = 'Rent received'"));

        $this->assertSame('Expense added.', $this->act('money.entry.store', ['d' => '2027-01-08', 'cat' => 'expense|__new', 'new_cat' => 'School fees', 'amount' => '500'])[0]);
        $this->assertSame(['School fees'], Categories::custom('expense'));
        $this->assertTrue($this->refused('money.entry.store', ['d' => '2027-01-08', 'cat' => 'expense|__new', 'new_cat' => '', 'amount' => '5']), 'a new type needs a name');
        $this->assertTrue($this->refused('money.entry.store', ['d' => '2027-01-08', 'cat' => 'expense|Made up', 'amount' => '5']), 'unknown types are still refused');
    }

    public function test_types_in_settings_and_the_income_plan(): void
    {
        $this->signIn();
        $this->act('settings.category.store', ['kind' => 'expense', 'name' => 'Pet food']);
        $this->get(route('site.settings'))->assertOk()->assertSee('Income &amp; cost types', false)->assertSee('Pet food')->assertSee('built in');

        $this->act('money.income.store', ['kind' => 'fixed', 'source' => 'Flat', 'category' => '__new', 'new_category' => 'Rent received', 'amount' => '9000', 'from_month' => '2027-01']);
        $this->assertSame('Rent received', $this->val("SELECT category FROM income_plan WHERE source = 'Flat'"));
        $this->assertContains('Rent received', Categories::all('income'), 'a type added in the income plan is in the entry form too');

        $this->act('money.entry.store', ['d' => '2027-01-08', 'cat' => 'expense|Pet food', 'amount' => '300']);
        $this->assertSame('“Pet food” removed. Entries that use it keep it.', $this->act('settings.category.delete', ['kind' => 'expense', 'name' => 'Pet food'])[0]);
        $this->assertNotContains('Pet food', Categories::all('expense'));
        $this->assertSame('Pet food', $this->val('SELECT category FROM entries WHERE amount = 300'));
        $this->assertTrue($this->refused('settings.category.delete', ['kind' => 'expense', 'name' => 'Family']), 'built-in types can’t be removed');

        $this->signIn('other@example.com');
        $this->assertSame([], Categories::custom('income'), 'your types are yours');
        $this->assertTrue($this->refused('money.entry.store', ['d' => '2027-01-08', 'cat' => 'income|Rent received', 'amount' => '5']));
    }
}
