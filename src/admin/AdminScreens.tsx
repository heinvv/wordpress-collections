import { lazy, Suspense } from 'react';
import { Loading } from '../components/Notices';

const SetupScreen = lazy(() => import('./SetupScreen').then((module) => ({ default: module.SetupScreen })));
const PermissionsScreen = lazy(() => import('./PermissionsScreen').then((module) => ({ default: module.PermissionsScreen })));
const SignInScreen = lazy(() => import('./SignInScreen').then((module) => ({ default: module.SignInScreen })));
const AppearanceScreen = lazy(() => import('./AppearanceScreen').then((module) => ({ default: module.AppearanceScreen })));

export const AdminScreens = ({ screen }: { screen: 'permissions' | 'setup' | 'appearance' | 'sign-in' }) => {
  return (
    <Suspense fallback={<Loading />}>
      {screen === 'setup' && <SetupScreen />}
      {screen === 'appearance' && <AppearanceScreen />}
      {screen === 'sign-in' && <SignInScreen />}
      {screen === 'permissions' && <PermissionsScreen />}
    </Suspense>
  );
};
