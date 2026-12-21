import Button from '@mui/material/Button';
import Link from '@mui/material/Link';
import InputAdornment from '@mui/material/InputAdornment';
import OutlinedInput from '@mui/material/OutlinedInput';
import Stack from '@mui/material/Stack';
import Typography from '@mui/material/Typography';
import { useEffect, useState } from 'react';
import { Navigate, useParams } from 'react-router';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { PageBody } from '../components/Page.styles';
import { useStartData } from '../layout/useStartData';
import { useSaveSetup, useSetup } from '../queries';
import { CollectionSetupForm } from './CollectionSetupForm';
import { AddressRow, SetupColumns, SetupLink, SetupMain, SetupNav } from './SetupPage.styles';

export const SetupPage = () => {
  const { name } = useParams();
  const setup = useSetup();
  const { address } = useSaveSetup();
  const { tellProblem } = useMessages();
  const { permissionsUrl } = useStartData();
  const [path, setPath] = useState('');

  useEffect(() => setPath(setup.data?.path ?? ''), [setup.data?.path]);

  if (setup.isError) {
    return <Problem error={setup.error} onRetry={() => void setup.refetch()} />;
  }
  if (setup.isPending) {
    return <Loading />;
  }
  const items = [...setup.data.collections, ...setup.data.singles];
  if (!name && items.length > 0) {
    return <Navigate to={`/setup/${items[0].name}`} replace />;
  }

  return (
    <PageBody>
      <Stack spacing={0.5}>
        <Typography variant="h1">Setup</Typography>
        <Typography color="textSecondary">
          What people see in Collections, and where. Who can use Collections is set in <Link href={permissionsUrl}>Permissions</Link>, in the
          WordPress dashboard.
        </Typography>
      </Stack>
      <Stack spacing={1}>
        <Typography variant="h2">Address</Typography>
        <AddressRow
          onSubmit={(event) => {
            event.preventDefault();
            address.mutate(path, { onSuccess: ({ url }) => window.location.assign(`${url}/setup`), onError: tellProblem });
          }}
        >
          <OutlinedInput
            value={path}
            onChange={(event) => setPath(event.target.value)}
            inputProps={{ 'aria-label': 'Address of this data manager' }}
            startAdornment={<InputAdornment position="start">{setup.data.homeUrl}</InputAdornment>}
          />
          <Button type="submit" disabled={path === setup.data.path || path === ''} loading={address.isPending}>
            Change address
          </Button>
        </AddressRow>
      </Stack>
      <Stack spacing={0.5}>
        <Typography variant="h2">What data managers see</Typography>
        <Typography color="textSecondary">New fields appear by themselves as soon as they exist in ACF or on an entry.</Typography>
      </Stack>
      <SetupColumns>
        <SetupNav aria-label="Collections to set up">
          {items.map((item) => (
            <SetupLink key={item.name} to={`/setup/${item.name}`}>
              {item.label}
              {!item.enabled && (
                <Typography variant="caption" color="textSecondary">
                  Off
                </Typography>
              )}
            </SetupLink>
          ))}
        </SetupNav>
        <SetupMain>{name && <CollectionSetupForm key={name} name={name} label={items.find((item) => item.name === name)?.label ?? name} />}</SetupMain>
      </SetupColumns>
    </PageBody>
  );
};
