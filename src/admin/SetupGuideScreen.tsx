import Button from '@mui/material/Button';
import Checkbox from '@mui/material/Checkbox';
import InputAdornment from '@mui/material/InputAdornment';
import MenuItem from '@mui/material/MenuItem';
import Select from '@mui/material/Select';
import Table from '@mui/material/Table';
import TableBody from '@mui/material/TableBody';
import TableCell from '@mui/material/TableCell';
import TableHead from '@mui/material/TableHead';
import TableRow from '@mui/material/TableRow';
import TextField from '@mui/material/TextField';
import Typography from '@mui/material/Typography';
import { __, _n, _x, sprintf } from '@wordpress/i18n';
import { useState } from 'react';
import { Tag } from '../components/StateTag.styles';
import { useMessages } from '../components/Messages';
import { Loading, Problem } from '../components/Notices';
import { adminConfig, adminRequest, useAdminChange, useGuide, type GuideState, type Told, type WhereRoleWorks } from './adminApi';
import { AdminScreen } from './AdminLayout';
import { TableFrame } from './AdminLayout.styles';
import { AddedRole, CollectionChoice, CollectionChoices, DefaultNote, GuideActions, GuideCard, StepItem, StepList, Summary } from './SetupGuide.styles';

type GuideAnswer = Told & GuideState & { url?: string };

const WELCOME = 0;
const PEOPLE = 1;
const CONTENT = 2;
const ADDRESS = 3;
const DONE = 4;

const stepNames = () => [
  _x('Welcome', 'setup guide step', 'collections-dashboard'),
  _x('People', 'setup guide step', 'collections-dashboard'),
  _x('Content', 'setup guide step', 'collections-dashboard'),
  _x('Address', 'setup guide step', 'collections-dashboard'),
  _x('Done', 'setup guide step', 'collections-dashboard'),
];

export const whereRoleWorksLabel = (worksIn: WhereRoleWorks) =>
  ({
    collections: __('Collections only', 'collections-dashboard'),
    both: __('Collections and WordPress', 'collections-dashboard'),
    none: __('No access to Collections', 'collections-dashboard'),
  })[worksIn];

const peopleCount = (people: number) => sprintf(/* translators: %d: number of people */ _n('%d person', '%d people', people, 'collections-dashboard'), people);

const labelsOf = (items: { label: string }[]) => items.map((item) => item.label).join(', ') || __('Nobody', 'collections-dashboard');

const PeopleStep = ({ guide, worksIn, setWorksIn }: { guide: GuideState; worksIn: Record<string, WhereRoleWorks>; setWorksIn: (next: Record<string, WhereRoleWorks>) => void }) => {
  const defaults = Object.fromEntries(guide.roles.map((role) => [role.name, role.byDefault]));
  const isChanged = guide.roles.some((role) => worksIn[role.name] !== role.byDefault);
  return (
    <>
      <Typography variant="h1" component="h2">
        {__('Who works in Collections?', 'collections-dashboard')}
      </Typography>
      <DefaultNote>
        <strong>{__('This is the default:', 'collections-dashboard')}</strong>{' '}
        {sprintf(
          /* translators: %s: the address of Collections, like example.com/data */
          __('editors, authors and contributors sign in to %s and no longer see wp-admin. What they may do stays the same. Administrators always keep both.', 'collections-dashboard'),
          `${guide.home}${guide.path}`,
        )}
      </DefaultNote>
      <TableFrame>
        <Table size="small" aria-label={__('Where each role works', 'collections-dashboard')}>
          <TableHead>
            <TableRow>
              <TableCell>{__('Role', 'collections-dashboard')}</TableCell>
              <TableCell>{__('Works in', 'collections-dashboard')}</TableCell>
              <TableCell />
            </TableRow>
          </TableHead>
          <TableBody>
            <TableRow>
              <TableCell component="th" scope="row">
                <Typography variant="subtitle2">{__('Administrator', 'collections-dashboard')}</Typography>
              </TableCell>
              <TableCell>
                <Typography variant="body2" color="textSecondary">
                  {__('Collections and WordPress, always', 'collections-dashboard')}
                </Typography>
              </TableCell>
              <TableCell align="right">
                <Tag isWaiting={false}>{_x('Fixed', 'a role that cannot be changed', 'collections-dashboard')}</Tag>
              </TableCell>
            </TableRow>
            {guide.roles.map((role) => (
              <TableRow key={role.name}>
                <TableCell component="th" scope="row">
                  <Typography variant="subtitle2">{role.label}</Typography>
                  <Typography variant="caption" color="textSecondary">
                    {peopleCount(role.people)}
                  </Typography>
                </TableCell>
                <TableCell>
                  <Select
                    size="small"
                    value={worksIn[role.name]}
                    disabled={!guide.canChangeRoles}
                    onChange={(event) => setWorksIn({ ...worksIn, [role.name]: event.target.value as WhereRoleWorks })}
                    inputProps={{ 'aria-label': sprintf(/* translators: %s: a role */ __('Where %s works', 'collections-dashboard'), role.label) }}
                    sx={{ minWidth: 260 }}
                  >
                    {(['collections', 'both', 'none'] as const).map((choice) => (
                      <MenuItem key={choice} value={choice}>
                        {whereRoleWorksLabel(choice)}
                      </MenuItem>
                    ))}
                  </Select>
                </TableCell>
                <TableCell align="right">
                  {worksIn[role.name] === role.byDefault ? (
                    <Tag isWaiting={false}>{_x('Default', 'a setting as it comes', 'collections-dashboard')}</Tag>
                  ) : (
                    <Tag isWaiting>{_x('Changed', 'a setting changed from the default', 'collections-dashboard')}</Tag>
                  )}
                </TableCell>
              </TableRow>
            ))}
          </TableBody>
        </Table>
      </TableFrame>
      {isChanged && guide.canChangeRoles && (
        <Button variant="outlined" onClick={() => setWorksIn(defaults)} sx={{ alignSelf: 'flex-start' }}>
          {__('Back to the default', 'collections-dashboard')}
        </Button>
      )}
      {!guide.canChangeRoles && (
        <Typography variant="body2" color="textSecondary">
          {__('Only people who may change roles in WordPress can change these.', 'collections-dashboard')}
        </Typography>
      )}
      {guide.dataManager && (
        <AddedRole>
          <Typography variant="subtitle2" component="h3">
            {sprintf(/* translators: %s: the name of the role, Data manager */ __('Added by Collections: %s', 'collections-dashboard'), guide.dataManager.label)}
          </Typography>
          <Typography variant="body2" color="textSecondary">
            {__('A new role, next to the WordPress roles above. It is for people who look after all content in Collections without WordPress: they may change every entry and never see wp-admin. Give it to someone under Users, or on Permissions next to their own role.', 'collections-dashboard')}
          </Typography>
          <Typography variant="caption" color="textSecondary">
            {peopleCount(guide.dataManager.people)}
          </Typography>
        </AddedRole>
      )}
    </>
  );
};

const ContentStep = ({ guide, switchedOn, setSwitchedOn }: { guide: GuideState; switchedOn: string[]; setSwitchedOn: (next: string[]) => void }) => (
  <>
    <Typography variant="h1" component="h2">
      {__('Which content shows in the dashboard?', 'collections-dashboard')}
    </Typography>
    <Typography color="textSecondary">{__('We found these on your website. Fields from ACF, Meta Box, Pods and WooCommerce come along by themselves.', 'collections-dashboard')}</Typography>
    <CollectionChoices>
      {guide.collections.map((collection) => {
        const isOn = switchedOn.includes(collection.name);
        return (
          <CollectionChoice key={collection.name} isOn={isOn}>
            <Checkbox checked={isOn} onChange={() => setSwitchedOn(isOn ? switchedOn.filter((name) => name !== collection.name) : [...switchedOn, collection.name])} />
            <span>
              <Typography variant="subtitle2" component="span" sx={{ display: 'block' }}>
                {collection.label}
              </Typography>
              {collection.entries !== null && (
                <Typography variant="caption" color="textSecondary">
                  {sprintf(/* translators: %d: number of entries */ _n('%d entry', '%d entries', collection.entries, 'collections-dashboard'), collection.entries)}
                </Typography>
              )}
            </span>
          </CollectionChoice>
        );
      })}
    </CollectionChoices>
  </>
);

const AddressStep = ({ guide, path, setPath }: { guide: GuideState; path: string; setPath: (next: string) => void }) => (
  <>
    <Typography variant="h1" component="h2">
      {__('Where does the dashboard live?', 'collections-dashboard')}
    </Typography>
    <Typography color="textSecondary">{__('People sign in with their WordPress account and land here. Most sites keep the default.', 'collections-dashboard')}</Typography>
    <TextField
      label={__('Address', 'collections-dashboard')}
      value={path}
      onChange={(event) => setPath(event.target.value)}
      helperText={__('Default: data. Letters, numbers and dashes.', 'collections-dashboard')}
      slotProps={{ input: { startAdornment: <InputAdornment position="start">{guide.home}</InputAdornment> } }}
      sx={{ maxWidth: 460 }}
    />
  </>
);

const DoneStep = ({ guide }: { guide: GuideState }) => (
  <>
    <Typography variant="h1" component="h2">
      {__('You’re all set', 'collections-dashboard')}
    </Typography>
    <Summary>
      <dt>{__('Collections only', 'collections-dashboard')}</dt>
      <dd>{labelsOf(guide.roles.filter((role) => role.worksIn === 'collections'))}</dd>
      <dt>{__('Collections and WordPress', 'collections-dashboard')}</dt>
      <dd>{labelsOf([{ label: __('Administrator', 'collections-dashboard') }, ...guide.roles.filter((role) => role.worksIn === 'both')])}</dd>
      <dt>{__('Content', 'collections-dashboard')}</dt>
      <dd>{labelsOf(guide.collections.filter((collection) => collection.enabled))}</dd>
      <dt>{__('Address', 'collections-dashboard')}</dt>
      <dd>{`${guide.home}${guide.path}`}</dd>
    </Summary>
    <Typography color="textSecondary">
      {/* translators: followed by links to the Permissions and Setup pages */ __('Change any of this later under', 'collections-dashboard')} <a href={adminConfig.urls?.permissions}>{__('Permissions', 'collections-dashboard')}</a>{' '}
      {__('and', 'collections-dashboard')} <a href={adminConfig.urls?.setup}>{__('Setup', 'collections-dashboard')}</a>.
    </Typography>
  </>
);

const Guide = ({ guide }: { guide: GuideState }) => {
  const { tellProblem } = useMessages();
  const [step, setStep] = useState(guide.finished ? WELCOME : guide.step);
  const [worksIn, setWorksIn] = useState<Record<string, WhereRoleWorks>>(() =>
    Object.fromEntries(guide.roles.map((role) => [role.name, guide.finished || guide.step > PEOPLE ? role.worksIn : role.byDefault])),
  );
  const [switchedOn, setSwitchedOn] = useState(() => guide.collections.filter((collection) => collection.enabled).map((collection) => collection.name));
  const [path, setPath] = useState(guide.path);
  const [appUrl, setAppUrl] = useState(adminConfig.appUrl ?? '');
  const save = useAdminChange((stepLeft: number) => {
    if (stepLeft === PEOPLE && guide.canChangeRoles) {
      return adminRequest<GuideAnswer>('PUT', '/admin/guide/people', { roles: worksIn });
    }
    const next = stepLeft + 1;
    if (stepLeft === CONTENT) {
      return adminRequest<GuideAnswer>('PUT', '/admin/guide', { collections: switchedOn, step: next });
    }
    if (stepLeft === ADDRESS) {
      return adminRequest<GuideAnswer>('PUT', '/admin/guide', { path, step: next });
    }
    return adminRequest<GuideAnswer>('PUT', '/admin/guide', { step: next });
  });
  const goOn = () =>
    save.mutate(step, {
      onSuccess: (answer) => {
        if (answer.url) {
          setAppUrl(answer.url);
        }
        setStep(step + 1);
      },
      onError: tellProblem,
    });
  const names = stepNames();
  const continueLabel = [__('Start', 'collections-dashboard'), __('Continue', 'collections-dashboard'), __('Continue', 'collections-dashboard'), __('Finish', 'collections-dashboard')][step];

  return (
    <>
      <StepList aria-label={__('Steps', 'collections-dashboard')}>
        {names.map((name, index) => (
          <StepItem key={name} isReached={index <= step} isCurrent={index === step} aria-current={index === step ? 'step' : undefined}>
            {name}
          </StepItem>
        ))}
      </StepList>
      <GuideCard aria-label={names[step]}>
        {step === WELCOME && (
          <>
            <Typography variant="h1" component="h2">
              {__('Set up Collections Dashboard', 'collections-dashboard')}
            </Typography>
            <Typography color="textSecondary">
              {__('A clean, light way to manage your website content. Four short steps, about two minutes. Everything you choose here can be changed later under Collections in the WordPress menu.', 'collections-dashboard')}
            </Typography>
            <Typography component="ul" color="textSecondary" sx={{ m: 0, pl: 2.5, lineHeight: 1.8 }}>
              <li>{__('Who works in Collections, and who keeps WordPress', 'collections-dashboard')}</li>
              <li>{__('Which content shows in the dashboard', 'collections-dashboard')}</li>
              <li>{__('The address of the dashboard', 'collections-dashboard')}</li>
            </Typography>
          </>
        )}
        {step === PEOPLE && <PeopleStep guide={guide} worksIn={worksIn} setWorksIn={setWorksIn} />}
        {step === CONTENT && <ContentStep guide={guide} switchedOn={switchedOn} setSwitchedOn={setSwitchedOn} />}
        {step === ADDRESS && <AddressStep guide={guide} path={path} setPath={setPath} />}
        {step === DONE && <DoneStep guide={guide} />}
        <GuideActions>
          {step > WELCOME && step < DONE ? <Button onClick={() => setStep(step - 1)}>{__('Back', 'collections-dashboard')}</Button> : <span />}
          {step < DONE ? (
            <Button variant="contained" onClick={goOn} disabled={save.isPending}>
              {continueLabel}
            </Button>
          ) : (
            <span>
              <Button href={adminConfig.urls?.permissions} sx={{ mr: 1 }}>
                {__('Give people access', 'collections-dashboard')}
              </Button>
              <Button variant="contained" href={appUrl}>
                {__('Open the dashboard', 'collections-dashboard')}
              </Button>
            </span>
          )}
        </GuideActions>
      </GuideCard>
      {step <= PEOPLE && !guide.finished && (
        <Typography variant="body2">
          <a href={adminConfig.urls?.permissions}>{__('Skip for now', 'collections-dashboard')}</a>{' '}
          <Typography component="span" variant="body2" color="textSecondary">
            {__('Nothing changes for your users until you confirm who works in Collections.', 'collections-dashboard')}
          </Typography>
        </Typography>
      )}
    </>
  );
};

export const SetupGuideScreen = () => {
  const guide = useGuide();
  if (guide.isError) {
    return <Problem error={guide.error} onRetry={() => void guide.refetch()} />;
  }
  if (!guide.data) {
    return <Loading />;
  }
  return (
    <AdminScreen title={__('Setup guide', 'collections-dashboard')}>
      <Guide guide={guide.data} />
    </AdminScreen>
  );
};
