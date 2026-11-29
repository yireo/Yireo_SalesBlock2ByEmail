import {
    test,
    expect,
    configure,
    createEmailRule,
    deleteTestRules,
    uniqueDomain,
    placeGuestOrder,
    expectOrderBlocked,
    expectOrderPlaced,
    registerAndLoginCustomer,
    addProductToCart,
    expectAddToCartBlocked,
    expectAddedToCart,
    HYVA_THEME,
} from './salesblock-by-email';

/**
 * Shared test cases for Luma and Hyva, so both themes are covered with the very same assertions
 */
export function defineSalesBlockByEmailTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configure(page, theme);
    });

    test.afterEach(async function ({page}) {
        await configure(page, theme);
        await deleteTestRules(page);
    });

    test('blocks a guest order with an email address matching a domain rule', async function ({page}) {
        const domain = uniqueDomain('blocked');
        await createEmailRule(page, '@' + domain);

        await expectOrderBlocked(await placeGuestOrder(page, 'Guest+Shop@' + domain.toUpperCase()), '@' + domain);
    });

    test('allows a guest order with an email address of another domain', async function ({page}) {
        await createEmailRule(page, '@' + uniqueDomain('blocked'));

        await expectOrderPlaced(await placeGuestOrder(page, 'guest@' + uniqueDomain('allowed')));
    });

    test('allows a guest order with a lookalike domain', async function ({page}) {
        const domain = uniqueDomain('blocked');
        await createEmailRule(page, '@' + domain);

        await expectOrderPlaced(await placeGuestOrder(page, 'guest@my' + domain));
    });

    test('allows a guest order with a blocked email when SalesBlock is disabled', async function ({page}) {
        const domain = uniqueDomain('blocked');
        await createEmailRule(page, '@' + domain);
        await configure(page, theme, {'salesblock/settings/enabled': 0});

        await expectOrderPlaced(await placeGuestOrder(page, 'guest@' + domain));
    });

    test('blocks adding a product to the cart for a customer matching an email rule', async function ({page}) {
        const email = 'customer@' + uniqueDomain('blocked');
        await createEmailRule(page, email);
        await registerAndLoginCustomer(page, email);

        await addProductToCart(page);
        await expectAddToCartBlocked(page, email);
    });

    test('allows adding a product to the cart for a customer when the rule is disabled', async function ({page}) {
        const domain = uniqueDomain('blocked');
        await createEmailRule(page, '*@' + domain, false);
        await registerAndLoginCustomer(page, 'customer@' + domain);

        await addProductToCart(page);
        await expectAddedToCart(page);
    });

    test('renders the page in the configured theme', async function ({page}) {
        await page.goto('/');

        const usesHyva = await page.evaluate(() => typeof (window as any).hyva === 'object');
        expect(usesHyva, 'Hyva is loaded').toBe(theme === HYVA_THEME);
    });
}
