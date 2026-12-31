import CopiedIcon from '@mui/icons-material/Check';
import CopyIcon from '@mui/icons-material/ContentCopyOutlined';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { KeyButton, KeyText } from './CopyKey.styles';

const SHOWS_COPIED_FOR_MS = 1600;

export const CopyKey = ({ text }: { text: string }) => {
  const [isCopied, setIsCopied] = useState(false);
  useEffect(() => {
    if (!isCopied) {
      return;
    }
    const timer = window.setTimeout(() => setIsCopied(false), SHOWS_COPIED_FOR_MS);
    return () => window.clearTimeout(timer);
  }, [isCopied]);
  const copy = () => {
    void navigator.clipboard
      ?.writeText(text)
      .then(() => setIsCopied(true))
      .catch(() => undefined);
  };
  return (
    <KeyButton type="button" onClick={copy} title={text} aria-label={isCopied ? sprintf(/* translators: %s: a field key */ __('Copied %s', 'collections-dashboard'), text) : sprintf(/* translators: %s: a field key */ __('Copy %s', 'collections-dashboard'), text)}>
      <KeyText>{text}</KeyText>
      {isCopied ? <CopiedIcon aria-hidden /> : <CopyIcon aria-hidden />}
    </KeyButton>
  );
};
