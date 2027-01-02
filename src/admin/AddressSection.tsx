import Alert from '@mui/material/Alert';
import Button from '@mui/material/Button';
import InputAdornment from '@mui/material/InputAdornment';
import TextField from '@mui/material/TextField';
import { __ } from '@wordpress/i18n';
import { useState, type FormEvent } from 'react';
import { useMessages } from '../components/Messages';
import { adminRequest, useAdminChange, type SetupOverview, type Told } from './adminApi';
import { AdminSection } from './AdminLayout';
import { AddressForm, AddressLabel, AddressRow, LiveAt, LiveDot } from './AddressSection.styles';

export const AddressSection = ({ overview }: { overview: SetupOverview }) => {
  const { tell, tellProblem } = useMessages();
  const [path, setPath] = useState(overview.path);
  const save = useAdminChange((next: string) => adminRequest<Told & { path: string }>('PUT', '/admin/setup/address', { path: next }));
  const isChanging = path !== overview.path;
  const submit = (event: FormEvent) => {
    event.preventDefault();
    save.mutate(path, { onSuccess: (answer) => (setPath(answer.path), tell(answer.message)), onError: tellProblem });
  };
  return (
    <AdminSection title={__('Address', 'collections-dashboard')} labelId="wpc-address">
      <LiveAt>
        <LiveDot aria-hidden="true" />
        <span>
          {/* translators: followed by the current address */ __('Live at', 'collections-dashboard')} <a href={overview.url}>{overview.url.replace(/^https?:\/{2}/, '')}</a>
        </span>
      </LiveAt>
      <AddressForm onSubmit={submit}>
        <AddressLabel htmlFor="wpc-address-path">{__('Address of Collections', 'collections-dashboard')}</AddressLabel>
        <AddressRow>
          <TextField
            id="wpc-address-path"
            value={path}
            onChange={(event) => setPath(event.target.value)}
            required
            slotProps={{ input: { startAdornment: <InputAdornment position="start">{overview.home}</InputAdornment> } }}
          />
          <Button type="submit" variant="outlined" disabled={save.isPending || !isChanging}>
            {__('Change address', 'collections-dashboard')}
          </Button>
        </AddressRow>
        {isChanging && <Alert severity="warning">{__('Links people saved to the old address stop working.', 'collections-dashboard')}</Alert>}
      </AddressForm>
    </AdminSection>
  );
};
