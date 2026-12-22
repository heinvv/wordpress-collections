import ImageIcon from '@mui/icons-material/ImageOutlined';
import Button from '@mui/material/Button';
import OutlinedInput from '@mui/material/OutlinedInput';
import Stack from '@mui/material/Stack';
import { useColorScheme } from '@mui/material/styles';
import { __ } from '@wordpress/i18n';
import { useEffect, useRef, useState } from 'react';
import { config } from '../api';
import { MediaPicker } from '../components/MediaPicker';
import type { MediaFile } from '../types';
import type { ControlProps } from './controlTypes';
import { EditorFrame } from './fields.styles';

interface TinyEditor {
  on: (events: string, handler: () => void) => void;
  insertContent: (html: string) => void;
  getBody: () => HTMLElement | null;
}

/** Class on the editor's body in dark mode, styled in public/editor.css. */
const darkClass = 'wpc-dark';

interface WordPressEditor {
  initialize: (id: string, settings: object) => void;
  remove: (id: string) => void;
  getContent: (id: string) => string;
}

const wordPressEditor = (): WordPressEditor | undefined =>
  (window as unknown as { tinymce?: object; wp?: { editor?: WordPressEditor } }).tinymce
    ? (window as unknown as { wp?: { editor?: WordPressEditor } }).wp?.editor
    : undefined;

const escapeAttribute = (text: string): string => text.replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;');

let lastEditorNumber = 0;

export const RichTextControl = ({ value, onChange, controlId, hasProblem }: ControlProps) => {
  const [editorId] = useState(() => {
    lastEditorNumber += 1;
    return `rich-text-${lastEditorNumber}`;
  });
  const initialValue = useRef((value as string | null) ?? '');
  const onChangeRef = useRef(onChange);
  const editorRef = useRef<TinyEditor | null>(null);
  const [isPicking, setIsPicking] = useState(false);
  const { colorScheme } = useColorScheme();
  const hasEditor = Boolean(wordPressEditor()?.initialize);
  onChangeRef.current = onChange;

  useEffect(() => {
    const wordPress = wordPressEditor();
    if (!wordPress?.initialize) {
      return undefined;
    }
    let unchangedContent: string | null = null;
    const report = () => {
      if (unchangedContent === null) {
        return;
      }
      const content = wordPress.getContent(editorId);
      onChangeRef.current(content === unchangedContent ? initialValue.current || null : content || null);
    };
    wordPress.initialize(editorId, {
      quicktags: false,
      mediaButtons: false,
      tinymce: {
        wpautop: true,
        menubar: false,
        statusbar: true,
        toolbar1: 'formatselect,bold,italic,bullist,numlist,blockquote,link,alignleft,aligncenter,undo,redo,removeformat',
        toolbar2: '',
        block_formats: `${__('Paragraph', 'collections-dashboard')}=p;${__('Heading 2', 'collections-dashboard')}=h2;${__('Heading 3', 'collections-dashboard')}=h3;${__('Heading 4', 'collections-dashboard')}=h4`,
        content_css: config.editorCss,
        body_class: document.documentElement.getAttribute('data-color-scheme') === 'dark' ? darkClass : '',
        min_height: 180,
        autoresize_min_height: 180,
        wp_autoresize_on: true,
        setup: (editor: TinyEditor) => {
          editorRef.current = editor;
          editor.on('init', () => {
            unchangedContent = wordPress.getContent(editorId);
          });
          editor.on('change input undo redo keyup', report);
        },
      },
    });
    return () => {
      editorRef.current = null;
      wordPress.remove(editorId);
    };
  }, [editorId]);

  useEffect(() => {
    editorRef.current?.getBody()?.classList.toggle(darkClass, colorScheme === 'dark');
  }, [colorScheme]);

  if (!hasEditor) {
    return <OutlinedInput id={controlId} multiline minRows={8} fullWidth error={hasProblem} value={value ?? ''} onChange={(event) => onChange(event.target.value || null)} />;
  }

  const insertImages = (files: MediaFile[]) =>
    files.forEach((file) =>
      editorRef.current?.insertContent(`<img class="alignnone size-large wp-image-${file.id}" src="${escapeAttribute(file.large ?? file.url)}" alt="${escapeAttribute(file.alt)}" />`),
    );

  return (
    <Stack spacing={1}>
      <EditorFrame>
        <textarea id={editorId} defaultValue={initialValue.current} aria-labelledby={`${controlId}-label`} />
      </EditorFrame>
      <div>
        <Button size="small" startIcon={<ImageIcon />} onClick={() => setIsPicking(true)}>
          {__('Add image', 'collections-dashboard')}
        </Button>
      </div>
      <MediaPicker isOpen={isPicking} kind="image" onClose={() => setIsPicking(false)} onPick={insertImages} />
    </Stack>
  );
};
