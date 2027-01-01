import CloseIcon from '@mui/icons-material/Close';
import IconButton from '@mui/material/IconButton';
import Typography from '@mui/material/Typography';
import { __ } from '@wordpress/i18n';
import { useRef } from 'react';
import { PreviewBar, PreviewFrame, PreviewPane } from './PagePreview.styles';

export const PagePreview = ({ url, version, onClose }: { url: string; version: number; onClose: () => void }) => {
  const frame = useRef<HTMLIFrameElement>(null);
  const lastScroll = useRef(0);
  const src = `${url}${url.includes('?') ? '&' : '?'}wpc_version=${version}`;

  const keepScrollPlace = () => {
    const page = frame.current?.contentWindow;
    if (!page) {
      return;
    }
    try {
      page.scrollTo(0, lastScroll.current);
      page.addEventListener('scroll', () => (lastScroll.current = page.scrollY));
    } catch {
      lastScroll.current = 0;
    }
  };

  return (
    <PreviewPane aria-label={__('The page with your changes', 'collections-dashboard')}>
      <PreviewBar>
        <Typography variant="body2" color="textSecondary">
          {__('The page with the saved changes. It reloads after each save.', 'collections-dashboard')}
        </Typography>
        <IconButton size="small" aria-label={__('Close the page', 'collections-dashboard')} onClick={onClose}>
          <CloseIcon fontSize="small" />
        </IconButton>
      </PreviewBar>
      <PreviewFrame ref={frame} src={src} title={__('The page with your changes', 'collections-dashboard')} onLoad={keepScrollPlace} />
    </PreviewPane>
  );
};
