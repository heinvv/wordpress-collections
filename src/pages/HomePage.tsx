import { Navigate } from 'react-router';
import { Empty } from '../components/Notices';
import { useStartData } from '../layout/useStartData';

export const HomePage = () => {
  const { collections, singles } = useStartData();
  if (collections.length > 0) {
    return <Navigate to={`/content/${collections[0].name}`} replace />;
  }
  if (singles.length > 0) {
    return <Navigate to={`/single/${singles[0].name}`} replace />;
  }
  return <Empty title="No content to manage yet" text="An administrator can switch collections on under Setup." />;
};
