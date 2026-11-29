import {test, expect, APIResponse, Page} from '@playwright/test';

export {test, expect};

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const SKU = 'salesblock2byemail-product';
export const RULE_LABEL_PREFIX = 'SalesBlock2ByEmail Playwright';
export const CUSTOMER_PASSWORD = 'P@ssw0rd1234x';

export const ADMIN_USER = {
    username: 'salesblock2byemail_admin',
    password: process.env.SALESBLOCK2BYEMAIL_ADMIN_PASSWORD || 'P@ssw0rd1234x',
    email: 'salesblock2byemail_admin@example.com',
    firstname: 'SalesBlock',
    lastname: 'ByEmail',
    resources: [
        'Magento_Backend::admin',
        'Magento_Sales::sales',
        'Yireo_SalesBlock2::rules',
    ],
};

const address = {
    firstname: 'John',
    lastname: 'Doe',
    street: ['Main Street 1'],
    city: 'Amsterdam',
    postcode: '1000AA',
    country_id: 'NL',
    telephone: '0123456789',
};

export const adminPath = (): string =>
    (process.env.ADMIN_PATH ?? process.env.MAGENTO_BACKEND_FRONTNAME ?? '').trim().replace(/^\/+|\/+$/g, '') || 'admin';

/**
 * A domain that is unique for a single test, so that rules of other tests never match
 */
export function uniqueDomain(name: string): string {
    return `${name}-${Date.now()}-${Math.floor(Math.random() * 100000)}.example.com`;
}

export function uniqueRuleLabel(name: string): string {
    return `${RULE_LABEL_PREFIX} ${name} ${Date.now()}`;
}

export async function configure(page: Page, theme: string | null, config: Record<string, string | number> = {}) {
    const payload: Record<string, any> = {
        product: {sku: SKU, name: 'SalesBlock2ByEmail Product', price: 10, tax_class_id: 0},
        adminUser: ADMIN_USER,
        config: {
            'admin/security/use_form_key': 0,
            'carriers/flatrate/active': 1,
            'payment/checkmo/active': 1,
            'salesblock/settings/enabled': 1,
            'salesblock/settings/use_custom_page': 0,
            'salesblock/settings/destroy_cart': 0,
            ...config,
        },
    };
    if (theme) {
        payload.theme = theme;
    }

    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + process.env.TEST_TOKEN, {
        form: {config: JSON.stringify(payload)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    expect(data.error, 'Configure error').toBeFalsy();
    expect(data.result?.product?.errors ?? [], 'Product could not be created').toEqual([]);
    expect(data.result?.adminUser?.[0]?.errors ?? [], 'Admin user could not be created').toEqual([]);

    const themeErrors: string[] = data.result?.theme?.errors ?? [];
    test.skip(themeErrors.some(error => error.includes('not found')), `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function loginAsAdmin(page: Page) {
    await page.goto('/' + adminPath() + '/');

    const usernameField = page.locator('#username');
    if (await usernameField.count() === 0) {
        return;
    }

    await usernameField.fill(ADMIN_USER.username);
    await page.locator('#login').fill(ADMIN_USER.password);
    await page.locator('.action-login').click();
    await expect(page.locator('#username'), 'Admin login failed').toHaveCount(0);
}

async function formKey(page: Page): Promise<string> {
    const key = await page.evaluate(() => (window as any).FORM_KEY as string | undefined);
    expect(key, 'Admin form key').toBeTruthy();

    return key!;
}

export type Rule = {
    rule_id: string;
    label: string;
    conditions: string;
    status: string;
};

/**
 * Fetch all SalesBlock rules from the admin grid data source
 */
export async function getRules(page: Page): Promise<Rule[]> {
    const response = await page.request.get('/' + adminPath() + '/mui/index/render/', {
        params: {
            namespace: 'salesblock_rule_grid',
            'paging[pageSize]': '500',
            'paging[current]': '1',
            isAjax: 'true',
        },
        headers: {'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json'},
    });
    const body = await response.text();
    expect(response.ok(), `Rule grid failed: ${body.slice(0, 500)}`).toBeTruthy();

    return JSON.parse(body).items ?? [];
}

export async function findRule(page: Page, label: string): Promise<Rule | undefined> {
    return (await getRules(page)).find(item => item.label === label);
}

/**
 * Create an email rule by posting the rule form with a logged-in admin
 */
export async function createEmailRule(page: Page, pattern: string, enabled: boolean = true): Promise<Rule> {
    const label = uniqueRuleLabel('rule');
    await loginAsAdmin(page);
    const response = await page.request.post('/' + adminPath() + '/salesblock/rule/save/', {
        form: {
            form_key: await formKey(page),
            label,
            status: enabled ? '1' : '0',
            conditions: JSON.stringify([{name: 'email', value: pattern}]),
            frontend_label: '',
            frontend_text: '',
        },
    });
    expect(response.ok(), 'Saving the rule').toBeTruthy();

    const rule = await findRule(page, label);
    expect(rule, `Rule "${label}" exists`).toBeTruthy();

    return rule!;
}

/**
 * Delete all rules created by these tests, including leftovers of earlier aborted runs
 */
export async function deleteTestRules(page: Page) {
    await loginAsAdmin(page);
    const key = await formKey(page);
    for (const rule of await getRules(page)) {
        if (!rule.label.startsWith(RULE_LABEL_PREFIX)) {
            continue;
        }

        const response = await page.request.post(`/${adminPath()}/salesblock/rule/delete/id/${rule.rule_id}/`, {
            form: {form_key: key},
        });
        expect(response.ok(), `Deleting rule ${rule.rule_id}`).toBeTruthy();
    }
}

async function rest(page: Page, path: string, data?: Record<string, any>): Promise<APIResponse> {
    return page.request.post('/rest/default/V1/' + path, {data: data ?? {}});
}

async function restJson(page: Page, path: string, data?: Record<string, any>) {
    const response = await rest(page, path, data);
    const body = await response.text();
    expect(response.ok(), `REST ${path} failed: ${body.slice(0, 500)}`).toBeTruthy();

    return JSON.parse(body);
}

/**
 * Place a guest order through the guest REST API and return the response of the final request
 */
export async function placeGuestOrder(page: Page, email: string): Promise<APIResponse> {
    const cartId = await restJson(page, 'guest-carts');
    await restJson(page, `guest-carts/${cartId}/items`, {
        cartItem: {sku: SKU, qty: 1, quote_id: cartId},
    });
    await restJson(page, `guest-carts/${cartId}/shipping-information`, {
        addressInformation: {
            shipping_address: {...address, email},
            billing_address: {...address, email},
            shipping_carrier_code: 'flatrate',
            shipping_method_code: 'flatrate',
        },
    });

    return rest(page, `guest-carts/${cartId}/payment-information`, {
        email,
        paymentMethod: {method: 'checkmo'},
        billingAddress: {...address, email},
    });
}

export async function expectOrderBlocked(response: APIResponse, pattern: string) {
    const body = await response.text();
    expect(response.ok(), `Order was placed: ${body.slice(0, 500)}`).toBeFalsy();
    expect(JSON.parse(body).message).toBe('Matched email with ' + pattern);
}

export async function expectOrderPlaced(response: APIResponse) {
    const body = await response.text();
    expect(response.ok(), `Order was not placed: ${body.slice(0, 500)}`).toBeTruthy();
    expect(Number(JSON.parse(body)), 'Order ID').toBeGreaterThan(0);
}

/**
 * Register a customer through the REST API and log in through the storefront form of Luma or Hyva
 */
export async function registerAndLoginCustomer(page: Page, email: string) {
    await restJson(page, 'customers', {
        customer: {email, firstname: 'John', lastname: 'Doe', website_id: 1, store_id: 1},
        password: CUSTOMER_PASSWORD,
    });

    await page.goto('/customer/account/login/');
    await page.locator('input[name="login[username]"]').fill(email);
    const password = page.locator('input[name="login[password]"]');
    await password.fill(CUSTOMER_PASSWORD);
    await Promise.all([
        page.waitForURL(url => !url.pathname.includes('/customer/account/login'), {timeout: 30000}),
        password.press('Enter'),
    ]);
}

export async function cartItemCount(page: Page): Promise<number> {
    const response = await page.request.get('/customer/section/load/', {
        params: {sections: 'cart', force_new_section_timestamp: 'true', _: String(Date.now())},
        headers: {'X-Requested-With': 'XMLHttpRequest'},
    });
    const body = await response.text();
    expect(response.ok(), `Cart section failed: ${body.slice(0, 500)}`).toBeTruthy();

    return Number(JSON.parse(body).cart?.summary_count ?? 0);
}

/**
 * Open the product page and click the regular add-to-cart button of Luma or Hyva
 */
export async function addProductToCart(page: Page) {
    await page.goto('/' + SKU + '.html?salesblock2byemail=' + Date.now());
    const button = page.locator('#product-addtocart-button');
    await expect(button, 'Add to cart button').toBeVisible();
    await expect(button).toBeEnabled();

    await Promise.all([
        page.waitForResponse(response => response.url().includes('/checkout/cart/add'), {timeout: 30000}),
        button.click(),
    ]);
    await page.waitForLoadState('domcontentloaded');
}

export async function expectAddToCartBlocked(page: Page, pattern: string) {
    await expect(page.getByText('Matched email with ' + pattern).first(), 'SalesBlock message').toBeVisible({timeout: 15000});
    expect(await cartItemCount(page), 'Items in cart').toBe(0);
}

export async function expectAddedToCart(page: Page) {
    await expect.poll(() => cartItemCount(page), {message: 'Items in cart', timeout: 15000}).toBeGreaterThan(0);
    await expect(page.getByText('Matched email with')).toHaveCount(0);
}
