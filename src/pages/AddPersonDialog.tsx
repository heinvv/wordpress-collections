import Autocomplete from '@mui/material/Autocomplete';
import Button from '@mui/material/Button';
import Dialog from '@mui/material/Dialog';
import DialogActions from '@mui/material/DialogActions';
import DialogContent from '@mui/material/DialogContent';
import DialogTitle from '@mui/material/DialogTitle';
import Stack from '@mui/material/Stack';
import TextField from '@mui/material/TextField';
import ToggleButton from '@mui/material/ToggleButton';
import ToggleButtonGroup from '@mui/material/ToggleButtonGroup';
import Typography from '@mui/material/Typography';
import { useEffect, useState } from 'react';
import { useMessages } from '../components/Messages';
import { usePeopleChange, usePeopleSearch } from '../queries';
import type { Person } from '../types';

type Way = 'existing' | 'new';

export const AddPersonDialog = ({ isOpen, onClose }: { isOpen: boolean; onClose: () => void }) => {
  const [way, setWay] = useState<Way>('existing');
  const [search, setSearch] = useState('');
  const [person, setPerson] = useState<Person | null>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const found = usePeopleSearch(search, isOpen && way === 'existing');
  const { connect, invite } = usePeopleChange();
  const { tell, tellProblem } = useMessages();

  useEffect(() => {
    if (isOpen) {
      setPerson(null);
      setSearch('');
      setName('');
      setEmail('');
    }
  }, [isOpen]);

  const submit = () => {
    if (way === 'existing' && person) {
      connect.mutate(person.id, {
        onSuccess: () => {
          tell(`${person.name} is a data manager now.`);
          onClose();
        },
        onError: tellProblem,
      });
    }
    if (way === 'new') {
      invite.mutate(
        { name, email },
        {
          onSuccess: (invited) => {
            if (invited.emailed) {
              tell(`Invitation sent to ${invited.email}.`);
            } else {
              tellProblem(`${invited.email} was added, but the email could not be sent. Ask them to use "Lost your password?" on the login page.`);
            }
            onClose();
          },
          onError: tellProblem,
        },
      );
    }
  };

  return (
    <Dialog
      open={isOpen}
      onClose={onClose}
      maxWidth="xs"
      fullWidth
      slotProps={{
        paper: {
          component: 'form',
          onSubmit: (event: React.FormEvent) => {
            event.preventDefault();
            submit();
          },
        },
      }}
    >
      <DialogTitle>Give someone access</DialogTitle>
      <DialogContent>
        <Stack spacing={2.5}>
          <ToggleButtonGroup exclusive fullWidth value={way} onChange={(_event, next: Way | null) => next && setWay(next)} aria-label="Who">
            <ToggleButton value="existing">Existing user</ToggleButton>
            <ToggleButton value="new">Someone new</ToggleButton>
          </ToggleButtonGroup>
          {way === 'existing' ? (
            <>
              <Autocomplete
                options={found.data ?? []}
                loading={found.isFetching}
                value={person}
                filterOptions={(options) => options}
                getOptionLabel={(option) => option.name}
                getOptionKey={(option) => option.id}
                isOptionEqualToValue={(option, current) => option.id === current.id}
                onInputChange={(_event, text, reason) => reason === 'input' && setSearch(text)}
                onChange={(_event, next) => setPerson(next)}
                noOptionsText="Nobody found"
                renderOption={({ key, ...attributes }, option) => (
                  <li key={key} {...attributes}>
                    <Stack>
                      <span>{option.name}</span>
                      <Typography variant="caption" color="textSecondary">
                        {option.email}, {option.role}
                      </Typography>
                    </Stack>
                  </li>
                )}
                renderInput={(parameters) => <TextField {...parameters} label="Name or email" autoFocus />}
              />
              <Typography variant="body2" color="textSecondary">
                {person ? `${person.name} loses the role "${person.role}" and can no longer open the WordPress dashboard.` : 'This replaces the role they have in WordPress now.'}
              </Typography>
            </>
          ) : (
            <>
              <TextField size="small" label="Name" value={name} onChange={(event) => setName(event.target.value)} autoFocus />
              <TextField size="small" label="Email" type="email" required value={email} onChange={(event) => setEmail(event.target.value)} />
              <Typography variant="body2" color="textSecondary">
                They get an email with a link to choose a password.
              </Typography>
            </>
          )}
        </Stack>
      </DialogContent>
      <DialogActions>
        <Button onClick={onClose}>Cancel</Button>
        <Button type="submit" variant="contained" loading={connect.isPending || invite.isPending} disabled={way === 'existing' ? !person : !email}>
          {way === 'existing' ? 'Give access' : 'Send invitation'}
        </Button>
      </DialogActions>
    </Dialog>
  );
};
