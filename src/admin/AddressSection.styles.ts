import { styled } from '@mui/material/styles';

export const LiveAt = styled('p')(({ theme }) => ({
  display: 'flex',
  alignItems: 'center',
  gap: theme.spacing(1),
  margin: 0,
  fontSize: theme.typography.body2.fontSize,
}));

export const LiveDot = styled('span')(({ theme }) => ({
  flex: 'none',
  width: 8,
  height: 8,
  borderRadius: '50%',
  background: theme.palette.success.main,
}));

export const AddressForm = styled('form')(({ theme }) => ({
  display: 'flex',
  flexDirection: 'column',
  gap: theme.spacing(0.75),
  marginTop: theme.spacing(1),
}));

export const AddressLabel = styled('label')(({ theme }) => ({
  fontSize: theme.typography.body2.fontSize,
  fontWeight: 600,
  color: theme.palette.text.secondary,
}));

export const AddressRow = styled('div')(({ theme }) => ({
  display: 'flex',
  flexWrap: 'wrap',
  alignItems: 'center',
  gap: theme.spacing(1.25),
  '& .MuiTextField-root': { flex: '1 1 280px', maxWidth: 520 },
}));
