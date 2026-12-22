import Autocomplete from '@mui/material/Autocomplete';
import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import MenuItem from '@mui/material/MenuItem';
import Select from '@mui/material/Select';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { useEffect, useState, type FormEvent } from 'react';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { adminConfig, adminRequest, useAdminChange, usePermissions, type AdminRole, type Candidate, type PermissionsOverview, type Person, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Actions, Row, TableFrame } from './AdminLayout.styles';

const roleUrl = (name: string) => `${adminConfig.urls?.permissions ?? ''}&role=${encodeURIComponent(name)}`;

/** A message for a change that went through: green, or amber when something still needs doing. */
const useTold = () => {
  const { tell, tellProblem } = useMessages();
  return { onSuccess: (answer: Told) => tell(answer.message), onError: tellProblem };
};

const RolesSection = ({ overview }: { overview: PermissionsOverview }) => {
  const told = useTold();
  const [roles, setRoles] = useState<AdminRole[]>(overview.roles);
  const [isDirty, setIsDirty] = useState(false);
  useEffect(() => (setRoles(overview.roles), setIsDirty(false)), [overview.roles]);
  const save = useAdminChange(() =>
    adminRequest<Told>('PUT', '/admin/roles', {
      access: roles.filter((role) => role.access).map((role) => role.name),
      open: roles.filter((role) => role.dashboard === 'open').map((role) => role.name),
    }),
  );
  const change = (name: string, changes: Partial<AdminRole>) => {
    setRoles((current) => current.map((role) => (role.name === name ? { ...role, ...changes } : role)));
    setIsDirty(true);
  };
  const canChange = overview.canChangeRoles;

  return (
    <AdminSection
      title="Roles"
      labelId="wpc-roles"
      text="The dashboard setting counts for roles that use Collections. With it closed, people work in Collections only: no dashboard, no toolbar, no application passwords. Change it for one person on their profile. Administrators always keep the dashboard."
    >
      <TableFrame>
        <Table size="small" aria-labelledby="wpc-roles">
          <TableHead>
            <TableRow>
              <TableCell>Role</TableCell>
              <TableCell>People</TableCell>
              <TableCell align="center">Uses Collections</TableCell>
              <TableCell>WordPress dashboard</TableCell>
              <TableCell />
            </TableRow>
          </TableHead>
          <TableBody>
            {roles.map((role) => (
              <TableRow key={role.name}>
                <TableCell component="th" scope="row">
                  <Typography variant="subtitle2">{role.label}</Typography>
                </TableCell>
                <TableCell>
                  <a href={`${adminConfig.urls?.users ?? ''}?role=${role.name}`}>{role.people}</a>
                </TableCell>
                <TableCell align="center">
                  <Checkbox
                    checked={role.access}
                    disabled={role.fixed || !canChange}
                    onChange={(event) => change(role.name, { access: event.target.checked })}
                    slotProps={{ input: { 'aria-label': `${role.label} uses Collections` } }}
                  />
                </TableCell>
                <TableCell>
                  <Select
                    value={role.dashboard}
                    disabled={role.fixed || !canChange}
                    onChange={(event) => change(role.name, { dashboard: event.target.value as AdminRole['dashboard'] })}
                    inputProps={{ 'aria-label': `WordPress dashboard for ${role.label}` }}
                  >
                    <MenuItem value="closed">Closed: Collections only</MenuItem>
                    <MenuItem value="open">Open</MenuItem>
                  </Select>
                </TableCell>
                <TableCell align="right">{!role.fixed && canChange && <a href={roleUrl(role.name)}>What it may do</a>}</TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </TableFrame>
      {canChange ? (
        <Actions>
          <Button variant="contained" disabled={!isDirty || save.isPending} onClick={() => save.mutate(undefined, told)}>
            Save roles
          </Button>
          {isDirty && (
            <Button variant="text" onClick={() => (setRoles(overview.roles), setIsDirty(false))}>
              Undo changes
            </Button>
          )}
        </Actions>
      ) : (
        <Typography variant="body2" color="textSecondary">
          Only people who may change roles in WordPress can change these.
        </Typography>
      )}
      {canChange && <AddRole roles={overview.roles} />}
    </AdminSection>
  );
};

const AddRole = ({ roles }: { roles: AdminRole[] }) => {
  const told = useTold();
  const [label, setLabel] = useState('');
  const [basedOn, setBasedOn] = useState(roles.some((role) => role.name === 'author') ? 'author' : (roles[0]?.name ?? ''));
  const add = useAdminChange(() => adminRequest<Told & { role?: string }>('POST', '/admin/roles', { label, basedOn }));
  const submit = (event: FormEvent) => {
    event.preventDefault();
    add.mutate(undefined, {
      onSuccess: (answer) => {
        told.onSuccess(answer);
        if (answer.role) {
          window.location.assign(roleUrl(answer.role));
        }
      },
      onError: told.onError,
    });
  };
  return (
    <form onSubmit={submit}>
      <Typography variant="h3" component="h3" sx={{ mb: 0.5 }}>
        Add a role
      </Typography>
      <Typography variant="body2" color="textSecondary" sx={{ mb: 1.5 }}>
        A new role uses Collections. It can only get content permissions, never settings, plugins or users.
      </Typography>
      <Row>
        <TextField label="Name" value={label} onChange={(event) => setLabel(event.target.value)} required autoComplete="off" />
        <TextField select label="Starts with what this role may do" value={basedOn} onChange={(event) => setBasedOn(event.target.value)} sx={{ minWidth: 260 }}>
          {roles.map((role) => (
            <MenuItem key={role.name} value={role.name}>
              {role.label}
            </MenuItem>
          ))}
        </TextField>
        <Button type="submit" disabled={add.isPending || label.trim() === ''}>
          Add role
        </Button>
      </Row>
    </form>
  );
};

const PeopleSection = ({ people }: { people: Person[] }) => {
  const told = useTold();
  const [leaving, setLeaving] = useState<Person | null>(null);
  const disconnect = useAdminChange((person: Person) => adminRequest<Told>('DELETE', `/admin/people/${person.id}`));
  return (
    <AdminSection
      title="Data managers"
      labelId="wpc-people"
      text="Data managers may change every entry in Collections, whatever their own role. The WordPress dashboard is closed for them."
    >
      <TableFrame>
        <Table size="small" aria-labelledby="wpc-people">
          <TableHead>
            <TableRow>
              <TableCell>Name</TableCell>
              <TableCell>Email</TableCell>
              <TableCell />
            </TableRow>
          </TableHead>
          <TableBody>
            {people.length === 0 && (
              <TableRow>
                <TableCell colSpan={3}>
                  <Typography color="textSecondary">No data managers yet. Give access to someone below.</Typography>
                </TableCell>
              </TableRow>
            )}
            {people.map((person) => (
              <TableRow key={person.id}>
                <TableCell component="th" scope="row">
                  <a href={person.editUrl}>{person.name}</a>
                </TableCell>
                <TableCell>{person.email}</TableCell>
                <TableCell align="right">
                  <Button color="error" variant="text" onClick={() => setLeaving(person)}>
                    Take away access
                  </Button>
                </TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </TableFrame>
      <ConfirmDialog
        isOpen={leaving !== null}
        title={`Take away access for ${leaving?.name ?? ''}?`}
        text="They are signed out and keep any other role they have, or become a subscriber. Their account and everything they published stay."
        confirmLabel="Take away access"
        isRisky
        onConfirm={() => (leaving && disconnect.mutate(leaving, told), setLeaving(null))}
        onCancel={() => setLeaving(null)}
      />
    </AdminSection>
  );
};

const GiveAccessSection = ({ overview }: { overview: PermissionsOverview }) => {
  const told = useTold();
  const [person, setPerson] = useState<Candidate | null>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const connect = useAdminChange((user: number) => adminRequest<Told>('POST', '/admin/people', { user }));
  const invite = useAdminChange(() => adminRequest<Told>('POST', '/admin/invitations', { name, email }));
  return (
    <AdminSection title="Give access" labelId="wpc-access" text="Data manager is added next to someone’s own role. They lose the dashboard, not their role.">
      <Row
        as="form"
        onSubmit={(event: FormEvent) => {
          event.preventDefault();
          if (person) {
            connect.mutate(person.id, { ...told, onSuccess: (answer) => (told.onSuccess(answer), setPerson(null)) });
          }
        }}
      >
        <Autocomplete
          options={overview.candidates}
          value={person}
          onChange={(_event, next) => setPerson(next)}
          getOptionLabel={(option) => `${option.name} (${option.login})`}
          isOptionEqualToValue={(option, value) => option.id === value.id}
          renderInput={(params) => <TextField {...params} label="Someone with an account" />}
          sx={{ minWidth: 320 }}
        />
        <Button type="submit" disabled={!person || connect.isPending}>
          Make data manager
        </Button>
      </Row>
      {overview.canCreateUsers && (
        <form
          onSubmit={(event) => {
            event.preventDefault();
            invite.mutate(undefined, { ...told, onSuccess: (answer) => (told.onSuccess(answer), setName(''), setEmail('')) });
          }}
        >
          <Typography variant="h3" component="h3" sx={{ mb: 0.5 }}>
            Someone new
          </Typography>
          <Typography variant="body2" color="textSecondary" sx={{ mb: 1.5 }}>
            They get an email with a link to choose a password.
          </Typography>
          <Row>
            <TextField label="Name" value={name} onChange={(event) => setName(event.target.value)} autoComplete="off" />
            <TextField label="Email" type="email" value={email} onChange={(event) => setEmail(event.target.value)} required autoComplete="off" />
            <Button type="submit" variant="contained" disabled={invite.isPending || email === ''}>
              Send invitation
            </Button>
          </Row>
        </form>
      )}
    </AdminSection>
  );
};

export const PermissionsScreen = () => {
  const permissions = usePermissions();
  if (permissions.isError) {
    return <Problem error={permissions.error} onRetry={() => void permissions.refetch()} />;
  }
  if (!permissions.data) {
    return <Loading />;
  }
  const overview = permissions.data;
  return (
    <AdminScreen
      title="Permissions & Login"
      intro={
        <>
          Everyone in a role that uses Collections works at <a href={overview.url}>{overview.address}</a>. What they may change follows their role. Administrators always have
          access. Which collections and fields they see, and the address, are set up under <a href={adminConfig.urls?.setup}>Setup</a>.
        </>
      }
    >
      <RolesSection overview={overview} />
      <PeopleSection people={overview.people} />
      <GiveAccessSection overview={overview} />
      <AdminSection
        title="Login"
        labelId="wpc-login"
        text="Everyone signs in on the normal WordPress login page. Data managers are sent to Collections afterwards, never to the dashboard."
      />
    </AdminScreen>
  );
};
