import { describe, expect, it } from 'vitest';
import { hrefFor, label, money } from '../../resources/js/lib/utils';

describe('marketplace display', () => {
  it('formats whole rupiah and human-readable status labels', () => {
    expect(money(245000)).toMatch(/^Rp\s*245\.000$/);
    expect(label('payment_pending')).toBe('Payment pending');
  });

  it('encodes category query parameters', () => {
    expect(hrefFor('battery & power')).toBe('/buy?category=battery%20%26%20power');
  });
});
