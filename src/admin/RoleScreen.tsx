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
import { adminConfig, adminRequest, useAdminChange, useRole, type Told } from './adminApi';
import { AdminScreen, AdminSection } from './AdminLayout';
import { Actions } from './AdminLayout.styles';
import { useHeaderSave } from './headerSave';
import { Capability, Group } from './RoleScreen.styles';

/** What one role may do: its content permissions in WordPress. */
export const RoleScreen = ({ name }: { name: string }) => {
  const { tell, tellProblem } = useMessages();
  const role = useRole(name);
  const [granted, setGranted] = useState<Set<string>>(new Set());
  const [isDirty, setIsDirty] = useState(false);
  const [isRemoving, setIsRemoving] = useState(false);
  const save = useAdminChange(() => adminRequest<Told>('PUT', `/admin/roles/${name}`, { capabilities: [...granted] }));
  const remove = useAdminChange(() => adminRequest<Told>('DELETE', `/admin/roles/${name}`));

  const discard = () => {
    if (role.data) {
      setGranted(new Set(role.data.groups.flatMap((group) => group.capabilities.filter((capability) => capability.granted).map((capability) => capability.name))));
    }
    setIsDirty(false);
  };
  useHeaderSave(
    role.data
      ? { changes: isDirty, isSaving: save.isPending, save: () => save.mutate(undefined, { onSuccess: (answer) => (setIsDirty(false), tell(answer.message)), onError: tellProblem }), discard, label: __('Save permissions', 'collections-dashboard') }
      : null,
  );

  useEffect(() => {
    if (role.data) {
      setGranted(new Set(role.data.groups.flatMap((group) => group.capabilities.filter((capability) => capability.granted).map((capability) => capability.name))));
      setIsDirty(false);
    }
  }, [role.data]);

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
    <AdminScreen
      title={sprintf(/* translators: %s: a role */ __('%s: what this role may do', 'collections-dashboard'), role.data.label)}
      before={back}
      intro={__('These are the WordPress permissions of the role, so they count in WordPress itself too. Other permissions of the role stay as they are.', 'collections-dashboard')}
    >
      <AdminSection title={__('Permissions', 'collections-dashboard')} labelId="wpc-capabilities">
        {role.data.groups.map((group) => (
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
      {role.data.custom && (
        <AdminSection title={__('Remove this role', 'collections-dashboard')} labelId="wpc-remove" text={__('Possible once nobody has it.', 'collections-dashboard')}>
          <Actions>
            <Button color="error" disabled={role.data.people > 0 || remove.isPending} onClick={() => setIsRemoving(true)}>
              {__('Remove role', 'collections-dashboard')}
            </Button>
          </Actions>
        </AdminSection>
      )}
      <ConfirmDialog
        isOpen={isRemoving}
        title={sprintf(/* translators: %s: a role */ __('Remove %s?', 'collections-dashboard'), role.data.label)}
        text={__('The role is gone for good. You can add it again later.', 'collections-dashboard')}
        confirmLabel={__('Remove role', 'collections-dashboard')}
        isRisky
        onConfirm={() => {
          setIsRemoving(false);
          remove.mutate(undefined, { onSuccess: () => window.location.assign(adminConfig.urls?.permissions ?? ''), onError: tellProblem });
        }}
        onCancel={() => setIsRemoving(false)}
      />
    </AdminScreen>
  );
};
