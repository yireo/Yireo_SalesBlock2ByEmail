import {test, LUMA_THEME} from './lib/salesblock-by-email';
import {defineSalesBlockByEmailTests} from './lib/salesblock-by-email-tests';

test.use({trace: 'off', video: 'off', screenshot: 'off'});

test.describe('SalesBlock by email (Luma)', function () {
    defineSalesBlockByEmailTests(LUMA_THEME);
});
