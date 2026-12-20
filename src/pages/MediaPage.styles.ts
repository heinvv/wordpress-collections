import { styled } from '@mui/material/styles';
import { radius } from '../design/tokens';

export const Preview = styled('img')(({ theme }) => ({ width: '100%', maxHeight: '50vh', objectFit: 'contain', borderRadius: radius.control, backgroundColor: theme.vars.palette.surface.sidebar }));
