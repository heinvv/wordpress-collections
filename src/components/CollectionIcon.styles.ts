import { styled } from '@mui/material/styles';

export const Dashicon = styled('span')({
  display: 'inline-block',
  flex: 'none',
  width: '1em',
  height: '1em',
  '&&::before': { width: '1em', height: '1em', fontSize: 'inherit', lineHeight: 1 },
});

export const MaskedIcon = styled('span')({
  display: 'inline-block',
  flex: 'none',
  width: '1em',
  height: '1em',
  backgroundColor: 'currentColor',
  maskSize: 'contain',
  maskRepeat: 'no-repeat',
  maskPosition: 'center',
});
