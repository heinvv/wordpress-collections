import { act, screen, waitFor, within } from '@testing-library/react';
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { fakeApi } from '../test/fakeApi';
import { renderField } from '../test/fieldsHarness';
import { makeField } from './fixtures';

const story = makeField({ type: 'wysiwyg', label: 'Story' });

interface EditorSettings {
  tinymce: { content_css: string; body_class: string; setup: (editor: ReturnType<typeof makeTinyEditor>) => void };
}

const makeTinyEditor = () => {
  const handlers = new Map<string, () => void>();
  const body = document.createElement('body');
  return {
    handlers,
    body,
    inserted: [] as string[],
    on(events: string, handler: () => void) {
      events.split(' ').forEach((event) => handlers.set(event, handler));
    },
    insertContent(html: string) {
      this.inserted.push(html);
    },
    getBody: () => body,
  };
};

const installWordPressEditor = () => {
  const tiny = makeTinyEditor();
  let content = '';
  const editor = {
    initialize: vi.fn((_id: string, settings: EditorSettings) => settings.tinymce.setup(tiny)),
    remove: vi.fn(),
    getContent: vi.fn(() => content),
  };
  vi.stubGlobal('tinymce', {});
  vi.stubGlobal('wp', { editor });
  return {
    editor,
    tiny,
    settings: () => editor.initialize.mock.calls[0][1],
    type: (html: string, event = 'input') => {
      content = html;
      act(() => tiny.handlers.get(event)?.());
    },
    load: (html: string) => {
      content = html;
      tiny.handlers.get('init')?.();
    },
  };
};

describe('RichTextControl without the WordPress editor', () => {
  it('falls back to a plain text box', async () => {
    const { user, lastValue } = renderField(story, '<p>Hi</p>');
    const box = within(screen.getByRole('group', { name: 'Story' })).getByRole('textbox');
    expect(box.tagName).toBe('TEXTAREA');
    await user.clear(box);
    expect(lastValue()).toBeNull();
    await user.type(box, 'Hello');
    expect(lastValue()).toBe('Hello');
  });
});

describe('RichTextControl with the WordPress editor', () => {
  beforeEach(() => {
    document.documentElement.removeAttribute('data-color-scheme');
  });

  it('starts the editor on its own text area, with the editor styles of the app', () => {
    const wordPress = installWordPressEditor();
    renderField(story, '<p>Hi</p>');
    const [id] = wordPress.editor.initialize.mock.calls[0];
    const area = document.getElementById(id);
    expect(area).toHaveValue('<p>Hi</p>');
    expect(area).toHaveAccessibleName('Story');
    expect(wordPress.settings().tinymce.content_css).toBe('/editor.css');
    expect(wordPress.settings().tinymce.body_class).toBe('');
  });

  it('reports nothing before the editor has loaded', () => {
    const wordPress = installWordPressEditor();
    const { onChange } = renderField(story, '<p>Hi</p>');
    wordPress.type('<p>Early</p>');
    expect(onChange).not.toHaveBeenCalled();
  });

  it('reports what is typed, and the saved text when it is typed back as it was', () => {
    const wordPress = installWordPressEditor();
    const { lastValue } = renderField(story, 'Hi');
    wordPress.load('<p>Hi</p>');
    wordPress.type('<p>Hi there</p>', 'keyup');
    expect(lastValue()).toBe('<p>Hi there</p>');
    wordPress.type('<p>Hi</p>', 'undo');
    expect(lastValue()).toBe('Hi');
    wordPress.type('', 'change');
    expect(lastValue()).toBeNull();
  });

  it('reports an empty field as empty when it is typed back as it was', () => {
    const wordPress = installWordPressEditor();
    const { lastValue } = renderField(story, null);
    wordPress.load('');
    wordPress.type('<p>x</p>');
    wordPress.type('');
    expect(lastValue()).toBeNull();
  });

  it('starts the editor dark in dark mode', () => {
    document.documentElement.setAttribute('data-color-scheme', 'dark');
    const wordPress = installWordPressEditor();
    renderField(story, null);
    expect(wordPress.settings().tinymce.body_class).toBe('wpc-dark');
  });

  it('removes the editor when the field goes', () => {
    const wordPress = installWordPressEditor();
    const { unmount } = renderField(story, null);
    const [id] = wordPress.editor.initialize.mock.calls[0];
    unmount();
    expect(wordPress.editor.remove).toHaveBeenCalledWith(id);
  });

  it('puts a picked image in the text, at its large size, with its alternative text made safe', async () => {
    const api = fakeApi();
    api.answer('GET /media?kind=image&search=&page=1', 200, {
      files: [{ id: 3, title: 'Stage', fileName: 'stage.jpg', alt: 'The "big" stage & <lights>', isImage: true, url: '/stage.jpg', thumbnail: '/stage-150.jpg', large: '/stage-1024.jpg', width: 10, height: 10, size: '' }],
      total: 1,
      pages: 1,
      months: [],
      folders: [],
    });
    const wordPress = installWordPressEditor();
    const { user } = renderField(story, null);
    await user.click(screen.getByRole('button', { name: 'Add image' }));
    const dialog = await screen.findByRole('dialog', { name: 'Choose an image' });
    await user.click(await within(dialog).findByRole('button', { name: /stage\.jpg/ }));
    await user.click(within(dialog).getByRole('button', { name: 'Use this file' }));
    await waitFor(() => expect(wordPress.tiny.inserted).toHaveLength(1));
    expect(wordPress.tiny.inserted[0]).toBe('<img class="alignnone size-large wp-image-3" src="/stage-1024.jpg" alt="The &quot;big&quot; stage &amp; &lt;lights>" />');
  });
});
