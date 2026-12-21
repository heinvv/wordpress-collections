import type { ReactNode } from 'react';
import './SectionTitle.css';

export default function SectionTitle( { children }: { children: ReactNode } ) {
	return <h2 className="section-title">{ children }</h2>;
}
