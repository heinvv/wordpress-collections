import { describe, expect, it } from 'vitest';
import { areConditionsMet } from './conditions';
import type { ConditionRule } from './types';

const rule = (operator: string, value: string, field = 'field_colour'): ConditionRule => ({ field, operator, value });

describe('areConditionsMet', () => {
  it('shows a field without conditions', () => {
    expect(areConditionsMet([], {})).toBe(true);
  });

  it('compares values without regard to case', () => {
    expect(areConditionsMet([[rule('==', 'Red')]], { field_colour: 'red' })).toBe(true);
    expect(areConditionsMet([[rule('==', 'red')]], { field_colour: 'blue' })).toBe(false);
    expect(areConditionsMet([[rule('!=', 'red')]], { field_colour: 'blue' })).toBe(true);
  });

  it('matches any value in a list, as ACF does for checkboxes', () => {
    expect(areConditionsMet([[rule('==', 'blue')]], { field_colour: ['red', 'blue'] })).toBe(true);
  });

  it('treats a ticked true/false field as "1" and an empty one as "0"', () => {
    expect(areConditionsMet([[rule('==', '1', 'field_sale')]], { field_sale: true })).toBe(true);
    expect(areConditionsMet([[rule('==', '0', 'field_sale')]], { field_sale: false })).toBe(true);
  });

  it('knows empty and not empty', () => {
    expect(areConditionsMet([[rule('==empty', '')]], { field_colour: '' })).toBe(true);
    expect(areConditionsMet([[rule('!=empty', '')]], { field_colour: [] })).toBe(false);
    expect(areConditionsMet([[rule('!=empty', '')]], { field_colour: { id: 3 } })).toBe(true);
  });

  it('checks contains, patterns and amounts', () => {
    expect(areConditionsMet([[rule('==contains', 'oat')]], { field_colour: 'Boat' })).toBe(true);
    expect(areConditionsMet([[rule('!=contains', 'oat')]], { field_colour: 'Car' })).toBe(true);
    expect(areConditionsMet([[rule('==pattern', '^\\d{4}$')]], { field_colour: '2027' })).toBe(true);
    expect(areConditionsMet([[rule('>', '2')]], { field_colour: 3 })).toBe(true);
    expect(areConditionsMet([[rule('<', '2')]], { field_colour: ['a', 'b'] })).toBe(false);
  });

  it('does not throw on an invalid pattern', () => {
    expect(areConditionsMet([[rule('==pattern', '(')]], { field_colour: 'x' })).toBe(false);
  });

  it('needs every rule in a group, and any group', () => {
    const groups = [[rule('==', 'red'), rule('==', '1', 'field_sale')], [rule('==', 'blue')]];
    expect(areConditionsMet(groups, { field_colour: 'red', field_sale: false })).toBe(false);
    expect(areConditionsMet(groups, { field_colour: 'red', field_sale: true })).toBe(true);
    expect(areConditionsMet(groups, { field_colour: 'blue', field_sale: false })).toBe(true);
  });

  it('ignores rules about fields that are not in the form', () => {
    expect(areConditionsMet([[rule('==', 'red', 'field_elsewhere')]], {})).toBe(true);
  });
});
