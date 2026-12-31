import { describe, expect, it } from 'vitest';
import { renderWithApp } from '../test/render';
import { StateTag } from './StateTag';

describe('StateTag', () => {
  const tagText = (props: Parameters<typeof StateTag>[0]) => renderWithApp(<StateTag {...props} />).container.textContent;

  it.each([
    [{ state: 'new', visible: false }, 'New'],
    [{ state: 'edited', visible: true }, 'Edited'],
    [{ state: 'unchanged', visible: true, status: 'future' }, 'Scheduled'],
    [{ state: 'unchanged', visible: true, status: 'private' }, 'Private'],
    [{ state: 'unchanged', visible: false }, 'Hidden'],
    [{ state: 'unchanged', visible: true, status: 'publish' }, ''],
  ] as const)('shows %o as "%s"', (props, text) => {
    expect(tagText(props)).toBe(text);
  });
});
