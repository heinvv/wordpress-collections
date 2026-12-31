import { lazy, Suspense } from 'react';
import { Loading } from '../components/Notices';

const SetupScreen = lazy(() => import('./SetupScreen').then((module) => ({ default: module.SetupScreen })));
const PermissionsScreen = lazy(() => import('./PermissionsScreen').then((module) => ({ default: module.PermissionsScreen })));
const RoleScreen = lazy(() => import('./RoleScreen').then((module) => ({ default: module.RoleScreen })));
const SignInScreen = lazy(() => import('./SignInScreen').then((module) => ({ default: module.SignInScreen })));
const SetupGuideScreen = lazy(() => import('./SetupGuideScreen').then((module) => ({ default: module.SetupGuideScreen })));
const AppearanceScreen = lazy(() => import('./AppearanceScreen').then((module) => ({ default: module.AppearanceScreen })));

export const AdminScreens = ({ screen }: { screen: 'permissions' | 'setup' | 'appearance' | 'sign-in' | 'guide' }) => {
  const role = new URLSearchParams(window.location.search).get('role');
  return (
    <Suspense fallback={<Loading />}>
      {screen === 'setup' && <SetupScreen />}
      {screen === 'appearance' && <AppearanceScreen />}
      {screen === 'sign-in' && <SignInScreen />}
      {screen === 'guide' && <SetupGuideScreen />}
      {screen === 'permissions' && (role ? <RoleScreen name={role} /> : <PermissionsScreen />)}
    </Suspense>
  );
};
