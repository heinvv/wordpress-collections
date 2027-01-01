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
import { __, _x, sprintf } from '@wordpress/i18n';
import { useEffect, useState, type FormEvent } from 'react';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { Tag } from '../components/StateTag.styles';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { adminConfig, adminRequest, useAdminChange, usePermissions, type AdminRole, type Candidate, type PermissionsOverview, type Person, type Told, type WhereRoleWorks } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Row, TableFrame } from './AdminLayout.styles';
import { useHeaderSave } from './headerSave';
import { Granted } from './RoleScreen.styles';

const roleUrl = (name: string) => `${adminConfig.urls?.permissions ?? ''}&role=${encodeURIComponent(name)}`;

const useToldHandlers = () => {
  const { tell, tellProblem } = useMessages();
  return { onSuccess: (answer: Told) => tell(answer.message), onError: tellProblem };
};

const whereRoleWorks = (role: AdminRole): WhereRoleWorks => (!role.access ? 'none' : role.dashboard === 'open' ? 'both' : 'collections');

const roleAsItComes = (role: AdminRole): AdminRole => (role.byDefault ? { ...role, access: role.byDefault !== 'none', dashboard: role.byDefault === 'both' ? 'open' : 'closed' } : role);

const RolesSection = ({ overview }: { overview: PermissionsOverview }) => {
  const told = useToldHandlers();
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
  const rolesInTheTable = roles.filter((role) => !role.fixed);
  const isChangedFromTheDefault = (role: AdminRole) => role.byDefault !== undefined && whereRoleWorks(role) !== role.byDefault;
  const backToTheDefault = () => {
    setRoles((current) => current.map(roleAsItComes));
    setIsDirty(true);
  };
  useHeaderSave(
    canChange
      ? { changes: isDirty, isSaving: save.isPending, save: () => save.mutate(undefined, { ...told, onSuccess: (answer) => (setIsDirty(false), told.onSuccess(answer)) }), discard: () => (setRoles(overview.roles), setIsDirty(false)), label: __('Save roles', 'collections-dashboard') }
      : null,
  );

  return (
    <AdminSection
      title={__('Roles', 'collections-dashboard')}
      labelId="wpc-roles"
      text={__('The dashboard setting counts for roles that use Collections. With it closed, people work in Collections only: no dashboard, no toolbar, no application passwords. Change it for one person on their profile. Administrators always keep the dashboard.', 'collections-dashboard')}
    >
      <TableFrame>
        <Table size="small" aria-labelledby="wpc-roles">
          <TableHead>
            <TableRow>
              <TableCell>{__('Role', 'collections-dashboard')}</TableCell>
              <TableCell>{__('People', 'collections-dashboard')}</TableCell>
              <TableCell align="center">{__('Uses Collections', 'collections-dashboard')}</TableCell>
              <TableCell>{__('WordPress dashboard', 'collections-dashboard')}</TableCell>
              <TableCell />
              <TableCell />
            </TableRow>
          </TableHead>
          <TableBody>
            {rolesInTheTable.map((role) => (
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
                    slotProps={{ input: { 'aria-label': sprintf(/* translators: %s: a role */ __('%s uses Collections', 'collections-dashboard'), role.label) } }}
                  />
                </TableCell>
                <TableCell>
                  <Select
                    value={role.dashboard}
                    disabled={role.fixed || !canChange}
                    onChange={(event) => change(role.name, { dashboard: event.target.value as AdminRole['dashboard'] })}
                    inputProps={{ 'aria-label': sprintf(/* translators: %s: a role */ __('WordPress dashboard for %s', 'collections-dashboard'), role.label) }}
                  >
                    <MenuItem value="closed">{__('Closed: Collections only', 'collections-dashboard')}</MenuItem>
                    <MenuItem value="open">{_x('Open', 'the WordPress dashboard', 'collections-dashboard')}</MenuItem>
                  </Select>
                </TableCell>
                <TableCell>
                  {isChangedFromTheDefault(role) ? (
                    <Tag isWaiting>{_x('Changed', 'a setting changed from the default', 'collections-dashboard')}</Tag>
                  ) : (
                    <Tag isWaiting={false}>{_x('Default', 'a setting as it comes', 'collections-dashboard')}</Tag>
                  )}
                </TableCell>
                <TableCell align="right">{!role.fixed && canChange && <a href={roleUrl(role.name)}>{__('What it may do', 'collections-dashboard')}</a>}</TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </TableFrame>
      {!canChange && (
        <Typography variant="body2" color="textSecondary">
          {__('Only people who may change roles in WordPress can change these.', 'collections-dashboard')}
        </Typography>
      )}
      <Row>
        {canChange && rolesInTheTable.some(isChangedFromTheDefault) && (
          <Button variant="outlined" onClick={backToTheDefault}>
            {__('Back to the default', 'collections-dashboard')}
          </Button>
        )}
        {overview.guideUrl && <a href={overview.guideUrl}>{__('Open the setup guide', 'collections-dashboard')}</a>}
      </Row>
      {canChange && <AddRole roles={overview.roles} />}
    </AdminSection>
  );
};

const AddRole = ({ roles }: { roles: AdminRole[] }) => {
  const told = useToldHandlers();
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
        {__('Add a role', 'collections-dashboard')}
      </Typography>
      <Typography variant="body2" color="textSecondary" sx={{ mb: 1.5 }}>
        {__('A new role uses Collections. It can only get content permissions, never settings, plugins or users.', 'collections-dashboard')}
      </Typography>
      <Row>
        <TextField label={__('Name', 'collections-dashboard')} value={label} onChange={(event) => setLabel(event.target.value)} required autoComplete="off" />
        <TextField select label={__('Starts with what this role may do', 'collections-dashboard')} value={basedOn} onChange={(event) => setBasedOn(event.target.value)} sx={{ minWidth: 260 }}>
          {roles.map((role) => (
            <MenuItem key={role.name} value={role.name}>
              {role.label}
            </MenuItem>
          ))}
        </TextField>
        <Button type="submit" disabled={add.isPending || label.trim() === ''}>
          {__('Add role', 'collections-dashboard')}
        </Button>
      </Row>
    </form>
  );
};

const CompareRoles = ({ overview }: { overview: PermissionsOverview }) => {
  const columns = overview.roles.length + 1;
  return (
    <AdminSection
      title={__('What each role may do', 'collections-dashboard')}
      labelId="wpc-compare"
      text={__('These are WordPress permissions, so they count in WordPress itself too. Choose a role to change them.', 'collections-dashboard')}
    >
      <TableFrame>
        <Table size="small" aria-labelledby="wpc-compare">
          <TableHead>
            <TableRow>
              <TableCell>{__('Permission', 'collections-dashboard')}</TableCell>
              {overview.roles.map((role) => (
                <TableCell key={role.name} align="center">
                  {overview.canChangeRoles ? <a href={roleUrl(role.name)}>{role.label}</a> : role.label}
                </TableCell>
              ))}
            </TableRow>
          </TableHead>
          {overview.permissions.map((group) => (
            <TableBody key={group.label}>
              <TableRow>
                <TableCell component="th" scope="colgroup" colSpan={columns}>
                  <Typography variant="subtitle2">{group.label}</Typography>
                </TableCell>
              </TableRow>
              {group.capabilities.map((capability) => (
                <TableRow key={capability.name}>
                  <TableCell component="th" scope="row">
                    {capability.label}
                  </TableCell>
                  {overview.roles.map((role) => {
                    const isGranted = role.granted.includes(capability.name);
                    return (
                      <TableCell key={role.name} align="center">
                        <Granted isGranted={isGranted} aria-label={isGranted ? __('Yes', 'collections-dashboard') : __('No', 'collections-dashboard')} role="img">
                          {isGranted ? '●' : '–'}
                        </Granted>
                      </TableCell>
                    );
                  })}
                </TableRow>
              ))}
            </TableBody>
          ))}
        </Table>
      </TableFrame>
      {overview.roles.some((role) => role.everything) && (
        <Typography variant="body2" color="textSecondary">
          {__('Data managers may change everything in Collections, whatever their WordPress permissions, until you change what the role may do.', 'collections-dashboard')}
        </Typography>
      )}
    </AdminSection>
  );
};

const PeopleSection = ({ people, dataManager, canChangeRoles }: { people: Person[]; dataManager?: AdminRole; canChangeRoles: boolean }) => {
  const told = useToldHandlers();
  const [leaving, setLeaving] = useState<Person | null>(null);
  const disconnect = useAdminChange((person: Person) => adminRequest<Told>('DELETE', `/admin/people/${person.id}`));
  return (
    <AdminSection
      title={__('Data managers', 'collections-dashboard')}
      labelId="wpc-people"
      text={
        <>
          {dataManager?.everything === false
            ? __('Data managers may do what their role allows in Collections, whatever their own role. The WordPress dashboard is closed for them.', 'collections-dashboard')
            : __('Data managers may change every entry in Collections, whatever their own role. The WordPress dashboard is closed for them.', 'collections-dashboard')}{' '}
          {dataManager && canChangeRoles && <a href={roleUrl(dataManager.name)}>{__('What data managers may do', 'collections-dashboard')}</a>}
        </>
      }
    >
      <TableFrame>
        <Table size="small" aria-labelledby="wpc-people">
          <TableHead>
            <TableRow>
              <TableCell>{__('Name', 'collections-dashboard')}</TableCell>
              <TableCell>{__('Email', 'collections-dashboard')}</TableCell>
              <TableCell />
            </TableRow>
          </TableHead>
          <TableBody>
            {people.length === 0 && (
              <TableRow>
                <TableCell colSpan={3}>
                  <Typography color="textSecondary">{__('No data managers yet. Give access to someone below.', 'collections-dashboard')}</Typography>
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
                    {__('Take away access', 'collections-dashboard')}
                  </Button>
                </TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </TableFrame>
      <ConfirmDialog
        isOpen={leaving !== null}
        title={sprintf(/* translators: %s: a person */ __('Take away access for %s?', 'collections-dashboard'), leaving?.name ?? '')}
        text={__('They are signed out and keep any other role they have, or become a subscriber. Their account and everything they published stay.', 'collections-dashboard')}
        confirmLabel={__('Take away access', 'collections-dashboard')}
        isRisky
        onConfirm={() => (leaving && disconnect.mutate(leaving, told), setLeaving(null))}
        onCancel={() => setLeaving(null)}
      />
    </AdminSection>
  );
};

const GiveAccessSection = ({ overview }: { overview: PermissionsOverview }) => {
  const told = useToldHandlers();
  const [person, setPerson] = useState<Candidate | null>(null);
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const connect = useAdminChange((user: number) => adminRequest<Told>('POST', '/admin/people', { user }));
  const invite = useAdminChange(() => adminRequest<Told>('POST', '/admin/invitations', { name, email }));
  return (
    <AdminSection title={__('Give access', 'collections-dashboard')} labelId="wpc-access" text={__('Data manager is added next to someone’s own role. They lose the dashboard, not their role.', 'collections-dashboard')}>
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
          renderInput={(params) => <TextField {...params} label={__('Someone with an account', 'collections-dashboard')} />}
          sx={{ minWidth: 320 }}
        />
        <Button type="submit" disabled={!person || connect.isPending}>
          {__('Make data manager', 'collections-dashboard')}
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
            {__('Someone new', 'collections-dashboard')}
          </Typography>
          <Typography variant="body2" color="textSecondary" sx={{ mb: 1.5 }}>
            {__('They get an email with a link to choose a password.', 'collections-dashboard')}
          </Typography>
          <Row>
            <TextField label={__('Name', 'collections-dashboard')} value={name} onChange={(event) => setName(event.target.value)} autoComplete="off" />
            <TextField label={__('Email', 'collections-dashboard')} type="email" value={email} onChange={(event) => setEmail(event.target.value)} required autoComplete="off" />
            <Button type="submit" variant="contained" disabled={invite.isPending || email === ''}>
              {__('Send invitation', 'collections-dashboard')}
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
      title={__('Permissions & Login', 'collections-dashboard')}
      intro={
        <>
          {/* translators: followed by the address of Collections */ __('Everyone in a role that uses Collections works at', 'collections-dashboard')} <a href={overview.url}>{overview.address}</a>.{' '}
          {__('What they may change follows their role. Administrators always have access.', 'collections-dashboard')}{' '}
          {/* translators: followed by a link to the Setup page */ __('Which collections and fields they see, and the address, are set up under', 'collections-dashboard')}{' '}
          <a href={adminConfig.urls?.setup}>{__('Setup', 'collections-dashboard')}</a>.
        </>
      }
    >
      <RolesSection overview={overview} />
      <CompareRoles overview={overview} />
      <PeopleSection people={overview.people} dataManager={overview.roles.find((role) => role.fixed)} canChangeRoles={overview.canChangeRoles} />
      <GiveAccessSection overview={overview} />
      <AdminSection
        title={__('Login', 'collections-dashboard')}
        labelId="wpc-login"
        text={__('Everyone signs in on the normal WordPress login page. Data managers are sent to Collections afterwards, never to the dashboard.', 'collections-dashboard')}
      />
    </AdminScreen>
  );
};
