import { useOutletContext } from 'react-router';
import type { StartData } from '../types';

export const useStartData = (): StartData => useOutletContext<StartData>();
