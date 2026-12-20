import { styled } from '@mui/material/styles';

export const Preview = styled('img')(({ theme }) => ({ width: '100%', maxHeight: '50vh', objectFit: 'contain', borderRadius: 7, backgroundColor: theme.vars.palette.surface.sidebar }));
