import AxeBuilder from '@axe-core/playwright';
import { test, expect, type Page } from '@playwright/test';
import { mkdirSync } from 'node:fs';
import { resolve } from 'node:path';
import { DEMO_EMAIL, DEMO_PASSWORD, ensureDemoUser } from './helpers';

/**
 * AuthKit 2.13.0 sign-in page (config/packages/nowo_auth_kit.yaml: login.alternatives collapsed, login.last_method on
 * with App\Security\DemoLastMethodConsent): the form and "Forgot password?" stay in view, every other method is inside
 * one native <details>, operable by keyboard and axe-clean in light and dark; the last method (cookie with the method
 * key only, written and read only with consent; expired once consent is withdrawn) comes first as a secondary button
 * and "Use another method" forgets it. 2.15.2: one button anatomy (icon slot + centred one-line label) at 390px, and
 * "Forgot your password?" right after the password field.
 *
 * LOGIN_METHODS_SHOTS=<dir> also writes the light / dark screenshots of the page (LOGIN_METHODS_LAYOUT names them,
 * default collapsed).
 */
const COOKIE = 'nowo_auth_kit_last_method';
const shots = process.env.LOGIN_METHODS_SHOTS ? resolve(process.env.LOGIN_METHODS_SHOTS) : null;
const layout = process.env.LOGIN_METHODS_LAYOUT ?? 'collapsed';

type Theme = 'light' | 'dark';

async function setTheme(page: Page, theme: Theme): Promise<void> {
  await page.evaluate((t) => {
    document.documentElement.setAttribute('data-theme', t);
    document.documentElement.setAttribute('data-bs-theme', t);
  }, theme);
}

async function axe(page: Page): Promise<string[]> {
  const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).exclude('.sf-toolbar').analyze();
  return result.violations
    .filter((v) => v.impact === 'serious' || v.impact === 'critical')
    .map((v) => `${v.id}: ${v.nodes.map((n) => n.target.join(' ')).join(', ')}`);
}

async function lastMethodCookie(page: Page) {
  return (await page.context().cookies()).find((c) => c.name === COOKIE);
}

async function setCookie(page: Page, name: string, value: string): Promise<void> {
  const url = new URL(page.url() === 'about:blank' ? (test.info().project.use.baseURL as string) : page.url());
  await page.context().addCookies([{ name, value, domain: url.hostname, path: '/' }]);
}

async function signInWithPassword(page: Page): Promise<void> {
  await page.goto('/en/login');
  await page.locator('input[name="login_form[_username]"]').fill(DEMO_EMAIL);
  await page.locator('input[name="login_form[_password]"]').fill(DEMO_PASSWORD);
  await page.locator('[data-testid="auth-kit-login"] form button[type="submit"]').first().click();
  await expect(page).toHaveURL(/\/en\/home$/);
}

test.beforeAll(async ({ browser }) => {
  const page = await browser.newPage();
  await ensureDemoUser(page);
  expect((await page.request.post('/_demo/seed-providers')).ok()).toBeTruthy();
  await page.close();
});

test.describe('AuthKit 2.13 sign-in methods', () => {
  test.skip(layout !== 'collapsed', 'Behaviour tests run with the demo config (collapsed).');

  test('the form and Forgot password stay in view, the other methods are in one closed disclosure', async ({ page }) => {
    await page.goto('/en/login');
    const login = page.locator('[data-testid="auth-kit-login"]');
    await expect(login.locator('input[name="login_form[_username]"]')).toBeVisible();
    await expect(login.locator('input[name="login_form[_password]"]')).toBeVisible();
    await expect(login.getByRole('link', { name: /forgot/i })).toBeVisible();

    const details = page.locator('details[data-testid="auth-kit-login-alternatives"]');
    await expect(details).toHaveCount(1);
    await expect(details).not.toHaveAttribute('open', /.*/);
    await expect(details.locator('summary')).toHaveText('More ways to sign in');
    for (const provider of ['google', 'microsoft', 'github', 'gitlab', 'linkedin', 'slack', 'acme']) {
      await expect(details.locator(`[data-nowo-auth-kit-provider="${provider}"]`)).toHaveCount(1);
      await expect(details.locator(`[data-nowo-auth-kit-provider="${provider}"]`)).toBeHidden();
    }
    await expect(details.getByRole('link', { name: /magic link|e-mail/i })).toBeHidden();
    // Only the disclosure holds them: nothing else is rendered twice.
    await expect(page.locator('[data-nowo-auth-kit-provider="github"]')).toHaveCount(1);
  });

  test('keyboard: Tab reaches the summary, the focus ring shows, Enter / Space toggle it', async ({ page }) => {
    await page.goto('/en/login');
    const summary = page.locator('details[data-testid="auth-kit-login-alternatives"] > summary');
    await page.locator('input[name="login_form[_username]"]').focus();
    let reached = false;
    for (let i = 0; i < 15 && !reached; i++) {
      await page.keyboard.press('Tab');
      reached = await summary.evaluate((el) => el === document.activeElement);
    }
    expect(reached, 'the summary is in the tab order after the form').toBe(true);
    const outline = await summary.evaluate((el) => getComputedStyle(el).outlineStyle);
    expect(outline).not.toBe('none');

    await page.keyboard.press('Enter');
    await expect(page.locator('details[data-testid="auth-kit-login-alternatives"]')).toHaveAttribute('open', '');
    await expect(page.locator('[data-nowo-auth-kit-provider="gitlab"]')).toBeVisible();
    await page.keyboard.press('Tab');
    await expect(page.locator('details[data-testid="auth-kit-login-alternatives"] :focus')).toHaveCount(1);
    await summary.focus();
    await page.keyboard.press('Space');
    await expect(page.locator('details[data-testid="auth-kit-login-alternatives"]')).not.toHaveAttribute('open', /.*/);
  });

  test('axe is clean, closed and open, light and dark', async ({ page }) => {
    await page.goto('/en/login');
    for (const theme of ['light', 'dark'] as Theme[]) {
      await setTheme(page, theme);
      expect(await axe(page), `${theme} closed`).toEqual([]);
      await page.locator('details[data-testid="auth-kit-login-alternatives"] > summary').click();
      expect(await axe(page), `${theme} open`).toEqual([]);
      await page.locator('details[data-testid="auth-kit-login-alternatives"] > summary').click();
    }
  });

  test('every built-in mark renders without a tile in the dark theme', async ({ page }) => {
    await page.goto('/en/login');
    await page.locator('details[data-testid="auth-kit-login-alternatives"] > summary').click();
    await setTheme(page, 'dark');
    for (const provider of ['google', 'microsoft', 'github', 'gitlab', 'linkedin', 'slack']) {
      const visible = page.locator(`[data-nowo-auth-kit-provider="${provider}"] img:visible`);
      await expect(visible, provider).toHaveCount(1);
      expect(await visible.evaluate((img) => (img as HTMLImageElement).naturalWidth), `${provider} loaded`).toBeGreaterThan(0);
      expect(await visible.evaluate((img) => getComputedStyle(img).backgroundColor), `${provider} has no tile`).toMatch(/rgba\(0, 0, 0, 0\)|transparent/);
    }
    await expect(page.locator('[data-nowo-auth-kit-provider="github"] img:visible')).toHaveAttribute('src', /github-white\.svg$/);
    await expect(page.locator('[data-nowo-auth-kit-provider="linkedin"] img:visible')).toHaveAttribute('src', /linkedin-white\.png$/);
    await setTheme(page, 'light');
    await expect(page.locator('[data-nowo-auth-kit-provider="github"] img:visible')).toHaveAttribute('src', /github\.svg$/);
  });

  test('2.15.2 layout: one button anatomy, one-line labels at 390px, Forgot password next to the password', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    for (const locale of ['en', 'es']) {
      await page.goto(`/${locale}/login`);
      await page.locator('details[data-testid="auth-kit-login-alternatives"] > summary').click();
      // Wait until the disclosure has finished expanding (::details-content transition) before measuring.
      await expect(page.locator('details[data-testid="auth-kit-login-alternatives"] [data-nowo-auth-kit-provider="gitlab"]')).toBeVisible();
      await expect.poll(() => page.locator('details[data-testid="auth-kit-login-alternatives"]').evaluate((d) => d.getAnimations({ subtree: true }).length)).toBe(0);
      for (const theme of ['light', 'dark'] as Theme[]) {
        await setTheme(page, theme);
        const buttons = page.locator('.nowo-auth-kit-providers__button:visible');
        expect(await buttons.count(), locale).toBeGreaterThan(5);
        const rows = await buttons.evaluateAll((els) => els.map((btn) => {
          const label = btn.querySelector('.nowo-auth-kit-providers__label') as HTMLElement;
          const b = btn.getBoundingClientRect();
          const l = label.getBoundingClientRect();
          const icons = [...btn.querySelectorAll('.nowo-auth-kit-providers__mark')].filter((i) => getComputedStyle(i).display !== 'none');
          const iconCentre = icons.length ? Math.round(icons[0].getBoundingClientRect().left + icons[0].getBoundingClientRect().width / 2 - b.left) : null;
          return {
            text: label.textContent?.trim(),
            height: Math.round(b.height),
            truncated: label.scrollWidth > label.clientWidth,
            oneLine: Math.round(l.height) <= Math.ceil(parseFloat(getComputedStyle(label).lineHeight) || 20) + 1,
            centred: Math.abs((l.left + l.width / 2) - (b.left + b.width / 2)) <= 1,
            iconCentre,
          };
        }));
        for (const row of rows) {
          expect(row.height, `${locale} ${theme} ${row.text}`).toBeGreaterThanOrEqual(44);
          expect(row.truncated, `${locale} ${theme} ${row.text}`).toBe(false);
          expect(row.oneLine, `${locale} ${theme} ${row.text}`).toBe(true);
          expect(row.centred, `${locale} ${theme} ${row.text}`).toBe(true);
        }
        // Every icon sits in the same leading slot.
        expect(new Set(rows.map((r) => r.iconCentre).filter((c) => c !== null)).size, `${locale} ${theme}`).toBe(1);
      }
    }
    await page.goto('/en/login');
    const order = await page.locator('[data-testid="auth-kit-login"] form[name="login_form"]').evaluate((form) =>
      [...form.querySelectorAll('input[name="login_form[_password]"], [data-testid="auth-kit-forgot-password"] a, input[type="checkbox"]')]
        .map((n) => (n.tagName === 'A' ? 'forgot' : (n as HTMLInputElement).type)));
    expect(order).toEqual(['password', 'forgot', 'checkbox']);
  });

  test('without consent no cookie; with consent only the method key, HttpOnly, SameSite=Lax', async ({ page }) => {
    await signInWithPassword(page);
    expect(await lastMethodCookie(page)).toBeUndefined();

    await page.context().clearCookies();
    await setCookie(page, 'demo_consent', 'preferences');
    await signInWithPassword(page);
    const cookie = await lastMethodCookie(page);
    expect(cookie?.value).toBe('password');
    expect(cookie?.httpOnly).toBe(true);
    expect(cookie?.sameSite).toBe('Lax');
    expect(cookie?.value).not.toContain('@');
    expect(cookie!.expires - Date.now() / 1000).toBeGreaterThan(179 * 86400);
  });

  test('the last method comes first with a hint, and Use another method forgets it', async ({ page }) => {
    await page.goto('/en/login');
    await setCookie(page, 'demo_consent', 'preferences');
    await setCookie(page, COOKIE, 'social:gitlab');
    await page.goto('/en/login');

    const last = page.locator('[data-testid="auth-kit-last-method"]');
    await expect(last).toBeVisible();
    await expect(last.locator('.nowo-auth-kit-last-method__hint')).toHaveText('Last used');
    const button = last.locator('a[data-nowo-auth-kit-provider="gitlab"]');
    await expect(button).toBeVisible();
    await expect(button).toHaveAttribute('aria-describedby', 'nowo-auth-kit-last-method-hint');
    await expect(button).toHaveAttribute('href', /\/login\/social\/gitlab$/);
    // Audit ZMW-I4: a secondary button; the form's submit stays the only primary action.
    const submit = page.locator('[data-testid="auth-kit-login"] form button[type="submit"]').first();
    const background = (el: Element) => getComputedStyle(el).backgroundColor;
    expect(await button.evaluate(background)).not.toBe(await submit.evaluate(background));
    await expect(page.locator('details[data-testid="auth-kit-login-alternatives"] [data-nowo-auth-kit-provider="gitlab"]')).toHaveCount(0);
    expect(await axe(page)).toEqual([]);
    await expect(page).toHaveURL(/\/en\/login$/);

    await last.getByRole('button', { name: 'Use another method' }).click();
    await expect(page).toHaveURL(/\/en\/login$/);
    await expect(page.locator('[data-testid="auth-kit-last-method"]')).toHaveCount(0);
    expect(await lastMethodCookie(page)).toBeUndefined();
    await expect(page.locator('details[data-testid="auth-kit-login-alternatives"] [data-nowo-auth-kit-provider="gitlab"]')).toHaveCount(1);
  });

  test('withdrawn consent: no hint and the cookie is expired', async ({ page }) => {
    await page.goto('/en/login');
    await setCookie(page, COOKIE, 'social:gitlab');
    const response = await page.goto('/en/login');
    await expect(page.locator('[data-testid="auth-kit-last-method"]')).toHaveCount(0);
    expect(await lastMethodCookie(page)).toBeUndefined();
    expect(response?.headers()['cache-control']).toContain('no-store');
  });

  test('a tampered or unknown value is ignored', async ({ page }) => {
    await page.goto('/en/login');
    await setCookie(page, 'demo_consent', 'preferences');
    for (const value of ['social:bitbucket', 'sso:github', 'social:"><img src=x onerror=alert(1)>', DEMO_EMAIL]) {
      await setCookie(page, COOKIE, encodeURIComponent(value));
      await page.goto('/en/login');
      await expect(page.locator('[data-testid="auth-kit-last-method"]'), value).toHaveCount(0);
    }
  });
});

test.describe('AuthKit 2.13 sign-in screenshots', () => {
  test.skip(shots === null, 'LOGIN_METHODS_SHOTS not set.');
  test.use({ viewport: { width: 1280, height: 900 } });

  test('light and dark', async ({ page }) => {
    test.setTimeout(120_000);
    mkdirSync(shots!, { recursive: true });
    const shoot = async (file: string): Promise<void> => {
      await page.addStyleTag({ content: '.sf-toolbar,.sf-minitoolbar,[id^="sfwdt"]{display:none!important}' });
      await page.waitForLoadState('load');
      const height = await page.evaluate(() => document.documentElement.scrollHeight);
      await page.setViewportSize({ width: 1280, height: Math.min(Math.max(900, height), 2000) });
      await page.locator('[data-testid="auth-kit-login"]').screenshot({ path: resolve(shots!, `${file}.png`), animations: 'disabled' });
    };
    for (const theme of ['light', 'dark'] as Theme[]) {
      await page.context().clearCookies();
      await page.goto('/en/login');
      await setTheme(page, theme);
      await shoot(`login-${layout}-${theme}`);
      if (layout === 'collapsed') {
        await page.locator('details[data-testid="auth-kit-login-alternatives"] > summary').click();
        await shoot(`login-collapsed-open-${theme}`);
        await setCookie(page, 'demo_consent', 'preferences');
        await setCookie(page, COOKIE, 'social:github');
        await page.goto('/en/login');
        await setTheme(page, theme);
        await shoot(`login-collapsed-last-used-${theme}`);
      }
    }
  });
});
