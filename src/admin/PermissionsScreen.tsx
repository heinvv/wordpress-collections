import Button from '@mui/material/Button';
import MenuItem from '@mui/material/MenuItem';
import Select from '@mui/material/Select';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import Typography from '@mui/material/Typography';
import { __, _x, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { Tag } from '../components/StateTag.styles';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { adminConfig, adminRequest, useAdminChange, usePermissions, type AdminRole, type PermissionsOverview, type Told, type WhereRoleWorks } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Row, TableFrame } from './AdminLayout.styles';
import { useHeaderSave } from './headerSave';
import { whereRoleWorksLabel, whereRolesWork } from './whereRoleWorks';

const useToldHandlers = () => {
  const { tell, tellProblem } = useMessages();
  return { onSuccess: (answer: Told) => tell(answer.message), onError: tellProblem };
};

const whereRoleWorks = (role: AdminRole): WhereRoleWorks => (!role.access ? 'none' : role.dashboard === 'open' ? 'both' : 'collections');

const roleWorkingIn = (worksIn: WhereRoleWorks): Partial<AdminRole> => (worksIn === 'none' ? { access: false } : { access: true, dashboard: worksIn === 'both' ? 'open' : 'closed' });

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
    >
      <TableFrame>
        <Table size="small" aria-labelledby="wpc-roles">
          <TableHead>
            <TableRow>
              <TableCell>{__('Role', 'collections-dashboard')}</TableCell>
              <TableCell>{__('People', 'collections-dashboard')}</TableCell>
              <TableCell>{__('Works in', 'collections-dashboard')}</TableCell>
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
                <TableCell>
                  <Select
                    size="small"
                    value={whereRoleWorks(role)}
                    disabled={!canChange}
                    onChange={(event) => change(role.name, roleWorkingIn(event.target.value as WhereRoleWorks))}
                    inputProps={{ 'aria-label': sprintf(/* translators: %s: a role */ __('Where %s works', 'collections-dashboard'), role.label) }}
                  >
                    {whereRolesWork.map((worksIn) => (
                      <MenuItem key={worksIn} value={worksIn}>
                        {whereRoleWorksLabel(worksIn)}
                      </MenuItem>
                    ))}
                  </Select>
                </TableCell>
                <TableCell>
                  {isChangedFromTheDefault(role) ? (
                    <Tag isWaiting>{_x('Changed', 'a setting changed from the default', 'collections-dashboard')}</Tag>
                  ) : (
                    <Tag isWaiting={false}>{_x('Default', 'a setting as it comes', 'collections-dashboard')}</Tag>
                  )}
                </TableCell>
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
        {canChange && roles.some(isChangedFromTheDefault) && (
          <Button variant="outlined" onClick={backToTheDefault}>
            {__('Back to the default', 'collections-dashboard')}
          </Button>
        )}
      </Row>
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
    >
      <RolesSection overview={overview} />
    </AdminScreen>
  );
};
