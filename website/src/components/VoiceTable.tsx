import './VoiceTable.css';

/** What we write, next to what we don't. */
export default function VoiceTable( { examples }: { examples: Array<{ yes: string; no: string }> } ) {
	return (
		<table className="voice-table">
			<thead><tr><th className="mono">We write</th><th className="mono">Not</th></tr></thead>
			<tbody>{ examples.map( ( { yes, no } ) => <tr key={ yes }><td>“{ yes }”</td><td className="voice-table__not muted">“{ no }”</td></tr> ) }</tbody>
		</table>
	);
}
