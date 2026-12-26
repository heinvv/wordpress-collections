import { lazy, Suspense } from 'react';
import { Loading } from '../components/Notices';

const SetupScreen = lazy(() => import('./SetupScreen').then((module) => ({ default: module.SetupScreen })));
const PermissionsScreen = lazy(() => import('./PermissionsScreen').then((module) => ({ default: module.PermissionsScreen })));
const RoleScreen = lazy(() => import('./RoleScreen').then((module) => ({ default: module.RoleScreen })));
const SignInScreen = lazy(() => import('./SignInScreen').then((module) => ({ default: module.SignInScreen })));
const AppearanceScreen = lazy(() => import('./AppearanceScreen').then((module) => ({ default: module.AppearanceScreen })));

/** One screen per wp-admin page. A role opens on the Permissions page with ?role=. */
export const AdminScreens = ({ screen }: { screen: 'permissions' | 'setup' | 'appearance' | 'sign-in' }) => {
  const role = new URLSearchParams(window.location.search).get('role');
  return (
    <Suspense fallback={<Loading />}>
      {screen === 'setup' && <SetupScreen />}
      {screen === 'appearance' && <AppearanceScreen />}
      {screen === 'sign-in' && <SignInScreen />}
      {screen === 'permissions' && (role ? <RoleScreen name={role} /> : <PermissionsScreen />)}
    </Suspense>
  );
};
