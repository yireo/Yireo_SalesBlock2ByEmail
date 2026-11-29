import {Page} from '@playwright/test';
import {
    test,
    expect,
    configure,
    loginAsAdmin,
    adminPath,
    deleteTestRules,
    findRule,
    uniqueRuleLabel,
} from './lib/salesblock-by-email';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

async function fillRuleForm(page: Page, label: string, pattern: string) {
    await loginAsAdmin(page);
    await page.goto('/' + adminPath() + '/salesblock/rule/form/');

    await page.locator('input[name="label"]').fill(label);
    await page.getByRole('button', {name: 'Add new condition'}).click();

    const matcher = page.locator('select.salesblock-rule-condition').first();
    await expect(matcher.locator('option[value="email"]')).toHaveText('Match an email address');
    await matcher.selectOption('email');
    await page.locator('input.salesblock-rule-condition').first().fill(pattern);
    await page.getByRole('button', {name: 'Save', exact: true}).click();
}

test.describe('SalesBlock by email (Admin)', function () {
    test.beforeEach(async function ({page}) {
        await configure(page, null);
    });

    test.afterEach(async function ({page}) {
        await deleteTestRules(page);
    });

    test('creates an email rule with the rule form', async function ({page}) {
        const label = uniqueRuleLabel('form');
        await fillRuleForm(page, label, '@blocked.example.com');

        await expect(page.locator('.message-success').first()).toContainText('Rule has been saved');
        const rule = await findRule(page, label);
        expect(rule, `Rule "${label}" exists`).toBeTruthy();
        expect(rule!.conditions).toBe('Email address = @blocked.example.com<br/>');
    });

    test('rejects an email pattern that matches every address', async function ({page}) {
        const label = uniqueRuleLabel('invalid');
        await fillRuleForm(page, label, '*@*');

        await expect(page.locator('.message-error').first())
            .toContainText('Email pattern "*@*" would match every email address');
        expect(await findRule(page, label), 'Rule was saved').toBeUndefined();
    });
});
