import { expect, test } from '@playwright/test';

test('desktop catalog, verified-spec template and guest comparison', async ({page}) => {
  const errors: string[] = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('/');
  await expect(page.getByRole('heading',{name:'Good tech. Better second life.'})).toBeVisible();
  await expect(page.getByRole('heading',{name:'Shop by category'})).toBeVisible();
  await expect(page.getByRole('heading',{name:'Featured listings'})).toBeVisible();
  await expect(page.getByText('Demo listing',{exact:true})).toHaveCount(0);
  await expect(page.getByText('Demonstration catalog',{exact:true})).toHaveCount(0);
  await expect(page.getByRole('img',{name:'AstraBook Air 13'}).first()).toHaveJSProperty('complete',true);
  await page.getByRole('link',{name:'Explore marketplace'}).click();
  await page.getByRole('searchbox').fill('VoltCell');
  await expect(page.getByRole('link',{name:'VoltCell Replacement Battery'}).first()).toBeVisible();
  await page.getByRole('button',{name:'Search',exact:true}).click();
  await expect(page.getByText('1 result for')).toBeVisible();
  await page.getByRole('heading',{name:'VoltCell Replacement Battery'}).getByRole('link').click();
  await expect(page.getByRole('heading',{name:'Hardware specifications'})).toBeVisible();
  await expect(page.getByText('Demo listing',{exact:true})).toHaveCount(0);
  await expect(page.getByText('Illustrative environmental estimates',{exact:true})).toBeVisible();
  await page.getByRole('button',{name:'Compare',exact:true}).click();
  await page.getByRole('navigation',{name:'Main',exact:true}).getByRole('link',{name:'Compare'}).click();
  await expect(page.getByRole('heading',{name:'Compare devices'})).toBeVisible();
  await expect(page.getByRole('table').getByText('VoltCell Replacement Battery')).toBeVisible();
  await page.getByRole('button',{name:'Remove',exact:true}).click();
  await expect(page.getByText('Add a device to compare')).toBeVisible();
  expect(errors).toEqual([]);
});

test('buyer cart, pending order, failed simulation, and released inventory', async ({page}) => {
  await page.goto('/login');
  await page.getByLabel('Email or username').fill('demo_buyer');
  await page.getByLabel('Password',{exact:true}).fill('Retecho-demo-only-2026');
  await page.getByRole('button',{name:'Sign in',exact:true}).click();
  await expect(page.getByRole('heading',{name:'Welcome, Ari Santoso'})).toBeVisible();
  await page.goto('/buy?q=VoltCell');
  await page.getByRole('heading',{name:'VoltCell Replacement Battery'}).getByRole('link').click();
  await page.getByRole('button',{name:'Add to cart'}).click();
  await expect(page.getByRole('heading',{name:'Shopping cart'})).toBeVisible();
  await page.getByLabel('Shipping address',{exact:true}).fill('100 Demo Street, Jakarta, Indonesia');
  await page.getByRole('button',{name:'Create order'}).click();
  await expect(page.getByText('Choose a test payment outcome. No money is charged.')).toBeVisible();
  await page.getByRole('button',{name:'Test failure'}).click();
  await expect(page.getByText('Test payment updated.')).toBeVisible();
  await expect(page.getByText('Failed',{exact:true}).first()).toBeVisible();
  await page.goto('/buy?q=VoltCell');
  await expect(page.getByRole('heading',{name:'VoltCell Replacement Battery'})).toBeVisible();
});

test('mobile bottom navigation and no horizontal overflow', async ({page}) => {
  await page.setViewportSize({width:390,height:844});
  await page.goto('/');
  const mobile=page.getByRole('navigation',{name:'Mobile navigation'});
  await expect(mobile.getByRole('link',{name:'Buy'})).toBeVisible();
  const overflowing=await page.evaluate(()=>document.documentElement.scrollWidth>window.innerWidth);
  expect(overflowing).toBe(false);
  await page.setViewportSize({width:320,height:700});
  expect(await page.evaluate(()=>document.documentElement.scrollWidth)).toBe(320);
  await mobile.getByRole('link',{name:'Buy'}).click();
  await expect(page.getByRole('heading',{name:'Marketplace',exact:true})).toBeVisible();
});

test('demo environmental impact shows the ledger and a worked example', async ({page}) => {
  await page.goto('/impact');
  await expect(page.getByRole('heading',{name:'Estimated environmental impact'})).toBeVisible();
  await expect(page.getByRole('heading',{name:'Impact by category'})).toBeVisible();
  await expect(page.getByRole('heading',{name:'How the estimates are calculated'})).toBeVisible();
  await expect(page.getByRole('heading',{name:/Worked example/})).toBeVisible();
});
