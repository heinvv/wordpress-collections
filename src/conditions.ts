import type { ConditionRule, SubField, Values } from './types';

const isFilled = (value: unknown): boolean => value !== null && value !== undefined && value !== '' && value !== false;

const matches = (rule: ConditionRule, value: unknown): boolean => {
  const list = (Array.isArray(value) ? value : [value])
    .filter(isFilled)
    .map((item) => (item === true ? '1' : typeof item === 'object' ? 'filled' : String(item)).toLowerCase());
  const expected = String(rule.value ?? '').toLowerCase();
  const isOneOf = list.includes(expected) || (list.length === 0 && ['', '0'].includes(expected));
  const contains = expected !== '' && list.some((item) => item.includes(expected));
  const amount = Array.isArray(value) ? value.length : Number(value ?? 0);
  switch (rule.operator) {
    case '!=':
    case '!==':
      return !isOneOf;
    case '==empty':
      return list.length === 0;
    case '!=empty':
      return list.length > 0;
    case '==contains':
      return contains;
    case '!=contains':
      return !contains;
    case '==pattern':
      try {
        return new RegExp(String(rule.value)).test(String(value ?? ''));
      } catch {
        return false;
      }
    case '>':
      return amount > Number(rule.value);
    case '<':
      return amount < Number(rule.value);
    default:
      return isOneOf;
  }
};

export const areConditionsMet = (groups: ConditionRule[][], valuesByKey: Values): boolean =>
  groups.length === 0 || groups.some((rules) => rules.every((rule) => !(rule.field in valuesByKey) || matches(rule, valuesByKey[rule.field])));

/**
 * Values by field key, with the fields inside groups added: ACF lets a condition point at a
 * field in a group, and a field in a group at one outside it.
 */
export const withGroupValues = (fields: SubField[], valuesByKey: Values): Values =>
  fields.reduce<Values>((all, field) => {
    const group = valuesByKey[field.key];
    return field.type === 'group' && group && typeof group === 'object' && !Array.isArray(group)
      ? { ...all, ...withGroupValues(field.subFields ?? [], group as Values) }
      : all;
  }, valuesByKey);
