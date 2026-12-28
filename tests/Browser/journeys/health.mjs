import AxeBuilder from '@axe-core/playwright';
import { expect } from '@playwright/test';

/** Translation keys that nobody translated, as somebody reads them. */
export const keysIn = (text) => text.match(/\b(?:yiggle_hive|sulu(?:_[a-z]+)?)\.[\w.]+/g) ?? [];

/**
 * Watches a page for what no visitor may meet: an error in a script or an answer, a text without a translation, something wider than the screen, and
 * what somebody with a screen reader or a keyboard cannot use. `expected` are addresses that may answer with an error.
 */
export function watch(page, { expected = [], onlyBroken = false } = {}) {
  const problems = [];
  page.on('pageerror', (error) => problems.push(`script: ${error.message}`));
  page.on('console', (message) => {
    if (!onlyBroken && message.type() === 'error' && !/Failed to load resource/.test(message.text())) {
      problems.push(`console: ${message.text().slice(0, 300)}`);
    }
  });
  page.on('response', (response) => {
    if (response.status() >= 500 || response.status() >= 400 && !expected.some((address) => response.url().includes(address))) {
      problems.push(`answer: ${response.status()} ${response.request().method()} ${response.url()}`);
    }
  });

  return {
    /** No script stopped and no answer was an error page; for when anything may be on the screen. */
    isWhole(state) {
      expect.soft(problems.splice(0), state).toEqual([]);
    },

    /** `selector` is what Hive draws; the layout around it is the site's. */
    async isWell(state, selector = 'main', assert = expect) {
      await expect(page.locator(selector).first(), state).toBeVisible();
      const text = await page.locator(selector).first().innerText();
      const keys = keysIn(text);
      assert(keys, `Texts without a translation: ${state}`).toEqual([]);
      const wider = await page.evaluate(() => {
        const width = document.documentElement.clientWidth;

        return document.documentElement.scrollWidth <= width + 1 ? [] : [...document.querySelectorAll('body *')].filter((one) => one.getBoundingClientRect().right > width + 1).slice(0, 5).map((one) => `${one.tagName}.${String(one.className).slice(0, 60)}`);
      });
      assert(wider, `Wider than the screen: ${state}`).toEqual([]);
      const { violations } = await new AxeBuilder({ page }).include(selector).exclude('[aria-label^="su-"]').exclude('.ck').withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
      assert(violations.filter(({ impact }) => ['serious', 'critical'].includes(impact)).map(({ id, help, nodes }) => `${id}: ${help} (${nodes.map(({ target }) => target.join(' ')).join(', ')})`), `axe: ${state}`).toEqual([]);
      assert(problems.splice(0), state).toEqual([]);
    },
  };
}
