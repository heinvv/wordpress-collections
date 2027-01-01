import BackIcon from '@mui/icons-material/ArrowBack';
import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import FormControlLabel from '@mui/material/FormControlLabel';
import FormGroup from '@mui/material/FormGroup';
import Typography from '@mui/material/Typography';
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useState } from 'react';
import { ConfirmDialog } from '../components/ConfirmDialog';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { adminConfig, adminRequest, useAdminChange, useRole, type RoleDetail, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Actions } from './AdminLayout.styles';
import { useHeaderSave } from './headerSave';
import { Capability, Group } from './RoleScreen.styles';

const grantedIn = (role: RoleDetail) => new Set(role.groups.flatMap((group) => group.capabilities.filter((capability) => capability.granted).map((capability) => capability.name)));

const RoleForm = ({ name, role }: { name: string; role: RoleDetail }) => {
  const { tell, tellProblem } = useMessages();
  const [granted, setGranted] = useState<Set<string>>(() => grantedIn(role));
  const [isDirty, setIsDirty] = useState(false);
  const [isRemoving, setIsRemoving] = useState(false);
  const save = useAdminChange(() => adminRequest<Told>('PUT', `/admin/roles/${name}`, { capabilities: [...granted] }));
  const remove = useAdminChange(() => adminRequest<Told>('DELETE', `/admin/roles/${name}`));
  const doEverything = useAdminChange(() => adminRequest<Told>('POST', `/admin/roles/${name}/everything`));

  const discard = () => {
    setGranted(grantedIn(role));
    setIsDirty(false);
  };
  useHeaderSave({
    changes: isDirty,
    isSaving: save.isPending,
    save: () => save.mutate(undefined, { onSuccess: (answer) => (setIsDirty(false), tell(answer.message)), onError: tellProblem }),
    discard,
    label: __('Save permissions', 'collections-dashboard'),
  });

  useEffect(() => {
    setGranted(grantedIn(role));
    setIsDirty(false);
  }, [role]);

  const toggle = (capability: string, isOn: boolean) => {
    setGranted((current) => {
      const next = new Set(current);
      if (isOn) {
        next.add(capability);
      } else {
        next.delete(capability);
      }
      return next;
    });
    setIsDirty(true);
  };

  return (
    <>
      <AdminSection
        title={__('Permissions', 'collections-dashboard')}
        labelId="wpc-capabilities"
        text={
          role.everything
            ? __('Data managers may change everything in Collections now, whatever these permissions. Once you save a change here, they may only do what is ticked, in Collections and in WordPress. Collections that come with their own WordPress permissions, such as shop products, then follow those too.', 'collections-dashboard')
            : undefined
        }
      >
        {role.groups.map((group) => (
          <Group key={group.label}>
            <Typography component="legend" variant="h3" sx={{ mb: 0.5 }}>
              {group.label}
            </Typography>
            <FormGroup>
              {group.capabilities.map((capability) => (
                <FormControlLabel
                  key={capability.name}
                  control={<Checkbox checked={granted.has(capability.name)} onChange={(event) => toggle(capability.name, event.target.checked)} />}
                  label={
                    <>
                      {capability.label} <Capability>{capability.name}</Capability>
                    </>
                  }
                />
              ))}
            </FormGroup>
          </Group>
        ))}
      </AdminSection>
      {role.isDataManager && !role.everything && (
        <AdminSection title={__('Back to everything', 'collections-dashboard')} labelId="wpc-everything" text={__('Data managers may change everything in Collections again, and these permissions are taken away from the role.', 'collections-dashboard')}>
          <Actions>
            <Button variant="outlined" disabled={doEverything.isPending} onClick={() => doEverything.mutate(undefined, { onSuccess: (answer) => tell(answer.message), onError: tellProblem })}>
              {__('Let data managers change everything', 'collections-dashboard')}
            </Button>
          </Actions>
        </AdminSection>
      )}
      {role.custom && (
        <AdminSection title={__('Remove this role', 'collections-dashboard')} labelId="wpc-remove" text={__('Possible once nobody has it.', 'collections-dashboard')}>
          <Actions>
            <Button color="error" disabled={role.people > 0 || remove.isPending} onClick={() => setIsRemoving(true)}>
              {__('Remove role', 'collections-dashboard')}
            </Button>
          </Actions>
        </AdminSection>
      )}
      <ConfirmDialog
        isOpen={isRemoving}
        title={sprintf(/* translators: %s: a role */ __('Remove %s?', 'collections-dashboard'), role.label)}
        text={__('The role is gone for good. You can add it again later.', 'collections-dashboard')}
        confirmLabel={__('Remove role', 'collections-dashboard')}
        isRisky
        onConfirm={() => {
          setIsRemoving(false);
          remove.mutate(undefined, { onSuccess: () => window.location.assign(adminConfig.urls?.permissions ?? ''), onError: tellProblem });
        }}
        onCancel={() => setIsRemoving(false)}
      />
    </>
  );
};

export const RoleScreen = ({ name }: { name: string }) => {
  const role = useRole(name);
  const back = (
    <Button variant="text" startIcon={<BackIcon />} href={adminConfig.urls?.permissions} sx={{ alignSelf: 'flex-start', ml: -1 }}>
      {__('Permissions & Login', 'collections-dashboard')}
    </Button>
  );
  if (role.isError) {
    return <Problem error={role.error} onRetry={() => void role.refetch()} />;
  }
  if (!role.data) {
    return <Loading />;
  }

  return (
    <AdminScreen
      title={sprintf(/* translators: %s: a role */ __('%s: what this role may do', 'collections-dashboard'), role.data.label)}
      before={back}
      intro={__('These are the WordPress permissions of the role, so they count in WordPress itself too. Other permissions of the role stay as they are.', 'collections-dashboard')}
    >
      <RoleForm name={name} role={role.data} />
    </AdminScreen>
  );
};
